/** English translations (namespace `aiAssistantRestrictions`, spec 0457): "AI permissions" page (super-admin). */
export const aiAssistantRestrictions = {
  loadError: 'The AI permissions could not be loaded.',
  saved: 'AI permissions saved.',
  saveError: 'The AI permissions could not be saved. Nothing was saved.',
  empty: 'No results.',
  neverChanged: 'Never changed',
  lastChange: '{{name}}, {{date}}',
  tabs: {
    roles: 'Groups',
    users: 'People',
  },
  search: {
    label: 'Search by name',
    placeholder: 'Search by name',
  },
  columns: {
    name: 'Name',
    roles: 'Roles',
    reset: 'Own settings',
    read: 'Forbid reading',
    create: 'Forbid creating',
    update: 'Forbid editing',
    delete: 'Forbid deleting',
    lastChange: 'Last change',
  },
  actions: {
    save: 'Save',
    saving: 'Saving…',
  },
  roles: {
    hint: 'With "Forbid reading" ticked the other three boxes show as ticked and locked; clear it and they return as they were.',
  },
  users: {
    hint: 'The box shows the effective state: a click creates an own setting opposite to what you see, marked by the "Set for the person" icon. "Back to group" removes the own settings of the row.',
  },
  own: {
    mark: 'Set for the person',
    backToGroup: 'Back to group',
    onlyOwn: 'Only own settings',
  },
  leaveConfirm: {
    title: 'Unsaved changes',
    description: 'You have unsaved changes in "AI permissions". If you leave you lose them.',
    confirm: 'Leave without saving',
    cancel: 'Stay here',
  },
}
