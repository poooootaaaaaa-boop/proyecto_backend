<?php
namespace App\Http\Controllers;

use App\Models\Receta;
use App\Models\RecetaDetalle;
use App\Models\Paciente;
use App\Models\Doctor;
use App\Models\Medicamento;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class RecetaController extends Controller
{
public function recetas()
{
    return response()->json(
        Receta::all()
    );
}

public function todasClinica(Request $request)
{
    $validated = $request->validate([
        'clinica_id' => 'nullable|integer|exists:clinicas,id',
        'estado' => 'nullable|in:pendiente,entregada',
        'buscar' => 'nullable|string|max:255',
        'desde' => 'nullable|date',
        'hasta' => 'nullable|date|after_or_equal:desde',
        'per_page' => 'nullable|integer|min:1|max:50',
    ]);

    $query = Receta::with([
        'paciente.usuario:id,nombre,correo,telefono',
        'doctor.usuario:id,nombre',
        'doctor.especialidad',
        'detalles.medicamento:id,nombre,codigo_interno,se_vende_por,cantidad_presentacion,sustancia_activa,concentracion,unidad,presentacion',
    ]);

    if (!empty($validated['clinica_id'])) {
        $query->whereHas('doctor', function ($doctorQuery) use ($validated) {
            $doctorQuery->where('clinica_id', $validated['clinica_id']);
        });
    }

    if (!empty($validated['estado'])) {
        $query->where('estado', $validated['estado']);
    }

    if (!empty($validated['buscar'])) {
        $buscar = $validated['buscar'];
        $query->where(function ($recetaQuery) use ($buscar) {
            $recetaQuery->where('folio', 'like', '%' . $buscar . '%')
                ->orWhereHas('paciente.usuario', function ($usuarioQuery) use ($buscar) {
                    $usuarioQuery->where('nombre', 'like', '%' . $buscar . '%');
                });
        });
    }

    if (!empty($validated['desde'])) {
        $query->whereDate('creado_en', '>=', $validated['desde']);
    }

    if (!empty($validated['hasta'])) {
        $query->whereDate('creado_en', '<=', $validated['hasta']);
    }

    return response()->json(
        $query->orderBy('creado_en', 'desc')
            ->paginate($validated['per_page'] ?? 10)
    );
}

public function statsClinica(Request $request)
{
    $validated = $request->validate([
        'clinica_id' => 'nullable|integer|exists:clinicas,id',
    ]);

    $base = Receta::query();
    if (!empty($validated['clinica_id'])) {
        $base->whereHas('doctor', function ($doctorQuery) use ($validated) {
            $doctorQuery->where('clinica_id', $validated['clinica_id']);
        });
    }

    return response()->json([
        'total' => (clone $base)->count(),
        'pendientes' => (clone $base)->where('estado', 'pendiente')->count(),
        'entregadas' => (clone $base)->where('estado', 'entregada')->count(),
    ]);
}

public function catalogosClinica(Request $request)
{
    $validated = $request->validate([
        'clinica_id' => 'nullable|integer|exists:clinicas,id',
    ]);

    $pacientes = Paciente::with('usuario:id,nombre')
        ->orderBy('id')
        ->limit(500)
        ->get()
        ->map(function (Paciente $paciente) {
            return [
                'id' => $paciente->id,
                'nombre' => $paciente->usuario->nombre ?? 'Paciente #' . $paciente->id,
            ];
        });

    $doctoresQuery = Doctor::with('usuario:id,nombre')
        ->select('id', 'usuario_id', 'clinica_id')
        ->orderBy('id');

    if (!empty($validated['clinica_id'])) {
        $doctoresQuery->where('clinica_id', $validated['clinica_id']);
    }

    $doctores = $doctoresQuery->get()->map(function (Doctor $doctor) {
        return [
            'id' => $doctor->id,
            'nombre' => $doctor->usuario->nombre ?? 'Doctor #' . $doctor->id,
        ];
    });

    $medicamentos = Medicamento::select('id', 'nombre', 'codigo_interno')
        ->orderBy('nombre')
        ->get();

    return response()->json([
        'pacientes' => $pacientes,
        'doctores' => $doctores,
        'medicamentos' => $medicamentos,
    ]);
}

public function enviarReceta(Request $request)
{
    $validated = $request->validate([
        'paciente_id' => 'required|exists:pacientes,id',
        'doctor_id' => 'required|exists:doctores,id',
        'farmacia_id' => 'nullable|exists:farmacias,id',
        'consulta_id' => 'nullable|exists:consultas,id',
        'estado' => 'nullable|in:pendiente,entregada',
        'medicamentos' => 'required|array|min:1',
        'medicamentos.*.medicamento_id' => 'required|exists:medicamentos,id',
        'medicamentos.*.cantidad' => 'required|integer|min:1',
        'medicamentos.*.cantidad_envases' => 'nullable|integer|min:1',
        'medicamentos.*.dosis' => 'nullable|string|max:100',
        'medicamentos.*.frecuencia' => 'nullable|string|max:100',
        'medicamentos.*.duracion' => 'nullable|string|max:100',
        'medicamentos.*.instrucciones' => 'nullable|string',
    ]);

    $receta = DB::transaction(function () use ($validated) {
        $receta = Receta::create([
            'paciente_id' => $validated['paciente_id'],
            'doctor_id' => $validated['doctor_id'],
            'farmacia_id' => $validated['farmacia_id'] ?? null,
            'consulta_id' => $validated['consulta_id'] ?? null,
            'estado' => $validated['estado'] ?? 'pendiente',
            'creado_en' => now(),
        ]);

        foreach ($validated['medicamentos'] as $medicamento) {
            RecetaDetalle::create([
                'receta_id' => $receta->id,
                'medicamento_id' => $medicamento['medicamento_id'],
                'cantidad' => $medicamento['cantidad'],
                'dosis' => $medicamento['dosis'] ?? null,
                'frecuencia' => $medicamento['frecuencia'] ?? null,
                'duracion' => $medicamento['duracion'] ?? null,
                'instrucciones' => $medicamento['instrucciones'] ?? null,
                'creado_en' => now(),
            ]);
        }

        return $receta;
    });

    if (empty($receta->folio)) {
        $receta->folio = 'REC-' . str_pad((string) $receta->id, 6, '0', STR_PAD_LEFT);
        $receta->save();
    }

    $receta->load([
        'paciente.usuario:id,nombre',
        'doctor.usuario:id,nombre',
        'detalles.medicamento:id,nombre,codigo_interno,se_vende_por,cantidad_presentacion',
    ]);

    $cantidadesEnvases = [];
    foreach ($validated['medicamentos'] as $medicamento) {
        if (isset($medicamento['cantidad_envases'])) {
            $cantidadesEnvases[$medicamento['medicamento_id']] = (int) $medicamento['cantidad_envases'];
        }
    }

    return response()->json([
        'local' => [
            'ok' => true,
            'receta' => $receta,
        ],
        'externo' => $this->mandarAApiExterna($receta, $cantidadesEnvases),
    ], 201);
}

public function reenviarExterno($id)
{
    $receta = Receta::with([
        'paciente.usuario:id,nombre',
        'doctor.usuario:id,nombre',
        'detalles.medicamento:id,nombre,codigo_interno,se_vende_por,cantidad_presentacion',
    ])->findOrFail($id);

    return response()->json([
        'externo' => $this->mandarAApiExterna($receta),
    ]);
}

public function index(Request $request)
{
    $farmaciaId = $request->farmacia_id;

    $query = Receta::with([
        'paciente.usuario',
        'detalles.medicamento' // AQUI ESTÁ LA MAGIA
    ])
    ->where('farmacia_id', $farmaciaId);

    $recetas = $query->orderBy('creado_en', 'desc')
        ->paginate(5);

    return response()->json($recetas);
}

    // STATS (opcional pero recomendado)
    public function stats(Request $request)
    {
        $farmaciaId = $request->farmacia_id;

        $base = Receta::where('farmacia_id', $farmaciaId)
            ->whereDate('creado_en', Carbon::today());

        return response()->json([
            'total' => $base->count(),
            'pendientes' => (clone $base)->where('estado', 'pendiente')->count(),
            'entregadas' => (clone $base)->where('estado', 'entregada')->count(),
        ]);
    }


    public function actualizarEstado(Request $request, $id)
{
    $receta = DB::table('recetas')->where('id', $id)->first();

    if (!$receta) {
        return response()->json(['error' => 'Receta no encontrada'], 404);
    }

    // 🔥 Si pasa a entregado → descontar stock
    if ($request->estado === 'entregado' && $receta->estado !== 'entregado') {

        $detalles = DB::table('receta_detalle')
            ->where('receta_id', $id)
            ->get();

        foreach ($detalles as $d) {
            DB::table('inventario')
                ->where('medicamento_id', $d->medicamento_id)
                ->where('stock', '>', 0)
                ->decrement('stock', 1);
        }
    }

    DB::table('recetas')
        ->where('id', $id)
        ->update([
            'estado' => $request->estado
        ]);

    return response()->json(['ok' => true]);
}

private function payloadExterno(Receta $receta, array $cantidadesEnvases = []): array
{
    return [
        'folio' => $receta->folio,
        'estado' => $receta->estado,
        'fecha' => Carbon::parse($receta->creado_en ?? now())->toISOString(),
        'paciente_id' => $receta->paciente_id,
        'paciente' => $receta->paciente->usuario->nombre ?? null,
        'doctor_id' => $receta->doctor_id,
        'doctor' => $receta->doctor->usuario->nombre ?? null,
        'clinica_id' => $receta->doctor->clinica_id ?? null,
        'medicamentos' => $receta->detalles->map(function (RecetaDetalle $detalle) use ($cantidadesEnvases) {
            return [
                'medicamento_id' => $detalle->medicamento_id,
                'codigo_interno' => $detalle->medicamento->codigo_interno ?? null,
                'nombre' => $detalle->medicamento->nombre ?? null,
                'cantidad' => $detalle->cantidad,
                'cantidad_envases' => $cantidadesEnvases[$detalle->medicamento_id] ?? $this->calcularEnvases($detalle),
                'dosis' => $detalle->dosis,
                'frecuencia' => $detalle->frecuencia,
                'duracion' => $detalle->duracion,
                'instrucciones' => $detalle->instrucciones,
            ];
        })->all(),
    ];
}

private function calcularEnvases(RecetaDetalle $detalle): int
{
    $medicamento = $detalle->medicamento;

    if ($medicamento && $medicamento->se_vende_por === 'pieza') {
        return max(1, (int) ceil(
            (int) $detalle->cantidad / max(1, (int) $medicamento->cantidad_presentacion)
        ));
    }

    return max(1, (int) $detalle->cantidad);
}

private function mandarAApiExterna(Receta $receta, array $cantidadesEnvases = []): array
{
    $url = config('services.recetas_api.url');
    $token = config('services.recetas_api.token');

    if (blank($url) || blank($token)) {
        return [
            'ok' => false,
            'status' => null,
            'error' => 'Falta configurar RECETAS_API_URL o RECETAS_DEMO_TOKEN.',
        ];
    }

    try {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])->connectTimeout(8)
            ->timeout(20)
            ->post($url, $this->payloadExterno($receta, $cantidadesEnvases));

        $result = [
            'ok' => $response->successful(),
            'status' => $response->status(),
            'body' => $response->json() ?? $response->body(),
        ];

        if (!$response->successful()) {
            $result['error'] = 'La API externa respondió con HTTP ' . $response->status() . '.';
        }

        return $result;
    } catch (Throwable $exception) {
        Log::warning('No se pudo enviar la receta a la API externa.', [
            'folio' => $receta->folio,
            'exception' => $exception::class,
        ]);

        return [
            'ok' => false,
            'status' => null,
            'error' => $exception->getMessage(),
        ];
    }
}
}