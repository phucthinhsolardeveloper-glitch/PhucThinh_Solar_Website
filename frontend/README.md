# Frontend — website công khai (Nuxt 4)

Đây là website đang chạy tại phucthinhsolar.com. SSR/Nitro; dữ liệu lấy từ Laravel, Nuxt không đọc database.
Vue 3, Tailwind CSS 4, Nuxt UI 4, motion-v. Quy tắc: [AGENTS.md](AGENTS.md) và
[sổ tay storefront](../docs/02-development/nuxt-storefront-guide.md).

```bash
npm ci
NUXT_API_ORIGIN=http://127.0.0.1:8090 npm run dev      # http://127.0.0.1:3100
npm test                                               # node --test tests/*.test.mjs
npm run typecheck
npm run build
```

Chạy bản build và proxy `/api/v1/*` ở local: [local-setup](../docs/02-development/local-setup.md).

| Thư mục | Nội dung |
|---|---|
| `app/pages`, `app/components` | Trang và component |
| `app/composables`, `app/plugins`, `app/middleware` | Trạng thái, hành vi phía client, điều kiện route |
| `server/routes` | Cầu Nitro `/_api/*`, upload, thumbnail, sitemap, feed |
| `server/plugins/moved-pages.ts` | 301 cho địa chỉ đã đổi |
| `shared/contracts` | Hợp đồng dữ liệu với backend |
| `tests/` | Test hợp đồng (đọc source) |

`scripts/smoke-preview.mjs` (`npm run smoke`) còn viết cho cầu PHP cũ; không dùng làm cổng kiểm tra hiện hành.
