# Panduan Integrasi Tema Website "Penginapan Kelapa Sawit" untuk Halaman Login MikroTik Hotspot

Dokumen ini ditujukan untuk AI atau pengembang web guna menyesuaikan tampilan halaman login hotspot MikroTik (`login.html`) agar memiliki tema visual yang 100% selaras dengan website resmi **Penginapan Kelapa Sawit**.

---

## 1. Instruksi Prompt untuk AI (Copy-Paste Langsung)

> **Instruksi untuk AI:**  
> "Saya memiliki template login hotspot MikroTik RouterOS (`login.html`). Tolong sesuaikan tampilannya agar memiliki tema visual yang sama persis dengan website resmi **Penginapan Kelapa Sawit**.  
> Gunakan background tropis hijau emerald, siluet daun kelapa sawit SVG, font Plus Jakarta Sans, dan kartu login putih modern (glassmorphism) yang responsif untuk layar HP dan PC.  
> Pastikan variabel bawaan MikroTik seperti `$(link-login-only)`, `$(username)`, `$(error)`, dan hidden input tetap berfungsi normal.  
> Ikuti spesifikasi desain dan kode yang tertera di bawah ini."

---

## 2. Token Desain & Identitas Visual (Design Tokens)

| Elemen | Nilai / Kode Warna | Keterangan |
| :--- | :--- | :--- |
| **Font Family** | `'Plus Jakarta Sans', sans-serif` | [Google Fonts Link](https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap) |
| **Background Base** | `#052e16` | Emerald Deep Forest (Hijau Hutan Tropis Gelap) |
| **Primary Color** | `#16a34a` (Hover: `#15803d`) | Hijau Daun Segar (Warna Tombol Login) |
| **Accent Glow** | `#34d399` & `#facc15` | Siluet Daun & Sinar Matahari Pagi |
| **Kartu Login** | `rgba(255, 255, 255, 0.95)` | Putih Bersih / Glassmorphism Halus |
| **Radius Sudut** | `16px` s/d `24px` | Sudut membulat modern (`border-radius: 1.25rem`) |
| **Bayangan (Shadow)** | `0 25px 50px -12px rgba(0, 0, 0, 0.25)` | Elevated Floating Card |

---

## 3. Komponen Background Tropis (HTML & CSS Standalone)

Gunakan struktur CSS dan SVG siluet daun kelapa sawit berikut sebagai latar belakang layar penuh (`fixed full-screen background`):

