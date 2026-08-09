<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produtos', function (Blueprint $table) {
            $table->id();
            $table->string('codigo')->unique();
            $table->integer('estoque')->default(0);
            $table->timestamps();
        });

        // Produtos fixos do PDV (C1..C100), todos com estoque inicial zerado.
        $rows = [];
        for ($i = 1; $i <= 100; $i++) {
            $rows[] = ['codigo' => 'C' . $i, 'estoque' => 0];
        }
        DB::table('produtos')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('produtos');
    }
};
