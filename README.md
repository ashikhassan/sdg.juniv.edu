# Jahangirnagar University SDG Portal (`sdg.juniv.edu`)

Administrative and public portal for Jahangirnagar University to document, track, moderate, and publish sustainability initiatives and evidence in alignment with the United Nations Sustainable Development Goals (SDGs).

---

## 1. Roles & Permissions System

Role-based access control is managed via `spatie/laravel-permission`:

### Roles
- **`admin`**: Full system administration including user creation, activation/deactivation, event approval, and deletions.
- **`moderator`**: Content management authority to review, step back with comments, publish, or edit submitted events.
- **`user`**: Faculty, researchers, and campus units who submit events with evidence attachments.

### Permissions
- `manage users`: Full CRUD, role assignment, and activation/status control over users.
- `moderate events`: Review submitted events, update statuses, leave step-back feedback.
- `publish events`: Final approval and publishing of events.
- `create events`: Submit new events with evidence attachments.
- `edit events`: Update events (own events for users; any event for moderators/admins).
- `delete events`: Delete events (own events for users; any event for admins).

### Permission Matrix
| Permission | Admin | Moderator | User |
| :--- | :---: | :---: | :---: |
| `manage users` | :white_check_mark: | :x: | :x: |
| `moderate events` | :white_check_mark: | :white_check_mark: | :x: |
| `publish events` | :white_check_mark: | :white_check_mark: | :x: |
| `create events` | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| `edit events` | :white_check_mark: | :white_check_mark: | :x: *(author only)* |
| `delete events` | :white_check_mark: | :x: | :x: *(author only)* |

---

## 2. Pre-Seeded Accounts

Database seeds (`php artisan db:seed` or `php artisan migrate:fresh --seed`) automatically provision default accounts:

*All default passwords:* `password`

| Role | Email | Status | Initial Permissions & Description |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@juniv.edu` | `active` | System Administrator with all permissions |
| **Moderator** | `moderator@juniv.edu` | `active` | SDG Content Moderator (review & publish) |
| **User** | `user@juniv.edu` | `active` | Active Faculty Contributor |
| **Pending User** | `pending@juniv.edu` | `pending` | Newly registered user awaiting admin approval |

---

## 3. Event & Evidence Architecture

### Event Identifier
Every `Event` record uses a 10-character random short UUID string as its primary key (e.g., `a9f3b1c8e2`).

### Supported Event Types
An event can be tagged with multiple types simultaneously:
- `seminars` (Seminars)
- `workshops` (Workshops)
- `fairs` (Fairs)
- `symposiums` (Symposiums)
- `conferences` (Conferences)
- `research activities` (Research Activities)
- `community engagement` (Community Engagement)
- `training programs` (Training Programs)

### Event Status & Moderation Lifecycle
Events pass through a structured review pipeline:
1. `pending`: Initial status when created by a regular user; awaiting moderation.
2. `under review`: Under evaluation by admin or moderator.
3. `publish`: Approved and publicly displayed.
4. `need connection`: Stepped back to the author with moderation comments requesting revisions or additional evidence.
5. `reject`: Rejected with moderation explanation.

### Separate Attachment & Evidence Table (`event_attachments`)
Events support multiple heterogeneous evidence items stored in the `event_attachments` table:
- **Foreign Key**: `event_id` string(36) referencing `events(id)` with cascading deletion.
- **Attachment Types**:
  - `pdf`: PDF reports, papers, proceedings, and certificates.
  - `doc`: Microsoft Word files (`.doc`, `.docx`).
  - `image`: Event photos, charts, and infographics (`.jpg`, `.jpeg`, `.png`, `.webp`, `.gif`).
  - `link`: Web addresses, articles, journal URLs, and cloud drives.
- **Capabilities**:
  - Upload multiple files in a single submission.
  - Add multiple web URL references.
  - Selectively remove specific attachments during event edit.
  - Automatic file size formatting, MIME detection, and type-specific icon indicators.

---

## 4. User Registration & Lifecycle

1. **Self-Registration** (`/register`):
   - Visitors register with name, institutional email (`@juniv.edu`), and password.
   - Assigned role `user` and `status = pending`.
2. **Account Approval** (`/users`):
   - Admins can activate (`status = active`), suspend (`status = suspended`), or delete accounts.
   - Only users with `status = active` are permitted to authenticate.

---

## 5. Project Directory Structure

```text
sdg.juniv.edu/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthenticatedSessionController.php # Auth login/logout logic
│   │   │   ├── RegisteredUserController.php      # User registration (pending status)
│   │   │   ├── EventController.php               # Event CRUD, attachments & moderation
│   │   │   └── UserController.php                # Admin User CRUD & status management
│   │   └── Requests/
│   │       ├── StoreEventRequest.php             # Multi-attachment validation for store
│   │       ├── UpdateEventRequest.php            # Multi-attachment validation & deletion
│   │       ├── StoreUserRequest.php              # User creation validation
│   │       └── UpdateUserRequest.php             # User update validation
│   └── Models/
│       ├── Event.php                             # Event model (10-char short UUID primary key)
│       ├── EventAttachment.php                   # Separate attachments & evidence model
│       └── User.php                              # User model with Spatie HasRoles & status helpers
├── database/
│   ├── factories/
│   │   ├── EventFactory.php
│   │   ├── EventAttachmentFactory.php
│   │   └── UserFactory.php
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 2026_10_11_075841_create_events_table.php
│   │   ├── 2026_10_11_100523_create_permission_tables.php # Spatie permissions
│   │   ├── 2026_10_11_101833_add_moderation_fields_to_events_table.php
│   │   └── 2026_10_11_110426_create_event_attachments_table.php # Attachments table
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── RoleAndPermissionSeeder.php           # Seeds roles, permissions, and demo users
│       └── EventSeeder.php                       # Seeds initial events & attachments
├── resources/views/
│   ├── admin/
│   │   ├── master.blade.php                      # AdminLTE 4 layout wrapper
│   │   ├── aside.blade.php                       # Admin sidebar navigation
│   │   ├── login.blade.php                       # Authentication login page
│   │   ├── register.blade.php                    # Public registration page
│   │   ├── event/
│   │   │   ├── event.blade.php                   # Events list with statistics & filters
│   │   │   ├── create.blade.php                  # Event creation form with multi-attachments
│   │   │   ├── edit.blade.php                    # Event edit form with attachment removal
│   │   │   └── show.blade.php                    # Event details & moderation workflow
│   │   └── users/
│   │       ├── index.blade.php                   # User list with roles and statuses
│   │       ├── create.blade.php                  # Admin create user
│   │       └── edit.blade.php                    # Admin edit user & assign roles
├── routes/
│   └── web.php                                   # Auth, event, moderation, and user routes
└── tests/
    └── Feature/
        ├── AuthenticationTest.php
        ├── EventCrudTest.php                     # Tests event CRUD and multi-attachments
        ├── EventModerationTest.php               # Tests moderation workflows and roles
        └── UserManagementTest.php                # Tests admin user management
```

---

## 6. Development & Testing Commands

```bash
# Run migrations & seed database with roles and pre-seeded accounts
php artisan migrate:fresh --seed

# Run the automated test suite
php artisan test

# Format code with Laravel Pint
vendor/bin/pint --format agent
```
