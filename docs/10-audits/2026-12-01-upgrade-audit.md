# Đợt nâng cấp 01/12/2026 — kết quả rà soát

Base `bb93b8e7`, code tới `8bd5df20`. Production vẫn `6710b7cc`: không build, không deploy, không ghi database, CMS, upload,
GA4/GTM, Search Console hay Merchant Center. Production chỉ nhận GET, `docker inspect`/log và lệnh đọc
(`pts:media`, `pts:data-quality`, `pts:outbox`, `pts:cms-field-patch` không `--apply`). Solar Roof 3D không đụng.

## 1. Đã sửa trong source

| Lỗi | Nguyên nhân | Sửa |
|---|---|---|
| Biểu đồ chất lượng dữ liệu giữ số cũ | `--record` bỏ qua kiểm tra có 0 lỗi | Ghi 0 cho kiểm tra cố định và kiểm tra bài viết từng có lỗi trong 30 ngày |
| Số đơn ở menu, Việc cần làm, widget không khớp danh sách mở ra | Badge đếm cả đơn VNPay chưa trả; link dùng bộ lọc rộng hơn truy vấn đếm (đơn mới, sự cố vận đơn, đối soát thu hộ, quá 24 giờ) | Dùng chung truy vấn; tab "Mới" và bộ lọc "Việc cần làm" trên danh sách đơn |
| 14 advisory npm (1 high) | Phụ thuộc cũ | Nuxt 4.6.4, sharp 0.35.6; override node-forge 1.4.4, readdir-glob 4.0.0 (dưới archiver). Còn 0 |
| 24 advisory Composer trên 11 gói (chưa gate nào kiểm) | Filament 5.11.1, Symfony 8.1 | Filament 5.12.3, Symfony 8.2.0, kéo theo Laravel 13.44.1, Livewire 4.4.10. Còn 0 |
| Không có CI backend | — | [backend-gates](../../.github/workflows/backend-gates.yml) |

**Ưu tiên phát hành:** production còn chạy các gói có advisory, trong đó Filament nêu bỏ qua kiểm quyền action đã mount và
XSS qua RichEditor (liên quan tài khoản biên tập). Chưa đánh giá khả năng khai thác trên site này.

## 2. Media

Quét 01/12 03:30: 4.111 tệp, 1.279 không dùng, 8 tham chiếu hỏng, 166 nhóm trùng. Không xóa tệp.

| Bản ghi | Giá trị hiện tại (file không có ở bất kỳ thư mục upload nào, không có trong Git) |
|---|---|
| `banners#1` (`background`, đang ẩn), `banners#2` (`banner`) | `colour3-4653.jpg`, `sologan-9223.png`. Hai vị trí này không có trong Admin → Banner, không thấy mã đọc |
| `seo_metas#460–465` (san-pham, tin-tuc, tuyen-dung, thu-vien-anh, video, lien-he) | 6 ảnh `pexels-*`; `og:image` công khai đã tự dùng ảnh dự phòng |

Patch: [`2026-12-01-broken-media.json`](../../backend/resources/cms-patch/2026-12-01-broken-media.json) đặt 8 ô về trống
(`before` → `null`), trang công khai không đổi. Chỉ chạy sau release, khi được duyệt, sau backup DB:

```bash
M=resources/cms-patch/2026-12-01-broken-media.json
docker exec -u www-data pts-laravel13-backend php artisan pts:cms-field-patch --manifest=$M            # xem trước: 8
docker exec -u www-data pts-laravel13-backend php artisan pts:cms-field-patch --manifest=$M --apply --allow-production --approval-ref=<mã duyệt>
docker exec -u www-data pts-laravel13-backend php artisan pts:media --scan
# Hoàn tác: --rollback=<file Backup lệnh apply in ra> --apply --allow-production --approval-ref=<mã duyệt>
```

**3 trang thiếu ảnh đại diện** là 3 giải pháp (không phải dự án): #132 hộ gia đình, #133 lưu trữ BESS, #135 bơm nước.
`image` và `cover_image` trống, không có ảnh trong bài hay thư viện. Trang công khai đang hiện ảnh minh họa đi kèm source
(`solution-home-solar-v2.jpg`, `solution-bess-v2.jpg`, `solution-solar-pump-v2.jpg`). Không tự gán: chủ website chọn ảnh,
hoặc duyệt dùng đúng ba ảnh minh họa này (chép vào `upload/news/`, điền `image` trong Admin; hoàn tác: để trống lại và bỏ ba
bản chép). Chưa xác minh nguồn gốc ba ảnh, nên không coi là ảnh công trình.

## 3. Hai dòng chất lượng dữ liệu sai ngày 30/11

Bằng chứng: dòng `total` ngày 30/11 là 251, đúng bằng 186+50+8+4+3 (lần chạy sau khi phát hành). Hai dòng còn lại là của lần
chạy 04:10 bản cũ và phải là 0: `id 139 product.no_image = 325`, `id 143 post.d3f640820bb2cfdc30d779119629c02c = 39`.
Ngày 01/12 hai kiểm tra này không còn dòng. Chưa ghi. Khi được duyệt, chạy trong `tinker`:

