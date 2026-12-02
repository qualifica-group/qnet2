import type { HelpSection } from '../../../types'

/** The "Albero" tab of the Offerte page (spec 0447). */
export const quoteTreeSections: HelpSection[] = [
  {
    id: 'tree-view',
    title: 'Vista Albero',
    blocks: [
      {
        type: 'paragraph',
        text: "Accanto al percorso di navigazione della pagina **Offerte** (e delle sue pagine per categoria madre) ci sono i tab **Lista** (icona elenco), l'elenco di sempre, e **Albero** (icona gerarchia). L'Albero raggruppa le offerte su fino a **5 livelli** scelti da te e per ogni gruppo mostra i totali; funziona come l'Albero delle Commesse (preset, **Ordina per**, un colore per livello, **Cerca nei nodi**, **Espandi tutto**, **Comprimi tutto**, **CSV**, **Reimposta**, **Aggiorna**), e le scelte restano salvate nel browser.",
      },
      {
        type: 'paragraph',
        text: "I livelli sono **Funzione aziendale**, **Categoria madre**, **Sottocategoria**, **Stato** (lo stato di sistema, come nei tab della Lista), **Stato lavorazione** (gli stati con lo stesso nome in workflow diversi formano un solo gruppo), **Società**, **Sede**, **Sede operativa**, **Responsabile**, **Commerciale**, **Partner commerciale**, **Segnalatore** e **Anagrafica** (quella dell'opportunità). Funzione aziendale e categorie vengono dai prodotti delle **righe di ricavo** dell'offerta, come il filtro per categoria della Lista; le categorie vecchie collegate contano come la loro categoria attuale.",
      },
      {
        type: 'paragraph',
        text: "Le colonne sono **Offerte** (quante), **Ricavi**, **Costi** e **Margine** (i totali netti dell'offerta), **Margine %** (Margine su Ricavi), **Accettate** (le offerte con una data di accettazione), **% accettazione** (Accettate su Offerte), **Clienti** (quante anagrafiche diverse) e **Ticket €** (Ricavi diviso Offerte). Costi, Margine e Margine % li vede solo chi vede i costi delle offerte, come nella Lista.",
      },
      {
        type: 'paragraph',
        text: "L'Albero mostra **tutte le offerte che puoi vedere** nella Lista (nella pagina di una categoria madre, solo quelle della categoria): i filtri e i tab di stato della Lista non si applicano, e sull'Albero i tab di stato non compaiono. Un'offerta con righe di ricavo in più categorie compare sotto ciascuna, ma ogni gruppo e il **Totale** la contano una volta sola; quelle senza un valore per il livello stanno in **— N/D**. L'icona nell'ultima colonna apre l'elenco delle offerte del gruppo; l'**occhio** apre l'offerta in una finestra senza lasciare l'Albero.",
      },
    ],
  },
]
