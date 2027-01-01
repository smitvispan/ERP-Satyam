# Satyam Metals ERP — Database Design (MySQL / Normalized Schema)

**Design Principles:**
- Decimal precision: `DECIMAL(12,3)` for weights/quantities, `DECIMAL(12,2)` for currency/rates, `INTEGER` for piece counts and leave minutes.
- Part codes (`customer_part_code`, `item_code`) stored as `VARCHAR(60)` to preserve leading zeros (`1600605010`, `001`).
- Never cascade-delete financial, quality, stock, or audit history; use `softDeletes` only on draft/master records where policy allows.
- Every transactional table carries `plant_id`, `created_by`, `updated_by`, `approved_by`, `created_at`, `updated_at`.

---

## 1. Core & Access Tables
- `plants` (`id`, `code` UNIQUE, `name`, `address`, `gstin`, `pan`, `is_external_jobworker` BOOL)
- `departments` (`id`, `plant_id` FK, `code`, `name`)
- `users` (`id`, `employee_id` FK NULL, `name`, `email` UNIQUE, `password`, `role`, `plant_id` FK, `is_active`, `module_rights` JSON)
- `roles`, `permissions`, `role_permission`, `user_delegations` (`user_id`, `delegate_user_id`, `starts_at`, `ends_at`, `scope`)
- `audit_logs` (`id`, `user_id` FK, `module`, `record_id`, `action`, `old_values` JSON, `new_values` JSON, `ip_address`, `created_at`)

## 2. Master Tables
- `customers` (`id`, `code` UNIQUE, `name`, `legal_name`, `billing_address`, `shipping_address`, `gstin`, `pan`, `state_code`, `payment_terms`, `status`)
- `suppliers` (`id`, `code` UNIQUE, `name`, `scope_of_work`, `office_address`, `factory_address`, `gstin`, `payment_terms`, `rating_grade`, `status`)
- `items` (`id`, `item_code` UNIQUE, `name`, `frame_size`, `mounting`, `material_grade`, `casting_weight_kg` DECIMAL(10,3), `machining_weight_kg` DECIMAL(10,3), `uom`, `hsn_code`, `status`)
- `customer_part_aliases` (`id`, `customer_id` FK, `item_id` FK, `customer_part_code` VARCHAR(60), UNIQUE(`customer_id`, `customer_part_code`))
- `item_revisions` (`id`, `item_id` FK, `drawing_no`, `revision_no`, `effective_date`, `fmea_no`, `control_plan_no`, `method_card_no`, `file_path`, `is_approved`)
- `machines` (`id`, `plant_id` FK, `code` UNIQUE, `name`, `machine_type`, `capacity`, `status`)
- `instruments` (`id`, `plant_id` FK, `unique_no` UNIQUE, `name`, `range_spec`, `least_count`, `calibration_freq_days`, `last_cal_date`, `next_due_date`, `status`)
- `defect_types` (`id`, `code` UNIQUE, `name`, `stage` ENUM('Foundry','Machining','CustomerReturn'))

## 3. Commercial, Planning & Traceability Chain
**Traceability Link:** `sales_orders` -> `sales_order_items` -> `delivery_commitments` -> `production_plan_items` -> `work_orders` -> `heat_records` -> `casting_lots` -> `job_cards` -> `inspections` -> `dispatch_items` -> `invoices`.

- `sales_orders` (`id`, `plant_id` FK, `customer_id` FK, `po_number`, `po_date`, `status`, UNIQUE(`customer_id`, `po_number`))
- `sales_order_items` (`id`, `sales_order_id` FK, `item_id` FK, `item_revision_id` FK, `ordered_qty`, `unit_price`, `dispatched_qty`, `pending_qty`)
- `delivery_commitments` (`id`, `sales_order_item_id` FK, `month_key`, `week_bucket` ENUM('1-8','9-16','17-24','25-31'), `committed_qty`, `actual_qty`)
- `production_plans` (`id`, `plant_id` FK, `month_key`, `unit_lane` ENUM('Induction','Cupola-Shapar','Cupola-Aji','NoBake-U1','NoBake-U2','GSP','Outsource'), `status`)
- `production_plan_items` (`id`, `production_plan_id` FK, `item_id` FK, `schedule_qty`, `multiplier`, `gross_plan_qty`, `opening_stock_qty`, `net_plan_qty`, `planned_tonnage`)
- `work_orders` (`id`, `wo_number` UNIQUE, `sales_order_item_id` FK NULL, `production_plan_item_id` FK NULL, `item_id` FK, `item_revision_id` FK, `target_qty`, `status`)

