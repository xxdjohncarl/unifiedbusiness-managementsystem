<?php

use App\Http\Controllers\Admin\SystemSettingsController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ForgotPasswordLinkController;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Hr\AttendanceController;
use App\Http\Controllers\Hr\EmployeeController;
use App\Http\Controllers\Hr\LeaveConfigurationController;
use App\Http\Controllers\Hr\LeaveRequestController;
use App\Http\Controllers\Hr\PayrollController;
use App\Http\Controllers\Inventory\ProductController;
use App\Http\Controllers\Purchasing\PurchaseOrderController;
use App\Http\Controllers\Purchasing\SupplierController;
use App\Http\Controllers\Reports\SalesReportController;
use App\Http\Controllers\Sales\CustomerController;
use App\Http\Controllers\Sales\SaleController;
use App\Http\Controllers\Services\ServiceJobController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route(Auth::check() ? 'dashboard' : 'login');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/forgot-password', [ForgotPasswordLinkController::class, 'create'])
        ->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordLinkController::class, 'store'])
        ->name('password.email');
    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'create'])
        ->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'store'])
        ->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'permission:dashboard.view'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
});

Route::middleware(['auth', 'permission:users.manage'])
    ->prefix('/admin/users')
    ->name('admin.users.')
    ->group(function (): void {
        Route::get('/', [UserController::class, 'index'])->name('index');
        Route::post('/', [UserController::class, 'store'])->name('store');
        Route::put('/{user}', [UserController::class, 'update'])->name('update');
    });

Route::middleware(['auth', 'permission:settings.manage'])
    ->prefix('/admin/settings')
    ->name('admin.settings.')
    ->group(function (): void {
        Route::get('/', [SystemSettingsController::class, 'index'])->name('index');
        Route::put('/', [SystemSettingsController::class, 'update'])->name('update');
    });

Route::get('/reports/sales', [SalesReportController::class, 'index'])
    ->middleware(['auth', 'permission:reports.view'])
    ->name('reports.sales');

Route::middleware(['auth', 'permission:inventory.view'])
    ->prefix('/inventory/products')
    ->name('inventory.products.')
    ->group(function (): void {
        Route::get('/', [ProductController::class, 'index'])->name('index');
    });

Route::middleware(['auth', 'permission:inventory.manage'])
    ->prefix('/inventory/products')
    ->name('inventory.products.')
    ->group(function (): void {
        Route::get('/create', [ProductController::class, 'create'])->name('create');
        Route::post('/', [ProductController::class, 'store'])->name('store');
        Route::get('/{product}/edit', [ProductController::class, 'edit'])->name('edit');
        Route::put('/{product}', [ProductController::class, 'update'])->name('update');
        Route::delete('/{product}', [ProductController::class, 'destroy'])->name('destroy');
    });

Route::get('/inventory/products/{product}', [ProductController::class, 'show'])
    ->middleware(['auth', 'permission:inventory.view'])
    ->name('inventory.products.show');

Route::post('/inventory/products/{product}/adjustments', [ProductController::class, 'adjustStock'])
    ->middleware(['auth', 'permission:inventory.adjust'])
    ->name('inventory.products.adjustments.store');

Route::middleware(['auth', 'permission:employees.view'])
    ->prefix('/employees')
    ->name('employees.')
    ->group(function (): void {
        Route::get('/', [EmployeeController::class, 'index'])->name('index');
    });

Route::middleware(['auth', 'permission:employees.manage'])
    ->prefix('/employees')
    ->name('employees.')
    ->group(function (): void {
        Route::get('/create', [EmployeeController::class, 'create'])->name('create');
        Route::post('/', [EmployeeController::class, 'store'])->name('store');
        Route::get('/{employee}/edit', [EmployeeController::class, 'edit'])->name('edit');
        Route::put('/{employee}', [EmployeeController::class, 'update'])->name('update');
    });

Route::middleware(['auth', 'permission:attendance.view'])
    ->prefix('/hr/attendance')
    ->name('attendance.')
    ->group(function (): void {
        Route::get('/', [AttendanceController::class, 'index'])->name('index');
    });

Route::post('/hr/attendance', [AttendanceController::class, 'store'])
    ->middleware(['auth', 'permission:attendance.manage'])
    ->name('attendance.store');

Route::middleware('auth')
    ->prefix('/hr/leave')
    ->name('leave.')
    ->group(function (): void {
        Route::get('/', [LeaveRequestController::class, 'index'])->name('index');
        Route::post('/requests', [LeaveRequestController::class, 'store'])->name('requests.store');
        Route::post('/requests/{leaveRequest}/manager-review', [LeaveRequestController::class, 'managerReview'])
            ->name('requests.manager-review');
        Route::post('/requests/{leaveRequest}/hr-review', [LeaveRequestController::class, 'hrReview'])
            ->middleware('permission:leave.manage')
            ->name('requests.hr-review');
        Route::post('/requests/{leaveRequest}/cancel', [LeaveRequestController::class, 'cancel'])
            ->name('requests.cancel');
    });

