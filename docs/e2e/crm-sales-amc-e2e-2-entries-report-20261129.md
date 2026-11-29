# CRM, Sales and AMC end-to-end test with 2 entries (29/11/2026)

Paths are relative to `D:\xampp\htdocs\nursery-app`.

## Summary

- **Result:** every step passed for both entries in CRM, Sales and AMC, in the automated tests and in the browser.
  No application bug was found. A few questions and observations are listed below. No application code was changed.
- **Automated tests:** two new tests, both passing. They run only on the temporary in-memory test database.
  - `tests/Feature/CrmSalesEndToEndTwoEntriesTest.php`: new test `test_two_entries_with_the_changes_of_26_to_29_november` (263 checks).
  - `tests/Feature/AmcEndToEndTest.php`: new test `test_two_entries_with_inventory_rate_and_return_rate_and_amount` (94 checks).
    An AMC end-to-end test file already existed, so it was extended and no new file was added.
- **Whole suite:** 507 passed, 1 skipped, 0 failed (10,944 checks). Before this round it was 505 passed and 1 skipped; the 2 new tests account for the difference. `bootstrap/cache/config.php` did not exist at any point.
- **Browser check:**
  - Done in the built-in browser on a throwaway copy of the database, `nursery_e2e_check`.
  - The app was served on port 8001 with `DB_DATABASE` set as an environment variable; `.env` was not changed.
  - Before anything was entered, the server was confirmed to read the copy: a marker name was set on the admin user in the copy only, and it showed on the page.
  - Afterwards the server was stopped, the copy was dropped, and the 6 uploaded files were deleted (see "Clean-up").
- **Dev database:** "nursery" was only read, to make the copy. Afterwards its company, admin user, parties, POs and invoices were checked again: all unchanged.

| Flow | Steps checked | Pass | Fail | Not applicable |
|---|---|---|---|---|
| CRM (entry 1 and entry 2) | 17 × 2 | 31 | 0 | 3 |
| Sales (entry 1 and entry 2) | 13 × 2 | 25 | 0 | 1 |
| Admin › Masters › Company "Bill from (tax invoice)" | 5 | 5 | 0 | 0 |
| AMC (entry 1 and entry 2) | 15 × 2 | 28 | 0 | 2 |
| **Total** | **95** | **89** | **0** | **6** |

## The 2 entries

| # | CRM / Sales customer | State | Quotation | AMC |
|---|---|---|---|---|
| 1 | Lotus Workspaces Pvt Ltd, Pune (GSTIN 27…) | Maharashtra, same state: CGST + SGST | 32,160.00, below the 1,00,000 limit: approved at once | Lotus House: 2 entries. Areca at the Plant master rate (450) and Snake Plant at a typed 1,100. |
| 2 | Chennai Greens LLP, Chennai (GSTIN 33…) | Tamil Nadu, other state: IGST | 1,39,240.00, above the limit: waits in 4 Approval, Admin approves | Tidel Park: 1 entry with the Rate box empty, so it follows the Plant master. |

In the automated test the same two customers are used. Browser record numbers on the copy:

| Record | Entry 1 | Entry 2 |
|---|---|---|
| Enquiry | ENQ/26-27/0013 | ENQ/26-27/0014 |
| Quotation | QT/26-27/0010 | QT/26-27/0011 |
| PO | LW/PO/B29-501 | CG/WO/B29-77 |
| Sales order | SO/26-27/0003 | SO/26-27/0004 |
| Invoice | INV/26-27/0002 | INV/26-27/0003 |
| Credit note | | CN/26-27/0001 |
| AMC contract | AMC-0019 | AMC-0020 |
| Return & Replace | RR-0018 | RR-0019 |

## CRM flow

