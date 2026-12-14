# Research & Architecture Decisions: Hệ thống Quản lý Văn bản & Điều hành

**Feature**: `001-document-workflow-management` | **Date**: 2026-12-14

## 1. Tận dụng & Mở rộng Tối thiểu 6 Bảng CSDL Hiện Có

- **Decision**: Giữ nguyên cấu trúc 6 bảng đã tạo (`departments`, `users`, `documents`, `document_attachments`, `document_assignments`, `audit_logs`) làm nền tảng chính và chỉ bổ sung các migration cộng thêm (additive migrations) không phá hủy cho những cột còn thiếu theo đặc tả đã làm rõ:
  1. `documents`: bổ sung `department_id` (phòng ban chủ trì, nullable ở tầng SQLite ALTER nhưng bắt buộc trong FormRequest), `target_department_id` (nullable FK -> `departments`, dùng cho `internal` document), `approval_note` (nullable text cho ý kiến chỉ đạo/lý do từ chối), và `completed_at` (nullable timestamp).
  2. `document_assignments`: bổ sung `status` (`pending`, `in_progress`, `completed`), `progress_note` (nullable text), `completed_at` (nullable timestamp).
  3. `users`: tận dụng trực tiếp `department_id`, `role`, `is_active`; bổ sung `locked_at` (nullable timestamp) và `locked_reason` (nullable string).
  4. `audit_logs`: tận dụng trực tiếp `user_id`, `action`, `target_type`, `target_id`, `old_values`, `new_values`, `ip_address`, `user_agent`, `created_at`; bổ sung `actor_role` (nullable string(20)) để truy vấn nhanh vai trò tại thời điểm thao tác.
  5. Ánh xạ `documents.status` sẵn có (`draft`, `pending_approval`, `approved`, `rejected`, `archived`) thông qua PHP Backed Enum `DocumentStatus`: `approved` tương ứng trạng thái nghiệp vụ **Đang xử lý** (đã duyệt & đang có chuyên viên thực hiện), `archived` tương ứng **Hoàn thành / Lưu trữ** (tự động chuyển khi tất cả chuyên viên hoàn thành hoặc khi duyệt văn bản thông báo không cần giao việc).
- **Rationale**: Tận dụng tối đa schema sẵn có của dự án, tránh sửa lại các migration gốc đã chạy hoặc gây lỗi `ALTER TABLE` enum trên SQLite (dùng cho test/dev) và MySQL/PostgreSQL (dùng cho production).
- **Alternatives considered**: Viết lại hoặc `drop/recreate` bảng `documents` để đổi enum `approved`/`archived` thành `in_progress`/`completed`. Bị loại bỏ vì vi phạm yêu cầu tận dụng trực tiếp 6 bảng đã tạo.

## 2. Thiết kế Laravel Policy Chống IDOR & Ma trận Độ mật

- **Decision**: Mọi hành động trên văn bản và tệp đính kèm đều đi qua `DocumentPolicy` (được đăng ký cho `Document` model và gọi qua `$this->authorize(...)` / middleware `can:...` trong `DocumentController`, không dùng kiểm tra rải rác trong Blade hay Controller). Các quy tắc cốt lõi:
  - **`admin`**: KHÔNG có quyền xem/tải/tạo/duyệt văn bản nghiệp vụ mặc định (`viewAny`/`view`/`downloadAttachment` trả về `false` trừ khi có phân công đích danh — điều này ngăn leo thang đặc quyền vào tài liệu mật), nhưng có toàn quyền quản trị người dùng, phòng ban và xem `AuditLog` (`AuditLogPolicy`: chỉ `viewAny`/`view`, mọi `update`/`delete` luôn `false`).
  - **`clerk`**: Có quyền `viewAny`, `create`, xem chi tiết (`view`) tất cả văn bản các phòng ban; chỉ được `update`/`submit`/`delete` khi văn bản ở trạng thái `draft` hoặc `rejected`; được `downloadAttachment` với `normal` và `confidential`, nhưng **bị từ chối** tải tệp của văn bản `secret` khi trạng thái khác `draft` và `rejected`.
  - **`leader`**: Chỉ `view`, `approve`, `reject`, `assign`, `downloadAttachment` đối với văn bản có `department_id === $user->department_id` (và chỉ `approve`/`reject` khi `status === pending_approval`, `assign` khi `pending_approval` hoặc `approved`). Mọi thao tác sang phòng ban khác trả về `403` và ghi `AuditLog`.
  - **`staff`**: Chỉ `view` và `downloadAttachment` khi:
    - Được giao đích danh trong `document_assignments` (`user_id === $user->id`) và văn bản không ở trạng thái `draft`/`rejected`, **HOẶC**
    - Văn bản có `confidentiality === normal`, trạng thái thuộc `approved`/`archived`, và (`document.department_id === $user->department_id` hoặc (`document.type === internal` và `document.target_department_id === $user->department_id`)).
    - Với `confidential` hoặc `secret`, `staff` cùng phòng ban nhưng không có bản ghi trong `document_assignments` bị từ chối `403`.
    - Chỉ `staff` có bản ghi `document_assignments` (và văn bản đang `approved`) mới được gọi `updateProgress` (`process`).
  - Khi `DocumentPolicy` từ chối hoặc route nhận model binding không hợp lệ về quyền, middleware/handler hoặc `Gate::after` ghi sự kiện `ACCESS_DENIED` vào `AuditLog` với thông tin tác nhân, `target_type`, `target_id`, IP, User-Agent và hành động bị chặn.
