@extends('layouts.cudan')
@section('title', 'Tài khoản cá nhân')
@section('hero-title', 'Tài khoản cá nhân')
@section('hero-sub', 'Thông tin liên hệ và mật khẩu đăng nhập của bạn.')

@section('content')
    <div class="row g-4">
    <div class="col-lg-7">
    <div class="card h-100">
        <div class="card-header"><i class="bi bi-person me-1"></i>Thông tin cá nhân</div>
        <div class="card-body">
            <form method="POST" action="{{ route('cudan.thongtin.update') }}">
                @csrf @method('PUT')
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="ten">Họ tên</label>
                        <input id="ten" name="ten" value="{{ old('ten', $user->ten) }}" class="form-control @error('ten') is-invalid @enderror">
                        @error('ten')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="ngaysinh">Ngày sinh</label>
                        <input type="date" id="ngaysinh" name="ngaysinh" value="{{ old('ngaysinh', $user->ngaysinh?->format('Y-m-d')) }}" class="form-control @error('ngaysinh') is-invalid @enderror">
                        @error('ngaysinh')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">Email đăng nhập</label>
                        <input id="email" value="{{ $user->email }}" class="form-control" readonly disabled>
                        <div class="form-text">Liên hệ quản lý nếu cần đổi email.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="sdt">Số điện thoại</label>
                        <input id="sdt" name="sdt" value="{{ old('sdt', $user->sdt) }}" class="form-control @error('sdt') is-invalid @enderror">
                        @error('sdt')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="stk">Số tài khoản ngân hàng</label>
                        <input id="stk" name="stk" value="{{ old('stk', $user->stk) }}" class="form-control @error('stk') is-invalid @enderror">
                        @error('stk')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                </div>
                <div class="mt-4">
                    <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Lưu thông tin</button>
                </div>
            </form>
        </div>
    </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100" id="doi-mat-khau">
            <div class="card-header"><i class="bi bi-key me-1"></i>Đổi mật khẩu</div>
            <div class="card-body">
                <form method="POST" action="{{ route('doimatkhau.update') }}">
                    @csrf @method('PUT')
                    @foreach (['matkhau_cu' => 'Mật khẩu hiện tại', 'password' => 'Mật khẩu mới', 'password_confirmation' => 'Nhập lại mật khẩu mới'] as $name => $label)
                        <div class="mb-3">
                            <label class="form-label" for="{{ $name }}">{{ $label }}</label>
                            <input type="password" id="{{ $name }}" name="{{ $name }}" autocomplete="{{ $name === 'matkhau_cu' ? 'current-password' : 'new-password' }}" class="form-control @error($name) is-invalid @enderror">
                            @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                    <div class="form-text mb-3">Mật khẩu mới cần ít nhất 6 ký tự. Tài khoản do ban quản lý tạo có mật khẩu mặc định 123456 — hãy đổi ngay.</div>
                    <button class="btn btn-primary"><i class="bi bi-shield-check me-1"></i>Đổi mật khẩu</button>
                </form>
            </div>
        </div>
    </div>
    </div>

    @if ($phong)
        <div class="card mt-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span><i class="bi bi-people me-1"></i>Người ở cùng phòng {{ $phong->ten_phong }}</span>
                <span class="small text-muted">Tổng cộng <strong>{{ $phong->songuoi }}</strong> người</span>
            </div>
            <div class="table-responsive">
                <table class="table table-ocean align-middle mb-0">
                    <thead><tr><th>Họ tên</th><th>Năm sinh</th><th>Quan hệ</th><th>Số điện thoại</th></tr></thead>
                    <tbody>
                        <tr>
                            <td class="fw-semibold">{{ $user->ten }}</td>
                            <td>{{ $user->ngaysinh?->format('Y') ?? '—' }}</td>
                            <td><span class="chip chip-active">Chủ hộ</span></td>
                            <td>{{ $user->sdt ?: '—' }}</td>
                        </tr>
                        @foreach ($phong->thanhViens as $tv)
                            <tr>
                                <td>{{ $tv->hoten }}</td>
                                <td>{{ $tv->namsinh ?? '—' }}</td>
                                <td>{{ $tv->quanhe }}</td>
                                <td>{{ $tv->sdt ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-body pt-2 pb-3 small text-muted">
                <i class="bi bi-info-circle me-1"></i>Danh sách do ban quản lý khai báo. Có người chuyển đến hoặc chuyển đi, vui lòng báo ban quản lý để cập nhật.
            </div>
        </div>
    @endif
@endsection
