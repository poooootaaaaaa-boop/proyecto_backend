<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RecetasSeeder extends Seeder
{
    /**
     * Datos de la tabla `recetas` (61 registros).
     * Regenerado desde clinicam.sql.
     */
    public function run(): void
    {
        $rows = [
            ['id' => 1, 'folio' => 'REC-000001', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2026-03-25 09:43:16'],
            ['id' => 2, 'folio' => 'REC-000002', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-03-25 09:43:16'],
            ['id' => 3, 'folio' => 'REC-000003', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-03-25 09:43:16'],
            ['id' => 4, 'folio' => 'REC-000004', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2026-03-25 09:43:16'],
            ['id' => 5, 'folio' => 'REC-000005', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2026-03-25 09:43:16'],
            ['id' => 6, 'folio' => 'REC-000006', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2026-03-25 09:43:16'],
            ['id' => 7, 'folio' => 'REC-000007', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2026-03-25 09:43:16'],
            ['id' => 8, 'folio' => 'REC-000008', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-03-25 09:43:16'],
            ['id' => 9, 'folio' => 'REC-000009', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2026-03-25 09:43:16'],
            ['id' => 10, 'folio' => 'REC-000010', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-03-25 09:43:16'],
            ['id' => 11, 'folio' => 'REC-000011', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-03-25 09:43:16'],
            ['id' => 12, 'folio' => 'REC-000012', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-03-25 09:43:16'],
            ['id' => 13, 'folio' => 'REC-000013', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-03-25 09:43:16'],
            ['id' => 14, 'folio' => 'REC-000014', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-03-25 09:43:16'],
            ['id' => 15, 'folio' => 'REC-000015', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-03-25 09:43:16'],
            ['id' => 16, 'folio' => 'REC-000016', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-01-09 09:43:16'],
            ['id' => 17, 'folio' => 'REC-000017', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2026-03-04 09:43:16'],
            ['id' => 18, 'folio' => 'REC-000018', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2026-02-23 09:43:16'],
            ['id' => 19, 'folio' => 'REC-000019', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-01-19 09:43:16'],
            ['id' => 20, 'folio' => 'REC-000020', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2026-01-20 09:43:16'],
            ['id' => 21, 'folio' => 'REC-000021', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2026-01-23 09:43:16'],
            ['id' => 22, 'folio' => 'REC-000022', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2026-03-03 09:43:16'],
            ['id' => 23, 'folio' => 'REC-000023', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2025-12-29 09:43:16'],
            ['id' => 24, 'folio' => 'REC-000024', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-03-20 09:43:16'],
            ['id' => 25, 'folio' => 'REC-000025', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-02-23 09:43:16'],
            ['id' => 26, 'folio' => 'REC-000026', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-02-19 09:43:16'],
            ['id' => 27, 'folio' => 'REC-000027', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-02-04 09:43:16'],
            ['id' => 28, 'folio' => 'REC-000028', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2025-12-28 09:43:16'],
            ['id' => 29, 'folio' => 'REC-000029', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-01-13 09:43:16'],
            ['id' => 30, 'folio' => 'REC-000030', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-02-11 09:43:16'],
            ['id' => 31, 'folio' => 'REC-000031', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-01-05 09:43:16'],
            ['id' => 32, 'folio' => 'REC-000032', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2026-02-01 09:43:16'],
            ['id' => 33, 'folio' => 'REC-000033', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-02-21 09:43:16'],
            ['id' => 34, 'folio' => 'REC-000034', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2026-02-06 09:43:16'],
            ['id' => 35, 'folio' => 'REC-000035', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-03-04 09:43:16'],
            ['id' => 36, 'folio' => 'REC-000036', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2026-03-16 09:43:16'],
            ['id' => 37, 'folio' => 'REC-000037', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2025-12-26 09:43:16'],
            ['id' => 38, 'folio' => 'REC-000038', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2026-01-05 09:43:16'],
            ['id' => 39, 'folio' => 'REC-000039', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'pendiente', 'creado_en' => '2026-01-25 09:43:16'],
            ['id' => 40, 'folio' => 'REC-000040', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => 1, 'estado' => 'entregada', 'creado_en' => '2025-12-31 09:43:16'],
            ['id' => 41, 'folio' => 'REC-000041', 'consulta_id' => 17, 'doctor_id' => 1, 'paciente_id' => 12, 'farmacia_id' => null, 'estado' => 'pendiente', 'creado_en' => null],
            ['id' => 42, 'folio' => 'REC-000042', 'consulta_id' => 19, 'doctor_id' => 1, 'paciente_id' => 103, 'farmacia_id' => null, 'estado' => 'pendiente', 'creado_en' => null],
            ['id' => 43, 'folio' => 'REC-000043', 'consulta_id' => 21, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => null, 'estado' => 'pendiente', 'creado_en' => null],
            ['id' => 44, 'folio' => 'REC-000044', 'consulta_id' => 22, 'doctor_id' => 1, 'paciente_id' => 104, 'farmacia_id' => null, 'estado' => 'pendiente', 'creado_en' => null],
            ['id' => 45, 'folio' => 'REC-000045', 'consulta_id' => 23, 'doctor_id' => 1, 'paciente_id' => 104, 'farmacia_id' => null, 'estado' => 'pendiente', 'creado_en' => null],
            ['id' => 46, 'folio' => 'REC-000046', 'consulta_id' => 24, 'doctor_id' => 1, 'paciente_id' => 2, 'farmacia_id' => null, 'estado' => 'pendiente', 'creado_en' => null],
            ['id' => 47, 'folio' => 'REC-000047', 'consulta_id' => 25, 'doctor_id' => 1, 'paciente_id' => 104, 'farmacia_id' => null, 'estado' => 'pendiente', 'creado_en' => '2026-04-01 10:13:15'],
            ['id' => 48, 'folio' => 'REC-000048', 'consulta_id' => 26, 'doctor_id' => 1, 'paciente_id' => 2, 'farmacia_id' => null, 'estado' => 'pendiente', 'creado_en' => '2026-04-14 04:40:38'],
            ['id' => 49, 'folio' => 'REC-000049', 'consulta_id' => 27, 'doctor_id' => 1, 'paciente_id' => 103, 'farmacia_id' => null, 'estado' => 'pendiente', 'creado_en' => '2026-04-14 05:01:14'],
            ['id' => 50, 'folio' => 'REC-000050', 'consulta_id' => 28, 'doctor_id' => 1, 'paciente_id' => 103, 'farmacia_id' => null, 'estado' => 'entregado', 'creado_en' => '2026-04-16 23:23:19'],
            ['id' => 51, 'folio' => 'REC-000051', 'consulta_id' => 29, 'doctor_id' => 1, 'paciente_id' => 2, 'farmacia_id' => null, 'estado' => 'pendiente', 'creado_en' => '2026-04-16 23:56:42'],
            ['id' => 52, 'folio' => 'REC-000052', 'consulta_id' => 30, 'doctor_id' => 1, 'paciente_id' => 1, 'farmacia_id' => null, 'estado' => 'pendiente', 'creado_en' => '2026-04-17 00:42:12'],
            ['id' => 53, 'folio' => 'REC-000053', 'consulta_id' => 31, 'doctor_id' => 26, 'paciente_id' => 105, 'farmacia_id' => null, 'estado' => 'entregado', 'creado_en' => '2026-04-17 02:54:02'],
            ['id' => 54, 'folio' => 'REC-000054', 'consulta_id' => 32, 'doctor_id' => 1, 'paciente_id' => 106, 'farmacia_id' => null, 'estado' => 'entregado', 'creado_en' => '2026-07-19 03:32:07'],
            ['id' => 55, 'folio' => 'REC-000055', 'consulta_id' => 33, 'doctor_id' => 28, 'paciente_id' => 107, 'farmacia_id' => null, 'estado' => 'pendiente', 'creado_en' => '2026-07-28 04:24:03'],
            ['id' => 56, 'folio' => 'REC-000056', 'consulta_id' => 34, 'doctor_id' => 28, 'paciente_id' => 108, 'farmacia_id' => null, 'estado' => 'pendiente', 'creado_en' => '2026-09-19 06:21:20'],
            ['id' => 57, 'folio' => 'REC-000057', 'consulta_id' => 36, 'doctor_id' => 28, 'paciente_id' => 109, 'farmacia_id' => null, 'estado' => 'entregado', 'creado_en' => '2026-10-10 07:38:31'],
            ['id' => 59, 'folio' => 'REC-000059', 'consulta_id' => null, 'doctor_id' => 15, 'paciente_id' => 6, 'farmacia_id' => null, 'estado' => 'pendiente', 'creado_en' => '2026-10-16 22:42:57'],
            ['id' => 60, 'folio' => 'REC-000060', 'consulta_id' => null, 'doctor_id' => 11, 'paciente_id' => 6, 'farmacia_id' => null, 'estado' => 'pendiente', 'creado_en' => '2026-10-16 23:52:44'],
            ['id' => 61, 'folio' => 'REC-000061', 'consulta_id' => null, 'doctor_id' => 1, 'paciente_id' => 10, 'farmacia_id' => null, 'estado' => 'pendiente', 'creado_en' => '2026-10-17 04:56:13'],
            ['id' => 62, 'folio' => 'REC-000062', 'consulta_id' => 37, 'doctor_id' => 28, 'paciente_id' => 107, 'farmacia_id' => null, 'estado' => 'pendiente', 'creado_en' => '2026-12-01 23:45:36'],
        ];

        foreach (array_chunk($rows, 50) as $chunk) {
            DB::table('recetas')->insert($chunk);
        }
    }
}
