<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemVenda extends Model
{
    protected $table = 'itens_venda';

    protected $fillable = [
        'id_venda',
        'produto',
        'quantidade',
        'valor_unitario',
        'valor_total',
    ];

    public function venda(): BelongsTo
    {
        return $this->belongsTo(Venda::class, 'id_venda');
    }
}
