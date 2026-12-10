import type { HelpSection } from '../../../types'

/** The integrations' exports of the Commesse table (spec 0456). */
export const exportSections: HelpSection[] = [
  {
    id: 'course-summary-export',
    title: 'Riepilogo corsi formazione',
    blocks: [
      {
        type: 'paragraph',
        text: 'Con l\'integrazione Formalab attiva, nella pagina di una categoria di formazione (per esempio **Commesse** > **Formazione**) il menu **Esporta** della tabella offre anche **Riepilogo corsi formazione**: un Excel con una riga per commessa della tabella (stessi filtri, ricerca e ordinamento) con classe, edizione, sede, anticipo, saldo e i costi effettivi per voce. Serve anche il permesso di vedere i costi. Dettagli nella guida **Formalab**.',
      },
    ],
  },
]
