# An toàn dữ liệu — Laravel hiện hành

Đối chiếu [deploy compose](../../deploy/laravel13/docker-compose.yml) và [backup.sh](../../deploy/laravel13/scripts/backup.sh) ở `df4b2af9`.

| Dữ liệu bền vững | Vị trí | Trong backup ứng dụng |
|---|---|---|
| MariaDB | volume `db_data` | `--db-only` và `--full` |
| Media upload | bind mount `upload/` | `--full` |
| Laravel storage | volume `app_storage` | `--full` (chỉ `storage/app`) |
| Cấu hình, secret | `runtime/*.env` | không; giữ riêng, mode 0600 |

- Backup chỉ nằm trên VPS; chưa có bản sao ứng dụng ngoài máy chủ (script cảnh báo mỗi lần chạy). Snapshot nhà cung cấp là lớp riêng.
- Chưa có bằng chứng diễn tập restore đầy đủ cho stack hiện hành.
- Trước thay đổi dữ liệu: backup mới, kiểm SHA-256, ghi phạm vi và cách hoàn tác. Thử migration trên bản sao DB; không restore thử trên production.
- Không `down -v`, không prune volume, không `migrate:fresh` trên dữ liệu cần giữ.
- Không đưa dump, PII, secret vào Git hoặc tài liệu.

Quy trình: [backup/restore](../06-operations/backup-restore.md). Ghi chú thời PHP/DirectAdmin: `git show df4b2af9:docs/03-data/data-safety.md`.
