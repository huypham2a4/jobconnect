# BÁO CÁO HOÀN THIỆN DỰ ÁN JOBCONNECT (ĐỢT XÁC MINH & CHUẨN BỊ MINH CHỨNG)

> **Cơ sở thực hiện:** Tiếp nối từ [BAO_CAO_XAC_MINH_BO_SUNG.md](BAO_CAO_XAC_MINH_BO_SUNG.md).
> **Nguyên tắc:** Mọi kết quả PHPUnit, HTTP status và phân tích seeder/mã nguồn đều ghi nhận từ thực tế thực thi; không tự đánh dấu PASS cho kiểm thử thủ công chưa thao tác trên trình duyệt; không chạy seeder hay tạo `LICENSE` khi chưa có xác nhận.

---

## 1. NHỮNG THAY ĐỔI ĐÃ THỰC HIỆN

Trong đợt này, chỉ thực hiện **Phương án A** (đã được phê duyệt) để khắc phục cấu hình ngôn ngữ cho kiểm thử tự động và chạy ứng dụng:

| File đã sửa | Nội dung thay đổi | Mục đích |
|---|---|---|
| `.env` (dòng 7) | Đổi `APP_LOCALE=en` $\to$ `APP_LOCALE=vi` | Đồng bộ với `.env.example`, sử dụng bộ thông báo kiểm tra dữ liệu tiếng Việt tại `lang/vi/validation.php` |
| `phpunit.xml` (dòng 22) | Thêm `<env name="APP_LOCALE" value="vi" force="true"/>` trong khối `<php>` | Đảm bảo PHPUnit luôn chạy với locale `vi` bất kể cấu hình `.env` trên máy khác |
| Config cache | Chạy `php artisan config:clear --no-interaction` | Xóa cache cấu hình trước khi chạy kiểm thử |

*(Không chỉnh sửa bất kỳ file controller, model, migration, seeder hay view nào trong đợt này).*

---

## 2. KẾT QUẢ PHPUNIT SAU XỬ LÝ

Lệnh thực thi:
```bat
php vendor/bin/phpunit --configuration phpunit.xml --testdox
```

- **Trạng thái:** **THÀNH CÔNG TOÀN BỘ (100% PASS)**
- **Tổng số bài test:** `98` tests
- **Passed:** `98`
- **Failed:** `0`
- **Assertions:** `886`
- **Thời gian chạy:** `00:23.306` (`23,309 ms`)
- **Bộ nhớ:** `66.00 MB`
- **CSDL kiểm thử:** SQLite `:memory:` (`phpunit.xml:26-27`)

| Test Suite | Số test | Passed | Failed |
|---|---:|---:|---:|
| `Tests\Feature\ExampleTest` | 1 | 1 | 0 |
| `Tests\Unit\ExampleTest` | 1 | 1 | 0 |
| `Tests\Feature\ExpandedDemoSeederTest` | 3 | 3 | 0 |
| `Tests\Feature\JobConnectTest` | 54 | 54 | 0 |
| `Tests\Feature\ReviewFixesTest` | 18 | 18 | 0 |
| `Tests\Feature\RolePermissionsTest` | 10 | 10 | 0 |
| `Tests\Feature\UpgradedFeaturesTest` | 11 | 11 | 0 |
| **Tổng cộng** | **98** | **98** | **0** |

---

## 3. KẾT QUẢ XÁC MINH BẢO MẬT CV

### 3.1. Kết quả kiểm tra HTTP thực tế
Kiểm thử trên server local (`127.0.0.1:8099`) kết nối MySQL `jobconnect` với `Cv` ID `1` (tệp `sample_cv_nguyen_van_an.pdf`):

| # | Đường dẫn kiểm tra | Đối tượng truy cập | HTTP Status | Content-Type / Kết quả thực tế |
|---:|---|---|---:|---|
| 1 | `/storage/cvs/sample_cv_nguyen_van_an.pdf` | Khách (chưa đăng nhập) | **200** | `application/pdf` (`79,772` bytes) — **Tải trực tiếp được ngoài phân quyền** |
| 2 | `/storage/cvs/sample_cv_bich_ngoc.pdf` | Khách (chưa đăng nhập) | **200** | `application/pdf` (`79,713` bytes) — **Tải trực tiếp được ngoài phân quyền** |
| 3 | `/cvs/1/download` | Khách (chưa đăng nhập) | **302** | Chuyển hướng về `/login` (bị middleware `active` chặn) |
| 4 | `/cvs/1/download` | Chủ sở hữu (`ungvien@jobconnect.vn`) | **200** | `application/pdf` (`79,772` bytes) — Hợp lệ |
| 5 | `/cvs/1/download` | NTD có quyền (`fpt@jobconnect.vn`, đơn chưa rút) | **200** | `application/pdf` (`79,772` bytes) — Hợp lệ |
| 6 | `/cvs/1/download` | NTD không có quyền (`shopee@jobconnect.vn`) | **403** | Forbidden — Bị chặn đúng quy tắc |
| 7 | `/cvs/1/download` | Ứng viên khác (`bichngoc@jobconnect.vn`) | **403** | Forbidden — Bị chặn đúng quy tắc |

