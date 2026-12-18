<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\AuditLog;
use App\Models\Leave;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AppointmentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Appointment::with(['branch:id,name', 'customer:id,name,mobile,code', 'services.service:id,name,name_ar,duration_minutes', 'services.employee.user:id,name', 'services.room:id,name,room_number']);

        if (! $user->hasGlobalBranchAccess()) {
            $query->whereIn('branch_id', $user->accessibleBranchIds());
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        if ($request->filled('date')) {
            $query->whereDate('appointment_date', $request->date);
        }
        if ($request->filled('date_from') && $request->filled('date_to')) {
            $query->whereBetween('appointment_date', [$request->date_from, $request->date_to]);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('employee_id')) {
            $empId = (int) $request->employee_id;
            $query->whereHas('services', fn ($q) => $q->where('employee_id', $empId));
        }
        if ($request->filled('room_id')) {
            $roomId = (int) $request->room_id;
            $query->whereHas('services', fn ($q) => $q->where('room_id', $roomId));
        }

        return response()->json($query->orderBy('appointment_date')->orderBy('start_time')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'customer_id' => ['required', 'exists:customers,id'],
            'booking_type' => ['required', 'in:scheduled,walk_in,online,phone'],
            'appointment_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'discount_amount' => ['numeric', 'min:0'],
            'advance_paid' => ['numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'services' => ['required', 'array', 'min:1'],
            'services.*.service_id' => ['required', 'exists:services,id'],
            'services.*.employee_id' => ['nullable', 'exists:employees,id'],
            'services.*.room_id' => ['nullable', 'exists:rooms,id'],
        ]);

        $appointment = DB::transaction(function () use ($data, $request) {
            return $this->createAppointmentRecord($data, $request->user()->id);
        });

        return response()->json($appointment->load(['customer', 'services.service', 'services.employee.user', 'services.room']), 201);
    }

    public function createAppointmentRecord(array $data, ?int $createdBy = null): Appointment
    {
        $branchId = (int) $data['branch_id'];
        $date = $data['appointment_date'];
        $cursor = Carbon::parse($date.' '.$data['start_time']);

        $subtotal = 0;
        $taxTotal = 0;
        $totalDuration = 0;
        $preparedItems = [];

        foreach ($data['services'] as $item) {
            $service = Service::findOrFail($item['service_id']);
            $duration = (int) $service->duration_minutes;
            $price = $service->effectivePrice($branchId);
            $tax = round($price * ((float) $service->tax_rate / 100), 2);

            $svcStart = $cursor->copy();
            $svcEnd = $cursor->copy()->addMinutes($duration);

            $employeeId = isset($item['employee_id']) ? (int) $item['employee_id'] : null;
            $roomId = isset($item['room_id']) ? (int) $item['room_id'] : null;

            $this->assertNoConflicts($branchId, $date, $svcStart->format('H:i:s'), $svcEnd->format('H:i:s'), $employeeId, $roomId);

            $preparedItems[] = [
                'service_id' => $service->id,
                'employee_id' => $employeeId,
                'room_id' => $roomId,
                'duration_minutes' => $duration,
                'price' => $price,
                'discount_amount' => 0,
                'tax_amount' => $tax,
                'start_time' => $svcStart->format('H:i:s'),
                'end_time' => $svcEnd->format('H:i:s'),
                'status' => 'pending',
            ];

            $subtotal += $price;
            $taxTotal += $tax;
            $totalDuration += $duration;
            $cursor = $svcEnd;
        }

        $discount = (float) ($data['discount_amount'] ?? 0);
        $totalAmount = max(0, round($subtotal - $discount + $taxTotal, 2));

        $appointment = Appointment::create([
            'branch_id' => $branchId,
            'customer_id' => $data['customer_id'],
            'booking_code' => 'APT-'.strtoupper(Str::random(6)),
            'booking_type' => $data['booking_type'],
            'appointment_date' => $date,
            'start_time' => $data['start_time'].':00',
            'end_time' => $cursor->format('H:i:s'),
            'total_duration' => $totalDuration,
            'status' => $data['booking_type'] === 'walk_in' ? 'checked_in' : 'confirmed',
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'tax_amount' => $taxTotal,
            'total_amount' => $totalAmount,
            'advance_paid' => (float) ($data['advance_paid'] ?? 0),
            'notes' => $data['notes'] ?? null,
            'created_by' => $createdBy,
        ]);

        foreach ($preparedItems as $pItem) {
            $appointment->services()->create($pItem);
        }

        AuditLog::record('appointment.created', $appointment, null, $appointment->toArray(), $branchId);

        return $appointment;
    }

    public function show(Appointment $appointment): JsonResponse
    {
        return response()->json($appointment->load(['branch', 'customer', 'services.service', 'services.employee.user', 'services.room', 'invoice']));
    }

    public function updateStatus(Request $request, Appointment $appointment): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,confirmed,checked_in,in_progress,completed,cancelled,no_show'],
            'cancellation_reason' => ['nullable', 'string'],
        ]);

        $old = $appointment->status;
        $update = ['status' => $data['status']];
        if ($data['status'] === 'cancelled') {
            $update['cancellation_reason'] = $data['cancellation_reason'] ?? 'Cancelled by staff';
            $update['cancelled_at'] = now();
        }

        $appointment->update($update);
        if ($data['status'] === 'completed') {
            $appointment->services()->update(['status' => 'completed']);
        }

        AuditLog::record('appointment.status_changed', $appointment, ['status' => $old], $update, $appointment->branch_id);

        return response()->json($appointment->fresh(['customer', 'services.service']));
    }

    public function reschedule(Request $request, Appointment $appointment): JsonResponse
    {
        $data = $request->validate([
            'appointment_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'employee_id' => ['nullable', 'exists:employees,id'],
            'room_id' => ['nullable', 'exists:rooms,id'],
        ]);

        DB::transaction(function () use ($appointment, $data) {
            $cursor = Carbon::parse($data['appointment_date'].' '.$data['start_time']);
            foreach ($appointment->services as $svc) {
                $empId = $data['employee_id'] ?? $svc->employee_id;
                $roomId = $data['room_id'] ?? $svc->room_id;
                $svcStart = $cursor->copy();
                $svcEnd = $cursor->copy()->addMinutes($svc->duration_minutes);

                $this->assertNoConflicts(
                    $appointment->branch_id,
                    $data['appointment_date'],
                    $svcStart->format('H:i:s'),
                    $svcEnd->format('H:i:s'),
                    $empId,
                    $roomId,
                    $appointment->id
                );

                $svc->update([
                    'employee_id' => $empId,
                    'room_id' => $roomId,
                    'start_time' => $svcStart->format('H:i:s'),
                    'end_time' => $svcEnd->format('H:i:s'),
                ]);
                $cursor = $svcEnd;
            }

            $appointment->update([
                'appointment_date' => $data['appointment_date'],
                'start_time' => $data['start_time'].':00',
                'end_time' => $cursor->format('H:i:s'),
            ]);
        });

        return response()->json($appointment->fresh(['customer', 'services.service', 'services.employee.user', 'services.room']));
    }

    public function assertNoConflicts(
        int $branchId,
        string $date,
        string $startTime,
        string $endTime,
        ?int $employeeId = null,
        ?int $roomId = null,
        ?int $ignoreAppointmentId = null
    ): void {
        if ($employeeId) {
            $onLeave = Leave::where('employee_id', $employeeId)
                ->where('status', 'approved')
                ->whereDate('start_date', '<=', $date)
                ->whereDate('end_date', '>=', $date)
                ->exists();

            if ($onLeave) {
                throw ValidationException::withMessages([
                    'employee_id' => ['Selected staff member is on approved leave on this date.'],
                ]);
            }

            $empConflict = AppointmentService::where('employee_id', $employeeId)
                ->whereHas('appointment', function ($q) use ($branchId, $date, $ignoreAppointmentId) {
                    $q->where('branch_id', $branchId)
                        ->whereDate('appointment_date', $date)
                        ->whereNotIn('status', ['cancelled', 'no_show']);
                    if ($ignoreAppointmentId) {
                        $q->where('id', '!=', $ignoreAppointmentId);
                    }
                })
                ->where('start_time', '<', $endTime)
                ->where('end_time', '>', $startTime)
                ->exists();

            if ($empConflict) {
                throw ValidationException::withMessages([
                    'employee_id' => ['Double-booking prevented: staff member already has an overlapping appointment.'],
                ]);
            }
        }

        if ($roomId) {
            $roomConflict = AppointmentService::where('room_id', $roomId)
                ->whereHas('appointment', function ($q) use ($branchId, $date, $ignoreAppointmentId) {
                    $q->where('branch_id', $branchId)
                        ->whereDate('appointment_date', $date)
                        ->whereNotIn('status', ['cancelled', 'no_show']);
                    if ($ignoreAppointmentId) {
                        $q->where('id', '!=', $ignoreAppointmentId);
                    }
                })
                ->where('start_time', '<', $endTime)
                ->where('end_time', '>', $startTime)
                ->exists();

            if ($roomConflict) {
                throw ValidationException::withMessages([
                    'room_id' => ['Room conflict prevented: selected room is already booked during this time.'],
                ]);
            }
        }
    }
}
