<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $branchIds = $this->resolveBranchIds($request, $user);

        $dateFrom = $request->input('date_from') ? Carbon::parse($request->input('date_from'))->startOfDay() : now()->startOfDay();
        $dateTo = $request->input('date_to') ? Carbon::parse($request->input('date_to'))->endOfDay() : now()->endOfDay();

        $todaySales = (float) Invoice::whereIn('branch_id', $branchIds)
            ->whereBetween('invoice_date', [$dateFrom, $dateTo])
            ->whereNotIn('status', ['cancelled', 'refunded'])
            ->sum('total_amount');

        $appointmentsQuery = Appointment::whereIn('branch_id', $branchIds)
            ->whereBetween('appointment_date', [$dateFrom->toDateString(), $dateTo->toDateString()]);

        $totalAppointments = (clone $appointmentsQuery)->count();
        $completedAppointments = (clone $appointmentsQuery)->where('status', 'completed')->count();
        $pendingAppointments = (clone $appointmentsQuery)->whereIn('status', ['pending', 'confirmed', 'checked_in', 'in_progress'])->count();
        $cancelledAppointments = (clone $appointmentsQuery)->where('status', 'cancelled')->count();
        $walkInCustomers = (clone $appointmentsQuery)->where('booking_type', 'walk_in')->count();

        $totalCustomers = Customer::where(function ($q) use ($branchIds) {
            $q->whereIn('branch_id', $branchIds)->orWhereNull('branch_id');
        })->count();

        $newCustomers = Customer::where(function ($q) use ($branchIds) {
            $q->whereIn('branch_id', $branchIds)->orWhereNull('branch_id');
        })->whereBetween('created_at', [$dateFrom, $dateTo])->count();

        $activeStaff = Employee::whereIn('branch_id', $branchIds)->where('is_active', true)->count();
        $availableStaff = Employee::whereIn('branch_id', $branchIds)->where('is_active', true)->where('is_available', true)->count();

        $totalExpenses = (float) Expense::whereIn('branch_id', $branchIds)
            ->whereBetween('expense_date', [$dateFrom->toDateString(), $dateTo->toDateString()])
            ->where('status', 'approved')
            ->sum('amount');

        $netRevenue = round($todaySales - $totalExpenses, 2);

        $outstandingBalances = (float) Invoice::whereIn('branch_id', $branchIds)
            ->whereIn('status', ['unpaid', 'partial'])
            ->sum('due_amount');

        $popularServices = InvoiceItem::select('name', DB::raw('SUM(quantity) as total_qty'), DB::raw('SUM(total_price) as total_revenue'))
            ->where('item_type', 'service')
            ->whereHas('invoice', fn ($q) => $q->whereIn('branch_id', $branchIds)->whereBetween('invoice_date', [$dateFrom, $dateTo])->whereNotIn('status', ['cancelled', 'refunded']))
            ->groupBy('name')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        $topEmployees = InvoiceItem::select('employee_id', DB::raw('SUM(total_price) as total_sales'), DB::raw('COUNT(*) as services_count'))
            ->with('employee.user:id,name')
            ->whereNotNull('employee_id')
            ->whereHas('invoice', fn ($q) => $q->whereIn('branch_id', $branchIds)->whereBetween('invoice_date', [$dateFrom, $dateTo])->whereNotIn('status', ['cancelled', 'refunded']))
            ->groupBy('employee_id')
            ->orderByDesc('total_sales')
            ->limit(5)
            ->get();

        // Daily revenue for last 14 days
        $dailyRevenue = Invoice::select(DB::raw('DATE(invoice_date) as date'), DB::raw('SUM(total_amount) as total'))
            ->whereIn('branch_id', $branchIds)
            ->where('invoice_date', '>=', now()->subDays(13)->startOfDay())
            ->whereNotIn('status', ['cancelled', 'refunded'])
            ->groupBy(DB::raw('DATE(invoice_date)'))
            ->orderBy('date')
            ->get();

        // Monthly revenue for last 6 months
        $monthlyRevenue = Invoice::select(DB::raw("DATE_FORMAT(invoice_date, '%Y-%m') as month"), DB::raw('SUM(total_amount) as total'))
            ->whereIn('branch_id', $branchIds)
            ->where('invoice_date', '>=', now()->subMonths(5)->startOfMonth())
            ->whereNotIn('status', ['cancelled', 'refunded'])
            ->groupBy(DB::raw("DATE_FORMAT(invoice_date, '%Y-%m')"))
            ->orderBy('month')
            ->get();

        $appointmentStatuses = (clone $appointmentsQuery)
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status');

        $paymentBreakdown = Payment::select('payment_method', DB::raw('SUM(amount) as total'))
            ->whereIn('branch_id', $branchIds)
            ->whereBetween('payment_date', [$dateFrom, $dateTo])
            ->groupBy('payment_method')
            ->get();

        return response()->json([
            'kpis' => [
                'today_sales' => $todaySales,
                'today_appointments' => $totalAppointments,
                'completed_appointments' => $completedAppointments,
                'pending_appointments' => $pendingAppointments,
                'cancelled_appointments' => $cancelledAppointments,
                'walk_in_customers' => $walkInCustomers,
                'total_customers' => $totalCustomers,
                'new_customers' => $newCustomers,
                'active_staff' => $activeStaff,
                'available_staff' => $availableStaff,
                'total_expenses' => $totalExpenses,
                'net_revenue' => $netRevenue,
                'outstanding_balances' => $outstandingBalances,
            ],
            'popular_services' => $popularServices,
            'top_employees' => $topEmployees,
            'charts' => [
                'daily_revenue' => $dailyRevenue,
                'monthly_revenue' => $monthlyRevenue,
                'appointment_statuses' => $appointmentStatuses,
                'payment_breakdown' => $paymentBreakdown,
            ],
        ]);
    }

    protected function resolveBranchIds(Request $request, $user): array
    {
        $accessible = $user->accessibleBranchIds();
        $requested = $request->input('branch_id');

        if ($requested) {
            $id = (int) $requested;

            return in_array($id, $accessible, true) ? [$id] : [];
        }

        return $accessible;
    }
}
