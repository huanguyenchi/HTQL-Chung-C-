<?php

namespace App\Services;

use App\Models\HoaDon;
use App\Models\HopDong;
use App\Models\ThongBao;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Trợ lý ảo cho cư dân.
 *
 * - Mặc định: hiểu câu hỏi tiếng Việt (có dấu / không dấu) bằng từ khóa,
 *   trả lời bằng dữ liệu thật của cư dân đang đăng nhập.
 * - Nếu có CHATBOT_API_KEY trong .env: gửi câu hỏi + dữ liệu của cư dân cho AI (Gemini hoặc Claude)
 *   để trả lời tự nhiên hơn. Lỗi mạng / hết hạn key -> tự quay về cách trả lời mặc định.
 *
 * Mọi dữ liệu đều lấy theo id của người đang đăng nhập, nên cư dân không thể hỏi ra dữ liệu của người khác.
 */
class TroLyAo
{
    private User $user;
    private Collection $hopDongs;
    private Collection $hoaDons;
    private Collection $thongBaos;

    /** Khóa cache: AI vừa lỗi -> tạm không gọi AI để cư dân không phải chờ */
    private const KHOA_AI_NGHI = 'chatbot.ai_tam_nghi';

    public function __construct(User $user)
    {
        $this->user = $user;

        $this->hopDongs = HopDong::with(['phong.tang.toa', 'quanLy'])
            ->where('id_user', $user->id_user)
            ->orderByDesc('ngaybatdau')
            ->get();

        $this->hoaDons = HoaDon::with(['phong.tang.toa', 'dien', 'nuoc'])
            ->cuaCuDan((int) $user->id_user)
            ->orderByDesc('thoigian')
            ->get();

        $this->thongBaos = ThongBao::query()->select('thongbao.*')
            ->cuaCuDan((int) $user->id_user)->kemDaDoc((int) $user->id_user)
            ->orderByDesc('ghim')->orderByDesc('created_at')
            ->limit(10)->get();
    }

    /**
     * @param  array  $lichSu  các lượt hội thoại trước [['role' => 'user'|'assistant', 'content' => '...'], ...]
     * @return array{text: string, links: array, goiY: array, nguon: string}
     */
    public function traLoi(string $cauHoi, array $lichSu = []): array
    {
        $traLoiLuat = $this->traLoiTheoLuat($cauHoi);
        $hieuDuoc = $this->doanYDinh($this->chuanHoa($cauHoi)) !== null;

        // Câu hỏi thuộc chủ đề có sẵn (hóa đơn, điện nước, hợp đồng...) -> trả lời ngay bằng dữ liệu, không chờ AI.
        // Chỉ hỏi AI với câu ngoài chủ đề, và bỏ qua AI vài phút sau khi AI vừa lỗi / quá tải.
        if (! $hieuDuoc && config('services.chatbot.api_key') && ! Cache::has(self::KHOA_AI_NGHI)) {
            $textAi = $this->hoiAi($cauHoi, $lichSu);
            if ($textAi === null) {
                Cache::put(self::KHOA_AI_NGHI, true, now()->addMinutes(3));
            }
            if ($textAi !== null) {
                // Giữ nút bấm + gợi ý của phần luật để cư dân bấm nhanh
                return ['text' => $textAi, 'nguon' => 'ai'] + $traLoiLuat;
            }

            // AI tạm lỗi mà câu hỏi nằm ngoài các chủ đề có sẵn -> báo rõ thay vì "chưa hiểu"
            if (! $hieuDuoc) {
                return ['text' => "Trợ lý AI đang bận hoặc mất kết nối, bạn thử hỏi lại sau ít phút nhé 🙏\nTrong lúc chờ, mình vẫn trả lời được về **hóa đơn, tiền điện nước, hợp đồng, thanh toán** và **liên hệ ban quản lý**.", 'nguon' => 'luat'] + $traLoiLuat;
            }
        }

        return $traLoiLuat + ['nguon' => 'luat'];
    }

    public function loiChao(): array
    {
        $ten = Str::afterLast(trim($this->user->ten), ' ');
        $text = "Chào **{$ten}**! Mình là trợ lý ảo của Ocean Residence 🌊\n"
            . 'Mình có thể xem giúp bạn hóa đơn, tiền điện nước, hợp đồng và cách thanh toán.';

        $no = $this->hoaDonChuaTra();
        if ($no->count()) {
            $text .= "\n\n⚠️ Bạn đang có **{$no->count()} hóa đơn chưa thanh toán**, tổng **" . $this->vnd($no->sum('thanhtien')) . '**.';
        }

        $tbMoi = $this->thongBaos->filter(fn ($tb) => ! $tb->da_doc)->count();
        if ($tbMoi) {
            $text .= "\n🔔 Bạn có **{$tbMoi} thông báo mới** từ ban quản lý.";
        }

        $sapHet = $this->hopDongs->first(fn ($hd) => $hd->sapHetHan());
        if ($sapHet) {
            $text .= "\n📄 Hợp đồng phòng {$sapHet->phong->ten_phong} sẽ hết hạn ngày **{$sapHet->ngayketthuc->format('d/m/Y')}**.";
        }

        return ['text' => $text, 'links' => [], 'goiY' => $this->goiYMacDinh()];
    }

