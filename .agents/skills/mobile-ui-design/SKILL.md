---
name: mobile-ui-design
description: >-
  Guides mobile-first UI/UX design, responsive layouts, and visual polish for Penginapan Kelapa Sawit using Blade, Tailwind CSS v4, and Alpine.js v3. Use this skill whenever creating, editing, redesigning, or auditing any Blade view, component, layout, form, table, modal, or CSS styling — especially to ensure crisp aesthetics and flawless usability on mobile phones.
---

# Mobile-First UI & Design System — Penginapan Kelapa Sawit

Use this skill whenever touching `resources/views/**/*.blade.php`, `resources/css/app.css`, or `resources/js/app.js`. Every screen must feel clean, trustworthy, fast, and effortless to use with one thumb on a 360px–430px phone screen while scaling gracefully to desktop.

---

## 1. Visual Identity & Design Tokens (`resources/css/app.css`)

- **Stack:** Laravel Blade + Tailwind CSS v4 (`@import 'tailwindcss';` + `@plugin '@tailwindcss/forms';`) + Alpine.js v3. Never introduce React, Vue, Livewire, or external CSS frameworks.
- **Font:** `Plus Jakarta Sans` (`font-sans`).
- **Brand Palette (`primary` — Emerald/Green):**
  - Primary CTA: `bg-primary-600 text-white hover:bg-primary-700 active:scale-[0.98] transition`
  - Active / Highlight Surface: `bg-primary-50 text-primary-700 border-primary-200`
  - Focus Ring: `focus:border-primary-500 focus:ring-primary-500`
- **Neutral Surfaces & Elevation:**
  - Public canvas: `bg-white text-gray-800`
  - Member & Admin canvas: `bg-gray-50 text-gray-800`
  - Standard elevated card: `bg-white rounded-2xl border border-gray-100 p-4 sm:p-5 shadow-[0_8px_30px_rgb(0,0,0,0.04)]`
  - Text hierarchy: headings `text-gray-900`/`text-gray-800 font-semibold`, body `text-gray-600`, metadata `text-gray-500`
- **Built-in CSS Utilities (reuse, do not duplicate):**
  - `[x-cloak]` — **mandatory** on every `x-show` dropdown, modal, drawer, or tab panel to prevent flash on load
  - `.safe-area-bottom` / `.pb-safe` — `env(safe-area-inset-bottom)` padding for notched phones
  - `.no-scrollbar` — clean horizontal chip/tab scrollers on mobile
  - `.custom-scrollbar` — thin scrollbar for desktop sidebars/tables
  - `.skeleton-shimmer` & `.img-blur-load` — loading states & smooth image reveal

---

## 2. Three Layouts & Breakpoint Architecture

Always `@extends` the matching layout and respect its mobile navigation chrome:

| Area | Layout | Desktop Nav Breakpoint | Mobile Navigation Chrome | Bottom Clearance Needed |
|---|---|---|---|---|
| **Public** | `layouts.public` | `lg:` (`1024px`) | Sticky top header (`h-16`) + drawer via `$store.mobileNav` | Normal footer flow (watch sticky CTAs) |
| **Member** | `layouts.member` | `lg:` (`1024px`) | Sticky top header (`h-14`) + fixed bottom nav (`h-16` + `.pb-safe`) | Already `pb-20 lg:pb-0` on wrapper |
| **Admin** | `layouts.admin` | `md:` (`768px`) | Sticky topbar + `sidebarOpen` drawer + fixed bottom nav (`h-14`) | Already `pb-20 md:pb-6` on `<main>` |

> **Important:** When adding a sticky bottom CTA bar on mobile inside Member or Admin pages, position or pad it so it never overlaps the fixed bottom navigation bar.

---

## 3. Non-Negotiable Mobile UX Rules (320px–430px)

### A. Desktop Table + Mobile Card Pattern (`md` Breakpoint)
Never force mobile users to read wide multi-column `<table>` layouts via horizontal scrolling. Use `hidden md:block` for desktop tables and `md:hidden space-y-3` for stacked mobile cards:

