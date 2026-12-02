# Rà soát cấu trúc Admin (IA) — 02/12/2026

Phạm vi: chỉ đọc source `master` local `70fe44c7` (hotfix trạng thái đăng bài, chưa push, giữ nguyên). Không chạy test/build/Docker, không đụng production hay dữ liệu, không sửa source nghiệp vụ.
Đường dẫn dưới đây tính từ `backend/app/Filament` trừ khi ghi khác.

## 0. Mức độ đã kiểm (đọc thẳng, không tự xưng đủ)

| Mức | Nội dung |
|---|---|
| Đọc kỹ từng dòng | `AdminPanelProvider`, `RequiresPermission`, `PublishGate`, `ManagesPostPublication`, `Support/PostResource`, `PostRevisionResource` + `EditPostRevision`, `EditorialCalendarPage` + blade, `EditorialBoard`, `EditorialPlanItemResource`, `WorkQueuePage` + `Domain/Admin/WorkQueue`, `PageLayoutsPage`, `PageSectionSources` (nửa đầu), `User::canPerform`, `AdminEditorScreenMatrixTest` |
| Đọc phần nhận diện (menu, quyền, tab, filter, action, bulk) bằng grep | Banner, PageItem, SeoPage, MediaFile, Album, Video, Product (+List, BulkActions), Order (+List), Lead, Review, Category (+Tree), ContentSection, ProductCampaign, Brand, Province, Ward, StoreLocation, AuditEvent, các widget, DataQuality, Integrations, SiteSettings |
| Đã đọc bổ sung (vòng 2, mục 10) | `EditOrder` + `OrderResource` phần vận chuyển, `ProductBulkPage` (header action), `MailTemplatesPage`, `SolarEstimatorPage`, `AttentionWidget` toàn bộ, `AdminBell`, `IntegrationsPage` + view, `HasInlineEditMode`/`InlineEdit`, quyền Lead/Review/Order |
| **Vẫn chưa đọc** | thân hàm `ProductBulkPage` (planner/apply/feed), `Fields.php`, form `CategoryResource`/`Login`, `CatalogHealth`/`DataQuality` domain, `PageLayouts` domain, `MailTemplateStudio`, `NtlClient`/`Shipments` ngoài các dòng trích |
| **Chưa kiểm runtime** | không mở Admin thật: chưa xác nhận địa chỉ route thật (máy không có `php`, không chạy được `route:list`), thứ tự menu thực tế, hiển thị badge, kéo-thả, từng role bấm thật |

Kết luận phạm vi: đây là audit **có bằng chứng source cho nhóm Nội dung và khung điều hướng**, **sơ bộ** cho các nhóm còn lại. Chưa đủ để gọi là audit hoàn thành toàn CMS.

## 1. Kiểm kê điều hướng (từ `navigationGroup/Sort`)

38 màn đăng ký (28 resource + 10 page; khớp ma trận test `AdminEditorScreenMatrixTest`). Quyền: area `catalog|content|media|orders|leads|reviews|settings`; thao tác `catalog_bulk|content_publish|reviews_moderate|orders_payment|settings_mail_test`; owner qua mọi cổng (`User.php:78-89`).

| Nhóm (mở/gấp) | Mục (sort) | Quyền | Ghi chú nhận diện |
|---|---|---|---|
| Gốc | Bảng điều khiển; Việc cần làm `viec-can-lam` (−1, badge) | mọi tài khoản | nội dung lọc theo quyền (`WorkQueue.php:38-121`) |
| Bán hàng | Đơn hàng (1, badge) | `orders` | 6 tab, 6 bộ lọc, bulk 5 loại, in/Excel (`OrderResource.php:238-306`, `ListOrders.php:24`) |
| Khách hàng | Liên hệ & tư vấn (1, badge); Đánh giá sản phẩm (2, badge) | `leads`; `reviews` (+moderate) | |
| Sản phẩm | Sản phẩm 1; Danh mục 2; Thương hiệu 3; *Nhập/xuất Excel 4 (ẩn)*; Khung khuyến mãi 5; Khối mô tả 6 | `catalog` (+`catalog_bulk`) | Excel ẩn khỏi sidebar (`ProductBulkPage.php:40`), mở từ header danh sách sản phẩm (`ListProducts.php:31`) |
| Nội dung | Bài viết 1; Giải pháp 2; **Lịch bài viết 2**; **Bản nháp & lịch sử 2 (chỉ khi có nháp)**; *Kế hoạch bài đăng 2 (ẩn)*; Dự án 3; Nhóm bài 4; Chính sách & hỗ trợ 5; Nội dung các trang 6; Bố cục trang (không sort) | `content` (+`content_publish`) | 4 mục cùng sort 2 |
| Hình ảnh & video (gấp) | Ảnh theo vị trí 1; Thư viện ảnh 2; Video 3; Kho media 9 | `media` | |
| Cài đặt bán hàng (gấp) | Phí giao hàng 2; Tỉnh/thành 3; Hình thức thanh toán 3; Công cụ ước tính (không sort) | `orders` ×3, **`settings`** ×1 | trộn hai quyền |
| Hệ thống (gấp) | Thông tin website 1; Chất lượng dữ liệu 1; Cửa hàng & chi nhánh 2; Mẫu email 2; SEO các trang chính 3; Tích hợp 3; Chuyển hướng 6; Tài khoản 9; Nhật ký 10 | `settings`; DataQuality = `catalog`/`content`; Tài khoản + Nhật ký = owner | 3 cặp trùng sort |

