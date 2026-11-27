<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

// ─── Site público (navbar + rodapé) ──────────────────────────
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/recursos', [SiteController::class, 'features'])->name('features');
Route::get('/precos', [SiteController::class, 'pricing'])->name('pricing');
Route::get('/sobre', [SiteController::class, 'about'])->name('about');
Route::get('/contato', [SiteController::class, 'contact'])->name('contact');

// ─── Autenticação (só visitante, layout em branco) ───────────
Route::middleware('guest.mock')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AuthController::class, 'register'])->name('register.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ─── App (financeiro — sidebar + topbar, auth-gated mock) ────
Route::middleware('auth.mock')->group(function () {
    Route::get('/app', [AppController::class, 'dashboard'])->name('dashboard');
    Route::get('/app/faturas', [AppController::class, 'invoices'])->name('app.invoices');
    Route::get('/app/faturas/{id}', [AppController::class, 'invoiceDetail'])
        ->whereNumber('id')->name('app.invoices.show');
    Route::get('/app/orcamentos', [AppController::class, 'quotes'])->name('app.quotes');
    Route::get('/app/recorrentes', [AppController::class, 'recurring'])->name('app.recurring');
    Route::get('/app/clientes', [AppController::class, 'clients'])->name('app.clients');
    Route::get('/app/despesas', [AppController::class, 'expenses'])->name('app.expenses');
    Route::get('/app/relatorios', [AppController::class, 'reports'])->name('app.reports');
    Route::get('/app/configuracoes', [AppController::class, 'settings'])->name('app.settings');
});

// ─── Fallback 404 ────────────────────────────────────────────
Route::fallback(fn () => response()->view('pages.not-found', ['pageTitle' => '404'], 404));