    // =====================================================================
    //  1. TRẢ LỜI THEO LUẬT (không cần internet)
    // =====================================================================

    private const Y_DINH = [
        'chao' => ['xin chao', 'chao', 'hello', 'hi', 'alo', 'hey'],
        'camon' => ['cam on', 'thank', 'thanks', 'ok', 'oke', 'tot qua', 'hay qua'],
        'lienhe' => ['lien he', 'sdt', 'so dien thoai', 'dien thoai', 'hotline', 'goi cho', 'ban quan ly', 'gap quan ly', 'bao hong', 'sua chua', 'khieu nai', 'phan anh'],
        'chuyenkhoan' => ['chuyen khoan', 'qr', 'ma qr', 'stk', 'so tai khoan', 'ngan hang', 'thanh toan the nao', 'thanh toan bang', 'cach thanh toan', 'tra tien', 'dong tien', 'nop tien', 'quet ma'],
        'dien' => ['dien', 'kwh', 'so dien', 'tien dien', 'chi so dien'],
        'nuoc' => ['nuoc', 'm3', 'khoi', 'tien nuoc', 'chi so nuoc'],
        'hoadon' => ['hoa don', 'no', 'chua thanh toan', 'chua tra', 'con thieu', 'bao nhieu tien', 'phai tra', 'tien phong', 'thang nay', 'het bao nhieu', 'tong tien', 'phi'],
        'dathanhtoan' => ['da tra', 'da thanh toan', 'lich su', 'tong da', 'ca nam', 'tung thang', 'chi tieu'],
        'hopdong' => ['hop dong', 'het han', 'gia thue', 'gia han', 'thoi han', 'ket thuc', 'tien coc', 'dat coc'],
        'phong' => ['phong nao', 'phong cua', 'can ho', 'toa nao', 'tang may', 'o dau', 'so nguoi', 'phong toi', 'phong minh'],
        'tietkiem' => ['tiet kiem', 'meo', 'giam tien', 'cao qua', 'tang dot bien', 'sao nhieu', 'so sanh', 'tang hay giam', 'tang hay', 'giam'],
        'matkhau' => ['mat khau', 'password', 'pass'],
        'thongtin' => ['thong tin ca nhan', 'cap nhat thong tin', 'doi so', 'doi ten', 'email', 'ho so'],
        'thongbao' => ['thong bao', 'tin moi', 'tin tuc', 'co gi moi', 'lich cup', 'cup nuoc', 'cup dien', 'bao tri', 'su kien', 'ban quan ly bao'],
        'giupdo' => ['giup', 'lam duoc gi', 'huong dan', 'help', 'ban la ai', 'chuc nang'],
    ];

    private function traLoiTheoLuat(string $cauHoi): array
    {
        $chuan = $this->chuanHoa($cauHoi);
        $yDinh = $this->doanYDinh($chuan);
        $thang = $this->timThang($chuan);

        return match ($yDinh) {
            'chao' => $this->loiChao(),
            'camon' => $this->tl('Không có gì ạ! Bạn cần gì cứ hỏi mình nhé 😊'),
            'lienhe' => $this->tlLienHe(),
            'chuyenkhoan' => $this->tlChuyenKhoan(),
            'dien' => $this->tlDienNuoc('dien', $thang),
            'nuoc' => $this->tlDienNuoc('nuoc', $thang),
            'hoadon' => $this->tlHoaDon($thang),
            'dathanhtoan' => $this->tlDaThanhToan(),
            'hopdong' => $this->tlHopDong(),
            'phong' => $this->tlPhong(),
            'tietkiem' => $this->tlTietKiem(),
            'thongbao' => $this->tlThongBao(),
            'matkhau' => $this->tl('Bạn vào mục **Tài khoản cá nhân** trên thanh menu, khung **Đổi mật khẩu** nằm bên phải. Mật khẩu mới cần ít nhất 6 ký tự.', [['label' => 'Đổi mật khẩu', 'url' => route('cudan.thongtin') . '#doi-mat-khau']]),
            'thongtin' => $this->tl("Bạn có thể tự sửa họ tên, ngày sinh, số điện thoại và số tài khoản ở trang **Tài khoản cá nhân**.\nEmail đăng nhập thì cần nhờ ban quản lý đổi giúp.", [['label' => 'Tài khoản cá nhân', 'url' => route('cudan.thongtin')]]),
            'giupdo' => $this->tl("Bạn có thể hỏi mình những câu như:\n• Tháng này tôi phải trả bao nhiêu?\n• Tiền điện tháng 9 là bao nhiêu?\n• Sao tiền điện tăng vậy?\n• Hợp đồng của tôi khi nào hết hạn?\n• Có thông báo gì mới không?\n• Chuyển khoản vào tài khoản nào?\n• Số điện thoại ban quản lý?"),
            default => $this->tl("Xin lỗi, mình chưa hiểu câu hỏi này 😅\nBạn thử hỏi về **hóa đơn, tiền điện nước, hợp đồng, thanh toán** hoặc **liên hệ ban quản lý** nhé."),
        };
    }

