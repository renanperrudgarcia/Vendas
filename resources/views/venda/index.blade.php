@extends('layouts.app')

@section('content')
@php
    $modoEdicao = isset($venda);
@endphp

<div x-data="pdvComponent({{ $modoEdicao ? json_encode($venda->load(['itens', 'recebimentos'])) : 'null' }}, {{ json_encode($produtos) }})" class="row g-4" @keydown.window.f2.prevent="abrirModal()">
    
    <!-- Banner Modo Edição -->
    <template x-if="vendaId">
        <div class="col-12">
            <div class="alert alert-warning border-3 border-warning d-flex justify-content-between align-items-center p-3 shadow-sm" role="alert">
                <div class="fs-4 fw-bold text-dark">
                    <i class="bi bi-pencil-square me-2 text-warning"></i>
                    Modo de Edição: Alterando Venda #<span x-text="vendaId"></span>
                </div>
                <a href="{{ route('venda.index') }}" class="btn btn-dark btn-lg fw-bold">
                    <i class="bi bi-x-circle me-1"></i> Cancelar Edição
                </a>
            </div>
        </div>
    </template>

    <!-- Alerta de Sucesso -->
    <template x-if="mensagemSucesso">
        <div class="col-12">
            <div class="alert alert-success fs-3 fw-bold text-center py-3 shadow" role="alert">
                <i class="bi bi-check-circle-fill me-2"></i> <span x-text="mensagemSucesso"></span>
            </div>
        </div>
    </template>

    <!-- Coluna Esquerda: Dados Cliente + Tabela Itens -->
    <div class="col-lg-7">
        <div class="card card-pdv p-4 mb-4">
            <h4 class="fw-bold mb-3 text-secondary"><i class="bi bi-person"></i> Identificação do Cliente <span class="text-danger">*</span></h4>
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label fw-bold">Cliente <span class="text-danger">*</span></label>
                    <div class="position-relative">
                        <input type="text"
                               class="form-control form-control-lg-custom"
                               x-model="buscaCliente"
                               @input="buscarClientes()"
                               @focus="mostrarResultados = true"
                               @keydown.escape="fecharBuscaCliente()"
                               placeholder="Digite para buscar o cliente" autocomplete="off" required>
                        <template x-if="clienteId">
                            <button type="button"
                                    class="btn btn-sm btn-outline-danger position-absolute top-50 translate-middle-y"
                                    style="right: 10px; z-index: 5;"
                                    @click="limparCliente()"
                                    title="Limpar cliente selecionado">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </template>

                        <!-- Lista de resultados da busca -->
                        <div x-show="mostrarResultados && resultados.length > 0"
                             x-transition
                             class="list-group position-absolute w-100 shadow-lg mt-1"
                             style="z-index: 50;">
                            <template x-for="c in resultados" :key="c.id">
                                <button type="button"
                                        class="list-group-item list-group-item-action fs-5 text-start"
                                        @click="selecionarCliente(c)">
                                    <div class="fw-bold"><i class="bi bi-person me-1"></i><span x-text="c.nome_completo"></span></div>
                                    <div class="text-muted small">
                                        <i class="bi bi-telephone me-1"></i><span x-text="c.telefone"></span>
                                        <template x-if="c.cpf">
                                            <span class="ms-2"><i class="bi bi-credit-card-2-front me-1"></i><span x-text="c.cpf"></span></span>
                                        </template>
                                    </div>
                                </button>
                            </template>
                        </div>

                        <template x-if="mostrarResultados && !clienteId && buscando">
                            <div class="text-muted fs-6 mt-2"><i class="bi bi-arrow-repeat me-1"></i> Buscando...</div>
                        </template>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Telefone</label>
                    <input type="text" class="form-control form-control-lg-custom" x-model="contato" placeholder="(00) 00000-0000" disabled>
                </div>
            </div>
        </div>

        <div class="card card-pdv p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h4 class="fw-bold text-secondary mb-0"><i class="bi bi-bag"></i> Produtos da Venda <span class="text-danger">*</span></h4>
                <button type="button" class="btn btn-primary btn-grande px-4" @click="abrirModal()">
                    <i class="bi bi-plus-lg fs-3"></i> Adicionar Produto (F2)
                </button>
            </div>

            <!-- Tabela de Itens -->
            <div class="table-responsive">
                <table class="table table-hover align-middle" style="font-size: 20px;">
                    <thead class="table-secondary">
                        <tr>
                            <th>Qtd</th>
                            <th>Produto</th>
                            <th class="text-end">Valor Unit.</th>
                            <th class="text-end">Total</th>
                            <th class="text-center">Ação</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(item, index) in itens" :key="index">
                            <tr>
                                <td class="fw-bold" x-text="item.quantidade"></td>
                                <td x-text="item.produto"></td>
                                <td class="text-end" x-text="formatarMoeda(item.valor_unitario)"></td>
                                <td class="text-end fw-bold" x-text="formatarMoeda(item.valor_total)"></td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-warning btn-lg py-2 px-3 me-1" @click="editarItem(index)">
                                        <i class="bi bi-pencil-square fs-4"></i> Editar
                                    </button>
                                    <button type="button" class="btn btn-danger btn-lg py-2 px-3" @click="removerItem(index)">
                                        <i class="bi bi-trash fs-4"></i> Excluir
                                    </button>
                                </td>
                            </tr>
                        </template>
                        <template x-if="itens.length === 0">
                            <tr>
                                <td colspan="5" class="text-center py-5 text-muted fs-4">
                                    Nenhum produto adicionado. Clique no botão azul <strong>+ Adicionar Produto</strong> acima.
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Coluna Direita: Pagamentos + Totais + Finalizar -->
    <div class="col-lg-5">
        <div class="card card-pdv p-4">
            <h4 class="fw-bold mb-3 text-secondary"><i class="bi bi-cash-coin"></i> Pagamentos</h4>

            <div class="mb-3">
                <template x-if="pagamentos.length === 0">
                    <div class="alert alert-secondary border-2 p-3 mb-3 text-dark">
                        <i class="bi bi-receipt me-2"></i> <strong>Nenhum pagamento agora.</strong> Toda a venda ficará <strong>a prazo</strong> — registre o pagamento depois na tela Recebimentos.
                    </div>
                </template>

                <template x-for="(pag, index) in pagamentos" :key="index">
                    <div class="mb-2">
                        <div class="row g-2 align-items-center">
                            <div class="col-7">
                                <select class="form-select form-control-lg-custom" x-model="pag.forma_pagamento">
                                    <template x-for="fp in formasPagamento" :key="fp">
                                        <option :value="fp" x-text="fp"></option>
                                    </template>
                                </select>
                            </div>
                            <div class="col-4">
                                <input type="text" class="form-control form-control-lg-custom text-end" x-model="pag.valor_texto" @input="formatarValorPagamento(index, $event)" placeholder="0,00" inputmode="decimal">
                            </div>
                            <div class="col-1 text-center">
                                <button type="button" class="btn btn-outline-danger btn-lg py-2 px-2" @click="removerPagamento(index)" title="Remover pagamento">
                                    <i class="bi bi-x-lg"></i>
                                </button>
                            </div>
                        </div>
                        <template x-if="pag.forma_pagamento === 'Cartão Crédito'">
                            <div class="row g-2 align-items-center mt-1">
                                <div class="col-auto">
                                    <label class="form-label fw-bold mb-0">Parcelas:</label>
                                </div>
                                <div class="col-4">
                                    <select class="form-select form-control-lg-custom" x-model.number="pag.parcelas">
                                        <template x-for="n in 12" :key="n">
                                            <option :value="n" x-text="n + 'x'"></option>
                                        </template>
                                    </select>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            <button type="button" class="btn btn-outline-primary btn-grande w-100 mb-3" @click="adicionarPagamento()">
                <i class="bi bi-plus-lg me-1"></i> Adicionar Pagamento
            </button>

            <template x-if="totalPago > 0">
                <div class="d-flex justify-content-between fs-5 mb-2">
                    <span>Total pago:</span>
                    <span class="fw-bold text-success" x-text="formatarMoeda(totalPago)"></span>
                </div>
            </template>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="fs-5 fw-bold">Fica a prazo:</span>
                <span class="fw-bold fs-5" :class="totalPrazo > 0 ? 'text-danger' : 'text-muted'" x-text="formatarMoeda(totalPrazo)"></span>
            </div>

            <template x-if="troco > 0.001">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fs-5 fw-bold text-success"><i class="bi bi-cash-stack me-1"></i> Troco:</span>
                    <span class="fw-bold fs-5 text-success" x-text="formatarMoeda(troco)"></span>
                </div>
            </template>

            <template x-if="totalPrazo > 0">
                <div class="alert alert-warning border-2 border-warning p-3 mb-4 text-dark shadow-sm">
                    <i class="bi bi-receipt me-2"></i> <strong>R$ <span x-text="formatarMoeda(totalPrazo)"></span> ficará a prazo.</strong>
                    Registre o pagamento na tela <strong>Recebimentos</strong> quando o cliente pagar.
                </div>
            </template>
            <template x-if="pagamentos.length > 0 && totalPrazo <= 0 && totalFinal > 0">
                <div class="alert alert-success border-2 border-success p-3 mb-4 text-dark shadow-sm">
                    <i class="bi bi-check-circle-fill me-2"></i> <strong>Venda quitada à vista.</strong>
                </div>
            </template>

            <hr class="my-4">

            <!-- Resumo Financeiro -->
            <div class="d-flex justify-content-between fs-4 mb-2">
                <span>Subtotal:</span>
                <span class="fw-bold" x-text="formatarMoeda(subtotal)"></span>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="fs-4">Desconto (R$):</span>
                <input type="text" class="form-control form-control-lg-custom text-end" style="width: 160px;" x-model="descontoTexto" @input="formatarInputDesconto($event)" placeholder="0,00">
            </div>

            <div class="card bg-light p-3 text-center mb-4 border-2 border-success">
                <div class="text-muted fs-5 fw-bold uppercase">VALOR TOTAL</div>
                <div class="total-destaque" x-text="formatarMoeda(totalFinal)"></div>
            </div>

            <!-- Informação visual das pendências -->
            <template x-if="!podeFinalizar">
                <div class="alert alert-warning border-2 border-warning p-3 mb-4 text-dark shadow-sm">
                    <div class="fw-bold mb-2 fs-5"><i class="bi bi-exclamation-triangle-fill text-warning me-2"></i> Para liberar o botão:</div>
                    <ul class="mb-0 ps-3 fs-5">
                        <template x-if="itensSemEstoque.length > 0">
                            <template x-for="p in itensSemEstoque" :key="p.codigo">
                                <li>Estoque insuficiente para <strong x-text="p.codigo"></strong> (disponível: <span x-text="p.disponivel"></span>, solicitado: <span x-text="p.solicitado"></span>)</li>
                            </template>
                        </template>
                        <template x-if="!temClienteSelecionado">
                            <li>Selecione um <strong>cliente cadastrado</strong> na busca</li>
                        </template>
                        <template x-if="itens.length === 0">
                            <li>Adicione <strong>pelo menos 1 produto</strong></li>
                        </template>
                        <template x-if="totalFinal <= 0 && itens.length > 0">
                            <li>O <strong>Valor Total</strong> precisa ser maior que R$ 0,00</li>
                        </template>
                        <template x-if="trocoInvalido && itens.length > 0 && totalFinal > 0">
                            <li>O excedente (<strong x-text="formatarMoeda(totalPago - totalFinal)"></strong>) precisa ser coberto em <strong>Dinheiro</strong> para gerar troco</li>
                        </template>
                    </ul>
                </div>
            </template>

            <!-- Botão Finalizar / Salvar -->
            <button type="button" class="btn btn-finalizar btn-grande w-100 shadow" 
                    :disabled="!podeFinalizar || enviando"
                    @click="finalizarVenda()">
                <i class="bi bi-check-lg fs-1"></i>
                <span x-text="enviando ? 'GRAVANDO...' : (vendaId ? '[ SALVAR ALTERAÇÕES ]' : '[ FINALIZAR VENDA ]')"></span>
            </button>
        </div>
    </div>

    <!-- Modal Inclusão Produto -->
    <div class="modal fade" id="modalProduto" tabindex="-1" aria-hidden="true" x-ref="modalRef">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content card-pdv">
                <div class="modal-header bg-primary text-white">
                    <h3 class="modal-title fw-bold"><i class="bi bi-cart-plus"></i> <span x-text="indiceEditando === null ? 'Adicionar Produto' : 'Editar Produto'"></span></h3>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <form @submit.prevent="adicionarItem()">
                        <div class="mb-3">
                            <label class="form-label fw-bold fs-4">Produto</label>
                            <select class="form-select form-control-lg-custom" x-model="novoItem.produto" x-ref="inputProduto" required>
                                <option value="">Selecione o produto</option>
                                <template x-for="p in produtosDisponiveis" :key="p.codigo">
                                    <option :value="p.codigo" x-text="p.estoque === null ? p.codigo : p.codigo + ' (estoque: ' + p.estoque + ')'"></option>
                                </template>
                            </select>
                            <template x-if="estoqueDoProdutoSelecionado !== null">
                                <div class="form-text fs-5 fw-bold" :class="estoqueDoProdutoSelecionado >= novoItem.quantidade ? 'text-success' : 'text-danger'">
                                    <i class="bi bi-box-seam me-1"></i>
                                    Estoque disponível: <span x-text="estoqueDoProdutoSelecionado"></span>
                                    <template x-if="estoqueDoProdutoSelecionado < novoItem.quantidade">
                                        <span>— quantidade maior que o estoque!</span>
                                    </template>
                                </div>
                            </template>
                            <template x-if="valorUnitarioDoProdutoSelecionado !== null">
                                <div class="form-text fs-5 fw-bold" :class="valorUnitarioDoProdutoSelecionado > 0 ? 'text-success' : 'text-danger'">
                                    <i class="bi bi-tag me-1"></i>
                                    Valor unitário: <span x-text="formatarMoeda(valorUnitarioDoProdutoSelecionado)"></span>
                                    <template x-if="valorUnitarioDoProdutoSelecionado <= 0">
                                        <span>— cadastre o valor do produto na tela de Estoque!</span>
                                    </template>
                                </div>
                            </template>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-bold fs-4">Quantidade</label>
                            <input type="number" min="1" class="form-control form-control-lg-custom" x-model.number="novoItem.quantidade" required>
                        </div>
                        <div class="d-flex gap-3">
                            <button type="button" class="btn btn-secondary btn-grande w-50" data-bs-dismiss="modal">Cancelar</button>
                            <button type="submit" class="btn btn-success btn-grande w-50" x-text="indiceEditando === null ? 'Adicionar à Lista' : 'Salvar Alterações'"></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
