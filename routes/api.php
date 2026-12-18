<?php

use App\Http\Controllers\Api\AppointmentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\MembershipLoyaltyController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PortalController;
use App\Http\Controllers\Api\PosController;
use App\Http\Controllers\Api\ReportsAccountingController;
use App\Http\Controllers\Api\RoomEquipmentController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\SupplierController;
use Illuminate\Support\Facades\Route;

// Public Auth & Public Portal Catalog
Route::middleware('throttle:60,1')->group(function () {
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/register', [AuthController::class, 'register']);

    Route::get('/portal/branches', [PortalController::class, 'branches']);
    Route::get('/portal/services', [PortalController::class, 'services']);
    Route::get('/portal/employees', [PortalController::class, 'employees']);
    Route::get('/portal/slots', [PortalController::class, 'availableSlots']);
});

// Authenticated Routes
Route::middleware(['auth:sanctum', 'branch.access', 'throttle:120,1'])->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::put('/auth/preferences', [AuthController::class, 'updatePreferences']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Customer Portal Authenticated
    Route::prefix('portal')->group(function () {
        Route::get('/profile', [PortalController::class, 'myProfile']);
        Route::put('/profile', [PortalController::class, 'updateProfile']);
        Route::get('/appointments', [PortalController::class, 'myAppointments']);
        Route::post('/appointments', [PortalController::class, 'bookAppointment']);
        Route::post('/appointments/{appointment}/cancel', [PortalController::class, 'cancelAppointment']);
        Route::get('/invoices', [PortalController::class, 'myInvoices']);
    });

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permission:dashboard.view');

    // Branches
    Route::get('/branches', [BranchController::class, 'index']);
    Route::post('/branches', [BranchController::class, 'store'])->middleware('permission:branches.manage');
    Route::get('/branches/{branch}', [BranchController::class, 'show'])->middleware('permission:branches.view');
    Route::put('/branches/{branch}', [BranchController::class, 'update'])->middleware('permission:branches.manage');
    Route::delete('/branches/{branch}', [BranchController::class, 'destroy'])->middleware('permission:branches.manage');
    Route::post('/branches/{branch}/services', [BranchController::class, 'syncService'])->middleware('permission:branches.manage');

    // Customers
    Route::get('/customers/export/excel', [CustomerController::class, 'exportExcel'])->middleware('permission:customers.export');
    Route::get('/customers/export/pdf', [CustomerController::class, 'exportPdf'])->middleware('permission:customers.export');
    Route::apiResource('/customers', CustomerController::class)->middleware('permission:customers.view');

    // Services & Categories
    Route::get('/service-categories', [ServiceController::class, 'categories']);
    Route::post('/service-categories', [ServiceController::class, 'storeCategory'])->middleware('permission:services.manage');
    Route::apiResource('/services', ServiceController::class);

    // Employees, Attendance, Leaves & Commissions
    Route::get('/employees/leaves', [EmployeeController::class, 'leaves'])->middleware('permission:employees.view');
    Route::post('/employees/leaves', [EmployeeController::class, 'requestLeave']);
    Route::put('/employees/leaves/{leave}', [EmployeeController::class, 'updateLeaveStatus'])->middleware('permission:employees.manage');
    Route::get('/employees/commissions', [EmployeeController::class, 'commissions'])->middleware('permission:employees.commissions');
    Route::post('/employees/{employee}/check-in', [EmployeeController::class, 'checkIn'])->middleware('permission:employees.attendance');
    Route::post('/employees/{employee}/check-out', [EmployeeController::class, 'checkOut'])->middleware('permission:employees.attendance');
    Route::apiResource('/employees', EmployeeController::class);

    // Rooms & Equipment
    Route::get('/rooms', [RoomEquipmentController::class, 'rooms']);
    Route::post('/rooms', [RoomEquipmentController::class, 'storeRoom'])->middleware('permission:rooms.manage');
    Route::put('/rooms/{room}', [RoomEquipmentController::class, 'updateRoom'])->middleware('permission:rooms.manage');
    Route::delete('/rooms/{room}', [RoomEquipmentController::class, 'destroyRoom'])->middleware('permission:rooms.manage');
    Route::get('/equipment', [RoomEquipmentController::class, 'equipment']);
    Route::post('/equipment', [RoomEquipmentController::class, 'storeEquipment'])->middleware('permission:rooms.manage');
    Route::post('/equipment/{equipment}/maintenance', [RoomEquipmentController::class, 'logMaintenance'])->middleware('permission:rooms.manage');

    // Appointments
    Route::get('/appointments', [AppointmentController::class, 'index'])->middleware('permission:appointments.view');
    Route::post('/appointments', [AppointmentController::class, 'store'])->middleware('permission:appointments.create');
    Route::get('/appointments/{appointment}', [AppointmentController::class, 'show'])->middleware('permission:appointments.view');
    Route::put('/appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])->middleware('permission:appointments.edit');
    Route::put('/appointments/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])->middleware('permission:appointments.edit');

    // POS, Invoices, Payments, Refunds, Cash Drawer
    Route::prefix('pos')->middleware('permission:pos.access')->group(function () {
        Route::get('/invoices', [PosController::class, 'invoices']);
        Route::post('/invoices', [PosController::class, 'storeInvoice']);
        Route::get('/invoices/{invoice}', [PosController::class, 'showInvoice']);
        Route::post('/invoices/{invoice}/payments', [PosController::class, 'addPayment']);
        Route::post('/invoices/{invoice}/refund', [PosController::class, 'refund'])->middleware('permission:pos.refund');
        Route::post('/invoices/{invoice}/cancel', [PosController::class, 'cancelInvoice'])->middleware('permission:pos.cancel_invoice');
        Route::get('/invoices/{invoice}/pdf', [PosController::class, 'downloadPdf']);
        Route::get('/drawer/current', [PosController::class, 'currentDrawer']);
        Route::post('/drawer/open', [PosController::class, 'openDrawer']);
        Route::post('/drawer/{drawer}/close', [PosController::class, 'closeDrawer']);
    });

    // Inventory
    Route::prefix('inventory')->group(function () {
        Route::get('/categories', [InventoryController::class, 'categories']);
        Route::get('/brands', [InventoryController::class, 'brands']);
        Route::get('/products', [InventoryController::class, 'products']);
        Route::post('/products', [InventoryController::class, 'storeProduct'])->middleware('permission:inventory.manage');
        Route::post('/adjust', [InventoryController::class, 'adjustStock'])->middleware('permission:inventory.manage');
        Route::post('/transfer', [InventoryController::class, 'transferStock'])->middleware('permission:inventory.manage');
        Route::get('/alerts', [InventoryController::class, 'alerts']);
    });

    // Suppliers & Purchases
    Route::get('/suppliers', [SupplierController::class, 'index']);
    Route::post('/suppliers', [SupplierController::class, 'store'])->middleware('permission:suppliers.manage');
    Route::get('/suppliers/{supplier}', [SupplierController::class, 'show']);
    Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->middleware('permission:suppliers.manage');
    Route::post('/suppliers/{supplier}/payments', [SupplierController::class, 'recordPayment'])->middleware('permission:suppliers.manage');
    Route::get('/purchases', [SupplierController::class, 'purchases']);
    Route::post('/purchases', [SupplierController::class, 'storePurchase'])->middleware('permission:suppliers.manage');

    // Expenses
    Route::get('/expense-categories', [ExpenseController::class, 'categories']);
    Route::get('/expenses', [ExpenseController::class, 'index'])->middleware('permission:expenses.view');
    Route::post('/expenses', [ExpenseController::class, 'store'])->middleware('permission:expenses.create');
    Route::put('/expenses/{expense}/status', [ExpenseController::class, 'updateStatus'])->middleware('permission:expenses.approve');

    // Memberships, Packages, Loyalty, Wallet & Coupons
    Route::get('/memberships', [MembershipLoyaltyController::class, 'memberships']);
    Route::post('/memberships', [MembershipLoyaltyController::class, 'storeMembership'])->middleware('permission:memberships.manage');
    Route::post('/memberships/assign', [MembershipLoyaltyController::class, 'assignMembership'])->middleware('permission:memberships.manage');
    Route::get('/packages', [MembershipLoyaltyController::class, 'packages']);
    Route::post('/packages', [MembershipLoyaltyController::class, 'storePackage'])->middleware('permission:memberships.manage');
    Route::post('/packages/assign', [MembershipLoyaltyController::class, 'assignPackage'])->middleware('permission:memberships.manage');
    Route::post('/customer-packages/{customerPackage}/deduct', [MembershipLoyaltyController::class, 'deductPackageSession']);
    Route::post('/customers/{customer}/wallet/recharge', [MembershipLoyaltyController::class, 'rechargeWallet'])->middleware('permission:wallet.manage');
    Route::post('/customers/{customer}/loyalty/award', [MembershipLoyaltyController::class, 'awardLoyalty'])->middleware('permission:loyalty.manage');
    Route::get('/coupons', [MembershipLoyaltyController::class, 'coupons']);
    Route::post('/coupons', [MembershipLoyaltyController::class, 'storeCoupon'])->middleware('permission:coupons.manage');
    Route::post('/coupons/validate', [MembershipLoyaltyController::class, 'validateCoupon']);

    // Accounting & Reports
    Route::get('/accounting/summary', [ReportsAccountingController::class, 'accountingSummary'])->middleware('permission:accounting.view');
    Route::get('/reports/{type}/export/{format}', [ReportsAccountingController::class, 'exportReport'])->middleware('permission:reports.export');
    Route::get('/reports/{type}', [ReportsAccountingController::class, 'report'])->middleware('permission:reports.view');

    // Notifications & Settings
    Route::get('/notifications/logs', [NotificationController::class, 'logs'])->middleware('permission:notifications.manage');
    Route::post('/notifications/test', [NotificationController::class, 'sendTest'])->middleware('permission:notifications.manage');
    Route::get('/settings', [SettingsController::class, 'index'])->middleware('permission:settings.manage');
    Route::put('/settings', [SettingsController::class, 'update'])->middleware('permission:settings.manage');
    Route::get('/audit-logs', [SettingsController::class, 'auditLogs'])->middleware('permission:settings.manage');
});
