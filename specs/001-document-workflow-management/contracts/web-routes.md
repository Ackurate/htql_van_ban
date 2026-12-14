# Web Routes & MVC Contracts: Hệ thống Quản lý Văn bản & Điều hành

**Feature**: `001-document-workflow-management` | **Date**: 2026-12-14

Tất cả route nghiệp vụ chạy trên stack `web` (CSRF protection, encrypted session cookie, middleware `auth` + `active` kiểm tra `user.is_active`). Mọi hành động trên tài nguyên cụ thể đều gọi `DocumentPolicy` / `AuditLogPolicy` ở tầng Controller trước khi xử lý; từ chối quyền trả về HTTP `403 Forbidden` và ghi sự kiện `ACCESS_DENIED` vào `audit_logs`.

## 1. Authentication & Session Routes (Laravel Breeze Hardened)

| Method & URI | Controller / Action | Middleware | Hành vi & Kiểm soát Bảo mật |
|---|---|---|---|
| `GET /login`, `POST /login` | `AuthenticatedSessionController` | `guest` | Xác thực qua `LoginRequest`: giới hạn `AUTH_MAX_LOGIN_ATTEMPTS` (mặc định 5 lần / 15 phút), từ chối nếu `is_active === false`, ghi `LOGIN_SUCCESS` / `LOGIN_FAILED` / `ACCOUNT_TEMP_LOCKED` / `LOGIN_BLOCKED_INACTIVE`. |
| `POST /logout` | `AuthenticatedSessionController@destroy` | `auth` | Hủy session, regenerate CSRF token, ghi `LOGOUT` vào `AuditLog`. |
| `GET /register`, `POST /register` | *(Disabled / Redirect)* | - | Tắt tự đăng ký công khai trên hệ thống nội bộ; tài khoản do Quản trị viên cấp. |
| `GET /dashboard` | `DashboardController@index` | `auth`, `active` | Điều hướng/hiển thị thống kê theo vai trò (`clerk`, `leader`, `staff`, `admin`) và các văn bản trong phạm vi `visibleTo($user)`. |

## 2. Document & Attachment Routes (`DocumentController`)

| Method & URI | Route Name | Policy Gate | FormRequest / Validation | Kết quả & Audit Log |
|---|---|---|---|---|
| `GET /documents` | `documents.index` | `DocumentPolicy::viewAny` | Filter query (`type`, `status`, `confidentiality`, `department_id`, `q`) | Danh sách văn bản lọc qua `Document::visibleTo($user)`; `admin` mặc định trả `403` hoặc không truy cập nghiệp vụ. |
| `GET /documents/create` | `documents.create` | `DocumentPolicy::create` | - | Form Blade tạo văn bản (chỉ `clerk`). |
| `POST /documents` | `documents.store` | `DocumentPolicy::create` | `StoreDocumentRequest` (`document_number` unique, `title`, `type`, `department_id`, `target_department_id` required if `internal`, `confidentiality`, `issued_date`, `deadline`, `attachments.*` PDF/DOCX max size + magic-byte check) | Tạo văn bản (`draft` hoặc `pending_approval` nếu chọn gửi ngay), lưu tệp vào `storage/app/private` kèm `SHA-256`, ghi `CREATE_DOC` + `UPLOAD_FILE`. |
| `GET /documents/{document}` | `documents.show` | `DocumentPolicy::view` | Route Model Binding | Chi tiết văn bản, danh sách tệp, lịch sử chỉ đạo & phân công. Đánh dấu `is_read` nếu là `staff` được giao. Ghi `VIEW_DOC`. |
| `GET /documents/{document}/edit` | `documents.edit` | `DocumentPolicy::update` | Route Model Binding | Chỉ `clerk` khi `status` là `draft` hoặc `rejected`. |
| `PUT /documents/{document}` | `documents.update` | `DocumentPolicy::update` | `UpdateDocumentRequest` | Cập nhật thông tin/thêm tệp mới, ghi `UPDATE_DOC` (`old_values`/`new_values`). |
| `DELETE /documents/{document}` | `documents.destroy` | `DocumentPolicy::delete` | Route Model Binding | Soft-delete văn bản (chỉ `clerk` khi `draft`/`rejected`), ghi `DELETE_DOC`. |
| `POST /documents/{document}/submit` | `documents.submit` | `DocumentPolicy::submit` | - | Chuyển `draft`/`rejected` → `pending_approval`, ghi `SUBMIT_DOC`. |
| `GET /documents/{document}/attachments/{attachment}/download` | `documents.attachments.download` | `DocumentPolicy::downloadAttachment` | Kiểm tra `$attachment->document_id === $document->id` (nếu lệch trả `404`) | Đối chiếu `SHA-256`, ghi `DOWNLOAD_FILE` (hoặc `FILE_INTEGRITY_FAILED` nếu sai lệch), trả về `StreamedResponse` với `X-Content-Type-Options: nosniff`. |

