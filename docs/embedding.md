# Embedding the CRM in your website or app

There are two ways to bring the CRM into another app or website. You can use both
at once, and you can create as many independent "services" as you need.

## Services: one API token per app or website

Each integration (your website, a client portal, a mobile app, an automation)
should get its own token. That way you can see usage per service, give each one
only the abilities it needs, and revoke one without breaking the others.

Create them at **Settings → API** (`/user/api-tokens`):

| Service         | Token abilities | Used by                              |
| --------------- | --------------- | ------------------------------------ |
| `website`       | read            | public site showing deals/contacts   |
| `client-portal` | read, write     | app where clients update their deals |
| `automation`    | write           | scripts / Zapier-like flows          |

Then call the API from `docs/api.md`. Keep `write` tokens on a server, never in
browser JavaScript.

## Option 1: iframe embed (the full CRM UI)

The CRM can be framed by the origins you allow.

1. Set the environment variables:

```dotenv
EMBED_ALLOWED_ORIGINS=https://www.yoursite.com,https://app.yoursite.com
# cross-site iframe only (https required):
SESSION_SAME_SITE=none
SESSION_SECURE_COOKIE=true
CORS_ALLOWED_ORIGINS=https://www.yoursite.com,https://app.yoursite.com
```

2. Embed it:

```html
<iframe
  src="https://crm.yourdomain.com/vaults/<vault-id>/deals"
  title="CRM"
  style="width: 100%; height: 900px; border: 0;"
  allow="clipboard-write"></iframe>
```

Notes:

- Browsers block third-party cookies in iframes (Safari, Brave, Firefox strict
  mode), which can break the login inside the frame. Embedding a **subdomain**
  of the same site (`crm.yoursite.com` inside `www.yoursite.com`) avoids this.
- Without `EMBED_ALLOWED_ORIGINS`, the CRM only allows framing by itself
  (`X-Frame-Options: SAMEORIGIN`). With it configured, the app sends
  `Content-Security-Policy: frame-ancestors 'self' <your origins>` instead.

## Option 2: API embed (recommended for widgets)

Build the widget yourself and keep the token on your server:

1. Your server holds the token (`read` or `write`).
2. Your page calls your server (`/api/my-deals`).
3. Your server calls the CRM API and returns only what the page needs.

Example (Node/Express proxy):

```js
app.get('/api/my-deals', async (req, res) => {
  const response = await fetch(`${process.env.CRM_URL}/api/vaults/${process.env.CRM_VAULT_ID}/deals?limit=20`, {
    headers: { Authorization: `Bearer ${process.env.CRM_TOKEN}`, Accept: 'application/json' },
  });
  res.json(await response.json());
});
```

Example frontend:

```js
const deals = await fetch('/api/my-deals').then((r) => r.json());
```

This is safer for public websites: no CRM token ever reaches the visitor's browser,
and you decide which fields are exposed.

## CORS

For browser apps that call the API directly (with a read-only token), set:

```dotenv
CORS_ALLOWED_ORIGINS=https://app.yoursite.com
```

Requests from other origins are then rejected by the browser.

## Receiving events: webhooks

Instead of polling the API, your app can receive events. Create a webhook
(`POST /api/vaults/{vault}/webhooks`) with the URL of your service:

```json
{
  "name": "My website",
  "url": "https://www.yoursite.com/hooks/crm",
  "events": ["deal.created", "deal.stage_changed", "deal.activity_created"]
}
```

Leave `events` out to receive everything. Available events:

`deal.created`, `deal.updated`, `deal.stage_changed`, `deal.deleted`,
`deal.activity_created`, `deal.activity_deleted`.

Every delivery is a `POST` with:

- `X-Monica-Event`: the event name
- `X-Monica-Signature`: `sha256=<hmac>` of the raw body, using the webhook `secret`

Verify it before trusting the payload (Node example):

```js
import crypto from 'node:crypto';

export function verify(req) {
  const expected =
    'sha256=' + crypto.createHmac('sha256', process.env.CRM_WEBHOOK_SECRET).update(req.rawBody).digest('hex');

  return crypto.timingSafeEqual(Buffer.from(expected), Buffer.from(req.headers['x-monica-signature']));
}
```

Retries: the delivery is queued and retried up to 3 times on failure. Answer
with a 2xx status quickly and process the event asynchronously.

## Security rules

- One token per service, named after it.
- `read` unless the service really needs to change data.
- `write` tokens only on a server or in serverless functions.
- Rotate/revoke a token if it ever leaks.
- Restrict `CORS_ALLOWED_ORIGINS` and `EMBED_ALLOWED_ORIGINS` to the origins you own.
