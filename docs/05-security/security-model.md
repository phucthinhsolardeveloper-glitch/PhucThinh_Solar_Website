# Mô hình bảo mật — Laravel/Nuxt hiện hành

Đối chiếu source `df4b2af9`, cập nhật tra cứu đơn theo `6710b7cc`. Đây là mô tả cơ chế có trong code, **không phải** kết quả pentest.

| Bề mặt | Cơ chế | Source |
|---|---|---|
| Admin | session, chống CSRF, quyền theo khu vực/thao tác | [auth-rbac](auth-rbac.md) |
| Giỏ hàng, đặt hàng | cookie session + token form; giới hạn tần suất đặt đơn | [Shop](../../backend/app/Domain/Commerce/Shop.php) |
| Form lead, đánh giá | token HMAC không trạng thái (2 giờ), giới hạn theo IP; lead có reCAPTCHA v3 khi bật | [FormToken](../../backend/app/Support/FormToken.php), [LeadSubmission](../../backend/app/Domain/Leads/LeadSubmission.php) |
| Tra cứu đơn | tắt mặc định (công tắc Admin); khi bật: throttle route và giới hạn lần tra sai | [OrderLookup](../../backend/app/Domain/Commerce/OrderLookup.php) |
| Preview | URL ký, throttle | [api.php](../../backend/routes/api.php) |
| Webhook Nhất Tín | 503 khi chưa đặt token; so token bằng `hash_equals`; giới hạn kích thước | [NtlWebhookController](../../backend/app/Http/Controllers/NtlWebhookController.php) |
| VNPay callback | kiểm chữ ký | [Payments](../../backend/app/Domain/Commerce/Payments.php) |
| Media public | chặn đường dẫn có thư mục/file ẩn, whitelist phần mở rộng, `nosniff`, CSP cho SVG | [MediaController](../../backend/app/Http/Controllers/MediaController.php) |
| Upload đánh giá | kiểm nội dung ảnh/video, MIME, kích thước | [ReviewSubmission](../../backend/app/Domain/Reviews/ReviewSubmission.php) |
| Cầu Nuxt → Laravel | allowlist origin chính xác (chống SSRF) | [backend-api.ts](../../frontend/server/utils/backend-api.ts) |
| Header public | `nosniff`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` | [nuxt.config.ts](../../frontend/nuxt.config.ts) |
| IP người dùng | chỉ tin proxy trong `TRUSTED_PROXIES` | [bootstrap/app.php](../../backend/bootstrap/app.php) |
| Bí mật | chỉ ở env backend (0600); Nuxt không nhận DB/app secret; log lọc dữ liệu khách ([LogSafe](../../backend/app/Support/LogSafe.php)) | [deploy](../../deploy/laravel13/README.md) |
| Mạng | DB ở mạng `internal`, không publish cổng | [compose](../../deploy/laravel13/docker-compose.yml) |

Chưa có quét phụ thuộc tự động cho backend. Báo cáo rà soát có ngày nằm ở `docs/10-audits/`.

Baseline thời PHP (các phát hiện về webroot cũ, không mô tả hệ thống hiện hành): `git show df4b2af9:docs/05-security/security-model.md`.
