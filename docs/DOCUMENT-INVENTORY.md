# Bảng kiểm kê tài liệu

Đợt rà 30/11/2026 trên `master` (source `df4b2af9`). Phạm vi: mọi file được Git quản lý dưới `docs/`, mọi file Markdown ngoài `docs/` và mẫu issue.

| Nhóm | Ý nghĩa |
|---|---|
| hiện hành | Dùng làm chỉ dẫn; phải bám source |
| lịch sử | Quyết định, kế hoạch, bàn giao, hướng dẫn đã bị thay; không thực thi |
| audit | Kết quả rà soát/QA tại một mốc |
| archive | Ảnh, dữ liệu, bản xem trước, tài sản đính kèm hoặc kế hoạch đóng băng |
| nội dung | Nguồn bài viết, không phải tài liệu kỹ thuật |

Cột “Đối chiếu” cho biết đợt này kiểm tới đâu: **source** = đối chiếu nội dung kỹ thuật chính với code/cấu hình (không phải từng câu); **link** = quyết định, chuẩn nội dung/thiết kế hoặc quy trình, chỉ kiểm phân loại, link và đường dẫn, nội dung không nghiệm thu lại.

Tổng: **833** file — hiện hành 95, lịch sử 181, audit 181, archive 152, nội dung 224.

## Theo thư mục

| Thư mục | Tổng | hiện hành | lịch sử | audit | archive | nội dung |
|---|---:|---:|---:|---:|---:|---:|
| (gốc repo) | 3 | 3 | 0 | 0 | 0 | 0 |
| .claude | 1 | 1 | 0 | 0 | 0 | 0 |
| .github | 2 | 2 | 0 | 0 | 0 | 0 |
| backend | 226 | 3 | 0 | 0 | 0 | 223 |
| deploy | 3 | 1 | 2 | 0 | 0 | 0 |
| docs (gốc) | 9 | 6 | 3 | 0 | 0 | 0 |
| docs/00-project | 2 | 1 | 1 | 0 | 0 | 0 |
| docs/01-architecture | 4 | 3 | 1 | 0 | 0 | 0 |
| docs/02-development | 8 | 6 | 1 | 0 | 1 | 0 |
| docs/03-data | 4 | 4 | 0 | 0 | 0 | 0 |
| docs/04-api | 1 | 1 | 0 | 0 | 0 | 0 |
| docs/05-security | 2 | 2 | 0 | 0 | 0 | 0 |
| docs/06-operations | 14 | 6 | 8 | 0 | 0 | 0 |
| docs/07-features | 33 | 12 | 8 | 9 | 4 | 0 |
| docs/08-integrations | 4 | 3 | 1 | 0 | 0 | 0 |
| docs/09-decisions | 11 | 7 | 4 | 0 | 0 | 0 |
| docs/10-audits | 116 | 1 | 0 | 97 | 18 | 0 |
| docs/11-workflows | 6 | 6 | 0 | 0 | 0 | 0 |
| docs/12-ai | 9 | 6 | 3 | 0 | 0 | 0 |
| docs/13-handoffs | 42 | 1 | 41 | 0 | 0 | 0 |
| docs/14-nuxt-migration | 72 | 1 | 71 | 0 | 0 | 0 |
| docs/15-design-delivery | 47 | 11 | 0 | 36 | 0 | 0 |
| docs/16-laravel-migration | 16 | 0 | 15 | 0 | 1 | 0 |
| docs/audits | 156 | 1 | 0 | 39 | 116 | 0 |
| docs/design | 32 | 0 | 22 | 0 | 10 | 0 |
| frontend | 4 | 3 | 0 | 0 | 1 | 0 |
| scripts | 1 | 1 | 0 | 0 | 0 | 0 |
| tools | 5 | 3 | 0 | 0 | 1 | 1 |

## Tài liệu hiện hành

