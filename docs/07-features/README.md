# Chức năng hiện hành

Source `df4b2af9`. **Có code** nghĩa là tìm thấy implementation và test trong source, không phải đã nghiệm thu trên production. Trạng thái bật: [CURRENT](../CURRENT.md), [tích hợp](../08-integrations/README.md).

| Nhóm | Public (Nuxt) | Backend | Ghi chú trạng thái |
|---|---|---|---|
| Danh mục, chi tiết, giá, so sánh, tìm kiếm | `/san-pham/`, `/danh-muc-san-pham/…`, `/thuong-hieu/`, `/so-sanh-san-pham/`, `/tim-kiem/` | `Domain/Catalog`, `Routing` | đang chạy |
| Giỏ, đặt hàng, trang cảm ơn | `/gio-hang/`, `/thanh-toan/`, `/cam-on/` | `Domain/Commerce` | đang chạy; đối soát tay |
| Tra cứu đơn | `/tra-cuu-don-hang/` | `OrderLookup` | **đang ẩn** theo chủ website (30/11); bật ở Admin → Thông tin website → Bán hàng |
| Phiếu đơn hàng PDF, email đơn | Admin | `OrderSheet`, `CustomerOrderMail` | email trạng thái mặc định tắt theo release a4be39d1; cấu hình hiện tại chưa kiểm |
| Vận chuyển | checkout | `Domain/Shipping` | phí theo Phường/Xã; Nhất Tín chưa bật |
| Lead, đại lý, liên hệ, UTM | form, popup | `Domain/Leads`, `Forms`, `Outbox` | đang chạy; chuyển CRM chưa bật |
| Đánh giá | trang sản phẩm | `Domain/Reviews` | có duyệt trong Admin |
| Nội dung: kiến thức, tin, giải pháp, dự án, thư viện, video, chính sách, giới thiệu | các route tương ứng | `Domain/News`, `Solutions`, `Projects`, `Content`, `Pages`, `About` | đang chạy; bản nháp, preview, lịch biên tập |
| Công cụ ước tính | `/uoc-tinh-dien-mat-troi/` | `Domain/Solar` | mặc định tắt trong code; **đang bật trên production, chủ website xác nhận cho bật ngày 30/11** |
| SEO, sitemap, feed, redirect | server routes | `Domain/Seo`, `MerchantFeed` | đang chạy; chỉ số Google cần dữ liệu tài khoản |
| Thống kê lượt xem, GTM | plugins | `Domain/Analytics` | đang chạy |
| Admin, chất lượng dữ liệu, media, audit | `/admin` | `Filament`, `Domain/Admin`, `Media`, `Audit` | [hướng dẫn Admin](admin-guide.md); số liệu ảnh từ scheduler đang sai trên production |
| Solar Roof 3D / Visual Calculator | — | — | **đóng băng**, không có trên `master` |

Trang `/experience-design-system`, `/experience-energy-v3`, `/xem-truoc/*` là trang thử hoặc preview, không phải nội dung công khai chính thức.

Các file `editorial-*`, `pts-content-*`, `content-*` có ngày là hồ sơ từng đợt nội dung; phân loại ở [bảng kiểm kê](../DOCUMENT-INVENTORY.md). Bản PHP: `git show 5c35860f:docs/07-features/README.md`.
