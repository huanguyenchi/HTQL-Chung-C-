@section('title', 'Đăng nhập')
<!doctype html>
<html lang="vi">
<head>
    @include('chung.dau-trang')
</head>
<body>
<div class="dn-nen">
    @include('xacthuc._nen')
    <main class="dn-giua">
        <div class="dn-the">
            <div class="dn-logo"><span class="brand-icon"><i class="bi bi-buildings"></i></span><span>Ocean Residence</span></div>

            <h1 class="dn-tieude">Đăng nhập</h1>
            <p class="text-muted text-center mb-4">Hệ thống quản lý chung cư dành cho ban quản lý và cư dân.</p>

            @include('chung.thong-bao')

            <form method="POST" action="{{ route('dangnhap.post') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" autofocus
                           class="form-control @error('email') is-invalid @enderror" placeholder="ban@chungcu.test">
                    @error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="mb-4">
                    <label class="form-label" for="password">Mật khẩu</label>
                    <input type="password" id="password" name="password"
                           class="form-control @error('password') is-invalid @enderror" placeholder="••••••">
                    @error('password')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-primary dn-nut w-100 py-2"><i class="bi bi-box-arrow-in-right me-1"></i> Đăng nhập</button>
            </form>

            <p class="text-center text-muted mt-4 mb-0">
                Chưa có tài khoản? <a href="{{ route('dangky') }}" class="fw-semibold">Đăng ký cư dân</a>
            </p>
        </div>
        <p class="dn-chan">© {{ date('Y') }} Ocean Residence · Quản lý chung cư nhẹ như sóng</p>
    </main>
</div>
</body>
</html>
