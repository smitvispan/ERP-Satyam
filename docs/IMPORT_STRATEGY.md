# Satyam Metals ERP — Data Migration & Import Strategy

1. **Read-Only Source Rule**: Never modify or overwrite files in `C:\satyam\`. Always import from uploaded copies and record `(source_file, worksheet_name, row_number, import_batch_id)` on imported records.
2. **Exclude Temp & Backup Files**: Skip `~$*.xlsx` lock files and `CFRBACKUP-WNQPYGYH\`.
3. **4-Step Controlled Migration**:
   - **Step 1 (Masters)**: Import `SMD PST 01` (Suppliers), `SMD QC 01–06` (Drawings, Instruments, Jigs), `SMD MNT 01–03` (Machines, Spares), `CUSTOMER DISPATCH PLANNING` (Customers & Part Aliases preserving leading zeros).
   - **Step 2 (Opening Balances)**: Import reconciled balances from `STOCK SHEET.xlsx` (`Foundry`, `M/c Shop`, `RFD`), `2026 STOCK SHEET.xlsx`, and HR-signed Leave Opening Balances.
   - **Step 3 (Active Transactions)**: Import open PO lines (`CUSTOMER DISPATCH PLANNING`), active monthly plan (`PRODUCTION PLAN-DEC- 26.xlsx`), and open complaints (`customer complaint Register-2026.xlsx`).
   - **Step 4 (Historical Archive)**: Keep 2025 complaints, old PDFs, and `hard copy data.pdf` as indexed read-only attachments.
4. **Reconciliation Gate**: After each import batch, compare `Excel Sum` vs `ERP DB Sum` for Stock, Pending PO Qty, Rejection Qty, and Leave Balances before enabling live postings.


## 2027-01-01 evidence review

Quarantine both F613 and F984 pending source election. Identical names and different hashes cannot establish precedence. Block F598 opening, unverified links, unknown revisions and inferred formulas. Stage source hash + sheet + row once. Reconcile F610 Q4, F614 G:J, F617 F:G and F612 plan vs actual by period before sign-off. No files imported.