## 4. Foundry, Machine Shop, Inventory & Quality
- `heat_records` (`id`, `plant_id` FK, `heat_no` UNIQUE, `furnace`, `heat_date`, `shift`, `material_grade`, `charge_weight_kg`, `tapping_temp`, `lab_status`)
- `casting_lots` (`id`, `lot_no` UNIQUE, `heat_record_id` FK, `work_order_id` FK, `item_id` FK, `poured_qty`, `good_qty`, `rejected_qty`)
- `job_cards` (`id`, `job_no` UNIQUE, `work_order_id` FK, `casting_lot_id` FK, `machine_id` FK, `operator_id` FK, `shift`, `operation_type` ENUM('R','F'), `cycle_time_min`, `std_qty`, `actual_qty`, `cr_qty`, `mr_qty`, `downtime_hrs`)
- `stock_transactions` (`id`, `plant_id` FK, `item_id` FK, `casting_lot_id` FK NULL, `location_stage` ENUM('Foundry','MachineShop','RFD','InTransit','QCHold','Scrap'), `direction` ENUM('IN','OUT'), `qty`, `source_type`, `source_id`, `created_at`) — *immutable ledger; corrections use reversal entries.*
- `inspections` (`id`, `inspection_no` UNIQUE, `stage` ENUM('Incoming','FirstPiece','InProcess','PDI'), `casting_lot_id` FK, `job_card_id` FK NULL, `item_revision_id` FK, `inspected_qty`, `accepted_qty`, `rejected_qty`, `result`, `inspector_id` FK)
- `rejection_entries` (`id`, `casting_lot_id` FK, `defect_type_id` FK, `qty`, `weight_kg`, `stage`)

## 5. Dispatch, Billing, Complaints & HR
- `dispatches` (`id`, `challan_no` UNIQUE, `plant_id` FK, `customer_id` FK, `dispatch_date`, `vehicle_no`, `transporter`, `status`)
- `dispatch_items` (`id`, `dispatch_id` FK, `sales_order_item_id` FK, `casting_lot_id` FK, `qty`, `weight_kg`)
- `invoices` & `invoice_items` (`id`, `invoice_no` UNIQUE, `dispatch_id` FK NULL, `customer_id` FK, `subtotal_paise`, `tax_paise`, `grand_total_paise`, `tax_mode` ENUM('split','integrated'))
- `customer_complaints` (`id`, `complaint_no` UNIQUE, `receipt_date`, `customer_id` FK, `item_id` FK, `dispatch_id` FK NULL, `complaint_type`, `is_repeated` BOOL, `material_return` BOOL, `status`)
- `capa_records` (`id`, `complaint_id` FK, `report_no`, `contingency_plan`, `root_cause`, `corrective_action`, `implementation_date`, `effective_date`, `effectiveness_summary`, `approved_by` FK)
- `employees` (`id`, `employee_code` UNIQUE, `name`, `department_id` FK, `designation`, `reporting_manager_id` FK, `joining_date`, `employment_type`)
- `leave_applications` (`id`, `sr_no` UNIQUE, `employee_id` FK, `leave_type_id` FK, `from_date`, `to_date`, `duration_type`, `total_days`, `is_emergency`, `reliever_id` FK, `status`, `hod_id` FK, `decision_at`)
- `leave_ledger` (`id`, `employee_id` FK, `leave_type_id` FK, `year`, `delta_days`, `source_type`, `source_id`)
- `import_batches` & `import_errors` (`id`, `file_name`, `module`, `total_rows`, `imported_rows`, `failed_rows`, `status`)


## 2027-01-01 review

Review phase0-schema.json for 47 proposed MySQL tables and field constraints. File IDs resolve in phase0-files.json. References to 986 identify plan proposals only. Foreign keys have many-to-one cardinality and RESTRICT deletion. Posted rows require reversals. Proposed uniqueness within parent scope for customer + PO, customer + part code, order line + commitment period, plant + heat + date, document + revision and batch + sheet + row. Reject cross-plant joins, empty movements, identical endpoints, nonpositive movement quantities and duplicate source keys. Lock balances before posting. No production DDL. Confirm document ownership links, financial precision and unresolved field mappings first.