| Step | Entry 1 (Lotus, same state) | Entry 2 (Chennai, other state) |
|---|---|---|
| Prospects/Leads | Pass. The menu, page title and heading say "Prospects/Leads". Prospect saved. | Not needed (already a customer) |
| "+ New enquiry" link on the quotation form | Pass. The help text now reads "Client and enquiry details are auto-filled from the selected enquiry…". The link opens the enquiry form, where entry 1 was entered. | Not needed (same link) |
| 1 Enquiry / Lead | Pass. Contact from the prospect. | Pass. Existing client. |
| Follow-up | Pass. Next action becomes "Measure the floors". | Pass. Next action becomes "Measure the wall". |
| Prospect → customer | Pass. The enquiry was moved to the Party master customer. | Not needed |
| 2 Site visit | Pass | Pass |
| 3 Quotation: Contact Person, Site Name, items | Pass. Labels "Contact Person" and "Site Name"; both saved. Live total 32,160.00 = saved total. | Pass. "Inter-state" shown; total 1,39,240.00. |
| 3 BOQ document uploaded with the quotation | Pass. "…created with its BOQ document"; listed on the quotation as category BOQ. | Pass |
| 4 Approval | Pass. Approved at once (within the limit). | Pass. The confirmation box names the limit. The quotation is in the 4 Approval list; Admin approves it (the automated test also checks that the Sales user is refused). |
| PO opened from an approved but unsent quotation | Pass. Message: "QT/26-27/0010 Rev 0 is Approved but not sent yet. Open the quotation and click Mark as sent, then enter the PO." A save is refused with the same message (automated test). | Pass (same message) |
| 5 Quotation sent: Mark as sent | Pass. Confirmation box, then status "Sent". The message is gone from the PO page. | Pass |
| 6 PO / Agreement: items and value | Pass. 2 items; the PO value updates live to 27,750 (item total); 1 Customer PO PDF uploaded with it. | Pass. 2 items; 1,18,000; Agreement PDF. |
| 6 PO delivery dates | Pass. Target date 27/11/2026 (already passed). The "Revised delivery date" box appears once the target has passed. | Pass. Target 24/11/2026 and revised 03/12/2026: refused without a reason ("Enter the reason for the revised delivery date."), with the entered fields kept; then saved with a reason. |
| Plant deployment: upload | Pass. "Upload plant deployment" in the PO page header, popup, Submit. | Pass. From the PO list's "Upload" button; the list then shows "1 file" for both. |
| Plant deployment: download | Pass. "Download plant deployment" appears in the header and downloads the file with its contents. | Pass (automated test) |
| Dashboard and Pending deliveries | Pass. The "Delivery overdue" tile shows 1, in red, and opens Pending deliveries filtered to overdue (only LW/PO/B29-501, "Overdue 2 day(s)"). | Pass. "All pending deliveries" lists both; entry 2 shows the revised date, its reason and "Due 03/12/2026" (not overdue). |
| Create Sales Order | Pass. SO/26-27/0003 opens on the Sales Order page. | Pass. SO/26-27/0004. |

## Sales flow

| Step | Entry 1 (CGST + SGST) | Entry 2 (IGST) |
|---|---|---|
| Sales Order page on its own | Pass. `/sales/orders`: heading "Sales Order", no tax invoice card, a "Tax Invoice" button, "SO No.". A new order shows "(Auto-generated on save)". | Pass |
| Send for approval | Pass. Confirmation box, then "Pending approval". | Pass |
| Admin approves | Pass. The automated test also checks that the Sales user is refused. | Pass |
| Tax Invoice page on its own | Pass. `/sales/invoices`: heading "Tax Invoice", no sales order card. Labels "PO No." and "Vehicle No."; "Tax Invoice No. (Auto-generated on save)". | Pass |
| PO No. drop-down | Pass. After the party is picked it shows only "PO LW/PO/B29-501 · SO/26-27/0003". | Pass. Only "PO CG/WO/B29-77 · SO/26-27/0004". |
| Lines with balances | Pass. "Max 15 / Max 15"; the rate is read-only from the order. | Pass. "Max 10 / Max 1". |
| Live totals = saved totals | Pass. 22,050 / 1,692 / 1,692 / 25,434. | Pass. 74,000 / IGST 13,320 / 87,320. |
| Tax invoice PDF downloads | Pass. A real 1-page PDF. | Pass |
| PDF header and parties | Pass. See "Tax invoice PDF checks". | Pass |
| PDF item columns | Pass. Only CGST % and SGST % on the rows; no CGST or SGST amount columns. | Pass. IGST % and the IGST amount on each row. |
| Part no under the description | Pass. "Boston fern 3 ft in pot", then "Part no: LW-FERN-3" on the line below. | Pass |
| PDF totals arithmetically right | Pass. See "Key figures". | Pass |
| Credit note | Not applicable | Pass. CN/26-27/0001 for 1 panel; only that PO line filled. 11,000 + IGST 1,980 = 12,980. The PDF title is "CREDIT NOTE". |

### Tax invoice PDF checks (commit 1740fca)

