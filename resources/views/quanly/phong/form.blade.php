@extends('layouts.quanly')
@section('title', $phong->exists ? 'Sửa phòng' : 'Thêm phòng')

@section('content')
    <div class="page-head">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('quanly.phong.index') }}">Quản lý phòng</a></li><li class="breadcrumb-item active">{{ $phong->exists ? 'Sửa' : 'Thêm mới' }}</li></ol></nav>
            <h1>{{ $phong->exists ? 'Sửa phòng ' . $phong->ten_phong : 'Thêm phòng mới' }}</h1>
        </div>
    </div>
    <div class="card" style="max-width:780px">
        <div class="card-body">
            <form method="POST" action="{{ $phong->exists ? route('quanly.phong.update', $phong) : route('quanly.phong.store') }}">
                @csrf
                @if ($phong->exists) @method('PUT') @endif
                <div class="mb-3">
                    <label class="form-label" for="id_tang">Thuộc tầng</label>
                    <select id="id_tang" name="id_tang" class="form-select @error('id_tang') is-invalid @enderror">
                        <option value="">-- Chọn tầng --</option>
                        @foreach ($toas as $toa)
                            <optgroup label="Tòa {{ $toa->ten_toa }}">
                                @foreach ($toa->tangs as $tang)
                                    <option value="{{ $tang->id_tang }}" @selected(old('id_tang', $phong->id_tang) == $tang->id_tang)>Tòa {{ $toa->ten_toa }} · {{ $tang->ten_tang }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('id_tang')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="ten_phong">Tên phòng</label>
                    <input id="ten_phong" name="ten_phong" value="{{ old('ten_phong', $phong->ten_phong) }}" class="form-control @error('ten_phong') is-invalid @enderror" placeholder="Ví dụ: A101">
                    @error('ten_phong')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="id_user">Cư dân đang ở</label>
                    <select id="id_user" name="id_user" class="form-select @error('id_user') is-invalid @enderror">
                        <option value="">-- Phòng trống --</option>
                        <option value="moi" @selected(old('id_user') === 'moi')>+ Thêm cư dân mới</option>
                        @if ($cuDans->count())
                            <optgroup label="Cư dân chưa có phòng ({{ $cuDans->count() }})">
                                @foreach ($cuDans as $cd)
                                    <option value="{{ $cd->id_user }}" @selected((string) old('id_user', $phong->id_user) === (string) $cd->id_user)>{{ $cd->ten }} ({{ $cd->email }})</option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                    <div class="form-text">Danh sách chỉ gồm cư dân <strong>chưa được xếp phòng</strong>. Chọn "Thêm cư dân mới" để nhập người mới, hoặc để trống nếu phòng chưa có người ở.</div>
                    @error('id_user')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <div id="cudan-moi" class="p-3 mb-4 rounded-3" style="background:var(--ocean-mist);{{ old('id_user') === 'moi' ? '' : 'display:none' }}">
                    <div class="fw-bold mb-2" style="color:var(--ocean-navy)"><i class="bi bi-person-plus me-1"></i>Thông tin cư dân mới</div>
                    <div class="row g-2">
                        <div class="col-sm-7">
                            <label class="form-label" for="moi_ten">Họ tên</label>
                            <input id="moi_ten" name="moi_ten" value="{{ old('moi_ten') }}" class="form-control @error('moi_ten') is-invalid @enderror">
                            @error('moi_ten')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-5">
                            <label class="form-label" for="moi_ngaysinh">Ngày sinh</label>
                            <input type="date" id="moi_ngaysinh" name="moi_ngaysinh" value="{{ old('moi_ngaysinh') }}" class="form-control @error('moi_ngaysinh') is-invalid @enderror">
                            @error('moi_ngaysinh')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-7">
                            <label class="form-label" for="moi_email">Email đăng nhập</label>
                            <input type="email" id="moi_email" name="moi_email" value="{{ old('moi_email') }}" class="form-control @error('moi_email') is-invalid @enderror">
                            @error('moi_email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-5">
                            <label class="form-label" for="moi_sdt">Số điện thoại</label>
                            <input id="moi_sdt" name="moi_sdt" value="{{ old('moi_sdt') }}" class="form-control @error('moi_sdt') is-invalid @enderror" placeholder="09xxxxxxxx">
                            @error('moi_sdt')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12">
                            @include('chung._gioitinh', ['ten' => 'moi_gioitinh'])
                        </div>
                        <div class="col-12">
                            <div class="form-text"><i class="bi bi-key me-1"></i>Tài khoản được tạo với mật khẩu mặc định <strong>123456</strong>; cư dân đổi lại sau khi đăng nhập.</div>
                        </div>
                    </div>
                </div>
                @php
                    $dsTv = old('thanhvien', $phong->thanhViens->map->only(['hoten', 'namsinh', 'quanhe', 'sdt'])->all());
                @endphp
                <div id="o-thanhvien" class="mb-4">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                        <div>
                            <div class="form-label mb-0">Người ở cùng <span class="text-muted fw-normal">(ngoài chủ hộ)</span></div>
                            <div class="form-text mt-0">Số người ở: <strong id="tong-nguoi">0</strong> người (chủ hộ + người ở cùng), hệ thống tự tính.</div>
                        </div>
                        <button type="button" class="btn btn-sm btn-light-ocean" id="them-tv"><i class="bi bi-person-plus me-1"></i>Thêm người</button>
                    </div>
                    @error('thanhvien')<div class="alert alert-danger py-2 small mb-2">{{ $message }}</div>@enderror
                    <div id="ds-tv">
                        @foreach ($dsTv as $i => $tv)
                            @include('quanly.phong._thanhvien', ['i' => $i, 'tv' => $tv])
                        @endforeach
                    </div>
                    <div id="tv-trong" class="text-muted small border rounded-3 p-3 text-center" @if (count($dsTv)) style="display:none" @endif>
                        Chưa khai báo người ở cùng. Bấm <strong>Thêm người</strong> nếu chủ hộ ở cùng gia đình hoặc người thuê chung.
                    </div>
                    <datalist id="ds-quanhe">
                        @foreach (\App\Models\ThanhVien::QUAN_HE as $qh)<option value="{{ $qh }}">@endforeach
                    </datalist>
                    <template id="mau-tv">@include('quanly.phong._thanhvien', ['i' => '__i__', 'tv' => []])</template>
                </div>

                <button class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Lưu</button>
                <a href="{{ route('quanly.phong.index') }}" class="btn btn-light-ocean">Hủy</a>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    (function () {
        var chon = document.getElementById('id_user');
        var ds = document.getElementById('ds-tv');
        var trong = document.getElementById('tv-trong');
        var mau = document.getElementById('mau-tv').innerHTML;
        var dem = ds.children.length + 1000; // chỉ số cho dòng mới, không trùng dòng cũ

        function capNhat() {
            var soTv = ds.querySelectorAll('.tv-dong').length;
            document.getElementById('tong-nguoi').textContent = (chon.value ? 1 : 0) + soTv;
            trong.style.display = soTv ? 'none' : '';
        }

        chon.addEventListener('change', function () {
            document.getElementById('cudan-moi').style.display = this.value === 'moi' ? '' : 'none';
            capNhat();
        });

        document.getElementById('them-tv').addEventListener('click', function () {
            var khung = document.createElement('div');
            khung.innerHTML = mau.replace(/__i__/g, dem++);
            var dong = khung.firstElementChild;
            ds.appendChild(dong);
            dong.querySelector('input').focus();
            capNhat();
        });

        ds.addEventListener('click', function (e) {
            var nut = e.target.closest('.xoa-tv');
            if (!nut) return;
            nut.closest('.tv-dong').remove();
            capNhat();
        });

        capNhat();
    })();
</script>
@endpush