Địa chỉ đã khai tường minh: `viec-can-lam`, `lich-bien-tap`, `bo-cuc-trang`, `ban-nhap`, `nhap-xuat-san-pham`, `chat-luong-du-lieu`, `thong-tin-website`, `mau-email`, `tich-hop`, `cong-cu-uoc-tinh`, `categories/bang`. Các resource còn lại dùng slug mặc định của Filament (chưa đối chiếu runtime). Route ngoài panel: `admin/orders/{order}/in`, `in-nhieu`, `phieu.pdf`, `phieu-don-hang-mau.pdf` (`routes/web.php:10-13`).

## 2. Phát hiện (đã đối chiếu source)

### 2.1 Lịch bài viết và đề tài

1. **Ô ngày trống không làm gì.** Ô ngày chỉ có `dragover/drop` (`editorial-calendar.blade.php:31-34`); chỉ ô có mục mới bấm được (`:37`). `EditorialPlanItemResource::canCreate()` = false (`:49-52`, đề tài chỉ nhập bằng lệnh). Lối tạo duy nhất: nút “Tạo bài và viết” trên một đề tài có sẵn (`:100`).
2. **Bài không có `published_at` không bao giờ hiện lên lịch.** `EditorialBoard::items` lọc `whereBetween('published_at')` (`:54`); chỉ bài gắn plan mới có đường cứu (`:65`). Bài tạo từ form `ArticleResource` có mặc định `published_at = now()` (`PostResource.php:134`) nên hiện ở ngày tạo như “Đang ẩn”, không phải ngày có kế hoạch.
3. **Một cột `posts.published_at` gánh hai nghĩa: ngày dự kiến và giờ đăng.**
   - `createDraft` ghi `published_at = scheduled_for` (`EditorialBoard.php:163`); `syncPlan` ghi ngược `scheduled_for = post.published_at` (`:281`); `EditEditorialPlanItem::afterSave` đẩy ngày kế hoạch xuống bài đang ẩn (`:158-162`); `PostVisibility::isScheduled` coi mọi bài bật + ngày tương lai là hẹn giờ.
   - Hệ quả: bật `is_visible` cho một bài ẩn đang mang ngày kế hoạch (công tắc trên bảng, `PostResource.php:250-262`; hoặc công tắc trong form) tự biến ngày dự kiến thành giờ đăng, không bước xác nhận. Form đã tự bật Hiển thị khi chọn ngày tương lai và có thông báo (`PostResource.php:134-141`) — hợp lý với người chọn ngày, nhưng không áp cho ngày do kế hoạch gán. **Rủi ro lý thuyết từ source, chưa tái hiện.**
4. Lịch gồm cả 4 loại bài (`items()` không lọc `kind`), nhưng hẹn giờ từ ô chi tiết (`schedule/publishNow`) chạy trên mọi `Post`; `nextFreeSlot` chỉ tránh trùng giờ của bài `article` (`:133`).
5. Bộ lọc “Chuyên mục” ở danh sách đề tài thiếu `tin-truyen-thong` (`EditorialPlanItemResource.php:126-129`) trong khi form có (`:68-72`).
6. Hẹn giờ đúng cổng: `EditorialBoard::publish` kiểm `content_publish` (403), giờ tương lai, `PublishChecks`, rồi ghi version (`:176-196`) — **tương đương `PublishGate`**, không cần cổng thứ hai.

### 2.2 Bản sửa và lịch sử

