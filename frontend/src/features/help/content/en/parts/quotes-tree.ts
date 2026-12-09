import type { HelpSection } from '../../../types'

/** The "Tree" tab of the Quotes page (spec 0447). */
export const quoteTreeSections: HelpSection[] = [
  {
    id: 'tree-view',
    title: 'Tree view',
    blocks: [
      {
        type: 'paragraph',
        text: 'Next to the breadcrumb of the **Quotes** page (and of its parent category pages) there are the **List** tab (list icon), the usual list, and the **Tree** tab (hierarchy icon). The Tree groups the quotes on up to **5 levels** of your choice and shows the totals of every group; it works like the Work orders Tree (presets, **Sort by**, one colour per level, **Search nodes**, **Expand all**, **Collapse all**, **CSV**, **Reset**, **Refresh**), and your choices stay saved in the browser.',
      },
      {
        type: 'paragraph',
        text: "The levels are **Business function**, **Parent category**, **Subcategory**, **Status** (the system status, as in the List tabs), **Workflow status** (statuses with the same name in different workflows form one group), **Company**, **Site**, **Operational site**, **Supervisor**, **Sales rep**, **Commercial partner**, **Reporter** and **Client** (the opportunity's). Business function and categories come from the products of the quote's **revenue lines**, as the List category filter; old linked categories count as their current category.",
      },
      {
        type: 'paragraph',
        text: "The columns are **Quotes** (how many), **Revenue**, **Costs** and **Margin** (the quote's net totals), **Margin %** (Margin over Revenue), **Accepted** (the quotes with an acceptance date), **% accepted** (Accepted over Quotes), **Clients** (how many different clients) and **Average €** (Revenue divided by Quotes). Costs, Margin and Margin % are shown only to whoever sees the quote costs, as in the List.",
      },
      {
        type: 'paragraph',
        text: 'The Tree shows **every quote you can see** in the List (on a parent category page, only those of the category): the filters and status tabs of the List do not apply, and on the Tree the status tabs are hidden. A quote with revenue lines in several categories appears under each, but every group and the **Total** count it once; those without a value for the level sit in **— N/A**. The icon in the last column opens the list of the quotes of the group; the **eye** opens the quote in a window without leaving the Tree.',
      },
    ],
  },
]