| File | Đối chiếu | Ghi chú |
|---|---|---|
| [.claude/rules/pts-design-delivery.md](../.claude/rules/pts-design-delivery.md) | link |  |
| [.github/ISSUE_TEMPLATE/pts-visual-design.md](../.github/ISSUE_TEMPLATE/pts-visual-design.md) | link |  |
| [.github/PULL_REQUEST_TEMPLATE.md](../.github/PULL_REQUEST_TEMPLATE.md) | link |  |
| [AGENTS.md](../AGENTS.md) | source |  |
| [CLAUDE.md](../CLAUDE.md) | source |  |
| [README.md](../README.md) | source |  |
| [backend/AGENTS.md](../backend/AGENTS.md) | source |  |
| [backend/CLAUDE.md](../backend/CLAUDE.md) | source |  |
| [backend/README.md](../backend/README.md) | source |  |
| [deploy/laravel13/README.md](../deploy/laravel13/README.md) | source | phần cuối là lịch sử release |
| [docs/00-project/fact-map.md](00-project/fact-map.md) | source |  |
| [docs/01-architecture/dependency-map.md](01-architecture/dependency-map.md) | source |  |
| [docs/01-architecture/overview.md](01-architecture/overview.md) | source |  |
| [docs/01-architecture/request-flow.md](01-architecture/request-flow.md) | source |  |
| [docs/02-development/git-worktree-workflow.md](02-development/git-worktree-workflow.md) | source |  |
| [docs/02-development/local-setup.md](02-development/local-setup.md) | source |  |
| [docs/02-development/nuxt-storefront-guide.md](02-development/nuxt-storefront-guide.md) | source |  |
| [docs/02-development/orca-multi-agent-workflow.md](02-development/orca-multi-agent-workflow.md) | link |  |
| [docs/02-development/public-ui-ux-design-system.md](02-development/public-ui-ux-design-system.md) | link |  |
| [docs/02-development/testing.md](02-development/testing.md) | source |  |
| [docs/03-data/checkout-write-path.md](03-data/checkout-write-path.md) | source |  |
| [docs/03-data/data-safety.md](03-data/data-safety.md) | source |  |
| [docs/03-data/database.md](03-data/database.md) | source |  |
| [docs/03-data/product-pricing-invariant.md](03-data/product-pricing-invariant.md) | source |  |
| [docs/04-api/overview.md](04-api/overview.md) | source |  |
| [docs/05-security/auth-rbac.md](05-security/auth-rbac.md) | source |  |
| [docs/05-security/security-model.md](05-security/security-model.md) | source |  |
| [docs/06-operations/admin-new-feature-labels.md](06-operations/admin-new-feature-labels.md) | source |  |
| [docs/06-operations/backup-restore.md](06-operations/backup-restore.md) | source |  |
| [docs/06-operations/deployment-log.md](06-operations/deployment-log.md) | source | nhật ký chỉ thêm; mục cũ là sự kiện tại mốc |
| [docs/06-operations/deployment.md](06-operations/deployment.md) | source | phần đầu trỏ hiện hành, phần DirectAdmin là lịch sử |
| [docs/06-operations/documentation-maintenance.md](06-operations/documentation-maintenance.md) | source | quy tắc hiện hành + lịch sử rà soát |
| [docs/06-operations/vps-operations.md](06-operations/vps-operations.md) | source |  |
| [docs/07-features/README.md](07-features/README.md) | source |  |
| [docs/07-features/admin-guide.md](07-features/admin-guide.md) | source | phần đầu hiện hành, phần PHP phía dưới là lịch sử |
| [docs/07-features/admin-product-list.md](07-features/admin-product-list.md) | source |  |
| [docs/07-features/content-batch-patch-runbook-2026-11-16.md](07-features/content-batch-patch-runbook-2026-11-16.md) | source |  |
| [docs/07-features/content-brief-qa-template-v1-2026-11-16.md](07-features/content-brief-qa-template-v1-2026-11-16.md) | link |  |
| [docs/07-features/editorial-copy-refresh.md](07-features/editorial-copy-refresh.md) | source |  |
| [docs/07-features/editorial-photo-first-guidelines.md](07-features/editorial-photo-first-guidelines.md) | link |  |
| [docs/07-features/editorial-vietnamese-reader-language.md](07-features/editorial-vietnamese-reader-language.md) | link |  |
| [docs/07-features/editorial-voice-and-review-standard.md](07-features/editorial-voice-and-review-standard.md) | link |  |
| [docs/07-features/editorial-voice-guide-20261118.md](07-features/editorial-voice-guide-20261118.md) | link |  |
| [docs/07-features/pts-content-rework-apply-runbook-20261112.md](07-features/pts-content-rework-apply-runbook-20261112.md) | source |  |
| [docs/07-features/public-price-mode.md](07-features/public-price-mode.md) | source |  |
| [docs/08-integrations/README.md](08-integrations/README.md) | source |  |
| [docs/08-integrations/commerce-provider-setup.md](08-integrations/commerce-provider-setup.md) | source |  |
| [docs/08-integrations/misa-invoice-handoff.md](08-integrations/misa-invoice-handoff.md) | link |  |
| [docs/09-decisions/0003-public-image-system-and-admin-visual-slots.md](09-decisions/0003-public-image-system-and-admin-visual-slots.md) | link |  |
| [docs/09-decisions/0004-consolidated-primary-navigation.md](09-decisions/0004-consolidated-primary-navigation.md) | link |  |
| [docs/09-decisions/0005-solution-editorial-pages-use-ckeditor.md](09-decisions/0005-solution-editorial-pages-use-ckeditor.md) | link |  |
| [docs/09-decisions/0007-public-ui-ux-design-system-contract.md](09-decisions/0007-public-ui-ux-design-system-contract.md) | link |  |
| [docs/09-decisions/0009-full-visual-parity-with-php-production.md](09-decisions/0009-full-visual-parity-with-php-production.md) | link | còn hiệu lực một phần (xem ghi chú đầu file) |
| [docs/09-decisions/0010-pts-design-language-and-visual-guidance-scope.md](09-decisions/0010-pts-design-language-and-visual-guidance-scope.md) | link |  |
| [docs/09-decisions/README.md](09-decisions/README.md) | link |  |
| [docs/10-audits/README.md](10-audits/README.md) | link |  |
| [docs/11-workflows/bug-fixing-playbook.md](11-workflows/bug-fixing-playbook.md) | link | phương pháp còn dùng; ví dụ thời PHP (đã ghi cảnh báo) |
| [docs/11-workflows/debugging-workflow.md](11-workflows/debugging-workflow.md) | source |  |
| [docs/11-workflows/development-workflow.md](11-workflows/development-workflow.md) | source |  |
| [docs/11-workflows/feature-delivery-playbook.md](11-workflows/feature-delivery-playbook.md) | link | nguyên tắc còn dùng; lệnh thời PHP (đã ghi cảnh báo) |
| [docs/11-workflows/huong-dan-ban-giao-nhap-san-pham.md](11-workflows/huong-dan-ban-giao-nhap-san-pham.md) | source |  |
| [docs/11-workflows/owner-feedback-loop.md](11-workflows/owner-feedback-loop.md) | link |  |
| [docs/12-ai/agent-workflow.md](12-ai/agent-workflow.md) | link |  |
| [docs/12-ai/codex-project-handoff.md](12-ai/codex-project-handoff.md) | link |  |
| [docs/12-ai/context-map.md](12-ai/context-map.md) | source |  |
| [docs/12-ai/model-routing.md](12-ai/model-routing.md) | link |  |
| [docs/12-ai/shared-ai-rules-template.md](12-ai/shared-ai-rules-template.md) | link |  |
| [docs/12-ai/task-template.md](12-ai/task-template.md) | link |  |
| [docs/13-handoffs/README.md](13-handoffs/README.md) | link |  |
| [docs/14-nuxt-migration/README.md](14-nuxt-migration/README.md) | link |  |
| [docs/15-design-delivery/00-START-HERE.md](15-design-delivery/00-START-HERE.md) | link |  |
| [docs/15-design-delivery/01-UNIVERSAL-DELIVERY.md](15-design-delivery/01-UNIVERSAL-DELIVERY.md) | link |  |
| [docs/15-design-delivery/03-VISUAL-ACCEPTANCE.md](15-design-delivery/03-VISUAL-ACCEPTANCE.md) | link |  |
| [docs/15-design-delivery/08-DESIGN-CATALOG.md](15-design-delivery/08-DESIGN-CATALOG.md) | link |  |
| [docs/15-design-delivery/09-TOOLKIT-INSTALL.md](15-design-delivery/09-TOOLKIT-INSTALL.md) | link |  |
| [docs/15-design-delivery/12-PTS-DESIGN-LANGUAGE-2026-11.md](15-design-delivery/12-PTS-DESIGN-LANGUAGE-2026-11.md) | link |  |
| [docs/15-design-delivery/14-LIVING-ENERGY-3D-INTEGRATION.md](15-design-delivery/14-LIVING-ENERGY-3D-INTEGRATION.md) | link |  |
| [docs/15-design-delivery/16-MOBILE-CONSISTENCY-CHECKLIST.md](15-design-delivery/16-MOBILE-CONSISTENCY-CHECKLIST.md) | link |  |
| [docs/15-design-delivery/skills/pts-layout-selector/SKILL.md](15-design-delivery/skills/pts-layout-selector/SKILL.md) | link |  |
| [docs/15-design-delivery/templates/ISSUE.md](15-design-delivery/templates/ISSUE.md) | link |  |
| [docs/15-design-delivery/templates/PR.md](15-design-delivery/templates/PR.md) | link |  |
| [docs/AI-START.md](AI-START.md) | source |  |
| [docs/CURRENT.md](CURRENT.md) | source |  |
| [docs/DOCUMENT-INVENTORY.md](DOCUMENT-INVENTORY.md) | source |  |
| [docs/DOCUMENTATION.md](DOCUMENTATION.md) | source |  |
| [docs/README.md](README.md) | source |  |
| [docs/SO-TAY-CHU-PROJECT.md](SO-TAY-CHU-PROJECT.md) | source |  |
| [docs/audits/README.md](audits/README.md) | link |  |
| [frontend/AGENTS.md](../frontend/AGENTS.md) | source |  |
| [frontend/README.md](../frontend/README.md) | source |  |
| [frontend/public/assets/images/payments/README.md](../frontend/public/assets/images/payments/README.md) | link |  |
| [scripts/README.md](../scripts/README.md) | source |  |
| [tools/product-image-composer/README.md](../tools/product-image-composer/README.md) | link |  |
| [tools/sandbox-sim/README.md](../tools/sandbox-sim/README.md) | link |  |
| [tools/visual-tests/audit/README.md](../tools/visual-tests/audit/README.md) | link |  |

