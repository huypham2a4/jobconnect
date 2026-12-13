# Kịch bản báo cáo đồ án JobConnect

Soạn ngày 10/12/2026. Làm theo thứ tự từ phần A đến phần F. Phần demo (C) mất khoảng 15–20 phút. Nếu thầy cho ít thời gian, chỉ làm các màn có dấu ⭐.

Mật khẩu mọi tài khoản mẫu: `password`.

| Vai trò | Email | Dùng ở màn |
|---|---|---|
| Admin | `admin@jobconnect.vn` | 2, 3, 9 |
| NTD FPT (đã xác thực) | `fpt@jobconnect.vn` | 3, 5, 6, 7, 8 |
| NTD An Việt Digital (**chưa xác thực**, chưa có MST) | `hr01@demo.jobconnect.test` | 2 |
| NTD VNG (để khóa thử) | `vng@jobconnect.vn` | 9 |
| Ứng viên An | `ungvien@jobconnect.vn` | 4, 6, 7 |

---

## A. Chuẩn bị trước 1 ngày

1. Bật **Laragon → Start All** (MySQL phải chạy).
2. Bấm `KIEM_TRA_TAT_CA.bat` → phải ra **116 tests, 0 failures**. Chụp màn hình kết quả để dự phòng.
3. Bấm `CHAY_JOBCONNECT.bat` → trình duyệt mở `http://127.0.0.1:8000`.
4. Tập thử toàn bộ phần C một lần. Tập xong thì **khôi phục dữ liệu sạch** theo mục F.1, để hôm báo cáo các bước chạy lại y như lúc tập.
5. Chuẩn bị sẵn 1 file CV dạng PDF dưới 5 MB trên Desktop (phòng khi thầy bảo upload thử).
6. Đọc trước phần D (câu hỏi của thầy).

## B. Trước giờ báo cáo 15 phút

1. Bật Laragon → Start All.
2. Mở Terminal trong thư mục `jobconnect-main`, chạy:
   ```bat
   php artisan jobconnect:refresh-demo
   ```
   Lệnh này kéo hạn nộp tin mẫu ra 14–44 ngày tới và dời các lịch phỏng vấn đã qua. Không chạy thì nhiều tin có thể đã hết hạn và không hiện ra.
3. Bấm `CHAY_JOBCONNECT.bat`. Cửa sổ phải có dòng **THONG BAO REALTIME: dang chay o cong 6001** (máy chủ WebSocket cho thông báo tức thời).
4. Mở **2 trình duyệt** (ví dụ Chrome thường + Chrome ẩn danh):
   - Trình duyệt 1: đăng nhập Admin, sau đó dùng cho NTD.
   - Trình duyệt 2 (ẩn danh): để là khách, sau đó đăng nhập Ứng viên An.
5. Phóng to trình duyệt (Ctrl + `+`) khoảng 110–125% cho thầy dễ nhìn.
6. Tắt thông báo Zalo/Messenger trên máy.

---

## C. Kịch bản demo

### Lời mở đầu (1 phút, nói)

> "JobConnect là website tuyển dụng gồm 3 vai trò: **Ứng viên** tìm việc và nộp CV, **Nhà tuyển dụng** đăng tin và xử lý hồ sơ, **Admin** kiểm duyệt tin, xác thực doanh nghiệp và phân quyền. Nhóm em làm bằng Laravel, MySQL, Blade. Ngoài các chức năng cơ bản, nhóm em tập trung vào **quy tắc nghiệp vụ sát thực tế**: chống doanh nghiệp ma, bảo vệ thông tin cá nhân ứng viên, và quy trình xử lý hồ sơ một chiều."

### Màn 1 ⭐: Khách tìm việc (2 phút), trình duyệt 2

