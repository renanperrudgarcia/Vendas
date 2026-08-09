<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Recebimento extends Model
{
    public const FORMAS_PAGAMENTO = [
        'Dinheiro',
        'PIX',
        'Cartão Débito',
        'Cartão Crédito',
    ];

    protected $table = 'recebimentos';

    protected $fillable = [
        'venda_id',
        'data',
        'hora',
        'valor',
        'parcelas',
        'forma_pagamento',
        'observacao',
        'automatico',
    ];

    protected $casts = [
        'automatico' => 'boolean',
    ];

    public function venda(): BelongsTo
    {
        return $this->belongsTo(Venda::class);
    }
}