7. Mục “Bản nháp & lịch sử” chỉ đăng ký menu khi có ít nhất một nháp (`PostRevisionResource.php:70-73`). Hết nháp thì mất lối vào sidebar; lịch sử chỉ còn ở nút “Lịch sử” trong trang sửa bài, và nút này chỉ hiện khi bài đã có version (`ManagesPostPublication.php:82-85`). Không có link tới danh sách này ở `ListSolutions/ListProjects/ListPolicies` (chỉ `ListArticles` có link Lịch bài viết). Địa chỉ trực tiếp `/admin/ban-nhap` luôn truy cập được cho `content` (ma trận test).
8. Danh sách không có bộ lọc mặc định: trộn bản nháp và mọi bản đã xuất bản (lịch sử) trong cùng bảng (`:171-205`), trong khi badge menu chỉ đếm nháp (`:76-82`). Bộ lọc “Nội dung” nạp toàn bộ tiêu đề bài có version vào dropdown (`:193-194`).
9. **Bài chưa từng đăng không có lịch sử**: `beforeDirectSave/afterDirectSave` chỉ ghi version khi `is_visible` (`PostRevisions.php:186-197`). Bài ẩn sửa trực tiếp, không version — đúng thiết kế “nháp = bài chưa live”, nhưng người dùng không thấy ranh giới này ở UI. Hai dòng dữ liệu cần tách rõ: **bản sửa của nội dung đang live** (`post_revisions`, cần duyệt) và **bài mới chưa đăng** (chính `posts` ẩn, đi qua Lịch bài viết).
10. Bản sửa chờ duyệt đã có 3 lối: Việc cần làm (`WorkQueue.php:78-87`), badge menu, và mục “Bản sửa chưa đăng” cuối Lịch (chỉ 30 dòng, không hiện loại nội dung: `EditorialCalendarPage.php:250-259`). Cả 4 kind đều có trong query (`PostRevisionResource.php:96`) và bộ lọc Loại (`:191`).

### 2.3 Ảnh vị trí / nội dung trang / bố cục / SEO

11. Quan hệ thật (đã có sẵn trong `PageSectionSources`): Bố cục trang chỉ cho `home` và `about` (bật/tắt, thứ tự, kiểu); chữ nằm ở `page_items` (31 phần `SECTIONS`); ảnh/banner ở `banners` (15 vị trí `PLACEMENTS`); SEO ở `seo_meta.page` (10 trang `SeoPageResource::PAGES`); liên hệ lấy từ Thông tin website + Chi nhánh. `PageLayoutsPage` đã dẫn link sang nguồn và SEO (`:114-118`).
12. **Tên gây hiểu nhầm**: “Nội dung các trang” (PageItem) vs “Bố cục trang” — cặp tên khó phân biệt; “Kho media” là danh sách **chỉ đọc** (cột “Đang dùng”, không tạo/sửa/xóa: `MediaFileResource.php:43-60`) chứ không phải thư viện để chọn ảnh; “Chiến dịch” xuất hiện 3 nghĩa: ảnh `home-campaign`/`catalog-campaign` (Banner), “Khung khuyến mãi” (ProductCampaign, khung ảnh gắn sản phẩm), tài liệu cũ gọi “Chiến dịch khung” (`admin-guide.md`).
13. `PageItem` phần `contact.intro` có nhãn “trang chưa hiển thị” (`PageItemResource.php`, `PageSectionSources` mục Liên hệ): dữ liệu có thể nhập nhưng không ra website — **ứng viên “không dùng”, chưa đủ bằng chứng xóa** (cần xem component Nuxt + dữ liệu thật).
14. Sai tài liệu: `docs/07-features/admin-guide.md` liệt kê “Nhập / xuất Excel” như mục menu; source ẩn nó khỏi sidebar (`ProductBulkPage.php:40`).

### 2.4 Sản phẩm

15. **Khối mô tả không tạo được từ menu** (`ContentSectionResource.php:54`): là bảng tra/bật-tắt/lịch sử cho khối được soạn ở tab “Mô tả” của Sản phẩm/Thương hiệu/Danh mục. Không trùng nguồn dữ liệu với Chiến dịch; nó khác loại với “Khung khuyến mãi” (ProductCampaign: khung ảnh + phạm vi, `:60-130`).
16. Công tắc Hiện/Ẩn giá/Nổi bật và kéo thứ tự trên bảng sản phẩm bị khóa nếu thiếu `catalog_bulk` (`ProductResource.php:236,271-283`) — người có `catalog` thấy công tắc xám; chưa có chú thích lý do.
17. Danh mục có hai chế độ: cây (`index`) và bảng (`categories/bang`) — cùng dữ liệu, hai view, đã nối bằng nút “Dạng bảng” (`ManageCategoryTree.php:39`); giữ.

### 2.5 Bán hàng, thanh toán, vận chuyển, hệ thống

