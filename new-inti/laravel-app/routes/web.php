<?php

use App\Livewire\GridDashboard;
use App\Livewire\GridTools;
use Illuminate\Support\Facades\Route;

Route::get('/', GridDashboard::class)->name('dashboard');
Route::get('/tools', GridTools::class)->name('tools');
