# SEO growth — 30/11/2026

Nhánh `feat/pts-seo-growth-20261130`, base `2d68899e`. Commit local, **chưa push, merge, deploy**. Không ghi database,
không đổi GSC/GA4/GTM/GMC, không gửi đơn hay lead thật. Production chỉ nhận GET.
Ngoài phạm vi theo yêu cầu và không đụng: xác minh tồn kho 274 sản phẩm, GTIN, MPN, thương hiệu, merchant gate,
Solar Roof 3D.

## 1. Hiệu năng mobile (đã sửa trong code)

| Thay đổi | Trước | Sau |
|---|---|---|
| Ảnh chính trang sản phẩm | một cỡ 960px | 480/750/960; thẻ preload và tải trước ảnh phụ chọn cùng cỡ |
| Sản phẩm liên quan (cuối trang, khoảng 5.500–6.400px) | 4 ảnh `eager`, `fetchpriority=high` | `lazy` |
| Thẻ sản phẩm lưới/rail trên điện thoại | khai `50vw` | khai gần đúng bề rộng thẻ; máy 412px, DPR 1,75 lấy 320px thay 480px |
| Tablet đến 820px (lưới 2 cột) | khai `33vw`, thiếu nét | khai đúng 2 cột |
| Liên kết bài viết, dự án | có `/` cuối, lệch canonical | không `/`, trùng canonical và sitemap; URL cũ vẫn 200 |

Cỡ ảnh chính được chọn trên bản build:

| Máy | Khung | Trước | Sau |
|---|---|---|---|
| 412px, DPR 1,75 | 412 | 960 | 750 |
| 1440px, DPR 1 | 653 | 960 | 750 |
| 360px và 390px, DPR 3 | 360–390 | 960 | 960 |
| 1440px, DPR 2 | 653 | 960 | 960 |

Máy DPR 3 không đổi cỡ ảnh chính để giữ độ nét. Xem ảnh toàn màn hình vẫn dùng 1600/2000px.

### Đo trước/sau

Lighthouse 13.6.0 mobile, hai bản build local (`2d68899e` và nhánh này) chạy xen kẽ trên cùng máy, cùng dữ liệu công
khai phát lại (`tools/visual-tests/audit/replay-public-api.mjs`), chặn GTM/GA/track, **trung vị 5 lần**.

| Trang | Điểm | LCP | TBT | CLS | Dung lượng |
|---|---|---|---|---|---|
| Sharp 550W | 49 → 49 | 7,91 → 7,42 s | 1.197 → 1.120 ms | 0 → 0 | 2.538 → 2.220 KiB |
| `/san-pham/` | 53 → 55 | 7,55 → 7,25 s | 798 → 720 ms | 0 → 0 | 2.571 → 2.175 KiB |

- Số tuyệt đối **không so được** với production hay bảng ở báo cáo kỹ thuật (bản local khác máy chủ, khác giao thức
  và nén). Chỉ so cột trước/sau.
- Dung lượng giảm 12–15%, ổn định qua các lần đo. LCP trung vị giảm 0,3–0,5 s nhưng khoảng đo còn chồng nhau
  (Sharp 7,42–8,92 → 7,40–7,63 s; danh sách 7,18–7,81 → 7,24–7,58 s): coi là cải thiện nhỏ, cần đo lại sau phát hành.
  TBT dao động 0,5–1,5 s nên **chưa kết luận TBT đổi**.
- Lighthouse chạy trước ba thay đổi sau cùng (liên kết, trình xem ảnh, consent/liên kết đại lý), không đổi cách tải
  ảnh lúc mở trang.
- Liên kết có `/`: kiểm 85 trang SSR, trước 13 biến thể trong mẫu, sau 0. Chưa crawl lại 425 URL; liên kết gõ tay
  trong nội dung bài (nếu có) không do code sinh.

### Chưa sửa

| Mục | Lý do |
|---|---|
| Đại lý LCP (production 8,9 s): phần tử LCP là hộp cookie hiện sau 1,5 s | Đổi thời điểm hoặc cách hiện hộp là quyết định thiết kế/consent |
| Trang chủ | LCP trên điện thoại là tiêu đề chữ; giảm cỡ ảnh hero sẽ giảm nét (khung dọc cắt từ ảnh ngang) |
| Masthead danh mục trên máy DPR 3 tải 1800×600 cho khung cao 156px | Cần ảnh cắt riêng cho điện thoại |
| TBT | Chưa phân tích long task; cần đo trên máy rảnh và dữ liệu CWV thật |

## 2. CTR và dữ liệu CMS (patch, chưa áp dụng)

File: [2026-11-30-seo-growth-cms-patch.json](2026-11-30-seo-growth-cms-patch.json) — 19 mục có `record`, `field`,
`before`, `after`, `status`, `evidence`.

