<?php

use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomOrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OfficeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\ProductionWorkflowController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\WorkShiftController;
use Core\Router;

// Public Welcome & Order Tracking
Router::get('/', function () {
    view('welcome');
});
Router::get('/track-order', [OrderController::class, 'trackPublic'], 'orders.track-public');

// Public Custom Order Form (Landing Page Integration)
Router::get('/custom-order', [CustomOrderController::class, 'showForm'], 'custom-order.form');
Router::post('/custom-order', [CustomOrderController::class, 'submitForm'], 'custom-order.submit');
Router::get('/custom-order/success', [CustomOrderController::class, 'success'], 'custom-order.success');

// Authentication Routes (MVC)
Router::get('/login', [LoginController::class, 'showLoginForm'], 'login');
Router::post('/login', [LoginController::class, 'login'], 'login.post');
Router::post('/logout', [LoginController::class, 'logout'], 'logout');

// Operational & Administrative Panel (Granular RBAC + Full Access aware)
$panelMw = ['auth', 'admin.panel'];

Router::get('/dashboard', [DashboardController::class, 'index'], 'dashboard', array_merge($panelMw, ['dashboard.role']));

// Master Paket (Legacy) & Master Harga Paket Silver/Gold + Opsi (Modul B)
Router::resource('/packages', PackageController::class, 'packages', array_merge($panelMw, ['perm:pricing.view|pricing.manage']), ['create']);
Router::get('/pricing', [PricingController::class, 'index'], 'pricing.index', array_merge($panelMw, ['perm:pricing.view|pricing.manage']));
Router::put('/pricing/packages/{id}', [PricingController::class, 'updatePackage'], 'pricing.packages.update', array_merge($panelMw, ['perm:pricing.manage']));
Router::put('/pricing/options/{id}', [PricingController::class, 'updateOption'], 'pricing.options.update', array_merge($panelMw, ['perm:pricing.manage']));
Router::post('/pricing/calculate', [PricingController::class, 'calculate'], 'pricing.calculate', array_merge($panelMw, ['perm:orders.create|pricing.view|pricing.manage']));

// Pelanggan (search route MUST be registered before resource {id})
Router::get('/customers/search', [CustomerController::class, 'search'], 'customers.search', array_merge($panelMw, ['perm:customers.view|orders.create']));
Router::resource('/customers', CustomerController::class, 'customers', array_merge($panelMw, ['perm:customers.view|customers.create|customers.edit|customers.delete']), ['create']);

// SDM, Lokasi Kantor, Shift & Absensi (Modul A & D)
Router::resource('/offices', OfficeController::class, 'offices', array_merge($panelMw, ['perm:attendance.view|attendance.manage']), ['create', 'show', 'edit']);
Router::resource('/work-shifts', WorkShiftController::class, 'work-shifts', array_merge($panelMw, ['perm:attendance.view|attendance.manage']), ['create', 'show', 'edit']);
Router::resource('/employees', EmployeeController::class, 'employees', array_merge($panelMw, ['perm:employees.view|employees.create|employees.edit|employees.delete']), ['show']);
Router::get('/employees/{employee}', [EmployeeController::class, 'show'], 'employees.show', array_merge($panelMw, ['perm:employees.view']));
Router::post('/employees/{id}/full-access', [EmployeeController::class, 'toggleFullAccess'], 'employees.full-access', array_merge($panelMw, ['perm:users.full_access']));
Router::post('/employees/{id}/reset-password', [EmployeeController::class, 'resetPassword'], 'employees.reset-password', array_merge($panelMw, ['perm:employees.edit']));

Router::get('/attendances', [AttendanceController::class, 'index'], 'attendances.index', array_merge($panelMw, ['perm:attendance.view|attendance.manage']));

// Pesanan & Personalisasi (Modul B)
Router::resource('/orders', OrderController::class, 'orders', array_merge($panelMw, ['perm:orders.view|orders.create|orders.edit|orders.delete']));
Router::post('/orders/{order}/players', [OrderController::class, 'updatePlayers'], 'orders.update-players', array_merge($panelMw, ['perm:orders.edit|order_items.edit']));
Router::post('/orders/{order}/designs', [OrderController::class, 'uploadDesign'], 'orders.upload-design', array_merge($panelMw, ['perm:orders.edit|production_design.submit']));
Router::post('/orders/{order}/transition', [OrderController::class, 'transitionStage'], 'orders.transition-stage', array_merge($panelMw, ['perm:production.override']));

