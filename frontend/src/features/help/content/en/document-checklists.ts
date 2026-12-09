import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'document-checklists',
  title: 'Document checklists',
  summary: 'Lists of documents to collect, synced with DocumentiOk.',
  sections: [
    {
      id: 'overview',
      title: 'Overview',
      blocks: [
        {
          type: 'paragraph',
          text: 'The module is found in **Configuration › Documents › Document checklists**. A checklist defines the documents to collect. Every save is sent automatically to **DocumentiOk**, which handles collecting and AI-validating the documents. The checklist **code** will be used to create document requests.',
        },
      ],
    },
    {
      id: 'checklist-fields',
      title: 'Checklist fields',
      blocks: [
        {
          type: 'list',
          items: [
            '**Name**: the name shown in lists.',
            '**Code**: letters, digits, _ and - only; saved in uppercase and unique. It can no longer be changed after the first successful sync.',
            '**Category**: optional, only one per checklist; pick it from the categories created in **Configuration › Documents › Checklist categories**, and you can clear it. It is used to filter checklists and requests in DocumentiOk.',
            '**Description**: free note.',
            '**Active**: to stop using a checklist, deactivating it is better than deleting it.',
          ],
        },
      ],
    },
    {
      id: 'groups',
      title: 'Document groups',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Document groups** card groups the items: in the customer portal each first-level group becomes a tab, subgroups are expandable sections inside the tab, and items without a group go under "Other documents". You can create up to **50 groups**, subgroups included, on at most **4 levels** (for example Income › 2024 › Payslips). **New group** adds a first-level group, **Add subgroup** on a row creates one inside that group; the **Parent group** of each group can be changed at any time to move it, with all its subgroups, elsewhere in the tree. Each group has a name, unique among the groups with the same parent, and a description, and shows how many items it holds. **Move up** / **Move down** swap it with the neighbouring group on the same level. Deleting a group also deletes its subgroups; the items are not deleted: they move to "No group".',
        },
        {
          type: 'paragraph',
          text: 'What to keep in mind about DocumentiOk: renaming a group creates a new group in DocumentiOk, and the one with the old name stays empty in the DocumentiOk back office until someone deletes it; in the portal the group order follows the item order (the group of the first item comes first); document requests already created do not change, the new groups apply to the ones created afterwards.',
        },
      ],
    },
    {
      id: 'items',
      title: 'Items',
      blocks: [
        {
          type: 'paragraph',
          text: 'A checklist can have up to **200 items**, one per requested document. Reorder them by dragging or with **Move up** / **Move down**.',
        },
        {
          type: 'table',
          headers: ['Field', 'Meaning'],
          rows: [
            ['Name, Description', 'What the document is called and what it must contain.'],
            ['Required', 'The document is indispensable.'],
            ['Group', 'Chosen among the checklist groups, at any level, shown with their path (for example Income › 2024); "No group" puts the item under "Other documents".'],
            ['Allowed file types', 'pdf, jpg, jpeg, png, webp, heic, docx, odt, txt; at least one is needed.'],
            ['Maximum size', 'Up to 20480 KB (default 10240).'],
            ['More documents', 'When on, the customer can upload up to 10 files for the item; each file is checked on its own with the same prompt and rules. When off, a single file.'],
            ['Validation prompt', 'Instruction in Italian for the AI, for example "Check that it is a company registry extract and that it shows the company name".'],
            ['Maximum document age', 'Optional, in days (1-3650).'],
            ['Extracted date field', 'Name of the date field the AI extracts from the document (for example issue_date), in lowercase letters, digits and _. Only with a maximum age; when empty it is issue_date.'],
          ],
        },
        {
          type: 'paragraph',
          text: 'When you correct a checklist that has open document requests (draft, sent or in progress), after saving QNet asks whether to **Refresh rules of open requests** or keep the change **Only for new requests**. Requests already sent keep their initial rules until you choose to refresh them; the refresh starts once the checklist has been sent to DocumentiOk. Correct the existing item instead of deleting it and creating a new one: a new item does not reach the open requests. The question is shown only to users who can edit document requests.',
        },
      ],
    },
    {
      id: 'list',
      title: 'The list',
      blocks: [
        {
          type: 'paragraph',
          text: 'Columns: name, code, category, active, items, sync, last sync, created on. The sync status can be:',
        },
        {
          type: 'list',
          items: [
            '**Synced**: DocumentiOk is up to date.',
            '**Error**: hover or focus the badge to read the error.',
            '**Pending**: sending in progress; the status updates when you reload the page.',
          ],
        },
      ],
    },
    {
      id: 'actions',
      title: 'Actions',
      blocks: [
        {
          type: 'list',
          items: [
            '**New checklist**: creates a checklist.',
            '**Sync again** (row): resends the checklist to DocumentiOk.',
            '**Activate** / **Deactivate** (row).',
            '**Delete** (row): the checklist is also removed from DocumentiOk.',
            '**Sync all**: initial alignment; it sends all the categories first and then all the checklists, and a message tells how many were queued.',
          ],
        },
      ],
    },
    {
      id: 'sync-log',
      title: 'Sync details',
      blocks: [
        {
          type: 'paragraph',
          text: "In a checklist's detail, the **Syncs** section shows the last 20 calls to DocumentiOk with date, operation, outcome, HTTP code and message.",
        },
      ],
    },
    {
      id: 'connection',
      title: 'DocumentiOk connection',
      blocks: [
        {
          type: 'paragraph',
          text: "Visible only to users with the dedicated permission. You set the API **base address** and the **token**. The token is never shown: leave the field empty to keep it unchanged. The **webhook secret** (starting with whsec_) is never shown either: it verifies the updates DocumentiOk sends to QNet. Copy the **webhook URL** with **Copy** and paste it in DocumentiOk; without a secret the updates are not accepted. **Test connection** checks that the details are correct.",
        },
      ],
    },
    {
      id: 'errors',
      title: 'Common errors',
      blocks: [
        {
          type: 'list',
          items: [
            '**Invalid token**: update the token in the connection.',
            '**Code already used in DocumentiOk**: choose another code.',
            '**Connection not configured**: set the address and token.',
            '**Too many requests**: the system retries by itself; just wait.',
          ],
        },
      ],
    },
    {
      id: 'permissions',
      title: 'Permissions',
      blocks: [
        {
          type: 'paragraph',
          text: 'There are permissions to **view**, **create**, **edit** and **delete** checklists; managing the connection has a separate permission.',
        },
      ],
    },
  ],
}

export default guide
