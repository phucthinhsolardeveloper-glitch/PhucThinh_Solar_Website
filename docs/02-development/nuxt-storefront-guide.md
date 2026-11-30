# Sổ tay storefront Nuxt

Đối chiếu source `df4b2af9`, 30/11/2026. Website public (Nuxt) và Admin, dữ liệu, API (Laravel 13) đều đã chạy
production; revision đang chạy ở [CURRENT](../CURRENT.md). Đây là điểm vào cho mọi việc giao diện public. Quy
trình làm việc với chủ website: [owner-feedback-loop.md](../11-workflows/owner-feedback-loop.md).

## 1. Hệ thống trong một hình

```text
Trình duyệt → Caddy → Nuxt (frontend/, SSR) → Nitro /_api/* → Laravel → MariaDB
                   └→ Laravel: /api/v1/*, /admin, /upload, /thumbs, sitemap, feed
```

- Nitro gọi API Laravel, không đọc database. `/_api/*` phục vụ đọc và giỏ hàng (có session); đặt hàng, form,
  đánh giá, tra cứu đơn, ước tính, đếm lượt xem từ trình duyệt đi thẳng `/api/v1/*`.
- Bản đọc công khai được cache 10 giây, không trả bản hết hạn ([nuxt.config.ts](../../frontend/nuxt.config.ts)).
- Nội dung marketing lấy từ Admin qua API. Ngoại lệ có chủ đích: phần Lịch sử hình thành viết trong
  `components/about/AboutHistory.vue`.

## 2. Code nằm ở đâu

| Cần sửa | Chỗ |
|---|---|
| Trang và route | `frontend/app/pages/`, component trang trong `frontend/app/components/<khu-vực>/` |
| Header, menu danh mục, menu điện thoại | `components/SiteHeader.vue` |
| Token, màu, kính, lớp dùng chung | `frontend/app/assets/css/main.css` |
| Hợp đồng dữ liệu với Laravel | `frontend/shared/contracts/*.ts` và `backend/app/Domain/` |
| Thanh chip có viên trượt | `composables/useSlidingPill.ts` |
| Thanh mục theo vị trí cuộn | `composables/useSectionSpy.ts` |
| Ngắt dòng tiếng Việt, căn đều | `plugins/vi-line-breaks.client.ts`, `shared/vi-word-pairs.ts` |
| Gấp nội dung dài trên điện thoại | `plugins/mobile-fold.client.ts` (`data-fold`) |
| Nút mở trường phụ của form | `components/FormMoreToggle.vue` |
| Mô hình 3D trang chủ | `components/experience-v3/EnergyScene3DExperience.vue`, `frontend/public/pts-living-energy/` |
| Form tư vấn và đại lý dạng cửa sổ | `components/modal/StorefrontConsultationModal.vue`, `StorefrontDealerModal.vue` |

Khi đổi `frontend/public/pts-living-energy/`, tăng `v=` trong `index.html` và trong
`EnergyScene3DExperience.vue`.

## 3. Chạy và kiểm tra trên máy

Lệnh chạy đầy đủ: [local-setup](local-setup.md). Bản build không tự cập nhật: sửa xong phải build lại và chạy lại
tiến trình `.output/server/index.mjs` trước khi đo.

| Kiểm tra | Lệnh |
|---|---|
| Kiểu dữ liệu | `cd frontend && npm run typecheck` |
| Test hợp đồng giao diện | `cd frontend && npm test` (591 đạt ngày 30/11 trên `df4b2af9`) |
| Smoke trình duyệt trên Nuxt local | `cd tools/visual-tests && PTS_NUXT_BASE_URL=http://127.0.0.1:3110 npm test` |
| Quét cả site | `cd tools/visual-tests && AUDIT_BASE=http://127.0.0.1:3110 node audit/site-audit.cjs` |
| Script đo theo vấn đề | [audit/README.md](../../tools/visual-tests/audit/README.md) |

Test hợp đồng đọc mã nguồn bằng regex. Khi đổi class có chủ đích, sửa test cùng
lúc và ghi lý do trong báo cáo.

Trước mỗi lệnh `node` của Playwright, đặt `PLAYWRIGHT_BROWSERS_PATH=$PWD/.browsers`.

## 4. Quy tắc giao diện đã chốt với chủ website

Có hiệu lực từ 2026-11-07 và áp dụng cho toàn site. Có ngoại lệ thì phải có chỉ
đạo mới.

**Màu và trạng thái**

- Mọi thứ đang được chọn (chip, ô chọn trong form, tab, điểm giao dịch, trang
  phân trang) dùng nền `--pts-gold-gradient` và chữ navy. Dùng lớp `.pts-gold-fill`
  hoặc viên trượt của `useSlidingPill`. Ô chưa chọn trong thanh chip chỉ là chữ.
- Chữ vàng là gradient: `.pts-gold-text` trên nền tối, `.pts-gold-text-light` trên
  nền sáng. Không dùng một màu vàng nhạt phẳng.
- Nút hành động chính nền vàng gradient, chữ navy. Không còn nút nền navy chữ trắng
  cho hành động chính.

**Hiệu ứng**

- Không nhấc nút khi rê chuột (`translateY`) và không dùng `filter: brightness`.
  Cả hai làm nút giật khi chuột lướt qua. Muốn làm sáng thì dùng
  `box-shadow: inset 0 0 0 999px rgb(255 255 255 / 9%)`.
- Nút vàng trên máy tính có vệt sáng lướt qua, viền phát sáng và mũi tên nhích, định
  nghĩa chung cuối `main.css`. Trên điện thoại không có hiệu ứng này. Nút mới chỉ cần
  dùng lớp vàng sẵn có là có hiệu ứng.
