<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dominio_materias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('materia_id')->constrained('materias')->cascadeOnDelete();
            $table->unsignedInteger('qtd_erros')->default(0);
            $table->unsignedInteger('qtd_acertos')->default(0);
            $table->unsignedInteger('total_questoes_materia')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'materia_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dominio_materias');
    }
};
