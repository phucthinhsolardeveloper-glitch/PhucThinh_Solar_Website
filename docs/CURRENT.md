# Trạng thái hiện hành — Website Phúc Thịnh Solar

Cập nhật: 2026-11-30 16:11 (+07), đợt rà tài liệu. Master có sửa code **chưa phát hành** (tới `df4b2af9`; commit sau đó chỉ đổi tài liệu); production vẫn là `6aef8b81`.

| Mức | Revision | Ý nghĩa |
|---|---|---|
| Source `master` | code tới `df4b2af9` | đã merge/push, gồm phần chưa phát hành |
| Production | `6aef8b81b96d933649a8ac1ccc18b9bacb52e170` | bốn service ứng dụng, nhãn image đã đọc lại |

## Trên master, chờ phát hành

- Scheduler: mount upload/assets như worker. Production hiện **vẫn lỗi**: `pts:media --prune-staging` thoát mã 1 mỗi giờ, quét media chưa từng chạy được (`pts:media` báo 0 tệp), số "thiếu ảnh" do scheduler ghi bằng đúng toàn bộ 325 sản phẩm đang hiện. Release phải cập nhật `docker-compose.yml` trên VPS và tạo lại `scheduler`.
- Nuxt: `HEAD` tới địa chỉ đã chuyển trả 301 như `GET`.
- Lệnh `pts:cms-field-patch` và manifest 13 mục CMS `ready` (chưa ghi CMS).
- Test backend tự dựng điều kiện đầu vào, không còn phụ thuộc trạng thái DB dev.
- Sửa Pint/PHPStan trên master và thêm PHPStan baseline cho 6 cảnh báo đã biết (`d2b10af9`).

Bằng chứng và cách rollback: [deployment log](06-operations/deployment-log.md).

## Kiểm chỉ đọc production 30/11 16:11

- `backend`, `nuxt`, `worker`, `scheduler` đều image `6aef8b81-candidate`; backend, Nuxt, DB healthy; migration redirect 30/11 đã Ran; đĩa dùng 62%.
- GET 200: `/`, `/health`, `/sitemap.xml`, `/google-shopping.xml` (274 item), `/san-pham/`, `/tra-cuu-don-hang/`, `/uoc-tinh-dien-mat-troi/`, `/so-sanh-san-pham/`, `/api/v1/site`.
- Hai lỗi đã biết vẫn còn: `scheduler` không mount `/srv/upload` và `pts:media --prune-staging` lỗi lúc 16:00; `HEAD /ho-tro/chinh-sach-bao-hanh/` trả 404 trong khi `GET` trả 301.
- Cấu hình: SMTP và reCAPTCHA bật; VNPay tắt; Nhất Tín `mock`; chuyển lead CRM không bật; feed “verified” tắt; công cụ ước tính đang bật. Chi tiết: [tích hợp](08-integrations/README.md).
- Không kiểm trong lượt này: đăng nhập Admin, gửi form/đơn/email, dữ liệu database, checksum backup, restore.

## Ghi nhận lúc phát hành 6aef8b81

Cập nhật 2026-11-30 14:35 (+07). VPS: backend, Nuxt, worker, scheduler chạy image `6aef8b81-candidate` (revision `6aef8b81b96d933649a8ac1ccc18b9bacb52e170`); backend/Nuxt healthy, smoke 15 URL 200, migration redirect SEO đã chạy. Backup trước release `backups/20261130T070502Z-full`; rollback `releases/6aef8b81/stack.env.before` (596ce498). Chi tiết test và kiểm sau cutover: [deployment log](06-operations/deployment-log.md).

Release gồm SEO kỹ thuật (redirect trang cũ, canonical tra cứu đơn), Product/Merchant (chỉ khai Product khi có giá hoặc đánh giá, cảnh báo tiêu đề viết hoa), tăng trưởng (ảnh sản phẩm theo màn hình, liên kết chính sách từ trang đại lý, tác giả/ngày bài viết, ảnh mạng xã hội dự án). Không tự xuất bản nội dung; patch CMS SEO chưa áp dụng.

## Việc tiếp theo

- Phát hành các sửa ở mục trên khi chủ dự án cho phép, sau đó chạy `pts:media --scan` và `pts:data-quality --record` một lần để số liệu đúng lại (hàng cũ trong `data_quality_daily` giữ sai).
- Patch CMS: chờ cho phép ghi 13 mục `ready`; 2 mục chờ đối chiếu tem tấm pin Sharp; 4 mục chờ chủ duyệt (bảo hành 3 SKU, nhãn đổi trả).
- `scheduler` không có đường ra Internet; cần xử lý trước khi bật Nhất Tín chế độ gọi thật.
- Đối soát thanh toán thủ công và Nhất Tín (cần thông tin nghiệp vụ/provider), finance/payment đang lưu archive; không tự bật API ngân hàng.
- Nghiệm thu tra cứu đơn thật bởi chủ website, quyền editor, các bộ lọc đơn hàng còn lệch số đếm; preview toàn bộ nội dung chưa hoàn tất.
- **Solar Roof 3D / Solar Visual Calculator: ĐÓNG BĂNG theo chỉ đạo chủ dự án 30/11/2026.** Không giao task mới, không tiếp tục code/render/build, merge, deploy, reset hoặc xóa WIP. Worktree máy công ty giữ nguyên; chỉ tiếp tục sau yêu cầu mới. Lần kiểm tra Git máy công ty sáng 30/11 bị gián đoạn kết nối WSL; chưa xác minh lại phiên Agent hiện tại.
- Duyệt bài và bản nháp, xác nhận số liệu bằng nguồn thật. Theo dõi worker restart và kiểm tra email thật khi được phép.
- Kiểm tra Git status, remote và worktree trực tiếp; không dùng tài liệu như số đếm realtime.

- Công cụ ước tính đang bật trên production trong khi tài liệu trước ghi mặc định tắt: chủ website xác nhận đã duyệt số liệu hay cần tắt.
- Dọn phần source không phải tài liệu (cần task riêng): workflow `nuxt-integration.yml` gọi file không còn tồn tại; `frontend/scripts/smoke-preview.mjs` còn viết cho cầu PHP.

Đọc [sổ tay](SO-TAY-CHU-PROJECT.md) để tìm code và kiểm thử. Trạng thái task chi tiết nằm ở issue/worktree/handoff hiện có.

## Quy tắc cập nhật
Khi merge: sửa snapshot local, scope, việc chưa xong; khi deploy: ghi SHA/image, môi trường, thời điểm, health/test, backup/rollback và điều chưa xác minh vào release log. Không ghi secret hoặc dữ liệu khách.

## Rà soát SEO 30/11/2026

Xem [bằng chứng và ưu tiên xử lý](10-audits/2026-11-30-seo-google-data.md). Đây là rà soát chỉ đọc dữ liệu Google và website thật; không suy ra trạng thái index từ HTTP 200. Ghi chú trong báo cáo đó về revision container thuộc thời điểm rà soát, trước release `6aef8b81`; trạng thái hiện hành ở đầu tài liệu này.
