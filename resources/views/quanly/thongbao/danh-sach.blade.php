@extends('layouts.quanly')
@section('title', 'Quản lý thông báo')

@section('content')
    <div class="page-head">
        <div><h1>Quản lý thông báo</h1><p>Gửi thông báo cho toàn bộ cư dân, theo tòa hoặc riêng từng người.</p></div>
        <a href="{{ route('quanly.thongbao.create') }}" class="btn btn-cta"><i class="bi bi-plus-lg me-1"></i>Đăng thông báo</a>
    </div>
    <div class="card">
        <form class="filter-bar" method="GET">
            <select name="loai" class="form-select" onchange="this.form.submit()">
                <option value="">Mọi loại</option>
                @foreach (\App\Models\ThongBao::LOAI as $ma => $l)
                    <option value="{{ $ma }}" @selected($loai === $ma)>{{ $l['ten'] }}</option>
                @endforeach
            </select>
            <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Tiêu đề hoặc nội dung...">
            <button class="btn btn-primary"><i class="bi bi-search me-1"></i>Tìm</button>
            @if ($q || $loai)<a href="{{ route('quanly.thongbao.index') }}" class="btn btn-light-ocean">Bỏ lọc</a>@endif
        </form>
        <div class="table-wrap">
            <table class="table table-ocean table-hover">
                <thead><tr><th>Thông báo</th><th>Loại</th><th>Gửi đến</th><th class="text-center">Đã đọc</th><th>Ngày đăng</th><th class="text-end">Thao tác</th></tr></thead>
                <tbody>
                @forelse ($thongBaos as $tb)
                    @php $l = $tb->loaiInfo(); $tong = $tb->idNguoiNhan()->count(); @endphp
                    <tr>
                        <td style="max-width:380px">
                            <a href="{{ route('quanly.thongbao.show', $tb) }}" class="fw-semibold text-reset">
                                @if ($tb->ghim)<i class="bi bi-pin-angle-fill me-1" style="color:var(--ocean-gold)" title="Đã ghim"></i>@endif{{ $tb->tieude }}
                            </a>
                            <div class="small text-muted text-truncate">{{ $tb->noidung }}</div>
                        </td>
                        <td><span class="chip {{ $l['chip'] }}"><i class="bi {{ $l['icon'] }} me-1"></i>{{ $l['ten'] }}</span></td>
                        <td class="small">{{ $tb->phamVi() }}</td>
                        <td class="text-center small"><span class="fw-semibold">{{ $tb->nguoi_da_doc_count }}</span> / {{ $tong }}</td>
                        <td class="small text-nowrap">{{ $tb->created_at?->format('H:i d/m/Y') }}</td>
                        <td class="text-end text-nowrap">
                            <form method="POST" action="{{ route('quanly.thongbao.ghim', $tb) }}" class="d-inline">@csrf @method('PATCH')
                                <button class="btn btn-sm btn-light-ocean" title="{{ $tb->ghim ? 'Bỏ ghim' : 'Ghim lên đầu' }}"><i class="bi {{ $tb->ghim ? 'bi-pin-angle-fill' : 'bi-pin-angle' }}"></i></button>
                            </form>
                            <a href="{{ route('quanly.thongbao.edit', $tb) }}" class="btn btn-sm btn-light-ocean" title="Sửa"><i class="bi bi-pencil"></i></a>
                            <form method="POST" action="{{ route('quanly.thongbao.destroy', $tb) }}" class="d-inline" onsubmit="return confirm('Xóa thông báo này? Cư dân sẽ không còn thấy nó nữa.')">@csrf @method('DELETE')
                                <button class="btn btn-sm btn-light-ocean text-danger" title="Xóa"><i class="bi bi-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty"><i class="bi bi-megaphone"></i>Chưa có thông báo nào.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($thongBaos->hasPages())<div class="card-body border-top">{{ $thongBaos->links() }}</div>@endif
    </div>
@endsection
