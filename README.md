# Jahangirnagar University SDG Portal (`sdg.juniv.edu`)

Administrative and public portal for Jahangirnagar University to document, track, moderate, and publish sustainability activities, initiatives, and evidence in alignment with the United Nations Sustainable Development Goals (SDGs).

---

## 1. Roles & Permissions System

Role-based access control is managed via `spatie/laravel-permission`:

### Roles
- **`admin`**: Full system administration including user creation, activation/deactivation, activity approval, and deletions.
- **`moderator`**: Content management authority to review, step back with comments, publish, or edit submitted activities.
- **`user`**: Faculty, researchers, and campus units who submit activities with evidence attachments.

### Permissions
- `manage users`: Full CRUD, role assignment, and activation/status control over users.
- `moderate activities`: Review submitted activities, update statuses, leave step-back feedback.
- `publish activities`: Final approval and publishing of activities.
- `create activities`: Submit new activities with evidence attachments.
- `edit activities`: Update activities (own activities for users; any activity for moderators/admins).
- `delete activities`: Delete activities (own activities for users; any activity for admins).

### Permission Matrix
| Permission | Admin | Moderator | User |
| :--- | :---: | :---: | :---: |
| `manage users` | :white_check_mark: | :x: | :x: |
| `moderate activities` | :white_check_mark: | :white_check_mark: | :x: |
| `publish activities` | :white_check_mark: | :white_check_mark: | :x: |
| `create activities` | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| `edit activities` | :white_check_mark: | :white_check_mark: | :x: *(author only)* |
| `delete activities` | :white_check_mark: | :x: | :x: *(author only)* |

---

## 2. Pre-Seeded Accounts

Database seeds (`php artisan db:seed` or `php artisan migrate:fresh --seed`) automatically provision default accounts:

*All default passwords:* `password`

| Role | Email | Status | Initial Permissions & Description |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@juniv.edu` | `active` | System Administrator with all permissions |
| **Moderator** | `moderator@juniv.edu` | `active` | SDG Content Moderator (review & publish activities) |
| **User** | `user@juniv.edu` | `active` | Active Faculty Contributor |
| **Pending User** | `pending@juniv.edu` | `pending` | Newly registered user awaiting admin approval |

---

## 3. Activity & Evidence Architecture

### Activity Identifier
Every `Activity` record uses a 10-character random short UUID string as its primary key (e.g., `a9f3b1c8e2`).

### Supported Activity Types
An activity can be tagged with multiple types simultaneously (stored in `activity_types` JSON column):
- `seminars` (Seminars)
- `workshops` (Workshops)
- `fairs` (Fairs)
- `symposiums` (Symposiums)
- `conferences` (Conferences)
- `research activities` (Research Activities)
- `community engagement` (Community Engagement)
- `training programs` (Training Programs)

### Activity Status & Moderation Lifecycle
Activities pass through a structured review pipeline:
1. `pending`: Initial status when created by a regular user; awaiting moderation.
2. `under review`: Under evaluation by admin or moderator.
3. `publish`: Approved and publicly displayed.
4. `need connection`: Stepped back to the author with moderation comments requesting revisions or additional evidence.
5. `reject`: Rejected with moderation explanation.

### Separate Attachment & Evidence Table (`activity_attachments`)
Activities support multiple heterogeneous evidence items stored in the `activity_attachments` table:
- **Foreign Key**: `activity_id` string(36) referencing `activities(id)` with cascading deletion.
- **Attachment Types**:
  - `pdf`: PDF reports, papers, proceedings, and certificates.
  - `doc`: Microsoft Word files (`.doc`, `.docx`).
  - `image`: Activity photos, charts, and infographics (`.jpg`, `.jpeg`, `.png`, `.webp`, `.gif`).
  - `link`: Web addresses, articles, journal URLs, and cloud drives.
- **Capabilities**:
  - Upload multiple files in a single submission.
  - Add multiple web URL references.
  - Selectively remove specific attachments during activity edit.
  - Automatic file size formatting, MIME detection, and type-specific icon indicators.

---

## 4. Moderation Note History & System Audit Trail

### Moderation Note History
All review comments, step-back messages, and status transitions are preserved in sequence in `activity_moderation_histories`:
- **Table**: `activity_moderation_histories`
  - `id`: Auto-incrementing primary key.
  - `activity_id`: Foreign key string(36) referencing `activities(id)` (`cascadeOnDelete()`).
  - `user_id`: Foreign key referencing `users(id)` (`nullOnDelete()`).
  - `status`: Decision status (`pending`, `under review`, `publish`, `reject`, `need connection`).
  - `comment`: Full text feedback or correction notes.
  - `action`: Semantic action descriptor (`submitted`, `reviewed`, `stepped_back`, `approved`, `rejected`, `resubmitted`, `updated`).
  - `created_at`, `updated_at`: Timestamps.
- **Model**: `App\Models\ActivityModerationHistory` (with alias `App\Models\EventModerationHistory`)
- **UI Integration**:
  - `resources/views/admin/activity/index.blade.php`: Review note badge/button displaying history count; opens `#noteHistoryModal{{ $activity->id }}`.
  - `resources/views/admin/activity/index.blade.php` (Moderation Modal): Embeds previous notes history so reviewers see past requests before submitting new decisions.
  - `resources/views/admin/activity/show.blade.php`: Full moderation notes & audit timeline card.

