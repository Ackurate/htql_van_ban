# Data Model: Hệ thống Quản lý Văn bản & Điều hành theo Phòng ban

**Feature**: `001-document-workflow-management` | **Date**: 2026-12-14

## 1. Tổng quan Bảng CSDL & Mở rộng Cộng thêm

Hệ thống tận dụng trực tiếp 6 bảng đã có migration trong `database/migrations/`, kết hợp các migration cộng thêm nhỏ (tương thích cả SQLite và MySQL/PostgreSQL) để đáp ứng đầy đủ các yêu cầu đã làm rõ:

1. `departments` (+ migration cộng thêm: `is_active`)
2. `users` (+ migration cộng thêm: `locked_at`, `locked_reason`)
3. `documents` (+ migration cộng thêm: `department_id`, `target_department_id`, `approval_note`, `completed_at`)
4. `document_attachments` (dùng trực tiếp schema hiện có)
5. `document_assignments` (+ migration cộng thêm: `status`, `progress_note`, `completed_at`)
6. `audit_logs` (+ migration cộng thêm: `actor_role`)

---

## 2. Chi tiết Bảng, Cột & Validation Rules

### 2.1 `departments` → Model `App\Models\Department`

| Cột | Kiểu | Ràng buộc / Ghi chú |
|-----|------|---------------------|
| `id` | bigint PK | Khóa chính |
| `code` | string(20) | `unique`, viết hoa không dấu (VD: `VAN_THU`, `P_CNTT`) |
| `name` | string(255) | Tên phòng ban bắt buộc |
| `is_active` *(additive)* | boolean | Default `true`; vô hiệu hóa phòng ban không xóa lịch sử văn bản |
| `created_at`, `updated_at` | timestamp | Chuẩn Laravel |

- **Quan hệ**: `hasMany(User::class)`, `hasMany(Document::class, 'department_id')`, `hasMany(Document::class, 'target_department_id')`.

### 2.2 `users` → Model `App\Models\User`

| Cột | Kiểu | Ràng buộc / Ghi chú |
|-----|------|---------------------|
| `id` | bigint PK | Khóa chính |
| `department_id` | foreignId nullable | FK -> `departments.id`, `nullOnDelete` |
| `name` | string(255) | Họ tên |
| `email` | string(255) | `unique` |
| `password` | string(255) | Cast `'hashed'` |
| `role` | enum | `['admin', 'clerk', 'leader', 'staff']`, cast `UserRole` enum |
| `is_active` | boolean | Default `true`; `false` = bị Quản trị viên khóa |
| `locked_at` *(additive)* | timestamp nullable | Thời điểm Quản trị viên khóa tài khoản |
| `locked_reason` *(additive)* | string(500) nullable | Lý do khóa tài khoản |
| `remember_token`, `email_verified_at`, `timestamps` | - | Chuẩn Laravel Breeze |

- **Quan hệ**: `belongsTo(Department::class)`, `hasMany(Document::class, 'created_by')`, `hasMany(Document::class, 'approved_by')`, `hasMany(DocumentAssignment::class, 'user_id')`, `hasMany(AuditLog::class)`.
- **Helper methods**: `isAdmin()`, `isClerk()`, `isLeader()`, `isStaff()`, `isActive()`.

### 2.3 `documents` → Model `App\Models\Document`

