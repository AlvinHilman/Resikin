/**
 * FILE: script.js — Resikin v2.0
 * Handles: SPA page navigation, price calculator,
 *          FAQ accordion, form validation, delete confirm, animations
 */

// ============================================================
// DATA PAKET LAYANAN
// ============================================================
const PAKET = {
    "Paket Kamar (1 Kamar)":          { harga: 80000,  icon: "🛏️",  desc: "1 kamar tidur + sapu, pel, lap debu" },
    "Paket Kamar (2 Kamar)":          { harga: 140000, icon: "🛏️",  desc: "2 kamar tidur + kamar mandi" },
    "Paket Rumah Tipe 36":            { harga: 250000, icon: "🏠",  desc: "Seluruh ruangan tipe 36, ~3 jam kerja" },
    "Paket Rumah Tipe 45":            { harga: 350000, icon: "🏠",  desc: "Seluruh ruangan tipe 45, ~4 jam kerja" },
    "Paket Komplit (Seluruh Rumah)":  { harga: 500000, icon: "🏡",  desc: "Bersih total seluruh area + cuci kamar mandi" },
    "Paket Deep Cleaning":            { harga: 750000, icon: "✨",  desc: "Pembersihan mendalam + disinfektan total" }
};

// ============================================================
// UTILITY FUNCTIONS
// ============================================================
const rupiah = n => "Rp " + n.toLocaleString("id-ID");

/** Tutup alert dengan animasi */
function tutupAlert(id) {
    const el = document.getElementById(id);
    if (!el) return;
    el.style.transition = "opacity 0.3s, transform 0.3s";
    el.style.opacity = "0"; el.style.transform = "translateY(-6px)";
    setTimeout(() => el.remove(), 300);
}

/** Konfirmasi hapus sebelum redirect */
function konfirmasiHapus(id, nama) {
    const ok = confirm("⚠️ Hapus Pesanan?\n\nAkan menghapus data milik:\n» " + nama + "\n\nTindakan ini TIDAK bisa dibatalkan.\nLanjutkan?");
    if (ok) {
        const row = document.getElementById("row-" + id);
        if (row) { row.style.opacity = "0.4"; row.style.transition = "0.3s"; }
        window.location.href = "admin.php?aksi=hapus&id=" + id;
    }
}

// ============================================================
// KALKULATOR HARGA REAL-TIME
// ============================================================
function updateHarga() {
    const select   = document.getElementById("jenis_layanan");
    const box      = document.getElementById("price-preview");
    const hiddenHarga = document.getElementById("total_harga");
    if (!select) return;

    const pilihan = select.value;
    if (!pilihan || !PAKET[pilihan]) {
        if (box) { box.classList.remove("show"); }
        if (hiddenHarga) hiddenHarga.value = "";
        updateOrderStep(1);
        return;
    }

    const p = PAKET[pilihan];
    if (box) {
        document.getElementById("prev-name").textContent   = p.icon + " " + pilihan;
        document.getElementById("prev-amount").textContent = rupiah(p.harga);
        document.getElementById("prev-note").textContent   = "📋 " + p.desc;
        box.classList.add("show");
    }
    if (hiddenHarga) hiddenHarga.value = p.harga;
    updateOrderStep(2);
}

// ============================================================
// ORDER STEP INDICATOR
// ============================================================
function updateOrderStep(step) {
    for (let i = 1; i <= 3; i++) {
        const stepEl = document.getElementById("step-" + i);
        const lineEl = document.getElementById("line-" + i);
        if (!stepEl) continue;
        stepEl.classList.remove("active", "done");
        if (i < step) stepEl.classList.add("done");
        else if (i === step) stepEl.classList.add("active");
        if (lineEl) lineEl.classList.toggle("done", i < step);
    }
}

// ============================================================
// FAQ ACCORDION
// ============================================================
function toggleFaq(btn) {
    const item = btn.closest(".faq-item");
    const isOpen = item.classList.contains("open");
    // Tutup semua
    document.querySelectorAll(".faq-item.open").forEach(el => el.classList.remove("open"));
    // Buka yang diklik (jika belum terbuka)
    if (!isOpen) item.classList.add("open");
}

