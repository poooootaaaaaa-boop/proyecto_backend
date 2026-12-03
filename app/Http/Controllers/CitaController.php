<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Cita;
use Illuminate\Support\Facades\DB;
use App\Models\Paciente;
use Carbon\Carbon;
use App\Models\Usuario;

class CitaController extends Controller
{
    //  Obtener pacientes del doctor logueado
    public function pacientesPorDoctor($doctor_id)
    {
        $pacientes = Paciente::where('doctor_id', $doctor_id)
            ->select('id', 'usuario_id')
            ->with('usuario:id,nombre')
            ->get();

        return response()->json($pacientes);
    }

    //  Crear cita
public function store(Request $request)
{
    $request->validate([
        'doctor_id' => 'required|exists:doctores,id',
        'paciente_id' => 'required|exists:pacientes,id',
        'fecha_fin' => 'required|date',
        'motivo' => 'required|string'
    ]);

    $cita = Cita::create([
        'doctor_id' => $request->doctor_id,
        'paciente_id' => $request->paciente_id,
        'fecha_inicio' => now(), // creación
        'fecha_fin' => $request->fecha_fin, // cita real
        'estado' => 'pendiente',
        'motivo' => $request->motivo
    ]);

    return response()->json([
        'message' => 'Cita creada correctamente',
        'data' => $cita
    ], 201);
}

public function citasPorDoctor($doctor_id)
{
    $citas = Cita::with([
        'paciente.usuario:id,nombre'
    ])
    ->where('doctor_id', $doctor_id)
    ->orderBy('fecha_fin', 'asc') // ordenadas por fecha
    ->get([
        'id',
        'doctor_id',
        'paciente_id',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'motivo'
    ]);

    return response()->json($citas);
}

public function cambiarEstado(Request $request, $id)
{
    $cita = Cita::findOrFail($id);
    $cita->estado = $request->estado;
    $cita->save();

    return response()->json(["ok" => true]);
}


//  Obtener citas del paciente logueado
public function citasPorPaciente($paciente_id)
{
    $citas = Cita::with([
        'doctor.usuario:id,nombre'
    ])
    ->where('paciente_id', $paciente_id)
    ->orderBy('fecha_fin', 'asc')
    ->get([
        'id',
        'doctor_id',
        'paciente_id',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'motivo'
    ]);

    return response()->json($citas);
}


public function crearCitaPaciente(Request $request)
{
    $request->validate([
        'doctor_id' => 'required|exists:doctores,id',
        'paciente_id' => 'required|exists:pacientes,id',
        'fecha_fin' => 'required|date',
        'motivo' => 'required|string'
    ]);

    $cita = Cita::create([
        'doctor_id' => $request->doctor_id,
        'paciente_id' => $request->paciente_id,
        'fecha_inicio' => now(),
        'fecha_fin' => $request->fecha_fin,
        'estado' => 'pendiente',
        'motivo' => $request->motivo
    ]);

    return response()->json([
        "message" => "Cita agendada correctamente",
        "data" => $cita
    ], 201);
}

// Obtener citas del doctor asignado al paciente
public function citasDelDoctorPorPaciente($paciente_id)
{
    // 1. obtener el paciente
    $paciente = Paciente::findOrFail($paciente_id);

    // 2. obtener citas del doctor de ese paciente
    $citas = Cita::where('doctor_id', $paciente->doctor_id)
        ->get(['fecha_fin']);

    return response()->json($citas);
}

public function storeDesdePaciente(Request $request)
{
    //  Validar datos
    $request->validate([
        'usuario_id' => 'required',
        'fecha_fin' => 'required',
        'doctor_id' => 'nullable|exists:doctores,id' 
    ]);

    //  Buscar el paciente usando el usuario
    $paciente = Paciente::where('usuario_id', $request->usuario_id)->first();

    if (!$paciente) {
        return response()->json([
            'message' => 'Paciente no encontrado'
        ], 404);
    }

    //  Calcular fecha_inicio (30 minutos antes)
    $fecha_inicio = Carbon::parse($request->fecha_fin)->subMinutes(30);

    //  Crear la cita con TODOS los datos correctos
    $cita = Cita::create([
        'doctor_id'    => $request->doctor_id ?? $paciente->doctor_id,
        'paciente_id'  => $paciente->id,
        'clinica_id'   => $paciente->doctor->clinica_id ?? null,
        'fecha_inicio' => $fecha_inicio,
        'fecha_fin'    => $request->fecha_fin,
        'estado'       => 'pendiente',
        'motivo'       => $request->motivo ?? 'Consulta general'
    ]);

    return response()->json([
        'message' => 'Cita creada correctamente',
        'cita' => $cita
    ]);
}

public function obtenerDoctorPaciente($usuario_id)
{
    $paciente = Paciente::where('usuario_id', $usuario_id)->first();

    if (!$paciente) {
        return response()->json(['message' => 'Paciente no encontrado'], 404);
    }

    return response()->json([
        'doctor_id' => $paciente->doctor_id
    ]);
}

public function getDoctores($usuarioId)
{
    // 1. Obtener paciente
    $paciente = DB::table('pacientes')
        ->where('usuario_id', $usuarioId)
        ->first();

    if (!$paciente) {
        return response()->json(['error' => 'Paciente no encontrado'], 404);
    }

    // 2. Obtener doctor principal
    $doctor = DB::table('doctores')
        ->where('id', $paciente->doctor_id)
        ->first();

    if (!$doctor) {
        return response()->json([]);
    }

    // 3. Obtener TODOS los doctores de la clínica
    $doctores = DB::table('doctores as d')
        ->join('usuarios as u', 'd.usuario_id', '=', 'u.id')
        ->leftJoin('especialidades as e', 'd.especialidad_id', '=', 'e.id')
        ->where('d.clinica_id', $doctor->clinica_id)
        ->select(
            'd.id',
            'u.nombre',
            'u.foto_url',
            'd.anios_exp',
            'e.nombre as especialidad'
        )
        ->get();

    return response()->json($doctores);
}



public function citasFuturas($paciente_id)
{
    $hoy = Carbon::now()->startOfDay(); //  CAMBIO CLAVE

    $citas = Cita::with('doctor.usuario', 'doctor.especialidad')
        ->where('paciente_id', $paciente_id)
        ->where('fecha_fin', '>=', $hoy)
        ->orderBy('fecha_fin', 'asc')
        ->get();

    return response()->json($citas);
}

public function citasPasadas($paciente_id)
{
    $hoy = Carbon::now()->startOfDay(); //  IGUAL AQUÍ

    $citas = Cita::with('doctor.usuario', 'doctor.especialidad')
        ->where('paciente_id', $paciente_id)
        ->where('fecha_fin', '<', $hoy)
        ->orderBy('fecha_fin', 'desc')
        ->get();

    return response()->json($citas);
}

// Obtener todas las citas del día actual
public function citasHoy()
{
    $hoy = Carbon::today();

    $citas = Cita::with([
        'paciente.usuario:id,nombre',
        'doctor.usuario:id,nombre'
    ])
    ->whereDate('fecha_fin', $hoy)
    ->orderBy('fecha_fin', 'asc')
    ->get([
        'id',
        'doctor_id',
        'paciente_id',
        'clinica_id',
        'fecha_inicio',
        'fecha_fin',
        'estado',
        'motivo'
    ]);

    return response()->json([
        'fecha' => $hoy->format('Y-m-d'),
        'total' => $citas->count(),
        'citas' => $citas
    ]);
}
}