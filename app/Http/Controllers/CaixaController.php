<?php

namespace App\Http\Controllers;

use App\Models\Recebimento;
use App\Models\Venda;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CaixaController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->get('data', Carbon::now('America/Sao_Paulo')->toDateString());

        $recebimentos = Recebimento::query()
            ->whereDate('data', $data)
            ->orderBy('hora')
            ->orderByDesc('id')
            ->with('venda')
            ->get();

        $porForma = $recebimentos
            ->groupBy('forma_pagamento')
            ->map(fn ($grupo) => [
                'total' => round((float) $grupo->sum('valor'), 2),
                'quantidade' => $grupo->count(),
            ]);

        $totalDia = round((float) $recebimentos->sum('valor'), 2);

        $vendas = Venda::query()
            ->whereDate('data', $data)
            ->withSum('recebimentos', 'valor')
            ->get();

        $totalVendidoDia = round((float) $vendas->sum('total'), 2);

        // Total que ficou das notas (fiado): saldo das vendas do dia ainda não quitadas.
        $totalNotas = round((float) $vendas
            ->filter(fn ($venda) => $venda->status !== Venda::STATUS_QUITADA)
            ->sum(fn ($venda) => $venda->saldo), 2);

        $hoje = Carbon::now('America/Sao_Paulo')->toDateString();

        return view('caixa.index', compact(
            'recebimentos', 'porForma', 'totalDia', 'totalVendidoDia', 'totalNotas', 'data', 'hoje'
        ));
    }
}
