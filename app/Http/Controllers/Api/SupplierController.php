<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SupplierController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Supplier::withCount('purchases')->orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'address' => ['nullable', 'string'],
            'tax_number' => ['nullable', 'string'],
        ]);

        return response()->json(Supplier::create($data), 201);
    }

    public function show(Supplier $supplier): JsonResponse
    {
        return response()->json($supplier->load(['purchases.items.product', 'payments']));
    }

    public function update(Request $request, Supplier $supplier): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'address' => ['nullable', 'string'],
            'tax_number' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);
        $supplier->update($data);

        return response()->json($supplier);
    }

    public function purchases(Request $request): JsonResponse
    {
        $query = Purchase::with(['supplier:id,name', 'branch:id,name', 'items.product:id,name,sku']);
        if ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        return response()->json($query->orderByDesc('id')->paginate(20));
    }

    public function storePurchase(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'purchase_date' => ['required', 'date'],
            'status' => ['in:ordered,received'],
            'tax_amount' => ['numeric', 'min:0'],
            'discount_amount' => ['numeric', 'min:0'],
            'paid_amount' => ['numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'items.*.batch_number' => ['nullable', 'string'],
            'items.*.expiry_date' => ['nullable', 'date'],
        ]);

        $purchase = DB::transaction(function () use ($data, $request) {
            $subtotal = 0;
            foreach ($data['items'] as $row) {
                $subtotal += ((float) $row['quantity'] * (float) $row['unit_cost']);
            }
            $tax = (float) ($data['tax_amount'] ?? 0);
            $discount = (float) ($data['discount_amount'] ?? 0);
            $total = max(0, round($subtotal + $tax - $discount, 2));
            $paid = (float) ($data['paid_amount'] ?? 0);
            $status = $data['status'] ?? 'received';

            $purchase = Purchase::create([
                'branch_id' => $data['branch_id'],
                'supplier_id' => $data['supplier_id'],
                'purchase_number' => 'PO-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
                'purchase_date' => $data['purchase_date'],
                'status' => $status,
                'subtotal' => $subtotal,
                'tax_amount' => $tax,
                'discount_amount' => $discount,
                'total_amount' => $total,
                'paid_amount' => $paid,
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            foreach ($data['items'] as $row) {
                $lineTotal = round((float) $row['quantity'] * (float) $row['unit_cost'], 2);
                $purchase->items()->create([
                    'product_id' => $row['product_id'],
                    'batch_number' => $row['batch_number'] ?? null,
                    'expiry_date' => $row['expiry_date'] ?? null,
                    'quantity' => $row['quantity'],
                    'unit_cost' => $row['unit_cost'],
                    'total_cost' => $lineTotal,
                ]);

                if ($status === 'received') {
                    $product = Product::findOrFail($row['product_id']);
                    $pivot = $product->branches()->where('branch_id', $data['branch_id'])->first()?->pivot;
                    $current = $pivot ? (float) $pivot->stock_quantity : 0;
                    $product->branches()->syncWithoutDetaching([$data['branch_id'] => ['stock_quantity' => $current + (float) $row['quantity']]]);

                    if (! empty($row['batch_number'])) {
                        ProductBatch::create([
                            'branch_id' => $data['branch_id'],
                            'product_id' => $product->id,
                            'batch_number' => $row['batch_number'],
                            'quantity' => $row['quantity'],
                            'expiry_date' => $row['expiry_date'] ?? null,
                            'purchase_price' => $row['unit_cost'],
                        ]);
                    }

                    StockMovement::create([
                        'branch_id' => $data['branch_id'],
                        'product_id' => $product->id,
                        'type' => 'purchase',
                        'quantity' => (float) $row['quantity'],
                        'reference_type' => Purchase::class,
                        'reference_id' => $purchase->id,
                        'created_by' => $request->user()->id,
                    ]);
                }
            }

            $due = max(0, $total - $paid);
            if ($due > 0) {
                Supplier::where('id', $data['supplier_id'])->increment('balance', $due);
            }

            return $purchase;
        });

        return response()->json($purchase->load(['supplier', 'items.product']), 201);
    }

    public function recordPayment(Request $request, Supplier $supplier): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'purchase_id' => ['nullable', 'exists:purchases,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method' => ['required', 'in:cash,bank_transfer,card,cheque'],
            'payment_date' => ['required', 'date'],
            'reference' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);

        $payment = DB::transaction(function () use ($supplier, $data, $request) {
            $payment = SupplierPayment::create([
                'supplier_id' => $supplier->id,
                'branch_id' => $data['branch_id'],
                'purchase_id' => $data['purchase_id'] ?? null,
                'amount' => $data['amount'],
                'payment_method' => $data['payment_method'],
                'payment_date' => $data['payment_date'],
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $supplier->decrement('balance', min((float) $supplier->balance, (float) $data['amount']));

            if (! empty($data['purchase_id'])) {
                Purchase::where('id', $data['purchase_id'])->increment('paid_amount', (float) $data['amount']);
            }

            return $payment;
        });

        return response()->json($payment, 201);
    }
}
