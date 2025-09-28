<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\QuestionnaireController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\SurveyController;
use App\Http\Controllers\LanguageController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Halaman publik untuk survei
Route::get('/', [SurveyController::class, 'index'])->name('home');
Route::get('/survey/{questionnaire}', [SurveyController::class, 'show'])->name('survey.show');
Route::post('/survey/{questionnaire}/submit', [SurveyController::class, 'submit'])->name('survey.submit');

// Language switching
Route::get('/lang/{locale}', [LanguageController::class, 'switch'])->name('language.switch');


// Admin routes dengan middleware auth
Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    
    // CRUD Kuesioner
    Route::resource('questionnaires', QuestionnaireController::class);
    Route::post('questionnaires/{questionnaire}/toggle-status', [QuestionnaireController::class, 'toggleStatus'])
        ->name('questionnaires.toggle-status');
    
    // Pelaporan
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->name('index');
        Route::get('/{questionnaire}', [ReportController::class, 'show'])->name('show');
        Route::get('/{questionnaire}/export/excel', [ReportController::class, 'exportExcel'])->name('export.excel');
        Route::get('/{questionnaire}/export/pdf', [ReportController::class, 'exportPdf'])->name('export.pdf');
    });
    
    // Bulk Import
    Route::prefix('bulk-import')->name('bulk-import.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\BulkImportController::class, 'showImportForm'])->name('index');
        Route::get('/template', [\App\Http\Controllers\Admin\BulkImportController::class, 'downloadTemplate'])->name('template');
        Route::post('/import', [\App\Http\Controllers\Admin\BulkImportController::class, 'import'])->name('import');
        Route::get('/export/{questionnaire}', [\App\Http\Controllers\Admin\BulkImportController::class, 'exportQuestionsTemplate'])->name('export');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
