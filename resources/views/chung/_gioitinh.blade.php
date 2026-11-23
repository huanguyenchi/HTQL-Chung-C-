{{-- Chọn giới tính. Tham số: $ten (tên trường, mặc định "gioitinh"), $giaTri (giá trị hiện tại) --}}
@php($ten = $ten ?? 'gioitinh')
<label class="form-label d-block">Giới tính</label>
<div class="btn-group gioi-tinh @error($ten) is-invalid @enderror" role="group" aria-label="Giới tính">
    @foreach (\App\Models\User::GIOI_TINH as $i => $gt)
        <input type="radio" class="btn-check" name="{{ $ten }}" id="{{ $ten }}_{{ $i }}" value="{{ $gt }}" autocomplete="off" @checked(old($ten, $giaTri ?? null) === $gt)>
        <label class="btn btn-outline-primary" for="{{ $ten }}_{{ $i }}">{{ $gt }}</label>
    @endforeach
</div>
@error($ten)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
