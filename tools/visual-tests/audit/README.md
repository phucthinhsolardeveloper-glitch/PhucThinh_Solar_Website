# Bộ script kiểm tra giao diện

Chạy từ `tools/visual-tests`. Kiểm tra tác động của từng script trước khi chạy; không mặc định toàn bộ chỉ đọc. Hai script có ghi dữ liệu là `admin-products-states.cjs` (đổi trạng thái sản phẩm rồi hoàn tác) và `sandbox-rehearsal.cjs` (tạo đơn thử); chỉ chạy chúng trên môi trường local cô lập với dữ liệu thử, không dùng production. **Không xóa script trong thư mục này**: lần sau dùng lại và nâng cấp tiếp thay vì viết mới.

## Dùng thường xuyên

| Script | Việc | Lệnh |
|---|---|---|
| `site-audit.cjs` | Quét cả site: tràn ngang, chữ bị cắt, ảnh hỏng, lỗi 5xx, lỗi JS, menu con bị che | `node audit/site-audit.cjs` |
| `text-align-audit.cjs` | Đếm đoạn dài đã căn đều và độ rộng khe chữ lớn nhất | `node audit/text-align-audit.cjs` |
| `admin-screens.cjs [thư mục]` | Đăng nhập Admin Filament, mở mọi màn ở máy tính và điện thoại, báo lỗi 5xx, lỗi JS, tràn ngang, chụp ảnh từng màn. Không bấm Lưu/Xóa | `ADMIN_USER=… ADMIN_PASS=… node audit/admin-screens.cjs`; thêm `DEEP=1` để mở cả trang sửa bản ghi đầu tiên và trang tạo mới của từng màn |
| `admin-shot.cjs <thư mục> <slug>…` | Chụp đúng vài màn Admin được nêu tên, để xem kết quả thật sau khi sửa giao diện. Thêm `#open-select:<tên trường>` vào slug để mở sẵn ô chọn đó. Không bấm Lưu/Xóa | `ADMIN_USER=… ADMIN_PASS=… node audit/admin-shot.cjs audit/out/vidu post-categories "thong-tin-website#open-select:bank_bin"` |
| `lead-attribution.cjs` | Từ UTM sang trang sản phẩm và popup tư vấn; chặn POST ngay trong browser, không ghi lead/mail | `AUDIT_BASE=http://127.0.0.1:18085 node audit/lead-attribution.cjs` |
| `consent-ad-ids.cjs` | Từ chối / đồng ý cookie sau khi đến từ quảng cáo: mã quảng cáo trên máy và trong lead; giả lập POST và reCAPTCHA | `AUDIT_BASE=http://127.0.0.1:3100 node audit/consent-ad-ids.cjs` |
| `replay-public-api.mjs` | Phát lại dữ liệu công khai (chỉ GET) để so hai bản build cùng đầu vào, cổng 8090 | `node audit/replay-public-api.mjs <repo> <thư mục cache>` |
| `responsive-images.cjs` | Khung hiển thị, ảnh được chọn và phần tử LCP theo 5 cấu hình máy | `node audit/responsive-images.cjs http://127.0.0.1:3100` |
| `ux-seo-checklist.cjs` | Theo danh sách review UX/SEO: số điện thoại có link gọi, h1/thứ bậc tiêu đề, ảnh thiếu kích thước, định dạng/srcset, hoạt ảnh lặp vô hạn, iframe tải sớm, ô nhập (tel/email/autocomplete), schema, canonical, og:image, nút nhỏ, cỡ chữ đoạn văn, bảng tràn, menu điện thoại có khóa cuộn | `AUDIT_BASE=http://127.0.0.1:3110 node audit/ux-seo-checklist.cjs` |
| `vitals-probe.cjs` | Điện thoại 4G chậm + CPU x4: LCP (phần tử, thời điểm), CLS khi tải và cuộn, dung lượng tải, mẫu chữ nhỏ và nút nhỏ | `AUDIT_BASE=http://127.0.0.1:3110 node audit/vitals-probe.cjs` |
| `check-viewers.cjs` | Mở khung chứng nhận, khung ảnh, menu màn hình thấp, bảng tìm kiếm rồi chụp ảnh | `node audit/check-viewers.cjs` |
| `archive/wrap.cjs` | Đếm từ đôi bị ngắt và từ lẻ cuối đoạn | `node audit/archive/wrap.cjs` |
| `archive/w.cjs` | Vị trí thanh nút giữa các trang cùng nhóm | `node audit/archive/w.cjs /tmp/out` |
| `archive/spy2.cjs` | Thanh mục có đúng thứ tự khi lướt nhanh không | `node audit/archive/spy2.cjs` |
| `archive/tr2.cjs` | Hàng nút có chạy 2 lần hoặc cuộn ngược không | `node audit/archive/tr2.cjs` |
| `archive/f.cjs` | Thời gian tải sẵn và khựng khi lướt tới khối 3D | `node audit/archive/f.cjs /tmp/out` |
| `archive/cap.cjs` | Chụp lại ảnh tĩnh 3D, chạy lại khi đổi mô hình hoặc camera | `node audit/archive/cap.cjs` |
| `archive/parity.cjs` | So chữ hiển thị giữa desktop và điện thoại | `node audit/archive/parity.cjs /tmp/out` |
| `scan-dark-overlays.py` | Tìm lớp phủ tối còn sót trong mã nguồn | `python3 audit/scan-dark-overlays.py` |

