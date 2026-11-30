# Sửa lỗi SEO kỹ thuật — 30/11/2026

Nhánh `feat/pts-seo-technical-20261130`, trên `d7a794a7` (canonical/OG trang tra cứu đơn).
Production chỉ gửi GET. Tại thời điểm viết báo cáo: chưa push, merge, deploy; không sửa database thật, không đổi Google. Solar Roof 3D không đụng.

> Cập nhật: đã phát hành trong `6aef8b81` ngày 30/11/2026 ([nhật ký](../06-operations/deployment-log.md)). Nội dung dưới là bằng chứng trước phát hành.

## 1. Nguyên nhân đã tìm được: 301 đã khai nhưng không chạy

Plugin `frontend/server/plugins/moved-pages.ts` chỉ tra bảng `redirects` khi đường dẫn khớp một route Nuxt.
Đường dẫn **không khớp route nào** được Nuxt vẽ trang lỗi qua yêu cầu nội bộ `/__nuxt_error`, plugin bỏ qua vì bắt đầu bằng `/_`.
Bằng chứng: production `/tags-san-pham/blue-carbon/` trả 404 dù migration 13/11 đã khai; địa chỉ cùng migration nhưng khớp route (`/lienhe`, `/index.php`) trả 301. Tái hiện trên bản build local trước khi sửa: 5 kiểm tra 301, 4 trượt.

Sửa: lấy địa chỉ và mã trạng thái gốc từ `/__nuxt_error`; giữ phương thức gốc để chỉ GET được chuyển. 410 và 404 không có trong bảng giữ nguyên.

**Tác động khi phát hành:** mọi dòng đang có trong Admin → Redirects (kể cả dòng theo tiền tố) bắt đầu áp dụng cho đường dẫn không khớp route; nên rà danh sách này trước. Mỗi 404 loại này thêm một lượt gọi `/api/v1/redirect`.

## 2. URL → trạng thái → đích

| URL | Production 30/11 | Sau bản này | Đích |
|---|---|---|---|
| `/solution/4-luu-y-quan-trong-khi-lap-dat-va-su-dung-den-nang-luong-mat-troi/` (có/không `/`) | 404 | 301 | `/4-luu-y-quan-trong-khi-lap-dat-va-su-dung-den-nang-luong-mat-troi` (200, trong sitemap, self-canonical) |
| `/ho-tro/chinh-sach-bao-hanh/` | 404 | 301, một bước | `/ho-tro/chinh-sach-bao-hanh-bao-tri-va-ho-tro-ky-thuat/` (200, trong sitemap) |
| `/ho-tro/chinh-sach-bao-hanh` | 301 thêm `/` rồi 404 | 301 hai bước | như trên |
| `/tags-san-pham/blue-carbon/` | 404 | 301 | `/thuong-hieu/blue-carbon/` (dòng đã có từ migration 13/11) |
| `/product/{slug đang bán}` | 301 | giữ | `/san-pham/{slug}` |
| `/product/`, `/product` | 301 | giữ | `/san-pham/` |
| `/product/tam-pin-nang-luong-mat-troi-canadian-720wp`, `/product/kep-bien-tam-pin-35` | 404 | giữ 404 | — |
| `/san-pham/` của Canadian 720Wp, `kep-bien-tam-pin-35`, hai cáp Thipha | 410 | giữ 410 | chưa có sản phẩm thay thế được xác nhận |
| `/thuong-hieu/huawei/` | 200 | giữ | trang thương hiệu |
| `/tuyen-dung`, `/tuyen-dung/` | 301 | giữ | `/tin-tuyen-dung` |
| `/tin-tuyen-dung` (cả `/`, `?p=2`, `?p=999`) | 200, `noindex`, canonical `/tin-tuyen-dung` | giữ: 0 bài, không có trong sitemap | — |
| `/du-an-doanh-nghiep` | 200, **index**, 0 dự án, không có trong sitemap | `noindex` đến khi có dự án | `/du-an-ca-nhan` (4 dự án) vẫn index |
| `/tra-cuu-don-hang/` | canonical tương đối, không có `og:url` | canonical và `og:url` tuyệt đối, `index, follow`; bỏ qua query và `X-Forwarded-Host` | — |
| `/upload/news/` | 301 sang `http://…/upload/news`, 308 về HTTPS, rồi 404 | không đổi | Search Console ghi 403; là thư mục ảnh, không cần index |