// ============================================================
// SCROLL ANIMATIONS (Intersection Observer)
// ============================================================
function initScrollAnimations() {
    const els = document.querySelectorAll(
        ".layanan-card, .step-card, .testi-card, .stat-card, .hero-card-float"
    );
    if (!("IntersectionObserver" in window)) {
        els.forEach(el => el.style.opacity = "1");
        return;
    }
    const obs = new IntersectionObserver((entries) => {
        entries.forEach((entry, i) => {
            if (entry.isIntersecting) {
                setTimeout(() => {
                    entry.target.style.opacity   = "1";
                    entry.target.style.transform = "translateY(0)";
                }, i * 60);
                obs.unobserve(entry.target);
            }
        });
    }, { threshold: 0.1 });

    els.forEach(el => {
        el.style.opacity   = "0";
        el.style.transform = "translateY(20px)";
        el.style.transition = "opacity 0.5s ease, transform 0.5s ease";
        obs.observe(el);
    });
}

// ============================================================
// STICKY NAVBAR SHADOW
// ============================================================
function initNavbarScroll() {
    const navbar = document.querySelector(".navbar");
    if (!navbar) return;
    window.addEventListener("scroll", () => {
        if (window.scrollY > 10) {
            navbar.style.boxShadow = "0 4px 20px rgba(20,184,166,0.12)";
        } else {
            navbar.style.boxShadow = "0 1px 12px rgba(20,184,166,0.08)";
        }
    }, { passive: true });
}

// ============================================================
// MOBILE NAV TOGGLE
// ============================================================
function initMobileNav() {
    const btn = document.querySelector(".nav-hamburger");
    const links = document.querySelector(".nav-links");
    if (!btn || !links) return;
    btn.addEventListener("click", () => {
        const isOpen = links.style.display === "flex";
        links.style.display = isOpen ? "" : "flex";
        if (!isOpen) {
            links.style.flexDirection = "column";
            links.style.position = "absolute";
            links.style.top = "70px"; links.style.left = "0"; links.style.right = "0";
            links.style.background = "#fff";
            links.style.padding = "1rem";
            links.style.borderBottom = "1px solid #e2e8f0";
            links.style.boxShadow = "0 8px 20px rgba(0,0,0,0.06)";
            links.style.zIndex = "999";
        }
    });
}

// ============================================================
// ADMIN TABLE ROW ANIMATIONS
// ============================================================
function initTableAnimations() {
    const rows = document.querySelectorAll("tbody tr");
    rows.forEach((row, i) => {
        row.style.opacity   = "0";
        row.style.transform = "translateX(-8px)";
        row.style.transition = "opacity 0.3s ease, transform 0.3s ease";
        setTimeout(() => {
            row.style.opacity   = "1";
            row.style.transform = "translateX(0)";
        }, 40 + i * 35);
    });
}

