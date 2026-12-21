import type { HelpGuide } from '../../types'
import { recurringEmailSections } from './parts/work-orders-recurring-emails'
import { costsSections } from './parts/work-orders-costs'
import { taskSections } from './parts/work-orders-tasks'
import { listFilterSections } from './parts/work-orders-list-filters'
import { treeSections } from './parts/work-orders-tree'
import { exportSections } from './parts/work-orders-exports'
import { phaseHistorySections } from './parts/work-orders-phase-history'

const guide: HelpGuide = {
  key: 'work-orders',
  title: 'Work orders',
  summary: 'The work to carry out on a won contract.',
  sections: [
    {
      id: 'editing-a-work-order',
      title: 'Editing a work order',
      blocks: [
        {
          type: 'paragraph',
          text: "The work order detail is organised in tabs as in the old QNet. At the top is the header: the title with the client company's name below it and, on the right, the **Processing status** (the badge with the arrow: click it to pick another status, see **Processing status**), the work order **Status** (for example To plan) and the **three-dots** button (**Work order actions**), which gathers the work order's actions: **Work order progress**, **Supervisors and Participants** (the same popup as the Work orders list, see **Table actions**), **Copy data from the offer**, **Request update**, **Request proforma** and, below a separator line, **Force close** (or **Reopen**) and **Delete**; each action shows only if you may use it. Under the header there is a row of tabs: **Info**, **Tasks**, **Documents** (Work order documents and Registry documents), **Administration** (Costs, Active proforma and Passive proforma, with Work order progress below them), **Notes**, then **Workspace notes** (project work orders only), **Email** and **Activity log** where available. On project work orders, at the end of the row, the **Chat** entry with the unread dot opens the conversation in the **Chat** bar at the bottom right. Each tab appears only if you may see it; when a group has a single item available, the tab shows that item directly. Tabs behave like pages: entering the work order opens **Info**; reloading the page keeps you on the tab you were on, and a save inside a tab does not bring you back to Info. At the end of the row, set a little apart, is the **work order title**: clicking it takes you back to Info. Hovering it with the mouse shows the **pencil**: clicking it turns the title into an editable field, **Enter** or the check mark saves, **Esc** or the X cancels. If you clear the field and save, the work order goes back to the automatic title (see **Automatic title**). The pencil appears only if you can edit the work order.",
        },
        {
          type: 'paragraph',
          text: "The **Info** tab has two columns as in the old QNet. On the left: **Client info** (**Company** with the link to the registry, **Registered office** with VAT number and tax code, **Tags**, **Email/PEC**, **Phone**, **Referent 1** i.e. the registry's primary referent, **Referent 2** i.e. the registry's secondary referent (empty when none is set), **Commercial**, **Commercial partner**, **Sector** and **Comments** i.e. the registry's general notes; tap an email, PEC or phone to write or call), then **Work order contract data** (Start date, the link to the Contract, then every product of the work order with its payment fields and the totals Total Consulenza, Total Ente and Total revenue) and **Work order progress**; Supervisors and Participants are managed from the **three dots** at the top (**Supervisors and Participants**). On the right: **Company references and business functions** (Company, Site, Operational site, Business function: the business functions of the Product lines), **Dates** (**Callback date** and **Assignment date**), **Work order description** (Work order no. and Work order type) and below them the flexible fields (**Additional information**), when the product lines bring any. Client info comes from the registry and is edited there; the references come from the quote, read only; a work order with lines from several quotes does not show them. Address, VAT number, tax code and contacts show only if you may view registries and referents. The work order has no Context (Source), Rewards, Document and payment or Task template sections.",
        },
        {
          type: 'note',
          text: "The **Payment status** is not a field of the work order but of **each product**: you find it in **Work order contract data**, under the product. It is no longer a flexible field (neither in the Additional information nor among the categories' flexible fields): the values it had were copied onto the work order's products that had no status.",
        },
        {
          type: 'paragraph',
          text: 'There is no separate edit page: a work order is edited **directly from its detail**, one field at a time, **Additional information** included (every flexible field has its own row). Each Additional information section also has a **pencil beside its title**: it opens a popup with every field of the section (tables included, e.g. the **Inspection visits**) and **Save** records them all at once; **Cancel** or closing the popup discards the changes. Fields owned by an integration stay read-only in the popup too. A section tied to a yes/no field appears only while the field is on: switching it off clears the values of the section. On the detail the Additional information is always open. On the create form, clicking the **Additional information** title collapses or reopens the section: the choice is kept in the browser and applies to every work order.',
        },
        {
          type: 'steps',
          items: [
            'Open the work order from the list.',
            'Hover the field to change and press the **pencil** (or click the value).',
            'Change the value in the control that appears.',
            'Press **Save** (or Enter in text and date fields) to save that field alone; **Cancel** (or Esc, or a click outside the open field) closes it as it was, without saving.',
          ],
        },
        {
          type: 'tip',
          text: "The work order **Description** sits in the yellow box at the top of the right column of the **Info** tab, above **Company references and business functions**, like the General notes in Request management; a long text scrolls inside the box, at most about 300 pixels high: when empty the box invites you to write it; with the pencil (or a click on the text) you write it right inside the box. The former Work order notes became the Description: where there were both notes and a description, the notes text comes first and the description follows after a blank line.",
        },
        {
          type: 'note',
          text: "Whoever is **added** as **Supervisor** or **Participant**, when the work order is created or later (from the list too), receives a **notification** in the bell and by email with the link to the work order. People already on it, a Participant who only changes position and anyone removed receive nothing; nobody is notified of their own changes. Someone who is both Supervisor and Participant receives one notification per role. When the work order is created from a **Task template**, each Supervisor also receives **a single** notification with the number of tasks assigned to them (e.g. \"assigned you the 21 tasks of the work order\"), not one per task.",
        },
        {
          type: 'note',
          text: "When you add a **Supervisor** to a work order (at creation, from the detail or from the list), the work order's **Assignment date** takes today's date, even if it already had one. If you type the date yourself in the same save, yours is kept. Removing a Supervisor or adding only Participants does not change the date. The date belongs to every work order, whatever its category: you edit it in the detail (**Dates** section) and at creation, it is a column of the list (sortable, filterable, exportable and editable in the cell) and in the work order's emails it is the **Assignment date** variable of the Work order category.",
        },
        {
          type: 'note',
          text: 'A field without a pencil cannot be edited by you: your role makes it read-only, or it is chosen only at creation (Work order no., Linked offer). The **Task template** is changed from the **Tasks** tab (see **Tasks: loading a template**). Contract (code and title) and the sections taken from the quote come from the offer, as does the Contract expiry (shown in the table column, edited on the contract); Status and Progress come from the progress records (see the dedicated section).',
        },
        {
          type: 'note',
          text: 'The **Product lines** are chosen when the work order is created and cannot be changed afterwards: in the detail you see them in the **Contract data** section. The Additional information the lines bring in is filled in at creation (the required ones are needed to save).',
        },
      ],
    },
    {
      id: 'row-actions',
      title: "Table actions",
      blocks: [
        {
          type: 'paragraph',
          text: "The **Actions** column of the Work orders list (also in the Work orders sections of a Contract and of a Registry) has the actions of the old QNet: only the **eye**, which opens the work order, and **Supervisors and Participants**, which opens a popup with the people of the work order, stay on the row. Every other action is in the three-dots menu: **Info**, **Notes history**, **Tasks** and **Documents** open the work order in the side panel, straight on that tab, without leaving the list (even if you chose to open records as a full page; Ctrl or Cmd + click opens it in a new browser tab instead); at the bottom of the menu there is **Delete** (see **Deleting a work order**).",
        },
        {
          type: 'paragraph',
          text: "The **Supervisors and Participants** popup shows the work order's people in two groups, each with its head count: **Supervisors** and **Participants**, the latter numbered (Participant 1, 2...) with any **free slots**. With **Add** you search for a colleague and tick them: they are saved at once; ticking them again takes them out. Hovering a person shows their actions: the **X** removes a Supervisor, a Participant's three-dots menu moves them **up** or **down** or **removes** them (their slot stays free and the others keep their number). Every change is saved at once and the confirmation message has **Undo** to go back. Without the permission to change them you see the people but not the commands. The same popup opens in the work order detail from the **three dots** at the top (**Supervisors and Participants**). At the bottom, if you may request proformas, there is **Request proforma**; **Close** closes the popup.",
        },
        {
          type: 'note',
          text: "Tasks and Documents show in the menu only if you can see those tabs, Delete only if you may delete work orders. Force close, Progress, Request update, Request proforma and Activity are no longer row actions: you find them in the work order detail, in the three-dots menu at the top. The progress also opens from the **Progress** cell of the table.",
        },
        {
          type: 'paragraph',
          text: "If you may request proformas, the table also has the **€** column, as in the old QNet: the euro icon is **grey** when the work order has no proforma request, **blue** when a request is waiting to be issued, **yellow** when the requested proformas have been issued. Hovering the icon shows the state. Clicking the grey or blue icon opens the **Proforma issue request** window; the yellow one is not clickable. The column can be sorted (not requested, requested, issued) and filtered by **Not requested**, **Requested**, **Issued**.",
        },
        {
          type: 'paragraph',
          text: "The **Payment status** column shows the payment statuses of the work order's products grouped by typology: the **Consulenza** or **Ente** badge and, beside it, the statuses of that typology's products (for example **Consulenza** Saldato, No status · **Ente** Da pagare). A product without a status counts as **No status**; several products with the same status show it once. Hovering the cell shows each product, with code and name, and its status. The column cannot be sorted. The filter lists the typology and status pairs present, for example **Ente: Da pagare** or **Consulenza: No status**: it keeps the work orders with at least one product in a picked pair, and the filter search also finds just the status or the typology.",
        },
        {
          type: 'paragraph',
          text: "If you see the work orders' **Contract data**, the table also has the **Consultancy amount** and **Total revenue** columns, as in the old QNet. **Consultancy amount** adds up the net amount of the work order's **Consulenza** products. **Total revenue** is the same total as the Contract data tab: the net amount of every product, except those with a **received** supplier commission (usually the **Ente** ones), which count only for that commission. Both can be sorted and filtered by amount (equals, greater than, less than, between).",
        },
        {
          type: 'paragraph',
          text: "The **Last note date** and **Last supervisor note** columns mirror those of the old QNet. **Last note date** shows the date of the latest note written in the work order's **Notes history**, replies included; **Last supervisor note** the date of the latest note written by one of the work order's **Supervisors**. Hovering the date shows who wrote the note, its date and time and its text. Deleted notes do not count; with no notes the cell is empty. Both can be sorted and filtered by date.",
        },
      ],
    },
    {
      id: 'list-editing',
      title: "Quick editing from the list",
      blocks: [
        {
          type: 'paragraph',
          text: "Clicking an editable cell (Title, Work order type, Callback date, Assignment date, Start date, Supervisors, Participants) edits it **directly in the list**, with the **same rules as the detail**: for example the Title and the Start date are mandatory, while the Supervisors and Participants can all be removed; an invalid value is refused and the cell goes back to its previous value.",
        },
        {
          type: 'note',
          text: "**Force closing** is done from the work order detail (with an optional reason), not from a cell. The **Registry** column shows the work order's client, taken from the linked offer: it can be filtered and sorted but not edited. The **Commercial**, **Commercial partner** and **Reporter** columns show the referents of the linked offer (for a work order with lines from several offers, the main offer), filterable (also by **(Blanks)**) and sortable but not editable: picking a commercial in its filter and the **In progress** tab shows how many work orders they have in progress (the number beside the tab). The same goes for the **Contract expiry** column, the expiry date of the contract the work order comes from (date filter, empty when the contract has no expiry). The **Period** column shows the contract period the work order was programmed in: **Initial** or **Renewal N** (see the Contracts guide, Renewing the contract). Work order no., Contract no., Linked offer, Registry, Commercial, Commercial partner, Reporter, Contract expiry, Period, Status, Progress, Created at and Updated at stay read-only. The **Title** column filter finds the work orders whose title **contains** the text you type (for example \"safety\"), with no list of values to tick. The **Company**, **Company site**, **Operational site** and **Business function** (the business functions of the opportunity's product lines) columns show the references of the offer linked to the work order (for a work order with lines from several offers, the main offer), read-only: they are visible by default, also in the category views, and can be filtered (also by **(Blanks)**) and sorted, except Business function.",
        },
      ],
    },
    {
      id: 'people-filters',
      title: "Filtering by person",
      blocks: [
        {
          type: 'paragraph',
          text: "In the filters above the list the **Supervisors** and **Participants** fields let you pick one or more people (type to search them): **Supervisors** keeps only the work orders where at least one of them is **Supervisor**, **Participants** those where at least one of them is **Participant**. Filling in both, a work order must satisfy both. The same two fields are on **Project work orders**, in the **Advanced filters** panel. The **Supervisors** and **Participants** columns of the list also have their own filter by name, with a **(Blanks)** entry for the work orders with nobody in that role.",
        },
      ],
    },
    {
      id: 'work-phase-tabs',
      title: "Working phases",
      blocks: [
        {
          type: 'paragraph',
          text: "At the top right of the **Work orders** page you find the tabs **All**, **To plan**, **In progress**, **Completed**, **Cancelled** and **Terminated**. The phase is the work order **Status** (the **Status** column of the table and the badge at the top right of the detail, beside the three dots), separate from the **Working status** and from progress, and moves on its own as in the old QNet: a new work order is **To plan**; it becomes **In progress** when you add a **Supervisor**; a forced closure moves it to **Completed** (positive closing status) or **Cancelled** (negative); reopening it brings it back to **In progress**, or **To plan** when it has no Supervisors. From the contract: **Cancelled** moves all its work orders to **Cancelled**; **Terminated** moves to **Terminated** only those to plan or in progress, and reactivating the contract puts them back. **All** removes the filter. Every tab except **All** shows how many work orders it holds (only when not zero): the number follows the active filters, so it matches what you see when you open the tab. The tab adds up with the other filters, **Parent category** included: if a work order is missing, check those too.",
        },
      ],
    },
    ...exportSections,
    ...phaseHistorySections,
    ...listFilterSections,
    ...treeSections,
    {
      id: 'force-close',
      title: 'Forced closure and reopening',
      blocks: [
        {
          type: 'paragraph',
          text: 'The forced closure is an **action**, not a field: you find it in the **three-dots** menu at the top right of the detail. It shows if you may edit the work order or you are one of its **Supervisors** or **Participants**.',
        },
        {
          type: 'steps',
          items: [
            'Open the **three dots** and choose **Force close**.',
            'If you wish, write the **reason** (optional). If the work order still has open tasks, the dialog tells you how many will be closed with a negative outcome.',
            'Pick the **Closing status** (required): the list shows the **Closed (won)** and **Closed (lost)** statuses of the work order\'s set and starts on the main lost one. With a won status the work order progress goes to **100%** (an entry dated today is added, unless it was already at 100%).',
            'Press **Close work order**: the status becomes Closed, the Processing status becomes the closing status you picked and the reason, if written, appears among the work order details.',
          ],
        },
        {
          type: 'note',
          text: 'On a force-closed work order the action becomes **Reopen**: after the confirmation the closure is undone and its reason cleared; if the Processing status is a **Closed (lost)** status it goes back to **Open**. Tasks the forced closure closed stay closed.',
        },
      ],
    },
    {
      id: 'progress',
      title: 'Work order progress',
      blocks: [
        {
          type: 'paragraph',
          text: "Progress is recorded by hand and is the **sum** of the percentages of all the records (in the popup, the Percentage column is the increment of each row). The table's **Progress** column shows the total and the date of the latest record; with no records the table cell shows a **+** icon and progress is 0%. The column can be sorted and filtered by percentage (equals, greater than, less than, in range): a work order with no records counts as 0. In the detail, as in the old QNet, the **Work order progress** section shows **Total % reached** and **Last progress**: you find it in the Info tab and at the bottom of the **Administration** tab, under Costs or Proforma (when you may see them).",
        },
        {
          type: 'steps',
          items: [
            'Open the **Work order progress list**: click the **Progress** cell of the table, or, in the work order detail, press **Manage progress** in the Work order progress section (or open the **three dots** and choose **Work order progress**).',
            'The **Total % reached** field shows the sum already recorded. Type the new total (1 to 100) in **Current status %**: it must be greater than the total reached. Enter the **Date** (required).',
            'Press **Confirm**: the record is saved (as the difference from the total) and the popup closes.',
            "To delete a row press the trash in the Actions column, then confirm with the trash or cancel with the X: the total drops by that row's increment.",
          ],
        },
        {
          type: 'note',
          text: 'You record and delete records if you may edit the work order or you are one of its **Supervisors** or **Participants**, otherwise you only see the list. Progress does not change the work order status (see **Working phases**), nor do task statuses; the tasks percentage stays visible in the task board.',
        },
      ],
    },
    {
      id: 'request-update',
      title: 'Update request',
      blocks: [
        {
          type: 'paragraph',
          text: 'With **Request update** you ask for news on the work order: the recipients get an email and a notification with your message and the link to the work order. The action is in the **three-dots** menu at the top of the work order detail; it shows only if you hold the **Request updates** permission and only on a **To plan** or **In progress** work order (not on a Completed, Cancelled or Terminated one). The work order is not changed.',
        },
        {
          type: 'table',
          headers: ['Recipients', 'Who gets the request'],
          rows: [
            ['Participants', 'Every participant; the supervisors still get a copy, marked **CC**.'],
            ['Supervisors', 'Every supervisor of the work order.'],
            ['Participants and supervisors', 'Both groups, as direct recipients.'],
          ],
        },
        {
          type: 'note',
          text: 'The message is **required** (3 to 2000 characters). A group with nobody in it cannot be picked; the number next to each group tells how many people get it.',
        },
      ],
    },
    {
      id: 'processing-status',
      title: 'Processing status',
      blocks: [
        {
          type: 'paragraph',
          text: "Besides the **Status** (the phase: To plan, In progress, Completed, Cancelled, Terminated, see **Working phases**), every work order has a **Processing status** field: the operational status you choose. You find it in the detail header, beside the Status, and as a table column, with a colored badge and the name. In the detail click the badge (it has an arrow when you may edit it) and pick the status from the list: it is saved at once.",
        },
        {
          type: 'paragraph',
          text: "The options come from the **status set** matching the work order by business function and category of its scheduled lines (see the **Work order status configurator**); with no match the default statuses apply. A new work order starts as **Open**. In the detail and in the table you can only pick the statuses of its own set, if you may edit the field.",
        },
        {
          type: 'note',
          text: "Picking by hand a **Processing status** with a **progress %** above zero raises the work order progress to that percentage (an entry dated today is added). If the status percentage equals the progress already reached only the status changes, with no new entry; if it is lower the change is refused and a notice explains why; statuses without a percentage change the status only. The same happens automatically when a task created from a template whose row is linked to a status is closed positively (see **Task Templates**): in that case the status is applied even when it comes before the current one. On a force-closed work order the progress does not change. If the work order data change and the applicable set is different, the status becomes the equivalent one (Open, Closed (won), Closed (lost), also for the other closing statuses of the same group) or Open. Force-closing sets the Processing status to the **Closing status** you picked (a **Closed (won)** status, which brings the progress to 100%, or a **Closed (lost)** one); reopening the work order sets it back to **Open** while it is still on a lost status.",
        },
      ],
    },
    {
      id: 'creating-a-work-order',
      title: 'Creating a work order',
      blocks: [
        {
          type: 'paragraph',
          text: 'The create form looks like the detail: the same sections and rows, **closed**. Open a row with the pencil, fill the field and press **Done** to keep it (or **Revert** to put it back as it was). The **Work order no.** is already suggested. The suggested number is provisional: if you keep it and another user takes it in the meantime, saving assigns the next free number.',
        },
        {
          type: 'note',
          text: 'In **Offer and product lines** choose the offer first, then its lines: the Additional information appears at the bottom as soon as the lines provide for it. **Save** at the top (or bottom) checks every field and creates the work order; errors appear under the rows to fix. Leaving without saving asks for confirmation.',
        },
      ],
    },
    {
      id: 'automatic-title',
      title: 'Automatic title',
      blocks: [
        {
          type: 'paragraph',
          text: 'The work order **Title** is optional. If you leave it empty, the work order gets the automatic **code - products of its lines** title (e.g. COM-0042 - ISO 9001 + SOA), which follows the lines when they change.',
        },
        {
          type: 'note',
          text: 'If you write your own title, it stays yours and is no longer recalculated. To go back to the automatic one, **clear the field** and save. Existing work orders keep the title they have. The same applies to the contract **Program** window.',
        },
      ],
    },
    ...taskSections,
    ...costsSections,
    {
      id: 'contract-data',
      title: 'Work order contract data',
      blocks: [
        {
          type: 'paragraph',
          text: 'In the **Info** tab of the work order detail, in the left column, the **Work order contract data** section shows **every product of the work order** one below the other, with the same fields as the old QNet. The product name is a **link** to the product.',
        },
        {
          type: 'table',
          headers: ['Field', 'Meaning'],
          rows: [
            ['Title', 'Product code and name; on a multi-offer work order also the client of the line.'],
            ['Amount', 'The net amount of the line, as saved on the quote. The tooltip shows the calculation, for example "2 × 500.00 = 1,000.00".'],
            ['Payment status', 'Beside the label sits the product typology badge (**Consulenza** or **Ente**), so you know which payment it is. The value is the payment status of the product (badge in the status colour), or **No status**. With the permission to manage payments a pencil sits beside it.'],
            ['Document', 'The work order proforma or invoice billing the product, with its number and payment status (Paid, Not due, Overdue, Seriously overdue); when there are several, the newest. If you can see invoices, the **number** is a link that opens the document in a side panel. **No proforma issued** when the product has not been billed yet.'],
            ['Payment agreement', 'The text of the payment agreement of the product.'],
            ['Unpaid', '**Yes** when the product has unpaid amounts, otherwise **No**.'],
          ],
        },
        {
          type: 'paragraph',
          text: 'Without the permission to see the work order **costs** or **contract data** you see only the **Title** and **Payment status** (with the Consulenza or Ente badge) of each product, with no amounts, document, agreement or unpaid flag, and you cannot edit the payments. Under the products come the totals, as in the old QNet: **Total Consulenza**, **Total Ente** (one per typology: the net amount, with the revenue beside it when different; those at 0.00 are dimmed), finally **Total revenue**, with its tooltip explaining the calculation.',
        },
        {
          type: 'warning',
          text: 'A warning icon beside the product (with the text in its tooltip) appears when a line with a received Supplier commission has no commission (revenue 0.00) or when the commission was calculated on a previous base: save the quote again to update it.',
        },
        {
          type: 'steps',
          items: [
            'Press the pencil beside the product **Payment status** (only with the permission to manage payments): the **Line payment** popup opens.',
            'Choose the **payment status**, write the **payment agreement** and say whether there are **unpaid** amounts.',
            'Press **Save** to save the product and close the popup, or **Cancel** to discard the changes.',
          ],
        },
        {
          type: 'paragraph',
          text: '**All products at once**: with the permission to manage payments and more than one product, above the products there is the **Set payment on every line** button. It marks every product in one go, for example as **Paid** or as **Unpaid**.',
        },
        {
          type: 'steps',
          items: [
            'Press **Set payment on every line**: in the popup choose the **payment status** (also **No status**) and/or the **unpaid** flag (Yes/No). A field left on **Keep unchanged** stays as it is on every product.',
            'Press **Apply**: the values are saved on all the products together (if one cannot be saved, none changes).',
          ],
        },
        {
          type: 'note',
          text: 'The payment agreement is a different text on every line: it is edited only in the **Line payment** popup. When a bulk action makes several lines deliverable, supervisors and participants receive **a single notification** listing the products.',
        },
        {
          type: 'note',
          text: 'Payment statuses are configured in **Work order payment statuses**. When a line moves to a status flagged **Can be delivered**, the work order supervisors and participants (except whoever made the change) receive a bell notification and a **Payment status OK** email with the client company name. Payment data can also be edited on a completed or closed work order.',
        },
        {
          type: 'paragraph',
          text: 'Every **Payment status** change stays in the work order **Notes**: a note is written automatically in your name, "Payment status changed:", listing product, previous status and new status (for example Quality consultancy: Deposit → **Paid**). A bulk change writes a single note with every changed product; the payment agreement and the unpaid flag write no notes.',
        },
      ],
    },
    {
      id: 'invoices',
      title: 'Active and passive proforma',
      blocks: [
        {
          type: 'paragraph',
          text: 'In the Work order detail, in the **Administration** tab next to **Costs**, the **Active proforma** and **Passive proforma** tabs list the documents tied to the work order. They only appear if you may view proforma and invoices (permission "View proforma and invoices"). They are **read-only**: nothing can be created, issued, collected or paid from here.',
        },
        {
          type: 'table',
          headers: ['Tab', 'What it shows'],
          rows: [
            ['Active proforma', 'The proforma and invoices issued to the customer for the work order: type, number, date, external number, customer, total, collected, residual and collection status, with a **Totals** row at the bottom.'],
            ['Passive proforma', 'The supplier proforma and invoices with **at least one line on the work order**: type, number, date, supplier, document total, **Work order share** (the sum of the document lines placed on this work order), paid and residual, with a **Totals** row.'],
          ],
        },
        {
          type: 'note',
          text: 'A proforma that gets registered stays in the table, now shown as an **Invoice**. A supplier document shows up as soon as one of its lines is on the work order, even if the other lines belong to other work orders: that is why the document total and the work order share can differ.',
        },
        {
          type: 'paragraph',
          text: 'The **number** of the document is a link: if you may view active invoices (or passive invoices) it opens the document in a side panel, where the usual actions remain subject to their own permissions; otherwise it is plain text.',
        },
      ],
    },
    {
      id: 'time-entries',
      title: 'Work order time tracking',
      blocks: [
        {
          type: 'paragraph',
          text: 'In the **Administration** tab, after **Passive proforma**, the **Time tracking** tab gathers the time entries logged on the work order by **everyone** who worked on it. It is shown to whoever can see the work order\'s proforma and invoices ("View proforma and invoices" permission). It is **read-only**: entries are added and changed from the Time tracking module.',
        },
        {
          type: 'table',
          headers: ['Part', 'What it shows'],
          rows: [
            ['Summary', 'Total hours logged, number of entries and of people; with the permission to see costs, also the total **cost**.'],
            ['By person', 'For each person: entries, hours and, with the cost permission, cost and hours without cost; a **Totals** row at the bottom. People are sorted by hours, busiest first.'],
            ['Entries', 'Every entry, newest first: date, person, type, category, title, task, stage, time, hours, cost (only with the permission) and note.'],
          ],
        },
        {
          type: 'note',
          text: 'The cost is visible only with the "See the cost of the activities" permission and is the same as in the Time tracking module: the payroll cost of the month when imported, otherwise the hourly cost of the contract condition. Hours of people with neither payroll nor a paid contract stay **without cost** (a dash on the entry) and are shown separately, so the total cost does not include them.',
        },
      ],
    },
    {
      id: 'multi-quote-work-order',
      title: 'Multi-offer work order',
      blocks: [
        {
          type: 'paragraph',
          text: 'A **multi-offer** work order gathers lines from several offers (and therefore several customers). It is created from the **Contracts** table with **Schedule single work order** (see the Contracts guide) and is recognised by the **Multi-offer** badge.',
        },
        {
          type: 'list',
          items: [
            'In the detail there are no customer, contract, company and site sections: each product line shows, under its name, the **registry** it refers to, linked to its record.',
            'After creation, lines can only be **removed** (at least one must remain): lines from other offers cannot be added.',
            'In the list the Customer and Offer columns show several values separated by " · "; filtering by one of the customers finds the work order. The contract expiry stays empty.',
            'The work order appears in the **Work orders** tab of the contract of each source offer.',
            'The cost budget is made of the cost lines of **all** the source offers.',
            'Tasks generated from the template have no customer.',
            'The Email tab has no customer or offer variables and the recipients are not pre-filled.',
          ],
        },
        {
          type: 'note',
          text: 'Proforma requests of a multi-offer work order are one per offer: see the Proforma Requests guide. An offer with lines in a multi-offer work order cannot be deleted.',
        },
      ],
    },
    {
      id: 'copy-quote-attributes',
      title: 'Data copied from the offer',
      blocks: [
        {
          type: 'paragraph',
          text: "When the work order is born from a contract (**Schedule**, batch creation or multi-offer work order), the **Additional information** fields sharing a code with the offer's start already filled; on a multi-offer work order the first non-empty value wins. For existing work orders use **Copy data from the offer** in the detail's three-dots menu at the top (requires **Edit**): it fills only empty fields, never overwrites, and tells you how many fields it copied.",
        },
        {
          type: 'paragraph',
          text: "A field with the link icon beside its name is **synced with the offer** (the category decides it): it has a single value on the offer and on all its work orders. Changing or clearing it here changes it on the offer and on the other work orders of the same offer too; when created, the work order takes the offer's value unless you write another one.",
        },
      ],
    },
    {
      id: 'proforma-request',
      title: 'Proforma request',
      blocks: [
        {
          type: 'paragraph',
          text: 'If you can create proforma requests, **Request proforma** is in the **three-dots** menu at the top of the work order detail, at the bottom of the **Supervisors and Participants** popup of the Work orders list and in the icon of the table\'s **€** column (see **Table actions**): they all open the same window.',
        },
        {
          type: 'steps',
          items: [
            'Press **Request proforma**: the **Proforma issue request: Work order #number** window opens.',
            'Check the **Payment method** taken from the quote (**Not specified** appears when it is missing).',
            'Write the **Notes for Accounting** (required, up to 5000 characters): the text is prefilled with the window title.',
            'Press **Send request**. The system creates one request for the Consultancy lines and one for each supplier of the Institution lines (the supplier chosen on the offer line).',
          ],
        },
        {
          type: 'note',
          text: 'A work order generates its requests only once. When a request is still pending, the window shows **Last request on** and the date; once it is fulfilled it shows **Proforma requested on** with the date and **already issued**. Either way another one cannot be sent and **Send request** stays disabled.',
        },
        {
          type: 'tip',
          text: 'Sent requests are listed in **Accounting › Receivables › Proforma requests**.',
        },
      ],
    },
    {
      id: 'document-requests',
      title: 'Document requests to the customer',
      blocks: [
        {
          type: 'paragraph',
          text: "In the **Documents › Document requests** tab of the work order detail you ask the customer for the documents of a **document checklist** through DocumentiOk and follow their progress. The tab only appears if you can view document requests.",
        },
        {
          type: 'list',
          items: [
            "**Request documents**: choose the checklist (you can narrow the list by **category**; only active checklists already synced with DocumentiOk appear), the **due date** (today or later), the **recipient email** (mandatory; pre-filled with the primary email of the customer's registry, if any, otherwise type it by hand) and a **message** of at most 2000 characters. With the switch on, the request is sent right away.",
            "**Status**: each request shows its remote status (**Sent**, **In progress**, **Completed**, **Expired**, **Cancelled**, **Draft**), a bar with the satisfied items out of the total and the items grouped as in the checklist, each with its status, the reason (for example why a document must be fixed) and the number of uploaded files. Closed requests (**Completed**, **Expired**, **Cancelled**) appear compact, with only status and progress: click the title to open or close them again. Requests still open always stay expanded.",
            "**Waiting to be sent** means the request is queued towards DocumentiOk; if sending fails, **Sending failed** appears with the DocumentiOk message, and you can fix the data with **Edit**.",
          ],
        },
        {
          type: 'paragraph',
          text: "Actions (with the edit permission): **Edit** (due date, recipient and message; the checklist does not change, and it is not possible once the request is completed, expired or cancelled), **Remind** (only if the request is sent or in progress), **Cancel request** (asks for confirmation and is not possible once completed or expired; if the request never reached DocumentiOk, for example because sending failed, it is cancelled right away in QNet only), **Refresh status** (rereads the request from DocumentiOk; not shown if the request never reached it: fix it with **Edit** and send it again) and **Syncs** (the last 20 calls to DocumentiOk).",
        },
        {
          type: 'paragraph',
          text: "On each item, beside the number of files, **Preview** and **Download** appear for every file the customer uploaded (including rejected or not yet checked ones). **Preview** opens the file in a window without downloading it: a PDF to browse with zoom, images (iPhone HEIC photos too, where the server can convert them), the text of Word, OpenDocument and .txt files, the first rows and columns of Excel, OpenDocument and CSV files (one tab per sheet); the arrows move to the other files of the item, and the item can be approved or rejected from there. Other formats, or a file over 20 MB, keep **Download**, which saves the file with its original name. With the dedicated **Review** permission (document requests, assignable from the role) you can **Approve** an item that has a document (optional note) or **Reject** it (mandatory note, up to 1000 characters), overriding the automatic outcome: the status becomes **Manually approved** or **Manually rejected**. Approve is not shown if the item is already approved, Reject if it is already rejected; both are only possible while the request is sent or in progress. **Close request** (with the edit permission) closes it as completed even if items are missing and disables the customer link; **Cancel request** instead discards it. The actions are queued towards DocumentiOk: if they fail, the message appears on the request.",
        },
        {
          type: 'paragraph',
          text: "A request uses the checklist rules of the moment it was created. When the checklist is corrected, **Refresh rules from the checklist** (with the edit permission, on a draft, sent or in progress request, after confirmation) brings the current description, formats, size, validation prompt and rules of the items into the request; name, required flag and number of files do not change, and the outcomes already given stay. When some changed items hold a file **To fix** or **To review**, **Revalidate changed items** appears and has the AI validate all of them again with a single confirmation.",
        },
        {
          type: 'paragraph',
          text: "With the **Review** permission, an item with files shows **Revalidate with AI**: the AI validates the files again with the current rules and the item goes back to checking until the outcome arrives; if the item had been approved or rejected by hand, the confirmation warns that the decision is lost. Every revalidation is a call to the AI: use it only where needed. On an item **Uploaded** or **Being checked**, **Stop validation** appears: the files go to manual review and the item is then approved or rejected by hand; DocumentiOk keeps your name. Who asked for these actions, and when, stays in the activity log of the request.",
        },
      ],
    },
    {
      id: 'checklist-documents',
      title: 'Checklist documents',
      blocks: [
        {
          type: 'paragraph',
          text: "In the **Documents › Work order documents** tab, when the work order has document requests and you may see them, **Checklist documents** comes first: a tree with one card per request (its name and, in small type, the **date it was sent**, handy when the work order has several requests; a request not sent yet shows its creation date), the checklist groups and subgroups inside it and the items under each. Cancelled requests are not shown; items without a group sit in **No group**, at the bottom of the request.",
        },
        {
          type: 'list',
          items: [
            "Next to each item, once the customer has uploaded it, you see the name of the **current document** with two icons: the eye opens the **preview**, the arrow **downloads** it; older versions are not shown. When the item accepts more files, you see them all.",
            "An item without a document shows **Not received**, so what is missing stands out.",
            "The tree only shows the documents: request and item status, reasons, approving, rejecting and revalidating are in the **Document requests** tab.",
            "Under the tree, **Other documents** keeps the files uploaded by hand on the work order, with upload, preview, download and delete as before. When the work order has no document requests, the tab shows only this list.",
          ],
        },
      ],
    },
    {
      id: 'deleting-a-work-order',
      title: 'Deleting a work order',
      blocks: [
        {
          type: 'warning',
          text: 'A work order can be deleted in three ways, all requiring the permission to delete work orders: from the three-dots menu of its row (**Delete**), from **Delete** in the three-dots menu at the top of its detail, or by selecting one or more in the list and using **Delete selected**. You are asked to confirm first; deleted from the detail, you go back to the list. It **cannot be deleted** if it has linked proforma requests, active invoices, purchase orders or purchase invoices: in the detail the Delete item does not show, from the row a message explains why, with Delete selected the message counts it among the ones not deleted. Tasks, hours and manually entered costs do not block deletion.',
        },
      ],
    },
    {
      id: 'project-work-orders',
      title: 'Project work orders and Work Orders',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Work Orders** page shows only **Processing** work orders. Work orders of type **Project** live in **Project Work Orders** (same **Operations** group), with the **Unread** column and the **Chat** (bar at the bottom right): see the **Project Work Orders** guide. They are two separate modules, each with **its own permissions** to view, create and **View all**: you may see one without the other. The **Project** type is chosen, even when creating a work order from an offer, only with the Project Work Orders **Create** permission.',
        },
        {
          type: 'paragraph',
          text: 'A work order opens at the address of its module: **/work-orders/…** for a processing work order, **/project-work-orders/…** for a project one. If you open a project work order from an old link or from another part of the app, the page moves to the right address by itself. The **Work orders** sections of a **Contract** and a **Registry** show the work orders of every type you may see, and each opens in its own module.',
        },
        {
          type: 'note',
          text: "The **Chat** exists only on project work orders: processing work orders have no channel.",
        },
      ],
    },
    {
      id: 'visibility',
      title: "Which work orders you see",
      blocks: [
        { type: 'paragraph', text: "What you see depends on your role. You always need the **View** permission; the levels are cumulative:" },
        { type: 'table', headers: ["Permission", "Visible work orders"], rows: [["**View**", "Those where you are a **Supervisor** or a **Participant**."], ["**View by site**", "Your own plus those whose quote belongs to one of your sites. For a work order with several quotes, one is enough."], ["**View by competence**", "Your own plus those where at least one source quote has a category in your assignment scope, in any site. With **Scope on all categories**, all of them."], ["**View team**", "Your own plus those where one of your reports in the org chart (indirect or deactivated too) is a **Supervisor** or a **Participant**. Read only."], ["**View all**", "All of them."]] },
        { type: 'note', text: "The table applies to **Processing** work orders. You see a **Project** work order only if you are one of its **Supervisors** or **Participants**, or with the Project Work Orders **View all** (see the **Project Work Orders** guide)." },
        { type: 'paragraph', text: "The filter applies to the list, the detail, filters, exports, statistics and dashboard, selectors and documents. Opening a link to a work order you cannot see shows an access error. Seeing a work order does not let you edit or delete it: that takes the **Edit** and **Delete** permissions, and you can only edit what you can see." },
        { type: 'paragraph', text: "Whoever sees a work order also sees its tasks on the task board and on the **Tasks** page, if they can view Tasks, even with no role on the task; private tasks stay excluded. Editing them takes a role on the task or the Tasks **Manage all** permission. A **Supervisor** or **Participant** runs the work order even without being able to edit it: they force close and reopen it, record its progress, manage the task board **Stages** and the work order's tasks (edit, delete, validate and block them like their creator; on a task assigned to them they stay an assignee). Only the fields of the work order form stay with whoever can edit it. They can also complete a task of the work order in their own name, even when it is already assigned to a colleague, and completing it makes them one of its assignees." },
        { type: 'note', text: "If you create a work order without being a Supervisor or a Participant, you will no longer see it unless you have **View all**, **View by site**, **View by competence** or **View team** (if one of your reports is in it)." },
        { type: 'tip', text: "The **@** menu of a work order's notes only offers its **Supervisors** and **Participants**. To involve anyone else, even a colleague who sees every work order, use **Mention anyone**: on save they become a **Participant** (see **Notes and documents** in the general guide)." },
      ],
    },
    ...recurringEmailSections,
    {
      id: 'in-development',
      title: 'Module in development',
      blocks: [
        {
          type: 'note',
          text: 'This module is under development. The guide will be published once the module is complete.',
        },
      ],
    },
  ],
}

export default guide
