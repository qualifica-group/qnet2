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
          text: 'The page is in **Configuration › AI settings › AI spend limits** and is reserved for the **super-admin** role: other users do not see the menu item and the server refuses their requests. It has three tabs: **Company**, **Functions** and **People**. Each row shows the limit, how much has been spent in the current period, the **Next reset**, the **Last reset** and a **Reset now** button.',
        },
        {
          type: 'list',
          items: [
            '**Empty** (the field says **No limit**) means no limit. **Zero** means the assistant is not available for that subject.',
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
          text: 'Each tab has its own **Period** field: **Daily**, **Weekly** or **Monthly**. The period is the same for all rows of the tab and starts as monthly. Periods follow the calendar in **Italian time**: the day starts at midnight, the week on Monday and the month on day 1. When the clocks change, the period lasts 23 or 25 hours and the reset stays at 00:00.',
        },
        {
          type: 'list',
          items: [
            'The **Spent** column is the sum of the assistant costs since the start of the period. If you change the period, the spend already made in the new period counts at once: changing it is not a reset.',
            '**Next reset** says when the spend restarts from zero: it is the start of the next period, in Italian time.',
            'The spend of a request still running is added to the spent amount, so several requests at the same time do not go over the limit.',
          ],
        },
        {
          type: 'steps',
          items: [
            'Press **Reset now** on the row you want to unblock.',
            'In the **Reset the spending of …?** window press **Reset now** to confirm, or **Cancel**: a mistaken click has no effect.',
            'The next message from the person goes through, without reloading the page.',
          ],
        },
        {
          type: 'list',
          items: [
            '**Reset now** affects only the row where you press it: it does not unblock the company, other functions or other people.',
            'It does not touch the amounts you are typing: unsaved changes stay in the fields.',
            'It does not change the history or the costs page, and it does not move the next automatic reset.',
            '**Last reset** shows who reset it and when; if nobody ever did it by hand, it says **Never reset by hand**.',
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
            'Choose the **Period** and type the **Company-wide spend limit**. Leave it empty for no limit; with 0 the assistant is unavailable to everyone.',
            'Press **Save**: period and amount are saved together.',
          ],
        },
        {
          type: 'list',
          items: [
            'Under the limit you read **Spent in the current period** and the **Next reset**.',
            'When the company limit is reached, the assistant stops for everyone, whatever the limit of the functions and of the people.',
            'An invalid amount is flagged under the field («Enter an amount in dollars, for example 25 or 25,50.») and is not saved.',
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
          text: 'The **Functions** tab lists all active company functions, with the columns **Function**, **Type** (**Business Unit**, **Service** or **No type**), **People** (the number of active people), **Whole function**, **Each of its people**, **Spent**, **Next reset**, **Last reset** and **Reset**. Use **Search functions** to find a function by name.',
        },
        {
          type: 'list',
          items: [
            'You can give each function **two amounts**, independent and optional: **Whole function**, which covers the spend of all its people together, and **Each of its people**, the personal limit the people of the function get.',
            'With an empty amount, only the general limits apply to that function. If a person is in several functions, the highest **Each of its people** amount applies; if one of their functions has used up its limit, the assistant stops for that person.',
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
          text: 'The **People** tab lists active people, without technical users, with their functions. At the top you choose the **Period** and type the **Spend limit for each person**: it applies to anyone with no own limit whose functions give none either. You can give a single person an **Own limit**, to deal with one case without touching the others.',
        },
        {
          type: 'list',
          items: [
            'The columns are **Person**, **Functions**, **Own limit**, **Limit in force**, **Origin**, **Spent**, **Next reset**, **Last reset** and **Reset**. **Origin** says where the limit in force comes from: **Own limit**, **Limit of** followed by the function name, **General limit** or **No limit**. While you type, the limit in force and the origin update.',
            'If you remove the own limit, the person goes back to the function limit or the general one. The own limit stays with the person when they change function.',
            '**Search by name** finds a person; **Only own limits** keeps only the people with an own limit, so you find the exceptions again. A person with no functions shows **No function**.',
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
            ['**Each of its people** (amount of the function)', 'If there is no own limit. With several functions the highest amount applies: a second function does not reduce the work allowed. An empty amount does not count.'],
            ['**Spend limit for each person**', 'If there is neither an own limit nor a function amount. It is the **General limit**.'],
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
            'After saving, **Spend limits saved.** appears. If you leave the page with unsaved changes, **Unsaved changes** appears: choose **Leave without saving** or **Stay here**.',
            'Every change of amount or period and every reset goes into the activity log, with author, date and values before and after. They do not appear in the history of the person or the function.',
            'Deleting a person or a function removes its row; deactivating a person keeps the row.',
            'The page works with the keyboard and on a narrow screen. **Reset now** does not touch the amounts you are typing.',
          ],
        },
        {
          type: 'tip',
          text: 'The **AI assistant costs** page shows the same limits and the same spent amount, in the **Current period and limits** box, in the same words.',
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
            ['**Of the person**', 'You have reached your assistant spending limit. It resets on Monday 14 December at 00:00.'],
            ['**Of the function**', 'The Training function has reached the assistant spending limit. It resets on Monday 14 December at 00:00. If the name is not known: «One of your functions has reached the assistant spending limit.»'],
            ['**Of the company**', 'The company has reached the assistant spending limit. It resets on Monday 14 December at 00:00.'],
            ['**At zero**', 'The assistant is not available to you. Ask whoever administers QNET2.'],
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