Migration mới: `backend/database/migrations/2026_11_30_000100_redirect_old_paths_reported_by_search_console.php` (2 dòng).

### `/product/…` trong 107 URL 404

Không có file export của Search Console và mã nguồn không chứa danh sách slug cũ, nên **chưa đối chiếu 52 URL**. Cơ chế hiện tại đã chuyển đúng mọi slug còn trùng. Không thêm redirect theo suy đoán, không đưa hàng loạt về trang chủ hay danh mục.
Cần: export trang "Không tìm thấy (404)"; mỗi slug chỉ khai redirect khi xác định được đúng sản phẩm hiện hành.

## 3. Crawl sitemap (một lần, tuần tự, nghỉ 0,3 giây)

425 khai báo, 425 đã kiểm: 425 trả 200 tại đúng địa chỉ; 0 chuyển hướng; 0 thiếu hoặc sai canonical; 0 `noindex`; 0 liên kết nội bộ trỏ tới `/product/`, `/solution/`, `/tuyen-dung`, `/tags-san-pham/`, `/chinh-sach/`, `/category/`, `/ho-tro/chinh-sach-bao-hanh/`. Kết quả: [sitemap-report.md](2026-11-30-sitemap-crawl/sitemap-report.md).

Mẫu phân trang, bộ lọc: trang 2 của sản phẩm, danh mục đèn, thương hiệu Blue Carbon có canonical riêng và index; `/san-pham/?page=999` 404; lọc `?price=1` `noindex`, canonical về danh mục; `?brand=sharp` 404; `/tin-tuc/?p=999` `noindex`. `robots.txt` chặn tham số lọc, khai đúng sitemap. Không sửa.

Ngoài sitemap còn thấy trong liên kết nội bộ:

- **33 liên kết bài viết/dự án có `/` cuối**, trong khi canonical và sitemap không có `/`. Cả hai dạng trả 200, canonical đúng. Đây có thể là một phần của "trang thay thế có thẻ chuẩn" (29) nhưng chưa đối chiếu được. Chưa đổi vì quy ước `/` nằm ở nhiều DTO backend và hợp đồng frontend; nên làm thành việc riêng.
- 13 trang thương hiệu trống: `noindex` theo quyết định 26/11.

Các nhóm bị loại khác trong số liệu 27/11 (`noindex` 757 chủ yếu là bộ lọc, robots 78, chuyển hướng 62) là chủ đích hoặc không có danh sách để kiểm.

## 4. Hiệu năng (đo lab, không phải dữ liệu người dùng)

PageSpeed API trả 429. Lighthouse 13.6.0 mobile trên máy WSL đang chạy nhiều tác vụ, **một lần mỗi trang**, đã chặn GTM, GA và `/api/v1/track` để không ghi lượt truy cập giả. TBT dễ bị đẩy cao do máy bận; chỉ dùng để so tương đối.

| Trang (production) | Điểm | FCP | LCP | TBT | CLS | Dung lượng |
|---|---:|---:|---:|---:|---:|---:|
| Trang chủ | 85 | 1,4 s | 1,4 s | 560 ms | 0 | 2.661 KiB |
| Danh mục đèn | 61 | 1,3 s | 4,5 s | 1.130 ms | 0 | 2.025 KiB |
| Sharp 550W | 55 | 1,3 s | 5,3 s | 1.350 ms | 0 | 2.186 KiB |
| Đại lý | 50 | 1,4 s | 8,9 s | 1.350 ms | 0 | 1.715 KiB |

**Đã sửa:** thẻ ảnh trang Đại lý xin thumbnail không có đuôi `.webp`. 13 ảnh trong HTML bản build đổi sang WebP; tổng đo trên máy chủ thật từ khoảng 545 KB còn khoảng 197 KB, riêng một logo 220 KB còn 14 KB. Kích thước và khung hiển thị giữ nguyên. Chưa đo lại Lighthouse sau sửa.

