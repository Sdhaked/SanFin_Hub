<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EntityController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/auth.php';

Route::redirect('/', '/dashboard');

Route::middleware(['auth', 'active.user'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::resource('customers', CustomerController::class)->except('show');
    Route::resource('services', ServiceController::class)->except('show');
    Route::resource('products', ProductController::class)->except('show');
    Route::resource('accounts', AccountController::class)->except('show');
    Route::resource('entities', EntityController::class)->only(['index', 'create', 'store', 'edit', 'update']);

    Route::prefix('income')->name('income.')->group(function (): void {
        Route::get('/', [IncomeController::class, 'index'])->name('index');
        Route::get('/create', [IncomeController::class, 'create'])->name('create');
        Route::post('/', [IncomeController::class, 'store'])->name('store');
        Route::get('/{income}', [IncomeController::class, 'show'])->name('show');
        Route::get('/{income}/edit', [IncomeController::class, 'edit'])->name('edit');
        Route::put('/{income}', [IncomeController::class, 'update'])->name('update');
    });
    Route::prefix('expenses')->name('expenses.')->group(function (): void {
        Route::get('/', [ExpenseController::class, 'index'])->name('index');
        Route::get('/create', [ExpenseController::class, 'create'])->name('create');
        Route::post('/', [ExpenseController::class, 'store'])->name('store');
        Route::get('/{expense}', [ExpenseController::class, 'show'])->name('show');
        Route::get('/{expense}/edit', [ExpenseController::class, 'edit'])->name('edit');
        Route::put('/{expense}', [ExpenseController::class, 'update'])->name('update');
    });
    Route::get('/notifications', NotificationController::class)->name('notifications.index');
    Route::get('/attachments/{attachment}/download', [AttachmentController::class, 'download'])->name('attachments.download');

    Route::prefix('reports')->name('reports.')->controller(ReportController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/consolidated.xlsx', 'downloadConsolidatedExcel')->name('consolidated.excel');
        Route::get('/income.xlsx', 'downloadIncomeExcel')->name('income.excel');
        Route::get('/expenses.xlsx', 'downloadExpenseExcel')->name('expense.excel');
        Route::get('/summary.pdf', 'downloadPdf')->name('pdf');
    });

    Route::prefix('invoices/{invoice}')->name('invoices.')->controller(InvoiceController::class)->group(function (): void {
        Route::get('/', 'show')->name('show');
        Route::get('/pdf', 'download')->name('pdf');
        Route::post('/email', 'email')->name('email');
    });
});
