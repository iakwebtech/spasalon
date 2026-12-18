<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\EmployeeCommission;
use App\Models\Leave;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EmployeeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Employee::with(['user:id,name,email,phone,is_active', 'branch:id,name']);

        if (! $user->hasGlobalBranchAccess()) {
            $query->whereIn('branch_id', $user->accessibleBranchIds());
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        if ($request->boolean('available_only')) {
            $query->where('is_available', true)->where('is_active', true);
        }

        return response()->json($query->orderBy('id', 'desc')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'string', 'exists:roles,name'],
            'branch_id' => ['required', 'exists:branches,id'],
            'designation' => ['required', 'string', 'max:100'],
            'specialization' => ['nullable', 'string'],
            'skills' => ['nullable', 'array'],
            'joining_date' => ['nullable', 'date'],
            'salary' => ['numeric', 'min:0'],
            'commission_type' => ['in:percentage,fixed,service_wise'],
            'commission_rate' => ['numeric', 'min:0'],
            'product_commission_rate' => ['numeric', 'min:0'],
            'working_hours' => ['nullable', 'array'],
            'weekly_holidays' => ['nullable', 'array'],
        ]);

        $employee = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'branch_id' => $data['branch_id'],
                'password' => Hash::make($data['password']),
                'is_active' => true,
            ]);
            $user->assignRole($data['role']);
            $user->branches()->syncWithoutDetaching([$data['branch_id'] => ['is_default' => true]]);

            return Employee::create([
                'user_id' => $user->id,
                'branch_id' => $data['branch_id'],
                'employee_code' => 'EMP-'.strtoupper(Str::random(5)),
                'designation' => $data['designation'],
                'specialization' => $data['specialization'] ?? null,
                'skills' => $data['skills'] ?? [],
                'joining_date' => $data['joining_date'] ?? now()->toDateString(),
                'salary' => $data['salary'] ?? 0,
                'commission_type' => $data['commission_type'] ?? 'percentage',
                'commission_rate' => $data['commission_rate'] ?? 0,
                'product_commission_rate' => $data['product_commission_rate'] ?? 0,
                'working_hours' => $data['working_hours'] ?? null,
                'weekly_holidays' => $data['weekly_holidays'] ?? [],
            ]);
        });

        return response()->json($employee->load(['user', 'branch']), 201);
    }

    public function show(Employee $employee): JsonResponse
    {
        return response()->json($employee->load(['user.roles', 'branch', 'services', 'attendances', 'leaves', 'commissions']));
    }

    public function update(Request $request, Employee $employee): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'branch_id' => ['sometimes', 'exists:branches,id'],
            'designation' => ['sometimes', 'string', 'max:100'],
            'specialization' => ['nullable', 'string'],
            'skills' => ['nullable', 'array'],
            'salary' => ['numeric', 'min:0'],
            'commission_type' => ['in:percentage,fixed,service_wise'],
            'commission_rate' => ['numeric', 'min:0'],
            'product_commission_rate' => ['numeric', 'min:0'],
            'working_hours' => ['nullable', 'array'],
            'weekly_holidays' => ['nullable', 'array'],
            'is_available' => ['boolean'],
            'is_active' => ['boolean'],
        ]);

        if (isset($data['name']) || array_key_exists('phone', $data)) {
            $employee->user->update(array_filter([
                'name' => $data['name'] ?? null,
                'phone' => $data['phone'] ?? null,
                'branch_id' => $data['branch_id'] ?? null,
            ], fn ($v) => $v !== null));
        }

        $employee->update($data);

        return response()->json($employee->load(['user', 'branch']));
    }

    public function checkIn(Request $request, Employee $employee): JsonResponse
    {
        $today = now()->toDateString();
        $attendance = Attendance::firstOrCreate(
            ['employee_id' => $employee->id, 'date' => $today],
            ['branch_id' => $employee->branch_id, 'check_in' => now(), 'status' => 'present']
        );

        return response()->json($attendance);
    }

    public function checkOut(Request $request, Employee $employee): JsonResponse
    {
        $attendance = Attendance::where('employee_id', $employee->id)
            ->where('date', now()->toDateString())
            ->firstOrFail();

        $attendance->update(['check_out' => now()]);

        return response()->json($attendance);
    }

    public function leaves(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Leave::with(['employee.user:id,name', 'branch:id,name']);
        if (! $user->hasGlobalBranchAccess()) {
            $query->whereIn('branch_id', $user->accessibleBranchIds());
        }

        return response()->json($query->orderByDesc('id')->get());
    }

    public function requestLeave(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'leave_type' => ['required', 'string', 'max:50'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string'],
        ]);

        $employee = Employee::findOrFail($data['employee_id']);
        $data['branch_id'] = $employee->branch_id;
        $leave = Leave::create($data);

        return response()->json($leave, 201);
    }

    public function updateLeaveStatus(Request $request, Leave $leave): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected']]);
        $leave->update(['status' => $data['status'], 'approved_by' => $request->user()->id]);

        return response()->json($leave);
    }

    public function commissions(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = EmployeeCommission::with(['employee.user:id,name', 'invoice:id,invoice_number,invoice_date']);
        if (! $user->hasGlobalBranchAccess()) {
            $query->whereIn('branch_id', $user->accessibleBranchIds());
        }
        if ($request->filled('employee_id')) {
            $query->where('employee_id', (int) $request->employee_id);
        }

        return response()->json($query->orderByDesc('id')->paginate(20));
    }
}
