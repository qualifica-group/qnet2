import type { HelpGuide } from '../../types'
import { parentCategoryMenuSection } from './parts/parent-category-menu'
import { quoteTreeSections } from './parts/quotes-tree'

const guide: HelpGuide = {
  key: 'quotes',
  title: 'Quotes',
  summary: 'A quote is the economic proposal to the client, always linked to an opportunity.',
  sections: [
    {
      id: 'create-a-quote',
      title: 'Creating a quote',
      blocks: [
        {
          type: 'paragraph',
          text: 'The create form looks like the quote detail: the same sections and rows, **closed**. Open a row with its pencil, fill in the field and press **Done** to keep it (or **Revert** to put it back as it was). The **Code** is already suggested. The suggested code is provisional: if you keep it and another user takes it in the meantime, saving assigns the next free code.',
        },
        {
          type: 'steps',
          items: [
            'Open **Quotes** and click **New quote** (or start from the opportunity record). If you may also create opportunities, a window opens first: choose **From an existing opportunity** (the steps below) or **New opportunity + quote** (see the dedicated section).',
            'In **Quote data**, pick the **Opportunity**: Commercial, Commercial partner, Reporter, Supervisor, Account managers and Operational site are prefilled from it (you can change them); the **Source** is prefilled when the opportunity was born from a lead.',
            'Fill in the other rows you need (see table).',
            'At the bottom, add the sold product rows on the **Offer** tab, picking them from the **Product catalogue**, and the cost rows on the **Costs** tab: the editors are already open and the summary updates as you type.',
            'Click **Save** (top or bottom): QNet checks every field and creates the quote; errors show under the rows to fix.',
          ],
        },
        {
          type: 'table',
          headers: ['Section', 'Fields', 'Notes'],
          rows: [
            [
              'Quote data',
              '**Code**, **Title**, **Quote date**, **Follow-up date**, **Opportunity**',
              "The quote date is proposed as today's date. The follow-up date is optional. The opportunity cannot change after creation.",
            ],
            ['Context', '**Source**', "A field of the quote: prefilled with the lead's Source when the opportunity has one, otherwise empty; you can pick or change it."],
            ['Registry and contacts', '**Commercial**, **Commercial partner**, **Reporter** (with their **Rewards**)', 'Prefilled from the opportunity; the Commercial partner is copied at creation and then independent.'],
            ['Team', '**Supervisor**, **Account managers**', 'Synced with the opportunity.'],
            ['Company and sites', '**Company**, **Company site**, **Operational site**', 'Pick the company first.'],
            ['Document and payment', '**Layout**, **Payment method**', 'The default layout is already suggested.'],
            ['Internal notes', '**Internal notes**', 'Never shown to the client.'],
          ],
        },
        {
          type: 'note',
          text: "**One quote per parent category.** Every quote belongs to one parent category (for example ISO or Tenders), as in **Request Management**. If on the **Offer** tab you pick products of different parent categories, the notice **N quotes will be created, one per parent category** appears under the rows: on save QNet creates one quote per parent category on the same opportunity, each with its products, the cost rows linked to those products and its Additional information. A hand-written code and title and the rewards go to the first quote; generic cost rows too. The chosen status goes to the quotes whose workflow has it, the others start from their initial status. Then the first quote opens and a message says how many were created. An older quote of the same opportunity not yet bound to a parent category is bound to the one of the remaining product lines (for example SOA, if the new one is Tenders): from then on each shows and edits only the product lines of its own parent category.",
        },
        {
          type: 'note',
          text: 'The **Additional information** appears, below the **Offer** and **Costs** rows, as soon as the chosen opportunity or an offer row has a category that requires it: it is the same you see in **Request Management** for the same request, with the same values. Some sections appear only when a yes/no field is on: with the field off the section disappears, its required fields are not needed and its values are cleared on save. Leaving without saving (Cancel, closing the panel, a link) asks for confirmation. A field with the link icon beside its name is **synced with the work order**: changing it also changes it on the linked work orders, and vice versa.',
        },
        {
          type: 'note',
          text: "Whoever you add as an **Account manager** receives the **You were assigned as Account Manager** notification (bell and email) with the quote's title and details. The link opens the quote, or the request in **Request management** when they cannot access Quotes. The managers the quote inherits from the opportunity when you create it without setting them receive it too; whoever receives it does not receive the opportunity notification. It is not sent to managers only moved to another position, nor to whoever saves.",
        },
        {
          type: 'tip',
          text: "The **Title** is optional: left blank, QNet uses the quote code followed by the products on its revenue lines (for example QUO-0042 - ISO 9001 + SOA) and updates it when the lines change. A title you type stays yours; clear the field to go back to the automatic title.",
        },
        {
          type: 'note',
          text: 'The **Quote date** is required and can also be changed from the detail. A quote created from **Request Management** or from a lead conversion takes the date of the day it is created.',
        },
        {
          type: 'note',
          text: 'The **Follow-up date** is an optional date to note when to pick the quote up again: set and change it from the detail or the list, and empty it by clearing the date. It sends no reminder and is not the **Next callback**, which is planned from **Request Management**.',
        },
      ],
    },
    {
      id: 'create-quote-with-opportunity',
      title: 'Creating an opportunity and its quote together',
      blocks: [
        {
          type: 'paragraph',
          text: 'When the deal does not exist yet, you can create it together with the quote in a single procedure. It is available only if you may create both quotes and opportunities: otherwise **New quote** opens the quote form directly.',
        },
        {
          type: 'steps',
          items: [
            'In **Quotes** click **New quote** and choose **New opportunity + quote**.',
            "In **step 1 - Opportunity** you fill in the same fields as **New opportunity** (without the lead: converting a lead stays in the Leads and Opportunities modules). Click **Next**.",
            'If required fields are empty, the errors show and you do not move on. If the registry already has an **open opportunity** that blocks the new one, a warning appears with **Create the quote on this opportunity** (opens the quote form already linked) and **Go to the opportunity**: the procedure does not continue.',
            'In **step 2 - Quote** you fill in the same fields as **New quote**. Commercial, Commercial partner, Reporter, Supervisor, Operational site and Account managers are already filled in from step 1 and you can change them. The **Opportunity** reads **new**: it is created on save. The **Additional information** and the **Offer** tab catalogue follow the product lines of step 1.',
            'Click **Save**: the opportunity and the quote are created together and the quote opens. With product lines of several parent categories several quotes are created, one per parent category (also those without offer rows), as in **Request Management**: the notice under the rows says so before saving, and the first one opens. If something fails, nothing is created; the errors take you back to the step and field to fix.',
          ],
        },
        {
          type: 'note',
          text: "**Back** keeps everything you typed. If from step 1 you change Commercial, Commercial partner, Reporter, Supervisor, Operational site or Account managers, step 2 realigns only on the fields you did not edit by hand. Nothing is created before saving: leaving the page loses what you entered (you are asked to confirm). The quote's Account managers also join the new opportunity's team.",
        },
      ],
    },
    {
      id: 'editing-a-quote',
      title: 'Editing a quote',
      blocks: [
        {
          type: 'paragraph',
          text: "Opportunity, Quote, Contract and Work order records show the same sections in the same place. Here you find **Quote data** and **Context**, then **Registry and contacts** and **Rewards**, then **Team** and **Company and sites**, then **Document and payment**. The Rewards section stays visible even when empty (\"No rewards\"). Among the tabs on the right, **Offer documents** shows the files uploaded on the request in Request management or Enrollee management and **Opportunity documents** the opportunity's ones: both are read-only.",
        },
        {
          type: 'paragraph',
          text: 'There is no separate edit page: a quote is edited **straight from its detail**, one field at a time, including the **Additional information** (each flexible field has its own row) and the **Offer** and **Costs** rows. Each Additional information section also has a **pencil beside its title**: it opens a popup with every field of the section (tables included) and **Save** records them all at once; **Cancel** or closing the popup discards the changes. Clicking the **Additional information** title collapses or reopens the section: the choice is kept in the browser and applies to every quote, on the detail and on the create form.',
        },
        {
          type: 'steps',
          items: [
            'Open the quote from the list.',
            'Hover the field to change and press its **pencil** (or click the value).',
            'Change the value in the control that appears.',
            "Press **Save** (or Enter in text fields) to save that field alone; **Cancel** (or Esc, or a click outside the open field) closes it unchanged, without saving.",
          ],
        },
        {
          type: 'tip',
          text: "The **Internal notes** sit in the yellow box at the top of the detail, like the General notes in Request management: when empty the box invites you to write them; with the pencil (or a click on the text) you write them right inside the box. Right below, in a matching read-only box, you find the **Opportunity general notes**.",
        },
        {
          type: 'note',
          text: "A field without a pencil is not editable by you: your role's permissions make it read-only, or it is chosen at creation only (Code, Opportunity). Registry, Referent, Product lines and General notes come from the opportunity and stay read-only; the **Source** is a field of the quote and is edited here.",
        },
        {
          type: 'note',
          text: "The quote's costs and margins need the **View costs and margins** permission: without it you do not see the **Costs** tab, the cost and margin in the summary and in the tiles at the top, the margin per product, the Net cost and Net margin columns of the list (nor in filters, sorting and export), the margin in the statistics and in the contract detail. Your edits to the quote leave the costs already entered untouched.",
        },
        {
          type: 'list',
          items: [
            'The **Offer** and **Costs** rows have a pencil each: the editor opens with the catalogue and the rows, and the summary below shows the totals of what you are typing. If the new products bring more Additional information, it appears under the grid: fill it in the same save (required ones are needed to save).',
            '**Rewards** are edited from the **Reporter** row. Changing the Commercial, Commercial partner, Reporter or Supervisor makes QNet update the rows\' commissions by itself.',
            'Changing the **Company** clears the **Company site** in the same save.',
            "The **Offer** rows stay in the parent category of the products already chosen: the catalogue lists only its products (**Whole catalogue** included) and a line above the rows says so. For a product of another parent category create a new quote. A quote without rows has no such limit. The exception is a quote with rows of the old catalogue (**[OLD]** categories): it also accepts the products of the parent categories of the request's product lines. To move an old quote to the new catalogue, even with the contract signed, first move the opportunity's product line to the new category (for example from [OLD] ISO to ISO), then change the product directly on the row: the quote stays the same, with the same code.",
          ],
        },
        {
          type: 'paragraph',
          text: "The **Recalculate commissions** button, top right next to the PDF, realigns the quote's commissions to the current rules of the Commission Configurator (for example after changing the direction of a Supplier rule). The summary shows how many rows, commissions and commissions changed by hand are involved; you must pick an answer, none is preselected: **Update only the rule-based commissions** (those changed by hand are kept, with their amount recalculated) or **Regenerate all from the rules** (those changed by hand are replaced too). The **Supplier commission calculation** switch of the product typology is read again too; margin and summary update at once. The button appears only if you may edit commissions and the quote is not closed.",
        },
      ],
    },
    {
      id: 'system-status-tabs',
      title: "System status tabs",
      blocks: [
        {
          type: 'paragraph',
          text: "At the top right of the **Quotes** page you find the system status tabs: **All**, then one for each status, in the order of the **Quote system statuses** page (for example **Aperto**, **In attesa**, **Vinto provvisorio**, **Vinto**, **Perso**). A tab shows only the quotes in that status, i.e. it filters the **Status** column; **All** removes the filter. Next to each tab, except **All**, is the number of quotes (only when not zero): it follows the search and the active filters, so it matches what you see when you open the tab. When you rename, add or delete a system status, the tabs follow. The same tabs are on the **Opportunities** page.",
        },
      ],
    },
    {
      id: 'people-filters',
      title: "Filtering by person",
      blocks: [
        {
          type: 'paragraph',
          text: "In the **Advanced filters** panel (button in the bar above the list) the **Supervisor** and **Account managers** fields let you pick one or more people: the list shows the quotes where at least one of them holds that role. If you fill in both fields, a quote must satisfy both.",
        },
      ],
    },
    {
      id: 'list-filters',
      title: "Default filters and category",
      blocks: [
        {
          type: 'paragraph',
          text: "When it opens, the **Quotes** page shows every record your profile lets you see, without an **Assignment** filter: if you may see everything you see everything, otherwise you see the quotes where you are **Supervisor** or **Account manager** (and those of your site or competence, when your profile grants it). In the **Advanced filters** panel **Parent category** starts empty, and empty stands for every parent category you are enabled on: if you are enabled on all of them you see the quotes of every category, otherwise the quotes of your categories (with all their subcategories) plus those of any category where you are **Supervisor** or **Account manager**: a record you are put on outside your competence stays in the list. Opening the field's list you find only the parent categories you can pick: all of them if you are enabled on everything, otherwise only yours. Pick one or more and press **Apply** to narrow it down: you see only the quotes of those categories (those of other categories where you are Supervisor or Account manager leave the list too) and your choice is saved. The **Search** field also finds quotes by client (registry) name: part of the name is enough, for example \"napoli\". Typing digits only also finds the quote with that exact **ID** (the hidden **ID** column), on top of the results whose code contains the number; the id from the old system is not searched.",
        },
        {
          type: 'paragraph',
          text: "If you may see everything (for example with the admin role) you are enabled on every parent category, whatever your competence. Otherwise the categories you are enabled on are the competence categories of your profile (the assignment scope); if you have no competence categories **Parent category** limits nothing. The filters never widen what your profile can see.",
        },
        {
          type: 'paragraph',
          text: "In the same panel there is also **Product category** (that category only). A quote falls under a category when it is among the **revenue rows** of the quote.",
        },
        {
          type: 'paragraph',
          text: "Categories whose **Used in** is **Requests / Enrollees** are not part of this page: they do not show in **Parent category** and **Product category**, and quotes that have **only** such categories are not in the list or the statistics (the detail can still be opened, for example from a contract). If a quote also has a category used here it stays visible.",
        },
        {
          type: 'paragraph',
          text: "The flexible-field columns appear at the end of the list when the category filter points to a single category: a single value in **Product category** or, if that is empty, a single current parent category in **Parent category** (for example ISO). Choosing a current parent category also brings in the records of the linked legacy categories (for example [OLD] ISO), which do not appear as separate options in the filter, and the columns are those of the current category first, then those of the legacy ones. With two different current parent categories you see the records of both but no columns; the same with an empty **Parent category**. To see only the records of a legacy category or only of a new one use **Product category**. An old field linked to its **Current field** (see the Attributes guide) shares the current field's column: it shows the new field's value on new offers and the old field's on old ones, and filter, sort and export work on both; editing the cell writes the field that offer has. Two unlinked fields with the same name show in two columns. The columns can be sorted, filtered and exported; if you may edit quotes they are edited in the cell, except when the field does not concern that quote (the cell stays read-only). The values can still be read in the detail too.",
        },
        {
          type: 'note',
          text: "The limit to your categories with an empty **Parent category** applies only on the **Quotes** page: the field does not appear inside a record and in the Quotes sections of opportunities and clients. The export follows the active filters.",
        },
      ],
    },
    parentCategoryMenuSection({ list: 'Quotes', records: 'quotes', attributeColumns: true }),
    {
      id: 'list-editing',
      title: "Quick editing from the list",
      blocks: [
        {
          type: 'paragraph',
          text: "Clicking an editable cell (Title, Status, Commercial, Commercial partner, Reporter, Supervisor, Account managers, Company, Company site, Operational site, Source, Follow-up date) edits it **directly in the list**, with the **same rules as the detail**: an invalid value or a field you cannot change is refused with a message and the cell goes back to its previous value.",
        },
        {
          type: 'note',
          text: "**Status** offers the system statuses the quote can take and asks for the **note** when the destination working status requires it. Changing the **Company** clears the Company site; the Company site is picked among the row's company sites. Changing a role recalculates the line commissions as from the detail; an empty Title goes back to the automatic title.",
        },
        {
          type: 'paragraph',
          text: "The **Registry** column shows the client of the linked opportunity: it can be filtered and sorted but not edited. The **Business function** column shows the business functions of the opportunity's product lines: it can be filtered (also by **(Blanks)**) but not sorted or edited. **Company**, **Company site**, **Operational site** and **Business function** are visible by default, both with every category and in the category views.",
        },
        {
          type: 'paragraph',
          text: "Removing or adding people in **Account managers** keeps everyone else in their position. Code, Opportunity, Net revenue/cost/margin, Created at, Next callback, Alert and Product lines (the products of the revenue lines, with their category in brackets) and Parent category (the macro-category of the products, for example Formazione; filterable) stay read-only.",
        },
      ],
    },
    {
      id: 'offer-and-cost-lines',
      title: 'Offer rows and cost rows',
      blocks: [
        {
          type: 'table',
          headers: ['Column', 'Meaning'],
          rows: [
            ['**Product** / **Code**', 'The product chosen from the catalogue.'],
            ['**Quantity**', 'Greater than zero, at most 2 decimals.'],
            ['**Unit**', 'The unit of measure.'],
            ['**Unit price**', 'At most 2 decimals. It can be negative to apply a discount: add the **SCONTO** (discount) product with quantity 1 and a price of, for example, -100; the row lowers the offer net and total and earns no commissions.'],
            ['**VAT**', "The row's VAT rate."],
            ['**Net**, **VAT**, **Total**', 'Calculated automatically.'],
          ],
        },
        {
          type: 'list',
          items: [
            'Each tab has the **Product catalogue** on the left and the rows (**Offer rows** / **Cost rows**) on the right; on narrow screens they stack. Search by name or description: each product shows name, code, typology, price with unit of measure (on the Costs tab the cost price), category path and description.',
            'Tick one or more products and press **Add N selected**: one row per product is created with quantity 1 and the product\'s price (sale or cost); the VAT is the product\'s on the **Offer** tab and **IVA al 0%** on the **Costs** tab (costs carry no VAT). Everything stays editable. On the **Offer** tab the default commissions of each product are loaded too: if loading fails no row is added and the selection stays, so you can retry.',
            'Each row is a two-level card: product, code and typology; below, quantity × unit price, VAT and net/VAT/total. At the bottom you find the **Offer total** / **Cost total**. In the quote (and contract) detail the saved rows use the same card, read-only: product with typology and category, then quantity, unit price, VAT rate (and, for costs, the associated product) beside net/VAT/total, with the additional description below.',
            "If the product has suppliers, the row shows **Supplier** with the product suppliers : the default is already chosen and the field is required. On the **Offer** tab the row price is the chosen supplier's price and changes if you change supplier; next to the supplier the Supplier commission notice appears, if any (for example '10% commission paid'). On the **Costs** tab the price is the supplier's cost; if the supplier has the commission on that product the price is 0 and cannot be edited, with the same notice (that supplier's cost is the Supplier commission of the sale row).",
            "The **Supplier** commission goes to the supplier chosen on the row. If you change supplier, the commissions of the row are recalculated (if there are any, it asks for confirmation first). A commission rule dedicated to that supplier is applied automatically.",
            "Saved rows keep their own supplier even if the product changes its supplier list.",
            'To change the product of a row, remove the row and pick the new product from the catalogue.',
            'A row **assigned to a work order** shows "Assigned to COM-..." and is locked: no field can be edited and it cannot be removed until the work order is deleted. This also holds when you edit the rows from the contract or from Request management; the row\'s commissions can still be edited from the quote. The super-admin and whoever holds the **Edit rows assigned to a work order** permission can change its fields (the row stays linked to the work order), but cannot remove it.',
            'The **Costs** tab shows the whole catalogue of cost products, with no category filter, and the same product can be added more than once.',
            '**Additional description** adds text to the row, on both the **Offer** and the **Costs** tab; the text is printable on the quote document.',
            "Each row's **Commissions** can only be opened and changed for that row. The popup shows the line net, imputed costs, calculation base and total commissions at the top; each role carries a label with the commission's origin (**Rule: Product**, **Rule: Category** or **Personal rule** when it comes from a Configurator rule, **Manual override** when it was changed by hand; hovering the label explains it). While editing, every role also shows the **System calculation** (what the Commission Configurator grants): if you changed the value by hand you can keep it or go back to the calculation with **Apply system calculation**. The **Supplier** row also shows the **Direction**: when the commission comes from a rule it is the rule's; when you change it by hand you choose **Received** (it is the line revenue) or **Paid** (a cost towards the supplier), and the margin updates accordingly.",
            'In the summary, under the cards, **Show commission details** opens (and **Hide commission details** closes) the **Commission details per product** block of the saved quote, which lists every row with commissions: for **Commercial**, **Commercial partner**, **Reporter**, **Supervisor** and **Supplier** the recipient, the percentage (or fixed amount) and the amount; for the Supplier also the direction (**Received** or **Paid**), with a (?) explaining what it means. The name of the recipient leads to their record: hovering a user shows their profile card, hovering a referent or a registry shows the link to its record, which also opens by clicking the name (if you may view it). Hovering an amount shows its calculation: for a percentage the base (net amount minus the costs imputed to the row) and the rate applied, for the totals the balance. Each amount carries **+** when the commission comes in (received Supplier) and **−** when it goes out (Commercial, Reporter, Supervisor and paid Supplier). The last row and column give the totals as a balance: what comes in minus what goes out. It is visible only to users who can see commissions.',
            'Every cost row has an **Associated product**: pick "None (generic cost)" or a row from the Products tab to attribute that cost to that sale. Deleting the associated product row sends the cost back to "None" automatically.',
            'At most 200 rows per tab.',
          ],
        },
        {
          type: 'paragraph',
          text: "On the **Offer** tab the catalogue shows the products of the opportunity's categories, with the **All** chip and one chip per category. The **Whole catalogue** chip asks for confirmation and then shows the whole catalogue (the new category is added to the opportunity); clicking **All** or a category goes back to the filter. The same product can be added more than once: each row has its own quantity, price and **Additional description**, useful when the same product must be described differently. If the opportunity is managed on a single category there are no checkboxes: clicking a product replaces the row's product (with confirmation if the commissions must be regenerated).",
        },
        {
          type: 'paragraph',
          text: 'The summary shows, in this order, **Expected revenue**, **Expected cost**, the **Commission Summary** (each amount carries **+** when the commission comes in and **−** when it goes out: Commercial, Commercial partner, Reporter and Supervisor are always paid; the Supplier is **+** when received and **−** when paid, and a quote with both directions shows the two rows **Supplier (received)** and **Supplier (paid)**) and the **Expected margin** (sum of the line margins minus generic costs: a line with a **received** Supplier commission has the commission alone as revenue, the others are net amount minus costs and paid commissions; **Expected revenue** does not change), plus the **Product Typology Summary**. Percentage commissions are calculated on the product row\'s own margin (its net revenue minus the costs imputed to it, never below zero): the **Margin per product** block shows revenue, imputed cost, commissions and margin for each product row, so that revenue minus cost minus commissions gives the margin (lines with a received Supplier commission carry the note "revenue = received commission": the revenue is the received commission and the commissions are only the paid ones), plus a "Generic costs" row for unattributed costs. Hovering the product name shows it in full; every amount is underlined with dashes and, hovered or tapped, shows its calculation (for example 3,200.00 − 0.00 − 3,200.00 = 0.00). The block opens with **Show advanced data**, under the summary cards, and is visible only to users who can see commissions.',
        },
        {
          type: 'warning',
          text: 'A new quote must have at least one product row; if the opportunity is managed on a single category, only one sold row is allowed. In the table, the **Missing offer rows** alert flags quotes with no rows.',
        },
      ],
    },
    {
      id: 'change-the-quote-status',
      title: "Changing a quote's status",
      blocks: [
        {
          type: 'paragraph',
          text: 'Quotes show and let you pick the **system statuses** (**Open**, **Pending**, **Provisionally won**, **Won**, **Lost** and the ones you add in **Quote system statuses**), not the working statuses of Request Management. The available ones are those linked to at least one working status of the workflow set in the **Offer status configurator**.',
        },
        {
          type: 'steps',
          items: [
            "On the quote detail, press the pencil of the **Status** row (in Quote data).",
            'Choose the new status.',
            'If the status is flagged **Note required**, write the **Note** that appears below (it is recorded among the notes of the opportunity).',
            'Click **Save**.',
          ],
        },
        {
          type: 'paragraph',
          text: "Quotes and **Request Management** stay in sync: picking a system status moves the quote to the **first** working status (in the configured order) linked to that system status in the quote's workflow; if it is already in a linked status, nothing changes. And if you change the working status in Request Management, Quotes show the linked system status. If no working status of the workflow is linked to the chosen status, the save is refused.",
        },
        {
          type: 'paragraph',
          text: 'Moving the quote to a **Won** status generates the contract; **Provisionally won** does not. If the quote then leaves **Won** (also towards **Provisionally won**) and the contract has not been worked on yet, the contract is deleted; otherwise it is suspended. From then on the **Open contract** button at the top of the quote detail, and the **Open contract** entry in the more-actions menu (the three dots) of the row in the table, open the contract in a window over the quote. You see them only if your role may view Contracts.',
        },
        {
          type: 'paragraph',
          text: 'The contract is born only if the quote has at least one **product** among its offer lines (cost lines do not count). A won quote without products shows the notice **Won offer without products: the contract will be generated when you add at least one product** at the top of its detail; the contract is born on the save that adds the first product, with that day as its accepted date. A quote with a contract cannot be left without products: removing the last one is refused on save.',
        },
        {
          type: 'note',
          text: 'When a category of the opportunity has **Contact transfer before the contract** (for example **Orientamento specialistico**), the quote moves to **Won** and its contract is born as usual, but the contract cannot be validated until the quote has been transferred with **Transfer contact** (in Gestione Richieste) or with **Transfer to another registry**: **Validate contract** is refused with "This category requires a transfer before the contract is validated".',
        },
      ],
    },
    {
      id: 'transfer-to-another-registry',
      title: 'Transferring a quote to another registry',
      blocks: [
        {
          type: 'paragraph',
          text: 'When the quote must belong to another customer, press **Transfer to another registry** in the detail (it needs the **Transfer to another registry** permission on top of **Update**; the same button is in the **Work** panel of Gestione Richieste and Gestione Iscritti, with that module\'s permissions).',
        },
        {
          type: 'steps',
          items: [
            'Choose the **New registry**: it must differ from the current one.',
            "If needed, change the offer's **Title**: it is prefilled with the current one. Clearing it brings back the automatic title (code and products).",
            'Review and, if needed, update the **Additional information** (the flexible fields): they are prefilled with the current values.',
            'Click **Transfer**.',
          ],
        },
        {
          type: 'table',
          headers: ["The new registry's situation", 'Where the quote goes'],
          rows: [
            ['It already has an open opportunity and the category allows only one open opportunity per registry', "On that open opportunity, which receives the categories of the quote's products if it lacks them."],
            ['It has no open opportunity, or the category allows several open opportunities', "On a new opportunity with the old one's product lines, commercial, commercial partner, reporter, supervisor, operational site and account managers; without a referent."],
          ],
        },
        {
          type: 'paragraph',
          text: 'The old opportunity stays as it is, with its notes and documents; the notes written on this quote follow it. The transfer is recorded in the **History** of the quote and of both opportunities (**Transferred to another registry**, from which registry to which, who and when), and the top of the quote detail shows **Transferred from A to B on dd/mm/yyyy by Name**.',
        },
        {
          type: 'warning',
          text: 'A quote under contract can be transferred only while nothing has been done on its contract (initial status, not validated, no data, document, renewal or work order): the contract follows the quote to the new registry. If the contract has already been worked on, the transfer is refused. Nor can the quote be moved onto an opportunity that allows a single quote and already has one: the message appears under **New registry** and nothing is saved.',
        },
      ],
    },
    {
      id: 'quote-under-contract',
      title: 'Offer under contract',
      blocks: [
        {
          type: 'paragraph',
          text: "An offer that has a contract (in any status) is **frozen**: it is an already accepted document. Editing it requires the **Edit quotes under contract** permission; without it the detail shows **Offer under contract: it can only be edited by those who have the permission** and the fields are read-only (also from the list cells, the **Work** panel of Request Management and Enrollee Management and the rows in the contract detail).",
        },
        {
          type: 'paragraph',
          text: "With the permission, every change opens an **Offer under contract** popup asking for confirmation: if you confirm the change is saved and recorded in the **History**, if you cancel nothing changes.",
        },
        {
          type: 'note',
          text: "The operational fields stay always editable: **Account managers** (team), **Next callback date**, **Operational site** and **General notes**. Notes, documents, tasks and activities are not frozen.",
        },
      ],
    },
    {
      id: 'quote-pdf',
      title: 'Quote PDF',
      blocks: [
        {
          type: 'paragraph',
          text: "Open the quote (or use the table action) and click **Download quote**. QNet uses the quote's own **Layout** or, if missing, the active default layout for quotes.",
        },
        {
          type: 'tip',
          text: 'QNet does not email the quote: download the PDF and send it to the client with your usual tools.',
        },
      ],
    },
    {
      id: 'visibility',
      title: "Which quotes you see",
      blocks: [
        { type: 'paragraph', text: "What you see depends on your role. You always need the **View** permission; the levels are cumulative:" },
        { type: 'table', headers: ["Permission", "Visible quotes"], rows: [["**View**", "Those where you are the **Supervisor** or an **Account manager**."], ["**View by site**", "Your own plus those of your **Operating site** (physical or remote). A quote with no operating site only counts for its team."], ["**View by competence**", "Your own plus those with at least one revenue product in a category of your assignment scope, in any site. With **Scope on all categories**, all of them."], ["**View team**", "Your own plus those where one of your reports in the org chart (indirect or deactivated too) is the **Supervisor** or an **Account manager**. Read only."], ["**View all**", "All of them."]] },
        { type: 'paragraph', text: "The filter applies to the list, the detail, filters, exports, statistics and dashboard, selectors and documents. Opening a link to a quote you cannot see shows an access error. Seeing a quote does not let you edit or delete it: that takes the **Edit** and **Delete** permissions, and you can only edit what you can see." },
        { type: 'note', text: "If you create a quote without being in its team, you will no longer see it unless you have **View all**, **View by site** (with the right operating site), **View by competence** (with the right category in your scope) or **View team** (if one of your reports is in it)." },
      ],
    },
    ...quoteTreeSections,
  ],
}

export default guide
