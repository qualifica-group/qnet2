import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'ai-assistant',
  title: 'AI assistant',
  summary:
    'An assistant you can ask about QNet: it knows the guide of the page you are on, and can read the records you mention with @.',
  sections: [
    {
      id: 'overview',
      title: 'What it is and what it is for',
      blocks: [
        {
          type: 'paragraph',
          text: 'The AI assistant answers in a chat: after you send, the request is queued, then the assistant works and the reply shows up as it prepares it. You can ask it how to do something in QNet, to read or change your data, to summarize a record or to draft an email. When you open a new conversation, the chat shows a short text and three suggestions: a click on a suggestion writes it in the field, and you check it and send it.',
        },
        {
          type: 'note',
          text: 'The assistant sees what you write, the type and identifier of the records you mention with @ and the in-app guide of the page you are on. It can also read QNet data with your own permissions (for example "show me my open work orders"): it never sees what you could not see.',
        },
      ],
    },
    {
      id: 'how-to-open',
      title: 'How to open it',
      blocks: [
        {
          type: 'list',
          items: [
            'Open the **Chat** bar at the bottom right: the **AI assistant** is the first conversation of the list, above the project channels. Clicking it opens its window over the page you are working on (full screen on a phone). Here the assistant uses the guide of the current page.',
            '**Minimize** turns the window into a low bar: the ongoing answer and what you were typing stay. The **X** closes it.',
            'In the window, **Open full page** takes you to the **AI assistant** page of the side menu, with the conversation list next to the chat. On that page the assistant uses the general guide.',
            '**New conversation** starts a fresh discussion; **History** shows the saved conversations.',
          ],
        },
        {
          type: 'warning',
          text: 'The conversation in the Chat bar and the page only appear if your role is allowed to use the assistant and the administrator has switched them on for your installation: the chat window and the page are switched on separately and are off to begin with. If the page is off, the menu item does not appear and the window has no **Open full page**. If the administrator has not configured the assistant yet, the chat shows **Assistant not configured** and does not let you write.',
        },
      ],
    },
    {
      id: 'sending',
      title: 'Writing a message',
      blocks: [
        {
          type: 'steps',
          items: [
            'Type in the field at the bottom. **Enter** sends the message, **Shift+Enter** adds a new line.',
            'Below your message the state appears: **Queued** until it starts, then the steps the assistant is taking (for example "Reading work orders") and the text of the reply as it forms. While it works you cannot send another message, but you can already write the next one: it stays in the field.',
            'If sending is refused, the text and mentions stay in the field: you can retry without retyping anything. If the assistant itself stops (error, too many steps, timeout, spending limit), your message stays saved and the reason appears below it.',
          ],
        },
        {
          type: 'paragraph',
          text: 'In its replies the assistant can use bold, italics, lists, quotes and code. The text is shown as is, nothing in it is executed.',
        },
      ],
    },
    {
      id: 'mentions',
      title: 'Mentioning a record with @',
      blocks: [
        {
          type: 'steps',
          items: [
            'Type **@** in the field (or use the **@** button): the module list appears.',
            'Pick the module with the arrow keys and **Enter** (or click). **Esc** closes it.',
            'Type at least 2 characters to search for the record and pick it: it shows as a tag above the field, removable with the **x**.',
          ],
        },
        {
          type: 'paragraph',
          text: 'Mentionable modules: Companies, Company sites, Referents, Registries, Leads, Opportunities, Campaigns, Quotes, Work orders, Projects, Tasks, Products, Invoices, Purchase invoices, Purchase orders, Purchase requests, Contracts, Users. Only the ones your role can already see are listed.',
        },
        {
          type: 'note',
          text: 'Only the record type and its identifier reach the assistant, not its data: the assistant reads the content itself, with your permissions and the masking of restricted data. In the chat the mention stays as you wrote it. You can only mention records you can open; for a record you cannot see, sending is refused.',
        },
      ],
    },
    {
      id: 'guide-questions',
      title: 'Asking how to do something',
      blocks: [
        {
          type: 'paragraph',
          text: 'The assistant tells a **how-to question** from a request on data. A how-to question is, for example, "How do I create a quote?". The assistant answers with numbered steps, using the names you see in the interface, and explains the concepts in simple words with an example.',
        },
        {
          type: 'list',
          items: [
            'To a how-to question the assistant **does not read or change your data**: it only explains.',
            'If the message mixes the two, for example "How do I create a quote? Create one for Rossi", the assistant first explains, then offers to do the action. You decide whether to do it.',
            'You can ask for the guide of a page other than the one you are on, if your role can see it. You do not have to move.',
            'The answers use short sentences, active voice and imperative instructions.',
          ],
        },
        {
          type: 'tip',
          text: 'For a precise guide, name the page or the action, for example "How do I record a purchase invoice?".',
        },
      ],
    },
    {
      id: 'attachments',
      title: 'Attaching spreadsheets and other files',
      blocks: [
        {
          type: 'paragraph',
          text: 'With the paperclip you can attach a spreadsheet (.xlsx, .xls or CSV), for example a list of work orders to check or to create: the assistant reads it and acts on its content. Spreadsheets can always be attached, with any model. To create many records from a sheet, see the group card below.',
        },
        {
          type: 'paragraph',
          text: 'Images (PNG, JPG, WEBP), PDFs and audio can be attached only if the model chosen by the administrator accepts them: if the model cannot read them, the file type is refused with a message. The file field shows only the allowed types. The maximum number and size of files are the ones set by the administrator.',
        },
        {
          type: 'paragraph',
          text: 'The assistant reads every sheet of a spreadsheet file, each under its own name, within a maximum number of rows for the whole file, shown under the field. If the limit is reached, a notice under the message says which sheets were read only in part and which were not read: split the file and attach it in parts.',
        },
        {
          type: 'tip',
          text: 'Attachments already sent stay downloadable from the conversation by clicking their name, even if the model in use changes.',
        },
      ],
    },
    {
      id: 'confirm-changes',
      title: 'Asking for a change and confirming it',
      blocks: [
        {
          type: 'paragraph',
          text: 'The assistant carries out small requests right away, without asking for confirmation: the administrator sets how many (by default up to 10 creations, 10 changes and 10 deletions in 5 minutes) and the assistant tells you in its answer. A change that removes parts or drags other records along, and any request beyond that number, goes through a card in the conversation with the record, the value of each field **before and after** and the effects. The change happens only when you press **Confirm**; with **Cancel** nothing is written.',
        },
        {
          type: 'list',
          items: [
            'The card shows only what the system prepared, not what the assistant writes in its text: always check the values on the card. For each action you see its title and the values that will be written; the consequences that are the same for every action appear once.',
            'The card is valid for **10 minutes**: the time left is always visible and, once over, it can no longer be confirmed. In that case nothing was written and you can repeat the request.',
            'If the card lacks required data, **Confirm** stays disabled and a line explains why: you can only cancel and repeat the request with the missing data.',
            'If you ask for many actions at once, beyond the number allowed without confirmation, **a single group card** appears with the list of all the actions and one **Confirm**: you confirm or cancel the whole group at once.',
            'After **Confirm** each action shows its outcome: **Written**, **Not written** (with the reason, for example the hourly or daily limit reached) or **Outcome unknown: check**; if you cancel or the time runs out, each action shows **Cancelled** or **Expired**. A group that stopped half way does not undo the actions already written: check the outcome of each one to see what is left to do.',
            'There is a maximum number of actions per group, an hourly limit and a daily limit for each kind of action: if you reach one, the actions that do not start are marked as such and you can try again later. If the limit that is set does not allow the write at all (for example it is 0, or the group is larger than the limit), the card says so and there is nothing to wait for: change it in the assistant settings.',
            'If the record changed after the card, the change is not written: the assistant tells you and you can repeat the request.',
            'If after **Confirm** the outcome is uncertain (for example the answer did not arrive), QNet does not repeat the write by itself: the assistant reads the record again to check whether the change was applied and tells you the outcome in the conversation.',
          ],
        },
        {
          type: 'warning',
          text: 'Writing "yes" in the chat confirms nothing: you need the **Confirm** button on the card.',
        },
      ],
    },
    {
      id: 'limited-operation',
      title: 'If you see "AI assistant: limited operation"',
      blocks: [
        {
          type: 'paragraph',
          text: 'The notice **AI assistant: limited operation.** at the top of the chat means that, for you, the assistant cannot perform every action on the data: some reads, inserts, changes or deletions are not available through the assistant. With no limit the notice does not appear.',
        },
        {
          type: 'list',
          items: [
            'Your access to QNet does not change: for what the assistant cannot do, use the QNet pages as usual.',
            'You can still type in the field, attach files, ask questions about an attached file and ask how to do something: the assistant answers from the guides.',
            'If you press **Confirm** on a change that is no longer allowed in the meantime, the card says **AI assistant: limited operation. For this action use the QNET2 pages.** and nothing is written. The conversation goes on; to try again after the limit is lifted, repeat the request.',
            'Earlier conversations stay readable.',
          ],
        },
      ],
    },
    {
      id: 'spend-limit',
      title: 'If you have reached a spend limit',
      blocks: [
        {
          type: 'paragraph',
          text: 'The administrator can set how much the assistant can spend for you, for your function or for the whole company. When a limit is reached, the assistant no longer answers and under your message you read **which** limit it is and **when it resets**, in Italian time. The message shows no amounts and ends with «It resets on» followed by the day and the hour.',
        },
        {
          type: 'table',
          headers: ['Message', 'What it means'],
          rows: [
            ['**You have reached your assistant spending limit.**', 'It is your own limit.'],
            ['**The … function has reached the assistant spending limit.** (or **One of your functions has reached the assistant spending limit.**)', 'It is the limit of one of your company functions: everyone in it is stopped.'],
            ['**The company has reached the assistant spending limit.**', 'It is the limit of the whole company: everyone is stopped.'],
            ['**The assistant is not available to you.**', 'Your limit is at zero: there is no hour to wait for. Ask whoever administers QNET2.'],
          ],
        },
        {
          type: 'list',
          items: [
            'If several limits are reached together, you read the one that resets last, because until then the assistant stays stopped for you.',
            'Your message stays saved. After the time shown, or as soon as the administrator unblocks you, write again: the next message goes through without reloading the page.',
            'Earlier conversations stay readable. The rest of QNET2 does not change: you keep working from the pages.',
          ],
        },
      ],
    },
    {
      id: 'model-unavailable',
      title: 'If the model does not answer',
      blocks: [
        {
          type: 'list',
          items: [
            'If the main model fails, the assistant switches on its own to a fallback model, if the administrator chose some. You do not have to do anything.',
            'The switch does not repeat the actions already done in the request: you do not get double writes.',
            'If the fallbacks do not answer either, the request stops and the reason appears under your message. The message stays saved: try again later.',
            'If the service rejects the key, the chat says so: ask an administrator to check it.',
          ],
        },
      ],
    },
    {
      id: 'privacy',
      title: 'What is sent outside',
      blocks: [
        {
          type: 'warning',
          text: 'The assistant uses the artificial intelligence model chosen by the administrator: a service external to QNet (OpenRouter, Anthropic or OpenAI; OpenRouter forwards the request to the provider of the chosen model). Every message sends outside the company: the text you write, the page guide, the latest messages of the conversation and the type and identifier of the mentioned records; with a model that accepts attachments, the attached files too. The QNet data the assistant reads to answer (for example open work orders) is part of the conversation and is sent the same way. Do not write in the chat anything that must not leave the company.',
        },
      ],
    },
    {
      id: 'history',
      title: 'History and deletion',
      blocks: [
        {
          type: 'list',
          items: [
            'Conversations are saved per user: nobody else can read yours.',
            'A conversation idle for more than **30 days** is deleted automatically, together with its files.',
            'You can delete it earlier with the trash icon next to its title: after confirmation, messages and attachments are permanently deleted.',
          ],
        },
      ],
    },
    {
      id: 'long-conversations',
      title: 'Long conversations',
      blocks: [
        {
          type: 'list',
          items: [
            'When a conversation grows long, the assistant **summarizes its earlier part** and keeps the latest messages in full. You do not have to do anything.',
            'Data the assistant read earlier is **not kept**: if it needs a figure again it reads it again, so the answer reflects what QNet shows now.',
            'After a few summaries the chat shows a notice with **Start a new conversation**. A new conversation starts clean and answers more precisely.',
            'Nothing passes from one conversation to another: the assistant does not remember what you said in the others. You can open a new conversation at any time with **New conversation**.',
          ],
        },
      ],
    },
    {
      id: 'accuracy',
      title: 'Answers can be wrong',
      blocks: [
        {
          type: 'warning',
          text: 'The assistant can make mistakes or invent details. Always check important information (amounts, dates, deadlines, terms) against the original record before acting on it or passing it on.',
        },
      ],
    },
  ],
}

export default guide
