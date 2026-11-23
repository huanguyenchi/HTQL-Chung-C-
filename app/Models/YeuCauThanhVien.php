<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cư dân đề nghị thêm người ở cùng hoặc báo người ở cùng đã chuyển đi; quản lý duyệt */
class YeuCauThanhVien extends Model
{
    public const CHO_DUYET = 0;
    public const DA_DUYET = 1;
    public const TU_CHOI = 2;

    protected $table = 'yeucau_thanhvien';
    protected $primaryKey = 'id_yeucau';
    protected $fillable = ['id_phong', 'id_user', 'loai', 'id_thanhvien', 'hoten', 'namsinh', 'quanhe', 'sdt', 'ghichu',
        'trangthai', 'lydo_tuchoi', 'id_ql', 'xuly_luc'];

    protected function casts(): array
    {
        return ['xuly_luc' => 'datetime', 'trangthai' => 'integer', 'id_user' => 'integer', 'namsinh' => 'integer'];
    }

    public function phong()
    {
        return $this->belongsTo(Phong::class, 'id_phong', 'id_phong');
    }

    public function nguoiGui()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function thanhVien()
    {
        return $this->belongsTo(ThanhVien::class, 'id_thanhvien', 'id_thanhvien');
    }

    public function scopeChoDuyet($query)
    {
        return $query->where('trangthai', self::CHO_DUYET);
    }

    public function laThem(): bool
    {
        return $this->loai === 'them';
    }

    /** Mô tả ngắn: "thêm Nguyễn Văn A (Con)" / "Nguyễn Văn A chuyển đi" */
    public function getMoTaAttribute(): string
    {
        return $this->laThem()
            ? 'thêm ' . $this->hoten . ($this->quanhe ? ' (' . $this->quanhe . ')' : '')
            : $this->hoten . ' chuyển đi';
    }
}
