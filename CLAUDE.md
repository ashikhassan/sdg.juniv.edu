<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Tools

- Laravel Boost is an MCP server with tools designed specifically for this application. Prefer Boost tools over manual alternatives like shell commands or file reads.
- Use `database-query` to run read-only queries against the database instead of writing raw SQL in tinker.
- Use `database-schema` to inspect table structure before writing migrations or models.
- Use `get-absolute-url` to resolve the correct scheme, domain, and port for project URLs. Always use this before sharing a URL with the user.
- Use `browser-logs` to read browser logs, errors, and exceptions. Only recent logs are useful, ignore old entries.

## Searching Documentation (IMPORTANT)

- Use `search-docs` before changes that depend on Laravel ecosystem APIs, behavior, configuration, or version-specific syntax. Skip it for copy-only edits and other changes where package documentation is irrelevant. Reuse sufficient results already in context instead of searching again.
- Pass a `packages` array to scope results when you know which packages are relevant.
- Use multiple broad, topic-based queries: `['rate limiting', 'routing rate limiting', 'routing']`. Expect the most relevant results first.
- Do not add package names to queries because package info is already shared. Use `test resource table`, not `filament 4 test resource table`.

### Search Syntax

1. Use words for auto-stemmed AND logic: `rate limit` matches both "rate" AND "limit".
2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
3. Combine words and phrases for mixed queries: `middleware "rate limit"`.
4. Use multiple queries for OR logic: `queries=["authentication", "middleware"]`.

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== herd rules ===

# Laravel Herd

- The application is served by Laravel Herd at `https?://[kebab-case-project-dir].test`. Use the `get-absolute-url` tool to generate valid URLs. Never run commands to serve the site. It is always available.
- Use the `herd` CLI to manage services, PHP versions, and sites (e.g. `herd sites`, `herd services:start <service>`, `herd php:list`). Run `herd list` to discover all available commands.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== phpunit/core rules ===

# PHPUnit

- This project uses PHPUnit. Create tests with `php artisan make:test --phpunit {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/phpunit` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>

# Project Documentation: Jahangirnagar University SDG Portal (`sdg.juniv.edu`)

## 1. Project Overview & Process
The SDG Portal is an administrative and reporting system for Jahangirnagar University to document, track, and publish activities and evidence supporting the Sustainable Development Goals (SDGs).

### Core Workflows:
1. **User Registration & Activation**:
   - New contributors register at `/register`.
   - Accounts are created with `status = pending` and assigned the `user` role.
   - Pending users cannot log in until an `admin` reviews and activates the account via `/users`.
2. **Activity Submission**:
   - Registered and active users create activities with titles, descriptions, multiple activity types, and multiple attachments (PDF, DOC/DOCX, images, web links).
   - Activities are identified by a 10-character random short UUID string (e.g. `k8s2m9x4q1`).
   - Regular user submissions default to `pending` status.
3. **Moderation & Step-Back**:
   - `admin` and `moderator` review pending submissions.
   - Moderation actions:
     - `publish`: Activity is approved and publicly visible.
     - `under review`: Activity is currently being evaluated.
     - `need connection`: Step back with moderation comments requesting additional evidence or clarifications from author.
     - `reject`: Rejected with moderation explanation.
   - Authors can revise and resubmit activities returned with `need connection` or `reject`.

---

## 2. Roles, Permissions & Accounts

### Roles:
- `admin`: Complete administrative oversight over users, activities, and moderation.
- `moderator`: Responsible for reviewing, stepping back, publishing, and editing activities.
- `user`: Faculty and researchers who submit activities and evidence.

### Permissions:
- `manage users`: Full CRUD and status management on users (`/users`).
- `moderate activities`: Review submissions, set statuses, leave moderation feedback.
- `publish activities`: Authorize and publish approved activities.
- `create activities`: Submit new activities with evidence attachments.
- `edit activities`: Modify activities (own activities for users; any activity for moderators/admins).
- `delete activities`: Delete activities (own activities for users; any activity for admins).

### Role-Permission Matrix:
| Permission | Admin | Moderator | User |
| :--- | :---: | :---: | :---: |
| `manage users` | :white_check_mark: | :x: | :x: |
| `moderate activities` | :white_check_mark: | :white_check_mark: | :x: |
| `publish activities` | :white_check_mark: | :white_check_mark: | :x: |
| `create activities` | :white_check_mark: | :white_check_mark: | :white_check_mark: |
| `edit activities` | :white_check_mark: | :white_check_mark: | :x: (can edit own) |
| `delete activities` | :white_check_mark: | :x: | :x: (can delete own) |

### Pre-Seeded Accounts:
*All pre-seeded accounts use default password:* `password`

| Account | Email | Role | Status | Description |
| :--- | :--- | :--- | :--- | :--- |
| **Admin** | `admin@juniv.edu` | `admin` | `active` | System Administrator with full control |
| **Moderator** | `moderator@juniv.edu` | `moderator` | `active` | Sustainability Moderator for review & publishing |
| **User** | `user@juniv.edu` | `user` | `active` | Active Faculty Contributor |
| **Pending User** | `pending@juniv.edu` | `user` | `pending` | Newly registered user awaiting admin approval |

