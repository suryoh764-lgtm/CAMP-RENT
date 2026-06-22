/* ============================================================
   CAMPRENT PRO — Shared App Utilities
   ============================================================ */

const API_BASE = '/website bo/public/index.php';
const ENDPOINTS = {
  login:      '/api/v1/auth/login',
  register:   '/api/v1/auth/register',
  me:         '/api/v1/auth/me',
  logout:     '/api/v1/auth/logout',
  equipment:  '/api/v1/equipment',
  categories: '/api/v1/categories',
  bookings:   '/api/v1/bookings',
  invoices:   '/api/v1/invoices',
  finance:    '/api/v1/finance/revenue',
  warehouse:  '/api/v1/warehouse/logs',
};

/* ── Auth Helpers ── */
const Auth = {
  getToken()  { return localStorage.getItem('cr_token'); },
  getUser()   { const u = localStorage.getItem('cr_user'); return u ? JSON.parse(u) : null; },
  setSession(token, user) {
    localStorage.setItem('cr_token', token);
    localStorage.setItem('cr_user', JSON.stringify(user));
  },
  clearSession() {
    localStorage.removeItem('cr_token');
    localStorage.removeItem('cr_user');
  },
  isLoggedIn() { return !!this.getToken(); },
  isAdmin()    { const u = this.getUser(); return u && ['admin','superadmin'].includes(u.role); },
  isWarehouse(){ const u = this.getUser(); return u && u.role === 'warehouse'; },
  isFinance()  { const u = this.getUser(); return u && u.role === 'finance'; },
  requireLogin(redirect = 'auth.html') {
    if (!this.isLoggedIn()) { window.location.href = redirect; return false; }
    return true;
  },
  requireAdmin(redirect = 'index.html') {
    if (!this.isAdmin()) { Toast.show('Akses ditolak', 'error'); setTimeout(() => window.location.href = redirect, 1500); return false; }
    return true;
  },
  getInitials() {
    const u = this.getUser();
    if (!u) return '?';
    return u.name.split(' ').map(w => w[0]).join('').slice(0,2).toUpperCase();
  }
};

/* ── API Client ── */
const API = {
  async request(method, endpoint, data = null, auth = true) {
    const url = API_BASE + '?path=' + encodeURIComponent(endpoint);
    const headers = { 'Content-Type': 'application/json' };
    if (auth && Auth.getToken()) headers['Authorization'] = 'Bearer ' + Auth.getToken();
    const opts = { method, headers };
    if (data && method !== 'GET') opts.body = JSON.stringify(data);
    try {
      const res = await fetch(url, opts);
      const json = await res.json();
      if (!res.ok) throw new Error(json.message || 'Request failed');
      return json;
    } catch (e) {
      throw e;
    }
  },
  get(ep, auth=true)          { return this.request('GET',    ep, null, auth); },
  post(ep, data, auth=true)   { return this.request('POST',   ep, data, auth); },
  put(ep, data, auth=true)    { return this.request('PUT',    ep, data, auth); },
  delete(ep, auth=true)       { return this.request('DELETE', ep, null, auth); },
};

