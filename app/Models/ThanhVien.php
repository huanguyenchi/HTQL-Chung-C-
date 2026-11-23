<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Người ở cùng phòng với chủ hộ (vợ/chồng, con, người thuê chung...) */
class ThanhVien extends Model
{
    protected $table = 'thanhvien';
    protected $primaryKey = 'id_thanhvien';
    public $timestamps = false;
    protected $fillable = ['id_phong', 'hoten', 'namsinh', 'quanhe', 'sdt'];

    /** Gợi ý quan hệ với chủ hộ (ô nhập vẫn cho gõ tự do) */
    public const QUAN_HE = ['Vợ', 'Chồng', 'Con', 'Bố', 'Mẹ', 'Anh', 'Chị', 'Em', 'Ông', 'Bà', 'Cháu', 'Người thuê chung', 'Khác'];

    public function phong()
    {
        return $this->belongsTo(Phong::class, 'id_phong', 'id_phong');
    }
}