| Bước | Thao tác | Chỉ cho thầy thấy / nói |
|---|---|---|
| 1.1 | Mở trang chủ | Thống kê, ngành nghề, tin có nhãn 🔥 **Nổi bật** nằm đầu |
| 1.2 | Vào **Tìm việc**, gõ `Laravel` | Kết quả lọc theo từ khóa |
| 1.3 | Chọn **Hình thức** `Toàn thời gian` + **Mô hình** `Từ xa` | "Hình thức (toàn thời gian/bán thời gian/thực tập) và mô hình (văn phòng/từ xa/kết hợp) là hai thứ khác nhau, nên nhóm em tách riêng, một tin có thể vừa toàn thời gian vừa làm từ xa" |
| 1.4 | Bỏ lọc, chọn sắp xếp **Lương cao nhất** | Tin "Từ X triệu" vẫn xếp đúng chỗ; tin "Thỏa thuận" nằm cuối |
| 1.5 | Mở 1 tin, bấm **Ứng tuyển ngay** | Hiện hộp yêu cầu đăng nhập; đăng nhập xong quay lại đúng tin đó |

> Nói thêm: "Tin chỉ hiện công khai khi **đã được Admin duyệt, còn hạn, doanh nghiệp đã xác thực và tài khoản NTD không bị khóa**."

### Màn 2 ⭐: Doanh nghiệp chưa xác thực, xác thực bằng mã số thuế (3 phút)

Trình duyệt 1, đăng nhập `hr01@demo.jobconnect.test`:

| Bước | Thao tác | Chỉ cho thầy thấy / nói |
|---|---|---|
| 2.1 | Vào **Tổng quan** | Banner vàng "chưa xác thực": tin của công ty chưa được duyệt công khai |
| 2.2 | **Thông tin công ty** → ô Mã số thuế nhập `12345` → Lưu | Báo lỗi: MST phải 10 số (hoặc 10 số-3 số cho chi nhánh) |
| 2.3 | Nhập `0310000001` → Lưu | Lưu thành công, vẫn ghi "Chưa xác thực" |

Đăng xuất, đăng nhập **Admin**:

| Bước | Thao tác | Chỉ cho thầy thấy / nói |
|---|---|---|
| 2.4 | **Duyệt tin** → lọc **Chờ duyệt** | Tin của An Việt Digital có nhãn đỏ "DN chưa xác thực"; bấm **Duyệt** thì bị chặn |
| 2.5 | **Người dùng** → tìm `An Việt` | Hiện MST vừa nhập; bấm **Xác thực DN** |
| 2.6 | Quay lại **Duyệt tin**, duyệt tin `Backend Developer REST API (Middle)` | Duyệt được, tin hiện công khai |

> Nói: "Ngoài thực tế, các trang tuyển dụng đều bắt doanh nghiệp cung cấp giấy phép kinh doanh/MST để chống tin lừa đảo. Nhóm em mô phỏng: phải có MST thì Admin mới xác thực, phải xác thực thì tin mới được duyệt. Nếu doanh nghiệp đổi tên hoặc MST sau khi xác thực thì phải xác thực lại."

### Màn 3 ⭐: FPT đăng tin → Admin duyệt và gắn nổi bật (3 phút)

Trình duyệt 1, đăng xuất Admin, đăng nhập `fpt@jobconnect.vn`:

| Bước | Thao tác | Chỉ cho thầy thấy / nói |
|---|---|---|
| 3.1 | **Tin tuyển dụng → Tạo tin** | Form có 2 ô riêng **Hình thức** và **Mô hình làm việc** |
| 3.2 | Chọn hạn nộp xa hơn 60 ngày | Không cho chọn / báo lỗi: hạn nộp tối đa 60 ngày |
| 3.3 | Điền tin hợp lệ: tiêu đề `Lập trình viên Laravel (Demo báo cáo)`, ngành CNTT, Hồ Chí Minh, Toàn thời gian, **Kết hợp**, lương 15–25, kỹ năng **PHP, Laravel 12, MySQL**, hạn 30 ngày, mô tả trên 30 ký tự → Lưu | Báo gửi duyệt; danh sách ghi **Chờ duyệt** |
| 3.4 | Bấm tiêu đề tin | Xem trước được, có nhãn "Bản xem trước", khách thì không thấy |

Đăng xuất, đăng nhập **Admin**:

| Bước | Thao tác | Chỉ cho thầy thấy / nói |
|---|---|---|
| 3.5 | **Duyệt tin** → tìm `Demo báo cáo` → **Duyệt** | FPT nhận thông báo "đã được duyệt" |
| 3.6 | Bấm **Nổi bật** trên tin đó | Tin lên đầu trang chủ và trang tìm việc (trình duyệt 2 tải lại để thấy) |

### Màn 4 ⭐: Ứng viên nộp hồ sơ (2 phút), trình duyệt 2

