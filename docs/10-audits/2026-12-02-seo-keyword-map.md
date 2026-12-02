# SEO sprint 02/12/2026 — bản đồ từ khóa, cơ hội và patch chờ duyệt

Phạm vi: đọc production, đọc dữ liệu GSC đã xuất, sửa chuỗi Admin trong source. Không ghi CMS production, không publish, không deploy,
không đụng Docker. Bảng đầy đủ từng URL: [2026-12-02-seo-keyword-map.csv](2026-12-02-seo-keyword-map.csv) (441 dòng).

## 1. Nguồn và giới hạn

| Nguồn | Dùng để | Giới hạn |
|---|---|---|
| GSC `sc-domain:phucthinhsolar.com` 02–29/11/2026 (Windsor, 393 cặp truy vấn/trang, 93 path) | Truy vấn thật, vị trí, CTR | Truy vấn ẩn không có; vị trí tính trọng số impression; tổng cặp (2.272 imp) không phải tổng property (5.394 imp) |
| Sitemap production 02/12, 431 URL; crawl tuần tự 2 luồng, User-Agent Googlebot, 160 giây | Title, H1, description, keywords, canonical, robots, JSON-LD, số từ | HTML SSR, không chạy JavaScript; 200 không chứng minh đã lập chỉ mục |
| DB production, một lệnh chỉ đọc qua `pts-prod` | Giá trị thô `before` của patch | Chỉ 5 bài giải pháp, 3 danh mục, 14 sản phẩm tên viết hoa |
| `WebSearch` công khai, 6 truy vấn | Quan sát SERP | Công cụ **chỉ có kết quả từ Mỹ**: không phản ánh Google Việt Nam. Kết quả trả về chủ yếu trang bán lẻ và báo, không có thứ hạng thật. Chỉ dùng làm gợi ý, không dùng làm bằng chứng |

Không dùng OpenSEO, Ahrefs hay dịch vụ trả phí. Không chạy PageSpeed Insights: sprint này không đổi code giao diện nên không có gì để đo lại; RAM lúc làm việc còn khoảng 3,4 GB trống.

## 2. Kết quả kiểm kho

| Loại | Số URL |
|---|---:|
| Sản phẩm | 325 |
| Danh mục (gồm `/san-pham/`) | 29 |
| Thương hiệu | 9 |
| Giải pháp (gồm trang tổng) | 6 |
| Bài kiến thức/tin | 40 |
| Chính sách | 7 |
| Dự án (gồm 2 trang danh sách) | 6 |
| Trang lõi (chủ, giới thiệu, liên hệ, đại lý, ước tính, tin tức) và 3 trang danh sách bài | 9 |
| Tổng sitemap | **431** |

Bảng CSV có thêm 10 path chỉ xuất hiện trong GSC (301, 404, 410 hoặc noindex) nên tổng 441 dòng.

Đạt: 431/431 trả 200 đúng URL; không có `noindex` trong sitemap; canonical đều tự trỏ đúng; mỗi trang đúng một H1; **không trùng title, không trùng description**; mọi trang có description.

Lỗi và rủi ro (đã đếm, không suy ra toàn site ngoài số đếm):

| Phát hiện | Số lượng | Xử lý |
|---|---:|---|
| Tiêu đề SEO danh mục viết hoa toàn bộ (`BIẾN TẦN / INVERTER`, `PIN LƯU TRỮ`, `THIẾT BỊ ĐIỆN NĂNG LƯỢNG MẶT TRỜI`) | 3 | Patch mục 5 |
| Tên sản phẩm viết hoa "MẶT KÍNH/TRÀN VIỀN" (hiện ra title, H1, feed) | 10 hiển thị (4 sản phẩm ẩn cùng lỗi, không đưa vào patch) | Patch mục 5 |
| Mô tả bài giải pháp dài hơn 160 ký tự, bị cắt: hộ gia đình 170, doanh nghiệp 183, BESS 167, bơm nước 180 | 4 | Ba bài chưa có hàng SEO (hộ gia đình, BESS, bơm nước), bài doanh nghiệp có hàng nhưng ba trường trống; lệnh `pts:cms-field-patch` chưa hỗ trợ bài giải pháp nên nhập tay trong Admin, mục 6 |
| Title dài hơn 65 ký tự / hơn 72 ký tự | 68 / 29 | Không sửa hàng loạt: phần lớn là tên sản phẩm có mã model; chỉ theo dõi |
| Thẻ `keywords` | 106 trang không phải sản phẩm có; 325 sản phẩm không có | Giữ dữ liệu và logic; chỉ làm rõ nhãn Admin (mục 4) |
| Trang danh sách mỏng với mô tả mẫu "tổng hợp các bài viết mới nhất" (`/tin-truyen-thong`, `/tin-moi-nhat`, `/kien-thuc-san-pham`), title `Cá nhân` của `/du-an-ca-nhan` | 4 | P3, chỉ có truy vấn thương hiệu |

