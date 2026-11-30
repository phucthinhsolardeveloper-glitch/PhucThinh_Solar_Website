# Phúc Thịnh Solar — phucthinhsolar.com

> **Hai lối vào:** [AI tiếp quản](docs/AI-START.md) · [Tự vận hành](docs/SO-TAY-CHU-PROJECT.md) · [Trạng thái hiện hành](docs/CURRENT.md) · [Quy chuẩn tài liệu](docs/DOCUMENTATION.md).




Website bán hàng và giới thiệu của Phúc Thịnh Solar.

```text
Trình duyệt ── Nuxt 4 (frontend/) ── trang, SEO, giỏ hàng, form
                    │  /_api/* gọi /api/v1/* phía server
                    ▼
               Laravel 13 (backend/) ── API, Admin Filament, /upload, /thumbs, /sitemap.xml
                    │
                    ▼
               MariaDB (database pts_app)
```

- `frontend/` — Nuxt 4, Vue 3, Tailwind v4, Nuxt UI v4. Ảnh trang trí của site ở `frontend/public/assets/`.
- `backend/` — Laravel 13 trên PHP 8.4. Mã nghiệp vụ ở `app/Domain/*`, cấu trúc dữ liệu ở
  `database/migrations/`, cấu hình site ở `config/site.php`.
- `tools/visual-tests/` — đo giao diện thật bằng Playwright (`audit/`) và smoke test Nuxt (`nuxt-tests/`).
- `scripts/` — khởi tạo DB local (`maintenance/`) và script dữ liệu một lần (`content/`).
- `docs/` — tài liệu; bắt đầu từ [docs/CURRENT.md](docs/CURRENT.md), phân loại ở
  [docs/DOCUMENT-INVENTORY.md](docs/DOCUMENT-INVENTORY.md).
- `deploy/laravel13/` — cấu hình triển khai hiện hành. `deploy/vps/` thuộc stack PHP cũ đã gỡ.

## Chạy local

Hai container: `pts-laravel13-local` (Laravel) và `pts-mariadb-local` (MariaDB 10.11, UTC như production). Dữ liệu DB nằm ở volume `pts-local_db_data`.

```bash
docker compose up -d                       # Laravel: http://127.0.0.1:8090
docker exec pts-laravel13-local php artisan migrate
```

Compose cần `PTS_LOCAL_DB_ROOT_PASSWORD` trong `.env` ở gốc repo, `backend/.env` cho Laravel và volume
upload ngoài `web_pts_php_pts_web_upload`. DB trống: `bash scripts/maintenance/local-db-init.sh [dump.sql]`.
Lệnh nhập từ site PHP (`pts:import-legacy`) đã bỏ khỏi source ngày 10/11/2026.

Nuxt:

```bash
cd frontend
npm ci
npx nuxi build
NUXT_LOCAL_API_PROXY=1 NITRO_PORT=3110 NUXT_API_ORIGIN=http://127.0.0.1:8090 node .output/server/index.mjs
```

Mở http://127.0.0.1:3110/. Admin Filament: http://127.0.0.1:8090/admin/. `NUXT_LOCAL_API_PROXY=1` chỉ dùng
local: Nuxt chuyển các POST `/api/v1/*` của trình duyệt (đặt hàng, form) sang Laravel, việc Caddy làm trên server.

## Kiểm tra trước khi commit

```bash
# backend (trong container)
php artisan test
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G
php artisan pts:snapshot          # so 27 API với câu trả lời đã lưu

# frontend
npm test
npx nuxi typecheck

# giao diện thật (Nuxt đang chạy)
AUDIT_BASE=http://127.0.0.1:3110 node tools/visual-tests/audit/site-audit.cjs
AUDIT_BASE=http://127.0.0.1:3110 node tools/visual-tests/audit/shop-flow.cjs
```

Quy tắc làm việc cho người và AI: `AGENTS.md`.