The PDFs were converted to text and measured with pymupdf.

| Check | Result |
|---|---|
| Title box centred in the header | Pass. "TAX INVOICE" / "CREDIT NOTE" is centred at x = 299.0 on a page whose centre is x = 297.6. |
| Header shows only the title and the meta rows | Pass. Invoice no and date, PO no and date, place of supply, reverse charge, supply and unit. No company block in the header. |
| Header room | Pass. The Bill from / Bill to boxes start right under the meta rows (y = 159). |
| "Bill from" box left, "Bill to (recipient)" box right | Pass. Bill from at x = 35, Bill to at x = 304. |
| No Ship to box | Pass. No "Ship to" anywhere in the 3 PDFs. |
| Bill to always has a GSTIN line | Pass. Both entries print their GSTIN. "Unregistered" for a customer without a GSTIN is checked in the automated test (rendered with the GSTIN blank). |
| Totals unchanged | Pass. Same figures as on screen and in the database. |

### Admin › Masters › Company: "Bill from (tax invoice)"

| Check | Result |
|---|---|
| New section shown | Pass. Name, GSTIN and address fields; the placeholders show the company's own values. |
| Bill from GSTIN of another state (29…, company 27…) | Pass. Refused: "The Bill from GSTIN must be of the same state as the company GSTIN (27): GST on invoices is worked out from the company's state." The entered values are kept on the form. |
| Bill from set (name, address, 27… GSTIN typed in lower case) | Pass. Saved in upper case. The PDF prints it in the Bill from box with "State Maharashtra (27)", in "For … Authorised signatory" and in the footer line. Grand total unchanged (87,320.00). |
| Name and address blank, GSTIN set | Pass. The PDF prints the company's name and address with the Bill from GSTIN. |
| All blank | Pass. The PDF prints the company's own name and GSTIN again. |

## Key figures checked

| Document | Lines | Taxable value | CGST | SGST | IGST | Grand total |
|---|---|---|---|---|---|---|
| Quotation 1 | 15 × 1,200 (18%) + 15 × 650 (12%) | 27,750 | | | | 32,160.00 |
| Quotation 2 | 10 × 11,000 + 1 × 8,000 (18%) | 1,18,000 | | | | 1,39,240.00 |
| Invoice 1 | 10 × 1,200 = 12,000 (9% + 9%); 15 × 650 = 9,750 (6% + 6%); P&F 300 at 18% | 22,050 | 1,080 + 585 + 27 = 1,692 | 1,692 | 0 | 22,050 + 3,384 = **25,434.00** |
| Invoice 2 | 6 × 11,000 = 66,000; 1 × 8,000 (18%) | 74,000 | 0 | 0 | 11,880 + 1,440 = 13,320 | **87,320.00** |
| Credit note | 1 × 11,000 (18%) | 11,000 | 0 | 0 | 1,980 | **12,980.00** |

Checks on the PDF figures:
- Row totals in the PDF: 14,160 and 10,920 (invoice 1); 77,880 and 9,440 (invoice 2).
- The HSN summary, the P&F note ("GST 54.00") and "Amount in words" all agree with the totals.

PO balances after billing:
- Entry 1: ferns 5, pots 0.
- Entry 2: panels 4, pump 0.

## AMC flow

