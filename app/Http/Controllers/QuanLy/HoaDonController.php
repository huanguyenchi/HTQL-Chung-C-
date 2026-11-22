<?php

namespace App\Http\Controllers\QuanLy;

use App\Http\Controllers\Controller;
use App\Models\HoaDon;
use App\Models\ThongBao;
use App\Models\Toa;
use Carbon\Carbon;
use Illuminate\Http\Request;

class HoaDonController extends Controller
{
    public function index(Request $request)
    {
        [$query, $loc] = $this->locHoaDon($request);
        $tinhTrang = $request->input('tinhtrang');

        // Thống kê đã đóng / chưa đóng theo bộ lọc tháng, tòa, từ khóa
        $tk = (clone $query)->toBase()->reorder()
            ->selectRaw('COUNT(*) AS tong, COALESCE(SUM(thanhtien), 0) AS tien')
            ->selectRaw('SUM(CASE WHEN tinhtrang = 1 THEN 1 ELSE 0 END) AS so_da, COALESCE(SUM(CASE WHEN tinhtrang = 1 THEN thanhtien ELSE 0 END), 0) AS tien_da')
            ->selectRaw('SUM(CASE WHEN tinhtrang = 0 THEN 1 ELSE 0 END) AS so_chua, COALESCE(SUM(CASE WHEN tinhtrang = 0 THEN thanhtien ELSE 0 END), 0) AS tien_chua')
            ->first();

        $hoaDons = $query
            ->when($tinhTrang === '0' || $tinhTrang === '1', fn ($x) => $x->where('tinhtrang', (int) $tinhTrang))
            ->orderByDesc('thoigian')->orderBy('id_phong')
            ->paginate(10)->withQueryString();

        // Khách hàng của từng hóa đơn = cư dân có hợp đồng phòng đó trong tháng hóa đơn (không có thì lấy cư dân đang ở)
        $khachHang = $hoaDons->getCollection()->mapWithKeys(fn ($hd) => [
            $hd->id_hoadon => $hd->hopDong()?->cuDan ?? $hd->phong->cuDan,
        ]);

        // Tháng để bấm nút ‹ › (khi chưa chọn tháng thì lấy tháng có hóa đơn mới nhất)
        $thangMoc = $loc['thang']
            ? Carbon::createFromFormat('!Y-m', $loc['thang'])
            : (HoaDon::max('thoigian') ? Carbon::parse(HoaDon::max('thoigian'))->startOfMonth() : now()->startOfMonth());

        return view('quanly.hoadon.danh-sach', $loc + [
            'hoaDons' => $hoaDons, 'tk' => $tk, 'tinhTrang' => $tinhTrang, 'khachHang' => $khachHang, 'thangMoc' => $thangMoc,
            'toas' => Toa::orderBy('ten_toa')->get(),
        ]);
    }

    /** Gửi thông báo nhắc thanh toán riêng cho từng khách hàng còn hóa đơn chưa đóng (theo bộ lọc đang xem) */
    public function nhacNo(Request $request)
    {
        [$query] = $this->locHoaDon($request);

        $chuaDong = $query->where('tinhtrang', HoaDon::CHUA_THANH_TOAN)->orderBy('thoigian')->get();

        $theoKhach = $chuaDong->groupBy(fn ($hd) => ($hd->hopDong()?->cuDan ?? $hd->phong->cuDan)?->id_user)
            ->filter(fn ($ds, $idUser) => $idUser);

        foreach ($theoKhach as $idUser => $ds) {
            $dong = $ds->map(fn ($hd) => '• Tháng ' . $hd->thoigian->format('m/Y') . ' – phòng ' . $hd->phong->ten_phong
                . ': ' . number_format($hd->thanhtien, 0, ',', '.') . ' đ (nội dung CK: ' . $hd->noiDungChuyenKhoan() . ')')->join("\n");

            ThongBao::create([
                'id_ql' => $request->user()->id_user,
                'id_user' => $idUser,
                'loai' => 'thuphi',
                'tieude' => 'Nhắc thanh toán ' . $ds->count() . ' hóa đơn chưa đóng',
                'noidung' => "Ban quản lý xin nhắc bạn còn các hóa đơn chưa thanh toán:\n{$dong}\n\n"
                    . 'Tổng cộng: ' . number_format($ds->sum('thanhtien'), 0, ',', '.') . " đ.\n"
                    . 'Bạn vào mục Hóa đơn, mở từng hóa đơn và quét mã QR để thanh toán nhanh. Nếu đã chuyển khoản, vui lòng bỏ qua thông báo này.',
            ]);
        }

        return back()->with(
            $theoKhach->isEmpty() ? 'error' : 'success',
            $theoKhach->isEmpty()
                ? 'Không có khách hàng nào cần nhắc trong bộ lọc này.'
                : 'Đã gửi thông báo nhắc thanh toán đến ' . $theoKhach->count() . ' khách hàng (' . $chuaDong->count() . ' hóa đơn).'
        );
    }

    /** Lọc theo tháng, tòa và từ khóa (tên phòng hoặc tên khách hàng) */
    private function locHoaDon(Request $request): array
    {
        $thang = $request->input('thang');
        $thang = $thang && preg_match('/^\d{4}-\d{2}$/', $thang) ? $thang : null;
        $idToa = $request->input('id_toa');
        $q = trim((string) $request->input('q'));

        $query = HoaDon::with('phong.tang.toa', 'phong.cuDan')
            ->when($thang, fn ($x) => $x->whereDate('thoigian', Carbon::createFromFormat('!Y-m', $thang)->toDateString()))
            ->when($idToa, fn ($x) => $x->whereHas('phong.tang', fn ($t) => $t->where('id_toa', $idToa)))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w
                ->whereHas('phong', fn ($p) => $p->where('ten_phong', 'like', "%{$q}%"))
                ->orWhereHas('phong.cuDan', fn ($u) => $u->where('ten', 'like', "%{$q}%"))
                ->orWhereExists(fn ($e) => $e->selectRaw('1')->from('hopdong')
                    ->join('users', 'users.id_user', '=', 'hopdong.id_user')
                    ->whereColumn('hopdong.id_phong', 'hoadon.id_phong')
                    ->whereRaw('hopdong.ngaybatdau <= LAST_DAY(hoadon.thoigian)')
                    ->whereColumn('hopdong.ngayketthuc', '>=', 'hoadon.thoigian')
                    ->where('users.ten', 'like', "%{$q}%"))));

        return [$query, ['thang' => $thang, 'idToa' => $idToa, 'q' => $q]];
    }

    public function show(HoaDon $hoadon)
    {
        $hoadon->load(['dien', 'nuoc', 'phong.tang.toa']);

        return view('quanly.hoadon.chi-tiet', [
            'hoaDon' => $hoadon,
            'hopDong' => $hoadon->hopDong(),
        ]);
    }

    public function thanhToan(HoaDon $hoadon)
    {
        if ($hoadon->daThanhToan()) {
            return back()->with('error', 'Hóa đơn này đã được xác nhận thanh toán trước đó.');
        }

        $hoadon->update(['tinhtrang' => HoaDon::DA_THANH_TOAN, 'ngaythanhtoan' => now()]);

        return back()->with('success', 'Đã xác nhận thanh toán hóa đơn #' . $hoadon->id_hoadon . '.');
    }
}
