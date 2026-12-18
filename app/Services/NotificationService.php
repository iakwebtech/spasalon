<?php

namespace App\Services;

use App\Models\NotificationLog;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public function send(string $channel, string $recipient, string $event, string $subject, string $message, ?int $branchId = null): NotificationLog
    {
        $log = NotificationLog::create([
            'branch_id' => $branchId,
            'channel' => $channel,
            'event' => $event,
            'subject' => $subject,
            'message' => $message,
            'status' => 'queued',
        ]);

        try {
            if ($channel === 'email') {
                Mail::raw($message, function ($m) use ($recipient, $subject) {
                    $m->to($recipient)->subject($subject);
                });
            } elseif ($channel === 'whatsapp') {
                $token = Setting::getValue('notifications', 'whatsapp_token', null, $branchId);
                $phoneId = Setting::getValue('notifications', 'whatsapp_phone_id', null, $branchId);
                if ($token && $phoneId) {
                    Http::withToken($token)->post("https://graph.facebook.com/v19.0/{$phoneId}/messages", [
                        'messaging_product' => 'whatsapp',
                        'to' => $recipient,
                        'type' => 'text',
                        'text' => ['body' => $message],
                    ]);
                } else {
                    Log::info("WhatsApp fallback log to {$recipient}: {$message}");
                }
            } elseif ($channel === 'sms') {
                $smsEndpoint = Setting::getValue('notifications', 'sms_endpoint', null, $branchId);
                $smsKey = Setting::getValue('notifications', 'sms_api_key', null, $branchId);
                if ($smsEndpoint && $smsKey) {
                    Http::withToken($smsKey)->post($smsEndpoint, ['to' => $recipient, 'message' => $message]);
                } else {
                    Log::info("SMS fallback log to {$recipient}: {$message}");
                }
            }

            $log->update(['status' => 'sent', 'sent_at' => now()]);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'error_message' => $e->getMessage()]);
        }

        return $log;
    }
}
