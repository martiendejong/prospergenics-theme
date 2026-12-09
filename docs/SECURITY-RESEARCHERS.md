# Security researchers (credit pages)

People who reported vulnerabilities, gave a written yes, and are shown on a **credit page**. They are not experts hired
through ProsperGenics, so the page never shows the Verified shield, "memberOf ProsperGenics", an "accepting requests"
claim, the "brokered by ProsperGenics" block, stats, a radar or certifications (unless the person gives them), and
never technical details of findings. (The "Secure contact ... brokered by ProsperGenics" block exists only in the security EXPERT template and in `design/.../build-security.py`; researchers get a plain PGP fingerprint line, only if they gave one.) Built on the security experts feature (PR #116); same profile JSON, editor and review flow.

| Piece | Where |
|---|---|
| Researchers page (one card per person) | `/security-researchers/` (`inc/security-experts/researcher-pages.php`) |
| Credit page | `/security-researchers/{slug}/` (same renderer as experts, branch on `kind`; `render.php`) |
| Settings per person | user meta: `_pgse_kind`=researcher, `_pgr_mode` listing\|account, `_pgr_contact` (default off), `_pgr_known_email` (private) |
| Import from the consent export | Users > Security researchers, or `wp pgse-researchers import file.csv [--apply]` (`researcher-admin.php`, parser/planner in `researchers.php`) |
| Contact relay | `researcher-contact.php` |
| Account invitation | `researcher-contact.php` (`pgr_invite`, join page `/security-researchers/join/`) |
| Staff review of edits to a live page | `_pgse_profile_draft` + `_pgse_changes`; staff publish/discard on the user screen |

Tests: `php tests/test-2026-security-researchers.php`.

## Per person: three setups

| | Mode | Contact |
|---|---|---|
| **A. Listing only** | `listing`: staff manage the page, nobody can log in | off |
| **B. Listing with contact** | `listing` | on: visitors write through the page, ProsperGenics relays |
| **C. Own account** | `account`: the person logs in on their known email and edits, staff review before publish | on or off (staff set it) |

Contact is OFF by default. When off the page has no form, no "contact" heading and no availability or "accepting" claim:
only the name, the credit line, the credit text, and what the person gave (about, links).

### The three option texts (for Martien; the choice mail is not sent by the theme)

**Option A, listing without contact**
> We list you on prospergenics.com/security-researchers as "{credit name}" with the line "{credit line}" and a short thank-you. There is no contact form and no account: we manage the page for you and only change it when you ask. Your email address is never shown.

**Option B, listing with contact via info@**
> The same page, plus a small contact form. When someone writes to you through it, ProsperGenics sends the message from info@prospergenics.com to your email address, with the sender's address as reply-to, and keeps a copy for our team so we know who was introduced. You decide whether to answer. Your address is never published, and we switch the form off whenever you ask.

**Option C, your own account**
> We create an account for your email address. You choose a password, log in and edit your page yourself (credit line, about text, links, and optionally a contact form). Nothing you change is public until we have looked at it, also for changes to a page that is already online. Please do not add technical details of findings that are not fixed everywhere yet. You can ask us to remove your page at any time.

## Import (consent export to DRAFT profiles)

Source: the JengoMail consent register export (`/api/consent/export?format=csv|json`, scp-jengo/jengomail PR #124):
`email,name,creditName,listing,recommendation,call,anonymous,sourceMessageId,note,batchId,updatedAt` (JSON: `{generatedAt,count,people:[...]}`).
Add these columns (all optional except `slug`):

| Column | Meaning |
|---|---|
| `slug` | **required**, explicit: lower case, digits, single hyphens, 2-40 characters. A suggestion is shown in the preview, never used |
| `creditLine` | the line under the name, exactly as the person wrote it (Kitty: `Independent Security Researcher`). Default `Security researcher` |
| `contact` | `yes` switches the form on (needs `email`). Default no. A recommendation `yes` does NOT switch it on |
| `mode` | `listing` (default) or `account` (needs `email`) |
| `story`, `bio`, `links` | credit text (default from the form, `{name}` = credit name), optional about text, optional links (JSON or space separated URLs) |

Rules: anonymous people and anyone without an explicit `listing = yes` are skipped; the credit name is the `creditName` column
(the mail header `name` is not a credit name); a profile that is already live is never overwritten. The result is a **draft**
(`_pg_is_expert = draft`), nobody is mailed (the profiles track's "confirm your email" mail is held), the person's real address goes into
the private meta `_pgr_known_email`, and a listing-only person gets a placeholder `pgr-<slug>@researchers.invalid` as WordPress address.
Staff approve each profile on its user screen (existing "Approved" checkbox).

## Contact relay (task jw-9440)

- Form posts to `admin-post.php?action=pgse_request` (same nonce, honeypot, timing and IP rate limit as the contact form). Stored first (private post `pg_se_request`), mailed second.
- To: the person's known address. From: `info@prospergenics.com` (constant `PGR_RELAY_FROM` or filter `pgr_relay_from`). Reply-To: the visitor. The team copy is an explicit **Bcc** to `info@martiendejong.nl` (`PGR_TEAM_COPY` / `pgr_team_copy_to`) of the same message. SMTP sends leave no Sent copy, so every relay is also a row in the table `{prefix}pgr_relay_log` (subject, body, masked recipient, from used, accepted yes/no, error), shown under Users > Security researchers.
- Extra limits: 10 messages per researcher per day, 3 per visitor address per day, 30 per hour in total.
- If the mail server refuses the `info@` sender, the same mail is sent once more with the site's default sender and the outcome is recorded (Users > Security researchers > Recent relayed messages).
- **Test sink:** on a host that starts with `test.` (or localhost) ALL researcher mail (relay, team copy, invitation) is redirected to `info@martiendejong.nl` with the real address masked in the subject, so a real address imported on the test site can never receive mail. Override with `PGR_MAIL_SINK` / option `pgr_mail_sink` / filter `pgr_mail_sink` (`-` switches it off).

### Deliverability of info@prospergenics.com as sender

See the report in the JengoWork task jw-9440: DNS is fine for the domain (SPF includes the zxcs relay, DKIM selector `x`, DMARC `p=reject`
with `rua=info@prospergenics.com`), but the WordPress sender is the SMTP mu-plugin `smtp-mail.php` (server only, not in git) which logs in as
`noreply@prospergenics.com` and forces `From` to `noreply@`. The theme overrides `From` for relay mails only (phpmailer_init, priority 99).
Whether the SMTP server accepts `MAIL FROM: info@` for the `noreply@` login is checked by the health check below (the fallback covers a refusal).

### Mail delivery health check

`researcher-health.php`: daily wp-cron test mail from `info@prospergenics.com` (same From override and fallback as the relay) to `PGR_HEALTH_TO` (default the team copy address). Result stored in option `pgr_mail_health` (50 entries) and readable by tools:
`GET /wp-json/prospergenics/v1/security/mail-health` (needs `edit_users`: cookie session or an application password) returns `{status: ok|failing|stale|never, log: [{time, ok, from, token, error}]}`; `POST` runs it now. Hook: `do_action( 'pgr_mail_health_result', $entry )`. "ok" = the SMTP server accepted the mail from `info@`; inbox arrival is confirmed by a tool looking for `token` in the test inbox.

### Form guard (interim, pluggable)

Interim: honeypot, minimum fill time, IP rate limit (shared with the contact form) plus 10/day per researcher, 3/day per visitor address, 30/hour overall. Plug-in points for the shared guard: `apply_filters( 'pgr_contact_guard', ['needs_confirmation'=>false,'notice'=>''], $clean, $post, $researcher )` (when `needs_confirmation` is true the visitor sees the notice, e.g. "This message was categorized as spam", and must tick "send anyway") and `do_action( 'pgr_contact_form_guard', $researcher )` inside the form (hidden fields, challenge, optional captcha).

### Photo

Researchers have no photo: `assets/researcher-avatar.svg` (anonymous security-expert illustration in the site palette, `<title>` and `<desc>`, alt text "Anonymous security researcher (no photo provided)") is the default on every card and profile. It is never put in JSON-LD as the person's image.

### Is the relay "Sent" anywhere? Could it go through the JengoMail outbox?

No Sent copy over plain SMTP: the relay log table plus the Bcc cover that. JengoMail (`POST /api/accounts/{id}/send`, "send"-scoped API key, Outbox queue, Sent copy by IMAP APPEND, `send-status`) could store the copy, but today `SendMailRequest` has only To/Cc/Subject/Body: no Reply-To and no Bcc, and the info@prospergenics.com mailbox must exist as a JengoMail account. Feasible with a small JengoMail change (reply_to + bcc fields) and an API key; the relay would then need a local wp_mail fallback so a JengoMail outage does not lose introductions. Not built.

## Account invitation (task jw-9442)

Staff: user screen, mode "own account", tick "Send the account invitation now". The mail carries a single-use link (7 days) to
`/security-researchers/join/`; a button there (so mail scanners cannot use the link up) creates a normal WordPress password-reset key and sends the
person to wp-login.php. Setting the password marks the address verified. The person then edits at `/profile/security/` (credit line, credit text, about,
links, optional focus areas and certifications; no track record, no engagements, no "accepting"). A warning in the editor says not to add technical details.
Saving on a published page stores a draft copy; "Send edits for review" mails staff; staff publish or discard on the user screen. The editor and the MCP tools
work as for experts, minus the request inbox.

Listing-only researchers cannot log in, reset a password, or hold a session (filters on `authenticate`, `allow_password_reset`, `determine_current_user`).

## Not done / follow-ups

- Sitemap entries for `/security-researchers/` and the profiles.
- The person can switch contact OFF only by asking staff (no self-service toggle yet).
- Production rollout (approval needed). Nothing here publishes a profile by itself.