Đăng nhập `ungvien@jobconnect.vn`:

| Bước | Thao tác | Chỉ cho thầy thấy / nói |
|---|---|---|
| 4.1 | Mở tin `Lập trình viên Laravel (Demo báo cáo)` | Khung **% phù hợp**: hệ thống so kỹ năng của An với kỹ năng tin yêu cầu |
| 4.2 | **Ứng tuyển ngay** → chọn CV có sẵn → viết thư ngỏ → Gửi | Nộp thành công; nút đổi thành "Bạn đã ứng tuyển vị trí này" |
| 4.3 | **Đã ứng tuyển** | Hồ sơ trạng thái "Đã nộp hồ sơ", có nút **Rút hồ sơ** |

> Nói: "Mỗi tin ứng viên chỉ có 1 hồ sơ đang xét. Nếu rút (ví dụ để sửa CV) thì được nộp lại, nhưng tối đa 2 lần mỗi tin để chống spam."

### Màn 5 ⭐: NTD mở CV → tự chuyển "Đã xem" (3 phút), trình duyệt 1

Đăng xuất Admin, đăng nhập `fpt@jobconnect.vn`:

| Bước | Thao tác | Chỉ cho thầy thấy / nói |
|---|---|---|
| 5.1 | **Hồ sơ ứng viên** → lọc tin `Demo báo cáo` | Thấy An, % phù hợp, thư ngỏ. **SĐT và email đang bị che**, ghi "(Mở CV để xem)" |
| 5.2 | Mở ô trạng thái | Không có "Mời phỏng vấn" (phải dùng nút xếp lịch) |
| 5.3 | Bấm **mở CV** (PDF mở tab mới), quay lại và F5 | Hồ sơ **tự chuyển "Đã xem xét"**, SĐT/email hiện đầy đủ |
| 5.4 | Trình duyệt 2 (An), **không bấm gì** | Ngay khi FPT mở CV: chuông của An rung, số tăng, góc phải hiện hộp "Nhà tuyển dụng đã xem CV của bạn" (**realtime, không cần F5**). F5 thì thấy nút Rút hồ sơ biến mất |

> Nói về realtime: "Thông báo được đẩy qua WebSocket bằng Laravel Reverb. Chấm xanh trên chuông nghĩa là đang kết nối trực tiếp."

> Nói: "Bảo vệ thông tin cá nhân: nhà tuyển dụng chỉ thấy liên hệ khi thật sự xem hồ sơ. Vì CV có sẵn số điện thoại, nên nhóm em coi việc **mở CV là đã xem**, không để chỗ hở."

| Bước | Thao tác | Chỉ cho thầy thấy / nói |
|---|---|---|
| 5.5 | Mở lại ô trạng thái | Chỉ còn các bước đi tiếp, không quay về "Chưa duyệt" được |
| 5.6 | Bấm **Lên lịch phỏng vấn**: thử chọn giờ quá khứ | Báo lỗi: phải ở tương lai |
| 5.7 | Chọn ngày mai 9:00, **Trực tuyến**, link `https://meet.google.com/abc-defg-hij` → Gửi | Trạng thái "Mời phỏng vấn"; khung lịch ghi "Chờ ứng viên xác nhận" |

### Màn 6: Ứng viên phản hồi lịch phỏng vấn (2 phút)

| Bước | Ai | Thao tác | Chỉ cho thầy thấy / nói |
|---|---|---|---|
| 6.1 | An | **Đã ứng tuyển** | Thấy thời gian, link họp bấm được; nút **Xác nhận tham gia** và **Xin đổi lịch** |
| 6.2 | An | **Xin đổi lịch**, ghi `Em bận thi, xin dời sang chiều thứ Sáu` → Gửi | (Để trống lý do sẽ bị bắt nhập) |
| 6.3 | FPT | Nhìn chuông (hộp thông báo hiện ngay), rồi F5 Hồ sơ ứng viên | Thông báo "Ứng viên xin đổi lịch phỏng vấn" hiện tức thì; trong hồ sơ ghi "Ứng viên xin đổi lịch" kèm lý do |
| 6.4 | FPT | **Cập nhật lịch PV** → đổi giờ → Lưu | Quay về "Chờ ứng viên xác nhận" |
| 6.5 | An | **Xác nhận tham gia** | FPT thấy "Ứng viên đã xác nhận tham gia" |
| 6.6 | An | (Tùy chọn) Ở hồ sơ **Frontend Developer ReactJS (Senior) – Bình Minh Creative** (đang "Mời phỏng vấn"; đừng dùng tin Demo báo cáo vì Màn 7 còn cần) Bấm **Không muốn tiếp tục với vị trí này?** → ghi `Em đã nhận việc nơi khác` → **Từ chối phỏng vấn** → đồng ý hộp xác nhận | Hồ sơ chuyển "Đã rút hồ sơ", ghi "Bạn đã từ chối lịch phỏng vấn…"; FPT thấy lịch "Đã hủy" + "Ứng viên từ chối phỏng vấn" kèm lý do, và có thông báo |

