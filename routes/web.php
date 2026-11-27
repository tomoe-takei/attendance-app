<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AttendanceController;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/


Route::get('/attendance', [AttendanceController::class, 'index'])->middleware('auth');

Route::post('/attendance', [AttendanceController::class, 'store'])->middleware('auth');

Route::get('/attendance/list',[AttendanceController::class, 'show'])->middleware('auth');

Route::get('/attendance/{id}', [AttendanceController::class, 'detail'])->middleware('auth');

Route::post('/attendance/detail/{id}', [AttendanceController::class, 'requestCorrection'])->middleware('auth');

Route::get('/stamp_correction_request/list', [AttendanceController::class, 'correctionList'])->middleware('auth');

Route::get('/application/{id}', [AttendanceController::class, 'applicationDetail'])->middleware('auth');

Route::get('/admin/login', function () {
    return view('admin.admin-login');
})->middleware('guest');

Route::post('/admin/login', [AuthenticatedSessionController::class, 'store'])->middleware('guest');

Route::get('/admin/attendance/list', [AdminAttendanceController::class, 'index'])
    ->middleware('auth', 'admin');

Route::get('/admin/attendance/{id}', [AdminAttendanceController::class, 'detail'])
    ->middleware('auth', 'admin');

Route::post('/admin/logout', [
    AuthenticatedSessionController::class,
    'destroy'
])->middleware('auth');

Route::post('/attendance/{id}', [AdminAttendanceController::class, 'update'])
    ->middleware(['auth', 'admin']);

Route::get('/admin/staff/list', [AdminAttendanceController::class, 'staffList'])
    ->middleware(['auth', 'admin']);

Route::get('/admin/attendance/staff/{id}', [AdminAttendanceController::class, 'staffAttendance'])
    ->middleware(['auth', 'admin']);

Route::get('/stamp_correction_request/approve/{attendance_correct_request_id}', [AdminAttendanceController::class, 'correctionDetail'])->middleware(['auth', 'admin']);

Route::post('/stamp_correction_request/approve/{attendance_correct_request_id}', [AdminAttendanceController::class, 'approve'])->middleware(['auth', 'admin']);