    private function doanYDinh(string $chuan): ?string
    {
        // "điện thoại" không phải "điện" -> bỏ đi trước khi xét ý định điện nước
        $choDienNuoc = str_replace(['so dien thoai', 'dien thoai'], ' ', $chuan);

        $tot = null;
        $diemTot = 0;
        foreach (self::Y_DINH as $yDinh => $tuKhoas) {
            $chuoi = in_array($yDinh, ['dien', 'nuoc'], true) ? $choDienNuoc : $chuan;
            $diem = 0;
            foreach ($tuKhoas as $tk) {
                if (preg_match('/(^|\s)' . preg_quote($tk, '/') . '(\s|$)/', $chuoi)) {
                    $diem += substr_count($tk, ' ') + 1; // cụm nhiều chữ được tính điểm cao hơn
                }
            }
            if ($diem > $diemTot) {
                $tot = $yDinh;
                $diemTot = $diem;
            }
        }

        // "chào" + câu hỏi thật -> ưu tiên câu hỏi
        if (in_array($tot, ['chao', 'camon'], true) && str_word_count($chuan) > 4) {
            $con = $this->doanYDinh(trim(preg_replace('/\b(xin chao|chao|cam on|alo|hello|hi|ok|oke)\b/', ' ', $chuan)));
            if ($con && ! in_array($con, ['chao', 'camon'], true)) {
                return $con;
            }
        }

        return $tot;
    }

    private function tlHoaDon(?array $thang): array
    {
        if ($this->hoaDons->isEmpty()) {
            return $this->tl('Hiện bạn chưa có hóa đơn nào trên hệ thống.');
        }

        if ($thang) {
            $hd = $this->hoaDonThang($thang);
            if (! $hd) {
                return $this->tl("Mình không thấy hóa đơn tháng {$thang[0]}/{$thang[1]} của bạn.", [['label' => 'Xem tất cả hóa đơn', 'url' => route('cudan.hoadon.index')]]);
            }

            return $this->tl($this->moTaHoaDon($hd), $this->nutHoaDon($hd));
        }

        $no = $this->hoaDonChuaTra();
        if ($no->isEmpty()) {
            $moi = $this->hoaDons->first();

            return $this->tl("🎉 Bạn đã thanh toán hết, không còn nợ hóa đơn nào!\n\nHóa đơn gần nhất:\n" . $this->moTaHoaDon($moi), $this->nutHoaDon($moi));
        }

        if ($no->count() === 1) {
            $hd = $no->first();

            return $this->tl("Bạn còn **1 hóa đơn chưa thanh toán**:\n\n" . $this->moTaHoaDon($hd), $this->nutHoaDon($hd));
        }

        $dong = $no->map(fn ($hd) => "• Tháng {$hd->thoigian->format('m/Y')} – phòng {$hd->phong->ten_phong}: **{$this->vnd($hd->thanhtien)}**")->join("\n");

        return $this->tl(
            "Bạn còn **{$no->count()} hóa đơn chưa thanh toán**, tổng **{$this->vnd($no->sum('thanhtien'))}**:\n{$dong}",
            $no->take(3)->map(fn ($hd) => ['label' => 'Trả tháng ' . $hd->thoigian->format('m/Y'), 'url' => route('cudan.hoadon.show', $hd)])->values()->all()
        );
    }

    private function tlDienNuoc(string $loai, ?array $thang): array
    {
        $ten = $loai === 'dien' ? 'điện' : 'nước';
        $donVi = $loai === 'dien' ? 'kWh' : 'm³';
        $icon = $loai === 'dien' ? '⚡' : '💧';
        $cot = $loai === 'dien' ? 'tiendien' : 'tiennuoc';

        $hd = $thang ? $this->hoaDonThang($thang) : $this->hoaDons->first();
        if (! $hd || ! $hd->$loai) {
            return $this->tl($thang ? "Mình không thấy số {$ten} tháng {$thang[0]}/{$thang[1]} của bạn." : "Chưa có số {$ten} nào được ghi cho phòng của bạn.");
        }

        $cs = $hd->$loai;
        $text = "{$icon} Tiền {$ten} tháng **{$hd->thoigian->format('m/Y')}** (phòng {$hd->phong->ten_phong}):\n"
            . "• Chỉ số: {$cs->chiso_cu} → {$cs->chiso_moi} = **{$cs->soTieuThu()} {$donVi}**\n"
            . "• Đơn giá: {$this->vnd($cs->dongia)}/{$donVi}\n"
            . "• Thành tiền: **{$this->vnd($hd->$cot)}**";

        $truoc = $this->hoaDonTruoc($hd);
        if ($truoc && $truoc->$loai) {
            $text .= "\n" . $this->soSanh($cs->soTieuThu(), $truoc->$loai->soTieuThu(), $donVi, $truoc->thoigian->format('m/Y'));
        }

        return $this->tl($text, $this->nutHoaDon($hd), $loai === 'dien' ? ['Tiền nước tháng này?', 'Mẹo tiết kiệm điện'] : ['Tiền điện tháng này?', 'Tôi còn nợ bao nhiêu?']);
    }

