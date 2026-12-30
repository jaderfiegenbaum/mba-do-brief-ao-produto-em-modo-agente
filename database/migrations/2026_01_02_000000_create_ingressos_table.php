<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingressos', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('evento_id');
            $table->foreignId('comprador_id')->nullable()->index()->constrained('users');
            $table->string('comprador_email');
            $table->string('codigo')->unique();
            $table->enum('status', ['pending', 'confirmed', 'declined', 'cancelled', 'refunded'])->default('pending');
            $table->integer('preco_centavos');
            $table->dateTime('utilizado_em')->nullable();
            // Com frações de segundo, compras seguidas mantêm a ordem na lista.
            $table->timestamps(6);

            $table->foreign('evento_id')->references('id')->on('eventos');
            $table->index(['evento_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingressos');
    }
};
