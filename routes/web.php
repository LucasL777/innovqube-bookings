<?php

use App\Http\Controllers\ProfileController;
use App\Livewire\BookingForm;
use App\Livewire\MyBookings;
use App\Livewire\PropertyCatalog;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Catalogue public : on peut consulter les biens avant de se connecter.
Route::get('/properties', PropertyCatalog::class)->name('properties.index');

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/properties/{property}/book', BookingForm::class)->name('properties.book');
    Route::get('/my-bookings', MyBookings::class)->name('bookings.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
