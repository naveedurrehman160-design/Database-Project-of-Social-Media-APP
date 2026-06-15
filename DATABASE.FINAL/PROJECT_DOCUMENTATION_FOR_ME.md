# Project Documentation (For Me) — Subconscious Social (PHP + MySQL)

## What this project is

This is a **simple social network** built using:

- **PHP (server-side)**: handles authentication, sessions, database reads/writes, and form submissions.
- **MySQL (database)**: stores users, posts, follows, likes, comments, hashtags, and password reset tokens.
- **HTML/CSS**: renders UI pages and styles.

The key idea is: **the browser submits forms → PHP receives requests → PHP runs SQL using PDO → PHP renders HTML**.

---

## How PHP is used for integration (high-level)

- **PHP pages are both controller + view**:
  - They run PHP code at the top (queries/processing).
  - Then output HTML (UI).
- **Integration method**:
  - `config.php` creates the PDO connection.
  - Other PHP files `require_once 'config.php'`.
  - SQL is executed using **prepared statements** (`$db->prepare(...)` and `$stmt->execute([...])`).

---

## File-by-file explanation (what each file does)

### `config.php`

This is the **core integration file**.

- Starts a session:
  - `session_start()` so we can store logged-in user info.
- Defines DB credentials:
  - `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.
- Creates the `Database` singleton:
  - A single PDO connection reused across requests.
- Provides helpers:
  - `getDB()` returns the PDO connection.
  - `isLoggedIn()` checks if a user is logged in via `$_SESSION`.
  - `requireLogin()` redirects to login if not logged in.
  - `isAdmin()` / `requireAdmin()` for admin-only pages.
  - `sanitize()` basic trimming + tag stripping for inputs.

**Why this matters:** every other PHP file depends on `getDB()` and session helpers.

---

### `login.php`

Purpose: **sign a user in**.

Flow:

- If already logged in:
  - Redirects to `index.php`.
- On POST:
  - Reads `username` and `password`.
  - Fetches user row from `users`.
  - Verifies password using `password_verify(...)` (and also supports an old demo fallback password).
  - If OK:
    - Sets session keys like:
      - `$_SESSION['user_id']`, `$_SESSION['username']`, `$_SESSION['avatar_url']`, `$_SESSION['is_admin']`
    - Updates `last_login`.
    - Redirects to `index.php`.
- UI:
  - Shows login form.
  - Contains a **Forgot password** link to `forgot_password.php`.

---

### `logout.php`

Purpose: **end session**.

- Destroys the session: `session_destroy()`
- Redirects back to `login.php`.

---

### `register.php`

Purpose: **create a new user account**.

- If logged in, redirects to home.
- On POST:
  - Validates input and password length.
  - Checks if username/email already exist.
  - Stores password securely using `password_hash(..., PASSWORD_BCRYPT)`.
  - Inserts into `users`.

---

### `index.php` (Main Feed)

Purpose: **home feed + create posts**.

Top-of-file logic:

- Requires login.
- If user submits a new post (`create_post`):
  - Uploads optional image into `uploads/`
  - Inserts into `posts`
  - Extracts hashtags from post content and fills:
    - `hashtags`
    - `post_hashtags`

Feed loading:

- Supports filters:
  - by `tag`
  - by `search`
  - otherwise shows latest posts
- Queries join `posts` + `users` for author info.

UI:

- Shows posts.
- For your own posts (or admin), shows **Delete** button (soft delete).
- Sidebar includes link to `settings.php`.

---

### `profile.php`

Purpose: **profile view** (your profile or another user’s).

Logic:

- Requires login.
- Loads user profile record and counts (posts/followers/following).
- Loads that user’s posts.
- Handles follow/unfollow.

Photos:

- Displays:
  - `users.cover_url`
  - `users.avatar_url`
- If this is your own profile:
  - Clicking the **cover image** opens file picker and uploads immediately.
  - Clicking the **avatar image** opens file picker and uploads immediately.
  - There is also an **Edit Profile** modal with form inputs for bio/location/avatar/cover/color.

Posts:

- Shows a delete button for your own posts (or admin), which triggers `actions.php`.

---

### `update_profile.php`

Purpose: **update profile fields and upload avatar/cover**.

- Requires login.
- Reads posted fields:
  - bio, location, profile_color
- Upload handling:
  - If `avatar` is uploaded:
    - stores it in `uploads/avatars/`
    - updates `users.avatar_url`
    - updates session `$_SESSION['avatar_url']` so navbar updates immediately.
  - If `cover` is uploaded:
    - stores it in `uploads/covers/`
    - updates `users.cover_url`.
- Finally updates bio/location/color and redirects back to `profile.php`.

---

### `actions.php`

Purpose: a **single endpoint** for post actions.

It receives POSTs like:

- `action=like`
- `action=repost`
- `action=comment`
- `action=delete_post`

Delete behavior:

- Checks if user is the owner or admin.
- Soft deletes by setting `posts.is_deleted = TRUE`.

---

### `settings.php` (Change Password only)

Purpose: **change password** for logged-in user.

Flow:

- Requires login.
- Reads current password + new password.
- Validates:
  - new password length
  - confirmation match
- Verifies current password, then updates `users.password_hash`.

---

### `forgot_password.php` + `reset_password.php`

Purpose: **forgot password** (simple, no email sending).

- `forgot_password.php`:
  - user enters email/username
  - if the user exists:
    - creates a random token
    - stores **SHA-256 hash** in `password_resets.token_hash`
    - shows a reset link on screen (no email)

- `reset_password.php`:
  - user opens link with `?token=...`
  - verifies token hash exists and is not expired/used
  - sets new password hash in `users`
  - marks token as used (`used_at`)

---

## Database files (what they’re for)

- `schema.sql`: full schema (tables, views, procedures, triggers, indexes) + educational comments.
- `seed_data.sql`: demo users and sample data.
- `test_database.sql`: SQL verification queries (counts, joins, indexes, constraints).

---

## Static HTML files (`index.html`, `login.html`, etc.)

These are **static UI mockups** (not the real backend flow). The real functional application is in the `.php` pages.


