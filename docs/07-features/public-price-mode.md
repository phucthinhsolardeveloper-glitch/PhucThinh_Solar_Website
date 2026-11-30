# Chế độ giá công khai

Đối chiếu source `df4b2af9`. Giá trị công tắc trên production không kiểm trong đợt rà này.

## Hai tầng

1. Toàn site: Admin → Thông tin website → **Hiện giá sản phẩm trên website** (khóa cài đặt `public_product_prices`). Chỉ giá trị đúng `"1"` mới hiện giá; thiếu khóa nghĩa là báo giá ([SiteSettings](../../backend/app/Support/SiteSettings.php)).
2. Từng sản phẩm: `quote_only` ẩn giá riêng sản phẩm đó. Sản phẩm không có giá cũng thành báo giá.

Quy tắc chung: [PricingPolicy](../../backend/app/Domain/Catalog/PricingPolicy.php). Ẩn giá không xóa giá trong database.

## Khi báo giá

Không trả số tiền, không đặt mua; bộ lọc và sắp xếp theo giá bị bỏ qua ([CatalogAssembler](../../backend/app/Domain/Catalog/Listing/CatalogAssembler.php)); sản phẩm rời Google Shopping ([danh sách sản phẩm](admin-product-list.md)). Trước và sau khi đổi công tắc, kiểm danh mục → sản phẩm → giỏ → checkout, và feed.

Nuxt giữ bản đọc công khai tối đa 10 giây. Cách làm thời PHP: `git show df4b2af9:docs/07-features/public-price-mode.md`.
