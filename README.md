# JOBCONNECT - NỀN TẢNG TUYỂN DỤNG & VIỆC LÀM THÔNG MINH

> **Đồ Án Môn Học**: Lập Trình Mã Nguồn Mở (LTMNM)  
> **Đơn Vị**: Trường Đại Học Công Thương TP.HCM (HUIT)  
> **Nhóm Thực Hiện**: Nhóm 9  
> **Nền Tảng Công Nghệ**: Laravel 13 + PHP 8.3 + MySQL (Laragon) + Blade Template + Blade + CSS + JavaScript  

---

**Chạy nhanh trên máy này:** nhấp đúp `CHAY_JOBCONNECT.bat` để mở Laragon, MySQL và web. Dùng `DUNG_JOBCONNECT.bat` để dừng web. Nhấp đúp `KIEM_TRA_TAT_CA.bat` để kiểm thử toàn bộ chức năng trên SQLite tạm, tách biệt dữ liệu MySQL. Xem [HUONG_DAN_TEST.md](HUONG_DAN_TEST.md) để test từng vai trò và biết các giới hạn hiện tại. Nút chạy giữ dữ liệu đã có, không dùng `migrate:fresh`.

## 1. GIỚI THIỆU DỰ ÁN
JobConnect là nền tảng kết nối trực tiếp giữa **Ứng viên (Candidate)**, **Nhà tuyển dụng (Employer)** và được quản lý tập trung bởi **Quản trị viên (Admin)**. Hệ thống được chuyển đổi toàn diện sang mô hình kiến trúc MVC của Laravel 13, vận dụng kiến thức PHP, SQL và Laravel từ các tài liệu thực hành:
- Sử dụng MVC, named routes, route group, middleware và các action quản lý chức năng.
- Xác thực phân quyền session-based bảo mật thuần (không phụ thuộc Breeze/Sanctum).
- Quan hệ Eloquent chặt chẽ (`hasMany`, `belongsTo`, `belongsToMany`, `hasOne`).
- Giao diện sáng/tối, menu tài khoản theo vai trò và bố cục thích ứng điện thoại.
- Lưu việc làm bền vững trong database; tin mới/sửa/mở lại đều cần Admin duyệt.

---

## 2. YÊU CẦU MÔI TRƯỜNG & PHẦN MỀM
- **Hệ thống phát triển**: Laragon (khuyến nghị trên Windows).
- **PHP**: Phiên bản `>= 8.3` (Hiện tại đang chạy trên PHP 8.3.30 ZTS).
- **Cơ sở dữ liệu**: MySQL 8.x / MariaDB.
- **Quản lý gói**: Composer 2.x.
- **Trình duyệt**: Chrome, Edge, Firefox, Brave.

---

## 3. HƯỚNG DẪN CÀI ĐẶT & CHẠY TRÊN LARAGON (TỪNG BƯỚC)

### Bước 1: Khởi động Laragon & Tạo Cơ sở dữ liệu
1. Mở phần mềm **Laragon**, nhấn nút **Start All** để khởi động Apache & MySQL.
2. Mở công cụ quản lý CSDL (nhấn **Database** trong Laragon hoặc truy cập phpMyAdmin tại `http://localhost/phpmyadmin`).
3. Tạo mới một database có tên:
   ```sql
   CREATE DATABASE jobconnect CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

### Bước 2: Thiết lập file môi trường (.env)
1. Đảm bảo file `.env` đã được cấu hình đúng thông số kết nối MySQL:
   ```ini
   APP_NAME=JobConnect
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=jobconnect
   DB_USERNAME=root
   DB_PASSWORD=

   SESSION_DRIVER=file
   CACHE_STORE=file
   FILESYSTEM_DISK=public
   ```

### Bước 3: Cài đặt thư viện phụ thuộc
Mở terminal trong thư mục dự án (`D:\Laragon_PHP\laragon\www\DA\jobconnect-main`):
```bash
composer install
```

### Bước 4: Khởi tạo Application Key
```bash
php artisan key:generate
```

### Bước 5: Chạy Migration & Seeder dữ liệu mẫu
Lệnh này sẽ tự động tạo toàn bộ cấu trúc bảng và nạp tài khoản, dữ liệu mẫu đa dạng:
```bash
php artisan migrate:fresh --seed
```

### Bước 6: Tạo liên kết Storage (Lưu trữ CV & Hình ảnh)
```bash
php artisan storage:link
```

### Bước 7: Khởi chạy máy chủ nội bộ
```bash
php artisan serve --port=8000
```
Truy cập hệ thống tại: **`http://127.0.0.1:8000`**

