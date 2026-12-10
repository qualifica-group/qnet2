import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'quote-workflows',
  title: 'Offer status configurator',
  summary:
    'The workflow configurator defines the processing statuses of quotes, with criteria that decide which quotes each workflow applies to.',
  sections: [
    {
      id: 'overview',
      title: 'What a workflow is',
      blocks: [
        {
          type: 'paragraph',
          text: 'It lives in the **Configuration › Sales** menu (page **Offer status configurator**) and defines the processing statuses of quotes. Every workflow has a name, criteria that decide which quotes it applies to, and its own list of statuses.',
        },
      ],
    },
    {
      id: 'edit-in-place',
      title: 'Editing a workflow',
      blocks: [
        {
          type: 'paragraph',
          text: 'There is no edit page: open the workflow from the list and edit it right in the detail. Hover **Name**, **Active**, **Criteria** or **Statuses** (on touch the pencil is always visible) and click the pencil: that row\'s editor appears, which you confirm with **Save** or dismiss with **Cancel**. One row is edited at a time and saving only affects that row. Pencils only show if you have edit permission.',
        },
        {
          type: 'paragraph',
          text: '**New workflow** opens the same detail in creation: **Name** and **Active** are rows you confirm with **Done** (or **Revert**), while the **Criteria** and **Statuses** editors are already open. The workflow is only created with **Save**; if you leave first, QNet asks for confirmation.',
        },
        {
          type: 'paragraph',
          text: "**Duplicate**, in the actions menu of a row in the list, opens the creation already filled in from the chosen workflow: name **Copy of** followed by the original name, active, with the same statuses (the fixed ones too, with their names). The criteria are empty: pick the ones of the new workflow, because two workflows cannot have the same ones. The original workflow does not change. At installation every main category without a workflow of its own, Formazione aside, gets a copy of the **Consulenza** workflow named after the category, valid for its whole branch.",
        },
      ],
    },
    {
      id: 'criteria',
      title: 'Criteria',
      blocks: [
        {
          type: 'paragraph',
          text: 'A workflow applies to quotes matching all of its criteria (at least one): **Source**, **Business function**, **Product category**, **Product category (branch)** (includes subcategories) and the Opportunity\'s Relationship-type custom fields. Source is a field of the quote; custom fields come from the opportunity ("Inherited from the opportunity").',
        },
        {
          type: 'paragraph',
          text: 'If a quote matches more than one workflow, the one with the most criteria wins; ties go to the one with the closest category. Two workflows cannot share the same criteria.',
        },
      ],
    },
    {
      id: 'processing-statuses',
      title: 'Processing statuses',
      blocks: [
        {
          type: 'paragraph',
          text: 'Every workflow starts with three fixed statuses: **Open** at the top, **Closed (won)** and **Closed (lost)** at the bottom. In between, add statuses with **Add status** and reorder them by dragging. For each you set **Status name**, **System status** (one of **Quote system statuses**: Open, Pending, Provisionally won, Won, Lost and the ones you add), **Status description** and **Requires an explanatory note**. The system status is required and links the working status to what Quotes show: changing one changes the other. On the fixed statuses the link cannot be changed. **Provisionally won** replaces the former **Validated**.',
        },
        {
          type: 'paragraph',
          text: 'The statuses linked to a won system status, **Closed (won)** included, also have **Creates the contract**, on by default. Turn it off on a won status where the work goes on (for example **To convoke**): the quote stays won, but no contract is created and the quote stays editable by the people working it. The contract is created when the quote reaches a won status with the switch on.',
        },
        {
          type: 'paragraph',
          text: 'Quotes with no active workflow use the **Global default statuses**, editable with **Default statuses**.',
        },
      ],
    },
    {
      id: 'status-email',
      title: 'Automatic email on a status',
      blocks: [
        {
          type: 'paragraph',
          text: 'Below **Requires an explanatory note** every status has **Send an email notification**. Turning it on opens **Status email notification**: write the **Subject** and the **Message** and choose the **Recipients**. When a user moves a quote to that status, QNet sends the email. **Edit** reopens the configuration; turning the switch off removes the notification. It also applies to the **Default statuses** and to the statuses chosen from Quotes through the system status.',
        },
        {
          type: 'list',
          items: [
            "**People on the offer**: the quote's Supervisor, Operator and Account Managers;",
            '**Users** and **Roles**: the chosen people and whoever holds the chosen roles (active users only);',
            '**Other email addresses**: external ones too; they receive the email only, without the quote card.',
          ],
        },
        {
          type: 'paragraph',
          text: 'At least one recipient is required. Users get the notification in the bell and the email, if enabled in their profile. Whoever changes the status does not receive it. Below the message the email shows who changed the status, the quote card and the button to open it. It is not sent when the quote is already in that status, when the status changes by itself because the workflow is recalculated, or during imports and migrations.',
        },
      ],
    },
    {
      id: 'typical-path',
      title: 'Typical path',
      blocks: [
        {
          type: 'list',
          items: [
            'Open is the starting status of every quote.',
            'From Open you move to Pending statuses, or directly to a status linked to Provisionally won.',
            'From Pending or Provisionally won statuses you reach Closed (won) or Closed (lost).',
            'Won statuses with **Creates the contract** on, such as Closed (won), generate the contract; if the quote leaves them, the contract is removed or suspended.',
          ],
        },
        {
          type: 'paragraph',
          text: 'QNet does not enforce a fixed order, but applies these rules:',
        },
        {
          type: 'list',
          items: [
            'a quote can only move to the statuses of the workflow that currently matches it;',
            'the statuses linked to Provisionally won require at least one product row ("You cannot move the quote to this status without at least one product row."); Closed (won) and Closed (lost) do not;',
            'if the status requires a note, it must be written; it is saved among the notes of the opportunity;',
            'if the status has **Send an email notification**, the configured email is sent when the quote enters it;',
            'entering a won status with **Creates the contract** on generates the contract, unless the category has **Generates a contract** turned off;',
            'if the quote leaves these statuses, even towards a won status with **Creates the contract** off, a contract nobody has worked on is deleted, one already worked on moves to **Suspended**;',
            "if the quote's data changes, QNet recalculates the workflow: the status stays if it also exists in the new one, otherwise it becomes the equivalent fixed status or **Open**;",
            'a status used by at least one quote cannot be deleted, nor can the workflow that holds it: move the quotes to another status first. The error message lists the quote codes (up to 10 per status, then how many more).',
          ],
        },
        {
          type: 'tip',
          text: 'To suspend a workflow, turn off **Active** instead of deleting it.',
        },
      ],
    },
  ],
}

export default guide
