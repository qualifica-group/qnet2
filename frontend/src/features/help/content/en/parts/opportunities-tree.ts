import type { HelpSection } from '../../../types'

/** The "Tree" tab of the Opportunities page (spec 0447). */
export const opportunityTreeSections: HelpSection[] = [
  {
    id: 'tree-view',
    title: 'Tree view',
    blocks: [
      {
        type: 'paragraph',
        text: 'Next to the breadcrumb of the **Opportunities** page (and of its parent category pages) there are the **List** tab (list icon), the usual list, and the **Tree** tab (hierarchy icon). The Tree groups the opportunities on up to **5 levels** of your choice and shows the totals of every group; it works like the Work orders Tree (presets, **Sort by**, one colour per level, **Search nodes**, **Expand all**, **Collapse all**, **CSV**, **Reset**, **Refresh**), and your choices stay saved in the browser.',
      },
      {
        type: 'paragraph',
        text: "The levels are **Business function**, **Parent category**, **Subcategory**, **Status**, **Operational site**, **Supervisor**, **Sales rep**, **Commercial partner**, **Reporter** and **Client**. Business function and categories come from the opportunity's **Business function + category** rows (the function is always the category's current one; old linked categories count as their current category). **Status** is the system status of its quotes, as in the status tabs of the List: an opportunity with quotes in different statuses appears under each, one without quotes sits under **Open**.",
      },
      {
        type: 'paragraph',
        text: 'The columns are **Opportunities** (how many), **Estimated value** (sum of the estimated value), **Weighted value** (estimated value times the success probability; without a probability it counts zero), **Average probability %** (Weighted value over Estimated value), **Quotes** (how many quotes the opportunities of the group have), **Clients** (how many different clients) and **Average €** (Estimated value divided by Opportunities).',
      },
      {
        type: 'paragraph',
        text: 'The Tree shows **every opportunity you can see** in the List (on a parent category page, only those of the category): the filters and status tabs of the List do not apply, and on the Tree the status tabs are hidden. Every group and the **Total** count an opportunity once; those without a value for the level sit in **— N/A**. The icon in the last column opens the list of the opportunities of the group; the **eye** opens the opportunity in a window without leaving the Tree.',
      },
    ],
  },
]
