@props([
    'expiresAt',
    'compact' => false,
])

@php
    $deadlineIso = $expiresAt->toIso8601String();
    $serverNowIso = now()->toIso8601String();
    $deadlineShort = $expiresAt->translatedFormat('H:i') . ' WITA';
    $deadlineFull = $expiresAt->translatedFormat('d M Y, H:i') . ' WITA';
@endphp

<p {{ $attributes->merge(['class' => 'text-xs tabular-nums']) }}
   x-data="{
       deadlineMs: Date.parse(@js($deadlineIso)),
       fallbackOffsetMs: Date.parse(@js($serverNowIso)) - Date.now(),
       remaining: 0,
       wasActive: false,
       timer: null,
       currentOffsetMs() {
           return typeof window.pksServerOffset === 'number' ? window.pksServerOffset : this.fallbackOffsetMs;
       },
       tick() {
           const nowMs = Date.now() + this.currentOffsetMs();
           this.remaining = Math.max(0, Math.floor((this.deadlineMs - nowMs) / 1000));
           if (this.remaining > 0) {
               this.wasActive = true;
           }
           if (this.remaining <= 0 && this.timer) {
               clearInterval(this.timer);
               this.timer = null;
               if (this.wasActive) {
                   this.wasActive = false;
                   window.dispatchEvent(new CustomEvent('member:invalidate', { detail: { tabs: ['summary', 'bookings'] } }));
               }
           }
       },
       get formatted() {
           const hrs = Math.floor(this.remaining / 3600);
           const mins = Math.floor((this.remaining % 3600) / 60);
           const secs = this.remaining % 60;
           const pad = (n) => String(n).padStart(2, '0');
           return hrs > 0 ? `${pad(hrs)}:${pad(mins)}:${pad(secs)}` : `${pad(mins)}:${pad(secs)}`;
       },
       get urgent() {
           return this.remaining > 0 && this.remaining < 300;
       },
       get expired() {
           return this.remaining <= 0;
       },
       init() {
           this.tick();
           if (this.remaining > 0) {
               this.timer = setInterval(() => this.tick(), 1000);
           }
       },
       destroy() {
           if (this.timer) {
               clearInterval(this.timer);
               this.timer = null;
           }
       }
   }"
   :class="expired ? 'text-gray-500 font-medium' : (urgent ? 'text-red-700 font-semibold' : 'text-amber-800 font-medium')">
    <span x-show="false" class="text-amber-800 font-medium">Bayar sebelum {{ $deadlineFull }}</span>
    @if($compact)
        <span x-cloak x-text="expired ? 'Waktu bayar habis' : ('Sisa ' + formatted)"></span>
    @else
        <span x-cloak x-text="expired ? 'Batas waktu pembayaran berakhir' : (urgent ? ('Segera bayar dalam ' + formatted) : ('Sisa waktu bayar ' + formatted + ' · maks. ' + @js($deadlineShort)))"></span>
    @endif
</p>
