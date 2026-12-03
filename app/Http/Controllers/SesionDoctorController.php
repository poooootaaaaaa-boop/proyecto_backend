<?php

namespace App\Http\Controllers;

use App\Models\SesionDoctor;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SesionDoctorController extends Controller
{
    /**
     * Relaciones que se cargan para presentar una sesión.
     */
    private static function relaciones(): array
    {
        return [
            'usuario:id,nombre,correo,foto_url',
            'doctor:id,usuario_id,especialidad_id',
            'doctor.especialidad:id,nombre',
            'doctor.consultorios.consultorio',
            'doctor.horarios.consultorio',
        ];
    }

    /**
     * Registrar el inicio de sesión de un doctor.
     * Llamar desde AuthController tanto en el login normal
     * como en el login por reconocimiento facial.
     *
     * $accessToken es el resultado de $usuario->createToken(...)
     */
    public static function registrarInicio(
        Usuario $usuario,
        $accessToken
    ): void {
        // Solo registrar doctores: rol_id = 3
        if ((int) $usuario->rol_id !== 3) {
            return;
        }

        // Cerrar sesiones que hayan quedado activas (por ejemplo, si no hicieron logout)
        SesionDoctor::where('usuario_id', $usuario->id)
            ->where('estado', 'activa')
            ->update([
                'fin_sesion' => now(),
                'estado' => 'cerrada',
            ]);

        SesionDoctor::create([
            'usuario_id' => $usuario->id,
            'token_id' => $accessToken->accessToken->id,
            'inicio_sesion' => now(),
            'fin_sesion' => null,
            'estado' => 'activa',
        ]);
    }

    /**
     * Registrar el cierre de sesión de un doctor.
     * Llamar desde AuthController en el logout, antes de borrar el token.
     *
     * $tokenId es opcional: si se manda, cierra solo la sesión de ese token;
     * si no, cierra todas las sesiones activas del usuario.
     */
    public static function registrarFin(Usuario $usuario, $tokenId = null): void
    {
        if ((int) $usuario->rol_id !== 3) {
            return;
        }

        $consulta = SesionDoctor::where('usuario_id', $usuario->id)
            ->where('estado', 'activa');

        if ($tokenId !== null) {
            $consulta->where('token_id', $tokenId);
        }

        $consulta->update([
            'fin_sesion' => now(),
            'estado' => 'cerrada',
        ]);
    }

    /**
     * Historial de entradas y salidas.
     * GET /api/sesiones-doctores?desde=2026-11-01&hasta=2026-11-13&doctor_id=5
     */
    public function historial(Request $request)
    {
        $filtros = $request->validate([
            'desde' => 'nullable|date',
            'hasta' => 'nullable|date|after_or_equal:desde',
            'doctor_id' => 'nullable|integer|exists:doctores,id',
            'usuario_id' => 'nullable|integer|exists:usuarios,id',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $consulta = SesionDoctor::query()
            ->filtrar($filtros)
            ->with(self::relaciones());

        $estadisticas = $this->estadisticas(clone $consulta);
        $pagina = $consulta
            ->orderByDesc('inicio_sesion')
            ->paginate((int) ($filtros['per_page'] ?? 50));

        return response()->json([
            'filtros' => [
                'desde' => $filtros['desde'] ?? null,
                'hasta' => $filtros['hasta'] ?? null,
                'doctor_id' => isset($filtros['doctor_id']) ? (int) $filtros['doctor_id'] : null,
                'usuario_id' => isset($filtros['usuario_id']) ? (int) $filtros['usuario_id'] : null,
            ],
            'estadisticas' => $estadisticas,
            'sesiones' => $pagina->getCollection()
                ->map(fn (SesionDoctor $sesion) => $this->presentar($sesion))
                ->values(),
            'meta' => [
                'current_page' => $pagina->currentPage(),
                'last_page' => $pagina->lastPage(),
                'per_page' => $pagina->perPage(),
                'total' => $pagina->total(),
            ],
        ]);
    }

    /**
     * Sesiones activas en este momento, sin filtros de fecha ni paginación.
     * Pensado para el croquis de consultorios.
     * GET /api/sesiones-doctores/activas
     */
    public function activas()
    {
        $sesiones = SesionDoctor::query()
            ->where('estado', 'activa')
            ->with(self::relaciones())
            ->orderByDesc('inicio_sesion')
            ->get()
            ->map(fn (SesionDoctor $sesion) => $this->presentar($sesion))
            ->values();

        return response()->json([
            'sesiones' => $sesiones,
        ]);
    }

    private function estadisticas($consulta): array
    {
        $promedio = DB::table('sesiones_doctores')
            ->whereIn('id', (clone $consulta)->select('sesiones_doctores.id'))
            ->whereNotNull('fin_sesion')
            ->avg(DB::raw('TIMESTAMPDIFF(SECOND, inicio_sesion, fin_sesion)'));

        $segundos = $promedio === null ? null : (int) round((float) $promedio);

        return [
            'total' => (clone $consulta)->count(),
            'activas' => (clone $consulta)->where('estado', 'activa')->count(),
            'cerradas' => (clone $consulta)->where('estado', 'cerrada')->count(),
            'duracion_promedio_segundos' => $segundos,
            'duracion_promedio' => $this->formatearDuracion($segundos),
        ];
    }

    private function presentar(SesionDoctor $sesion): array
    {
        $segundos = $sesion->fin_sesion
            ? abs((int) $sesion->inicio_sesion->diffInSeconds($sesion->fin_sesion))
            : null;

        $consultoriosDc = ($sesion->doctor?->consultorios ?? collect())
            ->filter(fn ($dc) => $dc->consultorio)
            ->map(fn ($dc) => [
                'id' => $dc->consultorio->id,
                'nombre' => $dc->consultorio->nombre,
                'numero' => $dc->consultorio->numero,
                'piso' => $dc->consultorio->piso,
                'activo' => (bool) $dc->activo,
            ]);

        $consultoriosHorarios = ($sesion->doctor?->horarios ?? collect())
            ->filter(fn ($h) => $h->consultorio)
            ->map(fn ($h) => [
                'id' => $h->consultorio->id,
                'nombre' => $h->consultorio->nombre,
                'numero' => $h->consultorio->numero,
                'piso' => $h->consultorio->piso,
                'activo' => (bool) $h->activo,
            ]);

        $todosConsultorios = $consultoriosDc->concat($consultoriosHorarios)->unique('id')->values();
        $activos = $todosConsultorios->where('activo', true)->values();
        $consultoriosFinal = $activos->isNotEmpty() ? $activos : $todosConsultorios;
        $consultorioNombre = $consultoriosFinal->pluck('nombre')->filter()->join(', ') ?: null;

        return [
            'id' => $sesion->id,
            'estado' => $sesion->estado,
            'inicio_sesion' => $sesion->inicio_sesion?->toIso8601String(),
            'fin_sesion' => $sesion->fin_sesion?->toIso8601String(),
            'duracion_segundos' => $segundos,
            'duracion' => $this->formatearDuracion($segundos),
            'doctor' => [
                'id' => $sesion->doctor?->id,
                'usuario_id' => $sesion->usuario_id,
                'nombre' => $sesion->usuario?->nombre,
                'correo' => $sesion->usuario?->correo,
                'foto_url' => $sesion->usuario?->foto_url,
                'especialidad' => $sesion->doctor?->especialidad?->nombre,
                'consultorios' => $consultoriosFinal->all(),
                'consultorio_nombre' => $consultorioNombre,
            ],
        ];
    }

    private function formatearDuracion(?int $segundos): ?string
    {
        if ($segundos === null) {
            return null;
        }

        $horas = intdiv($segundos, 3600);
        $minutos = intdiv($segundos % 3600, 60);

        if ($horas > 0) {
            return $horas . ' h ' . $minutos . ' min';
        }

        return $minutos . ' min';
    }
}