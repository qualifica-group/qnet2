import type { HelpSection } from '../../../types'

/** The integrations' exports of the Commesse table (spec 0456). */
export const exportSections: HelpSection[] = [
  {
    id: 'course-summary-export',
    title: 'Riepilogo corsi formazione',
    blocks: [
      {
        type: 'paragraph',
        text: 'Con l\'integrazione Formalab attiva, nella pagina di una categoria di formazione (per esempio **Commesse** > **Formazione**) il menu **Esporta** della tabella offre anche **Riepilogo corsi formazione**: un Excel con una riga per commessa della tabella (stessi filtri, ricerca e ordinamento) con classe, edizione, sede, anticipo, saldo e i costi effettivi per voce. Serve anche il permesso di vedere i costi. Come per l\'export della tabella, il pannello **Esporta dati** mostra lo stato e poi **Scarica il file**. Dettagli nella guida **Formalab**.',
      },
    ],
  },
  {
    id: 'learner-statements-export',
    title: 'Prospetto contabilità discenti delle commesse selezionate',
    blocks: [
      {
        type: 'paragraph',
        text: 'Con l\'integrazione Formalab attiva, spunta le commesse nella prima colonna della tabella: se almeno una ha il prospetto contabilità discenti (commessa di formazione con la classe Formalab scelta), il menu **Esporta** offre **Prospetto contabilità discenti**. Scarica un Excel con un foglio **Riepilogo** e un foglio per ogni commessa con il prospetto, preparato in background: il pannello **Esporta dati** ne mostra lo stato e poi **Scarica il file**, come per l\'export della tabella. Serve anche il permesso di vedere i costi. Dettagli nella guida **Formalab**.',
      },
    ],
  },
]
