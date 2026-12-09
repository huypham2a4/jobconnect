# BÁO CÁO XÁC MINH BỔ SUNG DỰ ÁN JOBCONNECT

> **Phạm vi:** Tài liệu xác minh thực tế cho Nhiệm vụ 2 nhằm bổ sung minh chứng trước khi viết báo cáo môn **Lập trình Mã nguồn mở**.
> **Nguyên tắc:** Mọi số liệu dưới đây đều thu thập từ kết quả chạy lệnh thực tế và truy vấn chỉ đọc; chưa chỉnh sửa bất kỳ file mã nguồn hay cấu hình nào của ứng dụng.

---

## 1. KẾT QUẢ KIỂM TRA PHPUNIT & ĐỀ XUẤT XỬ LÝ 2 TEST THẤT BẠI

### 1.1. Kết quả chạy PHPUnit hiện tại (trước khi sửa)
Lệnh thực thi:
```bat
php vendor/bin/phpunit --configuration phpunit.xml --testdox
```
- **Cơ sở dữ liệu test:** SQLite `:memory:` (ép trong `phpunit.xml:26-27`).
- **Tổng số bài test:** `98` tests (`886` assertions)
- **Đạt (Passed):** `96` tests
- **Thất bại (Failed):** `2` tests
- **Thời gian chạy:** `01:05.396` (65,398 ms)

### 1.2. Nguyên nhân chính xác của 2 test thất bại
1. `Tests\Feature\ReviewFixesTest::test_validation_messages_are_vietnamese` (`tests/Feature/ReviewFixesTest.php:126-127`):
   - Test gửi `type = 'sai'` tới `employer.jobs.store` và kỳ vọng lỗi `'Hình thức làm việc đã chọn không hợp lệ.'`.
   - Thực tế nhận được: `'The selected type is invalid.'`.
2. `Tests\Feature\ReviewFixesTest::test_category_icon_must_come_from_font_awesome_class` (`tests/Feature/ReviewFixesTest.php:279-280`):
   - Test gửi `icon = 'x" onmouseover="alert(1)'` tới `admin.categories.store` và kỳ vọng lỗi `'Biểu tượng không hợp lệ.'`.
   - Thực tế nhận được: `'The icon field format is invalid.'`.

**Nguyên nhân gốc rễ đã xác minh:**
- Trong `EmployerController::validateJob()` (`app/Http/Controllers/EmployerController.php:101-114`) và `AdminController::storeCategory()` (`app/Http/Controllers/AdminController.php:308-311`), hai rule `type.in` và `icon.regex` không khai báo thông báo tùy chỉnh inline nên Laravel lấy thông báo chuẩn từ thư mục ngôn ngữ (`lang/<locale>/validation.php`).
- Dự án đã có sẵn file tiếng Việt đầy đủ tại `lang/vi/validation.php` (dòng 33: `'in' => ':Attribute đã chọn không hợp lệ.'`, dòng 49: `'regex' => ':Attribute không hợp lệ.'`, dòng 76: `'type' => 'hình thức làm việc'`, dòng 97: `'icon' => 'biểu tượng'`).
- File `.env.example:7` cấu hình `APP_LOCALE=vi`, **nhưng** file `.env:7` đang đặt `APP_LOCALE=en` và `phpunit.xml` không ép biến môi trường `APP_LOCALE=vi`. Khi chạy test, Laravel nạp `APP_LOCALE=en` từ `.env`, dẫn đến trả về thông báo validation tiếng Anh.

### 1.3. Đề xuất phương án sửa tối thiểu (CHỜ PHÊ DUYỆT)
> Theo yêu cầu *"Không tự ý sửa trước khi báo cáo nguyên nhân và phương án"*, chưa thực hiện chỉnh sửa. Có 2 phương án tối thiểu để bạn chọn:

