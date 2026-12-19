# Hệ thống Quản lý Văn bản Nội bộ — VLUTE

Ứng dụng web quản lý văn bản đến, văn bản đi và văn bản nội bộ trong phạm vi **Trường Đại học Công nghệ Kỹ thuật Vĩnh Long** (*Vinh Long University of Technology and Engineering — **VLUTE***), xây dựng trên nền tảng **Laravel 13** (MVC + Blade + Laravel Breeze + Tailwind CSS) theo định hướng **Security-First**.

## Giao diện & Nhận diện thương hiệu VLUTE

- **Bảng màu**: Đồng bộ theo **VLUTE Design System** (`htql.vlute.edu.vn`) với tông xanh lục bảo (`#0B6E4F`) và xanh xám (`#23475D`) trên nền sáng `#F5F7F8`, kèm chế độ Tối (Dark Mode) đạt chuẩn tương phản WCAG AA.
- **Kiểu chữ**: `Be Vietnam Pro` (`pdt.vlute.edu.vn`) cho giao diện tiếng Việt, kết hợp `IBM Plex Mono` cho số hiệu văn bản, mã đơn vị, ngày tháng và mã băm SHA-256.
- **Logo & Thông tin Trường**: Sử dụng logo chính thức của VLUTE lưu cục bộ tại `public/images/vlute-logo.png` (tối ưu `192×192`, `47 KB`) và nút chuyển chế độ Sáng/Tối dạng biểu tượng cố định ở góc phải thanh tiêu đề.
- **Mức độ bảo mật & trạng thái**: Tách rõ màu trạng thái `Đang xử lý` (`info` — xanh dương) và `Hoàn thành` (`positive` — xanh lục); phân mức bảo mật văn bản gồm **Thường** (`normal`), **Hạn chế** (`confidential`) và **Mật** (`secret`).

## Tính năng & Kiểm soát Bảo mật chính

- **Phân quyền RBAC 4 vai trò**:
  - `admin` (**Quản trị hệ thống**): Quản lý tài khoản, đơn vị trực thuộc (Khoa, Phòng, Trung tâm), khóa/mở khóa tài khoản (ngắt session tức thì) và giám sát nhật ký kiểm toán bất biến; không truy cập dữ liệu văn bản nghiệp vụ mặc định.
  - `clerk` (**Văn thư Trường**): Tiếp nhận, tạo, chỉnh sửa, trình duyệt văn bản; bị chặn tải tệp đính kèm độ mật `secret` (**Mật**) sau khi văn bản đã trình duyệt.
  - `leader` (**Lãnh đạo đơn vị**): Xem hàng chờ duyệt thuộc đơn vị mình, phê duyệt (kèm ý kiến chỉ đạo và phân công cán bộ / giảng viên) hoặc từ chối (bắt buộc nhập lý do).
  - `staff` (**Cán bộ / Giảng viên**): Xem/tải văn bản `normal` (**Thường**) thuộc đơn vị hoặc văn bản mọi độ mật (`normal`, `confidential`, `secret`) được giao đích danh, cập nhật tiến độ xử lý; văn bản tự động chuyển `archived` (Hoàn thành) khi mọi người được giao hoàn tất.
- **Chống IDOR tập trung qua Laravel Policy**: Mọi thao tác xem, sửa, xóa, trình duyệt, phê duyệt, cập nhật tiến độ và tải tệp đều kiểm tra qua `DocumentPolicy`, `AuditLogPolicy` và đối chiếu khớp cặp `{document}/{attachment}` / `{document}/{assignment}`.
- **Lưu trữ tệp đính kèm riêng tư & Toàn vẹn SHA-256**:
  - Tệp PDF/DOCX lưu trong `storage/app/private` (không phơi bày ra `public/`) với đường dẫn UUID.
  - Kiểm tra mở rộng, MIME thực tế phía server (`finfo`), magic bytes PDF (`%PDF-`) và cấu trúc OOXML DOCX (`[Content_Types].xml`, `word/document.xml`).
  - Lưu và đối chiếu mã băm `SHA-256` trước khi trả `StreamedResponse` kèm header `X-Content-Type-Options: nosniff` và `Cache-Control: no-store, private`.
