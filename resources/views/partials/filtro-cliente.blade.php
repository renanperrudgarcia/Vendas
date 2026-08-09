<div x-data='filtroClienteComponent(@json(request('cliente', '')))' class="position-relative">
    <label class="form-label fw-bold">Cliente</label>
    <input type="text"
           name="cliente"
           class="form-control form-control-lg-custom"
           x-model="termo"
           @input="buscar()"
           @focus="mostrar = true"
           @keydown.escape="fechar()"
           placeholder="Ex.: Maria"
           autocomplete="off">
    <div x-show="mostrar && resultados.length > 0"
         x-transition
         class="list-group position-absolute w-100 shadow-lg mt-1"
         style="z-index: 50;">
        <template x-for="c in resultados" :key="c.id">
            <button type="button"
                    class="list-group-item list-group-item-action fs-5 text-start"
                    @click="selecionar(c)">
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
    <template x-if="mostrar && buscando && resultados.length === 0">
        <div class="text-muted fs-6 mt-2"><i class="bi bi-arrow-repeat me-1"></i> Buscando...</div>
    </template>
</div>

<script>
function filtroClienteComponent(termoInicial = '') {
    return {
        termo: termoInicial || '',
        resultados: [],
        mostrar: false,
        buscando: false,
        timeout: null,

        buscar() {
            clearTimeout(this.timeout);
            this.mostrar = true;

            const termo = (this.termo || '').trim();
            if (termo.length < 2) {
                this.resultados = [];
                this.buscando = false;
                return;
            }

            this.buscando = true;
            this.timeout = setTimeout(() => {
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

        selecionar(c) {
            this.termo = c.nome_completo;
            this.resultados = [];
            this.mostrar = false;
        },

        fechar() {
            this.mostrar = false;
        }
    }
}
</script>
