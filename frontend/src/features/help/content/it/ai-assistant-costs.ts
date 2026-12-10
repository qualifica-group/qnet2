import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'ai-assistant-costs',
  title: 'Costi assistente AI',
  summary:
    "Qui il super-admin vede quanto costa l'assistente AI in un periodo: totale, grafici di andamento e ripartizione per funzione aziendale, persona e modello.",
  sections: [
    {
      id: 'overview',
      title: 'Che cos’è e chi la vede',
      blocks: [
        {
          type: 'paragraph',
          text: 'La pagina è in **Develop › Costi assistente AI** ed è riservata al ruolo **super-admin**: gli altri utenti non vedono la voce di menu e il server rifiuta le loro richieste. Mostra solo cifre e conteggi: **mai il testo di una conversazione**.',
        },
        {
          type: 'note',
          text: 'I costi sono in **dollari**, nel formato italiano e con il simbolo **$** in coda (per esempio 1.234,5600 $): da due a quattro decimali, e un importo piccolissimo ma non nullo compare come «< 0,0001 $». Con OpenRouter sono quelli che addebita OpenRouter. Con Anthropic e OpenAI sono calcolati con i prezzi per modello salvati nelle impostazioni. Il costo di un turno va al modello che ha risposto davvero, anche se è una riserva. Cancellare una conversazione non toglie il suo costo da questa pagina.',
        },
      ],
    },
    {
      id: 'period',
      title: 'Scegliere il periodo',
      blocks: [
        {
          type: 'list',
          items: [
            'La pagina si apre sul **mese corrente**, dal primo giorno a oggi.',
            'Cambia **Dal** e **Al** per guardare un altro periodo; i due giorni sono inclusi. **Mese corrente** riporta alla partenza.',
            'La data di inizio non può essere successiva a quella di fine, e il server limita la durata massima di un periodo.',
          ],
        },
      ],
    },
    {
      id: 'figures',
      title: 'Riquadri e grafici',
      blocks: [
        {
          type: 'table',
          headers: ['Parte', 'Significato'],
          rows: [
            ['**Riquadri**', 'Costo del periodo, **chiamate al modello**, **costo medio per richiesta**, token in ingresso e in uscita, token letti dalla cache e token di ragionamento. Il costo è la somma di ogni chiamata al modello, riassunti compresi. Una **richiesta** è un turno: un messaggio dell\'utente con la sua risposta; ogni richiesta può usare più chiamate al modello.'],
            ['**Costo per giorno**', 'Una linea con il costo di ogni giorno e una seconda linea con la **media mobile a 7 giorni**. La media toglie il rumore dei singoli giorni.'],
            ['**Richieste al giorno per esito**', 'Barre impilate: per ogni giorno le richieste **completate**, **fallite** e con **limite raggiunto**. Sotto, una barra sola con il totale del periodo per esito.'],
            ['**Costo per funzione aziendale**', 'Una rosa di Nightingale con un petalo per funzione: l\'**area** del petalo è il costo e l\'intensità del colore è la quota sul totale. Il contorno tratteggiato è il costo della stessa funzione nel **Periodo precedente**, della stessa durata e subito prima di quello scelto. Passa il puntatore (o la tastiera, con Tab) su un petalo: si stacca dagli altri e sotto la rosa leggi funzione, costo e quota. Al centro vedi il totale. Se le funzioni sono più di 12, le meno costose si raccolgono nel petalo **Altre**. Ogni richiesta si divide in parti uguali fra le funzioni della persona che ha chiesto; chi non ha una funzione finisce in **Senza funzione**. La somma delle funzioni è uguale al totale. Con meno di tre funzioni il grafico è a barre.'],
            ['**Costo per modello**', 'Barre con il costo di ogni modello usato.'],
            ['**Mese corrente e tetti**', "Quanto hanno speso tutti questo mese rispetto ai tetti fissati nelle impostazioni dell'assistente."],
          ],
        },
        {
          type: 'tip',
          text: 'Passa il puntatore su un punto, su una barra o su un petalo per leggere il valore. Un grafico senza dati mostra un messaggio al posto del disegno.',
        },
      ],
    },
    {
      id: 'tables',
      title: 'Tabelle',
      blocks: [
        {
          type: 'list',
          items: [
            'Le tabelle **Per funzione aziendale**, **Per modello** e **Prime 10 persone per costo** hanno le stesse funzioni delle altre tabelle di QNET2: ordina con un clic sull\'intestazione e filtra le colonne.',
            'Ogni tabella ha le chiamate al modello, token in ingresso, token in uscita e costo.',
            'Una persona eliminata compare come **Persona non più presente**.',
          ],
        },
      ],
    },
  ],
}

export default guide