## Lịch sử

### Văn bản (181)

- `deploy/vps/README.md`
- `deploy/vps/secrets/README.md`
- `docs/00-project/status.md`
- `docs/01-architecture/codebase-guide.md`
- `docs/02-development/frontend-guide.md`
- `docs/06-operations/ads-hosting-readiness-2026-08-31.md`
- `docs/06-operations/cutover-dns-va-host-cu.md`
- `docs/06-operations/deploy-production-owner.md`
- `docs/06-operations/hosting-migration-runbook.md`
- `docs/06-operations/hosting-readiness-2026-08-29.md`
- `docs/06-operations/hosting-release-package.md`
- `docs/06-operations/owner-system-handbook.md`
- `docs/06-operations/vps-cloudfly-runbook.md`
- `docs/07-features/content-ops-v1-2026-11-16.md`
- `docs/07-features/ecommerce-upgrade-proposal.md`
- `docs/07-features/editorial-batch-2026-11-11.md`
- `docs/07-features/editorial-calendar-60-days-2026-11-13.md`
- `docs/07-features/editorial-checklist-20261119.md`
- `docs/07-features/editorial-plan-180-2026-11-12.md`
- `docs/07-features/product-content-admin-ui-plan.md`
- `docs/07-features/pts-editorial-calendar-to-post-20261112.md`
- `docs/08-integrations/smtp-production.md`
- `docs/09-decisions/0001-product-first-homepage-and-content-density.md`
- `docs/09-decisions/0002-flat-content-surfaces-sitewide.md`
- `docs/09-decisions/0006-homepage-story-layout-override.md`
- `docs/09-decisions/0008-product-first-homepage-without-hero.md`
- `docs/12-ai/LARAVEL13-MIGRATION-CLAUDE-MASTER-SPEC.md`
- `docs/12-ai/handoff-2026-11-10-claude-to-codex.md`
- `docs/12-ai/handoff-2026-11-13-seo-sale.md`
- `docs/13-handoffs/2026-08-26-claude-ads-prep.md`
- `docs/13-handoffs/2026-08-26-codex-bugbot-fixes.md`
- `docs/13-handoffs/2026-08-27-codex-theme-v2-to-claude.md`
- `docs/13-handoffs/2026-08-27-theme-v2-foundation.md`
- `docs/13-handoffs/2026-08-29-admin-operations-followup.md`
- `docs/13-handoffs/2026-08-29-admin-rbac-session-report.md`
- `docs/13-handoffs/2026-08-29-next-work-checklist.md`
- `docs/13-handoffs/2026-08-31-ads-hosting-readiness-checklist.md`
- `docs/13-handoffs/2026-08-31-ai-continuity-handoff.md`
- `docs/13-handoffs/2026-09-04-pre-deploy-audit-handoff.md`
- `docs/13-handoffs/2026-09-05-oriana-image-import.md`
- `docs/13-handoffs/2026-09-05-product-photo-priority.md`
- `docs/13-handoffs/2026-09-06-optimisation-and-rbac-handoff.md`
- `docs/13-handoffs/2026-09-06-runbook-deploy-directadmin.md`
- `docs/13-handoffs/2026-09-09-category-restructure-and-mobile-audit.md`
- `docs/13-handoffs/2026-09-11-homepage-hero-review-implementation-plan.md`
- `docs/13-handoffs/2026-09-12-homepage-layout-review-plan-for-claude.md`
- `docs/13-handoffs/2026-09-12-homepage-redesign-continuation-report.md`
- `docs/13-handoffs/2026-09-12-homepage-redesign-progress-for-codex.md`
- `docs/13-handoffs/2026-09-12-source-assets-moved-to-d-drive.md`
- `docs/13-handoffs/2026-09-14-about-page-redesign-report.md`
- `docs/13-handoffs/2026-09-14-claude-news-hub-continuation.md`
- `docs/13-handoffs/2026-09-14-news-hub-redesign-report.md`
- `docs/13-handoffs/2026-09-14-project-hub-redesign-report.md`
- `docs/13-handoffs/2026-09-14-solution-hub-redesign-report.md`
- `docs/13-handoffs/2026-09-15-header-v3-redesign-report.md`
- `docs/13-handoffs/2026-09-15-solution-content-routing-report.md`
- `docs/13-handoffs/2026-09-17-vps-migration-state.md`
- `docs/13-handoffs/2026-09-19-product-image-cleanup-codex-claude.md`
- `docs/13-handoffs/2026-09-21-homepage-v4-continuation.md`
- `docs/13-handoffs/2026-09-22-product-category-normalization.md`
- `docs/13-handoffs/2026-09-23-product-category-landing-v3.md`
- `docs/13-handoffs/2026-09-23-product-detail-v3.md`
- `docs/13-handoffs/2026-09-24-pdp-profiles-documents-and-lead-context.md`
- `docs/13-handoffs/2026-09-24-product-detail-reference-alignment.md`
- `docs/13-handoffs/2026-09-25-admin-redundancy-deep-audit.md`
- `docs/13-handoffs/2026-09-25-pdp-contextual-media-plan.md`
- `docs/13-handoffs/2026-09-25-technical-debt-implementation-plan.md`
- `docs/13-handoffs/2026-10-03-product-catalog-menu.md`
- `docs/13-handoffs/2026-10-07-category-menu-and-needs-cards.md`
- `docs/13-handoffs/2026-11-30-seo-release-6aef8b81.md`
- `docs/14-nuxt-migration/2026-10-28-integration-handoff.md`
- `docs/14-nuxt-migration/AGENT_EXECUTION.md`
- `docs/14-nuxt-migration/BASELINE.md`
- `docs/14-nuxt-migration/BATCH-A-CATALOG-URL-FALSE-POSITIVE-20261028.md`
- `docs/14-nuxt-migration/BATCH-B-CART-ORDER-SUCCESS-20261028.md`
- `docs/14-nuxt-migration/BRANCH-INTEGRATION-AND-LOCAL-QA-20261031.md`
- `docs/14-nuxt-migration/CART-CHECKOUT-MUTATION-VERIFICATION-20261028.md`
- `docs/14-nuxt-migration/CATALOG-CONTRACT.md`
- `docs/14-nuxt-migration/CODEX_PARALLEL_MERGE_20261026.md`
- `docs/14-nuxt-migration/CODEX_WAVE3_20261026.md`
- `docs/14-nuxt-migration/CODEX_WAVE4_20261026.md`
- `docs/14-nuxt-migration/CODEX_WAVE5_20261026.md`
- `docs/14-nuxt-migration/COORDINATION_20261026.md`
- `docs/14-nuxt-migration/EDITORIAL-CATEGORY-ROUTES-20261029.md`
- `docs/14-nuxt-migration/F02-CATALOG.md`
- `docs/14-nuxt-migration/F03-PDP.md`
- `docs/14-nuxt-migration/F05D-SOLUTION-DETAIL.md`
- `docs/14-nuxt-migration/F09-PROJECTS.md`
- `docs/14-nuxt-migration/F09D-PROJECT-DETAIL.md`
- `docs/14-nuxt-migration/F10-NEWS.md`
- `docs/14-nuxt-migration/F10D-NEWS-DETAIL.md`
- `docs/14-nuxt-migration/F11-ABOUT.md`
- `docs/14-nuxt-migration/F12-DEALER.md`
- `docs/14-nuxt-migration/F13-CONTACT.md`
- `docs/14-nuxt-migration/F17-PREVIEW-HUB.md`
- `docs/14-nuxt-migration/FE-BE-GAP-AUDIT-20261028.md`
- `docs/14-nuxt-migration/ICON-INTERACTION-UI-AUDIT-20261030.md`
- `docs/14-nuxt-migration/LANE1-VISUAL-PARITY-AUDIT-20261028.md`
- `docs/14-nuxt-migration/LOCAL-PREVIEW.md`
- `docs/14-nuxt-migration/NAV-DTO.md`
- `docs/14-nuxt-migration/NEXT-EXECUTION-PLAN.md`
- `docs/14-nuxt-migration/NUXT-DOCKER-SERVICE-20261028.md`
- `docs/14-nuxt-migration/OWNERSHIP_CLAIM_CLAUDE_20261026.md`
- `docs/14-nuxt-migration/PARITY-QA-20261026.md`
- `docs/14-nuxt-migration/PRODUCTION-CUTOVER-DRY-RUN.md`
- `docs/14-nuxt-migration/PTS-SOLUTIONS-API-CONTRACT.md`
- `docs/14-nuxt-migration/PUBLIC-URL-SEO-AUDIT-20261031.md`
- `docs/14-nuxt-migration/ROUTE_AND_WORKSTREAM_MATRIX.md`
- `docs/14-nuxt-migration/ROUTE_PARITY_MATRIX.md`
- `docs/14-nuxt-migration/SEO-CRAWL-GATES.md`
- `docs/14-nuxt-migration/SEO-PARITY-AUDIT-20261028.md`
- `docs/14-nuxt-migration/SHARED_FIRST_EXECUTION_PLAN_20261026.md`
- `docs/14-nuxt-migration/STAGE2-PARITY-VERIFICATION-20261028.md`
- `docs/14-nuxt-migration/STAGE3-BROWSER-QA-20261028.md`
- `docs/14-nuxt-migration/STAGE3-LIGHTBOX-PLAYWRIGHT-VERIFICATION-20261028.md`
- `docs/14-nuxt-migration/STORE-FRONTEND-UX-INTEGRATION-20261030.md`
- `docs/14-nuxt-migration/TAILWIND_NUXT_UI_FULL_MIGRATION_20261026.md`
- `docs/14-nuxt-migration/TASK-CATALOG-API.md`
- `docs/14-nuxt-migration/TASK-CATEGORY-PATHS.md`
- `docs/14-nuxt-migration/TASK-F01-HOME.md`
- `docs/14-nuxt-migration/TASK-F02-CATALOG.md`
- `docs/14-nuxt-migration/TASK-F03-PDP.md`
- `docs/14-nuxt-migration/TASK-F05D-SOLUTION-DETAIL.md`
- `docs/14-nuxt-migration/TASK-F09-PROJECTS.md`
- `docs/14-nuxt-migration/TASK-F09D-PROJECT-DETAIL.md`
- `docs/14-nuxt-migration/TASK-F10-NEWS.md`
- `docs/14-nuxt-migration/TASK-F10D-NEWS-DETAIL.md`
- `docs/14-nuxt-migration/TASK-F11-ABOUT.md`
- `docs/14-nuxt-migration/TASK-F12-DEALER.md`
- `docs/14-nuxt-migration/TASK-F13-CONTACT.md`
- `docs/14-nuxt-migration/TASK-F17-PREVIEW-HUB.md`
- `docs/14-nuxt-migration/TASK-LOCAL-PREVIEW.md`
- `docs/14-nuxt-migration/TASK-SHARED-A-PHP-CLIENT.md`
- `docs/14-nuxt-migration/TASK-SHARED-B-NUXT-LAYOUT.md`
- `docs/14-nuxt-migration/TASK-SHELL-CMS.md`
- `docs/14-nuxt-migration/TASK-SITE-NAV.md`
- `docs/14-nuxt-migration/TASK-SOLUTIONS-PREVIEW.md`
- `docs/14-nuxt-migration/TASK-VISUAL-QA.md`
- `docs/14-nuxt-migration/UI-ACCEPTANCE-AUDIT-20261028.md`
- `docs/14-nuxt-migration/tasks/PTS-API-SOLUTIONS.md`
- `docs/14-nuxt-migration/tasks/PTS-NUXT-SHELL.md`
- `docs/16-laravel-migration/HANDOFF.md`
- `docs/16-laravel-migration/README.md`
- `docs/16-laravel-migration/STATUS.md`
- `docs/16-laravel-migration/admin-capability-audit-2026-11-08.md`
- `docs/16-laravel-migration/commerce-media-correctness-2026-11-09.md`
- `docs/16-laravel-migration/phase-0/admin-capabilities.md`
- `docs/16-laravel-migration/phase-0/api-inventory.md`
- `docs/16-laravel-migration/phase-0/domain-map.md`
- `docs/16-laravel-migration/phase-0/media.md`
- `docs/16-laravel-migration/phase-0/schema.md`
- `docs/16-laravel-migration/phase-0/test-and-runtime-baseline.md`
- `docs/16-laravel-migration/phase-0/usage-map.md`
- `docs/16-laravel-migration/retired-content-cleanup-2026-11-08.md`
- `docs/16-laravel-migration/spec-review.md`
- `docs/16-laravel-migration/target-architecture.md`
- `docs/CHANGELOG.md`
- `docs/ROADMAP.md`
- `docs/SO-TAY.md`
- `docs/design/energy-v3/00-README.md`
- `docs/design/energy-v3/01-SYSTEM-DIRECTION.md`
- `docs/design/energy-v3/02-PAGE-ROLLOUT.md`
- `docs/design/energy-v3/03-CLAUDE-DESIGN-ASSIGNMENT.md`
- `docs/design/energy-v3/04-QUALITY-AND-RELEASE.md`
- `docs/design/energy-v3/CLAUDE-ART-DIRECTIONS.md`
- `docs/design/energy-v3/CLAUDE-ENERGY-V3-CRITIQUE.md`
- `docs/design/energy-v3/CLAUDE-HANDOFF.md`
- `docs/design/energy-v3/CLAUDE-RUN-PROMPT.md`
- `docs/design/energy-v3/QA-RESULTS-20261102.md`
- `docs/design/pts-experience-design-system.md`
- `docs/design/stitch/ASSET-MAP.md`
- `docs/design/stitch/PAGES.md`
- `docs/design/stitch/PROMPT-01-FAITHFUL-CLONE.md`
- `docs/design/stitch/PROMPT-02-IMPROVE.md`
- `docs/design/stitch/README.md`
- `docs/design/stitch/SCREEN-INVENTORY.md`
- `docs/design/stitch/STATUS.md`
- `docs/design/stitch/V1-QA-BASELINE.md`
- `docs/design/stitch/V2-CONCEPT-BRIEF.md`
- `docs/design/stitch/V2-CONCEPT-REVIEW.md`
- `docs/design/stitch/V2-QA-REVIEW.md`

