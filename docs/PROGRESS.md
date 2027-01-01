# 2027-01-01 ? Phase 0 under review

Scanned 1030 files. 184 books, 810 tabs, 260145 formula cells, 300 formula-bearing sheets. 166 candidate targets of 9770 populated columns. Other columns require business mapping. Pending OCR, role verification, version decisions and schema approval. No migration, application change or import. Prior implementation claims below were not retested.

# Satyam Metals ERP — Progress Tracker

## Historical claim, unverified: All Core Phases (Phases 0–13) Implemented & Tested

### Completed
- **Phase 0 Source Analysis (2026-12-31)**: Recursively inventoried `C:\satyam` (752 non-backup files + 278 CFR backup files) and documented all 9 Phase 0 files in `docs/`.
- **Phase 1 Foundation (2026-12-31)**: Plants, Departments, Roles & Permissions, Settings, Audit Logs (`2026_12_31_000001_create_erp_foundation_tables.php`, `FoundationSeeder`, `FoundationController`), unified in `?area=Team` (`plant.css` + `modules.css`) design.
- **Phases 2–13 Operations, Masters, Import, Stock, Foundry, Machining, Quality & Analytics (2026-12-31)**:
  - Migration: `2026_12_31_000002_create_erp_operations_tables.php` (`erp_items`, `erp_customer_aliases`, `erp_machines`, `erp_instruments`, `erp_defect_types`, `erp_stock_movements`, `erp_heat_records`, `erp_job_cards`, `erp_rejections`, `erp_import_batches`).
  - Seeder: `MasterSeeder` (15 `SMR/QC/09` defect codes, `VTL-01..04`, `CNC-01`, `IND-01`, `CUP-01`).
  - Services & Controllers: `ExcelImportService` (`.xlsx` & `.csv`), `OperationsController`, `RegisterExport` & `SimplePdf` (Invoice PDF, `SMR HR 05` Leave PDF, `SMR/QC/08` CAPA PDF, CSV/PDF/ZIP exports).
  - Tests: **29 tests, 618 assertions passed** (`FoundationTest`, `OperationsErpTest`, `ExportAndPdfTest`, `InvoiceTest`, `RegisterTest`, etc.).

## 2027-01-01 Foundation development resumed

Development authorized after preliminary review. Source 986 pp 14–17 and source 988 motivate access and department fields. Active accounts, optional assignments and ten-result lookup are implementation choices. Existing MySQL migrations through 2026_12_31_000003 were marked Ran. No schema changes or source imports.

Added app/Http/Middleware/EnsureActiveUser.php, app/Http/Requests/TeamAssignmentRequest.php and resources/views/workspace-tools.blade.php. Updated bootstrap/app.php, routes/web.php, TeamController, RegisterController, plant.blade.php, public/plant.css and tests/Feature/FoundationTest.php. GET /workspace/lookup uses existing register access filters. Team mutations and their audit records share a transaction. Login success and failed authentication attempts are logged without credentials.

Verification via vendor/bin/phpunit --no-progress on isolated SQLite passed 33 tests with 661 assertions. Chrome tested Team creation screen, plant-dependent options and alerts at widths 320, 390, 768, 1024 and 1440. MySQL end-to-end and cross-plant transaction isolation remain pending. Assignment alone does not restrict existing registers by plant. Next review plant ownership for historical records, role mapping and approval authority before enabling scoped transactions.

## 2027-01-01 Register integration

Sources in phase0-files.json include 610 KIPRA, 613 INDUCTION, 614 ITEM SHEET, 617 rejection sheet 1, 590 CAPA and 988 leave. Proposed relationships and limits are developer choices pending user acceptance. No automatic 1.5 multiplier.

Created PlantScope, RegisterFlow, ProductionPlan model and controller, modules/ProductionPlan and flow-fields views, routes/modules/production-plans.php and PlantScopeTest and RegisterFlowTest. Changed RegisterController, OperationsController, DocumentController, RegisterEntry, OrderPlanner, RegisterExport, web routes, registers config, sidebar, plant view and icons, module CSS, stock ledger and operations test. MySQL migrations 2027_01_01_092217 and 092417 add nullable plant_id, source_id and order_group on entries. Existing rows remain unassigned. No ownership backfill or historical import.

Admin has global register visibility. Other accounts read their assigned plant or the unassigned pool if unassigned. Advanced Operations screens require an active assigned plant for Operations. Products and customers from shared domain master tables remain shared. Assign plants before enabling staff. Unassigned visibility and shared masters need management review. Cross-plant login and ledger policies are not certified.

One new PO can generate multiple individually tracked register rows in one transaction. Each has an independent reference, status and order demand. Links are optional. Linked dispatch and receipt totals cannot exceed source quantity. Linked progress uses visible child records only. Stage transfer posts two stock ledger records atomically. Generic register stock and the advanced stock ledger remain distinct. Avoid posting a movement twice. No automatic shipment posting, grouped invoice conversion, payroll or approval policy changes.

Verification using vendor/bin/phpunit --no-progress on isolated SQLite passed 35 tests and 722 assertions. Chrome created a two-part order and a linked plan. No horizontal page overflow observed at 320, 390, 768, 1024 or 1440 pixels. Next verify MySQL concurrency, ownership reconciliation, order group lifecycle, approval authority and integrated stock posting before production use.

## 2027-01-01 Dispatch and leave

Source references F610 KIPRA Q4, F614 ITEM SHEET, F986 page 12 and F988. New linked Dispatch creates one Stock Out for the saved SKU and plant in the same transaction. Edit and soft deletion synchronize the generated row and history. Requires corresponding Stock Out rights. Manual and pre-existing dispatches retain their original workflow. Demand now deducts partial dispatch quantities. No postings to the separate advanced ledger. Do not duplicate the issue manually. Independent manual issues without source links cannot be deduplicated automatically.

Leave uses a unique active employee profile for form defaults. Existing HR/Admin decisions now retain actor, time, optional remarks and audit event. No new approval levels or payroll rules. No DDL. New app/Services/DispatchStock.php. Updated RegisterController, User, RegisterFlow, OrderPlanner, RegisterExport, routes/web.php, plant, flow-fields and document views and RegisterFlowTest and LeaveNotificationTest.

35 SQLite tests passed, 739 assertions. Chrome verified linked dispatch creation, generated issue controls and leave form on an isolated test server. MySQL concurrent posting, payroll policy, role-specific release authority and legacy reconciliation remain pending.
