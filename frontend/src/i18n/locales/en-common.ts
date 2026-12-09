/** Cross-module UI strings (`common.*`): split out of `en.ts` for the engineering size limit. */
export const common = {
  loading: 'Loading…',
  retry: 'Retry',
  search: 'Search',
  notFound: 'Page not found',
  backToDashboard: 'Back to dashboard',
  comingSoon: 'This section is not available yet.',
  clear: 'Clear',
  confirm: 'Confirm',
  cancel: 'Cancel',
  confirmTitle: 'Are you sure?',
  /** Spec 0404 E: offer under contract, confirmation popup (409) and on-screen notice. */
  contractedQuote: {
    confirmTitle: 'Offer under contract',
    confirmDescription:
      'The offer is under contract: this change alters an already accepted document. Do you want to proceed?',
    confirmAction: 'Proceed',
    frozenNotice: 'Offer under contract: it can only be edited by those who have the permission.',
    confirmNotice: 'Offer under contract: you will be asked to confirm before a change is saved.',
    /** Spec 0442 D-4. */
    awaitsProductNotice: 'Won offer without products: the contract will be generated when you add at least one product.',
  },
  yes: 'Yes',
  no: 'No',
  back: 'Back',
  edit: 'Edit',
  new: 'New',
  viewProfile: "View {{name}}'s profile",
  /** Label of the select a tab strip collapses into when the tabs no longer fit. */
  tabsSelectLabel: 'Section',
  /** Appended to the name when duplicating a record (row action "duplicate"); leading space by design. */
  /** Accessible name of the button that removes one chip from a multi-select. */
  remove: 'Remove',
  close: 'Close',
  /** Sheet toolbar action that leaves the modal for the record's dedicated detail page. */
  openDetailPage: 'Open detail page',
  copySuffix: ' (copy)',
  /** Last-resort 403 sentence (`lib/forbidden-message.ts`) when the server sent no reason. */
  forbidden: 'You do not have permission for this operation.',
  /** 403 with a missing permission: ability and module are the permission's localized labels. */
  missingPermission: 'You do not have the «{{ability}}» permission on the «{{module}}» module.',
  /** Title of the toast `notifyFormErrors` raises for a refused save (every form): the reasons follow it. */
  formErrors: {
    title: 'Unable to save',
    more_one: '…and one more error',
    more_other: '…and {{count}} more errors',
  },
  /** Final state of a record fetch answered 404/403 (`DetailError`, `RecordUnavailable`): no retry. */
  recordUnavailable: {
    notFound: {
      title: 'Record not found',
      description: 'The record you are looking for does not exist or has been deleted.',
    },
    forbidden: {
      title: 'Access denied',
      description: 'You do not have the necessary permissions to view this record.',
    },
  },
  /** Record detail side column (collaboration): the record's own tab when narrow, collapse/expand when wide. */
  recordSide: {
    details: 'Details',
    collapse: 'Collapse side panel',
    expand: 'Expand side panel',
  },
  /** Record detail "Buoni" section when nothing is assigned (spec 0331 D-4). */
  noRewards: 'No rewards',
  /** Badge next to a record title: its legacy id, shown only to who may see it (`legacy-ids.view`). */
  legacyIdBadge: 'OLD ID #{{id}}',
  /** The link of a migrated record to its legacy page (specs 0343, 0378), after a question such as "Can't find a document?". */
  legacyRecordLink: 'Check the old QNet',
  legacyRecordLinkNewTab: '(opens in a new tab)',
  /** In-place editing of a record's rows (spec 0195): the pencil, and the open row's confirm/cancel. */
  inlineEdit: {
    edit: 'Edit {{field}}',
    save: 'Save',
    apply: 'Done',
    revert: 'Revert',
    cancel: 'Cancel',
    lines: {
      add: 'Add line',
      edit: 'Edit line {{n}}',
      remove: 'Delete line {{n}}',
      removeConfirm: {
        title: 'Delete the line?',
        description: 'Line {{n}} is deleted right away.',
        confirm: 'Delete',
      },
    },
  },
}
