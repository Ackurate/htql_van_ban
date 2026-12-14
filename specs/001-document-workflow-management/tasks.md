---

description: "Actionable, dependency-ordered task list for Hệ thống Quản lý Văn bản & Điều hành theo Phòng ban"
---

# Tasks: Hệ thống Quản lý Văn bản & Điều hành theo Phòng ban

**Input**: Design documents from `specs/001-document-workflow-management/`
**Prerequisites**: `plan.md`, `spec.md`, `research.md`, `data-model.md`, `contracts/web-routes.md`, `quickstart.md`

**Tests**: Bắt buộc theo Hiến pháp dự án (`.specify/memory/constitution.md`): mọi tính năng liên quan đến văn bản, RBAC, chống IDOR, tệp riêng tư MIME/SHA-256 và Audit Log bất biến phải có Feature/Unit Tests kiểm chứng.

**Organization**: Các tác vụ được tổ chức theo từng User Story (`[US1]`–`[US4]`) để có thể triển khai và kiểm thử độc lập sau khi hoàn tất nền tảng ở Phase 1–2.

## Format: `[ID] [P?] [Story] Description`

- **[P]**: Có thể thực hiện song song (khác tệp, không phụ thuộc tác vụ chưa hoàn thành)
- **[Story]**: Gắn với User Story tương ứng (`US1`, `US2`, `US3`, `US4`)

---

## Phase 1: Setup (Shared Infrastructure)

**Purpose**: Chuẩn hóa cấu hình `.env`, Enums miền nghiệp vụ và các migration cộng thêm trên nền 6 bảng CSDL hiện có.

- [X] T001 Create document & auth-lockout configuration in `config/document.php` and add `DOCUMENT_MAX_FILE_SIZE_KB`, `DOCUMENT_ALLOWED_MIMES`, `DOCUMENT_STORAGE_DISK`, `AUTH_MAX_LOGIN_ATTEMPTS`, `AUTH_LOCKOUT_SECONDS` to `.env.example` and `.env`
- [X] T002 [P] Create PHP Backed Enums (`UserRole`, `DocumentType`, `ConfidentialityLevel`, `DocumentStatus`, `AssignmentPermission`, `AssignmentStatus`) in `app/Enums/UserRole.php`, `app/Enums/DocumentType.php`, `app/Enums/ConfidentialityLevel.php`, `app/Enums/DocumentStatus.php`, `app/Enums/AssignmentPermission.php`, and `app/Enums/AssignmentStatus.php`
- [X] T003 [P] Create SQLite/MySQL-compatible additive migrations extending the 6 existing tables (`departments.is_active`, `users.locked_at`, `users.locked_reason`, `documents.department_id`, `documents.target_department_id`, `documents.approval_note`, `documents.completed_at`, `document_assignments.status`, `document_assignments.progress_note`, `document_assignments.completed_at`, `audit_logs.actor_role` per `data-model.md`) in `database/migrations/`

---

## Phase 2: Foundational (Blocking Prerequisites)

**Purpose**: Xây dựng Eloquent Models, `AuditLogService`, `DocumentPolicy`/`AuditLogPolicy`, middleware bảo vệ và gia cố Laravel Breeze trước khi triển khai các User Story.

**⚠️ CRITICAL**: Không bắt đầu các Phase User Story trước khi hoàn thành Phase 2.

