<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function logs(Request $request): JsonResponse
    {
        return response()->json(NotificationLog::orderByDesc('id')->paginate(30));
    }

    public function sendTest(Request $request, NotificationService $service): JsonResponse
    {
        $data = $request->validate([
            'channel' => ['required', 'in:email,sms,whatsapp'],
            'recipient' => ['required', 'string'],
            'subject' => ['nullable', 'string'],
            'message' => ['required', 'string'],
            'branch_id' => ['nullable', 'exists:branches,id'],
        ]);

        $log = $service->send(
            $data['channel'],
            $data['recipient'],
            'manual_test',
            $data['subject'] ?? 'Lumiere Spa Notification',
            $data['message'],
            $data['branch_id'] ?? null
        );

        return response()->json($log);
    }
}
