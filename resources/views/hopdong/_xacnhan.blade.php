{{-- Khối xác nhận điện tử của hai bên. $vaiTro = 'quanly' | 'cudan' --}}
@php
    $benA = ['ten' => 'Bên cho thuê (Bên A)', 'nguoi' => $hopDong->quanLy, 'luc' => $hopDong->xacnhan_ql, 'icon' => 'bi-building'];
    $benB = ['ten' => 'Bên thuê (Bên B)', 'nguoi' => $hopDong->cuDan, 'luc' => $hopDong->xacnhan_cd, 'icon' => 'bi-person'];
@endphp
<div class="card mt-4">
    <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span><i class="bi bi-patch-check me-1"></i>Xác nhận của hai bên</span>
        @if ($hopDong->daXacNhanDu())
            <span class="chip chip-paid"><i class="bi bi-check2-all me-1"></i>Hai bên đã xác nhận</span>
        @else
            <span class="chip chip-warn"><i class="bi bi-hourglass-split me-1"></i>Chờ {{ $hopDong->xacnhan_ql ? 'bên thuê' : 'bên cho thuê' }} xác nhận</span>
        @endif
    </div>
    <div class="card-body">
        <div class="row g-3">
            @foreach ([$benA, $benB] as $ben)
                <div class="col-md-6">
                    <div class="xn-o {{ $ben['luc'] ? 'da' : '' }}">
                        <div class="small text-muted mb-1"><i class="bi {{ $ben['icon'] }} me-1"></i>{{ $ben['ten'] }}</div>
                        <div class="fw-bold" style="color:var(--ocean-navy)">{{ $ben['nguoi']?->ten }}</div>
                        @if ($ben['luc'])
                            <div class="xn-dau mt-2">
                                <i class="bi bi-check-circle-fill"></i>
                                <div><div class="fw-semibold">Đã đồng ý & xác nhận điện tử</div><small>{{ $ben['luc']->format('H:i:s') }} ngày {{ $ben['luc']->format('d/m/Y') }}</small></div>
                            </div>
                        @else
                            <div class="small text-muted mt-2"><i class="bi bi-clock me-1"></i>Chưa xác nhận</div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Nút xác nhận đúng vai trò của người đang xem --}}
        @if ($vaiTro === 'cudan' && ! $hopDong->xacnhan_cd)
            <form method="POST" action="{{ route('cudan.hopdong.xacnhan', $hopDong) }}" class="xn-form mt-3 no-print">
                @csrf @method('PATCH')
                <div class="form-check mb-2">
                    <input class="form-check-input @error('dongy') is-invalid @enderror" type="checkbox" name="dongy" value="1" id="dongy">
                    <label class="form-check-label" for="dongy">Tôi đã đọc kỹ, hiểu rõ và <strong>đồng ý với toàn bộ nội dung</strong> hợp đồng thuê căn hộ này.</label>
                    @error('dongy')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                </div>
                <button class="btn btn-cta"><i class="bi bi-pen me-1"></i>Tôi đồng ý và xác nhận hợp đồng</button>
                <div class="small text-muted mt-2">Thời điểm xác nhận được lưu lại làm minh chứng điện tử và in trên bản PDF của hợp đồng.</div>
            </form>
        @elseif ($vaiTro === 'quanly' && ! $hopDong->xacnhan_ql)
            <form method="POST" action="{{ route('quanly.hopdong.xacnhan', $hopDong) }}" class="mt-3 no-print"
                  onsubmit="return confirm('Xác nhận hợp đồng #{{ $hopDong->id_hopdong }} với vai trò bên cho thuê?')">
                @csrf @method('PATCH')
                <button class="btn btn-cta"><i class="bi bi-pen me-1"></i>Xác nhận (bên cho thuê)</button>
            </form>
        @endif

        <div class="small text-muted mt-3"><i class="bi bi-shield-lock me-1"></i>Mã đối chiếu: <code>{{ $hopDong->maXacThuc() }}</code> — mã sẽ thay đổi nếu nội dung hoặc thời điểm xác nhận bị sửa.</div>
    </div>
</div>
