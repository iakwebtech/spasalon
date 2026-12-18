<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('spa:send-reminders')->dailyAt('09:00');
