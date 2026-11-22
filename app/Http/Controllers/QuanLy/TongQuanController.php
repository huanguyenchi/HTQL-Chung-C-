<?php

namespace App\Http\Controllers\QuanLy;

use App\Http\Controllers\Controller;
use App\Models\HoaDon;
use App\Models\HopDong;
use App\Models\Phong;
use App\Models\ThongBao;
use App\Models\Toa;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TongQuanController extends Controller
{
    public function index(Request $request)
    {
        // ---------- Bộ lọc: tòa + khoảng thời gian ----------
        $toas = Toa::orderBy('ten_toa')->get();
        $idToa = $toas->firstWhere('id_toa', (int) $request->input('id_toa'))?->id_toa;
        $soThang = in_array((int) $request->input('so_thang'), [6, 12, 24], true) ? (int) $request->input('so_thang') : 12;

        $locToa = fn ($q) => $q->when($idToa, fn ($x) => $x->whereHas('phong.tang', fn ($t) => $t->where('id_toa', $idToa)));
        $locToaPhong = fn ($q) => $q->when($idToa, fn ($x) => $x->whereHas('tang', fn ($t) => $t->where('id_toa', $idToa)));

        $den = now()->startOfMonth();
        $tu = $den->copy()->subMonthsNoOverflow($soThang - 1);
        $cacThang = collect(range(0, $soThang - 1))->map(fn ($i) => $tu->copy()->addMonthsNoOverflow($i));

        // ---------- Phòng & cư dân ----------
        $phongs = $locToaPhong(Phong::query())->get(['id_phong', 'id_tang', 'id_user', 'songuoi']);
        $tongPhong = $phongs->count();
        $phongDaThue = $phongs->whereNotNull('id_user')->count();
        $soNguoiO = (int) $phongs->sum('songuoi');

        $phongTheoToa = $toas->when($idToa, fn ($c) => $c->where('id_toa', $idToa))->map(function ($toa) {
            $ds = Phong::whereHas('tang', fn ($t) => $t->where('id_toa', $toa->id_toa))->get(['id_user', 'songuoi']);

            return [
                'ten' => 'Tòa ' . $toa->ten_toa,
                'co_nguoi' => $ds->whereNotNull('id_user')->count(),
                'trong' => $ds->whereNull('id_user')->count(),
                'so_nguoi' => (int) $ds->sum('songuoi'),
            ];
        })->values();

        // ---------- Hóa đơn trong khoảng thời gian ----------
        $hoaDons = $locToa(HoaDon::with(['dien', 'nuoc', 'phong.tang.toa']))
            ->whereDate('thoigian', '>=', $tu->toDateString())
            ->whereDate('thoigian', '<=', $den->copy()->endOfMonth()->toDateString())
            ->get();
        $theoThang = $hoaDons->groupBy(fn ($hd) => $hd->thoigian->format('Y-m'));

        $nhanThang = $cacThang->map(fn ($t) => $t->format('m/Y'))->values();
        $doanhThu = [
            'da_thu' => $cacThang->map(fn ($t) => (int) ($theoThang[$t->format('Y-m')] ?? collect())->where('tinhtrang', HoaDon::DA_THANH_TOAN)->sum('thanhtien'))->values(),
            'chua_thu' => $cacThang->map(fn ($t) => (int) ($theoThang[$t->format('Y-m')] ?? collect())->where('tinhtrang', HoaDon::CHUA_THANH_TOAN)->sum('thanhtien'))->values(),
        ];
        // Tháng chưa lập hóa đơn -> null (đường bị ngắt, không vẽ số 0 giả)
        $dienNuoc = [
            'dien' => $cacThang->map(fn ($t) => isset($theoThang[$t->format('Y-m')]) ? $theoThang[$t->format('Y-m')]->sum(fn ($hd) => $hd->dien?->soTieuThu() ?? 0) : null)->values(),
            'nuoc' => $cacThang->map(fn ($t) => isset($theoThang[$t->format('Y-m')]) ? $theoThang[$t->format('Y-m')]->sum(fn ($hd) => $hd->nuoc?->soTieuThu() ?? 0) : null)->values(),
        ];

        $tongDaThu = $hoaDons->where('tinhtrang', HoaDon::DA_THANH_TOAN)->sum('thanhtien');
        $tongPhatSinh = $hoaDons->sum('thanhtien');

        // ---------- Tháng có hóa đơn gần nhất ----------
        $maxThang = $locToa(HoaDon::query())->max('thoigian');
        $thangMoi = $maxThang ? Carbon::parse($maxThang)->startOfMonth() : null;
        $hdThangMoi = $thangMoi
            ? $locToa(HoaDon::with(['dien', 'nuoc', 'phong.tang.toa', 'phong.cuDan']))->whereDate('thoigian', $thangMoi->toDateString())->get()
            : collect();

        $coCau = [
            ['ten' => 'Tiền phòng', 'giatri' => (int) $hdThangMoi->sum('tienphong')],
            ['ten' => 'Tiền điện', 'giatri' => (int) $hdThangMoi->sum('tiendien')],
            ['ten' => 'Tiền nước', 'giatri' => (int) $hdThangMoi->sum('tiennuoc')],
            ['ten' => 'Thu thêm', 'giatri' => (int) $hdThangMoi->sum('thuthem')],
        ];
        $tyLeThu = [
            'tong' => $hdThangMoi->count(),
            'da' => $hdThangMoi->where('tinhtrang', HoaDon::DA_THANH_TOAN)->count(),
            'tien_da' => (int) $hdThangMoi->where('tinhtrang', HoaDon::DA_THANH_TOAN)->sum('thanhtien'),
            'tien_tong' => (int) $hdThangMoi->sum('thanhtien'),
        ];
        $topDien = $hdThangMoi->filter(fn ($hd) => $hd->dien)
            ->sortByDesc(fn ($hd) => $hd->dien->soTieuThu())->take(5)->values();

        // ---------- Công nợ (mọi tháng) ----------
        $chuaTT = $locToa(HoaDon::where('tinhtrang', HoaDon::CHUA_THANH_TOAN));
        $hoaDonChuaTT = (clone $chuaTT)->count();
        $tienChuaThu = (clone $chuaTT)->sum('thanhtien');
        $hoaDonMoi = (clone $chuaTT)->with(['phong.tang.toa', 'phong.cuDan'])
            ->orderBy('thoigian')->limit(6)->get();

        // ---------- Hợp đồng ----------
        $hopDongHieuLuc = $locToa(HopDong::hieuLuc())->count();
        $sapHetHan = $locToa(HopDong::with(['cuDan', 'phong.tang.toa'])->hieuLuc())
            ->whereDate('ngayketthuc', '<=', now()->addDays(30)->toDateString())
            ->orderBy('ngayketthuc')->get();

        // ---------- Tài khoản ----------
        $taiKhoan = [
            'hoat_dong' => User::where('quyen', User::CU_DAN)->where('trangthai', User::HOAT_DONG)->count(),
            'cho_duyet' => User::where('quyen', User::CU_DAN)->where('trangthai', User::CHO_DUYET)->count(),
            'bi_khoa' => User::where('quyen', User::CU_DAN)->where('trangthai', User::BI_KHOA)->count(),
        ];
        $choDuyet = User::where('trangthai', User::CHO_DUYET)->orderByDesc('created_at')->get();

        // ---------- Thông báo: tỷ lệ đọc của 10 thông báo gần nhất ----------
        $tbGanDay = ThongBao::withCount('nguoiDaDoc')->orderByDesc('created_at')->limit(10)->get();
        $tongNhan = $tbGanDay->sum(fn ($tb) => $tb->idNguoiNhan()->count());
        $thongBao = [
            'thang_nay' => ThongBao::where('created_at', '>=', now()->startOfMonth())->count(),
            'ty_le_doc' => $tongNhan ? (int) round($tbGanDay->sum('nguoi_da_doc_count') / $tongNhan * 100) : null,
            'moi_nhat' => $tbGanDay->first(),
        ];

        return view('quanly.tong-quan', compact(
            'toas', 'idToa', 'soThang', 'tongPhong', 'phongDaThue', 'soNguoiO', 'phongTheoToa',
            'nhanThang', 'doanhThu', 'dienNuoc', 'tongDaThu', 'tongPhatSinh',
            'thangMoi', 'coCau', 'tyLeThu', 'topDien',
            'hoaDonChuaTT', 'tienChuaThu', 'hoaDonMoi',
            'hopDongHieuLuc', 'sapHetHan', 'taiKhoan', 'choDuyet', 'thongBao'
        ));
    }
}
