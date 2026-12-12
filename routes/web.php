<?php

use App\Http\Controllers\KategoriController;
use App\Http\Controllers\PertanyaanController;
use App\Http\Controllers\ImportPertanyaanController;
use App\Http\Controllers\DashboardLaporanController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\ValidatorController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\ActivationController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PertanyaanLanjutanController;
use App\Http\Middleware\CheckRole;


// Redirect halaman utama ke daftar pertanyaan Data Entry
Route::get('/', [PertanyaanController::class, 'indexMahasiswa'])->name('mahasiswa.index');

// Route Data Entry
Route::prefix('staff')->middleware(CheckRole::class . ':data_entry')->group(function () {

    // Dashboard Data Entry
    Route::get('/', [PertanyaanController::class, 'index'])->name('pertanyaan.index');

    // Cek kemiripan pertanyaan (Fuzzy Matching Levenshtein Distance)
    Route::post('/pertanyaan/cek-kemiripan', [PertanyaanController::class, 'cekKemiripan'])->name('pertanyaan.cekKemiripan');

    // Import Massal Excel (.xlsx) oleh Data Entry
    Route::get('/pertanyaan/import', [ImportPertanyaanController::class, 'index'])->name('pertanyaan.import.form');
    Route::get('/pertanyaan/import/template', [ImportPertanyaanController::class, 'downloadTemplate'])->name('pertanyaan.import.template');
    Route::post('/pertanyaan/import/preview', [ImportPertanyaanController::class, 'preview'])->name('pertanyaan.import.preview');
    Route::post('/pertanyaan/import/confirm', [ImportPertanyaanController::class, 'confirm'])->name('pertanyaan.import.confirm');

    // CRUD Pertanyaan (khusus Data Entry)
    Route::resource('pertanyaan', PertanyaanController::class)->except(['index', 'show']);

    // Klaim & lepas tugas pembaruan kebijakan pada Antrean Bersama Unit
    Route::post('/pertanyaan/{id}/ambil-pembaruan', [PertanyaanController::class, 'ambilPembaruan'])
        ->name('pertanyaan.ambilPembaruan');
    Route::post('/pertanyaan/{id}/lepas-pembaruan', [PertanyaanController::class, 'lepasPembaruan'])
        ->name('pertanyaan.lepasPembaruan');

    // Daftar pertanyaan lanjutan
    Route::get('/pertanyaan-lanjutan', [PertanyaanLanjutanController::class, 'index'])->name('pertanyaanLanjutan.index');

    // Mengambil pertanyaan lanjutan
    Route::post('/pertanyaan-lanjutan/{id}/ambil', [PertanyaanLanjutanController::class, 'ambil'])->name('pertanyaanLanjutan.ambil');

    // Halaman menjawab pertanyaan lanjutan
    Route::get('/pertanyaan-lanjutan/{id}/jawab', [PertanyaanLanjutanController::class, 'jawab'])->name('pertanyaanLanjutan.jawab');

    // Menyimpan jawaban
    Route::post('/pertanyaan-lanjutan/{id}/jawab', [PertanyaanLanjutanController::class, 'simpanJawaban'])->name('pertanyaanLanjutan.simpanJawaban');

    // Menutup pertanyaan lanjutan (jawaban FAQ asal sudah cukup)
    Route::patch('/pertanyaan-lanjutan/{id}/tutup', [PertanyaanLanjutanController::class, 'tutup'])->name('pertanyaanLanjutan.tutup');
});

Route::get('/login', [LoginController::class, 'login']);

Route::post('/login', [LoginController::class, 'prosesLogin']);

Route::get('/logout', [LoginController::class, 'logout']);

// Aktivasi akun pengguna baru & pengaturan password mandiri
Route::get('/aktivasi/{token}', [ActivationController::class, 'show'])->name('activation.show');
Route::post('/aktivasi/{token}', [ActivationController::class, 'activate'])->name('activation.activate');

// Pengaturan Akun & Ganti Password (semua role login)
Route::middleware(CheckRole::class . ':data_entry,validator,super_admin')->group(function () {
    Route::get('/pengaturan', [PengaturanController::class, 'editPassword'])->name('pengaturan.password');
    Route::put('/pengaturan/password', [PengaturanController::class, 'updatePassword'])->name('pengaturan.password.update');
});