/* ── Demo Data (Fallback when API unavailable) ── */
const DemoData = {
  categories: [
    { id:1, slug:'tenda',        name:'Tenda',            icon:'fa-campground',      count:3 },
    { id:2, slug:'sleeping-bag', name:'Sleeping Bag',     icon:'fa-bed',             count:2 },
    { id:3, slug:'kompor',       name:'Kompor & Dapur',   icon:'fa-fire-burner',     count:2 },
    { id:4, slug:'carrier',      name:'Carrier & Tas',    icon:'fa-hiking',          count:2 },
    { id:5, slug:'matras',       name:'Matras & Hammock', icon:'fa-mattress-pillow', count:2 },
    { id:6, slug:'aksesoris',    name:'Aksesoris',        icon:'fa-toolbox',         count:2 },
  ],
  equipment: [
    { id:1,  category:'Tenda',        name:'Tenda Eiger Alfa 4P',          brand:'Eiger',        price_per_day:150000, avg_rating:4.65, stock_available:8,  total_rentals:142, emoji:'⛺' },
    { id:2,  category:'Tenda',        name:'Tenda Consina Magnum 2P',      brand:'Consina',      price_per_day:100000, avg_rating:4.40, stock_available:0,  total_rentals:72,  emoji:'🏕️' },
    { id:3,  category:'Tenda',        name:'Tenda Naturehike Cloud Up 3P', brand:'Naturehike',   price_per_day:175000, avg_rating:4.80, stock_available:5,  total_rentals:56,  emoji:'⛺' },
    { id:4,  category:'Sleeping Bag', name:'Sleeping Bag Eiger -10°C',     brand:'Eiger',        price_per_day:50000,  avg_rating:4.50, stock_available:15, total_rentals:118, emoji:'🛏️' },
    { id:5,  category:'Sleeping Bag', name:'Sleeping Bag Rei 300',         brand:'Rei',          price_per_day:40000,  avg_rating:4.30, stock_available:12, total_rentals:88,  emoji:'🛌' },
    { id:6,  category:'Kompor',       name:'Kompor MSR PocketRocket 2',    brand:'MSR',          price_per_day:35000,  avg_rating:4.70, stock_available:2,  total_rentals:84,  emoji:'🔥' },
    { id:7,  category:'Kompor',       name:'Cookset GSI Pinnacle Soloist', brand:'GSI',          price_per_day:40000,  avg_rating:4.55, stock_available:5,  total_rentals:62,  emoji:'🍳' },
    { id:8,  category:'Carrier',      name:'Carrier Deuter Aircontact 60', brand:'Deuter',       price_per_day:75000,  avg_rating:4.60, stock_available:6,  total_rentals:96,  emoji:'🎒' },
    { id:9,  category:'Carrier',      name:'Daypack Osprey Talon 22',      brand:'Osprey',       price_per_day:35000,  avg_rating:4.45, stock_available:7,  total_rentals:54,  emoji:'🎒' },
    { id:10, category:'Matras',       name:'Matras Thermarest Z Lite Sol', brand:'Thermarest',   price_per_day:25000,  avg_rating:4.35, stock_available:13, total_rentals:76,  emoji:'🛏️' },
    { id:11, category:'Matras',       name:'Hammock Ticket To The Moon',   brand:'TTTM',         price_per_day:30000,  avg_rating:4.50, stock_available:9,  total_rentals:48,  emoji:'🌴' },
    { id:12, category:'Aksesoris',    name:'Headlamp Petzl Actik Core',    brand:'Petzl',        price_per_day:20000,  avg_rating:4.65, stock_available:18, total_rentals:92,  emoji:'🔦' },
    { id:13, category:'Aksesoris',    name:'Trekking Pole Black Diamond',  brand:'Black Diamond', price_per_day:25000, avg_rating:4.40, stock_available:11, total_rentals:68,  emoji:'🥾' },
  ],
  bookings: [
    { id:1, booking_code:'ORD-2026-0042', equipment:'Tenda Eiger Alfa 4P', start_date:'2026-06-20', end_date:'2026-06-23', quantity:1, total_amount:450000, status:'active', duration_days:3 },
    { id:2, booking_code:'ORD-2026-0038', equipment:'Sleeping Bag Eiger',  start_date:'2026-06-10', end_date:'2026-06-12', quantity:2, total_amount:300000, status:'completed', duration_days:2 },
    { id:3, booking_code:'ORD-2026-0031', equipment:'Carrier Deuter 60L',  start_date:'2026-05-28', end_date:'2026-06-01', quantity:1, total_amount:450000, status:'returned', duration_days:4 },
  ],
};

/* ── Toast Notifications ── */
const Toast = {
  container: null,
  init() {
    this.container = document.getElementById('toast-container');
    if (!this.container) {
      this.container = document.createElement('div');
      this.container.className = 'toast-container';
      this.container.id = 'toast-container';
      document.body.appendChild(this.container);
    }
  },
  show(message, type = 'info', duration = 3500) {
    if (!this.container) this.init();
    const icons = { success:'fa-circle-check', error:'fa-circle-xmark', warning:'fa-triangle-exclamation', info:'fa-circle-info' };
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    toast.innerHTML = `
      <i class="fa-solid ${icons[type] || icons.info} toast-icon"></i>
      <span class="toast-text">${message}</span>
      <i class="fa-solid fa-xmark toast-close" onclick="this.parentElement.remove()"></i>
    `;
    this.container.appendChild(toast);
    setTimeout(() => toast.remove(), duration);
  }
};

/* ── Format Helpers ── */
const Fmt = {
  currency(n) {
    if (!n && n !== 0) return '-';
    return 'Rp ' + Number(n).toLocaleString('id-ID');
  },
  date(d) {
    if (!d) return '-';
    return new Date(d).toLocaleDateString('id-ID', { day:'numeric', month:'long', year:'numeric' });
  },
  dateShort(d) {
    if (!d) return '-';
    return new Date(d).toLocaleDateString('id-ID', { day:'numeric', month:'short', year:'numeric' });
  },
  rating(r) {
    const n = parseFloat(r) || 0;
    const full = Math.floor(n);
    const half = n - full >= 0.5 ? 1 : 0;
    const empty = 5 - full - half;
    return '★'.repeat(full) + (half ? '½' : '') + '☆'.repeat(empty);
  },
  statusBadge(status) {
    const map = {
      pending:         { label:'Menunggu',   cls:'status-pending' },
      verified:        { label:'Terverifikasi', cls:'status-active' },
      payment_pending: { label:'Bayar',      cls:'status-pending' },
      paid:            { label:'Lunas',      cls:'status-paid' },
      active:          { label:'Aktif',      cls:'status-active' },
      returned:        { label:'Dikembalikan', cls:'status-returned' },
      completed:       { label:'Selesai',    cls:'status-completed' },
      cancelled:       { label:'Dibatalkan', cls:'status-cancelled' },
      overdue:         { label:'Terlambat',  cls:'status-overdue' },
      disputed:        { label:'Sengketa',   cls:'status-overdue' },
    };
    const s = map[status] || { label: status, cls: 'badge-gray' };
    return `<span class="badge ${s.cls}">${s.label}</span>`;
  },
  stockBadge(n) {
    if (n <= 0) return `<span class="badge badge-red">Habis</span>`;
    if (n <= 2) return `<span class="badge badge-orange">Sisa ${n}</span>`;
    return `<span class="badge badge-green">Tersedia ${n}</span>`;
  }
};

