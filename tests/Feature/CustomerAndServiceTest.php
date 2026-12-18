<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CustomerAndServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_receptionist_can_create_customer_but_sensitive_notes_are_hidden(): void
    {
        $branch = Branch::create(['name' => 'Main', 'code' => 'B1']);
        $receptionist = User::create([
            'name' => 'Reception',
            'email' => 'rec@test.local',
            'branch_id' => $branch->id,
            'password' => Hash::make('Secret@123'),
            'is_active' => true,
        ]);
        $receptionist->assignRole('Receptionist');

        $createRes = $this->actingAs($receptionist, 'sanctum')->postJson('/api/customers', [
            'branch_id' => $branch->id,
            'name' => 'Sara Ali',
            'mobile' => '+971509998877',
            'allergies' => 'Lavender oil allergy',
        ]);
        $createRes->assertCreated();

        $customerId = $createRes->json('id');
        $showRes = $this->actingAs($receptionist, 'sanctum')->getJson("/api/customers/{$customerId}");
        $showRes->assertOk()->assertJsonMissing(['allergies' => 'Lavender oil allergy']);
    }

    public function test_super_admin_can_view_sensitive_customer_info_and_export(): void
    {
        $branch = Branch::create(['name' => 'Main', 'code' => 'B1']);
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.local',
            'branch_id' => $branch->id,
            'password' => Hash::make('Secret@123'),
            'is_active' => true,
        ]);
        $admin->assignRole('Super Admin');

        $customer = Customer::create([
            'branch_id' => $branch->id,
            'code' => 'CUS-900',
            'name' => 'Layla',
            'mobile' => '0501112222',
            'allergies' => 'Nut oil',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson("/api/customers/{$customer->id}")
            ->assertOk()
            ->assertJsonFragment(['allergies' => 'Nut oil']);

        $this->actingAs($admin, 'sanctum')
            ->get('/api/customers/export/excel')
            ->assertOk();
    }
}