> Nói: "Thực tế phỏng vấn là việc hai chiều. Ứng viên có 3 lựa chọn: **xác nhận**, **xin đổi lịch** (bắt buộc ghi lý do, hồ sơ vẫn giữ, NTD xếp lịch mới thì ứng viên xác nhận lại), hoặc **từ chối phỏng vấn**. Từ chối nghĩa là ứng viên không theo vị trí này nữa (ví dụ đã nhận việc nơi khác), nên hệ thống hủy lịch, rút hồ sơ và báo ngay cho NTD để họ mời người khác, không phải chờ người không đến. Đây là cách duy nhất ứng viên rút lui sau khi NTD đã xem hồ sơ."

### Màn 7 ⭐: Kết quả cuối + xuất CSV (1 phút)

| Bước | Ai | Thao tác | Chỉ cho thầy thấy / nói |
|---|---|---|---|
| 7.1 | FPT | Chọn **Trúng tuyển** | Có hộp xác nhận "Kết quả này là cuối cùng..."; đồng ý thì ô chọn biến thành nhãn kết quả, lịch PV chuyển "Đã phỏng vấn" |
| 7.2 | An | Thông báo hiện ngay, bấm vào hộp thông báo | Mở thẳng trang **Đã ứng tuyển**: "Đã trúng tuyển" |
| 7.3 | FPT | **Xuất CSV** | File mở bằng Excel không lỗi tiếng Việt |

> Nói: "Quy trình một chiều: Đã nộp → Đã xem → Phỏng vấn → Trúng tuyển/Chưa phù hợp. Đã báo kết quả cho ứng viên thì không đổi lại được, tránh trường hợp báo đậu rồi đổi thành rớt."

### Màn 8: Sửa tin đã có ứng viên (1 phút)

| Bước | Thao tác | Chỉ cho thầy thấy / nói |
|---|---|---|
| 8.1 | FPT → **Tin tuyển dụng** → **Sửa** tin `Demo báo cáo` | Khung báo: tin đã có ứng viên nên tiêu đề, ngành, khu vực, hình thức, mô hình, cấp bậc bị khóa |
| 8.2 | Sửa mô tả, lưu | Tin về Chờ duyệt; An nhận thông báo "tin đã cập nhật" |
| 8.3 | Bấm **Gia hạn** một tin khác | Hạn cộng 30 ngày nhưng không vượt 60 ngày kể từ hôm nay |

> Nói: "Không cho đổi vị trí tuyển sau khi người ta đã nộp, vì ứng viên nộp cho vị trí A mà tin bị đổi thành vị trí B là không công bằng."

### Màn 9 ⭐: Admin khóa NTD + phân quyền (2 phút)

Trình duyệt 1, đăng nhập **Admin**:

| Bước | Thao tác | Chỉ cho thầy thấy / nói |
|---|---|---|
| 9.1 | **Người dùng** → tìm `vng` → **Khóa** | |
| 9.2 | Trình duyệt 2: mở **Tìm việc**, gõ `VNG`; mở `/companies` | Tin và trang công ty VNG biến mất |
| 9.3 | Admin **Mở khóa** VNG | Tin hiện lại |
| 9.4 | **Phân quyền** → Ứng viên → bỏ **Cập nhật** của Hồ sơ cá nhân → Lưu | |
| 9.5 | An thử sửa hồ sơ cá nhân | Lỗi 403 |
| 9.6 | Admin **bật lại** quyền đó | **Bắt buộc bật lại**, nếu quên thì các màn sau lỗi |

