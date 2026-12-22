<?php

use Illuminate\Support\Facades\Route;

Route::get('/health', function () {
    return response()->json([
        'application' => 'NEXUS',
        'status' => 'success',
        'message' => 'API is working.',
    ]);
});