    private function tlTietKiem(): array
    {
        $moi = $this->hoaDons->first();
        $text = '';

        if ($moi && ($truoc = $this->hoaDonTruoc($moi))) {
            $text .= "So với tháng {$truoc->thoigian->format('m/Y')}, tháng {$moi->thoigian->format('m/Y')} của bạn:\n";
            if ($moi->dien && $truoc->dien) {
                $text .= '⚡ ' . $this->soSanh($moi->dien->soTieuThu(), $truoc->dien->soTieuThu(), 'kWh', null) . "\n";
            }
            if ($moi->nuoc && $truoc->nuoc) {
                $text .= '💧 ' . $this->soSanh($moi->nuoc->soTieuThu(), $truoc->nuoc->soTieuThu(), 'm³', null) . "\n";
            }
            $chenh = (int) $moi->thanhtien - (int) $truoc->thanhtien;
            $text .= '💰 Tổng hóa đơn ' . ($chenh === 0 ? 'không đổi' : ($chenh > 0 ? 'tăng ' : 'giảm ') . $this->vnd(abs($chenh))) . "\n\n";
        }

        $text .= "Vài mẹo tiết kiệm:\n• Để điều hòa 26–28°C, vệ sinh lưới lọc mỗi tháng\n• Tắt bình nóng lạnh sau khi dùng\n• Rút sạc và tắt hẳn TV, máy tính khi không dùng\n• Kiểm tra vòi nước, bồn cầu rò rỉ — rò rỉ nhỏ cũng tốn vài khối mỗi tháng";

        return $this->tl($text);
    }

    private function tlDaThanhToan(): array
    {
        $da = $this->hoaDons->filter(fn ($hd) => $hd->daThanhToan());
        if ($da->isEmpty()) {
            return $this->tl('Bạn chưa có hóa đơn nào được xác nhận đã thanh toán.', [['label' => 'Xem hóa đơn', 'url' => route('cudan.hoadon.index')]]);
        }

        $dong = $da->take(6)->map(fn ($hd) => "• Tháng {$hd->thoigian->format('m/Y')}: {$this->vnd($hd->thanhtien)}" . ($hd->ngaythanhtoan ? " (trả {$hd->ngaythanhtoan->format('d/m')})" : ''))->join("\n");

        return $this->tl(
            "Bạn đã thanh toán **{$da->count()} hóa đơn**, tổng **{$this->vnd($da->sum('thanhtien'))}**. Trung bình **{$this->vnd($da->avg('thanhtien'))}/tháng**.\n{$dong}",
            [['label' => 'Xem tất cả hóa đơn', 'url' => route('cudan.hoadon.index')]]
        );
    }

    private function tlHopDong(): array
    {
        if ($this->hopDongs->isEmpty()) {
            return $this->tl('Bạn chưa có hợp đồng nào. Liên hệ ban quản lý để được lập hợp đồng thuê nhé.');
        }

        $text = $this->hopDongs->take(3)->map(function ($hd) {
            $dong = "📄 Hợp đồng #{$hd->id_hopdong} – {$hd->phong->ten_day_du}\n"
                . "• Giá thuê: **{$this->vnd($hd->gia)}/tháng**\n"
                . "• Thời hạn: {$hd->ngaybatdau->format('d/m/Y')} – {$hd->ngayketthuc->format('d/m/Y')} (**{$hd->tinhTrang()}**)";
            if ($hd->conHieuLuc()) {
                $con = (int) now()->startOfDay()->diffInDays($hd->ngayketthuc, false);
                $dong .= "\n• Còn **{$con} ngày** nữa hết hạn" . ($hd->sapHetHan() ? ' — bạn nên liên hệ ban quản lý để gia hạn sớm.' : '.');
            }
            if ($hd->noidung) {
                $dong .= "\n• Điều khoản: " . Str::limit($hd->noidung, 160);
            }

            return $dong;
        })->join("\n\n");

        if (! $this->hopDongs->contains(fn ($hd) => $hd->conHieuLuc() || $hd->ngaybatdau->isFuture())) {
            $text .= "\n\n⚠️ Bạn hiện không còn hợp đồng nào hiệu lực. Hãy liên hệ ban quản lý để gia hạn nhé.";
        }

        return $this->tl($text, $this->hopDongs->take(2)->map(fn ($hd) => ['label' => 'Xem hợp đồng #' . $hd->id_hopdong, 'url' => route('cudan.hopdong.show', $hd)])->values()->all());
    }

    private function tlPhong(): array
    {
        $dangThue = $this->hopDongs->filter(fn ($hd) => $hd->conHieuLuc());
        if ($dangThue->isEmpty()) {
            return $this->tl('Hiện bạn không có hợp đồng thuê phòng nào đang hiệu lực.');
        }

        $text = $dangThue->map(fn ($hd) => "🏠 **{$hd->phong->ten_day_du}**" . ($hd->phong->songuoi ? " · {$hd->phong->songuoi} người ở" : '') . " · {$this->vnd($hd->gia)}/tháng")->join("\n");

        return $this->tl($text, [['label' => 'Xem hợp đồng', 'url' => route('cudan.hopdong.index')]]);
    }

