<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClienteRequest;
use App\Models\Cliente;
use Illuminate\Http\Request;

class ClienteController extends Controller
{
    public function index(Request $request)
    {
        $query = Cliente::query();

        if ($request->filled('q')) {
            $busca = trim($request->q);
            $query->where(function ($q) use ($busca) {
                $q->where('nome', 'like', '%' . $busca . '%')
                    ->orWhere('sobrenome', 'like', '%' . $busca . '%')
                    ->orWhere('telefone', 'like', '%' . $busca . '%')
                    ->orWhere('cpf', 'like', '%' . preg_replace('/\D/', '', $busca) . '%');
            });
        }

        $clientes = $query->orderBy('nome')->orderBy('sobrenome')->paginate(50)->withQueryString();

        return view('clientes.index', compact('clientes'));
    }

    public function store(StoreClienteRequest $request)
    {
        Cliente::create($request->validated());

        return back()->with('sucesso', 'Cliente cadastrado com sucesso.');
    }

    public function update(StoreClienteRequest $request, $id)
    {
        $cliente = Cliente::findOrFail($id);
        $cliente->update($request->validated());

        return back()->with('sucesso', 'Dados do cliente atualizados com sucesso.');
    }

    public function destroy($id)
    {
        $cliente = Cliente::findOrFail($id);
        $nome = $cliente->nome_completo;
        $cliente->delete();

        return back()->with('sucesso', 'Cliente "' . $nome . '" excluído.');
    }

    public function buscar(Request $request)
    {
        $busca = trim((string) $request->get('q', ''));

        if (mb_strlen($busca) < 2) {
            return response()->json([]);
        }

        $clientes = Cliente::query()
            ->where(function ($q) use ($busca) {
                $q->where('nome', 'like', '%' . $busca . '%')
                    ->orWhere('sobrenome', 'like', '%' . $busca . '%')
                    ->orWhere('telefone', 'like', '%' . $busca . '%');
            })
            ->orderBy('nome')
            ->orderBy('sobrenome')
            ->limit(20)
            ->get(['id', 'cpf', 'nome', 'sobrenome', 'telefone'])
            ->map(fn ($cliente) => [
                'id' => $cliente->id,
                'nome' => $cliente->nome,
                'sobrenome' => $cliente->sobrenome,
                'cpf' => $cliente->cpf_mascarado,
                'telefone' => $cliente->telefone_mascarado,
                'nome_completo' => $cliente->nome_completo,
            ]);

        return response()->json($clientes);
    }
}