```php
foreach ([139 => ['product.no_image', 325], 143 => ['post.d3f640820bb2cfdc30d779119629c02c', 39]] as $id => [$key, $old]) {
    DB::table('data_quality_daily')->where(['id' => $id, 'day' => '2026-11-30', 'check_key' => $key, 'count' => $old])->update(['count' => 0]);
}
// Hoàn tác: cùng điều kiện với count = 0, update về 325 và 39.
```

Số ngày 27–29/11 của `product.no_image` (325) do cùng bản cũ ghi; giữ nguyên làm lịch sử.

## 4. SEO trên website thật

| Kiểm | Kết quả |
|---|---|
| Crawl sitemap tuần tự | 429/429 trả 200; 0 chuyển hướng, 0 thiếu/sai canonical, 0 `noindex`, 0 tiêu đề trùng, 0 link về địa chỉ cũ |
| Redirect, 404/410, noindex | Đúng bảng 30/11: bản sửa 301 đã chạy; Canadian 720Wp 410; tra cứu đơn 404 (đang tắt); `/tuyen-dung` 301; bộ lọc `noindex` |
| 38 link nội bộ ngoài sitemap | Đều 200: thương hiệu trống, giỏ hàng, và link bài viết có `/` cuối |
| Schema (11 trang mẫu) | JSON-LD đọc được; Organization/LocalBusiness, Breadcrumb; Product trên trang sản phẩm mẫu |
| Ảnh | Ảnh thiếu `alt`: không thấy trong mẫu (3 icon `alt` rỗng) |
| Merchant feed | 274 item; id và link không trùng, link đều trong sitemap, 274 ảnh trả 200; 269 có brand; không GTIN/MPN; tất cả `in_stock` (tồn kho ngoài phạm vi); 2 tiêu đề viết hoa nằm trong patch CMS |
| GTM | Một container, consent mặc định có trong HTML. **Không có quyền GA4/GTM/GSC/GMC: không lấy số mới** |
| CWV người dùng | Không có dữ liệu; PageSpeed API trả 429 |

Còn lại: 20 bài viết chứa 50 link gõ tay có `/` cuối (dữ liệu CMS, canonical đã đúng); `/upload/news/` vẫn chuyển qua
`http://` (như 30/11).

Lighthouse 13.6.0 mobile trên production, trung vị 3 lần, chặn GTM/GA/track, máy WSL đang chạy việc khác. TBT không so được.

| Trang | Điểm | LCP 30/11 → 01/12 | TBT | CLS | KiB 30/11 → 01/12 |
|---|---:|---|---:|---:|---|
| Trang chủ | 76 | 1,4 → 1,6 s | 1.155 ms | 0 | 2.661 → 2.662 |
| Danh mục đèn | 55 | 4,5 → 4,2 s | 2.138 ms | 0 | 2.025 → 1.658 |
| Sharp 550W | 56 | 5,3 → 4,5 s | 1.778 ms | 0 | 2.186 → 1.870 |
| Đại lý | 50 | 8,9 → 7,8 s | 1.441 ms | 0 | 1.715 → 1.340 |

Điểm SEO Lighthouse 100 ở cả bốn trang. Mốc 30/11 chỉ đo một lần.

**Patch CMS 30/11:** xem trước trên production 01/12: 11 thay đổi, 2 mục không cần ghi, 0 bị chặn (giá trị hiện tại còn đúng
`before` đã duyệt). **Chưa áp dụng.** Lệnh và rollback ở [báo cáo 30/11](2026-11-30-seo-growth-remediation.md). 2 mục Sharp chờ
đối chiếu tem; 4 mục chờ chủ duyệt.

## 5. Vận hành (chỉ đọc)

| Mục | Kết quả 01/12 10:20–11:00 |
|---|---|
| Worker restart | 17 lần/17 giờ, exit 0, không OOM; 17 dòng log đều `Worker STOPPED Maximum run time exceeded` (`--max-time=3600`). Chủ đích, không sửa |
| Container khác | backend, Nuxt, scheduler, DB, proxy: 0 restart. Dòng lỗi Nuxt trong 20 giờ là 404 của trang tra cứu đang tắt, ghi mức `fatal` |
| Outbox | 0 chờ, 0 thử lại, 0 thất bại, 0 job lỗi, 0 CRM thất bại. Không gửi thử mail |
| Tích hợp | Nhất Tín `mock`, VNPay tắt, SMTP và reCAPTCHA bật. Không bật gì; CRM, VietQR không thử gọi |
| Backup | Timer DB 6 giờ/lần và full hằng đêm đang chạy; bản mới nhất SHA256 và `gzip -t` đạt; dump kết thúc đủ; đĩa 66% (40 GB trống). Chưa diễn tập restore; chưa thấy bản sao ngoài VPS trong cấu hình đã xem |
| Header | Có HSTS (1 ngày), nosniff, X-Frame-Options, Referrer-Policy, Permissions-Policy; không thấy CSP ở trang chủ. `APP_DEBUG=false`, cookie phiên secure |

## 6. Kiểm thử

