<?php

use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\ConversationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\TicketController;
use App\Http\Controllers\Admin\UnansweredController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PublicArticleController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AssistantController::class, 'show'])->name('assistant');
Route::post('/ask', [AssistantController::class, 'ask'])->middleware('throttle:20,1')->name('assistant.ask');
Route::post('/conversation/reset', [AssistantController::class, 'reset'])->name('assistant.reset');

Route::get('/kb', [PublicArticleController::class, 'index'])->name('kb.index');
Route::get('/kb/{slug}', [PublicArticleController::class, 'show'])->name('kb.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:6,1');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::resource('articles', ArticleController::class);
    Route::get('tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::post('tickets/{ticket}/resolve', [TicketController::class, 'resolve'])->name('tickets.resolve');
    Route::post('tickets/{ticket}/reopen', [TicketController::class, 'reopen'])->name('tickets.reopen');
    Route::get('unanswered', UnansweredController::class)->name('unanswered');
    Route::get('conversations', [ConversationController::class, 'index'])->name('conversations.index');
    Route::get('conversations/{session}', [ConversationController::class, 'show'])->name('conversations.show');
});
