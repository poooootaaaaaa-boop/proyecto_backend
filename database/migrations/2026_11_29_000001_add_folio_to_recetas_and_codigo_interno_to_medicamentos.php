<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('recetas', 'folio')) {
            Schema::table('recetas', function (Blueprint $table) {
                $table->string('folio', 20)->nullable();
            });
        }

        if (!Schema::hasColumn('medicamentos', 'codigo_interno')) {
            Schema::table('medicamentos', function (Blueprint $table) {
                $table->string('codigo_interno', 20)->nullable();
            });
        }

        DB::table('recetas')->whereNull('folio')->orderBy('id')->chunkById(500, function ($recetas) {
            foreach ($recetas as $receta) {
                DB::table('recetas')
                    ->where('id', $receta->id)
                    ->whereNull('folio')
                    ->update(['folio' => 'REC-' . str_pad((string) $receta->id, 6, '0', STR_PAD_LEFT)]);
            }
        });

        DB::table('medicamentos')->whereNull('codigo_interno')->orderBy('id')->chunkById(500, function ($medicamentos) {
            foreach ($medicamentos as $medicamento) {
                DB::table('medicamentos')
                    ->where('id', $medicamento->id)
                    ->whereNull('codigo_interno')
                    ->update(['codigo_interno' => 'PROD' . str_pad((string) $medicamento->id, 3, '0', STR_PAD_LEFT)]);
            }
        });

        if (!Schema::hasIndex('recetas', ['folio'], 'unique')) {
            Schema::table('recetas', function (Blueprint $table) {
                $table->unique('folio', 'recetas_folio_unique');
            });
        }

        if (!Schema::hasIndex('medicamentos', ['codigo_interno'], 'unique')) {
            Schema::table('medicamentos', function (Blueprint $table) {
                $table->unique('codigo_interno', 'medicamentos_codigo_interno_unique');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('recetas') && Schema::hasIndex('recetas', 'recetas_folio_unique', 'unique')) {
            Schema::table('recetas', function (Blueprint $table) {
                $table->dropUnique('recetas_folio_unique');
            });
        }

        if (Schema::hasTable('medicamentos') && Schema::hasIndex('medicamentos', 'medicamentos_codigo_interno_unique', 'unique')) {
            Schema::table('medicamentos', function (Blueprint $table) {
                $table->dropUnique('medicamentos_codigo_interno_unique');
            });
        }

        if (Schema::hasColumn('recetas', 'folio')) {
            Schema::table('recetas', function (Blueprint $table) {
                $table->dropColumn('folio');
            });
        }

        if (Schema::hasColumn('medicamentos', 'codigo_interno')) {
            Schema::table('medicamentos', function (Blueprint $table) {
                $table->dropColumn('codigo_interno');
            });
        }
    }
};