// ============================================================
// ADMIN STAT CARD COUNTER ANIMATION
// ============================================================
function animateCounter(el, target, duration = 800) {
    if (!el) return;
    const start = performance.now();
    const step = (now) => {
        const elapsed = now - start;
        const progress = Math.min(elapsed / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3); // ease-out cubic
        const current = Math.round(eased * target);
        el.textContent = current;
        if (progress < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
}

// ============================================================
// FORM VALIDATION — Order Form
// ============================================================
function initOrderFormValidation() {
    const form = document.getElementById("form-pesan");
    if (!form) return;

    // Tanggal minimum = hari ini
    const tanggalEl = document.getElementById("tanggal_pesan");
    if (tanggalEl) tanggalEl.min = new Date().toISOString().split("T")[0];

    // Submit validation
    form.addEventListener("submit", (e) => {
        const fields = ["nama_pelanggan", "no_hp", "alamat", "jenis_layanan", "tanggal_pesan"];
        let valid = true;

        fields.forEach(name => {
            const el = document.getElementById(name);
            if (el && !el.value.trim()) {
                el.style.borderColor = "#f43f5e";
                el.style.boxShadow = "0 0 0 3px rgba(244,63,94,0.1)";
                valid = false;
                // Hilangkan merah setelah diketik
                el.addEventListener("input", () => {
                    el.style.borderColor = "";
                    el.style.boxShadow = "";
                }, { once: true });
            }
        });

        const hp = document.getElementById("no_hp");
        if (hp && hp.value && !/^[0-9+]{10,15}$/.test(hp.value.trim())) {
            hp.style.borderColor = "#f43f5e";
            valid = false;
        }

        if (!valid) {
            e.preventDefault();
            // Scroll ke field pertama yang error
            const firstError = form.querySelector('[style*="f43f5e"]');
            if (firstError) firstError.scrollIntoView({ behavior: "smooth", block: "center" });
            return;
        }

        // Loading state
        const btn = document.getElementById("btn-submit");
        if (btn) { btn.classList.add("loading"); btn.disabled = true; }
        updateOrderStep(3);
    });

    // Init step indicator
    updateOrderStep(1);
    const layananEl = document.getElementById("jenis_layanan");
    if (layananEl) {
        layananEl.addEventListener("change", updateHarga);
        if (layananEl.value) updateHarga();
    }
}

// ============================================================
// AUTO-CLOSE ALERTS
// ============================================================
function initAutoCloseAlerts() {
    document.querySelectorAll(".alert").forEach((el, i) => {
        setTimeout(() => {
            el.style.transition = "opacity 0.4s, transform 0.4s";
            el.style.opacity = "0"; el.style.transform = "translateY(-6px)";
            setTimeout(() => el.remove(), 400);
        }, 5000 + i * 400);
    });
}

// ============================================================
// SMOOTH SCROLL FOR ANCHOR LINKS
// ============================================================
function initSmoothScroll() {
    document.querySelectorAll('a[href^="#"]').forEach(a => {
        a.addEventListener("click", (e) => {
            const target = document.querySelector(a.getAttribute("href"));
            if (target) { e.preventDefault(); target.scrollIntoView({ behavior: "smooth", block: "start" }); }
        });
    });
}

// ============================================================
// INIT ON DOM READY
// ============================================================
document.addEventListener("DOMContentLoaded", () => {
    initScrollAnimations();
    initNavbarScroll();
    initMobileNav();
    initAutoCloseAlerts();
    initSmoothScroll();

    // Page-specific inits
    if (document.getElementById("form-pesan"))  initOrderFormValidation();
    if (document.querySelector("tbody"))        initTableAnimations();

    // Animate stat counters on admin page
    document.querySelectorAll(".stat-value[data-count]").forEach(el => {
        const target = parseInt(el.dataset.count, 10);
        if (!isNaN(target)) animateCounter(el, target);
    });
});

// ============================================================
// TAMBAHAN v3.0 — Alert dari redirect (GET parameter)
// Dipakai di riwayat.php saat balik dari ulasan_simpan.php
// ============================================================
(function handleRedirectAlert() {
    const params = new URLSearchParams(window.location.search);
    const alertType = params.get('alert');
    const alertMsg  = params.get('msg');
    if (!alertType || !alertMsg) return;

    // Buat elemen alert dinamis
    const div = document.createElement('div');
    div.className = 'alert alert-' + alertType;
    div.id = 'redirect-alert';
    div.style.cssText = 'position:fixed;top:80px;right:1rem;z-index:500;max-width:360px;animation:slideInRight 0.35s ease;';
    div.innerHTML = `
        <span class="alert-icon">${alertType === 'success' ? '✅' : '❌'}</span>
        <div class="alert-content">${decodeURIComponent(alertMsg)}</div>
        <button class="alert-close" onclick="tutupAlert('redirect-alert')">✕</button>
    `;
    document.body.appendChild(div);

    // Auto-tutup setelah 5 detik
    setTimeout(() => tutupAlert('redirect-alert'), 5000);

    // Bersihkan URL agar parameter tidak muncul lagi setelah refresh
    const cleanUrl = window.location.pathname;
    window.history.replaceState({}, document.title, cleanUrl);
})();

// ============================================================
// TAMBAHAN v3.0 — Body scroll lock saat modal terbuka
// ============================================================
const _origBukaModal = window.bukaModalUlasan;
if (typeof bukaModalUlasan !== 'undefined') {
    window.bukaModalUlasan = function(id, nama) {
        document.body.classList.add('modal-open');
        if (_origBukaModal) _origBukaModal(id, nama);
    };
}
const _origTutupModal = window.tutupModal;
if (typeof tutupModal !== 'undefined') {
    window.tutupModal = function() {
        document.body.classList.remove('modal-open');
        if (_origTutupModal) _origTutupModal();
    };
}
