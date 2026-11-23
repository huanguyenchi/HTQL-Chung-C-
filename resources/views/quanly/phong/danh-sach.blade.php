@extends('layouts.quanly')
@section('title', 'Quản lý phòng')

@section('content')
    <div class="page-head">
        <div><h1>Quản lý phòng</h1><p>Phòng trống, phòng đang có người ở và cư dân ở từng phòng.</p></div>
        <a href="{{ route('quanly.phong.create', ['id_tang' => $idTang]) }}" class="btn btn-cta"><i class="bi bi-plus-lg me-1"></i>Thêm phòng</a>
    </div>
    @if ($yeuCaus->count())
        <div class="card mb-3" id="de-nghi" style="border-color:var(--ocean-gold)">
            <div class="card-header d-flex align-items-center gap-2">
                <i class="bi bi-person-lines-fill"></i>Đề nghị thay đổi người ở cùng chờ duyệt
                <span class="badge rounded-pill" style="background:var(--ocean-gold);color:var(--ocean-navy)">{{ $yeuCaus->count() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-ocean align-middle mb-0">
                    <thead><tr><th>Phòng</th><th>Chủ hộ gửi</th><th>Đề nghị</th><th>Ghi chú</th><th class="text-end">Xử lý</th></tr></thead>
                    <tbody>
                    @foreach ($yeuCaus as $yc)
                        <tr>
                            <td class="fw-semibold">{{ $yc->phong->ten_phong }}<div class="small text-muted fw-normal">Tòa {{ $yc->phong->tang->toa->ten_toa }}</div></td>
                            <td>{{ $yc->nguoiGui->ten }}<div class="small text-muted">{{ $yc->created_at?->format('H:i d/m/Y') }}</div></td>
                            <td>
                                @if ($yc->laThem())
                                    <span class="chip chip-active mb-1"><i class="bi bi-person-plus me-1"></i>Thêm người</span>
                                    <div><strong>{{ $yc->hoten }}</strong> · {{ $yc->quanhe }}{{ $yc->namsinh ? ' · ' . $yc->namsinh : '' }}{{ $yc->sdt ? ' · ' . $yc->sdt : '' }}</div>
                                @else
                                    <span class="chip chip-warn mb-1"><i class="bi bi-box-arrow-right me-1"></i>Chuyển đi</span>
                                    <div><strong>{{ $yc->hoten }}</strong>{{ $yc->quanhe ? ' · ' . $yc->quanhe : '' }}</div>
                                @endif
                            </td>
                            <td class="small" style="max-width:220px">{{ $yc->ghichu ?: '—' }}</td>
                            <td class="text-end">
                                <div class="d-flex flex-wrap justify-content-end gap-1">
                                    <form method="POST" action="{{ route('quanly.yeucautv.duyet', $yc) }}">
                                        @csrf @method('PATCH')
                                        <button class="btn btn-sm btn-primary"><i class="bi bi-check2 me-1"></i>Duyệt</button>
                                    </form>
                                    <form method="POST" action="{{ route('quanly.yeucautv.tuchoi', $yc) }}" class="d-flex gap-1">
                                        @csrf @method('PATCH')
                                        <input name="lydo_tuchoi" class="form-control form-control-sm" style="width:150px" maxlength="255" placeholder="Lý do (nếu có)" aria-label="Lý do từ chối">
                                        <button class="btn btn-sm btn-outline-danger">Từ chối</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="stat"><span class="icon"><i class="bi bi-door-open"></i></span>
                <div class="label">Tổng số phòng</div><div class="value">{{ (int) $tk->tong_phong }}</div></div>
        </div>
        <div class="col-md-4">
            <div class="stat"><span class="icon"><i class="bi bi-house-check"></i></span>
                <div class="label">Phòng có người ở</div><div class="value">{{ (int) $tk->phong_co_nguoi }}</div>
                <small class="text-muted">{{ (int) $tk->tong_phong - (int) $tk->phong_co_nguoi }} phòng trống</small></div>
        </div>
        <div class="col-md-4">
            <div class="stat dark"><span class="icon"><i class="bi bi-people"></i></span>
                <div class="label">Cư dân đang ở</div><div class="value">{{ (int) $tk->so_cu_dan }} <small class="fs-6 fw-normal" style="color:var(--ocean-mist)">người</small></div></div>
        </div>
    </div>

    <div class="card">
        <form class="filter-bar" method="GET">
            <select name="id_toa" class="form-select" onchange="this.form.id_tang.value='';this.form.submit()">
                <option value="">Tất cả tòa</option>
                @foreach ($toas as $toa)
                    <option value="{{ $toa->id_toa }}" @selected($idToa == $toa->id_toa)>Tòa {{ $toa->ten_toa }}</option>
                @endforeach
            </select>
            <select name="id_tang" class="form-select" onchange="this.form.submit()">
                <option value="">Tất cả tầng</option>
                @foreach ($toas as $toa)
                    @continue($idToa && $idToa != $toa->id_toa)
                    <optgroup label="Tòa {{ $toa->ten_toa }}">
                        @foreach ($toa->tangs as $tang)
                            <option value="{{ $tang->id_tang }}" @selected($idTang == $tang->id_tang)>{{ $tang->ten_tang }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <select name="tinhtrang" class="form-select" onchange="this.form.submit()">
                <option value="">Mọi tình trạng</option>
                <option value="dango" @selected($tinhTrang === 'dango')>Đang có người ở</option>
                <option value="trong" @selected($tinhTrang === 'trong')>Phòng trống</option>
            </select>
            <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Tên phòng hoặc tên cư dân...">
            <button class="btn btn-primary"><i class="bi bi-search me-1"></i>Tìm</button>
            @if ($q || $idToa || $idTang || $tinhTrang)<a href="{{ route('quanly.phong.index') }}" class="btn btn-light-ocean">Bỏ lọc</a>@endif
        </form>
        <div class="table-wrap">
            <table class="table table-ocean table-hover">
                <thead><tr><th>Phòng</th><th>Tầng</th><th>Tòa</th><th>Cư dân đang ở</th><th class="text-center">Số người ở</th><th>Tình trạng</th><th class="text-end">Thao tác</th></tr></thead>
                <tbody>
                @forelse ($phongs as $phong)
                    <tr>
                        <td class="fw-semibold">{{ $phong->ten_phong }}</td>
                        <td>{{ $phong->tang->ten_tang }}</td>
                        <td>Tòa {{ $phong->tang->toa->ten_toa }}</td>
                        <td>
                            @if ($phong->cuDan)
                                <div class="fw-semibold">{{ $phong->cuDan->ten }}</div>
                                <small class="text-muted">{{ $phong->cuDan->sdt }}</small>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($phong->songuoi > 0)
                                <span class="fw-semibold"><i class="bi bi-people me-1" style="color:var(--ocean-cyan)"></i>{{ $phong->songuoi }} người</span>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td>
                            @if ($phong->cuDan)
                                <span class="chip chip-active">Đang có người ở</span>
                            @else
                                <span class="chip chip-muted">Trống</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            @unless ($phong->cuDan)
                                <a href="{{ route('quanly.phong.edit', $phong) }}" class="btn btn-sm btn-cta me-1"><i class="bi bi-person-plus me-1"></i>Xếp cư dân</a>
                            @endunless
                            <a href="{{ route('quanly.phong.edit', $phong) }}" class="btn btn-sm btn-light-ocean"><i class="bi bi-pencil me-1"></i>Sửa</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="empty"><i class="bi bi-door-open"></i>Không tìm thấy phòng nào.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($phongs->hasPages())<div class="card-body border-top">{{ $phongs->links() }}</div>@endif
    </div>
@endsection