## 3. Approval, Assignment & Processing Routes (`DocumentWorkflowController`)

| Method & URI | Route Name | Policy Gate | FormRequest / Validation | Kết quả & Audit Log |
|---|---|---|---|---|
| `GET /approvals` | `approvals.index` | `DocumentPolicy::viewApprovalQueue` | - | Danh sách `pending_approval` thuộc `department_id` của `leader`. |
| `POST /documents/{document}/approve` | `documents.approve` | `DocumentPolicy::approve` | `ApproveDocumentRequest` (`approval_note` nullable/string, `assignee_ids` array of active `staff` IDs, `instruction` nullable) | Duyệt văn bản: tạo `DocumentAssignment` nếu có `assignee_ids` (trạng thái `approved`), hoặc chuyển thẳng `archived` nếu không giao ai; ghi `APPROVE_DOC` + `ASSIGN_DOC`. |
| `POST /documents/{document}/reject` | `documents.reject` | `DocumentPolicy::reject` | `RejectDocumentRequest` (`approval_note` required) | Chuyển sang `rejected`, lưu `approval_note`, ghi `REJECT_DOC`. |
| `POST /documents/{document}/assignments/{assignment}/progress` | `documents.assignments.progress` | `DocumentPolicy::process` (và `$assignment->user_id === $user->id`, `$assignment->document_id === $document->id`) | `UpdateAssignmentProgressRequest` (`status` in `in_progress,completed`, `progress_note` required when `completed`) | Cập nhật tiến độ cá nhân; nếu toàn bộ assignment của văn bản đã `completed` thì chuyển văn bản sang `archived` (`completed_at = now()`), ghi `PROCESS_DOC`. |

## 4. Admin Governance Routes (`Admin\UserController`, `Admin\DepartmentController`, `Admin\AuditLogController`)

Tất cả route nhóm `/admin/*` gắn middleware `auth`, `active`, `role:admin` (chỉ vai trò `admin`; vai trò khác nhận `403` + ghi `ACCESS_DENIED`).

| Method & URI | Route Name | Policy / Guard | Validation | Kết quả & Audit Log |
|---|---|---|---|---|
| `GET /admin/audit-logs` | `admin.audit-logs.index` | `AuditLogPolicy::viewAny` | Filter (`user_id`, `action`, `actor_role`, `from_date`, `to_date`) | Hiển thị phân trang nhật ký bất biến (KHÔNG có route `edit`/`update`/`destroy`). |
| `GET /admin/users`, `POST /admin/users`, `PUT /admin/users/{user}` | `admin.users.*` | `role:admin` | `StoreUserRequest` / `UpdateUserRequest` (`role`, `department_id`, `is_active`) | Quản lý tài khoản, vai trò RBAC, phòng ban; ghi `CREATE_USER` / `UPDATE_USER`. |
| `POST /admin/users/{user}/lock` | `admin.users.lock` | `role:admin` (+ chặn tự khóa chính mình) | `LockUserRequest` (`locked_reason` required) | Đặt `is_active = false`, `locked_at = now()`, xóa session hoạt động của user đó, ghi `USER_LOCKED`. |
| `POST /admin/users/{user}/unlock` | `admin.users.unlock` | `role:admin` | - | Đặt `is_active = true`, xóa `locked_at`/`locked_reason` + xóa rate-limiter, ghi `USER_UNLOCKED`. |
| `GET /admin/departments`, `POST /admin/departments`, `PUT /admin/departments/{department}` | `admin.departments.*` | `role:admin` | `StoreDepartmentRequest` / `UpdateDepartmentRequest` | Quản lý danh mục phòng ban, ghi `CREATE_DEPARTMENT` / `UPDATE_DEPARTMENT`. |
