<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Produto;
use App\Models\Recebimento;
use App\Models\Venda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagamentosMultiplosTest extends TestCase
{
    use RefreshDatabase;

    private function criarClienteEProduto(): void
    {
        Cliente::create([
            'nome' => 'Ana',
            'sobrenome' => 'Silva',
            'telefone' => '11987654321',
            'cpf' => '12345678909',
        ]);

        Produto::where('codigo', 'C1')->update(['estoque' => 10]);
    }

    private function payloadVenda(float $total, array $pagamentos, array $extra = []): array
    {
        return array_merge([
            'cliente_id' => 1,
            'cliente' => 'Ana Silva',
            'contato' => '11987654321',
            'subtotal' => $total,
            'desconto' => 0,
            'total' => $total,
            'pagamentos' => $pagamentos,
            'itens' => [
                ['produto' => 'C1', 'quantidade' => 1, 'valor_unitario' => $total, 'valor_total' => $total],
            ],
        ], $extra);
    }

    public function test_venda_quitada_avista_com_pagamentos_multiplos(): void
    {
        $this->criarClienteEProduto();

        $response = $this->postJson('/venda', $this->payloadVenda(100, [
            ['forma_pagamento' => 'Dinheiro', 'valor' => 50],
            ['forma_pagamento' => 'PIX', 'valor' => 10],
            ['forma_pagamento' => 'Cartão Débito', 'valor' => 40],
        ]));

        $response->assertStatus(200)->assertJson(['success' => true]);

        $venda = Venda::first();
        $this->assertSame(Venda::TIPO_AVISTA, $venda->tipo);
        $this->assertSame('Combinado', $venda->forma_pagamento);
        $this->assertSame(3, $venda->recebimentos()->count());
        $this->assertTrue($venda->recebimentos()->where('automatico', true)->get()->every(fn ($r) => $r->automatico));
        $this->assertSame(50.0, (float) $venda->recebimentos()->where('forma_pagamento', 'Dinheiro')->first()->valor);
        $this->assertSame(10.0, (float) $venda->recebimentos()->where('forma_pagamento', 'PIX')->first()->valor);
        $this->assertSame(Venda::STATUS_QUITADA, $venda->status);
        $this->assertSame(0.0, $venda->saldo);
    }

    public function test_venda_parcial_com_pagamentos_e_resto_a_prazo(): void
    {
        $this->criarClienteEProduto();

        $response = $this->postJson('/venda', $this->payloadVenda(100, [
            ['forma_pagamento' => 'Dinheiro', 'valor' => 50],
            ['forma_pagamento' => 'PIX', 'valor' => 10],
            ['forma_pagamento' => 'Cartão Crédito', 'valor' => 20],
        ]));

        $response->assertStatus(200)->assertJson(['success' => true]);

        $venda = Venda::first();
        $this->assertSame(Venda::TIPO_APRAZO, $venda->tipo);
        $this->assertSame('A prazo', $venda->forma_pagamento);
        $this->assertSame(3, $venda->recebimentos()->count());
        $this->assertSame(Venda::STATUS_PARCIAL, $venda->status);
        $this->assertSame(80.0, $venda->recebido);
        $this->assertSame(20.0, $venda->saldo);
    }

    public function test_venda_sem_pagamentos_fica_toda_a_prazo(): void
    {
        $this->criarClienteEProduto();

        $response = $this->postJson('/venda', $this->payloadVenda(100, []));

        $response->assertStatus(200)->assertJson(['success' => true]);

        $venda = Venda::first();
        $this->assertSame(Venda::TIPO_APRAZO, $venda->tipo);
        $this->assertSame(0, $venda->recebimentos()->count());
        $this->assertSame(Venda::STATUS_PENDENTE, $venda->status);
        $this->assertSame(100.0, $venda->saldo);
    }

    public function test_pagamentos_que_ultrapassam_total_sem_dinheiro_sao_rejeitados(): void
    {
        $this->criarClienteEProduto();

        $response = $this->postJson('/venda', $this->payloadVenda(100, [
            ['forma_pagamento' => 'PIX', 'valor' => 70],
            ['forma_pagamento' => 'Cartão Crédito', 'valor' => 40],
        ]));

        $response->assertStatus(422);
        $this->assertSame(0, Venda::count());
    }

    public function test_pagamento_em_dinheiro_acima_do_total_gera_troco(): void
    {
        $this->criarClienteEProduto();

        $response = $this->postJson('/venda', $this->payloadVenda(80, [
            ['forma_pagamento' => 'Dinheiro', 'valor' => 100],
        ]));

        $response->assertStatus(200)->assertJsonFragment([
            'success' => true,
        ]);

        $data = $response->json();
        $this->assertStringContainsString('Troco', $data['message']);

        $venda = Venda::first();
        $this->assertEquals(80, $venda->total);
        $this->assertSame(Venda::TIPO_AVISTA, $venda->tipo);
        $this->assertSame(1, $venda->recebimentos()->count());
        $this->assertEquals(80, $venda->recebimentos()->first()->valor);
    }

    public function test_linha_de_pagamento_vazia_e_ignorada(): void
    {
        $this->criarClienteEProduto();

        $response = $this->postJson('/venda', $this->payloadVenda(100, [
            ['forma_pagamento' => 'Dinheiro', 'valor' => 0],
            ['forma_pagamento' => 'PIX', 'valor' => 100],
        ]));

        $response->assertStatus(200)->assertJson(['success' => true]);

        $venda = Venda::first();
        $this->assertSame(Venda::TIPO_AVISTA, $venda->tipo);
        $this->assertSame(1, $venda->recebimentos()->count());
        $this->assertSame('PIX', $venda->recebimentos()->first()->forma_pagamento);
    }

    public function test_transferencia_nao_e_mais_forma_de_pagamento(): void
    {
        $this->criarClienteEProduto();
        $this->assertFalse(in_array('Transferência', Recebimento::FORMAS_PAGAMENTO));

        $response = $this->postJson('/venda', $this->payloadVenda(100, [
            ['forma_pagamento' => 'Transferência', 'valor' => 100],
        ]));

        $response->assertStatus(422);
    }

    public function test_edicao_recria_os_recebimentos_automaticos(): void
    {
        $this->criarClienteEProduto();

        $this->postJson('/venda', $this->payloadVenda(100, [
            ['forma_pagamento' => 'Dinheiro', 'valor' => 100],
        ]));

        $venda = Venda::first();

        $response = $this->putJson('/venda/' . $venda->id, $this->payloadVenda(100, [
            ['forma_pagamento' => 'Dinheiro', 'valor' => 50],
            ['forma_pagamento' => 'Cartão Crédito', 'valor' => 50],
        ]));

        $response->assertStatus(200)->assertJson(['success' => true]);

        $venda->refresh();
        $this->assertSame(2, $venda->recebimentos()->count());
        $this->assertSame(100.0, $venda->recebido);
        $this->assertTrue($venda->recebimentos()->where('automatico', true)->get()->every(fn ($r) => $r->automatico));

        $response = $this->putJson('/venda/' . $venda->id, $this->payloadVenda(100, []));

        $response->assertStatus(200)->assertJson(['success' => true]);

        $venda->refresh();
        $this->assertSame(Venda::TIPO_APRAZO, $venda->tipo);
        $this->assertSame(0, $venda->recebimentos()->count());
        $this->assertSame(Venda::STATUS_PENDENTE, $venda->status);
    }
}
