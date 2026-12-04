<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0c3a2d">
    <title>Register - Farmago</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,700;12..96,800&family=Figtree:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/customer.css') }}" rel="stylesheet">
</head>
<body class="fg-body p-0">

<div class="fg-auth-wrap">
    <div class="fg-auth-shell">
        <aside class="fg-auth-aside">
            <div>
                <a class="fg-brand mb-4" href="{{ url('/') }}">
                    <span class="mark"><i class="bi bi-capsule-pill"></i></span>
                    Farmago
                </a>
                <h2>Buat akun customer dalam hitungan detik.</h2>
                <p>Mulai cari kebutuhan obatmu dan pantau konfirmasi stok apotek langsung dari satu tempat.</p>
            </div>

            <ul class="fg-auth-points">
                <li><i class="bi bi-lightning-charge"></i><span>Gratis dan langsung aktif setelah daftar</span></li>
                <li><i class="bi bi-shop"></i><span>Akses daftar apotek terverifikasi</span></li>
                <li><i class="bi bi-clock-history"></i><span>Pantau riwayat permintaan konfirmasi</span></li>
            </ul>
        </aside>

        <main class="fg-auth-main">
            <h1>Daftar Akun Baru</h1>
            <p class="fg-muted mb-4">Find Medicine, Find Pharmacy</p>

            @if ($errors->any())
                <div class="fg-flash fg-flash-error mb-3" role="alert">
                    <i class="bi bi-x-circle-fill"></i>
                    <div>
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @php
                $activeRole = old('role', $selectedRole ?? 'customer');
            @endphp

            <form action="{{ url('/register') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="form-label fw-semibold small d-block">Daftar Sebagai</label>
                    <div class="row g-2">
                        <div class="col-6">
                            <input type="radio" class="btn-check" name="role" id="role-customer" value="customer"
                                   {{ $activeRole === 'customer' ? 'checked' : '' }}>
                            <label class="btn btn-outline-success w-100 py-2 fw-semibold d-flex align-items-center justify-content-center gap-2" for="role-customer">
                                <i class="bi bi-person"></i> Customer
                            </label>
                        </div>
                        <div class="col-6">
                            <input type="radio" class="btn-check" name="role" id="role-pharmacy" value="pharmacy"
                                   {{ $activeRole === 'pharmacy' ? 'checked' : '' }}>
                            <label class="btn btn-outline-success w-100 py-2 fw-semibold d-flex align-items-center justify-content-center gap-2" for="role-pharmacy">
                                <i class="bi bi-shop"></i> Apotek
                            </label>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="name" class="form-label fw-semibold small">Nama Lengkap</label>
                    <div class="input-group fg-auth-input">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" id="name" name="name" class="form-control"
                               value="{{ old('name') }}" placeholder="Masukkan nama lengkap" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold small">Email</label>
                    <div class="input-group fg-auth-input">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" id="email" name="email" class="form-control"
                               value="{{ old('email') }}" placeholder="nama@email.com" required>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold small">Password</label>
                    <div class="input-group fg-auth-input">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" id="password" name="password" class="form-control"
                               placeholder="Minimal 8 karakter" required>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password_confirmation" class="form-label fw-semibold small">Konfirmasi Password</label>
                    <div class="input-group fg-auth-input">
                        <span class="input-group-text"><i class="bi bi-shield-lock"></i></span>
                        <input type="password" id="password_confirmation" name="password_confirmation" class="form-control"
                               placeholder="Ulangi password" required>
                    </div>
                </div>

                <button type="submit" class="fg-btn w-100 justify-content-center py-2">
                    <i class="bi bi-person-plus"></i> Daftar Sekarang
                </button>
            </form>

            <p class="text-center fg-muted small mt-4 mb-0">
                Sudah punya akun?
                <a href="{{ url('/login') }}" class="fw-semibold text-decoration-none">Masuk di sini</a>
            </p>
        </main>
    </div>
</div>

</body>
</html>
