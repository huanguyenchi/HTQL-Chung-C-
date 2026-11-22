@extends('layouts.quanly')
@section('title', $thongBao->tieude)

@section('content')
    @php $l = $thongBao->loaiInfo(); $soDaDoc = $nguoiNhan->filter(fn ($u) => $daDoc->has($u->id_user))->count(); @endphp
    <div class="page-head">
        <div>
            <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('quanly.thongbao.index') }}">Quản lý thông báo</a></li><li class="breadcrumb-item active">Chi tiết</li></ol></nav>
            <h1>{{ $thongBao->tieude }}</h1>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('quanly.thongbao.edit', $thongBao) }}" class="btn btn-light-ocean"><i class="bi bi-pencil me-1"></i>Sửa</a>
            <form method="POST" action="{{ route('quanly.thongbao.destroy', $thongBao) }}" onsubmit="return confirm('Xóa thông báo này?')">@csrf @method('DELETE')
                <button class="btn btn-light-ocean text-danger"><i class="bi bi-trash me-1"></i>Xóa</button>
            </form>
        </div>
    </div>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span class="chip {{ $l['chip'] }}"><i class="bi {{ $l['icon'] }} me-1"></i>{{ $l['ten'] }}</span>
                    <small class="text-muted">{{ $thongBao->quanLy?->ten }} · {{ $thongBao->created_at?->format('H:i d/m/Y') }}</small>
                </div>
                <div class="card-body">
                    <div style="white-space:pre-line">{{ $thongBao->noidung }}</div>
                    <hr>
                    <div class="small text-muted"><i class="bi bi-send me-1"></i>Gửi đến: <strong class="text-dark">{{ $thongBao->phamVi() }}</strong>
                        @if ($thongBao->ghim) · <i class="bi bi-pin-angle-fill" style="color:var(--ocean-gold)"></i> Đang ghim @endif</div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between">
                    <span>Cư dân đã đọc</span>
                    <span class="fw-bold">{{ $soDaDoc }} / {{ $nguoiNhan->count() }}</span>
                </div>
                <div class="card-body p-0" style="max-height:420px;overflow-y:auto">
                    @forelse ($nguoiNhan as $u)
                        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                            <div>
                                <div class="fw-semibold">{{ $u->ten }}</div>
                                <small class="text-muted">{{ $u->phong ? 'Phòng ' . $u->phong->ten_phong : '' }}</small>
                            </div>
                            @if ($daDoc->has($u->id_user))
                                <span class="chip chip-paid" title="{{ \Illuminate\Support\Carbon::parse($daDoc[$u->id_user]->pivot->thoigian)->format('H:i d/m/Y') }}"><i class="bi bi-check2-all me-1"></i>Đã đọc</span>
                            @else
                                <span class="chip chip-muted">Chưa đọc</span>
                            @endif
                        </div>
                    @empty
                        <div class="empty"><i class="bi bi-people"></i>Chưa có cư dân nào thuộc phạm vi này.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
