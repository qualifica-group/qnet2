import { beforeAll, describe, expect, it } from 'vitest'
import i18n from '@/i18n'
import {
  buildTaskTimeEntrySchema,
  type TaskTimeEntryFormValues,
} from '@/features/time-entries/task/task-time-entry-schema'

function baseValues(overrides: Partial<TaskTimeEntryFormValues> = {}): TaskTimeEntryFormValues {
  return {
    title: '',
    date: '2026-09-14',
    task_type_id: 1,
    task_category_id: null,
    start_time: null,
    end_time: null,
    minutes: 60,
    notes: 'Lavoro svolto per il cliente',
    registry_id: null,
    opportunity_id: null,
    work_order_id: null,
    task_id: null,
    ...overrides,
  }
}

beforeAll(async () => {
  await i18n.changeLanguage('it')
})

// REQUIREMENT CHANGED (spec 0462 D-13): the note of a voce registered from a task is optional.
describe('buildTaskTimeEntrySchema notes (spec 0462 D-13)', () => {
  const schema = () => buildTaskTimeEntrySchema(i18n.t)
  const notesMessages = (notes: string | null) => {
    const result = schema().safeParse(baseValues({ notes }))
    return result.success ? [] : result.error.issues.filter((issue) => issue.path[0] === 'notes').map((issue) => issue.message)
  }

  it('accepts valid values', () => {
    expect(schema().safeParse(baseValues()).success).toBe(true)
  })

  it.each([null, '', '         ', '123456789', '   123456789   '])('accepts the short or missing note %j', (notes) => {
    expect(notesMessages(notes)).toEqual([])
  })

  it('accepts a note of exactly 10 characters, also surrounded by spaces', () => {
    expect(notesMessages('1234567890')).toEqual([])
    expect(notesMessages('  1234567890  ')).toEqual([])
  })
})
