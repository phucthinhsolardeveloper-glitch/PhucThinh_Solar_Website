# Trạng thái hiện hành — Website Phúc Thịnh Solar

Cập nhật: 2026-12-03 (+07). Production chạy backend và Nuxt `9b0c6f65`.

| Mức | Revision | Ý nghĩa |
|---|---|---|
| Source `master` | `9b0c6f65` (+ docs, manifest) | đã push GitHub công ty |
| Production backend, worker, scheduler | `9b0c6f65723fb18d8240440b37757882355433c2` | phát hành 03/12/2026; image ID `7e73de2905fe…` |
| Production Nuxt | `9b0c6f65` | phát hành 03/12/2026; image ID `85b16eb2821e…` |
| Rollback | backend `cfd4ce6b`, Nuxt `8d29aa52` | `releases/9b0c6f65/stack.env.before`, `up -d --no-deps backend worker scheduler nuxt`, rồi `view:clear`, `cache:clear`, restart worker |

## Phát hành 03/12/2026 (tìm kiếm, SEO, vận đơn)

Tìm kiếm: sản phẩm đúng tên đứng trước, đọc được mã model viết liền, "550 watt", tên gọi khác theo từng từ; từ khóa và mô tả SEO
cho bài giải pháp; một form vận đơn, hủy vận đơn không gửi hai lần; nút viết bài trong Kế hoạch bài đăng; hai sửa giao diện
(ô gợi ý tìm kiếm, banner danh mục). Không migration. Chi tiết: [deployment log](06-operations/deployment-log.md).

## Phát hành 02/12/2026 (menu Admin, Lịch bài viết, bản sửa)

Menu 6 nhóm; Lịch: bấm ngày để thêm đề tài / viết bài / hẹn giờ; Bản sửa & lịch sử thành tab và nút trong ngữ cảnh; Việc cần làm có
cảnh báo hệ thống; nút thu gọn sidebar đổi icon. Không migration. Chi tiết: [deployment log](06-operations/deployment-log.md),
[audit](10-audits/2026-12-02-admin-ia-audit.md), [admin guide](07-features/admin-guide.md).

## Phát hành 01/12 16:58

Link đếm bài hẹn giờ, bảng Sản phẩm hết tràn, favicon cỡ icon, LCP trang đại lý 7,8 → 3,7 s (lab). Trang sản phẩm chưa cải
thiện LCP. [Deployment log](06-operations/deployment-log.md).

## Phát hành 01/12 16:21

- Filament 5.12.3, Symfony 8.2.0, Laravel 13.44.1, Livewire 4.4.10, Nuxt 4.6.4; bản sửa số đếm đơn và chất lượng dữ liệu.
- Đã ghi theo phê duyệt 01/12 15:25: patch CMS SEO 30/11 (11 thay đổi), patch 8 tham chiếu ảnh hỏng (quét lại: 0 hỏng),
  sửa 2 dòng `data_quality_daily` 30/11. Backup, rollback và kết quả kiểm: [deployment log](06-operations/deployment-log.md).
- Chưa kiểm: đăng nhập Admin production, gửi form/đơn/email, restore, chạy thật rollback.

## Phát hành 30/11 17:04

- Tra cứu đơn hàng **đã ẩn** theo chủ website: trang và API trả 404, không còn link ở footer, sitemap, email đơn. Bật lại: Admin → Thông tin website → Bán hàng → “Cho khách tra cứu đơn hàng trên website”.
- Scheduler đã mount upload/assets; `pts:media --prune-staging` thoát 0; quét media đầu tiên: 4.111 tệp, 1.279 không dùng (623 MB), **8 tham chiếu hỏng**, 166 nhóm trùng. Không xóa tệp nào.
- `HEAD` tới địa chỉ đã chuyển trả 301.
- Có thêm lệnh `pts:cms-field-patch`; chưa chạy, CMS không đổi.
- **Công cụ ước tính đang bật, chủ website xác nhận cho bật** (30/11).

Kiểm sau cutover: smoke 17 địa chỉ 200; `site-audit` 0 lỗi trên 20 route × 8 khổ; sitemap không còn trang tra cứu; feed 274 item; không thấy dòng lỗi trong log bốn service ngay sau cutover. Không kiểm: đăng nhập Admin, bấm công tắc trên production, gửi form/đơn/email, restore. Chi tiết: [deployment log](06-operations/deployment-log.md).

Cấu hình đọc 30/11 16:11: SMTP và reCAPTCHA bật; VNPay tắt; Nhất Tín `mock`; chuyển lead CRM không bật; feed “verified” tắt. [Tích hợp](08-integrations/README.md).

## Ghi nhận lúc phát hành 6aef8b81

Cập nhật 2026-11-30 14:35 (+07). VPS: backend, Nuxt, worker, scheduler chạy image `6aef8b81-candidate` (revision `6aef8b81b96d933649a8ac1ccc18b9bacb52e170`); backend/Nuxt healthy, smoke 15 URL 200, migration redirect SEO đã chạy. Backup trước release `backups/20261130T070502Z-full`; rollback `releases/6aef8b81/stack.env.before` (596ce498). Chi tiết test và kiểm sau cutover: [deployment log](06-operations/deployment-log.md).