18. “Tỉnh/thành” chỉ quản lý **cho phép chọn khi đặt hàng + thứ tự**, **phí nằm ở Phường/Xã** (`WardResource.php` có `shipping_fee`, bulk “Đặt phí”); `ProvinceResource` hiển thị hai cột `code` (“Mã tỉnh” và “Mã”) trùng nhau, và Phường/Xã còn `tax_code` (`ProvinceResource.php:74-76`, `WardResource.php`) → tên cột gây rối.
19. **Hai nguồn “người gửi/kho”**: Chi nhánh có `is_warehouse` + người gửi + phường/xã; Thông tin website có mục “Kho gửi hàng (Nhất Tín)”. Code dùng kho chi nhánh trước, rơi về cài đặt chung (`Shipments.php:305-316`, `CheckoutFee.php:54`). Hai chỗ nhập cùng khái niệm, không có chú thích chéo.
20. Nhóm “Cài đặt bán hàng” trộn quyền: Công cụ ước tính cần `settings` trong khi ba mục còn lại cần `orders`. Và công cụ ước tính là cấu hình trang public `/uoc-tinh-dien-mat-troi`, không phải cài đặt bán hàng.
21. “Chất lượng dữ liệu” nằm nhóm Hệ thống nhưng quyền là `catalog`/`content`, owner-only không áp; người chỉ có `catalog` phải mở nhóm “Hệ thống” gấp chỉ để thấy một mục (đã có lối từ header Sản phẩm: `ListProducts.php:33`).
22. Bảng điều khiển và Việc cần làm chồng lấn: `AttentionWidget` (sort 1) lặp các mục đơn/liên hệ/đánh giá/bài/media hỏng/sản phẩm lỗi đã có ở `WorkQueue`; `KpiOverviewWidget` có thẻ “Việc đang chờ” dẫn sang trang kia (`:65`). Chưa đọc từng nhánh `AttentionWidget` để kết luận cắt hay giữ.
23. Sắp xếp menu không ổn định do sort trùng (xem §1): Nội dung ×4 mục sort 2; Cài đặt bán hàng sort 3 ×2; Hệ thống 1/2/3 ×2. Thứ tự thực tế phụ thuộc Filament tie-break, chưa xác minh runtime.
24. Điểm tốt đã xác nhận (không động): quyền kiểm lại ở service cho thao tác nhạy cảm; ma trận test mở từng màn theo từng area; đếm menu/dashboard/Việc cần làm dùng chung truy vấn (`WorkQueue::newOrders`, `scheduledThisWeek`).

## 3. Phân loại từng màn

K = giữ sidebar · T = chuyển vào tab/action theo ngữ cảnh · G = gom nhóm · R = đổi tên · L = cần sửa logic · X = không dùng (chỉ đề xuất, có bằng chứng).

| Màn | Hiện tại | Đề xuất | Before → After | Lối vào thay thế |
|---|---|---|---|---|
| Việc cần làm / Bảng điều khiển | 2 mục gốc, hai danh sách chồng một phần | K cả hai; L: gộp mục chỉ có ở `AttentionWidget` (email lỗi, CRM lỗi, ảnh hỏng) vào Việc cần làm, widget chỉ còn tóm tắt + link (mục 10.4) | hai danh sách lệch nhau → một nguồn | — |
| Đơn hàng | tab+lọc+bulk đủ; trang xử lý có nút “bước kế tiếp” | K; L nhỏ (mục 10.1) | giữ | — |
| Liên hệ & tư vấn, Đánh giá | K | K | giữ | — |
| Sản phẩm / Danh mục / Thương hiệu | K | K | giữ | — |
| Nhập/xuất Excel | ẩn; thực chất gồm xuất, nhập, ảnh ZIP, feed Google, báo cáo Merchant | K ẩn; R “Nhập / xuất & feed” (chủ chọn); sửa tài liệu | tên chỉ nói Excel → nói đúng 5 việc | nút header Sản phẩm; `/admin/nhap-xuat-san-pham` |
| Khối mô tả | menu chỉ tra cứu | R “Khối mô tả đã soạn” hoặc K giữ + mô tả | tên gợi ý tạo mới → nói rõ “soạn ở tab Mô tả” | tab Mô tả của Sản phẩm/Thương hiệu/Danh mục |
| Khung khuyến mãi | tên khác tài liệu | R thống nhất “Khung khuyến mãi”; sửa docs | 3 nghĩa “chiến dịch” → 1 | — |
| Bài viết / Giải pháp / Dự án / Chính sách | 4 mục | K cả 4 (theo loại công việc khác nhau) | giữ | — |
| Lịch bài viết | lịch chỉ xem/kéo | L: tạo từ ô ngày (mục 4) | ô trống chết → có hành động | menu |
| Kế hoạch bài đăng (ẩn) | list đề tài | K ẩn; L bộ lọc chuyên mục; mở được từ ô lịch | thiếu 1 nhóm lọc | nút “Danh sách đề tài” trên Lịch |
| Bản nháp & lịch sử | ẩn khi hết nháp | L: xem mục 5 | menu nhấp nháy → luôn có lối | Lịch + nút trong 4 list |
| Nhóm bài | K | K (đổi tên gợi ý “Nhóm nội dung”, chủ chọn) | — | — |
| Nội dung các trang | tên nhầm với Bố cục | R (chủ chọn) | | link từ Bố cục trang (đã có) |
| Bố cục trang | home/about | K | | — |
| Ảnh theo vị trí | 15 vị trí | K; R phụ đề “ảnh trên từng trang” | | link từ Bố cục (đã có) |
| Thư viện ảnh, Video | public còn route `thu-vien-anh`, `video` | K | | — |
| Kho media | chỉ đọc | R “Tệp đã tải lên” + chú thích “tải ảnh ở từng ô”; K | tên sai vai | — |
| Tỉnh/thành | cho phép + thứ tự | R “Tỉnh/thành cho phép đặt hàng”; bỏ cột `code` trùng | 2 cột mã → 1 | — |
| Phí giao hàng | theo phường/xã | K | | — |
| Hình thức thanh toán | K | K | | — |
| Công cụ ước tính | công tắc bật trang public + đơn giá; không thuộc bán hàng | G: chuyển sang “Hệ thống” hoặc “Nội dung” (**chủ chọn**); thêm link tới trang public | quyền `settings` lẫn nhóm `orders` → nhất quán | — |
| Thông tin website | có Kho gửi hàng trùng khái niệm | L: ghi chú “ưu tiên kho ở Cửa hàng & chi nhánh” | | — |
| Cửa hàng & chi nhánh, SEO, Chuyển hướng | K | K; chỉ sửa sort trùng | | — |
| Mẫu email | công tắc tự gửi + 3+ mẫu | K; L nhỏ: ghi Audit khi sửa nội dung mẫu (hiện chỉ công tắc được ghi) | | — |
| Tích hợp | chỉ đọc, không có hành động | K; R gợi ý “Trạng thái tích hợp”; ghi rõ nơi chỉnh từng mục | tên gợi ý chỉnh được → đúng vai trò | — |
| Chất lượng dữ liệu | quyền khác nhóm | K, thêm vào tab/header theo ngữ cảnh (đã có ở Sản phẩm) | | header Sản phẩm / Bài viết |
| Tài khoản, Nhật ký | owner | K | | — |
| PageItem `contact.intro` | “chưa hiển thị” | X ứng viên — **cần xác minh component và dữ liệu thật trước khi ẩn** | | — |