- **Phương án A (Khuyến nghị — sửa cả môi trường chạy lẫn môi trường test):**
  1. Trong `.env`: đổi `APP_LOCALE=en` $\to$ `APP_LOCALE=vi` (đồng bộ với `.env.example`, giúp người dùng thật trên web cũng nhận thông báo validation tiếng Việt).
  2. Trong `phpunit.xml`: thêm `<env name="APP_LOCALE" value="vi" force="true"/>` vào khối `<php>` để bộ test PHPUnit luôn ổn định bất kể cấu hình `.env` trên máy nào.
- **Phương án B (Chỉ sửa môi trường test):**
  - Chỉ thêm `<env name="APP_LOCALE" value="vi" force="true"/>` vào `phpunit.xml`. (Cách này chỉ sửa lỗi PHPUnit, nhưng web chạy thực tế trên máy này vẫn giữ `APP_LOCALE=en` nếu không đổi `.env`).

Sau khi bạn xác nhận cho phép áp dụng, sẽ tiến hành sửa và chạy lại toàn bộ `98` test để cập nhật kết quả mới nhất.

---

## 2. THỐNG KÊ GIT VÀ GITHUB

- **Remote Repository:** `https://github.com/huypham2a4/jobconnect.git` (`origin`)
- **Branch hiện có:**
  - Local: `* main`
  - Remote: `remotes/origin/main`
- **Tổng số commit:** `2` commits
- **Lịch sử commit (`git log`):**

| Mã commit | Tác giả | Thời gian | Nội dung commit |
|---|---|---|---|
| `d1a9e0f` | `Johny-kaine1` | `2026-10-22 09:14:30 +0700` | `Initial commit - JobConnect` (113 files) |
| `5b5776b` | `Tarento1233` | `2026-11-18 16:01:28 +0700` | `Cập nhật JobConnect: rà soát nghiệp vụ, giao diện và 34 tỉnh thành` |

- **Các thư mục chính được theo dõi trong repository (`git ls-tree -d --name-only HEAD`):**
  `app`, `bootstrap`, `config`, `database`, `lang`, `public`, `resources`, `routes`, `scratch`, `storage`, `tests`.
- **Cấu hình bảo vệ & mẫu môi trường:**
  - `.gitignore`: Loại trừ đúng các thành phần nhạy cảm/tạm thời gồm `.env`, `.env.backup`, `.env.production`, `/vendor`, `/node_modules`, `/public/storage`, `/public/build`, `/public/hot`, `*.log`, `.phpunit.result.cache`, `/.phpunit.cache`, `/storage/*.key`.
  - `.env.example`: Cung cấp cấu hình mẫu an toàn (`APP_NAME=Laravel`, `APP_KEY=` trống, `APP_LOCALE=vi`, `DB_CONNECTION=sqlite`, `SESSION_DRIVER=database`, `MAIL_MAILER=log`).
  - `README.md`: Mô tả giới thiệu dự án, yêu cầu PHP $\ge$ 8.3, hướng dẫn cài đặt thủ công trên Laragon và cách chạy nhanh qua `CHAY_JOBCONNECT.bat`, `DUNG_JOBCONNECT.bat`, `KIEM_TRA_TAT_CA.bat`. (Lưu ý: một số đoạn trong `README.md` vẫn còn ghi đường dẫn máy cũ và cấu trúc cũ trước đợt mở rộng tháng 11/2026).

---

## 3. THÔNG TIN GIẤY PHÉP MÃ NGUỒN MỞ

### 3.1. Giấy phép của Framework và các Package trực tiếp (xác minh từ `composer.lock`)
| Thành phần | Phiên bản | Giấy phép | Nguồn chính thức (`composer.lock`) |
|---|---|---|---|
| `laravel/framework` | `v13.37.0` | **MIT** | `https://github.com/laravel/framework.git` |
| `laravel/tinker` | `v3.0.2` | **MIT** | `https://github.com/laravel/tinker.git` |
| `fakerphp/faker` | `v1.24.1` | **MIT** | `https://github.com/FakerPHP/Faker.git` |
| `laravel/boost` | `v2.10.3` | **MIT** | `https://github.com/laravel/boost.git` |
| `laravel/pail` | `v1.2.7` | **MIT** | `https://github.com/laravel/pail.git` |
| `laravel/pao` | `v1.1.5` | **MIT** | `https://github.com/laravel/pao.git` |
| `laravel/pint` | `v1.32.1` | **MIT** | `https://github.com/laravel/pint.git` |
| `nunomaduro/collision` | `v8.9.5` | **MIT** | `https://github.com/nunomaduro/collision.git` |
| `phpunit/phpunit` | `12.5.40` | **BSD-3-Clause** | `https://github.com/sebastianbergmann/phpunit.git` |
| `mockery/mockery` | `1.6.15` | **BSD-3-Clause** | `https://github.com/mockery/mockery.git` |

