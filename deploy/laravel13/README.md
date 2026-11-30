# Triển khai Laravel 13 — rehearsal, staging và production

Đối chiếu source `df4b2af9`, 30/11/2026. Revision đang chạy và việc chờ phát hành:
[CURRENT](../../docs/CURRENT.md); từng lần phát hành: [deployment log](../../docs/06-operations/deployment-log.md).

## Quy trình phát hành hiện hành (tóm tắt)

1. Cây sạch, chọn SHA; chạy gate ở [testing](../../docs/02-development/testing.md).
2. Build image `<sha8>-candidate` (`build-candidate.sh`), giữ manifest; chuyển đúng image đã kiểm lên VPS,
   đối chiếu SHA-256 và image ID. Không build lại cùng tag.
3. Migration chạy thử trên bản sao DB. Backup mới, kiểm checksum; lưu `stack.env` và danh sách image làm điểm lùi.
4. Giữ `state/operation.lock`; đổi biến image/revision; `docker compose -p pts-laravel13 --env-file runtime/stack.env
   -f docker-compose.yml -f docker-compose.production.yml up -d --no-deps --no-build` cho service thay đổi.
5. `migrate --force` khi có migration; `cache:clear`; `view:clear` khi đổi Blade; khởi động lại worker.
6. Smoke, kiểm log, ghi deployment log và CURRENT.

Điểm khác giữa repo và VPS: `docker-compose.production.yml` chỉ có trên VPS; `docker-compose.yml` trên VPS có
dòng bổ sung không có trong repo, **không chép đè** (chỉ sửa đúng phần cần đổi, lưu bản cũ, kiểm `compose config`).
Chưa có script cutover một lệnh. Không chạm container, volume, Caddy block của hệ thống khác trên cùng VPS.

`verify-candidate.sh` chỉ dành cho candidate cô lập (đòi tên DB có `candidate|staging|rehearsal`, proxy loopback,
noindex), không chạy lên production.

## Runtime và quyết định tạm thời

`Caddy → Nuxt 4` cho trang public; `Caddy → Laravel 13/PHP 8.4 Apache` cho
`/api/v1`, Admin/Livewire, upload, thumbnail, sitemap và health; `Laravel →
MariaDB 10.11`. Nuxt gọi Laravel qua `NUXT_API_ORIGIN=http://backend:80`.
Apache là baseline rehearsal vì repo đã có đường chạy PHP qua HTTP; quyết định
giữa Apache, PHP-FPM và FrankenPHP để production cần benchmark cùng dữ liệu và
tải. Không đổi runtime chỉ vì tên mới. Image backend và Nuxt phải gắn tag SHA
bất biến; không dùng `latest` cho cutover/rollback.
Snapshot API chuẩn nằm trong `backend/resources/api-snapshots` và được đóng
vào backend image. Volume `app_storage` chỉ chứa state runtime; không dùng file
còn sót từ một volume local cũ làm bằng chứng cho release mới. Các giá trị
CSRF/checkout token biến động đã được thay bằng placeholder; mọi trường còn lại
giữ nguyên so với bộ chuẩn cũ.

View đã biên dịch cũng nằm trong `app_storage`. Bản phát hành (hoặc lùi) có đổi file `*.blade.php` phải chạy
`php artisan view:clear` trong container backend và khởi động lại worker, nếu không có thể vẫn hiện giao diện cũ.

Upload ở `${PTS_UPLOAD_DIR}` là bind mount **có thể ghi** cho Admin, nằm ngoài
DocumentRoot PHP. `app_storage` chứa session/cache/log và `db_data` chứa MariaDB;
không xóa chúng khi đổi image. Ảnh site có trong release và mount chỉ đọc cho
Laravel sinh thumbnail. Kiểm quyền ghi của UID `www-data` trong upload trước
khi mở Admin. File `.env` được loại khỏi Docker build context.

## Chuẩn bị staging / candidate cô lập

1. Chạy `df -h`, `du -x` theo thư mục release/upload/backup và `docker system df -v`.
   Xác nhận đủ chỗ cho dump DB, bản sao upload, image mới và rollback image.