Không đề xuất giảm số mục: mọi mục trên có dữ liệu hoặc nghiệp vụ riêng.

## 4. Thiết kế tạo từ lịch (clear improvement, có thể làm)

Dùng Filament `Action` có `schema` + `mountAction` trên `EditorialCalendarPage`; không thêm framework/trang mới. Ô ngày trống và nút “+” ở ô có mục gọi `mountAction('addToDay', ['date' => …])`; chọn một trong ba:

| Hành động | Quyền | Việc làm | Ghi chú dữ liệu |
|---|---|---|---|
| Thêm đề tài | `content` | tạo `EditorialPlanItem` (`plan_key` = UUID 36 ký tự, `stream = 'manual'`, `scheduled_for` = ngày + giờ trống đầu tiên) | bảng yêu cầu `plan_key` unique 36, `stream` not null (migration `editorial_plan_items`); nới `canCreate` chỉ cho action này, không mở nút tạo ở resource |
| Viết bài mới từ ngày này | `content` | tạo đề tài + `createDraft` rồi chuyển sang trang sửa bài (đúng chuỗi sẵn có `write()`); bài **ẩn** | tuyệt đối không bật `is_visible` |
| Chọn bài sẵn để hẹn giờ | `content_publish` (người chỉ có `content` chỉ thấy “Gán ngày dự kiến”) | chọn bài ẩn (waiting/hidden), chọn giờ trong `SLOTS` hoặc tự do → gọi `EditorialBoard::publish($post, $at, $actor)` | cổng sẵn: 403 nếu thiếu quyền, giờ tương lai, `PublishChecks` chặn lỗi; **không** gọi `PublishGate` thêm vì đã trùng chức năng |

Quy tắc phân biệt ngày:
- **Ngày dự kiến**: `editorial_plan_items.scheduled_for` (và hiển thị “Dự kiến” cho bài ẩn).
- **Giờ đăng**: `posts.published_at` chỉ có nghĩa khi `is_visible = 1` (nhãn “Hẹn giờ đăng”).
- Mọi đường bật `is_visible` cho bài ẩn đang có ngày tương lai phải hỏi xác nhận “đăng lúc …” (công tắc bảng `PostResource.php:250`, form `:129`). Đây là **sửa nhỏ, rõ ràng**; không đổi schema.
- Tách hẳn hai cột (giữ `published_at = NULL` cho tới khi hẹn giờ) là **lựa chọn của chủ dự án** (Phương án B, §6), vì cần migration dữ liệu các bài ẩn đang mang ngày kế hoạch.

## 5. Bản sửa, lịch sử

Giữ đúng hai dòng riêng và bảo đảm đủ lối vào cho cả 4 kind:

