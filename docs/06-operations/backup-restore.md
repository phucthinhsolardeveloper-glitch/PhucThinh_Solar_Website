# Backup / restore — Laravel hiện hành

Nguồn: [backup.sh](../../deploy/laravel13/scripts/backup.sh), [backup-retention.sh](../../deploy/laravel13/scripts/backup-retention.sh), [systemd](../../deploy/laravel13/systemd). Đối chiếu `df4b2af9`; trên VPS ngày 30/11 `scripts/backup.sh` trùng SHA-256 với source.

- Script cần root, stack `/srv/pts-laravel13`, compose project `pts-laravel13`, `runtime/stack.env` và `docker-compose.production.yml` (chỉ có trên VPS). Dùng `state/operation.lock`, không chạy đồng thời deploy/restore.
- `--full`: DB, `upload/`, `storage/app`. `--db-only`: chỉ DB. Mỗi bản có `MANIFEST.txt` và `SHA256SUMS` tự kiểm.
- Lịch: DB-only 00:15, 06:15, 12:15, 18:15; full 02:40 (Asia/Ho_Chi_Minh).
- Giữ: 2 bản full mới nhất (`BACKUP_KEEP_FULL`), DB-only 7 ngày (`BACKUP_RETENTION_DAYS`). Helper retention phải nằm cạnh script; thiếu thì script lùi về xoay theo ngày.
- `runtime/*.env` không nằm trong backup; giữ riêng. Không đưa nội dung vào chat/log.
- **Chưa có bản sao ngoài VPS. Chưa ghi nhận diễn tập restore đầy đủ.**
- Restore rehearsal: stack/DB/volume cô lập, đúng image/schema, kiểm checksum trước khi giải nén, kiểm migration, health, sản phẩm, media, đơn, quyền. Restore production cần quyết định và kế hoạch riêng; sẽ mất ghi phát sinh sau snapshot.

Backup gần nhất thấy ngày 30/11 (chỉ liệt kê, không kiểm checksum): `20261129T194000Z-full`, `20261130T070502Z-full`, các bản DB cùng ngày. Lịch sử: `git show 5c35860f:docs/06-operations/backup-restore.md`.
