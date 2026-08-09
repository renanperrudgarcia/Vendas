@echo off
title Sistema de Controle de Vendas - Brecho
color 0A

echo ========================================================
echo         SISTEMA DE CONTROLE DE VENDAS - BRECHO
echo ========================================================
echo.
echo Atualizando caches (config, rotas e views)...
php artisan optimize

echo.
echo Iniciando o servidor local...
echo O navegador sera aberto automaticamente quando o servidor estiver pronto.
echo.

:: Abre o navegador somente quando o servidor estiver rodando
start "" /min powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0abrir_navegador.ps1"

:: Inicia o servidor Laravel PHP
php artisan serve --port=8000

echo.
echo Servidor encerrado. Pressione qualquer tecla para fechar.
pause >nul