```html
<style>
  /* Base Reset & Font */
  @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

  * {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
  }

  body {
    min-height: 100vh;
    background-color: #052e16;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1.25rem;
    position: relative;
    overflow-x: hidden;
  }

  /* Container Background Tetap */
  .hero-bg-container {
    position: fixed;
    inset: 0;
    width: 100vw;
    height: 100vh;
    overflow: hidden;
    pointer-events: none;
    z-index: 0;
    background-color: #052e16;
  }

  /* Lapisan 1: Radial Gradient Hijau Tropis */
  .bg-gradient-base {
    position: absolute;
    inset: 0;
    background: radial-gradient(ellipse 130% 90% at 50% -15%, #15803d 0%, #0d5427 30%, #052e16 65%, #021a0c 100%);
  }

  /* Lapisan 2: Pendaran Cahaya Kanopi */
  .bg-canopy-glow {
    position: absolute;
    inset: 0;
    opacity: 0.75;
    background: radial-gradient(ellipse 95% 75% at 50% 0%, rgba(34, 197, 94, 0.32) 0%, rgba(16, 185, 129, 0.18) 35%, rgba(5, 46, 22, 0.55) 75%, transparent 100%);
  }

  /* Lapisan 3: Sinar Matahari Pagi (Komorebi) */
  .bg-sunburst {
    position: absolute;
    top: 0;
    left: 50%;
    transform: translateX(-50%);
    width: 750px;
    height: 350px;
    opacity: 0.45;
    filter: blur(50px);
    background: radial-gradient(circle, rgba(250, 204, 21, 0.22) 0%, rgba(74, 222, 128, 0.16) 45%, transparent 75%);
    animation: heroSunGlow 14s ease-in-out infinite;
  }

  /* Lapisan 4: Tekstur Bintik Organik */
  .bg-texture-dots {
    position: absolute;
    inset: 0;
    opacity: 0.2;
    background-image: radial-gradient(rgba(187, 247, 208, 0.4) 1px, transparent 1px);
    background-size: 24px 24px;
  }

  /* Lapisan 5: Siluet Daun Kelapa Sawit (Kiri Atas) */
  .palm-frond-left {
    position: absolute;
    top: -30px;
    left: -30px;
    width: 420px;
    height: 420px;
    color: #34d399;
    opacity: 0.22;
    transform-origin: top left;
    animation: heroPalmSwayLeft 24s ease-in-out infinite;
  }

  /* Lapisan 6: Siluet Daun Kelapa Sawit (Kanan Bawah) */
  .palm-frond-right {
    position: absolute;
    bottom: -40px;
    right: -40px;
    width: 440px;
    height: 440px;
    color: #6ee7b7;
    opacity: 0.18;
    transform-origin: bottom right;
    animation: heroPalmSwayRight 28s ease-in-out infinite;
  }

  /* Keyframe Animasi Angin Alami */
  @keyframes heroSunGlow {
    0%, 100% { opacity: 0.45; transform: translateX(-50%) scale(1); }
    50% { opacity: 0.55; transform: translateX(-50%) scale(1.08); }
  }
  @keyframes heroPalmSwayLeft {
    0%, 100% { transform: rotate(0deg); }
    40% { transform: rotate(2deg) translateY(-6px); }
    70% { transform: rotate(-1.5deg) translateY(3px); }
  }
  @keyframes heroPalmSwayRight {
    0%, 100% { transform: rotate(0deg); }
    40% { transform: rotate(-2deg) translateY(6px); }
    70% { transform: rotate(1.5deg) translateY(-3px); }
  }

  /* Penyesuaian Daun di Layar Handphone */
  @media (max-width: 640px) {
    .palm-frond-left { width: 280px; height: 280px; top: -10px; left: -10px; opacity: 0.18; }
    .palm-frond-right { width: 280px; height: 280px; bottom: -10px; right: -10px; opacity: 0.14; }
  }
</style>

<!-- Background Wrapper -->
<div class="hero-bg-container">
  <div class="bg-gradient-base"></div>
  <div class="bg-canopy-glow"></div>
  <div class="bg-sunburst"></div>
  <div class="bg-texture-dots"></div>

  <!-- SVG Daun Kelapa Sawit Kiri -->
  <div class="palm-frond-left">
    <svg viewBox="0 0 600 600" fill="currentColor" width="100%" height="100%" xmlns="http://www.w3.org/2000/svg">
      <path d="M0 0 C160 140 280 280 430 460 C480 520 520 580 540 600 C535 580 495 510 445 440 C310 260 180 130 0 0 Z" opacity="0.85"/>
      <path d="M480 500 C530 515 575 500 600 480 C565 478 520 485 475 492 Z" opacity="0.6"/>
      <path d="M470 490 C435 550 405 580 380 600 C405 570 435 535 465 480 Z" opacity="0.6"/>
      <path d="M440 445 C500 465 550 455 590 425 C550 430 495 435 435 433 Z" opacity="0.65"/>
      <path d="M430 435 C380 500 340 540 310 565 C340 530 385 480 425 425 Z" opacity="0.65"/>
      <path d="M395 380 C460 405 520 395 565 360 C520 370 460 375 390 369 Z" opacity="0.7"/>
      <path d="M385 370 C330 445 280 490 240 520 C280 475 330 420 380 360 Z" opacity="0.7"/>
      <path d="M345 310 C415 340 480 330 530 290 C480 305 415 310 340 300 Z" opacity="0.75"/>
      <path d="M335 300 C275 385 220 435 170 470 C215 420 270 360 330 290 Z" opacity="0.75"/>
      <path d="M290 240 C365 275 435 265 485 220 C435 240 365 245 285 230 Z" opacity="0.8"/>
      <path d="M280 230 C215 320 155 375 100 415 C150 360 210 295 275 220 Z" opacity="0.8"/>
      <path d="M230 165 C310 205 380 195 430 150 C380 170 310 175 225 155 Z" opacity="0.85"/>
      <path d="M220 155 C150 250 90 310 30 355 C85 295 150 225 215 145 Z" opacity="0.85"/>
      <path d="M165 90 C245 135 315 125 365 80 C315 100 245 105 160 80 Z" opacity="0.9"/>
      <path d="M155 80 C85 180 25 245 -30 290 C30 230 95 155 150 70 Z" opacity="0.9"/>
    </svg>
  </div>

  <!-- SVG Daun Kelapa Sawit Kanan -->
  <div class="palm-frond-right">
    <svg viewBox="0 0 600 600" fill="currentColor" width="100%" height="100%" style="transform: rotate(180deg);" xmlns="http://www.w3.org/2000/svg">
      <path d="M0 0 C160 140 280 280 430 460 C480 520 520 580 540 600 C535 580 495 510 445 440 C310 260 180 130 0 0 Z" opacity="0.85"/>
      <path d="M480 500 C530 515 575 500 600 480 C565 478 520 485 475 492 Z" opacity="0.6"/>
      <path d="M470 490 C435 550 405 580 380 600 C405 570 435 535 465 480 Z" opacity="0.6"/>
      <path d="M440 445 C500 465 550 455 590 425 C550 430 495 435 435 433 Z" opacity="0.65"/>
      <path d="M430 435 C380 500 340 540 310 565 C340 530 385 480 425 425 Z" opacity="0.65"/>
      <path d="M395 380 C460 405 520 395 565 360 C520 370 460 375 390 369 Z" opacity="0.7"/>
      <path d="M385 370 C330 445 280 490 240 520 C280 475 330 420 380 360 Z" opacity="0.7"/>
      <path d="M345 310 C415 340 480 330 530 290 C480 305 415 310 340 300 Z" opacity="0.75"/>
      <path d="M335 300 C275 385 220 435 170 470 C215 420 270 360 330 290 Z" opacity="0.75"/>
      <path d="M290 240 C365 275 435 265 485 220 C435 240 365 245 285 230 Z" opacity="0.8"/>
      <path d="M280 230 C215 320 155 375 100 415 C150 360 210 295 275 220 Z" opacity="0.8"/>
      <path d="M230 165 C310 205 380 195 430 150 C380 170 310 175 225 155 Z" opacity="0.85"/>
      <path d="M220 155 C150 250 90 310 30 355 C85 295 150 225 215 145 Z" opacity="0.85"/>
      <path d="M165 90 C245 135 315 125 365 80 C315 100 245 105 160 80 Z" opacity="0.9"/>
      <path d="M155 80 C85 180 25 245 -30 290 C30 230 95 155 150 70 Z" opacity="0.9"/>
    </svg>
  </div>
</div>
```

