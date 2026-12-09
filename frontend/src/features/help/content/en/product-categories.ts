import type { HelpGuide } from '../../types'
import { attributeSections } from './parts/product-categories-attributes'

const guide: HelpGuide = {
  key: 'product-categories',
  title: 'Product Categories',
  summary: 'Product Categories are the heart of QNet: they drive the fields you fill in, the rules the system applies and the numbers you read in reports.',
  sections: [
    {
      id: 'why-it-is-central',
      title: 'Why it is the central module',
      blocks: [
        {
          type: 'paragraph',
          text: 'Every product belongs to a category. Categories form a tree: root categories at the top, subcategories below. A root with all its descendants is called a branch. A rule set on a category applies across many other modules.',
        },
        {
          type: 'table',
          headers: ['Category setting', 'Where it applies'],
          rows: [
            ['Parent category (position in the tree)', 'Decides what the category inherits. On product lines of projects, campaigns, opportunities and leads you first choose the Parent category (a root) and then one or more of its descendants, all in the same row (Select all takes them all); with the optional Filter you narrow the choice to a direct child that groups other categories (e.g. Consulting › ISO › ISO 9001).'],
            ['Business function', 'Derived automatically on product lines; used for user assignment scopes and lead/request assignment. A category with no function, own or inherited (e.g. Costs), is not offered on product lines: its products are used only in quote and work order costs. The product shows it read-only.'],
            ['Product Attributes', 'Extra fields on the Product card.'],
            ['Offer Attributes', "Fields in the Offer's Additional information, and columns in the per-category cards of Request Management."],
            ['Work Order Attributes', "Fields in the Work Order's Additional information. **Synced with the offer**, on a field also assigned in the Offer Attributes, gives it a single value: whoever changes it on the offer finds it on its work orders and vice versa, also when the work order is created. Subcategories inherit it."],
            ['Attribute layout', 'How these fields are arranged on screen: sections, rows and widths. With **Visible only if active** a section shows only while a Yes/No field is ticked, or while an Option list holds at least one of the **Entries that open it** (e.g. the "Info per standard 1090/9001/…" block opens when 9001, 14001 or another norm of its group is ticked in "Norme richieste"). One entry can open several sections. While hidden, its fields are emptied on save and are not required.'],
            ['Management mode', 'How many Product Category rows a card can have, in Opportunities and Request Management.'],
            ['Single offer per opportunity', 'How many offers an opportunity can have.'],
            ['Several open opportunities per registry', 'Whether a registry can keep several open opportunities on the branch.'],
            ['Registry in Gestione Richieste', 'Which type the new-client card of a new request starts on: Individual or Company.'],
            ['Generates a contract', 'Whether an offer closed with a positive outcome opens a contract.'],
            ['Contact transfer before the contract', 'Whether the offer must be transferred (Transfer contact or Transfer to another registry) before the contract is validated.'],
            ['Simplified offer line', 'Whether in Request Management the offer is a plain product choice, with prices for information only.'],
            ['Hide the offer in Gestione Richieste', 'Whether the Offer section is left out in Request Management.'],
            ['Selectable', 'Whether the category appears in the selection lists of products, product lines, projects and campaigns. Commission rules can use any active category, a parent one too: they apply to the whole branch.'],
            ['Active', 'Whether the category, with its whole branch and its products, appears in the input fields. Turned off, it disappears from there but stays in the history and in the grid filters.'],
            ['Reportable and Report columns', 'Rows and columns of the report and dashboard of Request Management and Enrollee Management.'],
            ['Account Managers', 'The name of each Account Manager level (for example "Tutor" instead of "Account manager 1").'],
            ['The category itself', 'Criterion of the offer status workflows (Product category or Product category (branch)) and scope of commission rules.'],
          ],
        },
        {
          type: 'warning',
          text: 'A change to a root category can change the behaviour of the whole branch. Double-check the rules of the root before confirming.',
        },
      ],
    },
    {
      id: 'list-page',
      title: 'The list page',
      blocks: [
        {
          type: 'paragraph',
          text: 'Open Configuration › Products › Product Categories. Categories appear in a table, not a tree: the Parent column says where each one sits.',
        },
        {
          type: 'table',
          headers: ['Column', 'What it shows'],
          rows: [
            ['Name', 'The name; the quick search looks here.'],
            ['Parent', 'The category above it; empty for roots.'],
            ['Description', 'Free text.'],
            ['Business function', 'The valid function, own or inherited.'],
            ['Generates quote, Selectable, Active, Generates a contract', 'Yes or no.'],
            ['Reportable', 'The effective value, own or inherited.'],
            ['Management mode', 'Single or Multiple.'],
            ['Single offer per opportunity, Simplified offer line', 'Hidden at first; shown from the column picker.'],
            ['Attributes', 'How many attributes are assigned directly (inherited ones do not count).'],
            ['Products', 'How many products belong to the category.'],
            ['Created at', 'Creation date; the list starts from the most recent.'],
          ],
        },
        {
          type: 'tip',
          text: 'In the Parent column filter choose the empty value to see only root categories.',
        },
        {
          type: 'paragraph',
          text: 'The Statistics button shows Categories, Root categories, With products, Inherit attributes and Products per category.',
        },
        {
          type: 'table',
          headers: ['Row action', 'What it does'],
          rows: [
            ['View', 'The card with rules, attributes, account managers and a layout preview: every row is edited in place (see Editing a category).'],
            ['Attribute layout', 'Opens the layout editor.'],
            ['Duplicate', "Opens the create form pre-filled with the category's data (see Duplicating a category)."],
            ['Delete', 'Deletes after confirmation (see the constraints further below).'],
            ['Activity', 'Change history.'],
          ],
        },
        {
          type: 'paragraph',
          text: 'Ticking several rows, the Actions (n) menu offers Move under… to change the parent of all of them at once.',
        },
        {
          type: 'warning',
          text: 'There is no "create subcategory" row action: use New category and choose the Parent category.',
        },
      ],
    },
    {
      id: 'create-root-category',
      title: 'Creating a root category',
      blocks: [
        {
          type: 'steps',
          items: [
            'Click New category: the card of the new category opens, the same as an existing category\'s, with its rows closed.',
            'To fill in a row press its pencil (or the value), type or choose, and press Done; Revert puts the row back as it was. Nothing is saved until you press Save.',
            'In Details write the Name, leaving Parent category on No parent (root category).',
            'Set the Management rules: on the root they are all editable.',
            'Assign attributes in the three sections: the editor is already open.',
            'If needed, name the Account Manager levels: this editor is already open too.',
            'Press Save (at the top or at the bottom of the page). "Category created successfully." appears; Cancel asks for confirmation before discarding what you entered.',
          ],
        },
        {
          type: 'table',
          headers: ['Field (Details)', 'What to enter'],
          rows: [
            ['Name', 'Required, at most 191 characters. It will appear in every list: choose a clear one.'],
            ['Parent category', 'For a root: No parent (root category).'],
            ['Description', 'Optional.'],
            ['Business function', "The branch's function. Locked if an ancestor already has one."],
          ],
        },
        {
          type: 'paragraph',
          text: 'Management rules: each rule is a row; opening it shows the panel with a switch, and the (i) icon explains its effect.',
        },
        {
          type: 'table',
          headers: ['Rule', 'What to enter', 'Initial value'],
          rows: [
            ['Generates quote', 'Whether the branch works with offers.', 'No'],
            ['Management mode', 'Single (one category per card) or Multiple (several categories per card, picked in the same row).', 'Multiple'],
            ['Used in', 'The modules where the branch can be picked: All modules, Requests / Enrollees or Opportunities / Quotes.', 'All modules'],
            ['Single offer per opportunity', 'Whether each opportunity can have only one offer.', 'Yes'],
            ['Several open opportunities per registry', 'Whether a registry can keep several open opportunities on this branch.', 'No'],
            ['Registry in Gestione Richieste', 'Individual or Company: the type the new-client card of a new request starts on.', 'Individual'],
            ['Generates a contract', 'Whether a positive close opens a contract.', 'Yes'],
            ['Contact transfer before the contract', 'Whether the contract of an offer not yet transferred can be validated. It applies to this category only.', 'No'],
            ['Simplified offer line', 'Whether in Request Management the offer is a plain product choice, with prices for information only.', 'No'],
            ['Hide the offer in Gestione Richieste', 'Whether the Offer section is left out in Request Management.', 'No'],
            ['Selectable', 'Whether the category can be chosen in lists. Turned off, it stays visible as a container.', 'Yes'],
            ['Active', 'When off, the category disappears with all its subcategories and the products of the branch from the input fields; existing links stay valid and the filters still see it.', 'Yes'],
            ['Reportable', 'Whether the category is a report row.', 'No'],
            ['Report columns', 'Appears only if the category is reportable.', '—'],
          ],
        },
        {
          type: 'paragraph',
          text: 'Account Managers: click Add level for each level used and write the display name (at most 60 characters), for example "Operator". An empty field keeps "Account manager N". The reset icon returns to the default name without removing the account managers already assigned.',
        },
        {
          type: 'note',
          text: 'The Other fields section only appears if the administrator has created custom fields for categories.',
        },
      ],
    },
    {
      id: 'create-subcategory',
      title: 'Creating a subcategory',
      blocks: [
        {
          type: 'steps',
          items: [
            'Click New category and write the Name.',
            'In Parent category search for and choose the category above it, then press Done: the rule rows of the branch show the inherited value immediately.',
            'Set what applies only here: Selectable, Active, Contact transfer before the contract, Reportable, Report columns, Simplified offer line, your attributes and the manager labels.',
            'Click Save.',
          ],
        },
        {
          type: 'list',
          items: [
            'The rows of the four rules decided by the root show the Inherited from "Root name" badge and have no pencil; Simplified offer line shows Inherited from … but can be forced.',
            'The Business function row has no pencil if an ancestor already has one.',
            'Each attribute block shows Inherit from parent and the Inherited from ancestor categories list.',
          ],
        },
      ],
    },
    {
      id: 'duplicate-category',
      title: 'Duplicating a category',
      blocks: [
        {
          type: 'steps',
          items: [
            'On the row of the category to copy, choose Duplicate (you need the permission to create categories).',
            'The create card opens with all the category\'s data: the Name gets the " (copy)" suffix, parent, rules, attributes, account managers and other fields are the same.',
            'Change what you need (at least the Name) with the pencil of each row and click Save.',
          ],
        },
        {
          type: 'list',
          items: [
            "The category's attribute layout is copied too. If you remove an attribute from the copy, its field disappears from the copied layout.",
            'Subcategories, products and history are not copied: the copy is a new, empty category.',
            'The original category does not change.',
          ],
        },
      ],
    },
    {
      id: 'editing-a-category',
      title: 'Editing a category',
      blocks: [
        {
          type: 'paragraph',
          text: "A category's card has no edit form: every row is edited in place, one at a time. Press the pencil (or the value) on Name, Parent category, Description, Business function, a management rule or a custom field, change the value and press Save; Cancel or Esc leave the row as it was. Each Save sends only what you changed in that row.",
        },
        {
          type: 'paragraph',
          text: 'Attributes and Account Managers are each a single full-width row: the pencil opens the same editor as the creation (with the three Inherit from parent switches for the attributes and the one for the managers) and Save saves them all together.',
        },
        {
          type: 'list',
          items: [
            'The Current category row appears only on legacy parent categories (the ones prefixed [OLD]): it says which current parent category replaced it, picked among current parent categories only. In the **Parent category** filter of the lists the linked legacy categories do not appear as separate options: choosing the current category also brings in their records and, in Quotes, Work orders and Contracts, the flexible-field columns. It is changed or removed from the detail with the pencil.',
            'The rules decided by the root (Generates quote, Management mode, Single offer per opportunity, Several open opportunities per registry, Registry in Gestione Richieste, Hide the offer in Gestione Richieste, Generates a contract) and an inherited Business function have no pencil on subcategories: they show the value with the Inherited from … badge; to change them open the indicated category.',
            'The Report columns row appears only if the category is reportable.',
            'If you assign a business function to a category whose subcategories have their own, a confirmation is asked before saving.',
            'The business function of the "business function + category" rows of opportunities, projects, campaigns and work orders is always read from the category (own or inherited): changing a category\'s function, or moving it under another one, applies at once to all those records, in the detail, lists, filters, the Business functions counts and the Work orders tree.',
            'Without the edit permission the rows show no pencil.',
          ],
        },
      ],
    },
    {
      id: 'inheritance',
      title: 'Inheritance',
      blocks: [
        {
          type: 'paragraph',
          text: 'Settings inherit in four different ways.',
        },
        {
          type: 'table',
          headers: ['Type', 'Settings', 'How it works'],
          rows: [
            ['Only the root decides', 'Generates quote, Management mode, Single offer per opportunity, Several open opportunities per registry, Registry in Gestione Richieste, Hide the offer in Gestione Richieste, Generates a contract', 'The whole branch follows them; on subcategories the row shows the value without a pencil. Changing them on the root changes them immediately for the whole branch.'],
            ['From the nearest ancestor', 'Business function', "The nearest ancestor's function applies; if none has one, you choose it and it is inherited from there down."],
            ['Inherited but overridable', 'Reportable, Report columns, Simplified offer line', "The subcategory takes the parent's value (Inherited from …); changing it shows Overridden. Setting it back to the parent's value resumes inheriting."],
            ['Only for the category', 'Selectable, Contact transfer before the contract', 'Never inherited: a non-selectable parent can have selectable children.'],
            ['Spreads to the branch', 'Active', 'The flag belongs to the category alone, but an inactive category makes its whole branch inactive without changing the subcategories\' own flag; under the switch "Not active because «…» is not" appears.'],
          ],
        },
        {
          type: 'paragraph',
          text: 'If you assign a function to a category whose subcategories have their own, "The subcategories will lose their business function" appears with the list of those involved. Assign and reset confirms: the subcategories inherit the new function.',
        },
        {
          type: 'paragraph',
          text: 'Attributes and "Inherit from parent": a category uses its own attributes plus those of all its ancestors. Each block (Product, Offer, Work Order) has its own Inherit from parent: turning it off, the category and its subcategories ignore the attributes above only in that block.',
        },
        {
          type: 'steps',
          items: [
            'Training (root): Generates a contract no, Management mode Multiple, Offer Attributes "Total hours".',
            'GOL, child of Training: not selectable, Reportable.',
            'Self-funded, child of Training: adds the "Delivery mode" attribute.',
            'GOL - Lombardy, child of GOL: inherits the rules, reportability and "Total hours".',
            'GOL - Lazio, child of GOL: Reportable overridden to no.',
            'DIL, child of Training: Inherit from parent turned off in the Offer Attributes block.',
            'DIL - Lombardy, child of DIL: does not receive "Total hours".',
          ],
        },
        {
          type: 'paragraph',
          text: 'The example shows a branch: rules flow down from the root, reportability can be overridden and an attribute block can be detached from the ancestors.',
        },
      ],
    },
    {
      id: 'revenue-type',
      title: 'Revenue sub-account and inheritance',
      blocks: [
        { type: 'paragraph', text: 'Each category can have a **Revenue sub-account** (chart of accounts). Products in the category that have none of their own use the category one.' },
        {
          type: 'list',
          items: [
            'A category without a sub-account **inherits** from the one above it, going up the tree: in the record you read **Inherited from category X**.',
            'A product with its own sub-account is not touched by the category.',
            'Changing the sub-account of a category automatically classifies the invoice lines of the products inheriting it that are still **To be classified**; lines already classified stay unchanged.',
          ],
        },
      ],
    },
    {
      id: 'management-rules-in-practice',
      title: 'Management rules in practice',
      blocks: [
        {
          type: 'table',
          headers: ['Rule', 'Concrete effect'],
          rows: [
            ['Generates quote', 'Says whether the branch works with offers and appears as a column in the list. Today the Offers panel is available on every opportunity regardless.'],
            ['Management mode: Single', 'An opportunity or request has only one Product Category row; Add product row does not allow a second one and, when another row already exists, the category cannot be picked. In the Request Management Product category cell, the category you pick replaces the current one. The offer also has a single product row, and a product from another category is rejected.'],
            ['Management mode: Multiple', 'No limit on the number of rows.'],
            ['Used in', "With Requests / Enrollees the branch exists only in Request Management and Enrollee Management; with Opportunities / Quotes only in Opportunities and Quotes. In the other module the category cannot be picked (form and cell; a new link is refused with \"This product category is not used in this module.\"), has no tab at the top and does not show in filters and statistics; cards with only categories of that branch are not listed. A card that also has a category of the other module or of All modules stays visible in both. Contracts, Work orders, Invoices, Projects and Campaigns do not change. No data is deleted: setting All modules back restores everything. It is set on the root and applies to the whole branch."],
            ['Single offer per opportunity', 'A second offer on the same opportunity is rejected. Opportunities that already have more than one keep them. It does not apply to legacy categories (the catalogue migrated from the old system, today prefixed [OLD]): their opportunities take further offers even with the rule on.'],
            ['Several open opportunities per registry', 'By default a registry can have only one open opportunity. With the rule on, the opportunities of the branch neither block nor are blocked; the management mode stays as chosen, so with Multiple the offer can carry several rows. When an opportunity has several categories, it applies only if all of them (legacy ones excluded) have the rule on. At rollout it was turned on for the Single-mode branches (which did not block until then) and off for the others; from then on it is changed by hand. When it is off on a Single-mode branch or one used only in Request Management, the form warns: there a new request for a client with an open opportunity does not open another one, it is added to that one.'],
            ['Registry in Gestione Richieste', "In the Request Management New request form, once the category of the first Product lines row is picked, the new-client card switches to Individual or Company according to this rule, as long as nothing has been typed into it yet: data already entered is never touched and the type can always be changed by hand. It does not apply when an existing registry is picked, nor to the other modules. It is set on the root and applies to the whole branch."],
            ['Generates a contract', 'On: a positive close opens a contract. Off: no contract, but a positive close is still possible. Contracts already open remain. If a card covers several categories, one without a contract is enough to prevent it.'],
            ['Contact transfer before the contract', 'On: the contract of an offer of the category cannot be validated until the offer has been transferred with Transfer contact or Transfer to another registry. It is the only place where it is checked: the offer moves to Won and its contract is born as usual. Until the contract is validated, Transfer contact stays available even if the contract has already been worked on. It applies to this category only, not to its subcategories (example: Orientamento specialistico).'],
            ['Hide the offer in Gestione Richieste', 'In Request Management (New request, Work panel, editing the rows from the table) the Offer section does not appear when every product line of the request belongs to a branch with this rule; with mixed branches the catalogue offers only the products of the visible branches. The offer is still created and rows already saved stay as they are. The Offers module and Contracts do not change. It is set on the root and applies to the whole branch.'],
            ['Simplified offer line', 'In Request Management the offer becomes a product choice: a single Product field to pick; quantity 1, price and VAT come from the product, with the indicative value (VAT included) under the field. In the Offers module they stay manually editable. A subcategory can override it: when off, the operator edits quantity, price and VAT. On a branch used only in Opportunities / Offers it has no effect: it cannot be turned on (if already on, it can be turned off).'],
            ['Selectable off', 'The category becomes a container and disappears from selection lists; existing associations remain. Using it anyway shows "This product category is not selectable."'],
            ['Active off', 'The category, its subcategories and the products of the branch disappear from the input and edit fields; the history stays valid (already linked records can be saved again) and the grid filters still see it. Using it anyway shows "This product category is not active."'],
            ['Reportable', "The category becomes a row of the report and dashboard of Request Management and Enrollee Management; choosing it in the report includes its subcategories. An excluded category is not even counted in the parent's totals."],
          ],
        },
        {
          type: 'paragraph',
          text: "**Opportunities on several root categories** (Multiple mode only): each rule takes its strictest value. One Single category makes the whole opportunity Single; one with Single offer allows one offer only; one without a contract creates none; one with Simplified offer line simplifies every row; Several open opportunities applies only if all of them have it on. Adding a row from another branch can therefore change how the whole opportunity behaves.",
        },
      ],
    },
    {
      id: 'multi-quote-work-order',
      title: 'Multi-offer work order',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Multi-offer work order** setting is in the root category form and is **off** by default. When you turn it on, a single work order can be scheduled for the whole branch, gathering lines from several offers (even from different customers): you use it from the **Contracts** table.',
        },
        {
          type: 'paragraph',
          text: 'Like the other rules decided by the root, on sub-categories the value is **inherited** and read-only (**Inherited from …** badge): to change it, open the root. Changing it on the root updates the whole branch immediately.',
        },
        {
          type: 'paragraph',
          text: 'The **Multi-offer work order** requires **Includes a contract** to be on: while that is off you cannot turn it on, and while it is on you cannot turn **Includes a contract** off (turn off the Multi-offer work order first). Saving an inconsistent combination is refused with a message on the field.',
        },
        {
          type: 'note',
          text: 'The setting applies to the revenue lines of the branch products. Work orders already created do not change if you turn it off; lines from different branches can never be merged into the same work order.',
        },
      ],
    },
    ...attributeSections,
    {
      id: 'report-columns',
      title: 'Report columns',
      blocks: [
        {
          type: 'paragraph',
          text: 'They decide which Request Management statistics are calculated for the category, both in the CSV/Excel report and in the dashboard.',
        },
        {
          type: 'table',
          headers: ['Column', 'Note'],
          rows: [
            ['Calls made', ''],
            ['Unhandled Callbacks, Unhandled New Contacts, Potential Leads', 'They ignore the period and look at the situation today. Selected by default in the predefined categories.'],
            ['Unhandled Callbacks (selected period), Unhandled New Contacts (selected period), Potential Leads (selected period)', 'The same figure calculated on the period picked in the report. Not selected by default: tick them if you need them.'],
            ['Companies entered', ''],
            ['Associates, Deals closed, Handover sent', 'Count requests created in the period that are currently in a status closed with a positive outcome (details in Request Management › Statistics and reports).'],
            ['Appointments taken', 'Counts direct moves from "OK App. Fissato" to "Assegnato" in the period: it makes sense in categories whose workflow has these two statuses.'],
            ['Classrooms in progress, Classrooms starting', 'Today they have no calculation and always show 0.'],
          ],
        },
        {
          type: 'steps',
          items: [
            'Turn on Reportable: the Report columns panel appears.',
            'On the Report columns row press the pencil and tick the columns you need; the counter shows how many you chose (for example "7/14"). All and None select or clear them.',
            'Press Save (Done while creating).',
          ],
        },
        {
          type: 'paragraph',
          text: 'A subcategory uses the columns of the nearest ancestor that set them (Inherited from … badge). Choosing different ones shows Own ("Overriding those inherited from …"); Return to inherited cancels it.',
        },
        {
          type: 'paragraph',
          text: 'A column not chosen stays empty in the file and does not appear in the dashboard. The file contains the union of the columns of the selected categories. Without columns the dashboard shows "No column configured for this category."',
        },
      ],
    },
    {
      id: 'move-reorganize-delete',
      title: 'Moving, reorganizing, deleting',
      blocks: [
        {
          type: 'paragraph',
          text: 'To move a category open it, press the pencil on Parent category, choose the new parent and press Save (you cannot choose the category itself or one of its descendants). To move several at once:',
        },
        {
          type: 'steps',
          items: [
            'Select the rows and choose Actions (n) › Move under….',
            'In the Move categories window choose the Destination, including No parent (root category).',
            'Click Move.',
          ],
        },
        {
          type: 'paragraph',
          text: 'Moved categories bring their subcategories with them; the operation is all or nothing. After the move:',
        },
        {
          type: 'list',
          items: [
            'Under a new branch, the category adopts the five rules of the new root.',
            'If it becomes a root, it keeps its current values and decides them itself from then on.',
            'Attributes, layout, reportability, columns and manager names follow the new ancestors.',
            'Products stay in their category and follow it, showing the fields of the new ancestors.',
          ],
        },
        {
          type: 'warning',
          text: 'Delete only works if the category is not in use: no subcategories, products, product lines of opportunities, projects or campaigns, user assignment scopes, commission configurations or [OLD] categories pointing to it as Current category. Otherwise the message says what uses it. Move subcategories and products first. To only hide it, turn off Selectable.',
        },
      ],
    },
    {
      id: 'training-branch-example',
      title: 'Full example: the "Training" branch',
      blocks: [
        {
          type: 'steps',
          items: [
            'Root: Name "Training", No parent, Business function "Training". Turn off Generates a contract, leave Multiple, turn off Selectable (it is only a container).',
            'Common attributes: in Offer Attributes add "Total hours" as Required: the whole branch inherits it.',
            '"GOL": parent "Training"; rules and function are already locked. Turn off Selectable, turn on Reportable and choose the useful Report columns.',
            'Regional: "GOL - Lombardy" and "GOL - Lazio", parent "GOL", selectable: they inherit reportability, columns and "Total hours". On "GOL - Lazio" turn off Reportable (Overridden appears).',
            '"Self-funded": parent "Training", not selectable, with the extra "Delivery mode" in Offer Attributes. Below it, one selectable child per region ("Autofinanziato - Campania", "Autofinanziato - Lazio", "Autofinanziato - Lombardia", "Autofinanziato - Sicilia") holding that region\'s courses.',
            '"DIL": if it has entirely its own fields, turn off Inherit from parent in the Offer Attributes block.',
            'Layout: on "Training" open Attribute layout, context Offer, All modes: a "Course data" section with 2 columns and "Total hours" at Half. Every subcategory will use it.',
            'Managers: on "Training" set A.M. 1 = "Tutor" and A.M. 2 = "Operator".',
          ],
        },
        {
          type: 'paragraph',
          text: 'Result: an offer on "GOL - Lombardy" asks for "Total hours", closing positively does not open a contract, it appears in the report under GOL and can be assigned to users competent for the "Training" function.',
        },
      ],
    },
    {
      id: 'common-messages-and-solutions',
      title: 'Common messages and solutions',
      blocks: [
        {
          type: 'table',
          headers: ['Message', 'Cause', 'What to do'],
          rows: [
            ['"Name is required."', 'Empty name.', 'Write the name.'],
            ['"Cannot delete: it is still used by …"', 'Deleting a category in use: the message lists the uses.', 'Move subcategories and products and remove the other links, or turn off Active.'],
            ['"The destination is one of the selected categories…"', 'Destination equal to a category being moved.', 'Choose another destination.'],
            ['"The selection contains nested categories…"', 'You selected a parent and one of its children.', 'Deselect the child: it follows the parent.'],
            ['"The destination is inside one of the selected categories…"', 'You would move a category under one of its descendants.', 'Choose a destination outside the branch.'],
            ['"Some categories would override the inherited business function…"', 'The moved categories have their own function and the destination already inherits one.', 'Remove their function first, then move.'],
            ['"Inherited from \'…\'. To change it, act on that category."', 'Rule or function decided higher up.', 'Edit the indicated category.'],
            ['"This product category is not selectable."', 'A container category was chosen in another module.', 'Choose a subcategory or turn on Selectable.'],
            ['"This category requires the contact transfer before the contract…"', 'An offer moved to Won without Transfer contact on a category that requires it.', 'Transfer the contact, then move the offer to Won.'],
            ['"This product category is not active."', 'An inactive category (or one in an inactive branch) was chosen in another module.', 'Choose another category or turn on Active.'],
            ['"This product is not active."', 'A product switched off (Active) was chosen in another module.', 'Choose another product or switch Active back on from its card or in bulk from the grid.'],
            ['"This product belongs to an inactive category."', 'A product from an inactive branch was chosen.', 'Choose another product or reactivate the category.'],
            ['"This opportunity is managed on a single product category…"', 'Branch in Single mode.', 'Use a single row or switch the root to Multiple.'],
            ['"This opportunity\'s product category allows only one offer: one already exists."', 'Single offer per opportunity is on.', 'Edit the existing offer.'],
            ['"The layout is not valid…"', 'A section without a title, a field placed twice or a section tied to a field that is not allowed.', 'Fix it and save again.'],
          ],
        },
      ],
    },
    {
      id: 'best-practices',
      title: 'Best practices',
      blocks: [
        {
          type: 'list',
          items: [
            'Design the tree before loading products: roots for each business area, containers at the second level, selectable categories at the bottom.',
            'Decide the rules on the root and double-check them before saving.',
            'Assign the business function only once, as high up as possible.',
            'Put common attributes near the top and specific ones near the bottom.',
            'Design the layout on the root and customize only where needed.',
            'To retire a category turn off Active instead of deleting it: it disappears with its branch from the input fields and the history stays valid.',
            'After every important change open View and check the Inherited from … and Overridden badges.',
          ],
        },
      ],
    },
  ],
}

export default guide
