import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'time-entries',
  title: 'Time tracking',
  summary: 'Time tracking logs the time spent on work. Time is entered by hand: there is no stopwatch.',
  sections: [
    {
      id: 'overview',
      title: 'What time tracking is',
      blocks: [
        {
          type: 'paragraph',
          text: 'It lives under the **Time tracking** menu entry.',
        },
      ],
    },
    {
      id: 'recording-time',
      title: 'Log time',
      blocks: [
        {
          type: 'steps',
          items: [
            'Press **New time entry**: the record opens with its rows closed.',
            'On each row press the pencil (or the value), fill it in and press **Done**; **Revert** puts it back as it was.',
            'Press **Add**: it checks every row and creates the time entry.',
          ],
        },
        {
          type: 'table',
          headers: ['Field', 'Notes'],
          rows: [
            ['Title, Date, Type', 'Required (type: for example meeting or call).'],
            ['Schedule: From / To', 'Optional, but if you set one you need both.'],
            ['Schedule: Time', 'Minutes, from 1 to 1440; calculated from the times, editable by hand.'],
            ['Category', 'Optional: one of the task categories.'],
            ['Notes', 'Required when you log from the timesheet: describe what you did in at least 10 characters (leading and trailing spaces do not count). They become the description of the task created with the entry.'],
            ['Links: Customer, Opportunity, Work order', 'Optional, all on a single row.'],
            ['Phase', 'Shown only with a Work order: one of the work order\'s open phases, or none.'],
          ],
        },
        {
          type: 'note',
          text: "Every new time entry is also a **task**: when you press **Add**, a task is created already completed with the same title, type, category, customer, opportunity, work order and phase, with the entry's date and times, its time as the estimated time you (or the person you log for) as assignee, you as requester, the default priority and importance and the entry's note as its description. No notification is sent. The task opens from the entry's **Activity** row. If you edit the entry the task changes too; if you delete the entry, the task is deleted as well (it stays only if more time has been logged on it in the meantime). If you reopen the task and change its title or type, the entry takes them; the task's customer, opportunity, work order, category and phase pass to the entry as for any task. In the reports the entry counts as linked only when it has a work order.",
        },
        {
          type: 'warning',
          text: "Entries logged before this change stay as they were and still have the **Activity** field. If one of them is linked to a task, title, category, customer, opportunity, work order and phase are taken from the task. If you later change the task's category, customer, opportunity or work order, its entries already logged are updated too (the title stays as it was).",
        },
        {
          type: 'note',
          text: 'The phase follows the task: an entry linked to a task sits in that task\'s phase (for a sub-task, the main task\'s phase). If the task later moves to another phase, or is moved under a different task, all of its entries — including the sub-tasks\' — move to the new phase too. Entries with no task keep the phase chosen by hand. Entries logged before this change stay as they are until their task changes phase for the first time: from that point on they line up too. In the work order\'s Tasks tab, next to each phase, you find the **Logged minutes** from time entries, plus the **No phase** total for entries without one.',
        },
      ],
    },
    {
      id: 'from-a-task',
      title: 'Log time from a task',
      blocks: [
        {
          type: 'tip',
          text: "You can also log time from the task's detail: the **Time tracking** tab, fill in **New interval** and press **Add time entry**.",
        },
        {
          type: 'note',
          text: "Here, and when you log time while completing a task (several tasks at once too), the **note** is optional: the task already says what you did. The entry's category is the task's own, carried over automatically.",
        },
      ],
    },
    {
      id: 'reviewing-and-editing',
      title: 'Review and edit',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Period** card offers the **Daily**, **Weekly**, **Monthly**, **Yearly** or **Custom range** views. Below you find:',
        },
        {
          type: 'list',
          items: [
            '**Overview**: period target, tracked time (with a slim bar showing how much of the target is already tracked), average focus and anomalies.',
            '**Operational pulse**: coverage (with the same slim bar) and the most frequent activity type; the **Other clusters** button opens the other types.',
            'A single table with all the time entries of the period, grouped by day; each day is On target, Under target, Over target or No target.',
          ],
        },
        {
          type: 'paragraph',
          text: "The column headers sit once at the top of the table. Every day opens with a header row, with a coloured left edge matching its status. The first line holds the date (press it to hide or show the day's entries; all days start open), the Today, Holiday or Non-working day labels, the status, the absences, the workload bar (hover a colour to read the activity type and hours, the vertical line for the target), the tracked hours over the target with the percentage and how much is left (or how far over you are), the cost and the number of entries (hover them to read what they are), the day note button and the **+** for a new time entry on that day. The note button has a dashed border while the note is empty (its tooltip says \"Add a note for this day\") and turns yellow, with a written-page icon, once there is a note: hover it to read the note, press it to write or edit it (it is saved when you close it). The day's entries follow. **Collapse all**, next to **Sorting**, hides the entries of every day and leaves only the headers; **Expand all** opens them again. An entry with a note shows, right after the title, a yellow chip with the start of the note: press it to read the whole note (labelled Note) right under the row, press it again to close it, without opening the record. The **Category** column shows the entry's category. When the entry has a schedule, hover the **Duration** (dotted underline) to read it. On every entry use **Open** (or click the title, which opens the entry even when you can only view it), **Delete** or Change type; if a timesheet entry has no note of at least 10 characters yet, Change type first asks you to complete it by opening the entry (not needed for entries logged from a task). Hover the title to read it in full; drag the edge of a column header to widen or narrow the column, or drag the header to move the column (Actions always stays first): the change applies to every day. Filters and Sorting narrow and sort the days; Export downloads the filtered report, a user's monthly report or the filtered report of all users (see below). The filtered report and the monthly report also show how many entries are linked to a task or a work order and their percentage; in the monthly report every row shows the entry's work order.",
        },
        {
          type: 'paragraph',
          text: 'An entry has no edit form: each row edits in place. Press the pencil (or the value), change the field and press **Save**; **Cancel** or Esc leave the row as it was. Schedule (From, To, Time) and Links (Customer, Opportunity, Work order, Phase) each edit on a single row. Entries logged before every time entry became a task also have **Activity**: with an Activity linked the Title cannot be edited, the task sets it. **Delete**, at the bottom of the record, removes the entry after a confirmation. Without the edit permission the rows show no pencil.',
        },
      ],
    },
    {
      id: 'team-view',
      title: 'Team view and daily target',
      blocks: [
        {
          type: 'tip',
          text: 'Managers can switch from **Personal view** to **My team** and view their collaborators\' data read-only. A collaborator who reports to several managers appears under each of them. **My team** and **Full structure** are a table like the personal view: each collaborator sits on a row under their manager, with the arrow left of the name to open or close the branch and **Collapse all** / **Expand all** above the table. The columns show business function (crown for the manager), **Job roles** (separated by commas when there are several), operating site and coverage; they can be widened and moved. Click the row, or the arrow at its end, to open that person\'s timesheet.',
        },
        {
          type: 'paragraph',
          text: 'In **My team** and in the **Full structure**, the last columns show how each person filled in the timesheet over the period, counting every day (non-working ones too): **Hours** tracked, **Days** with entries, **Entries**, **Work order** (how many have a work order and their percentage) and **Notes** to complete (timesheet entries with no note or fewer than 10 characters, highlighted when there are any; entries logged from a task do not count). Hover a header to read its full meaning.',
        },
        {
          type: 'note',
          text: 'When you look at someone else\'s time tracking (opened from the team table or chosen with the **User** filter), a card with their name, job role, business function and site appears above the entries: "You are viewing the time tracking of…". Entries, totals and new time entries created from there belong to that person. If you opened them from the table, **Back to my team** (or **Back to the full structure**) returns to the table; **Back to my time tracking** returns to your personal view and clears the User filter.',
        },
        {
          type: 'note',
          text: 'With the **View all** permission you can open anyone\'s timesheet read-only, even if they do not report to you. To change it you still need to be that person or hold the full management permission.',
        },
        {
          type: 'note',
          text: 'A working day\'s target is the standard daily duration minus the daily break duration, set on the user profile; on non-working days the target is zero. If the user profile does not set them, a default target applies.',
        },
      ],
    },
    {
      id: 'costs',
      title: 'Cost of the activities',
      blocks: [
        {
          type: 'paragraph',
          text: "With the **See the cost of the activities** permission (Time tracking) you get the **Cost** column in each day's entries, the day's cost in the day header and the **Period cost** tile in the Overview. You see the costs of the people whose timesheet you can already see.",
        },
        {
          type: 'list',
          items: [
            "An entry's cost is its time multiplied by the person's hourly cost, taken from the contract condition in force on the entry date (costs section of the user profile).",
            'In the months with imported **Personnel costs**, the real cost of the month applies instead, spread over all the hours the person logged that month: the same calculation as management control.',
            'When there is no hourly cost for that person and date, the entry shows a dash and the totals say how many hours are **without hourly cost**.',
          ],
        },
      ],
    },
    {
      id: 'absences-and-target',
      title: 'Absences and target',
      blocks: [
        {
          type: 'paragraph',
          text: 'Approved absences (see the **Absences** guide) change the day\'s target: with a full-day absence the target is zero; with a half day or an absence by hours the target is reduced by those hours. The day header shows the absence type and hours.',
        },
        {
          type: 'paragraph',
          text: 'A **company closure** day of your site (for example the patron saint, see the **Company closures** guide) counts as a holiday: the target is zero and the day header shows "Company closure" with its name. Collective leave instead is an approved absence and works as above.',
        },
        {
          type: 'note',
          text: 'Requests still waiting for approval do not count: the target changes only once the request is approved.',
        },
      ],
    },
    {
      id: 'active-users-check',
      title: 'Filtered report of all users',
      blocks: [
        {
          type: 'paragraph',
          text: 'With the **Export filtered report of all users** permission, the **Export** menu of the Period card offers **Export filtered report of all users**: like the filtered report it uses the period and the filters you set (task types, customers, opportunities, work orders, tasks, day status, days with or without entries), but for every active QNet user, including those who logged nothing. The User filter does not apply.',
        },
        {
          type: 'list',
          items: [
            '**Riepilogo** (summary): one row per user with email, operational site, business functions, job roles, managers, hire date, daily hours from the profile, working days, days with entries, days without entries, days under target, absence hours, expected hours, logged hours (and how many on non-working days), difference, coverage, number of entries, how many are linked to a task or a work order and their percentage, date of the last entry and outcome (**OK** or **Da verificare**, to check).',
            '**Giorni da verificare** (days to check): one working day per row where the logged hours are fewer than expected, with missing hours, the absences of the day and the day note.',
          ],
        },
        {
          type: 'note',
          text: 'Only days up to today are checked: future days have no expected hours. With entry filters (for example a work order) the logged hours are only those of the filtered entries. Expected hours follow the same rules as the target (approved absences, holidays and company closures). Difference and coverage count only the hours of working days. Hours are decimals (7.50 = 7 hours 30 minutes).',
        },
      ],
    },
  ],
}

export default guide
