# 🔌 API Reference

All endpoints are same-origin, session-authenticated where noted, and rate-limited per IP.

## Geography — public

Used to populate the cascading location dropdowns.

<table>
<tr><th align="left">Endpoint</th><th align="left">Params</th><th align="left">Returns</th></tr>
<tr><td><code>GET /get_districts.php</code></td><td>—</td><td>All 64 districts</td></tr>
<tr><td><code>GET /get_upazilas.php</code></td><td><code>district_id</code> or <code>district</code></td><td>Upazilas in that district</td></tr>
<tr><td><code>GET /get_unions.php</code></td><td><code>upazila_id</code></td><td>Unions / thanas</td></tr>
<tr><td><code>GET /get_wards.php</code></td><td><code>union_id</code></td><td>Wards</td></tr>
</table>

**Rate limit:** 60 requests / minute

```bash
curl 'http://localhost/rokto-blood-bank/get_upazilas.php?district_id=27'
```

```json
{
  "success": true,
  "upazilas": [
    { "id": 206, "district_id": 27, "name": "Paikgasa", "bn_name": "পাইকগাছা" },
    { "id": 214, "district_id": 27, "name": "Koyra",    "bn_name": "কয়রা" }
  ]
}
```

## Donor search — public

```http
GET /api/search_donors.php?blood_group=A%2B&district=Khulna&upazila=Dumuria&page=1
```

| Param | Required | Description |
|-------|:--------:|-------------|
| `blood_group` | ✅ | One of `A+ A- B+ B- AB+ AB- O+ O-` |
| `district` | | District name |
| `upazila` | | Upazila name |
| `page` | | 1-based, 20 per page |

```json
{
  "success": true,
  "total": 12,
  "page": 1,
  "pages": 1,
  "donors": [
    {
      "id": 42,
      "name": "Rahim Uddin",
      "blood_group": "A+",
      "district": "Khulna",
      "area": "Dumuria",
      "last_donated": "a few months ago",
      "show_phone": true,
      "phone": "01712345678"
    }
  ]
}
```

> 🔒 **Privacy contract:** the `phone` key is present **only** when the donor opted in *and* the caller is authenticated. For guests it is replaced by `"phone_login_required": true`. Ineligible, unverified, paused, and blocked donors are excluded at the SQL level — they can never appear here.

## Notification badge — authenticated

```http
GET /api/ping.php
```

```json
{ "success": true, "notifications": 3, "messages": 1 }
```

Polled every 30 s by `head.php` while a session is active.

## Chat — authenticated

| Endpoint | Method | Purpose |
|----------|:------:|---------|
| `/api/chat/start.php` | POST | Open or reuse a conversation |
| `/api/chat/send.php` | POST | Send a message |
| `/api/chat/poll.php` | GET | Fetch messages after a given id |
| `/api/chat/list.php` | GET | List conversations |
| `/api/chat/read.php` | POST | Mark a thread read |
| `/api/chat/block.php` | POST | Block a user |
| `/api/chat/unblock.php` | POST | Unblock a user |
| `/api/chat/report.php` | POST | Report a user to admins |

All POST endpoints require a CSRF token, sent either as the `csrf_token` field or an `X-CSRF-Token` header.

## Response codes

| Code | Meaning |
|:----:|---------|
| `200` | Success |
| `400` | Malformed or missing parameter |
| `401` | Authentication required |
| `403` | Authenticated but not permitted |
| `419` | CSRF token missing, stale, or invalid |
| `429` | Rate limit exceeded |
| `500` | Server error (details in `logs/app.log`) |

---

[← Back to README](../README.md)