- [X] T004 [P] Implement `Department` Eloquent model (`Department.code`, `Department.name`, `Department.is_active` per `data-model.md`) with `users`, `documents`, and `incomingInternalDocuments` relationships in `app/Models/Department.php`
- [X] T005 [P] Update `User` Eloquent model (`User.department_id`, `User.name`, `User.email`, `User.password`, `User.role`, `User.is_active`, `User.locked_at`, `User.locked_reason` per `data-model.md`) with role/status helpers and relationships in `app/Models/User.php`
- [X] T006 [P] Implement immutable `AuditLog` Eloquent model (`AuditLog.user_id`, `AuditLog.actor_role`, `AuditLog.action`, `AuditLog.target_type`, `AuditLog.target_id`, `AuditLog.old_values`, `AuditLog.new_values`, `AuditLog.ip_address`, `AuditLog.user_agent`, `AuditLog.created_at` per `data-model.md`) blocking `updating`, `deleting`, and `forceDeleting` with `LogicException` in `app/Models/AuditLog.php`
- [X] T007 [P] Implement `Document` Eloquent model (`Document.document_number`, `Document.title`, `Document.summary`, `Document.type`, `Document.department_id`, `Document.target_department_id`, `Document.confidentiality`, `Document.status`, `Document.issued_date`, `Document.deadline`, `Document.created_by`, `Document.approved_by`, `Document.approved_at`, `Document.approval_note`, `Document.completed_at` per `data-model.md`) with `SoftDeletes`, relationships, and `scopeVisibleTo` in `app/Models/Document.php`
- [X] T008 [P] Implement `DocumentAttachment` Eloquent model (`DocumentAttachment.document_id`, `DocumentAttachment.original_name`, `DocumentAttachment.storage_path`, `DocumentAttachment.mime_type`, `DocumentAttachment.file_size`, `DocumentAttachment.file_hash`, `DocumentAttachment.uploaded_by` per `data-model.md`) in `app/Models/DocumentAttachment.php`
- [X] T009 [P] Implement `DocumentAssignment` Eloquent model (`DocumentAssignment.document_id`, `DocumentAssignment.user_id`, `DocumentAssignment.assigned_by`, `DocumentAssignment.permission`, `DocumentAssignment.instruction`, `DocumentAssignment.status`, `DocumentAssignment.progress_note`, `DocumentAssignment.completed_at`, `DocumentAssignment.is_read`, `DocumentAssignment.read_at` per `data-model.md`) in `app/Models/DocumentAssignment.php`
- [X] T010 Implement `AuditLogService` for centralized append-only logging (`AuditLog.user_id`, `AuditLog.actor_role`, `AuditLog.action`, `AuditLog.target_type`, `AuditLog.target_id`, `AuditLog.old_values`, `AuditLog.new_values`, `AuditLog.ip_address`, `AuditLog.user_agent` per `data-model.md`) in `app/Services/AuditLogService.php` (depends on T006)
- [X] T011 [P] Implement `EnsureRole` and `EnsureUserIsActive` middleware (immediately invalidating sessions for locked accounts) in `app/Http/Middleware/EnsureRole.php` and `app/Http/Middleware/EnsureUserIsActive.php`, and register aliases in `bootstrap/app.php`
- [X] T012 [P] Implement `DocumentPolicy` and `AuditLogPolicy` enforcing RBAC (`admin`, `clerk`, `leader`, `staff`), department boundaries, confidentiality tiers (`normal`, `confidential`, `secret`), and anti-IDOR checks in `app/Policies/DocumentPolicy.php` and `app/Policies/AuditLogPolicy.php`, and register policies in `app/Providers/AppServiceProvider.php`
- [X] T013 Harden Laravel Breeze authentication: enforce `is_active` check and configurable 5-attempt/15-minute `RateLimiter` in `app/Http/Requests/Auth/LoginRequest.php`, log auth events via `app/Listeners/LogAuthenticationEvents.php` registered in `app/Providers/AppServiceProvider.php`, disable public `/register` routes in `routes/auth.php`, and log `ACCESS_DENIED` on `AuthorizationException` in `bootstrap/app.php`
- [X] T014 [P] Create `DepartmentFactory`, `DocumentFactory`, update `UserFactory` in `database/factories/DepartmentFactory.php`, `database/factories/DocumentFactory.php`, `database/factories/UserFactory.php`, and add baseline departments & 4-role sample accounts in `database/seeders/DatabaseSeeder.php`
- [X] T015 [P] Implement `DashboardController` and role-aware navigation & dashboard views in `app/Http/Controllers/DashboardController.php`, `resources/views/layouts/navigation.blade.php`, `resources/views/dashboard.blade.php`, and `routes/web.php`

**Checkpoint**: Nền tảng CSDL, Eloquent Models, Policies, AuditLogService và Breeze auth hardening đã sẵn sàng — các User Story có thể triển khai độc lập.

---

## Phase 3: User Story 1 - Tiếp nhận, Tạo mới Văn bản và Đính kèm Tệp An toàn (Priority: P1) 🎯 MVP

