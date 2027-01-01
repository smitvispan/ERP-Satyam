# Satyam Metals ERP — Business Requirements

Each requirement is classified strictly as:
- **Confirmed from source**
- **Proposed by developer**
- **Requires management confirmation**

---

## 1. Core Operational Requirements
1. **End-to-End Traceability** *(Confirmed — `Satyam-Laravel-ERP-English.pdf` p. 3)*: Trace any customer complaint or challan line back to PDI, machine setup, drawing revision, gauge, casting lot, heat number, lab spectrometer reading, and raw material GRN.
2. **Multi-Plant & Location Ownership** *(Confirmed — `PRODUCTION PLAN-DEC- 26.xlsx`, `ERP English` p. 5)*: Support `Shapar (Unit-1)`, `Aji (Unit-2)`, `FCI`, and external jobwork vendors (`Mahadev Technocast`, `Jay Jagdish`, `Rudra`, `Microfine`, `Kadi`). *Requires management confirmation*: Legal ownership vs jobwork classification of FCI and external shops.
3. **Part Code & Alias Integrity** *(Confirmed — `CUSTOMER DISPATCH PLANNING. DEC-26.xlsx`, `ERP English` p. 4-5)*: Preserve leading zeros in customer codes (e.g., `1600605010`) and map customer aliases to internal part IDs.
4. **Controlled Document Revisions** *(Confirmed — `5. SMD QC-OK.XLSX`, `ERP English` p. 5)*: New jobs use the latest approved drawing/control plan revision (`R2`); historical lots retain their original revision (`R1`) limits.

## 2. Sales, Planning & Production
5. **4-Bucket Weekly Commitments** *(Confirmed — `CUSTOMER DISPATCH PLANNING. DEC-26.xlsx`)*: Track PO deliveries across Days `1–8`, `9–16`, `17–24`, and `25–Month End`, blocking over-shipment without PO amendment.
6. **Production Planning Multiplier (`1.5x`)** *(Requires management confirmation — `PRODUCTION PLAN-DEC- 26.xlsx`)*: Confirm whether `Plan For Prodn = Schedule * 1.5` applies to all parts or only specific grades/items.
7. **Three-Stage Stock Ledger** *(Confirmed — `STOCK SHEET.xlsx`)*: Maintain separate balances for `Stock At Satyam (Foundry)`, `Stock At M/c Shop`, and `RFD Stock At Satyam`, plus `In-Transit` and `QC Hold` *(Proposed by developer)*.

## 3. Quality, Complaints & CAPA
8. **Rejection Classification** *(Confirmed — `Rejection sheet.xlsx`, `SMR/QC/09`)*: Track 13 Foundry defects (`BH`, `Sand`, `Cold`, `Leak`, `Shrink`, `S.P.`, `E.M.`, `Rib Brack`, `Mould out`, `Mould Brk`, `Bhatti crk`, `Tejai crk`, `Other`), Machine Shop `CR`/`MR`, Outsource Vendor `CR`/`MR`, and Customer Returns.
9. **Complaint & CAPA (`SMR/QC/07`, `SMR/QC/08`)** *(Confirmed — `capa blank.pdf`, `customer complaint Register-2026.xlsx`)*: Track receipt date, repeated complaint flag, material return, contingency plan, root cause, corrective action, implementation/effective dates, and effectiveness check.

## 4. HR & Leave (`SMR HR 05`)
10. **Leave Application & Notice** *(Confirmed — `Satyam-Leave-Application.pdf`)*: Apply at least 1 working day in advance except emergencies; requires Employee and H.O.D. approval.
11. **Conflicting Leave Entitlements** *(Requires management confirmation — `ERP English` p. 21)*: `LEAVE-ATTENDANCE POLICY.doc` lists `10 CL / 10 SL / 15 PL`, Apprentice text lists `12 CL / 15 SL`, `MY-Leave-Card.xls` lists `8 CL / 8 SL / 10 PL`, `leaverules.doc` lists `8 CL`. HR must confirm active policy before automated balance deductions go live.
12. **Payroll & Statutory Calculations** *(Requires management confirmation)*: PF/ESI/salary formulas must not be guessed; confirm active payroll structure with HR & Finance.


## 2027-01-01 evidence review

|Evidence|Observed requirement|Review boundary|
|---|---|---|
|610 KIPRA G3:Q4|Four dated customer commitments and weekly actuals. Q4 subtracts O4 from ordered D4.|Identify cancellation and excess rules.|
|613 INDUCTION D6 F6 AN6|Gross schedule uses 1.5, tentative plan deducts stock and production multiplies by casting weight.|Do not globalize this factor or weight unit.|
|614 ITEM SHEET G6:J6|Foundry, machining and ready balances are distinct. Transfers move stock once.|598 MARCH2026 needs period reconciliation.|
|617 sheet 1 F5:G5|Deduct foundry defect sum K:W from E. Keep machining and customer returns separate.|Check overlapping defects and zero denominators.|
|591 sheet 2026 row 3 and 590|Track receipt, reference, response, recurrence, returned material and CAPA. Record cause, action, implementation and effectiveness.|Prepared and approved signatures do not identify authorized roles.|
|988 proposed form, 600 SMR HR 05|Applicant, dates, contacts, handover, employee and HOD signature, decision date.|Confirm approval order, emergency handling, fractions and leave debit policy.|
|604 SMR QC 08-Old/New, 600 SMR HR 02-Old/New, 615 OLD/New Sheet|Multiple revisions coexist.|No supersession without owner decision.|
|986 pp 5?13|Planning, heat traceability, inspection, dispatch and controls described as design proposals.|No assumed payroll, valuation or tax rules.|
