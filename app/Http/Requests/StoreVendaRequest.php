<?php

namespace App\Http\Requests;

use App\Models\Recebimento;
use Illuminate\Foundation\Http\FormRequest;

class StoreVendaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cliente_id' => 'nullable|integer|exists:clientes,id',
            'cliente' => 'nullable|string|max:255',
            'contato' => 'nullable|string|max:255',
            'pagamentos' => 'nullable|array',
            'pagamentos.*.forma_pagamento' => 'required|string|in:' . implode(',', Recebimento::FORMAS_PAGAMENTO),
            'pagamentos.*.valor' => 'required|numeric|min:0',
            'pagamentos.*.parcelas' => 'nullable|integer|min:1|max:12',
            'subtotal' => 'required|numeric|min:0.01',
            'desconto' => 'nullable|numeric|min:0',
            'total' => 'required|numeric|min:0.01',
            'itens' => 'required|array|min:1',
            'itens.*.produto' => 'required|string|max:255',
            'itens.*.quantidade' => 'required|integer|min:1',
            'itens.*.valor_unitario' => 'required|numeric|min:0.01',
            'itens.*.valor_total' => 'required|numeric|min:0.01',
        ];
    }

    public function messages(): array
    {
        return [
            'cliente_id.exists' => 'O cliente selecionado não existe no cadastro.',
            'pagamentos.*.forma_pagamento.required' => 'Informe a forma de pagamento de cada pagamento.',
            'pagamentos.*.forma_pagamento.in' => 'A forma de pagamento é inválida.',
            'pagamentos.*.valor.required' => 'Informe o valor de cada pagamento.',
            'pagamentos.*.valor.numeric' => 'Valor de pagamento inválido.',
            'total.min' => 'O valor total da venda deve ser maior que zero.',
            'itens.required' => 'Adicione pelo menos um produto à venda.',
            'itens.min' => 'Adicione pelo menos um produto à venda.',
        ];
    }
}
