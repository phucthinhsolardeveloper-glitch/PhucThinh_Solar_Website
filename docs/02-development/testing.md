# Kiểm thử hiện hành

Đối chiếu source đợt 01/12/2026. Không còn PHP 8.1 hay `predeploy-local.sh`.

| Phạm vi | Lệnh/điểm vào |
|---|---|
| Backend behavior | php artisan test trong container local; [Feature/Unit](../../backend/tests) |
| Style / static | vendor/bin/pint --test; vendor/bin/phpstan analyse --memory-limit=1G (kiểm dependency đã cài trước) |
| API snapshots | php artisan pts:snapshot theo README; đọc command và target trước khi chạy |
| Frontend | npm test, npm run typecheck, npm run build trong frontend |
| Browser | [audit README](../../tools/visual-tests/audit/README.md): `site-audit.cjs`, `shop-flow.cjs`; smoke Playwright `npm test` trong `tools/visual-tests` (chỉ chạy với Nuxt local, đổi origin bằng `PTS_NUXT_BASE_URL`) |
| Release | [build-candidate.sh](../../deploy/laravel13/build-candidate.sh), [verify-candidate.sh](../../deploy/laravel13/verify-candidate.sh), release log |

Chạy test vào DB test/local cô lập, không dùng production data. Với test tạo đơn/email/provider, kiểm sandbox/fake, không gửi thật. Test theo feature: CatalogApiTest, BankTransferTest, AdminScreensTest, AdminQuickHandlingTest, LeadSubmissionTest, CrmLeadForwardingTest, CategoryTreeEditorTest. Frontend test scripts được xác minh từ package.json.

Nghiệm thu: thay đổi payload phải qua contract + browser; quyền phải có negative test; checkout phải có duplicate, tiền lệch, trạng thái và audit; migration có backup/rollback. Ghi test thực sự chạy, không lấy số PASS của bản cũ làm bằng chứng release mới. Đợt sửa docs này không chạy full test/build.

## DB test và điều kiện đầu vào

DB `pts_app_test` là bản chép DB dev, đã chạy `php artisan migrate` trên bản chép. Nội dung và cài đặt trong đó thay đổi theo việc sử dụng, nên test tự dựng mọi bản ghi, cài đặt quyết định kết quả của mình trong transaction (helper `arrangePaymentKinds`, `arrangeEmptyKnowledgeSection` trong `tests/Pest.php`). Gặp test đỏ vì trạng thái DB thì sửa phần dựng đầu vào, không bỏ test.

Chạy cô lập: mạng Docker `--internal` (không gọi được provider hay gửi mail thật), MariaDB riêng, mount upload chỉ đọc, `storage/` riêng. Máy WSL 7,7 GB RAM: PHPStan chạy một tiến trình (`parallel.maximumNumberOfProcesses: 1`), không chạy full suite cùng lúc với build hoặc container khác nặng.

## Bằng chứng gần nhất

| Gate | Kết quả | Mốc |
|---|---|---|
| Frontend `npm test`, typecheck, build, `redirect-ssr.mjs`, `shop-flow.cjs` | 592/592; đạt; đạt; 26 PASS; đạt | 30/11 trên `6710b7cc` |
| Backend `php artisan test`, Pint, PHPStan | 609 pass / 0 fail / 2 skip; Pint đạt; PHPStan 0 (có [baseline](../../backend/phpstan-baseline.neon) 6 mục) | 30/11 trên `6710b7cc`, bản chép DB dev trong mạng nội bộ |
| Đợt 01/12, trước phát hành `64d6d35a` (chiều): image candidate cô lập | `verify-candidate.sh`, `shop-flow.cjs`, `site-audit.cjs` đạt; `admin-screens.cjs` `DEEP=1` 98 màn, còn 1 tràn bảng Sản phẩm có từ trước | [deployment log](../06-operations/deployment-log.md) |
| `8d29aa52` (01/12, đang chạy) | full backend 616 đạt/2 bỏ qua, Pint, PHPStan 0; frontend 592/592, typecheck; `verify-candidate`, `shop-flow`, `admin-screens` 98 màn 0 lỗi, `site-audit` | [deployment log](../06-operations/deployment-log.md) |
| Đợt 01/12 (sáng) | Frontend 592/592, typecheck, build; backend trên bản chép DB 613 đạt/2 bỏ qua, Pint, PHPStan 0, snapshot API trước/sau giống hệt; **chưa** chạy trọn `admin-screens.cjs`, `shop-flow.cjs` | [rà soát](../10-audits/2026-12-01-upgrade-audit.md#6-kiểm-thử) |

Máy ít RAM: PHPStan chạy một tiến trình (`parallel.maximumNumberOfProcesses: 1` trong file cấu hình tạm).

Máy 7,7 GB: chỉ build image khi RAM trống từ khoảng 4 GB và swap còn trống; ngày 01/12 build lúc swap đầy làm máy treo.
Gate trình duyệt nên chạy trên image candidate (Apache) với stack Compose riêng (`COMPOSE_PROJECT_NAME` riêng, file override
giảm `mem_limit` và đặt mạng `edge` là `internal`). Không đặt cây `vendor` tạm trong `/tmp` (tmpfs, tính vào RAM).
Đổi image trên cùng volume storage phải `view:clear`, nếu không Admin có thể lỗi 500 hoặc lỗi JS.

## Khoảng trống đã biết

- [CI frontend](../../.github/workflows/nuxt-integration.yml) chạy test, typecheck, build rồi `npm audit`.
- [CI backend](../../.github/workflows/backend-gates.yml) chạy Pint, PHPStan, migrate database rỗng, `tests/Unit` và vài file Feature tự dựng dữ liệu, rồi `composer audit`. Không chạy full suite (cần bản chép DB). Test mới tự dựng dữ liệu thì thêm vào workflow.
- Cả hai chạy trên `master`, pull request và nhánh `ci/**` (dùng để kiểm trước khi đưa vào `master` khi máy không chạy được Docker).

Lịch sử: git show 5c35860f:docs/02-development/testing.md.
