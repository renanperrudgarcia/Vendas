<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRecebimentoRequest;
use App\Models\Recebimento;
use App\Models\Venda;
use App\Services\RecebimentoService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class RecebimentoController extends Controller
{
    public function index(Request $request)
    {
        $dataInicial = $request->get('data_inicial', Carbon::now()->startOfMonth()->toDateString());
        $dataFinal = $request->get('data_final', Carbon::now()->toDateString());
        $statusFiltro = (string) $request->get('status', 'PENDENCIA');

        $query = Venda::query()
            ->with('recebimentos')
            ->withSum('recebimentos', 'valor')
            ->withCount('recebimentos');

        if ($dataInicial) {
            $query->whereDate('data', '>=', $dataInicial);
        }
        if ($dataFinal) {
            $query->whereDate('data', '<=', $dataFinal);
        }
        if ($request->filled('cliente')) {
            $query->where('cliente', 'like', '%' . $request->cliente . '%');
        }
        if ($request->filled('id_venda')) {
            $query->where('id', $request->integer('id_venda'));
        }
        if ($request->filled('forma_pagamento')) {
            $query->whereHas('recebimentos', fn ($q) => $q->where('forma_pagamento', $request->forma_pagamento));
        }

        $vendas = $query->orderByDesc('data')->orderByDesc('hora')->get();

        switch ($statusFiltro) {
            case Venda::STATUS_PENDENTE:
                $vendas = $vendas->filter(fn ($venda) => $venda->status === Venda::STATUS_PENDENTE);
                break;
            case Venda::STATUS_PARCIAL:
                $vendas = $vendas->filter(fn ($venda) => $venda->status === Venda::STATUS_PARCIAL);
                break;
            case Venda::STATUS_QUITADA:
                $vendas = $vendas->filter(fn ($venda) => $venda->status === Venda::STATUS_QUITADA);
                break;
            case 'pendencia':
                $vendas = $vendas->filter(fn ($venda) => $venda->status !== Venda::STATUS_QUITADA);
                break;
            default:
                break;
        }

        $vendas = $vendas->values();

        // Paginação da coleção filtrada (mantém filtros nos links).
        $perPage = 50;
        $paginaAtual = max(1, (int) $request->query('page', 1));
        $vendas = new LengthAwarePaginator(
            $vendas->forPage($paginaAtual, $perPage)->values(),
            $vendas->count(),
            $perPage,
            $paginaAtual,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // Relatório de recebimentos: apenas entradas financeiras.
        $hoje = Carbon::now('America/Sao_Paulo');
        $recebidoHoje = round((float) Recebimento::whereDate('data', $hoje->toDateString())->sum('valor'), 2);
        $recebidoPeriodo = round((float) Recebimento::whereDate('data', '>=', $dataInicial)->whereDate('data', '<=', $dataFinal)->sum('valor'), 2);

        // Valor já pago: soma do que foi recebido nas vendas do período filtrado
        // (inclui quitadas e pagamentos parciais; com o filtro de cliente mostra quanto ele já pagou).
        $totalQuitado = round((float) (clone $query)
            ->get()
            ->sum(fn ($venda) => $venda->recebido), 2);

        // Total a receber: soma do saldo das vendas pendentes ou parciais do período filtrado.
        $totalPendente = round((float) (clone $query)
            ->get()
            ->filter(fn ($venda) => $venda->status !== Venda::STATUS_QUITADA)
            ->sum(fn ($venda) => $venda->saldo), 2);

        $idVenda = $request->get('id_venda', '');
        $formaPagamentoFiltro = (string) $request->get('forma_pagamento', '');

        return view('recebimentos.index', compact(
            'vendas', 'recebidoHoje', 'recebidoPeriodo', 'totalQuitado', 'totalPendente',
            'dataInicial', 'dataFinal', 'statusFiltro', 'idVenda', 'formaPagamentoFiltro'
        ));
    }

    public function registrar(StoreRecebimentoRequest $request, RecebimentoService $recebimentoService)
    {
        $vendaId = $request->integer('venda_id');
        $valor = (float) $request->input('valor');
        $formaPagamento = $request->input('forma_pagamento');
        $parcelas = $request->input('parcelas');
        $observacao = $request->input('observacao');

        try {
            $recebimentoService->registrar($vendaId, [
                'valor' => $valor,
                'forma_pagamento' => $formaPagamento,
                'parcelas' => $parcelas,
                'observacao' => $observacao,
            ]);
        } catch (ValidationException $e) {
            return back()
                ->withErrors($e->validator)
                ->withInput();
        }

        return back()->with('sucesso', 'Recebimento de R$ ' . number_format($valor, 2, ',', '.') . ' registrado com sucesso.');
    }
}