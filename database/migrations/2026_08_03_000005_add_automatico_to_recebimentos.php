<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Marca o recebimento criado automaticamente no momento da venda à vista.
        // Assim a venda continua editável (o recebimento é ajustado junto),
        // e recebimentos registrados manualmente continuam bloqueando a edição.
        Schema::table('recebimentos', function (Blueprint $table) {
            $table->boolean('automatico')->default(false)->after('observacao');
        });

        // Recebimentos gerados junto com a venda à vista (mesma data/hora/valor da venda).
        DB::table('recebimentos')
            ->join('vendas', 'recebimentos.venda_id', '=', 'vendas.id')
            ->where('vendas.tipo', 'AVISTA')
            ->whereColumn('recebimentos.data', 'vendas.data')
            ->whereColumn('recebimentos.hora', 'vendas.hora')
            ->whereColumn('recebimentos.valor', 'vendas.total')
            ->update(['automatico' => true]);
    }

    public function down(): void
    {
        Schema::table('recebimentos', function (Blueprint $table) {
            $table->dropColumn('automatico');
        });
    }
};