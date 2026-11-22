@extends('layouts.cudan')
@section('title', 'Thông báo')
@section('hero-title', 'Thông báo')
@section('hero-sub', 'Tin tức, lịch bảo trì và nhắc nhở từ ban quản lý tòa nhà.')

@section('content')
    <div class="d-flex justify-content-end mb-2">
        <form method="POST" action="{{ route('cudan.thongbao.doctatca') }}">@csrf
            <button class="btn btn-sm btn-light-ocean"><i class="bi bi-check2-all me-1"></i>Đánh dấu tất cả đã đọc</button>
        </form>
    </div>
    <div class="card">
        <form class="filter-bar" method="GET">
            <select name="loc" class="form-select" onchange="this.form.submit()" aria-label="Lọc thông báo">
                <option value="">Tất cả thông báo</option>
                <option value="chuadoc" @selected($loc === 'chuadoc')>Chưa đọc</option>
                @foreach (\App\Models\ThongBao::LOAI as $ma => $l)
                    <option value="{{ $ma }}" @selected($loc === $ma)>{{ $l['ten'] }}</option>
                @endforeach
            </select>
            @if ($loc)<a href="{{ route('cudan.thongbao.index') }}" class="btn btn-light-ocean">Bỏ lọc</a>@endif
        </form>
        <div class="list-group list-group-flush">
            @forelse ($thongBaos as $tb)
                @php $l = $tb->loaiInfo(); $moi = ! $tb->da_doc; @endphp
                <a href="{{ route('cudan.thongbao.show', $tb) }}" class="list-group-item list-group-item-action tb-item {{ $moi ? 'tb-moi' : '' }}">
                    <div class="d-flex gap-3">
                        <span class="tb-icon {{ $l['chip'] }}"><i class="bi {{ $l['icon'] }}"></i></span>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex justify-content-between gap-2">
                                <div class="tb-tieude">
                                    @if ($tb->ghim)<i class="bi bi-pin-angle-fill me-1" style="color:var(--ocean-gold)" title="Ghim"></i>@endif{{ $tb->tieude }}
                                    @if ($moi)<span class="badge rounded-pill ms-1" style="background:#ef4444;font-size:.65rem">Mới</span>@endif
                                </div>
                                <small class="text-muted text-nowrap">{{ $tb->created_at?->diffForHumans() }}</small>
                            </div>
                            <div class="small text-muted text-truncate">{{ $tb->noidung }}</div>
                        </div>
                    </div>
                </a>
            @empty
                <div class="empty"><i class="bi bi-bell-slash"></i>Không có thông báo nào.</div>
            @endforelse
        </div>
        @if ($thongBaos->hasPages())<div class="card-body border-top">{{ $thongBaos->links() }}</div>@endif
    </div>
@endsection
