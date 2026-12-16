import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'custom-fields',
  title: 'Custom Fields',
  summary: "Custom fields add information the modules don't already have, such as a license plate or an expiry date.",
  sections: [
    {
      id: 'overview',
      title: 'Overview',
      blocks: [
        { type: 'paragraph', text: 'The module is found in **Configuration › System › Custom Fields**. The field appears in the record and the list of the chosen module.' },
      ],
    },
    {
      id: 'create-custom-field',
      title: 'Creating a custom field',
      blocks: [
        { type: 'steps', items: ['Open **Configuration › System › Custom Fields**.', 'Click **New custom field**.', 'The **Preview** box shows in real time how the field will look. The rows start closed: press the pencil (or click the value) of **Module**, **Type**, **Key** and **Label**, fill it in and confirm with **Done**; **Revert** puts the row back as it was.', 'The editors that depend on the type (settings, options, relation, table columns, validation) appear already open below the rows.', 'Click **Save**, at the top or at the bottom of the page. **Cancel** asks for confirmation before discarding what you entered.'] },
        {
          type: 'table',
          headers: ['Field', 'What to enter'],
          rows: [
            ['**Module**', 'Where the field will appear, for example Users, Products, Companies or Referents.'],
            ['**Type**', 'The data type (see the Field types section).'],
            ['**Key**', 'Unique internal name, lowercase with underscores, for example contract_expiry.'],
            ['**Label**', 'The name shown on the record and as the column title.'],
            ['**Description**', 'Note shown above the field. Optional.'],
            ['**Help text**', 'Short hint below the field. Optional.'],
            ['**Placeholder**', 'Example text in the empty field, for example DD/MM/YYYY. Optional.'],
            ['**Icon**', 'Icon next to the label. Optional.'],
            ['**Group**', 'Groups several fields under a common title.'],
            ['**Tab**', 'The module tab where the field is shown, if the module uses tabs.'],
            ['**Order**', 'Position among the custom fields: lower numbers come first.'],
            ['**Active**', 'If turned off, the field disappears from records and lists.'],
            ['**Indexed**', 'Makes filters and sorting on this field faster.'],
          ],
        },
      ],
    },
    {
      id: 'field-types',
      title: 'Field types and settings',
      blocks: [
        {
          type: 'table',
          headers: ['Type', 'Typical use'],
          rows: [
            ['**Text**', 'Short line: customer code, license plate, serial number.'],
            ['**Long text**', 'Notes or multi-line descriptions.'],
            ['**Integer**', 'Quantity, number of seats.'],
            ['**Decimal**', 'Price, weight, percentage.'],
            ['**Yes/No**', 'Privacy consent, active yes or no.'],
            ['**Option list**', 'Choice among fixed values, for example low, medium or high.'],
            ['**Relation**', 'Link to records of another module.'],
            ['**Date**, **Date and time**, **Time**', 'Deadlines, appointments, schedules.'],
            ['**Email**, **URL**', 'Email address or website.'],
            ['**Color**', 'A selectable color.'],
            ['**Table**', 'Several rows with their own columns, for example the inspection audits of a work order.'],
          ],
        },
        { type: 'list', items: ['**Option list:** add values with **Add option**. Each option has **Value**, **Label** and, if you want, a color and icon. At least one option is required. **Display as** sets the control: **Select**, **Multi-select**, **Checkbox list (multiple choice)** (one box per option, laid out in columns, tick as many as needed), **Radio buttons** or **Badge**.', '**Relation:** choose the **Target module** and the **Cardinality**: **Single** links one record, **Multiple** links several. You can also choose **Provinces** as the target module: the field then picks among the provinces.', '**Text** and numbers: you can set lengths, minimum, maximum and decimal digits.'] },
        { type: 'paragraph', text: 'In the **Validation** section, **Required** prevents saving with the field empty. **Unique** prevents two records of the same module from sharing the same value.' },
      ],
    },
    {
      id: 'table-field',
      title: 'Table field type',
      blocks: [
        { type: 'paragraph', text: 'The **Table** type collects several rows of data sharing the same columns, for example audit date, inspector, On/Off Site support and Stage 1/Stage 2 phase. The field form shows the **Columns** editor.' },
        { type: 'steps', items: ['Choose the **Table** type.', 'Use **Add column** to insert columns (up to 20); use the arrows to move them up and down and the bin to remove them.', 'For each column enter **Label**, **Key** (suggested automatically from the label: lowercase letters, numbers and underscores; **id** is reserved), **Type** and whether it is **Required**.', 'Optional: set **Minimum rows** and **Maximum rows** (up to 200).', 'Click **Save**.'] },
        { type: 'list', items: ['**Column types:** Text, Long text, Integer, Decimal, Yes/No, Choice (with Value and Label options), Date, Date and time, Time, Email, URL, Color.', '**Row selection:** turn on the option and enter a label and key: each row gets a selection button and in each record you can select at most one row.', '**Grid summary:** choose the column to show in lists (date, date and time, time, integer, decimal, text or choice) and the strategy: **Selected row** (requires row selection), **Maximum** or **Minimum**. Or no summary.'] },
        { type: 'paragraph', text: 'In lists, if the field has row selection and a row is selected, the cell shows the values of that row inline (dates in the local format, choices with their label, Yes/No with the column name); otherwise it shows the summary followed by the number of rows, for example “12/10/2026 · 3”. With no summary (for example no selected row) a badge shows the number of rows, such as “2 rows”, with an **i** icon: hover the badge to see the rows. With no rows the cell is empty. Hovering the cell with the mouse or moving keyboard focus onto it opens a panel with the full table, with the selected row highlighted. Sorting and text filtering work on the summary. In the Additional information columns (for example Inspections in Work orders), when the record has no summary the filter searches the summary column of all its rows, and the filter value list shows those dates in the local format. The column cannot be edited in the list: edit it from the record. In document templates the field variable shows the summary.' },
        { type: 'note', text: 'The **Indexed** option is not available for a Table field. If the field is **Required**, at least one row is needed.' },
        { type: 'warning', text: 'You can change the columns even when data already exists: a removed column is no longer shown, while changing a column type does not convert the values already saved.' },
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
      id: 'table-field-fill',
      title: 'Filling in a table in a record',
      blocks: [
        { type: 'list', items: ['Click **Add row** and fill in the cells; the remove button deletes the row.', 'If the field has row selection, use the selection button to mark the selected row.', 'Errors appear on the single cell. On smartphones each row is a card.', 'In the detail view the table is read-only and the selected row is highlighted.'] },
      ],
    },
    {
      id: 'display-in-records',
      title: 'How they appear in records',
      blocks: [
        { type: 'paragraph', text: 'Fields with a **Group** appear under the group title; the others under **Other fields**. The order follows the **Order** value.' },
      ],
    },
    {
      id: 'edit-in-place',
      title: 'Editing a field in place',
      blocks: [
        { type: 'paragraph', text: "A field's record has no edit form: every row is edited in place. Press the pencil on a row (for example **Label**, **Group**, **Sort order**, **Active** or **Indexed**), change the value and press **Save**; **Cancel** or Esc leave the row as it was. Each row saves only its own data." },
        { type: 'paragraph', text: '**Presentation** is a single row grouping description, help text, placeholder and icon. The settings that depend on the type are full-width rows with their own pencil: **Field settings**, **Options** (list), **Relation**, **Columns** (table) and **Validation**; the pencil opens the same editor as creation and **Save** sends only that part.' },
        { type: 'note', text: '**Module**, **Type** and **Key** are chosen at creation and cannot be changed afterwards: they have no pencil. Without the edit permission no row has a pencil.' },
      ],
    },
    {
      id: 'edit-deactivate-delete',
      title: 'Editing, deactivating and deleting',
      blocks: [
        { type: 'list', items: ['**Edit:** open the record with **View** and edit the rows in place (see the previous section).', '**Deactivate:** turn off **Active**. The field disappears everywhere, but the values already entered remain.', '**Delete:** choose **Delete** and confirm. Only a field with no recorded values can be deleted.'] },
        { type: 'warning', text: "Once a field already holds values, you can no longer change its **Module**, **Type** and **Key**, nor delete it: the message says how many records have a value. If you no longer need it, deactivate it: the values remain." },
      ],
    },
  ],
}

export default guide
