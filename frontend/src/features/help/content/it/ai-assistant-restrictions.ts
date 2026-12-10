import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'ai-assistant-restrictions',
  title: 'Permessi AI',
  summary:
    "Qui il super-admin toglie all'assistente AI, per un gruppo (ruolo), la lettura, l'inserimento, la modifica o la cancellazione dei dati. I permessi di QNET2 non cambiano.",
  sections: [
    {
      id: 'overview',
      title: 'Che cos’è e chi la vede',
      blocks: [
        {
          type: 'paragraph',
          text: 'La pagina è in **Configurazione › Impostazioni AI › Permessi AI** ed è riservata al ruolo **super-admin**: gli altri utenti non vedono la voce di menu e il server rifiuta le loro richieste. Un **divieto** toglie una delle quattro azioni all\'AI: all\'assistente di QNET2 e ai client collegati (ChatGPT, Claude). Chi ha il ruolo vietato continua a fare tutto dalle pagine di QNET2, con i permessi che ha.',
        },
        {
          type: 'note',
          text: 'Togliere un divieto **non concede nulla**: se la persona non ha il permesso di QNET2 per quell\'azione, l\'azione resta rifiutata.',
        },
      ],
    },
    {
      id: 'groups',
      title: 'Scheda Gruppi',
      blocks: [
        {
          type: 'steps',
          items: [
            'Apri la scheda **Gruppi**: c\'è una riga per ogni ruolo, escluso **super-admin**. Scrivi nella casella di ricerca per trovare un ruolo per nome.',
            'Spunta le azioni da vietare: **Vieta lettura**, **Vieta inserimento**, **Vieta modifica**, **Vieta cancellazione**.',
            'Premi **Salva**: il salvataggio vale per tutte le righe cambiate insieme, oppure per nessuna.',
          ],
        },
        {
          type: 'list',
          items: [
            'Se una persona ha più ruoli, basta che **uno** vieti un\'azione perché sia vietata.',
            'Con **Vieta lettura** spuntata, le altre tre caselle risultano spuntate e **bloccate**: senza lettura l\'AI non può fare altro. Se togli la lettura, le altre tornano com\'erano.',
            'Ogni riga mostra **autore e data dell\'ultima modifica**.',
            'Chi entra in un ruolo vietato eredita subito i divieti; un ruolo nuovo nasce senza divieti.',
          ],
        },
        {
          type: 'tip',
          text: 'Se esci dalla pagina con modifiche non salvate, QNET2 ti chiede conferma. Lo stato di una casella si legge dal segno di spunta, non dal colore.',
        },
      ],
    },
  ],
}

export default guide
