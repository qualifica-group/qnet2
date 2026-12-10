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
          text: 'The page is under **Configuration › AI settings › AI assistant costs** and is reserved to the **super-admin** role: other users do not see the menu entry and the server refuses their requests. It shows figures and counts only: **never the text of a conversation**.',
        },
        {
          type: 'note',
          text: 'Costs are in **dollars**, in the Italian format with the **$** symbol at the end (for example 1.234,5600 $): from two to four decimals, and a tiny non-zero amount shows as "< 0,0001 $". With OpenRouter they are what OpenRouter charges. With Anthropic and OpenAI they are computed with the public price of the model from the OpenRouter catalog. The cost of a turn goes to the model that really answered, even if it is a reserve model. Deleting a conversation does not remove its cost from this page.',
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
            ['**Cost per day**', 'A line with one point per day and a second, dashed line with the **7-day moving average**, which removes the noise of single days. At the top you read the **Total** of the period.'],
            ['**Requests per day by outcome**', 'Stacked bars: for each day the requests **completed**, **failed** and with **limit reached**. Below, one bar with the total of the period by outcome.'],
            ['**Cost per business function**', 'A Nightingale rose with one petal per function: the **area** of the petal is the cost and the color intensity is the share of the total. The dashed outline is the cost of the same function in the **Previous period**, of the same length and right before the selected one: a function that cost something and is now at zero stays in the rose with the outline only. Hover (or use the keyboard, with Tab) a petal: it detaches from the others and under the rose you read function, cost and share. The total is in the center. With more than 12 functions, the cheapest ones are gathered in the **Others** petal. Each request is split equally among the functions of the person who asked; people with no function go to **No function**. The sum of the functions equals the total. With fewer than three functions the chart is a bar chart.'],
            ['**Cost per model**', 'One horizontal bar per model used. Hover a bar: you read the cost and, in the line under the chart, the share of the total as well. At the top you read the **Total** of the period.'],
            ['**Current period and limits**', 'The **Company-wide spend limit**, **Spent in the current period** with the period of that limit (**Daily**, **Weekly** or **Monthly**) and the **Spend limit for each person**. **No limit** means the limit is empty. They are the same as in the **AI spend limits** page, where you change them.'],
          ],
        },
        {
          type: 'tip',
          text: 'All the charts speak the same visual language: the same color for the main series, the **Total** at the top, a legend below when there is more than one series and, at the bottom, a line that gives the value of the highlighted element. Move the pointer over a point, a bar, a column or a petal, or reach it with the Tab key: the element is highlighted, the others fade and the line gives its value. The charts are drawn with a short animation when they appear; with the system preference for reduced motion they appear already complete, with no animation. A chart with no data shows a message instead of the drawing.',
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
