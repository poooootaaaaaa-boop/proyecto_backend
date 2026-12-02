<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

function crearDatosRecetaClinicaTest(): array
{
    $rolId = DB::table('roles')->insertGetId(['nombre' => 'Doctor']);
    $usuarioClinicaId = DB::table('usuarios')->insertGetId([
        'rol_id' => $rolId,
        'nombre' => 'Clínica recetas',
        'correo' => 'clinica-recetas@example.test',
    ]);
    $clinicaId = DB::table('clinicas')->insertGetId([
        'usuario_id' => $usuarioClinicaId,
        'nombre' => 'Clínica recetas',
    ]);
    $usuarioDoctorId = DB::table('usuarios')->insertGetId([
        'rol_id' => $rolId,
        'nombre' => 'Doctora recetas',
        'correo' => 'doctora-recetas@example.test',
    ]);
    $doctorId = DB::table('doctores')->insertGetId([
        'usuario_id' => $usuarioDoctorId,
        'clinica_id' => $clinicaId,
    ]);
    $usuarioPacienteId = DB::table('usuarios')->insertGetId([
        'rol_id' => $rolId,
        'nombre' => 'Paciente recetas',
        'correo' => 'paciente-recetas@example.test',
    ]);
    $pacienteId = DB::table('pacientes')->insertGetId([
        'usuario_id' => $usuarioPacienteId,
        'doctor_id' => $doctorId,
    ]);

    return compact('clinicaId', 'doctorId', 'pacienteId');
}

it('creates a clinic prescription locally and sends its payload to the external API', function () {
    ['clinicaId' => $clinicaId, 'doctorId' => $doctorId, 'pacienteId' => $pacienteId] = crearDatosRecetaClinicaTest();
    $medicamentoPieza = \App\Models\Medicamento::create([
        'nombre' => 'Tabletas',
        'se_vende_por' => 'pieza',
        'cantidad_presentacion' => 10,
    ]);
    $medicamentoEnvase = \App\Models\Medicamento::create([
        'nombre' => 'Jarabe',
        'se_vende_por' => 'envase',
        'cantidad_presentacion' => 1,
    ]);

    config([
        'services.recetas_api.url' => 'https://recetas.example.test/api/recetas',
        'services.recetas_api.token' => 'test-token',
    ]);
    Http::fake([
        '*' => Http::response(['recibida' => true], 201),
    ]);

    $response = $this->postJson('/api/recetas/clinica', [
        'paciente_id' => $pacienteId,
        'doctor_id' => $doctorId,
        'medicamentos' => [
            [
                'medicamento_id' => $medicamentoPieza->id,
                'cantidad' => 25,
                'cantidad_envases' => 4,
                'dosis' => '500 mg',
                'frecuencia' => 'Cada 8 horas',
                'duracion' => '5 días',
                'instrucciones' => 'Tomar con alimentos',
            ],
            [
                'medicamento_id' => $medicamentoEnvase->id,
                'cantidad' => 3,
            ],
        ],
    ])->assertCreated()
        ->assertJsonPath('local.ok', true)
        ->assertJsonPath('local.receta.folio', 'REC-000001')
        ->assertJsonPath('local.receta.detalles.0.cantidad', 25)
        ->assertJsonPath('externo.ok', true)
        ->assertJsonPath('externo.status', 201)
        ->assertJsonPath('externo.body.recibida', true);

    Http::assertSent(function (ClientRequest $request) use ($medicamentoPieza, $medicamentoEnvase, $pacienteId, $doctorId, $clinicaId) {
        return $request->url() === 'https://recetas.example.test/api/recetas'
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request['folio'] === 'REC-000001'
            && $request['paciente_id'] === $pacienteId
            && $request['doctor_id'] === $doctorId
            && $request['clinica_id'] === $clinicaId
            && $request['medicamentos'][0]['medicamento_id'] === $medicamentoPieza->id
            && $request['medicamentos'][0]['codigo_interno'] === 'PROD001'
            && $request['medicamentos'][0]['cantidad'] === 25
            && $request['medicamentos'][0]['cantidad_envases'] === 4
            && $request['medicamentos'][1]['medicamento_id'] === $medicamentoEnvase->id
            && $request['medicamentos'][1]['cantidad_envases'] === 3;
    });

    $this->getJson('/api/recetas/clinica?clinica_id=' . $clinicaId)
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.folio', 'REC-000001')
        ->assertJsonPath('data.0.detalles.0.cantidad', 25);

    $this->getJson('/api/recetas/clinica/stats?clinica_id=' . $clinicaId)
        ->assertOk()
        ->assertExactJson(['total' => 1, 'pendientes' => 1, 'entregadas' => 0]);

    $this->getJson('/api/recetas/clinica/catalogos?clinica_id=' . $clinicaId)
        ->assertOk()
        ->assertExactJson([
            'pacientes' => [['id' => $pacienteId, 'nombre' => 'Paciente recetas']],
            'doctores' => [['id' => $doctorId, 'nombre' => 'Doctora recetas']],
            'medicamentos' => [
                ['id' => $medicamentoEnvase->id, 'nombre' => 'Jarabe', 'codigo_interno' => 'PROD002'],
                ['id' => $medicamentoPieza->id, 'nombre' => 'Tabletas', 'codigo_interno' => 'PROD001'],
            ],
        ]);

    $this->postJson('/api/recetas/' . $response->json('local.receta.id') . '/reenviar-externo')
        ->assertOk()
        ->assertJsonPath('externo.ok', true)
        ->assertJsonPath('externo.status', 201);

    Http::assertSent(function (ClientRequest $request) use ($medicamentoPieza, $medicamentoEnvase) {
        return $request['medicamentos'][0]['medicamento_id'] === $medicamentoPieza->id
            && $request['medicamentos'][0]['cantidad_envases'] === 3
            && $request['medicamentos'][1]['medicamento_id'] === $medicamentoEnvase->id
            && $request['medicamentos'][1]['cantidad_envases'] === 3;
    });

    Http::assertSentCount(2);
});

it('keeps the local prescription when external API configuration is missing', function () {
    ['doctorId' => $doctorId, 'pacienteId' => $pacienteId] = crearDatosRecetaClinicaTest();
    $medicamento = \App\Models\Medicamento::create(['nombre' => 'Ibuprofeno']);

    config([
        'services.recetas_api.url' => null,
        'services.recetas_api.token' => null,
    ]);

    $this->postJson('/api/recetas/clinica', [
        'paciente_id' => $pacienteId,
        'doctor_id' => $doctorId,
        'medicamentos' => [
            ['medicamento_id' => $medicamento->id, 'cantidad' => 1],
        ],
    ])->assertCreated()
        ->assertJsonPath('local.ok', true)
        ->assertJsonPath('externo.ok', false)
        ->assertJsonPath('externo.status', null)
        ->assertJsonPath('externo.error', 'Falta configurar RECETAS_API_URL o RECETAS_DEMO_TOKEN.');

    expect(DB::table('recetas')->count())->toBe(1);
    expect(DB::table('receta_detalle')->value('cantidad'))->toBe(1);
});