### 3.2. Kết luận & Đề xuất chuyển sang Private Disk (CHỜ XÁC NHẬN)
- **Kết luận thực tế:** Tuy toàn bộ giao diện đều gọi `route('cvs.download', $cv->id)` và `CvDownloadController` kiểm soát quyền chặt chẽ, nhưng do tệp CV hiện lưu ở disk `public` (`storage/app/public/cvs`) và có Junction `public/storage`, **ai biết hoặc đoán đúng URL `/storage/cvs/<tên_file>` vẫn có thể tải trực tiếp mà không cần đăng nhập**.
- **Phương án đề xuất (chuyển sang disk `local` / private):**
  1. Đổi vị trí lưu CV từ `Storage::disk('public')` sang `Storage::disk('local')` (thư mục `storage/app/private/cvs/`, không nằm trong `public/storage`).
  2. Cập nhật các vị trí code liên quan:
     - `app/Http/Controllers/JobController.php:213` (`storeAs('cvs', $filename, 'local')`)
     - `app/Http/Controllers/CandidateController.php:103, 149-150`
     - `app/Http/Controllers/CvDownloadController.php:29, 40, 46` (đọc từ `local`, có thể fallback `public` nếu còn tệp cũ)
     - `database/seeders/DemoCvSeeder.php` và `database/seeders/ExpandedDemoSeeder.php`
     - Các file test dùng `Storage::fake('public')` (`JobConnectTest.php`, `ExpandedDemoSeederTest.php`, `UpgradedFeaturesTest.php`, `RolePermissionsTest.php`).
- **Tác động cần lưu ý:** Các tệp CV đang có trong `storage/app/public/cvs/` cần được di chuyển sang `storage/app/private/cvs/` (hoặc giữ fallback đọc cả 2 disk) để không bị lỗi 404 với dữ liệu cũ.

---

## 4. KẾT QUẢ RÀ SOÁT SEEDER VÀ DỮ LIỆU DEMO

### 4.1. Phân tích tác động của từng Seeder
| Seeder | Thao tác thực tế (Tạo / Cập nhật / Xóa) | Khả năng chạy lặp lại | Nguy cơ trùng / ghi đè |
|---|---|---|---|
| `DatabaseSeeder` | Dùng `User::create(...)` tạo 9 user, 5 công ty, 8 ngành, 20 kỹ năng, 7 tin, 2 CV, 3 đơn, 1 lịch PV; sau đó gọi `DemoCvSeeder` và `RolePermissionSeeder`. | **Không an toàn khi chạy lại** trên DB đã có user | Sẽ lỗi SQL `Duplicate entry` trên `users.email` hoặc `slug` |
| `DemoCvSeeder` | Chỉ ghi 2 file PDF mẫu nếu bản ghi `Cv` tồn tại và `Storage::missing($path)`. Không sửa DB, không xóa. | **An toàn** | Không ghi đè file đang có |
| `RolePermissionSeeder` | Dùng `RolePermission::firstOrCreate` tạo quyền còn thiếu trong 35 quyền mặc định. Không xóa/sửa quyền đã tồn tại. | **An toàn** | Giữ nguyên quyền Admin đã thu hồi |
| `ExpandedDemoSeeder` | Chạy trong `DB::transaction`. Dùng `firstOrCreate` theo `slug`/`email`/`(job_post_id, user_id)` và `syncWithoutDetaching` cho `saved_jobs`. Tạo tối đa: **20 NTD** (`hr01..20@demo.jobconnect.test`), **20 công ty**, **120 tin** (96 công khai còn hạn, 4 công khai hết hạn, 10 chờ duyệt, 6 đã đóng, 4 từ chối), **50 ứng viên** (`ungvien01..50@demo.jobconnect.test`, 2 tài khoản cuối bị khóa), **50 CV PDF**, các đơn ứng tuyển, lịch PV và lượt lưu việc. | **An toàn** (đã có test `ExpandedDemoSeederTest` kiểm chứng) | Không nhân bản dữ liệu, không ghi đè chỉnh sửa tay. *Lưu ý nhỏ:* lần chạy đầu tiên sẽ bổ sung thêm 6 đơn ứng tuyển & 2 lượt lưu việc cho `ungvien@jobconnect.vn` và `bichngoc@jobconnect.vn` |

