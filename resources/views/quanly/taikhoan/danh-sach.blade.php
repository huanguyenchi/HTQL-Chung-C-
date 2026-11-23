@extends('layouts.quanly')
@section('title', 'Quản lý tài khoản')

@section('content')
    <div class="page-head">
        <div><h1>Quản lý tài khoản</h1><p>Tài khoản quản lý và cư dân; duyệt cư dân tự đăng ký, khóa tài khoản để chặn đăng nhập.</p></div>
        @if ($soChoDuyet > 0)
            <form method="POST" action="{{ route('quanly.taikhoan.duyettatca') }}" onsubmit="return confirm('Duyệt tất cả {{ $soChoDuyet }} tài khoản đang chờ?')">
                @csrf
                <button class="btn btn-cta"><i class="bi bi-person-check me-1"></i>Duyệt tất cả ({{ $soChoDuyet }})</button>
            </form>
        @endif
    </div>

    {{-- Tab trạng thái tài khoản --}}
    <ul class="nav nav-pills tk-tabs mb-3">
        @foreach (['' => ['Tất cả', $demTrangThai['tat_ca'], 'bi-people'], '2' => ['Chờ duyệt', $demTrangThai[2] ?? 0, 'bi-hourglass-split'], '1' => ['Hoạt động', $demTrangThai[1] ?? 0, 'bi-check-circle'], '0' => ['Bị khóa', $demTrangThai[0] ?? 0, 'bi-lock']] as $ma => [$ten, $so, $icon])
            <li class="nav-item">
                <a class="nav-link {{ (string) $trangThai === (string) $ma ? 'active' : '' }} {{ $ma === '2' && $so > 0 ? 'co-cho' : '' }}"
                   href="{{ route('quanly.taikhoan.index', array_filter(['trangthai' => $ma, 'q' => $q], fn ($v) => $v !== null && $v !== '')) }}">
                    <i class="bi {{ $icon }} me-1"></i>{{ $ten }} <span class="badge rounded-pill ms-1">{{ $so }}</span>
                </a>
            </li>
        @endforeach
    </ul>
    <div class="card">
        <form class="filter-bar" method="GET">
            {{-- Giữ tab trạng thái đang chọn khi tìm kiếm --}}
            @if ($trangThai !== null && $trangThai !== '')<input type="hidden" name="trangthai" value="{{ $trangThai }}">@endif
            <input type="search" name="q" value="{{ $q }}" class="form-control" placeholder="Tên, email hoặc số điện thoại...">
            <button class="btn btn-primary"><i class="bi bi-search me-1"></i>Tìm</button>
            @if ($q)<a href="{{ route('quanly.taikhoan.index', array_filter(['trangthai' => $trangThai], fn ($v) => $v !== null && $v !== '')) }}" class="btn btn-light-ocean">Xóa tìm kiếm</a>@endif
        </form>
        <div class="table-wrap">
            <table class="table table-ocean table-hover">
                <thead><tr><th>Họ tên</th><th>Email</th><th>Điện thoại</th><th>Quyền</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr></thead>
                <tbody>
                @forelse ($users as $u)
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar">{{ mb_substr($u->ten, 0, 1) }}</span>
                                <div>
                                    <span class="fw-semibold">{{ $u->ten }}</span>
                                    @if ($u->gioitinh)<span class="small text-muted ms-1">· {{ $u->gioitinh }}</span>@endif
                                    @if ($u->choDuyet())
                                        <div class="small text-muted">Đăng ký {{ $u->created_at?->format('H:i d/m/Y') }}</div>
                                    @endif
                                </div>
                            </div>
                            @if ($u->choDuyet() && $u->ghichu_dangky)
                                <div class="small mt-2 p-2 rounded-3" style="background:var(--ocean-mist);max-width:340px"><i class="bi bi-chat-left-text me-1"></i>{{ $u->ghichu_dangky }}</div>
                            @endif
                        </td>
                        <td>{{ $u->email }}</td>
                        <td>{{ $u->sdt }}</td>
                        <td><span class="chip {{ $u->isQuanLy() ? 'chip-warn' : 'chip-active' }}">{{ $u->tenQuyen() }}</span></td>
                        <td>
                            @if ($u->choDuyet())
                                <span class="chip chip-warn">Chờ duyệt</span>
                            @elseif ($u->trangthai == 1)
                                <span class="chip chip-paid">Hoạt động</span>
                            @else
                                <span class="chip chip-locked">Bị khóa</span>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('quanly.taikhoan.edit', $u) }}" class="btn btn-sm btn-light-ocean"><i class="bi bi-pencil"></i></a>
                            @if ($u->choDuyet())
                                <form method="POST" action="{{ route('quanly.taikhoan.duyet', $u) }}" class="d-inline">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="ketqua" value="duyet">
                                    <button class="btn btn-sm btn-cta"><i class="bi bi-check2 me-1"></i>Duyệt</button>
                                </form>
                                <form method="POST" action="{{ route('quanly.taikhoan.duyet', $u) }}" class="d-inline"
                                      onsubmit="return confirm('Từ chối đăng ký của {{ $u->email }}?')">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="ketqua" value="tuchoi">
                                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-lg me-1"></i>Từ chối</button>
                                </form>
                            @elseif ($u->id_user != auth()->id())
                                <form method="POST" action="{{ route('quanly.taikhoan.khoa', $u) }}" class="d-inline"
                                      onsubmit="return confirm('{{ $u->trangthai == 1 ? 'Khóa' : 'Mở khóa' }} tài khoản {{ $u->email }}?')">
                                    @csrf @method('PATCH')
                                    <button class="btn btn-sm {{ $u->trangthai == 1 ? 'btn-outline-danger' : 'btn-outline-success' }}">
                                        <i class="bi {{ $u->trangthai == 1 ? 'bi-lock' : 'bi-unlock' }} me-1"></i>{{ $u->trangthai == 1 ? 'Khóa' : 'Mở khóa' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="empty"><i class="bi bi-people"></i>Không tìm thấy tài khoản nào.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if ($users->hasPages())<div class="card-body border-top">{{ $users->links() }}</div>@endif
    </div>
@endsection