- **Audit Log bất biến**: Ghi vết đầy đủ đăng nhập/đăng xuất, khóa tài khoản, nghiệp vụ văn bản/tệp và `ACCESS_DENIED` (`403`); model `AuditLog` chặn mọi thao tác sửa/xóa ở tầng ứng dụng và không cung cấp route chỉnh sửa/xóa.
- **Gia cố xác thực**: Tắt tự đăng ký công khai (`/register` trả `404`), khóa tạm thời sau số lần đăng nhập sai cấu hình qua `.env` (mặc định 5 lần / 15 phút).

---

## Yêu cầu môi trường

- **PHP** `>= 8.3` với các extension: `pdo_sqlite` / `pdo_mysql`, `fileinfo`, `mbstring`, `openssl` (khuyến nghị bật `zip`; nếu chưa bật `ext-zip`, hệ thống tự sử dụng bộ kiểm tra ZIP thuần PHP cho tệp `.docx`).
- **Composer** `>= 2.x`
- **Node.js** & **npm** (để build tài nguyên Vite/Tailwind)
- **SQLite** (local/testing) hoặc **MySQL 8.0** (production / Docker)

---

## Hướng dẫn cài đặt (Local)

### 1. Clone mã nguồn

```bash
git clone https://github.com/Ackurate/htql_van_ban.git
cd htql_van_ban
```

### 2. Cài đặt thư viện PHP & Frontend

```bash
composer install
npm install
```

### 3. Cấu hình biến môi trường (`.env`)

Sao chép `.env.example` thành `.env` và sinh `APP_KEY`:

```bash
cp .env.example .env
php artisan key:generate
```

*(Trên Windows PowerShell: `Copy-Item .env.example .env`)*

Kiểm tra các cấu hình chính trong `.env`:

```env
APP_NAME="Quản lý Văn bản — VLUTE"
DB_CONNECTION=sqlite
SESSION_DRIVER=database
FILESYSTEM_DISK=local

DOCUMENT_MAX_FILE_SIZE_KB=20480
DOCUMENT_ALLOWED_MIMES="application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document"
DOCUMENT_STORAGE_DISK=local

AUTH_MAX_LOGIN_ATTEMPTS=5
AUTH_LOCKOUT_SECONDS=900
```

Nếu dùng **SQLite**, tạo sẵn tệp CSDL rỗng (nếu chưa có):

```bash
# Linux / macOS / Git Bash
touch database/database.sqlite

# Windows PowerShell
New-Item -ItemType File -Path database\database.sqlite -Force
```

Nếu dùng **MySQL**, đổi `DB_CONNECTION=mysql` và điền `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`.

### 4. Khởi tạo CSDL & dữ liệu mẫu

```bash
php artisan migrate --seed
```

### 5. Build tài nguyên giao diện (Vite + Tailwind)

```bash
npm run build
```

> **Lưu ý trên Windows PowerShell**: Nếu `npm` bị chặn bởi Execution Policy (`npm.ps1 cannot be loaded`), hãy dùng `npm.cmd run build` hoặc `npm.cmd install`.

### 6. Chạy ứng dụng

```bash
php artisan serve
```

Truy cập trình duyệt tại: `http://127.0.0.1:8000`

---

## Tài khoản mẫu mặc định & Đơn vị trực thuộc (Seeder)

Sau khi chạy `php artisan migrate --seed` (hoặc `php artisan migrate:fresh --seed` để làm mới sạch CSDL), hệ thống khởi tạo **16 đơn vị thực tế của VLUTE** và **5 tài khoản `@vlute.edu.vn`** (mật khẩu chung: `password`):

### Tài khoản mẫu

| Vai trò | Họ tên | Email | Đơn vị |
|---|---|---|---|
| Quản trị hệ thống (`admin`) | Quản trị hệ thống VLUTE | `admin@vlute.edu.vn` | Toàn Trường |
| Văn thư Trường (`clerk`) | Văn thư Trường | `vanthu@vlute.edu.vn` | `P_TCHC` |
| Lãnh đạo đơn vị (`leader`) | Trưởng Khoa CNTT | `truongkhoa.cntt@vlute.edu.vn` | `K_CNTT` |
| Cán bộ / Giảng viên (`staff`) | Giảng viên Khoa CNTT | `giangvien.cntt@vlute.edu.vn` | `K_CNTT` |
| Cán bộ / Giảng viên (`staff`) | Chuyên viên Phòng Đào tạo | `chuyenvien.dt@vlute.edu.vn` | `P_DT` |

