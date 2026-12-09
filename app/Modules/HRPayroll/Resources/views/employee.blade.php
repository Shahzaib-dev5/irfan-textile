@extends('module.core::layouts.app')
@section('title', $employee ? 'Edit employee' : 'Add employee')
@section('breadcrumb','HR & Payroll / Employees')
@section('content')
<div class="mb-5"><h1 class="text-2xl font-semibold">{{ $employee ? 'Edit employee' : 'Add employee' }}</h1></div>
<form method="POST" action="{{ $employee ? route('hr-payroll.employees.update',$employee->id) : route('hr-payroll.employees.store') }}" class="grid gap-4 rounded-2xl border border-line bg-white p-5 sm:grid-cols-2">@csrf @if($employee)@method('PUT')@endif
@foreach(['employee_no'=>'Employee number','full_name'=>'Full name','cnic'=>'CNIC','phone'=>'Phone','email'=>'Email','department'=>'Department','designation'=>'Designation','joined_on'=>'Joining date','left_on'=>'Leaving date'] as $name=>$label)<label class="text-sm font-medium">{{ $label }}<input name="{{ $name }}" value="{{ old($name,$employee->$name??'') }}" class="mt-1 block w-full rounded-lg border-line" @if(in_array($name,['joined_on','left_on'])) type="date" @elseif($name==='email') type="email" @else type="text" @endif @if(in_array($name,['employee_no','full_name','joined_on'])) required @endif></label>@endforeach
<label class="text-sm">Status<select name="employment_status" class="mt-1 block w-full rounded-lg border-line">@foreach(['active','inactive','left'] as $v)<option @selected(old('employment_status',$employee->employment_status??'active')===$v)>{{ $v }}</option>@endforeach</select></label>@if(auth()->user()->hasPermissionTo('hr-payroll.payroll.view') && auth()->user()->hasPermissionTo('hr-payroll.payroll.manage'))
<label class="text-sm">Base salary (PKR)<input name="base_salary" type="number" required min="0" step="0.0001" value="{{ old('base_salary', $employee->base_salary ?? '0') }}" class="mt-1 block w-full rounded-lg border-line"></label>
<label class="text-sm">Pay frequency<select name="pay_frequency" class="mt-1 block w-full rounded-lg border-line">@foreach(['monthly','weekly','daily'] as $v)<option @selected(old('pay_frequency',$employee->pay_frequency??'monthly')===$v)>{{ $v }}</option>@endforeach</select></label>
@endif
<label class="text-sm sm:col-span-2">Notes<textarea name="notes" class="mt-1 block w-full rounded-lg border-line">{{ old('notes',$employee->notes??'') }}</textarea></label><div><button class="rounded-lg bg-brand px-4 py-2 text-white">Save employee</button></div></form>
@endsection
