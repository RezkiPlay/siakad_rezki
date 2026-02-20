<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lupa Password — {{ config('app.name') }}</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display:ital@0;1&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--ink:#0f1923;--ink-light:#3d4f61;--muted:#8096ac;--rule:#dce5ef;--surface:#f4f7fa;--accent:#1a56db;--accent-dk:#1342b0;--danger:#dc2626;--serif:'DM Serif Display',Georgia,serif;--sans:'DM Sans',system-ui,sans-serif}
body{font-family:var(--sans);background:var(--surface);color:var(--ink);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:32px 20px}
.card{background:white;border-radius:16px;padding:48px;max-width:440px;width:100%;box-shadow:0 4px 32px rgba(15,25,35,0.08);animation:fade-up 0.5s ease both}
.back-link{display:inline-flex;align-items:center;gap:6px;color:var(--muted);font-size:0.82rem;text-decoration:none;margin-bottom:32px;transition:color 0.15s}
.back-link:hover{color:var(--accent)}
.card-icon{width:52px;height:52px;background:#eff6ff;border-radius:14px;display:flex;align-items:center;justify-content:center;margin-bottom:24px}
.card-icon svg{color:var(--accent)}
h1{font-family:var(--serif);font-size:1.75rem;margin-bottom:8px}
.subtitle{color:var(--ink-light);font-size:0.9rem;line-height:1.6;margin-bottom:32px}
.alert{padding:12px 16px;border-radius:8px;font-size:0.85rem;margin-bottom:20px;border:1px solid;line-height:1.5}
.alert-success{background:#f0fdf4;color:#14532d;border-color:#bbf7d0}
.alert-error{background:#fef2f2;color:#991b1b;border-color:#fecaca}
.form-label{display:block;font-size:0.82rem;font-weight:600;margin-bottom:8px}
.input-wrap{position:relative;margin-bottom:20px}
.input-icon{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--muted);display:flex;pointer-events:none}
.form-control{width:100%;height:48px;padding:0 16px 0 42px;background:white;border:1.5px solid var(--rule);border-radius:10px;font-family:var(--sans);font-size:0.92rem;color:var(--ink);outline:none;transition:border-color 0.15s,box-shadow 0.15s}
.form-control:focus{border-color:var(--accent);box-shadow:0 0 0 3px rgba(26,86,219,0.12)}
.form-control.is-invalid{border-color:var(--danger)}
.field-error{color:var(--danger);font-size:0.78rem;margin-top:-14px;margin-bottom:16px}
.btn{width:100%;height:50px;background:var(--accent);color:white;border:none;border-radius:10px;font-family:var(--sans);font-size:0.95rem;font-weight:600;cursor:pointer;transition:background 0.15s,box-shadow 0.15s}
.btn:hover{background:var(--accent-dk);box-shadow:0 4px 16px rgba(26,86,219,0.3)}
.btn:disabled{opacity:0.6;cursor:not-allowed}
@keyframes fade-up{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}
</style>
</head>
<body>
<div class="card">
  <a href="{{ route('login') }}" class="back-link">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
    Kembali ke Login
  </a>

  <div class="card-icon">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
      <rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>
    </svg>
  </div>

  <h1>Lupa Password</h1>
  <p class="subtitle">Masukkan alamat email akun Anda. Kami akan mengirimkan link untuk membuat password baru.</p>

  @if (session('status'))
    <div class="alert alert-success">✓ {{ session('status') }}</div>
  @endif

  <form method="POST" action="{{ route('password.email') }}">
    @csrf
    <label class="form-label" for="email">Alamat Email</label>
    <div class="input-wrap">
      <span class="input-icon">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/>
          <polyline points="22,6 12,13 2,6"/>
        </svg>
      </span>
      <input type="email" id="email" name="email" class="form-control @error('email') is-invalid @enderror"
        value="{{ old('email') }}" placeholder="nama@email.com" required autofocus>
    </div>
    @error('email')<div class="field-error">{{ $message }}</div>@enderror

    <button type="submit" class="btn">Kirim Link Reset Password</button>
  </form>
</div>
</body>
</html>
