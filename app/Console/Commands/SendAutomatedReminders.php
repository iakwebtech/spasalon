<?php

namespace App\Console\Commands;

use App\Models\Appointment;
use App\Models\Customer;
use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendAutomatedReminders extends Command
{
    protected $signature = 'spa:send-reminders';
    protected $description = 'Send automated appointment reminders and birthday wishes';

    public function handle(NotificationService $notifications): int
    {
        $tomorrow = now()->addDay()->toDateString();
        $appointments = Appointment::with('customer')
            ->whereDate('appointment_date', $tomorrow)
            ->whereIn('status', ['pending', 'confirmed'])
            ->get();

        foreach ($appointments as $apt) {
            if ($apt->customer?->email) {
                $notifications->send(
                    'email',
                    $apt->customer->email,
                    'appointment_reminder',
                    'Appointment Reminder - Lumiere Spa',
                    "Dear {$apt->customer->name}, reminder of your appointment ({$apt->booking_code}) tomorrow at {$apt->start_time}.",
                    $apt->branch_id
                );
            }
        }

        $birthdayCustomers = Customer::whereMonth('date_of_birth', now()->month)
            ->whereDay('date_of_birth', now()->day)
            ->whereNotNull('email')
            ->get();

        foreach ($birthdayCustomers as $cust) {
            $notifications->send(
                'email',
                $cust->email,
                'birthday_wish',
                'Happy Birthday from Lumiere Spa!',
                "Happy Birthday {$cust->name}! Enjoy a special birthday treat on your next visit.",
                $cust->branch_id
            );
        }

        $this->info("Processed {$appointments->count()} appointment reminders and {$birthdayCustomers->count()} birthday wishes.");

        return self::SUCCESS;
    }
}
