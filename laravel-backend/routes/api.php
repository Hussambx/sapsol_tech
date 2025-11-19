<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AgentController;

//// AI Langhchain Agent API Endpoints
Route::post('/resume', [AgentController::class, 'upload']);
Route::post('/match', [AgentController::class, 'match']);
