# Script vận hành

Các lệnh nghiệp vụ là lệnh Artisan trong `backend/` (chạy trong container `pts-laravel13-local`):

| Lệnh | Tác động | Dùng khi |
|---|---|---|
| `php artisan pts:snapshot [api] [--save]` | Chỉ đọc (`--save` ghi file mốc local) | So 27 API với câu trả lời đã lưu |
| `php artisan pts:data-health` | Chỉ đọc | Tìm sản phẩm thiếu ảnh, sai giá, trùng đường dẫn |

Danh sách đầy đủ lệnh `pts:*`: `php artisan list pts` hoặc `backend/app/Console/Commands/`. Lệnh ghi dữ liệu
(`--apply`, `pts:media --scan`, `pts:data-quality --record`) không chạy trên production khi chưa được phép.

`content/` chứa script dữ liệu và ảnh chạy một lần cho từng đợt (đặt tên theo ngày). Chúng là lịch sử thao tác,
không chạy lại nếu chưa đọc nội dung và đối chiếu dữ liệu đích.

Script đo giao diện ở `tools/visual-tests/audit/` (xem README trong đó).

## Dọn Docker và WSL (máy dev)

Hai script dọn/nén ổ ảo tác động cả máy (mọi `.vhdx`, image của project khác), nên từ 2026-11-11 nằm ở kho script chung của máy: `D:\Scripts\windows\docker-wsl\` (WSL: `/mnt/d/Scripts/windows/docker-wsl/`). Xem `D:\Scripts\README.md`. Thứ tự: `bash /mnt/d/Scripts/windows/docker-wsl/clean-docker-wsl.sh --apply` rồi `Compact-WslDisks.ps1` ở PowerShell admin. Không bao giờ chạy `docker compose down -v` hay `docker volume prune`: volume `pts-local_db_data` là DB local (bản sao dữ liệu production).

Local gồm **hai container**: `pts-laravel13-local` (Laravel, cổng 8090) và `pts-mariadb-local` (MariaDB 10.11 UTC, như production), cộng Nuxt chạy bằng node trên máy. DB trống (volume mới): `docker compose up -d db` rồi `bash scripts/maintenance/local-db-init.sh [dump.sql]` để tạo database/user theo `backend/.env` và nạp dump.

`cd frontend && npm run build && NUXT_LOCAL_API_PROXY=1 NITRO_HOST=0.0.0.0 NITRO_PORT=3110 NUXT_API_ORIGIN=http://127.0.0.1:8090 node .output/server/index.mjs`.