Đặt `AUDIT_BASE=https://phucthinhsolar.com` để chạy `site-audit.cjs` trên site thật. Các script `archive/` mặc định dùng `http://localhost:3100`.

Trên máy này cần `PLAYWRIGHT_BROWSERS_PATH=$PWD/.browsers` trước lệnh `node`. Script có 3D cần card đồ họa hoặc SwiftShader nên số đo chỉ để so sánh tương đối.

## `archive/`

Toàn bộ script đo đã viết trong đợt nâng cấp tháng 11/2026, giữ nguyên để tham khảo cách đo. Tên ngắn vì viết nhanh; khi một script được dùng lại nhiều, hãy đổi tên rõ nghĩa và đưa lên bảng trên.

## Thêm kiểm tra mới

Lỗi nào quét tự động được thì thêm vào `site-audit.cjs`. Lỗi cần giữ lâu dài thì thêm vào `nuxt-tests/`.

## Script theo vấn đề (đợt 2026-11-07)

Chạy từ `tools/visual-tests` với `PLAYWRIGHT_BROWSERS_PATH=$PWD/.browsers`. Mọi script chặn widget dịch `cdn.gtranslate.net`, vì widget đó tự đổi trang sang tiếng Anh trong trình duyệt tự động.

| Script | Kiểm tra gì |
|---|---|
| `stage-story.cjs [thư mục]` | Mô hình 3D trang chủ: từng cảnh, tự xoay, quay lại, trên máy tính và điện thoại (`AUDIT_ONLY=phone`). Chậm vì dùng đồ họa giả lập |
| `sort-toolbar.cjs [route]` | Thanh Bộ lọc/Sắp xếp từ 412 đến 1280px: ô bị cắt, tràn ngang |
| `form-fit.cjs [thư mục]` | Form tư vấn và đại lý có vừa một màn không, còn chữ "không bắt buộc" không. Không gửi form |
| `estimator-overflow.cjs [thư mục]` | Trang ước tính điện mặt trời 320–1440px: trang có rộng hơn màn không, thẻ form/kết quả có lòi ra không. Kết quả mẫu do trình duyệt trả, không gọi Laravel, không gửi form. `ESTIMATOR_FIXTURE=big` để thử số lớn |
| `gold-selected.cjs [thư mục]` | Bấm một lựa chọn trong từng form, báo màu ô đang chọn. Không gửi form |
| `section-rail-clicks.cjs` | Bấm chuột thật từng mục và nhảy cóc trên thanh mục: có tới nơi, ô sáng có đúng không. Khoảng 5 phút |
| `chip-rails.cjs [thư mục]` | Màu viên trượt và chữ ô đang chọn trên 6 loại trang |
| `phone-rail-overlap.cjs [thư mục]` | Trên điện thoại: ô đang chọn có bị che, viên trượt có khớp và nằm trong thanh |
| `about-history.cjs [thư mục]` | Lịch sử hình thành khi cuộn ở 3 cỡ màn, và thanh tìm kiếm có dính trên điện thoại |
| `header-menu.cjs [thư mục]` | Header và menu danh mục từ 1024 đến 2560px: tràn, cuộn, menu con ra ngoài màn |
| `button-hover.cjs` | Rê chuột qua mọi nút vàng trên 9 trang: nút nào xê dịch hoặc bật `filter` thì sẽ giật |
| `page-speed.cjs` | Tác vụ dài khi tải trang, mở menu, cuộn, với CPU chậm 4 lần |
| `word-scan.cjs "từ" ...` | Tìm chữ trên tối đa 80 trang, kể cả chữ ẩn trong dữ liệu trang, dùng khi gỡ một dữ kiện cũ |
- `catalog-brands-filter.cjs [thư mục]`: đếm logo thương hiệu ở đầu trang Sản phẩm và trang danh mục, rồi chọn 2 thương hiệu trong bộ lọc trên điện thoại để kiểm tra bộ lọc không tự đóng.
- `solution-first-screen.cjs [thư mục]`: trên điện thoại ngắn và dài, thanh chuyển giải pháp có nằm trong màn đầu không, và lớp tối có che mép dưới ảnh banner không.
- `phone-overlays.cjs [thư mục]`: trên điện thoại, thẻ "Đã thêm vào giỏ" nằm trọn trong màn, nút "Xem thêm" không đè thanh mua hàng, và các thẻ Tầm nhìn – Sứ mệnh vuốt tới đều hiện.
- `mobile-accessibility-reachability.cjs [thư mục]`: đo nút menu/tìm kiếm/giỏ hàng/lên đầu/lọc ở giữa và cuối 8 loại trang, lớp cố định bị chồng, chữ dài dưới 14px và mục tiêu chạm dưới 44px; mặc định đọc site production, chỉ GET. Chạy `PLAYWRIGHT_BROWSERS_PATH=$PWD/.browsers node audit/mobile-accessibility-reachability.cjs ../../output/mobile-ux`. Có thể đặt `AUDIT_BASE` để đổi nguồn và `ARTICLE_ROUTE=/duong-dan-bai-viet/` để đo bài viết cụ thể. Script giữ ảnh giữa/cuối và `measurements.json`; không gửi biểu mẫu hoặc tạo đơn hàng.
- `shop-flow.cjs`: product -> add to cart -> cart -> checkout form, with the backend session cookie; never submits.