*(Ngoài ra ở Frontend, CDN sử dụng Font Awesome 6.5.1 Free và Google Fonts `Be Vietnam Pro` — bản quyền chi tiết theo điều khoản của từng nhà cung cấp CDN, chưa kiểm tra sâu từng file font/icon trong repo vì nạp qua CDN).*

### 3.2. Phân biệt giấy phép Framework/Thư viện và giấy phép của JobConnect
- Các thư viện/framework PHP sử dụng trong dự án đều mang giấy phép mã nguồn mở phổ biến (**MIT** và **BSD-3-Clause**), cho phép sử dụng, sửa đổi và phân phối lại với điều kiện giữ thông báo bản quyền gốc.
- Đối với **dự án JobConnect**: file `composer.json:7` có trường `"license": "MIT"` (kế thừa từ skeleton mặc định của `laravel/laravel`), nhưng thư mục gốc dự án **chưa có tệp `LICENSE` hoặc `LICENSE.md`**.
- **Đề xuất cách trình bày chính xác trong báo cáo:**
  - Trình bày rõ dự án được phát triển dựa trên hệ sinh thái mã nguồn mở giấy phép MIT/BSD-3-Clause.
  - Ghi nhận trung thực rằng mã nguồn JobConnect kế thừa khai báo `"license": "MIT"` trong `composer.json`, và kiến nghị bổ sung tệp `LICENSE` (ghi tên nhóm tác giả và năm) ở phần hướng phát triển nếu nhóm muốn phát hành dự án thành phần mềm mã nguồn mở hoàn chỉnh trên GitHub.

---

## 4. SỐ LIỆU CƠ SỞ DỮ LIỆU MYSQL THỰC TẾ (CHỈ ĐỌC)

Kết nối trực tiếp tới MySQL `127.0.0.1:3306`, database `jobconnect` bằng truy vấn `SELECT COUNT(*)` / `GROUP BY` (chỉ đọc):

| # | Tên bảng | Số bản ghi thực tế (MySQL) | Chi tiết phân loại (nếu có) | Số liệu cũ trong `TONG_QUAN_VA_NHAT_KY_DU_AN.md` (24/10/2026) |
|---|---|---:|---|---:|
| 1 | `users` | **9** | `admin`: 1, `employer`: 5, `candidate`: 3 | 79 (1 Admin, 25 NTD, 53 UV) |
| 2 | `companies` | **5** | — | 25 |
| 3 | `categories` | **8** | — | Không ghi cụ thể |
| 4 | `locations` | **35** | 34 tỉnh/thành + `Làm việc từ xa (Remote)` | Không ghi cụ thể |
| 5 | `skills` | **20** | — | Không ghi cụ thể |
| 6 | `job_posts` | **7** | `approved`: 7 (`pending`/`rejected`/`closed`: 0) | 127 (103 công khai, 10 chờ duyệt) |
| 7 | `cvs` | **2** | 2 CV mẫu của An và Bích Ngọc | 52 |
| 8 | `applications` | **3** | `submitted`: 1, `viewed`: 1, `interview`: 1 | 165 |
| 9 | `interviews` | **1** | — | 28 |
| 10 | `job_post_skill` | **23** | — | Không ghi cụ thể |
| 11 | `user_skill` | **11** | — | Không ghi cụ thể |
| 12 | `saved_jobs` | **0** | — | 104 |
| 13 | `role_permissions` | **35** | Đủ 35 quyền mặc định của 3 vai trò | 32 |
| 14 | `user_notifications` | **0** | — | 0 (mới thêm ngày 13/11) |

