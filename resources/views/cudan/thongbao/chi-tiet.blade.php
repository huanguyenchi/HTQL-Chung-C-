@extends('layouts.cudan')
@section('title', $thongBao->tieude)
@section('hero-title', 'Thông báo')
@section('hero-sub', 'Từ ban quản lý Ocean Residence')

@section('content')
    @php $l = $thongBao->loaiInfo(); @endphp
    <div class="card" style="max-width:820px">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="chip {{ $l['chip'] }}"><i class="bi {{ $l['icon'] }} me-1"></i>{{ $l['ten'] }}</span>
            <small class="text-muted">{{ $thongBao->created_at?->format('H:i d/m/Y') }}</small>
        </div>
        <div class="card-body">
            <h2 class="h4 mb-3" style="color:var(--ocean-navy)">{{ $thongBao->tieude }}</h2>
            <div style="white-space:pre-line;line-height:1.7">{{ $thongBao->noidung }}</div>
            <hr>
            <small class="text-muted"><i class="bi bi-person-badge me-1"></i>{{ $thongBao->quanLy?->ten ?? 'Ban quản lý' }}{{ $thongBao->quanLy?->sdt ? ' · ' . $thongBao->quanLy->sdt : '' }}</small>
        </div>
    </div>
    <a href="{{ route('cudan.thongbao.index') }}" class="btn btn-light-ocean mt-3"><i class="bi bi-arrow-left me-1"></i>Tất cả thông báo</a>
@endsection
