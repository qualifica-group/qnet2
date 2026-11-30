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
        text: `In the menu, the arrow next to **${list}** opens **All** and one entry for each parent category you work on (for example ISO, SOA, Safety): they are the separate pages of the old QNet, but they are not written by hand. The entries are the current, active parent categories, in alphabetical order, and a new category shows up by itself; [OLD] categories have no entry of their own, their records fall under the linked current category. You only see the categories you are enabled for (all of them if you can see everything). **All** (or the **${list}** entry itself) still shows everything, as before.`,
      },
      {
        type: 'paragraph',
        text: `Opening an entry shows only the ${records} of that parent category, with all its subcategories, and the title becomes for example **${list} · ISO**${columns}. The **Parent category** filter is not shown, because the page decides the category; the export covers only that category. The other filters and the columns are those of the **${list}** page: a filter changed here applies there too, where **Parent category** goes back to empty.`,
      },
    ],
  }
}
