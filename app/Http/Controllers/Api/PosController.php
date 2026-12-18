<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\CashDrawer;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\CustomerPackage;
use App\Models\Employee;
use App\Models\EmployeeCommission;
use App\Models\Invoice;
use App\Models\LoyaltyTransaction;
use App\Models\PackageSessionUsage;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Service;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\WalletTransaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosController extends Controller
{
    public function invoices(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Invoice::with(['branch:id,name', 'customer:id,name,mobile', 'items', 'payments']);

        if (! $user->hasGlobalBranchAccess()) {
            $query->whereIn('branch_id', $user->accessibleBranchIds());
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('invoice_number', 'like', "%{$s}%")
                    ->orWhereHas('customer', fn ($cq) => $cq->where('name', 'like', "%{$s}%")->orWhere('mobile', 'like', "%{$s}%"));
            });
        }

        return response()->json($query->orderByDesc('id')->paginate(20));
    }

    public function showInvoice(Invoice $invoice): JsonResponse
    {
        return response()->json($invoice->load(['branch', 'customer', 'items.employee.user:id,name', 'payments', 'refunds', 'coupon']));
    }

    public function storeInvoice(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'appointment_id' => ['nullable', 'exists:appointments,id'],
            'discount_amount' => ['numeric', 'min:0'],
            'coupon_code' => ['nullable', 'string'],
            'service_charge' => ['numeric', 'min:0'],
            'tip_amount' => ['numeric', 'min:0'],
            'redeem_points' => ['integer', 'min:0'],
            'use_package_session' => ['boolean'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_type' => ['required', 'in:service,product,custom'],
            'items.*.item_id' => ['nullable', 'integer'],
            'items.*.name' => ['nullable', 'string', 'max:255'],
            'items.*.employee_id' => ['nullable', 'exists:employees,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
            'items.*.discount_amount' => ['nullable', 'numeric', 'min:0'],
            'payments' => ['nullable', 'array'],
            'payments.*.payment_method' => ['required_with:payments', 'in:cash,card,bank_transfer,online,wallet'],
            'payments.*.amount' => ['required_with:payments', 'numeric', 'min:0.01'],
            'payments.*.reference' => ['nullable', 'string'],
        ]);

        $invoice = DB::transaction(function () use ($data, $request) {
            $branchId = (int) $data['branch_id'];
            $customer = ! empty($data['customer_id']) ? Customer::lockForUpdate()->find($data['customer_id']) : null;
            $appointment = ! empty($data['appointment_id']) ? Appointment::find($data['appointment_id']) : null;

            $subtotal = 0;
            $taxTotal = 0;
            $preparedItems = [];

            foreach ($data['items'] as $row) {
                $qty = (float) $row['quantity'];
                $itemDiscount = (float) ($row['discount_amount'] ?? 0);
                $employeeId = ! empty($row['employee_id']) ? (int) $row['employee_id'] : null;

                if ($row['item_type'] === 'service') {
                    $service = Service::findOrFail($row['item_id']);
                    $unitPrice = $service->effectivePrice($branchId);
                    $taxRate = (float) $service->tax_rate;
                    $name = $service->name;
                    $itemId = $service->id;
                } elseif ($row['item_type'] === 'product') {
                    $product = Product::findOrFail($row['item_id']);
                    $branchPivot = $product->branches()->where('branch_id', $branchId)->first()?->pivot;
                    $unitPrice = $branchPivot && $branchPivot->custom_selling_price !== null
                        ? (float) $branchPivot->custom_selling_price
                        : (float) $product->selling_price;
                    $taxRate = (float) $product->tax_rate;
                    $name = $product->name;
                    $itemId = $product->id;

                    // Deduct inventory
                    $currentStock = $branchPivot ? (float) $branchPivot->stock_quantity : 0;
                    if ($currentStock < $qty) {
                        throw ValidationException::withMessages([
                            'items' => ["Insufficient stock for product: {$product->name} (available: {$currentStock})."],
                        ]);
                    }
                    $product->branches()->updateExistingPivot($branchId, [
                        'stock_quantity' => $currentStock - $qty,
                    ]);
                    StockMovement::create([
                        'branch_id' => $branchId,
                        'product_id' => $product->id,
                        'type' => 'sale',
                        'quantity' => -$qty,
                        'reference_type' => Invoice::class,
                        'notes' => 'POS Sale',
                        'created_by' => $request->user()->id,
                    ]);
                } else {
                    $unitPrice = (float) ($row['unit_price'] ?? 0);
                    $taxRate = (float) Setting::getValue('general', 'default_tax_rate', 5, $branchId);
                    $name = $row['name'] ?: 'Custom Item';
                    $itemId = null;
                }

                $lineBase = max(0, ($unitPrice * $qty) - $itemDiscount);
                $lineTax = round($lineBase * ($taxRate / 100), 2);
                $lineTotal = round($lineBase + $lineTax, 2);

                $subtotal += ($unitPrice * $qty);
                $taxTotal += $lineTax;

                $preparedItems[] = [
                    'item_type' => $row['item_type'],
                    'item_id' => $itemId,
                    'name' => $name,
                    'employee_id' => $employeeId,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'discount_amount' => $itemDiscount,
                    'tax_amount' => $lineTax,
                    'total_price' => $lineTotal,
                ];
            }

            // Membership discount if applicable
            $membershipDiscount = 0;
            if ($customer && $activeMembership = $customer->activeMembership()->with('membership')->first()) {
                $pct = (float) $activeMembership->membership->discount_percentage;
                if ($pct > 0) {
                    $membershipDiscount = round($subtotal * ($pct / 100), 2);
                }
            }

            // Coupon validation & calculation
            $coupon = null;
            $couponDiscount = 0;
            if (! empty($data['coupon_code'])) {
                $coupon = Coupon::where('code', strtoupper(trim($data['coupon_code'])))->lockForUpdate()->first();
                if (! $coupon || ! $coupon->isValidForAmount($subtotal, $branchId)) {
                    throw ValidationException::withMessages(['coupon_code' => ['Invalid or expired coupon code.']]);
                }
                $couponDiscount = $coupon->calculateDiscount($subtotal);
                $coupon->increment('used_count');
            }

            // Loyalty points redemption
            $pointsDiscount = 0;
            $redeemPoints = (int) ($data['redeem_points'] ?? 0);
            if ($redeemPoints > 0 && $customer) {
                if ($customer->loyalty_points < $redeemPoints) {
                    throw ValidationException::withMessages(['redeem_points' => ['Insufficient loyalty points.']]);
                }
                $pointValue = (float) Setting::getValue('loyalty', 'point_redeem_value', 0.05);
                $pointsDiscount = round($redeemPoints * $pointValue, 2);
                $customer->decrement('loyalty_points', $redeemPoints);
                LoyaltyTransaction::create([
                    'customer_id' => $customer->id,
                    'type' => 'redeemed',
                    'points' => -$redeemPoints,
                    'balance_after' => $customer->loyalty_points,
                    'description' => 'Redeemed at POS',
                    'created_by' => $request->user()->id,
                ]);
            }

            $manualDiscount = (float) ($data['discount_amount'] ?? 0);
            $totalDiscount = round($manualDiscount + $membershipDiscount + $pointsDiscount, 2);
            $serviceCharge = (float) ($data['service_charge'] ?? 0);
            $tipAmount = (float) ($data['tip_amount'] ?? 0);
            $advanceAdjusted = $appointment ? (float) $appointment->advance_paid : 0;

            $grandTotal = max(0, round($subtotal - $totalDiscount - $couponDiscount + $taxTotal + $serviceCharge + $tipAmount - $advanceAdjusted, 2));

            $prefix = Setting::getValue('invoice', 'prefix', 'INV-');
            $invoiceNumber = $prefix.now()->format('Ymd').'-'.strtoupper(substr(uniqid(), -5));

            $invoice = Invoice::create([
                'branch_id' => $branchId,
                'customer_id' => $customer?->id,
                'appointment_id' => $appointment?->id,
                'invoice_number' => $invoiceNumber,
                'invoice_date' => now(),
                'subtotal' => $subtotal,
                'discount_amount' => $totalDiscount,
                'coupon_id' => $coupon?->id,
                'coupon_discount' => $couponDiscount,
                'tax_amount' => $taxTotal,
                'service_charge' => $serviceCharge,
                'tip_amount' => $tipAmount,
                'advance_adjusted' => $advanceAdjusted,
                'total_amount' => $grandTotal,
                'paid_amount' => 0,
                'due_amount' => $grandTotal,
                'status' => $grandTotal <= 0 ? 'paid' : 'unpaid',
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            foreach ($preparedItems as $pItem) {
                $createdItem = $invoice->items()->create($pItem);

                // Deduct package session if requested & available
                if ($customer && ! empty($data['use_package_session']) && $createdItem->item_type === 'service') {
                    $custPkg = CustomerPackage::where('customer_id', $customer->id)
                        ->where('status', 'active')
                        ->where('remaining_sessions', '>', 0)
                        ->whereDate('expiry_date', '>=', now()->toDateString())
                        ->whereHas('package', fn ($q) => $q->where('service_id', $createdItem->item_id))
                        ->first();
                    if ($custPkg) {
                        $custPkg->decrement('remaining_sessions');
                        if ($custPkg->remaining_sessions <= 0) {
                            $custPkg->update(['status' => 'exhausted']);
                        }
                        PackageSessionUsage::create([
                            'customer_package_id' => $custPkg->id,
                            'appointment_id' => $appointment?->id,
                            'invoice_id' => $invoice->id,
                            'sessions_used' => 1,
                            'used_at' => now(),
                        ]);
                    }
                }
            }

            // Process payments (supports split payments)
            $paidAmount = 0;
            foreach ($data['payments'] ?? [] as $pay) {
                $amt = (float) $pay['amount'];
                if ($pay['payment_method'] === 'wallet') {
                    if (! $customer || (float) $customer->wallet_balance < $amt) {
                        throw ValidationException::withMessages(['payments' => ['Insufficient customer wallet balance.']]);
                    }
                    $customer->decrement('wallet_balance', $amt);
                    WalletTransaction::create([
                        'customer_id' => $customer->id,
                        'invoice_id' => $invoice->id,
                        'type' => 'payment',
                        'amount' => -$amt,
                        'balance_after' => $customer->wallet_balance,
                        'payment_method' => 'wallet',
                        'description' => "Payment for {$invoice->invoice_number}",
                        'created_by' => $request->user()->id,
                    ]);
                }

                Payment::create([
                    'invoice_id' => $invoice->id,
                    'branch_id' => $branchId,
                    'customer_id' => $customer?->id,
                    'payment_method' => $pay['payment_method'],
                    'amount' => $amt,
                    'reference' => $pay['reference'] ?? null,
                    'payment_date' => now(),
                    'received_by' => $request->user()->id,
                ]);
                $paidAmount += $amt;
            }

            $dueAmount = max(0, round($grandTotal - $paidAmount, 2));
            $status = $dueAmount <= 0 ? 'paid' : ($paidAmount > 0 ? 'partial' : 'unpaid');
            $invoice->update(['paid_amount' => $paidAmount, 'due_amount' => $dueAmount, 'status' => $status]);

            if ($appointment) {
                $appointment->update(['status' => 'completed']);
            }

            // Calculate commissions & loyalty points when paid
            if ($status === 'paid') {
                $this->calculateCommissions($invoice);
                if ($customer) {
                    $ptsRate = (float) Setting::getValue('loyalty', 'points_per_currency', 1);
                    $earnedPts = (int) floor($grandTotal * $ptsRate);
                    if ($earnedPts > 0) {
                        $customer->increment('loyalty_points', $earnedPts);
                        LoyaltyTransaction::create([
                            'customer_id' => $customer->id,
                            'invoice_id' => $invoice->id,
                            'type' => 'earned',
                            'points' => $earnedPts,
                            'balance_after' => $customer->loyalty_points,
                            'description' => "Earned from {$invoice->invoice_number}",
                            'created_by' => $request->user()->id,
                        ]);
                    }
                }
            }

            AuditLog::record('invoice.created', $invoice, null, $invoice->toArray(), $branchId);

            return $invoice;
        });

        return response()->json($invoice->load(['customer', 'items', 'payments']), 201);
    }

    protected function calculateCommissions(Invoice $invoice): void
    {
        foreach ($invoice->items as $item) {
            if (! $item->employee_id) {
                continue;
            }
            $employee = Employee::find($item->employee_id);
            if (! $employee) {
                continue;
            }

            $commissionAmt = 0;
            if ($item->item_type === 'product') {
                $commissionAmt = round((float) $item->total_price * ((float) $employee->product_commission_rate / 100), 2);
            } elseif ($item->item_type === 'service') {
                if ($employee->commission_type === 'fixed') {
                    $commissionAmt = (float) $employee->commission_rate * (float) $item->quantity;
                } elseif ($employee->commission_type === 'service_wise' && $item->item_id) {
                    $pivot = $employee->services()->where('service_id', $item->item_id)->first()?->pivot;
                    if ($pivot && $pivot->commission_value !== null) {
                        $commissionAmt = $pivot->commission_type === 'fixed'
                            ? (float) $pivot->commission_value * (float) $item->quantity
                            : round((float) $item->total_price * ((float) $pivot->commission_value / 100), 2);
                    }
                } else {
                    $commissionAmt = round((float) $item->total_price * ((float) $employee->commission_rate / 100), 2);
                }
            }

            if ($commissionAmt > 0) {
                EmployeeCommission::create([
                    'employee_id' => $employee->id,
                    'branch_id' => $invoice->branch_id,
                    'invoice_id' => $invoice->id,
                    'invoice_item_id' => $item->id,
                    'commission_amount' => $commissionAmt,
                    'status' => 'pending',
                ]);
            }
        }
    }

    public function addPayment(Request $request, Invoice $invoice): JsonResponse
    {
        $data = $request->validate([
            'payment_method' => ['required', 'in:cash,card,bank_transfer,online,wallet'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'reference' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($invoice, $data, $request) {
            $amt = (float) $data['amount'];
            if ($data['payment_method'] === 'wallet') {
                $customer = Customer::lockForUpdate()->findOrFail($invoice->customer_id);
                if ((float) $customer->wallet_balance < $amt) {
                    throw ValidationException::withMessages(['amount' => ['Insufficient wallet balance.']]);
                }
                $customer->decrement('wallet_balance', $amt);
                WalletTransaction::create([
                    'customer_id' => $customer->id,
                    'invoice_id' => $invoice->id,
                    'type' => 'payment',
                    'amount' => -$amt,
                    'balance_after' => $customer->wallet_balance,
                    'payment_method' => 'wallet',
                    'description' => "Payment for {$invoice->invoice_number}",
                    'created_by' => $request->user()->id,
                ]);
            }

            Payment::create([
                'invoice_id' => $invoice->id,
                'branch_id' => $invoice->branch_id,
                'customer_id' => $invoice->customer_id,
                'payment_method' => $data['payment_method'],
                'amount' => $amt,
                'reference' => $data['reference'] ?? null,
                'payment_date' => now(),
                'received_by' => $request->user()->id,
            ]);

            $newPaid = round((float) $invoice->paid_amount + $amt, 2);
            $newDue = max(0, round((float) $invoice->total_amount - $newPaid, 2));
            $status = $newDue <= 0 ? 'paid' : 'partial';
            $invoice->update(['paid_amount' => $newPaid, 'due_amount' => $newDue, 'status' => $status]);

            if ($status === 'paid' && ! EmployeeCommission::where('invoice_id', $invoice->id)->exists()) {
                $this->calculateCommissions($invoice);
            }
        });

        return response()->json($invoice->fresh(['payments', 'items']));
    }

    public function refund(Request $request, Invoice $invoice): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'refund_method' => ['required', 'in:cash,card,bank_transfer,wallet'],
            'reason' => ['required', 'string'],
        ]);

        if ((float) $data['amount'] > (float) $invoice->paid_amount) {
            throw ValidationException::withMessages(['amount' => ['Refund amount cannot exceed paid amount.']]);
        }

        $refund = DB::transaction(function () use ($invoice, $data, $request) {
            $amt = (float) $data['amount'];
            $refund = Refund::create([
                'invoice_id' => $invoice->id,
                'branch_id' => $invoice->branch_id,
                'customer_id' => $invoice->customer_id,
                'amount' => $amt,
                'refund_method' => $data['refund_method'],
                'reason' => $data['reason'],
                'processed_by' => $request->user()->id,
                'refund_date' => now(),
            ]);

            if ($data['refund_method'] === 'wallet' && $invoice->customer_id) {
                $customer = Customer::lockForUpdate()->findOrFail($invoice->customer_id);
                $customer->increment('wallet_balance', $amt);
                WalletTransaction::create([
                    'customer_id' => $customer->id,
                    'invoice_id' => $invoice->id,
                    'type' => 'refund',
                    'amount' => $amt,
                    'balance_after' => $customer->wallet_balance,
                    'description' => "Refund for {$invoice->invoice_number}",
                    'created_by' => $request->user()->id,
                ]);
            }

            $newPaid = max(0, round((float) $invoice->paid_amount - $amt, 2));
            $invoice->update([
                'paid_amount' => $newPaid,
                'status' => $newPaid <= 0 ? 'refunded' : 'partial',
            ]);

            AuditLog::record('invoice.refunded', $invoice, null, $refund->toArray(), $invoice->branch_id);

            return $refund;
        });

        return response()->json($refund, 201);
    }

    public function cancelInvoice(Invoice $invoice): JsonResponse
    {
        if ($invoice->status === 'cancelled') {
            return response()->json(['message' => 'Invoice is already cancelled.'], 422);
        }

        DB::transaction(function () use ($invoice) {
            foreach ($invoice->items()->where('item_type', 'product')->get() as $item) {
                $product = Product::find($item->item_id);
                if ($product) {
                    $pivot = $product->branches()->where('branch_id', $invoice->branch_id)->first()?->pivot;
                    $current = $pivot ? (float) $pivot->stock_quantity : 0;
                    $product->branches()->updateExistingPivot($invoice->branch_id, [
                        'stock_quantity' => $current + (float) $item->quantity,
                    ]);
                    StockMovement::create([
                        'branch_id' => $invoice->branch_id,
                        'product_id' => $product->id,
                        'type' => 'return',
                        'quantity' => (float) $item->quantity,
                        'reference_type' => Invoice::class,
                        'reference_id' => $invoice->id,
                        'notes' => "Cancelled {$invoice->invoice_number}",
                    ]);
                }
            }
            $invoice->update(['status' => 'cancelled']);
            AuditLog::record('invoice.cancelled', $invoice, null, ['status' => 'cancelled'], $invoice->branch_id);
        });

        return response()->json($invoice->fresh());
    }

    public function downloadPdf(Request $request, Invoice $invoice)
    {
        $invoice->load(['branch', 'customer', 'items', 'payments']);
        $format = $request->input('format', 'a4');
        $view = $format === 'thermal' ? 'pdf.receipt-thermal' : 'pdf.invoice-a4';

        $pdf = Pdf::loadView($view, ['invoice' => $invoice]);
        if ($format === 'thermal') {
            $pdf->setPaper([0, 0, 226.77, 600], 'portrait'); // 80mm thermal
        }

        return $pdf->download("{$invoice->invoice_number}.pdf");
    }

    public function currentDrawer(Request $request): JsonResponse
    {
        $drawer = CashDrawer::where('branch_id', $request->integer('branch_id', $request->user()->branch_id))
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();

        return response()->json($drawer);
    }

    public function openDrawer(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'opening_balance' => ['required', 'numeric', 'min:0'],
        ]);

        $drawer = CashDrawer::create([
            'branch_id' => $data['branch_id'],
            'user_id' => $request->user()->id,
            'opened_at' => now(),
            'opening_balance' => $data['opening_balance'],
            'status' => 'open',
        ]);

        return response()->json($drawer, 201);
    }

    public function closeDrawer(Request $request, CashDrawer $drawer): JsonResponse
    {
        $data = $request->validate([
            'actual_closing_balance' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $cashSales = (float) Payment::where('branch_id', $drawer->branch_id)
            ->where('payment_method', 'cash')
            ->where('payment_date', '>=', $drawer->opened_at)
            ->sum('amount');

        $expected = round((float) $drawer->opening_balance + $cashSales, 2);
        $actual = (float) $data['actual_closing_balance'];

        $drawer->update([
            'closed_at' => now(),
            'expected_closing_balance' => $expected,
            'actual_closing_balance' => $actual,
            'discrepancy' => round($actual - $expected, 2),
            'status' => 'closed',
            'notes' => $data['notes'] ?? null,
        ]);

        return response()->json($drawer);
    }
}