| Cột | Kiểu | Ràng buộc / Ghi chú |
|-----|------|---------------------|
| `id` | bigint PK | Khóa chính |
| `document_number` | string(50) | `unique` (Số hiệu văn bản, VD: `125/CV-UBND`) |
| `title` | string(255) | Trích yếu nội dung (bắt buộc) |
| `summary` | text nullable | Mô tả/tóm tắt chi tiết |
| `type` | enum | `['incoming', 'outgoing', 'internal']` → `DocumentType` enum |
| `department_id` *(additive)* | foreignId nullable | FK -> `departments.id`; phòng ban chủ trì (bắt buộc trong FormRequest) |
| `target_department_id` *(additive)* | foreignId nullable | FK -> `departments.id`, `nullOnDelete`; bắt buộc khi `type === internal` (khác `department_id` hoặc theo phòng nhận) |
| `confidentiality` | enum | `['normal', 'confidential', 'secret']` → `ConfidentialityLevel` enum |
| `status` | enum | `['draft', 'pending_approval', 'approved', 'rejected', 'archived']` → `DocumentStatus` enum |
| `issued_date` | date | Ngày ban hành/tiếp nhận |
| `deadline` | date nullable | Hạn xử lý (`after_or_equal:issued_date`) |
| `created_by` | foreignId | FK -> `users.id` (Văn thư tạo) |
| `approved_by` | foreignId nullable | FK -> `users.id` (Lãnh đạo duyệt/từ chối) |
| `approved_at` | timestamp nullable | Thời điểm duyệt/từ chối gần nhất |
| `approval_note` *(additive)* | text nullable | Ý kiến chỉ đạo khi duyệt hoặc lý do bắt buộc khi từ chối |
| `completed_at` *(additive)* | timestamp nullable | Thời điểm hoàn thành xử lý (`status = archived`) |
| `created_at`, `updated_at`, `deleted_at` | timestamp | Hỗ trợ `SoftDeletes` |

- **Quan hệ**: `belongsTo(Department::class, 'department_id')`, `belongsTo(Department::class, 'target_department_id')`, `belongsTo(User::class, 'created_by')`, `belongsTo(User::class, 'approved_by')`, `hasMany(DocumentAttachment::class)`, `hasMany(DocumentAssignment::class)`.
- **Query Scopes**: `scopeVisibleTo(Builder $query, User $user)` đồng bộ 100% logic với `DocumentPolicy::view` để danh sách văn bản chỉ trả về đúng tập tài nguyên người dùng được phép xem.

### 2.4 `document_attachments` → Model `App\Models\DocumentAttachment`

| Cột | Kiểu | Ràng buộc / Ghi chú |
|-----|------|---------------------|
| `id` | bigint PK | Khóa chính |
| `document_id` | foreignId | FK -> `documents.id`, `cascadeOnDelete` |
| `original_name` | string(255) | Tên tệp gốc đã làm sạch hiển thị cho người dùng |
| `storage_path` | string(255) | Đường dẫn tương đối trên disk riêng tư (`documents/YYYY/MM/{uuid}.{ext}`) |
| `mime_type` | string(100) | `application/pdf` hoặc `application/vnd.openxmlformats-officedocument.wordprocessingml.document` |
| `file_size` | unsignedBigInteger | Kích thước tính bằng byte |
| `file_hash` | string(64) | Mã băm `SHA-256` (64 ký tự hex) kiểm tra toàn vẹn |
| `uploaded_by` | foreignId | FK -> `users.id` |
| `created_at`, `updated_at` | timestamp | Chuẩn Laravel |

- **Quan hệ**: `belongsTo(Document::class)`, `belongsTo(User::class, 'uploaded_by')`.

### 2.5 `document_assignments` → Model `App\Models\DocumentAssignment`

| Cột | Kiểu | Ràng buộc / Ghi chú |
|-----|------|---------------------|
| `id` | bigint PK | Khóa chính |
| `document_id` | foreignId | FK -> `documents.id`, `cascadeOnDelete` |
| `user_id` | foreignId | FK -> `users.id`, `cascadeOnDelete` (Chuyên viên được giao) |
| `assigned_by` | foreignId | FK -> `users.id` (Lãnh đạo giao việc) |
| `permission` | enum | `['view', 'process', 'approve']`, default `'process'` khi giao xử lý |
| `instruction` | text nullable | Ý kiến chỉ đạo cụ thể cho chuyên viên |
| `status` *(additive)* | string(20) | Default `'pending'`: `'pending'`, `'in_progress'`, `'completed'` → `AssignmentStatus` enum |
| `progress_note` *(additive)* | text nullable | Báo cáo tiến độ/kết quả xử lý của chuyên viên |
| `completed_at` *(additive)* | timestamp nullable | Thời điểm chuyên viên đánh dấu hoàn thành |
| `is_read` | boolean | Default `false` |
| `read_at` | timestamp nullable | Thời điểm chuyên viên mở xem văn bản lần đầu |
| `created_at`, `updated_at` | timestamp | Ràng buộc `unique(['document_id', 'user_id'])` |

