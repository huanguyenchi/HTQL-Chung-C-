<?php

namespace App\Http\Controllers\CuDan;

use App\Http\Controllers\Controller;
use App\Models\YeuCauThanhVien;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ThongTinController extends Controller
{
    public function edit()
    {
        $user = auth()->user();

        return view('cudan.thong-tin', [
            'user' => $user,
            'phong' => $user->phong()->with(['tang.toa', 'thanhViens'])->first(),
            'yeuCaus' => YeuCauThanhVien::where('id_user', $user->id_user)->latest()->limit(10)->get(),
        ]);
    }

    public function update(Request $request)
    {
        // Chỉ nhận các trường được phép sửa; email, quyền, trạng thái không đổi được ở đây
        $data = $request->validate([
            'ten' => 'required|string|max:100',
            'ngaysinh' => 'nullable|date|before:today',
            'gioitinh' => ['required', Rule::in(User::GIOI_TINH)],
            'sdt' => ['required', 'regex:/^0\d{9}$/'],
            'stk' => 'nullable|string|max:30',
        ], [
            'sdt.regex' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0.',
            'gioitinh.required' => 'Vui lòng chọn giới tính.',
        ]);

        $request->user()->update($data);

        return back()->with('success', 'Đã cập nhật thông tin cá nhân.');
    }
}