- **Rationale**: Kiểm tra tập trung tại `DocumentPolicy` đảm bảo nhất quán tuyệt đối giữa danh sách hiển thị (Eloquent scopes khớp Policy) và endpoint chi tiết/download, triệt tiêu lỗ hổng IDOR khi thay đổi `document` hoặc `attachment` ID trên URL.
- **Alternatives considered**: Kiểm tra điều kiện `if ($user->role === ...)` trực tiếp trong controller. Bị loại bỏ vì dễ bỏ sót route và trái Hiến pháp dự án.

## 3. Lưu trữ Tệp Đính kèm An toàn trong `storage/app/private` & Toàn vẹn SHA-256

- **Decision**:
  - Sử dụng disk `local` trong [config/filesystems.php](file:///c:/xampp/htdocs/ql-van-ban/config/filesystems.php) vốn đã trỏ gốc về `storage_path('app/private')` (có thể khai báo thêm alias disk `'private'` dùng biến môi trường nếu muốn tách rõ mục đích, tuyệt đối không dùng disk `'public'` hay `storage:link` cho tài liệu đính kèm).
  - Tạo `AttachmentStorageService` (hoặc tích hợp trong `DocumentAttachmentService`) thực hiện:
    1. Kiểm tra FormRequest: phần mở rộng nằm trong danh sách cấu hình (`pdf,docx`), dung lượng tối đa cấu hình qua `.env` (`DOCUMENT_MAX_FILE_SIZE_KB`, mặc định `20480` = 20 MB).
    2. Kiểm tra MIME thực tế phía server bằng `finfo` (`$file->getMimeType()`) thuộc danh sách cho phép (`application/pdf`, `application/vnd.openxmlformats-officedocument.wordprocessingml.document`) **kèm kiểm tra magic bytes**: tệp PDF phải bắt đầu bằng `%PDF-`, tệp DOCX phải là gói ZIP hợp lệ (`PK\x03\x04`) chứa `[Content_Types].xml` và `word/document.xml` (loại bỏ tệp `.exe`, `.php`, `.html`, hoặc tệp ZIP giả mạo đổi đuôi `.docx`).
    3. Lưu với tên tệp UUID ngẫu nhiên theo cấu trúc phân cấp `documents/{year}/{month}/{uuid}.{ext}` (không dùng tên gốc từ client để chống Path Traversal và ghi đè).
    4. Tính mã băm `hash_file('sha256', ...)` và lưu vào `document_attachments.file_hash`.
    5. Khi tải xuống trong `DocumentController::downloadAttachment(Document $document, DocumentAttachment $attachment)`: xác thực `attachment.document_id === document.id` (chống IDOR chéo cặp ID), gọi `$this->authorize('downloadAttachment', $document)`, kiểm tra file tồn tại trên disk, tính lại `SHA-256` đối chiếu với `file_hash` (nếu sai lệch: ghi `FILE_INTEGRITY_FAILED` vào `AuditLog` và trả lỗi an toàn `500`/`409`, không phát tệp bị hỏng/can thiệp), ghi `DOWNLOAD_FILE` vào `AuditLog`, và trả về `response()->streamDownload(...)` với header `Content-Type` chuẩn, `X-Content-Type-Options: nosniff`, `Cache-Control: no-store, private`.
- **Rationale**: Kết hợp kiểm tra magic bytes + MIME + UUID path + SHA-256 + policy-gated stream response giải quyết triệt để rủi ro tải lên mã độc giả mạo, truy cập URL tĩnh, Path Traversal và giả mạo/hỏng tệp lưu trữ.
- **Alternatives considered**: Chỉ dùng `mimes:pdf,docx` của Laravel Validator và `Storage::download()`. Bị loại bỏ vì cần kiểm tra cấu trúc OOXML cho DOCX và đối chiếu `SHA-256` trước khi stream.

## 4. Nhật ký Kiểm toán (`AuditLogService`) Bất biến & Kiểm soát Tài khoản Bất thường

- **Decision**:
  - `AuditLogService::record(...)` là điểm ghi duy nhất cho mọi sự kiện nghiệp vụ và an ninh: đăng nhập thành công (`LOGIN_SUCCESS`), đăng nhập thất bại (`LOGIN_FAILED`), khóa tự động tạm thời (`ACCOUNT_TEMP_LOCKED`), đăng xuất (`LOGOUT`), tạo/sửa/trình duyệt/phê duyệt/từ chối/giao xử lý/cập nhật tiến độ văn bản, tải lên/xem/tải xuống tệp, thay đổi người dùng/phòng ban, khóa/mở khóa tài khoản (`USER_LOCKED`, `USER_UNLOCKED`), sai lệch toàn vẹn tệp (`FILE_INTEGRITY_FAILED`) và mọi truy cập bị từ chối quyền (`ACCESS_DENIED`).
  - `AuditLog` model đặt `public $timestamps = false;`, cast `created_at` sang `datetime`, `old_values`/`new_values` sang `array`, và đăng ký `updating` + `deleting` model event hooks ném `LogicException` để chặn tuyệt đối sửa/xóa ở tầng ứng dụng.
  - Xác thực & khóa tài khoản với Laravel Breeze:
    - Tắt/bảo vệ route tự đăng ký công khai (`register` chỉ dùng khi được bật qua config hoặc chuyển về `admin` quản lý tạo tài khoản) để tránh người ngoài tự tạo tài khoản vào hệ thống nội bộ.
    - Cập nhật `LoginRequest`: kiểm tra `RateLimiter::tooManyAttempts(..., maxAttempts)` với cấu hình `AUTH_MAX_LOGIN_ATTEMPTS=5` và `AUTH_LOCKOUT_SECONDS=900` (15 phút), kiểm tra `user->is_active` (nếu bị khóa bởi `admin`, từ chối đăng nhập và ghi `LOGIN_BLOCKED_INACTIVE`).
    - Lắng nghe Laravel Auth Events (`Login`, `Logout`, `Failed`, `Lockout`) qua Event Listener gọi `AuditLogService`.
    - Middleware `EnsureUserIsActive` gắn trên toàn bộ route `auth`: nếu `is_active === false`, lập tức `Auth::logout()`, invalidate session, regenerate token và chuyển về `/login` với thông báo tài khoản đã bị khóa; đồng thời khi `admin` khóa tài khoản, hệ thống xóa các session đang tồn tại của user đó (khi dùng `SESSION_DRIVER=database`).
- **Rationale**: Đáp ứng đầy đủ Yêu cầu P4, SC-005, SC-006 và Nguyên tắc IV của Hiến pháp.
- **Alternatives considered**: Dùng MySQL database triggers để chặn `UPDATE`/`DELETE` trên `audit_logs`. Có thể bổ sung tùy chọn cho môi trường MySQL production, nhưng chặn ở tầng Model + không có route/action sửa xóa + test tự động đảm bảo hoạt động đồng nhất trên cả SQLite và MySQL.

## 5. Tách biệt `.env` & Đóng gói Docker / AWS EC2

- **Decision**:
  - Mọi thông số upload (`DOCUMENT_MAX_FILE_SIZE_KB`, `DOCUMENT_ALLOWED_MIMES`, `DOCUMENT_STORAGE_DISK`), ngưỡng khóa đăng nhập (`AUTH_MAX_LOGIN_ATTEMPTS`, `AUTH_LOCKOUT_SECONDS`) và cấu hình session/cache/queue/DB đều đọc qua `config/document.php` (tạo mới) từ `.env`, với `.env.example` cập nhật đầy đủ.
  - Chuẩn bị kiến trúc sẵn sàng cho Docker trên AWS EC2 (trong giai đoạn triển khai hạ tầng): container web PHP-FPM + Nginx stateless, volume bền vững gắn vào `storage/app/private` (hoặc EFS/S3 private bucket nếu mở rộng), `SESSION_DRIVER=database` hoặc `redis`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` dưới HTTPS ALB/Nginx.
- **Rationale**: Tuân thủ Nguyên tắc V của Hiến pháp và bảo đảm vận hành ổn định trên EC2.
