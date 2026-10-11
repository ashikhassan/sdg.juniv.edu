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

## 4. Moderation Note History & Activity Audit Trail

### Moderation Note History
All review comments, step-back messages, and status transitions are preserved in sequence in `event_moderation_histories`:
- **Table**: `event_moderation_histories`
  - `id`: Auto-incrementing primary key.
  - `event_id`: Foreign key string(36) referencing `events(id)` (`cascadeOnDelete()`).
  - `user_id`: Foreign key referencing `users(id)` (`nullOnDelete()`).
  - `status`: Decision status (`pending`, `under review`, `publish`, `reject`, `need connection`).
  - `comment`: Full text feedback or correction notes.
  - `action`: Semantic action descriptor (`submitted`, `reviewed`, `stepped_back`, `approved`, `rejected`, `resubmitted`, `updated`).
  - `created_at`, `updated_at`: Timestamps.
- **Model**: `App\Models\EventModerationHistory`
- **UI Integration**:
  - `resources/views/admin/event/event.blade.php`: Review note badge/button displaying history count; opens `#noteHistoryModal{{ $event->id }}`.
  - `resources/views/admin/event/event.blade.php` (Moderation Modal): Embeds previous notes history so reviewers see past requests before submitting new decisions.
  - `resources/views/admin/event/show.blade.php`: Full moderation notes & audit timeline card.

### System Activity Audit Trail
Every critical administrative and user action is recorded in `audit_logs` for security, accountability, and traceability:
- **Table**: `audit_logs`
  - `id`: Auto-incrementing primary key.
  - `user_id`: Foreign key to `users(id)` (`nullOnDelete()`).
  - `action`: Indexed tag (`login`, `logout`, `user_registered`, `event_created`, `event_updated`, `event_moderated`, `event_deleted`, `user_created`, `user_updated`, `user_status_changed`, `user_deleted`).
  - `description`: Plain English action summary.
  - `subject_type`, `subject_id`: Polymorphic target model (Event UUID or User ID).
  - `properties`: JSON payload of old vs new values or metadata.
  - `ip_address`: Client IP address.
  - `user_agent`: Client user agent string.
- **Model**: `App\Models\AuditLog` with `AuditLog::record(...)` helper.
- **Audit Dashboard**: Accessible at `/audit-logs` (`resources/views/admin/audit/index.blade.php`) with filters by action, user, search query, and JSON payload viewer modal.

---

## 5. User Registration & Lifecycle

1. **Self-Registration** (`/register`):
   - Visitors register with name, institutional email (`@juniv.edu`), and password.
   - Assigned role `user` and `status = pending`.
2. **Account Approval** (`/users`):
   - Admins can activate (`status = active`), suspend (`status = suspended`), or delete accounts.
   - Only users with `status = active` are permitted to authenticate.

---

## 6. Project Directory Structure

