# Dependency map hiện hành

Đối chiếu manifest, lockfile range và Dockerfile ở source `df4b2af9`, 30/11/2026.

| Thành phần | Phiên bản/ràng buộc đã thấy | Nguồn |
|---|---|---|
| Nuxt | ^4.6.0 | [frontend/package.json](../../frontend/package.json) |
| Vue / Nuxt UI / motion-v | ^3.5.0 / ^4.12.0 / ^2.9.0 | frontend/package.json |
| Laravel / Filament | ^13.17 / ^5.0 | [backend/composer.json](../../backend/composer.json) |
| PHP | Composer ^8.3; Docker 8.4 CLI local, 8.4 Apache production | [local Dockerfile](../../backend/docker/Dockerfile), [production Dockerfile](../../deploy/laravel13/backend.Dockerfile) |
| PDF / spreadsheet | dompdf ^3.1 / phpspreadsheet ^5.11 | backend/composer.json |
| Node production | 24.20.0 Alpine | [Nuxt Dockerfile](../../deploy/laravel13/nuxt.Dockerfile) |
| Database | MariaDB 10.11 (local và Compose deploy) | [docker-compose.yml](../../docker-compose.yml), [deploy compose](../../deploy/laravel13/docker-compose.yml) |
| Proxy | Caddy 2.10 | deploy compose |
| Test | Pest ^4.0, PHPUnit ^12.5, Larastan ^3.0, Pint ^1.27; `node --test`; Playwright ^1.62 | composer.json, package.json, [visual-tests](../../tools/visual-tests/package.json) |
| Tailwind / TypeScript | ^4.3.3 / ~5.9.3 | frontend/package.json |

Các ràng buộc không phải exact installed version. Lockfile frontend/package-lock.json và backend/composer.lock mới là phiên bản khóa; runtime kiểm riêng. Tài nguyên public ở frontend/public/assets; media sản phẩm dùng storage/media routes. Browser audit ở [tools/visual-tests](../../tools/visual-tests). Không thêm thư viện legacy chỉ vì docs trước cutover nhắc tên.

Lịch sử: git show 5c35860f:docs/01-architecture/dependency-map.md.