**Chưa sửa (cần quyết định hoặc đo thêm):**

- Đại lý: phần tử LCP là hộp thông báo cookie (hiện sau 1,5 giây ở lượt đầu). Đổi cách hiển thị là quyết định thiết kế.
- Ảnh sản phẩm lớn hơn khung hiển thị (Sharp 960 px cho khung 412 CSS px; thẻ 480 px cho khung 167–184 px) và hai ảnh hero trang chủ 482 KB, 318 KB. Cần `srcset` hoặc chỉnh mức nén, phải kiểm độ nét trên màn hình mật độ cao.
- LCP ảnh danh mục và sản phẩm đã có `fetchpriority=high`. Dữ liệu người dùng (CWV) chưa có.

## 5. GA4 (chỉ đọc mã, không gửi đơn hay lead)

| Mục | Kết quả trong mã |
|---|---|
| `purchase` | `value` = tiền hàng, `shipping` riêng (`shared/purchase-amounts.ts`); API thiếu hai trường thì dùng tổng đơn. Có `transaction_id`, `items` không chứa thông tin khách |
| Chống trùng | Server chỉ trả `conversionPending` một lần mỗi đơn trong phiên (`Shop::thanks`). VNPay chỉ bắn khi đã trả |
| Điều cần biết | Đơn COD và đơn chờ chuyển khoản cũng tính `purchase`. Nếu SSR đã nhận cờ mà trình duyệt không chạy JavaScript thì sự kiện mất |
| `order_success` | Vẫn gửi `order_value` gồm phí ship cho GTM; thẻ Ads nào dùng biến này cần biết |
| `form_source` | 8 giá trị cố định (home, contact_page, consultation_popup, cart_quote, solar_estimator, product_page, dealer_page, dealer_popup) trên `generate_lead` và phễu lead; không gửi nội dung khách nhập |
| Consent | Mặc định `denied`, khôi phục lựa chọn đã lưu trước khi nạp tag, cập nhật khi chọn; URL gửi Google đã lọc query |
| Còn mở | `lead-attribution.client.ts` lưu mã quảng cáo 30 ngày kể cả khi từ chối cookie (chờ chủ website quyết). Custom dimension `form_source`, key event và cấu hình GTM chưa xác minh được |

## 6. Kiểm thử

| Kiểm | Kết quả |
|---|---|
| `npm test` (frontend) | 575/575 đạt |
| `nuxi typecheck` | đạt |
| `nuxt build` | đạt |
| `tools/visual-tests/audit/redirect-ssr.mjs` (bản build, backend giả) | 13/13 đạt: 301, 404 giữ nguyên, POST không chuyển, canonical tra cứu SSR |
| SSR robots danh mục dự án và tuyển dụng (bản build, đọc dữ liệu công khai) | đạt |
| Backend: Pest (`SeoAuditRedirectsTest` có test mới, `SlugAndRedirectTest`, `OrderLookupTest`, `SitemapTest`), Pint, PHPStan | **CHƯA CHẠY**: máy không có PHP, Docker Desktop đang tắt và không bật để tránh tải nặng |
| `shop-flow.cjs`, kiểm trình duyệt | chưa chạy; không đổi luồng mua hàng |

`node_modules` dùng tạm từ checkout chính (lockfile trùng byte), đã tháo sau khi kiểm.

## 7. Trước khi phát hành, và rollback

1. **Bắt buộc:** chạy Pest, Pint, PHPStan trên database cô lập.
2. Rà Admin → Redirects (mục 1).
3. Phát hành cả backend (migration) và Nuxt, rồi GET lại các URL ở mục 2.
4. Sau đó mới bấm xác thực bản sửa trong Search Console.

Rollback: revert commit; đưa lại image cũ. Hai dòng redirect gỡ bằng `down()` của migration (chỉ xóa dòng còn đúng đích) hoặc trong Admin → Redirects. Không đổi cấu trúc bảng.
