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
          text: 'La pagina è in **Configurazione › Impostazioni AI › Costi assistente AI** ed è riservata al ruolo **super-admin**: gli altri utenti non vedono la voce di menu e il server rifiuta le loro richieste. Mostra solo cifre e conteggi: **mai il testo di una conversazione**.',
        },
        {
          type: 'note',
          text: 'I costi sono in **dollari**, nel formato italiano e con il simbolo **$** in coda (per esempio 1.234,5600 $): da due a quattro decimali, e un importo piccolissimo ma non nullo compare come «< 0,0001 $». Con OpenRouter sono quelli che addebita OpenRouter. Con Anthropic e OpenAI sono calcolati con il prezzo pubblico del modello dal catalogo di OpenRouter. Il costo di un turno va al modello che ha risposto davvero, anche se è una riserva. Cancellare una conversazione non toglie il suo costo da questa pagina.',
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
            ['**Costo per giorno**', 'Una linea con un punto per ogni giorno e una seconda linea tratteggiata con la **media mobile a 7 giorni**, che toglie il rumore dei singoli giorni. In alto leggi il **Totale** del periodo.'],
            ['**Richieste al giorno per esito**', 'Barre impilate: per ogni giorno le richieste **completate**, **fallite** e con **limite raggiunto**. Sotto, una barra sola con il totale del periodo per esito.'],
            ['**Costo per funzione aziendale**', 'Una rosa di Nightingale con un petalo per funzione: l\'**area** del petalo è il costo e l\'intensità del colore è la quota sul totale. Il contorno tratteggiato è il costo della stessa funzione nel **Periodo precedente**, della stessa durata e subito prima di quello scelto: una funzione che costava e ora è a zero resta nella rosa con il solo contorno. Passa il puntatore (o la tastiera, con Tab) su un petalo: si stacca dagli altri e sotto la rosa leggi funzione, costo e quota. Al centro vedi il totale. Se le funzioni sono più di 12, le meno costose si raccolgono nel petalo **Altre**. Ogni richiesta si divide in parti uguali fra le funzioni della persona che ha chiesto; chi non ha una funzione finisce in **Senza funzione**. La somma delle funzioni è uguale al totale. Con meno di tre funzioni il grafico è a barre.'],
            ['**Costo per modello**', 'Una barra orizzontale per ogni modello usato. Passa il puntatore su una barra: leggi il costo e, nella riga sotto il grafico, anche la quota sul totale. In alto leggi il **Totale** del periodo.'],
            ['**Periodo in corso e limiti**', "Il **Limite di spesa di tutta l'azienda**, lo **Speso nel periodo in corso** con il periodo di quel limite (**Giornaliero**, **Settimanale** o **Mensile**) e il **Limite di spesa per ogni persona**. **Nessun limite** vuol dire limite vuoto. Sono gli stessi della pagina **Limiti di spesa AI**, dove si cambiano."],
          ],
        },
        {
          type: 'tip',
          text: 'I grafici hanno tutti lo stesso linguaggio: stesso colore per la serie principale, **Totale** in alto, legenda sotto quando le serie sono più d\'una e, in basso, una riga che dice il valore dell\'elemento evidenziato. Passa il puntatore su un punto, una barra, una colonna o un petalo, oppure raggiungilo con il tasto Tab: l\'elemento si evidenzia, gli altri sfumano e la riga ne dà il valore. Alla comparsa i grafici si disegnano con una breve animazione; con la preferenza di sistema per il movimento ridotto compaiono già completi, senza animazione. Un grafico senza dati mostra un messaggio al posto del disegno.',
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
