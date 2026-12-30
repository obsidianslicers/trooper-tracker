# Authentication & Onboarding

Unified signup flow for all identity providers: email, Google, and login providers added by plugins (XenForo).

**Key Features:**
- Multi-provider authentication with unified registration
- Mandatory admin approval before access
- Secure session-based registration flow

---

## Authentication Flow

Troop Tracker separates identity verification from registration:

- **Identity**: Proves who the user is
- **Registration**: Collects required information
- **Approval**: Admins verify and activate accounts

---

## Identity Providers

### Email Signup
1. User clicks **Sign up with Email** on `/signup`
2. `/signup-email` creates a short‑lived (20 minute) `registration_auth` session key
3. User is redirected to `/register`

### Google OAuth
1. User clicks **Sign up with Google**
2. `/oauth/google` redirects to Google
3. On callback (`/oauth/google/callback`):
   - If the account exists and can sign in (active or reserve) → login
   - If the account was denied → the denied page
   - If the account exists but can't sign in (pending, retired, ...) → the inactive page
   - If new user → store OAuth data (`oauth_pending`) + create `registration_auth` → redirect to `/register`

### XenForo OAuth
Same flow as Google, at `/oauth/xenforo`, while the XenForo plugin is enabled.

When you enable the XenForo plugin, XenForo is more than an auth provider.
It also becomes the source for forum identity, event thread automation, support upgrade reporting, and profile banner display.

If you are using XenForo as a required provider, also see:

- [XENFORO_OAUTH.md](XENFORO_OAUTH.md)

That guide documents:

- required XenForo add-ons
- API key scopes
- forum automation features
- user synchronization
- support totals from XenForo upgrades
- profile banners from XenForo user groups

---

## Registration Completion Form

All users — regardless of identity provider — must complete the same form:

- Legal name and display name
- Email (prefilled for OAuth users) and phone (optional)
- Role: member, handler or visitor
- The clubs they belong to, each with its member identifier (TK number, Rebel Legion id, ...)
- Date of birth and a guardian's email, when a chosen club requires a guardian (see
  [GALACTIC_ACADEMY.md](GALACTIC_ACADEMY.md))
- Password (email users only)

After submission:

- User is created with `status = pending`
- OAuth logins (if any) are attached
- Session keys are cleared
- User is shown the **Thank you** screen (`/thank-you`) while their account is pending

---

## Approval

Moderators and administrators review pending troopers under **Command Staff → Trooper Approvals**
and approve or deny them. Once approved, troopers may log in using:

- Email + password
- Google
- XenForo, while the XenForo plugin is enabled

**OAuth Configuration:** See [ENVIRONMENT_VARIABLES.md](ENVIRONMENT_VARIABLES.md) for OAuth client ID/secret setup.  

## Login providers

Google login is built in. Plugins add others, such as XenForo login from the XenForo plugin (see [PLUGINS.md](PLUGINS.md#login-providers)). A provider's button shows only while it is configured.

## XenForo-Required Mode

Troop Tracker can be configured to require XenForo-linked accounts. This needs the XenForo plugin enabled and its OAuth client configured.

When **Require a linked forum account** is on (or `TRACKER_REQUIRE_XENFORO=true` until it is saved on the plugin's settings page):

- email/password login is disabled
- non-XenForo OAuth providers are blocked
- authenticated users without a linked XenForo account are redirected to complete XenForo linking

This mode is recommended when Troop Tracker relies on XenForo for:

- user identity
- forum thread creation and updates
- support totals from XenForo upgrades
- profile banners from XenForo user groups
- XenForo user synchronization

---

## Mermaid Flowchart

```mermaid
flowchart TD

    A[User chooses signup method] --> B{Identity Provider}

    B -->|Email| C1[Email Start Endpoint<br>/signup-email]
    B -->|Google OAuth| C2[Google OAuth Redirect]
    B -->|XenForo OAuth| C3[XenForo OAuth Redirect]

    C1 --> D1[Set registration_auth session]
    C2 --> D2[OAuth Callback<br>Check existing user]
    C3 --> D3[OAuth Callback<br>Check existing user]

    D2 -->|Existing + Approved| L[Login User]
    D3 -->|Existing + Approved| L

    D2 -->|Existing, can't sign in| N[Inactive or denied page]
    D3 -->|Existing, can't sign in| N

    D2 -->|New User| E[Store oauth_pending + registration_auth]
    D3 -->|New User| E

    D1 --> F[Redirect to /register]
    E --> F

    F --> G[Registration Completion Form]

    G --> H[Create User<br>status=pending]
    H --> I[Attach OAuth Login if applicable]
    I --> J[Clear Session]
    J --> P[Thank you page<br>pending approval]