1. Lịch sử theo từng nội dung: nút “Lịch sử” trên trang sửa của **cả 4 loại** (đã có), thêm nút “Bản nháp & lịch sử” trên header danh sách Giải pháp / Dự án / Chính sách / Bài viết (hiện chỉ Bài viết có link Lịch).
2. Hàng đợi duyệt tập trung = `PostRevisionResource` + `HasQuickTabs` (đã dùng ở Đơn hàng): tab **Chờ duyệt · Bị trả lại · Đang viết · Lịch sử**; mặc định tab “Chờ duyệt” khi có, bộ lọc Loại giữ đủ 4 kind. Không đổi `getEloquentQuery`.
3. Menu: luôn đăng ký (badge chỉ khi có nháp) **hoặc** giữ ẩn nhưng thêm link ở Lịch bài viết và 4 danh sách. Đề xuất cách đầu (đơn giản, không mất lối); chủ chọn nếu muốn sidebar gọn.
4. Việc cần làm: giữ hai section hiện có (`review`, `returned`); thêm nhãn Loại trong dòng; đã đúng quyền (`content_publish` mới thấy `review`).
5. Nạp bộ lọc “Nội dung” bằng tìm kiếm (`getSearchResultsUsing`) thay vì nạp toàn bộ tiêu đề.
6. Không đụng: bản chưa đăng không có version là chủ đích; ghi rõ trong subheading để người dùng không tìm lịch sử của bài ẩn.

## 6. Cần chủ dự án chọn

| # | Quyết định | Lựa chọn | Khuyến nghị |
|---|---|---|---|
| A | Ngày dự kiến vs giờ đăng | A: giữ chung cột + xác nhận khi bật; B: tách (`published_at` NULL tới khi hẹn) | A trước, B nếu còn xảy ra nhầm |
| B | Menu Bản nháp & lịch sử | luôn hiện / ẩn khi trống + link | luôn hiện |
| C | Công cụ ước tính thuộc nhóm nào | Hệ thống / Nội dung / giữ | Hệ thống |
| D | Đặt tên: Nội dung các trang, Kho media, Tỉnh/thành, Khối mô tả | đề xuất ở §3 | duyệt từng tên |
| E | `AttentionWidget` | không cắt: gộp phần độc nhất vào Việc cần làm rồi rút gọn widget | đã đọc nốt, xem 10.4 |
| G | Gom các công tắc bật/tắt tính năng website (4 nơi, 10.5) | giữ nguyên / thêm bảng tổng ở Thông tin website | thêm bảng chỉ đọc có link |
| F | Ẩn `contact.intro` | ẩn khỏi lựa chọn / giữ | chờ xác minh |

## 7. Việc rõ ràng (không cần chủ chọn)

Phasing: P1 và P2 không thay schema.

- [ ] **P1 – sửa tài liệu & cấu hình menu**: sửa `admin-guide.md` (Excel không ở sidebar; “Khung khuyến mãi”); đặt sort duy nhất cho toàn bộ nhóm Nội dung / Cài đặt bán hàng / Hệ thống; thêm `tin-truyen-thong` vào bộ lọc đề tài; bỏ cột mã trùng ở Tỉnh/thành.
- [ ] **P2 – lịch tạo từ ngày**: action `addToDay` (§4) + xác nhận khi bật bài mang ngày kế hoạch; hiển thị “Dự kiến/Hẹn giờ đăng” đúng nghĩa.
- [ ] **P2 – bản sửa**: tab nhanh + mặc định “Chờ duyệt”, nút header ở 4 danh sách, tìm kiếm bộ lọc Nội dung, nhãn Loại ở Việc cần làm.
- [ ] **P3 – nhãn và chú thích**: ghi chú Kho gửi hàng ↔ Chi nhánh; chú thích công tắc xám thiếu `catalog_bulk`; mô tả “Kho media chỉ đọc”.
- [ ] **P2 – Việc cần làm**: thêm section email lỗi, CRM lỗi, ảnh hỏng (đang chỉ ở `AttentionWidget`, có `url=''`); thêm link cho từng dòng.
- [ ] **P3 – còn lại**: đọc nốt các file ở dòng “Vẫn chưa đọc” (§0) rồi bổ sung §3 và §10.

## 8. Nghiệm thu (role × địa chỉ trực tiếp)