---

## 4. Variabel Wajib MikroTik Hotspot (RouterOS Tags)

Saat membuat atau merombak template MikroTik, variabel di bawah ini **TIDAK BOLEH** dihilangkan agar autentikasi berfungsi:

```html
<!-- Form Login MikroTik Wajib -->
<form name="login" action="$(link-login-only)" method="post" $(if chap-id)onSubmit="return doLogin()"$(endif)>
  <!-- Redirect otomatis ke website resmi setelah login berhasil -->
  <input type="hidden" name="dst" value="https://penginapankelapasawit.biz.id" />
  <input type="hidden" name="popup" value="false" />

  <!-- Input Username / Kode Voucher -->
  <input type="text" name="username" value="$(username)" placeholder="Kode Voucher / Username" required />

  <!-- Input Password (opsional jika mode voucher tunggal) -->
  <input type="password" name="password" placeholder="Password" />

  <!-- Tombol Submit -->
  <button type="submit">Hubungkan WiFi</button>
</form>

<!-- Notifikasi Error dari MikroTik (Wajib untuk menampilkan sandi salah / kuota habis) -->
$(if error)
  <div class="alert-error">$(error)</div>
$(endif)
```

---

## 5. Contoh Kode Lengkap File `login.html` MikroTik Siap Pakai

