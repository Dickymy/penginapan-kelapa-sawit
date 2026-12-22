<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreContactMessageRequest;
use App\Mail\ContactAutoReplyMail;
use App\Models\ContactMessage;
use App\Services\EmailDispatcher;
use Illuminate\Support\Facades\RateLimiter;

class ContactController extends Controller
{
    public function __construct(
        private EmailDispatcher $emailDispatcher,
    ) {}

    public function create()
    {
        return view('public.contact');
    }

    public function store(StoreContactMessageRequest $request)
    {
        $message = ContactMessage::create($request->validated());

        // Optional auto-reply (disabled by default in Admin -> Pengaturan -> Notifikasi Email).
        // When enabled, rate-limit per recipient email to prevent form-based email abuse.
        if ($this->emailDispatcher->isTypeEnabled('contact_auto_reply')) {
            $recipientKey = 'contact-auto-reply:' . sha1(strtolower(trim((string) $message->email)));

            if (! RateLimiter::tooManyAttempts($recipientKey, 1)) {
                RateLimiter::hit($recipientKey, 1800); // max 1 auto-reply per email every 30 min

                $this->emailDispatcher->sendOnce(
                    type: 'contact_auto_reply',
                    recipient: $message->email,
                    mailable: new ContactAutoReplyMail($message),
                    dedupeKey: "contact_auto_reply:msg:{$message->id}",
                    metadata: ['contact_message_id' => $message->id],
                );
            }
        }

        return redirect()->back()->with('success', 'Terima kasih! Pesan Anda telah terkirim. Kami akan segera merespons Anda.');
    }
}
