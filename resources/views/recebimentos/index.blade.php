@extends('layouts.app')

@section('content')
@php
    $statusOpcoes = [
        'pendencia' => 'Pendentes e Parciais',
        'PENDENTE' => 'Somente Pendentes',
        'PARCIAL' => 'Somente Parciais',
        'QUITADA' => 'Quitadas',
        'todas' => 'Todas',
    ];
@endphp

@if(session('sucesso'))
    <div class="alert alert-success fs-4 fw-bold alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i> {{ session('sucesso') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger fs-4 fw-bold">
        @foreach($errors->all() as $erro)
            <div><i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $erro }}</div>
        @endforeach
    </div>
@endif

<div class="card card-pdv p-4 mb-4">
    <h3 class="fw-bold mb-4"><i class="bi bi-filter"></i> Filtros de Recebimentos</h3>
    <form method="GET" action="{{ route('recebimentos.index') }}" class="row g-3">
        <div class="col-md-3">
            @include('partials.filtro-cliente')
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">Nº da Venda</label>
            <input type="number" name="id_venda" min="1" class="form-control form-control-lg-custom" value="{{ $idVenda }}" placeholder="Ex.: 123">
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">Período Início</label>
            <input type="date" name="data_inicial" class="form-control form-control-lg-custom" value="{{ $dataInicial }}">
        </div>
        <div class="col-md-2">
            <label class="form-label fw-bold">Período Fim</label>
            <input type="date" name="data_final" class="form-control form-control-lg-custom" value="{{ $dataFinal }}">
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <button type="submit" class="btn btn-primary btn-grande w-100">
                <i class="bi bi-search"></i> Filtrar
            </button>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-bold">Status</label>
            <select name="status" class="form-select form-control-lg-custom">
                @foreach($statusOpcoes as $valor => $rotulo)
                    <option value="{{ $valor }}" {{ $statusFiltro === $valor ? 'selected' : '' }}>{{ $rotulo }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label fw-bold">Forma de Pagamento</label>
            <select name="forma_pagamento" class="form-select form-control-lg-custom">
                <option value="" {{ $formaPagamentoFiltro === '' ? 'selected' : '' }}>Todas</option>
                @foreach(\App\Models\Recebimento::FORMAS_PAGAMENTO as $forma)
                    <option value="{{ $forma }}" {{ $formaPagamentoFiltro === $forma ? 'selected' : '' }}>{{ $forma }}</option>
                @endforeach
            </select>
        </div>
    </form>
</div>

<!-- Relatório de Recebimentos -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card card-pdv bg-success text-white p-4 text-center">
            <div class="fs-4 fw-bold"><i class="bi bi-calendar-check"></i> RECEBIDO HOJE</div>
            <div class="fs-1 fw-bold">R$ {{ number_format($recebidoHoje, 2, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-pdv bg-primary text-white p-4 text-center">
            <div class="fs-4 fw-bold"><i class="bi bi-calendar-range"></i> RECEBIDO NO PERÍODO</div>
            <div class="fs-1 fw-bold">R$ {{ number_format($recebidoPeriodo, 2, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-pdv bg-dark text-white p-4 text-center">
            <div class="fs-4 fw-bold"><i class="bi bi-patch-check"></i> VALOR QUITADO</div>
            <div class="fs-1 fw-bold">R$ {{ number_format($totalQuitado, 2, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-pdv bg-warning text-dark p-4 text-center">
            <div class="fs-4 fw-bold"><i class="bi bi-hourglass-split"></i> A RECEBER (PENDENTE/PARCIAL)</div>
            <div class="fs-1 fw-bold">R$ {{ number_format($totalPendente, 2, ',', '.') }}</div>
        </div>
    </div>
</div>

<div x-data="recebimentoComponent()" x-on:keydown.escape.window="fecharModal()">
    <div class="card card-pdv p-4">
        <h4 class="fw-bold mb-3">Vendas com saldo a receber</h4>
        <div class="table-responsive">
            <table class="table table-hover align-middle" style="font-size: 18px;">
                <thead class="table-secondary">
                    <tr>
                        <th class="text-center">Venda #</th>
                        <th>Cliente</th>
                        <th>Data Venda</th>
                        <th>Pagamento</th>
                        <th class="text-end">Valor Total</th>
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
                            <td class="fw-bold">
                                {{ $venda->cliente ?: 'Não informado' }}
                                @if($venda->contato)
                                    <div class="text-muted fw-normal small">
                                        <i class="bi bi-telephone me-1"></i>{{ $venda->contato_mascarado }}
                                    </div>
                                @endif
                            </td>
                            <td>{{ \Carbon\Carbon::parse($venda->data)->format('d/m/Y') }}</td>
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
                            <td class="text-end fw-bold text-success">R$ {{ number_format($venda->recebido, 2, ',', '.') }}</td>
                            <td class="text-end fw-bold text-danger">R$ {{ number_format($venda->saldo, 2, ',', '.') }}</td>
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
                                @if($venda->saldo > 0)
                                    <button type="button"
                                            class="btn btn-finalizar btn-lg"
                                            :disabled="enviando"
                                            data-venda-id="{{ $venda->id }}"
                                            data-venda-cliente="{{ $venda->cliente }}"
                                            data-venda-saldo="{{ $venda->saldo }}"
                                            @click="abrirModal($el)">
                                        <i class="bi bi-cash-coin me-1"></i> Registrar Recebimento
                                    </button>
                                @else
                                    <span class="badge text-bg-success fs-6">Quitada</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center py-4 text-muted fs-4">Nenhuma venda encontrada.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-center mt-4">
            {{ $vendas->links() }}
        </div>
    </div>

    <!-- Modal Registrar Recebimento -->
    <div class="modal fade" id="modalRecebimento" tabindex="-1" aria-hidden="true" x-ref="modalRecebimentoRef">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content card-pdv">
                <div class="modal-header bg-success text-white">
                    <h3 class="modal-title fw-bold"><i class="bi bi-cash-coin"></i> Registrar Recebimento</h3>
                    <button type="button" class="btn-close btn-close-white" @click="fecharModal()"></button>
                </div>
                <div class="modal-body p-4">
                    <form method="POST" action="{{ route('recebimentos.registrar') }}" @submit="return validarSubmit()">
                        @csrf
                        <input type="hidden" name="venda_id" :value="vendaId">

                        <div class="alert alert-info fs-4 mb-4">
                            <strong>Venda:</strong> #<span x-text="vendaId"></span><br>
                            <strong>Cliente:</strong> <span x-text="cliente"></span><br>
                            <strong>Saldo disponível:</strong> <span class="text-danger fw-bold" x-text="formatarMoeda(saldo)"></span>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold fs-4">Valor recebido (R$)</label>
                            <input type="hidden" name="valor" :value="valor">
                            <input type="text" inputmode="decimal" class="form-control form-control-lg-custom" x-model="valorTexto" @input="formatarValor($event)" placeholder="0,00" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold fs-4">Forma de pagamento</label>
                            <select name="forma_pagamento" x-model="formaPagamento" class="form-select form-control-lg-custom" required>
                                <option value="">Selecione</option>
                                <template x-for="forma in formasPagamento" :key="forma">
                                    <option :value="forma" x-text="forma"></option>
                                </template>
                            </select>
                        </div>

                        <template x-if="formaPagamento === 'Cartão Crédito'">
                            <div class="mb-3">
                                <label class="form-label fw-bold fs-4">Quantas vezes (parcelas)</label>
                                <select name="parcelas" x-model.number="parcelas" class="form-select form-control-lg-custom">
                                    <template x-for="n in 12" :key="n">
                                        <option :value="n" x-text="n + 'x'"></option>
                                    </template>
                                </select>
                            </div>
                        </template>

                        <div class="mb-4">
                            <label class="form-label fw-bold fs-4">Observação (opcional)</label>
                            <textarea name="observacao" rows="3" maxlength="500" class="form-control form-control-lg-custom" x-model="observacao" placeholder="Ex.: pagou metade em dinheiro"></textarea>
                        </div>

                        <template x-if="botaoMaiorQueSaldo">
                            <div class="alert alert-danger fs-5">O valor não pode ser maior que o saldo disponível.</div>
                        </template>

                        <div class="d-flex gap-3">
                            <button type="button" class="btn btn-secondary btn-grande w-50" @click="fecharModal()">Cancelar</button>
                            <button type="submit" class="btn btn-finalizar btn-grande w-50" :disabled="!podeSalvar">
                                <i class="bi bi-check-lg"></i> Salvar Recebimento
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function recebimentoComponent() {
    return {
        vendaId: null,
        cliente: '',
        saldo: 0,
        valor: 0,
        valorTexto: '',
        formaPagamento: '',
        parcelas: 1,
        observacao: '',
        formasPagamento: ['Dinheiro', 'PIX', 'Cartão Débito', 'Cartão Crédito'],
        botaoMaiorQueSaldo: false,
        bsModal: null,

        init() {
            this.bsModal = new bootstrap.Modal(document.getElementById('modalRecebimento'));
        },

        abrirModal(el) {
            this.vendaId = el.dataset.vendaId;
            this.cliente = el.dataset.vendaCliente;
            this.saldo = parseFloat(el.dataset.vendaSaldo);
            this.valor = this.saldo;
            this.valorTexto = this.formatarMoedaSemSimbolo(this.saldo);
            this.formaPagamento = '';
            this.parcelas = 1;
            this.observacao = '';
            this.botaoMaiorQueSaldo = false;
            this.bsModal.show();
        },

        fecharModal() {
            this.bsModal.hide();
        },

        formatarValor(event) {
            const digitos = event.target.value.replace(/\D/g, '');
            if (!digitos) {
                this.valorTexto = '';
                this.valor = 0;
                return;
            }
            const numero = (parseInt(digitos, 10) / 100).toFixed(2);
            this.valor = parseFloat(numero);
            this.valorTexto = new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(numero);
        },

        get podeSalvar() {
            return this.vendaId && this.valor > 0 && this.formaPagamento !== ''
                && this.valor <= this.saldo && !this.botaoMaiorQueSaldo;
        },

        validarSubmit() {
            this.botaoMaiorQueSaldo = this.valor > this.saldo;
            if (this.botaoMaiorQueSaldo) {
                return false;
            }
            if (!this.vendaId) {
                alert('Venda não localizada.');
                return false;
            }
            if (!(this.valor > 0)) {
                alert('Informe um valor recebido maior que zero.');
                return false;
            }
            if (this.formaPagamento === '') {
                alert('Escolha a forma de pagamento.');
                return false;
            }
            return true;
        },

        formatarMoeda(valor) {
            return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(valor || 0);
        },

        formatarMoedaSemSimbolo(valor) {
            return new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(valor || 0);
        }
    }
}
</script>
@endsection