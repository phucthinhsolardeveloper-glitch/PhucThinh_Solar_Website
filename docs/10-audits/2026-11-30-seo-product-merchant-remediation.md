# Product SEO / Merchant / on-page — 30/11/2026

Nhánh `feat/pts-seo-product-merchant-20261130`, base `c2e997f0`. Production chỉ đọc (GET HTML, sitemap, feed).
Không sửa production/GSC/GMC/CMS, không đổi slug, routing, canonical hay sitemap. Không deploy.

## A. Kiểm live

| Trang | HTTP | JSON-LD Product | Kết luận |
|---|---|---|---|
| `den-nang-luong-mat-troi-oriana-40w-db01-1` | 200 | Có, không offers/review/rating; "Liên hệ báo giá" | **Lỗi hiện hành** → đã sửa trong code |
| `den-nang-luong-mat-troi-blue-carbon-20w-bct-olj10` | 200 | Như trên | **Lỗi hiện hành** → đã sửa trong code |
| `tam-pin-nang-luong-mat-troi-sharp-550w-mono-nu-jd-550-l` | 200 | Offer 2.255.000 VND, có ảnh và brand, không availability; giá khớp feed | Hợp lệ, giữ nguyên |
| `bo-dieu-khien-sac-nang-luong-mat-troi-mppt-td4820-pro` | 200 | Offer 9.208.000 VND | Hợp lệ |
| `tam-pin-nang-luong-mat-troi-canadian-720wp` | 410, noindex | Không có | Lỗi "thiếu image" là **lịch sử**; giữ ẩn, chờ Google thu thập lại |

Quét 51 URL sản phẩm có trong sitemap nhưng không có trong feed: **49 trang cùng lỗi** (không giá công khai, không
đánh giá), 1 trang chỉ có đánh giá (`JD-L1000`, hợp lệ), 1 trang có Offer nhưng bị loại khỏi feed (SolaX
T-BAT-SYS-LV D150 Pro; audit 19/11 ghi ảnh Shopping 454 px, hôm nay chưa đo lại). GSC mới báo 2 trong số 49.

### Sửa schema

