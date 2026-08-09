<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tipo da venda: AVISTA (pago na hora) ou APRAZO (fiado/nota).
        Schema::table('vendas', function (Blueprint $table) {
            $table->string('tipo')->default('AVISTA')->after('forma_pagamento');
        });

        DB::table('vendas')->where('forma_pagamento', 'Nota')->update(['tipo' => 'APRAZO']);

        // Tabela única de recebimentos (entrada de dinheiro referente à venda).
        Schema::create('recebimentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('venda_id')->constrained('vendas')->cascadeOnDelete();
            $table->date('data');
            $table->time('hora');
            $table->decimal('valor', 10, 2);
            $table->string('forma_pagamento');
            $table->string('observacao')->nullable();
            $table->timestamps();
        });

        // Migra os pagamentos de nota existentes para a nova tabela de recebimentos.
        if (Schema::hasTable('pagamentos_notas')) {
            $pagamentos = DB::table('pagamentos_notas')->get(['venda_id', 'valor', 'forma_pagamento', 'data', 'hora', 'created_at', 'updated_at']);

            foreach ($pagamentos as $pagamento) {
                DB::table('recebimentos')->insert([
                    'venda_id' => $pagamento->venda_id,
                    'data' => $pagamento->data,
                    'hora' => $pagamento->hora,
                    'valor' => $pagamento->valor,
                    'forma_pagamento' => $pagamento->forma_pagamento,
                    'observacao' => null,
                    'created_at' => $pagamento->created_at,
                    'updated_at' => $pagamento->updated_at,
                ]);
            }

            Schema::dropIfExists('pagamentos_notas');
        }

        // Vendas antigas "à vista" passam a ter o recebimento registrado na data da venda,
        // para que o histórico fique consistente com o novo fluxo financeiro.
        $agora = now();
        $vendasAVista = DB::table('vendas')->where('tipo', 'AVISTA')->get(['id', 'data', 'hora', 'forma_pagamento', 'total']);

        foreach ($vendasAVista as $venda) {
            DB::table('recebimentos')->insert([
                'venda_id' => $venda->id,
                'data' => $venda->data,
                'hora' => $venda->hora,
                'valor' => $venda->total,
                'forma_pagamento' => $venda->forma_pagamento,
                'observacao' => null,
                'created_at' => $agora,
                'updated_at' => $agora,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('recebimentos');

        Schema::table('vendas', function (Blueprint $table) {
            $table->dropColumn('tipo');
        });
    }
};
