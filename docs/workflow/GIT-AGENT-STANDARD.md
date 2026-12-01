# Git & Agent Workflow Standard v1.1 — Adaptive

Mục tiêu: giao thay đổi có giá trị, an toàn tương xứng rủi ro; không đo năng suất bằng số commit, agent hay tài liệu. Quy tắc nghiệp vụ/bảo mật của repo vẫn áp dụng.

## Chọn cách làm, không cần thêm thủ tục
Input: mục tiêu, scope, acceptance, quyền thực hiện. Rules: kiểm tra checkout/owner, không sửa ngoài scope. Output: kết quả, test thực chạy, SHA nếu có, blocker và trạng thái release.
- FAST: sửa nhỏ, rủi ro thấp; inspect → sửa → kiểm tra hẹp → tích hợp theo quyền. Không bắt buộc plan, agent thứ hai, worktree riêng.
- STANDARD (mặc định): implement → focused test → review diff → tích hợp. Chỉ chia task khi giúp nhanh hơn.
- EXPLORE: PoC/research cô lập, WIP được phép; giới hạn thời gian/chi phí theo mục tiêu, ghi kết luận, chỉ đưa code đã nghiệm thu vào sản phẩm. Không dùng dữ liệu thật, không tự deploy.
- CRITICAL: auth/ACL, dữ liệu, migration, payment, hạ tầng; review độc lập, test positive/negative, integration cô lập, rollback/roll-forward.
- HOTFIX: xác minh SHA/artifact đang chạy; nếu trunk chứa code chưa release, tạo nhánh từ production SHA, vá tối thiểu, focused gate, review theo rủi ro, phát hành theo quyền + smoke; forward-port vào trunk. Rollback code không tự hoàn tác DB/side effect. Không bypass gate bắt buộc; ngoại lệ chỉ khi owner cho phép, có ghi nhận và kiểm tra bổ sung.
Chuyển chế độ khi phát hiện rủi ro mới. READY/VERIFIED/INTEGRATED/RELEASED là trạng thái bằng chứng, không phải biểu mẫu bắt buộc.

## Git và tích hợp
- Một trunk main/master; nhánh ngắn hạn khi cần cô lập. Không mặc định develop/QA/RC dài hạn; giữ nhánh nghiên cứu có mục đích.
- Một commit = thay đổi logic có thể review/revert. Không ép số dòng/commit; migration/hotfix độc lập nên giữ riêng. WIP/checkpoint trên nhánh tạm được phép; không đưa vào trunk.
- Tiêu đề tích hợp type(scope): subject hoặc type: subject, breaking !; type: feat, fix, refactor, perf, test, docs, chore, ci, build, style, revert, security, release. Git-generated revert được phép. Checker chỉ kiểm cú pháp và WIP rõ ràng; ý nghĩa/diff do review đánh giá.
- Squash merge mặc định cho một task nhiều commit vụn, không squash/rewrite nhánh đã push. Giữ commit độc lập khi có lý do; nếu merge/rebase nhiều commit, review subject và diff các commit được giữ. Squash subject lấy PR title đã check; kiểm lại subject thực tế trước merge.
- PR mặc định khi có remote, đặc biệt CRITICAL/production. FAST/local integration khi quyền và branch protection cho phép, có diff + gate phù hợp, không tự kích deploy. Một integration owner tại một thời điểm, không cản task độc lập. Không force-push lịch sử công bố.
- Cleanup kiểm tra ancestry/patch, unique commits, dirty/untracked/ignored artifacts, session/remote/rollback; chuyển handoff cần giữ trước khi xóa. Không force remove/reset hard/clean -fdx.

## Agent
- Orca ưu tiên nhiều task độc lập; Codex/Claude CLI trực tiếp cho việc nhỏ/fallback, RDC dự phòng; Bridge là kênh truy cập, MCP Runner parked trừ khi owner yêu cầu. Một writer/worktree. Không mở agent thứ hai trùng scope; review read-only độc lập theo rủi ro, không chờ reviewer cho task độc lập.
- Failover khi quota/timeout: xác minh agent cũ ngừng ghi, ghi base/head SHA, dirty diff/file chưa commit, scope, test/exit, blocker/next; bàn giao rõ owner mới. Không tự lặp side effect. Checkpoint quan trọng lưu issue/Orca handoff bền vững hoặc nhánh checkpoint riêng; .agent-state/ chỉ local tạm. Sau tích hợp cập nhật SHA cuối; không ghi nhật ký vụn lên trunk, không chứa secret/PII.
- Không báo DONE theo lời agent khác; kiểm process/diff/test thật. Không retry mù; không lặp test đã PASS nếu code, dependency, base và input không đổi.

## Quality và release
- Docs-only: diff/link/nội dung/secret; test code theo scope. Full build/regression tại integration/release theo rủi ro và repo; CI thay đổi phải kiểm thử CI. Không hạ assertion/skip/baseline để xanh. Khi scope không rõ, chạy gate đầy đủ. CI luôn dùng fixture/dummy, không side effect production.
- Required checks phải luôn xuất hiện; job tổng hợp xác minh gate cần chạy PASS, fail khi thiếu/fail/cancel. Không require workflow bị path-filter skip. Branch protection/ruleset theo repo; không bắt approval người thứ hai cho solo dev nếu không cần. CI báo sau push không phải bảo vệ trước merge. Chỉ bật enforcement sau pilot/check quyền và luồng hotfix.
- Release theo checkpoint giá trị; changelog Unreleased khi có thay đổi đáng kể, annotated tag bất biến đúng SHA candidate; notes test/artifact/migration/rollback/known issues. Test đúng tree/base; nếu thay đổi sau review, chạy lại gate affected. Không tạo tag lịch sử giả, không deploy ngoài quyền; production verify SHA/artifact + smoke rồi ghi một lần.
- Nguồn chuẩn: ~/workflow-standard/STANDARD.md trên máy Thy; bản repo/global đồng bộ theo version + SHA256, không tải rule remote tự động. Repo rule đặc thù ưu tiên; không nhân đôi rulebook. CLAUDE.md routing; AGENTS.md bổ sung nghiệp vụ, chỉ đọc tài liệu theo task. Không thêm dashboard/form/checkpoint không tạo giá trị.
