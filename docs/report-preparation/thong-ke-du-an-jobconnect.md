# TÀI LIỆU RÀ SOÁT VÀ THỐNG KÊ DỰ ÁN JOBCONNECT (CHUẨN BỊ BÁO CÁO MÔN MÃ NGUỒN MỞ)

> **Mục đích:** Tài liệu thống kê hiện trạng thực tế của mã nguồn, cơ sở dữ liệu, giao diện, bảo mật, kiểm thử và đối chiếu với báo cáo cũ môn Lập trình di động để làm cơ sở viết báo cáo đồ án môn **Lập trình Mã nguồn mở**.
> **Nguyên tắc lập tài liệu:** Toàn bộ số liệu, đường dẫn file, tên lớp/hàm và kết quả kiểm thử dưới đây được đối chiếu trực tiếp từ mã nguồn và kết quả chạy thực tế trong dự án; không suy đoán, không sửa đổi mã nguồn.

---

## 1. TỔNG QUAN DỰ ÁN

### 1.1. Tên ứng dụng và mục tiêu
- **Tên ứng dụng:** JobConnect (`APP_NAME=JobConnect` trong `.env`, tiêu đề hệ thống tại `resources/views/layouts/app.blade.php:7`).
- **Mục tiêu:** Xây dựng nền tảng web tuyển dụng và tìm việc làm trực tuyến giúp kết nối trực tiếp **Ứng viên (Candidate)** và **Nhà tuyển dụng (Employer)** dưới sự kiểm duyệt và quản lý tập trung của **Quản trị viên (Admin)** (`README.md:13`, `TONG_QUAN_VA_NHAT_KY_DU_AN.md:12`).

### 1.2. Bài toán thực tế giải quyết
- **Số hóa quy trình tuyển dụng truyền thống:** Thay thế việc nộp/nhận hồ sơ giấy, email rời rạc hoặc quản lý thủ công bằng hệ thống tập trung trên web.
- **Minh bạch trạng thái hồ sơ:** Giúp ứng viên theo dõi tiến trình xử lý hồ sơ qua các trạng thái (`submitted` $\to$ `viewed` $\to$ `interview` $\to$ `accepted` / `rejected` / `withdrawn`) và xem lịch phỏng vấn trực tiếp trên hệ thống (`app/Models/Application.php:62-73`).
- **Hỗ trợ sàng lọc & kết nối phù hợp:** Tự động chấm điểm mức độ phù hợp kỹ năng (`%`) giữa ứng viên và tin tuyển dụng thông qua `app/Services/JobMatchingService.php`.
- **Kiểm soát chất lượng & chống spam:** Tin tuyển dụng mới/chỉnh sửa/mở lại phải qua Admin duyệt; giới hạn ứng tuyển lại cùng vị trí trong vòng 6 tháng; ẩn thông tin liên hệ ứng viên cho tới khi NTD tiếp nhận xử lý.

### 1.3. Đối tượng sử dụng
Hệ thống phân chia thành 4 nhóm người dùng (1 nhóm khách và 3 vai trò đăng nhập định nghĩa trong `config/role_permissions.php:4-8` và `database/migrations/0001_01_01_000000_create_users_table.php:20`):
1. **Khách vãng lai (Guest):** Xem trang chủ, tìm kiếm/lọc việc làm, xem chi tiết tin công khai, xem danh bạ và hồ sơ công ty, đăng ký/đăng nhập/quên mật khẩu.
2. **Ứng viên (`candidate`):** Quản lý hồ sơ cá nhân & kỹ năng, quản lý nhiều CV, lưu việc làm, nộp hồ sơ ứng tuyển, theo dõi trạng thái & lịch phỏng vấn, rút hồ sơ, nhận thông báo.
3. **Nhà tuyển dụng (`employer`):** Quản lý hồ sơ công ty, đăng/sửa/đóng/mở lại/gia hạn/xóa tin tuyển dụng, xem & lọc danh sách ứng viên, xuất CSV, xét duyệt trạng thái, lên lịch phỏng vấn, nhận thông báo.
4. **Quản trị viên (`admin`):** Xem thống kê tổng quan hệ thống, duyệt/từ chối tin tuyển dụng (kèm lý do), quản lý & khóa/mở khóa tài khoản, xác thực công ty, quản lý danh mục ngành nghề, cấu hình phân quyền theo vai trò.

### 1.4. Phạm vi và giới hạn hiện tại của hệ thống
Qua rà soát mã nguồn thực tế, hệ thống hiện có các giới hạn sau:
1. **Chưa tích hợp gửi Email/SMS ra ngoài:** `.env` cấu hình `MAIL_MAILER=log`. Chức năng Quên mật khẩu (`AuthController.php:218-220`) tạo token trong `password_reset_tokens` và hiển thị liên kết đặt lại trực tiếp trên giao diện khi chạy ở môi trường `local`/`testing`; thông báo chỉ lưu nội bộ trong bảng `user_notifications`.
2. **Chưa có tính năng nhắn tin trực tuyến (Chat):** Không có bảng tin nhắn hay giao diện chat giữa Ứng viên và Nhà tuyển dụng.
3. **Chưa có trình tạo CV theo mẫu trực tuyến (CV Builder):** Hệ thống chỉ hỗ trợ tải lên tệp CV có sẵn (`.pdf`, `.doc`, `.docx`, tối đa 5MB), đặt tên, chọn CV mặc định và xem/tải về (`CandidateController.php:89-172`).
4. **Chưa có tính năng báo cáo vi phạm từ người dùng:** Không có chức năng gửi khiếu nại/báo cáo tin vi phạm.
5. **Phân quyền áp dụng theo vai trò (Role-based), chưa ghi đè theo từng cá nhân:** Trang `admin/permissions` chỉnh quyền cho toàn bộ vai trò (`candidate`, `employer`, `admin`), chưa hỗ trợ cấp/thu hồi quyền riêng cho từng `user_id` cụ thể hoặc đổi `role` của user trên giao diện (`AdminController.php:20-72`, `TONG_QUAN_VA_NHAT_KY_DU_AN.md:133`).
6. **Phạm vi triển khai:** Chạy ở môi trường cục bộ (Localhost trên Windows/Laragon), chưa triển khai lên hosting/server công khai (`TONG_QUAN_VA_NHAT_KY_DU_AN.md:420`).

---

## 2. CÔNG NGHỆ VÀ MÔI TRƯỜNG PHÁT TRIỂN

### 2.1. Ngôn ngữ và Framework Backend
- **Ngôn ngữ lập trình:** PHP `^8.3` (`composer.json:9`), phiên bản thực tế đang chạy trên Laragon: **PHP 8.3.30 (cli / ZTS Visual C++ 2019 x64)**.
- **Framework PHP:** **Laravel Framework `v13.37.0`** (`composer.json:10` yêu cầu `^13.17`, khóa phiên bản tại `composer.lock`).

### 2.2. Công nghệ Frontend
- **Template Engine:** Laravel Blade (`resources/views/**/*.blade.php`).
- **CSS:** Viết bằng CSS thuần tại `public/css/jobconnect.css`, `public/css/jobconnect-ui.css` và `public/css/theme-rebirth.css` (hỗ trợ giao diện sáng/tối `data-theme="rebirth"`).
- **JavaScript:** JavaScript thuần (`public/js/jobconnect.js`) xử lý chuyển giao diện sáng/tối (`localStorage`), ẩn/hiện mật khẩu, menu mobile, dropdown thông báo/tài khoản, lọc tab trang chủ, và gọi `fetch` API lưu/bỏ lưu việc làm kèm CSRF token.
- **Thư viện giao diện CDN** (nạp trong `resources/views/layouts/app.blade.php:11-12`):
  - Google Fonts: `Be Vietnam Pro` (400, 500, 600, 700, 800).
  - Font Awesome: `6.5.1` (`cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css`).
- **Lưu ý về Vite/Tailwind:** File `package.json` và `vite.config.js` có khai báo `vite (^8.0.0)`, `tailwindcss (^4.0.0)`, `laravel-vite-plugin (^3.1)` từ bộ khung Laravel, **tuy nhiên** `resources/views/layouts/app.blade.php` hiện không gọi `@vite(...)` mà nạp trực tiếp CSS/JS tĩnh trong thư mục `public/` (`TONG_QUAN_VA_NHAT_KY_DU_AN.md:26`).

