# Changelog
All notable changes to the VARS project are documented in this file.

## [2.2.0] - 2026-11-15
### Added
- **Real-Time Live Digital Clock & Date Widget in Navigation Bar**:
  - Embedded a styled digital clock in the center of the top navigation bar matching the design aesthetic in the reference specification.
  - Displays large bold digits for hours and minutes, accompanied by seconds and AM/PM indicators.
  - Displays full localized date format (e.g. `Sunday, November 15, 2026`).
  - Implemented 1-second interval live updates via Alpine.js with `tabular-nums` zero-jitter formatting and initial server-side fallback rendering to prevent flash of unstyled content.
  - Styled with a clean, borderless layout directly on the navigation bar background.

### Changed
- **Removed Automatic Personnel Seeding on Refresh & Cleared Personnel Records**:
  - Removed the automatic seed execution block from `ensureSchema()` in `db.php` that was re-inserting dummy personnel records when the directory had fewer than 5 rows.
  - Removed dummy seed `INSERT` queries from `migrations/002_authoritative_personnel_schema.sql`.
  - Cleared all personnel records from MySQL `personnel` table so the table remains clean and under full manual/administrative control without unexpected auto-population on browser refresh.
- **Removed Unused Database Fields (Migration 004)**:
  - Created and executed `migrations/004_remove_unused_fields.sql`.
  - Safely dropped `authority_ref` and `authority_designation` columns from the `inter_camp_movements` table.
  - Streamlined `movement_service.php` insertion queries, audit logs, and frontend movement data bindings to eliminate all obsolete fields.
- **Removed Signal / Authority Ref Input from Origin OUT Modal**:
  - Removed "SIGNAL / AUTHORITY REF" input field and binding from the Authorizing Officer details block in the Origin OUT dispatch modal.
  - Adjusted Authorizing Officer Details grid layout to 3 balanced columns: Officer Rank, Officer Service No, and Officer Full Name.
- **Fixed Sidebar Navigation "Inter-Camp Movements" Layout & Unnecessary Space**:
  - Eliminated text wrapping and extra vertical space by applying `whitespace-nowrap` to "Inter-Camp Movements" and companion sidebar buttons.
  - Expanded sidebar width from `w-64` to `w-72` for optimal layout spacing and single-line badge presentation.
- **Removed Remarks Field from Origin OUT Dispatch Modal**:
  - Removed "Gate Remarks" / "Remarks" input field and associated state (`movementForm.remarks`) from the Origin OUT dispatch modal.
  - Movement events cleanly default to standardized audit logs when dispatching without requiring policemen to enter manual remarks.
- **Removed "Add Visitor" Function from System**:
  - Removed `+ Add Visitor` button from header and navigation.
  - Removed the Add Visitor modal (`modal === 'add'`) and client-side `submitAddVisitor()` AJAX method.
  - Removed `'add_visitor'` action from `security.php` allowed actions.
  - Default dashboard view shifted to `activeTab = 'movements'`.
- **Database Removal of Legacy Visitors Table**:
  - Created and executed `migrations/003_remove_visitors_module.sql` with `DROP TABLE IF EXISTS visitors;`.
  - Removed legacy `visitors` table definition from `database.sql`.
  - Guarded database table checks and query references in `db.php` and `dashboard.php` so the application runs completely error-free without `visitors`.

## [2.1.0] - 2026-11-15
### Added
- **Service Number-Based Identification & Registration**:
  - Serviceman registration process simplified: policemen only need to enter the Service Number (`svs_no`).
  - Automatic retrieval of authoritative personnel data: Rank, Full Name, Section / Trade, and Parent Camp.
  - Strict read-only presentation of personnel details: manual modifications by policemen are completely prevented.
  - Validates service numbers against authoritative master personnel database (`personnel`), rejecting unverified records with clear error messaging.
- **SLAF Commissioned Officer Ranks Selection**:
  - Authorizing officer rank field converted from free-text to dropdown `<select>` loaded with official Sri Lanka Air Force Commissioned Officer ranks (`Plt Off`, `Fg Off`, `Flt Lt`, `Sqn Ldr`, `Wg Cdr`, `Gp Capt`, `Air Cdre`, `AVM`, `Air Mshl`, `ACM`).
  - Applied to both Origin OUT movement registration modal and Temporary Accommodation extension modal.
- **Predefined Movement Reasons**:
  - Predefined options for movement reasons (Official Duty, Transit, Court Martial Witness, Medical Examination, Training, Sports/Parade, Technical Support, Administrative Clearance) plus free-text specific details.
- **Automatic Operator Camp Identification**:
  - Transaction origin camp automatically locked to the operator's authenticated station session.
  - Manual tampering or origin changes by operators strictly prevented.
- **Presence & Duplicate Prevention Guards**:
  - Server-side guard prevents OUT transactions without valid current presence at the relevant camp.
  - Multi-movement conflict guard prevents simultaneous overlapping journeys for the same serviceman.
  - 60-second duplicate transaction throttle prevents accidental rapid resubmissions.
- **Database Enhancements**:
  - Created `migrations/002_authoritative_personnel_schema.sql`.
  - Added `section_trade` column to `personnel` and `inter_camp_movements`.
  - Added `movement_reason` column to `inter_camp_movements`.
  - Auto-seeded 17 authoritative SLAF personnel across diverse trades and parent bases.

## [2.0.0] - 2026-11-13
### Added
- **Inter-Camp Personnel Movement Tracking**:
  - Implemented 5-stage movement lifecycle (Origin OUT &rarr; Destination IN &rarr; Temporary Accommodation &rarr; Destination OUT &rarr; Origin Return IN).
  - Added unique movement reference generator (`MOV-YYYYMMDD-XXXXX`).
  - Added `inter_camp_movements` and `movement_events` relational tables.
- **24-Hour Temporary Accommodation Module**:
  - Implemented 24-hour default temporary accommodation activated on Host Base IN.
  - Added dynamic status calculation (`ACTIVE`, `EXPIRING_SOON`, `EXPIRED`, `EXTENDED`, `CLOSED`).
  - Implemented authorized accommodation extension with audit history in `accommodation_extensions`.
- **Personnel Master Directory**:
  - Added `personnel` master table with fast lookup by Service Number.
  - Added real-time AJAX auto-fill of personnel details at Origin OUT gate.
- **Personnel & Movement Inquiry**:
  - Added dedicated multi-parameter search tab (`activeTab = 'inquiry'`).
  - Added chronological journey timeline modal (`modal = 'movementTimeline'`).
- **Audit Logging**:
  - Added append-only `audit_logs` table tracking user actions, IP addresses, timestamps, and before/after details.
  - Added dedicated Audit Trail dashboard tab for Administrators and OC Provost.
- **Migration & Automation**:
  - Created `migrations/001_inter_camp_movements_schema.sql`.
  - Added automatic schema verification and migration trigger to `ensureSchema()` in `db.php`.
- **Security Enhancements**:
  - Expanded `ALLOWED_ACTIONS` in `security.php` for movement actions.
  - Added `require_camp_access()` and `has_camp_access()` guards to enforce camp boundary integrity on all operations.

### Changed
- Preserved existing `visitors`, `users`, and `locations` database tables with zero data loss or breaking changes.
- Extended `users.role` ENUM backward-compatibly (`admin`, `camp_admin`, `user`, `oc_provost`, `stakeholder`).
- Enhanced `dashboard.php` with new tabs while preserving the visual identity, Tailwind styling, and dark mode palette.

### Fixed
- Fixed MySQL 8.0+ reserved keyword collision on `rank` column by ensuring backtick escaping (`` `rank` ``) across all DDL and DML queries.

