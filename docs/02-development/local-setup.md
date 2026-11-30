# Local setup — Laravel/Nuxt hiện hành

Đối chiếu `docker-compose.yml`, `package.json` và `scripts/` ở source `df4b2af9`. Source đặt trong WSL
`~/src/Web_PTS_PHP`. Trước khi chạy: `git status`, branch, và không trùng port/container với phiên khác.

## Điều kiện

- `.env` ở gốc repo có `PTS_LOCAL_DB_ROOT_PASSWORD`.
- `backend/.env` (không commit; mẫu biến: [backend.env.example](../../deploy/laravel13/backend.env.example), đặt `APP_ENV=local`, `DB_HOST=db`, `DB_DATABASE=pts_app`).
- Volume Docker ngoài `web_pts_php_pts_web_upload` (media, mount chỉ đọc).
- Node 24 ([.nvmrc](../../.nvmrc)). PHP, Composer, Artisan chạy trong container; không cài PHP lên máy.

## Backend

```bash
docker compose ps
docker compose up -d                       # pts-laravel13-local :8090, pts-mariadb-local
docker exec pts-laravel13-local php artisan migrate:status
# chỉ trên DB local đã xác nhận:
docker exec pts-laravel13-local php artisan migrate
```

DB trống (volume mới): `docker compose up -d db` rồi `bash scripts/maintenance/local-db-init.sh [dump.sql]`.
Script tạo `pts_app`, `pts_app_test` và user theo `backend/.env`. Không chạy `docker compose down -v`,
`migrate:fresh` hay nạp đè trên dữ liệu cần giữ.

## Frontend

```bash
cd frontend
npm ci
NUXT_API_ORIGIN=http://127.0.0.1:8090 NUXT_LOCAL_API_PROXY=1 npm run dev     # :3100
# bản build:
npm run build
NUXT_LOCAL_API_PROXY=1 NITRO_PORT=3110 NUXT_API_ORIGIN=http://127.0.0.1:8090 node .output/server/index.mjs
```

Thiếu `NUXT_LOCAL_API_PROXY=1` thì đặt hàng và form (POST `/api/v1/*`) trả 404 ở local. Origin API phải
nằm trong `apiOriginAllowlist` của [nuxt.config.ts](../../frontend/nuxt.config.ts). Admin:
http://127.0.0.1:8090/admin. Đặt `SITE_PUBLIC_URL` trong `backend/.env` để nút “Xem trên website” trỏ đúng Nuxt.

## Kiểm tra / lỗi

```bash
docker compose logs --tail=100 laravel13
curl -fsS http://127.0.0.1:8090/health
```

Không restart container của agent khác. 502 từ Nuxt: kiểm backend origin, endpoint và contract.
401/419: cookie, session, token form; không tắt bảo vệ. Tiếp theo: [testing](testing.md).

Hướng dẫn trước migration: `git show 5c35860f:docs/02-development/local-setup.md`.