> Cập nhật 30/11 (chiều): code của báo cáo này đã phát hành trong `6aef8b81`; patch CMS vẫn **chưa áp dụng**. 13 mục
> `ready` đã được đối chiếu giá trị thô trên DB production và đóng gói thành manifest
> [`backend/resources/cms-patch/2026-11-30-seo-growth.json`](../../backend/resources/cms-patch/2026-11-30-seo-growth.json)
> (cách chạy ở mục 2.1). Mô tả Oriana 40W trong manifest bỏ cụm "và lối đi" vì bản ghi sản phẩm không nêu ứng dụng này. `before` lấy từ API công khai ngày 30/11 (HTML/văn bản **đã lọc**): sửa đúng
đoạn thay đổi trong Admin, không dán đè cả trường; chép giá trị gốc trong Admin trước khi sửa. Không đổi giá, slug.
File này **thay** bảng đề xuất on-page trong báo cáo product/merchant (bảng cũ dùng thông số chưa đối chiếu).

| Trạng thái | Mục |
|---|---|
| `ready` | Mô tả Oriana 40W; tiêu đề, mô tả MPPT; danh mục tấm pin (2), đèn (1); đại lý (tiêu đề, bỏ câu 2021); 2 tên quạt viết hoa và 2 tiêu đề SEO; liên kết YouTube |
| `ready_after_nameplate_check` | Sharp: tiêu đề, mô tả |
| `needs_owner_approval` | Dòng bảo hành của 3 SKU; nhãn đổi trả 7 ngày |

Đo lại CTR và vị trí 28 ngày sau khi áp dụng, so với mốc GSC 01–26/11 trong các audit 30/11.

### 2.1 Áp dụng 13 mục `ready`

Chỉ chạy được sau khi release có lệnh `pts:cms-field-patch`, và chỉ khi chủ website cho phép ghi CMS. Backup DB trước.

```bash
M=resources/cms-patch/2026-11-30-seo-growth.json
docker exec -u www-data pts-laravel13-backend php artisan pts:cms-field-patch --manifest=$M            # xem trước: 11 thay đổi
docker exec -u www-data pts-laravel13-backend php artisan pts:cms-field-patch --manifest=$M --apply --allow-production --approval-ref=<mã duyệt>
docker exec -u www-data pts-laravel13-backend php artisan pts:cms-field-patch --manifest=$M            # chạy lại: 0 thay đổi
# Hoàn tác: dùng đúng đường dẫn Backup mà lệnh apply in ra
docker exec -u www-data pts-laravel13-backend php artisan pts:cms-field-patch --rollback=<file backup> --apply --allow-production --approval-ref=<mã duyệt>
```

13 mục gồm 11 lần ghi và 2 ô tiêu đề SEO của quạt đang trống (giữ trống, tên trang theo tên sản phẩm). Một trường đã
đổi so với bản duyệt thì cả danh sách dừng, không ghi trường nào. 2 mục chờ tem tấm pin và 4 mục chờ chủ duyệt không có
trong manifest.

### Kiểm chứng thông số