## 3. Dữ liệu GSC: cơ hội thật

Khoảng 35% impression ở mức cặp là truy vấn thương hiệu (`phúc thịnh solar`, tên công ty, `phucthinhsolar`); truy vấn có chứa `phucthinheco.com` là của một công ty khác (`phucthinheco.com` là site lọc nước, không liên quan) và không tính vào cơ hội. Còn lại 311 cặp không phải thương hiệu, 1.470 impression.

**A. Đã lên top 10 nhưng CTR dưới 3%, từ 10 impression trở lên: 19 cặp, 511 impression.** Phần lớn đã được xử lý hoặc chỉ cần theo dõi:

| Truy vấn | Trang | imp / click / vị trí | Tình trạng |
|---|---|---|---|
| tấm pin 550w | Sharp 550W | 144 / 1 / 9,0 | Title/description **đã sửa 02/12 11:42**; không sửa lại |
| tấm năng lượng mặt trời 550w | Sharp 550W | 74 / 3 / 4,4 | như trên |
| foarm | `keo-foarm-apolo` | 108 / 2 / 3,9 | Truy vấn gõ sai "foam"; tên sản phẩm cũng viết "foarm". Chờ chủ quyết, mục 7 |
| bộ điều khiển năng lượng mặt trời | MPPT TD4820 Pro | 26 / 0 / 9,4 | Title/description đã sửa 01/12; đo 28 ngày |
| quạt blue; đèn năng lượng mặt trời 40w | Blue Fan 20W; Oriana 40W | 21 / 0 / 3,3; 17 / 0 / 2,9 | Đã sửa 01/12; đo 28 ngày |
| ruột gà lõi thép phi 16 và 25; cọc tiếp địa Cát Vạn Lợi | 3 sản phẩm Cát Vạn Lợi | 21, 15, 14 imp, vị trí 7–8 | Title đã có đúng cụm "phi 16/25"; số nhỏ, không kết luận |

**B. Vị trí 11–30, từ 10 impression: 6 cặp, 104 impression.** Truy vấn chung (`solar`, `pin năng lượng mặt trời`) rơi vào trang chủ, `đại lý năng lượng mặt trời` ở vị trí 16–29, `pin mặt trời` trên danh mục tấm pin ở vị trí 26,7.

**C. Vị trí trên 30, từ 15 impression: 6 cặp, 147 impression.** Toàn bộ thuộc hai trang: `/dai-ly/` (đại lý pin/điện mặt trời, vị trí 33–58) và `/giai-phap/dien-mat-troi-doanh-nghiep/` (doanh nghiệp, cơ quan, vị trí 39–59).

**Số cơ hội chốt:** 31 cặp truy vấn/trang (19 + 6 + 6) trên 12 trang; trong đó 2 trang chưa có cách sửa nếu thiếu thông tin từ chủ (đại lý, doanh nghiệp). Các số này nhỏ; không suy rộng thành dự báo lưu lượng và không hứa vị trí.

**Chồng lấn từ khóa (cannibalization):** không thấy chồng lấn có hại. `/dai-ly` và `/dai-ly/` là một trang (301). Các truy vấn xuất hiện trên nhiều trang đều là thương hiệu (sitelink, không tính). `pin năng lượng mặt trời` chia giữa trang chủ (18 imp, vị trí 11,9) và danh mục tấm pin (4 imp, vị trí 8): số nhỏ, hai trang có vai trò khác nhau. `đèn năng lượng mặt trời jd`, `hober` chia giữa các model cùng dòng, đúng ý định.