### Màn 10: Bảo mật (1 phút)

| Bước | Thao tác | Chỉ cho thầy thấy / nói |
|---|---|---|
| 10.1 | (An) gõ `http://127.0.0.1:8000/admin/dashboard` | 403 |
| 10.2 | Gõ `http://127.0.0.1:8000/storage/cvs/demo-expanded/candidate-01.pdf` | Không mở được: CV nằm trong thư mục riêng tư, chỉ tải qua đường dẫn có kiểm tra quyền |
| 10.3 | (Tùy chọn) Đăng nhập sai liên tục hơn 10 lần | Bị chặn tạm thời (429) |

### Màn 11: Kiểm thử tự động (30 giây)

Mở ảnh chụp kết quả `KIEM_TRA_TAT_CA.bat` (hoặc chạy thật nếu thầy muốn, mất khoảng 1 phút): **116 tests đều qua**, chạy trên SQLite trong bộ nhớ nên không đụng dữ liệu thật.

### Kết (30 giây, nói)

> "Hướng phát triển: gửi email thật (SMTP) cho thông báo và quên mật khẩu (thông báo trong web đã chạy realtime), tra cứu MST tự động qua dịch vụ của cơ quan thuế, gói đăng tin trả phí, và gợi ý việc làm thông minh hơn (theo kinh nghiệm, lương, địa điểm)."

---

## D. Câu hỏi thầy có thể hỏi

| Câu hỏi | Trả lời gợi ý |
|---|---|
| Phân quyền làm thế nào? | 3 lớp middleware: `role` (đúng vai trò), `permission` (bảng `role_permissions`, map tên route → quyền trong `config/role_permissions.php`), `active` (tài khoản bị khóa thì đăng xuất). Thêm kiểm tra sở hữu: NTD sửa tin công ty khác thì 404. |
| Mật khẩu lưu sao? | Hash bằng bcrypt (`Hash::make`), không lưu dạng chữ. Đăng nhập giới hạn 10 lần/phút. |
| Chống XSS, CSRF? | Blade `{{ }}` tự escape; mọi form có `@csrf`; link phỏng vấn chỉ nhận `http/https` để chặn `javascript:`. |
| CV lưu ở đâu, ai xem được? | `storage/app/private/cvs`, không có đường dẫn công khai. Tải qua `/cvs/{id}/download`: chỉ chủ CV, Admin, hoặc NTD có hồ sơ ứng tuyển dùng CV đó (và hồ sơ chưa rút). |
| % phù hợp tính thế nào? | `JobMatchingService`: số kỹ năng ứng viên có / số kỹ năng tin yêu cầu × 100. ≥75% "Rất phù hợp", ≥45% "Phù hợp". Tin không nêu kỹ năng thì không chấm % (tránh ra 100% vô nghĩa). |
| Sao phải có Admin duyệt tin? | Chống tin lừa đảo, tin đa cấp. Sửa nội dung tin cũng phải duyệt lại, chỉ gia hạn thì không. |
| Sao cần mã số thuế? | Xác minh doanh nghiệp có thật. Hiện kiểm tra định dạng (10 hoặc 13 số) và không trùng; tra cứu thật với cơ quan thuế là hướng phát triển. |
| Sao che số điện thoại? | Bảo vệ dữ liệu cá nhân của ứng viên (Nghị định 13/2023 về bảo vệ dữ liệu cá nhân). Chỉ mở khi NTD mở CV, và lúc đó ứng viên được báo. |
| Sao hạn nộp tối đa 60 ngày? | Tránh tin "treo" đã tuyển xong mà vẫn hiện. Muốn tuyển tiếp thì gia hạn. |
| Sao giới hạn nộp 2 lần? | Cho phép rút để sửa CV rồi nộp lại, nhưng không cho spam một tin. |
| Lượt xem tính thế nào? | Mỗi phiên trình duyệt tính 1 lần; không tính khi chủ tin hoặc Admin xem. |
| Thông báo realtime làm thế nào? | **Laravel Reverb**: máy chủ WebSocket chính thức của Laravel, tương đương SignalR bên .NET. Khi có sự kiện, server tạo bản ghi `user_notifications` rồi phát sự kiện `NotificationCreated` lên **kênh riêng tư** `App.Models.User.{id}`. Trình duyệt dùng Laravel Echo nghe kênh đó: chuông tăng số, hiện hộp thông báo. Kênh riêng tư phải qua `/broadcasting/auth` (kiểm tra đăng nhập và đúng chủ kênh trong `routes/channels.php`), nên không ai nghe lén thông báo người khác. |
| Reverb tắt thì sao? | Web vẫn chạy bình thường: thông báo đã lưu database, chỉ là phải F5 mới thấy. Lỗi gửi được bắt lại và ghi log, không làm hỏng thao tác của người dùng (có test `test_notification_is_still_saved_when_the_websocket_server_is_down`). |
| Sao không dùng polling (hỏi server mỗi vài giây)? | Polling tốn request liên tục dù không có gì mới; WebSocket giữ một kết nối, server chủ động đẩy khi có sự kiện nên tức thì và nhẹ hơn. |
| Quên mật khẩu có gửi mail không? | Chưa. Bản chạy local hiện link đặt lại trên màn hình; triển khai thật thì cấu hình SMTP trong `.env` là gửi được (Laravel hỗ trợ sẵn). Thông báo luôn giống nhau dù email có tồn tại hay không, để không dò được email. |
| Database có những bảng nào? | `users`, `companies`, `job_posts`, `categories`, `locations`, `skills` (+ bảng nối kỹ năng–tin, kỹ năng–ứng viên), `cvs`, `applications`, `interviews`, `saved_jobs`, `user_notifications`, `role_permissions`, `password_reset_tokens`. |
| Test như thế nào? | PHPUnit, 116 test chức năng, database SQLite trong RAM, file giả (`Storage::fake`). Có test cho từng quy tắc nghiệp vụ trong `tests/Feature/BusinessRulesTest.php`. |
| Một người đăng ký vừa là ứng viên vừa là NTD được không? | Không, mỗi email một vai trò. Muốn tuyển dụng thì đăng ký tài khoản NTD riêng (giống các trang thật tách kênh ứng viên và kênh nhà tuyển dụng). |
| Admin có tự tạo được không? | Không, form đăng ký chặn vai trò Admin; Admin được tạo bằng seeder. |

