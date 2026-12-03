<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('metas_aprovacao', function (Blueprint $table) {
            $table->unsignedBigInteger('cargo_id')->nullable()->change();
            $table->foreignId('banca_id')
                ->nullable()
                ->after('cargo_id')
                ->constrained('bancas')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('metas_aprovacao', function (Blueprint $table) {
            $table->unsignedBigInteger('cargo_id')->nullable(false)->change();
            $table->dropForeign(['banca_id']);
            $table->dropColumn('banca_id');
        });
    }
};