```text
sdg.juniv.edu/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuditLogController.php            # Audit trail viewer with search & filters
│   │   │   ├── AuthenticatedSessionController.php # Login / Logout with audit logging
│   │   │   ├── RegisteredUserController.php      # User registration (pending status + audit)
│   │   │   ├── EventController.php               # Event CRUD, attachments, moderation & history
│   │   │   └── UserController.php                # Admin User CRUD, status & audit logging
│   │   └── Requests/
│   │       ├── StoreEventRequest.php             # Multi-attachment validation for store
│   │       ├── UpdateEventRequest.php            # Multi-attachment validation & deletion
│   │       ├── StoreUserRequest.php              # User creation validation
│   │       └── UpdateUserRequest.php             # User update validation
│   └── Models/
│       ├── AuditLog.php                          # System audit trail model
│       ├── Event.php                             # Event model (10-char short UUID primary key)
│       ├── EventAttachment.php                   # Separate attachments & evidence model
│       ├── EventModerationHistory.php            # Historical review notes & comments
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
│   │   ├── 2026_10_11_110426_create_event_attachments_table.php # Attachments table
│   │   ├── 2026_10_11_112559_create_event_moderation_histories_table.php # Note history
│   │   └── 2026_10_11_112600_create_audit_logs_table.php # Audit trail table
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── RoleAndPermissionSeeder.php           # Seeds roles, permissions, and demo users
│       └── EventSeeder.php                       # Seeds initial events & attachments
├── resources/views/
│   ├── admin/
│   │   ├── master.blade.php                      # AdminLTE 4 layout wrapper
│   │   ├── aside.blade.php                       # Admin sidebar navigation (with Audit Trail link)
│   │   ├── login.blade.php                       # Authentication login page
│   │   ├── register.blade.php                    # Public registration page
│   │   ├── audit/
│   │   │   └── index.blade.php                   # Audit trail logs listing & payload modal
│   │   ├── event/
│   │   │   ├── event.blade.php                   # Events index with SDG filter and SDG badges
│   │   │   ├── create.blade.php                  # Event creation form with AI SDG suggest
│   │   │   ├── edit.blade.php                    # Event edit form with AI SDG suggest
│   │   │   ├── show.blade.php                    # Event details with SDG badges & history
│   │   │   └── partials/
│   │   │       └── sdg-selector.blade.php        # 17-SDG selector grid & AI suggestion AJAX client
│   │   ├── settings/
│   │   │   └── index.blade.php                   # Admin AI Model & Credential setup
│   │   └── users/
│   │       ├── index.blade.php                   # User list with roles and statuses
│   │       ├── create.blade.php                  # Admin create user
│   │       └── edit.blade.php                    # Admin edit user & assign roles
│   ├── Services/
│   │   └── AiService.php                         # Multi-provider AI classification (Gemini, OpenAI, Claude, Local LLM)
│   └── Support/
│       └── SdgGoals.php                          # 17 UN SDG Catalogue with AIUB links, colors, and heuristics
├── routes/
│   └── web.php                                   # Auth, event, moderation, user, audit & settings routes
└── tests/
    └── Feature/
        ├── AuditTrailTest.php                    # Tests audit logs across all admin/user actions
        ├── AuthenticationTest.php
        ├── DashboardTest.php                     # Tests real dashboard metrics and SDG breakdown
        ├── EventCrudTest.php                     # Tests event CRUD and multi-attachments
        ├── EventModerationTest.php               # Tests moderation workflows and note history
        ├── EventSdgAndAiTest.php                 # Tests SDG tagging, AI suggestion endpoint & Settings
        └── UserManagementTest.php                # Tests admin user management
```

---

## 7. Sustainable Development Goals (SDGs 1 – 17) & AI Classification

Events can be tagged with one or multiple UN Sustainable Development Goals:
- [SDG 1: No Poverty](https://www.aiub.edu/sustainability/sdg1)
- [SDG 2: Zero Hunger](https://www.aiub.edu/sustainability/sdg2)
- [SDG 3: Good Health and Well-being](https://www.aiub.edu/sustainability/sdg3)
- [SDG 4: Quality Education](https://www.aiub.edu/sustainability/sdg4)
- [SDG 5: Gender Equality](https://www.aiub.edu/sustainability/sdg5)
- [SDG 6: Clean Water and Sanitation](https://www.aiub.edu/sustainability/sdg6)
- [SDG 7: Affordable and Clean Energy](https://www.aiub.edu/sustainability/sdg7)
- [SDG 8: Decent Work and Economic Growth](https://www.aiub.edu/sustainability/sdg8)
- [SDG 9: Industry, Innovation and Infrastructure](https://www.aiub.edu/sustainability/sdg9)
- [SDG 10: Reducing Inequality](https://www.aiub.edu/sustainability/sdg10)
- [SDG 11: Sustainable Cities and Communities](https://www.aiub.edu/sustainability/sdg11)
- [SDG 12: Responsible Consumption and Production](https://www.aiub.edu/sustainability/sdg12)
- [SDG 13: Climate Action](https://www.aiub.edu/sustainability/sdg13)
- [SDG 14: Life Below Water](https://www.aiub.edu/sustainability/sdg14)
- [SDG 15: Life On Land](https://www.aiub.edu/sustainability/sdg15)
- [SDG 16: Peace, Justice, and Strong Institutions](https://www.aiub.edu/sustainability/sdg16)
- [SDG 17: Partnerships for the Goals](https://www.aiub.edu/sustainability/sdg17)

### AI Model Integration (`/settings`)
Admin users can select and configure the active AI provider for automated SDG suggestions:
- **Google Gemini**: Gemini 1.5 Flash / Pro
- **OpenAI**: GPT-4o / GPT-4o-mini
- **Anthropic Claude**: Claude 3.5 Sonnet / Haiku
- **Local LLM**: Ollama (`http://127.0.0.1:11434`, e.g., `llama3.2`, `mistral`)
- **Heuristic Fallback**: Intelligent keyword extraction is automatically used if credentials are not configured or external APIs are unreachable.

---

## 8. Development & Testing Commands

```bash
# Run migrations & seed database with roles and pre-seeded accounts
php artisan migrate:fresh --seed

# Run the automated test suite (46 feature tests)
php artisan test

# Format code with Laravel Pint
vendor/bin/pint --format agent
```

