<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVendaRequest;
use App\Models\Cliente;
use App\Models\ItemVenda;
use App\Models\Produto;
use App\Models\Venda;
use App\Services\RecebimentoService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class VendaController extends Controller
{
    public function index()
    {
        $produtos = Produto::query()
            ->orderBy('id')
            ->get(['codigo', 'estoque', 'valor_unitario'])
            ->map(fn ($produto) => [
                'codigo' => $produto->codigo,
                'estoque' => (int) $produto->estoque,
                'valor_unitario' => $produto->valor_unitario !== null ? (float) $produto->valor_unitario : null,
            ])
            ->values();

        return view('venda.index', compact('produtos'));
    }

    public function edit($id)
    {
        $venda = Venda::with(['itens', 'recebimentos'])->findOrFail($id);

        if ($venda->recebimentosManuais()->exists()) {
            return redirect()
                ->route('vendas.index')
                ->with('erro', 'Esta venda possui recebimento(s) registrado(s) manualmente e não pode mais ser alterada. Se necessário, cancele a venda.');
        }

        $produtos = Produto::query()
            ->orderBy('id')
            ->get(['codigo', 'estoque', 'valor_unitario'])
            ->map(fn ($produto) => [
                'codigo' => $produto->codigo,
                'estoque' => (int) $produto->estoque,
                'valor_unitario' => $produto->valor_unitario !== null ? (float) $produto->valor_unitario : null,
            ])
            ->values();

        return view('venda.index', compact('venda', 'produtos'));
    }

    public function store(StoreVendaRequest $request, RecebimentoService $recebimentoService)
    {
        $validated = $request->validated();

        $desconto = $validated['desconto'] ?? 0;
        $totalCalculado = max(0, round((float) $validated['subtotal'] - $desconto, 2));

        if ($totalCalculado <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'O valor total da venda deve ser maior que zero.'
            ], 422);
        }

        $pagamentos = $this->normalizarPagamentos($validated['pagamentos'] ?? []);
        $totalPago = round(array_sum(array_column($pagamentos, 'valor')), 2);

        $troco = 0.0;
        if ($totalPago > $totalCalculado + 0.001) {
            $excedente = round($totalPago - $totalCalculado, 2);
            $totalDinheiro = round(array_sum(array_column(
                array_filter($pagamentos, fn ($p) => $p['forma_pagamento'] === 'Dinheiro'),
                'valor'
            )), 2);

            if ($excedente > $totalDinheiro + 0.001) {
                return response()->json([
                    'success' => false,
                    'message' => 'O excedente de R$ ' . number_format($excedente, 2, ',', '.')
                        . ' precisa ser coberto por pagamento em Dinheiro para gerar troco.'
                ], 422);
            }

            $troco = $excedente;
            $pagamentos = $this->aplicarTroco($pagamentos, $totalCalculado);
            $totalPago = round(array_sum(array_column($pagamentos, 'valor')), 2);
        }

        $tipo = $totalPago >= $totalCalculado - 0.001 ? Venda::TIPO_AVISTA : Venda::TIPO_APRAZO;
        $formaPagamento = $this->formaPagamentoDaVenda($pagamentos, $tipo);

        $clienteId = $validated['cliente_id'] ?? null;
        if (!$clienteId) {
            return response()->json([
                'success' => false,
                'message' => 'Selecione um cliente cadastrado na busca para finalizar a venda.'
            ], 422);
        }

        $cliente = Cliente::find($clienteId);
        if (!$cliente) {
            return response()->json([
                'success' => false,
                'message' => 'Cliente selecionado não encontrado no cadastro.'
            ], 422);
        }

        try {
            DB::transaction(function () use ($validated, $desconto, $totalCalculado, $tipo, $formaPagamento, $pagamentos, $recebimentoService, $cliente) {
                $this->baixarEstoque($validated['itens']);

                $now = Carbon::now('America/Sao_Paulo');

                $venda = Venda::create([
                    'data' => $now->toDateString(),
                    'hora' => $now->toTimeString(),
                    'cliente' => $cliente->nome_completo,
                    'contato' => $cliente->telefone,
                    'tipo' => $tipo,
                    'forma_pagamento' => $formaPagamento,
                    'subtotal' => $validated['subtotal'],
                    'desconto' => $desconto,
                    'total' => $totalCalculado,
                ]);

                foreach ($validated['itens'] as $item) {
                    ItemVenda::create([
                        'id_venda' => $venda->id,
                        'produto' => trim($item['produto']),
                        'quantidade' => $item['quantidade'],
                        'valor_unitario' => $item['valor_unitario'],
                        'valor_total' => $item['valor_total'],
                    ]);
                }

                if (!empty($pagamentos)) {
                    $recebimentoService->registrarPagamentosVenda($venda, $pagamentos);
                }
            });
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Venda finalizada com sucesso!'
                . ($troco > 0 ? ' Troco de R$ ' . number_format($troco, 2, ',', '.') . ' para o cliente.' : '')
        ]);
    }

    public function update(StoreVendaRequest $request, $id, RecebimentoService $recebimentoService)
    {
        $venda = Venda::findOrFail($id);

        if ($venda->recebimentosManuais()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Esta venda possui recebimento(s) registrado(s) manualmente e não pode mais ser alterada.',
            ], 422);
        }

        $validated = $request->validated();

        $desconto = $validated['desconto'] ?? 0;
        $totalCalculado = max(0, round((float) $validated['subtotal'] - $desconto, 2));

        if ($totalCalculado <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'O valor total da venda deve ser maior que zero.'
            ], 422);
        }

        $pagamentos = $this->normalizarPagamentos($validated['pagamentos'] ?? []);
        $totalPago = round(array_sum(array_column($pagamentos, 'valor')), 2);

        $troco = 0.0;
        if ($totalPago > $totalCalculado + 0.001) {
            $excedente = round($totalPago - $totalCalculado, 2);
            $totalDinheiro = round(array_sum(array_column(
                array_filter($pagamentos, fn ($p) => $p['forma_pagamento'] === 'Dinheiro'),
                'valor'
            )), 2);

            if ($excedente > $totalDinheiro + 0.001) {
                return response()->json([
                    'success' => false,
                    'message' => 'O excedente de R$ ' . number_format($excedente, 2, ',', '.')
                        . ' precisa ser coberto por pagamento em Dinheiro para gerar troco.'
                ], 422);
            }

            $troco = $excedente;
            $pagamentos = $this->aplicarTroco($pagamentos, $totalCalculado);
            $totalPago = round(array_sum(array_column($pagamentos, 'valor')), 2);
        }

        $tipo = $totalPago >= $totalCalculado - 0.001 ? Venda::TIPO_AVISTA : Venda::TIPO_APRAZO;
        $formaPagamento = $this->formaPagamentoDaVenda($pagamentos, $tipo);

        $clienteId = $validated['cliente_id'] ?? null;
        $cliente = $clienteId ? Cliente::find($clienteId) : null;
        if ($clienteId && !$cliente) {
            return response()->json([
                'success' => false,
                'message' => 'Cliente selecionado não encontrado no cadastro.'
            ], 422);
        }

        try {
            DB::transaction(function () use ($venda, $validated, $desconto, $totalCalculado, $tipo, $formaPagamento, $pagamentos, $recebimentoService, $cliente) {
                $itensAnteriores = $venda->itens()
                    ->get(['produto', 'quantidade'])
                    ->map(fn ($item) => ['produto' => $item->produto, 'quantidade' => $item->quantidade])
                    ->all();

                $this->restaurarEstoque($itensAnteriores);
                $this->baixarEstoque($validated['itens']);

                $clienteNome = $cliente ? $cliente->nome_completo : trim($validated['cliente'] ?? '');
                $clienteContato = $cliente ? $cliente->telefone : ($validated['contato'] ?? null);

                $venda->update([
                    'cliente' => $clienteNome,
                    'contato' => $clienteContato ? trim($clienteContato) : null,
                    'tipo' => $tipo,
                    'forma_pagamento' => $formaPagamento,
                    'subtotal' => $validated['subtotal'],
                    'desconto' => $desconto,
                    'total' => $totalCalculado,
                ]);

                $venda->itens()->delete();

                foreach ($validated['itens'] as $item) {
                    ItemVenda::create([
                        'id_venda' => $venda->id,
                        'produto' => trim($item['produto']),
                        'quantidade' => $item['quantidade'],
                        'valor_unitario' => $item['valor_unitario'],
                        'valor_total' => $item['valor_total'],
                    ]);
                }

                // Recebimentos gerados junto com a venda são recriados conforme os novos pagamentos.
                $venda->recebimentos()->where('automatico', true)->delete();
                if (!empty($pagamentos)) {
                    $recebimentoService->registrarPagamentosVenda($venda, $pagamentos);
                }
            });
        } catch (RuntimeException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Venda #' . $venda->id . ' atualizada com sucesso!'
                . ($troco > 0 ? ' Troco de R$ ' . number_format($troco, 2, ',', '.') . ' para o cliente.' : '')
        ]);
    }

    public function cancelar($id)
    {
        $venda = Venda::findOrFail($id);
        $numero = $venda->id;
        $cliente = $venda->cliente ?: 'não informado';

        DB::transaction(function () use ($venda) {
            $this->restaurarEstoque(
                $venda->itens()
                    ->get(['produto', 'quantidade'])
                    ->map(fn ($item) => ['produto' => $item->produto, 'quantidade' => $item->quantidade])
                    ->all()
            );

            $venda->delete();
        });

        return redirect()
            ->route('vendas.index')
            ->with('sucesso', 'Venda #' . $numero . ' (' . $cliente . ') cancelada. Itens e recebimentos removidos.');
    }

    private function normalizarPagamentos(array $pagamentos): array
    {
        return array_values(array_map(
            fn ($pagamento) => $this->normalizarParcelasPagamento($pagamento),
            array_filter($pagamentos, function ($pagamento) {
                return isset($pagamento['forma_pagamento'])
                    && round((float) ($pagamento['valor'] ?? 0), 2) > 0;
            })
        ));
    }

    private function normalizarParcelasPagamento(array $pagamento): array
    {
        if ($pagamento['forma_pagamento'] === 'Cartão Crédito') {
            $pagamento['parcelas'] = min(12, max(1, (int) ($pagamento['parcelas'] ?? 1)));
        } else {
            $pagamento['parcelas'] = null;
        }

        return $pagamento;
    }

    private function aplicarTroco(array $pagamentos, float $totalCalculado): array
    {
        $excedente = round(array_sum(array_column($pagamentos, 'valor')) - $totalCalculado, 2);
        if ($excedente <= 0.001) {
            return $pagamentos;
        }

        $totalDinheiro = 0.0;
        foreach ($pagamentos as $p) {
            if ($p['forma_pagamento'] === 'Dinheiro') {
                $totalDinheiro += $p['valor'];
            }
        }

        if ($totalDinheiro < $excedente - 0.001) {
            return $pagamentos;
        }

        $restante = $excedente;
        foreach ($pagamentos as &$p) {
            if ($restante <= 0.001) {
                break;
            }
            if ($p['forma_pagamento'] === 'Dinheiro' && $p['valor'] > 0) {
                $proporcao = $p['valor'] / $totalDinheiro;
                $reducao = min(round($excedente * $proporcao, 2), $p['valor'], $restante);
                $p['valor'] = round($p['valor'] - $reducao, 2);
                $restante = round($restante - $reducao, 2);
            }
        }
        unset($p);

        if (round($restante, 2) > 0.001) {
            foreach ($pagamentos as &$p) {
                if ($restante <= 0.001) {
                    break;
                }
                if ($p['forma_pagamento'] === 'Dinheiro' && $p['valor'] > 0) {
                    $correcao = min(round($restante, 2), $p['valor']);
                    $p['valor'] = round($p['valor'] - $correcao, 2);
                    $restante = round($restante - $correcao, 2);
                }
            }
            unset($p);
        }

        return array_values(array_filter($pagamentos, fn ($p) => round($p['valor'], 2) > 0));
    }

    private function formaPagamentoDaVenda(array $pagamentos, string $tipo): string
    {
        if ($tipo !== Venda::TIPO_AVISTA) {
            return 'A prazo';
        }

        if (count($pagamentos) === 1) {
            return $pagamentos[0]['forma_pagamento'];
        }

        return 'Combinado';
    }

    private function baixarEstoque(array $itens): void
    {
        $produtos = $this->lockProdutos($itens);

        foreach ($itens as $item) {
            $codigo = strtoupper(trim($item['produto']));
            if (!isset($produtos[$codigo])) {
                continue;
            }

            $produto = $produtos[$codigo];
            $quantidade = (int) $item['quantidade'];

            if ($produto->estoque < $quantidade) {
                throw new RuntimeException(
                    'Estoque insuficiente para o produto ' . $codigo
                    . ' (disponível: ' . $produto->estoque . ', solicitado: ' . $quantidade . ').'
                );
            }

            $produto->decrement('estoque', $quantidade);
        }
    }

    private function restaurarEstoque(array $itens): void
    {
        $produtos = $this->lockProdutos($itens);

        foreach ($itens as $item) {
            $codigo = strtoupper(trim($item['produto']));
            if (isset($produtos[$codigo])) {
                $produtos[$codigo]->increment('estoque', (int) $item['quantidade']);
            }
        }
    }

    private function lockProdutos(array $itens): array
    {
        $codigos = array_values(array_filter(
            array_unique(array_map(fn ($item) => strtoupper(trim($item['produto'])), $itens)),
            fn ($codigo) => in_array($codigo, Produto::codigos(), true)
        ));

        if (empty($codigos)) {
            return [];
        }

        return Produto::query()
            ->whereIn('codigo', $codigos)
            ->lockForUpdate()
            ->get()
            ->keyBy('codigo')
            ->all();
    }
}
