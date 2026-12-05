{{-- ═══════════════════════════════════════════════════════════════════════
     HERO & CTA BACKGROUND (Tenang):
     Satu gradasi hijau lembut saja. Tanpa motif berulang, tanpa lingkaran,
     tanpa bukit, tanpa parallax/animasi — agar nyaman dilihat dan tidak
     membuat pusing. Garis tipis hangat hanya sebagai pembatas halus.
     ═══════════════════════════════════════════════════════════════════════ --}}
@props([
    'variant' => 'hero',
])

@php
    $isCta = $variant === 'cta';
@endphp

<div class="absolute inset-0 overflow-hidden pointer-events-none select-none {{ $isCta ? 'hero-cta-surface' : 'hero-rich-surface' }}" aria-hidden="true">
    <div class="absolute inset-x-0 top-0 h-px bg-white/10"></div>
</div>
