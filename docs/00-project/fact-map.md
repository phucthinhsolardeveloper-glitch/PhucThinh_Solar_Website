# Fact map — kiến trúc hiện hành

Đối chiếu source `df4b2af9` ngày 30/11/2026. Trạng thái phát hành và cấu hình: [CURRENT](../CURRENT.md).

- Website public: Nuxt 4, Vue 3, Nuxt UI 4, Tailwind 4; [package.json](../../frontend/package.json), [nuxt.config.ts](../../frontend/nuxt.config.ts). SSR/Nitro, route ở `frontend/app/pages`, cầu API ở `frontend/server/routes`.
- Backend: Laravel 13, Filament 5, PHP 8.4 trong Docker (Composer yêu cầu `^8.3`); [composer.json](../../backend/composer.json).
- Database: MariaDB 10.11; schema bằng Laravel migrations. Không còn bảng `table_*`, kết nối `legacy` hay lệnh nhập từ PHP trong source.
- Admin: [AdminPanelProvider](../../backend/app/Providers/Filament/AdminPanelProvider.php), `backend/app/Filament`.
- Nghiệp vụ: `backend/app/Domain`; model `backend/app/Models`; route `backend/routes/{api,web,stateless,console}.php`.
- Tích hợp có code: Merchant feed, sitemap, email qua outbox, thống kê lượt xem/GTM, chuyển khoản QR, VNPay, Nhất Tín, chuyển lead sang CRM. Có code không đồng nghĩa đã bật hoặc đã nghiệm thu: [trạng thái tích hợp](../08-integrations/README.md).
- Production: Docker Compose project `pts-laravel13` sau Caddy biên; xem [deploy](../../deploy/laravel13/README.md) và [release log](../06-operations/deployment-log.md).

Đọc tiếp: [sổ tay](../SO-TAY-CHU-PROJECT.md), [kiến trúc](../01-architecture/overview.md), [database](../03-data/database.md). Bản cũ: `git show 5c35860f:docs/00-project/fact-map.md`.
