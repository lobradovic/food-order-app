<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ComboObrokController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DnevnaPonudaController;
use App\Http\Controllers\FirmaController;
use App\Http\Controllers\JeloController;
use App\Http\Controllers\MeniController;
use App\Http\Controllers\ProfakturaController;
use App\Http\Controllers\PromenaLozinkeController;
use App\Http\Controllers\RezervacijaController;
use App\Http\Controllers\ZaposleniController;
use App\Http\Controllers\PDFController;
use Inertia\Inertia;

//Route::inertia('/', 'Welcome')->name('home');
Route::get('/', [MeniController::class, 'index'])->name('home');

Route::middleware(['auth','admin'])->group(function(){
    Route::get('/admin', [DashboardController::class, 'index'])->name('dashboard');
    Route::resource('dnevna-ponuda', DnevnaPonudaController::class)
        ->parameters(['dnevna-ponuda' => 'dnevnaPonuda'])
        ->only(['index', 'store', 'update', 'destroy']);
    Route::resource('combo-obroci', ComboObrokController::class)
        ->parameters(['combo-obroci' => 'comboObrok'])
        ->only(['index', 'store', 'update', 'destroy']);
    Route::post('/jelo/csv', [JeloController::class, 'pregledCsv'])->name('jelo.csv');
    Route::post('/jelo/uvoz', [JeloController::class, 'uvezi'])->name('jelo.uvoz');
    Route::resource('jelo', JeloController::class)
        ->only(['index', 'store', 'update', 'destroy']);
    Route::get('/firme', [FirmaController::class, 'index'])->name('firma.index');
    Route::patch('/firme/{firma}/status', [FirmaController::class, 'promeniStatus'])->name('firma.status');

    Route::get('/rezervacija', [RezervacijaController::class, 'index'])->name('rezervacija.index');
    Route::patch('/rezervacija/{rezervacija}/status', [RezervacijaController::class, 'promeniStatus'])
        ->name('rezervacija.status');
    Route::get('pdf/profaktura', [ProfakturaController::class, 'admin'])->name('pdf.profaktura');
    Route::get('pdf/orders', [PDFController::class, 'generatePDF'])->name('pdf.orders');
    Route::get('pdf/nalepnice', [PDFController::class, 'stampajNalepnice'])
        ->middleware(['auth', 'admin'])
        ->name('nalepnice.stampaj');
});
Route::middleware(['auth', 'firma.admin'])->prefix('zaposleni')->name('zaposleni.')->group(function () {
    Route::get('/', [ZaposleniController::class, 'index'])->name('index');
    Route::post('/', [ZaposleniController::class, 'store'])->name('store');
    Route::post('/csv', [ZaposleniController::class, 'pregledCsv'])->name('csv');
    Route::post('/uvoz', [ZaposleniController::class, 'uvezi'])->name('uvoz');
    Route::post('/{zaposleni}/lozinka', [ZaposleniController::class, 'novaLozinka'])->name('lozinka');
    Route::delete('/{zaposleni}', [ZaposleniController::class, 'deaktiviraj'])->name('deaktiviraj');
    Route::post('/{zaposleni}/aktiviraj', [ZaposleniController::class, 'aktiviraj'])->name('aktiviraj');
});

Route::middleware(['auth', 'firma.admin'])->group(function () {
    Route::get('/porudzbine-firme', [RezervacijaController::class, 'firma'])->name('rezervacija.firma');
    Route::get('/porudzbine-firme/profaktura', [ProfakturaController::class, 'firma'])->name('rezervacija.firma.profaktura');
});

Route::middleware('auth')->group(function () {
    Route::get('/promena-lozinke', [PromenaLozinkeController::class, 'edit'])->name('lozinka.edit');
    Route::put('/promena-lozinke', [PromenaLozinkeController::class, 'update'])->name('lozinka.update');
});

Route::post('/rezervacija', [RezervacijaController::class, 'store'])->middleware('auth')->name('rezervacija.store');

Route::get('/korpa', fn () => Inertia::render('Korpa/Index', ['title' => 'Korpa']))->name('korpa.index');
//Route::get('/meni', [MeniController::class, 'index'])->name('meni.index');

Route::get('/moje-porudzbine', [RezervacijaController::class, 'moje'])
->middleware('auth')
->name('rezervacija.moje');

require __DIR__.'/settings.php';