### 4.2. Đề xuất dữ liệu trình diễn
- DB MySQL hiện tại chỉ mới có **7 tin `approved`** (1 trang, mỗi trang hiển thị 9 tin), nên **chưa thể trình diễn chức năng phân trang**, và biểu đồ Admin mới chỉ có ít dữ liệu.
- **Đề xuất:** Sau khi bạn xác nhận, có thể chạy `php artisan db:seed --class=ExpandedDemoSeeder` để có đủ 127 tin (103 tin công khai $\approx$ 12 trang), 25 công ty và 53 ứng viên phục vụ trình diễn tìm kiếm, lọc đa tiêu chí, phân trang tiếng Việt và biểu đồ thống kê Admin.

---

## 5. DANH SÁCH KIỂM THỬ THỦ CÔNG ĐÃ CHUẨN BỊ (RÀ SOÁT KT-01 ĐẾN KT-10)

Qua đối chiếu 10 kịch bản với code và DB MySQL hiện tại, phát hiện **2 điểm cần điều chỉnh** trong kịch bản để thao tác thực tế không bị vướng:
1. **KT-01 (Tìm kiếm & phân trang):** Với DB hiện tại (7 tin `approved`), nhập `Laravel` + `TP. Hồ Chí Minh` + `15-25 triệu` sẽ ra **0 kết quả** (tin Laravel hiện tại là `25 - 45 Triệu`) và không có trang 2. **Đề xuất thay thế:** Nếu chưa chạy `ExpandedDemoSeeder`, dùng từ khóa `Laravel` (không lọc lương `15-25 triệu`) để kiểm tra lọc, và chạy `ExpandedDemoSeeder` trước khi test phân trang trang 2.
2. **KT-05 (Ứng tuyển):** Tài khoản `ungvien@jobconnect.vn` đã nộp sẵn vào tin `Senior Laravel / Backend Engineer` (FPT) và `Lead Frontend Developer` (VNG) trong `DatabaseSeeder`. **Đề xuất:** Chọn tin chưa từng nộp (ví dụ `Junior Web Developer (PHP & MySQL)` hoặc tin mới tạo ở KT-07).

