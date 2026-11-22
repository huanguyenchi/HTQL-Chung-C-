@extends('layouts.cudan')
@section('title', 'Hợp đồng #' . $hopDong->id_hopdong)
@section('hero-title', 'Hợp đồng #' . $hopDong->id_hopdong)
@section('hero-sub', $hopDong->phong->ten_day_du)

@section('content')
    @include('hopdong._chitiet')
    @include('hopdong._xacnhan', ['vaiTro' => 'cudan'])
    <div class="d-flex gap-2 mt-3 no-print">
        <a href="{{ route('cudan.hopdong.index') }}" class="btn btn-light-ocean"><i class="bi bi-arrow-left me-1"></i>Danh sách hợp đồng</a>
        <a href="{{ route('cudan.hopdong.in', $hopDong) }}" target="_blank" class="btn btn-light-ocean"><i class="bi bi-printer me-1"></i>In hợp đồng / Lưu PDF</a>
    </div>
@endsection
