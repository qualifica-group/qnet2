import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'ai-assistant-settings',
  title: 'AI assistant settings',
  summary:
    'Here the super-admin runs the AI assistant: chooses the service and applies its keys, chooses the model, the reserves and the reasoning level, writes the instructions, sets the writes and the operating parameters, and turns the assistant on or off. The spend limits are in the **AI spend limits** page.',
  sections: [
    {
      id: 'overview',
      title: 'What it is and who sees it',
      blocks: [
        {
          type: 'paragraph',
          text: 'The page is under **Configuration › AI settings › AI assistant settings** and is reserved to the **super-admin** role: other users do not see the menu entry and the server refuses their requests. The assistant uses the saved values right away, with no restart.',
        },
        {
          type: 'note',
          text: 'The boxes of the page are in the order you should fill them in: **Service and keys** is the first, because the rest depends on the service you choose, and **General** is the second. Every box with numbers, texts or the model chain has its own **Save** button, which saves that box only. **Service and keys** and **Routing** instead save on their own, as soon as you change a control, and have no **Save**; the **keys** of the services also apply on their own (see **Service and keys**). The page never shows a key that is already applied.',
        },
      ],
    },
    {
      id: 'switch-and-limits',
      title: 'General switch and spend limits',
      blocks: [
        {
          type: 'list',
          items: [
            'With the assistant **off**, everyone gets a fixed message and no model is called.',
            'The **spend limits** (of the company, of the functions and of each person) are no longer here: you set them in the **AI spend limits** page, with their period and the **Reset now** button.',
            'Every save records who changed the settings and when: you see it at the bottom of the page.',
          ],
        },
      ],
    },
    {
      id: 'service',
      title: 'Service and keys',
      blocks: [
        {
          type: 'steps',
          items: [
            'Open the **Service and keys** box: it lists OpenRouter, Anthropic and OpenAI, each with its own choice button and its own **Key** field.',
            'In the key field of the service, paste or type the key the service gave you: it stays visible while you type it.',
            'The two signs sit inside the field, on the right, and a long key does not run under them. Press the ✓ sign (**Apply the key**) or the Enter key: the key is applied at once, without **Save**. To discard what you typed, press the ✗ sign (**Discard the typed key**) or the Esc key.',
            'To make the assistant use a service, choose its choice button: the choice is saved at once, without **Save**. While it saves, the control cannot be changed; if the save fails, the choice goes back to the previous service and a message appears.',
          ],
        },
        {
          type: 'list',
          items: [
            'Each service has its own key. The keys of the services that are not active stay saved: you can switch between services without entering them again.',
            'After it is applied, the key can no longer be read. Under the field the page shows only **Present** or **Not set**, the **last 4 characters**, and the date and author of the last change.',
            'To replace the key, apply a new one. To delete it, press **Remove the key**: a confirmation appears with **Remove** and **Cancel**, and the removal applies at once, without **Save**. Until you apply a new key the assistant does not use that service.',
            'If applying or removing fails, a message appears under the field and the key stays as it was.',
            'The key never appears in the settings history, in the logs or in the server answers.',
            'If the key of the active service is missing or the service rejects it, the page says so and the chat answers with a fixed message. Enter a valid key.',
          ],
        },
        {
          type: 'warning',
          text: 'Changing the service clears the **Main model**, the **Reserve models**, the **Reasoning level** and the chosen **providers**. If the chain holds at least one model, saved or chosen and not yet saved, the **Change the service?** window appears: it says which service you are leaving, that the models, with their level and providers, will be deleted and that the assistant stays stopped until you choose one. With **Change service** you confirm; with **Cancel** the choice goes back to the previous service and nothing is saved. With no models the change is immediate. After the change, choose the model again, because one service does not have the models of the other. A request already running ends with the settings it started with.',
        },
      ],
    },
    {
      id: 'chain',
      title: 'Models: the chain',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Models** box is a single ordered list: the **Model chain**. The **Main model** is in first position (label **Main**), then **Fallback 1**, **Fallback 2** and so on. Each **Reserve model** takes over only if the model before it is unavailable (temporary service error). The list holds from 1 to 5 models, all of the same service, and the counter next to the title tells how many you have (for example "3 of 5"). The box has a single **Save** for the whole chain.',
        },
        {
          type: 'steps',
          items: [
            'To change the order, grab the **Drag to change the order** handle with the mouse and move it. With the keyboard, put the focus on the handle, press Space to lift the row, move it with the up and down arrows, press Space to drop it.',
            'Moving a reserve to the first position makes it the Main model.',
            'To add a model press **Add a model**: below the list **Pick a model to add** appears, with the same view of the service in force (see **Choosing a model**). One click on a model adds it at the end of the chain and closes the view; **Close** closes it without adding anything.',
            'To remove a model press the X on its row (**Remove the model from the chain**). The last remaining model cannot be removed.',
            'Press **Save** to save the chain.',
          ],
        },
        {
          type: 'list',
          items: [
            'Each row shows the position, the model name, the **Reasoning level** and, with OpenRouter, the **Provider**. A model no longer in the catalog shows its id and the words "not in the catalog".',
            'The **Reasoning level** is a menu that appears only if the model takes one, with only the levels the model allows (**Maximum**, **Very high**, **High**, **Medium**, **Low**, **Minimal**, **None**). The level the model uses by default is already chosen and carries the "default" label; if the model has no starting level (as with Anthropic models) and you have not chosen one, the menu says **Default**. Reasoning tokens are paid as output tokens: you see them in the costs page.',
            '**Providers** exist only with OpenRouter. The button on the row tells the choice: the name of the first provider chosen and how many others there are (for example "DeepInfra +2"), or **Fastest at the moment** when you have chosen none (each request goes to the provider with the most tokens per second at that moment). Press it: under the row the table of the providers that serve that model opens, with **Provider**, **Latency p50**, **Tokens/s p50**, **Availability**, **Quantization** and the prices. Each row has a **checkbox** (**Choose** followed by the provider name), usable with the keyboard too: ticking it adds the provider at the end of the numbered list above the table, unticking removes it. You can choose several providers for the same model and decide who goes first by dragging them with the **Move provider** handle or, with the keyboard, with Space and the arrows; **Remove … from the list** takes a provider out of the list. If the first is unavailable, the other chosen ones take over, then the other allowed providers. To go back to **Fastest at the moment** with one action choose the row with that name above the list, without unticking everything. The list has a maximum number of providers and allows no duplicates. The main model and each reserve model have their own order. A provider saved before this change is the first of the new list. Latency and tokens per second appear only with an applied OpenRouter key and are values of the last 30 minutes. The table follows the **Routing** criteria: you do not see providers you cannot use, and after a change in **Routing** the open lists update on their own. With **Require tool support** on, the table shows only the providers that declare the tools and, if the row has a reasoning level, the reasoning too: changing the level changes the list, and saving refuses a provider that does not handle it. With Anthropic and OpenAI the row has no provider.',
            'A provider you already chose that the data rules no longer allow stays in the list with a written warning, not only a color: **Not allowed by the data rules**; **Data policy cannot be verified: it may be excluded** when only **Data collection: Do not allow** is on, because OpenRouter does not publish the policy of each provider; **No longer available for this model** when it no longer serves that model. You can keep it, move it or remove it, and saving is not blocked. If you reopen the rules the warning goes away on its own. A provider excluded by the data rules never receives the request, not even if it is the first.',
            'Each position calls its own model with its own level and its own provider: when switching to a reserve, the assistant does not carry over those of the main model.',
            'If the save is refused, the message appears under the row of the position it is about (for example a reserve that does not accept the same attachment types as the main model); refusals about the whole list (number of models, maximum turn duration) appear under the list. A model already in the chain is not added twice, and with a full chain **Add a model** is off.',
            'The assistant switches to the reserve after a **failure**: network error, timeout, answer 408, 429 or 5xx, service unavailable, request too long for the model. If the service **rejects the key** (401 or 403) the turn ends with a fixed message and the page shows the error; with other 4xx errors it does not switch to the reserve, because a wrong answer is not a failure.',
            'The switch restarts from the last call to the model: the tools already run, writes included, are not repeated. The chain stops when the maximum time of the turn ends. The cost of every attempt stays in the costs page, with the model that answered.',
            'Changing the service empties the chain (see **Service and keys**): after saving, choose the models again. A model you add to a position, or use to replace another, starts with the default level and provider; a model already in the chain keeps its own.',
          ],
        },
      ],
    },
    {
      id: 'model',
      title: 'Choosing a model',
      blocks: [
        {
          type: 'list',
          items: [
            'The view shows the models of the **service in force**: only models that can call tools and produce text are listed. With OpenRouter you first see the grid of **families**, with the number of models and the date of the latest one. Click a family to open its **models**, newest first; **Back to families** returns to the list. With Anthropic and OpenAI you see **one grid** with every model (with Anthropic the **Family** column tells Opus, Sonnet or Haiku).',
            'The **search** above the grid looks in every family by name, family or id. Clicking a model adds it to the chain.',
            'The columns give the **Released** date, the **Context** (for example 128K or 1M), the **prices in dollars per million tokens** (input, output, cache read), the **Inputs** accepted (text, documents, images, audio) and the **Output**: a model that also produces images or audio is listed too and the column tells what it produces. The **Sort by** control above the grid sorts by **Most recent** (default) or by **Cost** (input price plus output price; models with no price go last), and with OpenRouter also by **Trend** and **Tool use**. Clicking a column header sorts by that column.',
            'The families, models and providers tables have the **Columns** panel, on the edge of the table: it shows or hides the columns and changes their order. In the models table the less used columns are hidden by default (maximum output, cache read, reasoning levels and, with OpenRouter, the usage columns); in the families and providers tables all columns are visible. The choice is yours and follows you on every browser and device: it is remembered on your next visit. The name column cannot be hidden. The price columns are always in the panel, even when no model has that price: you can add them from there.',
            'The **Trend** and **Tool use (7 days)** columns exist only with OpenRouter and tell how much the model is used on OpenRouter: the trend is the position in the weekly ranking (1 = the most used), the usage is the tokens spent with tool calls in the last 7 days. Usage is a minimum: OpenRouter publishes only the top models of each day, so the days when a model is outside that list are not counted, and models never in it show "—". Both columns can be sorted.',
            'Under the models grid you see the source: **Source: OpenRouter (openrouter.ai/rankings), updated** a date. The figures refresh once a day. Without an OpenRouter key, or if the ranking does not answer, the two columns stay empty and a text explains why: the rest of the page works.',
            'The list comes from QNET2, which reads it from the service with the applied key and keeps it for the time set in **Advanced**. If the service does not answer, you see a message and can try again later. A model outside the list cannot be saved.',
            'Anthropic and OpenAI have no usage columns. Prices, context, inputs and reasoning levels of their models come from the public OpenRouter catalog (see **Model prices**).',
          ],
        },
      ],
    },
    {
      id: 'model-prices',
      title: 'Model prices',
      blocks: [
        {
          type: 'paragraph',
          text: 'With Anthropic and OpenAI you do not enter prices: the price of each model comes on its own from the **public OpenRouter catalog**, in dollars per million tokens, and the assistant uses it to compute the cost of every reply. With OpenRouter active the cost is the one OpenRouter reports.',
        },
        {
          type: 'list',
          items: [
            'The price appears in the price columns of the models table.',
            'A model the public catalog does not list has no price: the table shows it anyway, but it cannot be chosen. Under the table a line says **Price not available, so not selectable**, followed by the names.',
            'A model with no price does not enter the chain: if it is already in the chain, the save is refused with the message "The price of ... is not available: choose another model" under its row, and you must replace it.',
            'The spend limits count these costs as well.',
          ],
        },
      ],
    },
    {
      id: 'routing',
      title: 'Routing',
      blocks: [
        {
          type: 'table',
          headers: ['Setting', 'Meaning'],
          rows: [
            ['**Zero data retention only**', 'Requests reach only providers that keep no prompts.'],
            ['**Data collection**', '"Do not allow" excludes providers that may collect data.'],
            ['**Require tool support**', 'Skips providers that ignore a parameter of the request, such as tools.'],
          ],
        },
      ],
    },
    {
      id: 'instructions',
      title: 'Assistant instructions',
      blocks: [
        {
          type: 'paragraph',
          text: 'The instructions are the text that tells the assistant how to behave. They are split in seven sections: **Role**, **Constraints**, **Context**, **Format**, **Examples**, **Results to avoid** and **Success criteria**. The starting text also explains how to tell a how-to question from a request on data.',
        },
        {
          type: 'steps',
          items: [
            'Edit the text of the sections you want to change.',
            'Check the counter under each field: each section has a maximum number of characters.',
            'Press **Save instructions**: only the changed sections are saved.',
          ],
        },
        {
          type: 'list',
          items: [
            '**Restore default**, next to a section, brings that section back to the starting text. **Restore all** brings back every section and asks for confirmation: unsaved changes are lost.',
            'The instructions are not a security control. The permissions of each person and the confirmations of writes are always applied by QNET2.',
          ],
        },
      ],
    },
    {
      id: 'empty-screen',
      title: 'Empty screen of the chat',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Empty screen** is what the chat shows when a new conversation opens. For each language (Italian and English) write a **Text** and three suggestions. The first suggestion is a read, the second a write, the third a how-to. A click on a suggestion writes it in the message field: the person checks it and sends it. If a field is left empty, the chat uses the starting text.',
        },
        {
          type: 'tip',
          text: 'Write suggestions the person can send right away, with the names they see in QNET2, for example "Show me my open work orders".',
        },
      ],
    },
    {
      id: 'writes',
      title: 'Writes',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Writes** section sets how many actions the assistant can carry out without asking for confirmation, and how many in an hour or a day. It has two separate boxes, because the question and the ban are different things. In each box **Creations**, **Changes** and **Deletions** are the column headings, written once.',
        },
        {
          type: 'table',
          headers: ['Box', 'What it sets'],
          rows: [
            ['**When to ask for confirmation**', 'The three **Without confirmation** thresholds, the **Minutes to count over** (by default 5) and the **Most actions in one confirmation**. Up to these numbers, counted over those minutes for each person, the assistant writes at once. Above them, it shows a single group card with one **Confirm** and waits. With 0 it always asks. The number of minutes in the text follows the field.'],
            ['**Safety block**', 'Two rows: **In the last hour** and **In the last 24 hours**. Above these numbers the assistant no longer writes for that person, not even with **Confirm**. The two windows are rolling: they count the last 60 minutes and the last 24 hours, not the calendar hour or day.'],
          ],
        },
        {
          type: 'list',
          items: [
            'Next to each field you see the **maximum** stated by the connector: you can go down, not up. A value above the maximum is refused with a fixed message and is not saved.',
            'With every threshold at **0** the assistant asks for confirmation on every action.',
            'A change or deletion that involves other records always asks for confirmation, even under the threshold.',
            'Writing "yes" in the chat confirms nothing: you need the **Confirm** button of the card.',
            'If the maximum can not be read (connector unreachable or not configured) the page says so and you can save anyway: the connector applies the lower of your value and its own maximum.',
            'Changes apply to requests that start after the save: a request already running ends with the values it started with.',
          ],
        },
        {
          type: 'note',
          text: 'The actions of the assistant are counted apart from those of ChatGPT and Claude for the same person, the safety block included.',
        },
      ],
    },
    {
      id: 'advanced',
      title: 'Advanced',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Advanced** section gathers the operating parameters of the assistant. They are split in groups: **Turn**, **Timeouts**, **Model catalog**, **Write preview**, **Memory**, **Messages**, **Attachments** and **Costs**. Each field shows the **default value** and the allowed range, with the unit.',
        },
        {
          type: 'list',
          items: [
            'Empty a field to go back to the default value.',
            'The page refuses values that do not fit together. For example, the maximum duration of the turn must stay below the maximum time of the queue, and the chain of models (main plus fallbacks) must fit in the maximum duration of the turn.',
            'In the **Attachments** group you find the maximum number and size of files, the days of retention and the maximum number of rows read from a spreadsheet.',
            'In the **Messages** group you find, among others, three parameters of the search in the guides: **Characters of the page guide**, **Results of the search in the guides** (1 to 20) and **Characters of the search results in the guides** (500 to 100,000). They say how much of the guide the assistant reads to answer a question about how to use QNET2.',
            'In the **Model catalog** group you set how long QNET2 keeps the list of models before reading it again.',
            'Changes apply to requests that start after the save.',
          ],
        },
        {
          type: 'paragraph',
          text: 'The **Where the assistant appears** box has two switches: **Floating window** (the chat window available on every page) and **Assistant page** (the full page with the conversation list). Both are off by default. With both off, the assistant is not reachable from the app.',
        },
      ],
    },
  ],
}

export default guide
