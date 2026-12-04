import type { HelpSection } from '../../../types'

interface ParentCategoryMenuSectionArgs {
  /** The list's menu entry, e.g. "Commesse". */
  list: string
  /** The list's records, e.g. "le commesse". */
  records: string
  /** Whether the list shows the flexible-field columns of a category. */
  attributeColumns: boolean
}

/** The parent category menu pages of a list (spec 0439), shared by the Commesse, Opportunità and Offerte guides. */
export function parentCategoryMenuSection({ list, records, attributeColumns }: ParentCategoryMenuSectionArgs): HelpSection {
  const columns = attributeColumns ? ' e in fondo compaiono le colonne dei campi flessibili di quella categoria' : ''
  return {
    id: 'parent-category-menu',
    title: 'Pagine per categoria madre',
    blocks: [
      {
        type: 'paragraph',
        text: `Nel menu, la freccia accanto a **${list}** apre **Tutte** e una voce per ogni categoria madre su cui lavori (per esempio ISO, SOA, Sicurezza): sono le pagine separate del vecchio QNet, ma non sono scritte a mano. Quali voci compaiono e in che ordine lo decide il super-admin in **Develop › Impostazioni di sistema**: di partenza l'ordine del vecchio QNet, con le categorie [OLD] nascoste (i loro record rientrano comunque nella categoria attuale collegata); una categoria nuova compare da sola, in fondo. Vedi solo le categorie in cui sei abilitato (tutte se puoi vedere tutto). **Tutte** (o la voce **${list}** stessa) mostra invece tutto, come prima.`,
      },
      {
        type: 'paragraph',
        text: `Aprendo una voce l'elenco mostra solo ${records} di quella categoria madre, con tutte le sue sottocategorie, il titolo diventa per esempio **${list} · ISO**${columns}. Il filtro **Categoria madre** mostra la categoria della pagina; l'esportazione comprende solo quella categoria. Se nel filtro scegli un'altra categoria madre passi alla sua pagina, se è nel menu; altrimenti passi a **Tutte**, filtrata sulla categoria scelta (la scelta resta salvata come filtro di **Tutte**). Se svuoti il filtro, o scegli **Tutte**, passi a **Tutte** con tutte le categorie. Per vedere più categorie madri insieme usa la pagina **Tutte**. Anche da **Tutte**, se applichi il filtro **Categoria madre** su una sola categoria che ha la sua voce nel menu, passi alla sua pagina, con le sue colonne; gli altri filtri vengono con te e **Tutte** resta com'era. Con più categorie, o con una categoria senza voce nel menu, resti su **Tutte** filtrata. Gli altri filtri e le colonne sono quelli della pagina **${list}**: un filtro cambiato qui vale anche lì, dove la **Categoria madre** torna vuota.`,
      },
    ],
  }
}
