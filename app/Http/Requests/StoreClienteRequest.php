<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // CPF e telefone salvos somente com números.
        if ($this->filled('cpf')) {
            $this->merge([
                'cpf' => preg_replace('/\D/', '', $this->input('cpf')),
            ]);
        }
        if ($this->filled('telefone')) {
            $this->merge([
                'telefone' => preg_replace('/\D/', '', $this->input('telefone')),
            ]);
        }
    }

    public function rules(): array
    {
        $clienteId = $this->route('cliente') ?? $this->input('id');

        return [
            'cpf' => 'nullable|string|max:11|unique:clientes,cpf' . ($clienteId ? ',' . $clienteId : ''),
            'nome' => 'required|string|max:255',
            'sobrenome' => 'required|string|max:255',
            'telefone' => 'required|string|max:30',
            'endereco' => 'nullable|string|max:255',
            'numero' => 'nullable|string|max:20',
        ];
    }

    public function messages(): array
    {
        return [
            'cpf.unique' => 'Já existe um cliente cadastrado com este CPF.',
            'nome.required' => 'O nome do cliente é obrigatório.',
            'sobrenome.required' => 'O sobrenome do cliente é obrigatório.',
            'telefone.required' => 'O telefone do cliente é obrigatório.',
        ];
    }
}