- Trên màn cảm ứng, nhấn nút vàng thì nút tối nhẹ, lún xuống và mũi tên nhích.
  `plugins/touch-press.client.ts` giúp Safari iPhone hiện được trạng thái nhấn.
- Menu mở bằng rê chuột không làm mờ cả trang (`backdrop-filter`), chỉ phủ màu nhạt.

**Form**

- Mở ra chỉ có trường bắt buộc, đánh dấu sao đỏ. Trường phụ gấp sau
  `FormMoreToggle` ("+ Thêm chi tiết"). Không ghi chữ "không bắt buộc".
- Ô nhập chữ có chữ mẫu (Nguyễn Văn A, 090xxxxxxx, email@example.com…).
- Form phải vừa một màn hình từ 360×640, đo bằng `audit/form-fit.cjs`.
- Ô "Nội dung đang quan tâm" chỉ hiện khi chủ đề là sản phẩm hoặc nhu cầu thật.
  Khi khách đến từ bài viết, trang Giới thiệu hay trang chính sách, trang nguồn chỉ
  được gửi kèm cho nhân viên.
- Form lead gửi trang nguồn public cho Admin; chỉ giữ mã `utm_source`,
  `utm_medium`, `utm_campaign` trong tab. Không chép các tham số email, điện thoại
  hoặc query tùy ý vào URL nguồn; URL ngoài site bị backend bỏ qua.

**Nội dung**

- Nội dung đầy đủ và minh bạch, không rút gọn chỉ để đẹp.
- Số liệu chủ website đưa vào là đúng, không hỏi lại.
- Không viết câu vô nghĩa hoặc câu tự phủ nhận ("prototype", "không phải công trình
  thực tế"). Giữ câu nêu phạm vi thật, ví dụ khi mất điện chỉ tải ưu tiên còn điện.
- Dữ kiện công ty: thành lập 30/5/2020, nhà sáng lập Mai Anh Tuấn (tên được làm nổi
  bật), chỉ kinh doanh sản phẩm năng lượng mặt trời.
- Không dùng nhãn eyebrow hay kicker để trang trí.

**Bố cục**

- Đoạn văn dài được căn đều, cặp từ không bị tách dòng, không để một chữ lẻ cuối
  đoạn. Plugin ngắt dòng tự xử lý; tiêu đề và thiết kế có chủ ý thì không căn đều.
- Thanh mục dùng `useSectionSpy`: bấm mục nào thì mục đó sáng ngay và giữ sáng.
  Kiểm bằng bấm chuột thật qua `audit/section-rail-clicks.cjs`.
- Trên điện thoại, thanh Bộ lọc và Sắp xếp dính trên đầu khi lướt (`.m-sticky-tools`).
- Nút "Xem thêm" là viên nhỏ có mũi tên, cả dải phía dưới vẫn bấm được.

## 5. Cạm bẫy đã tốn thời gian thật

| Triệu chứng | Nguyên nhân | Cách đúng |
|---|---|---|
| Script chụp ra trang tiếng Anh, chọn phần tử theo chữ bị lỗi | Widget dịch tự đổi ngôn ngữ trong trình duyệt tự động | Chặn `https://cdn.gtranslate.net/**` trong mọi script |
| Bấm mục tiếp theo, trang cuộn tới nhưng ô sáng vẫn ở mục cũ | Mục dừng ở `scroll-margin`, thấp hơn vạch tính của spy | Spy tính cả scroll-margin cộng 40px; mục vừa bấm giữ sáng ở cuối trang |
| Menu danh mục có thanh cuộn và khoảng trắng dưới đáy | Menu con ẩn nằm tuyệt đối trong hộp `overflow: auto` vẫn cộng vào chiều cao cuộn | Màn đủ cao thì `overflow: visible` (`.catalog-menu`) |
| Ô Sắp xếp bị bóp ở đúng 769px | `max-[769px]` và `min-[770px]` để hở 1px | Dùng cặp `max-[769px]` / `min-[769px]` |
| Banner hiện "Ánh sáng cho" bị cụt | Dòng hai của tiêu đề nằm trong JSON `options.titleLine2` | API trang chủ ghép đủ hai dòng |
| Nút vàng giật khi rê chuột | Hover có `translate` hoặc `filter` | Xem mục 4 |
| Chip trên điện thoại cao bất thường | Hai quy tắc chiều cao chồng nhau, quy tắc dùng chung đặc hiệu hơn | Đo bằng `audit/phone-rail-overlap.cjs` |
| Ảnh chụp 3D quá thời gian chờ | SwiftShader rất chậm | `page.setDefaultTimeout(120000)`; số đo 3D chỉ để tham khảo |
| Docker Desktop sập | Máy 7.7GB RAM, nhiều lane cùng build | Chỉ build một lane, gom lại build cuối |
| Test kiểm tra viết sai kết luận | Hẹn giờ quay lại chạy trong lúc chụp ảnh chậm | Đếm trạng thái trước khi chụp |

## 6. Trước khi deploy

Chỉ deploy khi chủ website nói rõ. Quy trình và rollback: [deploy/laravel13](../../deploy/laravel13/README.md).

1. Cây làm việc sạch (`build-candidate.sh` yêu cầu); image gắn tag theo SHA.
2. Payload đổi thì phát hành backend và Nuxt cùng một revision.
3. Sau deploy, ghi [deployment-log.md](../06-operations/deployment-log.md) và kiểm trên site thật bằng
   `AUDIT_BASE=https://phucthinhsolar.com node audit/site-audit.cjs` (chỉ đọc).

Cách deploy thời PHP: `git show df4b2af9:docs/02-development/nuxt-storefront-guide.md`.