Berikut adalah file lengkap `login.html` modern siap pakai yang menggabungkan background tropis Penginapan Kelapa Sawit dengan kartu login hotspot (mendukung mode Voucher & Username/Password):

```html
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <title>WiFi Penginapan Kelapa Sawit</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
    }

    body {
      min-height: 100vh;
      background-color: #052e16;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1rem;
      position: relative;
      overflow-x: hidden;
    }

    /* Container Background */
    .hero-bg-container {
      position: fixed;
      inset: 0;
      width: 100vw;
      height: 100vh;
      overflow: hidden;
      pointer-events: none;
      z-index: 0;
      background-color: #052e16;
    }
    .bg-gradient-base {
      position: absolute;
      inset: 0;
      background: radial-gradient(ellipse 130% 90% at 50% -15%, #15803d 0%, #0d5427 30%, #052e16 65%, #021a0c 100%);
    }
    .bg-canopy-glow {
      position: absolute;
      inset: 0;
      opacity: 0.75;
      background: radial-gradient(ellipse 95% 75% at 50% 0%, rgba(34, 197, 94, 0.32) 0%, rgba(16, 185, 129, 0.18) 35%, rgba(5, 46, 22, 0.55) 75%, transparent 100%);
    }
    .bg-sunburst {
      position: absolute;
      top: 0;
      left: 50%;
      transform: translateX(-50%);
      width: 750px;
      height: 350px;
      opacity: 0.45;
      filter: blur(50px);
      background: radial-gradient(circle, rgba(250, 204, 21, 0.22) 0%, rgba(74, 222, 128, 0.16) 45%, transparent 75%);
      animation: heroSunGlow 14s ease-in-out infinite;
    }
    .bg-texture-dots {
      position: absolute;
      inset: 0;
      opacity: 0.2;
      background-image: radial-gradient(rgba(187, 247, 208, 0.4) 1px, transparent 1px);
      background-size: 24px 24px;
    }
    .palm-frond-left {
      position: absolute;
      top: -30px;
      left: -30px;
      width: 420px;
      height: 420px;
      color: #34d399;
      opacity: 0.22;
      transform-origin: top left;
      animation: heroPalmSwayLeft 24s ease-in-out infinite;
    }
    .palm-frond-right {
      position: absolute;
      bottom: -40px;
      right: -40px;
      width: 440px;
      height: 440px;
      color: #6ee7b7;
      opacity: 0.18;
      transform-origin: bottom right;
      animation: heroPalmSwayRight 28s ease-in-out infinite;
    }
    @keyframes heroSunGlow {
      0%, 100% { opacity: 0.45; transform: translateX(-50%) scale(1); }
      50% { opacity: 0.55; transform: translateX(-50%) scale(1.08); }
    }
    @keyframes heroPalmSwayLeft {
      0%, 100% { transform: rotate(0deg); }
      40% { transform: rotate(2deg) translateY(-6px); }
      70% { transform: rotate(-1.5deg) translateY(3px); }
    }
    @keyframes heroPalmSwayRight {
      0%, 100% { transform: rotate(0deg); }
      40% { transform: rotate(-2deg) translateY(6px); }
      70% { transform: rotate(1.5deg) translateY(-3px); }
    }
    @media (max-width: 640px) {
      .palm-frond-left { width: 260px; height: 260px; top: -10px; left: -10px; opacity: 0.16; }
      .palm-frond-right { width: 260px; height: 260px; bottom: -10px; right: -10px; opacity: 0.14; }
    }

    /* Kartu Login MikroTik */
    .login-card {
      position: relative;
      z-index: 10;
      width: 100%;
      max-width: 390px;
      background: rgba(255, 255, 255, 0.96);
      backdrop-filter: blur(16px);
      -webkit-backdrop-filter: blur(16px);
      border-radius: 1.5rem;
      padding: 2rem 1.75rem;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
      border: 1px solid rgba(255, 255, 255, 0.8);
      text-align: center;
    }

    .brand-header {
      margin-bottom: 1.5rem;
    }
    .brand-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      padding: 0.25rem 0.75rem;
      border-radius: 9999px;
      background: #f0fdf4;
      color: #166534;
      font-size: 0.75rem;
      font-weight: 700;
      border: 1px solid #bbf7d0;
      margin-bottom: 0.75rem;
    }
    .brand-title {
      font-size: 1.35rem;
      font-weight: 800;
      color: #111827;
      letter-spacing: -0.025em;
    }
    .brand-subtitle {
      font-size: 0.8rem;
      color: #6b7280;
      margin-top: 0.25rem;
    }

    /* Tab Mode: Voucher vs Member */
    .tab-container {
      display: flex;
      background: #f3f4f6;
      padding: 0.25rem;
      border-radius: 0.75rem;
      margin-bottom: 1.25rem;
      gap: 0.25rem;
    }
    .tab-btn {
      flex: 1;
      padding: 0.5rem;
      font-size: 0.8rem;
      font-weight: 700;
      border: none;
      border-radius: 0.6rem;
      cursor: pointer;
      background: transparent;
      color: #6b7280;
      transition: all 0.2s ease;
    }
    .tab-btn.active {
      background: #ffffff;
      color: #15803d;
      box-shadow: 0 2px 4px rgba(0,0,0,0.06);
    }

    /* Form Fields */
    .form-group {
      margin-bottom: 1rem;
      text-align: left;
    }
    .form-label {
      display: block;
      font-size: 0.75rem;
      font-weight: 700;
      color: #374151;
      margin-bottom: 0.35rem;
    }
    .form-input {
      width: 100%;
      padding: 0.75rem 1rem;
      font-size: 0.9rem;
      border: 1.5px solid #e5e7eb;
      border-radius: 0.75rem;
      background: #ffffff;
      color: #111827;
      outline: none;
      transition: border-color 0.2s, box-shadow 0.2s;
    }
    .form-input:focus {
      border-color: #16a34a;
      box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.15);
    }

    /* Tombol Login */
    .btn-submit {
      width: 100%;
      padding: 0.85rem;
      background: #16a34a;
      color: #ffffff;
      border: none;
      border-radius: 0.75rem;
      font-size: 0.95rem;
      font-weight: 700;
      cursor: pointer;
      box-shadow: 0 4px 12px rgba(22, 163, 74, 0.3);
      transition: all 0.2s;
    }
    .btn-submit:hover {
      background: #15803d;
      transform: translateY(-1px);
      box-shadow: 0 6px 16px rgba(22, 163, 74, 0.35);
    }
    .btn-submit:active {
      transform: scale(0.98);
    }

    /* Error Box */
    .alert-error {
      background: #fef2f2;
      border: 1px solid #fecaca;
      color: #b91c1c;
      padding: 0.65rem 0.85rem;
      border-radius: 0.75rem;
      font-size: 0.75rem;
      font-weight: 600;
      margin-bottom: 1rem;
      text-align: left;
    }

    /* Footer Info */
    .footer-help {
      margin-top: 1.5rem;
      padding-top: 1rem;
      border-top: 1px solid #f3f4f6;
      font-size: 0.75rem;
      color: #9ca3af;
    }
    .footer-help a {
      color: #16a34a;
      font-weight: 700;
      text-decoration: none;
    }
  </style>
</head>
<body>

  <!-- BACKGROUND TROPIS -->
  <div class="hero-bg-container">
    <div class="bg-gradient-base"></div>
    <div class="bg-canopy-glow"></div>
    <div class="bg-sunburst"></div>
    <div class="bg-texture-dots"></div>

    <div class="palm-frond-left">
      <svg viewBox="0 0 600 600" fill="currentColor" width="100%" height="100%">
        <path d="M0 0 C160 140 280 280 430 460 C480 520 520 580 540 600 C535 580 495 510 445 440 C310 260 180 130 0 0 Z" opacity="0.85"/>
        <path d="M480 500 C530 515 575 500 600 480 C565 478 520 485 475 492 Z" opacity="0.6"/>
        <path d="M470 490 C435 550 405 580 380 600 C405 570 435 535 465 480 Z" opacity="0.6"/>
        <path d="M440 445 C500 465 550 455 590 425 C550 430 495 435 435 433 Z" opacity="0.65"/>
        <path d="M430 435 C380 500 340 540 310 565 C340 530 385 480 425 425 Z" opacity="0.65"/>
        <path d="M395 380 C460 405 520 395 565 360 C520 370 460 375 390 369 Z" opacity="0.7"/>
        <path d="M385 370 C330 445 280 490 240 520 C280 475 330 420 380 360 Z" opacity="0.7"/>
        <path d="M345 310 C415 340 480 330 530 290 C480 305 415 310 340 300 Z" opacity="0.75"/>
        <path d="M335 300 C275 385 220 435 170 470 C215 420 270 360 330 290 Z" opacity="0.75"/>
        <path d="M290 240 C365 275 435 265 485 220 C435 240 365 245 285 230 Z" opacity="0.8"/>
        <path d="M280 230 C215 320 155 375 100 415 C150 360 210 295 275 220 Z" opacity="0.8"/>
        <path d="M230 165 C310 205 380 195 430 150 C380 170 310 175 225 155 Z" opacity="0.85"/>
        <path d="M220 155 C150 250 90 310 30 355 C85 295 150 225 215 145 Z" opacity="0.85"/>
        <path d="M165 90 C245 135 315 125 365 80 C315 100 245 105 160 80 Z" opacity="0.9"/>
        <path d="M155 80 C85 180 25 245 -30 290 C30 230 95 155 150 70 Z" opacity="0.9"/>
      </svg>
    </div>

    <div class="palm-frond-right">
      <svg viewBox="0 0 600 600" fill="currentColor" width="100%" height="100%" style="transform: rotate(180deg);">
        <path d="M0 0 C160 140 280 280 430 460 C480 520 520 580 540 600 C535 580 495 510 445 440 C310 260 180 130 0 0 Z" opacity="0.85"/>
        <path d="M480 500 C530 515 575 500 600 480 C565 478 520 485 475 492 Z" opacity="0.6"/>
        <path d="M470 490 C435 550 405 580 380 600 C405 570 435 535 465 480 Z" opacity="0.6"/>
        <path d="M440 445 C500 465 550 455 590 425 C550 430 495 435 435 433 Z" opacity="0.65"/>
        <path d="M430 435 C380 500 340 540 310 565 C340 530 385 480 425 425 Z" opacity="0.65"/>
        <path d="M395 380 C460 405 520 395 565 360 C520 370 460 375 390 369 Z" opacity="0.7"/>
        <path d="M385 370 C330 445 280 490 240 520 C280 475 330 420 380 360 Z" opacity="0.7"/>
        <path d="M345 310 C415 340 480 330 530 290 C480 305 415 310 340 300 Z" opacity="0.75"/>
        <path d="M335 300 C275 385 220 435 170 470 C215 420 270 360 330 290 Z" opacity="0.75"/>
        <path d="M290 240 C365 275 435 265 485 220 C435 240 365 245 285 230 Z" opacity="0.8"/>
        <path d="M280 230 C215 320 155 375 100 415 C150 360 210 295 275 220 Z" opacity="0.8"/>
        <path d="M230 165 C310 205 380 195 430 150 C380 170 310 175 225 155 Z" opacity="0.85"/>
        <path d="M220 155 C150 250 90 310 30 355 C85 295 150 225 215 145 Z" opacity="0.85"/>
        <path d="M165 90 C245 135 315 125 365 80 C315 100 245 105 160 80 Z" opacity="0.9"/>
        <path d="M155 80 C85 180 25 245 -30 290 C30 230 95 155 150 70 Z" opacity="0.9"/>
      </svg>
    </div>
  </div>

  <!-- KARTU LOGIN UTAMA -->
  <div class="login-card">
    <div class="brand-header">
      <div class="brand-badge">🌴 Akses Tamu & Pengunjung</div>
      <h1 class="brand-title">Penginapan Kelapa Sawit</h1>
      <p class="brand-subtitle">Kota Bangun II, Kutai Kartanegara</p>
    </div>

    <!-- Error dari MikroTik -->
    $(if error)
    <div class="alert-error">
      ⚠️ $(error)
    </div>
    $(endif)

    <!-- Pilihan Mode: Voucher atau Username -->
    <div class="tab-container">
      <button type="button" class="tab-btn active" onclick="switchMode('voucher')">Kode Voucher</button>
      <button type="button" class="tab-btn" onclick="switchMode('member')">Username & Sandi</button>
    </div>

    <!-- Form Login MikroTik -->
    <form name="login" action="$(link-login-only)" method="post" $(if chap-id)onSubmit="return doLogin()"$(endif)>
      <input type="hidden" name="dst" value="https://penginapankelapasawit.biz.id" />
      <input type="hidden" name="popup" value="false" />

      <div class="form-group" id="field-username">
        <label class="form-label" id="label-user">Kode Voucher Tamu</label>
        <input type="text" name="username" class="form-input" value="$(username)" placeholder="Masukkan kode voucher" autocomplete="off" required />
      </div>

      <div class="form-group" id="field-password" style="display: none;">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-input" placeholder="Masukkan password" />
      </div>

      <button type="submit" class="btn-submit">Hubungkan Sekarang</button>
    </form>

    <div class="footer-help">
      Butuh bantuan atau voucher baru? Hubungi Resepsionis atau <a href="https://wa.me/6282251020082" target="_blank">WhatsApp Petugas</a>
    </div>
  </div>

  <script>
    function switchMode(mode) {
      var tabs = document.querySelectorAll('.tab-btn');
      var userLabel = document.getElementById('label-user');
      var passField = document.getElementById('field-password');
      var passInput = passField.querySelector('input');
      var userInput = document.querySelector('input[name="username"]');

      if (mode === 'voucher') {
        tabs[0].classList.add('active');
        tabs[1].classList.remove('active');
        userLabel.innerText = 'Kode Voucher Tamu';
        userInput.placeholder = 'Masukkan kode voucher';
        passField.style.display = 'none';
        passInput.value = '';
      } else {
        tabs[1].classList.add('active');
        tabs[0].classList.remove('active');
        userLabel.innerText = 'Username Pengguna';
        userInput.placeholder = 'Masukkan username';
        passField.style.display = 'block';
      }
    }
  </script>

  <!-- Script CHAP MikroTik jika digunakan -->
  $(if chap-id)
  <script src="md5.js"></script>
  <script>
    function doLogin() {
      var modeVoucher = document.querySelectorAll('.tab-btn')[0].classList.contains('active');
      var user = document.login.username.value;
      var pass = modeVoucher ? user : document.login.password.value;
      document.login.password.value = hexMD5('$(chap-id)' + pass + '$(chap-challenge)');
      return true;
    }
  </script>
  $(endif)

</body>
</html>
```