/* ── Navbar Active State ── */
function setNavActive() {
  const path = window.location.pathname.split('/').pop() || 'index.html';
  document.querySelectorAll('.nav-link, .mobile-nav-link, .sidebar-nav-link').forEach(link => {
    const href = link.getAttribute('href') || '';
    if (href.includes(path) || (path === 'index.html' && href === 'index.html')) {
      link.classList.add('active');
    }
  });
}

/* ── Update Navbar for logged-in state ── */
function updateNavAuth() {
  const user = Auth.getUser();
  const loginBtn   = document.getElementById('nav-login-btn');
  const registerBtn= document.getElementById('nav-register-btn');
  const userMenu   = document.getElementById('nav-user-menu');
  const userInitials = document.getElementById('nav-user-initials');
  const userName   = document.getElementById('nav-user-name');

  if (user) {
    loginBtn   && (loginBtn.style.display   = 'none');
    registerBtn && (registerBtn.style.display = 'none');
    userMenu   && (userMenu.style.display   = 'flex');
    userInitials && (userInitials.textContent = Auth.getInitials());
    userName   && (userName.textContent     = user.name.split(' ')[0]);
  } else {
    loginBtn   && (loginBtn.style.display   = '');
    registerBtn && (registerBtn.style.display = '');
    userMenu   && (userMenu.style.display   = 'none');
  }
}

/* ── Smooth scroll for anchor links ── */
function initSmoothScroll() {
  document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
      const id = a.getAttribute('href').slice(1);
      const el = document.getElementById(id);
      if (el) { e.preventDefault(); el.scrollIntoView({ behavior: 'smooth' }); }
    });
  });
}

/* ── Counter animation ── */
function animateCounter(el, target, duration = 1800) {
  let start = 0;
  const step = timestamp => {
    if (!start) start = timestamp;
    const progress = Math.min((timestamp - start) / duration, 1);
    const eased = 1 - Math.pow(1 - progress, 3);
    el.textContent = Math.floor(eased * target).toLocaleString('id-ID');
    if (progress < 1) requestAnimationFrame(step);
  };
  requestAnimationFrame(step);
}

/* ── Intersection Observer for animations ── */
function initScrollAnimations() {
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('animate-in');
        // Counter
        if (entry.target.dataset.counter) {
          animateCounter(entry.target, parseInt(entry.target.dataset.counter));
        }
      }
    });
  }, { threshold: 0.15 });
  document.querySelectorAll('[data-animate], [data-counter]').forEach(el => observer.observe(el));
}

/* ── Mobile menu toggle ── */
function initMobileMenu() {
  const ham     = document.getElementById('hamburger');
  const menu    = document.getElementById('mobile-menu');
  const overlay = document.getElementById('mobile-overlay');
  const close   = document.getElementById('mobile-menu-close');
  const toggle  = () => {
    menu?.classList.toggle('open');
    overlay?.classList.toggle('open');
  };
  ham?.addEventListener('click', toggle);
  close?.addEventListener('click', toggle);
  overlay?.addEventListener('click', toggle);
}

/* ── Navbar scroll effect ── */
function initNavbarScroll() {
  const nav = document.getElementById('navbar');
  if (!nav) return;
  const handler = () => nav.classList.toggle('scrolled', window.scrollY > 60);
  window.addEventListener('scroll', handler, { passive: true });
  handler();
}

/* ── Modal helpers ── */
const Modal = {
  open(id)  { document.getElementById(id)?.classList.add('open'); },
  close(id) { document.getElementById(id)?.classList.remove('open'); },
  closeAll() { document.querySelectorAll('.modal-backdrop').forEach(m => m.classList.remove('open')); }
};

/* ── Logout ── */
function logout() {
  Auth.clearSession();
  Toast.show('Berhasil logout', 'success');
  setTimeout(() => window.location.href = 'index.html', 1000);
}

/* ── Sidebar toggle (dashboard) ── */
function initSidebarToggle() {
  const toggle  = document.getElementById('sidebar-toggle');
  const sidebar = document.getElementById('sidebar');
  toggle?.addEventListener('click', () => sidebar?.classList.toggle('open'));
}

/* ── Global init ── */
document.addEventListener('DOMContentLoaded', () => {
  Toast.init();
  setNavActive();
  updateNavAuth();
  initSmoothScroll();
  initScrollAnimations();
  initMobileMenu();
  initNavbarScroll();
  initSidebarToggle();

  // Close modal on backdrop click
  document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
    backdrop.addEventListener('click', e => {
      if (e.target === backdrop) backdrop.classList.remove('open');
    });
  });

  // Logout buttons
  document.querySelectorAll('[data-logout]').forEach(btn => {
    btn.addEventListener('click', logout);
  });
});