    private function tlThongBao(): array
    {
        if ($this->thongBaos->isEmpty()) {
            return $this->tl('Hiện chưa có thông báo nào từ ban quản lý.');
        }

        $chuaDoc = $this->thongBaos->filter(fn ($tb) => ! $tb->da_doc);
        $ds = ($chuaDoc->isNotEmpty() ? $chuaDoc : $this->thongBaos)->take(4);
        $dau = $chuaDoc->isNotEmpty()
            ? "🔔 Bạn có **{$chuaDoc->count()} thông báo chưa đọc**:"
            : 'Bạn đã đọc hết thông báo. Các thông báo gần đây:';

        $dong = $ds->map(fn ($tb) => '• ' . ($tb->ghim ? '📌 ' : '') . "**{$tb->tieude}** ({$tb->created_at?->format('d/m')})\n  " . Str::limit($tb->noidung, 110))->join("\n");

        return $this->tl(
            "{$dau}\n{$dong}",
            $ds->take(2)->map(fn ($tb) => ['label' => Str::limit($tb->tieude, 28), 'url' => route('cudan.thongbao.show', $tb)])->values()
                ->push(['label' => 'Tất cả thông báo', 'url' => route('cudan.thongbao.index')])->all()
        );
    }

    private function tlChuyenKhoan(): array
    {
        $cfg = config('thanhtoan');
        $text = "💳 Thông tin chuyển khoản:\n• Ngân hàng: **{$cfg['bank_name']}**\n• Số tài khoản: **{$cfg['account_no']}**\n• Chủ tài khoản: **{$cfg['account_name']}**";

        $no = $this->hoaDonChuaTra();
        if ($no->isNotEmpty()) {
            $hd = $no->first();
            $text .= "\n\nVới hóa đơn tháng {$hd->thoigian->format('m/Y')} (**{$this->vnd($hd->thanhtien)}**), ghi nội dung: `{$hd->noiDungChuyenKhoan()}`\n"
                . 'Cách nhanh nhất: mở hóa đơn và **quét mã QR** — số tiền và nội dung đã điền sẵn.';
        }
        $text .= "\n\nBan quản lý sẽ xác nhận sau khi nhận được tiền.";

        return $this->tl($text, $no->take(2)->map(fn ($hd) => ['label' => 'Quét QR tháng ' . $hd->thoigian->format('m/Y'), 'url' => route('cudan.hoadon.show', $hd)])->values()->all());
    }

    private function tlLienHe(): array
    {
        $ql = $this->hopDongs->first(fn ($hd) => $hd->conHieuLuc())?->quanLy
            ?? $this->hopDongs->first()?->quanLy
            ?? User::where('quyen', User::QUAN_LY)->where('trangthai', User::HOAT_DONG)->first();

        if (! $ql) {
            return $this->tl('Hiện mình chưa có thông tin liên hệ ban quản lý.');
        }

        return $this->tl("📞 Ban quản lý tòa nhà:\n• Người phụ trách: **{$ql->ten}**\n• Điện thoại: **{$ql->sdt}**\n• Email: {$ql->email}\n\nCác việc như báo hỏng, sửa chữa, gia hạn hợp đồng bạn gọi trực tiếp số trên nhé.");
    }

    // =====================================================================
    //  2. HỎI AI (tùy chọn)
    // =====================================================================

    private function hoiAi(string $cauHoi, array $lichSu): ?string
    {
        $messages = collect($lichSu)
            ->filter(fn ($m) => in_array($m['role'] ?? null, ['user', 'assistant'], true) && trim((string) ($m['content'] ?? '')) !== '')
            ->map(fn ($m) => ['role' => $m['role'], 'content' => (string) $m['content']])
            ->values()->all();
        $messages[] = ['role' => 'user', 'content' => $cauHoi];

        // Tin nhắn đầu tiên gửi cho AI phải là của user
        while ($messages && $messages[0]['role'] !== 'user') {
            array_shift($messages);
        }

        try {
            return self::nhaCungCap() === 'gemini'
                ? $this->hoiGemini($messages)
                : $this->hoiClaude($messages);
        } catch (\Throwable $e) {
            Log::warning('Chatbot AI không kết nối được: ' . $e->getMessage());

            return null;
        }
    }

    /** "gemini" hoặc "claude": lấy theo CHATBOT_PROVIDER, nếu để trống thì đoán theo dạng key. */
    public static function nhaCungCap(): string
    {
        $chon = strtolower((string) config('services.chatbot.provider'));
        if (in_array($chon, ['gemini', 'claude'], true)) {
            return $chon;
        }

        // Key Claude luôn bắt đầu bằng "sk-ant-"; key Gemini có thể là "AIza..." (cũ) hoặc "AQ...." (mới)
        return str_starts_with(trim((string) config('services.chatbot.api_key')), 'sk-ant-') ? 'claude' : 'gemini';
    }

    private function hoiClaude(array $messages): ?string
    {
        $res = Http::withHeaders([
            'x-api-key' => config('services.chatbot.api_key'),
            'anthropic-version' => '2023-06-01',
        ])->connectTimeout(5)->timeout(15)->post('https://api.anthropic.com/v1/messages', [
            'model' => $this->tenModel('claude', 'claude-haiku-5-5'),
            'max_tokens' => 600,
            'system' => $this->nhacLenhHeThong(),
            'messages' => $messages,
        ]);

        if (! $res->successful()) {
            Log::warning('Chatbot Claude lỗi HTTP ' . $res->status(), ['body' => Str::limit($res->body(), 500)]);

            return null;
        }

        $text = collect($res->json('content', []))->where('type', 'text')->pluck('text')->join("\n");

        return trim($text) !== '' ? trim($text) : null;
    }

