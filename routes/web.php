<?php

use App\Http\Controllers\EventoController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\TiendaController;
use Illuminate\Support\Facades\Route;

Route::get('/', [TiendaController::class, 'inicio'])->name('inicio');
Route::get('/joyas/{slug}', [TiendaController::class, 'joya'])->name('joya');
Route::get('/privacidad', [TiendaController::class, 'privacidad'])->name('privacidad');
Route::get('/sitemap.xml', [TiendaController::class, 'sitemap'])->name('sitemap');

Route::post('/carrito', [PedidoController::class, 'cotizar'])->middleware('throttle:60,1')->name('carrito');
Route::post('/pedidos', [PedidoController::class, 'guardar'])->middleware('throttle:10,1')->name('pedidos');
Route::post('/eventos', EventoController::class)->middleware('throttle:120,1')->name('eventos');
