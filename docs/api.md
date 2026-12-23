# API

Base URL: `https://crm.yourdomain.com/api`

Interactive docs (generated with Scribe): `https://crm.yourdomain.com/docs`

## Authentication

The API uses Laravel Sanctum bearer tokens.

1. Sign in, go to **Settings → API** (`/user/api-tokens`).
2. Create a token per service (one for your website, one for the app, one for
   automations...). Give it a name and the abilities `read` and/or `write`.
3. Send it on every request:

```bash
curl -H "Authorization: Bearer <token>" \
  -H "Accept: application/json" \
  https://crm.yourdomain.com/api/vaults
```

Tokens are independent: revoke one service without touching the others.
Use `read` only when a service just displays data.

## Endpoints

| Method    | Path                                                     | Ability | Description                             |
| --------- | -------------------------------------------------------- | ------- | --------------------------------------- |
| GET       | `/api/user`                                              | read    | authenticated user                      |
| GET       | `/api/users`                                             | read    | users of the account                    |
| GET       | `/api/vaults`                                            | read    | list vaults                             |
| POST      | `/api/vaults`                                            | write   | create a vault                          |
| GET       | `/api/vaults/{vault}`                                    | read    | one vault                               |
| PUT       | `/api/vaults/{vault}`                                    | write   | update a vault                          |
| DELETE    | `/api/vaults/{vault}`                                    | write   | delete a vault                          |
| GET       | `/api/vaults/{vault}/deals`                              | read    | list deals (`?stage=`, `?limit=`)       |
| POST      | `/api/vaults/{vault}/deals`                              | write   | create a deal                           |
| GET       | `/api/vaults/{vault}/deals/{deal}`                       | read    | one deal                                |
| PUT/PATCH | `/api/vaults/{vault}/deals/{deal}`                       | write   | update a deal (partial updates allowed) |
| PUT       | `/api/vaults/{vault}/deals/{deal}/stage`                 | write   | move a deal to another stage            |
| DELETE    | `/api/vaults/{vault}/deals/{deal}`                       | write   | delete a deal                           |
| GET       | `/api/vaults/{vault}/deals/{deal}/activities`            | read    | activity timeline of a deal             |
| POST      | `/api/vaults/{vault}/deals/{deal}/activities`            | write   | add a note to a deal                    |
| DELETE    | `/api/vaults/{vault}/deals/{deal}/activities/{activity}` | write   | delete an activity                      |
| GET       | `/api/vaults/{vault}/deals/{deal}/tasks`                 | read    | list the tasks of a deal                |
| POST      | `/api/vaults/{vault}/deals/{deal}/tasks`                 | write   | create a task                           |
| PUT/PATCH | `/api/vaults/{vault}/deals/{deal}/tasks/{task}`          | write   | update a task                           |
| PUT       | `/api/vaults/{vault}/deals/{deal}/tasks/{task}/toggle`   | write   | mark a task done or not done            |
| DELETE    | `/api/vaults/{vault}/deals/{deal}/tasks/{task}`          | write   | delete a task                           |
| GET       | `/api/vaults/{vault}/companies`                          | read    | list companies                          |
| GET       | `/api/vaults/{vault}/companies/{company}`                | read    | one company                             |
| GET       | `/api/vaults/{vault}/contacts`                           | read    | list contacts                           |
| GET       | `/api/vaults/{vault}/contacts/{contact}`                 | read    | one contact                             |
| GET       | `/api/vaults/{vault}/webhooks`                           | read    | list webhooks                           |
| POST      | `/api/vaults/{vault}/webhooks`                           | write   | create a webhook                        |
| GET       | `/api/vaults/{vault}/webhooks/{webhook}`                 | read    | one webhook                             |
| PUT/PATCH | `/api/vaults/{vault}/webhooks/{webhook}`                 | write   | update a webhook                        |
| DELETE    | `/api/vaults/{vault}/webhooks/{webhook}`                 | write   | delete a webhook                        |

Deal stages: `lead`, `qualified`, `proposal`, `negotiation`, `won`, `lost`.

Deal responses include `probability` (percent), `weighted_amount`
(`amount × probability`), `is_rotting` (open deal with no activity for
`DEAL_ROTTING_DAYS`, default 14) and `owner` (the user responsible for it).

`custom_fields` is an object of `definition_id => value` for the custom fields
of the vault. Send the same object when creating or updating a deal; an empty
value clears it. Custom field definitions are managed from the deals page
(`POST/PUT/DELETE /vaults/{vault}/deals/fields`).

## Examples

Create a deal:

```bash
curl -X POST https://crm.yourdomain.com/api/vaults/<vault-id>/deals \
  -H "Authorization: Bearer <token>" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Website redesign",
    "stage": "proposal",
    "amount": 1500,
    "currency": "GBP",
    "expected_close_date": "2026-02-01",
    "contact_id": "<contact-id>",
    "company_id": 3
  }'
```

Move a deal:

```bash
curl -X PUT https://crm.yourdomain.com/api/vaults/<vault-id>/deals/<deal-id>/stage \
  -H "Authorization: Bearer <token>" \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"stage":"won"}'
```

## Pagination and errors

- `?limit=` (1–100, default 10) paginates list endpoints.
- 401 unauthenticated, 403 missing ability, 404 unknown resource, 422 validation error.

See `docs/embedding.md` for embedding the CRM in a website or app.
