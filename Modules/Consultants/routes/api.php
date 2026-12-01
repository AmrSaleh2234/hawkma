<?php

use Illuminate\Support\Facades\Route;
use Modules\Consultants\Http\Controllers\Admin\ConsultantAvailabilityController;
use Modules\Consultants\Http\Controllers\Admin\ConsultantController;
use Modules\Consultants\Http\Controllers\Admin\ConsultantRelationsController;
use Modules\Consultants\Http\Controllers\Admin\ConsultantTimeOffController;
use Modules\Consultants\Http\Controllers\Admin\MyAvailabilityController;
use Modules\Consultants\Http\Controllers\Admin\TrainingController;
use Modules\Consultants\Http\Controllers\Public\PublicConsultantController;

Route::prefix('v1')->group(function () {
    // Public wizard endpoints (no auth).
    Route::prefix('public')->name('public.')->middleware('throttle:public')->group(function () {
        Route::get('consultants', [PublicConsultantController::class, 'index'])->name('consultants.index');
        Route::get('consultants/{consultant}', [PublicConsultantController::class, 'show'])->name('consultants.show');
        Route::get('consultants/{consultant}/available-dates', [PublicConsultantController::class, 'availableDates'])->name('consultants.available-dates');
        Route::get('consultants/{consultant}/slots', [PublicConsultantController::class, 'slots'])->name('consultants.slots');
    });

    Route::prefix('admin')->name('admin.')->middleware(['auth:admin', 'active.user', 'throttle:api'])->group(function () {
        Route::get('consultants', [ConsultantController::class, 'index'])
            ->middleware('permission:view-consultants,admin')
            ->name('consultants.index');
        Route::get('consultants/stats', [ConsultantController::class, 'stats'])
            ->middleware('permission:view-consultants,admin')
            ->name('consultants.stats.summary');
        Route::get('consultants/trashed', [ConsultantController::class, 'trashed'])
            ->middleware('permission:view-consultants,admin')
            ->name('consultants.trashed');
        Route::post('consultants', [ConsultantController::class, 'store'])
            ->middleware('permission:create-consultants,admin')
            ->name('consultants.store');
        Route::get('consultants/{consultant}', [ConsultantController::class, 'show'])
            ->middleware('permission:view-consultants,admin')
            ->name('consultants.show');
        Route::put('consultants/{consultant}', [ConsultantController::class, 'update'])
            ->middleware('permission:update-consultants,admin')
            ->name('consultants.update');
        Route::delete('consultants/{consultant}', [ConsultantController::class, 'destroy'])
            ->middleware('permission:delete-consultants,admin')
            ->name('consultants.destroy');
        Route::post('consultants/{id}/restore', [ConsultantController::class, 'restore'])
            ->middleware('permission:delete-consultants,admin')
            ->name('consultants.restore');
        Route::patch('consultants/{consultant}/status', [ConsultantController::class, 'updateStatus'])
            ->middleware('permission:update-consultants,admin')
            ->name('consultants.status.update');
        Route::post('consultants/{consultant}/photo', [ConsultantController::class, 'storePhoto'])
            ->middleware('permission:update-consultants,admin')
            ->name('consultants.photo.store');
        Route::patch('consultants/{consultant}/password', [ConsultantController::class, 'updatePassword'])
            ->middleware('permission:update-consultants,admin')
            ->name('consultants.password.update');

        Route::get('consultants/{consultant}/availability', [ConsultantAvailabilityController::class, 'show'])
            ->middleware('permission:view-availability,admin')
            ->name('consultants.availability.show');
        Route::put('consultants/{consultant}/availability', [ConsultantAvailabilityController::class, 'replace'])
            ->middleware('permission:manage-availability,admin')
            ->name('consultants.availability.replace');
        Route::get('consultants/{consultant}/slots', [ConsultantAvailabilityController::class, 'slots'])
            ->middleware('permission:view-availability,admin')
            ->name('consultants.slots');

        Route::get('consultants/{consultant}/time-offs', [ConsultantTimeOffController::class, 'index'])
            ->middleware('permission:view-availability,admin')
            ->name('consultants.time-offs.index');
        Route::post('consultants/{consultant}/time-offs', [ConsultantTimeOffController::class, 'store'])
            ->middleware('permission:manage-availability,admin')
            ->name('consultants.time-offs.store');
        Route::delete('consultants/{consultant}/time-offs/{timeOff}', [ConsultantTimeOffController::class, 'destroy'])
            ->middleware('permission:manage-availability,admin')
            ->name('consultants.time-offs.destroy')
            ->scopeBindings();

        Route::get('consultants/{consultant}/clients', [ConsultantRelationsController::class, 'clients'])
            ->middleware('permission:view-clients,admin')
            ->name('consultants.clients');
        Route::get('consultants/{consultant}/bookings', [ConsultantRelationsController::class, 'bookings'])
            ->middleware('permission:view-bookings,admin')
            ->name('consultants.bookings');
        Route::get('consultants/{consultant}/pending-reports', [ConsultantRelationsController::class, 'pendingReports'])
            ->middleware('permission:view-reports,admin')
            ->name('consultants.pending-reports');
        Route::get('consultants/{consultant}/reports', [ConsultantRelationsController::class, 'reports'])
            ->middleware('permission:view-reports,admin')
            ->name('consultants.reports');
        Route::get('consultants/{consultant}/stats', [ConsultantRelationsController::class, 'stats'])
            ->middleware('permission:view-consultants,admin')
            ->name('consultants.stats');

        // Consultant training pipeline: approved join-requests land here until
        // an admin promotes the trainee to a public, bookable consultant.
        Route::prefix('training')->name('training.')->group(function () {
            Route::get('/', [TrainingController::class, 'index'])
                ->middleware('permission:view-training,admin')
                ->name('index');
            Route::get('mine', [TrainingController::class, 'mine'])
                ->name('mine');
            Route::get('candidates', [TrainingController::class, 'candidates'])
                ->middleware('permission:manage-training,admin')
                ->name('candidates');
            Route::get('{consultant}/sessions', [TrainingController::class, 'sessions'])
                ->middleware('permission:view-training,admin')
                ->name('sessions.index');
            Route::post('{consultant}/sessions', [TrainingController::class, 'storeSession'])
                ->middleware('permission:manage-training,admin')
                ->name('sessions.store');
            Route::delete('{consultant}/sessions/{trainingSession}', [TrainingController::class, 'destroySession'])
                ->middleware('permission:manage-training,admin')
                ->name('sessions.destroy')
                ->scopeBindings();
            Route::post('{consultant}/promote', [TrainingController::class, 'promote'])
                ->middleware('permission:manage-training,admin')
                ->name('promote');
            Route::post('{consultant}/return', [TrainingController::class, 'returnToTraining'])
                ->middleware('permission:manage-training,admin')
                ->name('return');
        });

        // Consultant self-service (only type=consultant, else 403).
        Route::prefix('my')->name('my.')->group(function () {
            Route::get('availability', [MyAvailabilityController::class, 'showAvailability'])
                ->middleware('permission:view-availability,admin')
                ->name('availability.show');
            Route::put('availability', [MyAvailabilityController::class, 'replaceAvailability'])
                ->middleware('permission:manage-availability,admin')
                ->name('availability.replace');
            Route::get('time-offs', [MyAvailabilityController::class, 'timeOffs'])
                ->middleware('permission:view-availability,admin')
                ->name('time-offs.index');
            Route::post('time-offs', [MyAvailabilityController::class, 'storeTimeOff'])
                ->middleware('permission:manage-availability,admin')
                ->name('time-offs.store');
            Route::delete('time-offs/{timeOff}', [MyAvailabilityController::class, 'destroyTimeOff'])
                ->middleware('permission:manage-availability,admin')
                ->name('time-offs.destroy');
            Route::get('slots', [MyAvailabilityController::class, 'slots'])
                ->middleware('permission:view-availability,admin')
                ->name('slots');
        });
    });
});
