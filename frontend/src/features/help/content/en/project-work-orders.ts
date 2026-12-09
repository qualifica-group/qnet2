import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'project-work-orders',
  title: 'Project Work Orders',
  summary: 'Project-type work orders, with a team chat on every work order.',
  sections: [
    {
      id: 'overview',
      title: 'What this page is',
      blocks: [
        {
          type: 'paragraph',
          text: 'In **Operations › Project Work Orders** you find the work orders of type **Project**. These work orders **do not appear in Work Orders**, which shows only processing work orders. The page is identical to the **Work Orders** one (see the **Work Orders** guide): same columns (the parent category flexible fields included), same filters above the list (Title, Client, Month, Parent category, Subcategory, Supervisors, Participants), same row actions, **working phase** tabs at the top right, **List** / **Tree** tabs beside the breadcrumb, quick editing and export. Under the **Project Work Orders** menu entry you find **All** and one entry per parent category, the same as the **Work Orders** menu, each opening the project work orders of that category. On top of that there is the **New project work order** button. Opening a row shows the work order detail, described in the **Work Orders** guide.',
        },
        {
          type: 'note',
          text: 'In the **Work orders** tabs of a Contract or a Registry you see the work orders of every type you may see, Project included.',
        },
        {
          type: 'note',
          text: 'In the detail of a project work order the **Tasks** tab opens on the **Roadmap** view, the timeline of the tasks; the buttons in the filter bar switch to **List** or **Board** (see **Tasks: Roadmap view** in the **Work Orders** guide).',
        },
      ],
    },
    {
      id: 'create-without-offer',
      title: 'New project work order without an offer',
      blocks: [
        {
          type: 'paragraph',
          text: "With **New project work order** at the top of the page you create a project work order that **does not come from an offer**: an internal project, for instance. The button shows to whoever holds the **Create** permission of **Project Work Orders** (the Work Orders Create is not enough). Work orders born from an offer are still created as before, from the Contract or the Registry; there too, the **Project** type can be chosen, or taken away from an existing work order, only with the same permission.",
        },
        {
          type: 'steps',
          items: [
            'Press **New project work order**.',
            'Type the **Title** and the **Start date**.',
            'Pick the **Client**, the **Company** and, if needed, the **Company site** and the **Operational site**.',
            'In **Product lines** pick at least one line (parent category, then category), as in Request management: the **Business function** is read from the chosen category and shown beside it, nothing to fill in.',
            "In **Products**, optionally, pick one or more products, like an offer's lines: only products of your lines' categories can be picked, so the field opens once a line is chosen. The categories' **Additional information** shows right below and can be filled before saving.",
            'Optionally add Supervisors, Participants and a Task template, then press **Save**.',
          ],
        },
        {
          type: 'paragraph',
          text: "The detail is the one of every work order. Client, Company and sites are edited in the **Company references and Business functions** section, where under the Operational site you also see the **Business function** read from the lines; Product lines and Products sit in a section of their own, **Product lines and products**, before the **Work order contract data** (which here shows neither the amount nor offer lines). The **Client info** box shows the chosen client's data. The **Type** always stays **Project**.",
        },
        {
          type: 'list',
          items: [
            'The chosen **Products** carry no price and no contract: no **proforma** is requested and the amount stays empty. The **Additional information** comes from the categories of the products and of the business functions.',
            'Costs, purchase orders, purchase invoices, tasks, chat and documents work as on any other work order.',
            'With **several product lines** it works as a regular work order whose lines span different categories: the Business function lists every function of the lines, the **Additional information** is that of all the categories together, the **Workflow status** follows the most specific rule that applies, and products may sit in any of the lines. Removing a line removes its products with it.',
            'Like every project work order, it is seen only by its **Supervisors** and **Participants** and by whoever holds the Project Work Orders **View all** (see **Permissions and address**): add yourself as a Supervisor or Participant, or you will no longer see it once saved.',
            'In **Management control** it counts with its own company and sites; its costs are split **in equal parts** among its business functions.',
          ],
        },
      ],
    },
    {
      id: 'permissions',
      title: 'Permissions and address',
      blocks: [
        {
          type: 'paragraph',
          text: "**Project Work Orders** is a module separate from **Work Orders**, with its own permissions. In the **Roles** form you find it under **Operations**: **View list** opens the page, **View** opens the detail of a project work order, **Create** creates a project work order (with **New project work order** or by choosing the **Project** type) and **View all** shows every project work order. Without View list and View, project work orders are not shown anywhere, not even in the tabs of a Contract or a Registry. Everything else (editing, deleting, chat, costs, documents...) follows the **Work Orders** permissions.",
        },
        {
          type: 'paragraph',
          text: 'You see a project work order only if you are one of its **Supervisors** or **Participants**, or hold the Project Work Orders **View all**. The **Work Orders** permissions that widen the view (**View all**, **View by site**, **View by competence**, **View team**) apply to processing work orders only, never to project ones. The rule holds everywhere: list, tree, detail, exports, selectors, tasks and notes.',
        },
        {
          type: 'paragraph',
          text: 'A project work order opens at **/project-work-orders/…**. If you open it with the Work Orders address (**/work-orders/…**), for example from an old link, the page moves to the right one by itself.',
        },
      ],
    },
    {
      id: 'unread-column',
      title: 'The Unread column',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Unread** column shows, for each work order, how many chat messages you have not read yet. It stays empty when there are no new messages or when the chat of that work order is not visible to you.',
        },
      ],
    },
    {
      id: 'chat-access',
      title: 'The chat: who sees it and what you can write',
      blocks: [
        {
          type: 'paragraph',
          text: "Every project work order has a **chat** to exchange messages with the team. It is not a tab of the detail: it lives in the **Chat** bar at the bottom right, present on every page whenever there is someone to talk to: at least one project where you are a Supervisor or Participant, or the AI assistant. With neither, the bar does not appear. The administrator can also switch the chat off for the whole installation: the bar then shows only the AI assistant (if active) and the **Unread** column disappears; the **Workspace notes** stay. Opening it shows the **AI assistant** on top, then the **channels**: the project work orders where you are a Supervisor or Participant, with the client, the last message and the unread count, the most recent on top. It is visible to, and writable by, the **Supervisors** and **Participants** of the work order and the **administrators**. Anyone who sees the work order for other reasons (for example with the Project Work Orders **View all**) does **not** see the chat.",
        },
        {
          type: 'list',
          items: [
            'Messages are **text only**, up to **2,000 characters**.',
            'New messages appear **in real time**, without reloading the page.',
            'When there are many messages, **Load earlier messages** shows the older ones.',
            'At the top of the list you can **search** a channel by title, code or client and pick **Unread** to see only those with new messages.',
            'You can keep up to **3** conversations open side by side: opening a fourth closes the oldest. Clicking the title minimizes or reopens it, the **X** closes it and the icon next to it opens the work order. On a phone the open window fills the screen.',
          ],
        },
        {
          type: 'steps',
          items: [
            'Click the **Chat** bar at the bottom right and then the channel of the work order, or, from the work order detail, the **Chat** entry at the end of the tab row (with the unread dot): its conversation opens.',
            'Type in the **Write a message** field.',
            'Press **Enter** or the **Send** button (the arrow). **Shift+Enter** starts a new line.',
          ],
        },
        {
          type: 'note',
          text: 'The chat is separate from the work order **Notes**, which stay as they were.',
        },
      ],
    },
    {
      id: 'edit-delete',
      title: 'Editing and deleting messages',
      blocks: [
        {
          type: 'paragraph',
          text: 'You can use **Edit** and **Delete** on your own messages within **15 minutes** of sending. When you edit one, **edited** appears next to the message. After 15 minutes the message can no longer be changed.',
        },
        {
          type: 'paragraph',
          text: 'Before deleting you are asked to confirm: choose **Delete** to go ahead or **Cancel** to keep the message. A deleted message does not disappear: it stays in the conversation as **Message deleted**, without its text, so the thread keeps making sense.',
        },
        {
          type: 'paragraph',
          text: "**Administrators** can edit or delete **any** message, including other people's and without the 15-minute limit.",
        },
      ],
    },
    {
      id: 'closed-work-orders',
      title: 'Completed, cancelled or terminated work order',
      blocks: [
        {
          type: 'paragraph',
          text: 'When the work order status is **Completed**, **Cancelled** or **Terminated**, the chat becomes **read-only**: you can review the messages but not send, edit or delete them, and you see the notice **Read-only chat: you cannot send messages.** This also applies to administrators.',
        },
      ],
    },
    {
      id: 'chat-badge',
      title: 'The unread counts',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Chat** bar shows the total unread messages of all your channels, each channel has its own count in the list and the work order detail shows a dot on the **Chat** entry: they update in real time, whatever page you are on. A channel count **resets to zero** when you open its conversation with the page in the foreground: the messages are marked as read and the **Unread** column updates accordingly. Your own messages never count as unread.',
        },
      ],
    },
    {
      id: 'workspace-notes',
      title: 'The Workspace notes tab',
      blocks: [
        {
          type: 'paragraph',
          text: 'Every project work order also has a **Workspace notes** tab, right after the **Notes** tab: a **page shared by the team**, made of blocks, to keep text, lists, tasks and polls together. It is seen and edited by the same people who use the chat (Managers, Participants and administrators). It is not the work order **Notes** tab, which stays as it was.',
        },
        {
          type: 'list',
          items: [
            '**Text blocks**: paragraphs, headings H1 to H4, bulleted, numbered and **checklist** lists, quotes, dividers, images and **dates** (badge).',
            '**Tables**, **callouts** (info, success, warning, error) and **collapsible blocks**: headings can be collapsible too, and closing one hides everything up to the next heading of the same or higher level. Opening and closing is only for you and is not saved.',
            '**Tasks**: create a task of the work order straight from the page (title and due date; you are requester and assignee). The block shows status, assignees and due date; clicking it opens the task detail, where you complete or edit it. If a task is no longer visible to you or was deleted you see **Task unavailable**.',
            '**Polls**: a question with 2 to 10 options. Everyone has **one vote**, which can be changed or withdrawn by clicking the chosen option again; votes are **named** and visible to whoever reads the page.',
            "**Inserting and formatting**: selecting text shows a **toolbar** with bold, italic, underline, strikethrough, highlighter, colour, link and the **Styles** menu (paragraph, headings, lists, quote, callout); typing **/** opens the list of every block; the **bottom bar** inserts table, lists, tasks and polls.",
            "**Moving blocks**: hovering a block shows the **handle** on its left. Drag it to move the block, or click it for **Turn into**, **Duplicate**, **Move up/down** and **Delete**. On phones and tablets the handle only opens the menu.",
          ],
        },
        {
          type: 'table',
          headers: ['Shortcut', 'Effect'],
          rows: [
            ['Ctrl+Alt+0', 'Paragraph'],
            ['Ctrl+Alt+1 … Ctrl+Alt+4', 'Heading H1 … H4'],
            ['Ctrl+Shift+8', 'Bulleted list'],
            ['Ctrl+Shift+7', 'Numbered list'],
            ['Ctrl+Shift+9', 'Checklist'],
            ['Ctrl+K', 'Link'],
            ['Alt+Shift+Up / Down arrow', 'Move the block'],
            ['/', 'Block menu (at the start of a line)'],
          ],
        },
        {
          type: 'paragraph',
          text: '**Saving is automatic**: shortly after you stop typing you see **Saving...** and then **Saved**. If saving fails you see **Error, retry** and your text is not lost.',
        },
        {
          type: 'warning',
          text: 'There is no simultaneous editing: if a colleague saves before you, **Modified by ...: reload** appears. Saving stops; with **Reload** you see their version and your unsaved changes are lost, so copy them first if you need them.',
        },
        {
          type: 'note',
          text: 'When the work order is **Completed** or **Closed** (or you lack the edit permission) the page is **read-only**: no toolbars, no voting.',
        },
      ],
    },
    {
      id: 'no-notifications',
      title: 'No notifications',
      blocks: [
        {
          type: 'note',
          text: 'Chat messages **do not generate notifications** (no bell) **or emails**. To know whether there is news, look at the **Unread** column and the counts on the **Chat** bar.',
        },
      ],
    },
  ],
}

export default guide
