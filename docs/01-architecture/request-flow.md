# Request flow hiện hành

Đối chiếu source `df4b2af9`, 30/11/2026.

## Public read
Ví dụ trang chủ: frontend/app/pages/index.vue → Nitro frontend/server/routes/_api/home.get.ts → fetchBackendPayload ở server/utils/backend-api.ts → GET /api/v1/home → HomeController → Domain/Home → database. Nitro kiểm payload bằng shared/contracts/public-home.ts, normalize hero và trả private/no-store. Tìm request của từng page thật, không giả định mọi route giống nhau.

## Cart và checkout
UI useShopCart + pages/gio-hang, thanh-toan.vue đọc và sửa giỏ qua Nitro _api/cart.get.ts, cart.post.ts, checkout.get.ts → session helper server/utils/backend-session.ts → Laravel /api/v1/cart, /api/v1/checkout. Nút đặt hàng là form POST của trình duyệt tới /api/v1/checkout (Caddy chuyển sang Laravel; local cần NUXT_LOCAL_API_PROXY=1, server/routes/api/v1/[...path].ts). Form lead, đánh giá, tra cứu đơn, ước tính và đếm lượt xem cũng gọi thẳng /api/v1/*. api.php gắn EncryptCookies, AddQueuedCookiesToResponse, StartSession cho nhóm commerce. Cart mutation kiểm action, CSRF token, số lượng và item code ở proxy; backend vẫn phải kiểm nghiệp vụ.

Đặt hàng: ShopController::placeOrder → Domain/Commerce/Shop::placeOrder, transaction ghi order/items/payment, xử lý token checkout/idempotency và trả thanks. reportTransfer chỉ là báo đã chuyển; kế toán xác nhận qua ManualPayment, trạng thái qua OrderLifecycle. Xem [checkout write path](../03-data/checkout-write-path.md).

## Admin
/admin → AdminPanelProvider → Filament resources/pages → model/domain. Đọc quyền và validation cụ thể của resource/action; không sửa thẳng DB từ giao diện. In đơn /admin/orders/{order}/in và phiếu PDF là route web riêng. Preview có signed route và throttle trong api.php.

## Media / SEO / webhook
routes/stateless.php → HealthController, MediaController, SitemapController, MerchantFeedController; Nitro có route proxy tương ứng. Nhất Tín webhook POST /api/integrations/ntl/webhook → NtlWebhookController. Kiểm bảo vệ webhook thực tế trước khi đổi.

Nguồn: [API](../../backend/routes/api.php), [web](../../backend/routes/web.php), [stateless](../../backend/routes/stateless.php), [bootstrap](../../backend/bootstrap/app.php), [Nitro routes](../../frontend/server/routes), [contracts](../../frontend/shared/contracts).

## Địa chỉ đã đổi
Trang trả 404 được [moved-pages.ts](../../frontend/server/plugins/moved-pages.ts) hỏi GET /api/v1/redirect; có đích thì trả 301. Source `df4b2af9` áp dụng cho cả GET và HEAD; production `6aef8b81` mới áp dụng cho GET ([CURRENT](../CURRENT.md)).

## Lịch chạy
[routes/console.php](../../backend/routes/console.php): quét outbox 5 phút; dọn upload tạm hằng giờ; quét media 03:30; dọn lượt xem 03:50; ghi chất lượng dữ liệu 04:10; theo dõi vận đơn 30 phút; báo cáo tuần thứ Hai 08:00 (theo timezone ứng dụng).

Lịch sử PHP: git show 5c35860f:docs/01-architecture/request-flow.md.
