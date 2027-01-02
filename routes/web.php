<?php

declare(strict_types=1);

use App\Http\Controllers\AutomatizationController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ConnectedAppController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecipientController;
use App\Http\Middleware\EnsureChatIsEnabled;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::post('/locale/{locale}', [LocaleController::class, 'update'])->name('locale.update');

Route::get('/', function () {
    if (Auth::check()) {
        return to_route('dashboard');
    }
    return Inertia::render('Welcome');
})->name('home');

// The guide to connecting Claude to the MCP server.
Route::get('/ai', function () {
    abort_unless(config('invoicius.mcp_web_enabled'), 404);

    return Inertia::render('Ai', ['mcp_url' => route('mcp')]);
})->name('ai');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices');
    Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit');
    Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'downloadPdf'])->name('invoices.pdf');
    Route::patch('/invoices/{invoice}/status', [InvoiceController::class, 'updateStatus'])->name('invoices.update-status');
    Route::delete('/invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy');
});

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::resource('recipients', RecipientController::class)->except(['show']);
});

Route::middleware(['auth', 'verified'])->group(function (): void {
    // Users know automatizations as "helpers"; the code keeps the original name.
    Route::resource('helpers', AutomatizationController::class)
        ->names('automatizations')
        ->parameters(['helpers' => 'automatization'])
        ->except(['show']);
    // Already sent e-mails link to the old address.
    Route::permanentRedirect('/automatizations', '/helpers');
});

// Open without a verified e-mail, so a mistyped one can be corrected.
Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    // A changed address gets an e-mail, so not too many at once. The name keeps the count apart from the verification links.
    Route::patch('/profile', [ProfileController::class, 'update'])->middleware('throttle:6,1,profile')->name('profile.update');
    Route::patch('/profile/details', [ProfileController::class, 'updateDetails'])->name('profile.details.update');
    Route::patch('/profile/invoice-settings', [ProfileController::class, 'updateInvoiceSettings'])->name('profile.invoice-settings.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::delete('/profile/connected-apps/{clientId}', [ConnectedAppController::class, 'destroy'])->name('connected-apps.destroy');
});

// Bob, the assistant in the side panel. Every user has one conversation, so most addresses need no ID.
Route::middleware(['auth', EnsureChatIsEnabled::class])->prefix('chat')->name('chat.')->group(function (): void {
    Route::get('/', [ChatController::class, 'show'])->name('show');
    Route::delete('/', [ChatController::class, 'destroy'])->name('destroy');
    Route::post('/messages', [ChatController::class, 'message'])->middleware('throttle:chat')->name('messages');
    Route::post('/stop', [ChatController::class, 'stop'])->name('stop');
    Route::post('/{conversation}/decisions', [ChatController::class, 'decide'])->middleware('throttle:chat-decisions')->name('decisions');
});

require __DIR__.'/auth.php';