---

## 6. Halaman Redirect Setelah Berhasil Terhubung (`alogin.html`)

Agar **setiap tamu yang berhasil terhubung ke WiFi** (baik lewat form voucher, cookie, maupun MAC login) langsung diarahkan ke website resmi **https://penginapankelapasawit.biz.id**, ganti isi file `alogin.html` di folder hotspot MikroTik dengan kode berikut:

```html
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <meta http-equiv="refresh" content="2; url=https://penginapankelapasawit.biz.id">
  <meta http-equiv="pragma" content="no-cache">
  <meta http-equiv="expires" content="-1">
  <title>Terhubung — Penginapan Kelapa Sawit</title>
  <style>
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
    }
    body {
      min-height: 100vh;
      background: radial-gradient(ellipse 130% 90% at 50% -15%, #15803d 0%, #0d5427 35%, #052e16 70%, #021a0c 100%);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 1.25rem;
      color: #111827;
    }
    .status-card {
      width: 100%;
      max-width: 380px;
      background: rgba(255, 255, 255, 0.96);
      border-radius: 1.5rem;
      padding: 2rem 1.75rem;
      text-align: center;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
      border: 1px solid rgba(255, 255, 255, 0.85);
    }
    .success-icon {
      width: 56px;
      height: 56px;
      margin: 0 auto 1rem;
      border-radius: 9999px;
      background: #dcfce7;
      color: #16a34a;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.75rem;
      font-weight: 800;
    }
    h1 {
      font-size: 1.25rem;
      font-weight: 800;
      color: #111827;
      margin-bottom: 0.4rem;
    }
    p {
      font-size: 0.85rem;
      color: #4b5563;
      line-height: 1.5;
      margin-bottom: 1.25rem;
    }
    .btn-primary {
      display: block;
      width: 100%;
      padding: 0.85rem 1rem;
      background: #16a34a;
      color: #ffffff;
      text-decoration: none;
      border-radius: 0.75rem;
      font-size: 0.9rem;
      font-weight: 700;
      box-shadow: 0 4px 12px rgba(22, 163, 74, 0.3);
    }
    .btn-primary:hover {
      background: #15803d;
    }
    .status-link {
      display: inline-block;
      margin-top: 1rem;
      font-size: 0.78rem;
      color: #6b7280;
      text-decoration: underline;
    }
  </style>
  <script>
    function startRedirect() {
      setTimeout(function () {
        window.location.href = 'https://penginapankelapasawit.biz.id';
      }, 1500);
    }
  </script>
</head>
<body onload="startRedirect()">
  <div class="status-card">
    <div class="success-icon">&#10003;</div>
    <h1>WiFi Berhasil Terhubung</h1>
    <p>Selamat datang di <strong>Penginapan Kelapa Sawit</strong>. Anda sedang diarahkan ke website resmi kami...</p>
    <a class="btn-primary" href="https://penginapankelapasawit.biz.id">Buka penginapankelapasawit.biz.id</a>
    <a class="status-link" href="$(link-status)">Lihat Status Koneksi WiFi</a>
  </div>
</body>
</html>
```