- **Quan hệ**: `belongsTo(Document::class)`, `belongsTo(User::class, 'user_id')`, `belongsTo(User::class, 'assigned_by')`.

### 2.6 `audit_logs` → Model `App\Models\AuditLog`

| Cột | Kiểu | Ràng buộc / Ghi chú |
|-----|------|---------------------|
| `id` | bigint PK | Khóa chính |
| `user_id` | foreignId nullable | FK -> `users.id`, `nullOnDelete` (nullable cho `LOGIN_FAILED` với email không tồn tại) |
| `actor_role` *(additive)* | string(20) nullable | Vai trò của tác nhân tại thời điểm thực hiện |
| `action` | string(50) | Mã sự kiện (VD: `LOGIN_SUCCESS`, `LOGIN_FAILED`, `ACCOUNT_TEMP_LOCKED`, `CREATE_DOC`, `SUBMIT_DOC`, `APPROVE_DOC`, `REJECT_DOC`, `ASSIGN_DOC`, `PROCESS_DOC`, `VIEW_DOC`, `UPLOAD_FILE`, `DOWNLOAD_FILE`, `FILE_INTEGRITY_FAILED`, `ACCESS_DENIED`, `USER_LOCKED`, `USER_UNLOCKED`) |
| `target_type` | string(100) nullable | Class Model đối tượng (VD: `App\Models\Document`) |
| `target_id` | unsignedBigInteger nullable | ID bản ghi đối tượng |
| `old_values` | json nullable | Trạng thái trước thay đổi |
| `new_values` | json nullable | Trạng thái sau thay đổi hoặc ngữ cảnh từ chối/lý do |
| `ip_address` | string(45) nullable | IPv4 / IPv6 |
| `user_agent` | text nullable | Chuỗi User-Agent trình duyệt |
| `created_at` | timestamp | `useCurrent()`; không có `updated_at` / `deleted_at` |

- **Ràng buộc bất biến**: `AuditLog` từ chối mọi thao tác `updating`, `deleting`, `forceDeleting` qua model boot events (`LogicException`).

---

## 3. Máy Trạng thái Văn bản (Document State Machine)

```text
  [draft] ──(clerk: submit)──► [pending_approval] ──(leader: approve + assign >=1 staff)──► [approved] ("Đang xử lý")
     ▲                                  │                                                        │
     │                                  ├──(leader: approve, 0 assignees)───────────────────────┼──► [archived] ("Hoàn thành")
     │                                  │                                                        ▲
     └──(clerk: edit & resubmit)── [rejected] ◄──(leader: reject + reason)                       │
                                                                                                 │
                                   (tất cả assignments có status = 'completed') ─────────────────┘
```

- **Quy tắc chuyển trạng thái**:
  1. `draft` / `rejected` → `pending_approval`: chỉ `clerk` thực hiện.
  2. `pending_approval` → `approved` (có ít nhất 1 `DocumentAssignment`) hoặc `archived` (0 `DocumentAssignment`, văn bản lưu/thông báo): chỉ `leader` thuộc `document.department_id`.
  3. `pending_approval` → `rejected`: chỉ `leader` thuộc `document.department_id`, bắt buộc có `approval_note`.
  4. `approved` → `archived`: tự động kích hoạt trong `DocumentWorkflowService` khi toàn bộ `document_assignments` trên văn bản đạt `status = completed` (đặt `completed_at = now()`).
  5. Mọi lượt chuyển trạng thái hoặc cập nhật chỉ đạo đều ghi nhận sự kiện tương ứng vào `audit_logs` kèm `old_values` và `new_values`.
