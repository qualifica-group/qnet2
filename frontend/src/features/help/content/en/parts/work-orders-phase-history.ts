import type { HelpSection } from '../../../types'

/** The phase history of a work order and its date columns (spec 0459). */
export const phaseHistorySections: HelpSection[] = [
  {
    id: 'phase-history',
    title: 'Status history',
    blocks: [
      {
        type: 'paragraph',
        text: "In the **Info** tab of the work order, on the left under **Work order progress**, the **Status history** section lists the changes of the work order's **Status** (To plan, In progress, Completed, Cancelled, Terminated), most recent first. Each row shows date and time, the starting and the new status, the user who made the change and, when it was not recorded by QNet at the moment it happened, the **origin**: **Recovered from the change log** (rebuilt from QNet's change log), **Previous QNet history** (taken from the old QNet's history) or **Previous QNet date** (a date from the old QNet of which only the day is known: no time). The first row of a work order, **Created**, shows only the initial status. With no changes the section reads **No status change recorded**.",
      },
      {
        type: 'note',
        text: "From now on QNet records every status change: the birth of the work order, the first Supervisor added, forced closure and reopening, cancellation, termination and reactivation of the contract. The dates of changes that happened before this feature come from the recovery from the change log and from the old QNet: a work order with no date source stays without a row.",
      },
      {
        type: 'paragraph',
        text: "The **Work orders** list has three date columns, hidden by default (turn them on from the column picker), that can be sorted and filtered: **Planning date** (the last time the work order went In progress, empty if it is still To plan), **Closing date** (the last closing or cancellation, only if the work order is now Completed or Cancelled) and **Termination date** (the last termination, only if the work order is now Terminated).",
      },
      {
        type: 'note',
        text: "The history of all work orders can also be read in bulk from the API, with the `work-order-phase-changes` list (one row per change: work order, starting and new status, date, user, origin), limited to the work orders you can see and filterable by status, date and origin. It has no page in the menu.",
      },
    ],
  },
]
