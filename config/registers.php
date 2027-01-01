<?php

return [
    'Customers' => ['Customer name', 'Contact person', 'Phone', 'Email', 'GSTIN', 'Address'],
    'Suppliers' => ['Supplier name', 'Contact person', 'Phone', 'Email', 'GSTIN', 'Address'],
    'Products' => ['Part name', 'Unit', 'Drawing number', 'Revision', 'Material grade', 'Unit price'],
    'Orders' => ['Part name', 'Customer', 'PO number', 'Due date', 'Unit price'],
    'Purchases' => ['Material', 'Supplier', 'PO number', 'Due date', 'Unit price'],
    'Receipts' => ['Material', 'Supplier', 'PO number', 'Batch', 'Location'],
    'Stock In' => ['SKU', 'Location', 'Batch', 'Receipt number'],
    'Stock Out' => ['SKU', 'Location', 'Batch', 'Issued to'],
    'Foundry' => ['Heat number', 'Grade', 'Furnace', 'Shift', 'Operator'],
    'Machining' => ['Job card', 'Machine', 'Operation', 'Shift', 'Operator'],
    'Quality' => ['Inspection result', 'Batch', 'Inspector', 'Drawing number'],
    'Dispatch' => ['Part name', 'Customer', 'Invoice number', 'Vehicle', 'Destination', 'Driver name', 'Driver phone', 'Transporter'],
    'Returns' => ['Part name', 'Customer', 'Invoice number', 'Reason'],
    'Complaints' => ['Subject', 'Customer', 'Batch', 'Assigned to', 'Due date', 'Contingency plan', 'Root cause', 'Corrective action', 'Effectiveness summary', 'Item number', 'Implementation date', 'Effective date'],
    'Maintenance' => ['Asset', 'Fault', 'Technician', 'Due date'],
    'Accounts' => ['Particulars', 'Ledger', 'Voucher number', 'Payment mode'],
    'Leave' => ['Leave type', 'Handover to', 'Employee code', 'Department', 'Designation', 'Duration type', 'Emergency', 'Contact number', 'Emergency contact', 'Expected return', 'Shift or time'],
    'Invoices' => ['Part name', 'Customer', 'Order reference', 'Unit price', 'Due date', 'Total'],
    'Production Plans' => ['Part name', 'Customer', 'Material grade', 'Due date', 'Shift', 'Good casting weight'],
];
