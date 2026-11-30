# Cấu hình thanh toán và vận chuyển — Laravel hiện hành

Đối chiếu [config/commerce.php](../../backend/config/commerce.php), [config/shipping.php](../../backend/config/shipping.php) ở `df4b2af9`. Trạng thái bật: [tích hợp](README.md).

Secret chỉ đặt trong `runtime/backend.env` (0600); không commit, không đưa vào frontend. Đổi env xong phải tạo lại `backend`, `worker`, `scheduler`.

## VNPay

`VNPAY_ACTIVE`, `VNPAY_TMN_CODE`, `VNPAY_HASH_SECRET`, `VNPAY_ENDPOINT` (mặc định sandbox), `VNPAY_RETURN_URL`, `VNPAY_IPN_URL`. Callback đi qua `GET /api/v1/payment/vnpay`, kiểm chữ ký. Mẫu giá trị URL phải đối chiếu `Payments` và `ShopController` trước khi khai.

## Chuyển khoản

Thông tin tài khoản nhận và QR cấu hình trong Admin. Khách bấm “đã chuyển” chỉ ghi nhận; người có quyền `orders_payment` đối chiếu sao kê rồi xác nhận ([đường ghi checkout](../03-data/checkout-write-path.md)).

## Vận chuyển

Mặc định phí lấy từ bảng Phường/Xã trong Admin; phí 0 nghĩa là nhân viên xác nhận. Chỉ còn adapter Nhất Tín:

| Biến | Ý nghĩa |
|---|---|
| `NTL_MODE` | `mock` (không gọi ra ngoài; bị chặn tạo vận đơn ở production), `sandbox`, `production` |
| `NTL_PRODUCTION_UNLOCKED` | phải `1` thêm vào để dùng production |
| `NTL_WRITE_OPERATIONS_ENABLED` | cho phép tạo/hủy vận đơn |
| `NTL_CHECKOUT_QUOTES` | dùng cước Nhất Tín ở checkout |
| `NTL_LOCATION_CODES_VERIFIED` | chỉ `1` sau khi đối chiếu mã tỉnh/phường |
| `NTL_USERNAME`, `NTL_PASSWORD`, `NTL_PARTNER_ID`, `NTL_WEBHOOK_TOKEN` | thông tin provider |

Webhook: `POST /api/integrations/ntl/webhook`. Trước khi bật gọi thật phải cho `scheduler` đường ra Internet (theo dõi vận đơn chạy ở đó). Diễn tập local: [sandbox-sim](../../tools/sandbox-sim/README.md).

GHN, GHTK, Viettel Post và các biến `SHIPPING_*` thuộc lớp PHP đã gỡ: `git show df4b2af9:docs/08-integrations/commerce-provider-setup.md`.
