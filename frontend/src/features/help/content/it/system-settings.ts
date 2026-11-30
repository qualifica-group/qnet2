import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'system-settings',
  title: 'Impostazioni di sistema',
  summary: 'Le impostazioni che valgono per tutti: per ora quali categorie madri compaiono come voci nei menu Commesse, Opportunità e Offerte, e in che ordine.',
  sections: [
    {
      id: 'overview',
      title: "Cos'è e chi la vede",
      blocks: [
        {
          type: 'paragraph',
          text: "La pagina si trova in **Develop › Impostazioni di sistema** ed è riservata al ruolo **super-admin**: per gli altri utenti la voce di menu non compare. Le scelte valgono per tutti gli utenti.",
        },
      ],
    },
    {
      id: 'parent-category-menus',
      title: 'Voci di menu per categoria madre',
      blocks: [
        {
          type: 'paragraph',
          text: "C'è una scheda per ogni menu che ha le voci per categoria madre: **Commesse**, **Opportunità** e **Offerte**. Ogni scheda elenca le categorie madri attive di quel menu, comprese le [OLD]; quelle disattivate non compaiono. Trascina una riga dalla maniglia per cambiarne il posto e usa l'interruttore per mostrarla o nasconderla nel menu; **Mostra tutte** e **Nascondi tutte** agiscono su tutte le righe. Premi **Salva**: il menu si aggiorna subito.",
        },
        {
          type: 'paragraph',
          text: "All'inizio l'elenco segue il menu del vecchio QNet: prima, nel suo ordine e visibili, le categorie che c'erano nel vecchio menu (per esempio ISO, SOA, Sicurezza, GDPR); poi le altre categorie attuali, visibili, e le [OLD], nascoste, ciascuna in ordine alfabetico. Una categoria madre creata dopo compare in fondo (visibile se attuale, nascosta se [OLD]) finché non la sposti. **Tutte** resta sempre la prima voce del menu e ogni utente vede comunque solo le categorie in cui è abilitato.",
        },
      ],
    },
  ],
}

export default guide