```blade
{{-- Desktop Table --}}
<div class="hidden md:block bg-white rounded-2xl border border-gray-100 shadow-[0_8px_30px_rgb(0,0,0,0.04)] overflow-hidden">
    <table class="w-full text-sm">
        <thead class="bg-gray-50/80 border-b border-gray-100">
            <tr>
                <th class="px-5 py-3.5 text-left text-[11px] font-semibold tracking-wider text-gray-500 uppercase">Kolom</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($items as $item)
                <tr class="hover:bg-primary-50/50 transition-colors">...</tr>
            @empty
                <tr><td colspan="99" class="px-4 py-12"><x-empty-state message="Belum ada data." /></td></tr>
            @endforelse
        </tbody>
    </table>
</div>

{{-- Mobile Cards --}}
<div class="md:hidden space-y-3">
    @forelse($items as $item)
        <div class="bg-white rounded-2xl border border-gray-100 p-4 shadow-[0_8px_30px_rgb(0,0,0,0.04)] space-y-3">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold text-gray-800 truncate">{{ $item->title }}</p>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $item->subtitle }}</p>
                </div>
                <x-status-badge :status="$item->status" />
            </div>
            {{-- Labeled key-value rows + touch-friendly actions --}}
        </div>
    @empty
        <x-empty-state message="Belum ada data." />
    @endforelse
</div>
```

### B. Zero Unintended Horizontal Scroll
- Every page must fit cleanly from `320px` width upward (`document.documentElement.scrollWidth <= window.innerWidth`).
- Inside `flex` or `grid` rows, **always** add `min-w-0` on text containers paired with `truncate`, `break-words`, or `break-all` (for emails, booking codes, URLs).
- Use single-column stacks on mobile (`grid-cols-1 sm:grid-cols-2 lg:grid-cols-3`, `flex-col sm:flex-row`).
- For category/group switchers on mobile (e.g., settings groups, status filters), use a horizontal chip bar: `flex items-center gap-2 overflow-x-auto no-scrollbar -mx-4 px-4 sm:mx-0 sm:px-0`.

### C. Touch Target Compliance (Minimum 44×44px)
- All interactive buttons, links, icon buttons, and mobile card actions must provide at least `44×44px` tap area (`min-h-[44px]`, `py-2.5 px-4`, or padded wrapper around text links like Edit/Hapus/Detail).
- Form inputs, `<select>`, and native date pickers (`type="date"`) must be `w-full` on mobile with at least `40px–44px` height (`py-2.5 px-3.5 rounded-xl`).
- Primary form/checkout actions on mobile should stack full-width (`w-full sm:w-auto flex flex-col sm:flex-row gap-2.5`).

### D. Never Rely on Hover Alone
- Touch devices have no hover state. Never hide carousel buttons, gallery zoom hints, or action icons behind `opacity-0 group-hover:opacity-100` alone.
- Use `opacity-100 md:opacity-0 md:group-hover:opacity-100` so controls/hints are visible by default on mobile while keeping desktop clean.
- Add tactile tap states (`active:bg-gray-100`, `active:scale-[0.98]`) alongside `hover:*`.

### E. Readable Typography & Contrast
- Primary body copy, form labels, and card content: minimum `text-sm` (`14px`) with `leading-relaxed` on informational pages.
- Secondary metadata, badges, and timestamps: minimum `text-xs` (`12px`).
- Reserve `text-[11px]` strictly for uppercase table headers and bottom-nav micro-labels — never smaller.
- Maintain WCAG AA contrast (≥ 4.5:1 for normal text). Format IDR as `Rp{{ number_format($amount, 0, ',', '.') }}` and WITA dates consistently (`d M Y` / `d M Y, H:i WITA`).

---

## 4. Reuse Existing Blade Components First

Before writing raw markup, check `resources/views/components/`:
- **Forms & Actions:** `<x-loading-button>` (use on form submissions for mobile network feedback), `<x-button>`, `<x-form-error>`, `<x-password-input>`, `<x-image-uploader>`
- **Feedback & Modals:** `<x-alert>`, `<x-toast>`, `<x-confirm-modal>` (use for destructive actions instead of `confirm()`)
- **Data Display & Media:** `<x-status-badge>`, `<x-badge>`, `<x-empty-state>`, `<x-star-rating>`, `<x-lazy-image>`, `<x-hero-background>`, `<x-whatsapp-link>`

For page-specific mobile requirements across Public, Member, and Admin views, check [mobile-responsive-usability.md](../../../docs/mobile-responsive-usability.md).

---

## 5. Post-Change UI Verification Workflow

Whenever finishing any UI/Blade/CSS task:
1. **Compile Assets:** Run `npm run build` to verify Tailwind CSS v4 and Vite bundle cleanly without syntax errors.
2. **Run Tests:** Run `php artisan test` if any Blade variables, form field names, routes, or controllers were touched.
3. **Visual Mobile Audit (when local server/browser is requested or active):**
   - Check mobile viewport (`375×812` and `360×800`) and desktop (`1280×800`).
   - Confirm no horizontal scroll, no overlapping sticky bars/bottom nav, `[x-cloak]` elements don't flicker, and all tap targets are comfortable.
