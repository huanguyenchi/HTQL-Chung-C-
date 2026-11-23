# Hệ thống quản lý tòa chung cư (Laravel 12 + MySQL)

## Chạy project
1. Mở XAMPP, Start **Apache** và **MySQL**.
2. Vào http://localhost/phpmyadmin, chọn tab **Import**, chọn file `database/quanlychungcu.sql`, bấm **Go**.
3. Mở http://localhost/quanlychungcu/

Tài khoản mẫu (mật khẩu `123456`): quản lý `admin@chungcu.test`; cư dân `mai@chungcu.test`, `nam@chungcu.test`, `thu@chungcu.test`; chờ duyệt `tung@chungcu.test`.

## Cập nhật CSDL cho bản mới (thông báo + sức chứa phòng)
Nếu bạn đã import CSDL từ trước: vào phpMyAdmin → chọn CSDL `quanlychungcu` → tab **Import** → chọn file `database/capnhat_thongbao_succhua.sql` → **Go** (chỉ chạy **1 lần**, dữ liệu cũ giữ nguyên).
Nếu cài mới từ đầu: chỉ cần import `database/quanlychungcu.sql` (đã có sẵn các bảng mới).

## Cập nhật CSDL lần 2 (xác nhận hợp đồng)
Đã import CSDL từ trước: phpMyAdmin → CSDL `quanlychungcu` → **Import** → file `database/capnhat_xacnhan_hopdong.sql` → **Go** (1 lần).

## Cập nhật CSDL lần 3 (người ở cùng phòng)
Đã import CSDL từ trước: phpMyAdmin → CSDL `quanlychungcu` → **Import** → file `database/capnhat_thanhvien.sql` → **Go** (1 lần). Cài mới thì chỉ cần `quanlychungcu.sql`.

- **Quản lý phòng → Thêm / Sửa phòng:** mục **Người ở cùng (ngoài chủ hộ)**, bấm **Thêm người** để khai báo họ tên, năm sinh, quan hệ với chủ hộ, số điện thoại; nút ✕ để xóa. **Số người ở tự tính** = chủ hộ + người ở cùng.
- Phòng chưa có chủ hộ thì không khai báo người ở cùng được. Không lưu số CCCD (dữ liệu nhạy cảm).
- **Cư dân → Tài khoản cá nhân:** xem danh sách người ở cùng phòng; không sửa trực tiếp mà gửi **đề nghị**.

## Cập nhật CSDL lần 4 (cư dân đề nghị, quản lý duyệt người ở cùng)
Chạy sau lần 3: phpMyAdmin → CSDL `quanlychungcu` → **Import** → `database/capnhat_yeucau_thanhvien.sql` → **Go** (1 lần).

- **Cư dân:** trang Tài khoản cá nhân → **Đề nghị thêm người** (họ tên, năm sinh, quan hệ, SĐT, ghi chú) hoặc nút **Báo chuyển đi** cạnh từng người. Xem lại các đề nghị đã gửi (Chờ duyệt / Đã duyệt / Từ chối + lý do), hủy được khi còn chờ duyệt.
- **Quản lý:** menu *Quản lý phòng* hiện số đề nghị chờ duyệt; đầu trang phòng có khung **Đề nghị thay đổi người ở cùng** với nút **Duyệt** / **Từ chối** (ghi lý do). Duyệt thì danh sách người ở và số người ở của phòng tự cập nhật.
- Duyệt hoặc từ chối đều tự gửi **thông báo riêng** cho cư dân.

## Cập nhật CSDL lần 5 (giới tính)
Đã import CSDL từ trước: phpMyAdmin → CSDL `quanlychungcu` → **Import** → `database/capnhat_gioitinh.sql` → **Go** (1 lần).

- Giới tính (Nam / Nữ / Khác, bắt buộc chọn) có ở: trang **Đăng ký**, **Quản lý tài khoản** (thêm/sửa), **Thêm cư dân mới** trong form phòng, **Tài khoản cá nhân** của cư dân.
- Hiện cạnh họ tên trong danh sách tài khoản và trên **bản PDF hợp đồng** (bên thuê).

