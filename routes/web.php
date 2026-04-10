<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Disposisi_SKController;
use App\Http\Controllers\Disposisi_SM;
use App\Http\Controllers\DisposisiPenarikanController;
use App\Http\Controllers\PenarikanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuratKeluarManagerController;
use App\Http\Controllers\SuratMasukController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('auth.login');
});

Route::get('/surat-keluar/verifikasi/{token}', [SuratKeluarManagerController::class, 'verifySignature'])
    ->name('suratKeluar.verify');
Route::get('/surat-masuk/disposisi/verifikasi/{token}', [Disposisi_SM::class, 'verifyApproval'])
    ->name('suratMasuk.disposisi.verify');
Route::get('/penarikan/disposisi/verifikasi/{token}', [DisposisiPenarikanController::class, 'verifyApproval'])
    ->name('penarikan.disposisi.verify');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('Disposisi_SK', Disposisi_SKController::class);
    Route::resource('Disposisi_SM', Disposisi_SM::class);
    Route::get('/DisposisiPenarikan', [DisposisiPenarikanController::class, 'index'])->name('DisposisiPenarikan.index');

    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::post('/profile/update', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/password', [ProfileController::class, 'passwordForm'])->name('profile.password');
    Route::post('/profile/password/update', [ProfileController::class, 'passwordUpdate'])->name('profile.password.update');
});

Route::middleware(['auth', 'role:Admin'])->group(function () {
    Route::patch('/disposisiKeluar/{id_sk}/kirimUlang', [Disposisi_SKController::class, 'kirimUlang'])->name('disposisiKeluar.kirimUlang');
    Route::patch('/disposisiMasuk/{id_sm}/kirimUlang', [Disposisi_SM::class, 'kirimUlang'])->name('disposisiMasuk.kirimUlang');

    Route::resource('User', UserController::class);
    Route::patch('/User/{id}/nonaktif', [UserController::class, 'nonaktif'])->name('User.nonaktif');
    Route::patch('/User/{id}/aktif', [UserController::class, 'aktif'])->name('User.aktif');
    Route::patch('/user/{id}/reset', [UserController::class, 'resetPassword'])->name('user.reset');

    Route::resource('SuratMasuk', SuratMasukController::class);
    Route::resource('SuratKeluar', SuratKeluarManagerController::class);
    Route::resource('Penarikan', PenarikanController::class)->except(['create', 'show', 'edit']);
    Route::post('/DisposisiPenarikan', [DisposisiPenarikanController::class, 'store'])->name('DisposisiPenarikan.store');
    Route::patch('/disposisiPenarikan/{penarikan_id}/kirimUlang', [DisposisiPenarikanController::class, 'kirimUlang'])->name('disposisiPenarikan.kirimUlang');
    Route::get('SuratKeluar/nomor-otomatis/preview', [SuratKeluarManagerController::class, 'previewAutoNumber'])
        ->name('SuratKeluar.numbering.preview');
    Route::post('SuratKeluar/template', [SuratKeluarManagerController::class, 'storeTemplate'])->name('SuratKeluar.template.store');
    Route::patch('SuratKeluar/template/{id}', [SuratKeluarManagerController::class, 'updateTemplate'])->name('SuratKeluar.template.update');
    Route::delete('SuratKeluar/template/{id}', [SuratKeluarManagerController::class, 'destroyTemplate'])->name('SuratKeluar.template.destroy');
});

Route::middleware(['auth', 'role:Pimpinan 1,Pimpinan 2,Kepala Sekolah'])->group(function () {
    Route::patch('/disposisiKeluar/{id_disposisi}/setujui', [Disposisi_SKController::class, 'setujui'])->name('disposisiKeluar.setujui');
    Route::patch('/disposisiKeluar/{id_disposisi}/revisi', [Disposisi_SKController::class, 'revisi'])->name('disposisiKeluar.revisi');
    Route::patch('/disposisiMasuk/{id_disposisi}/setujui', [Disposisi_SM::class, 'setujui'])->name('disposisiMasuk.setujui');
    Route::patch('/disposisiMasuk/{id_disposisi}/ajukan', [Disposisi_SM::class, 'ajukan'])->name('disposisiMasuk.ajukan');
    Route::patch('/disposisiMasuk/{id_disposisi}/revisi', [Disposisi_SM::class, 'revisi'])->name('disposisiMasuk.revisi');
    Route::patch('/disposisiMasuk/{id_disposisi}/tolak', [Disposisi_SM::class, 'tolak'])->name('disposisiMasuk.tolak');
    Route::patch('/disposisiPenarikan/{id}/setujui', [DisposisiPenarikanController::class, 'setujui'])->name('disposisiPenarikan.setujui');
    Route::patch('/disposisiPenarikan/{id}/ajukan', [DisposisiPenarikanController::class, 'ajukan'])->name('disposisiPenarikan.ajukan');
    Route::patch('/disposisiPenarikan/{id}/revisi', [DisposisiPenarikanController::class, 'revisi'])->name('disposisiPenarikan.revisi');
    Route::patch('/disposisiPenarikan/{id}/tolak', [DisposisiPenarikanController::class, 'tolak'])->name('disposisiPenarikan.tolak');
});

require __DIR__ . '/auth.php';
