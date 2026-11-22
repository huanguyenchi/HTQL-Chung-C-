<?php

namespace App\Providers;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        date_default_timezone_set('Asia/Ho_Chi_Minh');
        Paginator::useBootstrapFive();

        // @vnd($soTien)  ->  1.250.000 đ
        Blade::directive('vnd', function ($expression) {
            return "<?php echo number_format((int) ($expression), 0, ',', '.') . ' đ'; ?>";
        });

        $this->tuCapNhatCsdl();
    }

    /**
     * Tự thêm các cột còn thiếu cho CSDL đã import từ bản cũ (chỉ kiểm tra 1 lần,
     * sau đó ghi file đánh dấu để không tốn truy vấn ở các lần tải trang sau).
     * Nội dung giống file database/capnhat_xacnhan_hopdong.sql.
     */
    private function tuCapNhatCsdl(): void
    {
        $danhDau = storage_path('framework/csdl_xacnhan_hopdong.ok');
        if (is_file($danhDau)) {
            return;
        }

        try {
            if (! Schema::hasTable('hopdong')) {
                return; // chưa import CSDL
            }
            if (! Schema::hasColumn('hopdong', 'xacnhan_ql')) {
                Schema::table('hopdong', fn (Blueprint $t) => $t->dateTime('xacnhan_ql')->nullable()->after('ngayketthuc'));
                // Hợp đồng lập trước đây: coi như bên cho thuê đã xác nhận lúc lập
                DB::table('hopdong')->whereNull('xacnhan_ql')->update(['xacnhan_ql' => DB::raw('created_at')]);
            }
            if (! Schema::hasColumn('hopdong', 'xacnhan_cd')) {
                Schema::table('hopdong', fn (Blueprint $t) => $t->dateTime('xacnhan_cd')->nullable()->after('xacnhan_ql'));
            }
            @file_put_contents($danhDau, now()->toDateTimeString());
        } catch (\Throwable $e) {
            Log::warning('Không tự cập nhật được CSDL: ' . $e->getMessage());
        }
    }
}