    private function hoiGemini(array $messages): ?string
    {
        $chinh = Cache::get('chatbot.gemini_model') ?: $this->tenModel('gemini', 'gemini-3.5-flash-lite');
        $daThu = [];

        // Thử model chính; nếu model không còn (404), quá tải (503) hoặc hết lượt (429) thì đổi model khác, tối đa 2 lần
        for ($lan = 0, $model = $chinh; $model && $lan < 2; $lan++) {
            $daThu[] = $model;
            $res = $this->goiGemini($model, $messages);

            if ($res->successful()) {
                if ($model !== $chinh && ! $this->tenModelCauHinh()) {
                    Cache::put('chatbot.gemini_model', $model, now()->addHours(6));
                }

                $text = collect($res->json('candidates.0.content.parts', []))
                    ->reject(fn ($p) => ! empty($p['thought']))   // bỏ phần "suy nghĩ" nội bộ của model
                    ->pluck('text')->filter()->join('');

                return trim($text) !== '' ? trim($text) : null;
            }

            Log::warning('Chatbot Gemini lỗi HTTP ' . $res->status(), ['model' => $model, 'body' => Str::limit($res->body(), 300)]);

            if (! in_array($res->status(), [404, 429, 500, 503], true)) {
                return null; // lỗi key / yêu cầu sai -> đổi model cũng vô ích
            }

            $model = $this->timModelGemini($daThu);
        }

        return null;
    }

