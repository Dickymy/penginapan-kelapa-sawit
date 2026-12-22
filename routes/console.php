<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('booking:expire-pending')->everyMinute()->withoutOverlapping();
Schedule::command('booking:auto-complete')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('booking:send-payment-reminders')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('payment:reconcile')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('loyalty:expire-points')->daily()->withoutOverlapping();
Schedule::command('booking:send-checkin-reminders --scheduled')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('booking:send-post-checkout-emails --scheduled')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('admin:send-review-digest --scheduled')->everyFifteenMinutes()->withoutOverlapping();
