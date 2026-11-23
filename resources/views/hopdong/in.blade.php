{{-- Bản hợp đồng khổ A4: bấm "Lưu PDF / In" rồi chọn "Lưu dưới dạng PDF" để xuất file PDF --}}
@php
    $p = $hopDong->phong;
    $a = $hopDong->quanLy;
    $b = $hopDong->cuDan;
    $ngayLap = $hopDong->created_at ?? now();
    $soThang = (int) round($hopDong->ngaybatdau->diffInMonths($hopDong->ngayketthuc->copy()->addDay()));
    $nh = config('thanhtoan');
@endphp
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Hop-dong-{{ $hopDong->id_hopdong }}-{{ \Illuminate\Support\Str::slug($b->ten) }}</title>
    <style>
        @page { size: A4; margin: 16mm 18mm 18mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9eef3; font-family: "Times New Roman", Times, serif; font-size: 13.5pt; line-height: 1.5; color: #111; }
        .thanh-cong-cu { position: sticky; top: 0; z-index: 2; display: flex; gap: .5rem; justify-content: center; align-items: center; flex-wrap: wrap;
            padding: .7rem; background: #03045E; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; font-size: 14px; color: #CAF0F8; }
        .thanh-cong-cu button, .thanh-cong-cu a { border: 0; border-radius: 9px; padding: .5rem 1rem; font-weight: 600; font-size: 14px; cursor: pointer; text-decoration: none; }
        .nut-in { background: #FBB02D; color: #03045E; }
        .nut-ve { background: rgba(255, 255, 255, .12); color: #fff; }
        .trang { width: 210mm; min-height: 297mm; margin: 18px auto; padding: 16mm 18mm 18mm; background: #fff; box-shadow: 0 6px 30px rgba(3, 4, 94, .15); }
        .quoc-hieu { text-align: center; font-weight: bold; margin: 0; }
        .tieu-ngu { text-align: center; font-weight: bold; margin: 0; }
        .gach { width: 170px; border-top: 1px solid #111; margin: 4px auto 18px; }
        h1 { text-align: center; font-size: 17pt; margin: 6px 0 0; letter-spacing: .5px; }
        .so-hd { text-align: center; font-style: italic; margin: 2px 0 14px; }
        .can-cu { font-style: italic; margin: 0 0 4px; }
        h2 { font-size: 13.5pt; margin: 14px 0 4px; }
        p { margin: 3px 0; text-align: justify; }
        table.ben { width: 100%; border-collapse: collapse; margin: 2px 0 4px; }
        table.ben td { padding: 1px 0; vertical-align: top; }
        table.ben td:first-child { width: 33%; }
        .ky { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-top: 22px; text-align: center; page-break-inside: avoid; }
        .ky .chuc { font-weight: bold; }
        .ky .huong-dan { font-style: italic; font-size: 11.5pt; }
        .dau { margin: 12px auto 8px; width: 92%; min-height: 92px; border: 2px solid #0f7a46; color: #0f7a46; border-radius: 8px; padding: 6px 8px;
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif; font-size: 10pt; line-height: 1.35; transform: rotate(-2deg); }
        .dau b { display: block; font-size: 11pt; letter-spacing: .5px; }
        .dau.cho { border: 1.5px dashed #9aa7b5; color: #7a8796; transform: none; display: flex; align-items: center; justify-content: center; }
        .ten-ky { font-weight: bold; }
        .chan { margin-top: 26px; padding-top: 8px; border-top: 1px solid #ccd; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; font-size: 9pt; color: #555; display: flex; justify-content: space-between; gap: 12px; }
        @media print {
            body { background: #fff; }
            .thanh-cong-cu { display: none; }
            .trang { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
<div class="thanh-cong-cu">
    <span>Hợp đồng #{{ $hopDong->id_hopdong }} · chọn máy in <b>"Lưu dưới dạng PDF"</b> để tải file PDF</span>
    <button type="button" class="nut-in" onclick="window.print()">⤓ Lưu PDF / In</button>
    <a class="nut-ve" href="{{ $quayLai }}">← Quay lại</a>
</div>

<div class="trang">
    <p class="quoc-hieu">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</p>
    <p class="tieu-ngu">Độc lập – Tự do – Hạnh phúc</p>
    <div class="gach"></div>

    <h1>HỢP ĐỒNG THUÊ CĂN HỘ</h1>
    <p class="so-hd">Số: {{ $hopDong->soHieu() }}</p>

    <p class="can-cu">– Căn cứ Bộ luật Dân sự năm 2015;</p>
    <p class="can-cu">– Căn cứ nội quy và nhu cầu, khả năng của các bên.</p>
    <p>Hôm nay, ngày {{ $ngayLap->format('d') }} tháng {{ $ngayLap->format('m') }} năm {{ $ngayLap->format('Y') }}, tại Ban quản lý chung cư Ocean Residence, chúng tôi gồm:</p>

    <h2>BÊN CHO THUÊ (BÊN A): BAN QUẢN LÝ CHUNG CƯ OCEAN RESIDENCE</h2>
    <table class="ben">
        <tr><td>Người đại diện:</td><td><b>{{ $a?->ten }}</b> – Chức vụ: Quản lý tòa nhà</td></tr>
        <tr><td>Điện thoại:</td><td>{{ $a?->sdt }}</td></tr>
        <tr><td>Email:</td><td>{{ $a?->email }}</td></tr>
        <tr><td>Tài khoản nhận tiền:</td><td>{{ $nh['account_no'] }} – {{ $nh['bank_name'] }} – {{ $nh['account_name'] }}</td></tr>
    </table>

    <h2>BÊN THUÊ (BÊN B):</h2>
    <table class="ben">
        <tr><td>Họ và tên:</td><td><b>{{ $b->ten }}</b></td></tr>
        <tr><td>Ngày sinh:</td><td>{{ $b->ngaysinh?->format('d/m/Y') ?? '……………………' }}</td></tr>
        <tr><td>Giới tính:</td><td>{{ $b->gioitinh ?? '……………………' }}</td></tr>
        <tr><td>Điện thoại:</td><td>{{ $b->sdt }}</td></tr>
        <tr><td>Email:</td><td>{{ $b->email }}</td></tr>
    </table>

    <p>Hai bên thống nhất ký kết hợp đồng thuê căn hộ với các điều khoản sau:</p>

    <h2>Điều 1. Đối tượng của hợp đồng</h2>
    <p>Bên A đồng ý cho Bên B thuê căn hộ <b>phòng {{ $p->ten_phong }}</b>, {{ $p->tang?->ten_tang }}, <b>Tòa {{ $p->tang?->toa?->ten_toa }}</b>, chung cư Ocean Residence để ở{{ $p->songuoi ? ', số người ở đăng ký: ' . $p->songuoi . ' người' : '' }}.</p>

    <h2>Điều 2. Giá thuê và phương thức thanh toán</h2>
    <p>1. Giá thuê căn hộ: <b>{{ number_format($hopDong->gia, 0, ',', '.') }} đồng/tháng</b> (bằng chữ: <i>{{ \App\Models\HopDong::tienBangChu($hopDong->gia) }}</i>).</p>
    <p>2. Tiền điện, nước được tính theo chỉ số đồng hồ thực tế hằng tháng và đơn giá do Bên A thông báo; các khoản thu thêm (nếu có) ghi rõ trên hóa đơn.</p>
    <p>3. Bên B thanh toán theo hóa đơn hằng tháng bằng chuyển khoản hoặc quét mã QR trên hệ thống quản lý chung cư; Bên A xác nhận sau khi nhận được tiền.</p>

    <h2>Điều 3. Thời hạn thuê</h2>
    <p>Thời hạn thuê là <b>{{ $soThang }} tháng</b>, từ ngày <b>{{ $hopDong->ngaybatdau->format('d/m/Y') }}</b> đến ngày <b>{{ $hopDong->ngayketthuc->format('d/m/Y') }}</b>. Khi hết hạn, hai bên có thể thỏa thuận gia hạn bằng hợp đồng mới.</p>

    <h2>Điều 4. Thỏa thuận riêng</h2>
    <p style="white-space:pre-line">{{ $hopDong->noidung ?: 'Không có.' }}</p>

    <h2>Điều 5. Quyền và nghĩa vụ của các bên</h2>
    <p>1. Bên A bàn giao căn hộ đúng hiện trạng, bảo đảm điện, nước và các dịch vụ chung; thông báo cho Bên B trước khi bảo trì, sửa chữa.</p>
    <p>2. Bên B sử dụng căn hộ đúng mục đích, chấp hành nội quy chung cư, giữ gìn tài sản và thanh toán đầy đủ, đúng hạn.</p>
    <p>3. Bên nào muốn chấm dứt hợp đồng trước thời hạn phải báo cho bên kia ít nhất 30 ngày.</p>

    <h2>Điều 6. Hiệu lực</h2>
    <p>Hợp đồng có hiệu lực khi cả hai bên đã xác nhận (xác nhận điện tử trên hệ thống hoặc ký trực tiếp). Hợp đồng được lập thành 02 bản có giá trị như nhau, mỗi bên giữ 01 bản.</p>

    <div class="ky">
        @foreach ([['BÊN CHO THUÊ (BÊN A)', $a?->ten, $hopDong->xacnhan_ql], ['BÊN THUÊ (BÊN B)', $b->ten, $hopDong->xacnhan_cd]] as [$chuc, $ten, $luc])
            <div>
                <div class="chuc">{{ $chuc }}</div>
                <div class="huong-dan">(Ký, ghi rõ họ tên)</div>
                @if ($luc)
                    <div class="dau">
                        <b>✔ ĐÃ XÁC NHẬN ĐIỆN TỬ</b>
                        {{ $ten }}<br>
                        lúc {{ $luc->format('H:i:s') }} ngày {{ $luc->format('d/m/Y') }}<br>
                        Mã: {{ $hopDong->maXacThuc() }}
                    </div>
                @else
                    <div class="dau cho">Chưa xác nhận</div>
                @endif
                <div class="ten-ky">{{ $ten }}</div>
            </div>
        @endforeach
    </div>

    <div class="chan">
        <span>Ocean Residence · Hợp đồng số {{ $hopDong->soHieu() }}</span>
        <span>Mã đối chiếu: {{ $hopDong->maXacThuc() }} · In lúc {{ now()->format('H:i d/m/Y') }}</span>
    </div>
</div>
</body>
</html>
