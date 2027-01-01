# Private Phase 0 review

Start with SOURCE_INVENTORY.md. Look up a numeric ID in phase0-files.json, then the same ID in phase0-sheets.json or phase0-docs.json. Compare each header and formula coordinate in the original workbook. Check phase0-columns.json against phase0-schema.json. Record owner decisions separately. Restrict access to authorized reviewers.

## Team and lookup
Admins can choose a plant, then a department in Team > New user or Edit. Inactive users are signed out on the next web request. Your own admin status cannot be disabled here. Search & alerts lists up to ten pending requests and open complaints. Type a reference, name or item to search. Submit to open the filtered register.

## Order lines and movement
Use Orders > New order > Add part to this PO. Save once, then manage references individually. Select a linked Order in Production Plans > New and enter the actual target. Link each Foundry, Machining and Quality entry to its predecessor. Select the order on Dispatch. For procurement link Purchases to Suppliers and Receipts to Purchases. On 3-Stage Stock select Transfer between stages, choose destination and enter quantity. Use a unique reference for reconciliation.

## Dispatch stock and decisions
Select an open Order on a new Dispatch. Confirm the SKU and quantity and save. Check Inventory > Stock Out. Edit or delete through Dispatch only. Unlinked dispatches require manual handling. Leave reviewers can enter decision remarks before approving or rejecting.
