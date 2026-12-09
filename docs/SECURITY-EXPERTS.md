# Security experts

A rich, self-managed profile category inside the experts directory, with engagement requests and an MCP server.

| Piece | Where |
|---|---|
| Category `security` | `inc/experts/categories.php` (collection page `/experts/category/security/`) |
| Public profile | `/experts/{slug}/` via `pgse_serve_profile()` (`inc/security-experts/render.php`, `assets/security-expert.css`) |
| Editor (logged in, IAM or ProsperGenics account) | `/profile/security/` (`pg-security-editor.php`, `assets/security-editor.js`) |
| Profile data + validation | one JSON in user meta `_pgse_profile`; limits in `schema.php` (single source for form, REST and MCP) |
| Approval + verification | staff on the wp-admin user screen (`admin.php`): approve (`_pg_is_expert`=1), verified expert (shield), verified certs/disclosures. Everything an expert types is shown as "self-declared" until verified |
| Engagement requests | private CPT `pg_se_request`; stored first, mailed second; spam rules shared with the contact form; the visitor's address is only shown to that expert |
| MCP server | `POST /wp-json/prospergenics/v1/security/mcp`, `Authorization: Bearer pgse_...` |
| Tokens | personal, MCP-only (not a WordPress credential), hash stored, shown once, max 5, revocable in the editor (`tokens.php`) |

## MCP tools
`get_profile`, `get_profile_schema`, `update_profile`, `submit_for_review`, `take_offline`, `list_requests`, `get_request`, `respond_to_request`.
Visitor text is untrusted data (labelled as such in results); `respond_to_request` emails a visitor, its description tells the agent to get the expert's approval first.

## Making a demo/example profile
Set user meta `_pgse_example` to `1`: shows an "Example profile" ribbon and `noindex`.

## Not done yet (follow-ups)
- OAuth for claude.ai / ChatGPT connectors (IAM as authorization server); today clients that accept a header token work (Claude Code, Cursor, most agents).
- Photo upload inside the editor (the profile photo from `/profile/` is used).
- Production rollout needs Martien's approval.

Tests: `php tests/test-2026-security-experts.php`.
