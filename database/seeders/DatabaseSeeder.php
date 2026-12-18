<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Employee;
use App\Models\Equipment;
use App\Models\ExpenseCategory;
use App\Models\Membership;
use App\Models\Product;
use App\Models\ProductBrand;
use App\Models\ProductCategory;
use App\Models\Room;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\SessionPackage;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);

        $defaultHours = [
            'monday' => ['open' => '09:00', 'close' => '21:00', 'closed' => false],
            'tuesday' => ['open' => '09:00', 'close' => '21:00', 'closed' => false],
            'wednesday' => ['open' => '09:00', 'close' => '21:00', 'closed' => false],
            'thursday' => ['open' => '09:00', 'close' => '22:00', 'closed' => false],
            'friday' => ['open' => '10:00', 'close' => '22:00', 'closed' => false],
            'saturday' => ['open' => '09:00', 'close' => '22:00', 'closed' => false],
            'sunday' => ['open' => '10:00', 'close' => '20:00', 'closed' => false],
        ];

        $branchMain = Branch::firstOrCreate(
            ['code' => 'DXB-01'],
            [
                'name' => 'Lumiere Downtown Spa & Salon',
                'name_ar' => 'سبا وصالون لوميير وسط المدينة',
                'phone' => '+971-4-555-0101',
                'email' => 'downtown@lumierespa.local',
                'address' => 'Boulevard Plaza Tower 1, Downtown',
                'city' => 'Dubai',
                'country' => 'UAE',
                'timezone' => 'Asia/Dubai',
                'currency' => 'USD',
                'working_hours' => $defaultHours,
                'holidays' => ['2026-01-01', '2026-12-02'],
                'is_active' => true,
            ]
        );

        $branchMarina = Branch::firstOrCreate(
            ['code' => 'DXB-02'],
            [
                'name' => 'Lumiere Marina Wellness',
                'name_ar' => 'لوميير مارينا للعناية والسبا',
                'phone' => '+971-4-555-0202',
                'email' => 'marina@lumierespa.local',
                'address' => 'Marina Walk, Pier 7',
                'city' => 'Dubai',
                'country' => 'UAE',
                'timezone' => 'Asia/Dubai',
                'currency' => 'USD',
                'working_hours' => $defaultHours,
                'holidays' => ['2026-01-01'],
                'is_active' => true,
            ]
        );

        $adminPassword = env('SEED_ADMIN_PASSWORD', 'SpaAdmin@2026!');

        $superAdmin = User::firstOrCreate(
            ['email' => 'admin@lumierespa.local'],
            [
                'name' => 'Super Administrator',
                'phone' => '+971-50-000-0001',
                'branch_id' => $branchMain->id,
                'password' => Hash::make($adminPassword),
                'is_active' => true,
            ]
        );
        $superAdmin->assignRole('Super Admin');

        $manager = User::firstOrCreate(
            ['email' => 'manager@lumierespa.local'],
            [
                'name' => 'Sarah Al Mansoor',
                'phone' => '+971-50-000-0002',
                'branch_id' => $branchMain->id,
                'password' => Hash::make($adminPassword),
                'is_active' => true,
            ]
        );
        $manager->assignRole('Branch Manager');
        $manager->branches()->syncWithoutDetaching([$branchMain->id => ['is_default' => true]]);

        $receptionist = User::firstOrCreate(
            ['email' => 'reception@lumierespa.local'],
            [
                'name' => 'Maya Haddad',
                'phone' => '+971-50-000-0003',
                'branch_id' => $branchMain->id,
                'password' => Hash::make($adminPassword),
                'is_active' => true,
            ]
        );
        $receptionist->assignRole('Receptionist');
        $receptionist->branches()->syncWithoutDetaching([$branchMain->id => ['is_default' => true]]);

        $staffSpecs = [
            ['email' => 'therapist@lumierespa.local', 'name' => 'Elena Petrova', 'role' => 'Spa Therapist', 'code' => 'EMP-101', 'designation' => 'Senior Spa Therapist', 'spec' => 'Swedish & Deep Tissue Massage', 'rate' => 15, 'branch' => $branchMain->id],
            ['email' => 'stylist@lumierespa.local', 'name' => 'Lina Khoury', 'role' => 'Hair Stylist', 'code' => 'EMP-102', 'designation' => 'Master Hair Stylist', 'spec' => 'Hair Cutting & Balayage', 'rate' => 20, 'branch' => $branchMain->id],
            ['email' => 'beautician@lumierespa.local', 'name' => 'Nadia Farouk', 'role' => 'Beautician', 'code' => 'EMP-103', 'designation' => 'Lead Aesthetician', 'spec' => 'Hydrafacial & Skin Care', 'rate' => 18, 'branch' => $branchMarina->id],
        ];

        foreach ($staffSpecs as $spec) {
            $u = User::firstOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'branch_id' => $spec['branch'],
                    'password' => Hash::make($adminPassword),
                    'is_active' => true,
                ]
            );
            $u->assignRole($spec['role']);
            $u->branches()->syncWithoutDetaching([$spec['branch'] => ['is_default' => true]]);

            Employee::firstOrCreate(
                ['employee_code' => $spec['code']],
                [
                    'user_id' => $u->id,
                    'branch_id' => $spec['branch'],
                    'designation' => $spec['designation'],
                    'specialization' => $spec['spec'],
                    'skills' => [$spec['spec']],
                    'joining_date' => '2025-01-15',
                    'salary' => 2500,
                    'commission_type' => 'percentage',
                    'commission_rate' => $spec['rate'],
                    'product_commission_rate' => 10,
                    'working_hours' => $defaultHours,
                    'weekly_holidays' => ['sunday'],
                    'is_available' => true,
                    'is_active' => true,
                ]
            );
        }

        // Customer demo user for portal
        $custUser = User::firstOrCreate(
            ['email' => 'customer@lumierespa.local'],
            [
                'name' => 'Amina Al Hashimi',
                'phone' => '+971-50-111-2233',
                'branch_id' => $branchMain->id,
                'password' => Hash::make($adminPassword),
                'is_active' => true,
            ]
        );
        $custUser->assignRole('Customer');

        Customer::firstOrCreate(
            ['code' => 'CUS-1001'],
            [
                'user_id' => $custUser->id,
                'branch_id' => $branchMain->id,
                'name' => 'Amina Al Hashimi',
                'mobile' => '+971-50-111-2233',
                'email' => 'customer@lumierespa.local',
                'gender' => 'female',
                'skin_preferences' => 'Sensitive, prefers fragrance-free oils',
                'hair_preferences' => 'Medium-thick, sulfate-free shampoo',
                'loyalty_points' => 250,
                'wallet_balance' => 150.00,
                'referral_code' => 'AMINA250',
            ]
        );

        Customer::firstOrCreate(
            ['code' => 'CUS-1002'],
            [
                'branch_id' => $branchMain->id,
                'name' => 'Jessica Miller',
                'mobile' => '+971-55-987-6543',
                'email' => 'jessica.m@example.com',
                'gender' => 'female',
                'loyalty_points' => 100,
                'wallet_balance' => 0,
                'referral_code' => 'JESS100',
            ]
        );

        // Service Categories
        $categories = [
            ['Hair Cutting', 'قص الشعر', 'scissors'],
            ['Hair Styling', 'تصفيف الشعر', 'wind'],
            ['Hair Coloring', 'صبغ الشعر', 'palette'],
            ['Facial', 'العناية بالوجه', 'sparkles'],
            ['Skin Treatment', 'علاج البشرة', 'droplet'],
            ['Body Massage', 'تدليك الجسم', 'heart-pulse'],
            ['Spa Treatment', 'علاجات السبا', 'flower1'],
            ['Manicure', 'مانيكير', 'hand-index'],
            ['Pedicure', 'باديكير', 'stars'],
            ['Waxing', 'إزالة الشعر بالشمع', 'sun'],
            ['Bridal Packages', 'باقات العرائس', 'gem'],
            ['Beauty Packages', 'باقات التجميل', 'gift'],
            ['Other Custom Services', 'خدمات أخرى مخصصة', 'grid'],
        ];

        $catModels = [];
        foreach ($categories as $idx => [$name, $nameAr, $icon]) {
            $catModels[$name] = ServiceCategory::firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'name_ar' => $nameAr, 'icon' => $icon, 'sort_order' => $idx + 1, 'is_active' => true]
            );
        }

        // Services
        $servicesData = [
            ['Hair Cutting', 'Signature Women Haircut', 'قص شعر نسائي مميز', 45, 75.00, null, 5.00],
            ['Hair Styling', 'Luxury Blowout & Styling', 'سشوار وتصفيف فاخر', 45, 60.00, null, 5.00],
            ['Hair Coloring', 'Full Balayage & Gloss', 'بالياج كامل ولمعان', 150, 240.00, 215.00, 5.00],
            ['Facial', 'HydraGlow Signature Facial', 'تنظيف البشرة هيدرا جلو', 60, 140.00, null, 5.00],
            ['Body Massage', 'Swedish Relaxation Massage', 'مساج سويدي للاسترخاء', 60, 120.00, null, 5.00],
            ['Spa Treatment', 'Moroccan Hammam Ritual', 'حمام مغربي ملكي', 90, 180.00, 160.00, 5.00],
            ['Manicure', 'Gel Manicure', 'مانيكير جل', 45, 55.00, null, 5.00],
            ['Pedicure', 'Spa Pedicure', 'باديكير سبا', 60, 70.00, null, 5.00],
        ];

        $serviceModels = [];
        foreach ($servicesData as [$cat, $name, $nameAr, $dur, $price, $disc, $tax]) {
            $svc = Service::firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'category_id' => $catModels[$cat]->id,
                    'name' => $name,
                    'name_ar' => $nameAr,
                    'duration_minutes' => $dur,
                    'price' => $price,
                    'discount_price' => $disc,
                    'tax_rate' => $tax,
                    'commission_type' => 'percentage',
                    'commission_value' => 15,
                    'is_active' => true,
                ]
            );
            $svc->branches()->syncWithoutDetaching([
                $branchMain->id => ['is_available' => true],
                $branchMarina->id => ['is_available' => true],
            ]);
            $serviceModels[$name] = $svc;
        }

        // Rooms & Equipment
        $rooms = [
            [$branchMain->id, 'Serenity Massage Suite', 'R-101', 'massage'],
            [$branchMain->id, 'Radiance Facial Room', 'R-102', 'facial'],
            [$branchMain->id, 'Styling Station 1', 'H-201', 'hair_station'],
            [$branchMarina->id, 'Marina VIP Suite', 'M-101', 'vip'],
        ];
        foreach ($rooms as [$bId, $rName, $rNum, $rType]) {
            Room::firstOrCreate(
                ['branch_id' => $bId, 'room_number' => $rNum],
                ['name' => $rName, 'type' => $rType, 'capacity' => 1, 'status' => 'available', 'is_active' => true]
            );
        }

        Equipment::firstOrCreate(
            ['serial_number' => 'HF-2026-001'],
            [
                'branch_id' => $branchMain->id,
                'name' => 'HydraFacial MD System',
                'purchase_date' => '2025-06-01',
                'next_maintenance_date' => '2027-01-15',
                'status' => 'available',
            ]
        );

        // Inventory Categories, Brands, Suppliers & Products
        $pCat = ProductCategory::firstOrCreate(['slug' => 'hair-care'], ['name' => 'Hair Care', 'name_ar' => 'العناية بالشعر', 'is_active' => true]);
        $pCatSkin = ProductCategory::firstOrCreate(['slug' => 'skin-care'], ['name' => 'Skin Care', 'name_ar' => 'العناية بالبشرة', 'is_active' => true]);
        $brand = ProductBrand::firstOrCreate(['name' => 'Kerastase'], ['is_active' => true]);
        $supplier = Supplier::firstOrCreate(['name' => 'Gulf Beauty Distributors'], ['contact_person' => 'Omar Khalil', 'phone' => '+971-4-333-4455', 'email' => 'orders@gulfbeauty.local']);

        $prod1 = Product::firstOrCreate(
            ['sku' => 'KER-ELX-100'],
            [
                'category_id' => $pCat->id, 'brand_id' => $brand->id,
                'name' => 'Elixir Ultime Hair Oil 100ml', 'name_ar' => 'زيت الشعر إلكسير أولتيم',
                'barcode' => '3474636613915', 'purchase_price' => 28.00, 'selling_price' => 55.00,
                'tax_rate' => 5.00, 'min_stock_level' => 5, 'unit' => 'bottle',
            ]
        );
        $prod2 = Product::firstOrCreate(
            ['sku' => 'HYD-SRM-050'],
            [
                'category_id' => $pCatSkin->id, 'brand_id' => $brand->id,
                'name' => 'Hyaluronic Moisture Serum 50ml', 'name_ar' => 'سيروم الهيالورونيك المرطب',
                'barcode' => '3474636613999', 'purchase_price' => 32.00, 'selling_price' => 68.00,
                'tax_rate' => 5.00, 'min_stock_level' => 5, 'unit' => 'bottle',
            ]
        );
        $prod1->branches()->syncWithoutDetaching([$branchMain->id => ['stock_quantity' => 25], $branchMarina->id => ['stock_quantity' => 15]]);
        $prod2->branches()->syncWithoutDetaching([$branchMain->id => ['stock_quantity' => 18], $branchMarina->id => ['stock_quantity' => 10]]);

        // Memberships & Session Packages
        Membership::firstOrCreate(['name' => 'Gold Monthly VIP'], ['name_ar' => 'عضوية ذهبية شهرية', 'duration_type' => 'monthly', 'duration_days' => 30, 'price' => 199.00, 'discount_percentage' => 15.00, 'benefits' => ['15% off all services', 'Priority booking']]);
        Membership::firstOrCreate(['name' => 'Platinum Annual'], ['name_ar' => 'عضوية بلاتينية سنوية', 'duration_type' => 'annual', 'duration_days' => 365, 'price' => 1899.00, 'discount_percentage' => 25.00, 'benefits' => ['25% off all services', 'Complimentary birthday facial']]);

        SessionPackage::firstOrCreate(
            ['name' => '5x Swedish Massage Bundle'],
            ['name_ar' => 'باقة 5 جلسات مساج سويدي', 'service_id' => $serviceModels['Swedish Relaxation Massage']->id, 'total_sessions' => 5, 'price' => 500.00, 'validity_days' => 180]
        );

        Coupon::firstOrCreate(
            ['code' => 'WELCOME15'],
            ['name' => 'Welcome 15% Off', 'discount_type' => 'percentage', 'discount_value' => 15, 'min_purchase_amount' => 50, 'applies_to' => 'all', 'is_active' => true]
        );

        // Expense Categories
        $expCats = [
            ['Rent', 'الإيجار'], ['Electricity', 'الكهرباء'], ['Water', 'المياه'],
            ['Salary', 'الرواتب'], ['Marketing', 'التسويق'], ['Maintenance', 'الصيانة'],
            ['Equipment', 'المعدات'], ['Supplies', 'المستلزمات'], ['Other Expenses', 'مصاريف أخرى'],
        ];
        foreach ($expCats as [$eName, $eAr]) {
            ExpenseCategory::firstOrCreate(['name' => $eName], ['name_ar' => $eAr, 'is_active' => true]);
        }

        // Default System Settings
        $defaults = [
            ['general', 'business_name', 'Lumiere Spa & Salon'],
            ['general', 'business_phone', '+971-4-555-0101'],
            ['general', 'business_address', 'Boulevard Plaza Tower 1, Downtown Dubai'],
            ['general', 'currency', 'USD'],
            ['general', 'currency_symbol', '$'],
            ['general', 'timezone', 'Asia/Dubai'],
            ['general', 'date_format', 'Y-m-d'],
            ['general', 'time_format', 'H:i'],
            ['general', 'default_tax_rate', '5'],
            ['general', 'default_locale', 'en'],
            ['invoice', 'prefix', 'INV-'],
            ['invoice', 'default_print_type', 'thermal_80mm'],
            ['invoice', 'footer_note', 'Thank you for visiting Lumiere Spa & Salon!'],
            ['loyalty', 'points_per_currency', '1'],
            ['loyalty', 'point_redeem_value', '0.05'],
            ['appointment', 'cancellation_hours_notice', '12'],
        ];
        foreach ($defaults as [$grp, $k, $v]) {
            Setting::setValue($grp, $k, $v);
        }
    }
}
