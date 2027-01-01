# Satyam Metals ERP — Excel-to-Database Mapping & Formulas

Every mapping below is derived directly from inspecting the `.xlsx` worksheets in `C:\satyam`.

---

## 1. `ERP\HIMANSHU ERP DATA\CUSTOMER DISPATCH PLANNING. DEC-26.xlsx`
- **Worksheet:** `KIPRA` (and customer-specific tabs)
- **Header Row:** Row 3 (`B3:N3`), Group Headers in Row 2
- **Actual Columns:**
  - `B`: KIPRA CODE (Customer Part Code — **preserve leading zeros as VARCHAR**) -> `customer_part_aliases.customer_part_code`
  - `C`: ITEM NAME -> `items.name`
  - `D`: PO Qty. -> `sales_order_items.ordered_qty`
  - `E`: PO No -> `sales_orders.po_number`
  - `F`: PO Date -> `sales_orders.po_date`
  - `G/I/K/M`: Weekly Commitments (`WEEK 1: 1-8`, `WEEK 2: 9-16`, `WEEK 3: 17-24`, `WEEK 4: 25-31`) -> `delivery_commitments`
  - `H/J/L/N`: Weekly Actuals (`Act.`) -> `dispatch_items.quantity`
- **Confirmed Formulas:**
  - `O4 = SUM(H4+J4+L4+N4)` -> `Till Date Dispatched`
  - `P4 = SUM(I4,K4,M4,G4)` -> `Committed Qty.`
  - `Q4 = SUM(D4-O4)` -> `Pending Qty` (`PO Qty - Till Date Dispatched`)

---

## 2. `ERP\HIMANSHU ERP DATA\PRODUCTION PLAN-DEC- 26.xlsx`
- **Worksheets:** `Satyam Metals No bake Unit-1`, `INDUCTION`, `Out Source CST Plan`, `daily mouldin plan`, `Satyam Metals No bake Unit-2.`, `Satyam metals GSP`, `mould weight sheet`, `AJI`, `SHAPAR`, `Sheet2`
- **Actual Columns (`INDUCTION` / `No bake Unit-1`):**
  - `B`: Item Name -> `items.name`
  - `C`: Schedule -> `production_plan_items.schedule_qty`
  - `D`: Plan For Prodn. -> `production_plan_items.gross_plan_qty`
  - `E`: Stock -> `production_plan_items.opening_stock_qty`
  - `F`: Tentative Plan -> `production_plan_items.net_plan_qty`
  - `G..AK`: Daily Plan (Days 1–31) -> `daily_production_schedules`
  - `AL`: Total Casting -> `production_plan_items.total_planned_qty`
  - `AM`: Good Casting Wt. (kg) -> `items.casting_weight_kg`
  - `AN`: Total Prodn. Tonnage -> `production_plan_items.planned_tonnage`
- **Confirmed Formulas:**
  - `D6 = C6 * 1.5` (**Requires Management Confirmation**: 1.5x buffer/rejection multiplier on Schedule)
  - `F6 = D6 - E6` (`Tentative Plan = Plan For Prodn - Stock`)
  - `AL6 = SUM(G6:AK6)` (`Total Casting`)
  - `AN6 = AL6 * AM6` (Note: `GSP` sheet divides by 1000 for tonnes: `SUM(AA5*AB5)/1000`)
- **Mould Weight Sheets (`mould weight sheet`, `AJI`, `SHAPAR`):**
  - Columns: `Process` (`2 PART`), `TOP`, `FEET`, `RH`, `LH`, `TERMINAL CORE`, `Total` (`SUM(F4:J4)`), `CENTRE CORE`, `R.R` (Runner/Riser weight).

---

## 3. `ERP\HIMANSHU ERP DATA\MONTHLY PRODUCTION PLAN VS ACHIEVEMENT.-DEC-26.xlsx`
- **Doc No.:** `SMR/PROD/01`
- **Worksheets:** `Cupola-Shapar`, `Induction`, `Cupola-aji.`
- **Confirmed Formulas (`Induction`):**
  - `BN6`: Sum of daily Planned (`P`) columns
  - `BO6`: Sum of daily Actual (`A`) columns
  - `BP6 = (BO6 / BN6) * 100` -> `Actual Production %` (ERP must guard `BN6 == 0` to avoid `#DIV/0!`)
  - `BR6 = BN6 * BQ6` -> `Plan. Production Tonnage`
  - `BS6 = BO6 * BQ6` -> `Actual Production Tonnage`

---

## 4. `ERP\HIMANSHU ERP DATA\STOCK SHEET.xlsx` & `ERP\2026 STOCK SHEET.xlsx`
- **Doc No.:** `SMR/PROD/02` (`SUMMERY SHEET`), `ITEM SHEET`
- **Actual Columns (`ITEM SHEET`):**
  - `A`: Date, `B`: Pouring Qty, `C`: Cast. Dis. Qty To M/c Shop, `D`: Dis. Qty To Satyam From M/c Shop, `E`: Dis. Qty To Customer From Satyam, `F`: Rej. Qty At Fdy, `G`: Stock At Satyam, `H`: Stock At M/c Shop, `I`: RFD Stock At Satyam, `J`: Total Stock, `K`: Rej at M/C
