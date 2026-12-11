import type { HelpSection } from '../../../types'

/** The integrations' exports of the Commesse table (spec 0456). */
export const exportSections: HelpSection[] = [
  {
    id: 'course-summary-export',
    title: 'Training courses summary',
    blocks: [
      {
        type: 'paragraph',
        text: 'While the Formalab integration is active, on the page of a training category (e.g. **Work orders** > **Formazione**) the table **Export** menu also offers **Training courses summary**: an Excel file with one row per work order of the table (same filters, search and sorting) with class, edition, site, advance, balance and the actual costs per item. It also needs the permission to view costs. Details in the **Formalab** guide.',
      },
    ],
  },
]
