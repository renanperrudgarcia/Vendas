<?php

namespace App\Http\Requests;

use App\Models\Recebimento;
use Illuminate\Foundation\Http\FormRequest;

class StoreRecebimentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('valor')) {
            $valor = (string) $this->input('valor');
            if (str_contains($valor, ',')) {
                $valor = str_replace('.', '', $valor);
                $this->merge(['valor' => str_replace(',', '.', $valor)]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'venda_id' => 'required|integer|exists:vendas,id',
            'valor' => 'required|numeric|min:0.01',
            'forma_pagamento' => 'required|string|in:' . implode(',', Recebimento::FORMAS_PAGAMENTO),
            'parcelas' => 'nullable|integer|min:1|max:12',
            'observacao' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'venda_id.required' => 'Venda não informada.',
            'venda_id.exists' => 'Venda não encontrada.',
            'valor.required' => 'Informe o valor recebido.',
            'valor.numeric' => 'Valor inválido.',
            'valor.min' => 'O valor recebido deve ser maior que zero.',
            'forma_pagamento.required' => 'Escolha a forma de pagamento do recebimento.',
            'forma_pagamento.in' => 'A forma de pagamento é inválida.',
        ];
    }
}