- **Confirmed Formulas (`ITEM SHEET`):**
  - `G6 = (G5 + B6) - (C6 + F6)` -> `Foundry Stock = Prev + Pouring - SentToMachining - FoundryRej`
  - `H6 = (H5 + C6) - (D6 + K6)` -> `Machine Shop Stock = Prev + RecdFromFoundry - ReturnedToSatyam - MachiningRej`
  - `I6 = (I5 - E6) + D6` -> `Ready For Dispatch (RFD) = Prev - DispatchedToCustomer + RecdFromMachining`
  - `J6 = G6 + H6 + I6` -> `Total Physical Stock`
- **`2026 STOCK SHEET.xlsx` (`MARCH2026`):**
  - `CD6 = C6 + AO6 - CA6 - CB6 - CC6` (`Opening + Received - Dispatched - CR - MR`)

---

## 5. `ERP\Rejection sheet.xlsx`
- **Doc No.:** `SMR/QC/09`
- **Worksheets:** `1` through `8` (monthly/period tabs)
- **Actual Columns:**
  - `B`: Customer, `C`: Item Name, `D`: Std. Wt., `E`: Prod. Qty, `F`: Ok Qty., `G`: Rej. Qty., `H`: Rej.%
  - Foundry Defects (`K:W`): `BH` (Blow Hole), `Sand`, `Cold`, `Leak`, `Shrink`, `S.P.`, `E.M.`, `Rib Brack`, `Mould out/up down`, `Mould Brk`, `BHATTI crk/fce brk`, `TEJAI crk/rib brk/tbox crk/ft brk`, `Other Defect`
  - Machine Shop (`X:AI`): `CR Qty` (Casting Rejection), `MR Qty` (Machining Rejection), `CR & MR Weight`
  - Outsource Vendor (`AJ:AT`) & Customer Return (`AV+`)
- **Confirmed Formulas:**
  - `G5 = SUM(K5:W5)` -> `Foundry Rej Qty`
  - `F5 = E5 - G5` -> `Ok Qty = Prod Qty - Rej Qty`
  - `H5 = (G5 / E5) * 100` -> `Rej %` (guard `E5 == 0`)
  - `I5 = D5 * E5` -> `Inspected Wt`, `J5 = D5 * G5` -> `Rejected Wt`

---

## 6. `Customer Complaint\customer complaint Register-2026.xlsx`
- **Doc No.:** `SMR/QC/07`
- **Worksheets:** `2026`, `Sheet1` (Escalation Matrix: Level 1 Quality, Level 2 Production, Level 3 Director)
- **Actual Columns:** `Sr. No.`, `Receipt Date`, `Customer's Name`, `Reference of Complaint`, `Type of Complaint (Tech/Comm)`, `Item Description`, `Details of Complaint`, `Material Return (Yes/No)`, `Date of Response to customer`, `Repeted complain (Yes / No)`, `CA/PA Submitted`

---

## 7. `machine shop Pro. Oct. - 2026.xlsx`
- **Worksheets:** `Kadi` (Inward), `VTL 01`, `VTL 02`, `VTL 03`, `VTL 04` (Day & Night shifts)
- **Actual Columns:** `Date`, `Opt.` (`F`=Finish / `R`=Rough), `Iteam name`, `cycle time` (min), `Std` (shift target), `Actural`, `Cr` (Casting Rej), `Mr` (Machining Rej), `Hour` (downtime hrs), `Remark` (e.g. `POWER LOSS`, `CLEANING`, `BORE TAPPER`)

---

## 8. `ERP\3. Records-OK\4. SMR PST.xlsx` (`SMR PST 07` Supplier Rating)
- **Confirmed Formulas:**
  - `QR % = Accepted Qty (AQ) / Received Qty (RQ)`
  - `DR % = In-time Received Qty (IRQ) / Accepted Qty (AQ)`
  - `SR % = (QR % + DR %) / 2`
  - `Grade = IF(SR < 60.01%, "E", IF(SR > 90%, "A", IF(SR > 80%, "B", IF(SR > 70%, "C", "D"))))`


## 2027-01-01 review

phase0-sheets.json records 810 tabs from 184 workbooks, including hidden flags, header candidates, sample cell types, number formats, totals, merges, formula counts and examples, references and detected status values. 300 tabs contain formulas. No list validations verified. Unknown does not mean absent. Header candidates can contain data.

phase0-columns.json covers 9770 populated columns. 42 proposed direct mappings, remainder staging only. Join by file id, sheet and column. Formula examples are evidence, never import values without recomputation. Verify text codes, dates, units and parent keys before release. Export original labels only after confirming the header row. No target approved.


## 2027-01-01 evidence review

Second pass added 124 candidate fields by exact header alignment within the same workbook. Total candidate mappings 166. Source coordinates take precedence over earlier summaries. F613 has 11 sheets including Sheet1. F598 MARCH2026 C4 reads OCTOMBER STOCK. Hold that opening until the period is confirmed.