## Cập nhật CSDL lần 6 (phân loại tài khoản tự đăng ký / quản lý tạo)
Đã import CSDL từ trước: **Import** `database/capnhat_nguon_taikhoan.sql` (1 lần).

- Mỗi tài khoản ghi **cách tạo**: *Tự đăng ký* (cư dân đăng ký trên web, phải được duyệt) hoặc *Quản lý tạo* (tạo ở Quản lý tài khoản hoặc khi xếp phòng, dùng được ngay, ghi ai tạo).
- Khi duyệt / từ chối, hệ thống lưu **ai duyệt và lúc nào**.
- Trang **Quản lý tài khoản**: 3 thẻ thống kê (tự đăng ký: đã duyệt · chờ duyệt · từ chối; quản lý tạo; đã duyệt trong tháng), lọc theo **Cách tạo**, cột **Cách tạo / duyệt**.

## Dữ liệu mẫu nhiều hơn
Sau các file cập nhật ở trên: **Import** `database/dulieu_mau_them.sql`. Chạy lại nhiều lần cũng không bị trùng.
Thêm: tòa C, tầng 4–5 → **60 phòng** (47 phòng có người, ~100 người ở), 1 quản lý nữa (`hanh.ql@chungcu.test`), ~60 tài khoản cư dân
(tự đăng ký / quản lý tạo / chờ duyệt / bị từ chối / đã chuyển đi), ~50 hợp đồng (có hợp đồng sắp hết hạn, chờ cư dân xác nhận, hợp đồng cũ),
~250 hóa đơn từ 05/2026 đến 10/2026 (có người nợ nhiều tháng), 15+ thông báo, người ở cùng, đề nghị chờ duyệt. Mật khẩu tất cả: `123456`.

## Hợp đồng: xuất PDF và xác nhận của hai bên
- Danh sách hợp đồng có nút **PDF** cạnh nút Xem: mở bản hợp đồng khổ A4 (quốc hiệu, điều khoản, giá bằng chữ, khung xác nhận hai bên) → bấm **Lưu PDF / In** → chọn máy in *Lưu dưới dạng PDF*.
- Khi quản lý lập hợp đồng, bên cho thuê được ghi nhận xác nhận ngay; cư dân nhận thông báo, vào trang hợp đồng tích "đã đọc và đồng ý" rồi bấm **Tôi đồng ý và xác nhận hợp đồng**.
- Thời điểm xác nhận của mỗi bên được lưu và in trên PDF kèm **mã đối chiếu** (mã đổi nếu nội dung hợp đồng bị sửa).

## Chức năng mới
- **Quản lý điện nước:** thêm hóa đơn và (cuối trang) cập nhật các hóa đơn chưa thanh toán.
- **Quản lý tài khoản:** tab Tất cả / Chờ duyệt / Hoạt động / Bị khóa, nút Duyệt – Từ chối từng người và **Duyệt tất cả**. Tài khoản cư dân được tạo khi thêm phòng (mật khẩu mặc định `123456`) hoặc do cư dân tự đăng ký.
- **Quản lý phòng:** nhập *số người ở* ngay khi tạo/sửa phòng (không giới hạn); danh sách hiển thị số người ở từng phòng, thống kê tổng phòng, phòng trống và tổng số cư dân đang ở; lọc phòng trống / đang có người ở.
- **Quản lý thông báo (quản lý):** đăng, sửa, xóa, ghim thông báo; 4 loại (chung, khẩn cấp, bảo trì, thu phí); gửi cho tất cả cư dân, cư dân một tòa hoặc riêng một cư dân; xem ai đã đọc / chưa đọc.
- **Thông báo (cư dân):** menu Thông báo có số chưa đọc, lọc chưa đọc / theo loại, đánh dấu tất cả đã đọc; trang chủ hiện thông báo mới; chatbot trả lời được "có thông báo gì mới?".
- **Quản lý hóa đơn (chỉ xem):** chọn tháng bằng nút ‹ ›, 3 thẻ *Tất cả / Chưa đóng / Đã đóng* kèm số hóa đơn và tổng tiền, tỷ lệ đã thu; cột khách hàng, tìm theo tên khách hàng; nút **Gửi nhắc nợ** tạo thông báo riêng cho từng khách còn nợ trong tháng đang xem.

