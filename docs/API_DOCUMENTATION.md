# REST API Documentation

Base URL: `/api`
Authentication: `Authorization: Bearer <sanctum_token>`
Branch Context Header (optional): `X-Branch-Id: <branch_id>`

## Auth & Profile
- `POST /api/auth/login` — Email & password login, returns Sanctum token + user roles/permissions.
- `POST /api/auth/register` — Customer portal registration.
- `GET /api/auth/me` — Current authenticated user profile.
- `PUT /api/auth/preferences` — Update locale (`en`/`ar`), theme (`light`/`dark`), printer preferences.
- `POST /api/auth/logout` — Revoke token.

## Core Modules
- `GET /api/dashboard` — KPIs, charts, popular services, top employees (supports `branch_id`, `date_from`, `date_to`).
- `GET|POST|PUT|DELETE /api/branches` — Multi-branch management & branch service pricing sync (`POST /api/branches/{branch}/services`).
- `GET|POST|PUT|DELETE /api/customers` — CRM, `GET /api/customers/export/excel`, `GET /api/customers/export/pdf`.
- `GET|POST /api/service-categories`, `GET|POST|PUT|DELETE /api/services` — Services & combined packages.
- `GET|POST|PUT /api/employees` — Staff, check-in/out (`POST /api/employees/{employee}/check-in`), leaves, commissions.
- `GET|POST|PUT|DELETE /api/rooms`, `GET|POST /api/equipment`, `POST /api/equipment/{equipment}/maintenance`.
- `GET|POST /api/appointments`, `PUT /api/appointments/{appointment}/status`, `PUT /api/appointments/{appointment}/reschedule`.
- `GET|POST /api/pos/invoices`, `POST /api/pos/invoices/{invoice}/payments`, `POST /api/pos/invoices/{invoice}/refund`, `POST /api/pos/invoices/{invoice}/cancel`, `GET /api/pos/invoices/{invoice}/pdf?format=thermal|a4`, `GET|POST /api/pos/drawer/*`.
- `GET|POST /api/inventory/products`, `POST /api/inventory/adjust`, `POST /api/inventory/transfer`, `GET /api/inventory/alerts`.
- `GET|POST|PUT /api/suppliers`, `POST /api/suppliers/{supplier}/payments`, `GET|POST /api/purchases`.
- `GET|POST /api/expenses`, `PUT /api/expenses/{expense}/status`.
- `GET|POST /api/memberships`, `POST /api/memberships/assign`, `GET|POST /api/packages`, `POST /api/packages/assign`, `POST /api/customer-packages/{customerPackage}/deduct`.
- `POST /api/customers/{customer}/wallet/recharge`, `POST /api/customers/{customer}/loyalty/award`, `GET|POST /api/coupons`, `POST /api/coupons/validate`.
- `GET /api/accounting/summary`, `GET /api/reports/{type}`, `GET /api/reports/{type}/export/{format}`.
- `GET|PUT /api/settings`, `GET /api/audit-logs`, `GET /api/notifications/logs`, `POST /api/notifications/test`.

## Customer Booking Portal
- `GET /api/portal/branches`, `GET /api/portal/services`, `GET /api/portal/employees`, `GET /api/portal/slots` (public).
- `GET|PUT /api/portal/profile`, `GET|POST /api/portal/appointments`, `POST /api/portal/appointments/{appointment}/cancel`, `GET /api/portal/invoices` (authenticated).
