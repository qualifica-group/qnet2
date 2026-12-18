import type { SupplierCommissionDirection } from '@/features/commission-configurations/types'
import {
  defaultProductSupplierOf,
  productCostFor,
  productPriceFor,
  productSuppliersOf,
  type ProductSupplierOption,
} from '@/features/products/product-suppliers'
import { isPristineLineRow } from '@/features/quotes/quote-line-values'
import type { QuoteLineFormValues } from '@/features/quotes/quote-schema'
import type { QuoteProductForSelectItem } from '@/features/quotes/quote-product-select'

/** What a picked product brings to a revenue row besides its prices (spec 0202 D-12). */
export interface LineCommissionDefaults {
  commissions: QuoteLineFormValues['commissions']
  supplierCommissionDirection: SupplierCommissionDirection | null
}

/** Which of the product's two prices the tab precompiles from (D-6). */
export type QuoteLineVariant = 'revenue' | 'cost'

/** A freshly-added row: every field empty, matching the schema's nullable-per-field shape. */
export const EMPTY_LINE_ROW: QuoteLineFormValues = {
  product_id: null,
  quantity: null,
  // Filled from the picked product's `meta` as a preview; congelated
  // server-side on save (spec 0088, D-5).
  unit_of_measure: null,
  unit_price: null,
  vat_rate_id: null,
  commissions: [],
}

/**
 * A freshly-added row with its own stable client-only identity (spec 0144
 * D-7): never the SAME frozen `EMPTY_LINE_ROW` reference twice, or two blank
 * rows would collide the moment both get a product and become real
 * candidates for cost association.
 */
export function createEmptyLineRow(): QuoteLineFormValues {
  return { ...EMPTY_LINE_ROW, client_key: crypto.randomUUID() }
}

/**
 * The quantity a row opens on as soon as it carries a product, wherever the
 * product lands on it: manual pick (`setProduct` below), deep-link seeding
 * (`quote-form-body.tsx`) and the mono-product autofill of Gestione Richieste
 * (`use-offer-lines-autofill.ts`). Both the schema (`quote-schema.ts`) and the
 * backend (`QuoteLineRules`, `gt:0`) reject an empty quantity AND 0, so a
 * picked row left empty simply blocks the save until the operator types the
 * only value that is ever the starting point (user directive 2026-09-09).
 */
export const DEFAULT_LINE_QUANTITY = 1

interface UseQuoteLinesFieldArgs {
  value: QuoteLineFormValues[]
  onChange: (rows: QuoteLineFormValues[]) => void
  /** Which of the product's own prices precompiles `unit_price` (D-6): `price` on Offer rows, `cost` on Cost rows. */
  variant: QuoteLineVariant
  /**
   * Feeds the shared VAT-percent cache (`use-quote-form.ts`) so the live
   * summary preview stays accurate the moment a product is picked
   * (AC-071/AC-074) — the `vat-rates/for-select` picker itself never exposes
   * a percentage, only the product's own `meta` does.
   */
  rememberVatRatePercent: (vatRateId: number, percent: number) => void
}

/** The row fields a picked product precompiles. */
type ProductRowValues = Pick<
  QuoteLineFormValues,
  'product_id' | 'unit_of_measure' | 'unit_price' | 'vat_rate_id' | 'supplier_id' | 'supplier' | 'product_suppliers'
>

/**
 * The row values a picked product precompiles (AC-074, D-6; spec 0320 D-4):
 * the product's VAT rate on a revenue row, the 0% cost rate on a cost row
 * (costs carry no VAT, user decision 2026-11-24), the product's default supplier (null when it has none) and the
 * price of the tab's own variant — the default supplier's sale price on a
 * revenue row, its cost on a cost row (the standard price/cost without suppliers, rev.2 D-16).
 * Pure, so the deep-link seeding path (an offer opened with products already
 * chosen, user directive 2026-08-31) fills its rows exactly like a manual pick.
 */
export function lineValuesFromProduct(item: QuoteProductForSelectItem, variant: QuoteLineVariant): ProductRowValues {
  const defaultSupplier = defaultProductSupplierOf(item.meta)
  const defaultSupplierId = defaultSupplier?.supplier_id ?? null
  const priceSource =
    variant === 'revenue' ? productPriceFor(item.meta, defaultSupplierId) : productCostFor(item.meta, defaultSupplierId)

  return {
    product_id: item.id,
    // Display-only preview of what the save will congelate on the line
    // (spec 0088, D-5): without it the row's unit column stays "—" for the
    // whole create/edit, even though the product always carries a unit.
    unit_of_measure: item.meta.unit_of_measure,
    unit_price: priceSource,
    vat_rate_id: variant === 'revenue' ? item.meta.vat_rate_id : (item.meta.cost_vat_rate?.id ?? null),
    supplier_id: defaultSupplier?.supplier_id ?? null,
    supplier: defaultSupplier ? { id: defaultSupplier.supplier_id, name: defaultSupplier.name } : null,
    product_suppliers: productSuppliersOf(item.meta),
  }
}

/**
 * Same precompilation as `lineValuesFromProduct`, but never leaves
 * `unit_price` null (spec 0114 D-5/D-9): a simplified row has no input to
 * fix an absent product price with, and the shared row schema requires a
 * number to submit at all, so the preview congeals to 0 exactly as the
 * server does. Kept apart from `lineValuesFromProduct` — shared with the
 * Offerte module (D-3) — rather than adding a flag to it. Exported so the
 * mono-product autofill (`use-offer-lines-autofill.ts`) seeds a row with the
 * exact same coercion a manual pick applies.
 */
export function simplifiedLineValuesFromProduct(
  item: QuoteProductForSelectItem,
  variant: QuoteLineVariant,
): ProductRowValues {
  const base = lineValuesFromProduct(item, variant)
  return { ...base, unit_price: base.unit_price ?? 0 }
}

