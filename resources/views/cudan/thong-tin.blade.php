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
                        @include('chung._gioitinh', ['giaTri' => $user->gioitinh])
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
        @php
            $choChuyenDi = $yeuCaus->where('trangthai', \App\Models\YeuCauThanhVien::CHO_DUYET)->where('loai', 'xoa')->pluck('id_thanhvien')->all();
            $moFormThem = $errors->hasAny(['hoten', 'namsinh', 'quanhe', 'tv_sdt', 'ghichu']);
        @endphp
        <div class="card mt-4" id="nguoi-o-cung">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span><i class="bi bi-people me-1"></i>Người ở cùng phòng {{ $phong->ten_phong }}
                    <span class="small text-muted fw-normal ms-1">· tổng cộng <strong>{{ $phong->songuoi }}</strong> người</span></span>
                <button class="btn btn-sm btn-cta" type="button" data-bs-toggle="collapse" data-bs-target="#form-de-nghi" aria-expanded="{{ $moFormThem ? 'true' : 'false' }}">
                    <i class="bi bi-person-plus me-1"></i>Đề nghị thêm người
                </button>
            </div>

            <div class="collapse {{ $moFormThem ? 'show' : '' }}" id="form-de-nghi">
                <div class="card-body border-bottom" style="background:var(--ocean-mist)">
                    <form method="POST" action="{{ route('cudan.thanhvien.denghi') }}">
                        @csrf
                        <input type="hidden" name="loai" value="them">
                        <div class="fw-bold mb-2" style="color:var(--ocean-navy)">Đề nghị thêm người ở cùng</div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label" for="dn_hoten">Họ tên</label>
                                <input id="dn_hoten" name="hoten" value="{{ old('hoten') }}" class="form-control @error('hoten') is-invalid @enderror">
                                @error('hoten')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label" for="dn_namsinh">Năm sinh</label>
                                <input type="number" id="dn_namsinh" name="namsinh" value="{{ old('namsinh') }}" min="1900" max="{{ date('Y') }}" class="form-control @error('namsinh') is-invalid @enderror">
                                @error('namsinh')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-6 col-md-3">
                                <label class="form-label" for="dn_quanhe">Quan hệ với bạn</label>
                                <input id="dn_quanhe" name="quanhe" value="{{ old('quanhe') }}" list="dn-ds-quanhe" placeholder="Vợ, Con, Người thuê chung..." class="form-control @error('quanhe') is-invalid @enderror">
                                <datalist id="dn-ds-quanhe">@foreach (\App\Models\ThanhVien::QUAN_HE as $qh)<option value="{{ $qh }}">@endforeach</datalist>
                                @error('quanhe')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="dn_sdt">Số điện thoại</label>
                                <input id="dn_sdt" name="tv_sdt" value="{{ old('tv_sdt') }}" placeholder="Không bắt buộc" class="form-control @error('tv_sdt') is-invalid @enderror">
                                @error('tv_sdt')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="dn_ghichu">Ghi chú cho ban quản lý</label>
                                <input id="dn_ghichu" name="ghichu" value="{{ old('ghichu') }}" maxlength="255" placeholder="Ví dụ: chuyển đến từ ngày 01/12" class="form-control @error('ghichu') is-invalid @enderror">
                                @error('ghichu')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                            </div>
                        </div>
                        <button class="btn btn-primary btn-sm mt-3"><i class="bi bi-send me-1"></i>Gửi đề nghị</button>
                        <span class="small text-muted ms-2">Người này chỉ được thêm vào danh sách sau khi ban quản lý duyệt.</span>
                    </form>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-ocean align-middle mb-0">
                    <thead><tr><th>Họ tên</th><th>Năm sinh</th><th>Quan hệ</th><th>Số điện thoại</th><th class="text-end"></th></tr></thead>
                    <tbody>
                        <tr>
                            <td class="fw-semibold">{{ $user->ten }}</td>
                            <td>{{ $user->ngaysinh?->format('Y') ?? '—' }}</td>
                            <td><span class="chip chip-active">Chủ hộ</span></td>
                            <td>{{ $user->sdt ?: '—' }}</td>
                            <td></td>
                        </tr>
                        @foreach ($phong->thanhViens as $tv)
                            <tr>
                                <td>{{ $tv->hoten }}</td>
                                <td>{{ $tv->namsinh ?? '—' }}</td>
                                <td>{{ $tv->quanhe }}</td>
                                <td>{{ $tv->sdt ?: '—' }}</td>
                                <td class="text-end">
                                    @if (in_array($tv->id_thanhvien, $choChuyenDi))
                                        <span class="chip chip-warn">Chờ duyệt chuyển đi</span>
                                    @else
                                        <form method="POST" action="{{ route('cudan.thanhvien.denghi') }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="loai" value="xoa">
                                            <input type="hidden" name="id_thanhvien" value="{{ $tv->id_thanhvien }}">
                                            <button class="btn btn-sm btn-light-ocean"><i class="bi bi-box-arrow-right me-1"></i>Báo chuyển đi</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($yeuCaus->count())
                <div class="card-body border-top">
                    <div class="fw-bold mb-2" style="color:var(--ocean-navy)"><i class="bi bi-clock-history me-1"></i>Đề nghị bạn đã gửi</div>
                    <ul class="list-unstyled mb-0">
                        @foreach ($yeuCaus as $yc)
                            <li class="d-flex flex-wrap align-items-center gap-2 py-2 border-bottom">
                                <span>{{ ucfirst($yc->mo_ta) }}</span>
                                <span class="small text-muted">· gửi {{ $yc->created_at?->format('H:i d/m/Y') }}</span>
                                <span class="ms-auto d-flex align-items-center gap-2">
                                    @if ($yc->trangthai === \App\Models\YeuCauThanhVien::CHO_DUYET)
                                        <span class="chip chip-warn">Chờ duyệt</span>
                                        <form method="POST" action="{{ route('cudan.thanhvien.huy', $yc) }}" class="d-inline">
                                            @csrf @method('DELETE')
                                            <button class="btn btn-sm btn-link text-danger p-0">Hủy</button>
                                        </form>
                                    @elseif ($yc->trangthai === \App\Models\YeuCauThanhVien::DA_DUYET)
                                        <span class="chip chip-paid">Đã duyệt</span>
                                    @else
                                        <span class="chip chip-unpaid">Từ chối</span>
                                    @endif
                                </span>
                                @if ($yc->lydo_tuchoi)
                                    <div class="w-100 small text-muted">Lý do: {{ $yc->lydo_tuchoi }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
            <div class="card-body pt-2 pb-3 small text-muted">
                <i class="bi bi-info-circle me-1"></i>Bạn không sửa trực tiếp danh sách được: mọi thay đổi gửi dưới dạng đề nghị để ban quản lý kiểm tra và duyệt.
            </div>
        </div>
    @endif
@endsection