Mở thêm một cửa sổ terminal để bật máy chủ thông báo realtime (Laravel Reverb, WebSocket, cổng 6001):
```bash
php artisan reverb:start
```
Không bật thì web vẫn chạy, thông báo chỉ hiện khi tải lại trang. Nút `CHAY_JOBCONNECT.bat` tự bật Reverb, `DUNG_JOBCONNECT.bat` tự tắt.

### Bước 8 (trước mỗi buổi demo): Làm mới hạn nộp của dữ liệu mẫu
Dữ liệu mẫu có hạn nộp tính từ ngày seed, nên sau vài tuần nhiều tin bị hết hạn. Lệnh sau kéo hạn nộp của tin đang duyệt/chờ duyệt về 14–44 ngày tới và dời các lịch phỏng vấn đã qua sang những ngày tới (giữ lại 4 tin mẫu cố ý hết hạn):
```bash
php artisan jobconnect:refresh-demo --dry-run   # xem trước
php artisan jobconnect:refresh-demo
```

---

## 4. TÀI KHOẢN TRẢI NGHIỆM HỆ THỐNG (DEMO SEED DATA)

Mật khẩu chung cho tất cả tài khoản mẫu là: **`password`**

| Vai trò (Role) | Email đăng nhập | Mật khẩu | Chức năng nổi bật |
| :--- | :--- | :--- | :--- |
| **Quản trị viên (Admin)** | `admin@jobconnect.vn` | `password` | Duyệt/từ chối tin, khóa/mở người dùng, quản lý danh mục, thống kê Join & Group By. |
| **Nhà tuyển dụng 1** | `fpt@jobconnect.vn` | `password` | Quản lý tin FPT Software, xét duyệt hồ sơ ứng viên, gửi lời mời phỏng vấn, gia hạn tin. |
| **Nhà tuyển dụng 2** | `shopee@jobconnect.vn` | `password` | Quản lý tin Shopee Vietnam, quản lý hồ sơ, cập nhật thông tin công ty. |
| **Ứng viên 1** | `ungvien@jobconnect.vn` | `password` | Xem việc làm, ứng tuyển, quản lý CV (PDF/Docx), theo dõi trạng thái, rút hồ sơ. |
| **Ứng viên 2** | `bichngoc@jobconnect.vn` | `password` | Tìm kiếm theo kỹ năng, nộp hồ sơ kèm thư ngỏ, cập nhật kỹ năng cá nhân. |

---

## 5. DANH SÁCH CHỨC NĂNG THEO VAI TRÒ & QUY TẮC NGHIỆP VỤ

### 1. Phân Hệ Ứng Viên (Candidate)
- **Xác thực**: Đăng ký, đăng nhập tài khoản ứng viên (session-based).
- **Hồ sơ & Kỹ năng**: Cập nhật thông tin liên hệ, tiểu sử, chọn kỹ năng năng lực từ bảng `skills` qua bảng trung gian `user_skill`.
- **Quản lý CV (CRUD)**: Tải lên nhiều phiên bản CV (PDF, DOC, DOCX tối đa 5MB) lưu trữ riêng tư trong `storage/app/private/cvs` (không truy cập trực tiếp qua URL, chỉ tải qua route có kiểm tra quyền), đặt CV mặc định, xem/tải về và xóa CV.
- **Tìm kiếm & Bộ lọc nâng cao**: Tìm việc theo từ khóa, ngành nghề, địa điểm, khoảng lương, **hình thức** (toàn thời gian / bán thời gian / thực tập) và **mô hình làm việc** (tại văn phòng / từ xa / kết hợp); sắp xếp theo mới nhất (tin nổi bật lên đầu), hạn nộp, lương cao nhất; có phân trang.
- **Ứng tuyển việc làm**: Nộp hồ sơ trực tiếp từ CV có sẵn hoặc tải CV mới kèm thư ngỏ cá nhân hóa.
- **Lịch sử & Rút hồ sơ**: Theo dõi tiến độ hồ sơ (`submitted` → `viewed` → `interview` → `accepted` hoặc `rejected`). Có thể rút hồ sơ khi nhà tuyển dụng chưa mở xem; rút rồi được nộp lại (tối đa 2 lần mỗi tin).
- **Phản hồi lịch phỏng vấn**: Xác nhận tham gia, xin đổi lịch (kèm lý do) hoặc từ chối phỏng vấn (rút khỏi vị trí) ngay trong lịch sử ứng tuyển.

