import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import intersect from '@alpinejs/intersect';

Alpine.plugin(focus);
Alpine.plugin(intersect);

// Global store for checkout form submission state (prevents double-submit)
// Uses form's @submit event so it only triggers AFTER browser validation passes
Alpine.store('checkoutForm', {
    submitting: false,
});

// Global store for mobile navigation drawer
Alpine.store('mobileNav', {
    open: false,
    toggle() {
        this.open = !this.open;
        document.body.style.overflow = this.open ? 'hidden' : '';
    },
    close() {
        this.open = false;
        document.body.style.overflow = '';
    },
});

window.Alpine = Alpine;

// Reliable clipboard helper with fallback for mobile WebViews / restricted contexts
window.pksCopyText = async (text) => {
    const value = String(text ?? '');
    if (!value) return false;
    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        try {
            await navigator.clipboard.writeText(value);
            return true;
        } catch {
            // Fall through to execCommand fallback
        }
    }
    try {
        const ta = document.createElement('textarea');
        ta.value = value;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        ta.style.top = '0';
        document.body.appendChild(ta);
        ta.select();
        const ok = document.execCommand('copy');
        document.body.removeChild(ta);
        return ok;
    } catch {
        return false;
    }
};

// Kirim form setelah spinner sempat tergambar & mulai berputar.
// Tanpa jeda ini, navigasi dimulai pada frame yang sama dengan perubahan state sehingga
// animasi roda berputar belum pernah dirender (terlihat diam/beku).
window.pksSubmit = (form) => {
    const go = () => {
        try { HTMLFormElement.prototype.submit.call(form); } catch { form.submit(); }
    };
    if (typeof requestAnimationFrame !== 'function') { go(); return; }
    requestAnimationFrame(() => requestAnimationFrame(() => setTimeout(go, 60)));
};

// Generik: form yang punya roda berputar (svg.animate-spin) dikirim setelah roda sempat tergambar.
// Berlaku untuk semua form berstatus `submitting`/`loading` yang memakai @submit="submitting = true"
// tanpa perlu mengubah tiap halaman. Form yang sudah di-preventDefault (AJAX/validasi gagal) dilewati.
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented || !(form instanceof HTMLFormElement)) return;
    if (form.dataset.pksSubmitting === '1') return;
    if (form.target && form.target !== '_self') return;
    if (!form.querySelector('svg.animate-spin')) return;

    event.preventDefault();
    form.dataset.pksSubmitting = '1';

    const submitter = event.submitter;
    form.querySelectorAll('input[data-pks-submitter="1"]').forEach((el) => el.remove());
    if (submitter && submitter.name) {
        const hidden = document.createElement('input');
        hidden.type = 'hidden';
        hidden.name = submitter.name;
        hidden.value = submitter.value;
        hidden.dataset.pksSubmitter = '1';
        form.appendChild(hidden);
    }

    window.pksSubmit(form);
    // Jika pengguna kembali (BFCache) atau kirim gagal, izinkan kirim ulang.
    setTimeout(() => { delete form.dataset.pksSubmitting; }, 8000);
});

// Capture clean server-rendered member tab HTML BEFORE Alpine.start() mutates DOM
const memberShellEl = document.querySelector('[data-member-shell]');
const initialMemberTabHtml = memberShellEl
    ? (document.getElementById('member-tab-panel')?.innerHTML ?? null)
    : null;

Alpine.start();

if (memberShellEl) {
    import('./member-shell.js')
        .then(({ initMemberShell }) => {
            initMemberShell({ initialHtml: initialMemberTabHtml });
        })
        .catch(() => {
            // Progressive enhancement fallback: native links continue working
        });
}

// Blur native select inputs after value change so their :focus styling (like animated arrows) resets
document.addEventListener('change', (e) => {
    if (e.target && e.target.tagName && e.target.tagName.toLowerCase() === 'select') {
        e.target.blur();
    }
});

// Global page progress bar on navigation
let progressWatchdogTimer = null;

const showProgressBar = () => {
    let bar = document.getElementById('page-progress-bar');
    if (!bar) {
        bar = document.createElement('div');
        bar.id = 'page-progress-bar';
        document.body.prepend(bar);
    }
    clearTimeout(progressWatchdogTimer);
    bar.style.width = '0%';
    bar.style.opacity = '1';
    setTimeout(() => { bar.style.width = '75%'; }, 20);

    // Watchdog fallback: reset bar if page navigation does not occur within 3 seconds
    progressWatchdogTimer = setTimeout(() => {
        completeProgressBar();
    }, 3000);
};

const completeProgressBar = () => {
    clearTimeout(progressWatchdogTimer);
    const bar = document.getElementById('page-progress-bar');
    if (bar) {
        bar.style.width = '100%';
        setTimeout(() => {
            bar.style.opacity = '0';
            setTimeout(() => { bar.style.width = '0%'; }, 300);
        }, 150);
    }
};

window.addEventListener('pageshow', () => {
    completeProgressBar();
    document.body.style.overflow = '';
    document.querySelectorAll('form[data-pks-submitting]').forEach((f) => {
        delete f.dataset.pksSubmitting;
        f.querySelectorAll('input[data-pks-submitter="1"]').forEach((el) => el.remove());
    });
    if (window.Alpine && window.Alpine.store('mobileNav')) {
        window.Alpine.store('mobileNav').close();
    }
});
window.addEventListener('hashchange', completeProgressBar);

document.addEventListener('click', (e) => {
    const link = e.target.closest('a');
    if (!link) return;
    const href = link.getAttribute('href');
    if (!href || href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('tel:') || href.startsWith('mailto:') || link.target === '_blank' || link.hasAttribute('download')) {
        return;
    }

    // Ignore clicks if modifier keys are pressed or default is already prevented
    if (e.ctrlKey || e.metaKey || e.shiftKey || e.defaultPrevented) {
        return;
    }

    // Ignore in-page anchor jumps or links to the exact same page
    if (link.origin === window.location.origin) {
        const isSamePath = link.pathname.replace(/\/+$/, '') === window.location.pathname.replace(/\/+$/, '');
        const isSameSearch = (link.search || '') === (window.location.search || '');
        if (isSamePath && isSameSearch) {
            // Same page anchor navigation (e.g. /#cari-kamar) or click on current link
            return;
        }
        showProgressBar();
    }
});

