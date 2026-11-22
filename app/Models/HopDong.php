<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HopDong extends Model
{
    protected $table = 'hopdong';
    protected $primaryKey = 'id_hopdong';
    protected $fillable = ['id_user', 'id_ql', 'id_phong', 'noidung', 'gia', 'ngaybatdau', 'ngayketthuc', 'xacnhan_ql', 'xacnhan_cd'];

    protected function casts(): array
    {
        return [
            'ngaybatdau' => 'date',
            'ngayketthuc' => 'date',
            'gia' => 'integer',
            'xacnhan_ql' => 'datetime',
            'xacnhan_cd' => 'datetime',
        ];
    }

    public function cuDan()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function quanLy()
    {
        return $this->belongsTo(User::class, 'id_ql', 'id_user');
    }

    public function phong()
    {
        return $this->belongsTo(Phong::class, 'id_phong', 'id_phong');
    }

    public function scopeHieuLuc($query, $ngay = null)
    {
        $ngay = ($ngay ?? now())->toDateString();

        return $query->whereDate('ngaybatdau', '<=', $ngay)->whereDate('ngayketthuc', '>=', $ngay);
    }

    public function conHieuLuc(): bool
    {
        $homNay = now()->startOfDay();

        return $this->ngaybatdau->lte($homNay) && $this->ngayketthuc->gte($homNay);
    }

    public function sapHetHan(): bool
    {
        return $this->conHieuLuc() && $this->ngayketthuc->lte(now()->addDays(30));
    }

    public function tinhTrang(): string
    {
        if ($this->ngaybatdau->isFuture()) {
            return 'Chưa bắt đầu';
        }

        return $this->conHieuLuc() ? ($this->sapHetHan() ? 'Sắp hết hạn' : 'Còn hiệu lực') : 'Đã hết hạn';
    }

    // ---------- Xác nhận điện tử của hai bên ----------

    public function daXacNhanDu(): bool
    {
        return $this->xacnhan_ql !== null && $this->xacnhan_cd !== null;
    }

    /** Mã đối chiếu: thay đổi nếu nội dung hoặc thời điểm xác nhận bị sửa */
    public function maXacThuc(): string
    {
        $chuoi = implode('|', [
            $this->id_hopdong, $this->id_user, $this->id_ql, $this->id_phong, $this->gia, $this->noidung,
            $this->ngaybatdau?->toDateString(), $this->ngayketthuc?->toDateString(),
            $this->xacnhan_ql?->toDateTimeString(), $this->xacnhan_cd?->toDateTimeString(),
        ]);

        return strtoupper(substr(hash_hmac('sha256', $chuoi, (string) config('app.key')), 0, 12));
    }

    public function soHieu(): string
    {
        return str_pad((string) $this->id_hopdong, 3, '0', STR_PAD_LEFT) . '/' . ($this->created_at ?? now())->format('Y') . '/HĐTCH-OCEAN';
    }

    /** Đọc số tiền thành chữ: 4500000 -> "Bốn triệu năm trăm nghìn đồng" */
    public static function tienBangChu(int $so): string
    {
        if ($so === 0) {
            return 'Không đồng';
        }
        $chuSo = ['không', 'một', 'hai', 'ba', 'bốn', 'năm', 'sáu', 'bảy', 'tám', 'chín'];
        $docBa = function (int $n, bool $day) use ($chuSo) {
            $tram = intdiv($n, 100); $chuc = intdiv($n % 100, 10); $dv = $n % 10; $kq = [];
            if ($day || $tram > 0) { $kq[] = $chuSo[$tram] . ' trăm'; }
            if ($chuc > 1) { $kq[] = $chuSo[$chuc] . ' mươi'; }
            elseif ($chuc === 1) { $kq[] = 'mười'; }
            elseif ($dv > 0 && ($day || $tram > 0)) { $kq[] = 'lẻ'; }
            if ($dv > 0) {
                $kq[] = ($dv === 1 && $chuc > 1) ? 'mốt' : (($dv === 5 && $chuc > 0) ? 'lăm' : (($dv === 4 && $chuc > 1) ? 'tư' : $chuSo[$dv]));
            }

            return implode(' ', $kq);
        };
        $donVi = ['', ' nghìn', ' triệu', ' tỷ', ' nghìn tỷ'];
        $nhom = [];
        while ($so > 0) { $nhom[] = $so % 1000; $so = intdiv($so, 1000); }
        $kq = [];
        for ($i = count($nhom) - 1; $i >= 0; $i--) {
            if ($nhom[$i] === 0) { continue; }
            $kq[] = $docBa($nhom[$i], $i < count($nhom) - 1) . $donVi[$i];
        }

        return mb_strtoupper(mb_substr($t = implode(' ', $kq) . ' đồng', 0, 1)) . mb_substr($t, 1);
    }
}
