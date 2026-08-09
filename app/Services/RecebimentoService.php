<?php

namespace App\Services;

use App\Models\Venda;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecebimentoService
{
    /**
     * Registra o recebimento de uma venda, validando que não ultrapasse o saldo.
     */
    public function registrar(int $vendaId, array $dados): Venda
    {
        return DB::transaction(function () use ($vendaId, $dados) {
            $venda = Venda::lockForUpdate()->findOrFail($vendaId);

            $saldo = round($venda->saldo, 2);
            $valor = round((float) $dados['valor'], 2);

            if ($saldo <= 0) {
                throw ValidationException::withMessages([
                    'valor' => 'Esta venda já está quitada, não há saldo a receber.',
                ]);
            }

            if ($valor > $saldo) {
                throw ValidationException::withMessages([
                    'valor' => 'Valor maior que o saldo. Saldo disponível: R$ '
                        . number_format($saldo, 2, ',', '.') . '.',
                ]);
            }

            $agora = Carbon::now('America/Sao_Paulo');
            $parcelas = $this->parcelasParaForma($dados['parcelas'] ?? null, $dados['forma_pagamento']);

            $venda->recebimentos()->create([
                'data' => $agora->toDateString(),
                'hora' => $agora->toTimeString(),
                'valor' => $valor,
                'parcelas' => $parcelas,
                'forma_pagamento' => $dados['forma_pagamento'],
                'observacao' => $dados['observacao'] ?? null,
            ]);

            return $venda->fresh(['recebimentos']);
        });
    }

    /**
     * Registra os pagamentos feitos no momento da venda (um recebimento por forma).
     * Usa a data/hora da venda para manter o histórico consistente.
     */
    public function registrarPagamentosVenda(Venda $venda, array $pagamentos): void
    {
        foreach ($pagamentos as $pagamento) {
            $venda->recebimentos()->create([
                'data' => $venda->data,
                'hora' => $venda->hora,
                'valor' => round((float) $pagamento['valor'], 2),
                'parcelas' => $this->parcelasParaForma($pagamento['parcelas'] ?? null, $pagamento['forma_pagamento']),
                'forma_pagamento' => $pagamento['forma_pagamento'],
                'observacao' => null,
                'automatico' => true,
            ]);
        }
    }

    private function parcelasParaForma(mixed $parcelas, string $formaPagamento): ?int
    {
        if ($formaPagamento !== 'Cartão Crédito') {
            return null;
        }

        return min(12, max(1, (int) $parcelas));
    }
}