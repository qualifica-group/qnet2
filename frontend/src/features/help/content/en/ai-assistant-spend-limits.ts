import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'ai-assistant-spend-limits',
  title: 'AI spend limits',
  summary:
    'Here the super-admin decides how much the AI assistant can spend: for the whole company, for each company function and for each person. Every limit has a period (daily, weekly or monthly) and can be reset at once with «Reset now».',
  sections: [
    {
      id: 'overview',
      title: 'What it is and who sees it',
      blocks: [
        {
          type: 'paragraph',
          text: 'The page is in **Configuration › AI settings › AI spend limits** and is reserved for the **super-admin** role: other users do not see the menu item and the server refuses their requests. It has three tabs: **Company**, **Functions** and **People**. Each row shows the limit, how much has been spent in the current period, when the spend resets and a **Reset now** button.',
        },
        {
          type: 'list',
          items: [
            '**Empty** means no limit. **Zero** means the assistant is not available for that subject.',
            'Amounts are in dollars, with at most two decimals, and cannot be negative.',
            'The **super-admin** is subject to the limits too. During an impersonation, the person who owns the conversation counts.',
            'The limit stops the QNET2 assistant. The cost of ChatGPT and Claude does not go through QNET2 and is not counted here.',
          ],
        },
      ],
    },
    {
      id: 'periods',
      title: 'Periods and reset',
      blocks: [
        {
          type: 'paragraph',
          text: 'Each tab has its own **period**: **daily**, **weekly** or **monthly**. The period is the same for all rows of the tab and starts as monthly. Periods follow the calendar in **Italian time**: the day starts at midnight, the week on Monday and the month on day 1. When the clocks change, the period lasts 23 or 25 hours and the reset stays at 00:00.',
        },
        {
          type: 'list',
          items: [
            'The **spent** amount is the sum of the assistant costs since the start of the period. If you change the period, the spend already made in the new period counts at once: changing it is not a reset.',
            'Each row says when the spend **resets** next: it is the start of the next period.',
            'The spend of a request still running is added to the spent amount, so several requests at the same time do not go over the limit.',
          ],
        },
        {
          type: 'steps',
          items: [
            'Press **Reset now** on the row you want to unblock.',
            'Confirm in the window that opens: a mistaken click has no effect.',
            'The next message from the person goes through, without reloading the page.',
          ],
        },
        {
          type: 'list',
          items: [
            '**Reset now** affects only the row where you press it: it does not unblock the company, other functions or other people.',
            'It does not touch the amounts you are typing: unsaved changes stay in the fields.',
            'It does not change the history or the costs page, and it does not move the next automatic reset.',
            'The row shows **who reset it and when**.',
          ],
        },
      ],
    },
    {
      id: 'company',
      title: 'Company tab',
      blocks: [
        {
          type: 'steps',
          items: [
            'Open the **Company** tab.',
            'Choose the period and type the **Spend limit for the whole company**.',
            'Press **Save**: period and amount are saved together.',
          ],
        },
        {
          type: 'list',
          items: [
            'Next to the limit you read how much the company has spent in the current period and when it resets.',
            'When the company limit is reached, the assistant stops for everyone, whatever the limit of the functions and of the people.',
            'An invalid amount is flagged next to the field and is not saved.',
          ],
        },
      ],
    },
    {
      id: 'functions',
      title: 'Functions tab',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Functions** tab lists all active company functions, with the type next to each (**Business Unit**, service or no type), the number of active people and how much each function has spent in the period. Type a name in the search to find a function.',
        },
        {
          type: 'list',
          items: [
            'You can give each function **two amounts**, independent and optional: the **function limit**, which covers the spend of all its people together, and the **limit for each person** of the function.',
            'With an empty amount, only the general limits apply to that function.',
            'The period is the same for all functions, so you can compare them.',
            'A deactivated function no longer applies its limits.',
          ],
        },
        {
          type: 'note',
          text: 'A person with **several functions** splits their spend equally among them: the sum of the functions matches the total. As soon as **one** of their functions has used up its limit, the person is stopped.',
        },
      ],
    },
    {
      id: 'people',
      title: 'People tab',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **People** tab lists active people, without technical users, with their functions. At the top you type the **Spend limit for each person**: it applies to anyone who has nothing else. You can give a single person an **own limit**, to deal with one case without touching the others.',
        },
        {
          type: 'list',
          items: [
            'Each row shows the **limit in force** and where it comes from: **own**, from a **function** (with the function name) or **general**.',
            'If you remove the own limit, the person goes back to the function limit or the general one. The own limit stays with the person when they change function.',
            '**Search by name** finds a person and shows their functions; a filter keeps only the people with an own limit, so you find the exceptions again.',
            'A person with no functions follows the general limit and the company limit.',
          ],
        },
        {
          type: 'tip',
          text: 'To unblock one person only, use **Reset now** on their row: the others do not change.',
        },
      ],
    },
    {
      id: 'precedence',
      title: 'Which limit applies',
      blocks: [
        {
          type: 'paragraph',
          text: 'Before every message the assistant checks three things together: the limit of the person, the limit of each function of the person and the company limit. If **one** is reached, the message does not go through.',
        },
        {
          type: 'table',
          headers: ['For the person the limit is', 'When'],
          rows: [
            ['**Own limit**', 'If the person has one.'],
            ['**Amount for each person of the function**', 'If there is no own limit. With several functions the highest amount applies: a second function does not reduce the work allowed. An empty amount does not count.'],
            ['**Spend limit for each person**', 'If there is neither an own limit nor a function amount.'],
          ],
        },
        {
          type: 'note',
          text: 'This choice concerns only the limit of the person. The limit of each function and the company limit always apply on top: nobody goes over them.',
        },
      ],
    },
    {
      id: 'saving',
      title: 'Saving, leaving, using the page',
      blocks: [
        {
          type: 'list',
          items: [
            '**Save** applies to the tab you are in, only for the changed rows, all together or none.',
            'If you leave the page with unsaved changes, QNET2 asks you to confirm.',
            'Every change of amount or period and every reset goes into the activity log, with author, date and values before and after. They do not appear in the history of the person or the function.',
            'Deleting a person or a function removes its row; deactivating a person keeps the row.',
            'The page works with the keyboard and on a narrow screen.',
          ],
        },
        {
          type: 'tip',
          text: 'The **AI assistant costs** page shows the same limits and the same spent amount, in the same words.',
        },
      ],
    },
    {
      id: 'reached',
      title: 'Who reaches a limit',
      blocks: [
        {
          type: 'paragraph',
          text: 'A person who uses the assistant and reaches a limit reads which limit it is and when it resets. The message shows no amounts and gives date and time in Italian time.',
        },
        {
          type: 'table',
          headers: ['Limit reached', 'Message'],
          rows: [
            ['**Of the person**', 'You have reached your assistant spend limit. It resets on Monday 14 December at 00:00.'],
            ['**Of the function**', 'The Training function has reached the assistant spend limit. It resets on Monday 14 December at 00:00.'],
            ['**Of the company**', 'The company has reached the assistant spend limit. It resets on Monday 14 December at 00:00.'],
            ['**At zero**', 'The assistant is not available for you. Ask whoever administers QNET2.'],
          ],
        },
        {
          type: 'list',
          items: [
            'If several limits are reached together, the message names the one that resets last, because until then the person stays stopped.',
            'With a limit at zero the message has no date: a reset would change nothing.',
            'After a reset, or after the limit has been raised, the next message goes through without reloading the page.',
          ],
        },
      ],
    },
  ],
}

export default guide