**Mẹo:** câu nào không chắc thì nói "phần này nhóm em chưa làm, hướng phát triển là…". Đừng nói bừa.

---

### D2. Giải thích phân quyền (khi thầy hỏi "sao phân quyền như vậy?")

**Nguyên tắc chung (nói câu này trước):**

> "Nhóm em phân quyền theo 2 nguyên tắc: **đặc quyền tối thiểu** (mỗi vai trò chỉ có đúng những quyền cần cho công việc của mình) và **tách biệt trách nhiệm** (người đăng tin không tự duyệt tin, người duyệt tin không đi đăng tin). Ngoài quyền theo chức năng còn có **phạm vi dữ liệu**: ứng viên chỉ đụng dữ liệu của mình, NTD chỉ đụng dữ liệu công ty mình."

**Ma trận quyền nằm ở đâu:** `config/role_permissions.php` khai báo chức năng, vai trò, thao tác (Xem/Tạo/Cập nhật/Xóa) và map từng route sang một quyền. Bảng `role_permissions` lưu quyền đang bật. Middleware `permission` kiểm tra quyền trước khi vào controller, nên gõ URL trực tiếp cũng bị chặn (403). Dấu "—" trên trang Phân quyền nghĩa là chức năng đó **không có thao tác ấy trong nghiệp vụ**, chứ không phải bị cấm.

**Ứng viên**

| Chức năng | Có | Không có, vì sao |
|---|---|---|
| Tổng quan | Xem | Số liệu do hệ thống tính, không ai tạo/sửa/xóa |
| Hồ sơ cá nhân | Xem, Cập nhật | **Tạo**: hồ sơ tự sinh lúc đăng ký. **Xóa**: hồ sơ gắn với tài khoản và các đơn đã nộp; xóa thì NTD mất dữ liệu đơn ứng tuyển. Muốn ngừng thì Admin khóa tài khoản |
| CV | Đủ 4 quyền | CV là tài sản riêng của ứng viên. Riêng **CV đã dùng nộp** thì không xóa được, vì NTD đang xét hồ sơ dựa trên CV đó |
| Việc đã lưu | Xem, Tạo (lưu), Xóa (bỏ lưu) | **Cập nhật**: một tin đã lưu chỉ có lưu hoặc bỏ, không có gì để sửa |
| Ứng tuyển | Xem, Tạo (nộp), Cập nhật (rút hồ sơ, phản hồi lịch PV) | **Xóa**: đơn ứng tuyển là lịch sử giao dịch giữa 2 bên; NTD đã nhận thì ứng viên không được xóa dấu vết. Thay vào đó là **rút hồ sơ** (đổi trạng thái, vẫn giữ bản ghi). Ứng viên cũng **không sửa CV/thư ngỏ sau khi nộp**: muốn sửa thì rút rồi nộp lại |

