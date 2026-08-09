<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Produto extends Model
{
    public const QUANTIDADE_CODIGOS = 100;

    protected $table = 'produtos';

    protected $fillable = [
        'codigo',
        'estoque',
        'valor_unitario',
    ];

    public static function codigos(): array
    {
        $codigos = [];
        for ($i = 1; $i <= self::QUANTIDADE_CODIGOS; $i++) {
            $codigos[] = 'C' . $i;
        }

        return $codigos;
    }

    public function adicionarEstoque(int $quantidade): void
    {
        $this->increment('estoque', $quantidade);
    }
}