// Detail Pertanyaan (terisolasi unit untuk Data Entry & Validator, lintas unit untuk Super Admin)
Route::get('/pertanyaan/{pertanyaan}', [PertanyaanController::class, 'show'])
    ->name('pertanyaan.show');

// Route Minta Pembaruan Kebijakan (Validator & Super Admin)
Route::post('/pertanyaan/{id}/minta-pembaruan', [PertanyaanController::class, 'mintaPembaruan'])
    ->name('pertanyaan.mintaPembaruan');

// Route Notifikasi
Route::post('/notifikasi/{id}/baca', [PertanyaanController::class, 'bacaNotifikasi'])
    ->name('notifikasi.baca');
Route::post('/notifikasi/baca-semua', [PertanyaanController::class, 'bacaSemuaNotifikasi'])
    ->name('notifikasi.bacaSemua');

// Resource Route untuk CRUD Kategori
Route::resource('kategori', KategoriController::class);

// Route validator akademik menangani Antrean Validasi, Konten Tervalidasi & Laporan
Route::prefix('validator')->middleware(CheckRole::class . ':validator')->group(function () {
    Route::get('/', [ValidatorController::class, 'index'])->name('validator.index');
    Route::get('/konten-tervalidasi', [ValidatorController::class, 'tervalidasi'])->name('validator.tervalidasi');
    Route::get('/laporan', [DashboardLaporanController::class, 'index'])->name('validator.laporan');
    Route::get('/laporan/export', [DashboardLaporanController::class, 'export'])->name('validator.laporan.export');
    Route::post('/bulk-approve', [ValidatorController::class, 'bulkApprove'])->name('validator.bulkApprove');
    Route::get('/pertanyaan/{id}', [ValidatorController::class, 'show'])->name('validator.show');
    Route::put('/pertanyaan/{id}/status', [ValidatorController::class, 'updateStatus'])->name('validator.updateStatus');
    Route::post('/{id}/ambil-review', [ValidatorController::class, 'ambilReview'])->name('validator.ambilReview');
});

// Super Admin Routes
Route::prefix('superadmin')->middleware(CheckRole::class . ':super_admin')->group(function () {
    // Dashboard Akademik & Laporan
    Route::get('/laporan', [DashboardLaporanController::class, 'index'])->name('superadmin.laporan');
    Route::get('/laporan/export', [DashboardLaporanController::class, 'export'])->name('superadmin.laporan.export');

    // Cek kemiripan pertanyaan (Fuzzy Matching Levenshtein Distance)
    Route::post('/pertanyaan/cek-kemiripan', [AdminController::class, 'cekKemiripan'])->name('superadmin.pertanyaan.cekKemiripan');

    // Kelola Pertanyaan (Superadmin CRUD - pertanyaan disetujui / dipublikasikan / diarsipkan)
    Route::get('/pertanyaan', [AdminController::class, 'pertanyaanIndex'])->name('superadmin.pertanyaan.index');
    Route::get('/pertanyaan/create', [AdminController::class, 'pertanyaanCreate'])->name('superadmin.pertanyaan.create');
    Route::post('/pertanyaan', [AdminController::class, 'pertanyaanStore'])->name('superadmin.pertanyaan.store');
    Route::get('/pertanyaan/{id}/edit', [AdminController::class, 'pertanyaanEdit'])->name('superadmin.pertanyaan.edit');
    Route::put('/pertanyaan/{id}', [AdminController::class, 'pertanyaanUpdate'])->name('superadmin.pertanyaan.update');
    Route::get('/pertanyaan/{id}/perbarui-langsung', [AdminController::class, 'perbaruiLangsungForm'])->name('superadmin.pertanyaan.perbaruiLangsungForm');
    Route::put('/pertanyaan/{id}/perbarui-langsung', [AdminController::class, 'perbaruiLangsungUpdate'])->name('superadmin.pertanyaan.perbaruiLangsung');
    Route::patch('/pertanyaan/{id}/arsipkan', [AdminController::class, 'arsipkan'])->name('superadmin.pertanyaan.arsipkan');
    Route::patch('/pertanyaan/{id}/aktifkan', [AdminController::class, 'aktifkanKembali'])->name('superadmin.pertanyaan.aktifkan');
    Route::delete('/pertanyaan/{id}', [AdminController::class, 'pertanyaanDestroy'])->name('superadmin.pertanyaan.destroy');

    // Pertanyaan Lanjutan Mahasiswa untuk Super Admin
    Route::get('/pertanyaan-lanjutan', [PertanyaanLanjutanController::class, 'index'])->name('superadmin.pertanyaanLanjutan.index');
    Route::post('/pertanyaan-lanjutan/{id}/ambil', [PertanyaanLanjutanController::class, 'ambil'])->name('superadmin.pertanyaanLanjutan.ambil');
    Route::get('/pertanyaan-lanjutan/{id}/jawab', [PertanyaanLanjutanController::class, 'jawab'])->name('superadmin.pertanyaanLanjutan.jawab');
    Route::post('/pertanyaan-lanjutan/{id}/jawab', [PertanyaanLanjutanController::class, 'simpanJawaban'])->name('superadmin.pertanyaanLanjutan.simpanJawaban');
    Route::patch('/pertanyaan-lanjutan/{id}/tutup', [PertanyaanLanjutanController::class, 'tutup'])->name('superadmin.pertanyaanLanjutan.tutup');

    // Manajemen Pengguna
    Route::get('/', [AdminController::class, 'index'])->name('superadmin.index');
    Route::get('/create', [AdminController::class, 'create'])->name('superadmin.users.create');
    Route::post('/', [AdminController::class, 'store'])->name('superadmin.users.store');
    Route::post('/{id}/resend-activation', [AdminController::class, 'resendActivation'])->name('superadmin.users.resendActivation');
    Route::get('/{id}/edit', [AdminController::class, 'edit'])->name('superadmin.users.edit');
    Route::put('/{id}', [AdminController::class, 'update'])->name('superadmin.users.update');
    Route::delete('/{id}', [AdminController::class, 'destroy'])->name('superadmin.users.destroy');
});

