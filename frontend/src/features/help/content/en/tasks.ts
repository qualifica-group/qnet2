import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'tasks',
  title: 'Tasks',
  summary: 'Tasks are the activities to carry out, with who asks for them, who does them and a due date.',
  sections: [
    {
      id: 'overview',
      title: 'Who sees a task',
      blocks: [
        {
          type: 'paragraph',
          text: 'They live under the **Tasks** menu entry. Which tasks you see depends on your role permissions:',
        },
        {
          type: 'table',
          headers: ['Permission', 'What you see'],
          rows: [
            ['None (default)', 'Only your own tasks: the ones you created or requested, or where you are an assignee or a watcher.'],
            ['**View by site**', 'Your tasks plus those where at least one assignee works at one of your sites (physical or remote).'],
            ['**View all**', 'Every task.'],
          ],
        },
        {
          type: 'note',
          text: 'If you have subordinates you automatically also see the tasks where at least one assignee is your subordinate, even indirectly (all the way down the chain of managers), deactivated colleagues included: no dedicated permission is needed, you only need to be able to view tasks. If you can view both Tasks and Work orders, you also see the tasks of the work orders you see (those where you are a Supervisor or a Participant, or that you see by site, by competence or with View all), even with no role on the task: this is the case of the tasks that came from the old system, which usually have no assignee. Seeing a task of your site or your team does not let you edit it: for that you need a role on it (creator, requester, assignee) or the **Manage all** permission. The tasks of a work order where you are a **Supervisor** or **Participant**, instead, you manage like their creator (as an assignee, if they are assigned to you).',
        },
        {
          type: 'tip',
          text: 'The **Completion** percentage is never entered by hand: it depends on the status chosen, or, when the task has sub-tasks, on the (rounded) average of their own percentages — capped at 99% while the task stays open, so only a truly completed task reaches 100%. The bar and the figure are coloured as in the work order: red up to 33%, amber up to 66%, blue above, green at 100%.',
        },
        {
          type: 'note',
          text: 'Opening a task you have no access to shows an "Access denied" message with the contacts (requester and creator) you can write to: the page has no Retry button, since this is not a temporary error.',
        },
      ],
    },
    {
      id: 'filters-and-statistics',
      title: 'Filters and statistics',
      blocks: [
        {
          type: 'paragraph',
          text: 'The table\'s **advanced filters** narrow the list with the same criteria as the work order\'s Task tab: Status, Due, Assignment, Task status, Type, Priority, Importance, Requester, Assignees and Watchers.',
        },
        {
          type: 'table',
          headers: ['Filter', 'What it shows'],
          rows: [
            ['Status', 'Open (preset), Completed, Blocked, In validation or All.'],
            ['Due', 'Today, Overdue, This week or This month, on the end date (or the start date when missing).'],
            [
              'Assignment',
              'Pick **one or more** values together (preset: Assigned to me): assigned to you, requested by you, assigned by you (you are the requester but not an assignee), created by you (you created it but are neither the requester, nor an assignee, nor a watcher) or observed by you. **All** shows every task where you have any role at all (requester, assignee, watcher or creator), even if you hold the View all permission. If you hold View all, View by site or View team you also get **All visible**, which shows every task you may see, including your colleagues\u2019.',
            ],
            ['Account', 'One or more Account records the task is linked to.'],
            ['Work order', 'One or more work orders the task is linked to.'],
          ],
        },
        {
          type: 'tip',
          text: 'The table opens on the tasks **assigned to you and open** only, sorted by the most recently updated first. Pick other values in the Assignment and Status filters to widen the view. When you arrive from a **Dashboard** tile, the table opens already filtered for that visit only, without changing your saved filters.',
        },
        {
          type: 'note',
          text: 'Quick search also matches an exact ID: typing digits only also finds the task with that identifier, on top of the title match.',
        },
        {
          type: 'paragraph',
          text: 'The **Statistics** button opens the Overdue, Due today, Estimated and Actual tiles, with charts by status, by priority and of new tasks per month. Only main tasks (not sub-tasks) you can see are counted, regardless of the table filters.',
        },
      ],
    },
    {
      id: 'views-and-kanban',
      title: 'Views: Analytic, Tree, Kanban',
      blocks: [
        {
          type: 'paragraph',
          text: "At the top of the table, choose how to see the tasks: **Analytic** (the flat list, today's view), **Tree** (a hierarchy: tasks with no parent on top, expanding one reveals its sub-tasks) or **Kanban** (draggable columns). Tree and Kanban use the SAME filters and search as Analytic.",
        },
        {
          type: 'note',
          text: 'In Tree, a sub-task that matches the filters but whose parent does not is not shown: switch to Analytic to find it.',
        },
        {
          type: 'paragraph',
          text: 'Kanban has two modes:',
        },
        {
          type: 'table',
          headers: ['Mode', 'Columns'],
          rows: [
            ['By status', 'One column per active status of the catalog, in its configured order.'],
            ['By due date', 'Overdue, Today, Tomorrow, This week, This month (the current calendar month only, including tasks with no due date), Later (past the end of this month) and Completed.'],
          ],
        },
        {
          type: 'steps',
          items: [
            'Drag a card onto another column to move it.',
            'By status: moving between two open statuses updates it right away; moving into a positive closing status opens the **Complete** window, just like the list — cancelling it puts the card back; moving into a negative closing status closes the task right away with that status, with no time entry; moving from a closed status to an open one reopens the task.',
            'By due date: dropping onto Today, Tomorrow, This week, This month or Later sets the end date accordingly (today, tomorrow, this week\'s Sunday, the last day of the month, the 1st of next month, respectively).',
          ],
        },
        {
          type: 'note',
          text: 'The **Overdue** column refuses an incoming drop; **Completed** cannot be dragged into or out of — use the Reopen action to reopen a completed task.',
        },
        {
          type: 'note',
          text: "Each column loads its own tasks in blocks as you scroll to the bottom, with no maximum limit: the column's header always shows the total of tasks that belong to it.",
        },
        {
          type: 'paragraph',
          text: "The **+** button at the bottom of each column opens the create form pre-filled with that column's own status or due date. Your chosen view mode is remembered across visits.",
        },
      ],
    },
    {
      id: 'creating-a-task',
      title: 'Create a task',
      blocks: [
        {
          type: 'steps',
          items: [
            'Press **New task**.',
            'Fill in the fields: the form is identical to the task detail (see table), with the fields closed, empty or prefilled. Press the **pencil** (or click the value) to open one, then **Done** to keep it (a click outside the field also keeps it and closes it) or **Revert** to put it back as it was.',
            'If you want, add files in the **Attachments** tab of the side card (where the detail keeps its Documents): they are uploaded once the task is saved.',
            'Press **Save**: every field is checked at once and any error shows under its row.',
          ],
        },
        {
          type: 'note',
          text: 'Leaving the create form without saving (Cancel, closing the panel, another link or a page reload) asks for confirmation first: confirming drops what you entered.',
        },
        {
          type: 'table',
          headers: ['Section', 'Main fields'],
          rows: [
            ['Details', 'Title (required), Description, Parent task.'],
            [
              'Classification',
              "Status (optional on create: when left unpicked, it starts from the default one), Type, Priority and Importance (all three required, prefilled from the catalog's default row), Category (a tree, indented — you can also pick a parent category).",
            ],
            [
              'People',
              'Requested by (required), Assignees (at least one), Watchers, Private task, Do not send the opening notification.',
            ],
            ['Scheduling', "Start date, Due date (required, prefilled to today), times, Estimated time (minutes)."],
            [
              'Linked records',
              "Account, Contact (among the account's own), Opportunity, Work order or Lead (Opportunity and Work order exclude each other; picking a Work order sets the account); with a Work order, the Phase to place the task in (open phases only, not for subtasks).",
            ],
            ['Closure', 'Feedback required, Validation, Create already completed (create only).'],
            ['Recurrence', 'Frequency and end of the repetition.'],
            [
              'Sub-tasks',
              'Optional rows with a title (required), a due date and assignees: they create child tasks right along with the parent. Each row can carry its own nested rows down to the third level below the task (child, grandchild, great-grandchild), up to 50 sub-tasks across the whole tree.',
            ],
          ],
        },
        {
          type: 'note',
          text: "A manually picked initial **Status** must be a working one: closing statuses, \"to validate\" ones and statuses reachable only from an action (e.g. Complete) are not selectable on create.",
        },
        {
          type: 'note',
          text: 'A **Private task** is visible only to its creator, requester, assignees and watchers: those with the View all or View by site permission, the manager of an assignee and whoever sees the work order of the task do not see it (the super-admin stays the one exception).',
        },
        {
          type: 'note',
          text: 'Turning on **Create already completed** makes the task born already closed with a positive outcome: a time entry with the estimated minutes (even 0) is logged right away, without going through validation. It is not compatible with Feedback required or Validation without the matching feedback.',
        },
        {
          type: 'note',
          text: 'Every new **time entry** also creates a completed task that mirrors it (title, type, category, links, date, times and time), assigned to whoever did the work and with no notifications. The task follows the entry: it is edited and deleted with it. While closed, only the task\'s status and feedback change; once reopened you can change its title and type, and the entry takes them.',
        },
        {
          type: 'tip',
          text: 'By default assignees and watchers get the assignment notification on create: turn on **Do not send the opening notification** to create it without alerting them. In the detail, when editing the **Assignees**, the same idea is called **Do not notify the newly assigned** and only covers whoever you add with that save.',
        },
        {
          type: 'note',
          text: 'Changing the **Account** clears Opportunity and Lead, puts the main referent of the new account in Contact (empty if it has none) and keeps the Work order only when it belongs to the same account. Opportunity, Work order and Lead only list the records of the chosen account once you picked one.',
        },
      ],
    },
    {
      id: 'editing-a-task',
      title: 'Editing a task',
      blocks: [
        {
          type: 'paragraph',
          text: 'There is no separate edit page: a task is edited **directly from its detail**, one field at a time.',
        },
        {
          type: 'steps',
          items: [
            'Open the task from the list (or the Kanban).',
            'Hover the field to change and press the **pencil** (or click the value).',
            'Change the value in the control that appears.',
            'Press **Save** (or Enter in text and date fields) to save that field alone; **Cancel** (or Esc, or a click outside the open field) to close it as it was, without saving.',
          ],
        },
        {
          type: 'note',
          text: 'A field without a pencil cannot be edited by you right now: your role\'s permissions make it read-only, you are only a watcher on the task (no pencil at all), or the task, or a parent task, is blocked, in validation or closed (only the Status stays editable, when the task allows it). Fields your role hides do not appear at all, not even in the header and the top tiles. Creator, Completion date, Closure feedback and Blocked stay read-only: they change only through the actions (Complete, Block, Unblock...).',
        },
        {
          type: 'note',
          text: 'The rules are the same as on create: changing the **Registry** clears Opportunity and Lead and puts the main referent in Referent in the same save; picking a **Work order** removes the Opportunity and offers the Stage right away. When one of the fields that would change along with it (the Referent included) is not editable by you, the starting field (Registry, Work order, Opportunity or Parent task) has no pencil either.',
        },
      ],
    },
    {
      id: 'people-and-roles',
      title: 'People and roles',
      blocks: [
        {
          type: 'table',
          headers: ['Role', 'Who they are', 'What they can change'],
          rows: [
            ['Created by', 'Who created the task.', 'Everything.'],
            ['Requested by', 'Who asked for the activity.', 'Everything.'],
            [
              'Assignees',
              'Who must carry it out.',
              'Only the description, status, times, completion date and feedback.',
            ],
            ['Watchers', 'Who follows without working on it.', '—'],
          ],
        },
        {
          type: 'note',
          text: 'Every status belongs to a phase: Open, Pending, To validate, Closed (positive outcome), Closed (negative outcome). A task in validation or closed does not accept changes to its main data, except for a super-admin, who can still edit its fields (but not delete or complete it).',
        },
        {
          type: 'note',
          text: "You can delete a task if you can edit it (creator, requester, assignee, or the Manage all permission), as long as it is not completed, in validation, or blocked. Deleting a task cascades to its sub-tasks: if even one of them cannot be deleted, the whole deletion is cancelled.",
        },
        {
          type: 'note',
          text: 'Whoever can edit the task also manages every entry of its **Time tracking**, including ones logged by another assignee.',
        },
        {
          type: 'note',
          text: 'A **sub-task with no assignees** is visible to the assignees of its direct parent task, who can complete it (and reopen it) but not edit or delete it. This way whoever has the parent task closes its sub-tasks and then completes the parent. As soon as the sub-task gets an assignee of its own, only that assignee counts.',
        },
        {
          type: 'note',
          text: 'A **work order task** can be completed by a **Supervisor** or a **Participant** of the work order even without being its assignee, both when the task has no assignees and when it is already assigned to a colleague. You complete it **in your own name**: you become one of its **assignees** (the existing assignees stay and receive the closing notification), and from then on the usual rules apply: if the task requires validation it goes into validation, the time entry is logged in your name and the work order advances as with the other tasks. If you leave **Log the time entry for all assignees** on, the same time also goes to the assigned colleagues: to log it only for you, turn it off. Even before completing it you can edit it like its creator, without becoming its assignee.',
        },
      ],
    },
    {
      id: 'task-actions',
      title: 'Task actions and completion',
      blocks: [
        {
          type: 'paragraph',
          text: "The detail only shows the actions available at that moment:",
        },
        {
          type: 'table',
          headers: ['Action', 'What it does'],
          rows: [
            ['Complete', 'Closes the task or sends it to validation.'],
            ['Reopen', 'Moves the task back to "In progress" and lifts a block, if any.'],
            ['Approve', 'Definitively closes a task in validation.'],
            ['Reject', 'Moves a task in validation back to "Assigned", clears the closure feedback, and lifts a block, if any.'],
            ['Block / Unblock', 'Suspends or reactivates the task. You can only block an open task (not completed, not in validation); completing it, reopening it or rejecting its validation unblocks it automatically.'],
            ['Request update', 'Sends an email and a notification to a group of recipients, with a mandatory message (see below).'],
          ],
        },
        {
          type: 'steps',
          items: [
            'Press **Complete**.',
            'If required, write the **Closure feedback**.',
            'If the task requires validation, pick the **Validation status**.',
            'In the **Time tracking** section, log the time spent.',
            'Press **Complete**.',
          ],
        },
        {
          type: 'warning',
          text: "With **Validation** on, an assignee's completion does not close the task: it goes to validation and the requester must approve or reject it. You cannot approve a task in validation with open sub-tasks, nor act on a blocked task.",
        },
        {
          type: 'note',
          text: "A task created from a **Task Template** may carry a **Work order processing status** (shown in the task detail). When you close it positively (**Complete**, or **Approve** when in validation), the work order moves to that status and its progress rises to the status percentage, if higher. Reopening or rejecting the task does not move the work order back.",
        },
        {
          type: 'note',
          text: "In the Complete dialog the **Log the time entry for all assignees** checkbox is checked by default: the time entry is logged for every assignee of the task (yourself alone when the task has none). Uncheck it to log it for yourself only. The choice works wherever you complete the task: detail, list, kanban and Sub-tasks panel. On the work order task board (**Complete** on the selected tasks) the same checkbox is **unchecked** by default: the time entry is logged for you only unless you check it. When completing several tasks together, \"for all assignees\" means each assignee logs the share of **their own** tasks (whoever is assigned to every task therefore totals the time entered).",
        },
        {
          type: 'note',
          text: "The time entry is mandatory on completion unless the task's **Type** makes it optional (the **Time entry required on completion** field turned off in Configuration › Tasks › Task Types): in that case the Complete window shows the **Track time** switch (on by default) — turn it off to close the task without logging a time entry. A task with no type always requires it. When you log time the **note** is optional and the entry automatically takes the task's **category**; if you later change the task's category, its entries are updated too.",
        },
        {
          type: 'note',
          text: "When completing **several tasks at once** (bulk action), the feedback is applied identically to every task, while the time entered in the time entry is a **total** that is split among the tasks. Under the time entry the **Split among tasks** section shows an editable preview: the minutes are divided equally (the remainder, one minute each, goes to the first tasks of the selection) and you can correct each share, which must add up to the total and be at least 1 minute each; **Split equally** restores the division. Changing the total or the start time recalculates the shares. If you set a start time, each task gets a consecutive time slot (e.g. 09:00-09:30, 09:30-10:00). The **Track time** switch only shows up when none of the selected tasks requires the time entry; when it is off there is no split. If even one task is not eligible, the action is all or nothing: it stops with an error and no task is completed. The same holds for **Complete** on the work order task board.",
        },
        {
          type: 'note',
          text: 'When you complete a task that still has **open sub-tasks**, the Complete window warns that they will be completed together with the task: the parent and its open sub-tasks (nested ones too, but not those under a sub-task that is already closed) close in a single operation. The time entered in the time entry is a **total**: the **Split among tasks** section divides it between the task and each open sub-task, with the same rules as completing several tasks at once (the task on the first row, then the sub-tasks in tree order). Feedback and "for all assignees" apply to every task; the chosen validation status applies to the task only. If even one sub-task cannot be closed from here (for example it is not yours, it is blocked, it is in validation or it would need validation), nothing is completed and a message lists which sub-tasks and why: complete it on its own first.',
        },
        {
          type: 'paragraph',
          text: 'The **Request update** action is reserved to the requester, the creator or whoever manages the task (not a plain watcher), and only on a task that is not completed, not in validation and not blocked. Pick one of the three recipient groups:',
        },
        {
          type: 'table',
          headers: ['Recipients', 'Who gets the request'],
          rows: [
            ['Assignees', 'Every assignee; the watchers still receive a copy, marked **CC**.'],
            ['Watchers', 'Every watcher of the task.'],
            ['Assignees and watchers', 'Both groups, as direct recipients.'],
          ],
        },
        {
          type: 'note',
          text: 'The message is **mandatory** (3 to 2000 characters): explain what you need, so the recipients read it right in the notification.',
        },
      ],
    },
    {
      id: 'subtasks-and-recurrence',
      title: 'Sub-tasks, recurrence and templates',
      blocks: [
        {
          type: 'paragraph',
          text: "From the detail, press **New sub-task** to create a child activity, with dates within the parent's range. Alternatively, while creating the task you can add one or more rows right in the form's **Sub-tasks** section: a title is enough, plus an optional due date and assignees — everything else is inherited from the row's own direct parent.",
        },
        {
          type: 'paragraph',
          text: "On any row of the form's **Sub-tasks** section, press **Add sub-task** to nest another one under it: you can go down to the third level below the task (child, grandchild, great-grandchild), past which the button no longer appears. Removing a row also removes all of its nested rows; the whole tree never exceeds 50 sub-tasks in total.",
        },
        {
          type: 'paragraph',
          text: "The detail's **Sub-tasks** panel shows at the top how many sub-tasks are done and the overall progress. Press a sub-task's title to open it in a window above the parent task, which stays open underneath: changes made there refresh the list right away. Each row takes the colour and icon of the sub-task's type. Drag a row (by its handle) to reorder it. The check icon before the title works as in the list: it turns green on hover and, clicked, completes the sub-task; once completed it is filled in green and, if you may, clicking it reopens it. The bin, shown when you hover the row, deletes it, whenever your permissions allow it.",
        },
        {
          type: 'paragraph',
          text: 'In the detail, the **Recurrence** section sums the rule up in a tile: frequency, the descriptive sentence, the picked weekdays, the end and "Workdays only". Press the tile (or the pencil) to edit it. With **Recurring** on, QNet creates the future occurrences by itself. Pick the frequency — Daily, Weekly, Monthly, Yearly or Custom (every N days) — and in **Repeat every** how many days, weeks, months or years pass between one occurrence and the next; for Weekly, press the day circles to pick them. Under **Ends** choose Never, On a date or After N times: "After N times" counts the occurrences actually created, not the calculated candidates. At the bottom, the **Rule preview** shows the resulting sentence as you fill it in. Hover the (i) icon next to a field for the full explanation.',
        },
        {
          type: 'paragraph',
          text: "For a Monthly or Yearly recurrence, choose between **Fixed date** (e.g. the 31st of the month) and **Day of the week** (e.g. the 2nd Tuesday) — Yearly also asks for the month. With **Workdays only** on, an occurrence that would fall on a Saturday, Sunday, a national holiday, Easter or Easter Monday is never skipped: it shifts to the first working day after it. When the shift makes it coincide with an occurrence already generated, only one remains.",
        },
        {
          type: 'note',
          text: "Every occurrence the recurrence generates copies the task's whole sub-task tree (every level), with the same shifted dates.",
        },
        {
          type: 'note',
          text: "Picking a **Task Template** when creating a Commessa (the **Schedule** action on the contract) creates the template's tasks and assigns them to the owners: you find them in the Commessa's Task section. Templates are configured in **Configuration › Tasks › Task Templates**.",
        },
      ],
    },
    {
      id: 'list-editing-and-bulk',
      title: 'Quick edit and list actions',
      blocks: [
        {
          type: 'paragraph',
          text: 'The column picker lets you turn on five columns hidden by default: **Actual minutes** (the sum of everyone’s time entries), **Updated at**, **Recurring**, **Parent task** and **Phase**.',
        },
        {
          type: 'paragraph',
          text: 'Clicking an editable cell (Title, Status, Type, Priority, Importance, Start date, Due date, Requester, Assignees, Watchers, Estimated time, Work order, Phase) edits it **directly in the list**, without opening the form: the cell disables itself on a completed, in-validation or blocked task (the super-admin is the exception). **Phase** can only be picked once the row already has a work order.',
        },
        {
          type: 'note',
          text: 'Changing **Status** to a positive closing one opens the same **Complete** dialog as the detail; cancelling it reverts the cell to its previous value. Picking a negative closing status closes the task right away with that status, with no time entry and no completion date; if the task requires a closure feedback or validation, the change is refused with a message. Changing a closed status to an open one reopens the task right away, same as the Reopen action.',
        },
        {
          type: 'paragraph',
          text: 'The row carries the same actions as the detail (Complete, Reopen, Approve, Reject, Block, Unblock, Request update), plus **Duplicate** (opens the create form pre-filled with the same data — except attachments, sub-tasks, status, completion date and time entries, and with no parent task) and **Notes** (opens the task’s notes panel, found under **More actions**: the count of the notes you have not read yet shows on the **More actions** button and next to the entry).',
        },
        {
          type: 'paragraph',
          text: 'Selecting one or more rows shows the **Actions** bar: Assign (replaces the assignees), Complete, Reopen, Block, Unblock, Priority, Start date, End date, Delete.',
        },
        {
          type: 'paragraph',
          text: 'Before the **Title** sits the completion icon: when you can complete the task it turns green on hover and, clicked, opens the **Complete** dialog (the same as the action); on a completed task it is solid green. As in work orders, the **End date** of an open task turns red with the warning triangle once it has passed, and is highlighted when it is due today — in the task detail too.',
        },
        {
          type: 'note',
          text: 'Editing **Assignees** or **Watchers** in the list opens the list of every user with their picture, as in the detail; Watchers leave out the task\'s creator, requester and assignees.',
        },
        {
          type: 'warning',
          text: 'A bulk action is **all or nothing**: if even one selected task is not eligible (e.g. blocked, or Complete requires validation), the action stops with a message listing which tasks and why, and none of the selected tasks is changed. For **Complete**, the time entry is a total split among the tasks (**Split among tasks** section).',
        },
        {
          type: 'paragraph',
          text: 'With permission to create tasks, the bottom of the table shows a compact row to **quickly** create one: title, type, priority, importance, status, due date, requester, assignees and watchers. Type, priority and importance start already filled with the catalog’s default entry; the starting due date, requester and assignee are, respectively, today and yourself.',
        },
        {
          type: 'note',
          text: 'The table footer shows the **total estimated minutes** of the filtered set (not just the visible page).',
        },
      ],
    },
    {
      id: 'collaboration-and-notifications',
      title: 'Collaboration and notifications',
      blocks: [
        {
          type: 'paragraph',
          text: "In the task's detail you find **Notes**, **Documents**, **History** and **Time tracking**. On the **Notes**, **Documents** and **Time tracking** icons a number shows how many notes (replies included), documents and time entries the task has; next to **Time tracking** the total hours stay.",
        },
        {
          type: 'paragraph',
          text: 'On wide screens they sit in a column on the right, which starts collapsed: an icon bar leaves all the room to the task data. Click an icon to see that tab in a floating panel without opening the column (click outside or press Esc to close it). **Expand side panel** opens the column, **Collapse side panel** closes it again. The choice is remembered in the browser and applies to every record view. On narrow screens (tablet, phone, modal panel) there is no column: below the header and the indicators you find the **Details**, **Notes**, **Documents**, **Activity log** and **Time tracking** tabs.',
        },
        {
          type: 'paragraph',
          text: 'You receive a notification (bell and email) when:',
        },
        {
          type: 'list',
          items: [
            'a task is assigned to you as a new assignee (unless you are also its creator) or as a new watcher (always, even as the creator);',
            'a task goes to validation, or its validation is approved or rejected;',
            'a task is closed: the notification reaches the requester and the watchers, and the assignees only if there is more than one; on tasks generated from the **Task Template** of a work order the requester (whoever created the work order) does not get it, unless they are also a watcher or an assignee; if the task was in validation, the assignees still get a separate approval notification; if you close several tasks in one operation (bulk **Complete**, or a parent task closing its open sub-tasks with it), whoever should hear about two or more of them gets **one summary notification** ("Tasks completed") with the number of tasks, the list of titles in the email and, when they all belong to the same work order, the link to the work order;',
            'a task is reopened, blocked or unblocked;',
            'someone requests an update: the chosen recipients get it, with a copy (**CC**) to the watchers whenever the request targets the assignees.',
            'someone mentions you in a note with **Mention anyone** and adds you as a watcher: you only get the mention notification ("mentioned you and added you as Watcher"), not the new watcher one.',
          ],
        },
        {
          type: 'note',
          text: 'Whoever performs the action does not receive it, and neither does the creator as such (unless they are also the requester, an assignee or a watcher), nor a deactivated user.',
        },
      ],
    },
  ],
}

export default guide
