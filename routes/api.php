<?php

use App\Http\Controllers\TaskController;
use Illuminate\Support\Facades\Route;

Route::middleware('api')->group(function (): void {
    Route::apiResource('tasks', TaskController::class);

    Route::post('tasks/batch', [TaskController::class, 'storeBatch'])
        ->name('api.tasks.batch.store');
});