**Giải thích sự chênh lệch so với tài liệu cũ:**
- Script khởi tạo tự động `scratch/setup_local.php` chỉ chạy `DatabaseSeeder` + `DemoCvSeeder` + `RolePermissionSeeder` khi khởi tạo database mới, **không tự động chạy** `ExpandedDemoSeeder` (bộ dữ liệu 20 công ty, 50 ứng viên, 120 tin).
- Bảng `locations` đã được `Location::syncProvinces()` cập nhật lên **35** bản ghi (34 tỉnh/thành phố + Remote), và `role_permissions` có đủ **35** quyền mặc định sau đợt nâng cấp ngày 13/11/2026.

---

## 5. KẾT QUẢ RÀ SOÁT BẢO MẬT CV

1. **Vị trí lưu file CV:**
   - Khi ứng viên upload CV (`CandidateController.php:102-103` và `JobController.php:212-213`), tệp được lưu vào `storage/app/public/cvs/` (disk `public`) với tên file ngẫu nhiên `cv_{user_id}_{uuid}.{ext}`.
   - Hiện tại thư mục `storage/app/public/cvs/` có 2 tệp CV mẫu (`sample_cv_nguyen_van_an.pdf`, `sample_cv_bich_ngoc.pdf`).
2. **Symlink `public/storage`:**
   - Kiểm tra hệ thống tệp cho thấy `public/storage` là một **Junction** trỏ trực tiếp tới `E:\LTMNM\laragon\www\jobconnect\storage\app\public`.
3. **Cách tạo URL truy cập CV trong ứng dụng:**
   - Toàn bộ 4 nơi hiển thị liên kết mở/tải CV trong giao diện (`candidate/applications.blade.php:51`, `candidate/cvs.blade.php:62`, `candidate/dashboard.blade.php:180`, `employer/applications/index.blade.php:163`) đều dùng `route('cvs.download', $cv->id)` (`/cvs/{id}/download`), **không** dùng `asset('storage/...')` hay `Storage::url(...)`.
4. **Quyền truy cập qua `CvDownloadController` (`/cvs/{id}/download`):**
   - Route `/cvs/{id}/download` nằm trong nhóm middleware `active` (`routes/web.php:47,53`): người chưa đăng nhập bị chuyển hướng về `/login`; tài khoản bị khóa bị đăng xuất và chuyển về `/login`.
   - Trong `CvDownloadController::show()` (`app/Http/Controllers/CvDownloadController.php:20-27`), chỉ 3 đối tượng được phép tải/xem:
     1. `Admin` (`$user->isAdmin()`).
     2. Chủ sở hữu CV (`$cv->user_id === $user->id`).
     3. `Employer` có đơn ứng tuyển **chưa bị rút** (`status != 'withdrawn'`) sử dụng CV đó nộp vào tin của công ty mình.
   - Mọi trường hợp khác đều trả về HTTP `403`.
5. **Rủi ro bảo mật cần lưu ý (truy cập trực tiếp qua URL tĩnh):**
   - Do tệp CV nằm trên disk `public` và có Junction `public/storage`, web server có thể phục vụ trực tiếp file tại `/storage/cvs/<tên_file>` mà không đi qua `CvDownloadController` hay middleware `active` nếu ai đó biết chính xác tên file.
   - Đối với CV upload mới, tên file có `Str::uuid()` nên rất khó đoán; tuy nhiên với 2 file mẫu tên tĩnh (`sample_cv_*.pdf`), URL tĩnh `/storage/cvs/sample_cv_...` có thể truy cập trực tiếp. Đây là điểm cần ghi nhận trung thực là **"bảo vệ ở mức ứng dụng, còn hạn chế ở mức lưu trữ tĩnh"** (có thể khắc phục trong tương lai bằng cách chuyển CV sang disk `local`/private).

---

## 6. KỊCH BẢN KIỂM THỬ THỦ CÔNG (CHUẨN BỊ CHẠY TRÌNH DUYỆT)