Route::get('/mahasiswa/search', [PertanyaanController::class, 'indexMahasiswa'])
    ->name('mahasiswa.search');

Route::get('/api/suggest-faq', [PertanyaanController::class, 'suggestFaq'])
    ->name('mahasiswa.suggest');

Route::post('/api/faq-feedback', [PertanyaanController::class, 'simpanFeedback'])
    ->name('mahasiswa.feedback');

// Mahasiswa mengajukan pertanyaan baru jika jawaban belum ditemukan
Route::get('/ajukan-pertanyaan', [PertanyaanLanjutanController::class, 'formAjukan'])
    ->name('mahasiswa.ajukan');
Route::post('/ajukan-pertanyaan', [PertanyaanLanjutanController::class, 'kirimAjukan'])
    ->name('mahasiswa.ajukan.store');

// Mahasiswa mengajukan pertanyaan lanjutan pada FAQ tertentu
Route::get(
    '/mahasiswa/pertanyaan-lanjutan/{id}',
    [PertanyaanLanjutanController::class, 'create']
)->name('mahasiswa.pertanyaanLanjutan.create');

Route::post(
    '/mahasiswa/pertanyaan-lanjutan',
    [PertanyaanLanjutanController::class, 'store']
)->name('mahasiswa.pertanyaanLanjutan.store');

//route data entry
// Route::get(
//     '/pertanyaan-lanjutan',
//     [PertanyaanLanjutanController::class, 'index']
// )->name('pertanyaanLanjutan.index');

// Route::post(
//     '/pertanyaan-lanjutan/{id}/ambil',
//     [PertanyaanLanjutanController::class, 'ambil']
// )->name('pertanyaanLanjutan.ambil');

// // Halaman Data Entry menuliskan jawaban
// Route::get(
//     '/pertanyaan-lanjutan/{id}/jawab',
//     [PertanyaanLanjutanController::class, 'jawab']
// )->name('pertanyaanLanjutan.jawab');

// // Menyimpan draft atau mengirim jawaban ke Validator
// Route::post(
//     '/pertanyaan-lanjutan/{id}/jawab',
//     [PertanyaanLanjutanController::class, 'simpanJawaban']
// )->name('pertanyaanLanjutan.simpanJawaban');

// Route::get('/staff', [PertanyaanController::class, 'index'])->name('pertanyaan.index');