| Gate | Kết quả |
|---|---|
| Frontend local | `npm test` 592/592; typecheck, build đạt; `redirect-ssr.mjs` 26 PASS; `npm audit` 0 |
| Trình duyệt (bản build mới, dữ liệu công khai qua `replay-public-api.mjs`) | `site-audit.cjs` 20 route × 360/412/820/1440: 1 lần quá giờ ở `/thu-vien-anh/` 1440, chạy lại route đó 0 lỗi |
| CI frontend nhánh `ci/upgrade-20261201` | đạt, gồm bước audit |
| CI backend cùng nhánh | Pint, PHPStan, migrate DB rỗng (có seed 6 danh mục), Unit 37, Feature chọn lọc 10, `composer audit`: đạt |
| So full suite lock cũ/mới trên DB rỗng | Cùng 386 đạt, 218 trượt, 11 bỏ qua; 0 lỗi chỉ xuất hiện ở lock mới. 218 lỗi thiếu dữ liệu **che** phần kiểm của các test đó |
| Full backend trên bản chép DB dev (`pts_app_test`, mạng nội bộ không có đường ra, chạy trên `8044a779`; chiều 01/12 khi Docker đã chạy) | **613 đạt, 2 bỏ qua, 0 lỗi** (4.389 assertion); Pint 516 file đạt; PHPStan 0 lỗi |
| `pts:snapshot` trước/sau trên cùng DB: lưu bằng `bb93b8e7` + lock cũ, so bằng `8044a779` + lock mới | Mọi ca của 27 API giống hệt |
| `admin-screens.cjs` (`DEEP=1`) | **Chưa đạt, chưa chạy hết**: hai lần đầu quá giờ 30 giây ở hai trang khác nhau (`products/create`, `brands`), lần ba bị dừng vì máy cạn RAM. Kiểm riêng `products/create` hai lần: 200, không lỗi JS hay HTTP ≥ 400, ảnh chụp hiển thị đúng. Chưa kết luận nguyên nhân quá giờ |
| **Chưa chạy** | `shop-flow.cjs`; build image; restore |

### Cập nhật chiều 01/12

Điều kiện ở mục 7 đã đạt và đợt này đã phát hành `64d6d35a` lúc 16:21; hai patch ở mục 2, 4 và hai dòng ở mục 3 đã ghi.
Quá giờ `admin-screens.cjs` là do thiếu bộ nhớ (chạy lại cùng cách với đủ RAM: 98 màn, không quá giờ). Kết quả:
[deployment log](../06-operations/deployment-log.md). Các mục 2–7 dưới và trên là trạng thái trước phát hành.

Chiều cùng ngày phát hành thêm `8d29aa52`: xong dòng “bài hẹn giờ” và phần URL trực tiếp của dòng quyền biên tập ở mục 8.

## 7. Điều kiện phát hành và rollback

1. Chạy trọn `admin-screens.cjs` (`DEEP=1`) và `shop-flow.cjs` ở local trên máy còn đủ RAM; trang Admin nào quá giờ phải tìm ra nguyên nhân.
2. Build cả hai image; không có migration mới. Phát hành backend, worker, scheduler, Nuxt; `view:clear`, `cache:clear`.
3. Rollback: image và `stack.env` của `6710b7cc`. Hai patch dữ liệu là bước riêng, có rollback riêng.

## 8. Admin: backlog có tiêu chí nghiệm thu

Rà tĩnh quyền ở resource, trang, action đơn hàng, sửa nhanh sản phẩm và xuất bản bài: không thấy lỗ quyền trong phần đã đọc.
Xem trước đã có cho sản phẩm ẩn, bài viết, giải pháp, dự án, chính sách.

| Việc | Nghiệm thu |
|---|---|
| Quyền biên tập trên màn thật | Tài khoản editor từng nhóm quyền: menu, URL trực tiếp, action và bulk đúng `User::PERMISSIONS`; có test âm cho mỗi action |
| "Bài hẹn giờ đăng trong 7 ngày" mở danh sách mọi bài hẹn giờ | Link mở đúng tập đã đếm; có test số lượng |
| Xem trước khối trang và nội dung trang chủ | Sửa mục đang ẩn xem được trên trang thật bằng link ký tạm; khách không thấy |
| Banner vị trí cũ không hiện trong Admin | Liệt kê bản ghi ngoài `BannerResource::PLACEMENTS`, chủ duyệt rồi mới xóa; có backup |
| Chọn ảnh chia sẻ cho 6 trang SEO, ảnh cho 3 giải pháp | Ảnh có nguồn; `pts:media --scan` 0 tham chiếu hỏng; 3 lỗi "Chưa có ảnh đại diện" hết |
| 1.279 tệp không dùng, 166 nhóm trùng | Danh sách duyệt theo thư mục, đối chiếu link ngoài và bản backup trước khi xóa |
| CSP và HSTS dài hơn | Chạy `Content-Security-Policy-Report-Only` đủ một chu kỳ, GTM/reCAPTCHA/bản đồ không vi phạm rồi mới ép |
| CI chạy full suite | Có bộ dữ liệu giả đủ dựng; số test trượt vì thiếu dữ liệu về 0 |
