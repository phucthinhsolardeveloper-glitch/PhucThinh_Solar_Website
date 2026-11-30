# Rà soát SEO từ dữ liệu Google — 30/11/2026

Baseline remote master: 18320de0. Production HTTP kiểm tra 30/11; revision container chưa kiểm lại. Không sửa production, không đọc dữ liệu khách, không đổi cấu hình Google.

## Search Console (Windsor, sc-domain:phucthinhsolar.com)

01–26/11: theo ngày 26 dòng, 287 click, 4.863 impression, CTR 5,90%, vị trí TB trọng số impression 8,89. Theo page 191 dòng: 293 click, 6.409 impression, CTR 4,57%. Theo query 262 dòng: 84 click, 1.418 impression. Các grain không cộng chung (ẩn danh và cách tổng hợp Google khác nhau). Trial giới hạn lịch sử 30 ngày; không kết luận nhân quả migration.

| Tuần | Click | Impression | CTR | Vị trí TB |
|---|---:|---:|---:|---:|
| 06–12/11 | 64 | 1191 | 5,37% | 9,84 |
| 13–19/11 | 85 | 1448 | 5,87% | 9,65 |
| 20–26/11 | 82 | 1396 | 5,87% | 8,09 |

Ưu tiên truy vấn sản phẩm: tấm năng lượng mặt trời 550W (70 impression, 3 click, vị trí 4,37); đèn NLMT 40W (21, 0, 3,48); bộ điều khiển NLMT (22, 0, 9,45). Sharp 550W: 496 impression, 14 click; danh mục tấm pin 273/5; danh mục đèn 243/5. Trang Đại lý và giải pháp doanh nghiệp xếp hạng còn thấp: tập trung nội dung B2B thực tế và case study, không bịa dự án, thông số, bảo hành hay giá. Canadian 720Wp có 176 impression/8 click trong lịch sử nhưng HTTP 410 hiện tại; giữ nguyên vì sản phẩm ẩn, chỉ đổi nếu chủ xác nhận còn bán hoặc có sản phẩm thay thế tương đương. /dai-ly redirect tới /dai-ly/; không sửa redirect đúng.

## Sitemap, index, kỹ thuật

Sitemap mới HTTP 200, 425 URL; robots.txt 200 khai đúng URL. 8 sitemap WordPress cũ trong báo cáo Windsor: sitemap_index.xml, product-sitemap.xml, category-sitemap.xml, post-sitemap.xml, page-sitemap.xml, blocks-sitemap.xml, featured_item-sitemap.xml, featured_item_category-sitemap.xml. Mỗi dòng có 1 lỗi, hiện cả 8 trả 404; không thấy sitemap mới trong các dòng có path. Cần xác nhận trực tiếp property domain, gửi sitemap.xml nếu chưa đăng ký và bỏ các sitemap cũ đã ngừng dùng. Không redirect đồng loạt URL cũ. Xóa sitemap khỏi báo cáo không xóa index. GSC Wizard hết trial, OpenSEO project chưa nối GSC, HYPD chưa nối property; Windsor chỉ đọc. Chưa sửa đăng ký Google, chưa kiểm URL Inspection. Nguồn hướng dẫn: https://support.google.com/webmasters/answer/7451001 và https://developers.google.com/search/docs/crawling-indexing/site-move-with-url-changes .

Mẫu kiểm tra trực tiếp: homepage, health, admin/login, tra cứu, Sharp 550W, hai danh mục, đại lý, sitemap, feed đều HTTP 200; canonical đúng ở các trang danh mục/sản phẩm mẫu. /doanh-nghiep noindex theo chủ ý nhóm ít bài; Canadian 720Wp 410. Trang tra cứu dùng canonical tương đối, trong sitemap theo chủ ý (OrderLookupTest); cải thiện dùng composable canonical/OG chuẩn, giữ index, follow và canonical không chứa mã đơn. Bản sửa canonical/OG nằm ở candidate feat/pts-seo-20261130, chưa deploy. Không đổi API, DB, trạng thái, giá. Chưa crawl lại toàn bộ 425 URL hay Lighthouse/CWV hôm nay.

## Merchant Center (Windsor)

27–29/11 snapshot: FREE_LISTINGS VN active 275, disapproved/pending/expiring 0. 2 cảnh báo title_all_caps, NOT_IMPACTED; truy vấn chi tiết Product Issues trả 0 dòng nên chưa xác định offer. Live XML 274 item, HTTP 200, chênh 1 cần đối chiếu ID/thời điểm sync. Không sửa giá, tồn kho, GTIN/MPN theo suy đoán; legacy feed vẫn khai in_stock khi verified gate tắt, không bật gate trước khi nhân viên xác minh đủ. Không dùng danh sách đủ điều kiện làm số sản phẩm thực có lượt hiển thị.

## GA4 (Windsor, 10–28/11)

Sessions 467 theo channel: Direct 176, Organic Search 104, AI Assistant 55, Paid Social 53, Referral 42, Organic Social 36, Unassigned 1. Event counts: page_view 2395, view_item 422, form_start 38, click_zalo 21, add_to_cart 20, begin_checkout 19, click_call 8, form_submit 3, purchase 3, generate_lead 1, lead_form_submit 1, lead_form_error 1. Không phải funnel theo người/phiên; purchase và lead phải đối chiếu giao dịch thực, consent và dedupe, không coi số sự kiện là doanh thu hay khách thật. Kiểm lại event definitions/organic landing pages.

## Việc ưu tiên

1. GSC sitemap mới + URL Inspection mẫu sản phẩm/danh mục/trang B2B; cần quyền Google UI hoặc connector phù hợp.
2. Đối chiếu top query-page chính xác, cải thiện title/description/links cho Sharp 550W, danh mục tấm pin và đèn, giữ model/thông số đã kiểm.
3. Đối chiếu feed/offer, xử lý 2 title cảnh báo theo ID, kiểm dữ liệu verified.
4. Audit conversion GA4 theo session và dữ liệu thực, không gửi thử đơn/lead lên production.
5. So sánh tuần sau bằng cùng grain/cửa sổ; kiểm CWV và crawl toàn sitemap khi có môi trường ổn.
6. Solar Roof 3D đóng băng theo CURRENT; không giao thêm task hay đụng WIP.

## Nghiệm thu candidate

33/33 test SEO và order lookup đạt. Full frontend 571/571 đạt sau khi dùng tạm node_modules từ checkout có package.json và package-lock.json trùng byte; đã tháo symlink. Lần chạy đầu chưa có dependency: 566 pass, 2 fail ở test session/icon. Chưa chạy Nuxt typecheck, build hay browser/SSR candidate; không deploy. Rollback candidate bằng revert commit mã nguồn, không migration.