| Case | Role | Địa chỉ | Kết quả cần |
|---|---|---|---|
| Ô trống tạo đề tài | `content` | `/admin/lich-bien-tap` | bấm ô → thêm đề tài; có trong lịch; `post_id` NULL; không bài nào live |
| Chọn bài sẵn hẹn giờ | `content` không publish | cùng | chỉ thấy “Gán ngày dự kiến”; POST hẹn giờ trả 403 |
| Chọn bài sẵn hẹn giờ | `content`+`content_publish` | cùng | giờ quá khứ bị chặn; bài lỗi `PublishChecks` bị chặn; thành công thì `is_visible=1`, `published_at` đúng, 1 version mới |
| Ngày dự kiến ≠ giờ đăng | `content` | `/admin/lich-bien-tap/` + danh sách bài | đổi ngày dự kiến không làm bài lên website; bật công tắc bài có ngày kế hoạch yêu cầu xác nhận |
| Bản sửa live ≠ bài mới | `content_publish` | `/admin/ban-nhap` | chỉ nháp của bài đang live ở tab Chờ duyệt; bài mới chưa đăng ở Lịch |
| Đủ 4 kind | `content` | `/admin/ban-nhap?filters[kind][value]=policy` (và article/solution/project) | mỗi loại có dòng; lịch sử theo `post_id` đúng |
| Hết nháp vẫn vào được | `content` | sidebar + 4 danh sách | còn lối vào |
| Không mở rộng quyền | `catalog` / `orders` / không area | `/admin/lich-bien-tap`, `/admin/ban-nhap` | 403 như ma trận hiện có |
| Sort menu | owner | sidebar | thứ tự đúng theo sort mới, không phụ thuộc tie-break |

Test tự động nên thêm: mở rộng `EditorialBoardTest` (tạo đề tài thủ công, hẹn giờ qua action), `PostRevisionTest` (tab/mặc định), `AdminEditorScreenMatrixTest` (không đổi — chỉ thêm khi có màn mới).

## 9. Ghi chú đối chiếu

- `docs/CURRENT.md` ghi “quyền editor: đã kiểm URL trực tiếp mọi màn; còn action và bulk theo từng quyền”: báo cáo này **không** kiểm action/bulk; đó vẫn là việc mở.
- Không đụng ZCRM, Solar Roof 3D, Thy/Hyanswork, production; không ghi dữ liệu.

## 10. Bổ sung vòng 2 (đã đọc nốt)

### 10.1 Đơn hàng và vận chuyển
- Trang xử lý đơn có một chuỗi “bước kế tiếp” rõ: Xác nhận → Tạo vận đơn → Hành trình → Hủy (`EditOrder.php:64-107`); nhóm nút “Vận chuyển” (báo giá, tạo, cập nhật, đối chiếu vận đơn chưa rõ, hủy: `:146-214`). Quyền tiền: `orders_payment` kiểm cả ở nút (`:130-132, 215-218`) lẫn service `ManualPayment`.
- **Hai đường tạo vận đơn song song**: nút “Tạo vận đơn” (`shippingAction`, mẫu `OrderResource.php:333`) và mục “Tạo vận đơn Nhất Tín” trong nhóm Vận chuyển (`EditOrder.php:162`), có form khác nhau (bản đầu tự tính cân nặng, bản sau nhập tay đủ kích thước/dịch vụ). Dễ gây hỏi “nên dùng nút nào”; **cần chủ/nghiệp vụ xác nhận có giữ cả hai không**, chưa đề xuất bỏ.
- Hủy đơn **không** hủy vận đơn đang chạy (cảnh báo ở `:92-94, 104`); vận hành đã được báo bằng chữ, nhưng không có lối “hủy cả hai”. Ghi nhận, chưa đề xuất đổi.
- Lead, Order: `canCreate/canDelete` = false (xem `LeadResource.php:78-86`, `OrderResource.php:87-95`); Review: chỉ `reviews_moderate` mới sửa (`ReviewResource.php:57-66`). Người chỉ có `reviews` xem được danh sách và badge nhưng không có hành động — nên có dòng chú thích “Cần quyền duyệt”.

### 10.2 Nhập/xuất sản phẩm
`ProductBulkPage` (cổng `catalog_bulk`) gồm: Xuất (Excel/CSV theo phạm vi), mẫu trống, ZIP ảnh theo mã `MÃ-01`, tải nhiều ảnh, **Feed Google Shopping**, **Xem trước feed Merchant mới**, **Báo cáo dữ liệu Merchant**, Nhập tệp → xem trước → Áp dụng (xác nhận thêm khi có sản phẩm sẽ ẩn). Tên “Nhập / xuất Excel” không nói tới feed/Merchant; trong khi trang Tích hợp (chỉ đọc) không dẫn tới đây. Chưa đọc thân hàm planner/apply.

### 10.3 Công cụ ước tính, Mẫu email, Tích hợp
- Công cụ ước tính: bật/tắt trang public, đơn giá, bậc điện, có “Thử tính” trên số liệu chưa lưu, ghi Audit khi lưu (`SolarEstimatorPage.php:129-186`). Là cấu hình nội dung/tính năng, không phải bán hàng.
- Mẫu email: công tắc “tự gửi cho khách” (ghi Audit), nội dung từng mẫu (không ghi Audit), xem trước, gửi thử giới hạn 5/giờ và cần `settings_mail_test`.
- Tích hợp: chỉ liệt kê trạng thái VNPay, reCAPTCHA, Email, Nhất Tín (`IntegrationReadiness`), không có hành động; không dẫn tới nơi chỉnh.