**Goal**: Văn thư (`clerk`) tiếp nhận/tạo mới văn bản đến, đi, nội bộ theo phòng ban, phân loại độ mật (`normal`, `confidential`, `secret`), đính kèm tệp PDF/DOCX lưu an toàn trong `storage/app/private` kèm mã băm `SHA-256`, gửi trình duyệt và xem/tải tệp theo Policy.

**Independent Test**: Đăng nhập với vai trò `clerk`, tạo văn bản kèm PDF/DOCX hợp lệ, xác minh tệp nằm trong `storage/app/private` với `file_hash` SHA-256, thử tải lên tệp giả mạo định dạng để xác nhận bị từ chối `422`, gửi trình duyệt và kiểm tra văn bản `secret` khóa tải tệp đối với Văn thư sau khi trình duyệt.

### Tests for User Story 1

> **NOTE: Write these tests FIRST, ensure they FAIL before implementation**

- [X] T016 [P] [US1] Write unit tests for server-side MIME + PDF/DOCX magic-byte validation, UUID path generation in `storage/app/private`, `SHA-256` calculation, and integrity mismatch detection in `tests/Unit/AttachmentStorageServiceTest.php`
- [X] T017 [P] [US1] Write feature tests for `clerk` document creation/editing/submission, spoofed extension rejection, stream download headers (`X-Content-Type-Options: nosniff`), and post-submit `secret` file download restriction in `tests/Feature/AttachmentSecurityAndIntegrityTest.php`

### Implementation for User Story 1

- [X] T018 [US1] Implement `AttachmentStorageService` (server-side `finfo` MIME + PDF/DOCX magic-byte verification, UUID storage on `local` disk `storage/app/private`, `SHA-256` generation into `DocumentAttachment.file_hash` and verification on read, populating `DocumentAttachment.original_name`, `DocumentAttachment.storage_path`, `DocumentAttachment.mime_type`, `DocumentAttachment.file_size`, `DocumentAttachment.uploaded_by` per `data-model.md`) in `app/Services/AttachmentStorageService.php`
- [X] T019 [P] [US1] Create `StoreDocumentRequest` and `UpdateDocumentRequest` validating `Document.document_number`, `Document.title`, `Document.summary`, `Document.type`, `Document.department_id`, `Document.target_department_id`, `Document.confidentiality`, `Document.issued_date`, `Document.deadline`, and `attachments.*` per `data-model.md` and `config/document.php` in `app/Http/Requests/StoreDocumentRequest.php` and `app/Http/Requests/UpdateDocumentRequest.php`
- [X] T020 [US1] Implement `DocumentController` (`index`, `create`, `store`, `show`, `edit`, `update`, `destroy`, `submit`, and `downloadAttachment` verifying `DocumentAttachment.document_id` matches `Document.id`, authorizing via `DocumentPolicy`, verifying `SHA-256`, logging via `AuditLogService`, and returning `StreamedResponse`) in `app/Http/Controllers/DocumentController.php` and register routes in `routes/web.php`
- [X] T021 [P] [US1] Create Blade views for document list, creation, editing, and detail/attachment download in `resources/views/documents/index.blade.php`, `resources/views/documents/create.blade.php`, `resources/views/documents/edit.blade.php`, and `resources/views/documents/show.blade.php`

**Checkpoint**: MVP User Story 1 hoàn chỉnh và có thể kiểm thử độc lập (Văn thư tạo, đính kèm an toàn, trình duyệt, tải stream response).

---

## Phase 4: User Story 2 - Phê duyệt, Từ chối kèm Ý kiến Chỉ đạo và Giao Xử lý (Priority: P2)

**Goal**: Lãnh đạo (`leader`) xem hàng chờ phê duyệt thuộc phòng ban mình quản lý, phê duyệt (kèm ý kiến chỉ đạo và phân công chuyên viên cụ thể) hoặc từ chối kèm lý do bắt buộc để trả về Văn thư.

**Independent Test**: Đăng nhập với vai trò `leader` Phòng Ban A, xác nhận `/approvals` chỉ hiển thị văn bản `pending_approval` của Phòng Ban A, thực hiện phê duyệt + giao chuyên viên, phê duyệt văn bản thông báo không giao chuyên viên (chuyển thẳng `archived`), và từ chối kèm lý do bắt buộc, đồng thời kiểm tra bị chặn `403` với văn bản Phòng Ban B.

### Tests for User Story 2