### 2.3. Các package PHP bên thứ ba (từ `composer.json` & `composer.lock`)
| Nhóm | Package | Phiên bản (`composer.lock`) | Giấy phép | Vai trò |
|---|---|---|---|---|
| Production | `laravel/framework` | `v13.37.0` | MIT | Framework lõi MVC, Eloquent, Routing, Session, Auth |
| Production | `laravel/tinker` | `v3.0.2` | MIT | REPL dòng lệnh tương tác với Laravel |
| Dev/Test | `phpunit/phpunit` | `12.5.40` | BSD-3-Clause | Framework kiểm thử tự động |
| Dev/Test | `mockery/mockery` | `1.6.15` | BSD-3-Clause | Thư viện tạo mock object khi test |
| Dev/Test | `fakerphp/faker` | `v1.24.1` | MIT | Sinh dữ liệu giả lập trong factories/seeders |
| Dev | `laravel/pint` | `v1.32.1` | MIT | Công cụ chuẩn hóa code style PHP |
| Dev | `laravel/pail` | `v1.2.7` | MIT | Theo dõi log thời gian thực |
| Dev | `laravel/pao` | `v1.1.5` | MIT | Công cụ hỗ trợ phát triển Laravel |
| Dev | `laravel/boost` | `v2.10.3` | MIT | Bộ công cụ/MCP hỗ trợ phát triển |
| Dev | `nunomaduro/collision` | `v8.9.5` | MIT | Hiển thị lỗi CLI đẹp và chi tiết |

