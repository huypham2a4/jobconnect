<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đặt lại mật khẩu JobConnect</title>
</head>
<body style="margin:0;padding:24px;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border-radius:12px;padding:32px;">
        <tr>
            <td>
                <h2 style="margin:0 0 16px;color:#2563eb;">JobConnect</h2>
                <p>Xin chào <strong>{{ $user->name }}</strong>,</p>
                <p>Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản <strong>{{ $user->email }}</strong>.</p>
                <p style="text-align:center;margin:28px 0;">
                    <a href="{{ $resetUrl }}" style="background:#2563eb;color:#ffffff;text-decoration:none;padding:12px 24px;border-radius:8px;font-weight:bold;display:inline-block;">Đặt lại mật khẩu</a>
                </p>
                <p>Liên kết có hiệu lực trong <strong>{{ $expireMinutes }} phút</strong> và chỉ dùng được một lần.</p>
                <p>Nếu bạn không yêu cầu đặt lại mật khẩu, hãy bỏ qua email này. Mật khẩu hiện tại vẫn được giữ nguyên.</p>
                <p style="font-size:12px;color:#6b7280;word-break:break-all;">Nếu nút không hoạt động, sao chép liên kết sau vào trình duyệt:<br>{{ $resetUrl }}</p>
            </td>
        </tr>
    </table>
</body>
</html>
