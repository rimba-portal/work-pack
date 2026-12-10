# Rimba Work-Pack (`rimba/work-pack`)

**Rimba Work-Pack** is a **Laravel 13**, **FilamentPHP v5**, and **Spatie Permission v8** Rimba add-on for creating, managing, and executing standardized **Work Instructions (WIs)** across all organizational functions—**Operations & Production**, **Technical & Specialist**, and **Corporate & Administrative**.

It combines **centralized reusable libraries** (for Safety/Compliance Prerequisites and Standard Procedure Steps) with an **immutable JSON-Schema Form Builder**, **role-based governance via Spatie Permission v8**, and an **interactive Worker Execution Wizard**.

---

## Package Overview

```mermaid
flowchart TD
    Author["Author"] --> Wizard["4-step authoring wizard"]
    Prereqs["Prerequisite library"] -->|Snapshot selections| Wizard
    Steps["Procedure step library"] -->|Snapshot selections| Wizard
    Pictures["Picture database"] -->|Visual references| Prereqs
    Pictures -->|Visual references| Steps
    Wizard -->|Document control, prerequisites, procedure, quality| Draft["Draft work instruction"]
    Draft -->|Publish| Published["Published instruction and version"]
    Published -->|Create revision| Draft
    Published -->|Saved metadata and form schema| Execution["3-step execution wizard"]
    Worker["Authorized worker"] --> Execution
    Execution --> Checks["Prerequisite checks"]
    Checks --> Procedure["Procedure responses and evidence"]
    Procedure --> Signoff["Result and digital sign-off"]
    Signoff --> Record["Versioned execution record"]
    Permissions["Spatie permissions and policies"] -.-> Wizard
    Permissions -.-> Execution
```

Library selections are copied into the instruction's metadata and form schema, so later
library edits do not change saved instructions. Published instructions are immutable;
revisions create a new draft while retaining the original version.

---

## Key Features

*   **Function-Based Organization:** Top-level Filament v5 resource tabs filter Work Instructions by functional domain (`Operations`, `Technical`, `Administrative`) using neutral, audit-ready terminology.
*   **4-Step Authoring Wizard (Filament v5 Schemas):** Guides authors through Document Control, Prerequisites & Safety, Step-by-Step Procedure Building, and Quality & Sign-Off rules.
*   **Reusable Master Libraries:** Authors can search and select existing **Prerequisites** (PPE, Data Privacy, Tools, Hazards) and **Procedure Steps** (Action, Key Points, Visual Reference)—or create new library entries inline via modal forms.
*   **Shared Pictures:** Visual references are selected from `rimba/picture-database`; execution evidence remains an uploaded file.
*   **Version-Locked JSON Snapshots:** Selected library items compile into a version-locked `form_schema` JSON snapshot on save. Editing master library items later never silently alters published Work Instructions or historical execution logs.
*   **Spatie Permission v8 Governance:** Granular permissions control who can manage libraries, author drafts, approve/publish revisions, and execute Work Instructions on the shop floor or at a desk.
*   **Interactive Worker Execution Wizard:** Converts the saved JSON schema at runtime into a live, tablet-friendly Filament v5 Wizard with blocking safety checklists, numeric tolerance validation, photo/screenshot evidence uploads, and digital sign-off.

---

## Requirements

*   PHP `^8.3`
*   Laravel `^13.0`
*   FilamentPHP `^5.0`
*   Spatie Laravel-Permission `^8.0`
*   Rimba Asas `^1.3`
*   Rimba Picture Database `^1.0`

---

## Installation

1. **Install via Composer:**
   ```bash
   composer require rimba/work-pack
   ```

2. **Run migrations:**
   ```bash
   php artisan migrate
   ```
   The package provider loads its migrations directly; no migration publishing is needed.
   The picture-database dependency also loads its own migration.

3. **Seed Default Permissions (Spatie Permission v8):**
   Ensure Spatie's permission migrations have been published and migrated and your `User` model uses `Spatie\Permission\Traits\HasRoles`, then run:
   ```bash
   php artisan work-pack:install-permissions
   ```

4. **Discover the Team resources:**
   Rimba's Team panel discovers `Rimba\WorkPack\Http\UI\Team\Resources` like other
   Rimba packages. Refresh the host's Rimba package-discovery cache after installation:
   ```bash
   php artisan rimba:discover-rimba
   ```
   The authoring and execution pages are available in the Team panel, subject to permissions.

5. **Ensure Storage Link is Active:**
   ```bash
   php artisan storage:link
   ```
   Picture-library references use the picture-database disk, while existing WorkPack
   visual paths and execution evidence continue to use `work-pack.storage_disk`.

---

## Permissions Matrix (Spatie Permission v8)

Running `php artisan work-pack:install-permissions` registers the following default permissions:

| Permission | Description |
| :--- | :--- |
| `work-pack.wi.view` | View Work Instructions and execution logs |
| `work-pack.wi.create` | Author new draft Work Instructions and revisions |
| `work-pack.wi.update` | Edit draft Work Instructions |
| `work-pack.wi.publish` | Approve and publish Work Instructions (locks schema) |
| `work-pack.wi.execute` | Run published Work Instructions and submit execution records |
| `work-pack.library.manage` | Create, edit, and delete master Prerequisites and Procedure Steps |

---

## Configuration (`config/work-pack.php`)

Defaults are merged by the package provider. To override them, create `config/work-pack.php`
in the host application with the desired settings.

```php
return [
    'user_model' => \App\Models\User::class,
    'storage_disk' => env('WORK_PACK_DISK', 'public'),
    'storage_directory' => 'work-pack',
    'enforce_permissions' => true,
    'document_prefixes' => [
        'operations' => 'WI-OPS',
        'technical' => 'WI-TEC',
        'administrative' => 'WI-ADM',
    ],
];
```

---

## License

The MIT License (MIT). Please see `LICENSE` for more information.
