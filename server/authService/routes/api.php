<?php

return [
    'POST /login' => ['App\Http\Controllers\AuthController', 'login'],
    'POST /register' => ['App\Http\Controllers\AuthController', 'register'],
    'GET /verify' => ['App\Http\Controllers\AuthController', 'verify'],
    'POST /verify' => ['App\Http\Controllers\AuthController', 'verify'],
    // Admin routes
    'GET /admin/persons' => ['App\Http\Controllers\AdminController', 'getAll'],
    'GET /admin/persons/{id}' => ['App\Http\Controllers\AdminController', 'getById'],
    'POST /admin/persons' => ['App\Http\Controllers\AdminController', 'create'],
    'PUT /admin/persons/{id}' => ['App\Http\Controllers\AdminController', 'update'],
    'DELETE /admin/persons/{id}' => ['App\Http\Controllers\AdminController', 'delete'],
];