**Nhà tuyển dụng**

| Chức năng | Có | Không có, vì sao |
|---|---|---|
| Thông tin công ty | Xem, Cập nhật | **Tạo**: công ty tự tạo khi đăng ký NTD, mỗi tài khoản 1 công ty. **Xóa**: công ty có tin và hồ sơ ứng viên liên quan; xóa sẽ mất dữ liệu của ứng viên |
| Tin tuyển dụng | Đủ 4 quyền | Nhưng **không có quyền duyệt**: tin tạo/sửa đều phải chờ Admin (tách biệt trách nhiệm). **Xóa** chỉ được khi tin chưa có hồ sơ; đã có hồ sơ thì chỉ **Đóng tin** |
| Hồ sơ ứng viên | Xem, Cập nhật (đổi trạng thái) | **Tạo**: hồ sơ do ứng viên nộp, NTD không tự tạo hồ sơ thay người khác. **Xóa**: không được xóa đơn của ứng viên (ứng viên vẫn theo dõi đơn đó; xóa thì ứng viên mất lịch sử) |
| Lịch phỏng vấn | Tạo, Cập nhật | **Xem** riêng: lịch hiện ngay trong trang Hồ sơ ứng viên nên không cần quyền xem riêng. **Xóa**: lịch đã gửi cho ứng viên; muốn hủy thì cập nhật trạng thái (từ chối hồ sơ thì lịch tự hủy) để còn lưu vết |
| Không có gì của Admin | | NTD không duyệt tin, không xem người dùng khác, không sửa ngành nghề: nếu NTD tự duyệt được thì việc kiểm duyệt chống tin lừa đảo mất ý nghĩa |

**Quản trị viên**

| Chức năng | Có | Không có, vì sao |
|---|---|---|
| Tổng quan | Xem (**luôn giữ**) | Khóa cứng để Admin không tự bỏ quyền rồi không vào được hệ thống |
| Kiểm duyệt tin | Xem, Cập nhật (duyệt, từ chối, gắn nổi bật) | **Tạo**: Admin không đăng tin thay doanh nghiệp (tin phải gắn với 1 công ty chịu trách nhiệm). **Xóa**: tin có thể có hồ sơ ứng viên; Admin từ chối tin thay vì xóa, để NTD biết lý do và sửa |
| Người dùng | Xem, Cập nhật (khóa/mở, xác thực DN) | **Tạo**: người dùng tự đăng ký. **Xóa**: xóa tài khoản kéo theo mất hồ sơ, đơn, tin; dùng **khóa** thay cho xóa (có thể mở lại, giữ dữ liệu). Admin không tự khóa chính mình |
| Ngành nghề | Đủ 4 quyền | Danh mục dùng chung do Admin quản lý. Xóa chỉ được khi ngành chưa có tin |
| Phân quyền | Xem, Cập nhật (**luôn giữ**) | Khóa cứng để không có tình huống Admin tự tước quyền phân quyền của mình và cả hệ thống không ai sửa lại được |
| Không có gì của ứng viên/NTD | | Admin không nộp hồ sơ, không đổi trạng thái hồ sơ hay xếp lịch phỏng vấn thay NTD; giữ vai trò trung lập, chỉ kiểm duyệt và quản lý |

**Câu hỏi nối tiếp có thể gặp:**

