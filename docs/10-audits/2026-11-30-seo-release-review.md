# Nghiệm thu độc lập SEO release — 30/11/2026

## Phạm vi và kết luận

Review độc lập diff `c2e997f0..77eb3a11` của bản tích hợp. Không chạy lại crawl 425 URL hoặc rà soát 325 sản phẩm; không deploy, push/merge, đổi dữ liệu production, Search Console hay Merchant Center. Solar Roof 3D không bị tác động.

Đã tìm thấy và sửa hai lỗi có thể tái hiện/khẳng định từ code: redirect tự lặp khi đích chỉ khác dấu `/` cuối; migration redirect có thể ghi đè dòng đã tồn tại và rollback có thể xóa dòng cũ. Commit sửa: `ecb9d0c0` (`fix seo redirects and migration rollback safety`).

**Kết luận phát hành: PASS có điều kiện.** Các gate frontend và review logic đạt. Gate backend Pest/Pint/PHPStan còn chờ kết quả kiểm tra riêng của chủ dự án; migration chưa được áp dụng vào database nào trong phiên review.

## Review theo hạng mục

| Hạng mục | Kết quả | Bằng chứng / xử lý |
|---|---|---|
| `moved-pages.ts`: request gốc, method, status | PASS | Method/path được ký HMAC ở request hook, ghi đè header do client gửi. Redirect nội bộ chỉ dùng khi URL trong error render khớp path đã ký; query/status do gọi trực tiếp `__nuxt_error` không được tin. Chỉ GET/404 được chuyển. |
| Endpoint lỗi trực tiếp, open redirect, query | PASS | SSR giữ 404 cho direct `__nuxt_error` và request POST giả header GET; query gốc được giữ khi chuyển. Đích ngoài domain bị validator từ chối. |
| Redirect loop | PASS sau sửa | SSR ban đầu tái hiện `/loop/path` → `301 /loop/path/`; code mới bỏ qua đích trùng path sau chuẩn hóa chữ hoa/thường và slash cuối. Regression test đã thêm. |
| Migration hai redirect | PASS theo review code; test backend chờ chạy | Chỉ insert khi `from_path` chưa có; không gọi `Redirects::record()` nên không ghi đè hay đổi chuỗi redirect liên quan. Dòng mới có nguồn `seo-20261130`; `down()` chỉ xóa đúng nguồn này cùng đích gốc. Thêm nhãn/bộ lọc Admin và test giữ nguyên cả redirect xung đột khác đích lẫn dòng trùng đích đã có. |
| Product structured data | PASS theo review code | Product node chỉ xuất khi có Offer hoặc `aggregateRating`. Extras chỉ đếm review `status='approved'`; không tạo giá, review, GTIN/MPN hay availability giả. |
| MerchantReadiness | PASS theo review code; test backend chờ chạy | `title_all_caps` chỉ được thêm vào `needs`; không được thêm vào `listing()` blockers và không làm đổi feed/readiness reason. Không tự sửa tên sản phẩm. |
| DealerOverview và thumbnail | PASS | Hai link danh mục chỉ hiện khi có sản phẩm trong overview; URL là landing danh mục hiện hành. Ảnh dùng `thumbUrl(..., 480, 300)` để nhận thumbnail WebP. |
| 33 link bài viết/dự án có slash cuối | Đã rà, chưa sửa | Đối chiếu report crawl đã lưu: 33 path nội bộ slash cuối trùng canonical không slash. Chưa có một nguồn sinh link chung được chứng minh; các DTO/hợp đồng giữ URL khác nhau. Không mở refactor hoặc đổi URL dữ liệu. |
| Claim/dữ liệu Merchant và bảo hành | Không thay đổi | Không xác nhận số liệu 7 ngày/1 tháng, bảo hành, GTIN, tồn kho hoặc phí/giao hàng; không đổi CMS/feed/SEO data. |

Các thay đổi tích hợp còn lại được đọc cùng diff: canonical trang tra cứu dùng origin tin cậy và bỏ query khỏi canonical; category dự án rỗng nhận `noindex`; crawler chỉ bổ sung ghi nhận link nội bộ vào artefact audit, không chạy lại trong review.

## Gate kiểm thử

| Gate | Trạng thái | Kết quả |
|---|---|---|
| `npm ci` | PASS | Cài theo `frontend/package-lock.json`; không sửa lockfile. npm in cảnh báo 15 advisory hiện có (2 low, 12 moderate, 1 high); không cập nhật dependency trong phạm vi review. |
| Frontend `npm test` | PASS | 578/578. |
| Frontend `npm run typecheck` | PASS | `nuxt typecheck` exit 0. |
| Frontend `npm run build` | PASS | Nuxt 4.6.3 / Nitro 2.13.5 hoàn tất; chạy tuần tự, không build đồng thời. |
| SSR `tools/visual-tests/audit/redirect-ssr.mjs` | PASS | 17/17 gồm redirect thường, query preservation, 404, POST, endpoint trực tiếp, spoof header, self-loop, external destination và canonical SSR. |
| Crawl sitemap 425 URL | Đã có bằng chứng, không chạy lại | Báo cáo remediation lưu kết quả 425/0/0. |
| Rà soát 325 trang sản phẩm | Đã có bằng chứng, không chạy lại | Dùng báo cáo hiện hành; không truy cập lại website thật. |
| Backend Pest/Pint/PHPStan | CHỜ xác minh bên ngoài | Không chạy trong checkout này theo phân công riêng. WSL không có PHP khả dụng; không khởi động Docker Desktop và không dùng production DB. Test migration/readiness mới chưa được thực thi tại đây. |

## Production, commit và rollback

- Production/GSC/GMC: không thay đổi; không deploy, push hoặc merge.
- Database, feed và CMS: không chạy migration/command ghi dữ liệu; không đổi bảo hành, tồn kho, GTIN/MPN hay số liệu thương mại.
- Commit review: `ecb9d0c0`; tích hợp trước review: `77eb3a11`.
- Rollback code: revert `ecb9d0c0` về `77eb3a11`. Chưa deploy nên không có runtime production cần rollback.
- Nếu migration được chạy ở môi trường khác rồi cần rollback, `down()` chỉ xóa row có `source=seo-20261130` và đúng cặp from/to do migration tạo; row đã tồn tại hoặc đã đổi đích được giữ lại.
- Việc còn lại trước phát hành: nhận kết quả Pest/Pint/PHPStan trên DB test cô lập; các xác nhận dữ liệu Merchant và bảo hành vẫn chờ người có nguồn nghiệp vụ.
