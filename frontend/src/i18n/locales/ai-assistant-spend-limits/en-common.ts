/** English texts shared by the three tabs of "AI spend limits" (namespace `aiAssistantSpendLimits`). */
export const commonSection = {
  loadError: 'The spend limits could not be loaded.',
  saved: 'Spend limits saved.',
  saveError: 'The spend limits could not be saved. Nothing was saved.',
  tabs: {
    company: 'Company',
    functions: 'Functions',
    users: 'People',
  },
  periodField: {
    label: 'Period',
    daily: 'Daily',
    weekly: 'Weekly',
    monthly: 'Monthly',
  },
  amountField: {
    invalidFor: 'Invalid amount: {{name}}.',
    placeholder: 'No limit',
    invalid: 'Enter an amount in dollars, for example 25 or 25,50.',
  },
  nextReset: 'Next reset: {{date}} (Italian time)',
  lastReset: {
    by: 'Last reset: {{name}}, {{date}} (Italian time)',
    dateOnly: 'Last reset: {{date}} (Italian time)',
    never: 'Never reset by hand',
  },
  reset: {
    button: 'Reset now',
    buttonFor: 'Reset now: {{name}}',
    title: 'Reset the spending of {{name}}?',
    description:
      'The spending of {{name}} restarts from zero and the assistant works again from the next message. The limit, the cost history and the automatic reset do not change.',
    confirm: 'Reset now',
    cancel: 'Cancel',
    done: 'Spending reset.',
    error: 'The spending could not be reset.',
  },
  actions: {
    save: 'Save',
    saving: 'Saving…',
  },
  leaveConfirm: {
    title: 'Unsaved changes',
    description: 'You have unsaved changes in "AI spend limits". If you leave you lose them.',
    confirm: 'Leave without saving',
    cancel: 'Stay here',
  },
}
