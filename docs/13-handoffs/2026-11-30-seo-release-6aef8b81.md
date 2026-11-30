# Bàn giao release SEO 6aef8b81 — checkpoint 30/11/2026 13:34 (+07)

**Trạng thái: CHƯA DEPLOY. Chưa đủ gate để cutover.** Lượt này chỉ đọc VPS/production; không ghi DB, không load image,
không push.

## Checkpoint đã xác minh

| Mục | Kết quả |
|---|---|
| Git | `HEAD`, `master`, `origin/master`, remote `master` đều `6aef8b81b96d933649a8ac1ccc18b9bacb52e170` |
| Archive | `/srv/pts-laravel13/releases/6aef8b81/`: `sha256sum -c` OK cho 2 tar.gz và `manifest.json` |
| Image | Tag `6aef8b81-candidate`; digest trong `index.json` của mỗi archive khớp `manifest.json`; nhãn revision đúng SHA đủ. **Chưa load vào Docker trên VPS** |
| Production | backend, worker, scheduler, Nuxt chạy `596ce498`; backend/Nuxt/DB healthy; `/` và `/health` 200; `stack.env` trỏ `596ce498`; đĩa 59% (trống 48 GB) |
| Worker | restart count 51, exit 0, không OOM. Lệnh có `--max-time=3600` nên tự khởi động lại mỗi giờ là hợp với số đếm (suy luận) |
| Frontend tại HEAD (chạy lượt này) | `npm test` 591/591; `nuxt typecheck` exit 0; `audit/redirect-ssr.mjs` 17 PASS, 0 FAIL trên `.output` có sẵn (thời gian 13:23, sau commit 13:22; không build lại) |

## Phạm vi so với production `596ce498`

Backend **và** Nuxt. Một migration: `2026_11_30_000100_redirect_old_paths_reported_by_search_console` — thêm tối đa 2
dòng `redirects` (`source=seo-20261130`), bỏ qua `from_path` đã có; không đổi schema. Image không tự chạy migration.
Không đổi `*.blade.php`, `package-lock.json`, `composer.lock`. Câu "chỉ phát hành Nuxt, không migration" trong
`2026-11-30-seo-growth-remediation.md` chỉ đúng cho nhánh growth, **không** đúng cho release này.
Patch CMS (`...seo-growth-cms-patch.json`) không thuộc deploy.

## Gate còn thiếu

| # | Gate | Hiện trạng |
|---|---|---|
| 1 | Backend `php artisan test`, `pint --test`, `phpstan` trên 6aef8b81 | Không tìm thấy bằng chứng; review ghi "chờ", worktree không có `vendor`. Chạy trên DB test cô lập |
| 2 | Diễn tập migration trên DB clone | **Chưa làm; công cụ điều phối đã chặn trên VPS.** Không chạy lại hay đi đường vòng; chủ vận hành tự làm hoặc quyết định bỏ và ghi rõ |
| 3 | `verify-candidate.sh` (gồm `pts:snapshot`, migrate status, route) | Chưa có bằng chứng. `manifest.json` trên VPS dùng `master_revision`/`images[]`, script đòi `source_revision`/`backend`/`nuxt`: không dùng thẳng được. `runtime/release-manifest.json` ở checkout chính còn của `63b9ff7e` |
| 4 | `shop-flow.cjs`, kiểm trang sản phẩm trên điện thoại | Chưa chạy (báo cáo growth) |
| 5 | Backup ngay trước cutover + checksum | Chưa tạo cho release này. Gần nhất thấy: `20261130T051500Z-db`, `20261129T194000Z-full` (chưa tự kiểm checksum, chưa thử restore) |
| 6 | Điểm rollback ghi trên VPS | Chưa có `stack.env.before` / `container-images-before.txt` cho 6aef8b81 |
| 7 | Chủ website duyệt cutover | Chưa ghi nhận |

Review độc lập chỉ bao `c2e997f0..77eb3a11` (+ `ecb9d0c0`); các commit growth và `91278d94`, `6aef8b81` chưa thấy
review độc lập, hai commit cuối không ghi kết quả test.

## Quy trình SAFE trong repo

- Được ghi là hiện hành: `deploy/laravel13/README.md`, mục "Backup, cutover và rollback": backup mới → kiểm SHA-256
  → migration trên clone → API/Playwright → giữ image và env cũ → chỉ thay service của `pts-laravel13`.
- **Không có script một lệnh được duyệt cho Laravel.** `deploy-production.sh --safe` là của PHP cũ, không dùng.
- `releases/596ce498/deploy.sh` trên VPS là script riêng của bản đó: hardcode SHA, **không chạy migration**. Chỉ tham
  khảo, không chạy lại, và không coi là đã duyệt cho bản này.
- `docker-compose.production.yml` chỉ có trên VPS, không có trong repo.

## Thứ tự cho chủ vận hành (sau khi gate 1–4 đạt hoặc được miễn bằng văn bản)

1. Giữ `state/operation.lock`; kiểm lại checksum, đĩa, revision đang chạy vẫn là `596ce498`.
2. `scripts/backup.sh --full`; lưu `stack.env.before` và danh sách image đang chạy vào thư mục rollback của 6aef8b81.
3. `docker load` hai archive; đối chiếu ID/revision với manifest.
4. Đổi `PTS_BACKEND_IMAGE`, `PTS_NUXT_IMAGE`, `PTS_SOURCE_REVISION`; `compose -p pts-laravel13 ... up -d --no-deps
   --no-build` cho backend, worker, scheduler, nuxt.
5. `php artisan migrate:status` (chỉ mong đợi đúng 1 pending) → `migrate --force` → `cache:clear` → restart worker.
6. Smoke route, hai URL redirect cũ trả 301, Admin Redirects, log; rồi ghi `deployment-log.md` và `CURRENT.md`.

## Rollback

- Điểm lùi: `596ce498` — `pts-laravel13-backend:596ce498-candidate` (`sha256:4cb746c0…`),
  `pts-laravel13-nuxt:596ce498-candidate` (`sha256:b65e15c9…`), đang có trên VPS; giữ lại khi dọn đĩa.
- `releases/596ce498/stack.env.before` trỏ về `6f3e4185`, **không** phải điểm lùi của bản này.
- Lùi: khôi phục `stack.env.before` mới, recreate 4 service, `cache:clear`, restart worker. Giữ 2 dòng redirect; nếu
  cần bỏ thì `migrate:rollback` đúng migration này **khi còn chạy image mới**. Không restore DB.

## Chủ cần xác nhận

1. Ai chạy gate 2, hoặc miễn diễn tập (migration chỉ thêm dữ liệu).
2. Ai chạy gate 1, 3, 4 và ở môi trường nào.
3. Duyệt cutover và thời điểm.
4. Việc nội dung (đổi trả 7 ngày/1 tháng, bảo hành 3 SKU, địa chỉ 387/403, patch CMS) tách riêng, không chặn code.

File này chưa commit. `build-candidate.sh` yêu cầu worktree sạch; không cần build lại.

## Kết quả 30/11 14:33

Đã deploy. Các gate 1–6 được đóng ở lượt sau (test đối chứng hai bản, diễn tập migration trên bản sao DB local, backup full, rollback point), chủ website yêu cầu deploy. Xem `docs/06-operations/deployment-log.md`.
