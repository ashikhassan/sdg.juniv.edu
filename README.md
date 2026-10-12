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

## 3. Activity, Tags & Evidence Architecture

### Unified Activity / Programs (`activities`)
Every `Activity` record uses a 10-character random short UUID string as its primary key (e.g., `a9f3b1c8e2`).

### Form Layout & Sequence
The activity creation and edit forms are organized into an intuitive dual-column layout:
- **Left Column**:
  1. **Activity Title**: Clear title of the initiative or program.
  2. **Intro / Summary**: High-level synopsis for cards and public listings.
  3. **Description**: Rich HTML content powered by the Quill rich text editor.
  4. **Evidence & Detailed Attachments**: Consolidated evidence management with title, type selector (`pdf`, `doc`, `image`, `link`), direct file uploads, quick web link inputs, and single-click removal.
  5. **AI Content & SDG Generator**: Automated generation of Title, Summary, Description, and SDG goals directly from uploaded files (PDF, Word doc, image, or URL).
- **Right Sidebar / Column**:
  1. **Activity Tags**: Thematic tags mapped through a dedicated `tags` table with pre-filled tags and quick-add support.
  2. **Activity Types**: Multi-select event classifications.
  3. **SDG Goals**: 17 UN Sustainable Development Goals selector grid.

### Thematic Tags (`tags` & `activity_tag`)
Activities are classified using a normalized many-to-many tagging schema:
- **Pre-filled Default Tags**:
  - `Biodiversity`
  - `Campus life`
  - `Community`
  - `Education`
  - `Partnerships`
  - `Research`
- **Tables**: `tags` (`id`, `name`, `slug`) & `activity_tag` pivot table (`activity_id`, `tag_id`).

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
3. `publish`: Approved and publicly displayed on the SDG portal.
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
  - Detailed attachment items with individual title labels and file/link inputs.
  - Dynamic "Add Evidence Attachment" and "Remove" triggers.
  - Automatic file size formatting, MIME detection, and type-specific icon indicators.

---

## 4. Security & Authentication: Cloudflare Turnstile

Both user login (`/login`) and public registration (`/register`) are safeguarded against automated bot attacks using Cloudflare Turnstile:
- **Rule**: `App\Rules\TurnstileRule`
- **Service**: `App\Services\TurnstileService` verifying `cf-turnstile-response` against Cloudflare's siteverify endpoint.
- **Environment Keys**:
  - `TURNSTILE_SITE_KEY`
  - `TURNSTILE_SECRET_KEY`
