<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'Your account is deactivated.'], 403);
        }

        $user->update(['last_login_at' => now()]);
        $token = $user->createToken('spa-api-token')->plainTextToken;

        AuditLog::record('auth.login', $user, null, ['email' => $user->email], $user->branch_id);

        return response()->json([
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'gender' => ['nullable', 'in:female,male,other'],
        ]);

        $result = DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'branch_id' => $data['branch_id'] ?? null,
                'password' => Hash::make($data['password']),
                'is_active' => true,
            ]);

            $user->assignRole('Customer');

            Customer::create([
                'user_id' => $user->id,
                'branch_id' => $data['branch_id'] ?? null,
                'code' => 'CUS-'.strtoupper(Str::random(6)),
                'name' => $data['name'],
                'mobile' => $data['phone'],
                'email' => $data['email'],
                'gender' => $data['gender'] ?? 'female',
                'referral_code' => strtoupper(Str::random(8)),
            ]);

            $token = $user->createToken('spa-portal-token')->plainTextToken;

            return ['user' => $user, 'token' => $token];
        });

        return response()->json([
            'token' => $result['token'],
            'user' => $this->formatUser($result['user']),
        ], 201);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->formatUser($request->user()),
        ]);
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        $data = $request->validate([
            'locale' => ['nullable', 'in:en,ar'],
            'theme' => ['nullable', 'in:light,dark'],
            'printer_preference' => ['nullable', 'array'],
            'name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);

        $user = $request->user();
        $user->update(array_filter($data, fn ($v) => $v !== null));

        return response()->json(['user' => $this->formatUser($user->fresh())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }

    protected function formatUser(User $user): array
    {
        $user->loadMissing(['branch', 'branches', 'employee', 'customer']);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'branch_id' => $user->branch_id,
            'branch' => $user->branch,
            'accessible_branch_ids' => $user->accessibleBranchIds(),
            'locale' => $user->locale,
            'theme' => $user->theme,
            'printer_preference' => $user->printer_preference,
            'roles' => $user->getRoleNames()->values(),
            'permissions' => $user->getAllPermissions()->pluck('name')->values(),
            'employee' => $user->employee,
            'customer' => $user->customer,
        ];
    }
}
