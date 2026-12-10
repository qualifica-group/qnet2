/** English texts of the "People" tab. */
export const usersSection = {
  users: {
    defaultAmount: 'Spend limit for each person',
    defaultHint: 'What each person may spend in the period when they have no limit of their own and none of their functions gives one. Leave empty for no limit; 0 makes the assistant unavailable.',
    hint: 'An own limit prevails over the general one and over those of the functions; remove it to go back to them. The limit in force and its origin follow what you type.',
    search: { label: 'Search by name', placeholder: 'Search by name' },
    onlyOwn: 'Only own limits',
    empty: 'No person to show.',
    ownFor: 'Own limit of {{name}}',
    noFunctions: 'No function',
    noLimit: 'No limit',
    lastReset: { by: '{{name}}, {{date}}', dateOnly: '{{date}}', never: 'Never' },
    origin: {
      own: 'Own limit',
      function: 'Limit of {{name}}',
      default: 'General limit',
      none: 'No limit',
    },
    columns: {
      name: 'Person',
      functions: 'Functions',
      own: 'Own limit',
      effective: 'Limit in force',
      origin: 'Origin',
      spent: 'Spent',
      nextReset: 'Next reset',
      lastReset: 'Last reset',
      reset: 'Reset',
    },
  },
}
