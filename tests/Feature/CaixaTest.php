<?php

namespace Tests\Feature;

use App\Models\Recebimento;
use App\Models\Venda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaixaTest extends TestCase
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

    public function test_caixa_mostra_totais_por_forma_de_pagamento_no_dia_selecionado(): void
    {
        $this->criarVenda(100, [
            ['data' => '2026-08-01', 'hora' => '10:00:00', 'valor' => 60, 'forma_pagamento' => 'Dinheiro', 'automatico' => true],
            ['data' => '2026-08-01', 'hora' => '10:00:00', 'valor' => 40, 'forma_pagamento' => 'PIX', 'automatico' => true],
        ]);

        $this->criarVenda(200, [
            ['data' => '2026-08-02', 'hora' => '11:00:00', 'valor' => 200, 'forma_pagamento' => 'Cartão Crédito', 'automatico' => true],
        ]);

        $response = $this->get('/caixa?data=2026-08-01');

        $response->assertOk();
        $response->assertSee('DINHEIRO');
        $response->assertSee('R$ 60,00');
        $response->assertSee('PIX');
        $response->assertSee('R$ 40,00');
        $response->assertSee('TOTAL RECEBIDO NO DIA');
        $response->assertSee('R$ 100,00');
        $response->assertDontSee('R$ 200,00');
    }

    public function test_caixa_mostra_total_vendido_e_total_das_notas_do_dia(): void
    {
        // Venda quitada no dia: entra no total vendido, mas não nas notas.
        $this->criarVenda(100, [
            ['data' => '2026-08-01', 'hora' => '10:00:00', 'valor' => 100, 'forma_pagamento' => 'Dinheiro', 'automatico' => true],
        ]);

        // Venda parcial: total vendido entra 100%, nota entra o saldo (70).
        $this->criarVenda(150, [
            ['data' => '2026-08-01', 'hora' => '10:00:00', 'valor' => 80, 'forma_pagamento' => 'Dinheiro', 'automatico' => true],
        ]);

        // Venda pendente: nota entra o total (50).
        $this->criarVenda(50, []);

        $response = $this->get('/caixa?data=2026-08-01');

        $response->assertOk();
        $response->assertSee('TOTAL VENDIDO NO DIA');
        $response->assertSee('TOTAL DAS NOTAS');
        // Total vendido = 100 + 150 + 50 = 300
        $response->assertSee('R$ 300,00');
        // Total das notas = 70 (parcial) + 50 (pendente) = 120
        $response->assertSee('R$ 120,00');
    }

    public function test_caixa_sem_recebimentos_mostra_totais_zero(): void
    {
        $response = $this->get('/caixa?data=2026-08-05');

        $response->assertOk();
        $response->assertSee('Nenhum recebimento registrado');
        $response->assertSee('R$ 0,00');
    }

    public function test_caixa_padrao_usa_dia_atual(): void
    {
        $response = $this->get('/caixa');

        $response->assertOk();
        $response->assertSee('TOTAL RECEBIDO NO DIA');
    }
}