2. Tạo `runtime/stack.env` từ `stack.env.example` và `runtime/backend.env` từ
   `backend.env.example`, đều mode `0600`. Chỉ backend nhận app secrets;
   Nuxt không nhận DB/root password hay APP_KEY. Giữ
   `APP_LOCALE=vi` và `APP_TIMEZONE=Asia/Ho_Chi_Minh` **trước khi import**.
   Thiếu timezone làm ngày sửa bài gần nửa đêm lệch một ngày trong snapshot.
   Dùng APP_KEY,
   mật khẩu DB và secret riêng của staging. Điền `APP_URL` đúng origin truy cập;
   Giữ VNPay ở sandbox và
   `VNPAY_ACTIVE=0` cho đến khi callback test đạt. Giữ `RECAPTCHA_ACTIVE=false`
   chỉ trên staging; production phải có key và gate kiểm hoạt động. Mail dùng
   `log`/hộp thử, không gửi khách thật. Vận chuyển chỉ còn Nhất Tín: giữ `NTL_MODE=mock`
   (trên `APP_ENV=production` checkout dùng bảng phí khu vực, Admin không tạo vận đơn MOCK),
   lên sandbox khi có tài khoản và đã đối chiếu mã tỉnh/phường.
3. Chép upload và một dump database **vào thư mục staging riêng**, đối chiếu
   checksum. Dump MariaDB nên dùng `--single-transaction --quick`, không chứa
   `CREATE DATABASE`/`USE` để nạp vào DB candidate. Chỉ dùng dữ liệu được phép
   trên staging; không đưa dump/ảnh chứa PII vào Git hoặc báo cáo.
4. Chốt commit sạch, đặt `PTS_SOURCE_REVISION` bằng **SHA đầy đủ** của commit và
   tag hai image theo 8 ký tự đầu (`<sha8>-candidate`). Từ thư mục này chạy
   `./build-candidate.sh runtime/stack.env`. Script gắn revision label và ghi
   image ID vào `runtime/release-manifest.json`. Để chạy đúng bản đã thử trên
   VPS, chuyển **chính hai image** bằng registry digest hoặc `docker save` /
   `docker load` cùng manifest; đối chiếu SHA-256 file tar và image ID. Không
   build lại cùng tag trên VPS rồi giả định bytes giống nhau. Đo chỗ trống
   trước khi tạo tar. Sau đó `docker compose --env-file runtime/stack.env up -d db`.
5. Nạp dump vào DB candidate qua `docker compose --env-file runtime/stack.env exec -T db`, rồi
   `docker compose --env-file runtime/stack.env run --rm --no-deps backend php artisan migrate --force`.
   So counts, quan hệ, orphan, tiền, content inheritance, user/SEO/media.
   (Lệnh nhập từ PHP đã bỏ khỏi source ngày 10/11/2026; commit cuối còn lệnh là `b64dbfda`.)
6. `docker compose --env-file runtime/stack.env up -d backend nuxt proxy`.
   Chạy `./verify-candidate.sh runtime/stack.env runtime/release-manifest.json`:
   gate so image ID của **container đang chạy** với manifest, DB chỉ nằm trong
   stack tách biệt, env contract (APP_KEY/URL/timezone/session/mail/VNPay),
   quyền ghi upload/storage của `www-data`, migration không pending, snapshot
   API khớp, route chính 200 và candidate noindex. Nếu fail thì giữ route cũ;
   chẩn đoán DB/image/config
   trước khi thử lại. Kiểm thêm `/upload/*`, `/thumbs/*` và response 404. Chạy
   `site-audit`, `shop-flow`, `admin-screens`, bảo mật và benchmark trên origin
   staging. Script Admin chỉ mở màn; CRUD/RBAC/save phải có kiểm riêng.

Trước khi đưa staging ra tên miền, cấu hình Caddy đang phục vụ VPS để proxy
hostname staging tới `127.0.0.1:18085`; giữ lớp noindex trong Caddy ứng viên.
Không thay route của training/ZCRM. Kiểm hostname và TLS qua proxy thật.

## Backup, cutover và rollback

- Trước cutover: giữ dump DB, bản sao upload, checksum, image IDs,
  Caddyfile đang chạy và release/commit cũ. Thử restore dump vào DB clone mới,
  không chỉ kiểm file tồn tại. Phân biệt bản sao này với snapshot VPS CloudFly.
