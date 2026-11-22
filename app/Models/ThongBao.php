<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ThongBao extends Model
{
    public const LOAI = [
        'chung' => ['ten' => 'Thông báo chung', 'icon' => 'bi-megaphone', 'chip' => 'chip-active'],
        'khancap' => ['ten' => 'Khẩn cấp', 'icon' => 'bi-exclamation-octagon', 'chip' => 'chip-unpaid'],
        'baotri' => ['ten' => 'Bảo trì', 'icon' => 'bi-tools', 'chip' => 'chip-warn'],
        'thuphi' => ['ten' => 'Thu phí', 'icon' => 'bi-cash-coin', 'chip' => 'chip-paid'],
    ];

    protected $table = 'thongbao';
    protected $primaryKey = 'id_thongbao';
    protected $fillable = ['id_ql', 'tieude', 'noidung', 'loai', 'id_toa', 'id_user', 'ghim'];

    protected function casts(): array
    {
        return ['ghim' => 'boolean'];
    }

    public function quanLy()
    {
        return $this->belongsTo(User::class, 'id_ql', 'id_user');
    }

    public function toa()
    {
        return $this->belongsTo(Toa::class, 'id_toa', 'id_toa');
    }

    public function nguoiNhan()
    {
        return $this->belongsTo(User::class, 'id_user', 'id_user');
    }

    public function nguoiDaDoc()
    {
        return $this->belongsToMany(User::class, 'thongbao_dadoc', 'id_thongbao', 'id_user')->withPivot('thoigian');
    }

    public function loaiInfo(): array
    {
        return self::LOAI[$this->loai] ?? self::LOAI['chung'];
    }

    public function phamVi(): string
    {
        if ($this->id_user) {
            return 'Riêng: ' . ($this->nguoiNhan?->ten ?? 'cư dân #' . $this->id_user);
        }

        return $this->id_toa ? 'Tòa ' . ($this->toa?->ten_toa ?? $this->id_toa) : 'Tất cả cư dân';
    }

    /** Các thông báo cư dân này nhận được: gửi tất cả, gửi tòa mình đang ở, hoặc gửi riêng mình */
    public function scopeCuaCuDan(Builder $query, int $idUser): Builder
    {
        $toaCuaToi = DB::table('phong')
            ->join('tang', 'tang.id_tang', '=', 'phong.id_tang')
            ->where('phong.id_user', $idUser)
            ->pluck('tang.id_toa');

        return $query->where(function ($q) use ($idUser, $toaCuaToi) {
            $q->where('thongbao.id_user', $idUser)
                ->orWhere(fn ($w) => $w->whereNull('thongbao.id_user')->whereNull('thongbao.id_toa'))
                ->orWhere(fn ($w) => $w->whereNull('thongbao.id_user')->whereIn('thongbao.id_toa', $toaCuaToi));
        });
    }

    /** Thêm cột da_doc (1/0) cho cư dân đang xem */
    public function scopeKemDaDoc(Builder $query, int $idUser): Builder
    {
        return $query->addSelect([
            'da_doc' => DB::table('thongbao_dadoc')->selectRaw('COUNT(*)')
                ->whereColumn('thongbao_dadoc.id_thongbao', 'thongbao.id_thongbao')
                ->where('thongbao_dadoc.id_user', $idUser),
        ]);
    }

    public static function soChuaDoc(int $idUser): int
    {
        return self::cuaCuDan($idUser)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('thongbao_dadoc')
                ->whereColumn('thongbao_dadoc.id_thongbao', 'thongbao.id_thongbao')
                ->where('thongbao_dadoc.id_user', $idUser))
            ->count();
    }

    /** Danh sách id cư dân sẽ nhận thông báo này (để tính số người đã đọc) */
    public function idNguoiNhan()
    {
        if ($this->id_user) {
            return collect([(int) $this->id_user]);
        }

        return Phong::query()
            ->whereNotNull('phong.id_user')
            ->when($this->id_toa, fn ($q) => $q->whereHas('tang', fn ($t) => $t->where('id_toa', $this->id_toa)))
            ->pluck('id_user')->map(fn ($id) => (int) $id)->unique()->values();
    }
}
