<?php

use App\Http\Controllers\Api\HrApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// REST API Hệ thống Quản lý Hành chính - Nhân sự (Danh sách theo loại & Chi tiết 1 bản ghi)
Route::get('/announcements', [HrApiController::class, 'announcements']);
Route::get('/announcements/{id}', [HrApiController::class, 'announcementDetail']);
Route::get('/departments', [HrApiController::class, 'departments']);
Route::get('/departments/{id}/employees', [HrApiController::class, 'employeesByDepartment']);
Route::get('/employees/search', [HrApiController::class, 'searchEmployees']);
Route::get('/employees/{id}', [HrApiController::class, 'employeeDetail']);
