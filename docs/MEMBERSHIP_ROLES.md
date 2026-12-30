# Membership Roles and Status

Every trooper account carries two orthogonal fields that together determine what a trooper can do:

- **`membership_status`** — where the trooper is in the approval/activity lifecycle
- **`membership_role`** — which permission tier the trooper holds

These are global, per-account values. Organization-level moderation scope is a separate concept
(see [Moderator Scope](#moderator-scope) below).

---

## Membership Status

| Status | Value | Meaning |
|---|---|---|
| PENDING | `pending` | Application submitted, awaiting admin approval |
| ACTIVE | `active` | Approved and in good standing; full role access |
| DENIED | `denied` | Application or renewal was rejected; no access |
| INACTIVE | `inactive` | No longer active; blocked from login |
| RESERVE | `reserve` | Temporarily inactive; event access suspended, can still sign in |
| RETIRED | `retired` | Permanently stepped back; blocked from login |
| NONE | `none` | No membership record; treated as a stranger |
| INVALID | `invalid` | Account created in error; blocked from login; excluded from all normal views |
| DEPARTED | `departed` | Member has passed away; service record shows a Star Wars memorial tribute; blocked from login |
| MERGED | `merged` | Duplicate account merged into another (Merge Troopers); excluded from normal views; blocked from login |

Only `active` and `reserve` accounts can sign in (`MembershipStatus::canLogIn()`), and feature access generally requires `membership_status === ACTIVE`. Status changes are applied by admins via the authority panel, except for the visitor renewal flow which automatically resets status to PENDING.

> `INVALID`, `DEPARTED` and `MERGED` are admin-only statuses (`MembershipStatus::isAdminOnly()`), set by the void, R.I.P. and merge tools. They do not participate in the standard approval lifecycle.

### Status Lifecycle

```mermaid
flowchart TD
    A([Register]) --> B[PENDING]
    B -->|Admin approves| C[ACTIVE]
    B -->|Admin denies| D[DENIED]
    C -->|Admin action| E[RESERVE]
    C -->|Admin action| F[RETIRED]
    C -->|Admin action| G[NONE]
    C -->|Admin action| H[DEPARTED]
    C -->|Admin action| I[INVALID]
    E -->|Admin action| C
    E -->|Admin action| G
    F -->|Admin action| G
    D -->|Admin action| G
    C -->|Visitor: 6 months pass| B
```

---

## Membership Roles

### MEMBER

The default role. Assigned automatically on registration unless `membership_role` is specified.

**Can:**
- Sign up for events with costume selection
- Manage personal costumes
- View service records and event history
- Join organizations (subject to org rules)

**Cannot:**
- Create or manage events
- Approve or deny other troopers
- Access the admin dashboard

**Assigned by:** Registration default  
**Changed by:** Admin via authority panel, or an approved [permission request](#permission-requests)

---

### HANDLER

For troopers who accompany costumed members but do not wear a costume themselves.

**Can:**
- Sign up for events marked as a handler (`is_handler = true`)
- Access account dashboard

**Cannot:**
- Select a costume for events (Costumes tab hidden)
- Join sub-organizations the same way regular members do
- Create or manage events
- Access admin functions

**Assigned by:** Registration with `membership_role=handler`, or admin via authority panel  
**Changed by:** Admin via authority panel (clears visitor timestamps if previously VISITOR)

---

### VISITOR

A time-limited role for prospective members or guests. Access renews in 6-month windows.

**Can:**
- Sign up for events under the top-level organization only
- Access account dashboard and renewal flow

**Cannot:**
- Join sub-organizations (restricted to `depth = 0`)
- Moderate or administrate anything
- Access beyond expiry without renewal

**Assigned by:** Registration with `membership_role=visitor`, or admin via authority panel  
**Expiry:** `visitor_expires_at` is set to `now() + 6 months` on approval. After expiry, `CheckVisitorAccessMiddleware` redirects all requests to `/account/visitor/renew`. See [Visitor Lifecycle](#visitor-lifecycle) below.

---

### EVENT_COORDINATOR

For troopers who set up and run events but are not command staff. Stored as `event_coordinator`.
Cannot be self-assigned.

**Can:**
- Everything a MEMBER can
- Create events for organizations they belong to: any organization they are a member of, and
  every organization above it (a squad member can also host for the squad's garrison)
- Edit and run the events they created (`tt_events.created_id`) or were picked to coordinate
  (`tt_events.coordinator_trooper_id`): details, shifts, roster, charity, photos and mission review
- Copy any event hosted by an organization they belong to; the copy is their own event

**Cannot:**
- Manage events created by someone else, unless picked as that event's coordinator
- Access the Command Staff dashboard or any other admin page
- Approve troopers or manage notices, awards and costumes

**Not command staff:** they are not in the command staff list, receive no staff notifications
(those go to MODERATOR, STAFF_OFFICER and SYSTEM_OWNER only), and the role changes nothing on the forum.

**Navigation:** the Events menu shows **My Events** (`/admin/events`, limited to their own
events) and **Create Event**.

**Assigned by:** Admin via authority panel, or by approving a [permission request](#permission-requests)

---

### MODERATOR

An elevated role scoped to specific organizations. Cannot be self-assigned.

**Can:**
- Create and manage events within assigned organizations
- Approve and deny trooper applications within scope
- Manage notices, awards, and costumes within scope
- View all troopers scoped to their organizations

**Cannot:**
- Access system-wide admin functions
- Act outside their assigned organization scope

**Assigned by:** Admin only, via authority panel or by approving a [permission request](#permission-requests)  
**Scope:** Determined by `TrooperAssignment.is_moderator` flags per organization (see [Moderator Scope](#moderator-scope))  
**Changed by:** Admin via authority panel — all `is_moderator` flags are cleared when role is changed away from MODERATOR

---

### STAFF_OFFICER

System Owner access without the developer tools. Sits just below SYSTEM_OWNER.

**Can:**
- Everything a SYSTEM_OWNER can (`Trooper::is_administrator` is true for staff officers)
- Approve or deny permission requests, edit the FAQ, manage costumes, and use plugin admin pages

**Cannot:**
- Open Plugins, System Check, Merge Troopers, or Merge Costumes
  (`Trooper::has_system_owner`, routes use `check.role:system_owner`)
- Make anyone a SYSTEM_OWNER, or change a SYSTEM_OWNER's role
- Be changed through a permission request

**Assigned by:** Admin or staff officer via the authority panel  
**Changed by:** Admin or staff officer

---

### SYSTEM_OWNER

Full unrestricted system access, shown as **System Owner**. Cannot be self-assigned.

**Can:**
- Everything a MODERATOR can, without any org scoping
- Change membership roles and statuses of any trooper
- Manage all organizations, costumes, events, awards, and notices globally
- Access all admin-only routes (`CheckActorRoleMiddleware` passes unconditionally)

**Assigned by:** System Owner only  
**Changed by:** System Owner only

---

## Permissions Comparison

| Capability | MEMBER | HANDLER | VISITOR | EVENT_COORDINATOR | MODERATOR | STAFF_OFFICER | SYSTEM_OWNER |
|---|:---:|:---:|:---:|:---:|:---:|:---:|:---:|
| Sign up for events | ✓ | ✓ (handler) | ✓ (top-level only) | ✓ | ✓ | ✓ | ✓ |
| Manage own costumes | ✓ | — | ✓ | ✓ | ✓ | ✓ | ✓ |
| Create events | — | — | — | ✓ (own orgs) | ✓ (scoped) | ✓ | ✓ |
| Manage events | — | — | — | ✓ (own events) ¹ | ✓ (scoped) ¹ | ✓ | ✓ |
| Approve/deny troopers | — | — | — | — | ✓ (scoped) | ✓ | ✓ |
| Manage notices/awards | — | — | — | — | ✓ (scoped) | ✓ | ✓ |
| Command staff notifications | — | — | — | — | ✓ | ✓ | ✓ |
| Change trooper roles | — | — | — | — | — | ✓ (not to/from admin) | ✓ |
| Unrestricted org scope | — | — | — | — | — | ✓ | ✓ |
| Plugins, System Check, Merge | — | — | — | — | — | — | ✓ |

¹ Plus any event they're picked to coordinate (see "Event Coordinator" in `EVENTS.md`). Only
event coordinators and up can be picked.

---

## Visitor Lifecycle

```mermaid
flowchart TD
    A([Register as visitor]) --> B[PENDING]
    B -->|Admin denies| C[DENIED]
    B -->|Admin approves| D[ACTIVE\nvisitor_expires_at = now + 6 months]
    D -->|Within window| E[Normal access\ntop-level org only]
    E -->|6 months pass| F[ExpireVisitorAccessCommand runs\nvisitor_notified_at set\nnotification email sent]
    F -->|Trooper visits any page| G[CheckVisitorAccessMiddleware\nredirects to /account/visitorrenew]
    G -->|Trooper submits renewal| H[PENDING]
    H -->|Admin denies| C
    H -->|Admin approves| D
```

**Key fields on `tt_troopers`:**

| Field | Purpose |
|---|---|
| `membership_role` | Set to `visitor`; the source of truth for visitor status |
| `visitor_expires_at` | Datetime when access window closes |
| `visitor_notified_at` | Set when the expiry notification email is sent; prevents duplicate sends |

**`is_visitor`** is a computed accessor on the `Trooper` model (`getIsVisitorAttribute`) — it is not a database column. It returns `true` when `membership_role === MembershipRole::VISITOR`.

---

## Moderator Scope

The `MODERATOR` role alone does not define what a moderator can act on. Scope is set separately via `TrooperAssignment.is_moderator`:

- Each trooper–organization pair in `tt_trooper_assignments` has an `is_moderator` boolean.
- When an admin assigns the MODERATOR role, they also select organizations via the authority panel.
- Selecting a parent organization cascades `is_moderator = true` down to all child organizations automatically.
- When the role is changed away from MODERATOR, all `is_moderator` flags for that trooper are reset to `false`.

Queries use `Trooper::moderatedBy($trooper)` to filter results. Administrators bypass this scope entirely.

---

## Permission Requests

Moderators can ask for a trooper's permissions to be changed, but only administrators can
apply the change.

1. A moderator opens **Command Staff → Request Permissions**
   (`/admin/troopers/permissions/create`), picks a trooper, and requests any of:
   - make the trooper a MODERATOR of organizations the requester moderates
     (administrators can pick any organization)
   - make the trooper an EVENT_COORDINATOR
   - set a MODERATOR or EVENT_COORDINATOR back to a regular MEMBER
   - add or remove XenForo secondary user groups, while the XenForo plugin is enabled (plugins
     add parts like this through `addPermissionRequestExtension`, see [PLUGINS.md](PLUGINS.md#permission-requests))
2. The moderator adds an optional note explaining what the trooper will do. The request is
   stored in `tt_permission_requests` with status `pending`, and every administrator is
   notified under the **Permission Requests** administrative notification category
   (mail, database, push).
3. An administrator opens **Command Staff → Permission Approvals**
   (`/admin/troopers/permissions/approvals`) and approves or denies, with an optional
   denial reason.
4. On approval, `ApproveTrooperPermissions` runs in one transaction:
   - applies the role (moderated organizations follow the same cascade as the authority
     panel; leaving MODERATOR clears every `is_moderator` flag)
   - updates the trooper's XenForo secondary groups, adding and removing only the groups
     named in the request and leaving all others untouched
   - marks the request `approved` with the reviewer and `reviewed_at`

   If the forum update fails, the whole approval rolls back, the request stays pending, and
   the admin sees an error.
5. Once a request is approved or denied, the moderator who submitted it is notified of the
   decision (and the denial reason) under the **Permission Request Reviewed** category, unless
   they reviewed it themselves. On approval, the trooper is also notified with a summary of
   what changed (role, organizations now or no longer moderated, forum groups).

Rules:

- A moderator cannot request changes for themselves, and the target must be an active trooper.
- Administrators and staff officers cannot be changed through a request; approving a role change for a trooper
  who became an administrator after the request was made is rejected.
- XenForo groups that are mapped to organizations are not requestable, because the forum user
  sync already manages them. Groups granted by XenForo user upgrades (e.g. FLG Supporter) are
  not requestable either, because XenForo adds and removes them as upgrades start and expire.
  The group list comes from the XenForo user-groups add-on (see [XenForo OAuth](XENFORO_OAUTH.md)).

---

## Key Code References

| Concern | Path |
|---|---|
| Role enum | `app/Enums/MembershipRole.php` |
| Status enum | `app/Enums/MembershipStatus.php` |
| Visitor expiry middleware | `app/Http/Middleware/CheckVisitorAccessMiddleware.php` |
| Role gate middleware | `app/Http/Middleware/CheckActorRoleMiddleware.php` |
| Permission trait | `app/Policies/Concerns/HasTrooperPermissionsTrait.php` |
| Event create/manage/copy rules | `app/Policies/EventPolicy.php` |
| Event coordinator scopes | `Event::managedBy()` in `app/Models/Scopes/HasEventScopes.php`, `Organization::eventHostableBy()` in `app/Models/Scopes/HasOrganizationScopes.php` |
| Register handler | `app/Messages/Troopers/Commands/CreateTrooper.php` |
| Approve handler | `app/Messages/Troopers/Commands/Membership/ApproveTrooperMembership.php` |
| Role change handler | `app/Messages/Troopers/Commands/UpdateTrooperAuthority.php` |
| Visitor expiry command | `app/Console/Commands/ExpireVisitorAccessCommand.php` |
| Visitor renewal controllers | `app/Http/Controllers/Account/Pages/ShowRenewVisitorFormController.php` (form), `app/Http/Controllers/Account/Commands/RenewVisitorMembershipController.php` (submit) |
| Permission request messages | `app/Messages/Troopers/Commands/Permissions/` |
| Permission request controllers | `app/Http/Controllers/Admin/Troopers/{Commands,Pages}/*Permission*Controller.php` |
| Permission request pages | `resources/svelte/pages/admin/troopers/RequestPermissions.svelte`, `PermissionApprovals.svelte` |
