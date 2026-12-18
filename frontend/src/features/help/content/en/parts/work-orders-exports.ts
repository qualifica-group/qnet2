import type { HelpSection } from '../../../types'

/** The integrations' exports of the Commesse table (spec 0456). */
export const exportSections: HelpSection[] = [
  {
    id: 'course-summary-export',
    title: 'Training courses summary',
    blocks: [
      {
        type: 'paragraph',
        text: 'While the Formalab integration is active, on the page of a training category (e.g. **Work orders** > **Formazione**) the table **Export** menu also offers **Training courses summary**: an Excel file with one row per work order of the table (same filters, search and sorting) with class, edition, site, advance, balance and the actual costs per item. It also needs the permission to view costs. As with the table export, the **Export data** panel shows its status and then **Download file**. Details in the **Formalab** guide.',
      },
    ],
  },
  {
    id: 'learner-statements-export',
    title: 'Learners\' accounting statement of the selected work orders',
    blocks: [
      {
        type: 'paragraph',
        text: 'While the Formalab integration is active, tick the work orders in the first column of the table: if at least one has the learners\' accounting statement (training work order with the Formalab class chosen), the **Export** menu offers **Learners\' accounting statement**. It downloads an Excel file with a **Riepilogo** sheet and one sheet per work order with the statement, prepared in the background: the **Export data** panel shows its status and then **Download file**, as with the table export. It also needs the permission to view costs. Details in the **Formalab** guide.',
      },
    ],
  },
]
