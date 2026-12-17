import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'request-statistics',
  title: 'Request Management Statistics',
  summary:
    'Request Management Statistics shows how work on requests is going over a chosen period, with indicators and comparison with the previous period, a category map, the operator ranking, a by-person view and CSV/Excel export.',
  sections: [
    {
      id: 'statistics-access',
      title: 'Who can use the statistics',
      blocks: [
        {
          type: 'paragraph',
          text: 'The statistics show how work on requests progressed over a chosen period, on screen or in a CSV/Excel file. The page and the file use the same filters and the same calculations, so the numbers match.',
        },
        {
          type: 'paragraph',
          text: 'The on-screen statistics update within a few seconds of changes made by other users; the CSV file, instead, is always calculated at the moment you generate it.',
        },
        {
          type: 'paragraph',
          text: '**GA2** is the level-2 account manager, i.e. the operator working the request. In the statistics, every "per operator" value refers to the request\'s current GA2, not to whoever actually performed the action.',
        },
        {
          type: 'list',
          items: [
            'You need the **Request Management Statistics › View** permission, assigned in **Configuration › System › Roles**: without it the menu entry does not appear and the page shows an access denied message.',
            'Everyone sees only the requests they already see in the list: with **View all**, all of them; otherwise the ones where they are GA2, plus the ones of their own sites with **View by site**.',
            'The filters can only narrow this visibility, never widen it.',
            'Choosing which statuses the columns count also needs **Request Management Statistics › Edit** (see "Choosing the column statuses").',
          ],
        },
      ],
    },
    {
      id: 'statistics-panel',
      title: 'Reading the statistics page',
      blocks: [
        {
          type: 'paragraph',
          text: 'Open **Statistics › Request Management Statistics**: the page shows the statistics right away, nothing to open.',
        },
        {
          type: 'note',
          text: 'The browser remembers the last filters applied, the chosen view and the last tab opened.',
        },
        {
          type: 'table',
          headers: ['Part', 'Content'],
          rows: [
            [
              'Period',
              'Top left: **Today**, **Yesterday**, **Last 7 days** (today included), **This month** (from the 1st to today), **Last month** and **All time** (no date limit) apply with one click and change the dates only. **Custom** opens the Filters panel to pick any dates, and is highlighted when the applied dates match no quick choice.',
            ],
            ['Generate report, Saved filters and Filters', 'Top right: the CSV/Excel file, the filters saved under a name and the panel with every other filter.'],
            [
              'Applied filters',
              'A box for Period, Categories, Sites, Operators, Rows: colored if it narrows the data, neutral if it means "everything".',
            ],
            [
              'View',
              'At the top, beside the periods: **By category** (the default) shows the tabs described below; **By person** shows a single table with one row per operator (see "Statistics by person"). The view also decides the shape of the **Generate report** file.',
            ],
            ['Tabs', '**Overview**, then the selected categories that fit on the row, favorites first; the others are in the **More (N)** menu (the star when they all fit on the row), with the search, the favorites and the **Parent categories** filter. The open category always stays visible on the row.'],
          ],
        },
        {
          type: 'table',
          headers: ['Tab', 'Content'],
          rows: [
            [
              'Overview › Overall',
              'One box per column, across every selected category together: a request present in several categories counts once. Under the number a colored bar shows how much each category weighs (hover for name, value and percentage); the split is computed on the sum of the categories, which can exceed the overall total.',
            ],
            [
              'Overview › Categories × indicators map',
              'One row per category, one column per indicator: the darker the color, the higher the value compared with the other categories for that indicator. "—" marks a column not configured for the category. Click a category to open its tab.',
            ],
            [
              'Category tab',
              'One box for every column configured for the category (zeros included), the **Indicator profile** chart with the column totals and the **Operator ranking**. With Rows = Total only there is no ranking; with Operators only there is no Indicator profile.',
            ],
            [
              'Operator ranking',
              'One row per GA2 operator and one column per indicator, with a bar proportional to the highest value of the column. It opens sorted on the first column, highest first; click a heading to sort, click again to reverse. Each indicator has its own color, marked by the dot in the heading. Values and bars are neutral: they take a color only from **Conditional formatting**; zeros stay gray. The top three get the podium when their value is above zero; Unassigned always stays last, with no rank.',
            ],
            [
              'Statistics by person',
              'In the **By person** view: one row per GA2 operator and, for every selected category, as many columns as its configured columns (the category name on top, the column name below, for example APL › Calls Made and APL - Apprenticeship › Calls Made). A subcategory is preceded by the names of its parent categories (APL - Specialist guidance); when its name already contains them (GOL - Campania) they are not repeated. It opens in alphabetical order; click a heading to sort, click again to reverse. A 0 means the operator has no values in that category; the split by status works as in the Operator ranking. Unassigned stays last. With Rows = Total only the view is empty. With many categories the table scrolls horizontally and the operator name stays pinned on the left.',
            ],
          ],
        },
        {
          type: 'paragraph',
          text: "**Change against the previous period.** When both From and To are filled in, every box shows the percentage change against the previous period of the same length (for Last 7 days, the 7 days before), with every other filter unchanged. Green = improvement, red = worsening; **New** = the value was 0 in the previous period. Hover the change to read the previous period's value.",
        },
        {
          type: 'paragraph',
          text: '**Split by status.** In the boxes the number has a dotted underline: hover it (or reach it with Tab) to see how it splits across the requests\' current working statuses, largest first (for Calls Made: the calls by request status). The same split is in the **Operator ranking**, on each operator\'s number. Companies Added (it counts companies, not requests) and the classroom columns, always 0, have none.',
        },
        {
          type: 'note',
          text: 'The "unhandled" columns (unhandled callbacks and new contacts) carry the amber icon: they are numbers to bring down, so for them a rise is red and a drop is green.',
        },
        {
          type: 'table',
          headers: ['Page', 'CSV/Excel file'],
          rows: [
            ['Updates right away', 'Is prepared and then downloaded'],
            ['Has the Overall total', 'Has no overall total row'],
            ['Per-operator values in the Operator ranking', 'One row for every operator'],
            [
              "Only each category's configured columns",
              'Every column used by at least one selected category',
            ],
            ['Change against the previous period', "Only the chosen period's values"],
          ],
        },
      ],
    },
    {
      id: 'statistics-favorites',
      title: 'Favorite categories and parent categories',
      blocks: [
        {
          type: 'paragraph',
          text: 'As in Request Management, you can mark the categories you check most often as **favorites**, to find them at once on the tab row. Open the menu to the right of the tabs (**More (N)**, or the star when every tab fits on the row).',
        },
        {
          type: 'table',
          headers: ['Control', 'What it does'],
          rows: [
            ['Star next to a category', 'Adds the category to or removes it from your favorites. Favorites come first on the row and in a **Favorites** group at the top of the menu.'],
            ['**Select all** / **Deselect all**', 'Adds or removes every category listed in the menu; favorites of categories not currently selected in the filters are kept.'],
            ['**Show favorites only**', 'The row shows only your favorites (plus the open category). Available once at least one favorite is chosen.'],
            ['**Parent categories**', 'The row and the menu show only the main categories, without subcategories; off (the initial value) shows every category, subcategories included. An open subcategory stays visible.'],
          ],
        },
        {
          type: 'note',
          text: 'Favorites and **Show favorites only** are saved on your account and kept apart from the Request Management ones; **Parent categories** is remembered by the browser. These controls change only the visible tabs: the Overview, the figures and the Filters panel stay the same.',
        },
      ],
    },
    {
      id: 'statistics-filters',
      title: 'The statistics filters',
      blocks: [
        {
          type: 'paragraph',
          text: 'The quick period choices change the dates only. For everything else click **Filters** (or **Custom**) to open the **Report and statistics filters** panel: change the values and press **Apply** (or **Cancel**). **Reset filters** restores the initial values (From empty and To today, every category, site and operator, Everything mode): the change takes effect only after **Apply**. The same filters apply to charts and file.',
        },
        {
          type: 'table',
          headers: ['Filter', 'What it does', 'Default value'],
          rows: [
            ['From / To', 'The period considered, full days included. Either field, or both, can be left empty: only To = everything up to that date; only From = everything from that date on; both empty = no date limit.', 'From empty (from the start of the history), To today'],
            ['Categories', 'Which categories to include.', 'All'],
            ['Sites', 'Limits to the operators of those sites.', 'All'],
            ['Operators', 'Limits to certain GA2 operators.', 'All'],
            ['Rows to include', 'Total only, Operators only or Everything.', 'Everything'],
          ],
        },
        {
          type: 'note',
          text: 'When both are filled in, To cannot be earlier than From. The date used changes column by column (see the columns table). Unhandled Callbacks, Unhandled New Contacts and Potential Leads ignore the period and look at the situation today; their "(selected period)" versions use it.',
        },
        {
          type: 'list',
          items: [
            'First click on a category with subcategories: it selects only the category.',
            'Second click: it also adds every subcategory.',
            'Third click: it removes the category and its subcategories.',
          ],
        },
        {
          type: 'note',
          text: "Even selecting only the parent category, its row already counts the requests of the subcategories. At least one category is required; **Select all** selects or clears the whole list.",
        },
        {
          type: 'paragraph',
          text: "Sites and Operators only appear with Operators only or Everything. A request's site, here, is its GA2's site, not the request's own operational site; filtering by site leaves the requests without an operator excluded.",
        },
        {
          type: 'warning',
          text: 'With Total only the Sites and Operators filters do not apply: the total includes everyone. The choices stay saved for when you switch mode.',
        },
      ],
    },
    {
      id: 'statistics-saved-filters',
      title: 'Saved filters',
      blocks: [
        {
          type: 'paragraph',
          text: 'As in the tables, a filter selection is saved under a name and applied again with one click: for example a "Mario" filter with operator Mario and only the categories to look at for him. The **Saved filters** menu is top right, next to Generate report; the number next to it is how many filters you can use.',
        },
        {
          type: 'steps',
          items: [
            'Apply the filters you want to save (**Filters** panel: categories, sites, operators, rows).',
            'Open **Saved filters** and type a name at the bottom of the menu (at most 80 characters, different from your other filters).',
            'Pick **Private** (only you), **Everyone** (every statistics user) or **People** (only the colleagues you pick in **Recipients**) and press **Save view**.',
          ],
        },
        {
          type: 'table',
          headers: ['Action', 'How'],
          rows: [
            ['Apply a filter', 'Click its name. Categories, sites, operators and rows change; the period and the view stay as chosen. The filter equal to the applied selection shows a check mark.'],
            ['Delete a filter', 'Bin next to the name (only on your own filters), then confirm. To change one, apply it, change the filters, save it under a new name and delete the old one.'],
            ["Other users' filters", 'In the **Shared** group, with the name of who shared them: those shared with everyone and those shared with you in particular. They can be applied, not deleted.'],
            ['Recipients', 'Next to your own filter shared with people you see how many they are; hover to read the names. To change them, save the filter again with the right people and delete the old one.'],
          ],
        },
        {
          type: 'note',
          text: 'The period is not saved: a filter works for any period. If "every operator" or "every site" was selected, the filter also includes the ones added later. Operators, sites or categories you cannot see with your permissions are ignored; if none is left, all are used.',
        },
        {
          type: 'warning',
          text: 'Sharing a filter needs the **Saved filters - Publish shared filters** permission, the same as in the tables: without it the Everyone and People options do not appear.',
        },
      ],
    },
    {
      id: 'statistics-report-structure',
      title: 'Report structure',
      blocks: [
        {
          type: 'paragraph',
          text: 'Which categories appear is decided in **Configuration › Products › Product Categories**: **Visible in reports** puts the category in the report (subcategories inherit it and can force it to no, excluding their own too); **Report columns** picks the calculated columns. An excluded category is not counted even in the totals of the parent category.',
        },
        {
          type: 'paragraph',
          text: 'A request belongs to every category of at least one of its products, subcategories included: a request with products from two categories counts in both.',
        },
        {
          type: 'list',
          items: [
            'The rows of the file: categories appear in alphabetical order, each followed by its selected subcategories (also alphabetical).',
            'For each category: a TOTAL row, then operators in alphabetical order, and finally Unassigned.',
          ],
        },
        {
          type: 'note',
          text: 'An operator only appears if it has at least one value different from zero; Unassigned only if there are requests with no operator contributing to the counts.',
        },
        {
          type: 'paragraph',
          text: 'The columns of the file: first the fixed Category and GA2 (TOTAL, operator name or Unassigned), then the statistics columns used by at least one selected category. If a column is not configured for the row\'s category, the cell stays empty; a 0 means a configured column with no results.',
        },
      ],
    },
    {
      id: 'statistics-columns',
      title: 'The statistics columns',
      blocks: [
        {
          type: 'table',
          headers: ['Column', 'What it counts', 'Period and notes'],
          rows: [
            [
              'Calls Made',
              "The notes linked to the request and written by its GA2: every note counts as one call.",
              'Note creation date. Excludes requests still in the initial status of their workflow (Nuovo Contatto), deleted notes, general notes and notes written by others; always 0 for Unassigned.',
            ],
            [
              'Unhandled Callbacks',
              "Requests with a callback date of today or earlier, not yet closed.",
              "Ignores the period: it always looks at today's date.",
            ],
            [
              'Unhandled Callbacks (selected period)',
              'Requests not yet closed with a callback date within the period.',
              'Callback date; future callbacks count too if they fall in the period.',
            ],
            [
              'Unhandled New Contacts',
              'Requests currently in one of the statuses chosen for the column (usually "Nuovo Contatto").',
              'Ignores the period: requests created earlier count too.',
            ],
            [
              'Unhandled New Contacts (selected period)',
              'The same statuses as the previous column, only for the requests created in the period.',
              'Request creation date.',
            ],
            [
              'Potential Leads',
              'Requests currently in one of the statuses chosen for the column (for example "In trattativa").',
              'Ignores the period: it looks at the current status.',
            ],
            [
              'Potential Leads (selected period)',
              'The same statuses as the previous column, only for the requests created in the period.',
              'Request creation date. It looks at the current status: a request moved to a status not chosen (for example "Rimandata") does not count.',
            ],
            [
              'Enrolled',
              'Requests currently in one of the statuses chosen for the column (usually the positive closed ones).',
              'Request creation date. It looks at the current status: a request later moved to a status not chosen does not count.',
            ],
            ['Deals Closed', 'Like Enrolled, with the statuses chosen for this column.', 'Request creation date.'],
            ['Handover Sent', 'Like Enrolled, with the statuses chosen for this column (for Orientamento specialistico: "Da convocare").', 'Request creation date.'],
            [
              'Companies Added',
              'Company-type registries created in the period and linked as the client of a request.',
              'Registry creation date; in the TOTAL, each company counts once.',
            ],
            ['Classes In Progress', 'Not yet computed.', 'Always 0.'],
            ['Classes Starting', 'Not yet computed.', 'Always 0.'],
            [
              'Appointments Booked',
              'Requests moved directly from an "OK App. Fissato" status to the "Assegnato" status.',
              'Status change date; it still counts if the request later changes status. It is 0 in categories whose workflow lacks these two statuses.',
            ],
          ],
        },
        {
          type: 'note',
          text: 'In Companies Added the sum of the operator rows can exceed the TOTAL, if the same company is linked to requests of different operators. In the other columns the TOTAL equals the sum of the rows.',
        },
        {
          type: 'tip',
          text: 'For Appointments Booked, status changes are counted whether made from Request Management or from the Quotes module.',
        },
      ],
    },
    {
      id: 'statistics-column-statuses',
      title: 'Choosing the column statuses',
      blocks: [
        {
          type: 'paragraph',
          text: 'The Unhandled New Contacts, Potential Leads, Enrolled, Deals Closed and Handover Sent columns count only the requests currently in one of the working statuses chosen for that column. The "(selected period)" version of a column uses the same choice and also counts only the requests created in the period.',
        },
        {
          type: 'steps',
          items: [
            'Click **Columns and statuses** (the columns icon at the top right of the page). It needs the **Request Management Statistics › Edit** permission.',
            'In the **Column statuses** section pick the column from the tabs: the number in brackets is how many statuses are already chosen.',
            'Tick the statuses the column must count. Statuses are grouped by workflow (with the categories it applies to); **Default statuses** are the ones of requests without a workflow. **All** and **None** act on a single workflow; the search filters by workflow, category or status.',
            'Repeat for the other columns and press **Save**: the choice of every column is saved together (with the Conditional formatting changes, if any) and the page numbers refresh. **Reset** drops the unsaved changes.',
          ],
        },
        {
          type: 'note',
          text: 'A status not chosen counts in no column. To count something new, create the status in the workflow\'s **Offer status configurator** and then choose it here. A column with no status chosen is 0; which columns a category shows is still decided in Report columns of Product Categories.',
        },
      ],
    },
    {
      id: 'statistics-conditional-formatting',
      title: 'Conditional formatting',
      blocks: [
        {
          type: 'paragraph',
          text: 'As in Excel, you can color the operator cells when the value meets a condition, for example "If Unhandled callbacks is greater than 5 apply red". The color shows in the **Operator ranking** of every category, in the **By person** view and in the downloaded **Excel (XLSX)** file. On the page both the value and the bar under it take the color; without a rule values and bars stay neutral. The rules apply to every user.',
        },
        {
          type: 'steps',
          items: [
            'Click **Columns and statuses** and switch to the **Conditional formatting** section. It needs the **Request Management Statistics › Edit** permission.',
            'Click **Add rule**: the new rule appears at the top and reads as a sentence.',
            'Pick the **column**, the **condition** (greater than, greater than or equal to, less than, less than or equal to, equal to, not equal to, between) and the **value**, a whole number from 0 up. With "between" also enter the maximum value: both bounds are included.',
            'Pick the **color** among the ones offered: the **abcde** box shows the preview.',
            'Keep **All categories** or choose one or more categories. With chosen categories the column menu offers only the columns active in them. A subcategory is chosen on its own: a second click on the parent category adds its subcategories too.',
            'Use the arrows to move a rule, **Duplicate** to copy it, the bin to delete it, then press **Save**.',
          ],
        },
        {
          type: 'note',
          text: 'Each cell takes the first matching rule from the top: rules higher up take priority over the ones below. A rule with a missing or wrong value is marked in red and blocks saving until you fix it.',
        },
        {
          type: 'note',
          text: 'In the Excel file the color is worked out when you generate the file, on the file\'s numbers. The TOTAL row and empty cells are not colored; the CSV file has no colors. A category no longer in the report drops out of the rules; a rule that applied only to dropped categories is removed.',
        },
      ],
    },
    {
      id: 'statistics-export',
      title: 'Generate the file',
      blocks: [
        {
          type: 'steps',
          items: [
            'Check the filters in **Applied filters**.',
            'Click **Generate report** and pick **CSV** or **Excel (XLSX)**. The top of the menu shows the view the file will be created with.',
            'The report is always prepared in the background: you can keep working or close the page.',
            'When it is ready the bell (and an email, if you turned them on) tells you: download it from **My exports**.',
          ],
        },
        {
          type: 'paragraph',
          text: '**By-person file.** With the **By person** view the file has one row per GA2 operator (alphabetical, then Unassigned and finally TOTAL) and one column per category and column pair, headed for example "APL - Calls Made" or, for a subcategory, "APL - Specialist guidance - Calls Made". A 0 means the operator has no values in that category. Rows to include applies here too: with Operators only there is no TOTAL, with Total only there is only TOTAL. The file name contains -by-person (for example request-management-report-by-person-2026-09-14_2026-09-18.xlsx).',
        },
        {
          type: 'paragraph',
          text: '**Colors.** In the Excel file the cells of the operators and of Unassigned take the colors of the **Conditional formatting**, both in the by-category and in the by-person file.',
        },
        {
          type: 'paragraph',
          text: 'No separate notification arrives. The file is named, for example, request-management-report-2026-09-14_2026-09-18.xlsx (the From and To dates). With only one bound it becomes ...-from-DATE or ...-to-DATE; with no dates, just request-management-report.xlsx.',
        },
        {
          type: 'warning',
          text: 'If the preparation fails, "Report generation failed. Please try again." appears.',
        },
      ],
    },
    {
      id: 'statistics-faq',
      title: 'Statistics FAQ',
      blocks: [
        {
          type: 'list',
          items: [
            "**Why do I see 0?** The column is among those not yet computed; nothing happened in the period (check From and To); the notes belong to a user other than the GA2; the request is still in Nuovo Contatto; the site and operator picked have nothing in common; no status of the category's workflow is chosen for that column (see **Columns and statuses**).",
            '**Why is a cell empty instead of 0?** The column is not configured for that category: check Report columns in Product Categories.',
            "**Why doesn't an operator appear?** It has no values different from zero in the period, you picked Total only, it is excluded by the Operators or Sites filters, or you cannot see its requests with your permissions.",
            '**Why is "Unassigned" missing?** There are no requests without an operator contributing to the counts, or you filtered by site.',
            "**Why don't the parent's totals include a subcategory?** The subcategory has Visible in reports set to no, directly or by inheritance.",
            "**Why did an operator's numbers change after a transfer?** The counts look at the current operator: the previous operator's notes no longer count as calls.",
            "**Why don't some columns change with the period?** Unhandled Callbacks, Unhandled New Contacts and Potential Leads always look at the situation today. For the period figure use their \"(selected period)\" version, which you switch on in the category's Report columns.",
            '**Why is Enrolled 0 even though I have requests closed with a positive outcome?** Enrolled, Deals Closed and Handover Sent count the requests created in the chosen period: with today as the period, the ones created on earlier days are left out. Widen the From/To period, and check in **Columns and statuses** that the status is chosen for the column.',
            '**Why is the Overall total lower than the sum of the categories?** A request present in several selected categories counts once in the overall total.',
            '**Why do I not see the percentage change?** It needs a period with both From and To (All time or a single bound have no previous period); when the value is 0 both now and in the previous period no change is shown.',
          ],
        },
      ],
    },
  ],
}

export default guide
