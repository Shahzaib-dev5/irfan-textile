<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $t): void {
            $t->engine = 'InnoDB'; $t->id(); $t->string('employee_no', 30)->unique(); $t->string('full_name', 180); $t->string('cnic', 25)->nullable()->unique(); $t->string('phone', 40)->nullable(); $t->string('email', 254)->nullable(); $t->string('department', 100)->nullable(); $t->string('designation', 100)->nullable(); $t->date('joined_on'); $t->date('left_on')->nullable(); $t->string('employment_status', 12)->default('active'); $t->string('pay_frequency', 10)->default('monthly'); $t->decimal('base_salary', 20, 4)->default(0); $t->text('notes')->nullable(); $t->dateTime('created_at', 6)->useCurrent(); $t->dateTime('updated_at', 6)->useCurrent()->useCurrentOnUpdate(); $t->index(['employment_status','full_name']);
        });
        DB::statement("ALTER TABLE employees ADD CONSTRAINT chk_employees_status CHECK (employment_status IN ('active','inactive','left'))");
        DB::statement("ALTER TABLE employees ADD CONSTRAINT chk_employees_frequency CHECK (pay_frequency IN ('monthly','weekly','daily'))");
        DB::statement('ALTER TABLE employees ADD CONSTRAINT chk_employees_salary CHECK (base_salary >= 0)');
        DB::statement('ALTER TABLE employees ADD CONSTRAINT chk_employees_dates CHECK (left_on IS NULL OR left_on >= joined_on)');

        Schema::create('employee_attendance', function (Blueprint $t): void {
            $t->engine = 'InnoDB'; $t->id(); $t->unsignedBigInteger('employee_id'); $t->date('attendance_date'); $t->string('status', 12); $t->time('check_in')->nullable(); $t->time('check_out')->nullable(); $t->decimal('overtime_hours', 8, 2)->default(0); $t->string('notes', 500)->nullable(); $t->unsignedBigInteger('recorded_by'); $t->dateTime('created_at', 6)->useCurrent(); $t->dateTime('updated_at', 6)->useCurrent()->useCurrentOnUpdate(); $t->unique(['employee_id','attendance_date']); $t->foreign('employee_id')->references('id')->on('employees')->restrictOnDelete()->restrictOnUpdate(); $t->foreign('recorded_by')->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
        DB::statement("ALTER TABLE employee_attendance ADD CONSTRAINT chk_employee_attendance_status CHECK (status IN ('present','absent','leave','holiday','half_day'))");
        DB::statement('ALTER TABLE employee_attendance ADD CONSTRAINT chk_employee_attendance_overtime CHECK (overtime_hours >= 0)');

        Schema::create('employee_leave_requests', function (Blueprint $t): void {
            $t->engine = 'InnoDB'; $t->id(); $t->unsignedBigInteger('employee_id'); $t->string('leave_type', 30); $t->date('starts_on'); $t->date('ends_on'); $t->decimal('days', 7, 2); $t->string('reason', 1000); $t->string('status', 12)->default('pending'); $t->unsignedBigInteger('requested_by'); $t->unsignedBigInteger('reviewed_by')->nullable(); $t->dateTime('reviewed_at', 6)->nullable(); $t->dateTime('created_at', 6)->useCurrent(); $t->dateTime('updated_at', 6)->useCurrent()->useCurrentOnUpdate(); $t->index(['employee_id','status','starts_on']); $t->foreign('employee_id')->references('id')->on('employees')->restrictOnDelete()->restrictOnUpdate(); $t->foreign('requested_by')->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate(); $t->foreign('reviewed_by')->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
        DB::statement("ALTER TABLE employee_leave_requests ADD CONSTRAINT chk_employee_leave_type CHECK (leave_type IN ('annual','sick','casual','unpaid','other'))");
        DB::statement("ALTER TABLE employee_leave_requests ADD CONSTRAINT chk_employee_leave_status CHECK (status IN ('pending','approved','rejected','cancelled'))");
        DB::statement('ALTER TABLE employee_leave_requests ADD CONSTRAINT chk_employee_leave_dates CHECK (ends_on >= starts_on AND days > 0)');
        DB::statement("ALTER TABLE employee_leave_requests ADD CONSTRAINT chk_employee_leave_review CHECK ((status IN ('pending','cancelled') AND reviewed_by IS NULL AND reviewed_at IS NULL) OR (status IN ('approved','rejected') AND reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL))");

        Schema::create('payroll_runs', function (Blueprint $t): void {
            $t->engine = 'InnoDB'; $t->id(); $t->string('run_no', 40)->unique(); $t->date('period_start'); $t->date('period_end'); $t->date('payment_date'); $t->string('status', 12)->default('draft'); $t->decimal('gross_total', 20, 4)->default(0); $t->decimal('deduction_total', 20, 4)->default(0); $t->decimal('net_total', 20, 4)->default(0); $t->unsignedBigInteger('confirmed_by')->nullable(); $t->dateTime('confirmed_at', 6)->nullable(); $t->string('notes', 1000)->nullable(); $t->dateTime('created_at', 6)->useCurrent(); $t->dateTime('updated_at', 6)->useCurrent()->useCurrentOnUpdate(); $t->index(['status','period_end']); $t->foreign('confirmed_by')->references('id')->on('users')->restrictOnDelete()->restrictOnUpdate();
        });
        DB::statement("ALTER TABLE payroll_runs ADD CONSTRAINT chk_payroll_run_status CHECK (status IN ('draft','confirmed','paid','reversed'))");
        DB::statement('ALTER TABLE payroll_runs ADD CONSTRAINT chk_payroll_run_dates CHECK (period_end >= period_start AND payment_date >= period_start)');
        DB::statement('ALTER TABLE payroll_runs ADD CONSTRAINT chk_payroll_run_totals CHECK (gross_total >= 0 AND deduction_total >= 0 AND net_total >= 0 AND gross_total - deduction_total = net_total)');
        DB::statement("ALTER TABLE payroll_runs ADD CONSTRAINT chk_payroll_run_confirm CHECK ((status = 'draft' AND confirmed_by IS NULL AND confirmed_at IS NULL) OR (status <> 'draft' AND confirmed_by IS NOT NULL AND confirmed_at IS NOT NULL))");

        Schema::create('payroll_run_lines', function (Blueprint $t): void {
            $t->engine = 'InnoDB'; $t->id(); $t->unsignedBigInteger('payroll_run_id'); $t->unsignedBigInteger('employee_id'); $t->decimal('basic_amount', 20, 4); $t->decimal('allowance_amount', 20, 4)->default(0); $t->decimal('overtime_amount', 20, 4)->default(0); $t->decimal('deduction_amount', 20, 4)->default(0); $t->decimal('gross_amount', 20, 4); $t->decimal('net_amount', 20, 4); $t->string('notes', 500)->nullable(); $t->unique(['payroll_run_id','employee_id']); $t->foreign('payroll_run_id')->references('id')->on('payroll_runs')->restrictOnDelete()->restrictOnUpdate(); $t->foreign('employee_id')->references('id')->on('employees')->restrictOnDelete()->restrictOnUpdate();
        });
        DB::statement('ALTER TABLE payroll_run_lines ADD CONSTRAINT chk_payroll_line_amounts CHECK (basic_amount >= 0 AND allowance_amount >= 0 AND overtime_amount >= 0 AND deduction_amount >= 0 AND gross_amount = basic_amount + allowance_amount + overtime_amount AND net_amount = gross_amount - deduction_amount AND net_amount >= 0)');

        Schema::create('payroll_run_documents', function (Blueprint $t): void {
            $t->engine = 'InnoDB'; $t->unsignedBigInteger('payroll_run_id')->primary(); $t->unsignedBigInteger('document_id')->unique(); $t->foreign('payroll_run_id')->references('id')->on('payroll_runs')->restrictOnDelete()->restrictOnUpdate(); $t->foreign('document_id')->references('id')->on('documents')->restrictOnDelete()->restrictOnUpdate();
        });

        DB::table('permissions')->insertOrIgnore([
            ['code'=>'hr-payroll.view','module_code'=>'hr-payroll','description'=>'View employee records, attendance, leave and payroll.','created_at'=>now(),'updated_at'=>now()],
            ['code'=>'hr-payroll.manage','module_code'=>'hr-payroll','description'=>'Create and update employee records, attendance and leave.','created_at'=>now(),'updated_at'=>now()],
            ['code'=>'hr-payroll.approve','module_code'=>'hr-payroll','description'=>'Review leave and confirm payroll runs.','created_at'=>now(),'updated_at'=>now()],
            ['code'=>'reporting.view','module_code'=>'reporting','description'=>'View read-only cross-module business reports.','created_at'=>now(),'updated_at'=>now()],
        ]);
    }

    public function down(): void
    {
        throw new LogicException('HR/payroll records and payroll source links are retained. Use an approved, backed-up forward migration.');
    }
};
