<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Lista exata dos nomes conforme aparecem na imagem
        $materiasAntigas = [
            'Conhecimentos Específicos',
            'Conhecimentos Específicos - Arquitetura e Infraestrutura',
            'Conhecimentos Específicos - Banco de Dados e Programação',
            'Conhecimentos Específicos - Desenvolvimento e Arquitetura',
            'Conhecimentos Específicos - Governança, Segurança e Gestão'
        ];

        // Executa o update na tabela. 
        // Substitua 'materias' pelo nome real da sua tabela (ex: 'subjects', 'disciplinas', etc.)
        DB::table('materias')
            ->whereIn('nome', $materiasAntigas)
            ->update(['nome' => 'Tecnologia da Informação']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Como é um update que consolida vários registros em um só, 
        // o rollback exato (voltar os nomes originais) é impossível de ser feito automaticamente 
        // sem saber quais registros eram quais antes.
        // Geralmente, deixamos o down vazio ou colocamos um aviso.
        
        // Opcional: Se você quiser reverter todos os 'Tecnologia da Informação' para o genérico:
        // DB::table('materias')
        //     ->where('name', 'Tecnologia da Informação')
        //     ->update(['name' => 'Conhecimentos Específicos']);
    }
};