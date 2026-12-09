import type { HelpSection } from '../../../types'

interface ParentCategoryMenuSectionArgs {
  /** The list's menu entry, e.g. "Work orders". */
  list: string
  /** The list's records, e.g. "work orders". */
  records: string
  /** Whether the list shows the flexible-field columns of a category. */
  attributeColumns: boolean
}

/** The parent category menu pages of a list (spec 0439), shared by the Work orders, Opportunities and Quotes guides. */
export function parentCategoryMenuSection({ list, records, attributeColumns }: ParentCategoryMenuSectionArgs): HelpSection {
  const columns = attributeColumns ? ', and the flexible-field columns of that category appear at the end' : ''
  return {
    id: 'parent-category-menu',
    title: 'Parent category pages',
    blocks: [
      {
        type: 'paragraph',
        text: `In the menu, the arrow next to **${list}** opens **All** and one entry for each parent category you work on (for example ISO, SOA, Safety): they are the separate pages of the old QNet, but they are not written by hand. Which entries show and in which order is decided by the super-admin in **Develop › System settings**: at first the old QNet order, with the [OLD] categories hidden (their records still fall under the linked current category); a new category shows up by itself, last. You only see the categories you are enabled for (all of them if you can see everything). **All** (or the **${list}** entry itself) still shows everything, as before.`,
      },
      {
        type: 'paragraph',
        text: `Opening an entry shows only the ${records} of that parent category, with all its subcategories, and the title becomes for example **${list} · ISO**${columns}. The **Parent category** filter shows the page's category; the export covers only that category. Picking another parent category in the filter moves you to its page, if it is in the menu; otherwise to **All**, filtered on the chosen category (the choice stays saved as the **All** filter). Emptying the filter, or picking **All**, moves you to **All** with every category. To see several parent categories together use the **All** page. From **All** too, applying the **Parent category** filter on a single category that has its menu entry moves you to its page, with its columns; the other filters come along and **All** stays as it was. With several categories, or one with no menu entry, you stay on **All**, filtered. The other filters and the columns are those of the **${list}** page: a filter changed here applies there too, where **Parent category** goes back to empty.`,
      },
    ],
  }
}