- Mỗi release phải có **cùng image ID** ở candidate đã kiểm và VPS staging.
  Ghi manifest, checksum tar/digest registry, migration batch, số dòng quan
  trọng, kết quả snapshot và route smoke. Migration luôn chạy trên DB clone
  trước; khi cutover được duyệt, tạo backup mới rồi mới áp migration lên DB đích.
  Nếu migration đổi schema không tương thích image cũ, rollback cần DB snapshot
  hoặc forward fix đã diễn tập, không chỉ đổi tag image.
- `Caddyfile.production-site` chỉ là **site block ứng viên** để merge vào Caddy
  hiện có sau duyệt. Kiểm network của Caddy cũ rồi mới nối tới container mới;
  không thay toàn bộ Caddyfile. Chạy `caddy validate` trên cấu hình đã merge,
  lưu bản trước, thử route bằng `--resolve`, rồi mới reload.
- Rollback thường là đổi lại image và `stack.env` đã lưu. Nếu migration không tương thích image cũ, cần
  forward fix hoặc kế hoạch restore riêng. Không tự restore DB production vì sẽ mất dữ liệu ghi sau snapshot.
- Sau cutover cần giám sát 5xx, log, form, checkout, callback, SEO/404, media
  và image ID đang chạy; giữ current + previous image/release và 1–2 backup đầy đủ.

## Gate chưa đóng (ghi từ trước cutover, vẫn chưa có bằng chứng hoàn tất)

Chưa có staging runtime trên VPS, benchmark Apache/FPM/FrankenPHP, diễn tập restore và
rollback qua Caddy thật. Phải có chủ project duyệt rõ trước mọi thao tác production.

## Cutover thật 2026-11-10

Production đã chạy `pts-laravel13` (`f5aac548-candidate`) từ 11:12 ngày
2026-11-10. Chi tiết và bằng chứng: `docs/06-operations/deployment-log.md`.
Hai cái bẫy đã gặp, lần sau tránh:

- **Caddyfile bind mount theo inode.** `/srv/phucthinhsolar/Caddyfile` được gắn
  vào `phucthinhsolar-proxy-1` dạng bind một file. Nếu thay file bằng cách tạo
  file mới (đổi inode), container vẫn đọc file cũ, `docker cp` báo *device or
  resource busy* và ghi thẳng vào container báo *read-only file system*; chỉ
  `caddy reload` thì nạp lại đúng cấu hình cũ. Cách đúng: ghi đè **tại chỗ**
  (`cat mới > /srv/phucthinhsolar/Caddyfile`) rồi `caddy reload`, hoặc
  `docker restart phucthinhsolar-proxy-1` để Docker gắn lại file hiện tại. So
  inode hai phía (`stat -c %i`) trước khi kết luận cấu hình đã vào.
- **Mạng `data` là `internal: true`.** Container chỉ nằm trên mạng này không có
  đường ra Internet, nên `worker` không gửi được mail (DNS hỏng với máy chủ
  SMTP). `worker` nay nằm trên `data` + `egress`. Dịch vụ mới nào cần gọi ra
  ngoài phải có một mạng không internal. `scheduler` hiện chỉ ở mạng `data`:
  nó đọc ghi DB và file, gửi mail qua hàng đợi cho `worker`. Riêng
  `pts:shipments-track` gọi API Nhất Tín, nên trước khi bật Nhất Tín ở chế độ
  gọi thật phải cho `scheduler` đường ra ngoài.
- **`scheduler` phải mount giống `worker` (upload, assets, storage).** Thiếu
  `/srv/upload` thì `pts:media` thoát mã 1 và `pts:data-quality`, báo cáo tuần
  đếm mọi sản phẩm là thiếu ảnh. `verify-candidate.sh` kiểm điều kiện này. File
  `docker-compose.yml` trên VPS phải được cập nhật cùng release rồi tạo lại
  `scheduler`; chỉ đổi image là chưa đủ.

Rollback: stack PHP cũ **đã gỡ** ngày 2026-11-10 theo yêu cầu chủ website, sau
khi tải bản lưu đầy đủ về máy chủ sở hữu. Quay lại bản PHP nay phải dựng lại từ
tag `legacy-php-before-laravel13`, ảnh `phucthinhsolar-web:2d151211971a` /
`phucthinhsolar-nuxt:2d151211971a` (vẫn còn trên VPS),
`docker-compose.yml.pre-laravel-20261110`, `Caddyfile.pre-laravel-20261110T034425Z`
và dump DB trong bản lưu — tính bằng giờ, không phải bằng phút.

## Trang bảo trì

