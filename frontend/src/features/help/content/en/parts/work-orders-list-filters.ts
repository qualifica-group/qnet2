import type { HelpSection } from '../../../types'
import { parentCategoryMenuSection } from './parent-category-menu'

/** List filters of the work-orders guide and its parent category pages (spec 0439), split out to stay under the file-size limit. */
export const listFilterSections: HelpSection[] = [
    {
      id: 'list-filters',
      title: "Default filters, category and client",
      blocks: [
        {
          type: 'paragraph',
          text: "As in the old QNet, the filters of the **Work orders** page sit above the list, with no frame. The **funnel** icon in the table header, beside the three dots, shows and hides them together with the **saved filters**, and you find them as you left them (open or closed) on later visits too, in the browser you are using; while they are hidden the funnel shows how many filters are active. The filters are: **Title** (the work orders whose title contains the typed text), **Client**, **Month**, **Parent category**, **Subcategory**, **Supervisors** and **Participants**. **Subcategory** appears only once a **Parent category** is picked (and always on the parent category pages) and lists only the categories under the picked ones, including those of the linked old categories: it narrows to the work orders of those subcategories; emptying the **Parent category** hides it and it no longer filters. In every drop-down list you can type to search the entry. There are no **Apply** and **Reset** buttons: the list updates by itself as soon as you pick an entry or stop typing; to remove a filter empty the field (with the **X** in the drop-down lists). The applied filters show in the table header, beside the row count, each with its own **X**, followed by **Clear all**. **Month** keeps the work orders whose **start date** falls in that month of the **current year**, as in the old QNet: for another year use the filter of the **Start date** column. This page has no quick search: to search by code use the filter of the **Work order no.** column.",
        },
        {
          type: 'paragraph',
          text: "When it opens, the **Work orders** page shows every record your profile lets you see, without an **Assignment** filter: if you may see everything you see everything, otherwise you see the work orders where you are **Supervisor** or **Participant** (and those of your site or competence, when your profile grants it). **Parent category** starts empty, and empty stands for every parent category you are enabled on: if you are enabled on all of them you see the work orders of every category, otherwise the work orders of your categories (with all their subcategories) plus those of any category where you are **Supervisor** or **Participant**: a work order assigned to you outside your competence stays in the list. Opening the field's list you find only the parent categories you can pick: all of them if you are enabled on everything, otherwise only yours. Pick one or more to narrow it down (on the **Work orders** page the list updates at once, on **Project work orders** press **Apply**): you see only the work orders of those categories (those of other categories where you are Supervisor or Participant leave the list too) and your choice is saved.",
        },
        {
          type: 'paragraph',
          text: "If you may see everything (for example with the admin role) you are enabled on every parent category, whatever your competence. Otherwise the categories you are enabled on are the competence categories of your profile (the assignment scope); if you have no competence categories **Parent category** limits nothing. The filters never widen what your profile can see.",
        },
        {
          type: 'paragraph',
          text: "In **Client** you can pick one or more clients (**Project work orders** also has **Product category**, that category only). The filters never widen what you can see: your profile's visibility rules still apply. A work order falls under a category if the category is among the products on the **revenue rows of the offers it comes from**: the linked offer and, for a multi-offer work order, the offers of the rows it holds. Cost rows do not count. For a multi-offer work order the client of each offer counts too.",
        },
        {
          type: 'paragraph',
          text: "The flexible-field columns appear at the end of the list when **Parent category** points to a single current parent category (for example ISO). On the **Work orders** page (and its parent category pages) they are the fields of the parent category **and of all its subcategories**, since many fields live only on a subcategory (for example **Totale Ricevuto Regione** on the GOL classes of Formazione): the cell stays empty, and read-only, on the work orders that field does not apply to. Picking one or more **Subcategories** shows only their fields. Choosing a current parent category also brings in the records of the linked legacy categories (for example [OLD] ISO), which do not appear as separate options in the filter, and the columns are those of the current category first, then those of the legacy ones. With two different current parent categories you see the records of both but no columns; the same with an empty **Parent category**. Picking a linked legacy category stands for its current category and the whole group. An old field linked to its **Current field** (see the Attributes guide) shares the current field's column: it shows the new field's value on new work orders and the old field's on old ones, and filter, sort and export work on both; editing the cell writes the field that work order has. Two unlinked fields with the same name show in two columns. They are the work order's own fields: they can be sorted, filtered and exported; if you may edit work orders they are edited in the cell, except when the field does not concern that work order (the cell stays read-only). The values can still be read in the detail too. The **Verifiche ispettive** appear as the **Data verifica ispettiva** column: the date of the inspection marked active, blank when no row is active; inspections are managed in the work order detail.",
        },
        {
          type: 'note',
          text: "The limit to your categories with an empty **Parent category** applies only on the **Work orders** page: on **Project work orders** the empty field does not filter (its list still shows only the parent categories you are enabled on), and the field does not appear in the **Work orders** sections of a contract or a client. The export follows the active filters.",
        },
      ],
    },
    parentCategoryMenuSection({ list: 'Work orders', records: 'work orders', attributeColumns: true }),
]
