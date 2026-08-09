@extends('layouts.app')

@section('content')
@php
    $produtosPorVenda = $vendas->mapWithKeys(fn ($venda) => [
        $venda->id => [
            'cliente' => $venda->cliente ?: 'Não informado',
            'itens' => $venda->itens->map(fn ($item) => [
                'produto' => $item->produto,
                'quantidade' => $item->quantidade,
                'valor_unitario' => (float) $item->valor_unitario,
                'valor_total' => (float) $item->valor_total,
            ])
        ]
    ]);
@endphp
@if(session('erro'))
    <div class="alert alert-danger fs-5 fw-bold">{{ session('erro') }}</div>
@endif

@if(session('sucesso'))
    <div class="alert alert-success fs-4 fw-bold alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i> {{ session('sucesso') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<div class="card card-pdv p-4 mb-4">
    <h3 class="fw-bold mb-4"><i class="bi bi-filter"></i> Filtros de Vendas</h3>
    <form method="GET" action="{{ route('vendas.index') }}" class="row g-3">
        <div class="col-md-3">
            @include('partials.filtro-cliente')
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">Nº da Venda</label>
            <input type="number" name="id_venda" min="1" class="form-control form-control-lg-custom" value="{{ $idVenda }}" placeholder="Ex.: 123">
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">Data Inicial</label>
            <input type="date" name="data_inicial" class="form-control form-control-lg-custom" value="{{ $dataInicial }}">
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">Data Final</label>
            <input type="date" name="data_final" class="form-control form-control-lg-custom" value="{{ $dataFinal }}">
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <button type="submit" class="btn btn-primary btn-grande w-100">
                <i class="bi bi-search"></i> Filtrar
            </button>
        </div>
    </form>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card card-pdv bg-primary text-white p-4 text-center">
            <div class="fs-4 fw-bold">TOTAL VENDIDO</div>
            <div class="fs-1 fw-bold">R$ {{ number_format($totalVendido, 2, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-pdv bg-success text-white p-4 text-center">
            <div class="fs-4 fw-bold">QUANTIDADE DE VENDAS</div>
            <div class="fs-1 fw-bold">{{ $qtdVendas }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card card-pdv bg-dark text-white p-4 text-center">
            <div class="fs-4 fw-bold">VENDAS DO MÊS ({{ $mesAtualLabel }})</div>
            <div class="fs-1 fw-bold">R$ {{ number_format($totalMesAtual, 2, ',', '.') }}</div>
        </div>
    </div>
</div>

<div class="card card-pdv p-4" x-data='vendasComponent(@json($produtosPorVenda))'>
    <h4 class="fw-bold mb-3">Todas as Vendas</h4>
    <div class="table-responsive">
        <table class="table table-hover align-middle" style="font-size: 18px;">
            <thead class="table-secondary">
                <tr>
                    <th class="text-center">Venda #</th>
                    <th>Cliente</th>
                    <th>Data</th>
                    <th>Pagamento</th>
                    <th class="text-end">Total</th>
                    <th class="text-end">Recebido</th>
                    <th class="text-end">Saldo</th>
                    <th>Status</th>
                    <th class="text-center">Ações</th>
                </tr>
            </thead>
            <tbody>
                @forelse($vendas as $venda)
                    <tr>
                        <td class="text-center fw-bold">#{{ $venda->id }}</td>
                        <td class="fw-bold">{{ $venda->cliente ?: 'Não informado' }}</td>
                        <td>{{ \Carbon\Carbon::parse($venda->data)->format('d/m/Y') }} às {{ $venda->hora }}</td>
                        <td>
                            @php
                                $gruposPagamento = $venda->recebimentos->groupBy('forma_pagamento');
                            @endphp
                            @forelse($gruposPagamento as $forma => $recebs)
                                <span class="badge bg-secondary me-1 mb-1">
                                    {{ $forma }}@if($forma === 'Cartão Crédito' && $recebs->first()->parcelas) ({{ $recebs->first()->parcelas }}x)@endif: R$ {{ number_format($recebs->sum('valor'), 2, ',', '.') }}
                                </span>
                            @empty
                                <span class="text-muted">—</span>
                            @endforelse
                        </td>
                        <td class="text-end fw-bold">R$ {{ number_format($venda->total, 2, ',', '.') }}</td>
                        <td class="text-end text-success fw-bold">R$ {{ number_format($venda->recebido, 2, ',', '.') }}</td>
                        <td class="text-end {{ $venda->saldo > 0 ? 'text-danger fw-bold' : '' }}">
                            @if($venda->saldo > 0)
                                R$ {{ number_format($venda->saldo, 2, ',', '.') }}
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            @php
                                $classeStatus = [
                                    'PENDENTE' => 'bg-warning text-dark',
                                    'PARCIAL' => 'bg-info text-dark',
                                    'QUITADA' => 'bg-success text-white',
                                ][$venda->status] ?? 'bg-secondary text-white';
                            @endphp
                            <span class="badge fs-6 {{ $classeStatus }}">{{ $venda->status }}</span>
                        </td>
                        <td class="text-center">
                            @if($venda->recebimentos_manuais_count > 0)
                                <span class="badge text-bg-info fs-6 mb-2">Possui recebimento(s)</span>
                            @else
                                <a href="{{ route('venda.edit', $venda->id) }}" class="btn btn-warning btn-lg fw-bold px-3 me-2">
                                    <i class="bi bi-pencil-square me-1"></i> Editar
                                </a>
                            @endif
                            <button type="button"
                                    class="btn btn-info btn-lg fw-bold px-3 me-2"
                                    @click="abrirProdutos({{ $venda->id }})">
                                <i class="bi bi-box-seam me-1"></i> Produtos
                            </button>
                            <button type="button"
                                    class="btn btn-danger btn-lg fw-bold px-3"
                                    data-venda-id="{{ $venda->id }}"
                                    data-venda-cliente="{{ $venda->cliente }}"
                                    data-venda-total="{{ $venda->total }}"
                                    data-venda-recebimentos="{{ $venda->recebimentos_count }}"
                                    @click="abrirCancelar($el)">
                                <i class="bi bi-x-circle me-1"></i> Cancelar venda
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted fs-4">Nenhuma venda encontrada para o período selecionado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="d-flex justify-content-center mt-4">
        {{ $vendas->links() }}
    </div>

    <!-- Modal Cancelar Venda -->
    <div class="modal fade" id="modalCancelarVenda" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content card-pdv">
                <div class="modal-header bg-danger text-white">
                    <h3 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle"></i> Cancelar Venda</h3>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-danger fs-4">
                        <strong>Atenção!</strong> A venda <span x-text="'#' + vendaId"></span> será <strong>excluída</strong>
                        junto com todos os seus recebimentos. Esta ação <strong>não pode ser desfeita</strong>.
                    </div>
                    <div class="fs-4 mb-4">
                        <div><strong>Cliente:</strong> <span x-text="cliente"></span></div>
                        <div><strong>Total:</strong> <span x-text="formatarMoeda(total)"></span></div>
                        <div><strong>Recebimentos:</strong> <span x-text="qtdRecebimentos"></span></div>
                    </div>
                    <form method="POST" :action="actionUrl">
                        @csrf
                        <div class="d-flex gap-3">
                            <button type="button" class="btn btn-secondary btn-grande w-50" data-bs-dismiss="modal">Voltar</button>
                            <button type="submit" class="btn btn-danger btn-grande w-50">
                                <i class="bi bi-trash me-1"></i> Sim, cancelar venda
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Produtos da Venda -->
    <div class="modal fade" id="modalProdutosVenda" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content card-pdv">
                <div class="modal-header bg-info text-white">
                    <h3 class="modal-title fw-bold"><i class="bi bi-box-seam"></i> Produtos da Venda #<span x-text="vendaProdutosId"></span></h3>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="fs-4 mb-3">
                        <strong>Cliente:</strong> <span x-text="clienteProdutos"></span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle" style="font-size: 18px;">
                            <thead class="table-secondary">
                                <tr>
                                    <th class="text-center">Qtd</th>
                                    <th>Produto</th>
                                    <th class="text-end">Valor Unit.</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(item, index) in produtosAtuais" :key="index">
                                    <tr>
                                        <td class="text-center fw-bold" x-text="item.quantidade"></td>
                                        <td x-text="item.produto"></td>
                                        <td class="text-end" x-text="formatarMoeda(item.valor_unitario)"></td>
                                        <td class="text-end fw-bold" x-text="formatarMoeda(item.valor_total)"></td>
                                    </tr>
                                </template>
                                <template x-if="produtosAtuais.length === 0">
                                    <tr>
                                        <td colspan="4" class="text-center py-4 text-muted fs-4">Nenhum produto registrado.</td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-3 fs-4">
                        <span class="text-muted">Total de itens: <strong x-text="produtosAtuais.length"></strong></span>
                        <span class="fw-bold">Total da venda: <span class="text-success" x-text="formatarMoeda(totalProdutos)"></span></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function vendasComponent(produtosPorVenda = {}) {
    return {
        vendaId: null,
        cliente: '',
        total: 0,
        qtdRecebimentos: 0,
        bsModal: null,
        produtosPorVenda: produtosPorVenda,
        vendaProdutosId: null,
        clienteProdutos: '',
        produtosAtuais: [],

        init() {
            this.bsModal = new bootstrap.Modal(document.getElementById('modalCancelarVenda'));
            this.bsModalProdutos = new bootstrap.Modal(document.getElementById('modalProdutosVenda'));
        },

        abrirCancelar(el) {
            this.vendaId = el.dataset.vendaId;
            this.cliente = el.dataset.vendaCliente || 'Não informado';
            this.total = parseFloat(el.dataset.vendaTotal);
            this.qtdRecebimentos = parseInt(el.dataset.vendaRecebimentos, 10);
            this.bsModal.show();
        },

        abrirProdutos(vendaId) {
            const dados = this.produtosPorVenda[vendaId] || { cliente: 'Não informado', itens: [] };
            this.vendaProdutosId = vendaId;
            this.clienteProdutos = dados.cliente;
            this.produtosAtuais = dados.itens;
            this.bsModalProdutos.show();
        },

        get actionUrl() {
            return this.vendaId ? '/venda/' + this.vendaId + '/cancelar' : '#';
        },

        get totalProdutos() {
            return this.produtosAtuais.reduce((acc, item) => acc + (parseFloat(item.valor_total) || 0), 0);
        },

        formatarMoeda(valor) {
            return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(valor || 0);
        }
    }
}
</script>
@endsection