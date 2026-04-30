<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AbsenceController;
use App\Http\Controllers\MoyenneController;
use App\Http\Controllers\PfeController;
Route::get('/', function () {
    return redirect('/login');
});
Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:admin')->group(function () {
    Route::post('/logout',                 [AuthController::class,     'logout']);
    Route::get('/dashboard',               [DashboardController::class, 'index']);
    Route::get('/absence/export',          [AbsenceController::class,   'export']);
    Route::get('/absence/template',        [AbsenceController::class,   'downloadTemplate']);
    Route::get('/absence',                 [AbsenceController::class,   'index']);
    Route::post('/absence/import',         [AbsenceController::class,   'import']);
    Route::post('/absence/horaire-manuel', [AbsenceController::class,   'importHoraireManuel']);
    Route::post('/absence/horaire',        [AbsenceController::class,   'importHoraire']);
    Route::post('/absence/reset',          [AbsenceController::class,   'reset']);
    Route::post('/absence/reset-total',    [AbsenceController::class,   'resetTotal']);
    Route::get('/moyenne',                 [MoyenneController::class,   'index']);
    Route::get('/pfe',                     [PfeController::class,       'index']);
    Route::post('/absence/horaire-check', [AbsenceController::class, 'checkHoraire']);
    Route::get('/moyenne',              [MoyenneController::class, 'index']);
    Route::post('/moyenne/import',      [MoyenneController::class, 'import']);
    Route::post('/moyenne/reset',       [MoyenneController::class, 'reset']);
    Route::post('/moyenne/reset-total', [MoyenneController::class, 'resetTotal']);
    Route::get('/moyenne/export', [MoyenneController::class, 'export']);
    Route::get('/pfe',              [PfeController::class, 'index']);
    Route::post('/pfe/import',      [PfeController::class, 'import']);
    Route::post('/pfe/reset',       [PfeController::class, 'reset']);
    Route::post('/pfe/reset-total', [PfeController::class, 'resetTotal']);
    Route::get('/pfe/export', [PfeController::class, 'export']);
});