### 2. Phân Hệ Nhà Tuyển Dụng (Employer)
- **Đăng ký doanh nghiệp**: Đăng ký tài khoản kèm tự động khởi tạo hồ sơ công ty.
- **Hồ sơ công ty**: Cập nhật tên, **mã số thuế**, quy mô, trụ sở, website, mô tả doanh nghiệp. Đổi tên hoặc mã số thuế sau khi đã xác thực thì phải xác thực lại.
- **CRUD Tin tuyển dụng**: Đăng tin mới, chỉnh sửa thông tin, yêu cầu & đãi ngộ, đóng tin, mở lại hoặc **Gia hạn tin tuyển dụng** thêm 30 ngày (hạn nộp tối đa 60 ngày kể từ hôm nay). Tin đã có ứng viên thì khóa tiêu đề, ngành, khu vực, hình thức, mô hình, cấp bậc.
- **Xét duyệt ứng viên**: Xem danh sách ứng viên nộp theo từng tin, lọc trạng thái, xuất CSV. Mở CV thì hồ sơ tự chuyển "NTD đã xem" và mở khóa liên hệ; trạng thái chỉ đi tiếp, kết quả cuối không đổi lại được.
- **Lên lịch phỏng vấn**: Gửi lời mời phỏng vấn trực tiếp hoặc trực tuyến kèm thời gian, địa điểm, link họp và ghi chú cho ứng viên (lưu tại bảng `interviews`); thấy ứng viên đã xác nhận hay xin đổi lịch.

### 3. Phân Hệ Quản Trị Viên (Admin)
- **Duyệt tin tuyển dụng**: Phê duyệt (chỉ với doanh nghiệp đã xác thực) hoặc từ chối các tin tuyển dụng mới tạo từ nhà tuyển dụng trước khi hiển thị ra trang chủ; gắn/bỏ **Nổi bật** cho tin đã duyệt.
- **Xác thực doanh nghiệp**: Đối chiếu mã số thuế rồi cấp/gỡ huy hiệu xác thực; doanh nghiệp chưa có mã số thuế thì không xác thực được.
- **Quản lý người dùng**: Tra cứu, lọc theo vai trò, khóa hoặc mở khóa tài khoản người dùng vi phạm.
- **Quản trị danh mục**: Thêm mới và quản lý ngành nghề tuyển dụng (`categories`), gán icon và màu sắc.
- **Báo cáo & Thống kê thông minh**:
  - Thống kê phân bổ tin tuyển dụng theo ngành nghề (áp dụng câu lệnh SQL `JOIN` + `GROUP BY`).
  - Thống kê tỷ lệ ứng tuyển theo danh mục (áp dụng `JOIN` nhiều bảng giữa `categories`, `job_posts`, `applications` + `GROUP BY`).

---