| Mã | Luồng & URL | Tài khoản & Dữ liệu đầu vào (đã đối chiếu) | Kết quả mong đợi | Ảnh cần chụp | Kết quả thực tế |
|---|---|---|---|---|---|
| **KT-01** | Tìm việc & phân trang (`/jobs`) | Khách; Từ khóa `PHP` hoặc `Laravel`; (nếu đã chạy `ExpandedDemoSeeder` thì thử thêm lọc lương + trang 2) | Hiển thị đúng tin `approved` còn hạn; URL giữ query string | 1. Thanh lọc `/jobs`<br>2. Phân trang (nếu có >9 tin) | *(Chưa thực hiện)* |
| **KT-02** | Đăng ký NTD & Chống brute-force (`/register?role=employer`, `/login`) | Email mới, Tên công ty, Tỉnh `Hà Nội`; sau đó đăng xuất và thử sai mật khẩu >10 lần/phút | Tạo user + company; >10 lần sai bị `429 Too Many Requests` | 1. Form đăng ký NTD<br>2. Thông báo lỗi đăng nhập / `429` | *(Chưa thực hiện)* |
| **KT-03** | Quên & Đổi mật khẩu (`/forgot-password`, `/account/password`) | Email `abc@xyz.test` (không tồn tại) và `ungvien@jobconnect.vn` | Cùng câu thông báo chung; ở local hiện link reset cho email hợp lệ | 1. Form quên mật khẩu + link demo<br>2. Form đổi mật khẩu | *(Chưa thực hiện)* |
| **KT-04** | Hồ sơ, Kỹ năng & CV (`/candidate/profile`, `/candidate/cvs`) | `ungvien@jobconnect.vn`; SĐT `0912345678`; thử upload `.pdf` (<5MB) và `.png`; thử xóa CV `id=1` | Lưu kỹ năng; nhận `.pdf`, từ chối `.png` bằng tiếng Việt; chặn xóa CV đã ứng tuyển | 1. Trang hồ sơ & kỹ năng<br>2. Trang quản lý CV | *(Chưa thực hiện)* |
| **KT-05** | Lưu việc & Ứng tuyển (`/candidate/saved-jobs`, `/jobs/{id}`) | `ungvien@jobconnect.vn`; chọn tin chưa nộp (vd `Junior Web Developer`); lưu bookmark + nộp CV | Bookmark đổi trạng thái & lưu bền vững; nộp lần 1 thành công, lần 2 bị chặn 6 tháng | 1. Danh sách việc đã lưu<br>2. Hộp ứng tuyển & thông báo thành công | *(Chưa thực hiện)* |
| **KT-06** | Rút hồ sơ & Chặn CV (`/candidate/applications`) | `ungvien@jobconnect.vn` rút đơn `submitted` vừa nộp ở KT-05; sau đó `fpt@jobconnect.vn` mở lại hồ sơ đó | Trạng thái `Đã rút hồ sơ`; NTD không thấy link CV và bị `403` nếu vào `/cvs/{id}/download` | 1. Trạng thái `Đã rút hồ sơ` phía UV<br>2. Ô CV phía NTD sau khi UV rút | *(Chưa thực hiện)* |
| **KT-07** | Tạo, Sửa, Gia hạn, Đóng/Mở tin (`/employer/jobs`) | `fpt@jobconnect.vn`; Tiêu đề `PHP Developer Test`, Lương `15-25`, Hạn `+30 ngày`, Mô tả > 30 ký tự | Tin mới ở `Chờ duyệt` (ẩn công khai); gia hạn cộng 30 ngày giữ nguyên trạng thái | 1. Form tạo tin<br>2. Danh sách tin NTD với trạng thái `Chờ duyệt` | *(Chưa thực hiện)* |
| **KT-08** | Duyệt/Từ chối tin & Thông báo (`/admin/jobs`, `/notifications`) | `admin@jobconnect.vn`; từ chối kèm lý do `Bổ sung quyền lợi`, sau đó NTD sửa & Admin duyệt | NTD nhận thông báo có lý do; sau khi duyệt tin hiện công khai | 1. Trang duyệt tin Admin<br>2. Chuông thông báo & trang `/notifications` | *(Chưa thực hiện)* |
| **KT-09** | Xét duyệt hồ sơ, Lên lịch PV & Xuất CSV (`/employer/applications`) | `fpt@jobconnect.vn`; chuyển `Đã xem xét` $\to$ Lên lịch PV tương lai (`https://meet.google.com/...`) $\to$ Xuất CSV | SĐT/Email mở khóa sau khi duyệt; UV thấy lịch PV; file CSV không lỗi font | 1. Danh sách ứng viên (trước/sau mở liên hệ)<br>2. Modal mời PV & file CSV | *(Chưa thực hiện)* |
| **KT-10** | Phân quyền động & Khóa user (`/admin/permissions`, `/admin/users`) | `admin@jobconnect.vn`; tắt quyền `Cập nhật` `Hồ sơ cá nhân` của `candidate`, kiểm tra, rồi bật lại; khóa/mở khóa `bichngoc@jobconnect.vn` | Tắt quyền $\to$ UV bị `403`; khóa tài khoản $\to$ không đăng nhập được | 1. Ma trận `/admin/permissions`<br>2. Trang `/admin/users` | *(Chưa thực hiện)* |

---

## 6. RÀ SOÁT README, GITHUB VÀ GIẤY PHÉP

