<?php

namespace App\Http\Controllers\CuDan;

use App\Http\Controllers\Controller;
use App\Models\ThongBao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ThongBaoController extends Controller
{
    public function index(Request $request)
    {
        $id = (int) auth()->id();
        $loc = $request->input('loc'); // chuadoc | <mã loại>

        $thongBaos = ThongBao::query()->select('thongbao.*')
            ->cuaCuDan($id)->kemDaDoc($id)
            ->when($loc === 'chuadoc', fn ($x) => $x->whereNotExists(fn ($q) => $q->selectRaw('1')->from('thongbao_dadoc')
                ->whereColumn('thongbao_dadoc.id_thongbao', 'thongbao.id_thongbao')->where('thongbao_dadoc.id_user', $id)))
            ->when(isset(ThongBao::LOAI[$loc]), fn ($x) => $x->where('loai', $loc))
            ->orderByDesc('ghim')->orderByDesc('created_at')
            ->paginate(10)->withQueryString();

        return view('cudan.thongbao.danh-sach', compact('thongBaos', 'loc'));
    }

    public function show(ThongBao $thongbao)
    {
        $id = (int) auth()->id();

        // Cư dân chỉ xem được thông báo gửi cho mình
        abort_unless(ThongBao::cuaCuDan($id)->whereKey($thongbao->id_thongbao)->exists(), 403);

        DB::table('thongbao_dadoc')->insertOrIgnore([
            'id_thongbao' => $thongbao->id_thongbao, 'id_user' => $id, 'thoigian' => now(),
        ]);

        $thongbao->load('quanLy');

        return view('cudan.thongbao.chi-tiet', ['thongBao' => $thongbao]);
    }

    public function docTatCa()
    {
        $id = (int) auth()->id();

        $chuaDoc = ThongBao::cuaCuDan($id)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('thongbao_dadoc')
                ->whereColumn('thongbao_dadoc.id_thongbao', 'thongbao.id_thongbao')->where('thongbao_dadoc.id_user', $id))
            ->pluck('id_thongbao');

        DB::table('thongbao_dadoc')->insertOrIgnore(
            $chuaDoc->map(fn ($tb) => ['id_thongbao' => $tb, 'id_user' => $id, 'thoigian' => now()])->all()
        );

        return back()->with('success', 'Đã đánh dấu tất cả thông báo là đã đọc.');
    }
}
