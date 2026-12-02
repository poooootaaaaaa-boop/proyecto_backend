<?php

namespace App\Services;

use App\Exceptions\LimitePlanExcedidoException;
use App\Models\Doctor;
use App\Models\Paciente;
use App\Models\Receta;
use App\Models\Suscripciones;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class LimitePlanService
{
    /**
     * El cupo se resuelve entre la suscripción vigente del usuario del doctor
     * y la del usuario dueño de su clínica. Gana el plan de mayor precio, así
     * un plan pagado de la clínica vence al Freemium del doctor. Si gana el de
     * la clínica, el conteo abarca a todos los doctores de esa clínica.
     */
    public function assertPuedeRegistrarPaciente(int $doctorId): void
    {
        return; // TEMPORAL: límites desactivados para pruebas

        [$suscripcion, $alcance] = $this->resolverAlcance($doctorId);
        $suscripcion = $this->bloquearSuscripcion($suscripcion);

        $this->verificar(
            $this->contarPacientes($alcance),
            $suscripcion->plan->limite_pacientes,
            'pacientes'
        );
    }

    public function assertPuedeCrearReceta(int $doctorId): void
    {
        return; // TEMPORAL: límites desactivados para pruebas

        [$suscripcion, $alcance] = $this->resolverAlcance($doctorId);
        $suscripcion = $this->bloquearSuscripcion($suscripcion);

        $this->verificar(
            $this->contarRecetasDelPeriodo($alcance, $suscripcion),
            $suscripcion->plan->limite_recetas,
            'recetas'
        );
    }

    /**
     * @return array{0: Suscripciones, 1: array{tipo: string, doctor_id?: int, clinica_id?: int}}
     */
    private function resolverAlcance(int $doctorId): array
    {
        $doctor = Doctor::with(['usuario', 'clinica.usuario'])->find($doctorId);

        if (!$doctor) {
            throw new LimitePlanExcedidoException(
                'No hay una suscripción activa para completar esta acción.'
            );
        }

        $suscripcionDoctor = $this->suscripcionVigenteDe($doctor->usuario?->id);
        $suscripcionClinica = $doctor->clinica_id
            ? $this->suscripcionVigenteDe($doctor->clinica?->usuario?->id)
            : null;

        $candidatas = collect([
            [
                'sub' => $suscripcionClinica,
                'alcance' => ['tipo' => 'clinica', 'clinica_id' => $doctor->clinica_id],
            ],
            [
                'sub' => $suscripcionDoctor,
                'alcance' => ['tipo' => 'doctor', 'doctor_id' => $doctor->id],
            ],
        ])->filter(fn ($c) => $c['sub'] !== null);

        if ($candidatas->isEmpty()) {
            throw new LimitePlanExcedidoException(
                'No hay una suscripción activa para completar esta acción.'
            );
        }

        // Gana la de mayor precio. En empate, la de la clínica (va primero).
        $mejor = $candidatas
            ->sortByDesc(fn ($c) => (float) $c['sub']->plan->precio)
            ->first();

        return [$mejor['sub'], $mejor['alcance']];
    }

    /**
     * Suscripción vigente más reciente de un usuario, sin depender de la
     * relación hasOne (que devolvería la fila más antigua).
     */
    private function suscripcionVigenteDe(?int $usuarioId): ?Suscripciones
    {
        if (!$usuarioId) {
            return null;
        }

        return Suscripciones::query()
            ->with('plan')
            ->where('usuario_id', $usuarioId)
            ->where('estado', 'activo')
            ->where(function ($q) {
                $q->whereNull('fecha_fin')
                    ->orWhereDate('fecha_fin', '>=', now()->toDateString());
            })
            ->orderByDesc('id')
            ->first();
    }

    private function vigente(?Suscripciones $suscripcion): ?Suscripciones
    {
        if (!$suscripcion || $suscripcion->estado !== 'activo' || !$suscripcion->plan) {
            return null;
        }

        if ($suscripcion->fecha_fin && Carbon::parse($suscripcion->fecha_fin)->endOfDay()->isPast()) {
            return null;
        }

        return $suscripcion;
    }

    private function bloquearSuscripcion(Suscripciones $suscripcion): Suscripciones
    {
        if (DB::transactionLevel() === 0) {
            throw new \RuntimeException(
                'La validación del plan debe ejecutarse dentro de una transacción.'
            );
        }

        $bloqueada = Suscripciones::with('plan')
            ->whereKey($suscripcion->id)
            ->lockForUpdate()
            ->first();

        if (!$this->vigente($bloqueada)) {
            throw new LimitePlanExcedidoException(
                'No hay una suscripción activa para completar esta acción.'
            );
        }

        return $bloqueada;
    }

    private function contarPacientes(array $alcance): int
    {
        $consulta = Paciente::query();

        if ($alcance['tipo'] === 'clinica') {
            $consulta->whereIn('doctor_id', function ($doctor) use ($alcance) {
                $doctor->select('id')
                    ->from('doctores')
                    ->where('clinica_id', $alcance['clinica_id']);
            });
        } else {
            $consulta->where('doctor_id', $alcance['doctor_id']);
        }

        return $consulta->count();
    }

    private function contarRecetasDelPeriodo(array $alcance, Suscripciones $suscripcion): int
    {
        $consulta = Receta::query();

        if ($alcance['tipo'] === 'clinica') {
            $consulta->whereIn('doctor_id', function ($doctor) use ($alcance) {
                $doctor->select('id')
                    ->from('doctores')
                    ->where('clinica_id', $alcance['clinica_id']);
            });
        } else {
            $consulta->where('doctor_id', $alcance['doctor_id']);
        }

        if ($suscripcion->fecha_inicio) {
            $consulta->where(
                'creado_en',
                '>=',
                Carbon::parse($suscripcion->fecha_inicio)->startOfDay()
            );
        }

        if ($suscripcion->fecha_fin) {
            $consulta->where(
                'creado_en',
                '<=',
                Carbon::parse($suscripcion->fecha_fin)->endOfDay()
            );
        }

        return $consulta->count();
    }

    private function verificar(int $usados, mixed $limite, string $recurso): void
    {
        if ($limite === null || $limite === '') {
            return;
        }

        $limite = (int) $limite;

        if ($usados >= $limite) {
            $etiqueta = $recurso === 'recetas' ? 'recetas' : 'pacientes';

            throw new LimitePlanExcedidoException(
                "Alcanzaste el límite de {$etiqueta} de tu plan.",
                $limite,
                $usados,
                $recurso
            );
        }
    }
}