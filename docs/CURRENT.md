# Trạng thái hiện hành — Website Phúc Thịnh Solar

Cập nhật: 2026-11-30 14:35 (+07). Snapshot mã ứng dụng local: master `6aef8b81`; commit tài liệu có thể mới hơn.

## Production đã xác minh

Cập nhật 2026-11-30 14:35 (+07). VPS: backend, Nuxt, worker, scheduler chạy image `6aef8b81-candidate` (revision `6aef8b81b96d933649a8ac1ccc18b9bacb52e170`); backend/Nuxt healthy, smoke 15 URL 200, migration redirect SEO đã chạy. Backup trước release `backups/20261130T070502Z-full`; rollback `releases/6aef8b81/stack.env.before` (596ce498). Chi tiết test và kiểm sau cutover: [deployment log](06-operations/deployment-log.md).

Release gồm SEO kỹ thuật (redirect trang cũ, canonical tra cứu đơn), Product/Merchant (chỉ khai Product khi có giá hoặc đánh giá, cảnh báo tiêu đề viết hoa), tăng trưởng (ảnh sản phẩm theo màn hình, liên kết chính sách từ trang đại lý, tác giả/ngày bài viết, ảnh mạng xã hội dự án). Không tự xuất bản nội dung; patch CMS SEO chưa áp dụng.

## Việc tiếp theo

- Đối soát thanh toán thủ công và Nhất Tín (cần thông tin nghiệp vụ/provider), finance/payment đang lưu archive; không tự bật API ngân hàng.
- Nghiệm thu tra cứu đơn thật bởi chủ website, quyền editor, các bộ lọc đơn hàng còn lệch số đếm; preview toàn bộ nội dung chưa hoàn tất.
- **Solar Roof 3D / Solar Visual Calculator: ĐÓNG BĂNG theo chỉ đạo chủ dự án 30/11/2026.** Không giao task mới, không tiếp tục code/render/build, merge, deploy, reset hoặc xóa WIP. Worktree máy công ty giữ nguyên; chỉ tiếp tục sau yêu cầu mới. Lần kiểm tra Git máy công ty sáng 30/11 bị gián đoạn kết nối WSL; chưa xác minh lại phiên Agent hiện tại.
- Duyệt bài và bản nháp, xác nhận số liệu bằng nguồn thật. Theo dõi worker restart và kiểm tra email thật khi được phép.
- Kiểm tra Git status, remote và worktree trực tiếp; không dùng tài liệu như số đếm realtime.

Đọc [sổ tay](SO-TAY-CHU-PROJECT.md) để tìm code và kiểm thử. Trạng thái task chi tiết nằm ở issue/worktree/handoff hiện có.

## Quy tắc cập nhật
Khi merge: sửa snapshot local, scope, việc chưa xong; khi deploy: ghi SHA/image, môi trường, thời điểm, health/test, backup/rollback và điều chưa xác minh vào release log. Không ghi secret hoặc dữ liệu khách.

## Rà soát SEO 30/11/2026

Xem [bằng chứng và ưu tiên xử lý](10-audits/2026-11-30-seo-google-data.md). Đây là rà soát chỉ đọc dữ liệu Google và website thật; không suy ra trạng thái index từ HTTP 200. Bản production trong mục trên vẫn là revision xác minh ngày 28/11, chưa xác minh lại container hôm nay.
