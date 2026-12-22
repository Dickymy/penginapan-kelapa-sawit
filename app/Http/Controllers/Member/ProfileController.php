<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Concerns\RendersMemberTab;
use App\Http\Controllers\Controller;
use App\Http\Requests\Member\SetPasswordRequest;
use App\Http\Requests\Member\UpdateEmailPreferencesRequest;
use App\Http\Requests\Member\UpdateProfileRequest;
use App\Http\Requests\Member\UpdateWhatsappRequest;
use App\Support\Phone\PhoneNormalizer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    use RendersMemberTab;

    /**
     * Halaman hub profil & pengaturan akun.
     */
    public function edit(Request $request): View|JsonResponse
    {
        $user = auth()->user();
        $googleAccount = $user->socialAccounts()
            ->where('provider', 'google')
            ->first();

        return $this->renderMemberTab(
            request: $request,
            tab: 'profile',
            title: 'Profil & Akun',
            fullView: 'member.profile.edit',
            partialView: 'member.tabs.profile',
            data: [
                'user' => $user,
                'googleAccount' => $googleAccount,
                'hasPassword' => filled($user->password),
                'needsWhatsapp' => empty($user->whatsapp),
            ],
        );
    }

    /**
     * Halaman khusus informasi pribadi (nama, email, WhatsApp).
     */
    public function personal(): View
    {
        $user = auth()->user();
        $googleAccount = $user->socialAccounts()
            ->where('provider', 'google')
            ->first();

        return view('member.profile.personal', [
            'user' => $user,
            'googleAccount' => $googleAccount,
        ]);
    }

    /**
     * Halaman khusus untuk menambahkan atau memperbarui nomor WhatsApp.
     */
    public function whatsapp(): View
    {
        return view('member.profile.whatsapp', [
            'user' => auth()->user(),
        ]);
    }

    /**
     * Halaman khusus keamanan & metode masuk (Google & kata sandi).
     */
    public function security(): View
    {
        $user = auth()->user();
        $googleAccount = $user->socialAccounts()
            ->where('provider', 'google')
            ->first();

        return view('member.profile.security', [
            'user' => $user,
            'googleAccount' => $googleAccount,
            'hasPassword' => filled($user->password),
            'googleOAuthEnabled' => filled(config('services.google.client_id'))
                && filled(config('services.google.client_secret')),
        ]);
    }

    /**
     * Halaman pengaturan preferensi email non-transaksi.
     */
    public function notifications(): View
    {
        return view('member.profile.notifications', [
            'user' => auth()->user(),
        ]);
    }

    public function updateNotifications(UpdateEmailPreferencesRequest $request): RedirectResponse
    {
        $request->user()->update([
            'email_reminders_enabled' => $request->boolean('email_reminders_enabled'),
            'email_review_requests_enabled' => $request->boolean('email_review_requests_enabled'),
        ]);

        return redirect()->route('member.profile.notifications')
            ->with('toast_success', 'Preferensi email berhasil disimpan.');
    }

    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $request->user()->update([
            'name' => $validated['name'],
            'whatsapp' => PhoneNormalizer::normalize($validated['whatsapp']),
        ]);

        return redirect()->route('member.profile.personal')
            ->with('toast_success', 'Informasi pribadi berhasil diperbarui.');
    }

    /**
     * Quick WhatsApp update from onboarding card.
     */
    public function updateWhatsapp(UpdateWhatsappRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $request->user()->update([
            'whatsapp' => PhoneNormalizer::normalize($validated['whatsapp']),
        ]);

        return redirect()->route('member.dashboard')
            ->with('toast_success', 'Nomor WhatsApp berhasil disimpan.');
    }

    /**
     * Buat kata sandi lokal untuk akun yang sebelumnya hanya masuk lewat Google.
     */
    public function setPassword(SetPasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        if (filled($user->password)) {
            return redirect()->route('member.profile.security')
                ->with('error', 'Akun Anda sudah memiliki kata sandi. Gunakan formulir ubah kata sandi.');
        }

        $user->forceFill([
            'password' => Hash::make($request->validated('password')),
        ])->save();

        return redirect()->route('member.profile.security')
            ->with('toast_success', 'Kata sandi berhasil dibuat. Anda sekarang juga bisa masuk menggunakan email dan kata sandi.');
    }
}
