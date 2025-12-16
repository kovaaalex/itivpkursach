<?php

return [
    'GET /players' => ['App\Http\Controllers\PlayerController', 'getAll'],
    'GET /players/{id}' => ['App\Http\Controllers\PlayerController', 'getById'],
    'GET /players/stats/all' => ['App\Http\Controllers\PlayerController', 'getAllWithStats'],
    'GET /players/{id}/stats' => ['App\Http\Controllers\PlayerController', 'getByIdWithStats'],
    'PUT /players/{id}/stats' => ['App\Http\Controllers\PlayerController', 'updateStats'],
    'GET /squad/generate' => ['App\Http\Controllers\PlayerController', 'generateSquad'],
    // Medic routes
    'GET /medic/players' => ['App\Http\Controllers\MedicController', 'getPlayersWithClearance'],
    'PUT /medic/players/{id}/clearance' => ['App\Http\Controllers\MedicController', 'updateClearance'],
    'GET /medic/players/{id}/clearance' => ['App\Http\Controllers\MedicController', 'getClearanceByPlayerId'],
    // Player analysis routes
    'GET /players/{id}/analysis' => ['App\Http\Controllers\PlayerAnalysisController', 'getAnalysis'],
];

