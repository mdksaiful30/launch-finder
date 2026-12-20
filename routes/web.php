<?php

use App\Http\Controllers\Admin\CrudController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\FaresController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoutesController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SpeedboatsController;
use App\Http\Controllers\VesselsController;
use Illuminate\Support\Facades\Route;

// ── Public site ──────────────────────────────────────────────
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/search', [SearchController::class, 'show'])->name('search');
Route::get('/routes', [RoutesController::class, 'index'])->name('routes.index');
Route::get('/routes/{waterRoute}', [RoutesController::class, 'show'])->name('routes.show');
Route::get('/launches', [VesselsController::class, 'index'])->name('vessels.index');
Route::get('/launches/{vessel}', [VesselsController::class, 'show'])->name('vessels.show');
Route::get('/speedboats', [SpeedboatsController::class, 'index'])->name('speedboats.index');
Route::get('/fares', [FaresController::class, 'index'])->name('fares');
Route::post('/reports', [ReportController::class, 'store'])->middleware('throttle:10,1')->name('reports.store');

// ── Login ────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:20,1');
});
Route::post('/logout', [LoginController::class, 'logout'])->middleware('auth')->name('logout');

// ── Admin dashboard ──────────────────────────────────────────
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/fare-rates/{id}/activate', [CrudController::class, 'activateFareRate'])->whereNumber('id')->name('fare-rates.activate');

    Route::get('/{resource}', [CrudController::class, 'index'])->name('crud.index');
    Route::get('/{resource}/create', [CrudController::class, 'create'])->name('crud.create');
    Route::post('/{resource}', [CrudController::class, 'store'])->name('crud.store');
    Route::get('/{resource}/{id}/edit', [CrudController::class, 'edit'])->whereNumber('id')->name('crud.edit');
    Route::put('/{resource}/{id}', [CrudController::class, 'update'])->whereNumber('id')->name('crud.update');
    Route::delete('/{resource}/{id}', [CrudController::class, 'destroy'])->whereNumber('id')->name('crud.destroy');
});
