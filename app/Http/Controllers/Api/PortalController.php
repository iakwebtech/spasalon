<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AppointmentService;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Service;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PortalController extends Controller
{
    public function branches(): JsonResponse
    {
        return response()->json(Branch::where('is_active', true)->orderBy('name')->get(['id', 'name', 'name_ar', 'address', 'city', 'phone', 'working_hours']));
    }

    public function services(Request $request): JsonResponse
    {
        $query = Service::with('category:id,name,name_ar')
            ->where('is_active', true);

        if ($request->filled('branch_id')) {
            $bId = (int) $request->branch_id;
            $query->whereHas('branches', fn ($q) => $q->where('branch_id', $bId)->where('is_available', true));
        }

        return response()->json($query->orderBy('name')->get());
    }

    public function employees(Request $request): JsonResponse
    {
        $query = Employee::with('user:id,name')
            ->where('is_active', true)
            ->where('is_available', true);

        if ($request->filled('branch_id')) {
            $query->where('branch_id', (int) $request->branch_id);
        }

        return response()->json($query->get(['id', 'user_id', 'branch_id', 'designation', 'specialization']));
    }

    public function availableSlots(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'date' => ['required', 'date'],
            'service_id' => ['required', 'exists:services,id'],
            'employee_id' => ['nullable', 'exists:employees,id'],
        ]);

        $service = Service::findOrFail($data['service_id']);
        $duration = (int) $service->duration_minutes;
        $date = $data['date'];

        $slots = [];
        $start = Carbon::parse($date.' 09:00');
        $end = Carbon::parse($date.' 20:00');

        while ($start->copy()->addMinutes($duration)->lte($end)) {
            $slotStart = $start->format('H:i:s');
            $slotEnd = $start->copy()->addMinutes($duration)->format('H:i:s');

            $conflict = false;
            if (! empty($data['employee_id'])) {
                $conflict = AppointmentService::where('employee_id', (int) $data['employee_id'])
                    ->whereHas('appointment', fn ($q) => $q->where('branch_id', $data['branch_id'])->whereDate('appointment_date', $date)->whereNotIn('status', ['cancelled', 'no_show']))
                    ->where('start_time', '<', $slotEnd)
                    ->where('end_time', '>', $slotStart)
                    ->exists();
            }

            if (! $conflict) {
                $slots[] = $start->format('H:i');
            }
            $start->addMinutes(30);
        }

        return response()->json($slots);
    }

    public function myProfile(Request $request): JsonResponse
    {
        $customer = $this->resolveCustomer($request);
        $customer->load(['activeMembership.membership', 'packages.package.service', 'loyaltyTransactions', 'walletTransactions']);

        return response()->json($customer);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $customer = $this->resolveCustomer($request);
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'mobile' => ['sometimes', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'skin_preferences' => ['nullable', 'string'],
            'hair_preferences' => ['nullable', 'string'],
        ]);
        $customer->update($data);
        if (isset($data['name'])) {
            $request->user()->update(['name' => $data['name']]);
        }

        return response()->json($customer->fresh());
    }

    public function myAppointments(Request $request): JsonResponse
    {
        $customer = $this->resolveCustomer($request);
        $appointments = Appointment::with(['branch:id,name', 'services.service:id,name,name_ar,duration_minutes', 'services.employee.user:id,name'])
            ->where('customer_id', $customer->id)
            ->orderByDesc('appointment_date')
            ->orderByDesc('start_time')
            ->get();

        return response()->json($appointments);
    }

    public function bookAppointment(Request $request): JsonResponse
    {
        $customer = $this->resolveCustomer($request);
        $data = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'appointment_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'notes' => ['nullable', 'string'],
            'services' => ['required', 'array', 'min:1'],
            'services.*.service_id' => ['required', 'exists:services,id'],
            'services.*.employee_id' => ['nullable', 'exists:employees,id'],
        ]);

        $data['customer_id'] = $customer->id;
        $data['booking_type'] = 'online';

        $aptController = app(AppointmentController::class);
        $appointment = DB::transaction(fn () => $aptController->createAppointmentRecord($data, $request->user()->id));

        return response()->json($appointment->load(['branch', 'services.service', 'services.employee.user']), 201);
    }

    public function cancelAppointment(Request $request, Appointment $appointment): JsonResponse
    {
        $customer = $this->resolveCustomer($request);
        if ($appointment->customer_id !== $customer->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $noticeHours = (int) Setting::getValue('appointment', 'cancellation_hours_notice', 12);
        $aptStart = Carbon::parse($appointment->appointment_date->format('Y-m-d').' '.$appointment->start_time);
        if (now()->diffInHours($aptStart, false) < $noticeHours) {
            return response()->json(['message' => "Cancellations require at least {$noticeHours} hours notice."], 422);
        }

        $appointment->update([
            'status' => 'cancelled',
            'cancellation_reason' => 'Cancelled by customer via portal',
            'cancelled_at' => now(),
        ]);

        return response()->json($appointment);
    }

    public function myInvoices(Request $request): JsonResponse
    {
        $customer = $this->resolveCustomer($request);

        return response()->json($customer->invoices()->with(['branch:id,name', 'items', 'payments'])->orderByDesc('id')->get());
    }

    protected function resolveCustomer(Request $request): Customer
    {
        $user = $request->user();

        return Customer::firstOrCreate(
            ['user_id' => $user->id],
            [
                'branch_id' => $user->branch_id,
                'code' => 'CUS-'.strtoupper(substr(uniqid(), -6)),
                'name' => $user->name,
                'mobile' => $user->phone ?? 'N/A',
                'email' => $user->email,
            ]
        );
    }
}
