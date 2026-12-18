/**
 * Notes domain (spec 0052): agnostic collaborative-notes feature with
 * mentions, mounted by any host module via `NotesSection`. Sibling file so
 * `en.ts` stays within the engineering size limits (see
 * `.claude/rules/engineering.md` §6).
 */

export const notes = {
  scope: {
    all: 'All notes',
    general: 'General notes',
    filterLabel: 'Filter notes by quote',
    targetLabel: 'Note destination',
    generalBadge: 'General',
  },
  section: {
    title: 'Notes',
    description: 'Discuss the record with colleagues: use @ to mention them.',
    loadError: "Couldn't load the notes.",
    empty: 'No notes yet. Write the first one to start the discussion.',
  },
  subject: {
    label: 'Record you are writing on',
    types: {
      'request-management': 'Opportunity',
      'enrollee-management': 'Opportunity',
      tasks: 'Task',
      'work-orders': 'Work order',
      'proforma-requests': 'Proforma request',
      registries: 'Registry',
      referents: 'Referent',
      'purchase-requests': 'Purchase request',
    },
    fields: {
      status: 'Status',
      due_date: 'Due date',
      quote: 'Quote',
      quote_status: 'Quote status',
      opportunity: 'Opportunity',
      work_order: 'Work order',
      registry: 'Registry',
      vat_number: 'VAT number',
      phone: 'Phone',
      email: 'Email',
      referent: 'Referent',
      referent_phone: 'Referent phone',
      referent_email: 'Referent email',
      supplier: 'Supplier',
      customer: 'Customer',
      registries: 'Registries',
    },
  },
  list: {
    loadMore: 'Load more',
    replyCount_one: '{{count}} reply',
    replyCount_other: '{{count}} replies',
  },
  item: {
    edited: '(edited)',
    replyAction: 'Reply',
    editAction: 'Edit note',
    deleteAction: 'Delete note',
    deleteConfirm: 'The note will disappear from the list. Any replies stay hidden along with it.',
  },
  composer: {
    placeholder: 'Write a note, use @ to mention a colleague…',
    bodyRequired: 'Write something before sending.',
    bodyTooLong: 'The note can contain at most {{count}} characters.',
    genericError: "Couldn't send. Try again.",
    send: 'Send',
    save: 'Save',
    hint: 'Type @ to mention a colleague',
    charactersLeft_one: '{{count}} character left',
    charactersLeft_other: '{{count}} characters left',
  },
  mentionPicker: {
    label: 'Mentionable users',
    title: 'Mention a colleague',
    hint: 'Tab or Enter to insert',
    empty: 'No matching users',
  },
  mentionOutside: {
    toggle: 'Mention anyone',
    noModuleAccess: 'Will be notified but cannot open the record',
    willJoin: {
      participant: 'Will be added as Participant',
      watcher: 'Will be added as Watcher',
      account_manager: 'Will be added as Account Manager',
    },
    summary: {
      participant_one: 'Will be added as Participant',
      participant_other: 'Will be added as Participants',
      watcher_one: 'Will be added as Watcher',
      watcher_other: 'Will be added as Watchers',
      account_manager_one: 'Will be added as Account Manager',
      account_manager_other: 'Will be added as Account Managers',
    },
    enlisted: {
      participant: 'Added as Participants: {{names}}',
      watcher: 'Added as Watchers: {{names}}',
      account_manager: 'Added as Account Managers: {{names}}',
    },
    confirm: {
      title: {
        participant_one: '{{names}} cannot see this work order yet',
        participant_other: '{{names}} cannot see this work order yet',
        watcher_one: '{{names}} cannot see this task yet',
        watcher_other: '{{names}} cannot see this task yet',
        account_manager_one: '{{names}} cannot see this request yet',
        account_manager_other: '{{names}} cannot see this request yet',
      },
      intro: 'Sending the note means:',
      join: {
        participant: 'Added to the work order Participants, on the first free slot.',
        watcher: 'Added to the task Watchers.',
        account_manager:
          'Added to the Account Managers of offer {{quote}} (never as Operator) and, if missing, to those of the opportunity.',
      },
      access: {
        participant: 'Access to the work order, reading and writing its notes.',
        watcher: 'Access to the task, even if private, reading and writing its notes.',
        account_manager: 'Access to the request in Request Management, reading and writing its notes.',
      },
      notified: 'A notification of the mention, as for every mentioned colleague.',
      permanent: 'Removing the mention later does not undo it: remove them from the record by hand.',
      submit: 'Send and add',
    },
  },
}