- Automatically disabled during testing environments (`app()->environment('testing')`) to maintain zero-friction automated test runs.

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
- **Model**: `App\Models\ActivityModerationHistory`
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
│   │   │   ├── AuthenticatedSessionController.php # Login / Logout with audit logging & Turnstile
│   │   │   ├── DashboardController.php           # Real metrics, SDG breakdown & university activities
│   │   │   ├── FrontendController.php            # Public homepage, SDG subpages & dynamic explorer
│   │   │   ├── RegisteredUserController.php      # User registration with Turnstile & audit
│   │   │   ├── SettingController.php             # AI provider configuration & API keys
│   │   │   └── UserController.php                # Admin User CRUD, status & audit logging
│   │   └── Requests/
│   │       ├── Auth/
│   │       │   └── LoginRequest.php              # Authentication request with Cloudflare Turnstile
│   │       ├── StoreActivityRequest.php          # Multi-attachment validation for store
│   │       ├── UpdateActivityRequest.php         # Multi-attachment validation & deletion
│   │       ├── StoreUserRequest.php              # User creation validation
│   │       └── UpdateUserRequest.php             # User update validation
│   ├── Rules/
│   │   └── TurnstileRule.php                     # Cloudflare Turnstile CAPTCHA validator
│   ├── Models/
│   │   ├── Activity.php                          # Activity model (10-char short UUID primary key)
│   │   ├── ActivityAttachment.php                # Separate attachments & evidence model
│   │   ├── ActivityModerationHistory.php         # Historical review notes & comments
│   │   ├── AuditLog.php                          # System audit trail model
│   │   ├── Setting.php                           # Application & AI Provider credential store
│   │   ├── Tag.php                               # Thematic tag model with predefined seeders
│   │   └── User.php                              # User model with Spatie HasRoles & status helpers
│   ├── Services/
│   │   ├── AiService.php                         # Multi-provider AI classification & generation
│   │   ├── DocumentContentExtractor.php          # Text extraction from PDF, Word (.docx/.doc), images & URLs
│   │   └── TurnstileService.php                  # Cloudflare Turnstile challenge verification
│   └── Support/
│       └── SdgGoals.php                          # 17 UN SDG Catalogue, pillars, lead departments, targets & heuristics
├── database/
│   ├── factories/
│   │   ├── ActivityFactory.php
│   │   ├── ActivityAttachmentFactory.php
│   │   └── UserFactory.php
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php             # Users table with status, resets & sessions
│   │   ├── 0001_01_01_000001_create_cache_table.php
│   │   ├── 0001_01_01_000002_create_jobs_table.php
│   │   ├── 2026_10_11_105034_create_permission_tables.php       # Spatie permissions
│   │   ├── 2026_10_11_110000_create_activities_table.php       # Core activities table (UUID, types, SDGs, intro)
│   │   ├── 2026_10_11_110426_create_activity_attachments_table.php # Attachments & evidence table
│   │   ├── 2026_10_11_112559_create_activity_moderation_histories_table.php # Moderation notes & decisions
│   │   ├── 2026_10_11_112600_create_audit_logs_table.php        # Audit trail table
│   │   ├── 2026_10_11_114405_create_settings_table.php          # Settings key-value store
│   │   └── 2026_10_12_063202_create_tags_table.php              # Dedicated tags and activity_tag pivot table
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── RoleAndPermissionSeeder.php           # Seeds roles, permissions, and demo users
│       └── ActivitySeeder.php                    # Seeds initial activities, tags & attachments
├── resources/views/
│   ├── admin/
│   │   ├── master.blade.php                      # AdminLTE 4 layout wrapper with global search
│   │   ├── aside.blade.php                       # Admin sidebar navigation
│   │   ├── dashboard.blade.php                   # Real metrics & SDG breakdown
│   │   ├── login.blade.php                       # Authentication login page with Turnstile
│   │   ├── register.blade.php                    # Public registration page with Turnstile
│   │   ├── activity/
│   │   │   ├── index.blade.php                   # Activities index with SDG/Tag filters & search
│   │   │   ├── create.blade.php                  # Dual-column activity form with Quill editor & AI
│   │   │   ├── edit.blade.php                    # Dual-column activity edit form
│   │   │   ├── show.blade.php                    # Activity details with SDG badges, attachments & notes
│   │   │   └── partials/
│   │   │       ├── sdg-selector.blade.php        # 17-SDG selector grid
│   │   │       └── ai-generator-modal.blade.php  # Multi-format document AI generator modal
│   │   ├── audit/
│   │   │   └── index.blade.php                   # Audit trail logs listing & payload modal
│   │   ├── settings/
│   │   │   └── index.blade.php                   # Admin AI Model & Credential setup
│   │   └── users/
│   │       ├── index.blade.php                   # User list with roles and statuses
│   │       ├── create.blade.php                  # Admin create user
│   │       └── edit.blade.php                    # Admin edit user & assign roles
│   └── frontend/
│       ├── layouts/
│       │   └── app.blade.php                     # Master layout (top accreditation, nav, footer & mobile nav)
│       ├── index.blade.php                       # Responsive Homepage (JU Sustainability Matrix, 17 SDGs, Initiatives)
│       ├── goal.blade.php                        # SDG Goal Subpage (Targets & Compliance Grid, Research, Symposia)
│       ├── activities.blade.php                  # Dynamic Activity Explorer (SDGs-wise, Tag-wise, Event Type-wise)
│       └── activity-show.blade.php               # Public Activity Dossier with verified attachments
├── routes/
│   └── web.php                                   # Public frontend, auth, activities, moderation, users & audit routes
└── tests/
    └── Feature/
        ├── ActivityCrudTest.php                  # Tests activity CRUD, multi-attachments, search & validation
        ├── ActivityModerationTest.php            # Tests moderation workflows and note history
        ├── ActivitySdgAndAiTest.php              # Tests SDG tagging, AI suggestion endpoint & Settings
        ├── AuditTrailTest.php                    # Tests audit logs across all admin/user actions
        ├── AuthenticationTest.php
        ├── DashboardTest.php                     # Tests real dashboard metrics and SDG breakdown
        ├── FrontendPortalTest.php                # Tests public homepage, goal subpages, dynamic filters & dossiers
        └── UserManagementTest.php                # Tests admin user management
