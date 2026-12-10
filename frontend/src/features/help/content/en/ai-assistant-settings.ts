import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'ai-assistant-settings',
  title: 'AI assistant settings',
  summary:
    'Here the super-admin runs the AI assistant: chooses the service and applies its keys, chooses the model, the reserves and the reasoning level, writes the instructions, sets the spend caps, the writes and the operating parameters, and turns the assistant on or off.',
  sections: [
    {
      id: 'overview',
      title: 'What it is and who sees it',
      blocks: [
        {
          type: 'paragraph',
          text: 'The page is under **Develop › AI assistant settings** and is reserved to the **super-admin** role: other users do not see the menu entry and the server refuses their requests. The assistant uses the saved values right away, with no restart.',
        },
        {
          type: 'note',
          text: 'The boxes of the page are in the order you should fill them in: **Service and keys** is the first, because the rest depends on the service you choose, and **General** is the second. Every box has its own **Save** button, which saves that box only. The exception is the **keys** of the services: they apply on their own, without **Save** (see **Service and keys**). The page never shows a key that is already applied.',
        },
      ],
    },
    {
      id: 'switch-and-caps',
      title: 'General switch and spend caps',
      blocks: [
        {
          type: 'list',
          items: [
            'With the assistant **off**, everyone gets a fixed message and no model is called.',
            'Each monthly **Spend cap** (**Per person** and **Total**) is in dollars: the **$** symbol sits at the end of the field and you only type the figure, for example 25 or 25,50 (two decimals). Leave a field empty for no cap.',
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
            'Press the ✓ sign (**Apply the key**) or the Enter key: the key is applied at once, without **Save**. To discard what you typed, press the ✗ sign (**Discard the typed key**) or the Esc key.',
            'To make the assistant use a service, choose its choice button and press **Save**.',
          ],
        },
        {
          type: 'list',
          items: [
            'Each service has its own key. The keys of the services that are not active stay saved: you can switch between services without entering them again.',
            'After it is applied, the key can no longer be read. Under the field the page shows only **Present** or **Not set**, the **last 4 characters**, and the date and author of the last change.',
            'To replace the key, apply a new one. To delete it, press **Remove the key**: a confirmation appears with **Remove** and **Cancel**, and the removal applies at once, without **Save**. Until you apply a new key the assistant does not use that service.',
            'If applying or removing fails, a message appears under the field and the key stays as it was.',
            'With Anthropic or OpenAI this section also holds the **prices of the models**: see **Anthropic and OpenAI: prices**.',
            'The key never appears in the settings history, in the logs or in the server answers.',
            'If the key of the active service is missing or the service rejects it, the page says so and the chat answers with a fixed message. Enter a valid key.',
          ],
        },
        {
          type: 'warning',
          text: 'Changing the service clears the **Main model**, the **Reserve models** and the **Reasoning level**; the change applies on save. After saving, choose the model again, because one service does not have the models of the other. A request already running ends with the settings it started with.',
        },
      ],
    },
    {
      id: 'model',
      title: 'Choosing the model',
      blocks: [
        {
          type: 'list',
          items: [
            'You see the models of the **service in force**. With OpenRouter you first see the grid of model **families**, with the number of models and the date of the latest one. Click a family to open its **models**, newest first; **Back to families** returns to the list. With Anthropic and OpenAI you see **one grid** with every model (with Anthropic the **Family** column tells Opus, Sonnet or Haiku).',
            'The **search** above the grid looks in every family by name, family or id. Clicking a model chooses it as the main one: then press **Save**.',
            'The list shows only models that can call tools and produce **text**. A model that also produces images or audio is listed too: the **Output** column tells what it produces (text, images, audio), the **Inputs** column what it accepts (text, documents, images, audio). The other columns give the **Released** date, the **context** (for example 128K or 1M), the maximum output, the **prices in dollars per million tokens** (input, output, cache read) and the reasoning levels. The **Sort by** control above the grid sorts by **Most recent** (default) or by **Cost** (input price plus output price; models with no price go last), and with OpenRouter also by **Trend** and **Tool use**. Clicking a column header sorts by that column.',
            'The families, models and providers tables have the **Columns** panel, on the edge of the table: it shows or hides the columns and changes their order. In the models table the less used columns are hidden by default (maximum output, cache read, reasoning levels and, with OpenRouter, the usage columns); in the families and providers tables all columns are visible. The choice is yours, is remembered on your next visit and applies in the same browser: another browser starts from the default columns.',
            'The **Trend** and **Tool use (7 days)** columns exist only with OpenRouter and tell how much the model is used on OpenRouter: the trend is the position in the weekly ranking (1 = the most used), the usage is the tokens spent with tool calls in the last 7 days. Usage is a minimum: OpenRouter publishes only the top models of each day, so the days when a model is outside that list are not counted, and models never in it show "—". Both columns can be sorted.',
            'Under the models grid you see the source: **Source: OpenRouter (openrouter.ai/rankings), updated** a date. The figures refresh once a day. Without an OpenRouter key, or if the ranking does not answer, the two columns stay empty and a text explains why: the rest of the page works.',
            'The list comes from QNET2, which reads it from the service with the saved key and keeps it for the time set in **Advanced**. If the service does not answer, you see a message and can try again later. A model outside the list cannot be saved. When you change the main model, the reasoning level you saved is kept only if the new model offers it.',
            'Anthropic and OpenAI have no usage columns. The Anthropic list shows no prices (the service does not publish them); the OpenAI list takes context, inputs and levels from the public OpenRouter catalog and shows its prices when it lists the model. The prices that count for the cost are saved in **Service and keys** (see below).',
          ],
        },
      ],
    },
    {
      id: 'direct-prices',
      title: 'Anthropic and OpenAI: prices',
      blocks: [
        {
          type: 'paragraph',
          text: 'With Anthropic or OpenAI active, the cost of every reply is computed from the **prices per million tokens** you save in the **Service and keys** section: input, output and, if the service has them, cache read and write. **Input and output are required for every model the assistant uses**, the main one and the reserves: without them the section cannot be saved and, if a price is missing, the assistant stops with a fixed message and calls nothing.',
        },
        {
          type: 'list',
          items: [
            'For the models you already chose, the section offers **Set the prices of** the model: the price is filled in with the one of the public OpenRouter catalog, when it lists the model, and you can correct it. Other models are added by their id.',
            'Cache read and write are optional: when empty, the input price applies.',
            'The monthly spend caps count these costs as well. With OpenRouter active the cost is the one OpenRouter reports and there are no prices to set.',
          ],
        },
      ],
    },
    {
      id: 'fallbacks',
      title: 'Fallback models',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Model chain** is the ordered list of models the assistant tries for a request: the **Main model** first, then up to **four** **Reserve models**. Each **Reserve model** is the model the assistant switches to when the ones before it are unavailable. It must belong to the same service as the main model; with OpenRouter it can be from a different family.',
        },
        {
          type: 'steps',
          items: [
            'In the **Fallback models** box press **Add a fallback**.',
            'Choose the model from the same view as the main model (the same for the three services).',
            'With the **Move up** and **Move down** arrows put the fallbacks in the order you want: the assistant tries the first one, then the second.',
            'Press **Save**. To delete a fallback use **Remove from the fallbacks**.',
          ],
        },
        {
          type: 'list',
          items: [
            'With Anthropic and OpenAI every fallback needs its own prices, like the main model (see **Anthropic and OpenAI: prices**).',
            'A fallback must accept at least the same attachment types as the main model. If it does not, the save is refused.',
            'The assistant switches to the fallback after a **failure**: network error, timeout, answer 408, 429 or 5xx, service unavailable, request too long for the model.',
            'If the service **rejects the key** (401 or 403), the turn ends with a fixed message and the page shows the error. The assistant does not switch to the fallback.',
            'If the service refuses the request for other reasons (other 4xx errors), the assistant does not switch to the fallback. A wrong answer is not a failure.',
            'The switch restarts from the last call to the model. The tools already run, writes included, are not repeated.',
            'Each position of the chain calls its own model with its own **Reasoning level** and its own **Provider**: when switching to a reserve, the assistant does not carry over the level and the provider of the main model.',
            'The chain stops when the maximum time of the turn ends. With no fallbacks, the turn stops at the first failure.',
            'The cost of every attempt stays in the costs page, with the model that answered.',
          ],
        },
      ],
    },
    {
      id: 'reasoning',
      title: 'Reasoning level',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Reasoning level** tells how much the main model reasons before answering. More reasoning costs more and takes longer. The possible levels are: **Maximum**, **Very high**, **High**, **Medium**, **Low**, **Minimal** and **None**. Each model accepts only some of them.',
        },
        {
          type: 'list',
          items: [
            'The level the model uses by default is already selected and carries the **Default** label.',
            'If the main model has no reasoning levels, the section says so and does not show the selector.',
            'When you change the main model, the saved level is kept only if the new model offers it.',
            'The level chosen in this box is the one of the Main model. Each position of the chain has its own level: a reserve that has none uses the default level of its model.',
            'Reasoning tokens are paid as output tokens: you see them in the costs page.',
          ],
        },
      ],
    },
    {
      id: 'provider',
      title: 'Model provider',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Preferred provider** box exists only with OpenRouter. After you choose the main model, it shows the providers that serve it. The columns are: **Provider**, **Latency p50**, **Tokens/s p50**, **Availability**, **Quantization** and the prices (**Input**, **Output**, **Cache read**).',
        },
        {
          type: 'list',
          items: [
            'The default choice is **Fastest at the moment**: each request goes to the provider with the most tokens per second at that moment.',
            'To fix a provider, click its row and press **Save**. The others take over if the preferred one is unavailable.',
            'The grid follows the **Routing** criteria (data collection): you do not see providers you cannot use.',
            'Latency and tokens per second appear only when an OpenRouter key is saved. They are values of the last 30 minutes.',
            'The provider chosen here is the one of the Main model. Each position of the chain has its own provider: a reserve that has none goes to the fastest provider at the moment.',
            'With Anthropic or OpenAI the section says that provider choice is not available.',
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
          text: 'The **Writes** section sets how many actions the assistant can carry out without asking for confirmation, and how many in an hour or a day. For each kind (**Creations**, **Changes**, **Deletions**) you set the threshold within the **window** shown (by default 10 actions in 5 minutes). Beyond the threshold the assistant shows a single group card with one **Confirm**. A group can have at most the number of actions set in **Most actions in one group**. There is also an **hourly limit** and a **daily limit** for each kind.',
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
          text: 'The actions of the assistant are counted apart from those of ChatGPT and Claude for the same person, hourly and daily limits included.',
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
