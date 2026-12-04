<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0c3a2d">
    <title>Login - Farmago</title>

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
                <h2>Cari obat lebih cepat di apotek terpercaya.</h2>
                <p>Bandingkan harga, cek ketersediaan stok, dan kirim konfirmasi langsung ke apotek terverifikasi.</p>
            </div>

            <ul class="fg-auth-points">
                <li><i class="bi bi-search"></i><span>Bandingkan harga obat antar apotek</span></li>
                <li><i class="bi bi-patch-check"></i><span>Apotek terverifikasi oleh admin Farmago</span></li>
                <li><i class="bi bi-chat-dots"></i><span>Konfirmasi stok langsung tanpa ribet</span></li>
            </ul>
        </aside>

        <main class="fg-auth-main">
            <h1>Masuk ke Akun</h1>
            <p class="fg-muted mb-4">Masuk sebagai Customer, Apotek, atau Admin</p>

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

            <form action="{{ url('/login') }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold small">Email</label>
                    <div class="input-group fg-auth-input">
                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                        <input type="email" id="email" name="email" class="form-control"
                               value="{{ old('email') }}" placeholder="nama@email.com" required autofocus>
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label fw-semibold small">Password</label>
                    <div class="input-group fg-auth-input">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" id="password" name="password" class="form-control"
                               placeholder="Masukkan password" required>
                    </div>
                </div>

                <button type="submit" class="fg-btn w-100 justify-content-center py-2">
                    <i class="bi bi-box-arrow-in-right"></i> Masuk Sekarang
                </button>
            </form>

            <div class="text-center fg-muted small mt-4 mb-0">
                <div class="mb-2">Belum punya akun?</div>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <a href="{{ url('/register?role=customer') }}" class="fg-btn-sm outline">
                        <i class="bi bi-person"></i> Daftar sebagai Customer
                    </a>
                    <a href="{{ url('/register?role=pharmacy') }}" class="fg-btn-sm outline">
                        <i class="bi bi-shop"></i> Daftar sebagai Apotek
                    </a>
                </div>
            </div>
        </main>
    </div>
</div>

</body>
</html>