## Trợ lý ảo (chatbot) cho cư dân
Trên mọi trang cư dân có nút chat tròn ở góc phải dưới. Cư dân hỏi bằng tiếng Việt (có dấu hoặc không dấu), ví dụ:
- "Tôi còn nợ bao nhiêu?", "hóa đơn tháng 9", "tiền điện tháng này", "sao tiền điện tăng vậy"
- "Hợp đồng khi nào hết hạn?", "tôi ở phòng nào", "đã trả bao nhiêu rồi"
- "Chuyển khoản vào tài khoản nào?", "SĐT ban quản lý", "đổi mật khẩu sao"

Chatbot trả lời bằng **dữ liệu thật của chính cư dân đang đăng nhập** (không xem được dữ liệu người khác), kèm nút đi thẳng tới hóa đơn / mã QR / hợp đồng. Khi mở trang, nó tự nhắc nếu có hóa đơn chưa thanh toán hoặc hợp đồng sắp hết hạn.

**Tốc độ:** câu hỏi về hóa đơn, điện nước, hợp đồng, thanh toán, liên hệ… được trả lời **ngay** bằng dữ liệu (không chờ AI). Chỉ câu ngoài các chủ đề này mới hỏi AI; AI lỗi thì 3 phút sau mới thử lại.

**Hai chế độ:**
1. *Mặc định (không cần cấu hình, không cần internet):* hiểu câu hỏi theo từ khóa và tự tính toán (so sánh điện nước với tháng trước, tổng tiền nợ…).
2. *Chế độ AI (tùy chọn):* mở file `.env`, thêm dòng `CHATBOT_API_KEY=...` rồi dán key vào. Dùng được **key Gemini** (bắt đầu bằng `AIza`, lấy miễn phí ở https://aistudio.google.com/apikey) hoặc **key Claude** (bắt đầu bằng `sk-ant-`, lấy ở https://console.anthropic.com). Hệ thống tự nhận ra loại key. Chatbot sẽ trả lời tự nhiên hơn, hiểu cả câu hỏi phức tạp. Nếu mất mạng, hết hạn mức hoặc key lỗi, chatbot tự quay về chế độ mặc định (lỗi được ghi vào `storage/logs/laravel.log`). Muốn chọn model cụ thể thì thêm `CHATBOT_MODEL=` (mặc định `gemini-3.5-flash-lite`, trả lời khoảng 2–7 giây; các bản không có chữ *lite* chậm 15–25 giây và hay quá tải); nếu Google đổi tên model, chatbot tự tìm model Flash còn dùng được. Nếu XAMPP báo lỗi chứng chỉ SSL (cURL error 60), cần khai báo `curl.cainfo` trong `php.ini`.

File liên quan: `app/Services/TroLyAo.php` (bộ não), `app/Http/Controllers/CuDan/ChatbotController.php`, `resources/views/cudan/_chatbot.blade.php` (khung chat), cuối file `public/css/giaodien.css`, mục `chatbot` trong `config/services.php`.

## Các thư mục chính
- `app/Models` – 8 model ứng với 8 bảng: User, Toa, Tang, Phong, HopDong, Dien, Nuoc, HoaDon
- `app/Http/Controllers/QuanLy` – chức năng của quản lý (TongQuan, Toa, Tang, Phong, TaiKhoan, HopDong, DienNuoc, HoaDon)
- `app/Http/Controllers/CuDan` – chức năng của cư dân
- `app/Http/Controllers/XacThucController.php` – đăng nhập, đăng ký, đổi mật khẩu
- `app/Http/Middleware/KiemTraQuyen.php` – phân quyền (quyen 1 = quản lý, 2 = cư dân)
- `routes/web.php` – khai báo đường dẫn
- `resources/views` – giao diện (Blade + Bootstrap 5): `quanly/`, `cudan/`, `xacthuc/`, `layouts/`, `chung/`
- `public/css/giaodien.css` – màu sắc giao diện
- `config/thanhtoan.php` – tài khoản ngân hàng để tạo mã QR
- `database/quanlychungcu.sql` – tạo CSDL và dữ liệu mẫu
