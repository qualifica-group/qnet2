import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'purchase-invoices',
  title: 'Passive invoices',
  summary: 'Supplier invoices and proformas: register them from scratch or from ODAs, lines with cost sub-account and work order, installments and attachments.',
  sections: [
    {
      id: 'overview',
      title: 'What it is',
      blocks: [
        {
          type: 'paragraph',
          text: 'The module is under **Accounting › Payable › Passive invoices**. It collects the **invoices and proformas received from suppliers**: each document has its **lines** (each with a **cost sub-account** and, if needed, a **work order**), its payment **installments** and the supplier **attachments**.',
        },
        {
          type: 'paragraph',
          text: 'A document can be created **from scratch** or **from one or more ODAs** of the same supplier and company. The linked ODAs are always visible in the document sheet. The net amounts of lines with a **work order** feed the work order\'s **actual cost** (Costs tab), in place of the linked ODA lines.',
        },
        { type: 'paragraph', text: 'The **Supplier** column shows the name followed by the **VAT number** (e.g. *Rossi Srl - 01234567890*); when the registry has no VAT number the **tax code** is shown, and just the name when it has neither. The same format appears in the header and in the **Supplier** field of the document sheet.' },
      ],
    },
    {
      id: 'list',
      title: 'The list',
      blocks: [
        {
          type: 'paragraph',
          text: 'The list has **one row per document**: type, supplier number, date, supplier, company, company bank, linked ODAs, **total**, **paid**, **residual** and **payment status**. Expand the document row to see its **Lines**, **Installments** and **linked ODAs** (with the ODA permission, each one links to the order) without opening the record. In **Installments**, with the pay permission, each installment offers **Record payment** or **Clear payment**. As in every list you can sort, search, filter, save views and export.',
        },
        { type: 'paragraph', text: 'From each column menu you can filter by **type**, **number**, **date**, **supplier**, **company**, **company bank** and **linked ODAs**; the amounts (**total**, **net payable**, **paid**, **residual**) are filtered by condition (equals, greater than, less than, in range); the **payment status** is filtered by picking one or more statuses (paid, not due, overdue, seriously overdue). A document with no installments counts as not due.' },
        { type: 'paragraph', text: 'Above the list the **All**, **Proforma**, **Invoices** and **Payslips** tabs filter by document type; the list opens on **Invoices**.' },
        {
          type: 'table',
          headers: ['Action', 'What it does'],
          rows: [
            ['**View**', 'Opens the document sheet, where everything is edited: every field has the **pencil** (press it, change, **Save**; only that field is saved). In **Header** you change date, payment, bank, sites, default cost sub-account and work order (proformas only; with payments date and payment are locked; supplier and company do not change). In **Registration and notes** you enter the supplier **number** and the notes, editable after registration too. In the **Lines** section (proformas only) each line has the **pencil** (it opens in place, change it and press **Save**) and the **trash** (asks for confirmation; not on the last line); **Add line** offers a catalog or free-text line that opens in edit mode. The installments are recalculated on save.'],
            ['**Document date** (cell)', 'On proformas without payments the date can also be changed directly in the list, with a double-click.'],
            ['**Delete**', 'Deletes the document after confirmation (proformas without payments only).'],
            ['**Activity**', 'Change history of the document.'],
          ],
        },
        {
          type: 'note',
          text: 'The actions you see depend on your permissions and on the document state: the ones not allowed do not appear.',
        },
      ],
    },
    {
      id: 'create',
      title: 'Registering a document',
      blocks: [
        {
          type: 'steps',
          items: [
            'Press **New passive invoice** and choose **Supplier**, **Company**, **Document date** and **Payment method** (and, if needed, account, sites, notes).',
            'Add the **lines**: from the product catalog, free ones or from an ODA. If the supplier has invoiceable orders for that company, the **Invoiceable purchase orders** box lists them with code, date and total: the arrow opens the order rows still to invoice (description, **ordered** quantity, quantity **to invoice**, price) and **Add** brings them into the document, where you can adjust the quantities. For each line set description, quantity, price, VAT, **cost sub-account** (required) and **work order**. The header cost sub-account and work order are only the value proposed to new lines; for a catalog line, if the header has none, the cost sub-account is proposed from the product (when it has a default one).',
            'If needed, enter **Withholding tax** and **ENASARCO charged to the company** (optional, in the **Withholdings** section).',
            'Check the **totals**, including the **Net payable**, and the **installment preview**, generated from the payment method.',
            'Press **Save**.',
          ],
        },
        {
          type: 'list',
          items: [
            'A document has 1 to 200 lines.',
            'Line amounts are computed with the quantity at 3 decimals; an empty VAT counts as 0. VAT is computed once per rate on the taxable amount of the lines, as in the electronic invoice, and split over the lines; the document totals are the sum of the lines.',
            'Supplier and company **cannot be changed** after creation.',
          ],
        },
      ],
    },
    {
      id: 'from-orders',
      title: 'Registering from ODAs',
      blocks: [
        {
          type: 'paragraph',
          text: 'From the detail of an ODA that is **Approved**, **Sent to supplier**, **Partially fulfilled** or **Fulfilled** press **Register invoice**: the editor opens with the order lines already filled in (description, product, quantity, price, VAT, cost sub-account, work order) and the ODA linked. You can add other ODAs of the same supplier and company and edit, add or remove lines.',
        },
        {
          type: 'warning',
          text: 'Order lines are billed **by quantity**, also across several documents. The proposed quantity is the one still to be billed: both a **proforma** and an **invoice** can cover the ordered quantity not yet billed; if the line residual has been closed, the ceiling is the received quantity. Each line from an ODA shows the available **maximum** (“max X”) and a higher quantity is rejected. The same document can hold several lines of several ODAs, as long as they share the same supplier and company.',
        },
        {
          type: 'list',
          items: [
            'Changing the **document type** does not modify the lines from ODA: they stay as you filled them in.',
            'If the draft comes out empty, the order has nothing left to bill.',
            'The editor and the sheet **number** field warn that saving as **Invoice** registers the receipt of the quantities not yet received (see “Proforma and invoice”).',
          ],
        },
      ],
    },
    {
      id: 'proforma-invoice',
      title: 'Proforma and invoice',
      blocks: [
        {
          type: 'paragraph',
          text: 'As with active invoices, the document starts as a **proforma**. It becomes an **invoice** when, on the sheet (**Registration and notes** section), you enter the supplier document **number**.',
        },
        {
          type: 'list',
          items: [
            'Saving as **Invoice** (or giving a proforma the supplier number) automatically registers **a receipt** on each linked ODA for the billed quantities not yet received: dated as the document, note “Ricezione da fattura n. X”; the ODA status and the linked RDA lines are updated. With several ODAs, one receipt per ODA is registered. The **proforma does not receive**. The **Register receipts** permission is not needed.',
            'If an ODA is not receivable (draft, in validation, cancelled) and a receipt would be needed, the invoice is refused.',
            'The automatic receipt appears in the ODA as “from invoice no. X” and cannot be cancelled while the invoice exists; if the invoice goes back to proforma the receipt stays.',
            'An **invoice** is **locked**: lines, amounts, supplier, date and deletion are rejected.',
            'Changing or clearing the number and date of an invoice requires the **Correct/undo registration** permission and is recorded in the activity; clearing the number turns the document back into a proforma.',
            'The supplier number must be **unique** for the same supplier and year among invoices; it does not apply to proformas.',
          ],
        },
      ],
    },
    {
      id: 'installments',
      title: 'Installments and payments',
      blocks: [
        {
          type: 'paragraph',
          text: 'Installments are generated from the **payment method** and, when editing a proforma without payments, they are **recalculated**. The installments add up to the **Net payable**, not to the document total. If payments exist, date, method, supplier, **Withholding tax** and **ENASARCO** are frozen and the installments are **rebalanced** leaving the paid ones intact. Payments are recorded on the single installments: in the **Installments** section of the record or of the expanded row, with **Record payment** and **Clear payment** (the pay permission is required), or from **Accounting › Payable › Payable installments**, where the **Open document** action leads to the document sheet.',
        },
        {
          type: 'note',
          text: 'A document with recorded payments cannot be deleted: clear the payments first.',
        },
      ],
    },
    {
      id: 'documents',
      title: 'Attached documents',
      blocks: [
        {
          type: 'paragraph',
          text: 'In the document sheet the **Documents** section keeps the supplier PDF or other files. Uploading and deleting files requires the attachment permissions. Deleting the document also removes its attachments.',
        },
      ],
    },
    {
      id: 'withholdings',
      title: 'Withholding tax, ENASARCO and net payable',
      blocks: [
        {
          type: 'paragraph',
          text: 'A passive invoice can carry two withholdings, entered by hand: **Withholding tax** and **ENASARCO charged to the company**. If left empty they count as zero and nothing changes.',
        },
        {
          type: 'list',
          items: [
            '**Net payable** = document total − withholding tax − ENASARCO. It appears in the editor totals and in the record and must stay greater than zero: the withholdings must be less than the document total.',
            'The **installments** are computed on the net payable: the withholding reduces the taxable share of the installments and the installments add up to the net payable. The supplier **Ledger** and the list show the document at its net payable.',
            'After the **first payment** the two amounts are locked, like the payment date and method.',
          ],
        },
      ],
    },
    {
      id: 'from-settlement',
      title: 'Invoices generated from a statement',
      blocks: [
        {
          type: 'paragraph',
          text: 'Approving a commission statement (see the **Statements** guide) creates a passive invoice with the agent’s withholding tax and ENASARCO. The list and the record show the **From statement n/year** badge, with the link to the statement.',
        },
        {
          type: 'paragraph',
          text: 'An invoice linked to a statement is **locked**: it cannot be edited or deleted and its number does not change, even with the permission to correct the registration. Notes, attached documents, payments and the change of due date and method of unpaid installments remain allowed.',
        },
      ],
    },
    {
      id: 'payslips',
      title: 'Payslips and net pay import',
      blocks: [
        {
          type: 'paragraph',
          text: 'A **payslip** is a document of type **Payslip**: it stands for a person’s **net pay** for one month and is paid like any other document (a single installment, single or bulk payment, bank reconciliation). It has no number and only comes from the net pay import: it cannot be created by hand.',
        },
        {
          type: 'warning',
          text: 'A payslip is **not a cost** in management control: personnel cost comes from **Payroll costs** (the consultant’s cost file). The payslip does appear in the payment schedule, exposure, cash flow and account balances.',
        },
        {
          type: 'steps',
          items: [
            'In the list press **Import net pay** (you need the import and the create permissions).',
            'Choose the labour consultant’s **net pay file** (csv, txt or xlsx) and set the **Payment date**: it becomes the due date of every payslip in the file. A file holds a single month.',
            'Read the **preview**: month, rows, people, companies, **total net pay**, payslips created and updated, suppliers created and linked.',
            '**Errors** (row and column) block the import: fix the file and upload it again. **Warnings** do not block, but should be read (e.g. net pay with no cost row for that person and month).',
            'Press **Confirm import**: the import is **all or nothing** and the list refreshes.',
          ],
        },
        {
          type: 'list',
          items: [
            'Each person is matched by **tax code** and has a **supplier** registry record (already linked, found by tax code or created by the import).',
            'Uploading the same file again **updates** the payslips not yet paid (net pay, due date); if one is already **paid**, even partly, its row is an error and the file is not imported.',
            'On a payslip sheet **only the notes** can be edited; it can be deleted if it has no payments.',
          ],
        },
      ],
    },
    {
      id: 'permissions',
      title: 'Permissions',
      blocks: [
        {
          type: 'table',
          headers: ['Action', 'Permission'],
          rows: [
            ['See the list and the sheet', 'View passive invoices'],
            ['**New passive invoice**, **Register invoice** from the ODA', 'Create passive invoices'],
            ['Editing the sheet and its lines', 'Edit passive invoices'],
            ['**Delete**', 'Delete passive invoices'],
            ['Change or clear the number and date of an invoice', 'Correct/undo registration'],
            ['**Import net pay** (also needs create)', 'Import passive invoices'],
            ['**Export**, **Activity**', 'Export and view activity'],
          ],
        },
      ],
    },
  ],
}

export default guide
