<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\CashAccountController;
use App\Http\Controllers\ClosingController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ConsolidationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DivisionController;
use App\Http\Controllers\JournalController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\OpeningController;
use App\Http\Controllers\PeriodController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\PolicyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    // Lupa password dengan kode verifikasi email
    Route::get('/lupa-password', [RegistrationController::class, 'forgotForm'])->name('password.forgot');
    Route::post('/lupa-password', [RegistrationController::class, 'forgotSend'])->middleware('throttle:6,1');
    Route::get('/lupa-password/verifikasi', [RegistrationController::class, 'resetForm'])->name('password.reset');
    Route::post('/lupa-password/verifikasi', [RegistrationController::class, 'reset'])->middleware('throttle:10,1');
    Route::post('/lupa-password/kirim-ulang', [RegistrationController::class, 'resetResend'])->name('password.resend')->middleware('throttle:6,1');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::post('/switch-company', [CompanyController::class, 'switch'])->name('company.switch');

    // Transaksi harian
    Route::get('/transaksi', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transaksi/ekspor', [TransactionController::class, 'export'])->name('transactions.export');
    Route::get('/transaksi/baru', [TransactionController::class, 'create'])->name('transactions.create');
    Route::post('/transaksi', [TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/persetujuan', [TransactionController::class, 'approvals'])->name('transactions.approvals');
    Route::post('/persetujuan/massal', [TransactionController::class, 'bulkApprove'])->name('transactions.bulk-approve');
    Route::get('/transaksi/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');
    Route::get('/transaksi/{transaction}/ubah', [TransactionController::class, 'edit'])->name('transactions.edit');
    Route::put('/transaksi/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('/transaksi/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');
    Route::post('/transaksi/{transaction}/persetujuan', [TransactionController::class, 'decide'])->name('transactions.decide');
    Route::get('/transaksi/{transaction}/bukti', [TransactionController::class, 'attachment'])->name('transactions.attachment');
    Route::get('/transaksi/{transaction}/cetak', [TransactionController::class, 'print'])->name('transactions.print');

    // Buku kas & tutup buku harian
    Route::get('/buku-kas', [ReportController::class, 'cashbook'])->name('cashbook');
    Route::get('/tutup-buku', [ClosingController::class, 'index'])->name('closings.index');
    Route::post('/tutup-buku', [ClosingController::class, 'store'])->name('closings.store');
    Route::delete('/tutup-buku/{closing}', [ClosingController::class, 'destroy'])->name('closings.destroy');

    // Laporan perusahaan
    Route::get('/laporan/arus-kas', [ReportController::class, 'cashflow'])->name('reports.cashflow');
    Route::get('/laporan/arus-kas/ekspor', [ReportController::class, 'cashflowExport'])->name('reports.cashflow.export');
    Route::get('/laporan/harian', [ReportController::class, 'daily'])->name('reports.daily');

    // Pembukuan (v3): jurnal umum, saldo awal, buku besar, neraca saldo, tutup buku bulanan, pengaturan
    Route::get('/jurnal', [JournalController::class, 'index'])->name('journals.index');
    Route::get('/jurnal/baru', [JournalController::class, 'create'])->name('journals.create');
    Route::get('/jurnal/riwayat', [JournalController::class, 'history'])->name('journals.history');
    Route::post('/jurnal', [JournalController::class, 'store'])->name('journals.store');
    Route::get('/jurnal/{journal}', [JournalController::class, 'show'])->name('journals.show');
    Route::get('/jurnal/{journal}/ubah', [JournalController::class, 'edit'])->name('journals.edit');
    Route::put('/jurnal/{journal}', [JournalController::class, 'update'])->name('journals.update');
    Route::delete('/jurnal/{journal}', [JournalController::class, 'destroy'])->name('journals.destroy');
    Route::post('/jurnal/{journal}/posting', [JournalController::class, 'post'])->name('journals.post');
    Route::post('/jurnal/{journal}/batal', [JournalController::class, 'void'])->name('journals.void');
    Route::get('/saldo-awal', [OpeningController::class, 'edit'])->name('opening.edit');
    Route::put('/saldo-awal', [OpeningController::class, 'update'])->name('opening.update');
    Route::get('/buku-besar', [LedgerController::class, 'book'])->name('ledger.book');
    Route::get('/neraca-saldo', [LedgerController::class, 'trial'])->name('ledger.trial');
    Route::get('/tutup-buku-bulanan', [PeriodController::class, 'index'])->name('periods.index');
    Route::post('/tutup-buku-bulanan', [PeriodController::class, 'update'])->name('periods.update');
    Route::get('/pengaturan', [SettingController::class, 'index'])->name('settings.index');
    Route::put('/pengaturan', [SettingController::class, 'update'])->name('settings.update');

    // Konsolidasi MSA
    Route::get('/konsolidasi', [ConsolidationController::class, 'daily'])->name('consolidation.daily');
    Route::get('/konsolidasi/bulanan', [ConsolidationController::class, 'monthly'])->name('consolidation.monthly');
    Route::get('/konsolidasi/akun', [ConsolidationController::class, 'accounts'])->name('consolidation.accounts');
    Route::get('/konsolidasi/saldo', [ConsolidationController::class, 'balances'])->name('consolidation.balances');
    Route::get('/konsolidasi/ekspor', [ConsolidationController::class, 'export'])->name('consolidation.export');

    // Profil
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Master keuangan
    Route::get('/akun', [AccountController::class, 'index'])->name('accounts.index');
    Route::post('/akun', [AccountController::class, 'store'])->name('accounts.store');
    Route::put('/akun/{account}', [AccountController::class, 'update'])->name('accounts.update');
    Route::delete('/akun/{account}', [AccountController::class, 'destroy'])->name('accounts.destroy');
    Route::get('/rekening', [CashAccountController::class, 'index'])->name('cash-accounts.index');
    Route::post('/rekening', [CashAccountController::class, 'store'])->name('cash-accounts.store');
    Route::put('/rekening/{cashAccount}', [CashAccountController::class, 'update'])->name('cash-accounts.update');

    // Master organisasi
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    Route::post('/users/{user}/aktifkan', [UserController::class, 'activate'])->name('users.activate');

    Route::get('/divisions', [DivisionController::class, 'index'])->name('divisions.index');
    Route::post('/divisions', [DivisionController::class, 'store'])->name('divisions.store');
    Route::put('/divisions/{division}', [DivisionController::class, 'update'])->name('divisions.update');
    Route::delete('/divisions/{division}', [DivisionController::class, 'destroy'])->name('divisions.destroy');

    Route::get('/kebijakan-akses', [PolicyController::class, 'index'])->name('policies.index');
    Route::put('/kebijakan-akses', [PolicyController::class, 'update'])->name('policies.update');
    Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
    Route::post('/companies', [CompanyController::class, 'store'])->name('companies.store');
    Route::put('/companies/{company}', [CompanyController::class, 'update'])->name('companies.update');
});
