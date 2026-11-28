# Deployment

## Docker Compose (development)

```bash
docker compose up --build
```

The compose file mounts the working tree into the container and publishes the
app on port 8080 and MySQL on 3306. The image sets Apache's `DocumentRoot` to
`public/`, so `src/`, `migrations/` and `docs/` are never served. It is fine for
development, not for production: the database password is a placeholder and the
source is mounted read-write.

## Production checklist

- Build the image from a clean checkout; do not mount the source.
- Provide `DB_*`, `MIDTRANS_SERVER_KEY` and `ADMIN_EMAIL` as real secrets
  (Docker secrets, systemd `EnvironmentFile`, or your platform's secret store).
- Use a managed MySQL instance or a volume with backups; the compose volume is
  not a backup strategy.
- Terminate TLS in front of Apache (Caddy, nginx, Traefik, or a tunnel).
- Set `MIDTRANS_SERVER_KEY` to the production key and point the Midtrans
  notification URL at `https://<host>/order_payment_callback.php`.
- Set secure session cookie flags (`session.cookie_httponly`,
  `session.cookie_secure`).
- Keep `.env` out of the image and out of git.

## Getting a public URL without buying a domain

| Option | How | Notes |
|---|---|---|
| Cloudflare Tunnel | `cloudflared tunnel --url http://localhost:80` gives a `*.trycloudflare.com` URL | Free, no domain needed, HTTPS included. Quick tunnels are ephemeral; a named tunnel with a Cloudflare account is stable. |
| Render / Fly.io | Deploy the Docker image; the platform assigns `*.onrender.com` / `*.fly.dev` | Free tiers exist but sleep or cap usage; good for demos. |
| Freenom + Cloudflare DNS | Free `.tk`/`.ml` domain, Cloudflare for DNS and TLS | Domains are free but registration/renewal can be unreliable. |
| Vercel | Not suitable for this app on the free tier | No PHP runtime without a custom Docker image (paid), and serverless functions do not host MySQL. Fine for a separate static front end. |

PWA installation requires HTTPS. `localhost` is exempt, so test locally first.

## Operations

- Logs: `docker compose logs -f app`
- Restart after code changes: `docker compose up -d --build`
- Database shell: `docker compose exec db mysql -u root -p suruhaja`
- Backups: `docker compose exec db mysqldump -u root -p suruhaja > backup.sql`
