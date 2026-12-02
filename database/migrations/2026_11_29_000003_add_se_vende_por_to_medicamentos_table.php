<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('medicamentos', 'se_vende_por')) {
            Schema::table('medicamentos', function (Blueprint $table) {
                $table->enum('se_vende_por', ['pieza', 'envase'])
                    ->default('envase')
                    ->after('presentacion');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('medicamentos', 'se_vende_por')) {
            Schema::table('medicamentos', function (Blueprint $table) {
                $table->dropColumn('se_vende_por');
            });
        }
    }
};