```

---

## 7. Public Jahangirnagar University SDG Portal Frontend

The public portal brings institutional sustainability research, campus conservation, and regional community outreach to life:

### 1. Responsive Homepage (`/`)
- **Top Accreditation Bar**: Savar, Dhaka geolocation, UN 2030 Agenda Accord accreditation badge, and bilingual EN/বাংলা language toggle.
- **JU Sustainability Matrix**: Live telemetry strip displaying 4 key audited numbers:
  - Active Goals: `17 / 17`
  - Research Projects: `140+`
  - Community Initiatives: `85+`
  - Lives Impacted: `25,000+`
  - Campus Wetland Sanctuary Status (home to over 206 migratory bird species across the 697-acre eco-campus).
- **The 17 Sustainable Development Goals Interactive Matrix**:
  - Pillar category tabs (*All 17 Goals*, *Social (People)*, *Environment (Planet)*, *Economic (Prosperity)*, *Peace & Partnerships*) with real-time client-side filtering.
  - 17 official UN SDG cards rendered with their official UN hex colors, Bootstrap Icons, live project counters, lead departments, and direct navigation links.
- **Strategic University Initiatives**: 3-column card grid with dual-tag pills (e.g. `SDG 14 & 15`, `Eco-Campus`), department lead tags, summary abstracts, and *"Read Dossier"* links.
- **Peer-Reviewed SDG Research**: Academic repository card grid with DOI identifiers, download indicators, and citation counts.
- **Mobile Bottom Navigation Bar**: Fixed bottom navigation on handheld devices (`SDG Matrix`, `Initiatives`, `Research`, `Portal`) replicating native app experiences.

### 2. Responsive SDG Goal Subpages (`/goals/{id}` & `/sdg/{id}`)
- **Hero Banner**: Deep maroon hero banner featuring the large SDG badge with official color branding, UN 2030 headline statement, administering departments, and quick-action buttons.
- **Institutional Metrics Strip**: 4-column metric telemetry (e.g. *Graduation Employability 98%*, *Scholarships Awarded 3,200+*, *Active Initiatives*, *Research Papers*).
- **Sticky Subpage Navigation Pills**: In-page navigation tabs jumping directly to:
  1. *Institutional Targets & Compliance Grid*
  2. *Featured Programs & Community Interventions*
  3. *Scholarly Repository & Papers*
  4. *Workshops & Symposia*
  5. *Annual Audit & Downloads*
- **Institutional Targets & Compliance Grid**: 2x2 grid tracking progress against UN & UNESCO targets (e.g. *Target 4.1*, *Target 4.3*, *Target 4.5*, *Target 4.7*) with achievement progress bars, status badges, and accountable university bodies.
- **Official Audit Release Download Box**: Authenticated audit box with verification hash, PDF page count, and download trigger.

### 3. Dynamic Activity Explorer (`/initiatives`)
Dynamic, searchable explorer allowing visitors to filter all published university initiatives across 3 simultaneous dimensions:
- **SDG-wise Filter**: Horizontal pills for all 17 SDGs with live counter badges showing how many initiatives match each goal.
- **Tag-wise Filter**: Thematic tags (`Biodiversity`, `Campus life`, `Community`, `Education`, `Partnerships`, `Research`) with instant selection and reset.
- **Activity / Event Type-wise Filter**: Dropdown and chips covering `workshops`, `seminars`, `conferences`, `training programs`, `symposiums`, `fairs`, `community engagement`, and `research activities`.
- **Keyword Search**: Real-time keyword filter across activity titles, intros, and descriptions.
- **Active Filter Badges**: Dynamic dismissible badges showing active filters with a one-click *"Clear all"* reset.

### 4. Public Activity Dossier (`/initiatives/{activity}`)
Dedicated public show view presenting:
- Title, intro summary, and formatted rich description.
- SDG alignment badges and thematic tag pills.
- Verified Evidence & Attachments with downloadable files (`pdf`, `doc`, `image`) and validated external web links.
- Departmental contact info and related SDG initiatives.

---

## 8. Sustainable Development Goals (SDGs 1 – 17) & AI Classification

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
Admin users can select and configure the active AI provider for automated SDG suggestions and document extraction:
- **Google Gemini**: Gemini 1.5 Flash / Pro
- **OpenAI**: GPT-4o / GPT-4o-mini
- **Anthropic Claude**: Claude 3.5 Sonnet / Haiku
- **Local LLM**: Ollama (`http://127.0.0.1:11434`, e.g., `llama3.2`, `mistral`)
- **Heuristic Fallback**: Intelligent keyword extraction is automatically used if credentials are not configured or external APIs are unreachable.

---

## 9. Development & Testing Commands

```bash
# Run migrations & seed database with roles, tags, and pre-seeded accounts
php artisan migrate:fresh --seed

# Run the automated test suite (69 feature tests covering admin & frontend)
php artisan test

# Format code with Laravel Pint
vendor/bin/pint --format agent
```
