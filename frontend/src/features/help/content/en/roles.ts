import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'roles',
  title: 'Roles',
  summary: 'A role is a set of permissions: you assign roles to users and each user receives the permissions of all their roles.',
  sections: [
    {
      id: 'overview',
      title: 'Overview',
      blocks: [
        { type: 'paragraph', text: 'The module is found in **Configuration › System › Roles**. The roles list shows the number of **Permissions** and **Users** for each one.' },
      ],
    },
    {
      id: 'create-role',
      title: 'Creating a role',
      blocks: [
        { type: 'steps', items: ['Open **Configuration › System › Roles**.', 'Click **New role**: the new role\'s record opens, with the same sections as a saved role.', 'In **Role details** the **Name** and **Members** rows are closed: press the pencil (or the value), fill it in and press **Done**; **Revert** puts the row back as it was.', 'The **Permissions** section is already open and the **AI assistant** is already selected (every role has it; clear it to exclude it): choose what the role can do. If the module has custom fields, they appear in a separate section (**Other fields**).', 'Click **Save**. If you leave before, QNet asks you to confirm: the role has not been created yet.'] },
        {
          type: 'table',
          headers: ['Field', 'What to enter'],
          rows: [
            ['**Name**', 'Name of the role, for example the department or job. Required.'],
            ['**Members**', "The users with this role. You can also manage them from each user's record."],
            ['**Permissions**', 'The allowed actions, module by module.'],
          ],
        },
      ],
    },
    {
      id: 'editing-a-role',
      title: 'Editing a role',
      blocks: [
        { type: 'paragraph', text: 'A role\'s record has no edit form: every row is edited in place. Press the pencil on **Name** or **Members**, change the value and press **Save**; **Cancel** or Esc leave the row as it was. Each save sends only the row you changed.' },
        { type: 'paragraph', text: '**Permissions** is a single full-width row: the pencil opens the same explorer used when creating (actions and field permissions). Press **Save** to save the permissions, **Cancel** to discard the changes.' },
        { type: 'note', text: 'If the role cannot be edited (like **super-admin**) or you lack the edit permission, the rows have no pencil and stay read-only.' },
      ],
    },
    {
      id: 'duplicate-role',
      title: 'Duplicating a role',
      blocks: [
        { type: 'paragraph', text: 'To create a role similar to an existing one, choose **Duplicate** on the row of the role to copy (you need the permission to create roles). A new role record opens already filled in: the **Name** is the original one followed by "(copy)", and the **Permissions**, field permissions and other fields are the same.' },
        { type: 'paragraph', text: 'Change the name and whatever else you need, then press **Save**: QNet creates a new role, and the original stays as it was.' },
        { type: 'note', text: '**Members** are not copied: the new role starts with no users, add them yourself. The **super-admin** role cannot be duplicated.' },
      ],
    },
    {
      id: 'permission-catalog',
      title: 'How the permission catalog is organized',
      blocks: [
        { type: 'paragraph', text: "The **Permissions** section has two panels: on the left a tree that follows the qnet menu, with a **Cross-cutting** area at the bottom for functions present everywhere such as **Notes** and **Attachments**; on the right, the detail of the selected module, with **Actions** and **Fields**." },
        {
          type: 'table',
          headers: ['Action', 'What it allows'],
          rows: [
            ['**View list**', 'Opening the module and seeing its list.'],
            ['**View**', 'Opening a single record.'],
            ['**Create**', 'Adding new records.'],
            ['**Edit**', 'Changing existing records.'],
            ['**Delete**', 'Deleting records.'],
          ],
        },
        { type: 'paragraph', text: 'The other actions sit under **Advanced configuration**, in the **Additional actions** box: for example **Export**, **Import**, **View activity** and **Impersonate**. Some modules have their own actions, such as **Validate**, **Change status** or **View all**.' },
        { type: 'paragraph', text: 'The **Cross-cutting** area also holds **Saved filters**, with the **Publish shared filters** permission: without it, a user can only save private views and custom filters, never shared with colleagues (neither with everyone nor with chosen people), on any module with a list and in the statistics.' },
        { type: 'paragraph', text: 'The **Cross-cutting** area also holds **Legacy IDs**, with the **View** permission: it shows the old system\'s id, as the **Legacy ID** column in lists and as the **OLD ID #123** badge next to record titles. Without it the id appears nowhere; the super-admin always sees it.' },
        { type: 'paragraph', text: '**Time tracking** has an area of its own. Besides the basic actions it offers **Export monthly report**, **Export filtered report of all users**, **View all** (see anyone\'s timesheet read-only) and **Manage all** (log and edit entries for any person). Without the last two, everyone sees and manages only their own timesheet, and managers see their collaborators\' read-only.' },
        { type: 'list', items: ['**Search modules or permissions…** filters the tree.', '**Select area** turns on every permission of an area.', '**Select all** turns on every permission of a module.', '**Select all permissions** turns on the whole catalog.', 'Next to each area and module, a counter shows the permissions chosen out of the total.'] },
        { type: 'paragraph', text: 'The **AI assistant** permission is given to every role, new ones included. Clearing it from a role removes the assistant for all its members: the conversation in the Chat bar and the page no longer appear for them.' },
      ],
    },
    {
      id: 'field-permissions',
      title: 'Field-level permissions',
      blocks: [
        { type: 'paragraph', text: "In the module detail, the **Fields** part controls every field of the record, split into **Native** and **Custom**." },
        {
          type: 'table',
          headers: ['Checkbox', 'Meaning'],
          rows: [
            ['**Visible**', 'The field appears on the record and in the list.'],
            ['**Editable**', 'The field can be changed. If turned off, it stays read-only.'],
            ['**Required**', 'The field must be filled in to save.'],
          ],
        },
        { type: 'note', text: "If you don't touch anything, a field stays visible, editable and not required. Some fields are essential and cannot be restricted. With multiple roles, the widest permission wins: one role that makes the field visible is enough." },
        { type: 'note', text: '**Contacts** and **Addresses** of Users, Registries, Referents and Company Sites have no permissions of their own: they follow the record. Whoever can see the record sees them, whoever can edit it adds, edits and deletes them. To restrict them use the **Contacts** and **Addresses** rows among the module **Fields**: turn off **Visible** to hide them or **Editable** to make them read-only.' },
      ],
    },
    {
      id: 'delete-role',
      title: 'Deleting a role',
      blocks: [
        { type: 'paragraph', text: 'Choose **Delete** on the role row and confirm. A role assigned to at least one user cannot be deleted: the message says how many users have it. Remove it from those users first.' },
      ],
    },
    {
      id: 'super-admin-role',
      title: 'The super-admin role',
      blocks: [
        { type: 'paragraph', text: 'The **super-admin** role is a system role with access to everything. It cannot be edited or deleted.' },
        { type: 'list', items: ['Only a super-admin sees the super-admin role and can assign it.', 'The role cannot be taken away from the last remaining super-admin, nor can it be deleted.', 'Only a super-admin accesses the **Migrations** module, while it is switched on.'] },
      ],
    },
    {
      id: 'best-practices',
      title: 'Best practices',
      blocks: [
        { type: 'list', items: [
          '**Grant only the permissions needed.** Everyone should be able to do their job, nothing more.',
          '**Create roles by job**, not by person: "Sales" or "Back office", not "John Smith".',
          '**Use super-admin sparingly.** Reserve it for one or two trusted people.',
          '**Verify with impersonation.** After creating a role, impersonate a user who has it and check what they see.',
          '**Restrict sensitive fields.** Turn off **Visible** for roles that must not see confidential data.',
        ] },
      ],
    },
    {
      id: 'visibility',
      title: "Record visibility levels",
      blocks: [
        { type: 'paragraph', text: "For **Opportunities**, **Quotes**, **Work orders** and **Contracts**, visibility is set with three permissions, one set per module, which are cumulative:" },
        { type: 'list', items: ["**View**: only the records where the person is part of the team (for example Supervisor or Account manager).", "**View by site**: plus the records of their own operating site (not available for Opportunities, which do not have this level yet).", "**View by competence**: plus the records within your assignment scope (business function and category), in any site. With **Scope on all categories** you see every record of the module. Available on Opportunities, Quotes, Contracts, Work orders, Request Management and Enrollee Management.", "**View team**: plus the records whose team includes one of the person's reports in the org chart, direct or indirect, deactivated too. Available on Opportunities, Quotes, Work orders, Request Management and Enrollee Management.", "**View all**: every record."] },
        { type: 'note', text: "Levels are per module: granting **View all** on Quotes does not grant it on Contracts. **View** is always required too. QNet's predefined roles that have **View all** on Opportunities, Quotes, Contracts or Work orders also have **View by competence** on the same module; on other roles it is assigned by hand. Seeing a record does not give the right to edit or delete it." },
      ],
    },
  ],
}

export default guide
