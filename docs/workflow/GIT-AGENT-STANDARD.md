# Git & Agent Workflow Standard v1.0

## Input – Rules – Output
- Input: task ID, mục tiêu, repo/base SHA, scope, acceptance, rủi ro, quyền deploy.
- Rules: một owner end-to-end; kiểm tra status, worktree và agent đang chạy; tái sử dụng code; không mở rộng scope hay ghi đè dữ liệu người khác.
- Output: thay đổi hoàn chỉnh, diff có chủ đích, test/lệnh/exit code, tài liệu durable khi cần, SHA/PR, blocker, trạng thái release.
- READY → IMPLEMENTING → VERIFIED → INTEGRATED → RELEASED. BLOCKED phải nêu lý do. Commit/push/CI không đồng nghĩa deploy.

## Git
- Một trunk main/master, nhánh ngắn hạn feat/, fix/, refactor/, docs/, chore/, ci/. Không mặc định tạo develop/QA/RC dài hạn.
- Một commit = một thay đổi logic hoàn chỉnh, có thể review/revert, gồm code/test/docs liên quan khi phù hợp. Không ép số dòng hoặc số commit; migration độc lập, hotfix và các thay đổi độc lập được tách riêng.
- Conventional Commits: type(scope): subject; type: feat, fix, refactor, perf, test, docs, chore, ci, build, style, revert, security; breaking dùng !. Chủ đề mô tả kết quả, không kể thao tác.
- WIP/checkpoint chỉ trên nhánh tạm khi cần. Squash theo một task trước tích hợp; giữ nhiều commit nếu có ý nghĩa độc lập. Không đưa nhật ký agent, fix lại chính tính năng chưa hoàn chỉnh vào trunk. Không rewrite/force-push lịch sử đã công bố.
- Một integration owner; PR mặc định với remote, CI/review trước merge. Local integration khi được phép và cùng checklist. Không bypass gate; không push trunk nếu có nguy cơ deploy ngoài quyền.
- Cleanup: kiểm tra ancestry/patch equivalence, unique commits, dirty/untracked/ignored data, session, remote và rollback. Không xóa nhánh chưa kiểm tra; không force remove/reset hard/clean -fdx.

## Orca / CLI
- Orca ưu tiên điều phối task song song; Codex/Claude CLI trực tiếp cho task nhỏ hoặc fallback. Bridge là kênh truy cập; MCP Runner parked mặc định, chỉ bật khi owner yêu cầu. RDC dự phòng.
- Một writer/worktree, một integration owner; chỉ song song scope độc lập. Không mở agent thứ hai trùng task; review độc lập theo rủi ro. Kiểm tra tài nguyên, không chạy nhiều agent nặng cùng lúc.
- Handoff tối thiểu: task, base/head SHA, branch/path, owner, scope, kết quả, lệnh test/exit code, blocker, next action. Lưu Orca/issue hoặc .agent-state/ (local ignored), không commit transcript/log/status liên tục, không chứa secret/PII.
- Không báo DONE theo lời agent khác: kiểm tra process/diff/test. Không retry mù, không lặp full suite khi input không đổi.

## Quality gates
- Docs-only: diff check, nội dung/link/secret. Code: focused regression + static check phù hợp, review. Full suite/build/smoke tại integration/release. Auth/ACL/migration/security cần positive/negative và integration cô lập, rollback.
- CI chỉ dùng fixture/dummy secrets, không gọi production, gửi tin hay gọi điện thật. Không giảm assertion/skip/baseline chỉ để xanh. PASS/FAIL/BLOCKED/NOT RUN ghi theo bằng chứng.

## Release
- Release là checkpoint có ý nghĩa, không phải mỗi commit. Changelog Unreleased theo thay đổi có giá trị; annotated tag bất biến đúng SHA candidate, notes gồm test/artifact/migration/rollback/known issues.
- Phân biệt candidate và production đã verify; không tạo tag lịch sử giả hoặc đổi tag cũ. Không tự deploy/đổi secret/DNS/DB ngoài quyền. Raw test ở CI artifacts; release report tổng hợp một lần.
- AGENTS.md là rule chung tại repo; CLAUDE.md chỉ routing; CONTRIBUTING.md cho contributor. Quy tắc nghiệp vụ và an toàn riêng của repo luôn bắt buộc. Không xóa audit lịch sử chỉ để gọn Git.
