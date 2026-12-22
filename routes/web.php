<?php

use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/tickets');
Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');

// Every submission costs an API call, so limit how fast they can arrive.
Route::post('/tickets', [TicketController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('tickets.store');
