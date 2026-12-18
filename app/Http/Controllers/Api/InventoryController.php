<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductBrand;
use App\Models\ProductCategory;
use App\Models\StockMovement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryController extends Controller
{
    public function categories(): JsonResponse
    {
        return response()->json(ProductCategory::orderBy('name')->get());
    }

    public function brands(): JsonResponse
    {
        return response()->json(ProductBrand::orderBy('name')->get());
    }

    public function products(Request $request): JsonResponse
    {
        $branchId = $request->integer('branch_id', $request->user()->branch_id ?: 1);

        $products = Product::with(['category:id,name', 'brand:id,name', 'branches' => fn ($q) => $q->where('branch_id', $branchId)])
            ->when($request->filled('search'), function ($q) use ($request) {
                $s = $request->search;
                $q->where(fn ($sub) => $sub->where('name', 'like', "%{$s}%")->orWhere('sku', 'like', "%{$s}%")->orWhere('barcode', 'like', "%{$s}%"));
            })
            ->orderBy('name')
            ->get()
            ->map(function ($p) {
                $pivot = $p->branches->first()?->pivot;
                $p->branch_stock = $pivot ? (float) $pivot->stock_quantity : 0;
                $p->is_low_stock = $p->branch_stock <= $p->min_stock_level;

                return $p;
            });

        return response()->json($products);
    }

    public function storeProduct(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:product_categories,id'],
            'brand_id' => ['nullable', 'exists:product_brands,id'],
            'name' => ['required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:60', 'unique:products,sku'],
            'barcode' => ['nullable', 'string', 'max:80'],
            'purchase_price' => ['required', 'numeric', 'min:0'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'tax_rate' => ['numeric', 'min:0', 'max:100'],
            'min_stock_level' => ['integer', 'min:0'],
            'unit' => ['string', 'max:20'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'initial_stock' => ['nullable', 'numeric', 'min:0'],
        ]);

        $product = DB::transaction(function () use ($data, $request) {
            $product = Product::create($data);
            $branchId = $data['branch_id'] ?? $request->user()->branch_id;
            if ($branchId) {
                $qty = (float) ($data['initial_stock'] ?? 0);
                $product->branches()->syncWithoutDetaching([$branchId => ['stock_quantity' => $qty]]);
                if ($qty > 0) {
                    StockMovement::create([
                        'branch_id' => $branchId,
                        'product_id' => $product->id,
                        'type' => 'adjustment',
                        'quantity' => $qty,
                        'notes' => 'Initial stock',
                        'created_by' => $request->user()->id,
                    ]);
                }
            }

            return $product;
        });

        return response()->json($product->load(['category', 'brand']), 201);
    }

    public function adjustStock(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'product_id' => ['required', 'exists:products,id'],
            'type' => ['required', 'in:adjustment,damaged,expired'],
            'quantity' => ['required', 'numeric', 'not_in:0'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($data, $request) {
            $product = Product::findOrFail($data['product_id']);
            $pivot = $product->branches()->where('branch_id', $data['branch_id'])->first()?->pivot;
            $current = $pivot ? (float) $pivot->stock_quantity : 0;

            $delta = in_array($data['type'], ['damaged', 'expired'], true)
                ? -abs((float) $data['quantity'])
                : (float) $data['quantity'];

            $newQty = max(0, $current + $delta);
            $product->branches()->syncWithoutDetaching([$data['branch_id'] => ['stock_quantity' => $newQty]]);

            StockMovement::create([
                'branch_id' => $data['branch_id'],
                'product_id' => $product->id,
                'type' => $data['type'],
                'quantity' => $delta,
                'notes' => $data['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);
        });

        return response()->json(['message' => 'Stock adjusted successfully.']);
    }

    public function transferStock(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from_branch_id' => ['required', 'exists:branches,id'],
            'to_branch_id' => ['required', 'exists:branches,id', 'different:from_branch_id'],
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($data, $request) {
            $product = Product::findOrFail($data['product_id']);
            $qty = (float) $data['quantity'];

            $fromPivot = $product->branches()->where('branch_id', $data['from_branch_id'])->first()?->pivot;
            $fromStock = $fromPivot ? (float) $fromPivot->stock_quantity : 0;
            if ($fromStock < $qty) {
                throw ValidationException::withMessages(['quantity' => ['Insufficient stock in source branch.']]);
            }

            $toPivot = $product->branches()->where('branch_id', $data['to_branch_id'])->first()?->pivot;
            $toStock = $toPivot ? (float) $toPivot->stock_quantity : 0;

            $product->branches()->syncWithoutDetaching([$data['from_branch_id'] => ['stock_quantity' => $fromStock - $qty]]);
            $product->branches()->syncWithoutDetaching([$data['to_branch_id'] => ['stock_quantity' => $toStock + $qty]]);

            StockMovement::create([
                'branch_id' => $data['from_branch_id'],
                'product_id' => $product->id,
                'type' => 'transfer_out',
                'quantity' => -$qty,
                'notes' => $data['notes'] ?? "Transfer to branch #{$data['to_branch_id']}",
                'created_by' => $request->user()->id,
            ]);
            StockMovement::create([
                'branch_id' => $data['to_branch_id'],
                'product_id' => $product->id,
                'type' => 'transfer_in',
                'quantity' => $qty,
                'notes' => $data['notes'] ?? "Transfer from branch #{$data['from_branch_id']}",
                'created_by' => $request->user()->id,
            ]);
        });

        return response()->json(['message' => 'Stock transferred successfully.']);
    }

    public function alerts(Request $request): JsonResponse
    {
        $branchId = $request->integer('branch_id', $request->user()->branch_id ?: 1);

        $lowStock = Product::whereHas('branches', function ($q) use ($branchId) {
            $q->where('branch_id', $branchId)->whereColumn('branch_product.stock_quantity', '<=', 'products.min_stock_level');
        })->with(['branches' => fn ($q) => $q->where('branch_id', $branchId)])->get();

        $expiringBatches = ProductBatch::with('product:id,name,sku')
            ->where('branch_id', $branchId)
            ->where('quantity', '>', 0)
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<=', now()->addDays(30)->toDateString())
            ->orderBy('expiry_date')
            ->get();

        $valuation = DB::table('branch_product')
            ->join('products', 'products.id', '=', 'branch_product.product_id')
            ->where('branch_product.branch_id', $branchId)
            ->selectRaw('SUM(branch_product.stock_quantity * products.purchase_price) as cost_value, SUM(branch_product.stock_quantity * products.selling_price) as retail_value')
            ->first();

        return response()->json([
            'low_stock' => $lowStock,
            'expiring_batches' => $expiringBatches,
            'valuation' => $valuation,
        ]);
    }
}
