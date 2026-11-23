{{-- Một dòng "người ở cùng" trong form phòng; $i là chỉ số dòng, $tv là dữ liệu (mảng) --}}
<div class="tv-dong border rounded-3 p-2 mb-2" style="background:#f7fcfe">
    <div class="row g-2 align-items-start">
        <div class="col-md-4">
            <input name="thanhvien[{{ $i }}][hoten]" value="{{ $tv['hoten'] ?? '' }}" placeholder="Họ tên"
                   class="form-control form-control-sm @error("thanhvien.$i.hoten") is-invalid @enderror" aria-label="Họ tên">
            @error("thanhvien.$i.hoten")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-6 col-md-2">
            <input type="number" name="thanhvien[{{ $i }}][namsinh]" value="{{ $tv['namsinh'] ?? '' }}" placeholder="Năm sinh" min="1900" max="{{ date('Y') }}"
                   class="form-control form-control-sm @error("thanhvien.$i.namsinh") is-invalid @enderror" aria-label="Năm sinh">
            @error("thanhvien.$i.namsinh")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-6 col-md-3">
            <input name="thanhvien[{{ $i }}][quanhe]" value="{{ $tv['quanhe'] ?? '' }}" placeholder="Quan hệ với chủ hộ" list="ds-quanhe"
                   class="form-control form-control-sm @error("thanhvien.$i.quanhe") is-invalid @enderror" aria-label="Quan hệ với chủ hộ">
            @error("thanhvien.$i.quanhe")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-9 col-md-2">
            <input name="thanhvien[{{ $i }}][sdt]" value="{{ $tv['sdt'] ?? '' }}" placeholder="SĐT (nếu có)"
                   class="form-control form-control-sm @error("thanhvien.$i.sdt") is-invalid @enderror" aria-label="Số điện thoại">
            @error("thanhvien.$i.sdt")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
        </div>
        <div class="col-3 col-md-1 text-end">
            <button type="button" class="btn btn-sm btn-outline-danger xoa-tv" title="Xóa người này" aria-label="Xóa người này"><i class="bi bi-x-lg"></i></button>
        </div>
    </div>
</div>
