<?php

use Illuminate\Support\Facades\Route;
//use App\Http\Controllers\AgentController;

Route::get('/', function () {
    return view('welcome');
});

// AI Langhchain Agent API Endpoints
//Route::post('/api/resume', [AgentController::class, 'upload']);
//Route::post('/api/match', [AgentController::class, 'match']);

//MOVED TO API.php
