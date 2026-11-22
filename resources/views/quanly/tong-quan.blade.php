@extends('layouts.quanly')
@section('title', 'Tổng quan')

@php
    // Màu theo vai trò (đã kiểm tra phân biệt được với người mù màu)
    $mau = ['xanh' => '#2a78d6', 'cam' => '#eb6834', 'ngoc' => '#1baf7a', 'xam' => '#c9d6e2'];
    $nhanNgan = collect($nhanThang)->map(fn ($t) => 'T' . (int) substr($t, 0, 2) . (substr($t, 0, 2) === '01' ? '/' . substr($t, 5, 2) : ''))->values();
    $tenToa = $idToa ? 'Tòa ' . $toas->firstWhere('id_toa', $idToa)->ten_toa : 'toàn bộ chung cư';
    $tyLeThue = $tongPhong ? round($phongDaThue / $tongPhong * 100) : 0;
    $tyLeThuThang = $tyLeThu['tong'] ? round($tyLeThu['da'] / $tyLeThu['tong'] * 100) : 0;
    $khoang = $soThang . ' tháng gần nhất';
@endphp

@section('content')
    <div class="page-head">
        <div>
            <h1>Tổng quan</h1>
            <p>Thống kê {{ $tenToa }} · cập nhật {{ now()->format('H:i d/m/Y') }}</p>
        </div>
    </div>

    {{-- Một hàng bộ lọc cho toàn trang --}}
    <form method="GET" class="tq-loc mb-4">
        <div class="d-flex align-items-center gap-2"><i class="bi bi-funnel" style="color:var(--ocean-brand)"></i><span class="fw-semibold small">Xem theo</span></div>
        <select name="id_toa" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Chọn tòa">
            <option value="">Tất cả tòa</option>
            @foreach ($toas as $toa)
                <option value="{{ $toa->id_toa }}" @selected($idToa == $toa->id_toa)>Tòa {{ $toa->ten_toa }}</option>
            @endforeach
        </select>
        <div class="btn-group btn-group-sm" role="group" aria-label="Khoảng thời gian">
            @foreach ([6, 12, 24] as $st)
                <a href="{{ route('quanly.tongquan', array_filter(['id_toa' => $idToa, 'so_thang' => $st])) }}"
                   class="btn {{ $soThang === $st ? 'btn-primary' : 'btn-light-ocean' }}">{{ $st }} tháng</a>
            @endforeach
        </div>
        <input type="hidden" name="so_thang" value="{{ $soThang }}">
    </form>

    @if ($choDuyet->count())
        <div class="card mb-4" style="border-left:4px solid var(--ocean-gold)">
            <div class="card-body d-flex flex-wrap align-items-center gap-3">
                <i class="bi bi-person-plus fs-4" style="color:#c97d00"></i>
                <div class="flex-grow-1">
                    <div class="fw-bold" style="color:var(--ocean-navy)">{{ $choDuyet->count() }} tài khoản cư dân đang chờ duyệt</div>
                    <div class="small text-muted">{{ $choDuyet->pluck('ten')->take(3)->join(', ') }}{{ $choDuyet->count() > 3 ? '…' : '' }}</div>
                </div>
                <a href="{{ route('quanly.taikhoan.index', ['trangthai' => 2]) }}" class="btn btn-cta">Duyệt ngay</a>
            </div>
        </div>
    @endif

    {{-- ===== Chỉ số chính ===== --}}
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="stat dark">
                <span class="icon"><i class="bi bi-door-open"></i></span>
                <div class="label">Phòng đang có người ở</div>
                <div class="value">{{ $phongDaThue }}<span class="fs-6 fw-semibold" style="color:var(--ocean-mist)"> / {{ $tongPhong }} phòng</span></div>
                <div class="tq-thanh mt-2"><span style="width:{{ $tyLeThue }}%"></span></div>
                <small style="color:var(--ocean-mist)">{{ $tyLeThue }}% · {{ $tongPhong - $phongDaThue }} phòng trống</small>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat">
                <span class="icon"><i class="bi bi-people"></i></span>
                <div class="label">Cư dân đang ở</div>
                <div class="value">{{ $soNguoiO }} <span class="fs-6 fw-semibold text-muted">người</span></div>
                <small class="text-muted">{{ $taiKhoan['hoat_dong'] }} tài khoản cư dân đang hoạt động</small>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat">
                <span class="icon"><i class="bi bi-cash-stack"></i></span>
                <div class="label">Đã thu · {{ $khoang }}</div>
                <div class="value fs-4">@vnd($tongDaThu)</div>
                <small class="text-muted">trên tổng @vnd($tongPhatSinh) phát sinh</small>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="stat gold">
                <span class="icon"><i class="bi bi-hourglass-split"></i></span>
                <div class="label">Công nợ chưa thu</div>
                <div class="value fs-4">@vnd($tienChuaThu)</div>
                <small class="text-muted">{{ $hoaDonChuaTT }} hóa đơn chưa thanh toán</small>
            </div>
        </div>
    </div>

    {{-- ===== Doanh thu theo tháng + tỷ lệ thu ===== --}}
    <div class="row g-4 mb-4">
        <div class="col-xl-8">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span><i class="bi bi-bar-chart me-1"></i>Doanh thu theo tháng</span>
                    <small class="text-muted fw-normal">{{ $khoang }} · theo tháng của hóa đơn</small>
                </div>
                <div class="card-body">
                    <div class="bieudo" data-bieudo="{{ json_encode([
                        'loai' => 'cot', 'chongCot' => true, 'donvi' => 'vnd', 'tenNhan' => 'Tháng', 'tienToNhan' => 'Tháng ',
                        'nhan' => $nhanThang, 'nhanNgan' => $nhanNgan,
                        'moTa' => 'Biểu đồ cột chồng doanh thu đã thu và chưa thu theo tháng',
                        'dayso' => [
                            ['ten' => 'Đã thu', 'mau' => $mau['xanh'], 'giatri' => $doanhThu['da_thu']],
                            ['ten' => 'Chưa thu', 'mau' => $mau['cam'], 'giatri' => $doanhThu['chua_thu']],
                        ],
                    ]) }}"></div>
                </div>
            </div>
        </div>
        <div class="col-xl-4">
            <div class="card h-100">
                <div class="card-header">
                    <i class="bi bi-pie-chart me-1"></i>Tháng {{ $thangMoi?->format('m/Y') ?? '—' }}
                    <small class="text-muted fw-normal">(tháng có hóa đơn gần nhất)</small>
                </div>
                <div class="card-body">
                    @if ($tyLeThu['tong'])
                        <div class="d-flex align-items-end gap-2 mb-1">
                            <div class="tq-hero">{{ $tyLeThuThang }}%</div>
                            <div class="pb-2 text-muted small">hóa đơn đã thu</div>
                        </div>
                        <div class="tq-thanh sang mb-1"><span style="width:{{ $tyLeThuThang }}%"></span></div>
                        <div class="small text-muted mb-4">{{ $tyLeThu['da'] }}/{{ $tyLeThu['tong'] }} hóa đơn · @vnd($tyLeThu['tien_da']) / @vnd($tyLeThu['tien_tong'])</div>

                        <div class="fw-semibold small mb-2" style="color:var(--ocean-navy)">Cơ cấu số tiền phải thu</div>
                        <div class="bieudo" data-bieudo="{{ json_encode([
                            'loai' => 'ngang', 'donvi' => 'vnd', 'tenNhan' => 'Khoản thu', 'rongNhan' => 84,
                            'nhan' => collect($coCau)->pluck('ten'),
                            'moTa' => 'Cơ cấu số tiền phải thu tháng gần nhất',
                            'dayso' => [['ten' => 'Số tiền', 'mau' => $mau['xanh'], 'giatri' => collect($coCau)->pluck('giatri')]],
                        ]) }}"></div>
                    @else
                        <div class="empty"><i class="bi bi-receipt"></i>Chưa có hóa đơn nào.</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- ===== Điện, nước ===== --}}
    <div class="row g-4 mb-4">
        @foreach ([['dien', 'Điện tiêu thụ', 'kWh', 'bi-lightning-charge', $mau['xanh']], ['nuoc', 'Nước tiêu thụ', 'm³', 'bi-droplet', $mau['ngoc']]] as [$ma, $ten, $dv, $icon, $mauDuong])
            <div class="col-lg-6">
                <div class="card h-100">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span><i class="bi {{ $icon }} me-1"></i>{{ $ten }} ({{ $dv }})</span>
                        @php $cacSo = collect($dienNuoc[$ma])->filter(fn ($v) => $v !== null); @endphp
                        <small class="text-muted fw-normal">Trung bình {{ $cacSo->count() ? number_format($cacSo->avg(), 0, ',', '.') : 0 }} {{ $dv }}/tháng</small>
                    </div>
                    <div class="card-body">
                        <div class="bieudo" data-bieudo="{{ json_encode([
                            'loai' => 'duong', 'donvi' => $dv, 'tenNhan' => 'Tháng', 'tienToNhan' => 'Tháng ', 'cao' => 210,
                            'nhan' => $nhanThang, 'nhanNgan' => $nhanNgan,
                            'moTa' => $ten . ' theo tháng',
                            'dayso' => [['ten' => $ten, 'mau' => $mauDuong, 'giatri' => $dienNuoc[$ma]]],
                        ]) }}"></div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ===== Phòng theo tòa + top dùng điện ===== --}}
    <div class="row g-4 mb-4">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-buildings me-1"></i>Tình trạng phòng theo tòa</div>
                <div class="card-body">
                    <div class="bieudo" data-bieudo="{{ json_encode([
                        'loai' => 'ngang', 'chongCot' => true, 'donvi' => 'phòng', 'tenNhan' => 'Tòa', 'rongNhan' => 64,
                        'nhan' => $phongTheoToa->pluck('ten'),
                        'nhanGiaTri' => $phongTheoToa->map(fn ($t) => $t['co_nguoi'] . '/' . ($t['co_nguoi'] + $t['trong']) . ' · ' . $t['so_nguoi'] . ' người'),
                        'moTa' => 'Số phòng có người ở và phòng trống của từng tòa',
                        'dayso' => [
                            ['ten' => 'Có người ở', 'mau' => $mau['xanh'], 'giatri' => $phongTheoToa->pluck('co_nguoi')],
                            ['ten' => 'Phòng trống', 'mau' => $mau['xam'], 'giatri' => $phongTheoToa->pluck('trong')],
                        ],
                    ]) }}"></div>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-lightning-charge me-1"></i>Phòng dùng điện nhiều nhất · tháng {{ $thangMoi?->format('m/Y') ?? '—' }}</div>
                <div class="table-wrap">
                    <table class="table table-ocean mb-0">
                        <thead><tr><th>Phòng</th><th>Cư dân</th><th style="width:40%">Điện tiêu thụ</th><th class="text-end">Tiền điện</th></tr></thead>
                        <tbody>
                        @php $maxDien = max(1, $topDien->max(fn ($hd) => $hd->dien->soTieuThu()) ?? 1); @endphp
                        @forelse ($topDien as $hd)
                            <tr>
                                <td class="fw-semibold">{{ $hd->phong->ten_phong }} <small class="text-muted fw-normal">· Tòa {{ $hd->phong->tang->toa->ten_toa }}</small></td>
                                <td>{{ $hd->phong->cuDan?->ten ?? '—' }}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="tq-thanh sang flex-grow-1"><span style="width:{{ round($hd->dien->soTieuThu() / $maxDien * 100) }}%"></span></div>
                                        <span class="small fw-semibold text-nowrap">{{ $hd->dien->soTieuThu() }} kWh</span>
                                    </div>
                                </td>
                                <td class="text-end money">@vnd($hd->tiendien)</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="empty"><i class="bi bi-lightning"></i>Chưa có số điện.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- ===== Việc cần xử lý ===== --}}
    <div class="row g-4">
        <div class="col-xl-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-hourglass-split me-1"></i>Hóa đơn chưa thanh toán (cũ nhất trước)</span>
                    <a href="{{ route('quanly.hoadon.index', ['tinhtrang' => 0]) }}" class="small fw-semibold">Xem tất cả</a>
                </div>
                <div class="table-wrap">
                    <table class="table table-ocean table-hover mb-0">
                        <thead><tr><th>Phòng</th><th>Khách hàng</th><th>Tháng</th><th class="text-end">Thành tiền</th><th></th></tr></thead>
                        <tbody>
                        @forelse ($hoaDonMoi as $hd)
                            <tr>
                                <td class="fw-semibold">{{ $hd->phong->ten_phong }}<div class="small text-muted fw-normal">Tòa {{ $hd->phong->tang->toa->ten_toa }}</div></td>
                                <td>{{ $hd->phong->cuDan?->ten ?? '—' }}</td>
                                <td>{{ $hd->thoigian->format('m/Y') }}</td>
                                <td class="text-end money">@vnd($hd->thanhtien)</td>
                                <td class="text-end"><a href="{{ route('quanly.hoadon.show', $hd) }}" class="btn btn-sm btn-light-ocean">Xem</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="empty"><i class="bi bi-check2-circle"></i>Không còn hóa đơn nào chưa thanh toán.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-xl-5">
            <div class="card h-100">
                <div class="card-header"><i class="bi bi-calendar-x me-1"></i>Hợp đồng sắp hết hạn (30 ngày)</div>
                <div class="card-body p-0">
                    @forelse ($sapHetHan as $hd)
                        @php $con = (int) now()->startOfDay()->diffInDays($hd->ngayketthuc, false); @endphp
                        <a href="{{ route('quanly.hopdong.show', $hd) }}" class="d-flex justify-content-between align-items-center px-3 py-3 border-bottom text-reset">
                            <div>
                                <div class="fw-semibold">{{ $hd->cuDan->ten }}</div>
                                <small class="text-muted">Phòng {{ $hd->phong->ten_phong }} · Tòa {{ $hd->phong->tang->toa->ten_toa }}</small>
                            </div>
                            <div class="text-end">
                                <div class="small fw-semibold">{{ $hd->ngayketthuc->format('d/m/Y') }}</div>
                                <span class="chip {{ $con <= 7 ? 'chip-unpaid' : 'chip-warn' }}"><i class="bi bi-clock me-1"></i>còn {{ $con }} ngày</span>
                            </div>
                        </a>
                    @empty
                        <div class="empty"><i class="bi bi-calendar-check"></i>Chưa có hợp đồng nào sắp hết hạn.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/bieudo.js') }}?v={{ filemtime(public_path('js/bieudo.js')) }}"></script>
@endpush
