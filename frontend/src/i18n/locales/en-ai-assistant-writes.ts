/** English translations (namespace `aiAssistantWrites`, spec 0456, ADR 0030): writes of the assistant. */
export const aiAssistantWrites = {
  group: {
    label: 'Actions of the group',
    state: {
      sent: 'Sent',
      not_sent: 'Not sent',
      uncertain: 'Outcome unknown',
    },
    summary: '{{sent}} of {{total}} sent.',
    uncertainHint: 'Check the actions with an unknown outcome before you try again.',
    action: 'Action {{number}}',
  },
  reasons: {
    limite_orario: 'Hourly write limit reached: try again later.',
    limite_giornaliero: 'Daily write limit reached: try again tomorrow.',
    record_cambiato: 'The record changed after the preview.',
    anteprima_scaduta: 'The preview expired.',
    anteprima_sostituita: 'The preview was replaced by another one.',
    gruppo_interrotto: 'An earlier action of the group stopped with a failure.',
    other: 'Nothing was written: QNET2 refused the action.',
  },
  section: {
    title: 'Writes',
    description: 'How many actions the assistant can run without asking for confirmation, and how many in an hour or a day. The connector states the maximums: you can lower a value, not raise it.',
    threshold: 'Without confirmation, per kind, in the window',
    window: 'Window (minutes)',
    maxGroup: 'Most actions in one group',
    hourLimit: 'Hourly limit, per kind',
    dayLimit: 'Daily limit, per kind',
    classes: { creazione: 'Creations', modifica: 'Changes', eliminazione: 'Deletions' },
    ceiling: 'maximum {{max}}',
    ceilingUnknown: {
      not_configured: 'Connector not configured: the maximums are unknown.',
      insecure: 'The connection to the connector is not secure: the maximums are unknown.',
      rejected: 'The connector refused the request: the maximums are unknown.',
      unreachable: 'The connector does not answer: the maximums are unknown.',
      malformed: 'The connector answer is not valid: the maximums are unknown.',
    },
    ceilingUnknownHint: 'You can still save the values: the connector applies its own maximums anyway.',
    save: 'Save',
    saved: 'Saved.',
    errors: {
      invalid: 'Invalid values: check the intervals shown.',
      above_ceiling: 'A value is above the maximum of the connector: lower it.',
      generic: 'It could not be saved. Try again.',
    },
  },
}