## 4. Kiểm trang và route

- **Trang hộ gia đình đúng là `/giai-phap/dien-mat-troi-ho-gia-dinh/`** (có trong sitemap). `/giai-phap/ho-gia-dinh/` trả 404 vì không có route đó. `/ho-gia-dinh` là **trang nhóm giải pháp, `noindex, nofollow`, không trong sitemap** (đúng chủ ý: nhóm chỉ có một giải pháp). Hai mục `HOGIADINH-TITLE/DESC` trong `2026-12-02-pts-onpage.json` ghi vào trang nhóm này nên không có tác dụng với tìm kiếm; **đã gỡ khỏi manifest** (còn 2 mục Sharp, đã áp dụng 02/12) và sửa `CmsOnpagePatchTest` theo. Test này cũng chưa chạy được.
- **Canadian 720Wp trả 410**: sản phẩm đang ẩn (`frontend/app/pages/san-pham/[slug].vue` dùng 410 cho sản phẩm đã gỡ). Hiện 13 impression (181 ở kỳ trước). Không khôi phục hay redirect. Quyết định thuộc về chủ: còn bán không, có mẫu thay thế tương đương không.
- `/doanh-nghiep` cũng noindex (29 impression, thương hiệu). `/tin-tuyen-dung`, `/danh-muc-san-pham/den-ac/` (404), `/product/…huawei…` (404 từ trang cũ) và `/quat-nang-luong-mat-troi` (301) chỉ có 2–4 impression; không thêm redirect theo suy đoán.
- Trang đại lý `/dai-ly/`: title đã sửa 01/12; H1 vẫn là khẩu hiệu về đèn trong khi truy vấn thật là "đại lý pin/điện mặt trời". Muốn viết lại H1/đoạn mở đầu cần chủ nói rõ chương trình đại lý có gồm tấm pin, inverter hay chỉ đèn.
- `/giai-phap/dien-mat-troi-doanh-nghiep/`: xếp thấp cho "lắp điện mặt trời cho doanh nghiệp" (vị trí 59) và "cho cơ quan" (vị trí 43). Gợi ý nội dung chỉ làm khi chủ xác nhận có thi công cơ quan, đơn vị sự nghiệp; không tạo trang địa phương: nhu cầu đo được rất nhỏ (ví dụ "đèn năng lượng mặt trời đà nẵng" 4 impression).

## 4b. Liên kết nội bộ (quét 02/12, nội dung chính của 431 trang, không tính header/footer)

| Phát hiện | Chi tiết | Xử lý |
|---|---|---|
| **Bài đăng có liên kết tới bài chưa đăng** | `/den-all-in-one-va-den-tam-pin-roi-nen-chon-loai-nao` trỏ tới `/den-solar-quang-cao-1000w-5-dau-hieu-can-hoi-nguoi-ban` (404) | Gỡ liên kết trong Admin cho tới khi bài kia đăng (P1, cần duyệt vì sửa bài đã đăng) |
| Trang Sharp 550W chỉ có **2** liên kết trong nội dung chính (danh mục tấm pin, trang thương hiệu Sharp) | Bài "Phúc Thịnh Solar phân phối tấm pin Sharp…" chỉ trỏ tới danh mục, không tới sản phẩm | Thêm 1 liên kết sản phẩm trong bài đó khi duyệt. Liên kết nằm ở bài khác nên không đổi trang Sharp, nhưng ghi ngày thêm vào mốc đo 28 ngày |
| Dải thương hiệu ở 9 trang thương hiệu trỏ tới 13 thương hiệu chưa có sản phẩm hiển thị (117 liên kết) | Các trang đích `noindex, nofollow`, đúng thiết kế; chỉ tốn lượt crawl | P3, không sửa |
| `/du-an-doanh-nghiep` (noindex) được hai trang danh sách dự án liên kết | Nhóm chưa có dự án | Giữ |
| Số trang sản phẩm không có liên kết nội dung chính từ trang khác trong lần quét | 86; danh mục phân trang `?page=N` là `index, follow`, canonical tự trỏ; lần quét không đi theo phân trang | Không kết luận mồ côi; cần crawl có đi theo `?page=` nếu muốn xác nhận |

## 5. Patch 13 mục, chưa ghi production: `backend/resources/cms-patch/2026-12-02-seo-sprint.json`

