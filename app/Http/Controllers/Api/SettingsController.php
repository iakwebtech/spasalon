<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $branchId = $request->filled('branch_id') ? (int) $request->branch_id : null;
        $settings = Setting::where('branch_id', $branchId)->get()->groupBy('group_name')->map(function ($group) {
            return $group->mapWithKeys(function ($item) {
                $val = $item->is_encrypted && $item->value ? '********' : $item->value;

                return [$item->key_name => $val];
            });
        });

        return response()->json($settings);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['nullable', 'exists:branches,id'],
            'group_name' => ['required', 'string', 'max:60'],
            'settings' => ['required', 'array'],
        ]);

        $sensitiveKeys = ['api_key', 'api_secret', 'smtp_password', 'whatsapp_token', 'sms_api_key', 'stripe_secret'];
        $branchId = $data['branch_id'] ?? null;

        foreach ($data['settings'] as $key => $value) {
            if ($value === '********') {
                continue;
            }
            $encrypt = in_array($key, $sensitiveKeys, true);
            Setting::setValue($data['group_name'], $key, $value, $branchId, $encrypt);
        }

        AuditLog::record('settings.updated', null, null, ['group' => $data['group_name']], $branchId);

        return response()->json(['message' => 'Settings saved successfully.']);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $logs = AuditLog::with('user:id,name,email')
            ->orderByDesc('id')
            ->paginate(30);

        return response()->json($logs);
    }
}
