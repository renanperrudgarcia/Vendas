<?php

namespace App\Http\Controllers;

use App\Models\Produto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EstoqueController extends Controller
{
    public function index()
    {
        $produtos = Produto::query()->orderBy('id')->get();

        return view('estoque.index', compact('produtos'));
    }

    public function entrada(Request $request)
    {
        $validated = $request->validate([
            'codigo' => 'required|string|exists:produtos,codigo',
            'quantidade' => 'required|integer|min:1',
            'valor_unitario' => 'nullable|numeric|min:0',
        ], [
            'codigo.required' => 'Informe o produto para registrar a entrada.',
            'codigo.exists' => 'Produto não encontrado.',
            'quantidade.required' => 'Informe a quantidade da entrada.',
            'quantidade.integer' => 'A quantidade deve ser um número inteiro.',
            'quantidade.min' => 'A quantidade deve ser maior que zero.',
            'valor_unitario.numeric' => 'O valor unitário deve ser um número.',
            'valor_unitario.min' => 'O valor unitário não pode ser negativo.',
        ]);

        $produto = Produto::where('codigo', $validated['codigo'])->first();

        DB::transaction(function () use ($produto, $validated) {
            $produto->increment('estoque', (int) $validated['quantidade']);

            if (($validated['valor_unitario'] ?? null) !== null) {
                $produto->update(['valor_unitario' => round((float) $validated['valor_unitario'], 2)]);
            }
        });

        return back()->with('sucesso', 'Entrada de ' . $validated['quantidade'] . ' unidade(s) registrada no produto ' . $produto->codigo . '.');
    }

    public function corrigir(Request $request)
    {
        $validated = $request->validate([
            'codigo' => 'required|string|exists:produtos,codigo',
            'estoque' => 'required|integer|min:0',
            'valor_unitario' => 'nullable|numeric|min:0',
        ], [
            'codigo.required' => 'Informe o produto para corrigir o estoque.',
            'codigo.exists' => 'Produto não encontrado.',
            'estoque.required' => 'Informe o estoque correto do produto.',
            'estoque.integer' => 'O estoque deve ser um número inteiro.',
            'estoque.min' => 'O estoque não pode ser negativo.',
            'valor_unitario.numeric' => 'O valor unitário deve ser um número.',
            'valor_unitario.min' => 'O valor unitário não pode ser negativo.',
        ]);

        $produto = Produto::where('codigo', $validated['codigo'])->first();

        $dados = ['estoque' => (int) $validated['estoque']];

        if (($validated['valor_unitario'] ?? null) !== null) {
            $dados['valor_unitario'] = round((float) $validated['valor_unitario'], 2);
        }

        $produto->update($dados);

        return back()->with('sucesso', 'Estoque do produto ' . $produto->codigo . ' corrigido para ' . $validated['estoque'] . ' unidade(s).');
    }
}
