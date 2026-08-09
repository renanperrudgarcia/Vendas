@extends('layouts.app')

@section('content')
@if(session('sucesso'))
    <div class="alert alert-success fs-4 fw-bold alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i> {{ session('sucesso') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

@if(session('erro'))
    <div class="alert alert-danger fs-4 fw-bold alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('erro') }}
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

<div x-data="estoqueComponent()">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0"><i class="bi bi-box-seam me-2"></i> Controle de Estoque</h3>
    </div>

    <div class="card card-pdv p-4 mb-4">
        <div class="alert alert-info border-2 border-info fs-5 mb-4 text-dark shadow-sm">
            <i class="bi bi-info-circle-fill me-2"></i>
            Para registrar uma entrada, clique no botão <strong>Entrada</strong> na linha do produto e informe a quantidade.
            O valor será <strong>somado</strong> ao estoque atual do produto. Aproveite para <strong>cadastrar ou atualizar o valor unitário</strong> do produto.
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle" style="font-size: 18px;">
                <thead class="table-secondary">
                    <tr>
                        <th style="width: 140px;">Código</th>
                        <th class="text-center" style="width: 200px;">Estoque Atual</th>
                        <th class="text-end" style="width: 220px;">Valor Unitário</th>
                        <th class="text-center">Ação</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($produtos as $produto)
                        <tr>
                            <td class="fw-bold fs-4">{{ $produto->codigo }}</td>
                            <td class="text-center">
                                <span class="badge fs-5 {{ $produto->estoque > 0 ? 'bg-success text-white' : 'bg-danger text-white' }}">
                                    {{ $produto->estoque }}
                                </span>
                            </td>
                            <td class="text-end">
                                @if($produto->valor_unitario !== null)
                                    <span class="fw-bold fs-4">R$ {{ number_format($produto->valor_unitario, 2, ',', '.') }}</span>
                                @else
                                    <span class="text-muted fs-5">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="d-flex justify-content-center gap-2">
                                    <button type="button"
                                            class="btn btn-primary btn-lg px-4"
                                            data-produto-codigo="{{ $produto->codigo }}"
                                            data-produto-estoque="{{ $produto->estoque }}"
                                            data-produto-valor="{{ $produto->valor_unitario ?? '' }}"
                                            @click="abrirModal($el)">
                                        <i class="bi bi-box-arrow-in-down me-1"></i> Entrada
                                    </button>
                                    <button type="button"
                                            class="btn btn-warning btn-lg px-4"
                                            data-produto-codigo="{{ $produto->codigo }}"
                                            data-produto-estoque="{{ $produto->estoque }}"
                                            data-produto-valor="{{ $produto->valor_unitario ?? '' }}"
                                            @click="abrirModalCorrigir($el)">
                                        <i class="bi bi-pencil-square me-1"></i> Editar
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-4 text-muted fs-4">Nenhum produto cadastrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Registrar Entrada -->
    <div class="modal fade" id="modalEntrada" tabindex="-1" aria-hidden="true" x-ref="modalEntradaRef">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content card-pdv">
                <div class="modal-header bg-primary text-white">
                    <h3 class="modal-title fw-bold"><i class="bi bi-box-arrow-in-down"></i> Registrar Entrada</h3>
                    <button type="button" class="btn-close btn-close-white" @click="fecharModal()"></button>
                </div>
                <div class="modal-body p-4">
                    <form method="POST" action="{{ route('estoque.entrada') }}">
                        @csrf
                        <input type="hidden" name="codigo" :value="codigo">
                        <input type="hidden" name="valor_unitario" :value="valorUnitario">

                        <div class="alert alert-info fs-4 mb-4">
                            <strong>Produto:</strong> <span class="fw-bold fs-3" x-text="codigo"></span><br>
                            <strong>Estoque atual:</strong> <span x-text="estoqueAtual"></span> unidade(s)
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold fs-4">Quantidade de entrada</label>
                            <input type="number" name="quantidade" min="1" class="form-control form-control-lg-custom text-center" x-model.number="quantidade" required>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold fs-4">Valor Unitário (R$)</label>
                            <input type="text"
                                   class="form-control form-control-lg-custom text-end"
                                   x-model="valorUnitarioTexto"
                                   @input="formatarInputValorUnitario($event)"
                                   placeholder="0,00"
                                   inputmode="decimal">
                            <div class="form-text fs-6">Deixe em branco para manter o valor atual do produto.</div>
                        </div>

                        <div class="d-flex gap-3">
                            <button type="button" class="btn btn-secondary btn-grande w-50" @click="fecharModal()">Cancelar</button>
                            <button type="submit" class="btn btn-success btn-grande w-50" :disabled="!podeSalvar">
                                <i class="bi bi-check-lg"></i> Registrar Entrada
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Corrigir Estoque -->
    <div class="modal fade" id="modalCorrigir" tabindex="-1" aria-hidden="true" x-ref="modalCorrigirRef">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content card-pdv">
                <div class="modal-header bg-warning text-dark">
                    <h3 class="modal-title fw-bold"><i class="bi bi-pencil-square"></i> Corrigir Estoque</h3>
                    <button type="button" class="btn-close" @click="fecharModalCorrigir()"></button>
                </div>
                <div class="modal-body p-4">
                    <form method="POST" action="{{ route('estoque.corrigir') }}">
                        @csrf
                        <input type="hidden" name="codigo" :value="codigoCorrigir">
                        <input type="hidden" name="valor_unitario" :value="valorUnitarioCorrigir">

                        <div class="alert alert-info fs-4 mb-4">
                            <strong>Produto:</strong> <span class="fw-bold fs-3" x-text="codigoCorrigir"></span><br>
                            <strong>Estoque atual:</strong> <span x-text="estoqueCorrigirAtual"></span> unidade(s)
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold fs-4">Estoque correto</label>
                            <input type="number" name="estoque" min="0" class="form-control form-control-lg-custom text-center" x-model.number="estoqueCorrigirNovo" required>
                            <div class="form-text fs-6">Informe o valor exato. O estoque será substituído por este número.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold fs-4">Valor Unitário (R$)</label>
                            <input type="text"
                                   class="form-control form-control-lg-custom text-end"
                                   x-model="valorUnitarioCorrigirTexto"
                                   @input="formatarInputValorUnitarioCorrigir($event)"
                                   placeholder="0,00"
                                   inputmode="decimal">
                            <div class="form-text fs-6">Deixe em branco para manter o valor atual do produto.</div>
                        </div>

                        <div class="d-flex gap-3">
                            <button type="button" class="btn btn-secondary btn-grande w-50" @click="fecharModalCorrigir()">Cancelar</button>
                            <button type="submit" class="btn btn-warning btn-grande w-50" :disabled="!podeSalvarCorrigir">
                                <i class="bi bi-check-lg"></i> Corrigir Estoque
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function estoqueComponent() {
    return {
        codigo: '',
        estoqueAtual: 0,
        quantidade: 1,
        valorUnitario: null,
        valorUnitarioTexto: '',
        bsModal: null,
        bsModalCorrigir: null,
        codigoCorrigir: '',
        estoqueCorrigirAtual: 0,
        estoqueCorrigirNovo: 0,
        valorUnitarioCorrigir: null,
        valorUnitarioCorrigirTexto: '',

        init() {
            this.bsModal = new bootstrap.Modal(document.getElementById('modalEntrada'));
            this.bsModalCorrigir = new bootstrap.Modal(document.getElementById('modalCorrigir'));
        },

        abrirModal(el) {
            this.codigo = el.dataset.produtoCodigo;
            this.estoqueAtual = parseInt(el.dataset.produtoEstoque, 10);
            const valor = el.dataset.produtoValor;
            this.valorUnitario = (valor !== undefined && valor !== '') ? parseFloat(valor) : null;
            this.valorUnitarioTexto = (this.valorUnitario !== null && this.valorUnitario > 0)
                ? new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(this.valorUnitario)
                : '';
            this.quantidade = 1;
            this.bsModal.show();
        },

        formatarInputValorUnitario(e) {
            let valor = e.target.value.replace(/\D/g, '');
            if (!valor) {
                this.valorUnitarioTexto = '';
                this.valorUnitario = null;
                return;
            }
            let numero = (parseInt(valor, 10) / 100).toFixed(2);
            this.valorUnitario = parseFloat(numero);
            this.valorUnitarioTexto = new Intl.NumberFormat('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(numero);
        },

        fecharModal() {
            this.bsModal.hide();
        },

        abrirModalCorrigir(el) {
            this.codigoCorrigir = el.dataset.produtoCodigo;
            this.estoqueCorrigirAtual = parseInt(el.dataset.produtoEstoque, 10);
            this.estoqueCorrigirNovo = this.estoqueCorrigirAtual;
            const valor = el.dataset.produtoValor;
            this.valorUnitarioCorrigir = (valor !== undefined && valor !== '') ? parseFloat(valor) : null;
            this.valorUnitarioCorrigirTexto = (this.valorUnitarioCorrigir !== null && this.valorUnitarioCorrigir > 0)
                ? new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(this.valorUnitarioCorrigir)
                : '';
            this.bsModalCorrigir.show();
        },

        formatarInputValorUnitarioCorrigir(e) {
            let valor = e.target.value.replace(/\D/g, '');
            if (!valor) {
                this.valorUnitarioCorrigirTexto = '';
                this.valorUnitarioCorrigir = null;
                return;
            }
            let numero = (parseInt(valor, 10) / 100).toFixed(2);
            this.valorUnitarioCorrigir = parseFloat(numero);
            this.valorUnitarioCorrigirTexto = new Intl.NumberFormat('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(numero);
        },

        fecharModalCorrigir() {
            this.bsModalCorrigir.hide();
        },

        get podeSalvar() {
            return this.codigo !== '' && this.quantidade >= 1;
        },

        get podeSalvarCorrigir() {
            return this.codigoCorrigir !== '' && this.estoqueCorrigirNovo >= 0;
        }
    }
}
</script>
@endsection
