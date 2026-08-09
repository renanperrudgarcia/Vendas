@extends('layouts.app')

@section('content')
@php
    $dataLabel = \Carbon\Carbon::parse($data)->format('d/m/Y');
    $formasExibicao = [
        'Dinheiro' => ['classe' => 'bg-success text-white', 'icone' => 'bi-cash-coin'],
        'PIX' => ['classe' => 'bg-info text-dark', 'icone' => 'bi-qr-code-scan'],
        'Cartão Débito' => ['classe' => 'bg-purple text-white', 'icone' => 'bi-credit-card'],
        'Cartão Crédito' => ['classe' => 'bg-dark text-white', 'icone' => 'bi-credit-card-2-front'],
    ];
    foreach ($porForma as $forma => $_) {
        if (!isset($formasExibicao[$forma])) {
            $formasExibicao[$forma] = ['classe' => 'bg-secondary text-white', 'icone' => 'bi-arrow-repeat'];
        }
    }
@endphp

<div class="card card-pdv p-4 mb-4">
    <h3 class="fw-bold mb-4"><i class="bi bi-safe"></i> Caixa do Dia</h3>
    <form method="GET" action="{{ route('caixa.index') }}" class="row g-3">
        <div class="col-md-3">
            <label class="form-label fw-bold">Dia do Caixa</label>
            <input type="date" name="data" class="form-control form-control-lg-custom" value="{{ $data }}">
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <button type="submit" class="btn btn-primary btn-grande w-100">
                <i class="bi bi-search"></i> Ver Caixa
            </button>
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <a href="{{ route('caixa.index', ['data' => $hoje]) }}" class="btn btn-outline-success btn-grande w-100">
                <i class="bi bi-calendar-check"></i> Hoje
            </a>
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <a href="{{ route('caixa.index', ['data' => \Carbon\Carbon::yesterday()->toDateString()]) }}" class="btn btn-outline-secondary btn-grande w-100">
                <i class="bi bi-calendar-day"></i> Ontem
            </a>
        </div>
    </form>
</div>

<div class="row g-4 mb-4">
    @foreach($formasExibicao as $forma => $estilo)
        <div class="col-md-3">
            <div class="card card-pdv {{ $estilo['classe'] }} p-4 text-center">
                <div class="fs-4 fw-bold">
                    <i class="bi {{ $estilo['icone'] }} me-1"></i> {{ mb_strtoupper($forma) }}
                </div>
                <div class="fs-1 fw-bold">
                    R$ {{ number_format($porForma[$forma]['total'] ?? 0, 2, ',', '.') }}
                </div>
                <div class="fs-6 fw-bold">
                    {{ $porForma[$forma]['quantidade'] ?? 0 }} recebimento(s)
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card card-pdv bg-brown text-white p-4 text-center">
            <div class="fs-4 fw-bold"><i class="bi bi-cart-check-fill"></i> TOTAL VENDIDO NO DIA</div>
            <div class="fs-1 fw-bold">R$ {{ number_format($totalVendidoDia, 2, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-pdv bg-warning text-dark p-4 text-center">
            <div class="fs-4 fw-bold"><i class="bi bi-safe-fill"></i> TOTAL RECEBIDO NO DIA</div>
            <div class="fs-1 fw-bold">R$ {{ number_format($totalDia, 2, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-pdv bg-danger text-white p-4 text-center">
            <div class="fs-4 fw-bold"><i class="bi bi-hourglass-split"></i> TOTAL DAS NOTAS</div>
            <div class="fs-1 fw-bold">R$ {{ number_format($totalNotas, 2, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-pdv bg-secondary text-white p-4 text-center">
            <div class="fs-4 fw-bold"><i class="bi bi-receipt"></i> QUANTIDADE DE RECEBIMENTOS</div>
            <div class="fs-1 fw-bold">{{ $recebimentos->count() }}</div>
        </div>
    </div>
</div>

<div class="card card-pdv p-4">
    <h4 class="fw-bold mb-3">Recebimentos do Dia ({{ $dataLabel }})</h4>
    <div class="table-responsive">
        <table class="table table-hover align-middle" style="font-size: 18px;">
            <thead class="table-secondary">
                <tr>
                    <th class="text-center">Venda #</th>
                    <th>Cliente</th>
                    <th class="text-center">Hora</th>
                    <th>Forma de Pagamento</th>
                    <th>Observação</th>
                    <th class="text-end">Valor</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recebimentos as $recebimento)
                    <tr>
                        <td class="text-center fw-bold">#{{ $recebimento->venda_id }}</td>
                        <td class="fw-bold">{{ $recebimento->venda->cliente ?: 'Não informado' }}</td>
                        <td class="text-center">{{ $recebimento->hora }}</td>
                        <td>
                            <span class="badge bg-secondary fs-6">
                                {{ $recebimento->forma_pagamento }}@if($recebimento->forma_pagamento === 'Cartão Crédito' && $recebimento->parcelas) ({{ $recebimento->parcelas }}x)@endif
                            </span>
                        </td>
                        <td>{{ $recebimento->observacao ?: '—' }}</td>
                        <td class="text-end fw-bold text-success">R$ {{ number_format($recebimento->valor, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted fs-4">
                            Nenhum recebimento registrado para o dia {{ $dataLabel }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
