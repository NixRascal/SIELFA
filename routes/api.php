<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\QuestionnaireApiController;
use App\Http\Controllers\Api\ResponseApiController;
use App\Http\Controllers\Api\ReportApiController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public API routes
Route::prefix('v1')->group(function () {
    
    // Questionnaires - Public endpoints
    Route::get('/questionnaires', [QuestionnaireApiController::class, 'index']);
    Route::get('/questionnaires/{questionnaire}', [QuestionnaireApiController::class, 'show']);
    
    // Survey submission - Public endpoint
    Route::post('/questionnaires/{questionnaire}/responses', [ResponseApiController::class, 'store']);
    
    // Get questionnaire statistics - Public endpoint
    Route::get('/questionnaires/{questionnaire}/stats', [ReportApiController::class, 'stats']);
});

// Protected API routes (with API token authentication)
Route::middleware('auth:sanctum')->prefix('v1')->group(function () {
    
    // User info
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    
    // Admin questionnaire management
    Route::prefix('admin')->group(function () {
        
        // Questionnaire CRUD
        Route::get('/questionnaires', [QuestionnaireApiController::class, 'adminIndex']);
        Route::post('/questionnaires', [QuestionnaireApiController::class, 'store']);
        Route::get('/questionnaires/{questionnaire}', [QuestionnaireApiController::class, 'adminShow']);
        Route::put('/questionnaires/{questionnaire}', [QuestionnaireApiController::class, 'update']);
        Route::delete('/questionnaires/{questionnaire}', [QuestionnaireApiController::class, 'destroy']);
        Route::patch('/questionnaires/{questionnaire}/toggle-status', [QuestionnaireApiController::class, 'toggleStatus']);
        
        // Reports
        Route::get('/reports', [ReportApiController::class, 'index']);
        Route::get('/reports/{questionnaire}', [ReportApiController::class, 'show']);
        Route::get('/reports/{questionnaire}/export', [ReportApiController::class, 'export']);
        
        // Responses management
        Route::get('/questionnaires/{questionnaire}/responses', [ResponseApiController::class, 'index']);
        Route::get('/responses/{response}', [ResponseApiController::class, 'show']);
        Route::delete('/responses/{response}', [ResponseApiController::class, 'destroy']);
        
        // Dashboard data
        Route::get('/dashboard/stats', [ReportApiController::class, 'dashboardStats']);
    });
});

// Webhook endpoints (for external integrations)
Route::prefix('webhooks')->group(function () {
    Route::post('/response-submitted', [ResponseApiController::class, 'webhook']);
});
