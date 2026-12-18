<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\CustomerPackage;
use App\Models\Employee;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SessionPackage;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PosAndFinancialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_pos_checkout_calculates_server_totals_deducts_stock_and_wallet_creates_commission_and_refunds(): void
    {
        $branch = Branch::create(['name' => 'Main', 'code' => 'B1']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'branch_id' => $branch->id, 'password' => Hash::make('Secret@123')]);
        $admin->assignRole('Super Admin');

        $staffUser = User::create(['name' => 'Stylist', 'email' => 's@test.local', 'branch_id' => $branch->id, 'password' => Hash::make('Secret@123')]);
        $employee = Employee::create([
            'user_id' => $staffUser->id, 'branch_id' => $branch->id,
            'employee_code' => 'EMP-1', 'designation' => 'Stylist',
            'commission_type' => 'percentage', 'commission_rate' => 10, 'product_commission_rate' => 5,
        ]);

        $cat = ServiceCategory::create(['name' => 'Hair', 'slug' => 'hair']);
        $service = Service::create([
            'category_id' => $cat->id, 'name' => 'Haircut', 'slug' => 'haircut',
            'duration_minutes' => 45, 'price' => 100.00, 'tax_rate' => 5.00,
        ]);

        $pCat = ProductCategory::create(['name' => 'Care', 'slug' => 'care']);
        $product = Product::create([
            'category_id' => $pCat->id, 'name' => 'Hair Serum', 'sku' => 'SKU-1',
            'purchase_price' => 20.00, 'selling_price' => 50.00, 'tax_rate' => 5.00,
        ]);
        $product->branches()->attach($branch->id, ['stock_quantity' => 10]);

        $customer = Customer::create([
            'branch_id' => $branch->id, 'code' => 'C1', 'name' => 'VIP Client',
            'mobile' => '0500000001', 'wallet_balance' => 100.00,
        ]);

        Coupon::create([
            'code' => 'SAVE10', 'name' => '10 Off', 'discount_type' => 'fixed',
            'discount_value' => 10.00, 'min_purchase_amount' => 50, 'is_active' => true,
        ]);

        // Attempt to tamper unit_price on frontend -> backend must ignore and use DB prices (100 + 50 = 150)
        // Tax: 5% of 100 (5.00) + 5% of 50 (2.50) = 7.50
        // Coupon: -10.00 => Grand total = 150 - 10 + 7.50 = 147.50
        $res = $this->actingAs($admin, 'sanctum')->postJson('/api/pos/invoices', [
            'branch_id' => $branch->id,
            'customer_id' => $customer->id,
            'coupon_code' => 'SAVE10',
            'items' => [
                ['item_type' => 'service', 'item_id' => $service->id, 'quantity' => 1, 'unit_price' => 1.00, 'employee_id' => $employee->id],
                ['item_type' => 'product', 'item_id' => $product->id, 'quantity' => 2, 'unit_price' => 1.00, 'employee_id' => $employee->id],
            ],
            'payments' => [
                ['payment_method' => 'wallet', 'amount' => 100.00],
                ['payment_method' => 'cash', 'amount' => 100.00],
            ],
        ]);

        $res->assertCreated();
        // 100 + (50*2) = 200 subtotal; tax = 5 + 5 = 10; coupon = -10 => total = 200.00
        $this->assertEquals(200.00, (float) $res->json('total_amount'));
        $this->assertEquals('paid', $res->json('status'));

        // Stock deducted from 10 to 8
        $this->assertEquals(8, (float) $product->branches()->first()->pivot->stock_quantity);
        // Wallet deducted from 100 to 0
        $this->assertEquals(0, (float) $customer->fresh()->wallet_balance);
        // Commissions created for service & product
        $this->assertDatabaseHas('employee_commissions', ['employee_id' => $employee->id, 'invoice_id' => $res->json('id')]);

        // Refund to wallet
        $invoiceId = $res->json('id');
        $this->actingAs($admin, 'sanctum')->postJson("/api/pos/invoices/{$invoiceId}/refund", [
            'amount' => 50.00,
            'refund_method' => 'wallet',
            'reason' => 'Partial service refund',
        ])->assertCreated();

        $this->assertEquals(50.00, (float) $customer->fresh()->wallet_balance);

        // Accounting summary reflects sales
        $this->actingAs($admin, 'sanctum')->getJson('/api/accounting/summary')
            ->assertOk()
            ->assertJsonPath('profit_and_loss.refunds', 50);
    }

    public function test_expired_package_cannot_be_deducted(): void
    {
        $branch = Branch::create(['name' => 'Main', 'code' => 'B1']);
        $admin = User::create(['name' => 'Admin', 'email' => 'admin@test.local', 'branch_id' => $branch->id, 'password' => Hash::make('Secret@123')]);
        $admin->assignRole('Super Admin');

        $cat = ServiceCategory::create(['name' => 'Spa', 'slug' => 'spa']);
        $service = Service::create(['category_id' => $cat->id, 'name' => 'Facial', 'slug' => 'facial', 'duration_minutes' => 60, 'price' => 120]);
        $pkg = SessionPackage::create(['name' => '5x Facial', 'service_id' => $service->id, 'total_sessions' => 5, 'price' => 500, 'validity_days' => 90]);
        $customer = Customer::create(['branch_id' => $branch->id, 'code' => 'C2', 'name' => 'Client', 'mobile' => '0502223333']);

        $expired = CustomerPackage::create([
            'customer_id' => $customer->id,
            'package_id' => $pkg->id,
            'branch_id' => $branch->id,
            'purchase_date' => now()->subDays(100)->toDateString(),
            'expiry_date' => now()->subDay()->toDateString(),
            'total_sessions' => 5,
            'remaining_sessions' => 3,
            'price_paid' => 500,
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'sanctum')
            ->postJson("/api/customer-packages/{$expired->id}/deduct", ['sessions_used' => 1])
            ->assertStatus(422);
    }
}
