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

<div x-data="clienteComponent()">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="fw-bold mb-0"><i class="bi bi-person-lines-fill me-2"></i> Cadastro de Clientes</h3>
        <button type="button" class="btn btn-success btn-grande px-4" @click="abrirCadastro()">
            <i class="bi bi-person-plus-fill me-1"></i> Cadastrar Cliente
        </button>
    </div>

    <div class="card card-pdv p-4 mb-4">
        <form method="GET" action="{{ route('clientes.index') }}" class="row g-3">
            <div class="col-md-8">
                <label class="form-label fw-bold">Buscar cliente</label>
                <input type="text" name="q" class="form-control form-control-lg-custom" value="{{ request('q') }}" placeholder="Pesquise por nome, sobrenome, telefone ou CPF">
            </div>
            <div class="col-md-4 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary btn-grande w-50">
                    <i class="bi bi-search"></i> Buscar
                </button>
                @if(request('q'))
                    <a href="{{ route('clientes.index') }}" class="btn btn-secondary btn-grande w-50">Limpar</a>
                @endif
            </div>
        </form>
    </div>

    <div class="card card-pdv p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle" style="font-size: 18px;">
                <thead class="table-secondary">
                    <tr>
                        <th>Nome Completo</th>
                        <th>CPF</th>
                        <th>Telefone</th>
                        <th>Endereço</th>
                        <th class="text-center">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($clientes as $cliente)
                        <tr>
                            <td class="fw-bold">{{ $cliente->nome_completo }}</td>
                            <td>{{ $cliente->cpf_mascarado ?: '—' }}</td>
                            <td>{{ $cliente->telefone_mascarado }}</td>
                            <td>
                                @if($cliente->endereco)
                                    {{ $cliente->endereco }}@if($cliente->numero), {{ $cliente->numero }}@endif
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <button type="button"
                                        class="btn btn-warning btn-lg fw-bold px-3 me-2"
                                        data-cliente-id="{{ $cliente->id }}"
                                        data-cliente-cpf="{{ $cliente->cpf_mascarado }}"
                                        data-cliente-nome="{{ $cliente->nome }}"
                                        data-cliente-sobrenome="{{ $cliente->sobrenome }}"
                                        data-cliente-telefone="{{ $cliente->telefone_mascarado }}"
                                        data-cliente-endereco="{{ $cliente->endereco }}"
                                        data-cliente-numero="{{ $cliente->numero }}"
                                        @click="abrirEdicao($el)">
                                    <i class="bi bi-pencil-square me-1"></i> Editar
                                </button>
                                <button type="button"
                                        class="btn btn-danger btn-lg fw-bold px-3"
                                        data-cliente-id="{{ $cliente->id }}"
                                        data-cliente-nome="{{ $cliente->nome_completo }}"
                                        @click="abrirExclusao($el)">
                                    <i class="bi bi-trash me-1"></i> Excluir
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted fs-4">
                                @if(request('q'))
                                    Nenhum cliente encontrado para a busca.
                                @else
                                    Nenhum cliente cadastrado ainda.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-center mt-4">
            {{ $clientes->links() }}
        </div>
    </div>

    <!-- Modal Cadastrar / Editar Cliente -->
    <div class="modal fade" id="modalCliente" tabindex="-1" aria-hidden="true" x-ref="modalClienteRef">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content card-pdv">
                <div class="modal-header bg-success text-white">
                    <h3 class="modal-title fw-bold"><i class="bi bi-person-lines-fill"></i> <span x-text="tituloModal"></span></h3>
                    <button type="button" class="btn-close btn-close-white" @click="fecharModal()"></button>
                </div>
                <div class="modal-body p-4">
                    <form method="POST" :action="actionUrl">
                        @csrf
                        <input type="hidden" name="_method" :value="metodo">
                        <input type="hidden" name="id" :value="clienteId">

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-bold">CPF (opcional)</label>
                                <input type="text" name="cpf" class="form-control form-control-lg-custom" x-model="cpf" @input="formatarCpf($event)" maxlength="14" placeholder="000.000.000-00">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Nome <span class="text-danger">*</span></label>
                                <input type="text" name="nome" class="form-control form-control-lg-custom" x-model="nome" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-bold">Sobrenome <span class="text-danger">*</span></label>
                                <input type="text" name="sobrenome" class="form-control form-control-lg-custom" x-model="sobrenome" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Telefone <span class="text-danger">*</span></label>
                                <input type="text" name="telefone" class="form-control form-control-lg-custom" x-model="telefone" @input="formatarTelefone($event)" maxlength="15" placeholder="(00) 00000-0000" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Endereço (opcional)</label>
                                <input type="text" name="endereco" class="form-control form-control-lg-custom" x-model="endereco" placeholder="Rua, avenida, etc.">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Número (opcional)</label>
                                <input type="text" name="numero" class="form-control form-control-lg-custom" x-model="numero" maxlength="20" placeholder="Ex.: 123">
                            </div>
                        </div>

                        <div class="d-flex gap-3 mt-4">
                            <button type="button" class="btn btn-secondary btn-grande w-50" @click="fecharModal()">Cancelar</button>
                            <button type="submit" class="btn btn-finalizar btn-grande w-50" :disabled="!podeSalvar">
                                <i class="bi bi-check-lg"></i> <span x-text="metodo === 'PUT' ? 'Salvar Alterações' : 'Cadastrar Cliente'"></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Excluir Cliente -->
    <div class="modal fade" id="modalExcluirCliente" tabindex="-1" aria-hidden="true" x-ref="modalExcluirRef">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content card-pdv">
                <div class="modal-header bg-danger text-white">
                    <h3 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle"></i> Excluir Cliente</h3>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-danger fs-4">
                        <strong>Atenção!</strong> O cliente <strong><span x-text="nomeExclusao"></span></strong> será excluído
                        do cadastro. Esta ação <strong>não pode ser desfeita</strong>.
                    </div>
                    <div class="text-muted fs-5 mb-4">
                        As vendas já registradas para esse cliente não serão apagadas.
                    </div>
                    <form method="POST" :action="actionUrl">
                        @csrf
                        <input type="hidden" name="_method" value="DELETE">
                        <div class="d-flex gap-3">
                            <button type="button" class="btn btn-secondary btn-grande w-50" data-bs-dismiss="modal">Voltar</button>
                            <button type="submit" class="btn btn-danger btn-grande w-50">
                                <i class="bi bi-trash me-1"></i> Sim, excluir cliente
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function clienteComponent() {
    return {
        clienteId: null,
        cpf: '',
        nome: '',
        sobrenome: '',
        telefone: '',
        endereco: '',
        numero: '',
        metodo: '',
        actionUrl: "{{ route('clientes.store') }}",
        tituloModal: 'Cadastrar Cliente',
        nomeExclusao: '',
        bsModal: null,
        bsModalExcluir: null,

        init() {
            this.bsModal = new bootstrap.Modal(document.getElementById('modalCliente'));
            this.bsModalExcluir = new bootstrap.Modal(document.getElementById('modalExcluirCliente'));
        },

        abrirCadastro() {
            this.clienteId = null;
            this.cpf = '';
            this.nome = '';
            this.sobrenome = '';
            this.telefone = '';
            this.endereco = '';
            this.numero = '';
            this.metodo = '';
            this.actionUrl = "{{ route('clientes.store') }}";
            this.tituloModal = 'Cadastrar Cliente';
            this.bsModal.show();
        },

        abrirEdicao(el) {
            this.clienteId = el.dataset.clienteId;
            this.cpf = el.dataset.clienteCpf || '';
            this.nome = el.dataset.clienteNome || '';
            this.sobrenome = el.dataset.clienteSobrenome || '';
            this.telefone = el.dataset.clienteTelefone || '';
            this.endereco = el.dataset.clienteEndereco || '';
            this.numero = el.dataset.clienteNumero || '';
            this.metodo = 'PUT';
            this.actionUrl = '/clientes/' + this.clienteId;
            this.tituloModal = 'Editar Cliente';
            this.bsModal.show();
        },

        abrirExclusao(el) {
            this.clienteId = el.dataset.clienteId;
            this.nomeExclusao = el.dataset.clienteNome || '';
            this.actionUrl = '/clientes/' + this.clienteId;
            this.bsModalExcluir.show();
        },

        fecharModal() {
            this.bsModal.hide();
        },

        formatarCpf(e) {
            const digitos = e.target.value.replace(/\D/g, '').slice(0, 11);
            let saida = digitos;
            if (digitos.length > 9) {
                saida = digitos.slice(0, 3) + '.' + digitos.slice(3, 6) + '.' + digitos.slice(6, 9) + '-' + digitos.slice(9, 11);
            } else if (digitos.length > 6) {
                saida = digitos.slice(0, 3) + '.' + digitos.slice(3, 6) + '.' + digitos.slice(6);
            } else if (digitos.length > 3) {
                saida = digitos.slice(0, 3) + '.' + digitos.slice(3);
            }
            this.cpf = saida;
        },

        formatarTelefone(e) {
            const digitos = e.target.value.replace(/\D/g, '').slice(0, 11);
            let saida = digitos;
            if (digitos.length > 10) {
                saida = '(' + digitos.slice(0, 2) + ') ' + digitos.slice(2, 7) + '-' + digitos.slice(7, 11);
            } else if (digitos.length > 6) {
                saida = '(' + digitos.slice(0, 2) + ') ' + digitos.slice(2, 6) + '-' + digitos.slice(6);
            } else if (digitos.length > 2) {
                saida = '(' + digitos.slice(0, 2) + ') ' + digitos.slice(2);
            } else if (digitos.length > 0) {
                saida = '(' + digitos;
            }
            this.telefone = saida;
        },

        get podeSalvar() {
            return this.nome.trim().length >= 2 && this.sobrenome.trim().length >= 2 && this.telefone.trim().length >= 5;
        }
    }
}
</script>
@endsection
