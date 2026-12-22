import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'registries',
  title: 'Registries',
  summary: 'Registries gather the customer and supplier cards of your organization.',
  sections: [
    {
      id: 'overview',
      title: 'The Registries group',
      blocks: [
        {
          type: 'paragraph',
          text: "The Registries group holds customer and supplier cards, contact people (Referents) and your organization's own records (Companies, Company Sites, Operational Sites).",
        },
        {
          type: 'list',
          items: [
            'A registry can have several Referents, plus a Commercial referent, a Commercial partner and a Reporter. One of the Referents is the **Main referent** (Referent 1, usually the first one added): it is the one opportunities and tasks suggest when you pick the registry. Another one can be the **Secondary referent** (Referent 2): while it is empty, the next referent you add becomes it automatically (usually the second one added).',
            'Supervisor and Account managers are QNet users, not referents.',
            'Every Company Site belongs to a Company; Operational Sites are independent and are chosen, for example, on opportunities.',
          ],
        },
      ],
    },
    {
      id: 'searching-a-registry',
      title: 'Searching for a registry',
      blocks: [
        {
          type: 'steps',
          items: [
            'Open Registries › Registries.',
            'Type in the Search… field at the top of the table: the list updates as you type.',
            'The search finds the name or company name (even a part inside it), the VAT number or tax code, a phone number of the registry (primary or not, with or without spaces) and the name or phone of a linked referent. For VAT number, tax code, phones and referents type the start of the word or number, at least 3 characters: for example "ros" finds the referent Rossi, "02 6885" finds 02 6885 7892.',
            'Use the tabs above the table to split the registries: All, Individuals or Companies. The Type column shows which group each row belongs to.',
            'To narrow the search use the column filters, for example Source, Supplier or Agreement status.',
            "The Commercial, Commercial partner, Supervisor, Reporter and Operators columns show the registry's team: Operators lists the Account managers in their order. You can filter them by name and sort them, except Operators, which can only be filtered.",
            'To see the card, open the row Actions menu and choose View.',
          ],
        },
        {
          type: 'tip',
          text: 'If you often use the same filters, save them with Save view in Saved filters. A view can be Private, shared with Everyone or only with the People you choose; to start over use Clear filters.',
        },
      ],
    },
    {
      id: 'registry-record',
      title: 'The registry card',
      blocks: [
        {
          type: 'paragraph',
          text: "To create a card press **New registry**: the form looks like the detail, with the same sections and **closed rows**. Click a row (or its pencil) to open it, then **Done** to keep the value or **Revert** to put it back as it was. In the **Personal details** first choose the Type, Individual or Company (fields change accordingly): on Done the name appears at the top of the card. Contacts and Addresses are in the right-hand column, with their fields ready to fill: Email, Phone (required), PEC, Fax and Website, plus **Add contact** for more, and one address with its Site type, plus **Add address** for further sites. **Save** checks everything and creates the registry; leaving without saving asks for confirmation.",
        },
        {
          type: 'table',
          headers: ['Section', 'What it contains'],
          rows: [
            ['Personal details', 'Denomination (companies) or Name and Surname (individuals), tax code, VAT number and, for individuals, date and place of birth. A company\'s tax code has 11 digits; for a sole proprietorship you can enter the owner\'s 16-character tax code, different from the VAT number.'],
            ['Relations', 'Source, Business sectors, Commercial referent, Commercial partner and Reporter.'],
            ['Team', 'Supervisor and Account managers, in order of importance from the top; reorder them with Move up and Move down.'],
            ['Business data', 'VAT group, Supplier, Qualified supplier (suppliers only), Agreement status (In negotiation, Rejected or Agreed), Size class, Employee count and Agreement notes.'],
            ['General notes', 'The yellow box, the same as in Request management (at the top of the registry data on the record view, at the top of the right-hand column when creating): free text (up to 5000 characters) with what whoever opens the registry should read first.'],
            ['Contacts', 'Email, Phone (required), PEC, Fax and Website; with Add contact you enter more and set the Primary contact.'],
            ['Addresses', 'One or more addresses, each with a Site type: Registered office, Delivery, Billing or Operational site. Country, Region, Province and City are always visible: for a foreign address pick the Country.'],
            ['Referents', "The client's contact people, full width below the other sections: each card shows the name, then its Referent type (for example Administrator, Accounting or Owner) and the primary contacts. The Main referent carries the Main badge and is picked from the **Main referent** row (only among the linked referents; if you remove the main one it moves to the first one left). The Secondary referent carries the Secondary badge and is picked from the **Secondary referent** row among the other linked referents, or None; while it is empty, adding a referent sets it to the one just added (you can change it or set it back to None before saving); if you remove it from the referents or pick it as the main one, the secondary stays empty. They are the Referent 1 and Referent 2 the work order shows in Client info."],
            ['Other fields', 'The registry custom fields, including Tag: pick one or more tags from the list managed in the Tags module. They also appear on the detail, grouped as in the form.'],
          ],
        },
        {
          type: 'warning',
          text: 'Only registries marked as Supplier appear among the suppliers selectable on the product card.',
        },
        {
          type: 'tip',
          text: "On a registry that comes from the old QNet, below the Contacts you find **Can't find a contact? Check the old QNet**: the link opens that registry's page in the old QNet, in a new tab. The old QNet may ask you to sign in.",
        },
      ],
    },
    {
      id: 'editing-a-registry',
      title: 'Editing a registry',
      blocks: [
        {
          type: 'paragraph',
          text: 'There is no separate edit page: the registry is edited **directly from its detail**, one field at a time, custom fields included.',
        },
        {
          type: 'steps',
          items: [
            'Open the registry from the list.',
            'Hover the field to change and press the **pencil** (or click the value).',
            'Change the value in the control that appears.',
            'Press **Save** (or Enter in text and number fields) to save that field only; **Cancel** (or Esc, or a click outside the open field) closes it as it was, without saving.',
          ],
        },
        {
          type: 'note',
          text: "The **Personal details** (type, name or denomination, tax code, VAT number…) are edited together: the pencil opens the whole card and Save also updates the registry's name. **Contacts** and **Addresses**, at the bottom of the record data, are added, edited and deleted right there and saved at once.",
        },
        {
          type: 'note',
          text: 'A field without a pencil is not editable by you: your role permissions make it read-only.',
        },
        {
          type: 'note',
          text: "The **General notes** are written inside their box at the top of the registry data: click the text (or the pencil), type and press **Save**. If the registry has no notes and you cannot edit them, the box does not appear.",
        },
      ],
    },
    {
      id: 'list-editing',
      title: "Quick editing from the list",
      blocks: [
        {
          type: 'paragraph',
          text: "Clicking an editable cell (Source, Supplier, Convention status, Size class, Commercial, Commercial partner, Supervisor, Reporter, Operators) edits it **directly in the list**, with the **same rules as the detail**: an invalid value or a field you cannot change is refused with a message and the cell goes back to its previous value.",
        },
        {
          type: 'note',
          text: "Unticking **Supplier** also clears Qualified supplier, as from the detail. Removing or adding people in **Operators** keeps everyone else in their position. The **Name** comes from the personal data and is changed from the detail; Primary contact and Created at stay read-only.",
        },
      ],
    },
    {
      id: 'registry-notes',
      title: 'Registry notes',
      blocks: [
        {
          type: 'paragraph',
          text: 'In the right column of the detail there is the **Notes** tab, the first one: here you discuss the client or the supplier with your colleagues, mentioning them with **@** as in Opportunities. From the table you open the same notes with the row **Notes** action, which shows how many there are. The notes written in the old QNet come with the migration.',
        },
        {
          type: 'tip',
          text: 'The Notes tab and action appear to whoever can see the registry; writing a note also needs the permission to create notes. The notes differ from the **General notes** field, which stays a text of the record.',
        },
      ],
    },
    {
      id: 'registry-documents',
      title: 'Registry documents',
      blocks: [
        {
          type: 'paragraph',
          text: 'Each registry keeps its files (company reports, framework agreements, certifications) in the Documents tab, in the right column of the record view. From the table you also open them with the Documents row action, which shows how many files there are.',
        },
        {
          type: 'steps',
          items: [
            'Open the registry record and choose the Documents tab, or press Documents on the table row.',
            'Drag one or more files into the upload area, or click it to pick them.',
            'Wait for the upload to finish: the file appears in the list, ready to download.',
          ],
        },
        {
          type: 'paragraph',
          text: 'The same files are also shown on the Opportunity, Quote and Work order records of that registry, in the Registry documents tab: there they are read-only, you upload and delete them only from the registry.',
        },
        {
          type: 'tip',
          text: 'The Documents tab and action appear only with the Registries View documents permission; uploading or deleting files also needs the Documents permissions. Deleting a registry also deletes its documents.',
        },
      ],
    },
    {
      id: 'related-records',
      title: "The client's opportunities, quotes, work orders and tasks",
      blocks: [
        {
          type: 'paragraph',
          text: "Below the registry record you find the Opportunities, Quotes, Work orders and Tasks tabs: each shows the module's own table, with only that client's records. The number next to the name appears once you have opened the tab.",
        },
        {
          type: 'list',
          items: [
            "Search, filters, columns and export work as on the module's page, but stay limited to the client.",
            'Row actions (View, Notes, Documents, Delete…) open the record in a panel above the registry, without leaving it.',
            "Quotes are those of the client's opportunities; work orders those born from its quotes; tasks those linked to the client, also through one of its work orders.",
          ],
        },
        {
          type: 'steps',
          items: [
            'Open the tab of the module you need.',
            'Press New opportunity, New quote, New work order or New task above the table.',
            "Fill in the form: the opportunity and the task already start on the registry (the opportunity also takes the client's Sales rep, Commercial partner, Reporter, Supervisor and Account managers); for the quote and the work order, the opportunity or quote picker offers only the client's ones.",
            "Save: the tab's table refreshes.",
          ],
        },
        {
          type: 'tip',
          text: 'You only see the tabs of the modules you can view, and the create button only if you can create in that module.',
        },
      ],
    },
    {
      id: 'configured-commissions',
      title: 'Configured commissions',
      blocks: [
        {
          type: 'paragraph',
          text: 'On every registry, whether marked as **Supplier** or not, next to the other tabs you find **Configured commissions**: the Commission Configurator table with only the rules that have this registry as **Recipient**. Supplier rules valid for every supplier do not appear here.',
        },
        {
          type: 'steps',
          items: [
            'Open the **Configured commissions** tab.',
            'Use **View** on the row to open the rule in a panel above the registry, or **Delete** if it is not in use.',
            'For a new rule press **New configuration**: the form starts with Recipient role **Supplier**, scope **Specific recipient** and this registry as Recipient. Type the name, complete Calculation and Validity and press **Save**.',
          ],
        },
        {
          type: 'tip',
          text: 'The tab appears only if you can view the Commission Configurator; the New configuration button only if you can create one.',
        },
      ],
    },
    {
      id: 'new-client-flow',
      title: 'Typical flow: a new client with referents and sites',
      blocks: [
        {
          type: 'steps',
          items: [
            'If the referents do not exist yet, create them from Registries › Referents with New referent.',
            'Open Registries › Registries and press New registry.',
            'Open the Personal details, choose the Type, fill them in and press Done.',
            'If Possible duplicate appears, at the top of the right-hand column, check it before continuing.',
            'In Contacts, in the right-hand column, fill in at least the Phone.',
            'Fill in the address with the right Site type; with Add address enter the further sites.',
            'Open the rows you need: in Relations, if needed, Commercial referent, Commercial partner and Reporter; in Team Supervisor and Account managers; in Referents the contact people. Confirm each row with Done.',
            'Press Save.',
          ],
        },
      ],
    },
    {
      id: 'managing-duplicates',
      title: 'Managing duplicates',
      blocks: [
        {
          type: 'paragraph',
          text: 'When you create a registry or a referent, QNet looks for similar cards. If it finds one, it shows Possible duplicate, with the card type (User, Registry or Referent) and the matching data: email, phone, tax code or VAT number. The same notice appears when you enter a new client from Request management.',
        },
        {
          type: 'paragraph',
          text: "Tax code and VAT number are compared with each other: a company's tax code is usually its VAT number, so a tax code equal to another card's VAT number is reported as a possible duplicate.",
        },
        {
          type: 'steps',
          items: [
            'Read the name shown in the panel.',
            'Search for that card in the table to verify it.',
            'If it is the same person or company, press Cancel and use the existing card. If the duplicates are already in the list, merge them (see **Merging duplicates**).',
            'If it is a different case, you can save anyway.',
          ],
        },
        {
          type: 'warning',
          text: '**Tax code and VAT number** are unique **within the same module**: two registries, two referents or two users cannot have the same code, and saving is blocked. The same VAT number can instead be on a registry, on a referent and on a user: in that case the Possible duplicate notice appears, but you can save. A **phone** already on another card, of any type, blocks saving. The rules apply wherever you enter the value: creation, editing, the contacts of the detail and Request management. The exception is a phone shared between a registry and its linked referents: the company may have the same number as its own referent (and vice versa), even when that number is already saved on other companies of the referent (for example the mobile of the owner, used for all their companies). The number of a referent not linked to the registry stays blocked, and so does a number saved on another company that the linked referent does not have. An email only raises the notice: it is up to you to decide whether the card is really a duplicate.',
        },
      ],
    },
    {
      id: 'merging-duplicates',
      title: 'Merging duplicates',
      blocks: [
        {
          type: 'paragraph',
          text: 'If the same person or company appears several times in the list, you can **merge the duplicates** into a single registry without losing anything: opportunities, quotes, work orders, tasks, invoices, purchases, commissions, notes and documents move to the registry you keep.',
        },
        {
          type: 'steps',
          items: [
            'In the table, tick **2 to 5 rows** to merge.',
            'Open the **Actions** menu and choose **Merge duplicates**: a dialog opens with a preview.',
            'At the top, pick the record to keep with **Keep this one**: QNet suggests the one with the most links, the oldest in a tie.',
            'In the **Data** section you see the fields that differ (tick **Also show identical fields** to see them all): for each one choose which record the value comes from. For long notes you can also choose **Combine texts**.',
            'In the sections below (contacts, addresses, sectors, referents, internal managers, notes, documents) untick the information of the duplicates you do not want on the kept record. Items already on the kept record are marked **Already present** and are not duplicated.',
            'Review **Links moving to the kept record**, then press **Merge** and confirm.',
          ],
        },
        {
          type: 'warning',
          text: 'After you confirm, the duplicates are **deleted** and the operation **cannot be undone**. Links with the other modules always move to the kept record; only the information you untick is discarded.',
        },
        {
          type: 'note',
          text: 'The action is available only if you can both **edit** and **delete** registries. If the resulting card is not valid (for example a company without a company name) or there are too many internal managers, the dialog shows the reason and nothing changes.',
        },
      ],
    },
    {
      id: 'protected-fields',
      title: 'Protected fields',
      blocks: [
        {
          type: 'paragraph',
          text: 'Some fields are protected: a change must be proposed and then approved by a manager. Registries have no protected fields.',
        },
        {
          type: 'note',
          text: 'The Source field is protected in Request Management and in Enrollee Management: the procedure to propose a change is described in the Request Management guide.',
        },
      ],
    },
  ],
}

export default guide