- [X] T022 [P] [US2] Write feature tests for leader approval queue department isolation, approve with multi-staff assignments (`approved`), approve without assignees (`archived`), reject requiring `approval_note` (`rejected`), and cross-department `403` + `ACCESS_DENIED` audit log in `tests/Feature/DocumentApprovalAndAssignmentTest.php`

### Implementation for User Story 2

- [X] T023 [P] [US2] Create `ApproveDocumentRequest` and `RejectDocumentRequest` validating `Document.approval_note`, `DocumentAssignment.user_id`, `DocumentAssignment.permission`, and `DocumentAssignment.instruction` per `data-model.md` in `app/Http/Requests/ApproveDocumentRequest.php` and `app/Http/Requests/RejectDocumentRequest.php`
- [X] T024 [US2] Implement `DocumentWorkflowService` methods (`submit`, `approve`, `reject`) updating `Document.status`, `Document.approved_by`, `Document.approved_at`, `Document.approval_note`, `Document.completed_at` and creating `DocumentAssignment` records (`DocumentAssignment.document_id`, `DocumentAssignment.user_id`, `DocumentAssignment.assigned_by`, `DocumentAssignment.status` per `data-model.md`) with `AuditLogService` entries in `app/Services/DocumentWorkflowService.php`
- [X] T025 [US2] Implement `DocumentWorkflowController` (`approvals`, `approve`, `reject`) in `app/Http/Controllers/DocumentWorkflowController.php`, register routes in `routes/web.php`, create `resources/views/approvals/index.blade.php`, and add approval/rejection UI controls to `resources/views/documents/show.blade.php`

**Checkpoint**: User Story 1 và User Story 2 vận hành trơn tru và độc lập.

---

## Phase 5: User Story 3 - Xem và Xử lý Văn bản theo Phòng ban & Phân công Đích danh (Priority: P3)

**Goal**: Chuyên viên (`staff`) chỉ xem, tải tệp và cập nhật tiến độ xử lý đối với văn bản `normal` thuộc phòng ban mình (bao gồm `internal` gửi đến phòng mình) hoặc văn bản ở mọi độ mật được giao đích danh; mọi truy cập trái phép hoặc tráo ID đều bị chặn `403` và ghi vào `AuditLog`.

**Independent Test**: Tạo 2 Chuyên viên ở 2 phòng ban và văn bản ở 3 mức độ mật (`normal`, `confidential`, `secret`); xác nhận Chuyên viên chỉ xem/tải/cập nhật được đúng phạm vi, toàn bộ truy cập chéo phòng hoặc chưa phân công ở `confidential`/`secret` trả `403` kèm `ACCESS_DENIED` audit log, và khi mọi người được giao đánh dấu hoàn thành thì văn bản tự chuyển `archived`.

### Tests for User Story 3

- [X] T026 [P] [US3] Write comprehensive RBAC & anti-IDOR feature tests covering all 4 roles (`admin`, `clerk`, `leader`, `staff`), cross-department access denial, `confidential`/`secret` isolation for unassigned department staff, mismatched `{document}/{attachment}` ID pairs (`404`/`403`), assignment completion auto-archiving, and `ACCESS_DENIED` audit logging in `tests/Feature/DocumentAuthorizationIdorTest.php`

### Implementation for User Story 3

- [X] T027 [P] [US3] Create `UpdateAssignmentProgressRequest` validating `DocumentAssignment.status` and `DocumentAssignment.progress_note` per `data-model.md` in `app/Http/Requests/UpdateAssignmentProgressRequest.php`
- [X] T028 [US3] Extend `DocumentWorkflowService` and `DocumentWorkflowController` (`updateProgress`) to record `DocumentAssignment.progress_note`, `DocumentAssignment.completed_at`, auto-transition `Document.status` to `archived` (`Document.completed_at` per `data-model.md`) when all assignees complete, and update `DocumentController::show` to mark `DocumentAssignment.is_read` and `DocumentAssignment.read_at` on first view in `app/Services/DocumentWorkflowService.php`, `app/Http/Controllers/DocumentWorkflowController.php`, and `app/Http/Controllers/DocumentController.php`
- [X] T029 [US3] Add assignment progress update form, read/completion status badges, and department/assignment filters in `resources/views/documents/show.blade.php` and `resources/views/documents/index.blade.php`, and register `documents.assignments.progress` route in `routes/web.php`

