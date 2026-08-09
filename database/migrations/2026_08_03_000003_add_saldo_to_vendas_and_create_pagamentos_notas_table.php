<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendas', function (Blueprint $table) {
            $table->decimal('saldo_nota', 10, 2)->nullable()->after('total');
        });

        // Notas criadas antes desta atualização passam a ter o valor total como saldo pendente.
        DB::table('vendas')
            ->where('forma_pagamento', 'Nota')
            ->update(['saldo_nota' => DB::raw('total')]);

        Schema::create('pagamentos_notas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venda_id')->constrained('vendas')->cascadeOnDelete();
            $table->decimal('valor', 10, 2);
            $table->string('forma_pagamento');
            $table->date('data');
            $table->time('hora');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagamentos_notas');

        Schema::table('vendas', function (Blueprint $table) {
            $table->dropColumn('saldo_nota');
        });
    }
};