`maintenance.html` là trang khách thấy khi website tạm dừng. Nó tự chứa hoàn toàn (logo nhúng
thẳng dạng webp base64, không gọi phông chữ hay script bên ngoài) vì lúc bật thì Laravel và Nuxt
có thể đang tắt.

```bash
/srv/pts-laravel13/app/deploy/laravel13/scripts/maintenance.sh on      # bật
/srv/pts-laravel13/app/deploy/laravel13/scripts/maintenance.sh status  # xem đang ở chế độ nào
/srv/pts-laravel13/app/deploy/laravel13/scripts/maintenance.sh off     # mở lại
```

Khi bật: trang công khai trả **503 + Retry-After** (Google hiểu là tạm thời, giữ nguyên thứ hạng;
trả 200 hay 404 mới là cái làm mất hạng), kèm `noindex` và `no-store`. `/admin`, `/api/v1/*`,
`/upload`, `/thumbs` vẫn chạy nên vẫn vào Admin làm việc và kiểm tra được trong lúc bảo trì.

Script tự kiểm tra cấu hình bằng `caddy validate` trước khi nạp, và ghi đè **tại chỗ** lên
`/srv/phucthinhsolar/Caddyfile` (xem bẫy inode ở phần Cutover).

Đã diễn tập bật/tắt trên container Caddy riêng ngày 2026-11-10: 200 → 503 → 200, Admin và API giữ 200.

## Backup của stack production

`scripts/backup.sh` (cài ở `/srv/pts-laravel13/scripts/backup.sh`) và hai unit
trong `systemd/`:

| Việc | Lịch | Nội dung |
|---|---|---|
| `pts-laravel13-db-backup.timer` | 00:15, 06:15, 12:15, 18:15 | dump `pts_app` (~1,8 MB) |
| `pts-laravel13-backup.timer` | 02:40 hằng ngày | dump + `upload` + `storage/app` (~1,1 GB) |

Giữ 2 bản full mới nhất (`BACKUP_KEEP_FULL`) và bản DB-only 7 ngày (`BACKUP_RETENTION_DAYS`),
theo `scripts/backup-retention.sh` cài cạnh `backup.sh`. Mỗi bản có `SHA256SUMS` tự kiểm ngay sau
khi tạo và `MANIFEST.txt` ghi `source_revision`. Script **không** chép
`runtime/*.env` vì file đó chứa mật khẩu.

Chạy tay: `systemctl start pts-laravel13-backup.service` hoặc
`/srv/pts-laravel13/scripts/backup.sh --db-only`.

**Chưa có bản sao ứng dụng ngoài VPS.** Script in cảnh báo mỗi lần chạy và không gọi uploader nào;
bản sao ngoài máy chủ cần được triển khai riêng. Snapshot của nhà cung cấp VPS là lớp bảo vệ khác.

## Incremental release 2026-11-10 — d2c529e0

> Lịch sử: “current images” trong mục này là tại 10/11.

- Exact backend/Nuxt images were built locally, verified on the isolated
  production-data candidate, and loaded from the checksummed archive recorded in
  the deployment log. Production `stack.env` was saved first at
  `/srv/pts-laravel13/releases/rollback-d2c529e0/stack.env.before`.
- Full backup before migration:
  `/srv/pts-laravel13/backups/20261110T085016Z-full` (all checksums passed).
- Migrations `2026_11_10_001700`, `001800` and `001900` completed. Product count
  remained 399; orphan count 0; 68 garden lights moved to four child groups. Old
  category paths return 301, new paths and representative PDP URLs return 200.
- Current images are `pts-laravel13-backend:d2c529e0-candidate` and
  `pts-laravel13-nuxt:d2c529e0-candidate`. Rollback images remain
  `f5aac548-candidate`; restore the saved environment file and recreate only
  backend, Nuxt, worker and scheduler. Keep the migrated DB unless a reviewed
  data recovery plan says otherwise.
- No dedicated staging VPS, off-host backup, or full Caddy rollback rehearsal
  was completed in this release. The candidate used a separate DB restored from
  the current production backup. The desktop Products table audit reported a
  24 px internal overflow; row actions remained visible and no server/JS errors
  were found.

## Editorial content release — 180 bài / 60 ngày (2026-11-12)

> Lịch sử đợt nhập 12/11; không chạy lại nếu chưa đối chiếu dữ liệu hiện tại.