Route::middleware(['auth', 'permission:leave.manage'])
    ->prefix('/hr/leave')
    ->name('leave.')
    ->group(function (): void {
        Route::post('/types', [LeaveConfigurationController::class, 'storeType'])->name('types.store');
        Route::put('/types/{leaveType}', [LeaveConfigurationController::class, 'updateType'])->name('types.update');
        Route::post('/balances', [LeaveConfigurationController::class, 'storeBalance'])->name('balances.store');
        Route::post('/holidays', [LeaveConfigurationController::class, 'storeHoliday'])->name('holidays.store');
        Route::delete('/holidays/{leaveHoliday}', [LeaveConfigurationController::class, 'destroyHoliday'])
            ->name('holidays.destroy');
    });

Route::middleware(['auth', 'permission:payroll.view'])
    ->prefix('/hr/payroll')
    ->name('payroll.')
    ->group(function (): void {
        Route::get('/', [PayrollController::class, 'index'])->name('index');
    });

Route::middleware(['auth', 'permission:payroll.manage'])
    ->prefix('/hr/payroll')
    ->name('payroll.')
    ->group(function (): void {
        Route::post('/periods', [PayrollController::class, 'storePeriod'])->name('periods.store');
        Route::post('/advances', [PayrollController::class, 'storeAdvance'])->name('advances.store');
        Route::get('/{payroll}/edit', [PayrollController::class, 'edit'])->name('edit');
        Route::put('/{payroll}', [PayrollController::class, 'update'])->name('update');
        Route::post('/{payroll}/paid', [PayrollController::class, 'markPaid'])->name('paid');
    });

Route::middleware(['auth', 'permission:sales.create'])
    ->prefix('/sales')
    ->name('sales.')
    ->group(function (): void {
        Route::get('/create', [SaleController::class, 'create'])->name('create');
        Route::post('/', [SaleController::class, 'store'])->name('store');
    });

Route::middleware(['auth', 'permission:sales.view'])
    ->prefix('/sales')
    ->name('sales.')
    ->group(function (): void {
        Route::get('/', [SaleController::class, 'index'])->name('index');
        Route::get('/{sale}', [SaleController::class, 'show'])->name('show');
    });

Route::middleware(['auth', 'permission:purchasing.manage'])
    ->prefix('/purchasing')
    ->name('purchasing.')
    ->group(function (): void {
        Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
        Route::get('/orders/create', [PurchaseOrderController::class, 'create'])->name('orders.create');
        Route::post('/orders', [PurchaseOrderController::class, 'store'])->name('orders.store');
    });

Route::middleware(['auth', 'permission:purchasing.view'])
    ->prefix('/purchasing')
    ->name('purchasing.')
    ->group(function (): void {
        Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
        Route::get('/orders', [PurchaseOrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->name('orders.show');
    });

Route::middleware(['auth', 'permission:customers.manage'])
    ->prefix('/customers')
    ->name('customers.')
    ->group(function (): void {
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::post('/', [CustomerController::class, 'store'])->name('store');
    });

Route::middleware(['auth', 'permission:services.create'])
    ->prefix('/services')
    ->name('services.')
    ->group(function (): void {
        Route::get('/create', [ServiceJobController::class, 'create'])->name('create');
        Route::post('/', [ServiceJobController::class, 'store'])->name('store');
    });

Route::middleware(['auth', 'permission:services.view'])
    ->prefix('/services')
    ->name('services.')
    ->group(function (): void {
        Route::get('/', [ServiceJobController::class, 'index'])->name('index');
        Route::get('/{serviceJob}', [ServiceJobController::class, 'show'])->name('show');
    });

Route::post('/services/{serviceJob}/assignments', [ServiceJobController::class, 'assign'])
    ->middleware(['auth', 'permission:services.assign'])
    ->name('services.assignments.store');
Route::post('/services/{serviceJob}/updates', [ServiceJobController::class, 'update'])
    ->middleware(['auth', 'permission:services.update'])
    ->name('services.updates.store');
Route::post('/services/{serviceJob}/parts', [ServiceJobController::class, 'recordPart'])
    ->middleware(['auth', 'permission:services.parts.record'])
    ->name('services.parts.store');
Route::post('/services/{serviceJob}/bill', [ServiceJobController::class, 'bill'])
    ->middleware(['auth', 'permission:services.bill'])
    ->name('services.bill');

Route::post('/purchasing/orders/{purchaseOrder}/receipts', [PurchaseOrderController::class, 'receive'])
    ->middleware(['auth', 'permission:purchasing.receive'])
    ->name('purchasing.orders.receipts.store');
