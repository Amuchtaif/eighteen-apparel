<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomOrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\OfficeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\WorkShiftController;
use Core\Router;

// Welcome Page
Router::get('/', function () {
    view('welcome');
});
Router::get('/track-order', [OrderController::class, 'trackPublic'], 'orders.track-public');

// Custom Order Form (Landing Page Integration)
Router::get('/custom-order', [CustomOrderController::class, 'showForm'], 'custom-order.form');
Router::post('/custom-order', [CustomOrderController::class, 'submitForm'], 'custom-order.submit');
Router::get('/custom-order/success', [CustomOrderController::class, 'success'], 'custom-order.success');

// Authentication Routes (MVC)
Router::get('/login', [LoginController::class, 'showLoginForm'], 'login');
Router::post('/login', [LoginController::class, 'login'], 'login.post');
Router::post('/logout', [LoginController::class, 'logout'], 'logout');

// Administrative Dashboard (MVC, RBAC Guarded)
$adminStaffMw = ['auth', 'role:Super Admin,Owner,Sales,Production,HRD,Finance'];

Router::get('/dashboard', [DashboardController::class, 'index'], 'dashboard', array_merge($adminStaffMw, ['dashboard.role']));

Router::resource('/packages', PackageController::class, 'packages', $adminStaffMw, ['create']);
Router::resource('/customers', CustomerController::class, 'customers', $adminStaffMw, ['create']);
Router::resource('/offices', OfficeController::class, 'offices', $adminStaffMw, ['create', 'show', 'edit']);
Router::resource('/work-shifts', WorkShiftController::class, 'work-shifts', $adminStaffMw, ['create', 'show', 'edit']);
Router::resource('/employees', EmployeeController::class, 'employees', $adminStaffMw, ['show']);
Router::get('/employees/{employee}', [EmployeeController::class, 'show'], 'employees.show', $adminStaffMw);

Router::get('/attendances', [AttendanceController::class, 'index'], 'attendances.index', $adminStaffMw);

Router::resource('/orders', OrderController::class, 'orders', $adminStaffMw);
Router::post('/orders/{order}/players', [OrderController::class, 'updatePlayers'], 'orders.update-players', $adminStaffMw);
Router::post('/orders/{order}/designs', [OrderController::class, 'uploadDesign'], 'orders.upload-design', $adminStaffMw);
Router::post('/orders/{order}/transition', [OrderController::class, 'transitionStage'], 'orders.transition-stage', $adminStaffMw);

Router::resource('/invoices', InvoiceController::class, 'invoices', $adminStaffMw, ['edit', 'update']);
Router::resource('/payments', PaymentController::class, 'payments', $adminStaffMw, ['show', 'edit', 'update', 'destroy']);

Router::get('/reports', [ReportController::class, 'index'], 'reports.index', $adminStaffMw);

Router::get('/settings', [ProfileController::class, 'edit'], 'settings.edit', $adminStaffMw);
Router::put('/settings', [ProfileController::class, 'update'], 'settings.update', $adminStaffMw);

Router::resource('/settings/roles', RoleController::class, 'settings.roles', $adminStaffMw, ['create', 'show']);
Router::resource('/settings/positions', PositionController::class, 'settings.positions', $adminStaffMw, ['create', 'show']);
Router::resource('/settings/departments', DepartmentController::class, 'settings.departments', $adminStaffMw, ['create', 'show']);

// Employee Dashboard & Attendance Clocking (authenticated staff only)
Router::get('/employee/dashboard', [EmployeeController::class, 'dashboard'], 'employee.dashboard', ['auth']);
Router::post('/attendance', [AttendanceController::class, 'clock'], 'attendance.clock', ['auth']);
