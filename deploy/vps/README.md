# Bộ triển khai VPS Phúc Thịnh Solar

> **LỊCH SỬ — không thực thi (rà 30/11/2026).** Hạ tầng của stack PHP/Apache đã gỡ ngày 10/11/2026. Hiện hành: [deploy/laravel13](../laravel13/README.md). VPS dùng chung nhiều hệ thống; không chạy script trong thư mục này.

Hạ tầng chuẩn cho Ubuntu 24.04, dùng được cho CloudFly hiện tại và lần chuyển
VPS sau. Runbook đầy đủ: `docs/06-operations/vps-cloudfly-runbook.md`.
Hướng dẫn dành cho chủ hệ thống, gồm cả vận hành hằng ngày và cứu hộ:
`docs/06-operations/owner-system-handbook.md`.

```text
Internet -> Cloud Firewall -> Caddy :80/:443 -> Apache/PHP 8.1 -> MariaDB 10.11
                                         |             |
                                    shared media    private network
```

- Chỉ proxy public cổng 80/443; MariaDB không publish cổng host.
- Release code là Docker image bất biến và rollback bằng image trước.
- DB, upload, cache và secrets nằm ngoài image release.
- Full backup mỗi ngày; DB backup mỗi 6 giờ; có restore rehearsal độc lập.
- Migration database không chạy tự động cùng deploy code.

Các script cố ý không tự đổi SSH, Cloud Firewall hay DNS. Ba thao tác đó có
thể làm mất kết nối và phải được xác nhận bằng phiên quản trị thứ hai.
