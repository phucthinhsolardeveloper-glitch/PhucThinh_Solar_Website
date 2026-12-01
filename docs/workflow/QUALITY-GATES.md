# Quality gates

Frontend CI hiện có; backend Pint/PHPStan static CI bổ sung. Full artisan test trên pts_app_test (MariaDB fixture), pts:snapshot, frontend build và commerce smoke tại release. Không test DB production.

Git policy kiểm tra PR title và commit mới trên trunk, không retroactive. CI fail hoặc chưa chạy phải báo blocker; không tự deploy.

CI scope: chỉ bỏ app gate nếu toàn bộ diff thuộc allowlist Markdown workflow/root. Unknown, workflow, lockfile và thay đổi code chạy gate tương ứng. Job tổng hợp luôn xuất hiện; chưa cấu hình required checks cho tới khi pilot xong.