interface AppendProductRowsOptions {
  /** Spec 0077: `1` under a `single` category, `MAX_LINES_PER_TAB` otherwise. */
  maxRows: number
  variant: QuoteLineVariant
  /** Spec 0114: congeal the row as the server does (Gestione Richieste only). */
  simplified?: boolean
  /** The quote's rows may repeat a product (spec 0269 D-3); Gestione Richieste skips one already on the card. */
  allowDuplicates?: boolean
  /** Further values per product, e.g. the commission defaults a revenue pick brings (spec 0269 D-6). */
  extraFor?: (product: QuoteProductForSelectItem) => Partial<QuoteLineFormValues>
}

/**
 * One new row per product, precompiled exactly as a manual pick (spec 0269
 * D-7): pristine rows are filled first, the rest appended up to `maxRows`.
 * Every row gets its own `client_key` (`createEmptyLineRow`), which the cost
 * rows associate to. Returns the SAME array when nothing was added, so the
 * caller can skip the write.
 */
export function appendProductRows(
  rows: QuoteLineFormValues[],
  products: QuoteProductForSelectItem[],
  { maxRows, variant, simplified = false, allowDuplicates = false, extraFor }: AppendProductRowsOptions,
): QuoteLineFormValues[] {
  const next = [...rows]
  let added = false

  for (const product of products) {
    if (!allowDuplicates && next.some((row) => row.product_id === product.id)) {
      continue
    }

    const row: QuoteLineFormValues = {
      ...createEmptyLineRow(),
      ...(simplified ? simplifiedLineValuesFromProduct(product, variant) : lineValuesFromProduct(product, variant)),
      quantity: DEFAULT_LINE_QUANTITY,
      ...extraFor?.(product),
    }
    const pristineIndex = next.findIndex(isPristineLineRow)

    if (pristineIndex !== -1) {
      next[pristineIndex] = row
    } else if (next.length < maxRows) {
      next.push(row)
    } else {
      continue
    }

    added = true
  }

  return added ? next : rows
}

/**
 * Owns one tab's (`offer_lines`/`cost_lines`) in-place row editing: remove,
 * field patches and the product-driven precompilation (AC-074). New rows come
 * from `appendProductRows`; the channels' own caches (typology summary,
 * product names) are fed by the line editor's `onProductsPicked`.
 */
export function useQuoteLinesField({
  value,
  onChange,
  variant,
  rememberVatRatePercent,
}: UseQuoteLinesFieldArgs) {
  const removeRow = (index: number) => onChange(value.filter((_, rowIndex) => rowIndex !== index))

  const setField = (index: number, patch: Partial<QuoteLineFormValues>) =>
    onChange(value.map((row, rowIndex) => (rowIndex === index ? { ...row, ...patch } : row)))

  /**
   * Precompiles `unit_price`/`vat_rate_id`/`unit_of_measure` from the picked product's `meta`
   * (AC-074, D-6) and opens an empty quantity on `DEFAULT_LINE_QUANTITY`;
   * clearing the product only clears its own id, leaving quantity/price/rate
   * exactly as the user left them. `simplified` (spec 0114) forces the
   * quantity to `DEFAULT_LINE_QUANTITY` on every pick — not just an empty one
   * — and never leaves `unit_price` null: a simplified row carries no input
   * to correct either with, so the preview must already match what the
   * server congeals.
   */
  const setProduct = (
    index: number,
    productId: number | null,
    item: QuoteProductForSelectItem | null,
    defaults?: LineCommissionDefaults,
    simplified = false,
  ) => {
    if (productId === null || !item) {
      setField(index, { product_id: null, unit_of_measure: null, supplier_id: null, supplier: null, product_suppliers: undefined })
      return
    }

    if (item.meta.vat_rate_id !== null && item.meta.vat_rate !== null) {
      rememberVatRatePercent(item.meta.vat_rate_id, Number(item.meta.vat_rate))
    }

    onChange(
      value.map((row, rowIndex) =>
        rowIndex === index
          ? {
              ...row,
              ...(simplified
                ? simplifiedLineValuesFromProduct(item, variant)
                : lineValuesFromProduct(item, variant)),
              // A quantity the operator has already typed is never
              // overwritten: only an empty row gets the default. Simplified
              // rows have no way to type one, so the default always applies.
              ...(simplified || row.quantity === null ? { quantity: DEFAULT_LINE_QUANTITY } : {}),
              ...(defaults
                ? {
                    commissions: defaults.commissions,
                    supplier_commission_direction: defaults.supplierCommissionDirection,
                  }
                : {}),
            }
          : row,
      ),
    )
  }

  /**
   * Spec 0320 D-4/D-7, rev.2 D-17: a supplier pick on a row. The row takes
   * the new supplier's price (revenue) or cost (cost) as its unit price; a
   * revenue row also takes the commission defaults the new supplier brings
   * (`defaults`, resolved by the caller like a product change). A cost row
   * whose supplier earns a commission is free of charge: price 0 (rev.3 D-23).
   */
  const setSupplier = (
    index: number,
    option: ProductSupplierOption,
    defaults?: LineCommissionDefaults,
    freeOfCharge = false,
  ) =>
    setField(index, {
      supplier_id: option.supplier_id,
      supplier: { id: option.supplier_id, name: option.name },
      unit_price: freeOfCharge ? 0 : Number(variant === 'revenue' ? option.price : option.cost),
      ...(defaults
        ? { commissions: defaults.commissions, supplier_commission_direction: defaults.supplierCommissionDirection }
        : {}),
    })

  return { removeRow, setField, setProduct, setSupplier }
}