## 6. CÁC QUY TẮC NGHIỆP VỤ ĐÃ HIỆN THỰC
1. **Kiểm duyệt hiển thị**: Tin chỉ xuất hiện công khai khi `status = 'approved'`, chưa quá hạn, **doanh nghiệp đã xác thực** và **tài khoản nhà tuyển dụng không bị khóa**. Khóa NTD hoặc hủy xác thực thì tin và trang công ty tự ẩn.
2. **Xác thực doanh nghiệp**: Admin chỉ xác thực được doanh nghiệp đã khai mã số thuế (10 số, chi nhánh thêm `-001`), và chỉ duyệt tin của doanh nghiệp đã xác thực.
3. **Chống spam ứng tuyển**: Mỗi tin chỉ có 1 hồ sơ còn hiệu lực của một ứng viên. Rút hồ sơ thì được nộp lại, tối đa 2 lần nộp cho mỗi tin.
4. **Quyền rút hồ sơ**: Ứng viên chỉ rút được hồ sơ ở trạng thái `submitted` (nhà tuyển dụng chưa mở xem).
5. **Bảo mật thông tin liên hệ**: Số điện thoại và Email của ứng viên được che (`091*******`, `ung***@...`) cho đến khi nhà tuyển dụng mở CV hoặc xử lý hồ sơ. Mở CV thì hồ sơ tự chuyển `viewed` và ứng viên được báo.
6. **Quy trình hồ sơ một chiều**: `submitted` → `viewed` → `interview` → `accepted` / `rejected`; không quay lui, kết quả cuối không đổi lại. Mời phỏng vấn bắt buộc có lịch; từ chối thì lịch phỏng vấn tự hủy.
7. **Lịch phỏng vấn hai chiều**: Ứng viên xác nhận, xin đổi lịch (bắt buộc ghi lý do) hoặc từ chối phỏng vấn (hủy lịch, rút hồ sơ, báo NTD); nhà tuyển dụng đổi lịch thì ứng viên phải xác nhận lại.
8. **Hạn nộp**: Tối đa 60 ngày kể từ hôm nay, áp dụng khi tạo, sửa và gia hạn tin.
9. **Sửa tin**: Mọi chỉnh sửa phải được Admin duyệt lại. Tin đã có ứng viên thì không đổi được tiêu đề, ngành, khu vực, hình thức, mô hình, cấp bậc; ứng viên đã nộp được báo khi tin thay đổi.
10. **Lượt xem**: Mỗi phiên truy cập chỉ tính 1 lượt xem cho một tin; Admin và chủ tin xem trước không được tính.
11. **Độ phù hợp kỹ năng**: Tính theo tỉ lệ kỹ năng yêu cầu ứng viên đã có; tin không nêu kỹ năng thì không chấm phần trăm.
12. **Thông báo realtime**: Thông báo mới được đẩy qua WebSocket (Laravel Reverb + Laravel Echo) lên kênh riêng tư `App.Models.User.{id}`; chỉ chủ tài khoản đăng ký nghe được kênh của mình. Chuông tăng số và hiện hộp thông báo ngay, không cần tải lại trang. Reverb tắt thì thông báo vẫn được lưu và hiện khi tải lại.

---

## 7. CẤU TRÚC THƯ MỤC CHÍNH CỦA DỰ ÁN
```
jobconnect/
├── app/
│   ├── Http/
│   │   ├── Controllers/       # AuthController, JobController, CandidateController, EmployerController, AdminController
│   │   └── Middleware/        # RoleMiddleware (phân quyền session thuần)
│   └── Models/                # User, Company, JobPost, Application, Interview, Cv, Category, Skill, Location
├── database/
│   ├── migrations/            # 10 file migration chuẩn Laravel 13
│   └── seeders/               # DatabaseSeeder dữ liệu mẫu thực tế
├── public/
│   ├── css/                   # jobconnect.css (chuẩn) & theme-rebirth.css (Tái Sinh - Bùng Cháy)
│   ├── js/                    # jobconnect.js (xử lý switch theme, hạt tro than, bộ đếm số liệu, que diêm)
│   └── storage/               # Symlink đến storage/app/public
├── resources/
│   └── views/
│       ├── layouts/           # app.blade.php
│       ├── components/        # alert.blade.php (<x-alert>), input.blade.php (<x-input>)
│       ├── auth/              # login.blade.php, register.blade.php
│       ├── jobs/              # index.blade.php, show.blade.php
│       ├── candidate/         # dashboard, applications, cvs, profile
│       ├── employer/          # dashboard, company, jobs (create, edit, index), applications (index)
│       └── admin/             # dashboard, jobs, users, categories
└── routes/
    └── web.php                # Định tuyến đầy đủ 5 phân hệ với route group & middleware role
```
