import type { HelpGuide } from '../../types'
import { parentCategoryMenuSection } from './parts/parent-category-menu'
import { opportunityTreeSections } from './parts/opportunities-tree'

const guide: HelpGuide = {
  key: 'opportunities',
  title: 'Opportunities',
  summary: 'An opportunity is a commercial deal with a registry, born from a lead or created by hand.',
  sections: [
    {
      id: 'create-an-opportunity',
      title: 'Creating an opportunity',
      blocks: [
        {
          type: 'paragraph',
          text: 'An opportunity is a deal with a **Registry**. It is born from a lead or created by hand.',
        },
        {
          type: 'steps',
          items: [
            'Open **Sales › Opportunities**.',
            'Click **New opportunity**.',
            'Fill in the sections (see table): the form looks like the detail, with its rows **closed**. Open a row with the pencil, fill the field and press **Done** to keep it (or **Revert** to put it back as it was).',
            'Click **Save** (top or bottom): it checks every field and creates the opportunity; errors show under the rows to fix. Leaving without saving asks for confirmation.',
          ],
        },
        {
          type: 'table',
          headers: ['Section', 'Fields'],
          rows: [
            ['Originating lead', '**Lead** (optional, prefills and locks the derived fields; visible only to the roles allowed to, normally the super-admin)'],
            ['General notes', 'Free-form text'],
            ['Details', '**Title** (optional), **Start date**, **Expected close date**, **Estimated value**, **Success probability (%)**'],
            ['Registry and contacts', '**Registry** (required), **Contact**, **Sales rep**, **Commercial partner**, **Reporter** with the **Assigned rewards**'],
            ['Classification', '**Product lines** (at least one row, one per parent category: parent category, optional intermediate **Filter**, one or more product categories with **Select all**; categories whose **Used in** is **Requests / Enrollees** are not offered), **Products of interest**'],
            ['Team', '**Supervisor**, **Account managers**'],
          ],
        },
        {
          type: 'tip',
          text: 'The **Title** is suggested automatically: the opportunity code followed by the products on the revenue lines of its quotes, not the products of interest (for example OPP_12 - ISO 9001 + SOA); with no products yet it is just the code. On the detail the field shows the current title: a title you type stays yours, even when the quotes change; clear the field to go back to the automatic title.',
        },
        {
          type: 'tip',
          text: 'When you pick the **Registry**, **Sales rep**, **Commercial partner**, **Reporter**, **Supervisor** and **Account managers** are filled with the registry\'s own. If you already entered different ones, QNet asks whether to **Replace** your values or **Keep mine**: nothing you chose is cleared without confirmation.',
        },
        {
          type: 'paragraph',
          text: "Whoever you add as **Supervisor** or among the **Account managers** receives the **You were assigned as Supervisor** or **You were assigned as Account Manager** notification (bell and email). The link opens the opportunity; whoever cannot access Opportunities receives it without a link. Whoever is also an Account manager of one of the opportunity's quotes, for example because they are copied onto the linked quote of a converted lead or of a category with synchronized managers, receives the quote notification only.",
        },
        {
          type: 'note',
          text: "If you also need to create the first quote, from **Quotes › New quote** you can choose **New opportunity + quote**: the opportunity and the quote are filled in two steps and saved together (see the **Quotes** guide).",
        },
      ],
    },
    {
      id: 'editing-an-opportunity',
      title: 'Editing an opportunity',
      blocks: [
        {
          type: 'paragraph',
          text: "Opportunity, Quote, Contract and Work order records show the same sections in the same place. Here you find **Opportunity data** and **Context** (Product lines, Products of interest), then **Registry and contacts** and **Rewards**, then **Team**. The Rewards section stays visible even when empty (\"No rewards\").",
        },
        {
          type: 'paragraph',
          text: 'There is no separate edit page: the opportunity is edited **directly from its detail**, one field at a time.',
        },
        {
          type: 'steps',
          items: [
            'Open the opportunity from the list.',
            'Hover the field to change and press the **pencil** (or click the value).',
            'Change the value in the control that appears.',
            'Press **Save** (or Enter in text and date fields) to save that field alone; **Cancel** (or Esc, or a click outside the open field) closes it as it was, without saving.',
          ],
        },
        {
          type: 'tip',
          text: "The **General notes** sit in the yellow box at the top of the detail, as in Request management: when empty the box invites you to write them; with the pencil (or a click on the text) you write them right inside the box.",
        },
        {
          type: 'note',
          text: "Some fields carry other values into the same save: changing the **Registry** gives the Contact the new registry's main referent (it stays empty if the registry has none; the same happens when you pick a **Lead**, if the registry changes or the Contact is empty) and proposes the registry's Sales rep, Commercial partner, Reporter, Supervisor and Account managers (asking first if they differ); changing the **Classification rows** removes the Products of interest they no longer cover (when the opportunity has requests created from Request management, one per parent category, the rows may change only inside those parent categories: no parent category is added or removed); the **Assigned rewards** are edited from the **Reporter** field, whose reward they are.",
        },
        {
          type: 'note',
          text: 'A field with no pencil is not editable by you: your role makes it read-only, or it is inherited and locked by the originating lead (Registry), or changing it would change a field you cannot touch. The **Originating lead** cannot be changed and, when your role cannot see it, it shows neither on create nor in the detail; the **Status** is computed from the quotes.',
        },
      ],
    },
    {
      id: 'system-status-tabs',
      title: "System status tabs",
      blocks: [
        {
          type: 'paragraph',
          text: "At the top right of the **Opportunities** page you find the tabs of the quotes' system statuses, the same as on the **Quotes** page: **All**, then one for each status, in the order of the **Quote system statuses** page (for example **Aperto**, **In attesa**, **Vinto provvisorio**, **Vinto**, **Perso**). A tab shows the opportunities with at least one quote in that status; opportunities without quotes sit in the tab of the opening status (**Aperto**). **All** removes the filter. Next to each tab, except **All**, is the number of opportunities (only when not zero): it follows the search and the active filters. An opportunity with quotes in different statuses appears, and is counted, in each of those tabs.",
        },
        {
          type: 'paragraph',
          text: "The tab filters the **System status** column, hidden by default: you can show it from the table options to see the system statuses of each opportunity's quotes. The **Status** column keeps showing the working statuses.",
        },
      ],
    },
    {
      id: 'people-filters',
      title: "Filtering by person",
      blocks: [
        {
          type: 'paragraph',
          text: "In the **Advanced filters** panel (button in the bar above the list) the **Supervisor** and **Account managers** fields let you pick one or more people: the list shows the opportunities where at least one of them holds that role. If you fill in both fields, an opportunity must satisfy both.",
        },
      ],
    },
    {
      id: 'list-filters',
      title: "Default filters and category",
      blocks: [
        {
          type: 'paragraph',
          text: "When it opens, the **Opportunities** page shows every record your profile lets you see, without an **Assignment** filter: if you may see everything you see everything, otherwise you see the opportunities where you are **Supervisor** or **Account manager** (and those of your site or competence, when your profile grants it). In the **Advanced filters** panel **Parent category** starts empty, and empty stands for every parent category you are enabled on: if you are enabled on all of them you see the opportunities of every category, otherwise the opportunities of your categories (with all their subcategories) plus those of any category where you are **Supervisor** or **Account manager**: a record you are put on outside your competence stays in the list. Opening the field's list you find only the parent categories you can pick: all of them if you are enabled on everything, otherwise only yours. Pick one or more and press **Apply** to narrow it down: you see only the opportunities of those categories (those of other categories where you are Supervisor or Account manager leave the list too) and your choice is saved. The **Search** field also finds opportunities by client (registry) name: part of the name is enough, for example \"napoli\". Typing digits only also finds the opportunity with that exact **ID** (the hidden **ID** column), on top of the results whose name contains the number; the id from the old system is not searched.",
        },
        {
          type: 'paragraph',
          text: "If you may see everything (for example with the admin role) you are enabled on every parent category, whatever your competence. Otherwise the categories you are enabled on are the competence categories of your profile (the assignment scope); if you have no competence categories **Parent category** limits nothing. The filters never widen what your profile can see.",
        },
        {
          type: 'paragraph',
          text: "In the same panel there is also **Product category** (that category only). An opportunity falls under a category when it is among the **product lines** of the opportunity.",
        },
        {
          type: 'paragraph',
          text: "Categories whose **Used in** is **Requests / Enrollees** are not part of this page: they do not show in **Parent category** and **Product category**, and opportunities that have **only** such categories are not in the list or the statistics (the detail can still be opened, for example from a contract). If an opportunity also has a category used here it stays visible.",
        },
        {
          type: 'paragraph',
          text: "Choosing a current parent category in **Parent category** (for example ISO) also brings in the opportunities of the linked legacy categories (for example [OLD] ISO), which do not appear as separate options in the filter. To see only those of a legacy category or only of a new one use **Product category**.",
        },
        {
          type: 'note',
          text: "The limit to your categories with an empty **Parent category** applies only on the **Opportunities** page: the field does not appear inside a record and in a client's Opportunities section. The export follows the active filters. Flexible fields are read and edited from the detail.",
        },
      ],
    },
    parentCategoryMenuSection({ list: 'Opportunities', records: 'opportunities', attributeColumns: false }),
    {
      id: 'list-editing',
      title: "Quick editing from the list",
      blocks: [
        {
          type: 'paragraph',
          text: "Clicking an editable cell (Name, Registry, Contact, Sales rep, Commercial partner, Supervisor, Account managers, Product category, Products of interest, Estimated value, Probability, Start date, Expected close date) edits it **directly in the list**, with the **same rules as the detail**: an invalid value or a field you cannot change is refused with a message and the cell goes back to its previous value.",
        },
        {
          type: 'note',
          text: "Changing the **Registry** from the list gives the Contact the new registry's main referent (empty if it has none; if you cannot edit the Contact and the row already has one, the registry change is not allowed) and fills the **empty** roles (Sales rep, Commercial partner, Reporter, Supervisor, Account managers) with the new registry's ones; roles already set stay as they were (the list does not ask for confirmation). The Contact is picked among the row's registry contacts; an empty Name goes back to the automatic title.",
        },
        {
          type: 'paragraph',
          text: "Removing or adding people in **Account managers** keeps everyone else in their position; newcomers take the first free slot. Operational site, Status (computed from the quotes), Business function (derived from the category) and Created at stay read-only.",
        },
      ],
    },
    {
      id: 'from-a-lead',
      title: 'Inheritance from a lead',
      blocks: [
        {
          type: 'paragraph',
          text: 'If the opportunity is born from a lead, some fields are inherited and locked: a banner at the top signals it. **Account managers** are synced with the linked quote. The opportunity no longer has a **Source**: it is a field of the quote and, when you create a quote from an opportunity born from a lead, it is prefilled with the lead\'s Source.',
        },
        {
          type: 'warning',
          text: 'A registry can have only one open opportunity at a time. If one already exists, QNet proposes **Add the offer to this opportunity**. Categories with the **Several open opportunities per registry** rule are the exception: their opportunities never block the others and are created even when the registry already has an open one, and with Multiple mode the offer can carry several rows. Open opportunities whose lines all sit on legacy categories (the catalogue migrated from the old system, today prefixed [OLD], and the **No categoria** category, which holds the migrated products without a category) never block either, nor do those migrated from the old system without any category.',
        },
      ],
    },
    {
      id: 'status-and-constraints',
      title: 'Status and constraints',
      blocks: [
        {
          type: 'paragraph',
          text: 'The opportunity\'s **Status** is not set by hand: it is computed from the statuses of its quotes (for example "2 statuses" if they differ). On the record you find the list of **Quotes** and the **New quote** button.',
        },
        {
          type: 'warning',
          text: 'Some product categories allow only one quote per opportunity.',
        },
      ],
    },
    {
      id: 'visibility',
      title: "Which opportunities you see",
      blocks: [
        { type: 'paragraph', text: "What you see depends on your role. You always need the **View** permission; then:" },
        { type: 'list', items: ["With **View** you only see opportunities where you are the **Supervisor** or one of the **Account managers**.", "With **View by competence** you also see those with at least one product in a category of your assignment scope, in any site. With **Scope on all categories** you see all of them.", "With **View team** you also see those where one of your reports in the org chart (indirect or deactivated too) is the **Supervisor** or one of the **Account managers**. Read only.", "With **View all** you see all of them."] },
        { type: 'paragraph', text: "The filter applies to the list, the detail, filters, exports, statistics and dashboard, selectors and documents. Opening a link to an opportunity you cannot see shows an access error. Seeing an opportunity does not let you edit or delete it: that takes the **Edit** and **Delete** permissions, and you can only edit what you can see." },
        { type: 'note', text: "If you create an opportunity without being in its team, you will no longer see it unless you have **View all**, **View by competence** (with the right category in your scope) or **View team** (if one of your reports is in it). The **Quotes** panel inside an opportunity only lists the quotes you can see." },
      ],
    },
    ...opportunityTreeSections,
  ],
}

export default guide