**Checkpoint**: Toàn bộ luồng phân quyền chống IDOR và xử lý văn bản theo phòng ban/phân công đã hoàn tất và được kiểm chứng.

---

## Phase 6: User Story 4 - Giám sát Nhật ký Hoạt động (Audit Log) và Khóa Tài khoản Bất thường (Priority: P4)

**Goal**: Quản trị viên (`admin`) theo dõi/lọc toàn bộ `Audit Log` bất biến, quản lý phòng ban & người dùng (vai trò, phòng ban), và khóa/mở khóa tài khoản bất thường (ngắt phiên tức thì), kết hợp khóa tạm thời tự động sau 5 lần đăng nhập thất bại trong 15 phút.

**Independent Test**: Đăng nhập `admin`, lọc `/admin/audit-logs` theo sự kiện/tác nhân/thời gian, xác minh model & route không cho sửa/xóa log, khóa một tài khoản đang có phiên đăng nhập hoạt động và xác nhận phiên đó bị đăng xuất ngay ở request tiếp theo, đồng thời kiểm chứng brute-force 5 lần sai khóa tạm thời 15 phút và ghi `ACCOUNT_TEMP_LOCKED`.

### Tests for User Story 4

- [X] T030 [P] [US4] Write unit tests verifying `AuditLog` immutability (`LogicException` thrown on `update`, `delete`, `forceDelete`) in `tests/Unit/AuditLogImmutabilityTest.php`
- [X] T031 [P] [US4] Write feature tests for `admin` audit log filtering, non-admin blocking on `/admin/*`, user lock/unlock with immediate active-session invalidation, department CRUD, and 5-attempt/15-minute failed login lockout + audit logging in `tests/Feature/AdminAuditLogAndUserLockTest.php` and `tests/Feature/AuthSecurityAndLockoutTest.php`

### Implementation for User Story 4

- [X] T032 [P] [US4] Create Admin FormRequests (`StoreUserRequest`, `UpdateUserRequest`, `LockUserRequest`, `StoreDepartmentRequest`, `UpdateDepartmentRequest`) validating `User.name`, `User.email`, `User.password`, `User.role`, `User.department_id`, `User.is_active`, `User.locked_reason` and `Department.code`, `Department.name`, `Department.is_active` per `data-model.md` in `app/Http/Requests/Admin/`
- [X] T033 [P] [US4] Implement `Admin\AuditLogController` (read-only `index` with filters), `Admin\UserController` (CRUD + `lock` setting `User.is_active = false`, `User.locked_at`, `User.locked_reason` & purging active DB sessions + `unlock` clearing `RateLimiter`), and `Admin\DepartmentController` (`index`, `store`, `update`) logging all changes via `AuditLogService` in `app/Http/Controllers/Admin/AuditLogController.php`, `app/Http/Controllers/Admin/UserController.php`, and `app/Http/Controllers/Admin/DepartmentController.php`, and register `/admin/*` routes with `role:admin` middleware in `routes/web.php`
- [X] T034 [P] [US4] Create Admin Blade views for audit log viewer, user list/create/edit/lock modal, and department management in `resources/views/admin/audit-logs/index.blade.php`, `resources/views/admin/users/index.blade.php`, `resources/views/admin/users/create.blade.php`, `resources/views/admin/users/edit.blade.php`, and `resources/views/admin/departments/index.blade.php`

**Checkpoint**: Cả 4 User Story đều hoàn chỉnh, bảo mật và kiểm thử độc lập thành công.

---

## Phase 7: Polish & Cross-Cutting Concerns

**Purpose**: Chuẩn bị đóng gói Docker triển khai AWS EC2 theo cấu hình `.env`, rà soát chất lượng mã nguồn và chạy toàn bộ kịch bản kiểm chứng.

- [X] T035 [P] Add Docker & Nginx deployment configuration (`Dockerfile`, `docker/nginx/default.conf`, `docker-compose.yml`, `.dockerignore`) configured purely via `.env` with persistent volume mount for `storage/app/private` in repository root
- [X] T036 Run full verification suite (`php artisan test`, `vendor/bin/pint --test`, `npm run build`) and execute end-to-end validation steps in `specs/001-document-workflow-management/quickstart.md`

---

## Dependencies & Execution Order

### Phase Dependencies