### 2.4. Cơ sở dữ liệu và Môi trường triển khai
- **Hệ quản trị CSDL chính:** **MySQL 8.4.3** (Laragon `E:\LTMNM\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqld.exe`), tên database: `jobconnect` (`.env:23-28`).
- **CSDL kiểm thử:** **SQLite `:memory:`** được ép cấu hình trong `phpunit.xml:26-27` để tách biệt hoàn toàn với dữ liệu MySQL thật.
- **Môi trường phát triển & vận hành local:**
  - Hệ điều hành: Windows.
  - Web stack: **Laragon** (`E:\LTMNM\laragon\`), PHP built-in server (`php -S 127.0.0.1:8000`) được tự động hóa qua `CHAY_JOBCONNECT.bat` $\to$ `scratch/jobconnect-local.ps1` và `scratch/setup_local.php`.
  - Quản lý mã nguồn: Git & GitHub (`https://github.com/huypham2a4/jobconnect.git`).

---

## 3. KIẾN TRÚC HỆ THỐNG

### 3.1. Cấu trúc thư mục và vai trò
```text
jobconnect/
├── app/
│   ├── Http/
│   │   ├── Controllers/      # 11 controllers xử lý request theo phân hệ
│   │   └── Middleware/       # 3 middleware: ActiveUserMiddleware, RoleMiddleware, EnsurePermission
│   ├── Models/               # 10 Eloquent models ánh xạ bảng dữ liệu
│   ├── Providers/            # AppServiceProvider (View Composer, Pagination)
│   └── Services/             # JobMatchingService (tính điểm & gợi ý việc làm theo kỹ năng)
├── bootstrap/
│   └── app.php               # Khởi tạo ứng dụng, nạp route và alias middleware
├── config/
│   ├── provinces.php         # Danh sách 34 tỉnh/thành phố (hiệu lực 01/07/2025)
│   ├── role_permissions.php  # Định nghĩa vai trò, menu, tài nguyên, quyền bắt buộc & map route
│   └── ...                   # Cấu hình chuẩn Laravel (app, auth, database, session, filesystems...)
├── database/
│   ├── factories/            # UserFactory, RolePermissionFactory
│   ├── migrations/           # 18 file migration định nghĩa 21 bảng
│   └── seeders/              # DatabaseSeeder, DemoCvSeeder, ExpandedDemoSeeder, RolePermissionSeeder + fixtures/
├── lang/vi/
│   └── validation.php        # Thông báo kiểm tra dữ liệu tiếng Việt
├── public/
│   ├── css/                  # jobconnect.css, jobconnect-ui.css, theme-rebirth.css
│   ├── js/                   # jobconnect.js
│   ├── storage/              # Symlink trỏ tới storage/app/public
│   └── index.php             # Front controller tiếp nhận mọi HTTP request
├── resources/views/          # 35 file Blade (layouts, components, auth, jobs, companies, candidate, employer, admin, notifications)
├── routes/
│   ├── web.php               # Toàn bộ định tuyến web (Public, Auth, Shared, Candidate, Employer, Admin)
│   └── console.php           # Định tuyến lệnh Artisan
├── scratch/                  # Script vận hành local (jobconnect-local.ps1, setup_local.php, test_full_features.php)
├── storage/                  # Lưu trữ CV (app/public/cvs), session file, cache, logs, runtime local
├── tests/                    # Bộ test PHPUnit (Unit & Feature)
├── CHAY_JOBCONNECT.bat       # Khởi chạy MySQL + web server local
├── DUNG_JOBCONNECT.bat       # Dừng web server local
└── KIEM_TRA_TAT_CA.bat       # Chạy toàn bộ bộ test PHPUnit
```

### 3.2. Mô hình kiến trúc và Luồng xử lý Request
Ứng dụng tuân theo kiến trúc **MVC (Model – View – Controller)** chuẩn của Laravel 13, bổ sung tầng **Middleware** và **Service**:
1. **Tiếp nhận Request:** Mọi HTTP request đi qua `public/index.php` $\to$ `bootstrap/app.php` $\to$ đối chiếu định tuyến trong `routes/web.php`.
2. **Kiểm tra Middleware (đối với route bảo vệ):**
   - `throttle:10,1` / `throttle:5,1`: Giới hạn tần suất đăng nhập và gửi yêu cầu đặt lại mật khẩu.
   - `active` (`ActiveUserMiddleware`): Kiểm tra đăng nhập và `is_active == true`; nếu tài khoản bị khóa thì tự động đăng xuất, hủy session và chuyển về `/login`.
   - `role:<role>` (`RoleMiddleware`): Kiểm tra đăng nhập, trạng thái hoạt động và vai trò (`candidate`, `employer`, `admin`), trả về HTTP `403` nếu sai vai trò.
   - `permission` (`EnsurePermission`): Tra cứu tên route hiện tại trong `config/role_permissions.php` (`routes` map) và đối chiếu quyền lưu trong bảng `role_permissions` qua `RolePermission::forRole($user->role)`.
3. **Xử lý nghiệp vụ (Controller & Service):**
   - Các Controller (`AuthController`, `HomeController`, `JobController`, `CompanyController`, `CandidateController`, `EmployerController`, `AdminController`, `SavedJobController`, `NotificationController`, `CvDownloadController`) thực hiện validation, giao dịch DB (`DB::transaction`), gọi `JobMatchingService` và `UserNotification::notifyUser()`.
4. **Truy xuất dữ liệu (Model / Eloquent ORM):**
   - Tương tác với MySQL qua Eloquent relationships (`hasOne`, `hasMany`, `belongsTo`, `belongsToMany`) và Query Builder (`JOIN`, `GROUP BY`).
5. **Trả về Response (View / Redirect / JSON / File):**
   - `AppServiceProvider::boot()` chạy View Composer bơm `$accessPermissions`, `$unreadNotificationsCount`, `$recentNotifications` vào `layouts.app`, và `$savedJobIds` vào các view hiển thị việc làm.
   - Trả về HTML từ Blade view, JSON (cho nút lưu việc làm AJAX), file stream CSV (`StreamedResponse`), hoặc file CV (`CvDownloadController`).

---

## 4. PHÂN TÍCH CƠ SỞ DỮ LIỆU

### 4.1. Thống kê toàn bộ bảng (18 file migration $\to$ 21 bảng)
Hệ thống gồm **14 bảng nghiệp vụ** và **7 bảng hạ tầng Laravel**:

#### A. Nhóm 14 bảng nghiệp vụ
| # | Tên bảng | Mô tả chức năng | Các trường quan trọng | Khóa chính & Khóa ngoại |
|---|---|---|---|---|
| 1 | `users` | Tài khoản người dùng (3 vai trò) | `name`, `email` (unique), `phone`, `role` (`candidate`/`employer`/`admin`), `bio`, `is_active`, `password` | PK: `id` |
| 2 | `companies` | Hồ sơ doanh nghiệp của NTD | `user_id`, `name`, `slug` (unique), `website`, `address`, `city`, `size`, `description`, `is_verified` | PK: `id`; FK: `user_id` $\to$ `users.id` (cascade) |
| 3 | `categories` | Danh mục ngành nghề | `name`, `slug` (unique), `icon`, `bg_class`, `description` | PK: `id` |
| 4 | `locations` | Địa điểm làm việc (34 tỉnh/thành + Remote) | `name`, `slug` (unique) | PK: `id` |
| 5 | `skills` | Danh mục kỹ năng chuyên môn | `name`, `slug` (unique) | PK: `id` |
| 6 | `job_posts` | Tin tuyển dụng | `company_id`, `category_id`, `location_id`, `title`, `slug` (unique), `description`, `requirements`, `benefits`, `salary_min`, `salary_max`, `salary_negotiable`, `type`, `experience_level`, `status` (`pending`/`approved`/`rejected`/`closed`), `rejection_note`, `is_featured`, `deadline`, `views_count` | PK: `id`; FK: `company_id` $\to$ `companies.id` (cascade), `category_id` $\to$ `categories.id` (nullOnDelete), `location_id` $\to$ `locations.id` (nullOnDelete) |
| 7 | `cvs` | Hồ sơ CV tải lên của ứng viên | `user_id`, `title`, `file_path`, `file_type`, `is_primary` | PK: `id`; FK: `user_id` $\to$ `users.id` (cascade) |
| 8 | `applications` | Hồ sơ ứng tuyển của ứng viên | `job_post_id`, `user_id`, `cv_id`, `cover_letter`, `status` (`submitted`/`viewed`/`interview`/`accepted`/`rejected`/`withdrawn`), `applied_at` | PK: `id`; FK: `job_post_id` $\to$ `job_posts.id` (cascade), `user_id` $\to$ `users.id` (cascade), `cv_id` $\to$ `cvs.id` (nullOnDelete); Index `applications_recent_index(job_post_id, user_id, applied_at)` |
| 9 | `interviews` | Lịch phỏng vấn gắn với đơn ứng tuyển | `application_id`, `interview_date`, `interview_type` (`online`/`offline`), `location_or_link`, `note`, `status` (`scheduled`/`completed`/`cancelled`) | PK: `id`; FK: `application_id` $\to$ `applications.id` (cascade) |
| 10 | `job_post_skill` | Bảng trung gian N-N tin tuyển dụng – kỹ năng | `job_post_id`, `skill_id` | PK kép: `(job_post_id, skill_id)`; FK tới `job_posts.id`, `skills.id` (cascade) |
| 11 | `user_skill` | Bảng trung gian N-N ứng viên – kỹ năng | `user_id`, `skill_id` | PK kép: `(user_id, skill_id)`; FK tới `users.id`, `skills.id` (cascade) |
| 12 | `saved_jobs` | Việc làm đã lưu của ứng viên | `user_id`, `job_post_id` | PK: `id`; Unique `(user_id, job_post_id)`; FK tới `users.id`, `job_posts.id` (cascade) |
| 13 | `role_permissions` | Cấu hình quyền động theo vai trò | `role` (`candidate`/`employer`/`admin`), `permission`, `is_allowed` | PK: `id`; Unique `(role, permission)` |
| 14 | `user_notifications` | Thông báo nội bộ cho người dùng | `user_id`, `type`, `title`, `message`, `link`, `read_at` | PK: `id`; FK: `user_id` $\to$ `users.id` (cascade); Index `(user_id, read_at)` |

#### B. Nhóm 7 bảng hạ tầng Laravel
- `password_reset_tokens` (`email` PK, `token`, `created_at`) — sử dụng thực tế cho luồng quên/đặt lại mật khẩu (`AuthController.php:206`).
- `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs` — bảng chuẩn tạo bởi migration mặc định của Laravel (`0001_01_01_000000` – `0001_01_01_000002`). Lưu ý: hiện `.env` dùng `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=database`.

### 4.2. Sơ đồ ERD (Entity-Relationship Diagram)
```mermaid
erDiagram
    USERS ||--o| COMPANIES : "hasOne (user_id)"
    USERS ||--o{ CVS : "hasMany (user_id)"
    USERS ||--o{ APPLICATIONS : "hasMany (user_id)"
    USERS ||--o{ USER_NOTIFICATIONS : "hasMany (user_id)"
    USERS }o--o{ SKILLS : "user_skill"
    USERS }o--o{ JOB_POSTS : "saved_jobs"

    COMPANIES ||--o{ JOB_POSTS : "hasMany (company_id)"
    CATEGORIES ||--o{ JOB_POSTS : "hasMany (category_id)"
    LOCATIONS ||--o{ JOB_POSTS : "hasMany (location_id)"
    JOB_POSTS }o--o{ SKILLS : "job_post_skill"
    JOB_POSTS ||--o{ APPLICATIONS : "hasMany (job_post_id)"

    CVS ||--o{ APPLICATIONS : "hasMany (cv_id)"
    APPLICATIONS ||--o| INTERVIEWS : "hasOne (application_id)"
```

### 4.3. Dữ liệu mẫu và cách khởi tạo Database
- **Khởi tạo tự động khi chạy local (`scratch/setup_local.php`):**
  1. Tạo database `jobconnect` (`utf8mb4_unicode_ci`) nếu chưa có.
  2. Chạy `php artisan migrate --force`.
  3. Nếu database mới tinh (chưa có bảng trước đó và chưa có `User`), tự động chạy `DatabaseSeeder` trong transaction.
  4. Luôn chạy `DemoCvSeeder` (bù 2 file CV PDF cơ bản nếu thiếu, không ghi đè file đang có) và `RolePermissionSeeder` (bổ sung quyền còn thiếu cho 3 vai trò, giữ nguyên các quyền đã được Admin thu hồi).
- **Các Seeder hiện có trong `database/seeders/`:**
  - `DatabaseSeeder.php`: Tạo 1 Admin (`admin@jobconnect.vn`), 5 Nhà tuyển dụng (`fpt@`, `vng@`, `momo@`, `viettel@`, `shopee@jobconnect.vn`), 3 Ứng viên (`ungvien@`, `bichngoc@`, `hoangnam@jobconnect.vn`), 5 Công ty, Ngành nghề, Địa điểm, Kỹ năng, Tin tuyển dụng, CV và Đơn ứng tuyển mẫu.
  - `ExpandedDemoSeeder.php`: Đọc `database/seeders/fixtures/expanded_demo.json` và 50 tệp PDF (`expanded_cv_01.pdf` .. `expanded_cv_50.pdf`) để bổ sung 20 công ty, 50 ứng viên, 120 tin tuyển dụng, 50 CV PDF thật, hồ sơ ứng tuyển, lịch phỏng vấn và lượt lưu việc (an toàn khi chạy lại, không nhân bản dữ liệu).
  - `RolePermissionSeeder.php`: Khởi tạo bộ quyền mặc định theo `config/role_permissions.php`.
  - `DemoCvSeeder.php`: Khởi tạo 2 tệp `sample_cv_nguyen_van_an.pdf` và `sample_cv_bich_ngoc.pdf` vào `storage/app/public/cvs/`.
  - `Location::syncProvinces()` (gọi trong migration `2026_11_18_000001_sync_locations_with_34_provinces.php`): Đồng bộ đủ **34 tỉnh, thành phố** (theo sắp xếp đơn vị hành chính 01/07/2025 trong `config/provinces.php`) + `Làm việc từ xa (Remote)`, đồng thời gộp dữ liệu cũ từ `Bình Dương` $\to$ `TP. Hồ Chí Minh` và `Nha Trang` $\to$ `Khánh Hòa`.
- *Ghi chú đối chiếu số lượng bản ghi MySQL hiện tại:* Tài liệu `TONG_QUAN_VA_NHAT_KY_DU_AN.md:245-259` ghi nhận số liệu sau đợt seed ngày 24/10/2026 gồm 79 tài khoản (1 Admin, 25 NTD, 53 Ứng viên), 25 công ty, 127 tin tuyển dụng, 52 CV, 165 hồ sơ ứng tuyển, 28 lịch phỏng vấn, 104 lượt lưu việc. Số lượng bản ghi live trong MySQL hiện tại **CHƯA XÁC MINH** trực tiếp bằng truy vấn SQL trong phiên rà soát này.

---

## 5. THỐNG KÊ CHỨC NĂNG THỰC TẾ

Toàn bộ các chức năng dưới đây đều được xác minh trực tiếp trong `routes/web.php`, Controllers, Models và Blade Views.

### 5.1. Nhóm Công khai & Khách vãng lai (Guest)
| Tên chức năng | Mục đích | Quy trình hoạt động | Mã nguồn liên quan | Bảng CSDL | Trạng thái |
|---|---|---|---|---|---|
| Trang chủ hệ thống | Hiển thị tổng quan nền tảng, thống kê, ngành nghề, việc làm nổi bật, top công ty | Truy vấn thống kê thực (`JobPost::active()`, `Company`, `User`), load 6 việc làm mới nhất, 4 công ty nhiều tin nhất, 34 tỉnh/thành | `HomeController@index`, `resources/views/home.blade.php` | `job_posts`, `companies`, `categories`, `locations`, `users` | Hoàn thành |
| Tìm kiếm & lọc việc làm | Tìm việc theo nhiều tiêu chí, sắp xếp, phân trang | Lọc theo từ khóa (`q` trên title, description, requirements, company, skill), `category`, `location`, `type`, `experience_level`, `salary_range` (giao thoa min-max), sắp xếp `latest`/`salary_high`/`deadline`, phân trang 9 tin/trang giữ query string | `JobController@index`, `resources/views/jobs/index.blade.php` | `job_posts`, `companies`, `categories`, `locations`, `skills` | Hoàn thành |
| Xem chi tiết việc làm | Hiển thị nội dung tin, kỹ năng, công ty, việc làm liên quan | Chỉ cho xem công khai khi `status='approved'` và chưa hết hạn; Admin hoặc chủ tin được xem trước; tăng `views_count` nếu không phải previewer; tính `%` phù hợp nếu là ứng viên | `JobController@show`, `JobMatchingService@analyze`, `resources/views/jobs/show.blade.php` | `job_posts`, `companies`, `skills`, `applications`, `cvs` | Hoàn thành |
| Danh bạ & Chi tiết công ty | Xem danh sách doanh nghiệp, tìm kiếm, lọc tỉnh thành & công ty đã xác thực | Lọc theo tên/mô tả/thành phố, `verified=1`, đếm tin đang tuyển; xem trang chi tiết `/companies/{slug}` kèm các tin đang hoạt động và tổng lượt xem | `CompanyController@index`, `CompanyController@show`, `resources/views/companies/*` | `companies`, `job_posts`, `locations` | Hoàn thành |

### 5.2. Nhóm Xác thực & Tiện ích dùng chung (Tất cả vai trò hoạt động)
| Tên chức năng | Mục đích | Quy trình hoạt động | Mã nguồn liên quan | Bảng CSDL | Trạng thái |
|---|---|---|---|---|---|
| Đăng ký tài khoản | Tạo tài khoản Ứng viên hoặc Nhà tuyển dụng | Validate dữ liệu; chặn tự đăng ký `admin`; nếu `role=employer` bắt buộc tên công ty & tỉnh/thành trong 34 tỉnh và tự tạo `Company`; tự động đăng nhập & điều hướng theo quyền | `AuthController@showRegisterForm`, `AuthController@register`, `resources/views/auth/register.blade.php` | `users`, `companies` | Hoàn thành |
| Đăng nhập & Đăng xuất | Xác thực session-based, bảo vệ chống brute-force | `throttle:10,1`; kiểm tra `Auth::attempt` & `is_active`; `session()->regenerate()`; hỗ trợ `redirect` về trang công khai vừa xem hoặc trang đầu tiên được cấp quyền; đăng xuất hủy session & token | `AuthController@login`, `AuthController@logout`, `resources/views/auth/login.blade.php` | `users`, `role_permissions` | Hoàn thành |
| Quên & Đặt lại mật khẩu | Khôi phục mật khẩu khi quên | `throttle:5,1`; tạo token random 64 ký tự lưu dạng hash (hiệu lực 60 phút); trả thông báo chung không lộ email tồn tại; local/test hiển thị link đặt lại trong session flash | `AuthController@sendResetLink`, `AuthController@resetPassword`, `resources/views/auth/forgot-password.blade.php`, `reset-password.blade.php` | `users`, `password_reset_tokens` | Hoàn thành (chưa gửi mail thật) |
| Đổi mật khẩu | Đổi mật khẩu cho tài khoản đang đăng nhập | Middleware `active`; kiểm tra `current_password` bằng `Hash::check`, mật khẩu mới `min:6`, `confirmed`, `different:current_password` | `AuthController@showChangePasswordForm`, `AuthController@updatePassword`, `resources/views/auth/change-password.blade.php` | `users` | Hoàn thành |
| Trung tâm thông báo | Xem danh sách, lọc chưa đọc, đánh dấu đã đọc | Hiển thị chuông trên header (5 thông báo mới nhất + badge chưa đọc); trang `/notifications` lọc tất cả/chưa đọc, đánh dấu 1 hoặc tất cả đã đọc | `NotificationController@index`, `markRead`, `markAllRead`, `UserNotification`, `resources/views/notifications/index.blade.php` | `user_notifications` | Hoàn thành |
| Tải/Xem CV bảo mật | Tải hoặc xem PDF CV có kiểm soát quyền | Chỉ cho phép Admin, chủ sở hữu CV, hoặc NTD có hồ sơ (chưa rút) gắn với CV đó nộp vào tin của công ty mình; PDF trả `inline`, DOC/DOCX tải về | `CvDownloadController@show` | `cvs`, `applications`, `job_posts`, `companies` | Hoàn thành |

### 5.3. Phân hệ Ứng viên (`role:candidate` + `permission`)
| Tên chức năng | Mục đích | Quy trình hoạt động | Mã nguồn liên quan | Bảng CSDL | Trạng thái |
|---|---|---|---|---|---|
| Tổng quan Ứng viên | Theo dõi số liệu ứng tuyển & việc làm gợi ý | Thống kê tổng đơn, lời mời PV, trúng tuyển, số CV; liệt kê 5 đơn mới nhất; gợi ý tối đa 4 việc làm theo kỹ năng qua `JobMatchingService@recommendForCandidate` | `CandidateController@dashboard`, `resources/views/candidate/dashboard.blade.php` | `applications`, `cvs`, `skills`, `job_posts` | Hoàn thành |
| Hồ sơ cá nhân & Kỹ năng | Cập nhật thông tin liên hệ và bộ kỹ năng | Sửa `name`, `phone`, `bio`, đồng bộ `skills` qua `sync()` hoặc `detach()` | `CandidateController@profile`, `updateProfile`, `resources/views/candidate/profile.blade.php` | `users`, `skills`, `user_skill` | Hoàn thành |
| Quản lý CV (CRUD) | Tải lên, đổi tên, đặt mặc định, xóa CV | Upload PDF/DOC/DOCX $\le$ 5MB lưu vào `storage/app/public/cvs` với UUID; CV đầu tiên tự là mặc định; chặn xóa CV đã dùng ứng tuyển; tự chọn CV mặc định mới khi xóa CV mặc định | `CandidateController@cvs`, `storeCv`, `updateCv`, `deleteCv`, `setPrimaryCv`, `resources/views/candidate/cvs.blade.php` | `cvs`, `applications` | Hoàn thành |
| Lưu / Bỏ lưu việc làm | Đánh dấu các tin quan tâm vào danh sách cá nhân | Lưu bền vững vào `saved_jobs` (`syncWithoutDetaching`/`detach`), hỗ trợ cả AJAX JSON (nút bookmark) và form thường | `SavedJobController@index`, `store`, `destroy`, `resources/views/candidate/saved.blade.php`, `public/js/jobconnect.js` | `saved_jobs`, `job_posts` | Hoàn thành |
| Ứng tuyển việc làm | Nộp hồ sơ vào tin đang công khai | Dùng `DB::transaction` + `lockForUpdate`; chặn nộp trùng trong 6 tháng (tính cả đơn đã rút); cho chọn CV có sẵn hoặc upload CV mới; gửi thông báo cho NTD | `JobController@apply`, `resources/views/jobs/show.blade.php` | `applications`, `cvs`, `job_posts`, `user_notifications` | Hoàn thành |
| Lịch sử ứng tuyển & Rút hồ sơ | Theo dõi tiến trình, lịch phỏng vấn và rút hồ sơ | Phân trang 10 đơn/trang; hiển thị trạng thái, lịch PV (chỉ biến link nếu là `http/https`); cho phép rút hồ sơ nếu `status === 'submitted'` | `CandidateController@applications`, `withdraw`, `resources/views/candidate/applications.blade.php` | `applications`, `interviews`, `job_posts`, `cvs` | Hoàn thành |

### 5.4. Phân hệ Nhà tuyển dụng (`role:employer` + `permission`)
| Tên chức năng | Mục đích | Quy trình hoạt động | Mã nguồn liên quan | Bảng CSDL | Trạng thái |
|---|---|---|---|---|---|
| Tổng quan Nhà tuyển dụng | Theo dõi hiệu quả tuyển dụng của công ty | Thống kê tổng tin, tin đang hiển thị, tin chờ duyệt, tổng hồ sơ, lịch phỏng vấn; hiển thị 5 tin và 5 đơn mới nhất | `EmployerController@dashboard`, `resources/views/employer/dashboard.blade.php` | `companies`, `job_posts`, `applications`, `interviews` | Hoàn thành |
| Quản lý thông tin công ty | Cập nhật hồ sơ doanh nghiệp | Tự tạo `Company` nếu NTD chưa có; cập nhật tên, tỉnh/thành (34 tỉnh hoặc giữ tỉnh cũ), địa chỉ, website, quy mô, mô tả | `EmployerController@companyEdit`, `companyUpdate`, `resources/views/employer/company.blade.php` | `companies` | Hoàn thành |
| Quản lý tin tuyển dụng (CRUD + Đóng/Mở/Gia hạn) | Đăng tin mới, sửa, đóng/mở lại, gia hạn, xóa tin | Tin mới/sửa/mở lại chuyển về `pending` chờ Admin duyệt; gia hạn cộng thêm 1–90 ngày (mặc định 30) giữ nguyên trạng thái; chỉ xóa được tin chưa có đơn ứng tuyển; tin đã đóng & quá hạn phải gia hạn trước khi mở lại | `EmployerController@jobs`, `createJob`, `storeJob`, `editJob`, `updateJob`, `toggleJobStatus`, `renewJob`, `destroyJob`, `resources/views/employer/jobs/*` | `job_posts`, `job_post_skill`, `categories`, `locations`, `skills` | Hoàn thành |
| Quản lý hồ sơ ứng viên & Xuất CSV | Xem, lọc, chấm điểm phù hợp và xuất danh sách ứng viên | Lọc theo `job_id` và `status`; tính `%` phù hợp kỹ năng; ẩn SĐT/Email khi `status === 'submitted'`; xuất CSV UTF-8 BOM tôn trọng quy tắc ẩn thông tin liên hệ | `EmployerController@applications`, `exportApplications`, `resources/views/employer/applications/index.blade.php` | `applications`, `job_posts`, `users`, `cvs`, `interviews` | Hoàn thành |
| Cập nhật trạng thái & Lên lịch phỏng vấn | Xét duyệt hồ sơ và hẹn phỏng vấn | Không quay lui về `submitted`; không xử lý đơn `withdrawn`; chuyển `interview` phải qua nút Lên lịch (kiểm tra quyền `interviews.create`/`update` riêng, ngày ở tương lai); gửi thông báo cho ứng viên | `EmployerController@updateApplicationStatus`, `inviteInterview`, `resources/views/employer/applications/index.blade.php` | `applications`, `interviews`, `user_notifications` | Hoàn thành |

### 5.5. Phân hệ Quản trị viên (`role:admin` + `permission`)
| Tên chức năng | Mục đích | Quy trình hoạt động | Mã nguồn liên quan | Bảng CSDL | Trạng thái |
|---|---|---|---|---|---|
| Tổng quan Quản trị & Thống kê SQL | Giám sát toàn hệ thống | Đếm người dùng, tin đang tuyển, tin chờ duyệt, tổng đơn; dùng `JOIN` + `GROUP BY` thống kê tin theo ngành, tỷ lệ ứng tuyển theo ngành, phân bổ trạng thái đơn, top 5 tin nhiều lượt xem; render biểu đồ SVG | `AdminController@dashboard`, `resources/views/admin/dashboard.blade.php` | `users`, `job_posts`, `categories`, `applications` | Hoàn thành |
| Kiểm duyệt tin tuyển dụng | Phê duyệt hoặc từ chối tin từ NTD | Lọc theo trạng thái & từ khóa; duyệt tin (`pending`/`rejected` $\to$ `approved`); từ chối kèm `rejection_note`; không mở/từ chối tin NTD đã đóng; gửi thông báo cho NTD | `AdminController@jobs`, `approveJob`, `rejectJob`, `resources/views/admin/jobs/index.blade.php` | `job_posts`, `companies`, `user_notifications` | Hoàn thành |
| Quản lý người dùng & Xác thực công ty | Tra cứu, khóa/mở khóa tài khoản, xác thực doanh nghiệp | Lọc theo vai trò & từ khóa; bật/tắt `is_active` (chặn Admin tự khóa chính mình); bật/tắt `companies.is_verified` | `AdminController@users`, `toggleUserStatus`, `toggleCompanyVerify`, `resources/views/admin/users/index.blade.php` | `users`, `companies` | Hoàn thành |
| Quản lý danh mục ngành nghề | Thêm, sửa, xóa ngành nghề | Validate tên không trùng, icon khớp regex Font Awesome (`fa-(solid\|regular\|brands) fa-...`), màu nền; chặn xóa ngành đang có tin tuyển dụng | `AdminController@categories`, `storeCategory`, `updateCategory`, `destroyCategory`, `resources/views/admin/categories/index.blade.php`, `components/icon-picker.blade.php` | `categories`, `job_posts` | Hoàn thành |
| Quản lý phân quyền theo vai trò | Cấu hình ma trận quyền & tra cứu quyền người dùng | Chọn vai trò, bật/tắt `view`/`create`/`update`/`delete` trên từng resource; luôn giữ 3 quyền lõi của Admin (`dashboard.view`, `permissions.view`, `permissions.update`); tìm kiếm & xem quyền thực tế từng user | `AdminController@permissions`, `updatePermissions`, `RolePermission`, `resources/views/admin/permissions.blade.php` | `role_permissions`, `users` | Hoàn thành |

---

## 6. PHÂN TÍCH GIAO DIỆN ỨNG DỤNG

### 6.1. Thống kê toàn bộ file View (`resources/views/` — 35 files)
- **Layout & Components dùng chung (7 files):**
  - `layouts/app.blade.php`: Header điều hướng, nút chuyển sáng/tối, chuông thông báo (`<details class="notif-menu">`), menu tài khoản theo quyền (`<details class="account-menu">`), thanh `workspace-bar` cho 3 phân hệ, vùng flash message/errors, Footer và Toast `#app-toast`.
  - `components/alert.blade.php`, `components/input.blade.php`, `components/job-card.blade.php`, `components/save-job.blade.php`, `components/pagination.blade.php`, `components/icon-picker.blade.php`.
- **View mặc định không gắn route (1 file):** `welcome.blade.php` (trang chào mặc định của Laravel, không có route trỏ tới).
- **27 màn hình nghiệp vụ thực tế:**
  1. `home.blade.php` (`/`) — Trang chủ: Hero tìm kiếm nhanh, 3 thẻ thống kê, lưới ngành nghề, 6 việc làm nổi bật có tab lọc nhanh, 4 công ty hàng đầu.
  2. `jobs/index.blade.php` (`/jobs`) — Tìm kiếm việc làm: Thanh lọc đa tiêu chí (từ khóa, ngành, địa điểm, hình thức, kinh nghiệm, khoảng lương, sắp xếp), danh sách thẻ việc làm + phân trang.
  3. `jobs/show.blade.php` (`/jobs/{id}`) — Chi tiết việc làm: Thông tin công ty, mức lương, mô tả/yêu cầu/quyền lợi, thẻ kỹ năng, phân tích `%` phù hợp kỹ năng, form nộp hồ sơ (chọn CV có sẵn hoặc tải mới + thư ngỏ), việc làm liên quan.
  4. `companies/index.blade.php` (`/companies`) — Danh bạ công ty: Lọc theo tên, tỉnh thành, đã xác thực, lưới thẻ công ty.
  5. `companies/show.blade.php` (`/companies/{slug}`) — Hồ sơ công ty: Thông tin doanh nghiệp, huy hiệu xác thực, tổng lượt xem, danh sách tin đang tuyển.
  6. `auth/login.blade.php` (`/login`) — Đăng nhập + khối thẻ tài khoản trải nghiệm nhanh (tự điền email/mật khẩu khi bấm).
  7. `auth/register.blade.php` (`/register`) — Đăng ký (chọn vai trò Ứng viên / Nhà tuyển dụng, tự ẩn/hiện cụm thông tin công ty).
  8. `auth/forgot-password.blade.php` (`/forgot-password`) — Yêu cầu đặt lại mật khẩu (hiển thị link demo ở môi trường local/test).
  9. `auth/reset-password.blade.php` (`/reset-password/{token}`) — Đặt lại mật khẩu mới.
  10. `auth/change-password.blade.php` (`/account/password`) — Đổi mật khẩu khi đã đăng nhập.
  11. `notifications/index.blade.php` (`/notifications`) — Trung tâm thông báo (lọc chưa đọc, đánh dấu đã đọc từng mục hoặc tất cả).
  12. `candidate/dashboard.blade.php` (`/candidate/dashboard`) — Tổng quan Ứng viên (4 thẻ thống kê, gợi ý việc làm phù hợp, 5 đơn gần đây).
  13. `candidate/profile.blade.php` (`/candidate/profile`) — Hồ sơ cá nhân & chọn kỹ năng.
  14. `candidate/cvs.blade.php` (`/candidate/cvs`) — Quản lý CV (upload, đổi tên, đặt mặc định, xem/tải, xóa).
  15. `candidate/saved.blade.php` (`/candidate/saved-jobs`) — Danh sách việc làm đã lưu.
  16. `candidate/applications.blade.php` (`/candidate/applications`) — Lịch sử ứng tuyển, trạng thái, lịch phỏng vấn, nút rút hồ sơ.
  17. `employer/dashboard.blade.php` (`/employer/dashboard`) — Tổng quan NTD (5 thẻ thống kê, tin mới nhất, ứng viên mới nhất).
  18. `employer/company.blade.php` (`/employer/company`) — Cập nhật thông tin doanh nghiệp.
  19. `employer/jobs/index.blade.php` (`/employer/jobs`) — Quản lý danh sách tin tuyển dụng (sửa, đóng/mở, gia hạn 30 ngày, xóa).
  20. `employer/jobs/create.blade.php` (`/employer/jobs/create`) — Tạo tin tuyển dụng mới.
  21. `employer/jobs/edit.blade.php` (`/employer/jobs/{id}/edit`) — Chỉnh sửa tin tuyển dụng (hiển thị lý do từ chối nếu có).
  22. `employer/applications/index.blade.php` (`/employer/applications`) — Quản lý hồ sơ ứng viên, lọc theo tin/trạng thái, xuất CSV, che/mở thông tin liên hệ, modal lên lịch phỏng vấn.
  23. `admin/dashboard.blade.php` (`/admin/dashboard`) — Tổng quan quản trị (6 thẻ thống kê, biểu đồ SVG, bảng thống kê `JOIN/GROUP BY`, tin chờ duyệt, người dùng mới).
  24. `admin/jobs/index.blade.php` (`/admin/jobs`) — Kiểm duyệt tin tuyển dụng (duyệt, từ chối kèm lý do).
  25. `admin/users/index.blade.php` (`/admin/users`) — Quản lý người dùng & xác thực công ty.
  26. `admin/categories/index.blade.php` (`/admin/categories`) — Quản lý ngành nghề (thêm, sửa, xóa, chọn icon).
  27. `admin/permissions.blade.php` (`/admin/permissions`) — Ma trận phân quyền theo vai trò & tra cứu quyền theo người dùng.

### 6.2. Luồng điều hướng chính
```mermaid
flowchart LR
    Guest["Khách (/ , /jobs , /companies)"] --> Auth["Đăng nhập / Đăng ký"]
    Auth -->|role: candidate| Cand["Candidate Workspace (/candidate/dashboard)"]
    Auth -->|role: employer| Emp["Employer Workspace (/employer/dashboard)"]
    Auth -->|role: admin| Adm["Admin Workspace (/admin/dashboard)"]
    Guest -->|Click Xem chi tiết| Detail["Chi tiết việc làm (/jobs/{id})"]
    Detail -->|Nộp hồ sơ| Cand
```

### 6.3. Những giao diện ưu tiên chụp ảnh đưa vào báo cáo
1. Trang chủ (`/` — chế độ sáng và tối).
2. Trang tìm kiếm & bộ lọc (`/jobs`) và Trang chi tiết việc làm (`/jobs/{id}` có khối đánh giá `%` phù hợp và form ứng tuyển).
3. Trang đăng nhập (`/login`) với khối tài khoản demo.
4. Phân hệ Ứng viên: Tổng quan (`/candidate/dashboard`), Quản lý CV (`/candidate/cvs`), Lịch sử ứng tuyển có lịch phỏng vấn (`/candidate/applications`).
5. Phân hệ NTD: Tạo/Sửa tin (`/employer/jobs/create`), Danh sách ứng viên & Modal mời phỏng vấn (`/employer/applications`).
6. Phân hệ Admin: Tổng quan thống kê + biểu đồ (`/admin/dashboard`), Duyệt tin (`/admin/jobs`), Phân quyền (`/admin/permissions`).
7. Ảnh minh họa responsive trên màn hình điện thoại (~390px).

*(Lưu ý: Không tự tạo ảnh giả lập — toàn bộ ảnh chụp phải lấy từ trình duyệt khi chạy ứng dụng thực tế).*

---

## 7. PHÂN TÍCH BẢO MẬT

| Hạng mục | Trạng thái | Cơ chế thực tế đã triển khai (kèm dẫn chứng) | Điểm hạn chế / Chưa có |
|---|---|---|---|
| **Xác thực người dùng** | Đã triển khai | - Session-based Auth (`config/auth.php:40-44`).<br>- Mật khẩu băm Bcrypt (`BCRYPT_ROUNDS=12`, `User` cast `'password' => 'hashed'`, `Hash::make`).<br>- Rate limiting chống brute-force: `throttle:10,1` cho `/login` (`routes/web.php:35`) và `throttle:5,1` cho `/forgot-password` (`routes/web.php:40`).<br>- Chống dò email khi quên mật khẩu (`AuthController.php:197-202`), token reset được băm và hết hạn sau 60 phút (`AuthController.php:209,252`). | - Chưa có xác thực email thực tế (`email_verified_at` chưa kích hoạt luồng gửi mail) và chưa có 2FA/OTP.<br>- Ở môi trường `local`/`testing`, link reset mật khẩu hiển thị trực tiếp trên UI (`AuthController.php:218-220`). |
| **Phân quyền & Kiểm soát truy cập** | Đã triển khai | - 3 lớp middleware: `ActiveUserMiddleware`, `RoleMiddleware`, `EnsurePermission` (`bootstrap/app.php:18-22`).<br>- Chặn tự đăng ký `admin` (`AuthController.php:84`).<br>- Kiểm tra quyền sở hữu ở mức bản ghi: `Cv::where('user_id', Auth::id())`, `JobPost::where('company_id', $company->id)`, `Application::whereIn('job_post_id', $jobIds)`.<br>- `CvDownloadController.php:20-27` kiểm tra quyền chủ CV / Admin / NTD có đơn chưa rút.<br>- Admin không tự khóa chính mình (`AdminController.php:264`). | - Phân quyền động chỉ chỉnh theo vai trò, chưa có audit log ghi lại lịch sử Admin khóa user hoặc đổi quyền. |
| **Quản lý Session** | Bảo vệ một phần | - `session()->regenerate()` sau đăng nhập/đăng ký (`AuthController.php:55,125`).<br>- `session()->invalidate()` + `regenerateToken()` khi đăng xuất hoặc bị khóa (`AuthController.php:47-48,134-135`, `RoleMiddleware.php:28-29`).<br>- `http_only = true`, `same_site = 'lax'`, `serialization = 'json'` (`config/session.php:185,202,231`). | - `SESSION_ENCRYPT=false` (`.env:37`).<br>- `SESSION_SECURE_COOKIE` chưa bật (do chạy HTTP local). |
| **Kiểm tra dữ liệu đầu vào** | Đã triển khai | - Mọi endpoint POST/PUT đều dùng `$request->validate(...)` với `Rule::in`, `Rule::exists`, `max`, `min`, `date`, `url`.<br>- Upload CV kiểm tra `mimes:pdf,doc,docx`, `max:5120` (5MB) (`CandidateController.php:93`, `JobController.php:192`).<br>- Lưu file bằng `Str::uuid()` tránh ghi đè & path traversal (`CandidateController.php:102`). | - Chưa tích hợp quét virus/malware hoặc kiểm tra nội dung magic-bytes sâu hơn ngoài MIME/extension validation của Laravel. |
| **Phòng chống SQL Injection** | Đã triển khai | - Sử dụng Eloquent ORM và Query Builder chuẩn.<br>- Các lệnh `whereRaw` trong `JobController.php:77-91` đều dùng tham số ràng buộc `?` (`[15000000]`, `[25000000]`, `[40000000]`).<br>- Các `DB::raw` trong `AdminController.php:36,91,99,116` chỉ chứa biểu thức SQL tĩnh (`COUNT(*)`, `SUM(...)`). | Không phát hiện truy vấn ghép chuỗi trực tiếp từ input người dùng. |
| **Phòng chống XSS & CSRF** | Đã triển khai | - Toàn bộ Blade views sử dụng `{{ ... }}` tự động escape HTML (kiểm tra toàn thư mục `resources/views` có **0** lần dùng `{!! ... !!}`).<br>- Link phỏng vấn online chỉ render thẻ `<a>` khi khớp `^https?://` kèm `rel="noopener noreferrer"` (`candidate/applications.blade.php:102-103`).<br>- Mọi form đều có `@csrf`; `jobconnect.js:94` gửi header `X-CSRF-TOKEN`. | Không phát hiện lỗ hổng XSS/CSRF rõ ràng trong code đã rà soát. |
| **Bảo vệ thông tin nhạy cảm** | Bảo vệ một phần | - Ẩn SĐT và Email ứng viên (`Str::mask`) khi `status === 'submitted'` cả trên view (`employer/applications/index.blade.php:138,153`) và file CSV xuất ra (`EmployerController.php:366-367`).<br>- NTD không tải được CV của đơn đã rút qua `CvDownloadController`. | - File CV hiện lưu trên disk `public` (`storage/app/public/cvs`) và có symlink `public/storage`, nên về lý thuyết nếu biết chính xác tên file UUID vẫn có thể truy cập URL tĩnh qua web server (thay vì lưu hoàn toàn trong disk `local`/private).<br>- `.env` hiện đặt `APP_DEBUG=true` (phù hợp dev local, cần chuyển `false` khi lên production). |

---

## 8. KẾT QUẢ KIỂM THỬ

### 8.1. Kiểm thử tự động (PHPUnit) — Kết quả chạy thực tế
Trong quá trình rà soát, đã chạy trực tiếp lệnh kiểm thử toàn bộ trên cấu hình `phpunit.xml` (sử dụng **SQLite `:memory:`** và giả lập `Storage` tại `storage/framework/testing`):
```bat
php vendor/bin/phpunit --configuration phpunit.xml --testdox
```

- **Kết quả thực tế quan sát được:**
  - **Tổng số bài test:** `98` tests (`886` assertions)
  - **Đạt (Passed):** `96` tests
  - **Thất bại (Failed):** `2` tests
  - **Thời gian chạy:** `01:05.396` (65.4 giây)

- **Thống kê theo từng Test Suite:**
  1. `Tests\Feature\ExampleTest` (1 test): **1 PASSED**
  2. `Tests\Unit\ExampleTest` (1 test): **1 PASSED**
  3. `Tests\Feature\ExpandedDemoSeederTest` (3 tests): **3 PASSED** (kiểm tra bộ dữ liệu 20 công ty, 50 ứng viên, 120 tin, 50 CV PDF, tính bảo toàn khi seed lại)
  4. `Tests\Feature\JobConnectTest` (54 tests): **54 PASSED** (render trang, tìm kiếm, phân trang, auth, phân quyền, hồ sơ, CV, ứng tuyển 6 tháng, kiểm duyệt tin, lịch phỏng vấn, admin, lưu việc, luồng đầu cuối)
  5. `Tests\Feature\ReviewFixesTest` (18 tests): **16 PASSED, 2 FAILED**
  6. `Tests\Feature\RolePermissionsTest` (10 tests): **10 PASSED** (cấp/thu hồi quyền, kiểm tra URL trực tiếp, quyền phỏng vấn riêng, quyền bắt buộc Admin)
  7. `Tests\Feature\UpgradedFeaturesTest` (11 tests): **11 PASSED** (`JobMatchingService`, lọc kinh nghiệm, thông báo, lý do từ chối, xác thực công ty, quên/đổi mật khẩu, tải CV riêng tư, xóa tin, xuất CSV, sửa/xóa ngành)

- **Chi tiết 2 lỗi phát hiện thực tế và nguyên nhân:**
  1. `ReviewFixesTest::test_validation_messages_are_vietnamese` (`tests/Feature/ReviewFixesTest.php:127`): Mong đợi thông báo `'Hình thức làm việc đã chọn không hợp lệ.'` nhưng thực tế nhận `'The selected type is invalid.'`.
  2. `ReviewFixesTest::test_category_icon_must_come_from_font_awesome_class` (`tests/Feature/ReviewFixesTest.php:280`): Mong đợi thông báo `'Biểu tượng không hợp lệ.'` nhưng thực tế nhận `'The icon field format is invalid.'`.
  - **Nguyên nhân xác định được từ cấu hình:** File `.env` hiện tại đang đặt `APP_LOCALE=en` (`.env:7`), trong khi `.env.example` đặt `APP_LOCALE=vi` (`.env.example:7`) và các thông báo fallback tiếng Việt nằm tại `lang/vi/validation.php`. (Không sửa `.env` trong bước rà soát này theo đúng nguyên tắc giữ nguyên mã nguồn/cấu hình).

### 8.2. Kiểm thử thủ công trên trình duyệt (UI/UX & Responsive)
- Dự án đã xây dựng sẵn 2 bộ tài liệu checklist kiểm thử tay:
  - `HUONG_DAN_TEST.md` (38 mã kiểm thử UI, AU, EM, AD, CA, CV, SV, AP, SEC, RUN — cột Kết quả đang để trống).
  - `KICH_BAN_TEST_WEB.md` (kịch bản 9 phần từ Khách đến Luồng đầu cuối, soạn ngày 18/11/2026).
- **Trạng thái hiện tại:** Kết quả chạy kiểm thử thủ công từng bước trên trình duyệt đối với phiên bản mới nhất hiện **CHƯA XÁC MINH** (chưa có biên bản đánh dấu Đạt/Chưa đạt lưu trong tài liệu).

---

## 9. NỘI DUNG LIÊN QUAN ĐẾN MÃ NGUỒN MỞ

### 9.1. Quản lý mã nguồn với Git & GitHub
- **Repository:** `https://github.com/huypham2a4/jobconnect.git` (`git remote -v`).
- **Lịch sử commit hiện có trong local repo (`git log`):**
  1. `d1a9e0f` — `Initial commit - JobConnect` (113 files, 19.805 dòng thêm mới).
  2. `5b5776b` — `Cập nhật JobConnect: rà soát nghiệp vụ, giao diện và 34 tỉnh thành` (cập nhật controller, middleware phân quyền, service matching, thông báo, 34 tỉnh thành, tài liệu, test và dữ liệu mẫu mở rộng).

### 9.2. Thư viện, Framework mã nguồn mở và Giấy phép
- **Giấy phép các thành phần sử dụng:** Laravel `v13.37.0`, Tinker, Faker, Pint, Pail, Pao, Boost, Collision sử dụng giấy phép **MIT**; PHPUnit và Mockery sử dụng giấy phép **BSD-3-Clause** (xác minh từ `composer.lock`).
- **Giấy phép của dự án JobConnect:** File `composer.json:7` đang giữ `"license": "MIT"` (mặc định của khung `laravel/laravel`), **tuy nhiên chưa có tệp `LICENSE` hoặc `LICENSE.md`** trong thư mục gốc dự án. Vì vậy, tình trạng công bố giấy phép chính thức của đồ án ở mức **CHƯA XÁC MINH / CHƯA BỔ SUNG TỆP LICENSE**.

### 9.3. Cài đặt, cấu hình và khởi chạy
- **Cách 1 (Tự động hóa trên Laragon/Windows):** Nhấp đúp `CHAY_JOBCONNECT.bat` (gọi `scratch/jobconnect-local.ps1` và `scratch/setup_local.php`) để tự kiểm tra PHP $\ge$ 8.3, khởi động Laragon/MySQL, tạo DB `jobconnect`, chạy `migrate`, nạp dữ liệu mẫu lần đầu, tạo symlink `public/storage` và chạy server tại `http://127.0.0.1:8000`. Dùng `DUNG_JOBCONNECT.bat` để tắt web server.
- **Cách 2 (Thủ công bằng CLI):** `composer install` $\to$ cấu hình `.env` (`APP_LOCALE=vi`, thông số MySQL) $\to$ `php artisan key:generate` $\to$ `php artisan migrate --seed` $\to$ `php artisan storage:link` $\to$ `php artisan serve`.

### 9.4. Vận dụng kiến thức môn Lập trình Mã nguồn mở
1. **Lập trình PHP 8.3 hướng đối tượng:** Khai báo kiểu trả về (`: View`, `: Response`, `: RedirectResponse`, `: bool`), enum logic, kế thừa `Controller` (helper `uniqueSlug`).
2. **Kiến trúc MVC trên Laravel 13:** Tách biệt Routes (`web.php`), Middleware (`RoleMiddleware`, `EnsurePermission`, `ActiveUserMiddleware`), Controllers, Models (Eloquent ORM) và Blade Views (`layouts`, `components`).
3. **Làm việc với MySQL & SQL:** Migrations, Seeders, Factories, quan hệ `1-1`, `1-N`, `N-N` (pivot `job_post_skill`, `user_skill`, `saved_jobs`), Transaction (`DB::transaction`, `lockForUpdate`), truy vấn thống kê `JOIN` + `COUNT` + `GROUP BY` (`AdminController::dashboard`).
4. **Session, Authentication, Validation & File Upload:** Xác thực session thuần, hash mật khẩu, rate limiting, kiểm tra đầu vào đa ngôn ngữ (`lang/vi/validation.php`), lưu trữ tệp qua `Storage::disk('public')` và kiểm soát tải xuống qua `CvDownloadController`.
5. **Kiểm thử phần mềm nguồn mở:** Tự động hóa kiểm thử bằng PHPUnit + SQLite `:memory:`.

---

## 10. DANH SÁCH HÌNH ẢNH, SƠ ĐỒ VÀ MINH CHỨNG CẦN BỔ SUNG

### 10.1. Sơ đồ cần chuẩn bị (có thể vẽ lại đẹp bằng Draw.io / PlantUML / Mermaid)
1. Sơ đồ kiến trúc tổng thể hệ thống Web MVC (Client $\leftrightarrow$ Laravel Router/Middleware $\leftrightarrow$ Controller/Service $\leftrightarrow$ Eloquent/MySQL & Storage).
2. Sơ đồ Use Case tổng quát và phân rã theo 3 vai trò (`Candidate`, `Employer`, `Admin`).
3. Sơ đồ hoạt động (Activity/Flowchart) cho các luồng lõi: Duyệt tin tuyển dụng; Ứng tuyển (quy tắc 6 tháng); Xét duyệt & Lên lịch phỏng vấn; Kiểm tra phân quyền `EnsurePermission`.
4. Sơ đồ ERD cơ sở dữ liệu (14 bảng nghiệp vụ).

### 10.2. Ảnh chụp màn hình thực tế cần chụp (khi chạy `http://127.0.0.1:8000`)
1. Trang chủ (Sáng & Tối) + Giao diện Responsive Mobile (~390px).
2. Trang Tìm việc làm (`/jobs`) với bộ lọc và kết quả phân trang.
3. Trang Chi tiết tin (`/jobs/{id}`) hiển thị điểm `%` phù hợp kỹ năng và hộp Ứng tuyển.
4. Trang Danh bạ & Hồ sơ công ty (`/companies`, `/companies/{slug}`).
5. Trang Đăng nhập (`/login`) & Đăng ký (`/register`).
6. Phân hệ Ứng viên: Dashboard, Hồ sơ & Kỹ năng, Quản lý CV, Lịch sử ứng tuyển (kèm lịch phỏng vấn).
7. Phân hệ Nhà tuyển dụng: Dashboard, Tạo/Sửa tin, Quản lý ứng viên (ẩn/hiện liên hệ) & Modal mời phỏng vấn.
8. Phân hệ Admin: Dashboard (biểu đồ SVG + thống kê ngành), Kiểm duyệt tin (Duyệt/Từ chối có lý do), Quản lý người dùng, Ngành nghề, Ma trận Phân quyền (`/admin/permissions`).

### 10.3. Minh chứng kỹ thuật cần chụp
1. Kết quả chạy `php vendor/bin/phpunit --configuration phpunit.xml --testdox` (sau khi khắc phục cấu hình `APP_LOCALE=vi` nếu muốn đạt 98/98 pass).
2. Giao diện phpMyAdmin / HeidiSQL hiển thị các bảng trong database `jobconnect` trên Laragon.
3. Ảnh chụp trang GitHub repository (`https://github.com/huypham2a4/jobconnect`) và `git log`.

---

## 11. BẢNG ĐỐI CHIẾU VỚI BÁO CÁO MÔN LẬP TRÌNH DI ĐỘNG

*Tài liệu đối chiếu:* `E:\LTMNM\jobConnect_OS\documents\Nhom9_PhamThanhHuy_Detai13.docx` (Đồ án Nhóm 9 — Xây dựng ứng dụng hỗ trợ tuyển dụng và tìm việc làm bằng Flutter/Dart).

| Nội dung báo cáo cũ (Lập trình di động) | Có thể kế thừa | Cần viết lại | Không còn phù hợp |
|---|---|---|---|
| **Thông tin hành chính, Lời cảm ơn, Mục lục, Danh mục viết tắt/hình/bảng** | Kế thừa cấu trúc, quy chuẩn trình bày (APA/IEEE) | Cập nhật tên môn học (*Lập trình Mã nguồn mở*), GVHD mới, thành viên nhóm thực hiện và thời gian | Thông tin GVHD/tháng năm cũ của môn Di động |
| **Chương 1: Tổng quan** (Lý do chọn đề tài, bài toán thực tế, mục tiêu, đối tượng) | Kế thừa bối cảnh thị trường lao động, bất cập tuyển dụng thủ công và 3 nhóm đối tượng chính | Viết lại phần **Phạm vi đề tài** theo hướng ứng dụng Web PHP/Laravel thay cho Mobile App | Mô tả "Ứng dụng được thiết kế dưới dạng Mobile Application" |
| **Chương 2: Khảo sát hiện trạng & Quy trình nghiệp vụ** (Đăng tin, Tìm việc, Sàng lọc, Phỏng vấn, Kết quả) | Kế thừa mô tả quy trình nghiệp vụ thực tế và các chính sách cốt lõi (kiểm duyệt tin, 6 tháng nộp lại, ẩn liên hệ) | Điều chỉnh chính sách tài khoản (hệ thống web hiện cho phép NTD đăng ký trực tiếp và Admin xác thực bằng `is_verified`, không yêu cầu xác thực giấy phép kinh doanh) | Biểu mẫu giấy dự kiến không liên quan trực tiếp nếu quá dài; yêu cầu phi chức năng dạng "1.000 concurrent users / 99.9% uptime / JWT" (web dùng Session thuần) |
| **Chương 2: Kiến trúc & Công nghệ sử dụng** | Phương pháp trình bày theo lớp (Giao diện – Nghiệp vụ – Dữ liệu) | Viết lại toàn bộ sang **PHP 8.3, Laravel 13 (MVC), Blade, CSS/JS, MySQL 8.4, Laragon, Composer, PHPUnit** | **Flutter, Dart, Skia, Hot Reload, PUB, SQLite/Hive offline, Supabase, Firebase Realtime/Push Notification, Genymotion, Android Emulator, Node.js/Spring Boot/MongoDB/AWS S3** |
| **Chương 3: Phân tích thiết kế (Use Case, Activity/BPMN, Sequence, ERD)** | Kế thừa khung đặc tả Use Case và các luồng nghiệp vụ chính (Đăng tin, Sửa tin, Đóng/Xóa tin, Quản lý CV, Tìm việc, Quản lý user, Thống kê) | Cập nhật Use Case & Sequence sát với web thực tế (bổ sung *Phân quyền động*, *Lưu việc làm*, *Chấm điểm phù hợp kỹ năng*, *Gia hạn tin*, *Thông báo nội bộ*, *Xuất CSV*) | **Nhắn tin với ứng viên (UC-NTD-09)**, **Xử lý tin vi phạm (UC-QTV-06)**, **Tạo/Xuất file Resume theo mẫu (CV Builder)**, **Đăng nhập OTP/Mạng xã hội** |
| **Thiết kế cơ sở dữ liệu** | Không có CSDL MySQL chi tiết trong bản trích xuất cũ | Viết mới hoàn toàn dựa trên **14 bảng nghiệp vụ** & sơ đồ ERD thực tế của Laravel | Mô tả lưu trữ dữ liệu cục bộ Hive/Firebase/Supabase |
| **Thiết kế giao diện** | Cách phân nhóm màn hình theo 3 vai trò | Viết lại toàn bộ theo **27 màn hình Web** (Blade + Responsive) và chụp ảnh thực tế mới | Các màn hình Mobile (Trang nhắn tin, Trang tạo resume...) |
| **Kiểm thử & Bảo mật & Mã nguồn mở** | Không có trong báo cáo cũ (báo cáo cũ dừng ở thiết kế) | Viết mới hoàn toàn dựa trên số liệu rà soát tại Mục 7, Mục 8, Mục 9 | — |

---

## 12. ĐỀ XUẤT BỐ CỤC CHƯƠNG CHO BÁO CÁO MÔN MÃ NGUỒN MỞ

Dựa trên đặc thù môn **Lập trình Mã nguồn mở** và hiện trạng thực tế của dự án **JobConnect**, đề xuất bố cục gồm **5 chương** (thay cho bố cục thiên về phân tích di động của báo cáo cũ):

- **Phần mở đầu:** Lời cảm ơn, Mục lục, Danh mục ký hiệu/viết tắt, Danh mục hình ảnh, Danh mục bảng biểu, Mở đầu.
- **CHƯƠNG 1: TỔNG QUAN ĐỀ TÀI VÀ KHẢO SÁT NGHIỆP VỤ**
  - 1.1. Đặt vấn đề và lý do chọn đề tài
  - 1.2. Mục tiêu và đối tượng sử dụng
  - 1.3. Quy trình nghiệp vụ và các quy tắc hệ thống
  - 1.4. Phạm vi đề tài và giới hạn hiện tại
- **CHƯƠNG 2: CƠ SỞ LÝ THUYẾT VÀ CÔNG NGHỆ MÃ NGUỒN MỞ SỬ DỤNG**
  - 2.1. Tổng quan về phần mềm mã nguồn mở và giấy phép (MIT, BSD-3-Clause)
  - 2.2. Ngôn ngữ PHP 8.3 và Framework Laravel 13 (Kiến trúc MVC, Routing, Middleware, Eloquent ORM, Blade)
  - 2.3. Hệ quản trị cơ sở dữ liệu MySQL và công cụ quản lý gói Composer
  - 2.4. Công nghệ Frontend (HTML5, CSS3, JavaScript thuần, Font Awesome)
  - 2.5. Môi trường phát triển (Laragon, Git/GitHub, PHPUnit)
- **CHƯƠNG 3: PHÂN TÍCH VÀ THIẾT KẾ HỆ THỐNG**
  - 3.1. Yêu cầu chức năng và phi chức năng
  - 3.2. Biểu đồ Use Case và đặc tả các chức năng tiêu biểu (theo 3 vai trò + Khách)
  - 3.3. Kiến trúc hệ thống và cấu trúc thư mục dự án
  - 3.4. Thiết kế cơ sở dữ liệu (Danh sách 14 bảng nghiệp vụ, chi tiết cột/ràng buộc, sơ đồ ERD)
  - 3.5. Thiết kế cơ chế phân quyền động (`role_permissions`) và bảo mật hệ thống
- **CHƯƠNG 4: TRIỂN KHAI XÂY DỰNG VÀ KIỂM THỬ ỨNG DỤNG**
  - 4.1. Cài đặt môi trường, cấu hình và khởi tạo dữ liệu mẫu (`migrations`, `seeders`, `CHAY_JOBCONNECT.bat`)
  - 4.2. Hiện thực các module chính (kèm minh họa giao diện thực tế theo từng phân hệ)
  - 4.3. Hiện thực các tính năng nâng cao (`JobMatchingService`, Notification Center, Xuất CSV, Bảo mật tải CV)
  - 4.4. Kiểm thử hệ thống (Kết quả chạy PHPUnit trên SQLite `:memory:` và kiểm thử chức năng trên trình duyệt)
- **CHƯƠNG 5: KẾT LUẬN VÀ HƯỚNG PHÁT TRIỂN**
  - 5.1. Kết quả đạt được (đối chiếu với yêu cầu môn Mã nguồn mở)
  - 5.2. Hạn chế còn tồn tại
  - 5.3. Hướng phát triển trong tương lai (SMTP Email, CV Builder, Nhắn tin thời gian thực, Triển khai hosting/Docker, Bổ sung file `LICENSE`)
- **Tài liệu tham khảo & Phụ lục** (Hướng dẫn cài đặt nhanh, danh sách tài khoản demo).