## Audit

### Văn bản (97)

- `docs/07-features/editorial-content-quality-audit-2026-11-12.md`
- `docs/07-features/editorial-copy-final-review-2026-11-12.md`
- `docs/07-features/pts-content-20-batch-audit-20261116.md`
- `docs/07-features/pts-content-STOP-SHIP-reader-audit-20261116.md`
- `docs/07-features/pts-content-batch-inventory-20261116.md`
- `docs/07-features/pts-content-hidden-13-review-20261116.md`
- `docs/07-features/pts-content-quality-round2-QA-20261112.md`
- `docs/07-features/pts-content-reading-continuity-claude-cli-20261112.md`
- `docs/07-features/pts-editorial-related-products-qa-20261112.md`
- `docs/10-audits/2026-08-27-security-review.md`
- `docs/10-audits/2026-08-31-ads-data-readiness.md`
- `docs/10-audits/2026-08-31-backend-performance-indexes.md`
- `docs/10-audits/2026-08-31-database-query-profile.md`
- `docs/10-audits/2026-08-31-http-hardening-review.md`
- `docs/10-audits/2026-08-31-legacy-asset-usage-map.md`
- `docs/10-audits/2026-08-31-public-performance-baseline.md`
- `docs/10-audits/2026-08-31-seo-technical-review.md`
- `docs/10-audits/2026-09-01-admin-modernization-technical-audit.md`
- `docs/10-audits/2026-09-04-product-content-legacy-audit.md`
- `docs/10-audits/2026-09-05-admin-utilization-audit.md`
- `docs/10-audits/2026-09-11-full-site-admin-alignment-retest.md`
- `docs/10-audits/2026-09-14-admin-integration-audit-post-redesign.md`
- `docs/10-audits/2026-09-15-admin-gui-responsive-audit.md`
- `docs/10-audits/2026-09-15-public-image-system-and-slot-inventory.md`
- `docs/10-audits/2026-09-16-merchant-feed-and-product-schema-audit.md`
- `docs/10-audits/2026-09-18-responsive-architecture.md`
- `docs/10-audits/2026-09-19-admin-image-performance.md`
- `docs/10-audits/2026-09-23-project-admin-public-gap-audit.md`
- `docs/10-audits/2026-09-25-seo-technical-audit-verification.md`
- `docs/10-audits/2026-09-26-commerce-project-admin-audit.md`
- `docs/10-audits/2026-10-03-website-admin-performance.md`
- `docs/10-audits/2026-10-05-redundancy-cleanup-audit.md`
- `docs/10-audits/2026-11-05-backend-frontend-admin-audit.md`
- `docs/10-audits/2026-11-17-den-pha-26-qa-report.md`
- `docs/10-audits/2026-11-17-den-pha-vip1-reuse-production-brief.md`
- `docs/10-audits/2026-11-17-photo-quality-rework.md`
- `docs/10-audits/2026-11-17-product-gallery-audit.md`
- `docs/10-audits/2026-11-19-merchant-brand-source-backed-correction.md`
- `docs/10-audits/2026-11-19-seo-merchant-post-release-fix.md`
- `docs/10-audits/2026-11-25-ga4-merchant-gsc-checklist.md`
- `docs/10-audits/2026-11-25-lead-zcrm-handoff.md`
- `docs/10-audits/2026-11-25-pim-registry/README.md`
- `docs/10-audits/2026-11-25-seo-sales-audit.md`
- `docs/10-audits/2026-11-25-seo-sales-release-candidate.md`
- `docs/10-audits/2026-11-25-sitemap-crawl/sitemap-report.md`
- `docs/10-audits/2026-11-26-cms-workflow-improvement.md`
- `docs/10-audits/2026-11-26-commerce-growth.md`
- `docs/10-audits/2026-11-26-seo-crawl-verification.md`
- `docs/10-audits/2026-11-30-seo-google-data.md`
- `docs/10-audits/2026-11-30-seo-growth-remediation.md`
- `docs/10-audits/2026-11-30-seo-product-merchant-remediation.md`
- `docs/10-audits/2026-11-30-seo-release-review.md`
- `docs/10-audits/2026-12-01-upgrade-audit.md`
- `docs/10-audits/2026-11-30-seo-technical-remediation.md`
- `docs/10-audits/2026-11-30-sitemap-crawl/sitemap-report.md`
- `docs/10-audits/admin-business-audit-2026-08-28.md`
- `docs/10-audits/catalog-expansion-20261117/README-DEEP-CRAWL.md`
- `docs/10-audits/catalog-expansion-20261117/README.md`
- `docs/10-audits/initial-handover-audit.md`
- `docs/10-audits/merchant-feed-opus-handoff-2026-11-19.md`
- `docs/15-design-delivery/02-PTS-VISUAL-LANGUAGE.md`
- `docs/15-design-delivery/04-SKILLS-ROUTING.md`
- `docs/15-design-delivery/05-REFERENCE-QA.md`
- `docs/15-design-delivery/06-LAYOUT-LAB.md`
- `docs/15-design-delivery/07-LAYOUT-LAB-QA.md`
- `docs/15-design-delivery/10-DESIGN-PICKER-QA.md`
- `docs/15-design-delivery/11-SOLAR-CINEMA-VIDEO-PILOT.md`
- `docs/15-design-delivery/15-ANTI-GENERIC-AUDIT-2026-11.md`
- `docs/15-design-delivery/17-MOBILE-COPY-DRAFT.md`
- `docs/15-design-delivery/PTS_Solar_Roof_Studio_Blueprint.md` — kế hoạch Solar Roof, đóng băng; không sửa trong đợt rà
- `docs/15-design-delivery/design-picker.html`
- `docs/15-design-delivery/layout-lab.html`
- `docs/15-design-delivery/reference.html`
- `docs/audits/pts-nuxt/01-migration.md`
- `docs/audits/pts-nuxt/02-uiux.md`
- `docs/audits/pts-nuxt/03-functional.md`
- `docs/audits/pts-nuxt/04-backend.md`
- `docs/audits/pts-nuxt/05-release.md`
- `docs/audits/pts-nuxt/FINAL-AUDIT.md`
- `docs/audits/pts-nuxt/REMEDIATION-STATUS-20261030.md`
- `docs/audits/pts-nuxt/REMEDIATION-STATUS-20261031.md`
- `docs/audits/pts-nuxt/REMEDIATION-STATUS.md`
- `docs/audits/pts-nuxt/evidence/remediation-qa/independent-regression-20261029.md`
- `docs/audits/pts-nuxt/evidence/remediation-qa/lighthouse-20261029.md`
- `docs/audits/pts-nuxt/evidence/remediation-qa/performance-a11y-20261029.md`
- `docs/audits/pts-nuxt/evidence/remediation-release/infra-release-check.md`
- `docs/audits/pts-nuxt/evidence/w4-05-directions/README.md`
- `docs/audits/pts-nuxt/reaudit-20261030/01-route-content-parity.md`
- `docs/audits/pts-nuxt/reaudit-20261030/02-tokens-motion.md`
- `docs/audits/pts-nuxt/reaudit-20261030/03-interaction-accessibility.md`
- `docs/audits/pts-nuxt/reaudit-20261030/04-runtime-visual-and-responsive.md`
- `docs/audits/pts-nuxt/reaudit-20261030/FINAL-UI-PARITY-20261030.md`
- `docs/audits/pts-nuxt/reaudit-20261030/MOBILE-HORIZONTAL-SECTION-AUDIT-20261030.md`
- `docs/audits/pts-nuxt/reaudit-20261030/NUXT-UI-ADOPTION-AUDIT-20261030.md`
- `docs/audits/pts-nuxt/reaudit-20261030/NUXT-UI-REMEDIATION-20261030.md`
- `docs/audits/pts-nuxt/reaudit-20261030/REMEDIATION-STATUS-20261030.md`
- `docs/audits/pts-nuxt/reaudit-20261030/UI-UPGRADE-RECOMMENDATIONS-20261030.md`
- `docs/audits/pts-nuxt/route-matrix.md`

