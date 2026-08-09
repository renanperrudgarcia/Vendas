<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Venda extends Model
{
    public const TIPO_AVISTA = 'AVISTA';
    public const TIPO_APRAZO = 'APRAZO';

    public const STATUS_PENDENTE = 'PENDENTE';
    public const STATUS_PARCIAL = 'PARCIAL';
    public const STATUS_QUITADA = 'QUITADA';

    protected $table = 'vendas';

    protected $fillable = [
        'data',
        'hora',
        'cliente',
        'contato',
        'forma_pagamento',
        'tipo',
        'subtotal',
        'desconto',
        'total',
        'saldo_nota',
    ];

    public function itens(): HasMany
    {
        return $this->hasMany(ItemVenda::class, 'id_venda');
    }

    public function recebimentos(): HasMany
    {
        return $this->hasMany(Recebimento::class);
    }

    public function recebimentosManuais(): HasMany
    {
        return $this->hasMany(Recebimento::class)->where('automatico', false);
    }

    public function getRecebidoAttribute(): float
    {
        if (array_key_exists('recebimentos_sum_valor', $this->attributes)) {
            return round((float) $this->attributes['recebimentos_sum_valor'], 2);
        }

        return round((float) $this->recebimentos->sum('valor'), 2);
    }

    public function getSaldoAttribute(): float
    {
        return max(0, round((float) $this->total - $this->recebido, 2));
    }

    public function getStatusAttribute(): string
    {
        if ($this->recebido <= 0) {
            return self::STATUS_PENDENTE;
        }

        if ($this->recebido < round((float) $this->total, 2)) {
            return self::STATUS_PARCIAL;
        }

        return self::STATUS_QUITADA;
    }

    public function getTipoLabelAttribute(): string
    {
        return $this->tipo === self::TIPO_APRAZO ? 'A prazo' : 'À vista';
    }

    public function getContatoMascaradoAttribute(): string
    {
        return \App\Support\Telefone::mascarar($this->contato);
    }
}
