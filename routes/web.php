<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\VendaController;
use App\Http\Controllers\RelatorioVendasController;
use App\Http\Controllers\RecebimentoController;
use App\Http\Controllers\CaixaController;
use App\Http\Controllers\EstoqueController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\BackupController;

// Tela de Venda (PDV) - Nova venda e Edição
Route::get('/', [VendaController::class, 'index'])->name('venda.index');
Route::post('/venda', [VendaController::class, 'store'])->name('venda.store');
Route::get('/venda/{venda}/editar', [VendaController::class, 'edit'])->name('venda.edit');
Route::put('/venda/{venda}', [VendaController::class, 'update'])->name('venda.update');
Route::post('/venda/{venda}/cancelar', [VendaController::class, 'cancelar'])->name('venda.cancelar');

// Relatório de Vendas (somente vendas, sem recebimentos)
Route::get('/vendas', [RelatorioVendasController::class, 'index'])->name('vendas.index');

// Recebimentos - registro de pagamentos de clientes
Route::get('/recebimentos', [RecebimentoController::class, 'index'])->name('recebimentos.index');
Route::post('/recebimentos/registrar', [RecebimentoController::class, 'registrar'])->name('recebimentos.registrar');

// Caixa - movimentações financeiras do dia por forma de pagamento
Route::get('/caixa', [CaixaController::class, 'index'])->name('caixa.index');

// Estoque - registro de entradas e correção de produtos (C1..C100)
Route::get('/estoque', [EstoqueController::class, 'index'])->name('estoque.index');
Route::post('/estoque/entrada', [EstoqueController::class, 'entrada'])->name('estoque.entrada');
Route::post('/estoque/corrigir', [EstoqueController::class, 'corrigir'])->name('estoque.corrigir');

// Clientes - cadastro, edição, exclusão e busca
Route::get('/clientes', [ClienteController::class, 'index'])->name('clientes.index');
Route::get('/clientes/buscar', [ClienteController::class, 'buscar'])->name('clientes.buscar');
Route::post('/clientes', [ClienteController::class, 'store'])->name('clientes.store');
Route::put('/clientes/{cliente}', [ClienteController::class, 'update'])->name('clientes.update');
Route::delete('/clientes/{cliente}', [ClienteController::class, 'destroy'])->name('clientes.destroy');

// Backup
Route::get('/backup', [BackupController::class, 'download'])->name('backup.download');