13 mục, `before` là giá trị thô DB production đọc 02/12. Một trường đã khác bản duyệt thì cả danh sách dừng, không ghi trường nào.

| Mã | Trường | Trước | Sau |
|---|---|---|---|
| `CAT-BIEN-TAN-TITLE` | tiêu đề SEO danh mục | `BIẾN TẦN / INVERTER` | `Biến tần inverter SolaX: hybrid, hòa lưới` |
| `CAT-PIN-LUU-TRU-TITLE` | tiêu đề SEO danh mục | `PIN LƯU TRỮ` | `Pin lưu trữ SolaX: pin, BMS, hệ thống ESS` |
| `CAT-THIET-BI-TITLE` | tiêu đề SEO danh mục | `THIẾT BỊ ĐIỆN NĂNG LƯỢNG MẶT TRỜI` | `Thiết bị điện mặt trời: bộ điều khiển sạc, cáp, giám sát` |
| `CAPS-NAME-740…746` | tên sản phẩm LONGi (7: 540, 620, 645×2, 650×3) | `… LONGi 540WP - 2 MẶT KÍNH` | `… LONGi 540Wp - 2 mặt kính` (tương tự `tràn viền`) |
| `CAPS-NAME-752…754` | tên sản phẩm Astronergy (3) | `… Astronergy 610WP - 2 MẶT KÍNH` | `… Astronergy 610Wp - 2 mặt kính` |

Căn cứ: nội dung từng danh mục đối chiếu mô tả live (SolaX; Hybrid/lưu trữ, Hòa lưới; Pin/Battery, BMS/Rack, Hệ thống ESS; Bộ điều khiển sạc PWM/MPPT, Cáp & dây điện, Giám sát/đo lường). Tên sản phẩm chỉ đổi kiểu chữ: slug, giá, mô tả, thông số giữ nguyên. Cùng cách xử lý 2 tên quạt viết hoa đã áp dụng 01/12. Mất của chuỗi viết hoa: tên mới thành tiêu đề hiển thị và tiêu đề trong feed Merchant Center (có thể kích hoạt duyệt lại offer, là hệ quả bình thường).

Áp dụng (chỉ khi chủ cho phép ghi CMS; backup DB trước, xem trước 13 thay đổi rồi mới ghi):

```bash
M=resources/cms-patch/2026-12-02-seo-sprint.json
docker exec -u www-data pts-laravel13-backend php artisan pts:cms-field-patch --manifest=$M
docker exec -u www-data pts-laravel13-backend php artisan pts:cms-field-patch --manifest=$M --apply --allow-production --approval-ref=<mã duyệt>
```

Hoàn tác: `--rollback=<file backup in ra>`. Lệnh `pts:cms-field-patch` đã có trên production (đã dùng ngày 01/12 và 02/12).

## 6. Mô tả bài giải pháp: nhập tay trong Admin (nhập tay khi sửa Admin)

Bốn bài này không có mô tả SEO riêng nên website lấy tóm tắt làm mô tả (170–183 ký tự, bị cắt). Nhập vào "SEO → Mô tả SEO" của từng bài:

| Bài | Đề xuất (ký tự) |
|---|---|
| Hộ gia đình | Điện mặt trời cho hộ gia đình: giảm lượng điện mua từ lưới vào ban ngày, có thể kết hợp pin lưu trữ để duy trì thiết bị quan trọng khi mất điện. (144) |
| Doanh nghiệp và nhà xưởng | Điện mặt trời cho doanh nghiệp và nhà xưởng: khảo sát nhu cầu điện theo từng thời điểm, thiết kế hệ thống dùng ngay tại cơ sở. Nhận phương án và báo giá. (153) |
| BESS | Pin lưu trữ giữ lại điện mặt trời để dùng khi cần, giúp gia đình và doanh nghiệp chủ động quản lý năng lượng theo nhu cầu điện từng giờ. (136) |
| Bơm nước | Bơm năng lượng mặt trời dùng nguồn điện tại chỗ cho tưới tiêu, cấp nước, kể cả nơi khó tiếp cận điện lưới; nhu cầu bơm thường trùng giờ có nắng. (144) |

Mọi vế đã có trong tóm tắt hiện tại; không thêm giá, bảo hành, địa điểm.

