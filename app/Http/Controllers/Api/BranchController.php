<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Branch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Branch::query();

        if ($user && ! $user->hasGlobalBranchAccess()) {
            $query->whereIn('id', $user->accessibleBranchIds());
        }

        if ($request->boolean('active_only')) {
            $query->where('is_active', true);
        }

        return response()->json($query->orderBy('name')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:20', 'unique:branches,code'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'currency' => ['nullable', 'string', 'max:10'],
            'working_hours' => ['nullable', 'array'],
            'holidays' => ['nullable', 'array'],
            'settings' => ['nullable', 'array'],
            'is_active' => ['boolean'],
        ]);

        $branch = Branch::create($data);
        AuditLog::record('branch.created', $branch, null, $branch->toArray(), $branch->id);

        return response()->json($branch, 201);
    }

    public function show(Branch $branch): JsonResponse
    {
        $branch->load(['rooms', 'employees.user:id,name,email,phone', 'services']);

        return response()->json($branch);
    }

    public function update(Request $request, Branch $branch): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'code' => ['sometimes', 'string', 'max:20', 'unique:branches,code,'.$branch->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'currency' => ['nullable', 'string', 'max:10'],
            'working_hours' => ['nullable', 'array'],
            'holidays' => ['nullable', 'array'],
            'settings' => ['nullable', 'array'],
            'is_active' => ['boolean'],
        ]);

        $old = $branch->toArray();
        $branch->update($data);
        AuditLog::record('branch.updated', $branch, $old, $branch->toArray(), $branch->id);

        return response()->json($branch);
    }

    public function destroy(Branch $branch): JsonResponse
    {
        $branch->delete();

        return response()->json(['message' => 'Branch deleted successfully.']);
    }

    public function syncService(Request $request, Branch $branch): JsonResponse
    {
        $data = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'custom_price' => ['nullable', 'numeric', 'min:0'],
            'is_available' => ['required', 'boolean'],
        ]);

        $branch->services()->syncWithoutDetaching([
            $data['service_id'] => [
                'custom_price' => $data['custom_price'],
                'is_available' => $data['is_available'],
            ],
        ]);

        return response()->json(['message' => 'Branch service updated.']);
    }
}
