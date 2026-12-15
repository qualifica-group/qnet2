import { CourseSummaryExportItem } from '@/integrations/formalab/course-summary/course-summary-export-item'
import { LearnerStatementsExportItem } from '@/integrations/formalab/learner-statements-export/learner-statements-export-item'
import type { IntegrationWorkOrderExportItemsProps } from '@/integrations/types'

/** Formalab's entries of the Commesse grid's export menu: courses summary (spec 0456), learners' statements (spec 0460). */
export function FormalabWorkOrderExportItems(props: IntegrationWorkOrderExportItemsProps) {
  return (
    <>
      <CourseSummaryExportItem {...props} />
      <LearnerStatementsExportItem {...props} />
    </>
  )
}
