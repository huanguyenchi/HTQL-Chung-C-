<?php

namespace App\Http\Controllers\QuanLy;

use App\Http\Controllers\Controller;
use App\Models\ThongBao;
use App\Models\Toa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ThongBaoController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $loai = $request->input('loai');

        $thongBaos = ThongBao::with(['toa', 'nguoiNhan', 'quanLy'])
            ->withCount('nguoiDaDoc')
            ->when(isset(ThongBao::LOAI[$loai]), fn ($x) => $x->where('loai', $loai))
            ->when($q !== '', fn ($x) => $x->where(fn ($w) => $w->where('tieude', 'like', "%{$q}%")->orWhere('noidung', 'like', "%{$q}%")))
            ->orderByDesc('ghim')->orderByDesc('created_at')
            ->paginate(10)->withQueryString();

        return view('quanly.thongbao.danh-sach', compact('thongBaos', 'q', 'loai'));
    }

    public function create(Request $request)
    {
        // Có thể mở sẵn form gửi riêng 1 cư dân: ?id_user=...
        return view('quanly.thongbao.form', $this->duLieuForm(new ThongBao([
            'loai' => 'chung',
            'id_user' => $request->input('id_user'),
        ])));
    }

    public function store(Request $request)
    {
        $tb = ThongBao::create($this->validated($request) + ['id_ql' => $request->user()->id_user]);

        return redirect()->route('quanly.thongbao.show', $tb)->with('success', 'Đã đăng thông báo "' . $tb->tieude . '".');
    }

    public function show(ThongBao $thongbao)
    {
        $thongbao->load(['toa', 'nguoiNhan', 'quanLy']);

        $daDoc = $thongbao->nguoiDaDoc()->get()->keyBy('id_user');
        $nguoiNhan = User::with('phong')->whereIn('id_user', $thongbao->idNguoiNhan())->orderBy('ten')->get();

        return view('quanly.thongbao.chi-tiet', [
            'thongBao' => $thongbao,
            'nguoiNhan' => $nguoiNhan,
            'daDoc' => $daDoc,
        ]);
    }

    public function edit(ThongBao $thongbao)
    {
        return view('quanly.thongbao.form', $this->duLieuForm($thongbao));
    }

    public function update(Request $request, ThongBao $thongbao)
    {
        $thongbao->update($this->validated($request));

        return redirect()->route('quanly.thongbao.show', $thongbao)->with('success', 'Đã cập nhật thông báo.');
    }

    public function destroy(ThongBao $thongbao)
    {
        $thongbao->delete();

        return redirect()->route('quanly.thongbao.index')->with('success', 'Đã xóa thông báo "' . $thongbao->tieude . '".');
    }

    public function ghim(ThongBao $thongbao)
    {
        $thongbao->update(['ghim' => ! $thongbao->ghim]);

        return back()->with('success', $thongbao->ghim ? 'Đã ghim thông báo lên đầu.' : 'Đã bỏ ghim thông báo.');
    }

    private function duLieuForm(ThongBao $tb): array
    {
        return [
            'thongBao' => $tb,
            'toas' => Toa::orderBy('ten_toa')->get(),
            'cuDans' => User::with('phong')->where('quyen', User::CU_DAN)->where('trangthai', User::HOAT_DONG)->orderBy('ten')->get(),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'tieude' => 'required|string|max:200',
            'noidung' => 'required|string|max:5000',
            'loai' => ['required', Rule::in(array_keys(ThongBao::LOAI))],
            'phamvi' => 'required|in:tatca,toa,rieng',
            'id_toa' => 'required_if:phamvi,toa|nullable|exists:toa,id_toa',
            'id_user' => ['required_if:phamvi,rieng', 'nullable', Rule::exists('users', 'id_user')->where('quyen', User::CU_DAN)],
        ], [
            'id_toa.required_if' => 'Vui lòng chọn tòa nhận thông báo.',
            'id_user.required_if' => 'Vui lòng chọn cư dân nhận thông báo.',
        ], [
            'tieude' => 'tiêu đề', 'noidung' => 'nội dung', 'loai' => 'loại thông báo', 'phamvi' => 'phạm vi gửi',
        ]);

        return [
            'tieude' => $data['tieude'],
            'noidung' => $data['noidung'],
            'loai' => $data['loai'],
            'id_toa' => $data['phamvi'] === 'toa' ? $data['id_toa'] : null,
            'id_user' => $data['phamvi'] === 'rieng' ? $data['id_user'] : null,
            'ghim' => $request->boolean('ghim'),
        ];
    }
}
