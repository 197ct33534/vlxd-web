<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Đăng nhập nhân viên | VLXD Sáu Phụng</title>
    <link rel="icon" href="{{ asset('images/logo/sau-phung-144.webp') }}">
    @vite('resources/css/staff-login.css')
</head>
<body>
<main>
    <header>
        <img class="photo" src="{{ asset('images/landing/delivery.webp') }}" alt="">
        <div class="brand">
            <img src="{{ asset('images/logo/sau-phung-144.webp') }}" width="76" height="76" alt="">
            <div><span>Vật liệu xây dựng</span><strong>Sáu Phụng</strong></div>
        </div>
    </header>
    <section aria-labelledby="title">
        <form method="POST" action="{{ route('authenticate') }}">
            @csrf
            <div class="eyebrow">Quản lý cửa hàng</div>
            <h1 id="title">Đăng nhập</h1>
            <p>Dành cho nhân viên và quản trị viên.</p>

            <label for="email">Email</label>
            <div class="field">
                <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m4 7 8 6 8-6"/></svg>
                <input id="email" name="email" type="email" autocomplete="username" autocapitalize="none"
                       spellcheck="false" required value="{{ old('email') }}" placeholder="Nhập email của bạn"
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            </div>
            @error('email')
                <div class="error" role="alert" id="email-error">{{ $message }}</div>
            @enderror

            <label for="password">Mật khẩu</label>
            <div class="field">
                <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="3"/><path d="M7 10V7a5 5 0 0 1 10 0v3m-5 5v2"/></svg>
                <input id="password" name="password" type="password" autocomplete="current-password"
                       required placeholder="Nhập mật khẩu"
                       @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                <button id="toggle" type="button" aria-controls="password" aria-label="Hiện mật khẩu">
                    <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/><circle cx="12" cy="12" r="3"/><path id="slash" d="M3 3l18 18"/></svg>
                </button>
            </div>
            @error('password')
                <div class="error" role="alert" id="password-error">{{ $message }}</div>
            @enderror

            <label class="remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Ghi nhớ đăng nhập</label>
            <button type="submit">Đăng nhập
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
            </button>
            <a href="{{ url('/') }}">Về trang chủ cửa hàng</a>
        </form>
    </section>
</main>
<script>
    const toggle = document.getElementById('toggle');
    const password = document.getElementById('password');
    toggle.addEventListener('click', () => {
        const show = password.type === 'password';
        password.type = show ? 'text' : 'password';
        toggle.setAttribute('aria-label', show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
        document.getElementById('slash').style.display = show ? 'block' : 'none';
    });
</script>
</body>
</html>