### System Activity Audit Trail
Every critical administrative and user action is recorded in `audit_logs` for security, accountability, and traceability:
- **Table**: `audit_logs`
  - `id`: Auto-incrementing primary key.
  - `user_id`: Foreign key to `users(id)` (`nullOnDelete()`).
  - `action`: Indexed tag (`login`, `logout`, `user_registered`, `activity_created`, `activity_updated`, `activity_moderated`, `activity_deleted`, `user_created`, `user_updated`, `user_status_changed`, `user_deleted`).
  - `description`: Plain English action summary.
  - `subject_type`, `subject_id`: Polymorphic target model (Activity UUID or User ID).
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
│   │   │   ├── ActivityController.php            # Activity CRUD, attachments, moderation & history
│   │   │   ├── AuditLogController.php            # Audit trail viewer with search & filters
│   │   │   ├── AuthenticatedSessionController.php # Login / Logout with audit logging
│   │   │   ├── DashboardController.php           # Real metrics, SDG breakdown & university activities
│   │   │   ├── EventController.php               # Backward-compatibility alias for ActivityController
│   │   │   ├── RegisteredUserController.php      # User registration (pending status + audit)
│   │   │   ├── SettingController.php             # AI provider configuration & API keys
│   │   │   └── UserController.php                # Admin User CRUD, status & audit logging
│   │   └── Requests/
│   │       ├── StoreActivityRequest.php          # Multi-attachment validation for store
│   │       ├── UpdateActivityRequest.php         # Multi-attachment validation & deletion
│   │       ├── StoreEventRequest.php             # Backward-compatibility alias for StoreActivityRequest
│   │       ├── UpdateEventRequest.php            # Backward-compatibility alias for UpdateActivityRequest
│   │       ├── StoreUserRequest.php              # User creation validation
│   │       └── UpdateUserRequest.php             # User update validation
│   ├── Models/
│   │   ├── Activity.php                          # Activity model (10-char short UUID primary key)
│   │   ├── ActivityAttachment.php                # Separate attachments & evidence model
│   │   ├── ActivityModerationHistory.php         # Historical review notes & comments
│   │   ├── AuditLog.php                          # System audit trail model
│   │   ├── Event.php                             # Backward-compatibility alias extending Activity
│   │   ├── EventAttachment.php                   # Backward-compatibility alias extending ActivityAttachment
│   │   ├── EventModerationHistory.php            # Backward-compatibility alias extending ActivityModerationHistory
│   │   ├── Setting.php                           # Application & AI Provider credential store
│   │   └── User.php                              # User model with Spatie HasRoles & status helpers
│   ├── Services/
│   │   └── AiService.php                         # Multi-provider AI classification (Gemini, OpenAI, Claude, Local LLM)
│   └── Support/
│       └── SdgGoals.php                          # 17 UN SDG Catalogue with Jahangirnagar links, colors, and heuristics
├── database/
│   ├── factories/
│   │   ├── ActivityFactory.php
│   │   ├── ActivityAttachmentFactory.php
│   │   ├── EventFactory.php                      # Backward-compatibility wrapper
│   │   ├── EventAttachmentFactory.php            # Backward-compatibility wrapper
│   │   └── UserFactory.php
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 2026_10_11_075841_create_events_table.php
│   │   ├── 2026_10_11_100523_create_permission_tables.php # Spatie permissions
│   │   ├── 2026_10_11_101833_add_moderation_fields_to_events_table.php
│   │   ├── 2026_10_11_110426_create_event_attachments_table.php
│   │   ├── 2026_10_11_112559_create_event_moderation_histories_table.php
│   │   ├── 2026_10_11_112600_create_audit_logs_table.php # Audit trail table
│   │   ├── 2026_10_11_114404_add_sdg_goals_to_events_table.php
│   │   ├── 2026_10_11_114405_create_settings_table.php # settings key-value store
│   │   └── 2026_10_11_123711_rename_events_to_activities_tables.php # Database rename migration
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── RoleAndPermissionSeeder.php           # Seeds roles, permissions, and demo users
│       ├── ActivitySeeder.php                    # Seeds initial activities & attachments
│       └── EventSeeder.php                       # Backward-compatibility wrapper
├── resources/views/
│   └── admin/
│       ├── master.blade.php                      # AdminLTE 4 layout wrapper with global search
│       ├── aside.blade.php                       # Admin sidebar navigation (Dashboard, Activities, Users, Audit, Settings)
│       ├── dashboard.blade.php                   # Real metrics, 17-SDG breakdown list, Chart.js visualizations
│       ├── login.blade.php                       # Authentication login page
│       ├── register.blade.php                    # Public registration page
│       ├── activity/
│       │   ├── index.blade.php                   # Activities index with SDG filter, search & SDG badges
│       │   ├── create.blade.php                  # Activity creation form with AI SDG suggest
│       │   ├── edit.blade.php                    # Activity edit form with AI SDG suggest
│       │   ├── show.blade.php                    # Activity details with SDG badges & history
│       │   └── partials/
│       │       └── sdg-selector.blade.php        # 17-SDG selector grid & AI suggestion AJAX client
│       ├── audit/
│       │   └── index.blade.php                   # Audit trail logs listing & payload modal
│       ├── settings/
│       │   └── index.blade.php                   # Admin AI Model & Credential setup
│       └── users/
│           ├── index.blade.php                   # User list with roles and statuses
│           ├── create.blade.php                  # Admin create user
│           └── edit.blade.php                    # Admin edit user & assign roles
├── routes/
│   └── web.php                                   # Auth, activities, moderation, users, audit & settings routes
└── tests/
    └── Feature/
        ├── ActivityCrudTest.php                  # Tests activity CRUD, multi-attachments, search & validation
        ├── ActivityModerationTest.php            # Tests moderation workflows and note history
        ├── ActivitySdgAndAiTest.php              # Tests SDG tagging, AI suggestion endpoint & Settings
        ├── AuditTrailTest.php                    # Tests audit logs across all admin/user actions
        ├── AuthenticationTest.php
        ├── DashboardTest.php                     # Tests real dashboard metrics and SDG breakdown
        └── UserManagementTest.php                # Tests admin user management
