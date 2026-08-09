<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Controle de Vendas - Brechó</title>
    <link href="{{ asset('vendor/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pdv-custom.css') }}">
    <script defer src="{{ asset('vendor/alpinejs/cdn.min.js') }}"></script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
</head>
<body>

    <!-- Menu Superior Simples -->
    <nav class="navbar navbar-dark bg-dark py-3">
        <div class="container-fluid px-4">
            <a class="navbar-brand fs-3 fw-bold" href="{{ route('venda.index') }}">
                <i class="bi bi-shop me-2"></i> Vendas
            </a>
            <div class="d-flex gap-3">
                <a href="{{ route('venda.index') }}" class="btn btn-outline-light btn-lg">
                    <i class="bi bi-cart-plus me-1"></i> Nova Venda (PDV)
                </a>
                <a href="{{ route('vendas.index') }}" class="btn btn-outline-info btn-lg">
                    <i class="bi bi-bar-chart me-1"></i> Vendas
                </a>
                <a href="{{ route('recebimentos.index') }}" class="btn btn-outline-success btn-lg">
                    <i class="bi bi-cash-coin me-1"></i> Recebimentos
                </a>
                <a href="{{ route('caixa.index') }}" class="btn btn-outline-light btn-lg">
                    <i class="bi bi-safe me-1"></i> Caixa
                </a>
                <a href="{{ route('estoque.index') }}" class="btn btn-outline-primary btn-lg">
                    <i class="bi bi-box-seam me-1"></i> Estoque
                </a>
                <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary btn-lg">
                    <i class="bi bi-person-lines-fill me-1"></i> Clientes
                </a>
                <a href="{{ route('backup.download') }}" class="btn btn-outline-warning btn-lg" title="Baixar Cópia do Banco">
                    <i class="bi bi-download me-1"></i> Salvar Backup
                </a>
            </div>
        </div>
    </nav>

    <main class="container-fluid p-4">
        @yield('content')
    </main>

    <script src="{{ asset('vendor/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
