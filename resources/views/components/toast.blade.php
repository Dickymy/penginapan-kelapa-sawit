{{-- Global Toast Notification System (Single Source of Truth for Flash Messages) --}}
{{-- Dispatches: $dispatch('toast', { type: 'success'|'error'|'warning'|'info', message: '...', title?: '...' }) --}}
@php
    $initialToasts = [];
    $seenToastKeys = [];

    $pushFlashToast = function (string $type, mixed $rawMessage) use (&$initialToasts, &$seenToastKeys): void {
        if (! is_string($rawMessage)) {
            return;
        }
        $clean = trim($rawMessage);
        if ($clean === '') {
            return;
        }
        $dedupKey = $type . '|' . mb_strtolower($clean);
        if (isset($seenToastKeys[$dedupKey])) {
            return;
        }
        $seenToastKeys[$dedupKey] = true;
        $initialToasts[] = [
            'type' => $type,
            'message' => $clean,
        ];
    };

    $pushFlashToast('success', session('success'));
    $pushFlashToast('success', session('toast_success'));
    $pushFlashToast('error', session('error'));
    $pushFlashToast('error', session('toast_error'));
    $pushFlashToast('warning', session('warning'));
    $pushFlashToast('warning', session('toast_warning'));
    $pushFlashToast('info', session('info'));
    $pushFlashToast('info', session('toast_info'));

    $statusRaw = session('status');
    if (is_string($statusRaw) && $statusRaw !== '' && $statusRaw !== 'verification-link-sent') {
        $statusMessage = match ($statusRaw) {
            'profile-information-updated' => 'Profil berhasil diperbarui.',
            'password-updated' => 'Kata sandi berhasil diperbarui.',
            'two-factor-authentication-enabled' => 'Autentikasi 2 langkah diaktifkan.',
            'two-factor-authentication-disabled' => 'Autentikasi 2 langkah dinonaktifkan.',
            default => $statusRaw,
        };
        $pushFlashToast('success', $statusMessage);
    }
@endphp

<div x-data="{
    toasts: [],
    add(type, message, title = '') {
        const cleanMsg = String(message || '').trim();
        if (!cleanMsg) return;
        const normalizedType = ['success', 'error', 'warning', 'info'].includes(type) ? type : 'info';

        // Deduplicate identical active toasts
        const duplicate = this.toasts.some(t => t.type === normalizedType && t.message === cleanMsg);
        if (duplicate) return;

        const id = Date.now() + Math.random();
        const duration = (normalizedType === 'error' || normalizedType === 'warning') ? 6500 : 4500;
        this.toasts.push({ id, type: normalizedType, message: cleanMsg, title: String(title || '').trim(), paused: false, duration });

        // Keep stack tidy (max 3 visible at once)
        if (this.toasts.length > 3) {
            this.toasts.shift();
        }
        this.scheduleRemove(id, duration);
    },
    scheduleRemove(id, delay = 4500) {
        setTimeout(() => {
            const toast = this.toasts.find(t => t.id === id);
            if (toast && !toast.paused) {
                this.remove(id);
            } else if (toast) {
                this.scheduleRemove(id, 1500);
            }
        }, delay);
    },
    remove(id) {
        this.toasts = this.toasts.filter(t => t.id !== id);
    },
    pause(id) {
        const toast = this.toasts.find(t => t.id === id);
        if (toast) toast.paused = true;
    },
    resume(id) {
        const toast = this.toasts.find(t => t.id === id);
        if (toast) {
            toast.paused = false;
            this.scheduleRemove(id, 2000);
        }
    }
}"
x-init="
    const initial = @js($initialToasts);
    if (Array.isArray(initial) && initial.length) {
        initial.forEach(item => add(item.type, item.message));
    }
"
x-on:toast.window="add($event.detail?.type || 'info', $event.detail?.message, $event.detail?.title || '')"
class="fixed top-3 inset-x-3 sm:top-5 sm:left-auto sm:right-5 sm:w-[380px] z-[9999] space-y-2.5 pointer-events-none pt-[env(safe-area-inset-top,0px)]"
role="region"
aria-label="Notifikasi"
>
    <template x-for="toast in toasts" :key="toast.id">
        <div x-transition:enter="transition ease-out duration-250"
             x-transition:enter-start="opacity-0 -translate-y-2 sm:translate-y-0 sm:translate-x-3 scale-[0.98]"
             x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0 scale-100"
             x-transition:leave="transition ease-in duration-180"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 -translate-y-2 sm:translate-x-3 scale-[0.98]"
             @mouseenter="pause(toast.id)"
             @mouseleave="resume(toast.id)"
             class="pointer-events-auto relative w-full overflow-hidden bg-white/95 backdrop-blur-md border border-gray-200/85 rounded-2xl shadow-[0_12px_36px_-8px_rgba(15,23,42,0.14),0_2px_8px_-2px_rgba(15,23,42,0.06)] pl-4 pr-3 py-3.5 flex items-start gap-3"
             role="alert"
             aria-live="assertive"
        >
            {{-- Crisp Left Accent Bar --}}
            <span class="absolute inset-y-0 left-0 w-[3.5px]"
                  :class="{
                      'bg-emerald-600': toast.type === 'success',
                      'bg-rose-600': toast.type === 'error',
                      'bg-amber-500': toast.type === 'warning',
                      'bg-forest-800': toast.type === 'info'
                  }"
                  aria-hidden="true"></span>

            {{-- Clean Semantic Icon --}}
            <div class="shrink-0 mt-0.5 pl-0.5" aria-hidden="true">
                <template x-if="toast.type === 'success'">
                    <svg class="w-[18px] h-[18px] text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7"/>
                    </svg>
                </template>
                <template x-if="toast.type === 'error'">
                    <svg class="w-[18px] h-[18px] text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </template>
                <template x-if="toast.type === 'warning'">
                    <svg class="w-[18px] h-[18px] text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </template>
                <template x-if="toast.type === 'info'">
                    <svg class="w-[18px] h-[18px] text-forest-800" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </template>
            </div>

            {{-- Message Body --}}
            <div class="flex-1 min-w-0">
                <p x-show="toast.title" x-text="toast.title" class="text-sm font-semibold text-gray-900 leading-snug mb-0.5"></p>
                <p class="text-sm text-gray-700 leading-snug break-words" x-text="toast.message"></p>
            </div>

            {{-- Touch-friendly Close Button --}}
            <button @click="remove(toast.id)"
                    type="button"
                    class="shrink-0 -mr-1 -my-1.5 min-w-[36px] min-h-[36px] inline-flex items-center justify-center rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 active:bg-gray-200 transition cursor-pointer"
                    aria-label="Tutup notifikasi">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    </template>
</div>
