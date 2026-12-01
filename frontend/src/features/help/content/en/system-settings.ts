import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'system-settings',
  title: 'System settings',
  summary: 'Settings that apply to everyone: for now, which parent categories show as entries in the Work orders, Opportunities and Quotes menus, and in which order.',
  sections: [
    {
      id: 'overview',
      title: 'What it is and who sees it',
      blocks: [
        {
          type: 'paragraph',
          text: 'The page is under **Develop › System settings** and is for the **super-admin** role only: other users do not see the menu entry. The choices apply to every user.',
        },
      ],
    },
    {
      id: 'parent-category-menus',
      title: 'Parent category menu entries',
      blocks: [
        {
          type: 'paragraph',
          text: 'There is one tab for each menu with parent category entries: **Work orders**, **Opportunities** and **Quotes**. Each tab lists the active parent categories of that menu, [OLD] ones included; deactivated ones are not listed. Drag a row by its handle to move it and use the switch to show or hide it in the menu; **Show all** and **Hide all** act on every row. Press **Save**: the menu updates at once.',
        },
        {
          type: 'paragraph',
          text: 'At first the list follows the old QNet menu: first, in its order and shown, the categories the old menu had (for example ISO, SOA, Safety, GDPR); then the other current categories, shown, and the [OLD] ones, hidden, each in alphabetical order. A parent category created later shows up last (shown if current, hidden if [OLD]) until you move it. **All** always stays the first entry of the menu, and each user still sees only the categories they are enabled for.',
        },
      ],
    },
  ],
}

export default guide