| Step | Entry 1 (Lotus Workspaces) | Entry 2 (Chennai Greens) |
|---|---|---|
| Plant master Rate | Pass. B29 Areca Palm 450 saved as 450.00. "12.345" refused ("at most 2 decimals"). | Pass. B29 Snake Plant "₹1,234.5" saved as 1,234.50. |
| Client Inventory: Rate pre-filled | Pass. Picking the plant fills the Rate box with 450.00 (1,234.50 for Snake Plant). | Pass |
| Rate typed or left empty | Pass. Snake Plant typed as "1,100" and saved as 1,100.00. | Pass. Rate box emptied, saved as empty (follows the Plant master). |
| Amount and totals | Pass. Live: 4,500.00 + 22,000.00; Location and customer total 26,500.00, the same after save. | Pass. 8 × 450 = 3,600.00. |
| Plant master rate changed (Areca 450 → 500) | Pass. The typed rates stay (450 / 1,100). | Pass. The entry follows: 500.00, amount 4,000.00. |
| Client CSV Rate column | Pass. "450.00", "1,100.00". | Pass. "500.00". |
| AMC Tracker contract | Pass. AMC-0019. Gardener filled in from the client. | Pass. AMC-0020, with a "Renewal due … in 16 day(s)" alert. |
| AMC Report | Pass. Green row, "366 day(s) left". | Pass. Red row, "16 day(s) left". |
| Return & Replace: entries offer their rate | Pass. 450.00 and 1,100.00 (the entry's own; the Plant master is now 500). AMC type and gardener filled in from the contract. | Pass. 500.00 (Plant master). |
| Over the entry's qty | Pass. 11 of 10 is marked red at once. The save is refused with "At most 10 (the plant qty in the AMC Client Inventory)", with the rows kept. | Not applicable |
| Save with Rate and Amount | Pass. RR-0018: 2 × 450 = 900.00, and 3 × a typed 1,050.50 = 3,151.50; total 4,051.50. "Planter qty" is disabled for the entry without a planter. | Pass. RR-0019: 1 × 500 = 500.00. |
| Rate changed on edit | Pass. 450 → 475: total 4,101.50, saved. The inventory rate (450) is not changed. | Not applicable |
| Return history | Pass. Per Location and entry: rate 475.00, amount 950.00, 1,050.50 and 3,151.50, totals. | Pass. "Open", 500.00. |
| Return & Replace list and CSV | Pass. CSV rows with Rate and Amount: 475.00 / 950.00 and 1,050.50 / 3,151.50. | Pass. 500.00 / 500.00. |
| AMC dashboard | Pass. Opens; new contracts counted. | Pass. AMC-0020 under Renewal alerts. |

## Bugs found

None in the application. Every step behaved as specified in the automated tests and in the browser.

## Questions and observations (not changed)

1. **A future replace date counts as "Replaced".**
   - What happens: RR-0018 was saved on 29/11/2026 with replace date 30/11/2026 (tomorrow). The history at once shows "Replaced 1× (2 qty), last 30/11/2026" with the status "Replaced".
   - Why: the replace date only has to be on or after the request date; a date in the future is allowed (`app/Http/Requests/Amc/AmcReturnRequest.php:165-170`).
   - Question: should a future replace date be refused, or shown as "Planned" until that day?
2. **An inventory entry that follows the Plant master stops following it after the next save.**
   - What happens: on the edit page, an entry without its own Rate shows the Plant master's rate pre-filled in the Rate box. If the user saves the client without clearing that box, the master's rate is stored as the entry's own rate. A later change in the Plant master then no longer reaches that entry.
   - In the browser the box was cleared by hand before saving, so entry 2 kept following the master.
   - Question: is that intended?
3. **AMC Client Inventory saves entries without a Location.**
   - What happens: Location 1 is optional (`app/Http/Requests/Amc/AmcClientRequest.php:115`). If the Location box above the rows is left empty, the entries are saved without one.
   - In the browser the Location was first missed because the hidden per-row field was filled by script instead of the visible "Location" box; it was then typed in the box and saved correctly.
   - Return & Replace picks entries by Location, so an entry without one is hard to reach there.
4. **New credit note: the card title does not follow the Invoice type drop-down.** When "Credit" is chosen on a new entry, the card still says "Tax Invoice" and the button "Save tax invoice" until it is saved. After saving it shows "Credit Note" correctly.
5. **Different messages for the same rate rule.**
   - Plant master: "The rate can have at most 2 decimals."
   - Client Inventory and Return & Replace: "Enter the rate with at most 2 decimals, e.g. 120.50."
6. **Save buttons not labelled "Submit"** (observation only). Every AMC form and the Plant deployment popup say "Submit". These do not:

   | Page | Button label |
   |---|---|
   | Party master | "Save party" |
   | Item master | "Save item" |
   | Prospects/Leads | "Save prospect" |
   | Enquiry | "Save enquiry" / "Save changes" |
   | Follow-up | "Save follow-up" |
   | Site visit | "Save site visit" |
   | Quotation | "Save quotation" / "Save changes" |
   | PO | "Save PO" / "Save changes" |
   | Sales order | "Save changes" |
   | Tax invoice | "Save tax invoice" |
   | Admin › Masters › Company | "Save company details" |

## What the automated tests now cover

- **`CrmSalesEndToEndTwoEntriesTest`**, new test. Both entries through:
  - Prospects/Leads title;
  - the quotation form ("+ New enquiry" link, help text, Contact Person / Site Name / BOQ document labels), and the enquiry form it links to;
  - enquiry, follow-up and site visit;
  - quotation with a BOQ file (document category BOQ, total);
  - approval below and above the limit (Sales user refused);
  - the "approved but not sent" message on the PO page and the refused PO save;
  - Mark as sent;
  - PO with items, target date in the past (overdue) and revised date (refused without a reason, then saved, items kept);
  - Plant deployment upload from the PO header and from the PO list, the header download link and the download;
  - "1 file" in the PO list;
  - Dashboard Delivery overdue tile (1, red, link to overdue) and Pending deliveries (all / overdue only);
  - Create Sales Order;
  - separate Sales Order and Tax Invoice pages ("SO No.", "Tax Invoice No. (Auto-generated on save)", "PO No.", "Vehicle No.");
  - send for approval, Admin approves (Sales user refused);
  - PO No. drop-down and balances;
  - CGST + SGST and IGST invoices, and a credit note;
  - PDF download, PDF layout (title centred, Bill from / Bill to, no Ship to, CGST / SGST amounts off the rows, IGST amount kept, "Part no:" under the description, "Unregistered" GSTIN line), totals adding up, and the PDF as drawn by dompdf;
  - Admin › Masters › Company Bill from: printed, other state refused, name-only falls back, all blank falls back.
- **`AmcEndToEndTest`**, new test. Both entries through:
  - Plant master Rate (typed with ₹ and comma; 3 decimals refused);
  - the Client Inventory template rates;
  - "Submit" labels on the client and return forms;
  - typed / empty / negative Rate; amounts and totals; Plant master change (typed kept, empty follows); CSV Rate column;
  - Tracker contracts and AMC Report colours;
  - Return & Replace entries' rate, the row template, over-qty refused, rows with default and typed rates, Amount and total, rate changed on edit (inventory unchanged);
  - history rate and amount; list and CSV Rate and Amount;
  - dashboard.

## Clean-up

- **Copy database:** `nursery_e2e_check` was dropped. `nursery` and the pre-existing `nursery_xl_t` remain. The dump file used to make the copy was deleted from the scratchpad.
- **Server:** the port 8001 server was stopped, and nothing answers on 8001.
- **Uploaded files:** 6 files the browser run uploaded were deleted from `storage/app/private`. Their 4 empty folders (`documents/customer_po/38`, `documents/customer_po/39`, `documents/quotation/13`, `documents/quotation/14`) were removed too. The file list of `storage/app/private` is now identical to the list taken before the run.

  | Folder | File | Original name |
  |---|---|---|
  | `documents/quotation/13/` | `WYbCHhKTlqEHGvqhpEneFHgsH6JONTH1QuS8CJ86.pdf` | lotus-boq-b29.pdf |
  | `documents/quotation/14/` | `kAXy6Mn2EB3JMjuEuwiVcXyGy6tLvwK9jBFtNYMv.pdf` | chennai-boq-b29.pdf |
  | `documents/customer_po/38/` | `uvZ5DkZUqa2VAgbpojOMxuLcaiYgMY2nLqubOMEH.pdf` | LW-PO-B29-501.pdf |
  | `documents/customer_po/38/` | `saqUNvbczDy4w2bm02ljp9hn9nxrcPrkSUVJDy2q.csv` | lotus-deployment-b29.csv |
  | `documents/customer_po/39/` | `JHnwDE2JN9XJtMWKVmi335viERmiYp5MRi1dHKrJ.pdf` | CG-WO-B29-77-agreement.pdf |
  | `documents/customer_po/39/` | `cXpfFZhWqm6ox04ZBTu67EcvfJegUXS87LQTxuF1.pdf` | chennai-deployment-b29.pdf |

- **Downloaded PDFs:** the invoice PDFs fetched for the text check were saved only in the session scratchpad, not in the project.
- **Not changed:** `.env`, application code, and the "nursery" database. Nothing was committed or pushed.

## Not covered

- Phone-width layout (checked in earlier rounds).
- Debit notes, cancelling an invoice, export (foreign currency) customers.
- AMC CSV import, the access-rights checks and the employee photo upload (all covered by earlier rounds and the existing AMC tests).
- In the browser:
  - the forms were filled by script on the real pages, and the save buttons were clicked;
  - the Sales-user refusals were checked only in the automated tests (the browser ran as Admin);
  - PDFs were fetched over HTTP with an Admin session and converted to text; one page was also rendered as an image and looked at.