## 7. Quyết định theo số liệu (02/12) và việc còn lại

Chủ dự án giao quyền chọn phương án tốt nhất theo số liệu. Mô hình: click kỳ vọng = impression × CTR trung bình theo vị trí (1: 28%, 2: 15%, 3: 11%, 4: 8%, 5: 6,5%, 6: 5%, 7: 4%, 8: 3,2%, 9: 2,7%, 10: 2,3%). Đây là **giả định chung của ngành, không phải số đo của site**; số nhỏ nên chỉ dùng để xếp hạng, không để dự báo.

| Phân loại (truy vấn GSC 02–29/11) | Click thiếu so với mức kỳ vọng / 28 ngày |
|---|---|
| Truy vấn thương hiệu (35% impression) | không tính: là sitelink, không phải cơ hội |
| Trang đang trong cửa sổ đo (Sharp, danh mục tấm pin và đèn, đại lý, Oriana 40W, MPPT, hộ gia đình, doanh nghiệp) | ≈ 16,5: đóng băng, không sửa |
| Còn lại, top 10 | ≈ 35,7, trong đó "foarm" chiếm 6,6 |
| Còn lại, vị trí 11–30 | ≈ 2,5 |

Trần lý thuyết khoảng 38 click/28 ngày trên nền 294 click (≈ 13%); thực tế thu được một phần ba thì khoảng 12 click (≈ 4%). Kết luận: tối ưu title/description không tạo tăng trưởng lớn; tăng trưởng phải đến từ nội dung mới theo truy vấn có cầu, làm sau khi có dữ liệu 14/28 ngày.

| Việc | Quyết định | Lý do |
|---|---|---|
| Patch 13 mục (mục 5) | **Giữ nguyên bản, chưa ghi production; áp cùng đợt phát hành tới.** Đã chạy thử chế độ xem trước trên production: 13/13 khớp giá trị `before`, 0 bị chặn | Các trang đó có tổng 79 impression và 1 click trong 28 ngày: giá trị đo được ≈ 0, nên không đáng một lần ghi production riêng. Google không phân biệt hoa/thường nên không có rủi ro hay lợi ích xếp hạng; lợi ích là hiển thị đỡ "hô hào" trên kết quả. Test mới cần chạy trước khi ghi |
| Tên "Keo foarm Apolo" | **Giữ "foarm"** | 108 impression xếp 3,9 cho đúng cách viết đó; đổi tên có thể mất truy vấn này. Chưa thêm "foam" vào mô tả vì mới 2 click, không đủ số liệu |
| H1 trang đại lý, nội dung trang doanh nghiệp | **Không viết lại** | Cả hai chỉ có 6 cặp ở vị trí trên 30, tiềm năng ≈ 2 click/28 ngày; viết lại cần dữ kiện chương trình mà hồ sơ không có, nên rủi ro bịa lớn hơn lợi ích |
| 4 mô tả bài giải pháp (mục 6) | **Nhập khi sửa Admin, không cần lệnh patch** | Bốn bài đang bị cắt mô tả; sửa bằng tay an toàn hơn mở rộng lệnh ghi production khi chưa chạy được PHP |
| Gỡ liên kết 404 trong bài đèn All-in-One (mục 4b) | **Làm trong Admin ngay khi có người sửa bài** | Lỗi thật, vài giây, nhưng là sửa bài đã đăng |
| Bài mới | **Chưa** | Chưa có truy vấn chứng minh khoảng trống nội dung |

Còn lại đúng một việc mà số liệu không trả lời được, vì là sự thật kinh doanh chứ không phải số: **Canadian 720Wp (và 620Wp, 715Wp) đều đang ẩn, 3/3 sản phẩm Canadian Solar đang ẩn.** Nếu còn bán thì bật hiển thị lại là việc của chủ; nếu không, giữ 410 là đúng. Dữ liệu cấp trang kỳ trước ghi 181 impression/8 click, còn mức truy vấn hiện chỉ thấy 14 impression, nên mức mất mát thực không chắc chắn.

## 8. Thay đổi code

Chỉ chuỗi giao diện Admin, không đổi logic hay schema (`backend/app/Filament/Support/Fields.php`, `SeoPages/SeoPageResource.php`, `PostRevisions/PostRevisionResource.php`):

