<?php

namespace App\Http\Controllers\QuanLy;

use App\Http\Controllers\Controller;
use App\Models\Phong;
use App\Models\Tang;
use App\Models\ThanhVien;
use App\Models\YeuCauThanhVien;
use App\Models\Toa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PhongController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $idToa = $request->input('id_toa');
        $idTang = $request->input('id_tang');

        $tinhTrang = $request->input('tinhtrang'); // trong | dango

        $query = Phong::with(['tang.toa', 'cuDan'])
            ->when($idToa, fn ($query) => $query->whereHas('tang', fn ($t) => $t->where('id_toa', $idToa)))
            ->when($idTang, fn ($query) => $query->where('id_tang', $idTang))
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('ten_phong', 'like', "%{$q}%")
                ->orWhereHas('cuDan', fn ($u) => $u->where('ten', 'like', "%{$q}%"))));

        // Thống kê theo bộ lọc tòa / tầng / từ khóa (trước khi lọc tình trạng)
        $tk = (clone $query)->toBase()
            ->selectRaw('COUNT(*) AS tong_phong')
            ->selectRaw('SUM(CASE WHEN id_user IS NOT NULL THEN 1 ELSE 0 END) AS phong_co_nguoi')
            ->selectRaw('COALESCE(SUM(songuoi), 0) AS so_cu_dan')
            ->first();

        $phongs = $query
            ->when($tinhTrang === 'trong', fn ($x) => $x->whereNull('id_user'))
            ->when($tinhTrang === 'dango', fn ($x) => $x->whereNotNull('id_user'))
            ->orderBy('ten_phong')
            ->paginate(12)->withQueryString();

        return view('quanly.phong.danh-sach', [
            'yeuCaus' => YeuCauThanhVien::choDuyet()->with(['phong.tang.toa', 'nguoiGui'])->oldest()->get(),
            'phongs' => $phongs, 'q' => $q, 'idToa' => $idToa, 'idTang' => $idTang, 'tinhTrang' => $tinhTrang, 'tk' => $tk,
            'toas' => Toa::with(['tangs' => fn ($t) => $t->orderBy('ten_tang')])->orderBy('ten_toa')->get(),
        ]);
    }

    public function create(Request $request)
    {
        return view('quanly.phong.form', [
            'phong' => new Phong(['id_tang' => $request->input('id_tang'), 'songuoi' => 0]),
            'toas' => $this->toas(),
            'cuDans' => $this->cuDans(),
        ]);
    }

    public function store(Request $request)
    {
        // Nhập trùng tên một phòng đã có trong tầng: không tạo phòng mới mà chuyển sang sửa phòng đó
        $phongCo = Phong::with('cuDan')
            ->where('id_tang', $request->input('id_tang'))
            ->where('ten_phong', trim((string) $request->input('ten_phong')))
            ->first();

        if ($phongCo && ! $phongCo->id_user) {
            return redirect()->route('quanly.phong.edit', $phongCo)->withInput()
                ->with('info', 'Phòng ' . $phongCo->ten_phong . ' đã có sẵn và đang trống. Thông tin bạn vừa nhập đã được chuyển sang đây, kiểm tra lại rồi bấm Lưu để xếp cư dân vào phòng.');
        }

        if ($phongCo) {
            return back()->withInput()->withErrors(['ten_phong' => 'Phòng ' . $phongCo->ten_phong . ' đã có và đang có cư dân ' . $phongCo->cuDan->ten
                . ' ở. Muốn đổi cư dân thì bấm Sửa ở phòng ' . $phongCo->ten_phong . ' trong danh sách phòng.']);
        }

        $data = $this->validated($request);
        $phong = DB::transaction(function () use ($data) {
            $phong = Phong::create($this->luuCuDanMoi($data));
            $this->luuThanhVien($phong, $data['thanhvien']);

            return $phong;
        });

        return redirect()->route('quanly.phong.index')->with('success', 'Đã thêm phòng ' . $phong->ten_phong . '.' . $this->thongBaoMatKhau($data));
    }

    public function edit(Phong $phong)
    {
        $phong->load('thanhViens');

        return view('quanly.phong.form', ['phong' => $phong, 'toas' => $this->toas(), 'cuDans' => $this->cuDans($phong)]);
    }

    public function update(Request $request, Phong $phong)
    {
        $data = $this->validated($request, $phong);
        DB::transaction(function () use ($phong, $data) {
            $phong->update($this->luuCuDanMoi($data));
            $this->luuThanhVien($phong, $data['thanhvien']);
        });

        return redirect()->route('quanly.phong.index')->with('success', 'Đã cập nhật phòng ' . $phong->ten_phong . '.' . $this->thongBaoMatKhau($data));
    }

    private function toas()
    {
        return Toa::with(['tangs' => fn ($t) => $t->orderBy('ten_tang')])->orderBy('ten_toa')->get();
    }

    /** Mật khẩu mặc định khi quản lý tạo nhanh tài khoản cư dân mới (cư dân tự đổi sau khi đăng nhập) */
    public const MAT_KHAU_MAC_DINH = '123456';

    /** Chỉ những cư dân chưa ở phòng nào (cộng thêm cư dân đang ở chính phòng đang sửa) */
    private function cuDans(?Phong $phong = null)
    {
        return User::where('quyen', User::CU_DAN)->where('trangthai', User::HOAT_DONG)
            ->where(fn ($q) => $q->whereDoesntHave('phong')
                ->when($phong?->id_user, fn ($w) => $w->orWhere('id_user', $phong->id_user)))
            ->orderBy('ten')->get();
    }

    private function thongBaoMatKhau(array $data): string
    {
        return ($data['id_user'] ?? null) === 'moi'
            ? ' Đã tạo tài khoản ' . $data['moi_email'] . ' với mật khẩu mặc định ' . self::MAT_KHAU_MAC_DINH . ', hãy báo cư dân đổi mật khẩu sau khi đăng nhập.'
            : '';
    }

    // Chọn "Thêm cư dân mới" thì tạo tài khoản cư dân rồi gán vào phòng
    private function luuCuDanMoi(array $data): array
    {
        if (($data['id_user'] ?? null) === 'moi') {
            $cuDan = User::create([
                'ten' => $data['moi_ten'],
                'ngaysinh' => $data['moi_ngaysinh'] ?? null,
                'gioitinh' => $data['moi_gioitinh'],
                'email' => $data['moi_email'],
                'sdt' => $data['moi_sdt'],
                'password' => self::MAT_KHAU_MAC_DINH,
                'quyen' => User::CU_DAN,
                'trangthai' => User::HOAT_DONG,
                'nguon' => 'quanly',
                'id_nguoitao' => auth()->id(),
            ]);
            $data['id_user'] = $cuDan->id_user;
        }

        // Số người ở = chủ hộ (nếu có) + những người ở cùng đã khai báo
        $data['songuoi'] = (empty($data['id_user']) ? 0 : 1) + count($data['thanhvien']);

        return collect($data)->only(['id_tang', 'ten_phong', 'id_user', 'songuoi'])->all();
    }

    /** Ghi lại danh sách người ở cùng: xóa danh sách cũ rồi thêm theo form */
    private function luuThanhVien(Phong $phong, array $dsThanhVien): void
    {
        $phong->thanhViens()->delete();

        foreach ($dsThanhVien as $tv) {
            $phong->thanhViens()->create([
                'hoten' => $tv['hoten'],
                'namsinh' => $tv['namsinh'] ?? null ?: null,
                'quanhe' => $tv['quanhe'],
                'sdt' => $tv['sdt'] ?? null ?: null,
            ]);
        }
    }

    private function validated(Request $request, ?Phong $phong = null): array
    {
        $moi = $request->input('id_user') === 'moi';

        // Bỏ những dòng người ở cùng để trống hoàn toàn (bấm "Thêm người" nhưng không nhập)
        $request->merge(['thanhvien' => collect($request->input('thanhvien', []))
            ->map(fn ($tv) => array_map(fn ($v) => is_string($v) ? trim($v) : $v, (array) $tv))
            ->filter(fn ($tv) => collect($tv)->contains(fn ($v) => $v !== null && $v !== ''))
            ->values()->all()]);

        $data = $request->validate([
            'id_tang' => 'required|exists:tang,id_tang',
            'ten_phong' => [
                'required', 'string', 'max:50',
                Rule::unique('phong', 'ten_phong')
                    ->where('id_tang', $request->input('id_tang'))
                    ->ignore($phong?->id_phong, 'id_phong'),
            ],
            'id_user' => $moi ? ['required'] : [
                'nullable',
                Rule::exists('users', 'id_user')->where('quyen', User::CU_DAN),
                Rule::unique('phong', 'id_user')->ignore($phong?->id_phong, 'id_phong'),
            ],
            'thanhvien' => ['array', 'max:20'],
            'thanhvien.*.hoten' => ['required', 'string', 'max:100'],
            'thanhvien.*.namsinh' => ['nullable', 'integer', 'min:1900', 'max:' . date('Y')],
            'thanhvien.*.quanhe' => ['required', 'string', 'max:30'],
            'thanhvien.*.sdt' => ['nullable', 'regex:/^0\d{9}$/'],
            'moi_ten' => [$moi ? 'required' : 'nullable', 'string', 'max:100'],
            'moi_ngaysinh' => ['nullable', 'date', 'before:today'],
            'moi_gioitinh' => [$moi ? 'required' : 'nullable', Rule::in(User::GIOI_TINH)],
            'moi_email' => [$moi ? 'required' : 'nullable', 'email', 'max:100', 'unique:users,email'],
            'moi_sdt' => [$moi ? 'required' : 'nullable', 'regex:/^0\d{9}$/'],
        ], [
            'moi_ten.required' => 'Vui lòng nhập họ tên cư dân mới.',
            'moi_email.required' => 'Vui lòng nhập email cư dân mới.',
            'moi_gioitinh.required' => 'Vui lòng chọn giới tính cư dân mới.',
            'moi_email.unique' => 'Email này đã có tài khoản.',
            'moi_sdt.required' => 'Vui lòng nhập số điện thoại cư dân mới.',
            'moi_sdt.regex' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0.',
            'ten_phong.unique' => 'Tầng này đã có phòng cùng tên.',
            'id_user.unique' => 'Cư dân này đang ở phòng khác.',
            'thanhvien.max' => 'Một phòng khai báo tối đa 20 người ở cùng.',
            'thanhvien.*.hoten.required' => 'Nhập họ tên người ở cùng.',
            'thanhvien.*.quanhe.required' => 'Nhập quan hệ với chủ hộ.',
            'thanhvien.*.namsinh.*' => 'Năm sinh không hợp lệ.',
            'thanhvien.*.sdt.regex' => 'Số điện thoại phải gồm 10 chữ số, bắt đầu bằng 0.',
        ]);

        if (empty($data['id_user']) && count($data['thanhvien'] ?? [])) {
            throw ValidationException::withMessages([
                'thanhvien' => 'Phòng chưa có chủ hộ nên chưa khai báo được người ở cùng. Hãy chọn cư dân đang ở trước.',
            ]);
        }

        $data['thanhvien'] = $data['thanhvien'] ?? [];

        return $data;
    }
}
