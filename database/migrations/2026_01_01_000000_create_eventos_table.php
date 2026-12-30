<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('organizador_id')->index()->constrained('users');
            $table->string('nome', 150);
            $table->dateTime('inicio');
            $table->string('local', 150);
            $table->integer('lotacao');
            $table->integer('preco_centavos');
            $table->enum('situacao', ['rascunho', 'publicado', 'cancelado'])->default('rascunho');
            $table->timestamps();
        });

        DB::statement('alter table eventos add constraint eventos_lotacao_minima check (lotacao >= 1)');
        DB::statement('alter table eventos add constraint eventos_preco_minimo check (preco_centavos >= 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos');
    }
};