function pdvComponent(vendaExistente = null, produtos = []) {
    return {
        vendaId: vendaExistente ? vendaExistente.id : null,
        clienteId: null,
        cliente: vendaExistente ? vendaExistente.cliente : '',
        buscaCliente: vendaExistente ? vendaExistente.cliente : '',
        contato: vendaExistente ? (vendaExistente.contato || '') : '',
        resultados: [],
        mostrarResultados: false,
        buscando: false,
        buscaTimeout: null,
        formasPagamento: ['Dinheiro', 'PIX', 'Cartão Débito', 'Cartão Crédito'],
        pagamentos: vendaExistente && vendaExistente.recebimentos && vendaExistente.recebimentos.length > 0
            ? vendaExistente.recebimentos
                .filter(r => r.automatico)
                .map(r => ({
                    forma_pagamento: r.forma_pagamento,
                    valor: parseFloat(r.valor),
                    valor_texto: new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(r.valor),
                    parcelas: r.parcelas || 1
                }))
            : [{ forma_pagamento: 'Dinheiro', valor: 0, valor_texto: '', parcelas: 1 }],
        desconto: vendaExistente ? parseFloat(vendaExistente.desconto) : 0,
        descontoTexto: vendaExistente && parseFloat(vendaExistente.desconto) > 0 ? new Intl.NumberFormat('pt-BR', { minimumFractionDigits: 2 }).format(vendaExistente.desconto) : '',
        itens: vendaExistente ? vendaExistente.itens.map(item => ({
            quantidade: item.quantidade,
            produto: item.produto,
            valor_unitario: parseFloat(item.valor_unitario),
            valor_total: parseFloat(item.valor_total)
        })) : [],
        produtos: produtos,
        novoItem: { quantidade: 1, produto: '' },
        mensagemSucesso: '',
        enviando: false,
        bsModal: null,
        indiceEditando: null,

        init() {
            this.bsModal = new bootstrap.Modal(document.getElementById('modalProduto'));
        },

        buscarClientes() {
            clearTimeout(this.buscaTimeout);
            this.mostrarResultados = true;

            const termo = (this.buscaCliente || '').trim();
            if (termo.length < 2) {
                this.resultados = [];
                this.buscando = false;
                if (this.clienteId) {
                    this.clienteId = null;
                    this.cliente = this.buscaCliente;
                    this.contato = '';
                }
                return;
            }

            this.buscando = true;
            this.buscaTimeout = setTimeout(() => {
                fetch('/clientes/buscar?q=' + encodeURIComponent(termo))
                    .then(r => r.json())
                    .then(dados => {
                        this.resultados = dados;
                        this.buscando = false;
                    })
                    .catch(() => {
                        this.resultados = [];
                        this.buscando = false;
                    });
            }, 300);
        },

        selecionarCliente(c) {
            this.clienteId = c.id;
            this.cliente = c.nome_completo;
            this.buscaCliente = c.nome_completo;
            this.contato = c.telefone;
            this.resultados = [];
            this.mostrarResultados = false;
        },

        limparCliente() {
            this.clienteId = null;
            this.cliente = '';
            this.buscaCliente = '';
            this.contato = '';
            this.resultados = [];
            this.mostrarResultados = false;
        },

        fecharBuscaCliente() {
            this.resultados = [];
            this.mostrarResultados = false;
            if (this.clienteId) {
                this.buscaCliente = this.cliente;
            }
        },

        get temClienteSelecionado() {
            if (this.vendaId) {
                return this.clienteId !== null || this.cliente.trim().length >= 2;
            }
            return this.clienteId !== null;
        },

        get produtosDisponiveis() {
            const atual = this.novoItem.produto;
            if (atual && !this.produtos.some(p => p.codigo === atual)) {
                return [...this.produtos, { codigo: atual, estoque: null, valor_unitario: null }];
            }
            return this.produtos;
        },

        get valorUnitarioDoProdutoSelecionado() {
            if (!this.novoItem.produto) {
                return null;
            }
            const produto = this.produtos.find(p => p.codigo === this.novoItem.produto);
            return produto ? (parseFloat(produto.valor_unitario) || 0) : null;
        },

        estoqueEfetivo(codigo) {
            const produto = this.produtos.find(p => p.codigo === codigo);
            if (!produto) {
                return null;
            }
            let total = produto.estoque;
            if (this.vendaId) {
                total += this.itens
                    .filter(item => item.produto === codigo)
                    .reduce((acc, item) => acc + item.quantidade, 0);
            }
            return total;
        },

        get estoqueDoProdutoSelecionado() {
            if (!this.novoItem.produto) {
                return null;
            }
            return this.estoqueEfetivo(this.novoItem.produto);
        },

        get itensSemEstoque() {
            const consumidos = {};
            this.itens.forEach(item => {
                if (this.produtos.some(p => p.codigo === item.produto)) {
                    consumidos[item.produto] = (consumidos[item.produto] || 0) + item.quantidade;
                }
            });
            const problemas = [];
            Object.keys(consumidos).forEach(codigo => {
                const disponivel = this.estoqueEfetivo(codigo);
                if (disponivel !== null && consumidos[codigo] > disponivel) {
                    problemas.push({ codigo, disponivel, solicitado: consumidos[codigo] });
                }
            });
            return problemas;
        },

        abrirModal() {
            this.indiceEditando = null;
            this.novoItem = { quantidade: 1, produto: '' };
            this.bsModal.show();
            setTimeout(() => this.$refs.inputProduto.focus(), 300);
        },

        formatarInputDesconto(e) {
            let valor = e.target.value.replace(/\D/g, '');
            if (!valor) {
                this.descontoTexto = '';
                this.desconto = 0;
                return;
            }
            let numero = (parseInt(valor, 10) / 100).toFixed(2);
            this.desconto = parseFloat(numero);
            this.descontoTexto = new Intl.NumberFormat('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(numero);
        },

        adicionarPagamento() {
            this.pagamentos.push({ forma_pagamento: 'Dinheiro', valor: 0, valor_texto: '', parcelas: 1 });
        },

        removerPagamento(index) {
            this.pagamentos.splice(index, 1);
        },

        formatarValorPagamento(index, e) {
            let valor = e.target.value.replace(/\D/g, '');
            if (!valor) {
                this.pagamentos[index].valor_texto = '';
                this.pagamentos[index].valor = 0;
                return;
            }
            let numero = (parseInt(valor, 10) / 100).toFixed(2);
            this.pagamentos[index].valor = parseFloat(numero);
            this.pagamentos[index].valor_texto = new Intl.NumberFormat('pt-BR', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }).format(numero);
        },

        adicionarItem() {
            if (!this.novoItem.produto || this.novoItem.quantidade < 1) {
                alert('Selecione o produto e informe a quantidade!');
                return;
            }
            const produto = this.produtos.find(p => p.codigo === this.novoItem.produto);
            const valorUnitario = produto ? (parseFloat(produto.valor_unitario) || 0) : 0;
            if (valorUnitario <= 0) {
                alert('O produto ' + this.novoItem.produto + ' não possui valor unitário cadastrado. Registre o valor na tela de Estoque.');
                return;
            }
            if (this.estoqueDoProdutoSelecionado !== null && this.novoItem.quantidade > this.estoqueDoProdutoSelecionado) {
                alert('Estoque insuficiente para ' + this.novoItem.produto
                    + '. Disponível: ' + this.estoqueDoProdutoSelecionado
                    + ', solicitado: ' + this.novoItem.quantidade + '.');
                return;
            }
            const valorTotal = this.novoItem.quantidade * valorUnitario;
            const item = {
                quantidade: this.novoItem.quantidade,
                produto: this.novoItem.produto.trim(),
                valor_unitario: parseFloat(valorUnitario),
                valor_total: parseFloat(valorTotal)
            };

            if (this.indiceEditando === null) {
                this.itens.push(item);
            } else {
                this.itens.splice(this.indiceEditando, 1, item);
            }

            this.bsModal.hide();
            this.indiceEditando = null;
        },

        editarItem(index) {
            const item = this.itens[index];
            this.indiceEditando = index;
            this.novoItem = {
                quantidade: item.quantidade,
                produto: item.produto,
            };
            this.bsModal.show();
            setTimeout(() => this.$refs.inputProduto.focus(), 300);
        },

        removerItem(index) {
            this.itens.splice(index, 1);
        },

        get subtotal() {
            return this.itens.reduce((acc, item) => acc + item.valor_total, 0);
        },

        get totalFinal() {
            const desc = parseFloat(this.desconto) || 0;
            return Math.max(0, this.subtotal - desc);
        },

        get totalPago() {
            return this.pagamentos.reduce((acc, pag) => acc + (parseFloat(pag.valor) || 0), 0);
        },

        get totalPrazo() {
            return Math.max(0, this.totalFinal - this.totalPago);
        },

        get totalPagoEmDinheiro() {
            return this.pagamentos
                .filter(p => p.forma_pagamento === 'Dinheiro')
                .reduce((acc, pag) => acc + (parseFloat(pag.valor) || 0), 0);
        },

        get troco() {
            const excedente = this.totalPago - this.totalFinal;
            if (excedente > 0.001 && excedente <= this.totalPagoEmDinheiro + 0.001) {
                return excedente;
            }
            return 0;
        },

        get trocoInvalido() {
            const excedente = this.totalPago - this.totalFinal;
            return excedente > 0.001 && excedente > this.totalPagoEmDinheiro + 0.001;
        },

        get podeFinalizar() {
            if (!this.temClienteSelecionado || this.itens.length === 0 || this.totalFinal <= 0) {
                return false;
            }
            if (this.itensSemEstoque.length > 0) {
                return false;
            }
            if (this.trocoInvalido) {
                return false;
            }
            return true;
        },

        formatarMoeda(valor) {
            return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(valor || 0);
        },

        async finalizarVenda() {
            if (!this.temClienteSelecionado) {
                alert('Selecione um cliente cadastrado na busca antes de finalizar a venda!');
                return;
            }
            if (this.itens.length === 0) {
                alert('Adicione pelo menos um produto à venda!');
                return;
            }
            if (this.totalFinal <= 0) {
                alert('O valor total da venda deve ser maior que zero!');
                return;
            }

            this.enviando = true;
            
            const url = this.vendaId ? `/venda/${this.vendaId}` : "{{ route('venda.store') }}";
            const method = this.vendaId ? 'PUT' : 'POST';

            try {
                const response = await fetch(url, {
                    method: method,
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    },
                    body: JSON.stringify({
                        cliente_id: this.clienteId,
                        cliente: this.cliente.trim(),
                        contato: this.contato.trim(),
                        subtotal: this.subtotal,
                        desconto: this.desconto,
                        total: this.totalFinal,
                        pagamentos: this.pagamentos
                            .filter(p => (parseFloat(p.valor) || 0) > 0)
                            .map(p => ({
                                forma_pagamento: p.forma_pagamento,
                                valor: p.valor,
                                parcelas: p.forma_pagamento === 'Cartão Crédito' ? (parseInt(p.parcelas, 10) || 1) : null
                            })),
                        itens: this.itens
                    })
                });

                const data = await response.json();
                if (data.success) {
                    this.mensagemSucesso = data.message;
                    if (this.vendaId) {
                        setTimeout(() => {
                            window.location.href = "{{ route('vendas.index') }}";
                        }, 1500);
                    } else {
                        this.limparTela();
                        setTimeout(() => { this.mensagemSucesso = ''; }, 3000);
                    }
                } else {
                    alert(data.message || 'Erro ao gravar venda.');
                }
            } catch (e) {
                alert('Erro de comunicação com o servidor local.');
            } finally {
                this.enviando = false;
            }
        },

        limparTela() {
            this.clienteId = null;
            this.cliente = '';
            this.buscaCliente = '';
            this.contato = '';
            this.resultados = [];
            this.mostrarResultados = false;
            this.pagamentos = [{ forma_pagamento: 'Dinheiro', valor: 0, valor_texto: '', parcelas: 1 }];
            this.desconto = 0;
            this.descontoTexto = '';
            this.itens = [];
        }
    }
}
</script>
@endsection
