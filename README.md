# MAQ Gym Management System

MAQ is a role-based Gym Management System with two access levels:

- `Gym Member` (mapped from `user`)
- `Gym Manager` (mapped from `admin`)

## Data Protection Table

| Field | Storage Method | Reason |
|---|---|---|
| Password | Hash (`password_hash`) | Irreversible credential storage for account security. |
| Security Answer | Hash (`password_hash` on normalized value) | Secret verification value should not be recoverable. |
| Full Name | Plaintext | Required for display/search in member directory. |
| Email | Plaintext | Login identifier and account uniqueness checks. |
| Contact Number | Encrypted (`AES-256-CBC`) | Personal data protected at rest but decryptable for profile use. |
| Address | Encrypted (`AES-256-CBC`) | Sensitive PII protected at rest. |
| Birthdate | Encrypted (`AES-256-CBC`) | Sensitive personal data protected at rest. |
| Security Question | Plaintext | Prompt text only (non-secret). |

## Security Notes

- RBAC is enforced server-side (`Auth::requireRole` / `Auth::requireLogin`).
- Audit logs are admin-only and append-only by DB trigger policy.
- Profile update/delete flows require verification.
