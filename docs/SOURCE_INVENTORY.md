# Satyam Metals ERP — Source Document Inventory

**Source Root:** `C:\satyam\` (mapped to `docs/source/satyam/` in the master specification)  
**Inspection Date:** 2026-12-31  
**Total Non-Backup Files:** 752  
**Backup / Unsupported Files (`CFRBACKUP-WNQPYGYH`):** 278 `.cfa` / `.ini` / `.cfrdb` files (50,417,561 bytes) — recorded separately; contents not assumed.

---

## 1. File Type Breakdown (Non-Backup)

| Extension | Count | Primary Usage |
|---|---:|---|
| `.pdf` | 189 | ERP plans, leave form, CAPA reports, drawings (LUBI/BBL), audit reports, HR SOPs |
| `.xlsx` | 150 | Production plans, stock sheets, dispatch, rejection, SMR/SMD registers, complaint CAPAs, machine shop reports |
| `.jpeg` / `.jpg` | 152 | Complaint defect evidence photos, inspection photos |
| `.doc` / `.docx` | 158 | HR policies, leave rules, legal compliance, job descriptions, HR master documents |
| `.xls` | 54 | Legacy HR & Leave registers, KRA/KPI sheets, payroll/PF challans |
| `.ppt` / `.pptx` / `.ppsx` | 19 | Quality/complaint presentations |
| `.png` | 12 | Supporting images |
| `.msg` | 10 | Customer/supplier email snapshots |
| `.txt` / `.rtf` / `.html` / `.zip` / other | 8 | `Satyam-Dashboard.html`, `184TC STATOR BODY.zip`, text notes |

---

## 2. Department-Wise & Folder-Wise Inventory

| Folder / File | Department | Purpose | Data Type | Import / Attachment | Status |
|---|---|---|---|---|---|
| `Satyam-Laravel-ERP-English.pdf` (34 pp) | Management / IT | Complete ERP implementation & permission design | Business Spec | Reference | Confirmed |
| `Satyam-Laravel-ERP-Plan.pdf` (26 pp) | Management / IT | Gujarati ERP implementation & screen plan | Business Spec | Reference | Confirmed |
| `Satyam-Leave-Application.pdf` (1 pp) | HR | `SMR HR 05` Leave Application form layout | Template | Reference / Print | Confirmed |
| `Satyam-Dashboard.html` | Operations | Live client-side workbook dashboard (SheetJS) | UI Reference | Reference | Confirmed |
| `Audit Report.pdf`, `Audit report SA 1 2025.pdf` | QMS / MR | External/surveillance audit reports | Audit Record | Attachment | Confirmed |
| `hard copy data.pdf` (45 pp) | All Depts | 45-page scanned paper forms (`SMR`/`SMD` index) | Scanned Forms | Reference / Attachment | Confirmed |
| `PRODUCTION PLAN-DEC- 26.xlsx` | Planning (PPC) | Root copy of Dec 2026 production plan | Transaction | Check duplicate vs `HIMANSHU ERP DATA` | Duplicate check needed |
| `machine shop Pro. Oct. - 2026.xlsx` | Machine Shop | Daily Day/Night VTL 01-04 & Kadi inward | Transaction | Importable | Confirmed |
| `October 2026\*.xlsx` (3 files) | Machine Shop | `BIRBAL HISAB`, `CNC HISAB`, `VTL HISAB` | Subcontract / Jobwork | Importable | Confirmed |
| `ERP\2. List-OK\4. SMD PST-OK.xlsx` | Purchase & Stores | `SMD PST 01` Vendors, `SMD PST 02` Min Stock | Master | Importable | Confirmed |
| `ERP\2. List-OK\5. SMD QC-OK.XLSX` | Quality | `SMD QC 01-06` (Drawings, Instruments, FMEA, Control Plan, Method Card, Jigs) | Master | Importable | Confirmed |
| `ERP\2. List-OK\6. SMD MNT  OK.xlsx` | Maintenance | `SMD MNT 01-03` (Machines, PM Schedule, Critical Spares) | Master | Importable | Confirmed |
| `ERP\3. Records-OK\1-SMR QMS.xlsx` | QMS / MR | `SMR QMS 01-09` (MRM, DCN, Issue/Withdrawal, KPI, Audit) | Template / Records | Importable | Confirmed |
| `ERP\3. Records-OK\2. SMR HR.xlsx` | HR | `SMR HR 01-05` (Joining, Skill Matrix, Training, Leave) | Template / Records | Importable | Confirmed |
| `ERP\3. Records-OK\3. SMR MKT.xlsx` | Sales & Marketing | `SMR MKT 01-05` (Enquiry, Feasibility, Feedback, Customer Property) | Template / Records | Importable | Confirmed |
| `ERP\3. Records-OK\4. SMR PST.xlsx` | Purchase & Stores | `SMR PST 01-08` (Supplier Reg, Req, PO, Inward, Issue, GRN, Rating, Stock) | Template / Records | Importable | Confirmed |
| `ERP\3. Records-OK\5. SMR PRO.xlsx` | Production / Foundry | `SMR PROD 01-20` (Plan vs Actual, Dispatch, NPD, Pattern, Moulding, Cupola, Induction) | Template / Records | Importable | Confirmed |
| `ERP\3. Records-OK\6. SMR QC.xlsx` | Quality | `SMR QC 01-13` (Casting, Paint, PDI, Lab, MTC, Deviation, Complaints, CAPA, Rejection, Incoming, ECR, Calibration, First Piece) | Template / Records | Importable | Confirmed |
| `ERP\3. Records-OK\7. SMR MNT.xlsx` | Maintenance | `SMR MNT 01-03` (Breakdown, PM Report, Breakdown Register) | Template / Records | Importable | Confirmed |
| `ERP\2026 STOCK SHEET.xlsx` | Stores | Monthly received/dispatched/CR/MR stock sheet (`MARCH2026`) | Transaction | Importable (opening) | Confirmed |
| `ERP\DISPATCH sheet 2026.xlsx` | Dispatch | Daily dispatch vs schedule (`MARCH 2026 (2)`) | Transaction | Importable | Confirmed |
| `ERP\Rejection sheet.xlsx` | Quality / Foundry | `SMR/QC/09` Defect-wise Foundry, Machine Shop, Outsource & Customer Return rejections | Transaction | Importable | Confirmed |
| `ERP\New List of instrument sheet.xlsx` | Quality | Instrument calibration master (`SMD/QC/02`) | Master | Compare with `5. SMD QC-OK.XLSX` | Duplicate check needed |
| `ERP\November 2026.xlsx`, `ERP\machine shop Pro. Sept - 2026.xlsx` | Production / Machine Shop | Monthly operational logs | Transaction | Importable | Confirmed |
| `ERP\HIMANSHU ERP DATA\*.xlsx` (6 files) | Planning & Dispatch | `CASTING DISPATCH`, `CUSTOMER DISPATCH PLANNING`, `MACHINING PLANNING`, `MONTHLY PRODUCTION PLAN VS ACHIEVEMENT`, `PRODUCTION PLAN-DEC- 26`, `STOCK SHEET` | Master + Transaction | Primary import source | Confirmed |
| `Customer Complaint\customer complaint Register-2026.xlsx` | Quality / CS | 2026 complaint register + Escalation Matrix | Transaction + Master | Importable | Confirmed |
| `Customer Complaint\2025\customer complain Register -2025.xlsx` | Quality / CS | 2025 complaint register | Historical | Importable | Confirmed |
| `Customer Complaint\capa blank.pdf` + `2025\` + `2026\` | Quality | `SMR/QC/08` CAPA workbooks, IR PDFs, defect photos | Transaction + Evidence | Attachments | Confirmed |
| `HR & MR\*` | HR & MR | Policies (`LEAVE-ATTENDANCE POLICY.doc`), `MY-Leave-Card.xls`, `Leave Register.xls`, PF challans, Legal compliance | Policy + Historical | Reference / Requires HR confirmation | Conflicting policies |
| `LUBI\112\*` | Engineering | Casting & Machining PDF drawings (`LMA02019 Rev 04`, `LMA03019 Rev 03`, etc.) + `184TC STATOR BODY.zip` | Controlled Drawings | Private Attachment | Confidential |
| `machine shop report\*` | Machine Shop / QC | Part-wise First Piece, In-process & PDI `.xlsx` + `.pdf` reports (`BBL`, `80/90/100/112/132` frames) | Templates / Records | Importable / Attachments | Confirmed |

---

## 3. Backup & Unsupported Files (Excluded from Import)

- `C:\satyam\CFRBACKUP-WNQPYGYH\` (278 files, ~50.4 MB): Quick Heal / CFR backup archive (`.cfa`, `.ini`, `.cfrdb`). Recorded separately per Phase 0 rules; do not import or assume contents.
- Temporary Excel lock files (`~$*.xlsx`): Excluded from all imports.


## 2027-01-01 review

Use phase0-files.json as the authoritative scan index. Paths are relative to C:/satyam. All 1030 files were hashed. Department and purpose are provisional filename classifications. {"Audit":3,"Backup":278,"Quality":316,"Unclassified":17,"Inventory":2,"HR and MR":359,"Sales":1,"Purchasing":1,"Foundry":1,"Maintenance":1,"Dispatch":3,"Machining":45,"Planning":3}

58 repeated hashes beyond first copies including 15 lock files. Compare original IDs before disposition. 278 backup files are inventory only. 20 Office locks excluded. 10 PDFs without text and one empty text file need review. Binary only means no semantic claim. See phase0-docs.json for text signals and limited evidence. RTF extraction is approximate. Keep these files private.
