<?php

use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DeviceController;
use App\Http\Controllers\Api\V1\EmployeeProfileController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SettingsPinController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('health', HealthController::class);

    Route::middleware('throttle:20,1')->group(function () {
        Route::post('auth/google', [AuthController::class, 'google']);
        Route::post('auth/dev-owner', [AuthController::class, 'devOwner']);
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [AuthController::class, 'me'])->middleware('actor');
        Route::post('auth/logout', [AuthController::class, 'logout'])->middleware('actor');

        // Token perangkat (HP kasir)
        Route::middleware('actor:device')->group(function () {
            Route::post('auth/pin', [AuthController::class, 'pin']);
        });

        // Perangkat atau Owner boleh membaca daftar profil
        Route::get('employee-profiles', [EmployeeProfileController::class, 'index'])->middleware('actor:device,owner');

        // Token Owner
        Route::middleware('actor:owner')->group(function () {
            Route::post('auth/elevate', [AuthController::class, 'elevate']);
            Route::post('settings-pin', [SettingsPinController::class, 'store']);
            Route::get('devices', [DeviceController::class, 'index']);
            Route::get('roles', [RoleController::class, 'index']);
        });

        // Perlu token elevated (Settings sensitif)
        Route::middleware('actor:owner,elevated')->group(function () {
            Route::post('devices', [DeviceController::class, 'store']);
            Route::delete('devices/{id}', [DeviceController::class, 'destroy']);
            Route::post('employee-profiles', [EmployeeProfileController::class, 'store']);
            Route::patch('employee-profiles/{id}', [EmployeeProfileController::class, 'update']);
            Route::put('employee-profiles/{id}/pin', [EmployeeProfileController::class, 'setPin']);
            Route::put('roles/{id}/permissions', [RoleController::class, 'updatePermissions']);
        });

        // Berdasarkan izin
        Route::get('audit-logs', [AuditLogController::class, 'index'])
            ->middleware(['actor:owner,employee', 'permission:audit.view']);
    });
});
