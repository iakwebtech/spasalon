<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Customer;
use App\Models\CustomerMembership;
use App\Models\CustomerPackage;
use App\Models\LoyaltyTransaction;
use App\Models\Membership;
use App\Models\PackageSessionUsage;
use App\Models\SessionPackage;
use App\Models\WalletTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MembershipLoyaltyController extends Controller
{
    public function memberships(): JsonResponse
    {
        return response()->json(Membership::orderBy('price')->get());
    }

    public function storeMembership(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'duration_type' => ['required', 'in:monthly,quarterly,annual,vip'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'price' => ['required', 'numeric', 'min:0'],
            'discount_percentage' => ['numeric', 'min:0', 'max:100'],
            'benefits' => ['nullable', 'array'],
        ]);

        return response()->json(Membership::create($data), 201);
    }

    public function assignMembership(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'membership_id' => ['required', 'exists:memberships,id'],
            'branch_id' => ['required', 'exists:branches,id'],
        ]);

        $membership = Membership::findOrFail($data['membership_id']);
        $start = now()->toDateString();
        $end = now()->addDays($membership->duration_days)->toDateString();

        $cm = CustomerMembership::create([
            'customer_id' => $data['customer_id'],
            'membership_id' => $membership->id,
            'branch_id' => $data['branch_id'],
            'start_date' => $start,
            'end_date' => $end,
            'price_paid' => $membership->price,
            'status' => 'active',
        ]);

        return response()->json($cm->load(['membership', 'customer']), 201);
    }

    public function packages(): JsonResponse
    {
        return response()->json(SessionPackage::with('service:id,name,name_ar,price')->orderBy('name')->get());
    }

    public function storePackage(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'service_id' => ['required', 'exists:services,id'],
            'total_sessions' => ['required', 'integer', 'min:1'],
            'price' => ['required', 'numeric', 'min:0'],
            'validity_days' => ['required', 'integer', 'min:1'],
        ]);

        return response()->json(SessionPackage::create($data)->load('service'), 201);
    }

    public function assignPackage(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'package_id' => ['required', 'exists:session_packages,id'],
            'branch_id' => ['required', 'exists:branches,id'],
        ]);

        $pkg = SessionPackage::findOrFail($data['package_id']);

        $cp = CustomerPackage::create([
            'customer_id' => $data['customer_id'],
            'package_id' => $pkg->id,
            'branch_id' => $data['branch_id'],
            'purchase_date' => now()->toDateString(),
            'expiry_date' => now()->addDays($pkg->validity_days)->toDateString(),
            'total_sessions' => $pkg->total_sessions,
            'remaining_sessions' => $pkg->total_sessions,
            'price_paid' => $pkg->price,
            'status' => 'active',
        ]);

        return response()->json($cp->load(['package.service', 'customer']), 201);
    }

    public function deductPackageSession(Request $request, CustomerPackage $customerPackage): JsonResponse
    {
        $data = $request->validate([
            'appointment_id' => ['nullable', 'exists:appointments,id'],
            'sessions_used' => ['integer', 'min:1'],
            'notes' => ['nullable', 'string'],
        ]);

        $usedCount = (int) ($data['sessions_used'] ?? 1);

        DB::transaction(function () use ($customerPackage, $usedCount, $data) {
            $pkg = CustomerPackage::lockForUpdate()->findOrFail($customerPackage->id);

            if ($pkg->expiry_date->endOfDay()->lt(now())) {
                $pkg->update(['status' => 'expired']);
                throw ValidationException::withMessages(['package' => ['Cannot use an expired package.']]);
            }

            if ($pkg->status !== 'active' || $pkg->remaining_sessions < $usedCount) {
                throw ValidationException::withMessages(['package' => ['Insufficient remaining sessions in this package.']]);
            }

            $pkg->decrement('remaining_sessions', $usedCount);
            if ($pkg->remaining_sessions <= 0) {
                $pkg->update(['status' => 'exhausted']);
            }

            PackageSessionUsage::create([
                'customer_package_id' => $pkg->id,
                'appointment_id' => $data['appointment_id'] ?? null,
                'sessions_used' => $usedCount,
                'used_at' => now(),
                'notes' => $data['notes'] ?? null,
            ]);
        });

        return response()->json($customerPackage->fresh(['package.service', 'usages']));
    }

    public function rechargeWallet(Request $request, Customer $customer): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_method' => ['required', 'in:cash,card,bank_transfer,online'],
            'reference' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
        ]);

        $tx = DB::transaction(function () use ($customer, $data, $request) {
            $cust = Customer::lockForUpdate()->findOrFail($customer->id);
            $cust->increment('wallet_balance', (float) $data['amount']);

            return WalletTransaction::create([
                'customer_id' => $cust->id,
                'type' => 'recharge',
                'amount' => (float) $data['amount'],
                'balance_after' => $cust->wallet_balance,
                'payment_method' => $data['payment_method'],
                'reference' => $data['reference'] ?? null,
                'description' => $data['description'] ?? 'Wallet recharge',
                'created_by' => $request->user()->id,
            ]);
        });

        return response()->json(['transaction' => $tx, 'wallet_balance' => $customer->fresh()->wallet_balance], 201);
    }

    public function awardLoyalty(Request $request, Customer $customer): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:referral,birthday,promotional'],
            'points' => ['required', 'integer', 'min:1'],
            'description' => ['nullable', 'string'],
        ]);

        $tx = DB::transaction(function () use ($customer, $data, $request) {
            $cust = Customer::lockForUpdate()->findOrFail($customer->id);
            $cust->increment('loyalty_points', $data['points']);

            return LoyaltyTransaction::create([
                'customer_id' => $cust->id,
                'type' => $data['type'],
                'points' => $data['points'],
                'balance_after' => $cust->loyalty_points,
                'description' => $data['description'] ?? ucfirst($data['type']).' reward',
                'created_by' => $request->user()->id,
            ]);
        });

        return response()->json(['transaction' => $tx, 'loyalty_points' => $customer->fresh()->loyalty_points], 201);
    }

    public function coupons(): JsonResponse
    {
        return response()->json(Coupon::with('branch:id,name')->orderByDesc('id')->get());
    }

    public function storeCoupon(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['nullable', 'exists:branches,id'],
            'code' => ['required', 'string', 'max:40', 'unique:coupons,code'],
            'name' => ['required', 'string', 'max:255'],
            'discount_type' => ['required', 'in:percentage,fixed'],
            'discount_value' => ['required', 'numeric', 'min:0.01'],
            'min_purchase_amount' => ['numeric', 'min:0'],
            'max_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'applies_to' => ['in:all,services,products'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
        ]);
        $data['code'] = strtoupper(trim($data['code']));

        return response()->json(Coupon::create($data), 201);
    }

    public function validateCoupon(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string'],
            'amount' => ['required', 'numeric', 'min:0'],
            'branch_id' => ['nullable', 'integer'],
        ]);

        $coupon = Coupon::where('code', strtoupper(trim($data['code'])))->first();
        if (! $coupon || ! $coupon->isValidForAmount((float) $data['amount'], $data['branch_id'] ?? null)) {
            return response()->json(['valid' => false, 'message' => 'Invalid or expired coupon.'], 422);
        }

        return response()->json([
            'valid' => true,
            'coupon' => $coupon,
            'discount_amount' => $coupon->calculateDiscount((float) $data['amount']),
        ]);
    }
}
