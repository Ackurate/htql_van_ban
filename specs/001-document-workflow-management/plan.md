# Implementation Plan: Hệ thống Quản lý Văn bản & Điều hành theo Phòng ban

**Branch**: `001-document-workflow-management` | **Date**: 2026-12-14 | **Spec**: [spec.md](./spec.md)
**Input**: Feature specification from [spec.md](./spec.md) + User technical stack instructions (Laravel MVC + Blade + Laravel Breeze + existing 6 tables + Eloquent Models + `DocumentPolicy` + `DocumentController` stream upload/download + `AuditLogService`).

## Summary

Xây dựng hệ thống Quản lý Văn bản & Điều hành theo phòng ban trên nền tảng Laravel MVC (Laravel Framework `13.46.0`, PHP `8.5.13`) kết hợp Blade và Laravel Breeze đã cài sẵn, tận dụng trực tiếp 6 bảng CSDL hiện có (`departments`, `users`, `documents`, `document_attachments`, `document_assignments`, `audit_logs`) kèm các migration cộng thêm tối thiểu cho định tuyến phòng ban và theo dõi tiến độ xử lý. Thiết kế tập trung vào nguyên tắc Security-First: phân quyền RBAC 4 vai trò (`admin`, `clerk`, `leader`, `staff`), kiểm soát truy cập từng bản ghi qua `DocumentPolicy` chống IDOR, lưu trữ tệp đính kèm PDF/DOCX trong `storage/app/private` có kiểm tra MIME thực tế + magic bytes + mã băm `SHA-256` trước khi phát qua `StreamedResponse`, và ghi vết bất biến mọi thao tác nhạy cảm/từ chối quyền thông qua `AuditLogService`.

## Technical Context

**Language/Version**: PHP `^8.3` (môi trường hiện tại `PHP 8.5.13`), Laravel Framework `^13.17` (`13.46.0`), Laravel Breeze `^2.4`
**Primary Dependencies**: Laravel Blade, Tailwind CSS + Vite, Eloquent ORM, Laravel Auth Events & RateLimiter, PHP `fileinfo` & `ZipArchive` (kiểm tra MIME/cấu trúc DOCX)
**Storage**: SQLite (local/testing `:memory:`) và MySQL/PostgreSQL (production via `.env`); tệp đính kèm riêng tư lưu trên `local` disk (`storage/app/private`)
**Testing**: PHPUnit `^12.5` (`php artisan test`) cho Feature Security/Policy/Workflow tests và Unit tests; Laravel Pint (`^1.27`) kiểm tra chuẩn mã nguồn
**Target Platform**: Web application (PHP-FPM + Nginx trong container Docker, triển khai trên AWS EC2 Linux)
**Project Type**: Server-rendered MVC Web Application (Laravel + Blade + Breeze)
**Performance Goals**: Phản hồi trang danh sách/chi tiết văn bản nhanh trong giới hạn thông thường của web server; stream download tệp không nạp toàn bộ tệp lớn vào bộ nhớ PHP
**Constraints**: Tuân thủ tuyệt đối Hiến pháp dự án (Security-First, RBAC 4 vai trò, Laravel Policy chống IDOR, `storage/app/private` + MIME + `SHA-256`, Audit Log bất biến, cấu hình qua `.env`)
**Scale/Scope**: Hệ thống quản lý văn bản nội bộ đa phòng ban với 4 vai trò (`admin`, `clerk`, `leader`, `staff`), 3 loại văn bản, 3 mức độ mật và tệp PDF/DOCX tối đa 20 MB/tệp (cấu hình qua `.env`)

## Constitution Check

*GATE: Must pass before Phase 0 research. Re-check after Phase 1 design.*

| Nguyên tắc Hiến pháp | Kiểm tra Pre-Design & Post-Design | Trạng thái |
|---|---|---|
| **I. Kiến trúc MVC Chuẩn** | Controllers (`DocumentController`, `DocumentWorkflowController`, `Admin\*`) chỉ điều phối HTTP; validation đặt trong Form Requests; nghiệp vụ upload/hash/workflow/audit tách vào Services (`AttachmentStorageService`, `DocumentWorkflowService`, `AuditLogService`); Blade chỉ render dữ liệu từ Controller. | PASS |
| **II. Security-First, RBAC & Chống IDOR** | RBAC 4 vai trò (`admin`, `clerk`, `leader`, `staff`) qua `UserRole` enum + middleware `role` + `EnsureUserIsActive`; mọi thao tác văn bản/tệp đi qua `DocumentPolicy` (kể cả kiểm tra `attachment.document_id === document.id` và phân tầng độ mật `normal`/`confidential`/`secret`). | PASS |
| **III. Lưu trữ Riêng tư & SHA-256** | Lưu trong `storage/app/private` (`local` disk), tên UUID ngẫu nhiên, kiểm tra MIME server-side (`finfo`) + magic bytes PDF/DOCX, tính và đối chiếu `SHA-256` trước khi `streamDownload`, kèm `X-Content-Type-Options: nosniff`. | PASS |
| **IV. Nhật ký Kiểm toán Bất biến** | `AuditLogService` ghi toàn bộ sự kiện đăng nhập/đăng xuất/khóa tài khoản, nghiệp vụ văn bản, upload/download, và `ACCESS_DENIED` (`403`); `AuditLog` model chặn `updating`/`deleting`/`forceDeleting` bằng `LogicException`, không có route/UI sửa xóa. | PASS |
| **V. Tách biệt `.env` & Docker / AWS EC2** | Tạo `config/document.php` đọc cấu hình upload/lockout từ `.env`; cập nhật `.env.example`; web container stateless, session/cache/queue dùng database/redis và `storage/app/private` dùng persistent volume. | PASS |

