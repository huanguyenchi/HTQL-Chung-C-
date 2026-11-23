<?php

namespace App\Http\Controllers\CuDan;

use App\Http\Controllers\Controller;
use App\Models\YeuCauThanhVien;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Cư dân (chủ hộ) gửi đề nghị thêm người ở cùng / báo người ở cùng chuyển đi; ban quản lý duyệt */
class ThanhVienController extends Controller
{
    private const TOI_DA_CHO_DUYET = 10;

    public function guiYeuCau(Request $request)
    {
        $user = $request->user();
        $phong = $user->phong;

        if (! $phong) {
            return back()->with('error', 'Bạn chưa được xếp phòng nên chưa gửi đề nghị được.');
        }

        if (YeuCauThanhVien::choDuyet()->where('id_user', $user->id_user)->count() >= self::TOI_DA_CHO_DUYET) {
            return back()->with('error', 'Bạn đang có nhiều đề nghị chờ duyệt, vui lòng chờ ban quản lý xử lý.');
        }

        if ($request->input('loai') === 'xoa') {
            $kiemTra = Validator::make($request->all(), [
                'id_thanhvien' => ['required', Rule::exists('thanhvien', 'id_thanhvien')->where('id_phong', $phong->id_phong)],
                'ghichu' => 'nullable|string|max:255',
            ]);
            if ($kiemTra->fails()) {
                return back()->with('error', 'Người này không có trong danh sách người ở cùng phòng của bạn.');
            }
            $data = $kiemTra->validated();

            $daGui = YeuCauThanhVien::choDuyet()->where('loai', 'xoa')->where('id_thanhvien', $data['id_thanhvien'])->exists();
            if ($daGui) {
                return back()->with('error', 'Đã có đề nghị chuyển đi cho người này, đang chờ ban quản lý duyệt.');
            }

            $tv = $phong->thanhViens()->find($data['id_thanhvien']);
            YeuCauThanhVien::create([
                'id_phong' => $phong->id_phong, 'id_user' => $user->id_user, 'loai' => 'xoa',
                'id_thanhvien' => $tv->id_thanhvien, 'hoten' => $tv->hoten, 'namsinh' => $tv->namsinh,
                'quanhe' => $tv->quanhe, 'sdt' => $tv->sdt, 'ghichu' => $data['ghichu'] ?? null,
            ]);

            return back()->with('success', 'Đã gửi đề nghị báo ' . $tv->hoten . ' chuyển đi. Ban quản lý sẽ duyệt và cập nhật danh sách.');
        }

        $data = $request->validate([
            'hoten' => 'required|string|max:100',
            'namsinh' => 'nullable|integer|min:1900|max:' . date('Y'),
            'quanhe' => 'required|string|max:30',
            'tv_sdt' => ['nullable', 'regex:/^0\d{9}$/'],
            'ghichu' => 'nullable|string|max:255',
        ], [
            'hoten.required' => 'Vui lòng nhập họ tên người ở cùng.',
            'quanhe.required' => 'Vui lòng nhập quan hệ với chủ hộ.',
            'namsinh.*' => 'Năm sinh không hợp lệ.',
            'tv_sdt.regex' => 'Số điện thoại phải gồm 10 chữ số, bắt đầu bằng 0.',
        ]);
        $data['sdt'] = $data['tv_sdt'] ?? null;
        unset($data['tv_sdt']);

        YeuCauThanhVien::create($data + ['id_phong' => $phong->id_phong, 'id_user' => $user->id_user, 'loai' => 'them']);

        return back()->with('success', 'Đã gửi đề nghị thêm ' . $data['hoten'] . '. Ban quản lý sẽ duyệt và bạn sẽ nhận thông báo kết quả.');
    }

    public function huy(Request $request, YeuCauThanhVien $yeucau)
    {
        abort_unless($yeucau->id_user === (int) $request->user()->id_user, 403);

        if ($yeucau->trangthai !== YeuCauThanhVien::CHO_DUYET) {
            return back()->with('error', 'Đề nghị này đã được xử lý, không hủy được nữa.');
        }

        $yeucau->delete();

        return back()->with('success', 'Đã hủy đề nghị.');
    }
}
