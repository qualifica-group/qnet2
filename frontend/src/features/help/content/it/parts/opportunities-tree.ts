import type { HelpSection } from '../../../types'

/** The "Albero" tab of the Opportunita' page (spec 0447). */
export const opportunityTreeSections: HelpSection[] = [
  {
    id: 'tree-view',
    title: 'Vista Albero',
    blocks: [
      {
        type: 'paragraph',
        text: "Accanto al percorso di navigazione della pagina **Opportunità** (e delle sue pagine per categoria madre) ci sono i tab **Lista** (icona elenco), l'elenco di sempre, e **Albero** (icona gerarchia). L'Albero raggruppa le opportunità su fino a **5 livelli** scelti da te e per ogni gruppo mostra i totali; funziona come l'Albero delle Commesse (preset, **Ordina per**, un colore per livello, **Cerca nei nodi**, **Espandi tutto**, **Comprimi tutto**, **CSV**, **Reimposta**, **Aggiorna**), e le scelte restano salvate nel browser.",
      },
      {
        type: 'paragraph',
        text: "I livelli sono **Funzione aziendale**, **Categoria madre**, **Sottocategoria**, **Stato**, **Sede operativa**, **Responsabile**, **Commerciale**, **Partner commerciale**, **Segnalatore** e **Anagrafica**. Funzione aziendale e categorie vengono dalle righe **Funzione aziendale + categoria** dell'opportunità (la funzione è sempre quella attuale della categoria; le categorie vecchie collegate contano come la loro categoria attuale). Lo **Stato** è lo stato di sistema delle sue offerte, come nei tab di stato della Lista: un'opportunità con offerte in stati diversi compare sotto ciascuno, una senza offerte sta sotto **Aperto**.",
      },
      {
        type: 'paragraph',
        text: "Le colonne sono **Opportunità** (quante), **Valore stimato** (somma del valore stimato), **Valore ponderato** (valore stimato per la probabilità di successo; senza probabilità conta zero), **Probabilità media %** (Valore ponderato su Valore stimato), **Offerte** (quante offerte hanno le opportunità del gruppo), **Clienti** (quante anagrafiche diverse) e **Ticket €** (Valore stimato diviso Opportunità).",
      },
      {
        type: 'paragraph',
        text: "L'Albero mostra **tutte le opportunità che puoi vedere** nella Lista (nella pagina di una categoria madre, solo quelle della categoria): i filtri e i tab di stato della Lista non si applicano, e sull'Albero i tab di stato non compaiono. Ogni gruppo e il **Totale** contano un'opportunità una volta sola; quelle senza un valore per il livello stanno in **— N/D**. L'icona nell'ultima colonna apre l'elenco delle opportunità del gruppo; l'**occhio** apre l'opportunità in una finestra senza lasciare l'Albero.",
      },
    ],
  },
]
