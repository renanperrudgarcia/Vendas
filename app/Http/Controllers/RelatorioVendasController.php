<?php

namespace App\Http\Controllers;

use App\Models\Venda;
use Carbon\Carbon;
use Illuminate\Http\Request;

class RelatorioVendasController extends Controller
{
    public function index(Request $request)
    {
        Carbon::setLocale('pt_BR');

        $dataInicial = $request->get('data_inicial', Carbon::now()->startOfMonth()->toDateString());
        $dataFinal = $request->get('data_final', Carbon::now()->toDateString());

        $query = Venda::with('itens')
            ->with('recebimentos')
            ->withSum('recebimentos', 'valor')
            ->withCount('recebimentos')
            ->withCount(['recebimentos as recebimentos_manuais' => fn ($q) => $q->where('automatico', false)]);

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

        $vendas = $query->orderByDesc('data')->orderByDesc('hora')->paginate(50)->withQueryString();

        // Indicadores representam todas as vendas do período (e não apenas a página atual).
        $totalVendido = round((float) (clone $query)->sum('total'), 2);
        $qtdVendas = (clone $query)->count();

        // Total de vendas do mês atual: sempre do primeiro ao último dia do mês
        // (o Carbon calcula sozinho meses com 28, 30 ou 31 dias).
        $inicioMes = Carbon::now()->startOfMonth()->toDateString();
        $fimMes = Carbon::now()->endOfMonth()->toDateString();
        $totalMesAtual = round((float) Venda::whereDate('data', '>=', $inicioMes)
            ->whereDate('data', '<=', $fimMes)
            ->sum('total'), 2);
        $mesAtualLabel = mb_strtoupper(Carbon::now()->translatedFormat('F/Y'));

        $idVenda = $request->get('id_venda', '');

        return view('vendas.index', compact(
            'vendas', 'totalVendido', 'qtdVendas', 'totalMesAtual', 'mesAtualLabel',
            'dataInicial', 'dataFinal', 'idVenda'
        ));    }
}