| Sản phẩm | Nguồn hãng | Kết quả |
|---|---|---|
| Sharp NU-JD550 | [Datasheet Sharp NUJD545EN1024](https://www.sharp.eu/api/pim/assetstorage/item/p25960/2410_NUJD_545_550_HC-Mono_Datasheet_EN.pdf) | Khớp: 550 Wp, Voc 50,70 V, 2278×1134×35 mm, 27,5 kg; hiệu suất hãng ghi 21,3% (site 21,29%). Datasheet không có hậu tố **L**: đối chiếu tem. Bảo hành trong tài liệu là điều khoản EU, **không** áp cho Việt Nam |
| ORIANA DB01-1 | Tìm không thấy | Không đưa lumen, pin, IP vào patch |
| BLUE CARBON MPPT-TD4820-PRO | Tìm không thấy (chỉ có trang bên bán model cùng mã khác hãng) | Không đưa 80A/200V vào patch. Cần datasheet/manual của hãng |

### Cần chủ website quyết (record và bằng chứng)

| Việc | Bằng chứng | Ghi chú |
|---|---|---|
| Đổi trả **7 ngày** hay **01 tháng** | `page_item` `product.commitments`; trang `/ho-tro/chinh-sach-doi-tra-va-hoan-tien/` | Patch dùng lời trung tính dẫn về chính sách; quyền đã hứa với đơn đã bán vẫn giữ |
| Bảo hành 3 SKU | `JD-550L` (10 năm), `QUẠT-ĐỨNG-BLUE-CARBON` (1 năm), `PTS-000381` (2 năm / 1 năm) cùng hiện "2 đến 5 năm" ở trường Chính sách mua hàng | Patch chỉ thay dòng khoảng chung |
| Tên dự án | `/du-an-lap-dat-den-nang-luong-mat-troi-tai-nha-nghi-thu-hong`: tiêu đề "Thu Hồng", Khách hàng "Nhà nghỉ Thu Hiền"; dự án `/lap-dat-den-nang-luong-mat-troi-tai-nha-nghi-thu-hien` là bài riêng | Không đề xuất giá trị; cần hợp đồng/biên bản |
| Địa chỉ kho TP.HCM | Site và JSON-LD ghi **387** Trần Xuân Soạn; audit 26/11 (mục "Cần chủ website", số 7) ghi chủ xác nhận **403** là kho | Xác nhận số đúng trước khi cập nhật Google Business/danh bạ |
| Claim trên `/dai-ly/` | Khối tổng quan: "hơn 100 quốc gia", pin ">25 năm", chip ">10 năm", chứng nhận; đoạn mở đầu: "chưa nhiều Đại lý", chương trình "2021 – 2025" đã hết kỳ | Chưa đổi; cần nguồn hoặc quyết định bỏ |
| "Độc quyền" Sharp | Mô tả `JD-550L` | Cần văn bản phân phối |

## 3. GA4 và consent

Chỉ đọc mã; phiên này **không có quyền GA4/GTM**, không lấy số mới. Số gần nhất: audit 30/11 (10–28/11:
3 `purchase`, 1 `generate_lead`, là số sự kiện).

| Mục | Kết quả |
|---|---|
| Đặt hàng khác đã trả tiền | `purchase` bắn khi trạng thái `accepted` (COD), `awaiting_transfer` hoặc `paid`: nghĩa là **đã đặt**, không phải đã thu tiền. Không đổi |
| Chống trùng | Server trả `conversionPending` một lần mỗi đơn trong phiên; client có Set theo token; `transaction_id` = mã đơn |
| Có thể mất sự kiện | SSR đã nhận cờ nhưng trình duyệt không chạy JavaScript; thanh toán xác nhận sau khi khách rời trang không sinh sự kiện mới |
| Giá trị | `value` = tiền hàng, `shipping` riêng; `order_success.order_value` gồm phí ship — kiểm thẻ Ads nào dùng |
| Consent Mode | Mặc định `denied`, đọc lựa chọn trước khi nạp tag |
| Đơn hàng | Không giữ mã quảng cáo; utm chỉ khi đồng ý |
| **Lỗi đã sửa** | Khách bấm "Từ chối" nhưng `gclid/gbraid/wbraid/fbclid` vẫn lưu 30 ngày và đi kèm lead. Nay bị xóa khỏi bộ nhớ máy và địa chỉ nguồn của lead |

Phạm vi sửa: chỉ khi từ chối rõ ràng. Đã đồng ý hoặc chưa chọn: như cũ; utm vẫn giữ. Hệ quả: lead của khách từ chối
không còn mã click để đối chiếu quảng cáo. Lead đã lưu trong database không đổi. Commit riêng (`c370fac7`), revert
được nếu chủ website muốn khác. Còn mở: khách chưa chọn có được lưu mã hay không.

Việc trên giao diện Google (chủ tài khoản):

1. GA4 → Custom definitions (phạm vi sự kiện): `form_source`, `form_kind`, `error_type`.
2. GA4 → Key events: `purchase`, `generate_lead`; `click_zalo`, `click_call` tùy mục tiêu.
3. GTM: không thêm thẻ GA4 Event cho các sự kiện `{ event }` (sẽ đếm đôi); kiểm Consent Overview.
4. Đối chiếu `transaction_id` với đơn thật, tách đơn đã thu tiền. Muốn báo cáo doanh thu đã thu cần quyết nghiệp vụ
   và sự kiện phía server.

## 4. Local SEO, B2B và đại lý

| Kiểm (trang chủ, liên hệ, giới thiệu, đại lý, dự án) | Kết quả |
|---|---|
| Organization + LocalBusiness | Có; trụ sở 424 Trường Chinh, 3 kho là `department`; hotline khớp trang |
| NAP trên site | Nhất quán giữa các trang đã kiểm; xem điểm 387/403 ở mục 2 |
| Canonical | Tự trỏ đúng |
| `sameAs` | Facebook, YouTube (có `?si=`, đã đưa vào patch) |
| Còn thiếu | Kho Gia Lai, kho Đà Nẵng chưa có link bản đồ; JSON-LD chưa có giờ làm việc, tọa độ (giờ mới nằm trong chữ chân trang; chỉ nên khai khi có trường dữ liệu riêng) |
| Trang địa phương | Không tạo mới. Chưa có đủ nội dung thật theo tỉnh |

Code: `/dai-ly/` thêm liên kết tới chính sách bảo hành và giao hàng (cùng khối hai danh mục).

### So sánh trang công khai (30/11, xem một lần; không đo backlink, traffic, thứ hạng)

| Site | Quan sát |
|---|---|
| [kitawa.vn](https://kitawa.vn/) | Sitemap: 388 URL sản phẩm, 833 blog, 368 trang, 131 bộ sưu tập. JSON-LD có giờ mở cửa, tọa độ, vận chuyển. Có bài khai trương đại lý theo tỉnh; trang [hệ thống cửa hàng](https://kitawa.vn/he-thong-cua-hang) ghi "đang cập nhật" |
| [vietnhatsolar.com](https://vietnhatsolar.com/tuyen-dai-ly) | Trang tuyển đại lý riêng, tiêu đề chứa "đại lý đèn năng lượng mặt trời, giá sỉ"; nêu quy trình, bảo hành; JSON-LD `Store` |
| [phuctinsolar.com](https://phuctinsolar.com/tim-dai-ly) | Có trang tìm đại lý và bài tuyển đại lý; các trang đã kiểm không có canonical. Tên gần giống PTS, cần chú ý khi theo dõi truy vấn thương hiệu |
| PTS | Trang đại lý tiêu đề "Hợp tác đại lý" không nêu ngành hàng; ít nội dung quy trình hợp tác |

Không sao chép số công suất, giá, chiết khấu của đối thủ.

### Ba việc đo được

| # | Việc | Mốc và cách đo (28 ngày) |
|---|---|---|
| 1 | Xác nhận địa chỉ 387/403, xác minh Google Business Profile cho điểm đón khách, thêm 2 link bản đồ trong Admin | Lượt gọi, chỉ đường, truy vấn trong GBP; mốc lấy ngày xác minh |
| 2 | Áp tiêu đề đại lý; bổ sung quy trình đăng ký, điều kiện, thời gian phản hồi **do kinh doanh cung cấp** | GSC trang đại lý (audit: 172/1 và 96/3 impression/click); `generate_lead` với `form_source` = `dealer_page`, `dealer_popup` |
| 3 | 2–3 bài dự án B2B có thật (địa phương, thiết bị, số lượng, ngày, ảnh, khách đồng ý), gắn từ danh mục và trang đại lý | Impression, click truy vấn "sản phẩm + tỉnh"; số lead từ trang dự án. Hiện `/du-an-doanh-nghiep` chưa có dự án |

## 5. File Search Console còn thiếu

Không có quyền GSC trong phiên này; không thêm redirect theo suy đoán. Cần export CSV (Lập chỉ mục → Trang → chọn lý
do → Xuất):

1. **Không tìm thấy (404)** — 107 URL.
2. Nhóm **38 URL**: các audit trong repo không ghi tên nhóm; xuất kèm đúng tên lý do hiển thị.
3. **Trang thay thế có thẻ chuẩn thích hợp** (29) để đối chiếu với liên kết `/` đã sửa.
4. Hiệu suất → Trang × Truy vấn, 28 ngày, cho các trang trong patch.

## 6. Kiểm thử

| Kiểm | Kết quả |
|---|---|
| `npm test` | 583/583 |
| `nuxt typecheck`, `nuxt build` | Đạt |
| Trình duyệt: `audit/consent-ad-ids.cjs` (từ chối, đồng ý; POST và reCAPTCHA giả lập) | Đạt |
| Trình duyệt: xem ảnh lớn, ảnh đầu lỗi, chuyển trang từ danh sách sang bài/dự án (không lỗi hydration) | Đạt, script tạm không lưu trong repo |
| `audit/responsive-images.cjs` | Đã dùng cho bảng chọn cỡ ảnh |
| Liên kết mới trang đại lý, 360 và 1440px | Hiện đủ, không tràn ngang |
| Backend Pest/Pint/PHPStan | Không chạy; nhánh không sửa file backend |
| `shop-flow.cjs` | Chưa chạy (cần backend local; không bật Docker) |

Thumbnail trong phép đo do bản phát lại tạo bằng `sharp`, mô phỏng `Thumbnails.php`; trên production cỡ 750px sẽ được
backend tạo ở lần gọi đầu.

## 7. Phát hành và rollback

Chỉ cần phát hành Nuxt; không migration. Tách khỏi release `2d68899e` đang do coordinator xử lý. Trước phát hành:
`shop-flow` trên môi trường có backend, xem trang sản phẩm trên điện thoại thật. Rollback: image Nuxt cũ hoặc revert
từng commit. Patch CMS nếu áp dụng thì dán lại giá trị gốc đã chép. `docs/CURRENT.md` chưa sửa để tránh đụng nhánh
release; cập nhật khi merge.
