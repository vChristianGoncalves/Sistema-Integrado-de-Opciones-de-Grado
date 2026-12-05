<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\Coordination\AdvisorController;
use App\Http\Controllers\Api\Coordination\InscriptionRequestController;
use App\Http\Controllers\Api\Student\InscriptionController;
use App\Http\Controllers\Api\Student\ProfileController;
use Illuminate\Support\Facades\Route;

/*
| API de SIA-OG. Todas las rutas llevan el prefijo /api.
| El contrato sigue al frontend: src/servicios/*.js y el README.
*/

// ---- Autenticación -----------------------------------------------------------
Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:login');

// ---- Convocatoria vigente (pública: no tiene datos personales) -----------------------
Route::get('/convocatoria', [CatalogController::class, 'convocatoria']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // ---- Catálogos (cualquier usuario con sesión) -----------------------------
    Route::get('/modalidades', [CatalogController::class, 'modalities']);
    Route::get('/requisitos', [CatalogController::class, 'requirements']);

    // ---- Rol estudiante ---------------------------------------------------------
    Route::middleware('role:student')->prefix('estudiantes/me')->group(function () {
        Route::get('/perfil', [ProfileController::class, 'show']);
        Route::get('/inscripciones', [ProfileController::class, 'inscriptions']);
        Route::post('/inscripciones', [InscriptionController::class, 'store'])->middleware('throttle:inscriptions');
    });

    // ---- Rol coordinación -------------------------------------------------------
    Route::middleware('role:admin')->prefix('coordinacion')->group(function () {
        Route::get('/solicitudes', [InscriptionRequestController::class, 'index']);
        Route::get('/solicitudes/{inscriptionRequest}', [InscriptionRequestController::class, 'show']);
        Route::patch('/solicitudes/{inscriptionRequest}/validacion', [InscriptionRequestController::class, 'updateValidation']);
        Route::patch('/solicitudes/{inscriptionRequest}/estado', [InscriptionRequestController::class, 'updateStatus']);
        Route::get('/solicitudes/{inscriptionRequest}/documentos/{document}', [InscriptionRequestController::class, 'downloadDocument'])
            ->scopeBindings(); // el documento debe pertenecer a esa solicitud
        Route::get('/docentes', [AdvisorController::class, 'index']);
    });
});
