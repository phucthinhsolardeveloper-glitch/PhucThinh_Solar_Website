# Backend — Laravel 13

API công khai cho Nuxt (`/api/v1/*`), webhook Nhất Tín, media (`/upload`, `/thumbs`), `/sitemap.xml`,
`/google-shopping.xml`, `/health` và Admin Filament 5 (`/admin`). PHP: Composer yêu cầu `^8.3`, image local
và production dùng 8.4. Database MariaDB 10.11.

Quy tắc cho người và AI: [AGENTS.md](AGENTS.md) và [../AGENTS.md](../AGENTS.md).

| Thư mục | Nội dung |
|---|---|
| `app/Domain/*` | Quy tắc nghiệp vụ |
| `app/Filament/` | Màn hình Admin |
| `app/Http/Controllers/` | Controller API, media, in đơn |
| `app/Console/Commands/` | Lệnh `pts:*` |
| `routes/` | `api.php`, `web.php`, `stateless.php`, `console.php` (lịch chạy) |
| `database/migrations/` | Cấu trúc dữ liệu |
| `resources/api-snapshots/` | Mốc trả lời của API cho `pts:snapshot` |
| `resources/editorial/` | Nguồn bài viết biên tập |
| `tests/` | Pest |

Chạy local: [../docs/02-development/local-setup.md](../docs/02-development/local-setup.md).
Kiểm thử: [../docs/02-development/testing.md](../docs/02-development/testing.md).
Deploy: [../deploy/laravel13/README.md](../deploy/laravel13/README.md).
