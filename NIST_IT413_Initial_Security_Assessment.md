# Initial Security Assessment

Assessment scope: Laravel web application in this workspace. The separate mobile application was excluded. Inspection date: 11 December 2026 (Asia/Manila).

| Requirement | Initial status | Findings |
|---|---|---|
| Login rate limiting | Not implemented | The web POST `/login` had no server-side failed-attempt limit. |
| Adoption document access | Not implemented | Web uploads used the public disk and the admin UI linked directly to `/storage/...`; no per-document authorization route existed. |
| Roles and permissions | Implemented; testable | Admin routes use `auth`, `admin`, and database-backed `admin.permission` middleware. Superadmin routes use `auth` and `superadmin`. Existing feature tests cover role boundaries. |
| HTTPS and session cookie | Partially implemented; production not verified | `URL::forceScheme('https')` already applies in production and Laravel session config defaults HttpOnly and SameSite=Lax. Secure cookie configuration depended on deployment environment. Local `.env` configures HTTP; no Railway deployment URL was present in tracked project files. |
| Database backup and restore | Not implemented/tested | MySQL is the configured driver, but this workspace did not contain a backup/restore runbook or verified restore evidence. A safe backup test requires a separately provisioned restore database. |

## Initial implementation notes

- Adoption files were stored under the public storage link. Known paths were sent to the browser by both admin adoption pages.
- Adoption documents may contain personal information. Upload validation already restricted web uploads to PDF/JPG/JPEG/PNG and 5 MB.
- Existing authorization checks are server-side. Automated coverage already existed for some admin and superadmin restrictions, but not for adoption document retrieval or web login throttling.
- `config/session.php` already enables HttpOnly by default and SameSite=Lax. Railway HTTPS and the actual production cookie attributes were not observable from the local project configuration.
- Database connection secrets were not copied into this report. No connection was made to the configured MySQL database.
