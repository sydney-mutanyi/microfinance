<?php


use Illuminate\Support\Facades\Route;
use App\Http\Controllers\User\ClientController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\ExpenseController;


Auth::routes();

// Admin and Officer routes
Route::middleware(['auth', 'role:admin,officer'])->group(function () {
    Route::get('/', [ClientController::class, 'homepage'])->name('dashboard');
    Route::get('/clients', [ClientController::class, 'index'])->name('clients.index');
    Route::get('/clients/create', [ClientController::class, 'create'])->name('clients.create');
    Route::post('/clients', [ClientController::class, 'store'])->name('clients.store');
    Route::get('/clients/details/{id}', [ClientController::class, 'getDetails'])->name('clients.details');
    Route::get('/client/recent-history/{id}', [ClientController::class, 'recentHistory'])->name('client.recentHistory');
    Route::post('/client/deposits', [ClientController::class, 'storedeposit'])->name('deposits.store');
    
    Route::get('/loans/start', [LoanController::class, 'startApplication'])->name('loan.start');
    Route::get('/loans/search-clients', [LoanController::class, 'searchClients'])->name('loan.start.search');
    Route::post('/loans/start/create-client', [LoanController::class, 'createClientAndStart'])->name('loan.start.createClient');
    Route::get('/loans/all', [LoanController::class, 'index'])->name('loans.index');
    Route::get('/client/loans/{id}', [LoanController::class, 'showLoans'])->name('client.showLoans');
    Route::get('/client/{id}/loan/create', [LoanController::class, 'create'])->name('client.loan.create');
    Route::post('/client/loans', [LoanController::class, 'store'])->name('client.loan.store');
    Route::get('/loans/{loan}/requirements', [LoanController::class, 'applicationRequirements'])->name('loan.application.requirements');
    Route::get('/loans/{loan}/schedule/download', [LoanController::class, 'downloadSchedule'])->name('loan.schedule.download');
    Route::post('/loans/{loan}/submit', [LoanController::class, 'submitApplication'])->name('loan.application.submit');
    Route::get('/loan-report/{id}', [LoanController::class, 'viewLoan'])->name('client.viewLoan');
    
    Route::get('/payments', [\App\Http\Controllers\PaymentController::class, 'create'])->name('payments.create');
    Route::post('/loan/{loan}/pay', [LoanController::class, 'payLoan'])->name('loan.pay');
    Route::post('/loan/{loan}/pay-insurance', [LoanController::class, 'payInsurance'])->name('loan.payInsurance');
    Route::post('/loan/{loan}/pay-fee', [LoanController::class, 'payApplicationFee'])->name('loan.payFee');
    Route::post('/laf/{loan}/pay', [LoanController::class, 'payLaf'])->name('payLaf');
    Route::post('/guarantor/store', [LoanController::class, 'saveGuarantor'])->name('guarantor.store');
    Route::post('/collateral/{loan}/store', [LoanController::class, 'saveCollateral'])->name('collateral.store');
    Route::post('/document/{loan}/upload', [LoanController::class, 'uploadDocument'])->name('document.upload');
    Route::get('/document/{document}', [LoanController::class, 'showDocument'])->name('document.show');
    Route::post('/clients/{client}/penalties', [\App\Http\Controllers\PenaltyController::class, 'store'])->name('penalties.store');
    Route::get('expenses', [ExpenseController::class, 'create'])->name('expense.index');
    Route::post('expense/store', [ExpenseController::class, 'store'])->name('expense.store');

    // Admin only routes
    Route::middleware(['role:admin'])->group(function () {
        Route::get('/loans/pending', [LoanController::class, 'pending'])->name('loans.pending');
        Route::post('/approve/{loan}', [LoanController::class, 'approveLoan'])->name('approveLoan');
        Route::post('/loan/{loan}/reject', [LoanController::class, 'rejectLoan'])->name('loan.reject');
        
        // All income, with client names
        Route::get('report/income', [ReportsController::class, 'getTransactionReport'])->name('getTransactionReport');

        // Employee Management
        Route::resource('employees', \App\Http\Controllers\Admin\EmployeeController::class)->except(['show']);
        Route::patch('employees/{employee}/toggle-status', [\App\Http\Controllers\Admin\EmployeeController::class, 'toggleStatus'])->name('employees.toggleStatus');

        // Client portal passwords
        Route::post('clients/{client}/reset-password', [\App\Http\Controllers\Admin\ClientPasswordController::class, 'store'])->name('clients.resetPassword');

        // Loan products and their rules
        Route::resource('loan-products', \App\Http\Controllers\Admin\LoanProductController::class)->except(['show']);

        // Loan rules changed for one client
        Route::get('clients/{client}/rules/{loan_product}', [\App\Http\Controllers\Admin\ClientOverrideController::class, 'edit'])->name('client-overrides.edit');
        Route::put('clients/{client}/rules/{loan_product}', [\App\Http\Controllers\Admin\ClientOverrideController::class, 'update'])->name('client-overrides.update');
        Route::delete('clients/{client}/rules/{loan_product}', [\App\Http\Controllers\Admin\ClientOverrideController::class, 'destroy'])->name('client-overrides.destroy');

        // One requirement waived on one loan
        Route::post('loans/{loan}/waivers', [\App\Http\Controllers\Admin\LoanWaiverController::class, 'store'])->name('loan-waivers.store');
        Route::delete('loans/{loan}/waivers/{waiver}', [\App\Http\Controllers\Admin\LoanWaiverController::class, 'destroy'])->name('loan-waivers.destroy');

        // Correct money recorded by mistake
        Route::post('loan-payments/{payment}/reverse', [\App\Http\Controllers\Admin\ReversalController::class, 'loanPayment'])->name('loan-payments.reverse');
        Route::post('transactions/{transaction}/reverse', [\App\Http\Controllers\Admin\ReversalController::class, 'transaction'])->name('transactions.reverse');

        // Setup lists
        Route::resource('groups', \App\Http\Controllers\Admin\GroupController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('expense-types', \App\Http\Controllers\Admin\ExpenseTypeController::class)->only(['index', 'store', 'update', 'destroy']);
    });
});

// Normal User (Client) routes
Route::middleware(['auth', 'role:user'])->group(function () {
    Route::get('/portal', [\App\Http\Controllers\UserDashboardController::class, 'index'])->name('portal.dashboard');
});

// Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home');