// Workflow Produksi 9 Tahap, Monitoring, & Pengiriman/Pickup (Modul C)
Router::get('/production/monitoring', [ProductionWorkflowController::class, 'monitoring'], 'production.monitoring', array_merge($panelMw, ['perm:production.view']));
Router::post('/production/stages/{orderStageId}/assign', [ProductionWorkflowController::class, 'assign'], 'production.stages.assign', array_merge($panelMw, ['perm:production.assign']));
Router::post('/production/stages/{orderStageId}/handover', [ProductionWorkflowController::class, 'handover'], 'production.stages.handover', $panelMw);
Router::post('/production/stages/{orderStageId}/start', [ProductionWorkflowController::class, 'start'], 'production.stages.start', $panelMw);
Router::post('/production/stages/{orderStageId}/submit', [ProductionWorkflowController::class, 'submit'], 'production.stages.submit', $panelMw);
Router::post('/production/stages/{orderStageId}/verify', [ProductionWorkflowController::class, 'verify'], 'production.stages.verify', $panelMw);
Router::post('/production/stages/{orderStageId}/override', [ProductionWorkflowController::class, 'override'], 'production.stages.override', array_merge($panelMw, ['perm:production.override']));
Router::post('/orders/{orderId}/delivery', [ProductionWorkflowController::class, 'saveDelivery'], 'production.delivery.save', array_merge($panelMw, ['perm:delivery.submit|delivery.verify']));

// Keuangan (Faktur & Pembayaran)
Router::get('/invoices/{id}/pdf', [InvoiceController::class, 'downloadPdf'], 'invoices.pdf', array_merge($panelMw, ['perm:payments.view|payments.manage']));
Router::resource('/invoices', InvoiceController::class, 'invoices', array_merge($panelMw, ['perm:payments.view|payments.manage']), ['edit', 'update']);
Router::resource('/payments', PaymentController::class, 'payments', array_merge($panelMw, ['perm:payments.view|payments.create|payments.manage']), ['show', 'edit', 'update', 'destroy']);

// Laporan & Analisis
Router::get('/reports', [ReportController::class, 'index'], 'reports.index', array_merge($panelMw, ['perm:reports.view']));

// Audit Log (Immutable Read-Only)
Router::get('/audit-logs', [AuditLogController::class, 'index'], 'audit-logs.index', array_merge($panelMw, ['perm:audit_logs.view']));
Router::get('/audit-logs/{id}', [AuditLogController::class, 'show'], 'audit-logs.show', array_merge($panelMw, ['perm:audit_logs.view']));

// Pengaturan Akun & Master RBAC/Organisasi
Router::get('/settings', [ProfileController::class, 'edit'], 'settings.edit', $panelMw);
Router::put('/settings', [ProfileController::class, 'update'], 'settings.update', $panelMw);

Router::resource('/settings/roles', RoleController::class, 'settings.roles', array_merge($panelMw, ['perm:roles.view|roles.manage']), ['create', 'show']);
Router::get('/settings/roles/{id}/permissions', [RoleController::class, 'permissions'], 'settings.roles.permissions', array_merge($panelMw, ['perm:roles.view|permissions.manage']));
Router::post('/settings/roles/{id}/permissions', [RoleController::class, 'updatePermissions'], 'settings.roles.permissions.update', array_merge($panelMw, ['perm:permissions.manage']));

Router::resource('/settings/positions', PositionController::class, 'settings.positions', array_merge($panelMw, ['perm:employees.view|employees.edit|roles.manage']), ['create', 'show']);
Router::resource('/settings/departments', DepartmentController::class, 'settings.departments', array_merge($panelMw, ['perm:employees.view|employees.edit|roles.manage']), ['create', 'show']);

// Employee Dashboard & GPS-Only Attendance Clocking (Authenticated Staff)
Router::get('/employee/dashboard', [EmployeeController::class, 'dashboard'], 'employee.dashboard', ['auth']);
Router::post('/attendance', [AttendanceController::class, 'clock'], 'attendance.clock', ['auth']);

// Notifikasi Workflow & Penugasan (Authenticated Staff & Admin)
Router::get('/notifications', [NotificationController::class, 'index'], 'notifications.index', ['auth']);
Router::post('/notifications/read-all', [NotificationController::class, 'markAllRead'], 'notifications.read-all', ['auth']);
Router::post('/notifications/{id}/read', [NotificationController::class, 'markRead'], 'notifications.read', ['auth']);
