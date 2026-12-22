<?php

use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DesignationController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeePortalController;
use App\Http\Controllers\EmployeeProjectController;
use App\Http\Controllers\PortalAuthenticationController;
use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/employees');

Route::get('/login', [PortalAuthenticationController::class, 'create'])
    ->middleware('throttle:10,1')
    ->name('login');

Route::post('/login', [PortalAuthenticationController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('login.store');

Route::post('/logout', [PortalAuthenticationController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware([
    'auth',
    'employee.portal',
    'employee.active',
    'throttle:60,1',
])->prefix('employee-portal')->name('employee.portal.')->group(function () {
    Route::get('/', [EmployeePortalController::class, 'dashboard'])->name('dashboard');
});

Route::middleware([
    'auth',
    'admin.only',
    'throttle:60,1',
])->group(function () {
    Route::view('/admin', 'admin.dashboard')->name('admin.dashboard');

    Route::resource('departments', DepartmentController::class);
    Route::resource('designations', DesignationController::class);

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');

    Route::get('/employees/trashed', [EmployeeController::class, 'trashed'])
        ->name('employees.trashed');

    Route::put('/employees/{id}/restore', [EmployeeController::class, 'restore'])
        ->whereNumber('id')
        ->name('employees.restore');

    Route::resource('employees', EmployeeController::class);

    Route::post('/employees/{employee}/projects', [EmployeeProjectController::class, 'store'])
        ->name('employees.projects.store');

    Route::delete('/employees/{employee}/projects/{project}', [EmployeeProjectController::class, 'destroy'])
        ->name('employees.projects.destroy');
});
