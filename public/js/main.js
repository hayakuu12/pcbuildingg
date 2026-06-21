/* ═══════════════════════════════════════════════════════════
   GLOBAL DYNAMICS — PC Building
═══════════════════════════════════════════════════════════ */

// ── SCROLL REVEAL ────────────────────────────────────────────
const revealObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.classList.add('revealed');
            revealObserver.unobserve(entry.target);
        }
    });
}, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });

function initReveal() {
    document.querySelectorAll('.reveal').forEach(el => revealObserver.observe(el));
}

// ── HEADER SCROLL SHADOW ─────────────────────────────────────
function initHeaderScroll() {
    const header = document.querySelector('header');
    if (!header) return;
    window.addEventListener('scroll', () => {
        header.classList.toggle('header-scrolled', window.scrollY > 30);
    }, { passive: true });
}

// ── SCROLL TO TOP ────────────────────────────────────────────
function initScrollTop() {
    const btn = document.getElementById('scrollTopBtn');
    if (!btn) return;
    window.addEventListener('scroll', () => {
        btn.classList.toggle('visible', window.scrollY > 400);
    }, { passive: true });
    btn.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });
}

// ── TOAST SYSTEM ─────────────────────────────────────────────
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <span class="toast-icon">${type === 'success' ? '✓' : type === 'error' ? '✕' : 'ℹ'}</span>
        <span class="toast-msg">${message}</span>
    `;
    container.appendChild(toast);

    requestAnimationFrame(() => toast.classList.add('toast-show'));

    setTimeout(() => {
        toast.classList.remove('toast-show');
        toast.addEventListener('transitionend', () => toast.remove());
    }, 3200);
}

// ── CART BADGE PULSE ─────────────────────────────────────────
function pulseBadge() {
    const badge = document.querySelector('.cart-badge');
    if (!badge) return;
    badge.classList.remove('badge-pulse');
    void badge.offsetWidth;
    badge.classList.add('badge-pulse');
}

// intercept cart add links to show toast
function initCartToasts() {
    document.querySelectorAll('a[href*="action=add"]').forEach(link => {
        link.addEventListener('click', () => {
            showToast('Produit ajouté au panier !');
        });
    });
}

// ── COUNTER ANIMATION ────────────────────────────────────────
function animateCounter(el, target, duration = 900) {
    const start = performance.now();
    const from  = parseFloat(el.textContent.replace(/[^0-9]/g, '')) || 0;
    function tick(now) {
        const p = Math.min((now - start) / duration, 1);
        const e = 1 - Math.pow(1 - p, 3);
        el.textContent = Math.round(from + (target - from) * e).toLocaleString('fr-FR');
        if (p < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
}

function initCounters() {
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            const el  = entry.target;
            const val = parseFloat(el.dataset.count);
            if (!isNaN(val)) animateCounter(el, val);
            observer.unobserve(el);
        });
    }, { threshold: 0.5 });
    document.querySelectorAll('[data-count]').forEach(el => observer.observe(el));
}

// ── PRODUCT CARD TILT ────────────────────────────────────────
function initTilt() {
    document.querySelectorAll('.product-card, .pcb-card, .admin-card').forEach(card => {
        card.addEventListener('mousemove', e => {
            const rect = card.getBoundingClientRect();
            const x = ((e.clientX - rect.left) / rect.width  - 0.5) * 8;
            const y = ((e.clientY - rect.top)  / rect.height - 0.5) * -8;
            card.style.transform = `translateY(-8px) rotateX(${y}deg) rotateY(${x}deg)`;
        });
        card.addEventListener('mouseleave', () => {
            card.style.transform = '';
        });
    });
}

// ── PAGE TRANSITION ──────────────────────────────────────────
function initPageTransitions() {
    document.querySelectorAll('a[href]').forEach(link => {
        const href = link.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript') ||
            href.includes('action=') || href.includes('mailto')) return;
        link.addEventListener('click', e => {
            const bar = document.getElementById('pageBar');
            if (bar) {
                bar.style.width = '0';
                bar.style.opacity = '1';
                requestAnimationFrame(() => { bar.style.width = '70%'; });
            }
        });
    });
    window.addEventListener('pageshow', () => {
        const bar = document.getElementById('pageBar');
        if (!bar) return;
        bar.style.width = '100%';
        setTimeout(() => { bar.style.opacity = '0'; bar.style.width = '0'; }, 350);
    });
}

// ── INIT ALL ─────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    initReveal();
    initHeaderScroll();
    initScrollTop();
    initCounters();
    initCartToasts();
    initPageTransitions();

    // Tilt only on non-touch devices
    if (!('ontouchstart' in window)) initTilt();
});
