<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function categories(): JsonResponse
    {
        return response()->json(ExpenseCategory::orderBy('name')->get());
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Expense::with(['branch:id,name', 'category:id,name,name_ar', 'creator:id,name', 'approver:id,name']);

        if (! $user->hasGlobalBranchAccess()) {
            $query->whereIn('branch_id', $user->accessibleBranchIds());
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->category_id);
        }

        return response()->json($query->orderByDesc('expense_date')->paginate(20));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'category_id' => ['required', 'exists:expense_categories,id'],
            'title' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['required', 'in:cash,card,bank_transfer,online'],
            'notes' => ['nullable', 'string'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ]);

        if ($request->hasFile('receipt')) {
            $data['receipt_path'] = $request->file('receipt')->store('receipts', 'public');
        }

        $data['created_by'] = $request->user()->id;
        $data['status'] = $request->user()->can('expenses.approve') ? 'approved' : 'pending';
        if ($data['status'] === 'approved') {
            $data['approved_by'] = $request->user()->id;
        }

        $expense = Expense::create($data);

        return response()->json($expense->load(['category', 'branch']), 201);
    }

    public function updateStatus(Request $request, Expense $expense): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected']]);
        $expense->update([
            'status' => $data['status'],
            'approved_by' => $request->user()->id,
        ]);

        return response()->json($expense);
    }
}