- **Setup (Phase 1)**: Bắt đầu ngay — tạo config, Enums, additive migrations.
- **Foundational (Phase 2)**: Phụ thuộc Phase 1 — **CHẶN toàn bộ Phase 3–6** cho đến khi Models, `AuditLogService`, `DocumentPolicy`, middleware và Breeze hardening hoàn tất.
- **User Stories (Phase 3 → Phase 6)**: Đều phụ thuộc Phase 2. Có thể chạy tuần tự theo độ ưu tiên (`US1` → `US2` → `US3` → `US4`) hoặc song song sau Phase 2 (lưu ý `US2`/`US3` tái sử dụng `documents/show.blade.php` và `DocumentWorkflowService` nên cần điều phối khi gộp UI).
- **Polish (Phase 7)**: Chạy sau khi các User Story mong muốn đã hoàn tất.

### User Story Dependencies

- **US1 (P1)**: Độc lập sau Phase 2 — mang lại MVP tiếp nhận, lưu trữ riêng tư `SHA-256`, trình duyệt và tải stream response.
- **US2 (P2)**: Phụ thuộc Phase 2 và tái sử dụng bản ghi `Document` từ US1 (`documents/show.blade.php`) để duyệt/từ chối/giao xử lý.
- **US3 (P3)**: Phụ thuộc Phase 2 và hoàn thiện vòng đời phân công từ US2 (`DocumentAssignment` progress & auto-archive) cùng bộ kiểm thử chống IDOR toàn diện.
- **US4 (P4)**: Độc lập sau Phase 2 — đọc `audit_logs` do Phase 2 + US1–US3 tạo ra và quản trị người dùng/phòng ban.

### Parallel Opportunities

- **Phase 1**: `T002` và `T003` chạy song song sau/cùng `T001`.
- **Phase 2**: Tất cả 6 Models (`T004`–`T009`) chạy song song hoàn toàn; `T011`, `T012`, `T014`, `T015` chạy song song sau khi có Models cơ bản (`T004`–`T009`).
- **Phase 3 (US1)**: `T016` và `T017` (tests) chạy song song; `T019` và `T021` chạy song song với/sau `T018`.
- **Phase 6 (US4)**: `T030` và `T031` (tests) chạy song song; `T032`, `T033`, `T034` chia theo file nên có thể song song hóa cao.

---

## Parallel Example: User Story 1

```bash
# Chạy song song 2 tác vụ viết test trước cho US1:
Task: "T016 [P] [US1] Unit test AttachmentStorageService in tests/Unit/AttachmentStorageServiceTest.php"
Task: "T017 [P] [US1] Feature test attachment security & SHA-256 in tests/Feature/AttachmentSecurityAndIntegrityTest.php"

# Chạy song song FormRequest và Blade views sau khi chốt hợp đồng dữ liệu:
Task: "T019 [P] [US1] StoreDocumentRequest & UpdateDocumentRequest in app/Http/Requests/"
Task: "T021 [P] [US1] Document Blade views in resources/views/documents/"
```

---

## Implementation Strategy

### MVP First (User Story 1 Only)

1. Hoàn thành **Phase 1 (Setup)** + **Phase 2 (Foundational)**.
2. Hoàn thành **Phase 3 (User Story 1)** (`T016`–`T021`).
3. **STOP and VALIDATE**: Chạy `php artisan test --filter=Attachment` để kiểm chứng Văn thư tạo văn bản, kiểm tra MIME/magic bytes, lưu `storage/app/private` với `SHA-256`, và tải qua stream response có Policy bảo vệ.

### Incremental Delivery

1. Setup + Foundational → Nền tảng MVC, Policy chống IDOR, AuditLogService sẵn sàng.
2. Thêm US1 → MVP tiếp nhận & lưu trữ an toàn.
3. Thêm US2 → Phê duyệt, từ chối và giao việc của Lãnh đạo.
4. Thêm US3 → Chuyên viên xử lý đúng phạm vi phòng ban/phân công + bộ test IDOR đầy đủ.
5. Thêm US4 → Quản trị viên giám sát Audit Log bất biến & khóa tài khoản bất thường.
6. Polish → Đóng gói Docker chuẩn `.env` sẵn sàng AWS EC2 và kiểm chứng toàn bộ `quickstart.md`.
