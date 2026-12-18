import { beforeAll, describe, expect, it } from 'vitest'
import i18n from '@/i18n'
import { buildTimeEntrySchema, type TimeEntryFormValues } from '@/features/time-entries/form/time-entry-schema'

function baseValues(overrides: Partial<TimeEntryFormValues> = {}): TimeEntryFormValues {
  return {
    title: 'Rientro cliente',
    date: '2026-09-14',
    task_type_id: 1,
    task_category_id: null,
    start_time: null,
    end_time: null,
    minutes: 60,
    // REQUIREMENT CHANGED (spec 0460): the note is mandatory (>= 10 characters), so the base values carry a valid one.
    notes: 'Rientro dal cliente',
    registry_id: null,
    opportunity_id: null,
    work_order_id: null,
    task_id: null,
    work_order_stage_id: null,
    ...overrides,
  }
}

beforeAll(async () => {
  await i18n.changeLanguage('it')
})

describe('buildTimeEntrySchema — AC-030', () => {
  const schema = () => buildTimeEntrySchema(i18n.t)

  it('accepts a minimal valid create payload', () => {
    expect(schema().safeParse(baseValues()).success).toBe(true)
  })

  it('requires a title when no task is linked', () => {
    const result = schema().safeParse(baseValues({ title: '' }))
    expect(result.success).toBe(false)
    expect(result.success ? [] : result.error.issues.map((issue) => issue.path[0])).toContain('title')
  })

  it('does not require a title once a task is linked (D-5)', () => {
    const result = schema().safeParse(baseValues({ title: '', task_id: 40 }))
    expect(result.success).toBe(true)
  })

  it('requires the date', () => {
    const result = schema().safeParse(baseValues({ date: '' }))
    expect(result.success).toBe(false)
  })

  it('requires the type', () => {
    const result = schema().safeParse(baseValues({ task_type_id: null }))
    expect(result.success).toBe(false)
  })

  it('rejects missing minutes', () => {
    const result = schema().safeParse(baseValues({ minutes: null }))
    expect(result.success).toBe(false)
  })

  it.each([0, 1441])('rejects minutes out of the 1..1440 range (%i)', (minutes) => {
    const result = schema().safeParse(baseValues({ minutes }))
    expect(result.success).toBe(false)
  })

  it('accepts the 1..1440 boundaries', () => {
    expect(schema().safeParse(baseValues({ minutes: 1 })).success).toBe(true)
    expect(schema().safeParse(baseValues({ minutes: 1440 })).success).toBe(true)
  })

  it('rejects an end time at or before the start time (D-6)', () => {
    const atStart = schema().safeParse(baseValues({ start_time: '09:00', end_time: '09:00' }))
    const beforeStart = schema().safeParse(baseValues({ start_time: '09:00', end_time: '08:30' }))
    expect(atStart.success).toBe(false)
    expect(beforeStart.success).toBe(false)
  })

  it('accepts an end time after the start time', () => {
    const result = schema().safeParse(baseValues({ start_time: '09:00', end_time: '10:30' }))
    expect(result.success).toBe(true)
  })
})

describe('buildTimeEntrySchema notes (spec 0460 AC-011)', () => {
  const schema = () => buildTimeEntrySchema(i18n.t)
  const notesMessages = (notes: string | null) => {
    const result = schema().safeParse(baseValues({ notes }))
    return result.success ? [] : result.error.issues.filter((issue) => issue.path[0] === 'notes').map((issue) => issue.message)
  }

  it.each([null, '', '         ', '123456789', '   123456789   '])('blocks the incomplete note %j with the dedicated message', (notes) => {
    expect(notesMessages(notes)).toEqual([i18n.t('timeEntries.form.notesTooShort', { count: 10 })])
  })

  it('accepts a note of exactly 10 characters, also surrounded by spaces', () => {
    expect(notesMessages('1234567890')).toEqual([])
    expect(notesMessages('  1234567890  ')).toEqual([])
  })

  it('leaves the note optional on a voce kept on a task it does not own (spec 0462 D-13)', () => {
    const result = buildTimeEntrySchema(i18n.t, false).safeParse(baseValues({ notes: null }))
    const issues = result.success ? [] : result.error.issues.filter((issue) => issue.path[0] === 'notes')
    expect(issues).toEqual([])
  })
})