### 10.4 Bảng điều khiển ↔ Việc cần làm (kết luận về `AttentionWidget`)
Không phải bản sao: `AttentionWidget` có mục **không có** ở Việc cần làm — email thông báo lỗi/đang gửi lại, liên hệ chưa chuyển CRM, ảnh hỏng (`:61-72`), và ba dòng này có `url = ''` (không bấm đi đâu được). Ngược lại Việc cần làm có mà widget không có: vận đơn sự cố, chờ đối soát thu hộ, đơn quá 24 giờ chưa vận đơn, liên hệ quá hạn, bản nháp chờ/bị trả. Hai danh sách chồng một phần và lệch nhau → đề xuất: đưa 3 mục độc nhất vào `WorkQueue` (có link thật), widget chỉ giữ top mục khẩn + nút “Xem tất cả”. Đây là sửa nhỏ, rõ ràng. (Dòng CRM chỉ đọc nhãn; không đụng ZCRM.)

### 10.5 Công tắc tính năng website nằm 4 nơi
Giá công khai, tra cứu đơn, đánh giá kèm mã đơn, tự chia liên hệ → Thông tin website › Bán hàng (`SiteSettingsPage.php:160-166`); trang ước tính → Công cụ ước tính; email tự gửi → Mẫu email; VNPay/reCAPTCHA/Nhất Tín → trạng thái ở Tích hợp (cấu hình ở server). Không gộp chỗ nhập; đề xuất (chủ chọn) một bảng chỉ đọc “Đang bật/tắt” có link tại Thông tin website hoặc Tích hợp.

### 10.6 Sửa trên bảng
Nút bút chì `?sua=1` (`HasInlineEditMode`) dùng ở 17 danh sách. Hai cổng khác nhau: bài viết đòi `content_publish` (`PostResource.php:230-232`), các bảng khác chỉ đòi `canViewAny` (`InlineEdit.php`). Nhất quán với dữ liệu công khai/không công khai; ghi nhận, không đề xuất đổi.

### 10.7 Nghiệm thu bổ sung
| Case | Role | Kết quả cần |
|---|---|---|
| Việc cần làm có email/CRM/ảnh hỏng, bấm đi được | owner | mỗi dòng có link, đúng quyền (`settings`/`media`) |
| Người `reviews` không `reviews_moderate` | `reviews` | xem, không sửa, có chú thích quyền |
| Chỉ có `orders` mở “Tạo vận đơn” từ hai đường | `orders` | cùng kết quả/cùng cổng `Shipments::blocker` |

## 11. Đã triển khai (02/12/2026, theo quyết định A của chủ dự án)

Không migration, không đổi schema. Ngày của đề tài/bài đang ẩn là ngày dự kiến; chỉ bài bật Hiển thị mới có giờ đăng.

| Hạng mục | Kết quả |
|---|---|
| Menu | 6 nhóm (`NavGroups`), thứ tự cố định, `navigationSort` duy nhất trong nhóm (có test). Giữ nguyên mọi route, action, quyền |
| Lịch | Bấm ô ngày / dấu + / nút "Thêm vào lịch": đề tài, viết bài mới (bài ẩn rồi mở soạn), hẹn giờ bài đã viết (cần `content_publish`, qua `PublishChecks`, từ chối quá khứ, trùng tiêu đề, trùng giờ). Kế hoạch không bao giờ tự đăng. Giữ hotfix `70fe44c7`. Lọc danh mục có đủ 3 loại |
| Bản sửa & lịch sử | Bỏ khỏi menu; nút "Bản sửa & lịch sử" ở 4 danh sách, Lịch, Việc cần làm. Tab: Chờ duyệt, Bị trả lại, Đang viết, Lịch sử; lọc Loại đủ 4 loại |
| Việc cần làm / chuông | Link đúng tab; thêm mục "Cảnh báo hệ thống"; AttentionWidget dùng URL thật |
| Sửa nhỏ | Cột mã tỉnh trùng bỏ; kho chính vs kho dự phòng ghi rõ; Đánh giá có chú thích chỉ đọc; Tích hợp có link tới nơi chỉnh; Công cụ ước tính có nút xem trang công khai; "Nhập / xuất & feed" thay "Excel" |
| Chưa làm (backlog) | Tách hẳn ngày dự kiến khỏi giờ đăng (phương án B, cần migration); hai đường tạo vận đơn; huỷ đơn chưa huỷ vận đơn; bật tích hợp (CRM, VietQR, Nhất Tín) — ngoài phạm vi |
| Test mới | `EditorialAddToDayTest` (7), `AdminMenuAndRevisionTabsTest` (4) |
