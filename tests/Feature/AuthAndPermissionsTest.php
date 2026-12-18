<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthAndPermissionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_user_can_login_and_fetch_profile(): void
    {
        $branch = Branch::create(['name' => 'Main', 'code' => 'B1']);
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin@test.local',
            'branch_id' => $branch->id,
            'password' => Hash::make('Secret@123'),
            'is_active' => true,
        ]);
        $user->assignRole('Super Admin');

        $res = $this->postJson('/api/auth/login', [
            'email' => 'admin@test.local',
            'password' => 'Secret@123',
        ]);

        $res->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'email', 'roles', 'permissions']]);
    }

    public function test_customer_can_register_via_portal(): void
    {
        $res = $this->postJson('/api/auth/register', [
            'name' => 'Nora Client',
            'email' => 'nora@test.local',
            'phone' => '+971501234567',
            'password' => 'Password@123',
            'password_confirmation' => 'Password@123',
        ]);

        $res->assertCreated();
        $this->assertDatabaseHas('customers', ['email' => 'nora@test.local']);
    }

    public function test_branch_manager_cannot_access_unauthorized_branch(): void
    {
        $b1 = Branch::create(['name' => 'Branch 1', 'code' => 'B1']);
        $b2 = Branch::create(['name' => 'Branch 2', 'code' => 'B2']);

        $manager = User::create([
            'name' => 'Manager 1',
            'email' => 'm1@test.local',
            'branch_id' => $b1->id,
            'password' => Hash::make('Secret@123'),
            'is_active' => true,
        ]);
        $manager->assignRole('Branch Manager');
        $manager->branches()->sync([$b1->id => ['is_default' => true]]);

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/branches/'.$b2->id)
            ->assertForbidden();

        $this->actingAs($manager, 'sanctum')
            ->getJson('/api/branches/'.$b1->id)
            ->assertOk();
    }
}
