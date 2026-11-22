@extends('layouts.quanly')
@section('title', 'Quản lý hóa đơn')

@section('content')
    <div class="page-head">
        <div><h1>Quản lý hóa đơn</h1><p>Lọc hóa đơn khách hàng đã đóng / chưa đóng theo từng tháng.</p></div>
    </div>
    @php
        $locCon = array_filter(['thang' => $thang, 'id_toa' => $idToa, 'q' => $q], fn ($v) => $v !== null && $v !== '');
        $tyLe = $tk->tong ? round($tk->so_da / $tk->tong * 100) : 0;
        $tabs = [
            '' => ['ten' => 'Tất cả', 'so' => (int) $tk->tong, 'tien' => $tk->tien, 'icon' => 'bi-receipt'],
            '0' => ['ten' => 'Chưa đóng', 'so' => (int) $tk->so_chua, 'tien' => $tk->tien_chua, 'icon' => 'bi-hourglass-split'],
            '1' => ['ten' => 'Đã đóng', 'so' => (int) $tk->so_da, 'tien' => $tk->tien_da, 'icon' => 'bi-check-circle'],
        ];
    @endphp

    {{-- Chọn tháng nhanh --}}
    <div class="d-flex align-items-center gap-2 mb-3 flex-wrap">
        <a class="btn btn-light-ocean btn-sm" href="{{ route('quanly.hoadon.index', ['thang' => $thangMoc->copy()->subMonthNoOverflow()->format('Y-m')] + $locCon) }}" aria-label="Tháng trước"><i class="bi bi-chevron-left"></i></a>
        <div class="fw-bold px-2" style="color:var(--ocean-navy);min-width:150px;text-align:center">
            {{ $thang ? 'Tháng ' . $thangMoc->format('m/Y') : 'Tất cả các tháng' }}
        </div>
        <a class="btn btn-light-ocean btn-sm" href="{{ route('quanly.hoadon.index', ['thang' => $thangMoc->copy()->addMonthNoOverflow()->format('Y-m')] + $locCon) }}" aria-label="Tháng sau"><i class="bi bi-chevron-right"></i></a>
        @if ($thang)
            <a class="btn btn-link btn-sm" href="{{ route('quanly.hoadon.index', array_diff_key($locCon, ['thang' => 1]) + ($tinhTrang !== null && $tinhTrang !== '' ? ['tinhtrang' => $tinhTrang] : [])) }}">Xem tất cả các tháng</a>
        @endif
    </div>

    {{-- Tab đã đóng / chưa đóng --}}
    <div class="row g-3 mb-3">
        @foreach ($tabs as $ma => $t)
            @php $dangChon = (string) $tinhTrang === (string) $ma; @endphp
            <div class="col-md-4">
                <a href="{{ route('quanly.hoadon.index', $locCon + ($ma !== '' ? ['tinhtrang' => $ma] : [])) }}"
                   class="hd-tab {{ $dangChon ? 'active' : '' }} hd-tab-{{ $ma === '' ? 'all' : ($ma === '1' ? 'da' : 'chua') }}">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="small fw-semibold"><i class="bi {{ $t['icon'] }} me-1"></i>{{ $t['ten'] }}</div>
                            <div class="fs-4 fw-bold">{{ $t['so'] }} <small class="fs-6 fw-normal">hóa đơn</small></div>
                        </div>
                        <div class="text-end money fw-semibold">@vnd($t['tien'])</div>
                    </div>
                    @if ($ma === '')
                        <div class="progress mt-2" style="height:6px" role="progressbar" aria-label="Tỷ lệ đã thu" aria-valuenow="{{ $tyLe }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="progress-bar" style="width:{{ $tyLe }}%;background:#16a34a"></div>
                        </div>
                        <small>Đã thu {{ $tyLe }}%</small>
                    @endif
                </a>
            </div>
        @endforeach
    </div>

    <div class="card">
        <form class="filter-bar" method="GET">
            <input type="month" name="thang" value="{{ $thang }}" class="form-control" title="Tháng" onchange="this.form.submit()">
            <select name="id_toa" class="form-select" onchange="this.form.submit()">
                <option value="">Tất cả tòa</option>
                @foreach ($toas as $toa)
                    <option value="{{ $toa->id_toa }}" @selected($idToa == $toa->id_toa)>Tòa {{ $toa->ten_toa }}</option>
                @endforeach
            </select>
            <select name="tinhtrang" class="form-select" onchange="this.form.submit()">
                <option value="">Đã đóng & chưa đóng</option>
                <option value="0" @selected($tinhTrang === '0')>Chưa đóng</option>
                <option value="1" @selected($tinhTrang === '1')>Đã đóng</option>
            </select>
            <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Tên phòng hoặc tên khách hàng...">
            <button class="btn btn-primary"><i class="bi bi-search me-1"></i>Tìm</button>
            @if ($thang || $idToa || ($tinhTrang !== null && $tinhTrang !== '') || $q)<a href="{{ route('quanly.hoadon.index') }}" class="btn btn-light-ocean">Bỏ lọc</a>@endif
        </form>
        <div class="px-3 py-2 small text-muted border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span>{{ $hoaDons->total() }} hóa đơn{{ $thang ? ' tháng ' . $thangMoc->format('m/Y') : '' }}</span>
            @if ($tk->so_chua > 0 && $tinhTrang !== '1')
                <form method="POST" action="{{ route('quanly.hoadon.nhacno') }}"
                      onsubmit="return confirm('Gửi thông báo nhắc thanh toán cho các khách hàng còn {{ (int) $tk->so_chua }} hóa đơn chưa đóng{{ $thang ? ' tháng ' . $thangMoc->format('m/Y') : '' }}?')">
                    @csrf
                    @foreach ($locCon as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
                    <button class="btn btn-sm btn-cta"><i class="bi bi-bell me-1"></i>Gửi nhắc nợ ({{ (int) $tk->so_chua }})</button>
                </form>
            @endif
        </div>
        <div class="table-wrap">
            <table class="table table-ocean table-hover">
                <thead><tr><th>Mã</th><th>Tháng</th><th>Phòng</th><th>Khách hàng</th><th class="text-end">Tiền phòng</th><th class="text-end">Tiền điện</th><th class="text-end">Tiền nước</th><th class="text-end">Thành tiền</th><th>Tình trạng</th><th class="text-end">Thao tác</th></tr></thead>
                <tbody>
                @forelse ($hoaDons as $hd)
                    <tr>
                        <td class="text-muted">#{{ $hd->id_hoadon }}</td>
                        <td>{{ $hd->thoigian->format('m/Y') }}</td>
                        <td class="fw-semibold">{{ $hd->phong->ten_phong }} <small class="text-muted fw-normal">· Tòa {{ $hd->phong->tang->toa->ten_toa }}</small></td>
                        <td>
                            @if ($kh = $khachHang[$hd->id_hoadon] ?? null)
                                <div class="fw-semibold">{{ $kh->ten }}</div><small class="text-muted">{{ $kh->sdt }}</small>
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-end money">@vnd($hd->tienphong)</td>
                        <td class="text-end money">@vnd($hd->tiendien)</td>
                        <td class="text-end money">@vnd($hd->tiennuoc)</td>
                        <td class="text-end money">@vnd($hd->thanhtien)</td>
                        <td>
                            @if ($hd->daThanhToan())
                                <span class="chip chip-paid">Đã đóng</span>
                                @if ($hd->ngaythanhtoan)<div class="small text-muted mt-1">{{ $hd->ngaythanhtoan->format('d/m/Y') }}</div>@endif
                            @else
                                <span class="chip chip-unpaid">Chưa đóng</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('quanly.hoadon.show', $hd) }}" class="btn btn-sm btn-light-ocean">Xem</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="empty"><i class="bi bi-receipt"></i>Không tìm thấy hóa đơn nào.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($hoaDons->hasPages())<div class="card-body border-top">{{ $hoaDons->links() }}</div>@endif
    </div>
@endsection
