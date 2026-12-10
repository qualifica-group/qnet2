import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'ai-assistant-costs',
  title: 'AI assistant costs',
  summary:
    'Here the super-admin sees how much the AI assistant costs in a period: total, trend per day, and breakdown by business function, person and model.',
  sections: [
    {
      id: 'overview',
      title: 'What it is and who sees it',
      blocks: [
        {
          type: 'paragraph',
          text: 'The page is under **Develop › AI assistant costs** and is reserved to the **super-admin** role: other users do not see the menu entry and the server refuses their requests. It shows figures and counts only: **never the text of a conversation**.',
        },
        {
          type: 'note',
          text: 'Costs are in **dollars**. With OpenRouter they are what OpenRouter charges. With Anthropic and OpenAI they are computed with the prices per model saved in the settings. The cost of a turn goes to the model that really answered, even if it is a fallback. Deleting a conversation does not remove its cost from this page.',
        },
      ],
    },
    {
      id: 'period',
      title: 'Choosing the period',
      blocks: [
        {
          type: 'list',
          items: [
            'The page opens on the **current month**, from the first day up to today.',
            'Change **From** and **To** to look at another period; both days are included. **Current month** brings you back.',
            'The start date cannot be after the end date, and the server limits how long a period can be.',
          ],
        },
      ],
    },
    {
      id: 'figures',
      title: 'Tiles and charts',
      blocks: [
        {
          type: 'table',
          headers: ['Part', 'Meaning'],
          rows: [
            ['**Tiles**', 'Cost of the period, **model calls**, **average cost per request**, input and output tokens, tokens read from the cache and reasoning tokens. The cost is the sum of every call to the model, summaries included. A **request** is one turn: a message from the user with its reply; one request can use several model calls.'],
            ['**Cost per day**', 'A line with the cost of each day and a second line with the **7-day moving average**. The average removes the noise of single days.'],
            ['**Requests per day by outcome**', 'Stacked bars: for each day the requests **completed**, **failed** and with **limit reached**. Below, one bar with the total of the period by outcome.'],
            ['**Cost per business function**', 'A radar with one vertex per function. Each request is split equally between the business functions of the person who asked. People with no function go under **No function**. The sum of the functions equals the total.'],
            ['**Cost per model**', 'Bars with the cost of each model used.'],
            ['**Current month and caps**', 'What everyone has spent this month against the caps set in the assistant settings.'],
          ],
        },
        {
          type: 'tip',
          text: 'Move the pointer over a point or a bar to read the value. A chart with no data shows a message instead of the drawing.',
        },
      ],
    },
    {
      id: 'tables',
      title: 'Tables',
      blocks: [
        {
          type: 'list',
          items: [
            'The **By business function**, **By model** and **Top 10 people by cost** tables work like the other tables of QNET2: click a header to sort and filter the columns.',
            'Each table has model calls, input tokens, output tokens and cost.',
            'A deleted person appears as **Person no longer present**.',
          ],
        },
      ],
    },
  ],
}

export default guide
