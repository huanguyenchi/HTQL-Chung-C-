@extends('layouts.quanly')
@section('title', $thongBao->exists ? 'Sửa thông báo' : 'Đăng thông báo')

@php
    $phamVi = old('phamvi', $thongBao->id_user ? 'rieng' : ($thongBao->id_toa ? 'toa' : 'tatca'));
@endphp

@section('content')
    <div class="page-head">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('quanly.thongbao.index') }}">Quản lý thông báo</a></li><li class="breadcrumb-item active">{{ $thongBao->exists ? 'Sửa' : 'Đăng mới' }}</li></ol></nav>
            <h1>{{ $thongBao->exists ? 'Sửa thông báo' : 'Đăng thông báo mới' }}</h1>
        </div>
    </div>
    <div class="card" style="max-width:760px">
        <div class="card-body">
            <form method="POST" action="{{ $thongBao->exists ? route('quanly.thongbao.update', $thongBao) : route('quanly.thongbao.store') }}">
                @csrf
                @if ($thongBao->exists) @method('PUT') @endif

                <div class="mb-3">
                    <label class="form-label" for="tieude">Tiêu đề</label>
                    <input id="tieude" name="tieude" value="{{ old('tieude', $thongBao->tieude) }}" maxlength="200" class="form-control @error('tieude') is-invalid @enderror" placeholder="Ví dụ: Lịch cúp điện bảo trì thang máy">
                    @error('tieude')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Loại thông báo</label>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach (\App\Models\ThongBao::LOAI as $ma => $l)
                            <input type="radio" class="btn-check" name="loai" id="loai-{{ $ma }}" value="{{ $ma }}" @checked(old('loai', $thongBao->loai) === $ma)>
                            <label class="btn btn-light-ocean btn-sm" for="loai-{{ $ma }}"><i class="bi {{ $l['icon'] }} me-1"></i>{{ $l['ten'] }}</label>
                        @endforeach
                    </div>
                    @error('loai')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="noidung">Nội dung</label>
                    <textarea id="noidung" name="noidung" rows="6" class="form-control @error('noidung') is-invalid @enderror" placeholder="Nội dung chi tiết gửi đến cư dân...">{{ old('noidung', $thongBao->noidung) }}</textarea>
                    @error('noidung')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>

                <div class="mb-3">
                    <label class="form-label">Gửi đến</label>
                    <div class="d-flex flex-wrap gap-3 mb-2">
                        @foreach (['tatca' => 'Tất cả cư dân', 'toa' => 'Cư dân một tòa', 'rieng' => 'Riêng một cư dân'] as $ma => $ten)
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="phamvi" id="pv-{{ $ma }}" value="{{ $ma }}" @checked($phamVi === $ma)>
                                <label class="form-check-label" for="pv-{{ $ma }}">{{ $ten }}</label>
                            </div>
                        @endforeach
                    </div>
                    <div id="chon-toa" style="{{ $phamVi === 'toa' ? '' : 'display:none' }}">
                        <select name="id_toa" class="form-select @error('id_toa') is-invalid @enderror" style="max-width:280px" aria-label="Chọn tòa">
                            <option value="">-- Chọn tòa --</option>
                            @foreach ($toas as $toa)
                                <option value="{{ $toa->id_toa }}" @selected(old('id_toa', $thongBao->id_toa) == $toa->id_toa)>Tòa {{ $toa->ten_toa }}</option>
                            @endforeach
                        </select>
                        @error('id_toa')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div id="chon-cudan" style="{{ $phamVi === 'rieng' ? '' : 'display:none' }}">
                        <select name="id_user" class="form-select @error('id_user') is-invalid @enderror" aria-label="Chọn cư dân">
                            <option value="">-- Chọn cư dân --</option>
                            @foreach ($cuDans as $cd)
                                <option value="{{ $cd->id_user }}" @selected((string) old('id_user', $thongBao->id_user) === (string) $cd->id_user)>
                                    {{ $cd->ten }}{{ $cd->phong ? ' – phòng ' . $cd->phong->ten_phong : '' }} ({{ $cd->email }})
                                </option>
                            @endforeach
                        </select>
                        @error('id_user')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="ghim" value="1" id="ghim" @checked(old('ghim', $thongBao->ghim))>
                    <label class="form-check-label" for="ghim"><i class="bi bi-pin-angle me-1"></i>Ghim lên đầu danh sách của cư dân</label>
                </div>

                <button class="btn btn-primary"><i class="bi bi-send me-1"></i>{{ $thongBao->exists ? 'Lưu thay đổi' : 'Đăng thông báo' }}</button>
                <a href="{{ route('quanly.thongbao.index') }}" class="btn btn-light-ocean">Hủy</a>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('input[name="phamvi"]').forEach(function (r) {
        r.addEventListener('change', function () {
            document.getElementById('chon-toa').style.display = this.value === 'toa' ? '' : 'none';
            document.getElementById('chon-cudan').style.display = this.value === 'rieng' ? '' : 'none';
        });
    });
</script>
@endpush
