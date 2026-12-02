# Chuẩn bị đợt phát hành 02/12/2026 — bằng chứng đã thu (chưa phát hành)

Trạng thái: source local `master`, chưa push, chưa deploy. Production vẫn backend `cfd4ce6b`, Nuxt `8d29aa52`.

## Đã làm và kiểm
- Merge nhánh `seo/pts-onpage-202612` vào master (merge commit, không ghi đè lịch sử). Pha 1 Sharp 550W đã apply trên production lúc 11:42 (log `30061729`), không apply lại. Pha 2 (`HOGIADINH-TITLE/DESC`, `post_category` id 3): bản production hiện `title`/`description` đều NULL, khớp `before` trong manifest. Sau khi backend phát hành, chạy `pts:cms-field-patch` bằng manifest con chỉ 2 mục này: preview, rồi apply với `--allow-production --approval-ref`, giữ file rollback, kiểm head công khai của `/giai-phap/ho-gia-dinh/`.
- Vận đơn: các nút tạo vận đơn (nút "Tạo vận đơn", menu Vận chuyển, ô hàng trong danh sách) dùng chung một form (`OrderResource::shipmentFields`): cân tự tính làm mặc định, vẫn sửa được cân/kích thước/dịch vụ/người trả cước/COD/ghi chú. Dịch vụ `Shipments::create` không đổi. Hủy vận đơn kiểm lại trạng thái dưới khóa dòng, lần hủy thứ hai trên màn cũ báo "đã được hủy" và không gọi Nhất Tín. Hủy đơn vẫn không tự hủy vận đơn (có cảnh báo riêng).
- Test quyền mới `AdminActionPermissionsTest`: `orders_payment`, `catalog_bulk`, `content_publish` bị từ chối ở service, không chỉ ẩn nút. `reviews_moderate` đã có `ReviewModerationTest`.
- Lịch xuất bản: form bài, công tắc bảng và lịch cùng dùng `PublishChecks` và thông báo "hẹn giờ đăng"; không đổi dữ liệu, không migration.
- Hai bản sửa giao diện chờ phát hành, kiểm bằng trình duyệt trên bản build local (`tools/visual-tests/audit/pending-ui-fixes.cjs`): ô gợi ý tìm kiếm ở 390 px không tràn (6 ô, 0 tràn, không cuộn ngang); ảnh banner danh mục có animation lúc tải trang, 0 lần phát lại khi đổi danh mục (2 lần chuyển client). Quét các animation còn lại: chỉ có hiệu ứng theo thao tác (đã thêm vào giỏ, khớp bộ lọc), không có cái nào tạo lại theo điều hướng.
- Frontend: `npm test` 592/592, `nuxi typecheck` sạch, build 35 giây.
- Backend (container local): nhóm vận chuyển + quyền + thao tác nhanh 48 đạt, `CmsOnpagePatchTest` 3 đạt.

## Hiệu năng (lab, 4× CPU, di động 390 px, không phải dữ liệu người dùng thật)
| Trang | LCP | TBT (proxy) | JS | Tổng | Request |
|---|---|---|---|---|---|
| danh mục `/danh-muc-san-pham/den-nlmt/` | 0,7 s | 1,5 s | 337 KB | 1,8 MB | 128 |
| sản phẩm | 1,1 s | 1,5 s | 370 KB | 2,0 MB | 127 |
| tìm kiếm `?keyword=den` | 1,1 s | 1,9 s | 342 KB | 1,4 MB | 124 |

Hồ sơ CPU (`cpu-profile.cjs`): phần lớn thời gian là xử lý native của trình duyệt (style/layout/paint, khoảng 1,7 s trên 4×); JS lớn nhất một tệp khoảng 0,23 s thực. 20/33 ảnh đã lazy. Không có chỗ sửa nhỏ nào rõ tác dụng, nên không đổi code. Muốn giảm thêm cần rà riêng chi phí render (số node DOM, backdrop-filter, số request module).

## Vận hành
- Checksum đạt: `backups/20261202T051500Z-db`, `backups/20261201T194000Z-full`.
- Diễn tập restore: nạp `20261202T051500Z-db` vào container MariaDB riêng trên VPS, `--network none`, giới hạn 768 MB; 113 bảng, số dòng khớp production (sản phẩm 399, đơn 3, bài 74, tài khoản 2, danh mục 36, seo_metas 513, vận đơn 0). Đã xóa container.
- Backup ngoài VPS: chưa có nơi lưu được cấp phép; không chuyển dữ liệu đi đâu. Blocker.
- Bảo mật công khai (chỉ đọc): `/.env`, `/.git/config`, log, `vendor`, `telescope`, `horizon` đều 404; `/admin` 302; có `nosniff`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`. HSTS chỉ `max-age=86400`; tăng cần chỉnh Caddy, chưa làm.

## Chưa làm / blocker
- Chạy trọn bộ backend (629 baseline), Pint, PHPStan, `admin-screens` DEEP=1, `shop-flow`, `site-audit` chưa hoàn tất: Docker Desktop sập khi RAM cạn (swap đầy, áp lực bộ nhớ ~60% trung bình 5 phút). Chưa build image, chưa backup mới, chưa cutover.
- Đối soát VietQR/COD/Nhất Tín: không có thay đổi có bằng chứng; Nhất Tín giữ `mock`, không bật API thật. Thiếu hợp đồng provider và quy trình đối soát của công ty.
- Giữ nguyên: 2 Sharp nameplate, 4 mục bảo hành/đổi trả, tồn kho 274, GTIN/MPN/brand, ảnh 3 giải pháp.
