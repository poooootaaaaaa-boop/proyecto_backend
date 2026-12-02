<?php

use App\Models\Medicamento;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

beforeEach(function () {
    Cache::forget('almacen_medicamentos');
    config([
        'services.almacen_api.url' => 'https://almacen.example.test/api/v1/medicamentos',
        'services.almacen_api.token' => null,
    ]);
});

it('loads paginated external items and matches local medicines in one listing', function () {
    Medicamento::create([
        'codigo_interno' => 'PROD044',
        'nombre' => 'Acyclovir Crema',
    ]);

    Http::fakeSequence()
        ->push([
            'current_page' => 1,
            'data' => [[
                'codigo_interno' => 'PROD044',
                'nombre' => 'Acyclovir Crema',
                'descripcion' => 'Antiviral tópico para herpes labial.',
            ]],
            'next_page_url' => 'https://almacen.example.test/api/v1/medicamentos?page=2',
        ])
        ->push([
            'current_page' => 2,
            'data' => [[
                'codigo_interno' => 'PROD045',
                'nombre' => 'Paracetamol',
            ]],
            'next_page_url' => null,
        ]);

    $this->getJson('/api/almacen/medicamentos?buscar=acyclovir')
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.codigo_interno', 'PROD044')
        ->assertJsonPath('data.0.descripcion', 'Antiviral tópico para herpes labial.')
        ->assertJsonPath('data.0.medicamento_local_id', Medicamento::where('codigo_interno', 'PROD044')->value('id'));

    Http::assertSentCount(2);
    Http::assertSent(fn ($request) => $request->url() === 'https://almacen.example.test/api/v1/medicamentos?page=2');
});

it('imports external medicines without overwriting existing records', function () {
    Http::fake([
        '*' => Http::response([
            'data' => [[
                'codigo_interno' => 'PROD044',
                'nombre' => 'Acyclovir Crema',
                'descripcion' => 'Antiviral tópico.',
                'cantidad_concentracion' => '5.00',
                'unidad_concentracion' => 'g',
                'presentacion' => 'Tabletas',
                'cantidad_presentacion' => 10,
            ]],
            'next_page_url' => null,
        ]),
    ]);

    $this->postJson('/api/almacen/medicamentos/importar', ['codigo_interno' => 'PROD044'])
        ->assertOk()
        ->assertJsonPath('ok', true)
        ->assertJsonPath('creado', true)
        ->assertJsonPath('medicamento.concentracion', '5.00')
        ->assertJsonPath('medicamento.unidad', 'g')
        ->assertJsonPath('medicamento.presentacion', 'Tabletas')
        ->assertJsonPath('medicamento.cantidad_presentacion', 10)
        ->assertJsonPath('medicamento.se_vende_por', 'pieza');

    Medicamento::where('codigo_interno', 'PROD044')->update(['nombre' => 'Nombre local']);
    Cache::forget('almacen_medicamentos');

    Http::fake([
        '*' => Http::response([
            'data' => [[
                'codigo_interno' => 'PROD044',
                'nombre' => 'Acyclovir Crema',
            ]],
            'next_page_url' => null,
        ]),
    ]);

    $this->postJson('/api/almacen/medicamentos/importar', ['codigo_interno' => 'PROD044'])
        ->assertOk()
        ->assertJsonPath('creado', false)
        ->assertJsonPath('medicamento.nombre', 'Nombre local');
});

it('returns a gateway error when the external catalog is unavailable', function () {
    Http::fake([
        '*' => Http::response(['message' => 'Unavailable'], 503),
    ]);

    $this->getJson('/api/almacen/medicamentos')
        ->assertStatus(502)
        ->assertJsonPath('ok', false)
        ->assertJsonPath('data', []);
});
