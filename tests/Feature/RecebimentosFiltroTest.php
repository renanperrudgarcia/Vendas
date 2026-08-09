<?php

namespace Tests\Feature;

use App\Models\Recebimento;
use App\Models\Venda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecebimentosFiltroTest extends TestCase
{
    use RefreshDatabase;

    private function criarVenda(float $total, array $recebimentos): Venda
    {
        $venda = Venda::create([
            'data' => '2026-08-01',
            'hora' => '10:00:00',
            'cliente' => 'Maria Silva',
            'contato' => null,
            'forma_pagamento' => 'Combinado',
            'tipo' => Venda::TIPO_AVISTA,
            'subtotal' => $total,
            'desconto' => 0,
            'total' => $total,
            'saldo_nota' => 0,
        ]);

        foreach ($recebimentos as $recebimento) {
            $venda->recebimentos()->create($recebimento);
        }

        return $venda;
    }

    public function test_filtro_por_forma_de_pagamento_mostra_apenas_vendas_com_aquela_forma(): void
    {
        $this->criarVenda(100, [
            ['data' => '2026-08-01', 'hora' => '10:00:00', 'valor' => 60, 'forma_pagamento' => 'Dinheiro', 'automatico' => true],
            ['data' => '2026-08-01', 'hora' => '10:00:00', 'valor' => 40, 'forma_pagamento' => 'PIX', 'automatico' => true],
        ]);
        $this->criarVenda(200, [
            ['data' => '2026-08-01', 'hora' => '11:00:00', 'valor' => 200, 'forma_pagamento' => 'Cartão Crédito', 'automatico' => true],
        ]);

        $response = $this->get('/recebimentos?forma_pagamento=PIX');

        $response->assertOk();
        $response->assertSee('#1');
        $response->assertDontSee('#2');
        $response->assertSee('PIX');
        $response->assertDontSee('CARTÃO CRÉDITO');
    }
}
