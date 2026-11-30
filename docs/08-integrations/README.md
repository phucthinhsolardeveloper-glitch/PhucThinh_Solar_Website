# Tích hợp ngoài — trạng thái

Source `6710b7cc`; cấu hình production đọc chỉ đọc ngày 30/11/2026 (chỉ đọc tên chế độ/cờ bật, không đọc khóa).
**Có code ≠ đã bật ≠ đã nghiệm thu.** Admin → Tích hợp (`/admin/tich-hop`) cho biết trạng thái trên server đang xem.

| Tích hợp | Code | Production 30/11 | Nghiệm thu / còn thiếu |
|---|---|---|---|
| Email SMTP qua outbox | `Domain/Outbox`, `app/Mail`, worker | `MAIL_MAILER=smtp` | Đợt này không gửi thử; việc kiểm email thật còn chờ phép |
| reCAPTCHA v3 (lead) | `LeadSubmission` | bật | không thử gửi form trong đợt này |
| Chuyển khoản QR + xác nhận tay | `BankTransfer`, `VietQr`, `ManualPayment` | phụ thuộc cài đặt trong Admin; chưa kiểm | Không có API ngân hàng tự đối soát |
| VNPay | `Payments`, `/api/v1/payment/vnpay` | tắt (`VNPAY_ACTIVE=0`) | chưa thử sandbox thật; chỉ thử với giả lập local |
| Nhất Tín | `Domain/Shipping/NhatTin`, webhook | `NTL_MODE=mock`, ghi vận đơn tắt, báo giá checkout tắt | cần tài khoản, mã tỉnh/phường, cân nặng, đường ra Internet cho `scheduler` |
| Lead sang CRM | `CrmLeadForwarding` | không bật (`CRM_LEADS_ENABLED` không đặt) | phía CRM chưa có endpoint theo [hợp đồng](../10-audits/2026-11-25-lead-zcrm-handoff.md) |
| Merchant feed `/google-shopping.xml` | `MerchantFeed` | trả 200, 274 item lúc đo; cờ feed “verified” tắt | trạng thái trong Merchant Center chưa xác minh |
| GTM | cài đặt `gtm_id` trong Admin | API site trả `GTM-52JWR8Q7` | dữ liệu GA4/Search Console không kiểm trong đợt này |
| Dịch trang (gtranslate) | `plugins/gtranslate.client.ts` | theo source | — |
| Hóa đơn MISA | chưa có | — | [bàn giao tay](misa-invoice-handoff.md) |

Cấu hình: [thanh toán và vận chuyển](commerce-provider-setup.md); biến mẫu [backend.env.example](../../deploy/laravel13/backend.env.example).
## SMTP

Biến `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`,
`MAIL_FROM_NAME`, `MAIL_ADMIN_TO` trong `runtime/backend.env` ([config/mail.php](../../backend/config/mail.php)).
Thiếu `MAIL_ADMIN_TO` thì không có mail báo đơn cho cửa hàng. Đổi xong tạo lại backend, worker, scheduler;
gửi thử ở Admin → Mẫu email (quyền `settings_mail_test`) khi được phép. Mail lỗi xem `php artisan pts:outbox`
và “Việc cần làm”. [smtp-production.md](smtp-production.md) là hướng dẫn thời PHP (lịch sử).

Bản mô tả thời PHP: `git show df4b2af9:docs/08-integrations/README.md`.

Đo lường: [checklist GA4/Merchant/Search Console](../10-audits/2026-11-25-ga4-merchant-gsc-checklist.md) (hồ sơ theo mốc; tài khoản chưa xác minh).
