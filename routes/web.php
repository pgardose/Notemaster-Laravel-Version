<?php

use App\Http\Controllers\QuizController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;

// ── Home ──────────────────────────────────────────────────────
Route::get('/', function () {
    return view('index');
})->name('home');

// ── Auth routes (guests only) ─────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
    Route::get('/login',    [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login',   [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// ── Health check ──────────────────────────────────────────────
Route::get('/health', function () {
    try {
        DB::connection()->getPdo();
        $dbStatus = 'connected';
    } catch (\Exception $e) {
        $dbStatus = 'disconnected';
    }
    return response()->json(['status' => 'healthy', 'database' => $dbStatus]);
});

// ── API Routes (web middleware so session/Auth::check() works) ─
Route::prefix('api')->middleware('web')->group(function () {

    // Rate limiters are defined in AppServiceProvider
    Route::post('/notes/{note}/quiz', [QuizController::class, 'generate'])
        ->middleware('throttle:quiz');

    // Summarize (guests get summary only, auth users get it saved)
    Route::post('/summarize', [NoteController::class, 'summarize'])
        ->middleware('throttle:guest-ai');

    // Guest chat (stateless, no note_id)
    Route::post('/guest-chat', [ChatController::class, 'guestChat'])
        ->middleware('throttle:guest-ai');

    // Tags
    Route::get('/tags',  [TagController::class, 'index']);
    Route::post('/tags', [TagController::class, 'store']);

    // Notes
    Route::get('/notes',          [NoteController::class, 'index']);
    Route::get('/notes/{note}',   [NoteController::class, 'show']);
    Route::delete('/notes/{note}', [NoteController::class, 'destroy']);

    // Chat
    Route::post('/notes/{note}/chat', [ChatController::class, 'send']);
    Route::get('/notes/{note}/chat',  [ChatController::class, 'history']);

    // Tags on notes
    Route::post('/notes/{note}/tags',          [TagController::class, 'attach']);
    Route::delete('/notes/{note}/tags/{tag}',  [TagController::class, 'detach']);
});