- *"Sao không có quyền riêng cho từng người mà chỉ theo vai trò?"* → Hệ thống có 3 nhóm người dùng với công việc rõ ràng, phân theo vai trò (RBAC) là đủ và dễ quản lý. Quyền riêng từng tài khoản là hướng phát triển (ví dụ công ty lớn có nhiều HR với quyền khác nhau).
- *"Admin tắt quyền thì sao?"* → Demo được ở Màn 9: bỏ quyền Cập nhật hồ sơ của Ứng viên thì mọi ứng viên bị 403 khi lưu, kể cả gửi request thẳng.
- *"Có quyền rồi thì sửa được dữ liệu người khác không?"* → Không. Quyền chỉ trả lời "được làm loại việc này không"; controller còn kiểm tra **sở hữu**: NTD mở tin công ty khác thì 404, ứng viên mở CV người khác thì 403.

## E. Checklist ngay trước khi bấm demo

- [ ] Laragon Start All, MySQL chạy
- [ ] Đã chạy `php artisan jobconnect:refresh-demo` hôm nay
- [ ] Web mở được `http://127.0.0.1:8000`
- [ ] Đăng nhập xong, chuông có **chấm xanh** (realtime đang kết nối)
- [ ] 2 trình duyệt mở sẵn, đã đăng xuất hết
- [ ] Quyền "Cập nhật Hồ sơ cá nhân" của Ứng viên đang **bật**
- [ ] VNG đang **mở khóa**
- [ ] Ảnh chụp kết quả 116 test có sẵn
- [ ] Có file CV PDF dự phòng trên Desktop

### Sự cố thường gặp

| Hiện tượng | Cách xử lý |
|---|---|
| Trang trắng / lỗi "Connection refused" | MySQL chưa chạy: Laragon → Start All, rồi F5 |
| Tìm việc ra rất ít tin | Quên chạy `refresh-demo`; chạy rồi F5 |
| Không có tin `Backend Developer REST API` ở Màn 2 | Tin đó đã được duyệt lúc tập; khôi phục dữ liệu sạch (F.1) hoặc duyệt tin chờ khác của An Việt Digital |
| An không nộp được tin Demo báo cáo ("đã ứng tuyển") | Đã nộp lúc tập; khôi phục dữ liệu sạch (F.1) |
| Cổng 8000 bận | Dùng địa chỉ cửa sổ `CHAY_JOBCONNECT.bat` báo |
| Chuông không có chấm xanh, thông báo không tự hiện | Reverb chưa chạy: bấm lại `CHAY_JOBCONNECT.bat` (nó chỉ bật thêm Reverb, không mở web trùng). Tạm thời vẫn demo được bằng F5 |
| Lỗi 403 khi sửa hồ sơ | Quên bật lại quyền ở Màn 9.6 |

---

## F. Khôi phục dữ liệu

### F.1. Về dữ liệu sạch sau khi tập (dùng trước buổi báo cáo)

Bản sạch được chụp ngày 10/12/2026, sau khi áp dụng quy tắc mới: `D:\Laragon_PHP\laragon\www\DA\jobconnect_demo_sach_truoc_bao_cao.sql` và thư mục CV `D:\Laragon_PHP\laragon\www\DA\backup_cv_demo_sach\cvs`.

Tắt web (`DUNG_JOBCONNECT.bat`), mở PowerShell rồi chạy lần lượt:

```powershell
cmd /c "D:\Laragon_PHP\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysql.exe -uroot jobconnect < D:\Laragon_PHP\laragon\www\DA\jobconnect_demo_sach_truoc_bao_cao.sql"
```

```powershell
Copy-Item -Recurse -Force D:\Laragon_PHP\laragon\www\DA\backup_cv_demo_sach\cvs\* D:\Laragon_PHP\laragon\www\DA\jobconnect-main\storage\app\private\cvs\
```

Sau đó chạy `php artisan migrate --force` (bản sạch chụp trước khi thêm chức năng từ chối phỏng vấn), rồi `php artisan jobconnect:refresh-demo` và bật web lại. Lệnh khôi phục ghi đè toàn bộ dữ liệu đang có bằng bản sạch.

### F.2. Về bản trước khi sửa nghiệp vụ (chỉ khi cần quay lại hẳn code cũ)

`D:\Laragon_PHP\laragon\www\DA\jobconnect_db_truoc_sua_nghiep_vu_2026-12-10.sql` và `D:\Laragon_PHP\laragon\www\DA\backup_cv_2026-12-10`. Bản này đi với code cũ, không dùng với code hiện tại.