Không có vi phạm Hiến pháp nào (Complexity Tracking trống).

## Project Structure

### Documentation (this feature)

```text
specs/001-document-workflow-management/
├── plan.md              # Kế hoạch triển khai này
├── research.md          # Phase 0: Nghiên cứu đối chiếu 6 bảng CSDL, Policy, MIME/SHA-256, AuditLog, Docker/.env
├── data-model.md        # Phase 1: Schema 6 bảng + additive migrations, Eloquent Models, State Machine
├── quickstart.md        # Phase 1: Hướng dẫn chạy kiểm thử và kịch bản xác minh đầu cuối
├── contracts/
│   └── web-routes.md    # Phase 1: Hợp đồng Web Routes, FormRequests, Policy Gates, Responses
└── tasks.md             # Phase 2 output (/speckit-tasks - chưa tạo ở bước này)
```

### Source Code (repository root)

```text
app/
├── Enums/
│   ├── AssignmentPermission.php
│   ├── AssignmentStatus.php
│   ├── ConfidentialityLevel.php
│   ├── DocumentStatus.php
│   ├── DocumentType.php
│   └── UserRole.php
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   │   ├── AuditLogController.php
│   │   │   ├── DepartmentController.php
│   │   │   └── UserController.php
│   │   ├── Auth/
│   │   │   └── AuthenticatedSessionController.php
│   │   ├── DashboardController.php
│   │   ├── DocumentController.php
│   │   └── DocumentWorkflowController.php
│   ├── Middleware/
│   │   ├── EnsureRole.php
│   │   └── EnsureUserIsActive.php
│   └── Requests/
│       ├── Admin/
│       │   ├── LockUserRequest.php
│       │   ├── StoreDepartmentRequest.php
│       │   ├── StoreUserRequest.php
│       │   ├── UpdateDepartmentRequest.php
│       │   └── UpdateUserRequest.php
│       ├── Auth/
│       │   └── LoginRequest.php
│       ├── ApproveDocumentRequest.php
│       ├── RejectDocumentRequest.php
│       ├── StoreDocumentRequest.php
│       ├── UpdateAssignmentProgressRequest.php
│       └── UpdateDocumentRequest.php
├── Listeners/
│   └── LogAuthenticationEvents.php
├── Models/
│   ├── AuditLog.php
│   ├── Department.php
│   ├── Document.php
│   ├── DocumentAssignment.php
│   ├── DocumentAttachment.php
│   └── User.php
├── Policies/
│   ├── AuditLogPolicy.php
│   └── DocumentPolicy.php
├── Providers/
│   └── AppServiceProvider.php
└── Services/
    ├── AttachmentStorageService.php
    ├── AuditLogService.php
    └── DocumentWorkflowService.php

config/
└── document.php

database/
├── factories/
│   ├── DepartmentFactory.php
│   ├── DocumentFactory.php
│   └── UserFactory.php
├── migrations/
│   ├── ... (6 bảng gốc giữ nguyên)
│   └── ... (additive migrations cho departments, users, documents, document_assignments, audit_logs)
└── seeders/
    └── DatabaseSeeder.php

resources/views/
├── admin/
│   ├── audit-logs/index.blade.php
│   ├── departments/index.blade.php
│   └── users/
│       ├── index.blade.php
│       ├── create.blade.php
│       └── edit.blade.php
├── approvals/index.blade.php
├── documents/
│   ├── index.blade.php
│   ├── create.blade.php
│   ├── edit.blade.php
│   └── show.blade.php
├── layouts/navigation.blade.php
└── dashboard.blade.php

routes/
├── auth.php
└── web.php

tests/
├── Feature/
│   ├── AdminAuditLogAndUserLockTest.php
│   ├── AttachmentSecurityAndIntegrityTest.php
│   ├── AuthSecurityAndLockoutTest.php
│   ├── DocumentApprovalAndAssignmentTest.php
│   └── DocumentAuthorizationIdorTest.php
└── Unit/
    ├── AttachmentStorageServiceTest.php
    └── AuditLogImmutabilityTest.php
```

**Structure Decision**: Áp dụng trực tiếp cấu trúc Laravel MVC chuẩn sẵn có ở thư mục gốc (`app/`, `config/`, `database/`, `resources/views/`, `routes/`, `tests/`), giữ nguyên Laravel Breeze làm nền tảng xác thực/giao diện Tailwind Blade và không tạo lớp API tách rời không cần thiết.

## Complexity Tracking

Không có ngoại lệ hay vi phạm Hiến pháp cần giải trình.