### File đính kèm theo thư mục (84)

| Thư mục | Số file |
|---|---:|
| `docs/10-audits/` | 11 |
| `docs/10-audits/2026-11-17-db760-vip1-rework-preview/` | 1 |
| `docs/10-audits/2026-11-25-pim-registry/` | 1 |
| `docs/10-audits/2026-11-25-sitemap-crawl/` | 1 |
| `docs/10-audits/2026-11-30-sitemap-crawl/` | 1 |
| `docs/10-audits/catalog-expansion-20261117/` | 32 |
| `docs/15-design-delivery/` | 7 |
| `docs/15-design-delivery/assets/` | 5 |
| `docs/15-design-delivery/evidence/` | 10 |
| `docs/15-design-delivery/scripts/` | 1 |
| `docs/audits/pts-nuxt/evidence/backend/` | 1 |
| `docs/audits/pts-nuxt/evidence/release/` | 1 |
| `docs/audits/pts-nuxt/evidence/remediation-qa/` | 3 |
| `docs/audits/pts-nuxt/evidence/remediation-release/` | 5 |
| `docs/audits/pts-nuxt/evidence/uiux/` | 2 |
| `docs/audits/pts-nuxt/reaudit-20261030/` | 2 |

## Archive

### Văn bản (15)

- `docs/07-features/pts-content-20-before-after-20261116.html`
- `docs/07-features/pts-content-5-articles-before-after-20261116.html`
- `docs/07-features/pts-content-reader-preview-v2-20261116.html`
- `docs/10-audits/2026-11-17-den-pha-other-37-vip1-review.html`
- `docs/10-audits/2026-11-17-den-pha-qa-batch-1.html`
- `docs/10-audits/2026-11-17-photo-quality-review.html`
- `docs/10-audits/2026-11-17-product-gallery-audit.html`
- `docs/10-audits/2026-11-19-mail-preview/consult_admin.html`
- `docs/10-audits/2026-11-19-mail-preview/contact_admin.html`
- `docs/10-audits/2026-11-19-mail-preview/contact_customer.html`
- `docs/10-audits/2026-11-19-mail-preview/dealer_admin.html`
- `docs/10-audits/2026-11-19-mail-preview/order_admin.html`
- `docs/10-audits/2026-11-19-mail-preview/order_customer.html`
- `frontend/.migration-artifacts/php-integration/report.md`
- `tools/visual-tests/audit/seo-20261113/README.md`