Dựa trên `HUONG_DAN_TEST.md` và `KICH_BAN_TEST_WEB.md`, dưới đây là **10 luồng nghiệp vụ trọng tâm** cần thao tác trực tiếp trên trình duyệt tại `http://127.0.0.1:8000` (cột **Kết quả thực tế** để trống để ghi nhận khi thực hiện):

| Mã | Luồng nghiệp vụ | Các bước thực hiện | Dữ liệu đầu vào | Kết quả mong đợi | Kết quả thực tế |
|---|---|---|---|---|---|
| **KT-01** | Khách tìm việc & phân trang | 1. Mở `/jobs`<br>2. Nhập từ khóa, chọn tỉnh thành, khoảng lương, bấm Tìm<br>3. Chuyển trang (nếu nhiều trang) | Từ khóa: `Laravel`, Địa điểm: `TP. Hồ Chí Minh`, Lương: `15-25 triệu` | Chỉ hiển thị tin `approved` còn hạn khớp điều kiện; URL giữ query string | *(Chưa thực hiện)* |
| **KT-02** | Đăng ký & Đăng nhập & Chống brute-force | 1. Đăng ký tài khoản NTD mới tại `/register?role=employer`<br>2. Đăng xuất, thử đăng nhập sai mật khẩu tại `/login` (>10 lần/phút) | Email mới, Tên công ty, Tỉnh: `Hà Nội`; sau đó thử sai mật khẩu | Đăng ký tạo cả `users` và `companies`; đăng nhập sai >10 lần/phút bị chặn `429` | *(Chưa thực hiện)* |
| **KT-03** | Quên mật khẩu & Đổi mật khẩu | 1. Vào `/forgot-password`, nhập email không tồn tại<br>2. Nhập `ungvien@jobconnect.vn`<br>3. Vào `/account/password` đổi mật khẩu | Email không tồn tại: `abc@xyz.test`; Email thật: `ungvien@jobconnect.vn` | Cả 2 trường hợp hiện cùng câu thông báo chung (chỉ local hiện link cho email thật) | *(Chưa thực hiện)* |
| **KT-04** | Quản lý hồ sơ, kỹ năng & CV (Ứng viên) | 1. Đăng nhập `ungvien@jobconnect.vn`<br>2. Cập nhật SĐT & kỹ năng tại `/candidate/profile`<br>3. Upload CV `.pdf` (<5MB) & thử file `.png` tại `/candidate/cvs`<br>4. Thử xóa CV đã ứng tuyển | SĐT: `0912345678`, File `.pdf` hợp lệ & file `.png` không hợp lệ | Lưu kỹ năng thành công; từ chối `.png`; chặn xóa CV đã gắn với đơn ứng tuyển | *(Chưa thực hiện)* |
| **KT-05** | Lưu việc làm & Ứng tuyển (6 tháng) | 1. Bấm bookmark lưu việc trên `/jobs`<br>2. Vào `/candidate/saved-jobs` kiểm tra<br>3. Mở chi tiết tin, chọn CV + thư ngỏ để ứng tuyển<br>4. Tải lại trang và nộp lại lần 2 | Tài khoản `ungvien@jobconnect.vn`, tin đang tuyển chưa từng nộp | Lưu bền vững sau F5/đăng nhập lại; nộp lần 1 thành công; lần 2 bị chặn (quy tắc 6 tháng) | *(Chưa thực hiện)* |
| **KT-06** | Rút hồ sơ & Chặn truy cập CV | 1. Tại `/candidate/applications`, bấm **Rút hồ sơ** ở đơn `submitted`<br>2. Đăng nhập NTD xem hồ sơ đó & thử mở link `/cvs/{id}/download` | Đơn ứng tuyển vừa nộp ở KT-05 | Trạng thái chuyển `Đã rút hồ sơ`; NTD không thấy link CV và bị chặn `403` nếu vào thẳng URL tải CV | *(Chưa thực hiện)* |
| **KT-07** | Đăng tin, Sửa, Gia hạn, Đóng/Mở (NTD) | 1. Đăng nhập `fpt@jobconnect.vn`<br>2. Tạo tin mới hợp lệ tại `/employer/jobs/create`<br>3. Kiểm tra tin chưa xuất hiện công khai<br>4. Gia hạn & Đóng/Mở tin | Tiêu đề: `PHP Developer Test`, Lương: `15-25`, Hạn: `+30 ngày`, Mô tả > 30 ký tự | Tin mới ở trạng thái `Chờ duyệt` (ẩn công khai); gia hạn cộng 30 ngày không tự duyệt | *(Chưa thực hiện)* |
| **KT-08** | Duyệt/Từ chối tin & Thông báo (Admin) | 1. Đăng nhập `admin@jobconnect.vn`<br>2. Vào `/admin/jobs`, từ chối tin kèm lý do, sau đó duyệt lại sau khi NTD sửa<br>3. Kiểm tra chuông thông báo phía NTD | Lý do từ chối: `Bổ sung quyền lợi chi tiết` | NTD nhận thông báo kèm lý do; khi Admin duyệt, tin hiển thị công khai và NTD nhận thông báo | *(Chưa thực hiện)* |
| **KT-09** | Xét duyệt hồ sơ, Lên lịch PV & Xuất CSV | 1. NTD vào `/employer/applications`, kiểm tra SĐT/Email đang bị che<br>2. Chuyển sang `Đã xem xét` $\to$ kiểm tra liên hệ mở<br>3. Lên lịch PV tương lai<br>4. Bấm **Xuất CSV** | Thời gian PV ở tương lai, Hình thức: `Trực tuyến`, Link `https://meet.google.com/...` | Liên hệ mở sau khi xử lý; ứng viên thấy lịch PV & thông báo; file CSV mở Excel không lỗi font | *(Chưa thực hiện)* |
| **KT-10** | Phân quyền động & Khóa tài khoản (Admin) | 1. Admin vào `/admin/permissions`, bỏ quyền `Cập nhật` của `Hồ sơ cá nhân` (Ứng viên), lưu<br>2. Đăng nhập Ứng viên thử sửa hồ sơ<br>3. Admin bật lại quyền & thử khóa tài khoản ứng viên tại `/admin/users` | Vai trò `candidate`, tài khoản `bichngoc@jobconnect.vn` | Khi tắt quyền, Ứng viên bị chặn `403`; khi khóa tài khoản, không thể đăng nhập | *(Chưa thực hiện)* |