### 6.1. Các điểm cũ / không còn chính xác trong `README.md`
1. **Dòng 62:** Ghi đường dẫn máy cũ `D:\Laragon_PHP\laragon\www\DA\jobconnect-main`.
2. **Dòng 75:** Hướng dẫn `php artisan migrate:fresh --seed` dễ gây hiểu nhầm và làm mất dữ liệu nếu chạy trên DB đang dùng.
3. **Dòng 95-101:** Bảng tài khoản demo thiếu `vng@jobconnect.vn`, `momo@jobconnect.vn`, `viettel@jobconnect.vn`, `hoangnam@jobconnect.vn` (và bộ `ExpandedDemoSeeder`).
4. **Dòng 140-166 (Cấu trúc thư mục):**
   - Thiếu các thành phần đã bổ sung: `CompanyController`, `CvDownloadController`, `NotificationController`, `SavedJobController`, `ActiveUserMiddleware`, `EnsurePermission`, `JobMatchingService`, `RolePermission`, `UserNotification`, `config/role_permissions.php`, `config/provinces.php`.
   - Ghi `10 file migration` (thực tế hiện có **18** file migration).
   - Ghi `public/css/` gồm `jobconnect.css & theme-rebirth.css` nhưng bỏ sót `jobconnect-ui.css` (file đang được `layouts/app.blade.php:14` nạp trực tiếp).
   - Ghi `5 phân hệ` trong `routes/web.php` nhưng chưa đề cập `companies`, `notifications`, `permissions`.

### 6.2. Đề xuất nội dung `README.md` mới
Cập nhật `README.md` theo 6 phần gọn và chính xác:
1. Giới thiệu & tính năng thực tế (gồm `JobMatchingService`, Notification Center, Phân quyền động `role_permissions`, 34 tỉnh/thành).
2. Yêu cầu môi trường (PHP 8.3+, Laravel 13.37, MySQL 8.x, Laragon).
3. Cách chạy nhanh (`CHAY_JOBCONNECT.bat`, `DUNG_JOBCONNECT.bat`, `KIEM_TRA_TAT_CA.bat`) và cài đặt thủ công (`migrate --seed` cho DB mới, cảnh báo không dùng `migrate:fresh` trên DB đang có dữ liệu).
4. Danh sách tài khoản demo đầy đủ.
5. Cấu trúc thư mục cập nhật đúng thực tế 11 controllers, 3 middleware, 10 models, 18 migrations, 35 views.
6. Giấy phép & thông tin nhóm thực hiện.

### 6.3. Xác minh lại `composer.json`, `composer.lock` và Giấy phép
- `composer.json:7` khai báo `"license": "MIT"`.
- `composer.lock` xác nhận: 8 package Laravel/hệ sinh thái dùng **MIT** (`laravel/framework v13.37.0`, `laravel/tinker v3.0.2`, `fakerphp/faker v1.24.1`, `laravel/boost v2.10.3`, `laravel/pail v1.2.7`, `laravel/pao v1.1.5`, `laravel/pint v1.32.1`, `nunomaduro/collision v8.9.5`) và 2 package kiểm thử dùng **BSD-3-Clause** (`phpunit/phpunit 12.5.40`, `mockery/mockery 1.6.15`).
- Dự án **chưa có file `LICENSE`** ở thư mục gốc (chờ bạn xác nhận phát hành theo MIT để tạo file).

---

## 7. NHỮNG NỘI DUNG VẪN CHƯA XÁC MINH & DANH SÁCH ẢNH/MINH CHỨNG CẦN THU THẬP

### 7.1. Nội dung vẫn chưa xác minh
1. **Kết quả kiểm thử thủ công KT-01 $\to$ KT-10 trên trình duyệt** (chưa thao tác thực tế trên UI).
2. **Việc chuyển CV sang private disk (`local`)** (đang chờ bạn xác nhận phương án ở Mục 3.2).
3. **Việc chạy `ExpandedDemoSeeder` trên MySQL** (đang chờ bạn xác nhận ở Mục 4.2).
4. **Việc tạo file `LICENSE` (MIT) và cập nhật `README.md`** (đang chờ bạn xác nhận ở Mục 6).

### 7.2. Danh sách ảnh và minh chứng cần thu thập cho báo cáo môn học
- **Ảnh giao diện web thực tế (`http://127.0.0.1:8000`):** Trang chủ (sáng/tối + mobile 390px), Tìm việc (`/jobs`), Chi tiết việc (`/jobs/{id}`), Danh bạ & Hồ sơ công ty (`/companies`), Đăng nhập/Đăng ký, các màn hình KT-01 $\to$ KT-10 của 3 vai trò (`Candidate`, `Employer`, `Admin`).
- **Ảnh minh chứng kỹ thuật:**
  1. Ảnh màn hình terminal chạy `php vendor/bin/phpunit --configuration phpunit.xml --testdox` hiển thị `OK (98 tests, 886 assertions)`.
  2. Ảnh phpMyAdmin / HeidiSQL hiển thị cấu trúc các bảng trong DB `jobconnect`.
  3. Ảnh trang GitHub repository `https://github.com/huypham2a4/jobconnect` và lịch sử commit.
