import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'invoice-installments',
  title: 'Due dates',
  summary: 'Every installment of the active invoices in one list: filter, group, collect and move due dates.',
  sections: [
    {
      id: 'overview',
      title: 'What it is',
      blocks: [
        {
          type: 'paragraph',
          text: 'The module is under **Accounting › Receivables › Due dates**. It shows **the installments of every active invoice** (the due dates created when an invoice is issued or rebalanced) in a single list, with customer, work order, company, sites, amount, collected and residual.',
        },
        {
          type: 'paragraph',
          text: 'Due dates **cannot be created or deleted** here: they appear and disappear only with the invoice. From this list you can **open the invoice**, **record or clear a collection** and **change the date and method** of an open installment.',
        },
        { type: 'paragraph', text: 'The **Customer** column shows the name followed by the **VAT number** (e.g. *Rossi Srl - 01234567890*); when the registry has no VAT number the **tax code** is shown, and just the name when it has neither.' },
      ],
    },
    {
      id: 'filters',
      title: 'Filters and quick filter',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **quick filter** above the list chooses which installments to see: **Not collected** (default: installments not yet collected), **Due** (not collected, due date not yet passed), **Overdue** (not collected, past due date), **Collected** or **All**. It acts on the **Status** and **Overdue** columns: if you change them by hand from the column filters, no tab is selected.',
        },
        {
          type: 'table',
          headers: ['Column', 'Meaning'],
          rows: [
            ['**Status**', 'Not collected, Collected. A partial collection closes the installment at the collected amount and moves the residual to another installment.'],
            ['**Overdue / Days overdue**', 'An open installment with a due date before today is overdue; days overdue count from the due date.'],
            ['**Amount / Collected amount / Residual**', 'Installment amount, what has been collected and what is left.'],
            ['**Collection account**', 'The bank account the installment was collected on; filter it by picking one or more accounts.'],
          ],
        },
        {
          type: 'paragraph',
          text: 'As in every list you can sort columns, search, use the **advanced filters** and save **filter views**.',
        },
      ],
    },
    {
      id: 'grouping',
      title: 'Grouping',
      blocks: [
        {
          type: 'steps',
          items: [
            'Open **Group by** above the table and tick one or more columns (**Customer**, **Work order**, **Company**, **Company site**, **Operational site**, **Method code**, **Collection account** or **Due month**): the order you tick them in is the order of the levels.',
            'Each group shows the number of installments and the totals of **Amount**, **Collected** and **Residual**: expand it to see the next levels or the installments.',
            'You can group up to **3 levels**; remove a level with the **x** on its chip, or use **Clear grouping** to go back to the flat list.',
          ],
        },
        {
          type: 'note',
          text: 'Installments without a site (offer with no company or operational site) end up in the group with no value. Active filters also apply to groups and their totals.',
        },
      ],
    },
    {
      id: 'totals',
      title: 'Totals',
      blocks: [
        {
          type: 'paragraph',
          text: 'At the bottom of the list you find the totals of **Amount**, **Collected** and **Residual** computed on **all** the installments of the current filter, not just the visible page. If you are not allowed to see an amount, its total is not shown.',
        },
      ],
    },
    {
      id: 'edit-due-date',
      title: 'Editing the due date',
      blocks: [
        {
          type: 'steps',
          items: [
            'On the row of an uncollected installment double-click the **Due date** or **Method** cell (edit permission required).',
            'Change the value and confirm: only that cell is saved, right away. Esc cancels.',
            'Installments with a collection stay read-only: clear the collection first.',
          ],
        },
        {
          type: 'list',
          items: [
            'The new date cannot be earlier than the invoice **document date**.',
            'The method code must be the code of an existing payment method; leave it empty for none.',
            'The **amount** cannot be changed here: rebalance the invoice from its edit form.',
          ],
        },
        {
          type: 'warning',
          text: 'An installment with a **collection** cannot be edited: saving is refused. Clear the collection first, then edit the due date.',
        },
        {
          type: 'paragraph',
          text: 'If a later rebalancing of the invoice involves open installments, the date and method you set are **kept**.',
        },
      ],
    },
    {
      id: 'collections',
      title: 'Collections',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Record collection** (on open installments) and **Clear collection** (on collected ones) actions are the same as in the invoice detail, with the same rules: for a partial collection choose whether to **spread the residual** over the next installments or create **a new due date** for the residual; clearing asks for confirmation and restores the previous schedule.',
        },
        {
          type: 'paragraph',
          text: 'The **Open invoice** action shows the document in a side panel, without leaving the list. The collection actions need the collect permission and opening the document needs the permission to view invoices.',
        },
      ],
    },
    {
      id: 'write-off',
      title: 'Write-off and bad debt',
      blocks: [
        { type: 'paragraph', text: 'If in the **Record collection** dialog you enter an amount **lower** than the installment, the remainder is handled with three choices: **Spread over following installments**, **New due date for the remainder** or **Write-off / bad debt**, which closes the difference without collecting it.' },
        { type: 'list', items: ['**Write-off**: the difference is a rounding or a minimal gap, to be waived.', '**Bad debt**: the receivable cannot be recovered and is written off.', 'Choose the **Reason** (required) and, if you wish, add a **Note (optional)**. The **Write-off amount** is not typed: it is computed as the installment minus the amount entered.', 'If the remainder is within the **threshold** (default 5 euro) **Write-off** is suggested; above it **New due date** is suggested. You can always change the choice.', 'A **total bad debt** is done with amount **0**: it is allowed only with **Write-off / bad debt**, and no account is needed.'] },
        { type: 'paragraph', text: 'The installment shows as **Collected** with the **Write-off** or **Bad debt** label and the closed amount. **Clear collection** also removes the write-off and restores the installment.' },
        { type: 'note', text: 'The write-off **does not move cash and bank balances** and generates no commissions: the installment is closed but no money enters an account. It is not available in **Bulk collection**.' },
      ],
    },
    {
      id: 'collection-account',
      title: 'The collection account',
      blocks: [
        { type: 'paragraph', text: 'The **Record collection** dialog has an **Account** field (optional): it says which bank, cash or card account the money came into. The **invoice account is proposed**; you can change or clear it, and when cleared the invoice account applies. The collection then shows in the **Account statements** of that account.' },
        { type: 'note', text: '**Clear collection** also resets the chosen account. A collection with no account at all (neither on the installment nor on the invoice) ends up in the **To verify** box of the Account statements.' },
      ],
    },
    {
      id: 'bulk-collection',
      title: 'Bulk collection',
      blocks: [
        {
          type: 'paragraph',
          text: 'To record a customer’s payments on several installments at once use the **bulk collection**. It is available only while the list is **grouped by Customer**.',
        },
        {
          type: 'steps',
          items: [
            'In **Group by** tick **Customer**: selection checkboxes appear next to the installments not yet collected.',
            'Expand the customer and tick the paid installments. They must all belong to **the same customer**.',
            'Open **Actions** in the toolbar and choose **Collect selected**.',
            'In the dialog set the **Collection date** (one for every row, today by default) and enter the **collected amount** of each installment. At the bottom you see the **Total collected** next to the **Total selected**.',
            'Press **Save**.',
          ],
        },
        {
          type: 'list',
          items: [
            'The amount fields start **empty**: a row left empty or at 0 is **not collected**.',
            'The amount cannot **exceed** the installment: the field shows an error and **Save** stays disabled.',
            'With an amount **lower** than the installment, the installment closes at that amount and a **residual installment** is created with the difference and the **same due date** as the original one (if that date has passed, the residual is overdue right away).',
            'The **Account** field is optional: if left **empty**, each collection goes to the account of **its own invoice**; if you pick one, it applies to every row.',
            'Saving is **all or nothing**: if a row is not valid (for example the installment was collected meanwhile) nothing is recorded and the row is flagged.',
          ],
        },
        {
          type: 'note',
          text: 'To undo one of these collections use **Clear collection** on the single installment: the schedule goes back to what it was and the residual installment is removed.',
        },
      ],
    },
    {
      id: 'export',
      title: 'Export',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Export** button in the toolbar produces a **CSV or Excel** file with the installments of the current filter, search and sort. The export is **always flat**: grouping is not reflected in the file (the group columns, such as Customer or Work order, can still be exported). Columns you cannot see are left out. Export permission required.',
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
            ['See the list and the **Due dates** menu', 'View due dates'],
            ['Edit the **Due date** and **Method** cells', 'Edit due dates (and the permission on the single field)'],
            ['**Record / Clear collection**, **Bulk collection**', 'Record collections'],
            ['**Open invoice**', 'View active invoices'],
            ['**Export**', 'Export due dates'],
          ],
        },
        {
          type: 'note',
          text: 'Amount, collected and residual can be hidden by field permissions: in that case the columns, totals and groupings that use them are not available.',
        },
      ],
    },
    {
      id: 'reconciled-lock',
      title: 'Collections ticked on the bank statement',
      blocks: [
        { type: 'paragraph', text: 'When the collection of an installment is **ticked** in the account statement, **Clear collection** (and recording it again) is disabled and the reason is shown. Untick the row in the statement first.' },
      ],
    },
    {
      id: 'compensation',
      title: 'Compensation',
      blocks: [
        { type: 'paragraph', text: 'On an open installment the **Compensate** action opens the dialog with that installment already chosen: pick the payable installment of the same registry and company. You need both the collect and the pay permissions. When the residuals differ choose **Spread** or **New installment** for the remainder.' },
        { type: 'paragraph', text: 'On a compensated installment **Clear collection** is disabled and the reason is shown: undo the compensation from the registry **Ledger**.' },
      ],
    },
    {
      id: 'link-filter',
      title: 'Opening the page already filtered',
      blocks: [
        { type: 'paragraph', text: 'The address accepts `?quick=` with **unpaid**, **due**, **overdue**, **paid** or **all**: the page opens with that quick filter active (an unknown value keeps the default). The Treasury overview uses it: **Open** opens **unpaid**, **Not yet due** opens **due**, **Overdue** and the overdue bands open **overdue**.' },
      ],
    },
  ],
}

export default guide