Release source gồm 180 vị trí bài viết (13/11/2026 – 11/01/2027), 21 bản thảo ẩn,
177 bìa kế hoạch có logo chính thức cùng các ảnh/infographic của đợt trước.
Phải chạy bước nhập dữ liệu sau khi deploy backend/Nuxt; build image **không tự nhập** CSV/Markdown vào database.

Trên máy triển khai sau khi xác nhận bản backup DB + upload hợp lệ:

```bash
bash deploy/laravel13/scripts/release-editorial-content.sh --preview
PTS_EDITORIAL_BACKUP_VERIFIED=1 bash deploy/laravel13/scripts/release-editorial-content.sh --apply
```

Màn Admin local: `/admin/editorial-plan-items` (kế hoạch) và `/admin/lich-bien-tap` (lịch tháng).
Cả 21 bài vẫn `is_visible=false`, ngày giờ chỉ là dự kiến và không tự công khai.
Thông tin và checklist: `docs/07-features/editorial-plan-180-2026-11-12.md`.

### Nội dung 21 bài và sản phẩm liên quan

Các bài PTS-KT-016..021 đã có thân bài nhưng thiếu ảnh cuối cùng được cấp quyền, chưa được xuất bản. Sau khi nhập dữ liệu lịch bằng release-editorial-content.sh và xác nhận danh mục sản phẩm thực tế, xem trước kết quả gợi ý bằng lệnh (không ghi DB):

    docker exec pts-laravel13-backend php artisan pts:editorial-product-links

Bước --apply cho sản phẩm chỉ được chạy riêng sau khi duyệt báo cáo, DB backup và bảo đảm quyền. Production còn yêu cầu --production-approved. Không để một bước deploy image tự bật hiển thị hay ghi đè lựa chọn sản phẩm thủ công.

## Lịch sử: trạng thái ghi trong README ngày 12/11 và trước đó

> Các mốc dưới đây không phải trạng thái hiện tại.

> **Cập nhật 2026-11-26:** release mới nhất ghi nhận là 63b9ff7e; xem [CURRENT](../../docs/CURRENT.md) và [deployment log](../../docs/06-operations/deployment-log.md). Snapshot 12/11 bên dưới là lịch sử.


### Trạng thái hiện tại — 2026-11-12

Production đang chạy release `f62158bb` (Laravel 13 + Nuxt 4; trước đó `83a74afa`) trên stack
`pts-laravel13`. Source release đã push `master`; backend, Nuxt, worker và
scheduler dùng image mới có SHA bất biến. Chi tiết checksum, kiểm thử, sáu
migration và rollback nằm ở
[`docs/06-operations/deployment-log.md`](../../docs/06-operations/deployment-log.md).

Đã nhập 180 mục kế hoạch bài viết (13/11/2026–11/01/2027) và 21 bản thảo liên
kết, tất cả bài mới để ẩn, không tự đăng. 180 ảnh bìa của kế hoạch đều tồn tại
trong `upload/news` sau import. Bản trước `d2c529e0` được giữ làm rollback,
cùng bản full backup mới trước khi thay image và nhập nội dung.

Các mốc candidate bên dưới là lịch sử. Compose candidate dành cho DB cô lập;
production phải dùng thêm `docker-compose.production.yml` trên VPS và image đã
kiểm; không chép compose candidate đè lên stack VPS. Với release kế tiếp:
backup mới, xác minh SHA-256 archive/image, chạy migration trên clone dữ liệu,
kiểm API/Playwright và giữ image cũ cùng bản env để rollback. Chỉ thay service
thuộc `pts-laravel13`, không đụng Caddy biên, MariaDB volume, ZCRM hoặc training.

Trạng thái tại 2026-11-09: **chưa triển khai production**. Compose ở đây tạo project
`pts_laravel13_candidate` riêng, chỉ mở Caddy ở `127.0.0.1:18085`. DB và upload
riêng; không thay Caddy, container, volume của website đang chạy, training hoặc ZCRM.
Không chạy `down -v`.

Mốc kiểm 2026-11-08: build lại candidate local từ `e0663f29` với tag riêng;
DB candidate nhận migration `000500` và `000600`. Qua Caddy, `/health`,
`/admin/login`, `/api/v1/site`, `/`, `/san-pham/`, `/gio-hang/`,
`/thanh-toan/`, robots và sitemap đều trả 200; `shop-flow.cjs` đạt (không gửi
đơn). Nuxt và Laravel healthy. Đây là rehearsal local; staging VPS, restore và
rollback qua Caddy production vẫn chưa diễn tập.

