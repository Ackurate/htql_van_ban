# Quickstart & Validation Guide: Hệ thống Quản lý Văn bản & Điều hành

**Feature**: `001-document-workflow-management` | **Date**: 2026-12-14

Tài liệu này mô tả quy trình thiết lập môi trường chạy thử và kịch bản kiểm chứng đầu cuối cho hệ thống sau khi triển khai theo [plan.md](./plan.md), [data-model.md](./data-model.md) và [contracts/web-routes.md](./contracts/web-routes.md).

## 1. Điều kiện tiên quyết (Prerequisites)

- PHP `>= 8.3` (đã xác nhận môi trường hiện tại chạy `PHP 8.5.13`) cùng các extension `pdo_sqlite` / `pdo_mysql`, `fileinfo`, `zip`, `mbstring`, `openssl`.
- Composer và Node.js/npm (để build tài nguyên Vite/Tailwind cho giao diện Laravel Breeze).
- Các biến cấu hình chuẩn trong `.env` (tham chiếu từ `.env.example`), gồm:
  - `FILESYSTEM_DISK=local` (trỏ vào `storage/app/private`)
  - `DOCUMENT_MAX_FILE_SIZE_KB=20480`
  - `AUTH_MAX_LOGIN_ATTEMPTS=5`
  - `AUTH_LOCKOUT_SECONDS=900`

## 2. Thiết lập & Chạy Kiểm thử Tự động

1. Cài đặt phụ thuộc và tạo khóa ứng dụng (nếu chưa có):
   - `composer install`
   - `npm install && npm run build`
   - `php artisan key:generate`
2. Chạy toàn bộ migration (6 bảng lõi + các migration cộng thêm) và dữ liệu mẫu phòng ban/tài khoản 4 vai trò:
   - `php artisan migrate:fresh --seed`
3. Chạy bộ kiểm thử tự động (Feature & Security tests) và kiểm tra chuẩn mã nguồn:
   - `php artisan test`
   - `vendor/bin/pint --test`

## 3. Kịch bản Kiểm chứng Đầu cuối (End-to-End Validation Scenarios)

1. **Văn thư (`clerk`) tiếp nhận & đính kèm tệp an toàn (P1)**:
   - Đăng nhập tài khoản Văn thư → tạo một văn bản đến (`normal`) và một văn bản nội bộ (`secret`) kèm tệp `.pdf` / `.docx` hợp lệ → gửi trình duyệt.
   - Xác minh tệp lưu tại `storage/app/private/documents/...` (không tồn tại trong `public/`), bản ghi `document_attachments` có `file_hash` dài 64 ký tự hex (`SHA-256`).
   - Thử tải lên tệp `.exe` hoặc `.php` đổi đuôi thành `.pdf`: hệ thống phải từ chối và báo lỗi validation (`422`).
2. **Lãnh đạo (`leader`) duyệt / từ chối và giao xử lý (P2)**:
   - Đăng nhập Lãnh đạo Phòng Ban A → mở hàng chờ duyệt (`/approvals`) → xác nhận chỉ thấy văn bản của Phòng Ban A.
   - Thử truy cập trực tiếp URL văn bản của Phòng Ban B → nhận `403 Forbidden` và bản ghi `ACCESS_DENIED` xuất hiện trong `audit_logs`.
   - Phê duyệt văn bản kèm ý kiến chỉ đạo và giao cho Chuyên viên X; từ chối một văn bản khác kèm lý do bắt buộc.
3. **Chuyên viên (`staff`) & Chống IDOR theo độ mật (P3)**:
   - Đăng nhập Chuyên viên Y (cùng Phòng Ban A nhưng không được giao đích danh): xem/tải được văn bản `normal` của Phòng Ban A, nhưng nhận `403` khi mở hoặc tải tệp của văn bản `confidential` / `secret` chỉ giao cho Chuyên viên X.
   - Đăng nhập Chuyên viên X: xem chi tiết, tải tệp qua stream response (khớp `SHA-256`), cập nhật tiến độ `completed` → văn bản tự động chuyển sang trạng thái hoàn thành (`archived`).
   - Đăng nhập Văn thư: xác nhận không tải lại được tệp đính kèm của văn bản `secret` sau khi đã trình duyệt (`403`).
4. **Quản trị viên (`admin`), Audit Log bất biến & Khóa tài khoản (P4)**:
   - Đăng nhập Quản trị viên → mở `/admin/audit-logs`, lọc theo `ACCESS_DENIED` và `DOWNLOAD_FILE`, xác minh mọi thao tác ở các bước trên đều được ghi nhận đầy đủ và không có nút/endpoint sửa hay xóa.
   - Thực hiện khóa một tài khoản đang có phiên đăng nhập hoạt động → ở phiên của tài khoản bị khóa, tải lại bất kỳ trang nào sẽ bị đăng xuất ngay lập tức và không thể đăng nhập lại.
   - Thử đăng nhập sai 5 lần liên tiếp vào một tài khoản hoạt động → bị khóa tạm thời 15 phút và ghi nhận `ACCOUNT_TEMP_LOCKED` vào `audit_logs`.