```

---

## 7. Sustainable Development Goals (SDGs 1 – 17) & AI Classification

Activities can be tagged with one or multiple UN Sustainable Development Goals:
- [SDG 1: No Poverty](https://ju.ion.bd/goals/no-poverty)
- [SDG 2: Zero Hunger](https://ju.ion.bd/goals/zero-hunger)
- [SDG 3: Good Health and Well-being](https://ju.ion.bd/goals/good-health-and-well-being)
- [SDG 4: Quality Education](https://ju.ion.bd/goals/quality-education)
- [SDG 5: Gender Equality](https://ju.ion.bd/goals/gender-equality)
- [SDG 6: Clean Water and Sanitation](https://ju.ion.bd/goals/clean-water-and-sanitation)
- [SDG 7: Affordable and Clean Energy](https://ju.ion.bd/goals/affordable-and-clean-energy)
- [SDG 8: Decent Work and Economic Growth](https://ju.ion.bd/goals/decent-work-and-economic-growth)
- [SDG 9: Industry, Innovation and Infrastructure](https://ju.ion.bd/goals/industry-innovation-and-infrastructure)
- [SDG 10: Reducing Inequality](https://ju.ion.bd/goals/reduced-inequalities)
- [SDG 11: Sustainable Cities and Communities](https://ju.ion.bd/goals/sustainable-cities-and-communities)
- [SDG 12: Responsible Consumption and Production](https://ju.ion.bd/goals/responsible-consumption-and-production)
- [SDG 13: Climate Action](https://ju.ion.bd/goals/climate-action)
- [SDG 14: Life Below Water](https://ju.ion.bd/goals/life-below-water)
- [SDG 15: Life On Land](https://ju.ion.bd/goals/life-on-land)
- [SDG 16: Peace, Justice, and Strong Institutions](https://ju.ion.bd/goals/peace-justice-and-strong-institutions)
- [SDG 17: Partnerships for the Goals](https://ju.ion.bd/goals/partnerships-for-the-goals)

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

# Run the automated test suite (47 feature tests)
php artisan test

# Format code with Laravel Pint
vendor/bin/pint --format agent
```