---

## 7. DANH SÁCH NHỮNG NỘI DUNG CÒN CHƯA XÁC MINH

1. **Kết quả 98/98 test PHPUnit sau khi sửa `APP_LOCALE`:** Đang chờ bạn xác nhận phương án sửa (Mục 1.3) để thực hiện và chạy lại PHPUnit.
2. **Kết quả kiểm thử thủ công trên trình duyệt (KT-01 đến KT-10):** Chưa có biên bản chạy tay trực tiếp trên trình duyệt kèm ảnh chụp màn hình cho phiên bản hiện tại.
3. **Thông tin bổ sung cho dữ liệu mẫu mở rộng trên MySQL hiện tại:** Database MySQL hiện tại chỉ có dữ liệu cơ bản của `DatabaseSeeder` (9 user, 5 công ty, 7 tin); nếu muốn chụp ảnh báo cáo với dữ liệu phong phú (nhiều trang, biểu đồ nhiều ngành), cần quyết định có chạy bổ sung `ExpandedDemoSeeder` hay không.
4. **Giấy phép chính thức của dự án JobConnect:** Chưa có file `LICENSE` ở thư mục gốc (mới chỉ có `"license": "MIT"` trong `composer.json`).
5. **Ảnh chụp màn hình thực tế & Sơ đồ vẽ hoàn chỉnh:** Cần chụp ảnh giao diện thực tế từ trình duyệt (`http://127.0.0.1:8000`) và hoàn thiện các sơ đồ kiến trúc, Use Case, ERD trước khi ghép vào bản báo cáo Word/Markdown hoàn chỉnh.