Mốc mới `8b116c59`: hai image candidate gắn tag SHA, backend/Nuxt healthy;
qua Caddy `health`, Admin login và home trả 200. `shop-flow` đạt không gửi đơn,
`site-audit` 0 lỗi trên 19 route × 4 viewport, `admin-screens` 46/46 màn
desktop/mobile không có lỗi. Báo cáo và ảnh nằm ở `/tmp/pts-*8b116c59*`
trên máy rehearsal; tài khoản Admin thử đã xóa. Laravel 129 test/908 assertions,
PHPStan 0, Pint 250 file, Nuxt 476 test, typecheck/build và `pts:snapshot`
đều qua. Đây vẫn là candidate **local**; chưa thay thế staging VPS hoặc thử
restore/rollback với Caddy thật.
Route `/robots.txt` của proxy candidate đã được sửa và kiểm trả đúng hai dòng
`User-agent: *` / `Disallow: /`, cùng header `X-Robots-Tag: noindex`.

Mốc `0740fe09`: backend candidate được build lại và healthy; Nuxt vẫn dùng
image `8b116c59` vì không đổi frontend. Kiểm qua trình duyệt trên Caddy:
`/admin/products` 200 và hiện cột **Cần bổ sung**, `/admin/tich-hop` 200;
tài khoản kiểm thử đã xóa. Test backend 131 pass/924 assertions, PHPStan 0,
Pint 252 file và snapshot API không lệch. Bốn hãng vận chuyển vẫn chỉ có
credential contract/readiness; cần adapter cùng mapping trước khi tính phí thật.

Mốc `b79645ba`: build lại cả backend và Nuxt candidate, hai container healthy.
Trên trình duyệt qua Caddy, mã UTM được giữ sau khi chuyển từ trang đầu sang
trang sản phẩm; popup tư vấn gửi đúng `source_url` của sản phẩm cùng mã chiến
dịch. Request biểu mẫu được chặn và trả kết quả giả tại browser, không ghi lead
hoặc gửi mail. Test backend 132 pass/936 assertions, Nuxt 478 test,
typecheck/build, PHPStan 0, Pint 253 file, API snapshot không lệch.
Bài thử có thể chạy lại bằng `tools/visual-tests/audit/lead-attribution.cjs`;
báo cáo lần này ở `/tmp/pts-lead-attribution-b79645ba.json`.

Mốc `5cc09fc7`: backend image `5cc09fc7-candidate`, Nuxt image
`967315c0-candidate` đều healthy. Qua Caddy candidate, `/`, `/health`,
`/admin/login`, `/api/v1/site` và `/admin/favicon.png` trả 200; đường dẫn ảnh
site trùng cũ trả 301 tới bản đang dùng. DB candidate đã dọn 24 banner và
19 page item retired có JSON backup; snapshot 1.754/1.754 không đổi.
21 ảnh chỉ còn liên quan đến banner retired đã được lưu tar kèm SHA-256 trước
khi xóa khỏi **upload candidate**; ảnh banner đang hiển thị không thiếu.
Xem `docs/16-laravel-migration/retired-content-cleanup-2026-11-08.md` để khôi
phục. Giữ hai image `b79645ba-candidate` làm rollback point. Khoảng 1.105
file upload khác chưa có DB/source tham chiếu vẫn được giữ để tránh làm hỏng URL
media cũ. Laravel 146 test/1.042 assertions, PHPStan 0, Pint 263 file; Nuxt
478 test, typecheck/build đều qua trước khi chốt candidate.

Mốc `49dbf3dc`: backend candidate đã build lại và healthy. Route upload chặn
thư mục ẩn của file manager cũ; kiểm qua Caddy: ảnh editor 200, ảnh quarantine
404 (cả URL mã hóa dấu chấm), API snapshot không lệch. Lưu tar kèm SHA-256 rồi
dọn 210 thumbnail cache CKFinder khỏi upload candidate; các media khác vẫn giữ.
Backend 148 test/1.054 assertions, PHPStan 0, Pint 264 file. Backend image
`5cc09fc7-candidate` và Nuxt image `967315c0-candidate` còn để rollback;
production và upload dùng chung không đổi.