- "Từ khóa" → **"Từ khóa chủ đề"**, kèm chú thích: Google không dùng ô này để xếp hạng; với bài viết, hệ thống dùng các cụm này để gợi ý sản phẩm liên quan. Dữ liệu và `RelatedProductSuggestions` giữ nguyên.
- Chú thích cho **Tiêu đề SEO** (dòng tiêu đề trên Google, 50–60 ký tự, đặt cụm khách tìm lên đầu, không viết hoa toàn bộ) và **Mô tả SEO** (120–155 ký tự, nêu đúng nội dung trang, Google có thể tự chọn đoạn khác). Giới hạn lưu 255/500 ký tự không đổi để không làm hỏng dữ liệu hiện có.
- Chưa có xem trước kết quả Google trong Admin; không dựng mới.

Test: thêm `backend/tests/Feature/CmsSeoSprintPatchTest.php` (kiểu chữ, xem trước, áp dụng, lặp lại, hoàn tác, chặn khi trường đã đổi). **Chưa chạy**: máy này không có PHP và không được khởi động Docker. Chạy trong release: `php artisan test --filter=CmsSeoSprintPatchTest` rồi `CmsOnpagePatchTest` và `CmsFieldPatchTest`, `vendor/bin/pint --test`.

## 9. Đo baseline

Mốc thay đổi và cửa sổ đo (GSC trễ khoảng 2 ngày; so cùng cửa sổ 28 ngày, không cộng dồn truy vấn thành tổng property):

| Thay đổi | Baseline | Đo 14 ngày | Đo 28 ngày |
|---|---|---|---|
| Sharp 550W title/description (02/12 11:42) | 02–29/11: trang 632 imp / 13 click / vị trí 6,13; "tấm pin 550w" 144/1/9,05; "tấm năng lượng mặt trời 550w" 74/3/4,4 | 17/12 | 02/01/2027 (cửa sổ 03–30/12) |
| Patch 30/11 áp 01/12 (danh mục tấm pin, đèn, đại lý, MPPT, Oriana 40W, quạt) | 01–26/11 (audit 30/11): tấm pin 273/5, đèn 243/5, đại lý 172/1 | 16/12 | 29/12 (cửa sổ 02–29/12) |
| Patch mục 5, nếu được duyệt | 02–29/11 cặp truy vấn của các danh mục và sản phẩm LONGi/Astronergy | 14 ngày sau ngày áp | 28 ngày sau ngày áp |

Không sửa lại các trang trên trong cửa sổ đo (đổi thêm sẽ làm mất khả năng quy kết). Số nhỏ: một vài click chênh lệch chưa là kết luận. Không hứa top 1.

## 10. Quan sát SERP (tham khảo, công cụ giới hạn)

- "tấm pin 550w kích thước thông số giá": kết quả quốc tế đều nêu kích thước (khoảng 2.279×1.134×35 mm), Voc, hiệu suất cạnh nhau. Trang Sharp hiện đã có đúng bộ này trong title/description mới.
- "ruột gà lõi thép phi 25": kết quả mơ hồ về "phi" (đường kính trong hay danh nghĩa) và lõi thép hay inox; trang sản phẩm nên nêu rõ đường kính và vật liệu nếu có dữ liệu thật.
- "đèn năng lượng mặt trời 40w": "40W" có khi chỉ công suất đèn, có khi là tấm pin; trang Oriana 40W nên giữ nêu rõ loại, đúng như mô tả hiện tại.
- "lắp điện mặt trời cho doanh nghiệp…": kết quả nghiêng về tin tức, diễn đàn và đơn vị thi công; nhóm này cần dữ liệu công trình thật để cạnh tranh, không giải quyết bằng thay title.
- "đại lý đèn năng lượng mặt trời": kết quả là danh bạ và sàn bán lẻ, không có trang tuyển đại lý rõ ràng; khớp với nhận xét 30/11 rằng đối thủ có trang tuyển đại lý riêng ([so sánh](2026-11-30-seo-growth-remediation.md)).
- "bộ điều khiển sạc MPPT": toàn trang bán hàng Alibaba; không có kết luận.

Không lấy thông số, giá, chiết khấu của đối thủ.
