<?php

namespace App\Support;

class Telefone
{
    public static function mascarar(?string $telefone): string
    {
        $digitos = preg_replace('/\D/', '', (string) $telefone);

        if (strlen($digitos) === 11) {
            return '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 5) . '-' . substr($digitos, 7, 4);
        }

        if (strlen($digitos) === 10) {
            return '(' . substr($digitos, 0, 2) . ') ' . substr($digitos, 2, 4) . '-' . substr($digitos, 6, 4);
        }

        return $telefone ?? '';
    }
}
