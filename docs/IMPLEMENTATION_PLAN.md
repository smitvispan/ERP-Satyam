# Satyam Metals ERP — Phase-Based Implementation Plan

| Phase | Scope | Exit Criteria |
|---|---|---|
| **Phase 0** | Source Analysis & Architecture (`docs/*.md`) | All 9 docs reviewed and confirmed by management |
| **Phase 1** | Foundation: Auth, Scoped RBAC, Plants, Depts, Audit Log, UI Shell | Cross-plant isolation & permission tests pass |
| **Phase 2** | Master Data: Customers, Suppliers, Items, Aliases, Machines, Instruments + Excel Import/Export | Zero-padded part codes & duplicate checks pass |
| **Phase 3** | Sales & Orders: POs, 4-Week Commitments, Pending Balance | KIPRA 450-piece partial dispatch test passes |
| **Phase 4** | Purchase & 3-Stage Inventory: Requisition, PO, GRN, Incoming QC, Stock Ledger | 3-stage stock reconciliation (`Foundry + M/c + RFD`) passes |
| **Phase 5** | Production Planning: Monthly/Daily Plan, Work Orders, Tonnage | Plan vs Achievement matches `SMR/PROD/01` |
| **Phase 6** | Foundry: Pattern, Moulding, Cupola/Induction Melting, Lab, Pouring | Heat-to-lot traceability verified |
| **Phase 7** | Machine Shop: VTL/CNC Job Cards, Outsource Tracking, Downtime | Shift return (`Good + Rework + Scrap = Input`) enforced |
| **Phase 8** | Quality & Calibration: First Piece, In-Process, PDI, MTC, 13-Defect Rejection, Calibration | `SMR/QC/09` & `SMR/QC/13` match Excel formulas |
| **Phase 9** | Dispatch & Invoicing: Pick/Pack, Challan, Sales Invoice PDF, POD | Over-shipment blocked; stock & PO balance update atomically |
| **Phase 10** | Complaints & CAPA: `SMR/QC/07` Register, Escalation Matrix, `SMR/QC/08` CAPA PDF | Full trace from complaint to heat/operator verified |
| **Phase 11** | HR & Leave: Employee Master, `SMR HR 05` Leave Form, Ledger, Training, Skill Matrix | No self-approval; HR policy conflicts resolved |
| **Phase 12** | Maintenance & QMS: Breakdowns, PM Schedule, Spares, Audits (`SMR/QMS/01–09`) | PM due alerts & audit closure verified |
| **Phase 13** | Management Dashboard & Reports: Live DB KPIs, Filtered Excel/PDF Exports | Zero hardcoded stats; <2s query target |
| **Phase 14–15** | Full UAT, Data Reconciliation & Production Cutover | 2 parallel cycles reconciled; backup/restore tested |


## 2027-01-01 evidence review

Stop at Phase 0 review. Resolve the issues in ASSUMPTIONS.md and reconcile existing Laravel migrations with the proposed keys before authorizing Phase 1. Respect phases 1 through 15 in the original plan. Require permission, rollback and calculation tests at each release.