Trang không có Offer và không có đánh giá đã duyệt **không phát node `Product`** nữa; BreadcrumbList và FAQPage giữ
nguyên. Google yêu cầu product snippet có ít nhất một trong `offers`, `review`, `aggregateRating`
([tài liệu](https://developers.google.com/search/docs/appearance/structured-data/product-snippet)); không bịa giá hay
đánh giá. Đánh đổi: 49 trang này không còn dữ liệu có cấu trúc Product (vốn không đủ điều kiện hiển thị). Khi có giá
công khai hoặc đánh giá, node tự trở lại. Trang có Offer hoặc rating không đổi.

### Cảnh báo không bắt buộc: giữ nguyên

| Cảnh báo | Lý do chưa khai | Cần chủ xác nhận |
|---|---|---|
| availability (12) | Chưa xác minh tồn kho | Nhân viên xác minh từng SKU ở tab Google Merchant |
| return policy (13) | Trang chính sách: đổi trong **01 tháng**, chỉ khi lỗi NSX/công ty, khách chịu phí phát sinh. Trang sản phẩm ghi "**Đổi Trả 7 Ngày** Lỗi Sản Xuất". Không nêu hoàn tiền, cách gửi trả | Thời hạn đúng, phí, phương thức, có hoàn tiền không |
| shipping (13) | Chính sách không có mức phí, thời gian; ghi "theo bảng giá đối tác", trang giá ghi "báo riêng theo khu vực" | Bảng phí và thời gian xử lý/giao thật |
| identifiers (5) | 0 GTIN/MPN nguồn hãng; SKU nội bộ không phải MPN | Mã từ nhãn/tài liệu hãng |

### Feed và readiness

- Feed 30/11: 274 item, không trùng ID, 274 `in_stock`, 274 `identifier_exists=no`, 0 GTIN/MPN. GMC (snapshot
  27–29/11) 275 active: lệch 1, chưa đối chiếu được vì không có danh sách offer.
- `in_stock` là giá trị của chế độ cũ, chưa phải tồn kho đã xác minh, trong khi schema trang không khai availability.
  Rủi ro còn mở; **không bật** `MERCHANT_FEED_VERIFIED_ENABLED`.
- Bảng SKU/slug: [2026-11-30-merchant-live-readiness.csv](2026-11-30-merchant-live-readiness.csv) (274 trong feed +
  51 ngoài feed). Dựng từ dữ liệu public: `availability_unverified`, `identifiers_unverified` nghĩa là feed công khai
  không chứng minh được, không đọc cột Admin. `no_public_price` suy ra từ trang không có Offer.
- `pts:merchant-readiness` chỉ đọc theo code (SELECT, đọc ảnh; chỉ ghi file `--csv`). **Chưa chạy** trên production.
- Cải tiến: readiness báo thêm `title_all_caps` (cảnh báo, không chặn feed, không tự đổi tên).

| 5 SKU thiếu brand | Slug | Ghi chú |
|---|---|---|
| PTS-000354 | `den-pha-cam-co-san-vuon-15w` | Chờ nhãn/tài liệu |
| PTS-000381 | `quat-nang-luong-mat-troi-blue-fan-20w` | Không suy Blue Carbon từ chữ "Blue Fan" |
| JD-128L | `quat-nang-luong-mat-troi-jd-128l-12w` | Không suy hãng từ tiền tố mã |
| PTS-000391 | `bang-keo-dien-nano` | Chờ nhãn |
| PTS-000392 | `keo-foarm-apolo` | Chờ xác nhận hãng và chính tả tên |

**title_all_caps** (suy luận: đúng 2 title trong feed viết hoa toàn bộ, khớp số cảnh báo; connector không trả offer ID):

| SKU | Trước | Đề xuất (Admin → Sản phẩm → Tên; giữ nguyên đường dẫn) |
|---|---|---|
| ORIANA-FAN-118WS | QUẠT QUỲ SOLAR ORIANA | Quạt quỳ Solar ORIANA |
| ORIANA-FAN-118WS-PRO | QUẠT QUỲ SOLAR ORIANA - PRO | Quạt quỳ Solar ORIANA Pro |

Title EPSIVO, mã model viết hoa giữ nguyên.

## B. On-page

Code: trang `/dai-ly/` trước đó không có liên kết nội bộ tới danh mục trong nội dung; thêm hai liên kết tới danh mục
đèn và tấm pin (`DealerOverview.vue`, chỉ hiện khi khối sản phẩm có dữ liệu).

Title/description của các trang ưu tiên là dữ liệu CMS. Patch đề xuất (chủ duyệt rồi dán; thông số lấy từ chính trang
đang đăng, **chưa đối chiếu datasheet**). Số liệu GSC 01–26/11; đo lại sau 28 ngày.

| Record (Admin) | Trước (live) | Sau (đề xuất) |
|---|---|---|
| Sản phẩm `JD-550L`, tiêu đề SEO (496/14; "550w" vị trí 4,37) | Tấm Pin Năng Lượng Mặt Trời Sharp 550W Mono \| NU - JD 550 L | Tấm pin năng lượng mặt trời Sharp 550W Mono NU-JD550L |
| `JD-550L`, mô tả SEO ("kích thước 550w" 13/0, vị trí 7,54) | Sharp JD-550L là tấm pin Mono 550W… Hiệu suất mô-đun 21.29%, Voc 50.70V; bảo hành sản phẩm 10 năm. | Sharp NU-JD550L 550W Mono: kích thước 2.278 × 1.134 × 35 mm, nặng 27,5 kg, hiệu suất mô-đun 21.29%. Xem giá và thông số. |
| Sản phẩm `DB01-1`, mô tả SEO (192/16; "40W" vị trí 3,48, 0 click); giữ tiêu đề | DB01-1 là đèn đường cho công viên… hạn chế kích thước. | Đèn đường năng lượng mặt trời ORIANA 40W DB01-1: 5200–5600 lumen, pin LiFePO4 3.2V/50Ah, tấm pin 6V/50W Mono. Nhận báo giá. |
| Sản phẩm `MPPT-TD4820-PRO`, tiêu đề SEO (66/0) | Bộ điều khiển sạc năng lượng mặt trời MPPT-TD4820-PRO | Bộ điều khiển sạc năng lượng mặt trời MPPT 80A TD4820 Pro |
| `MPPT-TD4820-PRO`, mô tả SEO | Bộ sạc MPPT-TD4820-PRO dùng cho hệ độc lập… tối đa 200V. | Điều khiển sạc MPPT-TD4820-PRO Blue Carbon 80A, hệ 12V/24V/48V tự động, điện áp PV tối đa 200V. Xem giá, thông số. |
| Nội dung trang Đại lý, tiêu đề SEO (172/1 và 96/3) | Hợp tác đại lý \| Phúc Thịnh Solar | Đăng ký đại lý đèn năng lượng mặt trời \| Phúc Thịnh Solar |
| Danh mục tấm pin (273/5), tiêu đề SEO | Tấm pin năng lượng mặt trời \| Phúc Thịnh Solar | Tấm pin năng lượng mặt trời Sharp, LONGi, Astronergy |
| Danh mục tấm pin, mô tả SEO | Tự sinh, không nhắc Sharp | Tấm pin năng lượng mặt trời Sharp, LONGi, Astronergy, BLUE CARBON. Xem công suất, thông số từng model và hỏi giá. |
| Danh mục đèn (243/5), tiêu đề SEO; mô tả để tự sinh | Đèn năng lượng mặt trời \| Phúc Thịnh Solar | Đèn năng lượng mặt trời: đèn pha, đèn đường, sân vườn |

`/doanh-nghiep` (113/0, vị trí 37,6): live đang `noindex` theo chủ ý nhóm ít bài, nên không sửa metadata.

### Mâu thuẫn dữ liệu

| Mục | Hiện trạng live 30/11 | Việc cần làm |
|---|---|---|
| Bảo hành Sharp | **Còn**: tóm tắt/thông số "10 năm"; mô tả có "Bảo hành chính hãng 2 năm đến 5 năm (tùy sản phẩm)" | Chủ xác nhận theo phiếu hãng; sửa mô tả sản phẩm hoặc trường bảo hành. Chưa đổi |
| Sharp "phân phối… chính hãng độc quyền" | Có trong mô tả | Chủ xác nhận có văn bản hay không |
| Đổi trả 7 ngày / 01 tháng | **Còn** (khối cam kết sản phẩm dùng chung; mục `product.commitments`) | Sửa một nguồn cho khớp chính sách thật |
| `/dai-ly/` "Năm 2021, doanh thu ngành đèn NLMT… hàng nghìn tỉ" | **Còn** | Bỏ câu nếu không có nguồn (Admin → Nội dung các trang → Đại lý) |
| "Mặt Tròi" | Không còn trên `/dai-ly/` và 90 URL sitemap không phải sản phẩm/danh mục/thương hiệu | Không cần làm |
| Link Blue Carbon cũ | Không còn trong 90 URL trên | Không cần làm |
| Dự án Thu Hồng | **Còn**: tiêu đề/nội dung "Thu Hồng" (TP.HCM), trường Khách hàng "Nhà nghỉ Thu Hiền"; dự án Thu Hiền riêng ở Gia Lai | Chủ xác nhận tên, rồi sửa trường Khách hàng của dự án Thu Hồng |

## C. Đo lường

Phiên này không có connector GSC/GA4/Merchant: **không kiểm thêm số liệu**, dùng audit 30/11. GA4 10–28/11:
3 `purchase`, 1 `generate_lead` là số sự kiện, chưa phải đơn hay khách thật. Không gửi đơn/lead thử.

Việc trên Google UI / quản trị:
1. GSC → Product snippets: sau khi deploy, URL Inspection 2 URL rồi "Validate fix".
2. GSC → Merchant listings: kiểm Canadian 720Wp vẫn 410, bấm xác minh; Google có thể chỉ gỡ lỗi sau khi thu thập lại.
3. GMC: mở 2 cảnh báo title để lấy ID thật; đối chiếu 275 với 274.
4. GA4/Admin: đối chiếu `transaction_id` của 3 purchase và 1 lead với đơn/lead thật; rà consent, dedupe.

## Kiểm thử

- `npm test` frontend: **573/573 PASS** (dùng tạm `node_modules` của checkout chính, `package-lock.json` trùng byte).
- Backend (Pest, Pint, PHPStan): **NOT RUN** — Docker Desktop không chạy, WSL không có PHP. Test mới trong
  `ProductWorkbookTest` chưa từng chạy. Trước merge chạy `ProductWorkbookTest` trong container tạm với DB
  `pts_app_test`, thêm Pint và PHPStan cho 2 file domain.
- `nuxi typecheck`, build, SSR/browser: **NOT RUN** (RAM máy dùng chung). Liên kết mới ở trang đại lý chưa xem giao
  diện.

## Rollback

Chưa deploy. Revert commit của nhánh; không migration, không đổi dữ liệu. Patch CMS nếu áp dụng thì dán lại cột
"Trước" (sao chép giá trị đầy đủ trong Admin trước khi sửa).

## Bổ sung: quét câu bảo hành và đổi trả (325 trang sản phẩm, 30/11)

Chi tiết từng SKU: [2026-11-30-warranty-return-wording.csv](2026-11-30-warranty-return-wording.csv). Trích bằng mẫu chữ
trên HTML public, không đọc DB.

- Câu chung "Bảo hành chính hãng 2 năm đến 5 năm (tùy sản phẩm)": 96 trang. 85 trang có số riêng nằm trong khoảng
  (2, 3 hoặc 5 năm); 8 trang không thấy số riêng; 3 trang lệch: `JD-550L` (10 năm), quạt đứng Blue Carbon 20W
  (1 năm), `PTS-000381` (động cơ + tấm pin 2 năm, phần còn lại 1 năm).
- 229 trang không có câu chung; trong đó 39 trang không thấy số năm bảo hành nào.
- "Đổi Trả 7 Ngày Lỗi Sản Xuất": cả 325 trang (khối `product.commitments`, một nguồn). "01 tháng": trang chính sách
  đổi trả. Không thấy sản phẩm nào có thời hạn đổi trả riêng.
