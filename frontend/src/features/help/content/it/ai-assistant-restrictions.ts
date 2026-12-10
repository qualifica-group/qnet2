import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'ai-assistant-restrictions',
  title: 'Permessi AI',
  summary:
    "Qui il super-admin toglie all'assistente AI, per un gruppo (ruolo) o per una singola persona, la lettura, l'inserimento, la modifica o la cancellazione dei dati. I permessi di QNET2 non cambiano.",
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
    {
      id: 'people',
      title: 'Scheda Persone',
      blocks: [
        {
          type: 'paragraph',
          text: 'La scheda **Persone** elenca le persone attive, senza i **super-admin** e senza gli utenti tecnici, con i loro ruoli. Ogni casella mostra lo **stato effettivo**: vietato se lo vieta un ruolo della persona o un\'impostazione propria.',
        },
        {
          type: 'list',
          items: [
            'Un clic su una casella crea un\'**impostazione propria** della persona, **opposta a ciò che vedevi**: se era vietata dal gruppo, la persona risulta libera; se era libera, risulta vietata. La casella riceve il segno **Impostato per la persona**.',
            'L\'impostazione propria **vale al posto** di quella dei ruoli, nei due versi, e resta anche se il divieto del ruolo viene tolto e rimesso o se la persona cambia ruolo. Nessuna persona viene liberata in automatico.',
            '**Torna al gruppo** toglie le quattro impostazioni proprie della riga: la persona torna a seguire i suoi ruoli.',
            'Se la lettura arriva vietata dal ruolo e la riapri per la persona, le altre tre azioni tornano al loro stato: vietate solo se un ruolo o la persona le vieta.',
            '**Cerca per nome** e **Solo impostazioni proprie** restringono l\'elenco. Ogni riga mostra autore e data dell\'ultima modifica.',
            '**Salva** vale per la scheda in cui sei, solo per le righe cambiate, tutte insieme o nessuna. Chi diventa **super-admin** è libero anche se aveva impostazioni proprie; eliminare una persona elimina le sue; disattivarla no.',
          ],
        },
        {
          type: 'note',
          text: 'Le due schede non si sommano in un solo elenco: la regola è una. Per ogni azione vale prima l\'impostazione della persona, se c\'è; altrimenti l\'azione è vietata se almeno un ruolo la vieta; altrimenti è libera.',
        },
      ],
    },
  ],
}

export default guide
