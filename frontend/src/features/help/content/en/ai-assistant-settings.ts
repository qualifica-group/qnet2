import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'ai-assistant-settings',
  title: 'AI assistant settings',
  summary:
    'Here the super-admin chooses the service and the model of the AI assistant (OpenRouter, Anthropic or OpenAI), sets how OpenRouter routes the requests, writes the additional instructions and turns the assistant on or off.',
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
          text: 'The keys of the services are set in the **Service and keys** section. A saved key is never shown again: the page only tells you whether it is **Present** or **Not set**, with its last four characters, and you can replace or remove it.',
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
            'You see the models of the **service in force**. With OpenRouter or Anthropic you first see the grid of model **families** (for example Opus, Sonnet and Haiku for Anthropic), with the number of models and the date of the latest one. Click a family to open its **models**, newest first; **Back to families** returns to the list. With OpenAI the list opens straight on the models.',
            'The **search** above the grid looks in every family by name, family or id. Clicking a model chooses it as the main one: then press **Save**.',
            'The list shows only models that can call tools and read and write **text only**. The columns give the release date, **context** (for example 128K or 1M), maximum output, **prices in dollars per million tokens** (input, output, cache read), the **inputs** accepted (text, images, documents, audio, video) and the reasoning levels. Click a header to sort by cost or by date.',
            'The **Trend** and **Tool use (7 days)** columns tell how much the model is used on OpenRouter: the trend is the position in the weekly ranking (1 = the most used), the usage is the tokens spent with tool calls in the last 7 days. Usage is known only for the top 50 models: the others show "—". Both columns can be sorted.',
            'Under the models grid you see the source: **Source: OpenRouter (openrouter.ai/rankings), updated** a date. The figures refresh once a day. Without an OpenRouter key, or if the ranking does not answer, the two columns stay empty and a text explains why: the rest of the page works.',
            'The list comes from QNET2, which reads it from the service with the saved key and keeps it for a few minutes. If the service does not answer, you see a message and can try again later. A model outside the list cannot be saved. When you change the main model, the reasoning level you saved is kept only if the new model offers it.',
            'Anthropic and OpenAI have no usage columns. The Anthropic list shows no prices (the service does not publish them); the OpenAI list takes context, inputs and levels from the public OpenRouter catalog and shows its prices when it lists the model.',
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
      title: 'Additional instructions',
      blocks: [
        {
          type: 'paragraph',
          text: 'The instructions are everything the assistant knows about its task, in seven sections: role, constraints, context, format, examples, results to avoid and success criteria. Each section is edited and saved on its own, and **Restore default** brings one section or all of them back to the starting text. The permissions of each person cannot be changed from here: QNet always applies them. There is a character limit per section, shown under the field.',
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
            'The **monthly spend caps** (per person and total) are in dollars; leave a field empty for no cap.',
            'Every save records who changed the settings and when: you see it at the bottom of the page.',
          ],
        },
      ],
    },
    {
      id: 'writes',
      title: 'Writes',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Writes** section sets how many actions the assistant can carry out without asking for confirmation, and how many in an hour or a day. For each kind (creations, changes, deletions) you set the threshold within the **window** shown (by default 10 actions in 5 minutes); beyond the threshold the assistant shows a single group card with one **Confirm**, up to the **maximum number of actions per group**. There is also an **hourly limit** and a **daily limit** for each kind.',
        },
        {
          type: 'list',
          items: [
            'Next to each field you see the **maximum** stated by the connector: you can go down, not up. A value above the maximum is refused with a fixed message and is not saved.',
            'With every threshold at **0** the assistant asks for confirmation on every action.',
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
  ],
}

export default guide
