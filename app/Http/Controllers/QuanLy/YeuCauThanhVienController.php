<?php

namespace App\Http\Controllers\QuanLy;

use App\Http\Controllers\Controller;
use App\Models\ThongBao;
use App\Models\YeuCauThanhVien;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Quản lý duyệt / từ chối đề nghị thêm người ở cùng hoặc báo chuyển đi của cư dân */
class YeuCauThanhVienController extends Controller
{
    public function duyet(YeuCauThanhVien $yeucau)
    {
        if ($yeucau->trangthai !== YeuCauThanhVien::CHO_DUYET) {
            return back()->with('error', 'Đề nghị này đã được xử lý trước đó.');
        }

        DB::transaction(function () use ($yeucau) {
            $phong = $yeucau->phong;

            if ($yeucau->laThem()) {
                $phong->thanhViens()->create($yeucau->only(['hoten', 'namsinh', 'quanhe', 'sdt']));
            } else {
                // Người đó có thể đã bị xóa / nhập lại khi sửa phòng: tìm theo mã, không có thì tìm theo họ tên
                $tv = $yeucau->thanhVien ?? $phong->thanhViens()->where('hoten', $yeucau->hoten)->first();
                $tv?->delete();
            }

            $phong->capNhatSoNguoi();
            $yeucau->update(['trangthai' => YeuCauThanhVien::DA_DUYET, 'id_ql' => auth()->id(), 'xuly_luc' => now()]);

            $this->thongBao($yeucau, 'Đề nghị ' . $yeucau->mo_ta . ' đã được duyệt',
                'Ban quản lý đã duyệt đề nghị ' . $yeucau->mo_ta . ' tại phòng ' . $phong->ten_phong
                . '. Phòng hiện có ' . $phong->songuoi . ' người ở.');
        });

        return back()->with('success', 'Đã duyệt đề nghị ' . $yeucau->mo_ta . ' (phòng ' . $yeucau->phong->ten_phong . ').');
    }

    public function tuChoi(Request $request, YeuCauThanhVien $yeucau)
    {
        if ($yeucau->trangthai !== YeuCauThanhVien::CHO_DUYET) {
            return back()->with('error', 'Đề nghị này đã được xử lý trước đó.');
        }

        $data = $request->validate(['lydo_tuchoi' => 'nullable|string|max:255']);
        $lyDo = trim((string) ($data['lydo_tuchoi'] ?? ''));

        $yeucau->update([
            'trangthai' => YeuCauThanhVien::TU_CHOI, 'lydo_tuchoi' => $lyDo ?: null,
            'id_ql' => auth()->id(), 'xuly_luc' => now(),
        ]);

        $this->thongBao($yeucau, 'Đề nghị ' . $yeucau->mo_ta . ' chưa được duyệt',
            'Ban quản lý chưa duyệt đề nghị ' . $yeucau->mo_ta . ' tại phòng ' . $yeucau->phong->ten_phong . '.'
            . ($lyDo ? ' Lý do: ' . $lyDo : ' Vui lòng liên hệ ban quản lý để biết thêm.'));

        return back()->with('success', 'Đã từ chối đề nghị ' . $yeucau->mo_ta . '.');
    }

    /** Gửi thông báo riêng cho cư dân đã gửi đề nghị */
    private function thongBao(YeuCauThanhVien $yeucau, string $tieuDe, string $noiDung): void
    {
        ThongBao::create([
            'id_ql' => auth()->id(), 'tieude' => $tieuDe, 'noidung' => $noiDung,
            'loai' => 'chung', 'id_toa' => null, 'id_user' => $yeucau->id_user, 'ghim' => false,
        ]);
    }
}
