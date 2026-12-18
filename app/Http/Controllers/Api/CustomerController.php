<?php

namespace App\Http\Controllers\Api;

use App\Exports\CustomersExport;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Customer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $branchIds = $user->accessibleBranchIds();

        $query = Customer::with(['branch:id,name', 'preferredEmployee.user:id,name', 'activeMembership.membership']);

        if (! $user->hasGlobalBranchAccess()) {
            $query->where(function ($q) use ($branchIds) {
                $q->whereIn('branch_id', $branchIds)->orWhereNull('branch_id');
            });
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('mobile', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('code', 'like', "%{$s}%");
            });
        }

        if ($request->filled('gender')) {
            $query->where('gender', $request->gender);
        }

        $customers = $query->orderByDesc('id')->paginate($request->integer('per_page', 15));

        if (! $user->can('customers.sensitive')) {
            $customers->getCollection()->transform(function ($c) {
                $c->makeHidden(['allergies', 'contraindications', 'notes']);

                return $c;
            });
        }

        return response()->json($customers);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['nullable', 'exists:branches,id'],
            'name' => ['required', 'string', 'max:255'],
            'mobile' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['nullable', 'in:female,male,other'],
            'date_of_birth' => ['nullable', 'date'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'skin_preferences' => ['nullable', 'string'],
            'hair_preferences' => ['nullable', 'string'],
            'allergies' => ['nullable', 'string'],
            'contraindications' => ['nullable', 'string'],
            'preferred_employee_id' => ['nullable', 'exists:employees,id'],
        ]);

        $data['branch_id'] = $data['branch_id'] ?? $request->user()->branch_id;
        $data['code'] = 'CUS-'.strtoupper(Str::random(6));
        $data['referral_code'] = strtoupper(Str::random(8));

        $customer = Customer::create($data);
        AuditLog::record('customer.created', $customer, null, $customer->toArray(), $customer->branch_id);

        return response()->json($customer, 201);
    }

    public function show(Request $request, Customer $customer): JsonResponse
    {
        $customer->load([
            'branch',
            'preferredEmployee.user:id,name',
            'appointments.services.service',
            'invoices.items',
            'payments',
            'memberships.membership',
            'packages.package.service',
            'loyaltyTransactions',
            'walletTransactions',
        ]);

        $outstandingBalance = (float) $customer->invoices()
            ->whereIn('status', ['unpaid', 'partial'])
            ->sum('due_amount');

        $payload = $customer->toArray();
        $payload['outstanding_balance'] = $outstandingBalance;

        if (! $request->user()->can('customers.sensitive')) {
            unset($payload['allergies'], $payload['contraindications'], $payload['notes']);
        }

        return response()->json($payload);
    }

    public function update(Request $request, Customer $customer): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['nullable', 'exists:branches,id'],
            'name' => ['sometimes', 'string', 'max:255'],
            'mobile' => ['sometimes', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['nullable', 'in:female,male,other'],
            'date_of_birth' => ['nullable', 'date'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'skin_preferences' => ['nullable', 'string'],
            'hair_preferences' => ['nullable', 'string'],
            'allergies' => ['nullable', 'string'],
            'contraindications' => ['nullable', 'string'],
            'preferred_employee_id' => ['nullable', 'exists:employees,id'],
            'is_active' => ['boolean'],
        ]);

        $old = $customer->toArray();
        $customer->update($data);
        AuditLog::record('customer.updated', $customer, $old, $customer->toArray(), $customer->branch_id);

        return response()->json($customer);
    }

    public function destroy(Customer $customer): JsonResponse
    {
        $customer->delete();

        return response()->json(['message' => 'Customer deleted successfully.']);
    }

    public function exportExcel(Request $request)
    {
        $branchId = $request->filled('branch_id') ? (int) $request->branch_id : null;

        return Excel::download(new CustomersExport($branchId), 'customers-'.now()->format('Y-m-d').'.xlsx');
    }

    public function exportPdf(Request $request)
    {
        $customers = Customer::query()
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', (int) $request->branch_id))
            ->orderBy('name')
            ->get();

        $pdf = Pdf::loadView('pdf.customers', ['customers' => $customers]);

        return $pdf->download('customers-'.now()->format('Y-m-d').'.pdf');
    }
}
