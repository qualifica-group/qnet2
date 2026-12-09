import type { HelpSection } from '../../../types'

/** The "Albero" tab of the Commesse page (spec 0445), split out to stay under the file-size limit. */
export const treeSections: HelpSection[] = [
  {
    id: 'tree-view',
    title: 'Tree view',
    blocks: [
      {
        type: 'paragraph',
        text: "Next to the breadcrumb of the **Work orders** page (and of its parent category pages) there are the **List** tab (list icon), the usual list, and the **Tree** tab (hierarchy icon). The tree groups the work orders on levels you choose and shows the totals of every group. The chosen tab stays in the page address: reloading or sharing the link reopens the same view. The **Project work orders** page has the same tree, on the project work orders only.",
      },
      {
        type: 'paragraph',
        text: "Choose up to **5 levels** with **Level 1** ... **Level 5**, among **Business function**, **Parent category**, **Subcategory**, **Company**, **Site**, **Operational site**, **Work order status**, **Workflow status**, **Supervisor**, **Sales rep**, **Commercial partner**, **Reporter** and **Client**. Site, Operational site, Sales rep, Commercial partner and Reporter are those of the offer the work order comes from (Site and Operational site are the work order's own when it was born without an offer). Parent category and Subcategory come from the products of the work order's revenue lines: the parent category is the root of the tree (linked old categories, for example [OLD] FORMAZIONE, count as their current one), the subcategory is the product's category. A level is enabled once the previous one is set and offers only the items not already used above; **None** removes that level and the following ones. The **Presets** buttons set the most used combinations in one click. **Sort by** sorts the groups of every level, highest value first; you can also click a column header. Every level has its own colour (dot next to **Level N**, in the **Path** and bar at the start of the rows), so you see at once which level a row is on. Your last choices are kept in the browser you are using.",
      },
      {
        type: 'paragraph',
        text: "The columns are fixed and do not depend on the List ones: **Work orders** (how many), **Revenue** (the effective revenue of the lines, like the Total revenue column), **Gross margin** (Revenue minus the actual costs of the work order: manual costs, committed orders and payable documents, payslips excluded, as in the Costs panel), **Margin %** (Gross margin over Revenue), **Collected** (the collections of the work order's proformas and invoices brought to the net of VAT, so they compare with Revenue), **% Coll.** (Collected over Revenue), **To collect** (Revenue minus Collected), **Clients** (how many distinct clients) and **Average €** (Revenue divided by Work orders). With zero Revenue the percentages stay empty. Only who sees the contract data and the costs of the work order sees the amounts; the others see only Work orders and Clients.",
      },
      {
        type: 'paragraph',
        text: "The tree shows **every work order you can see** (on a parent category page, only that category's): the List filters and phase tabs do not apply. A work order with several Supervisors or business functions sits under each of them, but every group and the **Total** at the top count it once, which is why the groups can add up to more than the total. Work orders without a value for the level are in the **— N/A** group. Workflow statuses with the same name in different workflows make one group.",
      },
      {
        type: 'paragraph',
        text: "Above the table: the **Path** of the chosen levels, **Search nodes** (filters by name, keeping the groups that contain the match in view), **Expand all** and **Collapse all**, **CSV** (downloads the table), **Reset** (brings levels and sort back to their initial values, clears the search and collapses every group) and **Refresh** (recalculates the totals; the time of the last calculation is shown beside it). The icon in the last column opens a window with **every work order of the group** (on the **Total** row, every one of the tree): code, title, client, status, workflow status and, if you see them, revenue, gross margin and collected. The **eye** of a row opens the work order in a modal, without leaving the tree; saving refreshes the totals.",
      },
    ],
  },
]
