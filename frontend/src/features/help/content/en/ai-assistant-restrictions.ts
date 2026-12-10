import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'ai-assistant-restrictions',
  title: 'AI permissions',
  summary:
    'Here the super-admin takes away from the AI assistant, for a group (role), reading, creating, editing or deleting data. QNET2 permissions do not change.',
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
  ],
}

export default guide
