<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ServiceController extends Controller
{
    public function categories(): JsonResponse
    {
        return response()->json(ServiceCategory::orderBy('sort_order')->get());
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['integer'],
            'is_active' => ['boolean'],
        ]);
        $data['slug'] = Str::slug($data['name']).'-'.Str::random(4);

        return response()->json(ServiceCategory::create($data), 201);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Service::with(['category', 'branches', 'packageItems']);

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->category_id);
        }
        if ($request->filled('branch_id')) {
            $branchId = (int) $request->branch_id;
            $query->whereHas('branches', fn ($q) => $q->where('branch_id', $branchId)->where('is_available', true));
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('name_ar', 'like', "%{$s}%"));
        }
        if ($request->boolean('active_only')) {
            $query->where('is_active', true);
        }

        return response()->json($query->orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category_id' => ['required', 'exists:service_categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'description_ar' => ['nullable', 'string'],
            'duration_minutes' => ['required', 'integer', 'min:5'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_price' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['numeric', 'min:0', 'max:100'],
            'commission_type' => ['in:percentage,fixed'],
            'commission_value' => ['numeric', 'min:0'],
            'required_skill' => ['nullable', 'string'],
            'required_equipment' => ['nullable', 'string'],
            'is_package' => ['boolean'],
            'is_active' => ['boolean'],
            'branch_ids' => ['nullable', 'array'],
            'package_items' => ['nullable', 'array'],
        ]);

        $data['slug'] = Str::slug($data['name']).'-'.Str::random(5);
        $service = Service::create($data);

        if (! empty($data['branch_ids'])) {
            $sync = collect($data['branch_ids'])->mapWithKeys(fn ($id) => [$id => ['is_available' => true]])->all();
            $service->branches()->sync($sync);
        }

        if (! empty($data['is_package']) && ! empty($data['package_items'])) {
            $pkgSync = collect($data['package_items'])->mapWithKeys(fn ($item) => [
                $item['service_id'] => ['quantity' => $item['quantity'] ?? 1],
            ])->all();
            $service->packageItems()->sync($pkgSync);
        }

        return response()->json($service->load(['category', 'branches', 'packageItems']), 201);
    }

    public function show(Service $service): JsonResponse
    {
        return response()->json($service->load(['category', 'branches', 'packageItems']));
    }

    public function update(Request $request, Service $service): JsonResponse
    {
        $data = $request->validate([
            'category_id' => ['sometimes', 'exists:service_categories,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'description_ar' => ['nullable', 'string'],
            'duration_minutes' => ['sometimes', 'integer', 'min:5'],
            'price' => ['sometimes', 'numeric', 'min:0'],
            'discount_price' => ['nullable', 'numeric', 'min:0'],
            'tax_rate' => ['numeric', 'min:0', 'max:100'],
            'commission_type' => ['in:percentage,fixed'],
            'commission_value' => ['numeric', 'min:0'],
            'required_skill' => ['nullable', 'string'],
            'required_equipment' => ['nullable', 'string'],
            'is_package' => ['boolean'],
            'is_active' => ['boolean'],
            'branch_ids' => ['nullable', 'array'],
        ]);

        $service->update($data);

        if (array_key_exists('branch_ids', $data)) {
            $sync = collect($data['branch_ids'] ?? [])->mapWithKeys(fn ($id) => [$id => ['is_available' => true]])->all();
            $service->branches()->sync($sync);
        }

        return response()->json($service->load(['category', 'branches', 'packageItems']));
    }

    public function destroy(Service $service): JsonResponse
    {
        $service->delete();

        return response()->json(['message' => 'Service deleted successfully.']);
    }
}
