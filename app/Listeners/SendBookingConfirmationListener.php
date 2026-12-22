<?php

namespace App\Listeners;

use App\Events\BookingCreated;

class SendBookingConfirmationListener
{
    /**
     * Intentionally does not send an immediate email on pending booking creation.
     *
     * Guests receive a single payment reminder (~15 minutes later if still unpaid)
     * and one comprehensive confirmation email once payment succeeds, avoiding
     * redundant emails in the guest's inbox.
     */
    public function handle(BookingCreated $event): void
    {
        // No-op by design.
    }
}
