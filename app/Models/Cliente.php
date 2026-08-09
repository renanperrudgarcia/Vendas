<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cliente extends Model
{
    protected $table = 'clientes';

    protected $fillable = [
        'cpf',
        'nome',
        'sobrenome',
        'telefone',
        'endereco',
        'numero',
    ];

    public function getNomeCompletoAttribute(): string
    {
        return trim($this->nome . ' ' . $this->sobrenome);
    }

    public function getCpfMascaradoAttribute(): string
    {
        $digitos = preg_replace('/\D/', '', (string) $this->cpf);

        if (strlen($digitos) !== 11) {
            return $this->cpf ?? '';
        }

        return substr($digitos, 0, 3) . '.' . substr($digitos, 3, 3) . '.'
            . substr($digitos, 6, 3) . '-' . substr($digitos, 9, 2);
    }

    public function getTelefoneMascaradoAttribute(): string
    {
        return \App\Support\Telefone::mascarar($this->telefone);
    }
}