Release gồm SEO kỹ thuật (redirect trang cũ, canonical tra cứu đơn), Product/Merchant (chỉ khai Product khi có giá hoặc đánh giá, cảnh báo tiêu đề viết hoa), tăng trưởng (ảnh sản phẩm theo màn hình, liên kết chính sách từ trang đại lý, tác giả/ngày bài viết, ảnh mạng xã hội dự án). Không tự xuất bản nội dung; patch CMS SEO chưa áp dụng.

## Việc tiếp theo

- Chờ đầu vào: ảnh đại diện 3 giải pháp (3 ảnh minh họa trong source không có hồ sơ nguồn/giấy phép; chủ website chọn ảnh
  hoặc xác nhận quyền dùng); 2 mục Sharp chờ đối chiếu tem; 4 mục chờ chủ duyệt (bảo hành 3 SKU, nhãn đổi trả).
- Đo lại CTR/vị trí các trang trong patch SEO sau 28 ngày (khoảng 29/12).
- Hiệu năng: giảm JavaScript lúc tải (TBT 750–860 ms, LCP trang sản phẩm 4,5 s lab) cần rà riêng, chưa làm.
- Quyền editor: đã kiểm URL trực tiếp mọi màn; còn action và bulk theo từng quyền thao tác.
- `scheduler` không có đường ra Internet; cần xử lý trước khi bật Nhất Tín chế độ gọi thật.
- Đối soát thanh toán thủ công và Nhất Tín (cần thông tin nghiệp vụ/provider), finance/payment đang lưu archive; không tự bật API ngân hàng.
- Backlog Admin (quyền editor trên màn thật, xem trước khối trang, media) kèm tiêu chí ở [rà soát 01/12](10-audits/2026-12-01-upgrade-audit.md#8-admin-backlog-có-tiêu-chí-nghiệm-thu).
- **Solar Roof 3D / Solar Visual Calculator: ĐÓNG BĂNG theo chỉ đạo chủ dự án 30/11/2026.** Không giao task mới, không tiếp tục code/render/build, merge, deploy, reset hoặc xóa WIP. Worktree máy công ty giữ nguyên; chỉ tiếp tục sau yêu cầu mới. Lần kiểm tra Git máy công ty sáng 30/11 bị gián đoạn kết nối WSL; chưa xác minh lại phiên Agent hiện tại.
- Duyệt bài và bản nháp, xác nhận số liệu bằng nguồn thật. Worker restart hằng giờ là chủ đích (`--max-time=3600`, xác minh log 01/12); kiểm tra email thật khi được phép.
- Kiểm tra Git status, remote và worktree trực tiếp; không dùng tài liệu như số đếm realtime.

Đọc [sổ tay](SO-TAY-CHU-PROJECT.md) để tìm code và kiểm thử. Trạng thái task chi tiết nằm ở issue/worktree/handoff hiện có.

## Quy tắc cập nhật
Khi merge: sửa snapshot local, scope, việc chưa xong; khi deploy: ghi SHA/image, môi trường, thời điểm, health/test, backup/rollback và điều chưa xác minh vào release log. Không ghi secret hoặc dữ liệu khách.

## Rà soát SEO 30/11/2026

Xem [bằng chứng và ưu tiên xử lý](10-audits/2026-11-30-seo-google-data.md). Đây là rà soát chỉ đọc dữ liệu Google và website thật; không suy ra trạng thái index từ HTTP 200. Ghi chú trong báo cáo đó về revision container thuộc thời điểm rà soát, trước release `6aef8b81`; trạng thái hiện hành ở đầu tài liệu này.

## SEO sprint 02/12/2026

Bản đồ từ khóa 431 URL, cơ hội từ GSC, patch (13 mục: 3 tiêu đề danh mục viết hoa, 10 tên sản phẩm) và mô tả 4 bài giải pháp: [báo cáo](10-audits/2026-12-02-seo-keyword-map.md), [CSV](10-audits/2026-12-02-seo-keyword-map.csv). **03/12:** đã áp dụng lên production patch 13 mục, 18 mục từ khóa chủ đề và nhóm đồng nghĩa tìm kiếm (manifest `2026-12-03-seo-keywords.json`), một sửa tiêu đề (`2026-12-03-seo-title-fix.json`); backup trong `storage/app/private/cms-field-patch/20261203-*`. Mã (lệnh patch, tìm kiếm) đã phát hành cùng đợt `9b0c6f65`; sau đó áp thêm mô tả/từ khóa bài giải pháp và hai chỉnh nhóm đồng nghĩa. Mục `HOGIADINH-*` đã gỡ khỏi manifest 02/12 (nhắm vào trang nhóm noindex). Quyết định theo số liệu: mục 7 của báo cáo.
