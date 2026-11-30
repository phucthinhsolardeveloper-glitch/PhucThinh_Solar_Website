# Quy tắc giá sản phẩm — Laravel hiện hành

Đối chiếu source `df4b2af9`.

## Hiển thị

[PricingPolicy](../../backend/app/Domain/Catalog/PricingPolicy.php) là quy tắc chung cho thẻ, trang sản phẩm và giỏ hàng: hiện giá khi công tắc toàn site bật, sản phẩm không `quote_only`, và có `regular_price` hoặc `sale_price`; ngược lại là báo giá. Xem [chế độ giá công khai](../07-features/public-price-mode.md).

## Đường ghi

| Đường ghi | Kiểm tra trong source |
|---|---|
| Form sản phẩm Admin | không âm; `sale_price` ≤ `regular_price` ([ProductResource](../../backend/app/Filament/Resources/Products/ProductResource.php)) |
| Sửa ngay trên danh sách | không âm; chặn `sale_price` > `regular_price` khi giá gốc > 0 (cùng file) |
| Nhập Excel | lỗi dòng khi `regular_price` > 0 và `sale_price` > `regular_price` ([BulkPlanner](../../backend/app/Domain/Catalog/Bulk/BulkPlanner.php)) |
| Đổi giá hàng loạt | theo phần trăm, làm tròn, không âm; bỏ qua sản phẩm chưa có giá gốc ([ProductBulkUpdate](../../backend/app/Domain/Catalog/ProductBulkUpdate.php)) |

Phần trăm giảm được tính khi hiển thị, không nhập tay. Khi thêm đường ghi giá mới, giữ các kiểm tra trên và thêm test.

Quy tắc thời PHP (`libraries/admin_product_pricing.php`): `git show df4b2af9:docs/03-data/product-pricing-invariant.md`.