### Cara Memasang di Router MikroTik (WinBox)
1. Pastikan file `login.html` dan `alogin.html` sudah disimpan di komputer Anda.
2. Buka **WinBox** → menu **Files**, lalu buka folder **`hotspot/`** atau **`flash/hotspot/`** (sesuai `HTML Directory` di **IP → Hotspot → Server Profiles**).
3. Backup `login.html` dan `alogin.html` yang lama (drag ke komputer Anda), lalu drag-and-drop file `login.html` dan `alogin.html` yang baru ke folder tersebut untuk menimpanya.
4. *(Opsional tapi disarankan)* Tambahkan domain ke **Walled Garden** agar halaman dapat dimuat lancar di browser captive portal HP:
   - Buka **IP → Hotspot → Walled Garden → `+`**
   - **Action:** `allow`
   - **Dst. Host:** `*penginapankelapasawit.biz.id`

> **Catatan perangkat HP (Android/iOS):** Beberapa HP menutup jendela pop-up Captive Portal otomatis begitu internet terdeteksi. Menggunakan kombinasi `dst` pada `login.html` + redirect cepat di `alogin.html` + tombol manual memastikan tamu tetap bisa langsung membuka `https://penginapankelapasawit.biz.id`.

---

## 7. Tips Integrasi ke Template MikroTik yang Sudah Ada

Jika Anda sudah memiliki template MikroTik yang sedang dipakai:
1. **Ganti Bagian `<style>`:** Salin bagian CSS `.hero-bg-container`, `.bg-gradient-base`, `.bg-canopy-glow`, `.palm-frond-left`, `.palm-frond-right`, dan animasi `@keyframes` ke file CSS template Anda.
2. **Tempelkan Elemen Background:** Tempatkan `<div class="hero-bg-container">...</div>` tepat setelah tag pembuka `<body>`.
3. **Ubah Warna Tombol & Kartu:**
   * Tombol utama ubah `background-color` ke `#16a34a` (hover `#15803d`).
   * Kartu form login ubah ke putih bersih dengan sedikit transparansi `rgba(255, 255, 255, 0.95)`.
   * Ganti teks header dengan **"Penginapan Kelapa Sawit"** dan sub-judul **"Kota Bangun II, Kutai Kartanegara"**.

