<?php

use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\RouteEventController;
use App\Http\Controllers\Api\RouteSimulationController;
use App\Http\Controllers\Api\TargetHealthController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', [DashboardController::class, 'show']);
Route::post('/simulate', [RouteSimulationController::class, 'store']);
Route::patch('/targets/{type}/{id}/health', [TargetHealthController::class, 'update'])->whereIn('type', ['site', 'node']);
Route::delete('/events', [RouteEventController::class, 'destroy']);
