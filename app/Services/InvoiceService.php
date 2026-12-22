<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\DocumentSequence;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function isEligible(Booking $booking): bool
    {
        return in_array($booking->payment_status->value, [\App\Enums\PaymentStatus::Paid->value, \App\Enums\PaymentStatus::Refunded->value, \App\Enums\PaymentStatus::PartialRefund->value])
            && in_array($booking->status->value, [\App\Enums\BookingStatus::Confirmed->value, \App\Enums\BookingStatus::CheckedIn->value, \App\Enums\BookingStatus::CheckedOut->value, \App\Enums\BookingStatus::Completed->value]);
    }

    public function generateInvoiceNumber(Booking $booking): string
    {
        if ($booking->invoice_number) {
            return $booking->invoice_number;
        }

        $number = DB::transaction(function () use ($booking) {
            $lockedBooking = Booking::where('id', $booking->id)->lockForUpdate()->firstOrFail();
            if ($lockedBooking->invoice_number) {
                return $lockedBooking->invoice_number;
            }

            $period = $lockedBooking->created_at->format('Ym');
            DB::table('document_sequences')->insertOrIgnore([
                'document_type' => 'invoice',
                'period' => $period,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $sequence = DocumentSequence::where('document_type', 'invoice')
                ->where('period', $period)
                ->lockForUpdate()
                ->firstOrFail();

            $sequence->increment('last_number');
            $sequence->refresh();

            $generated = 'INV-' . $period . '-' . str_pad($sequence->last_number, 4, '0', STR_PAD_LEFT);
            $lockedBooking->update(['invoice_number' => $generated]);

            return $generated;
        });

        $booking->invoice_number = $number;

        return $number;
    }

    public function generatePdf(Booking $booking)
    {
        $invoiceNumber = $this->generateInvoiceNumber($booking);
        $booking->load(['payments', 'nightPrices', 'addons.addon']);
        $paidPayment = $booking->payments->firstWhere('status', \App\Enums\PaymentStatus::Paid);

        $data = [
            'booking' => $booking,
            'invoiceNumber' => $invoiceNumber,
            'payment' => $paidPayment,
        ];

        // Use A4 portrait to prevent pagination issues, letting content flow naturally
        return Pdf::loadView('invoices.booking', $data)->setPaper('a4', 'portrait');
    }
}