### File đính kèm theo thư mục (137)

| Thư mục | Số file |
|---|---:|
| `docs/02-development/` | 1 |
| `docs/07-features/` | 1 |
| `docs/10-audits/` | 1 |
| `docs/10-audits/2026-11-17-db760-vip1-rework-preview/` | 7 |
| `docs/16-laravel-migration/phase-0/` | 1 |
| `docs/audits/pts-nuxt/evidence/functional/` | 17 |
| `docs/audits/pts-nuxt/evidence/uiux/` | 67 |
| `docs/audits/pts-nuxt/evidence/w4-05-directions/` | 14 |
| `docs/audits/pts-nuxt/reaudit-20261030/evidence/` | 8 |
| `docs/audits/pts-nuxt/reaudit-20261030/mobile-horizontal-evidence/` | 4 |
| `docs/audits/pts-nuxt/reaudit-20261030/mobile-horizontal-evidence/remediation-20261030/` | 6 |
| `docs/design/energy-v3/` | 1 |
| `docs/design/energy-v3/evidence/` | 9 |

## Nội dung

| Thư mục | Số file Markdown |
|---|---:|
| `backend/resources/editorial/2026-11-11/` | 3 |
| `backend/resources/editorial/2026-11-12/` | 50 |
| `backend/resources/editorial/2026-11-16/` | 27 |
| `backend/resources/editorial/2026-11-18/` | 83 |
| `backend/resources/editorial/2026-11-27/` | 57 |
| `backend/resources/editorial/2026-11-28-rewrite/` | 3 |
| `tools/editorial-voice/` | 1 |
