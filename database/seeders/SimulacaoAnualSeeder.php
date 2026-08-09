<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\ItemVenda;
use App\Models\Produto;
use App\Models\Venda;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SimulacaoAnualSeeder extends Seeder
{
    private const ANO = 2026;

    private const MES_INICIO = 1;
    private const MES_FIM = 8;

    private const TOTAL_CLIENTES = 100;
    private const VENDAS_POR_MES = 100;

    private const FORMAS = ['Dinheiro', 'PIX', 'Cartão Débito', 'Cartão Crédito'];

    public function run(): void
    {
        mt_srand(2026);

        DB::transaction(function () {
            DB::table('itens_venda')->delete();
            DB::table('recebimentos')->delete();
            DB::table('vendas')->delete();
            DB::table('clientes')->delete();

            $clientes = $this->criarClientes();
            $produtos = Produto::all()->keyBy('codigo');
            $this->preencherValorUnitario($produtos);

            $contador = 0;
            foreach (range(self::MES_INICIO, self::MES_FIM) as $mes) {
                for ($i = 0; $i < self::VENDAS_POR_MES; $i++) {
                    $this->criarVenda($mes, $clientes, $produtos);
                    $contador++;
                }
            }

            $this->command?->info("Simulação criada: " . count($clientes) . " clientes e {$contador} vendas em " . self::ANO . '.');
        });
    }

    private function criarClientes(): array
    {
        $nomes = ['João', 'Maria', 'Pedro', 'Ana', 'Carlos', 'Juliana', 'Paulo', 'Fernanda', 'Lucas', 'Camila', 'Rafael', 'Beatriz', 'Diego', 'Larissa', 'Marcos', 'Patrícia', 'Bruno', 'Vanessa', 'Gabriel', 'Amanda', 'Rodrigo', 'Roberta', 'Felipe', 'Natália', 'Thiago', 'Renata', 'André', 'Carolina', 'Eduardo', 'Aline', 'Gustavo', 'Priscila', 'Ricardo', 'Simone', 'Vinícius', 'Letícia', 'Henrique', 'Sabrina', 'Igor', 'Isabela'];
        $sobrenomes = ['Silva', 'Santos', 'Oliveira', 'Souza', 'Pereira', 'Costa', 'Rodrigues', 'Almeida', 'Nascimento', 'Lima', 'Araújo', 'Fernandes', 'Carvalho', 'Gomes', 'Martins', 'Rocha', 'Ribeiro', 'Moreira', 'Barbosa', 'Cardoso', 'Teixeira', 'Melo', 'Correia', 'Ferreira'];
        $ruas = ['Rua das Flores', 'Av. Brasil', 'Rua 7 de Setembro', 'Rua do Comércio', 'Av. Central', 'Rua São João', 'Rua da Paz', 'Av. das Palmeiras'];

        $clientes = [];
        $cpfsUsados = [];
        $totalNomes = count($nomes);

        for ($i = 0; $i < self::TOTAL_CLIENTES; $i++) {
            do {
                $cpf = $this->gerarCpf();
            } while (isset($cpfsUsados[$cpf]));
            $cpfsUsados[$cpf] = true;

            $clientes[] = Cliente::create([
                'cpf' => $cpf,
                'nome' => $nomes[$i % $totalNomes],
                'sobrenome' => $sobrenomes[intdiv($i, $totalNomes) % count($sobrenomes)],
                'telefone' => $this->gerarTelefone(),
                'endereco' => $ruas[array_rand($ruas)],
                'numero' => (string) mt_rand(10, 999),
            ]);
        }

        return $clientes;
    }

    private function preencherValorUnitario(Collection $produtos): void
    {
        foreach ($produtos as $produto) {
            $produto->update(['valor_unitario' => round(mt_rand(100, 18000) / 100, 2)]);
        }
    }

    private function criarVenda(int $mes, array $clientes, Collection $produtos): void
    {
        $diasDoMes = Carbon::create(self::ANO, $mes, 1)->daysInMonth;
        $data = Carbon::create(self::ANO, $mes, mt_rand(1, $diasDoMes));
        $hora = $this->horaAleatoria();

        $itens = $this->gerarItens($produtos);
        $subtotal = round(array_sum(array_column($itens, 'valor_total')), 2);
        $desconto = mt_rand(0, 4) === 0 ? round($subtotal * (mt_rand(2, 8) / 100), 2) : 0.0;
        $total = round($subtotal - $desconto, 2);

        $cliente = $clientes[array_rand($clientes)];
        $avista = mt_rand(1, 100) <= 68;

        $venda = Venda::create([
            'data' => $data->toDateString(),
            'hora' => $hora,
            'cliente' => $cliente->nome_completo,
            'contato' => $cliente->telefone,
            'forma_pagamento' => $avista ? $this->formaDaVendaAVista() : 'A prazo',
            'tipo' => $avista ? Venda::TIPO_AVISTA : Venda::TIPO_APRAZO,
            'subtotal' => $subtotal,
            'desconto' => $desconto,
            'total' => $total,
            'saldo_nota' => $avista ? null : $total,
        ]);

        foreach ($itens as $item) {
            ItemVenda::create([
                'id_venda' => $venda->id,
                'produto' => $item['produto'],
                'quantidade' => $item['quantidade'],
                'valor_unitario' => $item['valor_unitario'],
                'valor_total' => $item['valor_total'],
            ]);
        }

        if ($avista) {
            $this->receberAVista($venda, $total, $data, $hora);
        } else {
            $this->receberAPrazo($venda, $total, $data);
        }
    }

    private function gerarItens(Collection $produtos): array
    {
        $codigos = $produtos->keys()->toArray();
        $escolhidos = [];
        $quantidadeItens = mt_rand(1, 5);
        $itens = [];

        while (count($escolhidos) < $quantidadeItens) {
            $codigo = $codigos[array_rand($codigos)];
            if (in_array($codigo, $escolhidos, true)) {
                continue;
            }

            $escolhidos[] = $codigo;
            $quantidade = mt_rand(1, 8);
            $valorUnitario = (float) $produtos[$codigo]->valor_unitario;

            $itens[] = [
                'produto' => $codigo,
                'quantidade' => $quantidade,
                'valor_unitario' => $valorUnitario,
                'valor_total' => round($quantidade * $valorUnitario, 2),
            ];
        }

        return $itens;
    }

    private function receberAVista(Venda $venda, float $total, Carbon $data, string $hora): void
    {
        if (mt_rand(1, 100) <= 20) {
            $primeira = round($total / 2, 2);
            $segunda = round($total - $primeira, 2);
            $formas = array_rand(self::FORMAS, 2);

            $venda->recebimentos()->create([
                'data' => $data->toDateString(),
                'hora' => $hora,
                'valor' => $primeira,
                'forma_pagamento' => self::FORMAS[$formas[0]],
                'observacao' => null,
                'automatico' => true,
            ]);
            $venda->recebimentos()->create([
                'data' => $data->toDateString(),
                'hora' => $hora,
                'valor' => $segunda,
                'forma_pagamento' => self::FORMAS[$formas[1]],
                'observacao' => null,
                'automatico' => true,
            ]);
        } else {
            $venda->recebimentos()->create([
                'data' => $data->toDateString(),
                'hora' => $hora,
                'valor' => $total,
                'forma_pagamento' => self::FORMAS[array_rand(self::FORMAS)],
                'observacao' => null,
                'automatico' => true,
            ]);
        }
    }

    private function receberAPrazo(Venda $venda, float $total, Carbon $data): void
    {
        $chance = mt_rand(1, 100);
        $pagos = [];

        if ($chance <= 40) {
            $pagos = $this->parcelar($total, $data, mt_rand(1, 3));
        } elseif ($chance <= 75) {
            $parcial = round($total * (mt_rand(30, 80) / 100), 2);
            $pagos = $this->parcelar($parcial, $data, mt_rand(1, 2));
        }

        foreach ($pagos as $pagamento) {
            $venda->recebimentos()->create([
                'data' => $pagamento['data']->toDateString(),
                'hora' => $this->horaAleatoria(),
                'valor' => $pagamento['valor'],
                'forma_pagamento' => $pagamento['forma'],
                'observacao' => null,
                'automatico' => false,
            ]);
        }

        $recebido = round(array_sum(array_column($pagos, 'valor')), 2);
        $venda->update(['saldo_nota' => round($total - $recebido, 2)]);
    }

    private function parcelar(float $valor, Carbon $dataVenda, int $partes): array
    {
        $partes = max(1, min(4, $partes));
        $parcelas = [];
        $restante = $valor;
        $limite = Carbon::create(self::ANO, 12, 31);

        for ($i = 0; $i < $partes; $i++) {
            $pagamento = $i === $partes - 1 ? $restante : round($restante / ($partes - $i), 2);
            $restante = round($restante - $pagamento, 2);

            $dataPagamento = $dataVenda->copy()->addDays(mt_rand(5, 25) + $i * mt_rand(15, 25));
            if ($dataPagamento->gt($limite)) {
                $dataPagamento = $limite->copy();
            }

            $parcelas[] = [
                'data' => $dataPagamento,
                'valor' => $pagamento,
                'forma' => self::FORMAS[array_rand(self::FORMAS)],
            ];
        }

        return $parcelas;
    }

    private function formaDaVendaAVista(): string
    {
        if (mt_rand(1, 100) <= 20) {
            return 'Combinado';
        }

        return self::FORMAS[array_rand(self::FORMAS)];
    }

    private function horaAleatoria(): string
    {
        return sprintf('%02d:%02d:%02d', mt_rand(8, 19), mt_rand(0, 59), 0);
    }

    private function gerarCpf(): string
    {
        return mt_rand(100, 999) . mt_rand(100, 999) . mt_rand(100, 999) . mt_rand(10, 99);
    }

    private function gerarTelefone(): string
    {
        return mt_rand(11, 19) . '9' . mt_rand(1000, 9999) . mt_rand(1000, 9999);
    }
}
