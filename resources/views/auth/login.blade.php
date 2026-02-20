<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Login — {{ config('app.name', 'SIAKAD') }}</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
  --ink:       #0f1923;
  --ink-light: #3d4f61;
  --muted:     #8096ac;
  --rule:      #dce5ef;
  --surface:   #f4f7fa;
  --white:     #ffffff;
  --accent:    #1a56db;
  --accent-dk: #1342b0;
  --danger:    #dc2626;
  --warn:      #d97706;
  --ok:        #059669;
  --serif: 'DM Serif Display', Georgia, serif;
  --sans:  'DM Sans', system-ui, sans-serif;
}

body {
  font-family: var(--sans);
  background: var(--surface);
  color: var(--ink);
  min-height: 100vh;
  display: grid;
  grid-template-columns: 1fr 1fr;
}

/* ── Left Panel ── */
.panel-left {
  background: var(--ink);
  position: relative;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  padding: 56px 64px;
}

/* Geometric pattern background */
.panel-left::before {
  content: '';
  position: absolute;
  inset: 0;
  background-image:
    radial-gradient(circle at 20% 20%, rgba(26,86,219,0.15) 0%, transparent 50%),
    radial-gradient(circle at 80% 80%, rgba(26,86,219,0.08) 0%, transparent 50%),
    repeating-linear-gradient(
      45deg,
      transparent,
      transparent 40px,
      rgba(255,255,255,0.012) 40px,
      rgba(255,255,255,0.012) 41px
    );
}

.panel-left::after {
  content: '';
  position: absolute;
  bottom: -120px;
  right: -120px;
  width: 500px;
  height: 500px;
  border-radius: 50%;
  border: 1px solid rgba(26,86,219,0.2);
  animation: pulse-ring 6s ease-in-out infinite;
}

@keyframes pulse-ring {
  0%, 100% { transform: scale(1);   opacity: 0.4; }
  50%       { transform: scale(1.05); opacity: 0.8; }
}

.brand {
  position: relative;
  z-index: 1;
  animation: fade-up 0.8s ease both;
}

.brand-mark {
  display: inline-flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 48px;
}

.brand-icon {
  width: 44px; height: 44px;
  background: var(--accent);
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
}

.brand-icon svg { width: 22px; height: 22px; color: white; }
.brand-name { font-family: var(--serif); font-size: 1.25rem; color: white; letter-spacing: 0.02em; }

.hero-text {
  margin-bottom: 64px;
}

.hero-text h1 {
  font-family: var(--serif);
  font-size: clamp(2rem, 3.5vw, 2.8rem);
  color: white;
  line-height: 1.2;
  margin-bottom: 20px;
}

.hero-text h1 em {
  font-style: italic;
  color: #7faff5;
}

.hero-text p {
  color: var(--muted);
  font-size: 0.95rem;
  line-height: 1.7;
  max-width: 380px;
}

.feature-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.feature-item {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  animation: fade-up 0.8s ease both;
}

.feature-item:nth-child(1) { animation-delay: 0.1s; }
.feature-item:nth-child(2) { animation-delay: 0.2s; }
.feature-item:nth-child(3) { animation-delay: 0.3s; }

.feature-dot {
  width: 8px; height: 8px;
  background: var(--accent);
  border-radius: 50%;
  margin-top: 6px;
  flex-shrink: 0;
}

.feature-item span { color: rgba(255,255,255,0.65); font-size: 0.875rem; line-height: 1.6; }
.feature-item strong { color: rgba(255,255,255,0.9); font-weight: 500; }

.panel-left-footer {
  position: relative;
  z-index: 1;
  color: rgba(255,255,255,0.3);
  font-size: 0.78rem;
}

/* ── Right Panel ── */
.panel-right {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 48px 32px;
}

.login-card {
  width: 100%;
  max-width: 420px;
  animation: fade-up 0.6s ease both;
  animation-delay: 0.1s;
}

