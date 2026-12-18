# Login security review

## Instagram Reel: “5 ways your vibecoded login endpoint isn’t secure”

Source: [Hayden Smith’s Instagram Reel](https://www.instagram.com/reel/DbrgSjRoVBR/)

| Reel recommendation | Course Commons status |
| --- | --- |
| Keep session tokens out of local storage | Already addressed. Authentication uses PHP sessions with HttpOnly, SameSite cookies and strict session mode. The local storage use in `public/theme.js` stores only the visual theme preference. |
| Enforce admin checks on the server | Already addressed. `public/index.php` checks the signed-in account’s `is_admin` value before rendering the admin dashboard. |
| Add two-factor authentication or one-time passwords | Deferred. The project has no configured email/SMS delivery, authenticator enrollment, or recovery flow. A partial OTP prompt without enrollment and recovery would not provide usable MFA. |
| Rate limit login attempts | Implemented. Five invalid attempts for the same account identifier and client IP trigger a 15-minute cooldown. Attempts are stored in the `login_attempts` table. |
| Check password strength | Implemented for new registrations. Passwords must be at least 12 characters, no more than 72 bytes, and include at least three of lowercase letters, uppercase letters, numbers, and symbols. The server enforces the rule; existing passwords remain usable. |

The reel’s comment thread also mentions SQL injection and password hashing, but those are not among the reel’s five on-screen recommendations. Course Commons already uses prepared PDO statements for database queries, `password_hash()` / `password_verify()` for account passwords, and HTML escaping for rendered values.

## Operational notes

- Run `database/migrate.php` against an existing database before using the login limiter. Fresh installs receive the table from `database/schema.sql`.
- Login cooldowns are keyed by a SHA-256 digest of the normalized identifier and `REMOTE_ADDR`; raw identifiers and addresses are not stored in the limiter table.