---

## 3. Evidence & Attachments Architecture

Each activity can have multiple attachments stored in a dedicated table `activity_attachments`:

- **Table**: `activity_attachments`
  - `id`: Auto-incrementing primary key.
  - `activity_id`: Foreign key string(36) referencing `activities(id)` with `cascadeOnDelete()`.
  - `type`: Enum string representing attachment type (`pdf`, `doc`, `link`, `image`).
  - `title`: Display title or original file name.
  - `url`: Web link URL (when `type = 'link'`).
  - `file_path`: Storage path under `storage/app/public/activities/attachments` (when file uploaded).
  - `file_name`: Original client file name.
  - `file_size`: File size in bytes.
  - `mime_type`: Content MIME type.
  - `created_at`, `updated_at`: Timestamps.

### Attachment Types:
1. `pdf`: PDF documents (proceedings, certificates, brochures).
2. `doc`: Word documents (`.doc`, `.docx`).
3. `image`: Visual evidence (`.jpg`, `.jpeg`, `.png`, `.webp`, `.gif`).
4. `link`: External references, web URLs, publications, drive links.

### Model Relationships:
- `Activity::attachments()`: `hasMany(ActivityAttachment::class, 'activity_id')`
- `ActivityAttachment::activity()`: `belongsTo(Activity::class, 'activity_id')`

---

## 4. Moderation Note History & Activity Audit Trail

### Moderation Note History
All review comments, step-back messages, and status decisions are preserved chronologically in `activity_moderation_histories`:
- **Table**: `activity_moderation_histories`
  - `id`: Auto-incrementing primary key.
  - `activity_id`: Foreign key string(36) referencing `activities(id)` with `cascadeOnDelete()`.
  - `user_id`: Foreign key referencing `users(id)` (reviewer/author) with `nullOnDelete()`.
  - `status`: Target status (`pending`, `under review`, `publish`, `reject`, `need connection`).
  - `comment`: Full text feedback or correction instructions.
  - `action`: Semantic action descriptor (`submitted`, `reviewed`, `stepped_back`, `approved`, `rejected`, `resubmitted`, `updated`).
  - `created_at`, `updated_at`: Timestamps.
- **Model**: `App\Models\ActivityModerationHistory` (with backward-compatible alias `EventModerationHistory`)
- **UI Integration**:
  - `resources/views/admin/activity/index.blade.php`: Pill button on each activity displaying review note count; clicking opens `#noteHistoryModal{{ $activity->id }}`.
  - `resources/views/admin/activity/index.blade.php` (Moderation Modal): Embeds previous review history so moderators can view past conversation before submitting new feedback.
  - `resources/views/admin/activity/show.blade.php`: Full review notes timeline card.

### System Activity Audit Trail
All admin and user actions are logged in `audit_logs` for accountability, traceability, and compliance:
- **Table**: `audit_logs`
  - `id`: Auto-incrementing primary key.
  - `user_id`: Actor user ID (foreign key to `users(id)` with `nullOnDelete()`).
  - `action`: Indexed action tag (`login`, `logout`, `user_registered`, `activity_created`, `activity_updated`, `activity_moderated`, `activity_deleted`, `user_created`, `user_updated`, `user_status_changed`, `user_deleted`).
  - `description`: Plain English summary of the operation.
  - `subject_type`, `subject_id`: Polymorphic reference to affected model (Activity UUID or User ID).
  - `properties`: JSON payload containing old vs new values or metadata.
  - `ip_address`: Client IP address.
  - `user_agent`: Client browser/device user agent.
- **Model**: `App\Models\AuditLog` with `AuditLog::record(...)` helper.
- **Dashboard Interface**: Accessible to admins and moderators at `/audit-logs` (`resources/views/admin/audit/index.blade.php`) with filters by action, user, keyword search, and JSON payload inspection.

---

## 5. Project Directory Structure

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
│   │   ├── Activity.php                          # Activity model (10-char short UUID, activity_types, sdg_goals JSON)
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
│   │   ├── 2026_10_11_110426_create_event_attachments_table.php # Attachments table
│   │   ├── 2026_10_11_112559_create_event_moderation_histories_table.php # Note history
│   │   ├── 2026_10_11_112600_create_audit_logs_table.php # Audit trail table
│   │   ├── 2026_10_11_114404_add_sdg_goals_to_events_table.php # sdg_goals JSON column
│   │   ├── 2026_10_11_114405_create_settings_table.php # settings key-value store
│   │   └── 2026_10_11_123711_rename_events_to_activities_tables.php # Table, column, foreign key rename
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
│       │   └── index.blade.php                   # Admin AI Model & Credential setup (Gemini, OpenAI, Claude, Local LLM)
│       └── users/
│           ├── index.blade.php                   # User list with roles and statuses
│           ├── create.blade.php                  # Admin create user
│           └── edit.blade.php                    # Admin edit user & assign roles
├── routes/
│   └── web.php                                   # Auth, activity, moderation, user, audit & settings routes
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



