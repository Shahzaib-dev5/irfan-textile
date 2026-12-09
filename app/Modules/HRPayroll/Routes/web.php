<?php

use App\Modules\HRPayroll\Http\Controllers\HRPayrollController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active.user'])->prefix('hr-payroll')->name('hr-payroll.')
    ->controller(HRPayrollController::class)->group(function (): void {
        Route::middleware('permission:hr-payroll.view')->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::get('/attendance', 'attendance')->name('attendance');
            Route::get('/leave', 'leave')->name('leave');
            Route::middleware('permission:hr-payroll.manage')->group(function (): void {
                Route::get('/employees/create', 'employeeForm')->name('employees.create');
                Route::post('/employees', 'employeeSave')->name('employees.store');
                Route::get('/employees/{employee}/edit', 'employeeForm')->whereNumber('employee')->name('employees.edit');
                Route::put('/employees/{employee}', 'employeeSave')->whereNumber('employee')->name('employees.update');
                Route::post('/attendance', 'attendanceSave')->name('attendance.store');
                Route::post('/leave', 'leaveSave')->name('leave.store');
            });
            Route::post('/leave/{leave}/review', 'leaveReview')->whereNumber('leave')
                ->middleware('permission:hr-payroll.approve')->name('leave.review');
        });

        Route::middleware('permission:hr-payroll.payroll.view')->group(function (): void {
            Route::get('/payroll', 'payroll')->name('payroll');
            Route::post('/payroll', 'payrollCreate')->middleware('permission:hr-payroll.payroll.manage')->name('payroll.store');
            Route::post('/payroll/{run}/pay', 'payrollPay')->whereNumber('run')
                ->middleware(['permission:hr-payroll.payroll.approve', 'permission:accounting.finance.post'])->name('payroll.pay');
            Route::post('/payroll/{run}/reverse', 'payrollReverse')->whereNumber('run')
                ->middleware(['permission:hr-payroll.payroll.approve', 'permission:accounting.finance.reverse'])->name('payroll.reverse');
        });
    });
