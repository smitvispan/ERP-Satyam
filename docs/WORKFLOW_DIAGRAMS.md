# Satyam Metals ERP — Workflow Diagrams

## 1. Order-to-Cash & Manufacturing Traceability
```mermaid
flowchart LR
    A["Enquiry (SMR MKT 01)"] --> B["Feasibility & Quote"]
    B --> C["Customer PO & 4-Week Commitment"]
    C --> D["Production Plan (SMR PROD 01)"]
    D --> E["Foundry: Moulding & Melting (SMR PROD 06/07)"]
    E --> F["Lab Spectrometer (SMR QC 04)"]
    F -->|Pass| G["Pouring & Casting Lot"]
    F -->|Fail| E
    G --> H["Machine Shop: VTL/CNC (SMR PROD 10)"]
    H --> I["First Piece & In-Process QC (SMR QC 13)"]
    I --> J["PDI & MTC (SMR QC 03/05)"]
    J -->|Release| K["RFD Stock & Dispatch Challan"]
    J -->|Hold| L["Rejection / Rework (SMR QC 09)"]
```

## 2. Three-Stage Stock Movement (`STOCK SHEET.xlsx`)
```mermaid
flowchart LR
    P["Pouring Qty"] --> F["Foundry Stock (G)"]
    F -->|Foundry Rej| FR["Foundry Scrap"]
    F -->|Cast. Dis. to M/c Shop| M["Machine Shop Stock (H)"]
    M -->|CR / MR| MR["Machining Rejection"]
    M -->|Dis. to Satyam| RFD["RFD Stock at Satyam (I)"]
    RFD -->|Dis. to Customer| CUST["Customer Delivery"]
```

## 3. Customer Complaint & CAPA (`SMR/QC/07` & `SMR/QC/08`)
```mermaid
flowchart TD
    C1["Complaint Received (Mail/Phone)"] --> C2["Register in SMR/QC/07"]
    C2 --> C3["Level 1: Quality -> Level 2: Production -> Level 3: Director"]
    C3 --> C4["Contingency Plan & Sorting"]
    C4 --> C5["Root Cause Analysis"]
    C5 --> C6["Corrective & Preventive Action (SMR/QC/08)"]
    C6 --> C7["Effectiveness Check & Closure"]
```

## 4. Leave Approval Workflow (`SMR HR 05`)
```mermaid
flowchart LR
    L1["Employee Submits Request (1-day notice / Emergency)"] --> L2["HR Validation (Roster & Balance)"]
    L2 --> L3["H.O.D. Approval (No Self-Approval)"]
    L3 -->|Approved| L4["Post to Leave Ledger"]
    L3 -->|Rejected| L5["Release Reservation"]
```


## 2027-01-01 evidence review

Proposed joins from F610, F613, F614 and F617.

```mermaid
flowchart LR
 PO --> Line --> Allocation --> PlanLine --> WorkOrder --> Lot
 Heat --> Lot --> Job --> Inspection
 Inspection --> Rejection
 Inspection --> ReleasedMovement --> ShipmentLine
 Line --> ShipmentLine
 ShipmentLine --> Complaint --> CAPA --> Verification
```

A split order uses multiple allocations. A heat can supply several lots. Dispatch consumes a released movement once. Check item identity and lock the order allocation and movement together. The complaint join is proposed. F591 does not guarantee a shipment identifier.
