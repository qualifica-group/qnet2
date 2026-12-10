import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'ai-assistant-restrictions',
  title: 'AI permissions',
  summary:
    'Here the super-admin takes away from the AI assistant, for a group (role) or for one person, reading, creating, editing or deleting data. QNET2 permissions do not change.',
  sections: [
    {
      id: 'overview',
      title: 'What it is and who sees it',
      blocks: [
        {
          type: 'paragraph',
          text: 'The page is in **Configuration › AI settings › AI permissions** and is reserved to the **super-admin** role: other users do not see the menu entry and the server rejects their requests. A **restriction** takes one of the four actions away from the AI: from the QNET2 assistant and from connected clients (ChatGPT, Claude). People with the restricted role keep doing everything from the QNET2 pages, with the permissions they have.',
        },
        {
          type: 'note',
          text: 'Lifting a restriction **grants nothing**: if the person has no QNET2 permission for that action, the action is still refused.',
        },
      ],
    },
    {
      id: 'groups',
      title: 'Groups tab',
      blocks: [
        {
          type: 'steps',
          items: [
            'Open the **Groups** tab: there is one row for each role, except **super-admin**. Type in the search box to find a role by name.',
            'Tick the actions to forbid: **Forbid reading**, **Forbid creating**, **Forbid editing**, **Forbid deleting**.',
            'Press **Save**: saving covers all the changed rows together, or none.',
          ],
        },
        {
          type: 'list',
          items: [
            'If a person has several roles, **one** role forbidding an action is enough for it to be forbidden.',
            'With **Forbid reading** ticked, the other three boxes show as ticked and **locked**: without reading the AI cannot do anything else. If you clear reading, the others return as they were.',
            'Each row shows the **author and date of the last change**.',
            'People who join a restricted role inherit the restrictions at once; a new role starts without restrictions.',
          ],
        },
        {
          type: 'tip',
          text: 'If you leave the page with unsaved changes, QNET2 asks you to confirm. The state of a box is read from its tick, not from its colour.',
        },
      ],
    },
    {
      id: 'people',
      title: 'People tab',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **People** tab lists the active people, without **super-admins** and technical users, with their roles. Each box shows the **effective state**: forbidden if a role of the person or an own setting forbids it.',
        },
        {
          type: 'list',
          items: [
            'A click on a box creates an **own setting** for the person, **opposite to what you saw**: if the group forbade it, the person becomes free; if it was free, the person becomes forbidden. The box gets the mark **Set for the person**.',
            'The own setting **applies in place of** the setting of the roles, both ways, and stays if the role\'s restriction is lifted and set again or if the person changes role. Nobody is freed automatically.',
            '**Back to group** clears the four own settings of the row: the person follows the roles again.',
            'If reading arrives forbidden by the role and you reopen it for the person, the other three actions return to their own state: forbidden only if a role or the person forbids them.',
            '**Search by name** and **Only own settings** narrow the list. Each row shows the author and date of the last change.',
            '**Save** applies to the tab you are in, only for the changed rows, all together or none. Whoever becomes **super-admin** is free even with own settings; deleting a person deletes theirs; deactivating does not.',
          ],
        },
        {
          type: 'note',
          text: 'The two tabs are not added together: there is one rule. For each action the person\'s own setting counts first, if there is one; otherwise the action is forbidden if at least one role forbids it; otherwise it is free.',
        },
      ],
    },
  ],
}

export default guide