    private function goiGemini(string $model, array $messages)
    {
        return Http::withHeaders(['x-goog-api-key' => trim((string) config('services.chatbot.api_key'))])
            ->connectTimeout(5)->timeout(12)
            ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", [
                'system_instruction' => ['parts' => [['text' => $this->nhacLenhHeThong()]]],
                // Gemini gọi vai trò trợ lý là "model"
                'contents' => array_map(fn ($m) => [
                    'role' => $m['role'] === 'assistant' ? 'model' : 'user',
                    'parts' => [['text' => $m['content']]],
                ], $messages),
                'generationConfig' => ['maxOutputTokens' => 2048, 'temperature' => 0.4],
            ]);
    }

    /** Hỏi Google danh sách model, chọn model "flash" mới nhất chưa thử (ưu tiên bản lite cho nhanh). */
    private function timModelGemini(array $boQua = []): ?string
    {
        $ds = Cache::remember('chatbot.gemini_ds_model', now()->addHours(6), function () {
            $res = Http::withHeaders(['x-goog-api-key' => trim((string) config('services.chatbot.api_key'))])
                ->connectTimeout(5)->timeout(6)->get('https://generativelanguage.googleapis.com/v1beta/models', ['pageSize' => 1000]);

            if (! $res->successful()) {
                return [];
            }

            $phienBan = fn ($n) => preg_replace('/[^0-9.]/', '', Str::before(Str::after($n, 'gemini-'), '-'));

            return collect($res->json('models', []))
                ->filter(fn ($m) => in_array('generateContent', $m['supportedGenerationMethods'] ?? [], true))
                ->pluck('name')
                ->map(fn ($n) => Str::after($n, 'models/'))
                ->filter(fn ($n) => str_starts_with($n, 'gemini-') && str_contains($n, 'flash')
                    && ! preg_match('/tts|image|audio|live|embedding|exp|preview|thinking/', $n))
                ->sort(function ($a, $b) use ($phienBan) {
                    // Ưu tiên bản "lite": trả lời ~2 giây, bản thường hay quá tải và chậm 15-25 giây
                    $lite = (int) str_contains($b, 'lite') <=> (int) str_contains($a, 'lite');

                    return $lite !== 0 ? $lite : version_compare($phienBan($b), $phienBan($a));
                })
                ->values()->all();
        });

        $ten = collect($ds)->first(fn ($n) => ! in_array($n, $boQua, true));
        Log::info('Chatbot Gemini thử model: ' . ($ten ?? '(không còn model nào)'));

        return $ten;
    }

    private function tenModelCauHinh(): bool
    {
        return str_starts_with(trim((string) config('services.chatbot.model')), 'gemini');
    }

    /** CHATBOT_MODEL nếu khớp nhà cung cấp (vd. "gemini-..." cho Gemini), ngược lại dùng mặc định. */
    private function tenModel(string $nhaCungCap, string $macDinh): string
    {
        $model = trim((string) config('services.chatbot.model'));

        return str_starts_with($model, $nhaCungCap) ? $model : $macDinh;
    }

    private function nhacLenhHeThong(): string
    {
        return <<<TXT
Bạn là trợ lý ảo của chung cư Ocean Residence, đang trò chuyện với một cư dân qua khung chat trên website.

Quy tắc:
- Luôn trả lời bằng tiếng Việt, thân thiện, ngắn gọn (tối đa khoảng 6 dòng). Dùng **chữ đậm** cho con số quan trọng; không dùng bảng hay tiêu đề markdown.
- Chỉ dùng dữ liệu trong phần DỮ LIỆU bên dưới. Không bịa số liệu. Nếu không có thông tin, nói rõ và gợi ý liên hệ ban quản lý.
- Chỉ nói về dữ liệu của chính cư dân này. Không tiết lộ, không đoán thông tin của cư dân khác.
- Bạn không thể tự xác nhận thanh toán, sửa hóa đơn hay hợp đồng; những việc đó do ban quản lý làm.
- Câu hỏi ngoài chủ đề chung cư: trả lời lịch sự rất ngắn rồi hướng về việc bạn hỗ trợ được.
- Tiền tệ viết dạng 1.250.000 đ.

DỮ LIỆU (cập nhật lúc {$this->gio()}):
{$this->nguCanh()}
TXT;
    }

    /** Tóm tắt dữ liệu của cư dân dưới dạng chữ để đưa cho AI. */
    public function nguCanh(): string
    {
        $u = $this->user;
        $dong = [];
        $dong[] = "Cư dân: {$u->ten}; email {$u->email}; SĐT {$u->sdt}" . ($u->stk ? "; STK {$u->stk}" : '');
        $dong[] = 'Hôm nay: ' . now()->format('d/m/Y');

        $dong[] = "\nHỢP ĐỒNG:";
        foreach ($this->hopDongs as $hd) {
            $dong[] = "- #{$hd->id_hopdong} {$hd->phong->ten_day_du}" . ($hd->phong->songuoi ? ", {$hd->phong->songuoi} người ở" : '')
                . "; giá {$this->vnd($hd->gia)}/tháng; {$hd->ngaybatdau->format('d/m/Y')}–{$hd->ngayketthuc->format('d/m/Y')}; {$hd->tinhTrang()}"
                . ($hd->noidung ? "; điều khoản: {$hd->noidung}" : '')
                . ($hd->quanLy ? "; quản lý phụ trách: {$hd->quanLy->ten}, SĐT {$hd->quanLy->sdt}, email {$hd->quanLy->email}" : '');
        }
        if ($this->hopDongs->isEmpty()) {
            $dong[] = '- (chưa có)';
        }

        $dong[] = "\nHÓA ĐƠN (mới nhất trước):";
        foreach ($this->hoaDons->take(12) as $hd) {
            $dong[] = "- Tháng {$hd->thoigian->format('m/Y')}, phòng {$hd->phong->ten_phong}: tiền phòng {$this->vnd($hd->tienphong)}"
                . ($hd->dien ? "; điện {$hd->dien->chiso_cu}→{$hd->dien->chiso_moi} = {$hd->dien->soTieuThu()} kWh × {$this->vnd($hd->dien->dongia)} = {$this->vnd($hd->tiendien)}" : '')
                . ($hd->nuoc ? "; nước {$hd->nuoc->chiso_cu}→{$hd->nuoc->chiso_moi} = {$hd->nuoc->soTieuThu()} m³ × {$this->vnd($hd->nuoc->dongia)} = {$this->vnd($hd->tiennuoc)}" : '')
                . '; thu thêm ' . $this->vnd($hd->thuthem) . ($hd->khac ? " ({$hd->khac})" : '')
                . "; TỔNG {$this->vnd($hd->thanhtien)}; "
                . ($hd->daThanhToan() ? 'ĐÃ thanh toán' . ($hd->ngaythanhtoan ? ' lúc ' . $hd->ngaythanhtoan->format('H:i d/m/Y') : '') : "CHƯA thanh toán, nội dung chuyển khoản: {$hd->noiDungChuyenKhoan()}");
        }
        if ($this->hoaDons->isEmpty()) {
            $dong[] = '- (chưa có)';
        }

        $dong[] = "\nTHÔNG BÁO TỪ BAN QUẢN LÝ (mới nhất trước):";
        foreach ($this->thongBaos as $tb) {
            $dong[] = '- ' . $tb->created_at?->format('d/m/Y') . ' [' . $tb->loaiInfo()['ten'] . ($tb->da_doc ? '' : ', CHƯA ĐỌC') . "] {$tb->tieude}: " . Str::limit($tb->noidung, 300);
        }
        if ($this->thongBaos->isEmpty()) {
            $dong[] = '- (chưa có)';
        }

        $no = $this->hoaDonChuaTra();
        $dong[] = "\nTổng còn nợ: {$this->vnd($no->sum('thanhtien'))} ({$no->count()} hóa đơn)";

        $cfg = config('thanhtoan');
        $dong[] = "Tài khoản nhận tiền: {$cfg['bank_name']}, STK {$cfg['account_no']}, chủ TK {$cfg['account_name']}. Cư dân mở trang chi tiết hóa đơn để quét mã QR (đã điền sẵn số tiền và nội dung). Ban quản lý xác nhận sau khi nhận tiền.";
        $dong[] = 'Trên website cư dân có các trang: Trang chủ, Hợp đồng, Hóa đơn, Thông báo, Tài khoản cá nhân (sửa họ tên, ngày sinh, SĐT, STK và đổi mật khẩu ở cùng một trang).';

        return implode("\n", $dong);
    }

    // =====================================================================
    //  Hàm phụ
    // =====================================================================

    private function tl(string $text, array $links = [], ?array $goiY = null): array
    {
        return ['text' => $text, 'links' => $links, 'goiY' => $goiY ?? $this->goiYMacDinh()];
    }

    private function goiYMacDinh(): array
    {
        return ['Tôi còn nợ bao nhiêu?', 'Có thông báo gì mới?', 'Tiền điện tháng này?', 'Hợp đồng khi nào hết hạn?', 'Cách chuyển khoản', 'SĐT ban quản lý'];
    }

    private function moTaHoaDon(HoaDon $hd): string
    {
        $text = "🧾 Hóa đơn tháng **{$hd->thoigian->format('m/Y')}** – phòng {$hd->phong->ten_phong}\n"
            . "• Tiền phòng: {$this->vnd($hd->tienphong)}\n"
            . '• Điện: ' . ($hd->dien ? "{$hd->dien->soTieuThu()} kWh → " : '') . $this->vnd($hd->tiendien) . "\n"
            . '• Nước: ' . ($hd->nuoc ? "{$hd->nuoc->soTieuThu()} m³ → " : '') . $this->vnd($hd->tiennuoc) . "\n";
        if ((int) $hd->thuthem) {
            $text .= '• Thu thêm' . ($hd->khac ? " ({$hd->khac})" : '') . ": {$this->vnd($hd->thuthem)}\n";
        }
        $text .= "• **Tổng: {$this->vnd($hd->thanhtien)}** — "
            . ($hd->daThanhToan() ? '✅ đã thanh toán' . ($hd->ngaythanhtoan ? ' ngày ' . $hd->ngaythanhtoan->format('d/m/Y') : '') : '⏳ chưa thanh toán');

        return $text;
    }

    private function nutHoaDon(HoaDon $hd): array
    {
        return [[
            'label' => $hd->daThanhToan() ? 'Xem hóa đơn ' . $hd->thoigian->format('m/Y') : 'Thanh toán bằng QR',
            'url' => route('cudan.hoadon.show', $hd),
        ]];
    }

    private function soSanh(int $nay, int $truoc, string $donVi, ?string $thangTruoc): string
    {
        $moc = $thangTruoc ? "tháng {$thangTruoc}" : 'tháng trước';
        if ($truoc <= 0 || $nay === $truoc) {
            return "Mức dùng bằng {$moc} ({$nay} {$donVi}).";
        }
        $pt = round(abs($nay - $truoc) / $truoc * 100);

        return $nay > $truoc
            ? "📈 Tăng **{$pt}%** so với {$moc} ({$truoc} → {$nay} {$donVi})."
            : "📉 Giảm **{$pt}%** so với {$moc} ({$truoc} → {$nay} {$donVi}). Tốt lắm!";
    }

    private function hoaDonChuaTra(): Collection
    {
        return $this->hoaDons->filter(fn ($hd) => ! $hd->daThanhToan())->values();
    }

    private function hoaDonThang(array $thang): ?HoaDon
    {
        [$m, $y] = $thang;

        return $this->hoaDons->first(fn ($hd) => (int) $hd->thoigian->month === $m && (int) $hd->thoigian->year === $y);
    }

    private function hoaDonTruoc(HoaDon $hd): ?HoaDon
    {
        return $this->hoaDons->first(fn ($x) => $x->id_phong === $hd->id_phong && $x->thoigian->lt($hd->thoigian));
    }

    /** Tìm tháng trong câu: "tháng 9", "thang 09/2026", "tháng trước", "tháng này" -> [tháng, năm] */
    private function timThang(string $chuan): ?array
    {
        $moiNhat = $this->hoaDons->first()?->thoigian ?? now();

        if (preg_match('/thang\s*(\d{1,2})(?:\s*[\/\-]\s*|\s+nam\s+)?(\d{4})?/', $chuan, $m) && (int) $m[1] >= 1 && (int) $m[1] <= 12) {
            $thang = (int) $m[1];
            if (! empty($m[2])) {
                return [$thang, (int) $m[2]];
            }
            // Không ghi năm: lấy năm của hóa đơn gần nhất có tháng đó
            $hd = $this->hoaDons->first(fn ($h) => (int) $h->thoigian->month === $thang);

            return [$thang, $hd ? (int) $hd->thoigian->year : (int) $moiNhat->year];
        }

        if (preg_match('/thang (truoc|roi)/', $chuan)) {
            $t = $moiNhat->copy()->subMonthNoOverflow();

            return [(int) $t->month, (int) $t->year];
        }

        return null; // "tháng này" -> hóa đơn mới nhất / đang nợ
    }

    private function chuanHoa(string $s): string
    {
        $s = Str::lower(Str::ascii($s));            // bỏ dấu: "Điện" -> "dien"
        $s = preg_replace('/[^a-z0-9\/\-\s]/', ' ', $s);

        return trim(preg_replace('/\s+/', ' ', $s));
    }

    private function vnd($soTien): string
    {
        return number_format((int) round((float) $soTien), 0, ',', '.') . ' đ';
    }

    private function gio(): string
    {
        return now()->format('H:i d/m/Y');
    }
}
