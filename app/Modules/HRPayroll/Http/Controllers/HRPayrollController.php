<?php

namespace App\Modules\HRPayroll\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Accounting\Services\FinanceService;
use App\Modules\Core\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HRPayrollController extends Controller
{
    public function index(): View
    {
        return view('module.hr-payroll::index', [
            'employees' => DB::table('employees')->orderBy('full_name')->paginate(25),
            'activeCount' => DB::table('employees')->where('employment_status', 'active')->count(),
            'pendingLeave' => DB::table('employee_leave_requests')->where('status', 'pending')->count(),
            'recentRuns' => auth()->user()->hasPermissionTo('hr-payroll.payroll.view')
                ? DB::table('payroll_runs')->orderByDesc('period_end')->limit(8)->get()
                : null,
        ]);
    }

    public function employeeForm(?int $employee = null): View
    {
        return view('module.hr-payroll::employee', ['employee' => $employee ? DB::table('employees')->where('id',$employee)->first() ?? abort(404) : null]);
    }

    public function employeeSave(Request $request, AuditLogger $audit, ?int $employee = null): RedirectResponse
    {
        abort_unless($request->user()->hasPermissionTo('hr-payroll.manage'), 403);
        $canManagePay = $request->user()->hasPermissionTo('hr-payroll.payroll.view')
            && $request->user()->hasPermissionTo('hr-payroll.payroll.manage');
        $data = $request->validate([
            'employee_no' => ['required','string','max:30',Rule::unique('employees','employee_no')->ignore($employee)], 'full_name' => 'required|string|max:180', 'cnic' => ['nullable','string','max:25',Rule::unique('employees','cnic')->ignore($employee)],
            'phone' => 'nullable|string|max:40', 'email' => 'nullable|email|max:254', 'department' => 'nullable|string|max:100', 'designation' => 'nullable|string|max:100',
            'joined_on' => 'required|date', 'left_on' => 'nullable|date|after_or_equal:joined_on', 'employment_status' => 'required|in:active,inactive,left',
            'pay_frequency' => $canManagePay ? 'required|in:monthly,weekly,daily' : 'missing',
            'base_salary' => $canManagePay ? 'required|decimal:0,4|min:0|max:9999999999999999.9999' : 'missing', 'notes' => 'nullable|string|max:5000',
        ]);
        $id = DB::transaction(function () use ($employee, $data, $audit, $request): int {
            $before = $employee ? (array) (DB::table('employees')->where('id', $employee)->lockForUpdate()->first() ?? abort(404)) : null;
            $now = now();
            if ($employee) DB::table('employees')->where('id', $employee)->update($data + ['updated_at' => $now]);
            else $employee = DB::table('employees')->insertGetId($data + ['created_at' => $now, 'updated_at' => $now]);
            $after = (array) DB::table('employees')->find($employee);
            $audit->record('employees', $employee, $before ? 'updated' : 'created', $before, $after, $request->user()->id);
            return $employee;
        });
        return to_route('hr-payroll.index')->with('status', 'Employee record saved.');
    }

    public function attendance(Request $request): View
    {
        return view('module.hr-payroll::attendance', ['employees' => DB::table('employees')->where('employment_status','active')->orderBy('full_name')->get(), 'rows' => DB::table('employee_attendance as a')->join('employees as e','e.id','=','a.employee_id')->whereDate('a.attendance_date',$request->query('date',today()->toDateString()))->orderBy('e.full_name')->get(), 'date' => $request->query('date',today()->toDateString())]);
    }

    public function attendanceSave(Request $request, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->hasPermissionTo('hr-payroll.manage'), 403);
        $d=$request->validate(['attendance_date'=>'required|date','employee_id'=>'required|exists:employees,id','status'=>'required|in:present,absent,leave,holiday,half_day','check_in'=>'nullable|date_format:H:i','check_out'=>'nullable|date_format:H:i','overtime_hours'=>'required|numeric|min:0|max:99999','notes'=>'nullable|string|max:500']);
        DB::transaction(function () use($d,$request,$audit): void { $old=DB::table('employee_attendance')->where('employee_id',$d['employee_id'])->where('attendance_date',$d['attendance_date'])->lockForUpdate()->first(); $before=$old?(array)$old:null; $values=$d+['recorded_by'=>$request->user()->id,'updated_at'=>now()]; unset($values['employee_id'],$values['attendance_date']); if($old) DB::table('employee_attendance')->where('id',$old->id)->update($values); else DB::table('employee_attendance')->insert($d+['recorded_by'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]); $row=DB::table('employee_attendance')->where('employee_id',$d['employee_id'])->where('attendance_date',$d['attendance_date'])->first(); $audit->record('employee_attendance',$row->id,$old?'updated':'recorded',$before,(array)$row,$request->user()->id); });
        return back()->with('status','Attendance saved.');
    }

    public function leave(): View
    {
        return view('module.hr-payroll::leave',['employees'=>DB::table('employees')->where('employment_status','active')->orderBy('full_name')->get(),'leaves'=>DB::table('employee_leave_requests as l')->join('employees as e','e.id','=','l.employee_id')->select('l.*','e.full_name','e.employee_no')->orderByDesc('l.starts_on')->paginate(30)]);
    }

    public function leaveSave(Request $request, AuditLogger $audit): RedirectResponse
    {
        abort_unless($request->user()->hasPermissionTo('hr-payroll.manage'),403);
        $d=$request->validate(['employee_id'=>'required|exists:employees,id','leave_type'=>'required|in:annual,sick,casual,unpaid,other','starts_on'=>'required|date','ends_on'=>'required|date|after_or_equal:starts_on','days'=>'required|numeric|gt:0|max:366','reason'=>'required|string|max:1000']);
        DB::transaction(function() use($d,$request,$audit):void{$overlap=DB::table('employee_leave_requests')->where('employee_id',$d['employee_id'])->whereIn('status',['pending','approved'])->where('starts_on','<=',$d['ends_on'])->where('ends_on','>=',$d['starts_on'])->exists();abort_if($overlap,422,'This employee already has a pending or approved leave request covering these dates.');$id=DB::table('employee_leave_requests')->insertGetId($d+['status'=>'pending','requested_by'=>$request->user()->id,'created_at'=>now(),'updated_at'=>now()]);$audit->record('employee_leave_requests',$id,'requested',null,(array)DB::table('employee_leave_requests')->find($id),$request->user()->id);});
        return back()->with('status','Leave request recorded for review.');
    }

    public function leaveReview(Request $request,int $leave,AuditLogger $audit):RedirectResponse
    {
        abort_unless($request->user()->hasPermissionTo('hr-payroll.approve'),403);
        $d=$request->validate(['decision'=>'required|in:approved,rejected']);
        DB::transaction(function()use($leave,$d,$request,$audit):void{$row=DB::table('employee_leave_requests')->where('id',$leave)->lockForUpdate()->first() ?? abort(404);abort_unless($row->status==='pending',409);DB::table('employee_leave_requests')->where('id',$leave)->update(['status'=>$d['decision'],'reviewed_by'=>$request->user()->id,'reviewed_at'=>now(),'updated_at'=>now()]);$audit->record('employee_leave_requests',$leave,$d['decision'],(array)$row,(array)DB::table('employee_leave_requests')->find($leave),$request->user()->id);});
        return back()->with('status','Leave request reviewed.');
    }

    public function payroll():View
    {
        return view('module.hr-payroll::payroll',['employees'=>DB::table('employees')->where('employment_status','active')->orderBy('full_name')->get(),'runs'=>DB::table('payroll_runs')->orderByDesc('period_end')->paginate(20)->through(function($run){$run->lines=DB::table('payroll_run_lines as l')->join('employees as e','e.id','=','l.employee_id')->where('l.payroll_run_id',$run->id)->orderBy('e.full_name')->get();return $run;}),'expenses'=>DB::table('ledger_accounts')->where('is_active',true)->where('is_postable',true)->where('account_type','expense')->where('control_type','none')->orderBy('code')->get(),'banks'=>DB::table('bank_accounts as b')->join('ledger_accounts as a','a.id','=','b.ledger_account_id')->where('b.is_active',true)->select('b.id','b.name','b.account_kind','a.code')->orderBy('b.name')->get(),'liabilities'=>DB::table('ledger_accounts')->where('is_active',true)->where('is_postable',true)->where('account_type','liability')->where('control_type','none')->orderBy('code')->get()]);
    }

    public function payrollCreate(Request $request,AuditLogger $audit):RedirectResponse
    {
        abort_unless($request->user()->hasPermissionTo('hr-payroll.payroll.manage'),403);
        $request->merge(['lines' => array_values(array_filter((array)$request->input('lines', []), fn ($line) => isset($line['employee_id']) && $line['employee_id'] !== ''))]);
        $d=$request->validate(['period_start'=>'required|date','period_end'=>'required|date|after_or_equal:period_start','payment_date'=>'required|date|after_or_equal:period_end','notes'=>'nullable|string|max:1000','lines'=>'required|array|min:1','lines.*.employee_id'=>'required|distinct|exists:employees,id','lines.*.basic_amount'=>'required|numeric|min:0|max:9999999999999999.9999','lines.*.allowance_amount'=>'required|numeric|min:0|max:9999999999999999.9999','lines.*.overtime_amount'=>'required|numeric|min:0|max:9999999999999999.9999','lines.*.deduction_amount'=>'required|numeric|min:0|max:9999999999999999.9999']);
        DB::transaction(function()use($d,$request,$audit):void{$run=DB::table('payroll_runs')->insertGetId(['run_no'=>'PR-'.now()->format('Ymd-His').'-'.Str::upper(Str::random(4)),'period_start'=>$d['period_start'],'period_end'=>$d['period_end'],'payment_date'=>$d['payment_date'],'status'=>'draft','notes'=>$d['notes']??null,'created_at'=>now(),'updated_at'=>now()]);$gross='0.0000';$ded='0.0000';foreach($d['lines'] as $line){$active=DB::table('employees')->where('id',$line['employee_id'])->where('employment_status','active')->exists();abort_unless($active,422,'Only active employees can be included in a payroll run.');$overlap=DB::table('payroll_run_lines as pl')->join('payroll_runs as pr','pr.id','=','pl.payroll_run_id')->where('pl.employee_id',$line['employee_id'])->whereIn('pr.status',['draft','confirmed','paid'])->where('pr.period_start','<=',$d['period_end'])->where('pr.period_end','>=',$d['period_start'])->exists();abort_if($overlap,422,'An employee already has a payroll run overlapping this period.');$basic=bcadd((string)$line['basic_amount'],'0',4);$allow=bcadd((string)$line['allowance_amount'],'0',4);$overtime=bcadd((string)$line['overtime_amount'],'0',4);$cut=bcadd((string)$line['deduction_amount'],'0',4);$g=bcadd(bcadd($basic,$allow,4),$overtime,4);$n=bcsub($g,$cut,4);abort_if(bccomp($n,'0',4)<0,422,'Payroll deduction cannot exceed gross pay.');DB::table('payroll_run_lines')->insert(['payroll_run_id'=>$run,'employee_id'=>$line['employee_id'],'basic_amount'=>$basic,'allowance_amount'=>$allow,'overtime_amount'=>$overtime,'deduction_amount'=>$cut,'gross_amount'=>$g,'net_amount'=>$n]);$gross=bcadd($gross,$g,4);$ded=bcadd($ded,$cut,4);}DB::table('payroll_runs')->where('id',$run)->update(['gross_total'=>$gross,'deduction_total'=>$ded,'net_total'=>bcsub($gross,$ded,4)]);$audit->record('payroll_runs',$run,'draft_created',null,(array)DB::table('payroll_runs')->find($run),$request->user()->id);});
        return back()->with('status','Payroll draft prepared. Review the run before payment.');
    }

    public function payrollPay(Request $request,int $run,FinanceService $finance,AuditLogger $audit):RedirectResponse
    {
        abort_unless($request->user()->hasPermissionTo('hr-payroll.payroll.approve') && $request->user()->hasPermissionTo('accounting.finance.post'),403);
        $d=$request->validate(['expense_account_id'=>'required|exists:ledger_accounts,id','bank_account_id'=>'required|exists:bank_accounts,id','reference'=>'required|string|max:100','deduction_account_id'=>'nullable|exists:ledger_accounts,id']);
        DB::transaction(function()use($request,$run,$d,$finance,$audit):void{$r=DB::table('payroll_runs')->where('id',$run)->lockForUpdate()->first() ?? abort(404);abort_unless($r->status==='draft',409);$bank=DB::table('bank_accounts')->where('id',$d['bank_account_id'])->where('is_active',true)->first() ?? abort(404);$expense=DB::table('ledger_accounts')->where('id',$d['expense_account_id'])->where('account_type','expense')->where('control_type','none')->where('is_active',true)->where('is_postable',true)->first() ?? abort(404);$amount=(string)$r->net_total;abort_if(bccomp($amount,'0',4)<=0,422,'Payroll net must be greater than zero.');$lines=[['ledger_account_id'=>$expense->id,'debit'=>(string)$r->gross_total,'credit'=>'0'],['ledger_account_id'=>$bank->ledger_account_id,'debit'=>'0','credit'=>$amount]];if(bccomp((string)$r->deduction_total,'0',4)>0){$liability=DB::table('ledger_accounts')->where('id',$d['deduction_account_id']??0)->where('account_type','liability')->where('control_type','none')->where('is_active',true)->where('is_postable',true)->first() ?? abort(422,'Select a valid payroll deduction liability account.');$lines[]=['ledger_account_id'=>$liability->id,'debit'=>'0','credit'=>(string)$r->deduction_total];}$doc=$finance->confirm($request->user()->id,['kind'=>'cash_journal','document_date'=>$r->payment_date,'idempotency_key'=>(string)Str::uuid(),'description'=>'Payroll '.$r->run_no,'reference'=>$d['reference'],'lines'=>$lines]);DB::table('payroll_run_documents')->insert(['payroll_run_id'=>$r->id,'document_id'=>$doc->id]);DB::table('payroll_runs')->where('id',$r->id)->update(['status'=>'paid','confirmed_by'=>$request->user()->id,'confirmed_at'=>now(),'updated_at'=>now()]);$audit->record('payroll_runs',$r->id,'paid',(array)$r,(array)DB::table('payroll_runs')->find($r->id),$request->user()->id,$doc->id);});
        return back()->with('status','Payroll paid through a linked, balanced Finance cash/bank journal.');
    }
    public function payrollReverse(Request $request,int $run,FinanceService $finance,AuditLogger $audit):RedirectResponse
    {
        abort_unless($request->user()->hasPermissionTo('hr-payroll.payroll.approve') && $request->user()->hasPermissionTo('accounting.finance.reverse'),403);
        $d=$request->validate(['reason'=>'required|string|min:5|max:500']);
        DB::transaction(function()use($request,$run,$d,$finance,$audit):void{$r=DB::table('payroll_runs')->where('id',$run)->lockForUpdate()->first() ?? abort(404);abort_unless($r->status==='paid',409);$source=DB::table('payroll_run_documents')->where('payroll_run_id',$run)->value('document_id');abort_unless($source,409);$doc=$finance->confirm($request->user()->id,['kind'=>'reversal','document_date'=>today()->toDateString(),'idempotency_key'=>(string)Str::uuid(),'description'=>'Reverse payroll '.$r->run_no,'reference'=>$d['reason'],'source_document_id'=>$source]);DB::table('payroll_runs')->where('id',$run)->update(['status'=>'reversed','updated_at'=>now()]);$audit->record('payroll_runs',$run,'reversed',(array)$r,(array)DB::table('payroll_runs')->find($run),$request->user()->id,$doc->id);});
        return back()->with('status','Payroll cash/bank journal reversed and linked to the run.');
    }

}
