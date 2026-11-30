# Kiến trúc hiện hành — Nuxt + Laravel

Đối chiếu source `df4b2af9`, 30/11/2026. Không dùng mô hình PHP server-rendered/administrator cũ.

```mermaid
flowchart LR
 B[Browser] --> C[Caddy]
 C -->|trang, /_api| N[Nuxt SSR / Nitro]
 C -->|/api/v1, /admin, /upload, /thumbs, sitemap, feed| A[Laravel]
 N --> A
 A --> D[Domain services]
 D --> M[(MariaDB)]
 F[Filament Admin] --> D
 F --> M
 A --> S[Media / sitemap / feed]
 D --> Q[Jobs / outbox]
 Q --> X[Mail / external providers]
```

| Layer | Source sở hữu |
|---|---|
| Public pages / UI | [frontend/app/pages](../../frontend/app/pages), [components](../../frontend/app/components) |
| State/requests | [composables](../../frontend/app/composables), [Nitro routes](../../frontend/server/routes), [contracts](../../frontend/shared/contracts) |
| API | [routes/api.php](../../backend/routes/api.php), [controllers](../../backend/app/Http/Controllers/Api/V1) |
| Business rules | [Domain](../../backend/app/Domain) |
| Admin | [Filament](../../backend/app/Filament), [AdminPanelProvider](../../backend/app/Providers/Filament/AdminPanelProvider.php) |
| Persistence | [Models](../../backend/app/Models), [migrations](../../backend/database/migrations) |
| Lịch chạy | [routes/console.php](../../backend/routes/console.php) |
| Deploy | [deploy/laravel13](../../deploy/laravel13) |

## Tiến trình khi chạy

| Service (Compose) | Việc | Mạng |
|---|---|---|
| `nuxt` | SSR, cầu `/_api/*` | edge |
| `backend` | API, Admin, media (Apache + PHP 8.4) | edge, data |
| `worker` | `queue:work`, gửi outbox (email, lead CRM) | data, egress |
| `scheduler` | `schedule:work` | data (không ra Internet) |
| `db` | MariaDB 10.11 | data |

Compose trong repo là bản candidate/rehearsal; production dùng thêm `docker-compose.production.yml` chỉ có trên VPS.

Một quy tắc nghiệp vụ phải có owner rõ ràng; không nhân bản giá, trạng thái đơn hoặc điều kiện thanh toán trong UI. Khi đổi payload, kiểm cả controller, Nitro contract và consumer. Khi sửa Admin, xem service và audit log, không chỉ layout resource. [Request flow](request-flow.md), [dependency map](dependency-map.md), [sổ tay](../SO-TAY-CHU-PROJECT.md).

Lịch sử PHP trước cutover: git show 5c35860f:docs/01-architecture/overview.md.