Mốc `728541ef` (gồm sửa P0 từ `152c868a`): build lại backend và Nuxt candidate,
cả hai healthy; Caddy
trả 200 cho trang chủ, `/cam-on/`, Admin, API và health. PHP image nhận
`upload_max_filesize=100M`, `post_max_size=384M`; API snapshot 1.754/1.754
không lệch. VNPay chỉ ghi conversion/gửi mail ở lần chuyển sang `paid`, trang
cảm ơn phân biệt pending/failed; review upload có kiểm MIME/container và dọn
file nếu DB rollback. Bằng chứng và giới hạn còn lại:
`docs/16-laravel-migration/commerce-media-correctness-2026-11-09.md`.
Backend 150 test/1.093 assertions, PHPStan 0, Pint 264 file; Nuxt 478 test,
typecheck/build pass. Image rollback gần nhất: backend `49dbf3dc-candidate`,
Nuxt `967315c0-candidate`. Chưa thử thanh toán VNPay sandbox hoặc SMTP thật;
outbox/database queue đã xong ở `bff35f79` (compose có service `worker` và `scheduler`). Production không đổi.

Mốc `e02a4a1b` (2026-11-09, thay `4ab50eaf`): build lại backend và Nuxt, sao lưu DB
ứng viên trước (`candidate-db-before-c3c4c372.sql.gz` trên máy rehearsal), chạy 17
migration mới (không `--fresh`), `pts:ward-codes` (34 tỉnh, 3.321 phường/xã) và
`pts:brand-logos`. Mốc API lưu lại cho layout, cờ chuyển khoản, logo đối tác, mô tả
dự án. `verify-candidate.sh` đạt; `site-audit` 0 lỗi trên 19 route × 4 khổ;
`shop-flow` đạt (không gửi đơn); `admin-screens` DEEP 87 màn không lỗi (tài khoản thử
đã xóa); `ux-seo-checklist` không tràn, og:image 1200×630, LocalBusiness. Với
`APP_ENV=production` + `NTL_MODE=mock`, phí checkout lấy bảng khu vực. Image rollback:
`4ab50eaf-candidate`. Backend 211 test, Nuxt 484 test, typecheck/build, PHPStan, Pint
đều qua. Vẫn chưa có staging VPS, sandbox VNPay/Nhất Tín/SMTP, restore/rollback qua Caddy thật.

Mốc `5f3e0ba8` (2026-11-10): thêm công cụ ước tính (tắt mặc định, trang 404) và thông số dự án
(migration `001500`). `verify-candidate.sh` đạt với cấu hình phát hành; `site-audit` 0 lỗi; Admin
88 màn (DEEP) + `bo-cuc-trang`, `cong-cu-uoc-tinh` không lỗi. Giả lập VNPay/Nhất Tín/Mailpit
(`docker-compose.sim.yml`) đạt: Nhất Tín 11/11 bước, VNPay thành công/báo 2 lần/thất bại/hủy, mail qua worker.
Với giả lập bật, gate báo `checkout` có thêm VNPay: đúng như cấu hình, không phải lỗi.

Mốc `f5aac548` (2026-11-10): so sánh sản phẩm, tìm kiếm từ đồng nghĩa, chuẩn hóa thông số, GTM từ Admin, sự kiện
GA4, feed Merchant Center `/google-shopping.xml` (Caddy chuyển thẳng sang Laravel), migration `001600` (đặt sẵn
`gtm_id = GTM-57TJSRVM` nếu chưa có). Trên DB candidate: `migrate`, rồi `pts:normalize-specs --apply` (344 sản phẩm,
bảng thông số hiển thị trên trang không đổi dòng nào, chạy lại = 0). `verify-candidate.sh` đạt toàn bộ, `site-audit`
0 lỗi. Thẻ GTM chỉ gắn khi host là phucthinhsolar.com, nên candidate/local không có thẻ.

**Khi lên production (theo thứ tự, sau backup DB):** `php artisan migrate --force` → `php artisan pts:normalize-specs`
(xem thử) → `php artisan pts:normalize-specs --apply` → `php artisan cache:clear`. Sau đó mở trang chủ xem nguồn có
`GTM-57TJSRVM`, mở `/google-shopping.xml` (chỉ có sản phẩm đã có ảnh Shopping ≥ 500 px, có mã, có giá; 404 khi đang ẩn giá).
