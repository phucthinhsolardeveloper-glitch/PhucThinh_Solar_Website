# Authentication và RBAC hiện hành

Đối chiếu source `df4b2af9`.

Admin Filament tại `/admin`, guard `admin`, đăng nhập bằng tên đăng nhập ([AdminPanelProvider](../../backend/app/Providers/Filament/AdminPanelProvider.php), [AdminUserProvider](../../backend/app/Auth/AdminUserProvider.php)). Tài khoản tắt không đăng nhập và không giữ được phiên. [PasswordVerifier](../../backend/app/Auth/PasswordVerifier.php) nhận bcrypt/argon và hash MD5 mang từ hệ cũ; hash cũ được nâng ở lần đăng nhập hợp lệ.

## Vai trò và quyền ([User](../../backend/app/Models/User.php))

`owner` có mọi quyền khu vực và thao tác. `editor` chỉ có quyền trong danh sách cấp.

| Quyền khu vực | Quyền thao tác (cần thêm) |
|---|---|
| `catalog` | `catalog_bulk` — nhập CSV, đổi hàng loạt |
| `content` | `content_publish` — xuất bản, khôi phục phiên bản |
| `media` | — |
| `orders` | `orders_payment` — xác nhận tiền thủ công |
| `leads` | — |
| `reviews` | `reviews_moderate` — duyệt, ẩn, sửa, trả lời |
| `settings` | `settings_mail_test` — gửi email thử |

`canPerform` đòi tài khoản đang hoạt động, quyền khu vực và quyền thao tác (owner được miễn cấp riêng). Resource dùng [RequiresPermission](../../backend/app/Filament/Concerns/RequiresPermission.php); thao tác nhạy cảm kiểm lại ở service (ví dụ ManualPayment). Route in đơn/phiếu PDF nằm ngoài panel và tự kiểm tài khoản + quyền. Đừng suy quyền từ tên menu.

Test: `AdminLoginTest`, `AdminScreensTest`, `AdminQuickHandlingTest`, `BankTransferTest`, `OrderSheetMailTest`, `PasswordVerifierTest`. Nghiệm thu quyền `editor` với người dùng thật chưa ghi nhận ([CURRENT](../CURRENT.md)).

Bản trước: `git show df4b2af9:docs/05-security/auth-rbac.md`.