.login-card-header {
  margin-bottom: 36px;
}

.login-card-header h2 {
  font-family: var(--serif);
  font-size: 1.9rem;
  color: var(--ink);
  margin-bottom: 8px;
}

.login-card-header p {
  color: var(--ink-light);
  font-size: 0.9rem;
}

/* Alert banners */
.alert {
  padding: 12px 16px;
  border-radius: 8px;
  font-size: 0.85rem;
  margin-bottom: 20px;
  display: flex;
  align-items: flex-start;
  gap: 10px;
  line-height: 1.5;
}
.alert-error   { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
.alert-success { background: #f0fdf4; color: #14532d; border: 1px solid #bbf7d0; }
.alert-info    { background: #eff6ff; color: #1e3a5f; border: 1px solid #bfdbfe; }
.alert-warn    { background: #fffbeb; color: #78350f; border: 1px solid #fde68a; }
.alert-icon    { font-size: 1rem; flex-shrink: 0; }

/* Form */
.form-group {
  margin-bottom: 20px;
}

.form-label {
  display: block;
  font-size: 0.82rem;
  font-weight: 600;
  color: var(--ink);
  margin-bottom: 8px;
  letter-spacing: 0.01em;
}

.input-wrap {
  position: relative;
}

.input-icon {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--muted);
  display: flex;
  pointer-events: none;
}

.form-control {
  width: 100%;
  height: 48px;
  padding: 0 44px 0 42px;
  background: white;
  border: 1.5px solid var(--rule);
  border-radius: 10px;
  font-family: var(--sans);
  font-size: 0.92rem;
  color: var(--ink);
  transition: border-color 0.15s, box-shadow 0.15s;
  outline: none;
}

.form-control:focus {
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(26,86,219,0.12);
}

.form-control.is-invalid {
  border-color: var(--danger);
  box-shadow: 0 0 0 3px rgba(220,38,38,0.08);
}

.form-control::placeholder { color: #b0bec5; }

.btn-eye {
  position: absolute;
  right: 14px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  cursor: pointer;
  color: var(--muted);
  display: flex;
  padding: 0;
  transition: color 0.15s;
}
.btn-eye:hover { color: var(--ink); }

.field-error {
  display: flex;
  align-items: center;
  gap: 5px;
  margin-top: 6px;
  color: var(--danger);
  font-size: 0.78rem;
}

/* Checkbox */
.form-check {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 24px;
}

.form-check-input {
  width: 17px; height: 17px;
  accent-color: var(--accent);
  cursor: pointer;
  flex-shrink: 0;
}

.form-check-label {
  font-size: 0.875rem;
  color: var(--ink-light);
  cursor: pointer;
  user-select: none;
}

/* Forgot password link */
.forgot-link {
  margin-left: auto;
  font-size: 0.82rem;
  color: var(--accent);
  text-decoration: none;
  font-weight: 500;
}
.forgot-link:hover { text-decoration: underline; }

.form-check-row {
  display: flex;
  align-items: center;
  margin-bottom: 24px;
}

/* Submit button */
.btn-primary {
  width: 100%;
  height: 50px;
  background: var(--accent);
  color: white;
  border: none;
  border-radius: 10px;
  font-family: var(--sans);
  font-size: 0.95rem;
  font-weight: 600;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  letter-spacing: 0.01em;
  transition: background 0.15s, transform 0.1s, box-shadow 0.15s;
  position: relative;
  overflow: hidden;
}

.btn-primary:hover {
  background: var(--accent-dk);
  box-shadow: 0 4px 16px rgba(26,86,219,0.35);
}

.btn-primary:active { transform: translateY(1px); }

.btn-primary::after {
  content: '';
  position: absolute;
  inset: 0;
  background: linear-gradient(135deg, rgba(255,255,255,0.1) 0%, transparent 60%);
  pointer-events: none;
}

.btn-primary:disabled {
  opacity: 0.65;
  cursor: not-allowed;
}

/* Role badges */
.role-hint {
  margin-top: 28px;
  padding: 16px;
  background: var(--surface);
  border-radius: 10px;
  border: 1px solid var(--rule);
}

.role-hint-title {
  font-size: 0.72rem;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: var(--muted);
  margin-bottom: 10px;
  font-weight: 600;
}

.role-badges {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}

.role-badge {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 5px 10px;
  border-radius: 20px;
  font-size: 0.75rem;
  font-weight: 500;
}

.role-badge.admin    { background:#eff6ff; color:#1e40af; }
.role-badge.dosen    { background:#f0fdf4; color:#166534; }
.role-badge.mahasiswa{ background:#fdf4ff; color:#7e22ce; }

/* Animations */
@keyframes fade-up {
  from { opacity: 0; transform: translateY(16px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* Spinner */
.spinner {
  width: 18px; height: 18px;
  border: 2px solid rgba(255,255,255,0.4);
  border-top-color: white;
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
  display: none;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* Responsive */
@media (max-width: 768px) {
  body { grid-template-columns: 1fr; }
  .panel-left { display: none; }
  .panel-right { padding: 32px 20px; align-items: flex-start; padding-top: 60px; }
}
</style>
</head>
<body>

{{-- ── Left Panel ── --}}
<aside class="panel-left">
  <div class="brand">
    <div class="brand-mark">
      <div class="brand-icon">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
          <path d="M6 12v5c3 3 9 3 12 0v-5"/>
        </svg>
      </div>
      <span class="brand-name">{{ config('app.name', 'SIAKAD') }}</span>
    </div>

    <div class="hero-text">
      <h1>Sistem Informasi<br><em>Akademik</em> Terpadu</h1>
      <p>Portal akademik untuk mahasiswa, dosen, dan staf administrasi dalam satu platform terintegrasi.</p>
    </div>

    <div class="feature-list">
      <div class="feature-item">
        <div class="feature-dot"></div>
        <span><strong>KRS Online</strong> — Pengisian dan persetujuan KRS real-time</span>
      </div>
      <div class="feature-item">
        <div class="feature-dot"></div>
        <span><strong>Penilaian Digital</strong> — Input dan akses nilai langsung dari portal</span>
      </div>
      <div class="feature-item">
        <div class="feature-dot"></div>
        <span><strong>Jadwal & Ruangan</strong> — Informasi jadwal kuliah terupdate otomatis</span>
      </div>
    </div>
  </div>

  <div class="panel-left-footer">
    &copy; {{ date('Y') }} {{ config('app.name', 'SIAKAD') }}. Hak cipta dilindungi.
  </div>
</aside>

{{-- ── Right Panel ── --}}
<main class="panel-right">
  <div class="login-card">

    <div class="login-card-header">
      <h2>Masuk ke Akun Anda</h2>
      <p>Gunakan NIM, NIDN, atau email untuk login</p>
    </div>

    {{-- Flash Messages --}}
    @if (session('success'))
      <div class="alert alert-success">
        <span class="alert-icon">✓</span>
        <span>{{ session('success') }}</span>
      </div>
    @endif
    @if (session('info'))
      <div class="alert alert-info">
        <span class="alert-icon">ℹ</span>
        <span>{{ session('info') }}</span>
      </div>
    @endif
    @if (session('warning'))
      <div class="alert alert-warn">
        <span class="alert-icon">⚠</span>
        <span>{{ session('warning') }}</span>
      </div>
    @endif
    @if (session('error'))
      <div class="alert alert-error">
        <span class="alert-icon">✕</span>
        <span>{{ session('error') }}</span>
      </div>
    @endif

    {{-- Login Form --}}
    <form method="POST" action="{{ route('login') }}" id="loginForm" novalidate>
      @csrf

      {{-- Identifier --}}
      <div class="form-group">
        <label class="form-label" for="identifier">NIM / NIDN / Email</label>
        <div class="input-wrap">
          <span class="input-icon">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
              <circle cx="12" cy="7" r="4"/>
            </svg>
          </span>
          <input
            type="text"
            id="identifier"
            name="identifier"
            class="form-control @error('identifier') is-invalid @enderror"
            value="{{ old('identifier') }}"
            placeholder="Masukkan NIM, NIDN, atau email"
            autocomplete="username"
            autofocus
            required
          >
        </div>
        @error('identifier')
          <div class="field-error">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
            {{ $message }}
          </div>
        @enderror
      </div>

      {{-- Password --}}
      <div class="form-group">
        <label class="form-label" for="password">Password</label>
        <div class="input-wrap">
          <span class="input-icon">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
              <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
          </span>
          <input
            type="password"
            id="password"
            name="password"
            class="form-control @error('password') is-invalid @enderror"
            placeholder="Masukkan password"
            autocomplete="current-password"
            required
          >
          <button type="button" class="btn-eye" id="togglePassword" aria-label="Toggle password visibility">
            <svg id="eyeOpen" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>
            <svg id="eyeClosed" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none">
              <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/>
              <line x1="1" y1="1" x2="23" y2="23"/>
            </svg>
          </button>
        </div>
        @error('password')
          <div class="field-error">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
            {{ $message }}
          </div>
        @enderror
      </div>

      {{-- Remember Me + Forgot Password --}}
      <div class="form-check-row">
        <label class="form-check" style="margin-bottom:0">
          <input type="checkbox" class="form-check-input" name="remember" id="remember"
            {{ old('remember') ? 'checked' : '' }}>
          <span class="form-check-label">Ingat saya</span>
        </label>
        <a href="{{ route('password.request') }}" class="forgot-link">Lupa password?</a>
      </div>

      {{-- Submit --}}
      <button type="submit" class="btn-primary" id="btnLogin">
        <span id="btnText">Masuk</span>
        <div class="spinner" id="btnSpinner"></div>
        <svg id="btnIcon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
          <path d="M5 12h14M12 5l7 7-7 7"/>
        </svg>
      </button>
    </form>

    {{-- Role Hint --}}
    <div class="role-hint">
      <div class="role-hint-title">Format login</div>
      <div class="role-badges">
        <span class="role-badge admin">
          <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4z"/></svg>
          Admin: email
        </span>
        <span class="role-badge dosen">
          <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3zM5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z"/></svg>
          Dosen: NIDN
        </span>
        <span class="role-badge mahasiswa">
          <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
          Mahasiswa: NIM
        </span>
      </div>
    </div>

  </div>
</main>

<script>
// Toggle password visibility
document.getElementById('togglePassword').addEventListener('click', function() {
  const pw = document.getElementById('password');
  const open = document.getElementById('eyeOpen');
  const closed = document.getElementById('eyeClosed');
  const isText = pw.type === 'text';
  pw.type = isText ? 'password' : 'text';
  open.style.display   = isText ? '' : 'none';
  closed.style.display = isText ? 'none' : '';
});

// Loading state on submit
document.getElementById('loginForm').addEventListener('submit', function(e) {
  const btn = document.getElementById('btnLogin');
  const txt = document.getElementById('btnText');
  const ico = document.getElementById('btnIcon');
  const spn = document.getElementById('btnSpinner');

  // Basic client-side check before showing loader
  const identifier = document.getElementById('identifier').value.trim();
  const password   = document.getElementById('password').value;
  if (!identifier || !password) return;

  btn.disabled = true;
  txt.textContent = 'Memverifikasi...';
  ico.style.display = 'none';
  spn.style.display = 'block';
});

// Auto-hide flash messages after 5 seconds
document.querySelectorAll('.alert').forEach(function(el) {
  setTimeout(function() {
    el.style.transition = 'opacity 0.4s';
    el.style.opacity = '0';
    setTimeout(() => el.remove(), 400);
  }, 5000);
});
</script>
</body>
</html>
