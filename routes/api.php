<?php

use App\Http\Controllers\API\AuthController;
use App\Http\Controllers\API\TaskController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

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

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::post('generateToken',[AuthController::class, 'login'])->name('get-token');

Route::middleware('auth:sanctum')->group(function(){

    Route::get('tasks', [TaskController::class, 'index'])->name('get-all-tasks');
    Route::post('/tasks/create', [TaskController::class, 'create'])->name('create-task');

    Route::get('/tasks/{task}/show', [TaskController::class, 'show'])->name('show-task');
    Route::put('/tasks/{task}/update', [TaskController::class, 'update'])->name('update-task');

    Route::post('/tasks/{task}/assign', [TaskController::class, 'assign'])->name('assign-task');
    Route::patch('/tasks/{task}/updateStatus', [TaskController::class, 'updateStatus'])->name('update-task-status');

    Route::post('/tasks/{task}/addDependencies', [TaskController::class, 'addDependecies'])->name('add-dependecies');
});