### Danh sách 16 đơn vị trực thuộc VLUTE

- **Ban Giám hiệu & 6 Phòng chức năng**: `BGH` (Ban Giám hiệu), `P_TCHC` (Phòng Tổ chức - Hành chính), `P_DT` (Phòng Đào tạo - Đảm bảo chất lượng), `P_KHTC` (Phòng Kế hoạch - Tài chính), `P_KHCN` (Phòng KHCN - Học liệu và Đối ngoại), `P_QTTB` (Phòng Quản trị - Thiết bị), `P_CTSV` (Phòng Công tác sinh viên và Truyền thông).
- **7 Khoa chuyên môn**: `K_CNTT` (Khoa Công nghệ thông tin), `K_DDT` (Khoa Điện - Điện tử), `K_CK` (Khoa Cơ khí), `K_CKDL` (Khoa Cơ khí Động lực), `K_CNNN` (Khoa Công nghệ Nông nghiệp), `K_KDL` (Khoa Kinh doanh và Luật), `K_SPXH` (Khoa Sư phạm và Xã hội nhân văn).
- **2 Trung tâm**: `TT_GDTC` (Trung tâm GDTC và Giáo dục Quốc phòng), `TT_KNDMST` (Trung tâm Khởi nghiệp và Đổi mới sáng tạo).

---

## Triển khai với Docker (PHP-FPM + Nginx + MySQL)

Dự án đã cấu hình sẵn `Dockerfile`, `docker-compose.yml`, `docker/nginx/default.conf` và `.dockerignore`.

1. Cập nhật `.env` cho môi trường container:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=http://localhost

DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=ql_van_ban
DB_USERNAME=ql_van_ban
DB_PASSWORD=your_strong_password
DB_ROOT_PASSWORD=your_root_password

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
DOCUMENT_STORAGE_DISK=local
```

2. Build và khởi chạy các container:

```bash
docker compose up -d --build
```

3. Chạy migration (và seed nếu cần khởi tạo tài khoản mẫu):

```bash
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --force
```

> Tệp đính kèm riêng tư tại `/var/www/html/storage/app/private` được gắn với named volume `private_storage` trong `docker-compose.yml` để bảo toàn dữ liệu khi restart/rebuild container.

---

## Các lệnh thường dùng

### Phát triển & Khởi chạy

```bash
# Khởi chạy server Laravel
php artisan serve

# Chạy Vite dev server (hot reload CSS/JS)
npm run dev

# Build assets production (PowerShell bị chặn script dùng: npm.cmd run build)
npm run build

# Chạy đồng thời server, queue và vite (theo composer.json)
composer run dev
```

### Cơ sở dữ liệu

```bash
# Chạy các migration mới
php artisan migrate

# Xóa toàn bộ bảng, migrate lại từ đầu và nạp dữ liệu mẫu
php artisan migrate:fresh --seed

# Chỉ chạy seeder
php artisan db:seed
```

### Kiểm thử & Chất lượng mã nguồn

```bash
# Chạy toàn bộ bộ kiểm thử (Unit + Feature + Security/IDOR tests)
php artisan test

# Chạy lọc theo tên lớp/test cụ thể
php artisan test --filter=Attachment
php artisan test --filter=DocumentAuthorizationIdorTest
php artisan test --filter=AdminAuditLogAndUserLockTest

# Kiểm tra chuẩn code PSR-12 / Laravel Pint
vendor/bin/pint --test

# Tự động định dạng code theo Laravel Pint
vendor/bin/pint
```

### Tiện ích & Kiểm tra hệ thống

```bash
# Liệt kê danh sách routes ứng dụng
php artisan route:list --except-vendor

# Xóa cache cấu hình / route / view sau khi đổi .env
php artisan config:clear
php artisan route:clear
php artisan view:clear
```
