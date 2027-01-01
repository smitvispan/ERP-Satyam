# Satyam Metals ERP — Module Architecture

| # | Module | Source Documents | Core Features |
|---|---|---|---|
| 1 | **Foundation & Access** | `ERP English` pp. 14–17 | Users, Scoped Roles, Permissions, Plants (`Shapar`, `Aji`, `FCI`), Departments, Audit Logs |
| 2 | **Master Data** | `4. SMD PST-OK`, `5. SMD QC-OK`, `6. SMD MNT OK` | Customers, Suppliers, Items/Parts, Aliases, Drawings, Machines, Instruments, Defect Codes |
| 3 | **Sales & Orders** | `CUSTOMER DISPATCH PLANNING`, `3. SMR MKT` | Enquiries, Quotations, POs, 4-Week Commitments, Pending Balance |
| 4 | **Purchase & Stores** | `4. SMR PST`, `STOCK SHEET.xlsx`, `2026 STOCK SHEET` | Requisitions, POs, Gate Entry, GRN, Incoming QC, 3-Stage Stock Ledger |
| 5 | **Production Planning** | `PRODUCTION PLAN-DEC- 26`, `MONTHLY PLAN VS ACHIEVEMENT` | Unit/Furnace Plans (Induction, Cupola, No Bake, GSP, Outsource), Capacity, Tonnage |
| 6 | **Foundry** | `5. SMR PRO` (`PROD 04–07, 11–20`) | Pattern History/Repair, Moulding, Cupola/Induction Melting, Lab Spectrometer, Pouring |
| 7 | **Machine Shop** | `machine shop Pro. Oct. - 2026`, `MACHINING PLANNING` | VTL 01–04, CNC, Small Frame, Outsource (`Rudra`, `Microfine`, `Kadi`), Downtime |
| 8 | **Quality & Calibration** | `6. SMR QC` (`QC 01–13`), `Rejection sheet.xlsx` | First Piece, In-Process, PDI, MTC, 13-Defect Rejection Matrix, Instrument Calibration |
| 9 | **Dispatch & Billing** | `DISPATCH sheet 2026`, `CASTING DISPATCH` | Pick & Pack, Challan, Sales Invoice (GST SGST+CGST / IGST), POD |
| 10 | **Complaints & CAPA** | `customer complaint Register-2026`, `capa blank.pdf` | Complaint Register (`SMR/QC/07`), Escalation Matrix, CAPA (`SMR/QC/08`) |
| 11 | **HR & Leave** | `2. SMR HR`, `Satyam-Leave-Application.pdf` | Employee Master, `SMR HR 05` Leave Application, Leave Ledger, Training, Skill Matrix |
| 12 | **Maintenance & QMS** | `7. SMR MNT`, `1-SMR QMS`, `Audit Report.pdf` | Breakdown Tickets, PM Schedules, Critical Spares, Audits & Document Control |
| 13 | **Dashboards & Export Engine** | `Satyam-Dashboard.html`, `ERP Plan` p. 3 | Live DB KPIs, Filtered Excel/CSV & PDF Exports, Invoice/CAPA/Leave PDF Downloads |


## 2027-01-01 evidence review

The 47 proposed tables in phase0-schema.json identify dependencies by foreign key. Resolve plants, scoped people, customers, aliases, items and revisions before transactional imports. F599?605 identify QMS, HR, commercial, procurement, production, quality and maintenance registers. Require role review for each export and separate drawing and employee access.
