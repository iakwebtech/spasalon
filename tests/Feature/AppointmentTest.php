<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Room;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AppointmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_appointment_booking_prevents_employee_and_room_double_booking(): void
    {
        $branch = Branch::create(['name' => 'Main', 'code' => 'B1']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'branch_id' => $branch->id, 'password' => Hash::make('Secret@123')]);
        $admin->assignRole('Super Admin');

        $staffUser = User::create(['name' => 'Therapist', 'email' => 't@test.local', 'branch_id' => $branch->id, 'password' => Hash::make('Secret@123')]);
        $employee = Employee::create([
            'user_id' => $staffUser->id, 'branch_id' => $branch->id,
            'employee_code' => 'EMP-1', 'designation' => 'Therapist',
        ]);

        $room = Room::create(['branch_id' => $branch->id, 'name' => 'Room 1', 'room_number' => 'R1', 'type' => 'massage']);
        $cat = ServiceCategory::create(['name' => 'Massage', 'slug' => 'massage']);
        $service = Service::create([
            'category_id' => $cat->id, 'name' => 'Swedish Massage', 'slug' => 'swedish',
            'duration_minutes' => 60, 'price' => 100, 'tax_rate' => 5,
        ]);

        $cust1 = Customer::create(['branch_id' => $branch->id, 'code' => 'C1', 'name' => 'Cust 1', 'mobile' => '111']);
        $cust2 = Customer::create(['branch_id' => $branch->id, 'code' => 'C2', 'name' => 'Cust 2', 'mobile' => '222']);

        $date = now()->addDays(2)->toDateString();

        // First booking succeeds
        $this->actingAs($admin, 'sanctum')->postJson('/api/appointments', [
            'branch_id' => $branch->id,
            'customer_id' => $cust1->id,
            'booking_type' => 'scheduled',
            'appointment_date' => $date,
            'start_time' => '10:00',
            'services' => [['service_id' => $service->id, 'employee_id' => $employee->id, 'room_id' => $room->id]],
        ])->assertCreated();

        // Overlapping booking for same employee fails
        $this->actingAs($admin, 'sanctum')->postJson('/api/appointments', [
            'branch_id' => $branch->id,
            'customer_id' => $cust2->id,
            'booking_type' => 'scheduled',
            'appointment_date' => $date,
            'start_time' => '10:30',
            'services' => [['service_id' => $service->id, 'employee_id' => $employee->id]],
        ])->assertStatus(422)->assertJsonValidationErrors(['employee_id']);

        // Overlapping booking for same room fails
        $this->actingAs($admin, 'sanctum')->postJson('/api/appointments', [
            'branch_id' => $branch->id,
            'customer_id' => $cust2->id,
            'booking_type' => 'scheduled',
            'appointment_date' => $date,
            'start_time' => '10:30',
            'services' => [['service_id' => $service->id, 'room_id' => $room->id]],
        ])->assertStatus(422)->assertJsonValidationErrors(['room_id']);
    }
}
