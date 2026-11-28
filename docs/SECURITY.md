# Security

## Controls in place

- **CSRF** — session-backed tokens (`csrf.php`) on every state-changing form,
  including login, registration, profile updates, orders, status updates,
  cancellations, reviews and password resets.
- **SQL injection** — prepared statements throughout; no string interpolation of
  user input into queries.
- **Passwords** — `password_hash()` / `password_verify()`; reset tokens are
  random 32-byte hex values, single-use, one-hour expiry.
- **Authorization** — role checks per page plus ownership checks (a customer can
  only cancel or review their own order; drivers only update orders assigned to
  them).
- **Payments** — the Midtrans callback verifies the `signature_key` with
  `hash_equals` using `MIDTRANS_SERVER_KEY`; invalid callbacks get HTTP 400.
  Drivers cannot accept an order until `payment_status = 'paid'`.
- **Secrets** — `.env` is git-ignored, `.env.example` is the template, and the
  server key is read from the environment. Never commit a real key.

## October 2026 supply-chain incident

The repository was compromised upstream: commits pushed under the owner's
identity added

- `public/fonts/fa-solid-400.woff2` — a JavaScript credential stealer disguised
  as a font (read SSH keys, `.git-credentials`, `.npmrc`, cloud credentials,
  grepped for API tokens, POSTed to a hard-coded IP, installed a cron entry),
- `.vscode/tasks.json` — ran that file automatically on folder open,
- `.github/workflows/*` — grep-and-exfiltrate jobs that harvested token patterns
  from the repo and its history.

All of it was removed on 2026-11-24, branch protection now blocks force pushes
and deletions, and the same payload was removed from the other affected
repositories. Because the workflows ran on GitHub Actions in October 2026, any
credential that was in those repositories at the time should be considered
burned.

**If you deploy this project, rotate before going live:** Midtrans server key,
database password, any GitHub tokens, and SSH keys used on machines that opened
the repository during that window.

The malicious commits remain in git history even though HEAD is clean. Purging
them requires `git filter-repo` plus a force push, which the current branch
protection blocks — do it deliberately, not casually.

## Local scanning

```bash
# secret scan (config in .gitleaks.toml)
gitleaks detect --source . --redact

# custom SAST rules (config in .semgrep.yml)
semgrep --config .semgrep.yml .
```

## Known gaps

- Email uses `mail()`; delivery depends entirely on the host's MTA.
- No rate limiting on login or password reset.
- No email verification on registration.
- Session cookies use PHP defaults; set `session.cookie_httponly` and
  `session.cookie_secure` in production.
- The base `users`/`orders` schema is not versioned in the repository.
- No automated test coverage of the payment callback or the order lifecycle.
