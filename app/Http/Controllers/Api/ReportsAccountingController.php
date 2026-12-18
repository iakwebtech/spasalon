<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\EmployeeCommission;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\Refund;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Facades\Excel;

class ReportsAccountingController extends Controller
{
    public function accountingSummary(Request $request): JsonResponse
    {
        $branchIds = $this->resolveBranchIds($request);
        $from = $request->input('date_from') ? Carbon::parse($request->input('date_from'))->startOfDay() : now()->startOfMonth();
        $to = $request->input('date_to') ? Carbon::parse($request->input('date_to'))->endOfDay() : now()->endOfDay();

        $salesTotal = (float) Invoice::whereIn('branch_id', $branchIds)
            ->whereBetween('invoice_date', [$from, $to])
            ->whereNotIn('status', ['cancelled', 'refunded'])
            ->sum('total_amount');

        $taxTotal = (float) Invoice::whereIn('branch_id', $branchIds)
            ->whereBetween('invoice_date', [$from, $to])
            ->whereNotIn('status', ['cancelled', 'refunded'])
            ->sum('tax_amount');

        $expensesTotal = (float) Expense::whereIn('branch_id', $branchIds)
            ->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])
            ->where('status', 'approved')
            ->sum('amount');

        $commissionsTotal = (float) EmployeeCommission::whereIn('branch_id', $branchIds)
            ->whereBetween('created_at', [$from, $to])
            ->sum('commission_amount');

        $refundsTotal = (float) Refund::whereIn('branch_id', $branchIds)
            ->whereBetween('refund_date', [$from, $to])
            ->sum('amount');

        $outstandingReceivables = (float) Invoice::whereIn('branch_id', $branchIds)
            ->whereIn('status', ['unpaid', 'partial'])
            ->sum('due_amount');

        $cashTransactions = (float) Payment::whereIn('branch_id', $branchIds)
            ->whereBetween('payment_date', [$from, $to])
            ->where('payment_method', 'cash')
            ->sum('amount');

        $bankTransactions = (float) Payment::whereIn('branch_id', $branchIds)
            ->whereBetween('payment_date', [$from, $to])
            ->whereIn('payment_method', ['card', 'bank_transfer', 'online'])
            ->sum('amount');

        $netProfit = round($salesTotal - $expensesTotal - $commissionsTotal - $refundsTotal, 2);

        $branchFinancials = Branch::whereIn('id', $branchIds)->get()->map(function ($b) use ($from, $to) {
            $rev = (float) Invoice::where('branch_id', $b->id)
                ->whereBetween('invoice_date', [$from, $to])
                ->whereNotIn('status', ['cancelled', 'refunded'])
                ->sum('total_amount');
            $exp = (float) Expense::where('branch_id', $b->id)
                ->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])
                ->where('status', 'approved')
                ->sum('amount');

            return [
                'branch_id' => $b->id,
                'branch_name' => $b->name,
                'revenue' => $rev,
                'expenses' => $exp,
                'profit' => round($rev - $exp, 2),
            ];
        });

        return response()->json([
            'period' => ['from' => $from->toDateString(), 'to' => $to->toDateString()],
            'profit_and_loss' => [
                'gross_sales' => $salesTotal,
                'tax_collected' => $taxTotal,
                'expenses' => $expensesTotal,
                'commissions' => $commissionsTotal,
                'refunds' => $refundsTotal,
                'net_profit' => $netProfit,
            ],
            'cash_flow' => [
                'cash_in' => $cashTransactions,
                'bank_in' => $bankTransactions,
                'outstanding_receivables' => $outstandingReceivables,
            ],
            'branch_financials' => $branchFinancials,
        ]);
    }

    public function report(Request $request, string $type): JsonResponse
    {
        $branchIds = $this->resolveBranchIds($request);
        $from = $request->input('date_from') ? Carbon::parse($request->input('date_from'))->startOfDay() : now()->startOfMonth();
        $to = $request->input('date_to') ? Carbon::parse($request->input('date_to'))->endOfDay() : now()->endOfDay();

        $rows = match ($type) {
            'sales' => Invoice::with(['customer:id,name', 'branch:id,name'])
                ->whereIn('branch_id', $branchIds)
                ->whereBetween('invoice_date', [$from, $to])
                ->orderByDesc('invoice_date')
                ->get(['id', 'branch_id', 'customer_id', 'invoice_number', 'invoice_date', 'subtotal', 'discount_amount', 'tax_amount', 'total_amount', 'paid_amount', 'status']),

            'services' => InvoiceItem::select('name', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(total_price) as revenue'))
                ->where('item_type', 'service')
                ->whereHas('invoice', fn ($q) => $q->whereIn('branch_id', $branchIds)->whereBetween('invoice_date', [$from, $to])->whereNotIn('status', ['cancelled', 'refunded']))
                ->groupBy('name')->orderByDesc('revenue')->get(),

            'products' => InvoiceItem::select('name', DB::raw('SUM(quantity) as qty'), DB::raw('SUM(total_price) as revenue'))
                ->where('item_type', 'product')
                ->whereHas('invoice', fn ($q) => $q->whereIn('branch_id', $branchIds)->whereBetween('invoice_date', [$from, $to])->whereNotIn('status', ['cancelled', 'refunded']))
                ->groupBy('name')->orderByDesc('revenue')->get(),

            'employees' => EmployeeCommission::select('employee_id', DB::raw('COUNT(*) as transactions'), DB::raw('SUM(commission_amount) as total_commission'))
                ->with('employee.user:id,name')
                ->whereIn('branch_id', $branchIds)
                ->whereBetween('created_at', [$from, $to])
                ->groupBy('employee_id')->get(),

            'appointments' => Appointment::with(['customer:id,name', 'branch:id,name'])
                ->whereIn('branch_id', $branchIds)
                ->whereBetween('appointment_date', [$from->toDateString(), $to->toDateString()])
                ->orderByDesc('appointment_date')->get(),

            'expenses' => Expense::with(['category:id,name', 'branch:id,name'])
                ->whereIn('branch_id', $branchIds)
                ->whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])
                ->orderByDesc('expense_date')->get(),

            'payments' => Payment::with(['invoice:id,invoice_number', 'customer:id,name'])
                ->whereIn('branch_id', $branchIds)
                ->whereBetween('payment_date', [$from, $to])
                ->orderByDesc('payment_date')->get(),

            default => collect([]),
        };

        return response()->json(['type' => $type, 'data' => $rows]);
    }

    public function exportReport(Request $request, string $type, string $format)
    {
        $json = $this->report($request, $type)->getData(true);
        $data = $json['data'] ?? [];

        if ($format === 'excel') {
            $headings = ! empty($data) ? array_keys($data[0]) : ['No Data'];
            $rows = array_map(fn ($r) => array_map(fn ($v) => is_array($v) ? json_encode($v) : $v, $r), $data);

            return Excel::download(new class($rows, $headings) implements FromArray, WithHeadings {
                public function __construct(private array $rows, private array $headings) {}
                public function array(): array { return $this->rows; }
                public function headings(): array { return $this->headings; }
            }, "report-{$type}-".now()->format('Y-m-d').'.xlsx');
        }

        $pdf = Pdf::loadView('pdf.generic-report', ['title' => ucfirst($type).' Report', 'rows' => $data]);

        return $pdf->download("report-{$type}-".now()->format('Y-m-d').'.pdf');
    }

    protected function resolveBranchIds(Request $request): array
    {
        $user = $request->user();
        $accessible = $user->accessibleBranchIds();
        if ($request->filled('branch_id')) {
            $id = (int) $request->branch_id;

            return in_array($id, $accessible, true) ? [$id] : [];
        }

        return $accessible;
    }
}
