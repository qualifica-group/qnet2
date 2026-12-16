import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'attributes',
  title: 'Attributes',
  summary: 'Attributes are reusable extra fields you assign to product categories.',
  sections: [
    {
      id: 'overview',
      title: 'What attributes are',
      blocks: [
        {
          type: 'paragraph',
          text: 'Attributes are reusable extra fields (colour, power, duration) assigned to product categories. Once created, the same attribute can be used by several categories.',
        },
      ],
    },
    {
      id: 'field-types',
      title: 'Field types',
      blocks: [
        {
          type: 'paragraph',
          text: 'For each attribute you enter a Code, a Name and the field type:',
        },
        {
          type: 'list',
          items: [
            'Text',
            'Long text',
            'Integer number',
            'Decimal number',
            'Yes/No',
            'Option list',
            'Relation',
            'Date',
            'Date and time',
            'Time',
            'Email',
            'URL',
            'Colour',
            'Table',
          ],
        },
        {
          type: 'note',
          text: 'An Option list requires at least one option, with all values different; a Relation requires the linked module. An Option list displayed as a Checkbox list (multiple choice) shows one box per option and you tick as many as needed.',
        },
      ],
    },
    {
      id: 'table-field',
      title: 'Table attribute',
      blocks: [
        { type: 'paragraph', text: 'The Table type collects several rows sharing the same columns, for example the inspection audits of a work order (audit date, inspector, On/Off Site support, Stage 1/Stage 2 phase). The attribute page shows the Columns editor.' },
        {
          type: 'list',
          items: [
            'Add columns (up to 20), move them up and down or remove them. For each one enter Label, Key (suggested from the label: lowercase letters, numbers and underscores; id is reserved), Type and whether it is Required.',
            'Column types: Text, Long text, Integer, Decimal, Yes/No, Choice (with Value and Label options), Date, Date and time, Time, Email, URL, Colour.',
            'Row selection: adds a selection column; in each record at most one row can be selected.',
            'Grid summary: the column to show in lists and the strategy (Selected row, Maximum, Minimum), or no summary. Selected row requires row selection.',
            'Grid date column: shown when the summary column is a date. When filled in (for example "Data verifica ispettiva"), in lists the column takes this name and shows only the summary date, blank when there is none (with Selected row: no active row). It is filtered and sorted as a date.',
            'Minimum and maximum rows (up to 200).',
          ],
        },
        { type: 'paragraph', text: 'In the record form (for example the work order) the table is filled in with Add row; on smartphones each row is a card. If the attribute is required at least one row is needed; errors appear on the single cell. In lists, if row selection is on and a row is selected, the cell shows the values of that row inline (dates in the local format, choices with their label, Yes/No with the column name); otherwise it shows the summary and the number of rows (for example "12/10/2026 · 3"). With no rows the cell is empty. With the **Grid date column** filled in the cell shows only the summary date instead, with no count and no panel. Hovering the cell or moving keyboard focus onto it opens a panel with the full table, with the selected row highlighted. The column cannot be edited in the grid. In the detail view the table is read-only, with the selected row highlighted.' },
        { type: 'note', text: 'Columns can be changed even when data already exists: a removed column is no longer shown, while changing a column type does not convert the values already saved.' },
      ],
    },
    {
      id: 'table-notification',
      title: 'Table notification',
      blocks: [
        { type: 'paragraph', text: 'A Table field can alert someone when a row is added or when a Yes/No column is switched on in a row (for example the Alert column of the inspection audits). In the Columns editor turn on **Send a notification when a row is added or switched on**.' },
        {
          type: 'list',
          items: [
            '**When:** **A row is added**, or **"…" is switched on in a row** for a Yes/No column or for the row selection. The notification goes out when the row is saved switched on and was not before (a new row or a box just ticked); saving again without changes, or unticking, sends nothing.',
            '**Email to send:** pick an **Email template** (the work order placeholders, such as the code or the client, are filled in with the record data) or leave it empty for the standard email. Either way the email shows the row values and the button that opens the record.',
            '**Recipients:** **People assigned to the record** (work order: Supervisors and Participants; quote: Supervisor, Account Managers and Operator; opportunity and registry: Supervisor and Account Managers), **Site responsibles** (the chosen responsibles of the site of the quote or work order), **Users**, **Roles** (every active user of the role) and **Other email addresses**, external ones included. At least one recipient is needed.',
          ],
        },
        { type: 'paragraph', text: 'Users get the notification in the bell and, unless they turned off notification emails, the email too. Free addresses get the email only, with the row values but without the internal record card. Whoever saves the row does not get their own notification; deactivated users are left out.' },
        { type: 'note', text: 'Imports and the migration from the previous QNet send no notifications.' },
      ],
    },
    {
      id: 'creating-an-attribute',
      title: 'Creating an attribute',
      blocks: [
        {
          type: 'steps',
          items: [
            'Open Configuration › Products › Attributes and press New attribute.',
            'The create form has the same shape as the attribute page: the rows (Code, Name, Type, Presentation and the custom fields) are closed. Press the pencil (or the value) to open one and enter the Code, Name and field Type; Done confirms the row without saving anything, Revert puts it back as it was.',
            'The editors that depend on the Type (Field settings, Options, Relation, Columns) are already open: for an Option list add at least one option, with a Value and a Label.',
            'For a Relation choose the linked module: besides the modules you can choose Provinces, to link a province.',
            'At the top you see the field preview, which follows your choices.',
            'Press Save (at the top or at the bottom): the new attribute is created with all the data and its page opens.',
          ],
        },
        {
          type: 'note',
          text: 'If you leave the form (Cancel, closing the panel, changing page) before saving, you are asked to confirm: what you entered would be lost.',
        },
      ],
    },
    {
      id: 'editing-an-attribute',
      title: 'Editing an attribute',
      blocks: [
        {
          type: 'paragraph',
          text: 'An attribute page has no edit form: each row is edited in place, one at a time. Press the pencil (or the value) on Name, Presentation (description, help text, placeholder, icon), Field settings, Options, Relation, Columns or a custom field, change the value and press Save; Cancel or Esc leave the row as it was. Each Save sends only what you changed in that row.',
        },
        {
          type: 'list',
          items: [
            'Code and Type are chosen at creation and have no pencil.',
            'The rows shown depend on the Type: Options for an Option list, Relation for a Relation, Columns for a Table.',
            'Without the edit permission the rows show no pencil.',
          ],
        },
      ],
    },
    {
      id: 'current-attribute',
      title: 'Current field',
      blocks: [
        {
          type: 'paragraph',
          text: 'An old field (for example those of the [OLD] ISO categories) can point to the **Current field** that continues it. In the Offers, Work orders and Contracts grids, when both are in the same list, the two fields share one column, the current field\'s: on new records it shows the new field\'s value, on old records the old field\'s. Filter, sort, value list and export work on both; editing the cell writes the field that record has.',
        },
        {
          type: 'list',
          items: [
            'The Current field is chosen, changed or removed from its row on the field page; the search finds by name or by code.',
            'Only fields of the same kind can be linked: dates with dates, date-times with date-times, texts with texts, numbers with numbers, yes/no with yes/no. Option lists and tables cannot be linked and keep separate columns.',
            'A field cannot be linked to itself, and links do not chain: the current field cannot have a current field of its own.',
            'The link does not move or copy values: removing it splits the two columns again.',
          ],
        },
      ],
    },
    {
      id: 'duplicate-attribute',
      title: 'Duplicating an attribute',
      blocks: [
        {
          type: 'steps',
          items: [
            'On the row of the attribute to copy choose Duplicate (you need the permission to create attributes).',
            'The create form opens pre-filled with the attribute\'s data: the Code gets the "_copy" suffix, the Name the " (copy)" suffix; type, options, configuration and other fields are the same.',
            'Change what you need (the Code must stay unique) and press Save.',
          ],
        },
        {
          type: 'list',
          items: [
            'The copy is a new attribute: it is not assigned to any category and has no values on products.',
            'The original attribute does not change.',
          ],
        },
      ],
    },
    {
      id: 'constraints',
      title: 'Constraints',
      blocks: [
        {
          type: 'warning',
          text: 'The code and the field type cannot be changed after creation. An attribute assigned to a category or with a value on a product, an offer or a work order cannot be deleted: the message says what uses it.',
        },
        {
          type: 'note',
          text: 'To decide where an attribute appears (Product, Offer or Work Order) go to the product category: see the Product Categories guide.',
        },
      ],
    },
  ],
}

export default guide
