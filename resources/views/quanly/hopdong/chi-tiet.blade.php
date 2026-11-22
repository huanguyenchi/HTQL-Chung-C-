@extends('layouts.quanly')
@section('title', 'Hợp đồng #' . $hopDong->id_hopdong)

@section('content')
    <div class="page-head">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('quanly.hopdong.index') }}">Quản lý hợp đồng</a></li><li class="breadcrumb-item active">#{{ $hopDong->id_hopdong }}</li></ol></nav>
            <h1>Chi tiết hợp đồng</h1>
        </div>
        <div class="no-print">
            <a href="{{ route('quanly.hopdong.in', $hopDong) }}" target="_blank" class="btn btn-cta"><i class="bi bi-file-earmark-pdf me-1"></i>Xuất PDF / In</a>
        </div>
    </div>
    @include('hopdong._chitiet')
    @include('hopdong._xacnhan', ['vaiTro' => 'quanly'])
@endsection
