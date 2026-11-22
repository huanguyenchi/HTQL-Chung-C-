<?php

namespace App\Http\Controllers\CuDan;

use App\Http\Controllers\Controller;
use App\Models\HopDong;

class HopDongController extends Controller
{
    public function index()
    {
        $hopDongs = HopDong::with('phong.tang.toa')
            ->where('id_user', auth()->id())
            ->orderByDesc('ngaybatdau')
            ->get();

        return view('cudan.hopdong.danh-sach', compact('hopDongs'));
    }

    public function show(HopDong $hopdong)
    {
        // Cư dân chỉ được xem hợp đồng của chính mình
        abort_unless((int) $hopdong->id_user === (int) auth()->id(), 403);

        $hopdong->load(['cuDan', 'quanLy', 'phong.tang.toa']);

        return view('cudan.hopdong.chi-tiet', ['hopDong' => $hopdong]);
    }

    /** Cư dân (bên thuê) đồng ý và xác nhận hợp đồng */
    public function xacNhan(\Illuminate\Http\Request $request, HopDong $hopdong)
    {
        abort_unless((int) $hopdong->id_user === (int) auth()->id(), 403);

        $request->validate(['dongy' => 'accepted'], ['dongy.accepted' => 'Bạn cần tích vào ô đã đọc và đồng ý với nội dung hợp đồng.']);

        if ($hopdong->xacnhan_cd) {
            return back()->with('error', 'Bạn đã xác nhận hợp đồng này rồi.');
        }
        $hopdong->update(['xacnhan_cd' => now()]);

        return back()->with('success', 'Bạn đã xác nhận đồng ý hợp đồng #' . $hopdong->id_hopdong . '. Có thể tải bản PDF để lưu.');
    }

    public function in(HopDong $hopdong)
    {
        abort_unless((int) $hopdong->id_user === (int) auth()->id(), 403);
        $hopdong->load(['cuDan', 'quanLy', 'phong.tang.toa']);

        return view('hopdong.in', ['hopDong' => $hopdong, 'quayLai' => route('cudan.hopdong.show', $hopdong)]);
    }
}
