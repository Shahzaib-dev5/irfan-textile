<?php

namespace App\Modules\Reporting\Http\Controllers;
use App\Http\Controllers\Controller;
use App\Modules\Warehouses\Services\WarehouseAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
class ReportingController extends Controller
{
    public function index(): View
    {
        $from = request('from', now()->startOfMonth()->toDateString());
        $to = request('to', now()->toDateString());
        abort_if($from > $to, 422, 'Start date must be before end date.');
        return view('module.reporting::index', [
            'from' => $from, 'to' => $to,
            'sales' => DB::table('sales_invoices as si')->join('documents as d', 'd.id', '=', 'si.document_id')->where('d.status', 'posted')->whereBetween('d.document_date', [$from, $to])->sum('si.gross_amount'),
            'purchases' => DB::table('purchase_invoices as pi')->join('documents as d', 'd.id', '=', 'pi.document_id')->where('d.status', 'posted')->whereBetween('d.document_date', [$from, $to])->sum('pi.gross_amount'),
            'payroll' => auth()->user()->hasPermissionTo('hr-payroll.payroll.view') ? DB::table('payroll_runs')->whereIn('status', ['confirmed','paid'])->whereBetween('period_end', [$from, $to])->sum('net_total') : null,
            'stock' => DB::table('stock_movements as m')->join('documents as d', 'd.id', '=', 'm.document_id')->join('stock_positions as p', 'p.id', '=', 'm.stock_position_id')->join('warehouse_locations as wl', 'wl.id', '=', 'p.warehouse_location_id')->tap(fn ($query) => WarehouseAccess::restrict($query, 'wl.warehouse_id'))->join('stock_lots as l', 'l.id', '=', 'p.stock_lot_id')->join('items as i', 'i.id', '=', 'l.item_id')->join('units as u', 'u.id', '=', 'i.base_unit_id')->where('d.status', 'posted')->where('i.is_stocked', true)->groupBy('i.id','i.sku','i.name','u.code')->orderBy('i.sku')->selectRaw('i.sku as item_code, i.name as item_name, u.code as unit_code, SUM(m.quantity_delta) as quantity')->paginate(30)->withQueryString(),
        ]);
    }
}
