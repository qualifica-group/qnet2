import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'ai-assistant-spend-limits',
  title: 'Limiti di spesa AI',
  summary:
    "Qui il super-admin decide quanto può spendere l'assistente AI: per tutta l'azienda, per ogni funzione aziendale e per ogni persona. Ogni limite ha un periodo (giornaliero, settimanale o mensile) e si può azzerare subito con «Azzera ora».",
  sections: [
    {
      id: 'overview',
      title: 'Che cos’è e chi la vede',
      blocks: [
        {
          type: 'paragraph',
          text: 'La pagina è in **Configurazione › Impostazioni AI › Limiti di spesa AI** ed è riservata al ruolo **super-admin**: gli altri utenti non vedono la voce di menu e il server rifiuta le loro richieste. Ha tre schede: **Azienda**, **Funzioni** e **Persone**. Ogni riga mostra il limite, quanto è stato speso nel periodo in corso, il **Prossimo azzeramento**, l\'**Ultimo azzeramento** e un pulsante **Azzera ora**.',
        },
        {
          type: 'list',
          items: [
            '**Vuoto** (il campo dice **Nessun limite**) significa nessun limite. **Zero** significa che l\'assistente non è disponibile per quel soggetto.',
            'Gli importi sono in dollari, con al massimo due decimali, e non possono essere negativi.',
            'Anche il **super-admin** è soggetto ai limiti. Durante un\'impersonazione conta la persona a cui appartiene la conversazione.',
            'Il limite ferma l\'assistente di QNET2. Il costo di ChatGPT e Claude non passa da QNET2 e qui non è contato.',
          ],
        },
      ],
    },
    {
      id: 'periods',
      title: 'Periodi e azzeramento',
      blocks: [
        {
          type: 'paragraph',
          text: 'Ogni scheda ha il suo campo **Periodo**: **Giornaliero**, **Settimanale** o **Mensile**. Il periodo è unico per tutte le righe della scheda e di partenza è mensile. I periodi seguono il calendario in **ora italiana**: il giorno inizia a mezzanotte, la settimana il lunedì e il mese il giorno 1. Quando cambia l\'ora legale, il periodo dura 23 o 25 ore e l\'azzeramento resta alle 00:00.',
        },
        {
          type: 'list',
          items: [
            'La colonna **Speso** è la somma dei costi dell\'assistente dall\'inizio del periodo. Se cambi periodo, conta subito la spesa già fatta nel periodo nuovo: il cambio non vale come azzeramento.',
            '**Prossimo azzeramento** dice quando la spesa riparte da zero: è l\'inizio del periodo successivo, in ora italiana.',
            'La spesa di una richiesta ancora in corso si somma allo speso, così più richieste insieme non superano il limite.',
          ],
        },
        {
          type: 'steps',
          items: [
            'Premi **Azzera ora** sulla riga da sbloccare.',
            'Nella finestra **Azzerare la spesa di …?** premi **Azzera ora** per confermare, oppure **Annulla**: un clic per sbaglio non ha effetto.',
            'Il messaggio successivo della persona parte, senza ricaricare la pagina.',
          ],
        },
        {
          type: 'list',
          items: [
            '**Azzera ora** riguarda solo la riga su cui lo premi: non sblocca l\'azienda, le altre funzioni o le altre persone.',
            'Non tocca gli importi che stai scrivendo: le modifiche non salvate restano nei campi.',
            'Non cambia lo storico né la pagina dei costi, e non sposta il prossimo azzeramento automatico.',
            '**Ultimo azzeramento** mostra chi ha azzerato e quando; se nessuno l\'ha mai fatto a mano, dice **Mai azzerato a mano**.',
          ],
        },
      ],
    },
    {
      id: 'company',
      title: 'Scheda Azienda',
      blocks: [
        {
          type: 'steps',
          items: [
            'Apri la scheda **Azienda**.',
            'Scegli il **Periodo** e scrivi il **Limite di spesa di tutta l\'azienda**. Lascia vuoto per nessun limite; con 0 l\'assistente non è disponibile per nessuno.',
            'Premi **Salva**: periodo e importo si salvano insieme.',
          ],
        },
        {
          type: 'list',
          items: [
            'Sotto il limite leggi **Speso nel periodo in corso** e il **Prossimo azzeramento**.',
            'Quando il limite dell\'azienda è raggiunto, l\'assistente si ferma per tutti, qualunque sia il limite delle funzioni e delle persone.',
            'Un importo non valido è segnalato sotto il campo («Inserisci un importo in dollari, per esempio 25 o 25,50.») e non viene salvato.',
          ],
        },
      ],
    },
    {
      id: 'functions',
      title: 'Scheda Funzioni',
      blocks: [
        {
          type: 'paragraph',
          text: 'La scheda **Funzioni** elenca tutte le funzioni aziendali attive, con le colonne **Funzione**, **Tipo** (**Business Unit**, **Servizio** o **Senza tipo**), **Persone** (il numero di persone attive), **Tutta la funzione**, **Ogni sua persona**, **Speso**, **Prossimo azzeramento**, **Ultimo azzeramento** e **Azzera**. Usa **Cerca funzioni** per trovare una funzione per nome.',
        },
        {
          type: 'list',
          items: [
            'A ogni funzione puoi dare **due importi**, indipendenti e facoltativi: **Tutta la funzione**, che vale per la spesa di tutte le sue persone insieme, e **Ogni sua persona**, il limite personale che ricevono le persone della funzione.',
            'Con un importo vuoto, per quella funzione valgono solo i limiti generali. Se una persona è in più funzioni vale il più alto fra gli importi **Ogni sua persona**; se una delle sue funzioni ha esaurito il limite, l\'assistente si ferma per lei.',
            'Il periodo è unico per tutte le funzioni, così le confronti fra loro.',
            'Una funzione disattivata non applica più i suoi limiti.',
          ],
        },
        {
          type: 'note',
          text: 'Una persona con **più funzioni** divide la sua spesa in parti uguali fra di esse: la somma delle funzioni torna con il totale. Basta che **una** delle sue funzioni abbia esaurito il limite e la persona si ferma.',
        },
      ],
    },
    {
      id: 'people',
      title: 'Scheda Persone',
      blocks: [
        {
          type: 'paragraph',
          text: 'La scheda **Persone** elenca le persone attive, senza gli utenti tecnici, con le loro funzioni. In alto scegli il **Periodo** e scrivi il **Limite di spesa per ogni persona**: vale per chi non ha un limite proprio e nessuna delle sue funzioni ne dà uno. A una singola persona puoi dare un **Limite proprio**, per intervenire su un caso senza toccare gli altri.',
        },
        {
          type: 'list',
          items: [
            'Le colonne sono **Persona**, **Funzioni**, **Limite proprio**, **Limite in vigore**, **Origine**, **Speso**, **Prossimo azzeramento**, **Ultimo azzeramento** e **Azzeramento**. **Origine** dice da dove viene il limite in vigore: **Limite proprio**, **Limite di** seguito dal nome della funzione, **Limite generale** oppure **Nessun limite**. Mentre scrivi, limite in vigore e origine si aggiornano.',
            'Togliendo il limite proprio, la persona torna a seguire quello della funzione o quello generale. Il limite proprio resta alla persona anche quando cambia funzione.',
            '**Cerca per nome** trova una persona; **Solo con limite proprio** lascia solo le persone con un limite proprio, così ritrovi le eccezioni. Una persona senza funzioni mostra **Nessuna funzione**.',
            'Una persona senza funzioni segue il limite generale e quello dell\'azienda.',
          ],
        },
        {
          type: 'tip',
          text: 'Per sbloccare una sola persona usa **Azzera ora** sulla sua riga: gli altri non cambiano.',
        },
      ],
    },
    {
      id: 'precedence',
      title: 'Quale limite vale',
      blocks: [
        {
          type: 'paragraph',
          text: 'Prima di ogni messaggio l\'assistente controlla tre cose insieme: il limite della persona, il limite di ciascuna funzione della persona e il limite dell\'azienda. Basta che **uno** sia raggiunto e il messaggio non parte.',
        },
        {
          type: 'table',
          headers: ['Per la persona vale', 'Quando'],
          rows: [
            ['**Limite proprio**', 'Se la persona ne ha uno.'],
            ['**Ogni sua persona** (importo della funzione)', 'Se non ha un limite proprio. Con più funzioni vale il più alto fra gli importi: una seconda funzione non riduce il lavoro permesso. Un importo vuoto non partecipa.'],
            ['**Limite di spesa per ogni persona**', 'Se non c\'è né un limite proprio né un importo di funzione. È il **Limite generale**.'],
          ],
        },
        {
          type: 'note',
          text: 'Questa scelta riguarda solo il limite della persona. Il limite di ogni funzione e quello dell\'azienda restano sempre in più: nessuno li supera.',
        },
      ],
    },
    {
      id: 'saving',
      title: 'Salvare, uscire, usare la pagina',
      blocks: [
        {
          type: 'list',
          items: [
            '**Salva** vale per la scheda in cui sei, solo per le righe cambiate, tutte insieme o nessuna.',
            'Dopo il salvataggio compare **Limiti di spesa salvati.** Se esci dalla pagina con modifiche non salvate compare **Modifiche non salvate**: scegli **Esci senza salvare** oppure **Resta qui**.',
            'Ogni modifica di importo o di periodo e ogni azzeramento entrano nel registro delle attività, con autore, data e valori prima e dopo. Non compaiono nella cronologia della persona o della funzione.',
            'Eliminando una persona o una funzione la sua riga sparisce; disattivando una persona la riga resta.',
            'La pagina si usa da tastiera e su uno schermo stretto. **Azzera ora** non tocca gli importi che stai scrivendo.',
          ],
        },
        {
          type: 'tip',
          text: 'La pagina **Costi assistente AI** mostra gli stessi limiti e lo stesso speso, nel riquadro **Periodo in corso e limiti**, con le stesse parole.',
        },
      ],
    },
    {
      id: 'reached',
      title: 'Chi raggiunge un limite',
      blocks: [
        {
          type: 'paragraph',
          text: 'Chi usa l\'assistente e raggiunge un limite legge quale limite è e quando si azzera. Il messaggio non mostra importi e dà data e ora in ora italiana.',
        },
        {
          type: 'table',
          headers: ['Limite raggiunto', 'Messaggio'],
          rows: [
            ['**Della persona**', 'Hai raggiunto il tuo limite di spesa dell\'assistente. Si azzera lunedì 14 dicembre alle 00:00.'],
            ['**Della funzione**', 'La funzione Formazione ha raggiunto il limite di spesa dell\'assistente. Si azzera lunedì 14 dicembre alle 00:00. Se il nome non è noto: «Una delle tue funzioni ha raggiunto il limite di spesa dell\'assistente.»'],
            ['**Dell\'azienda**', 'L\'azienda ha raggiunto il limite di spesa dell\'assistente. Si azzera lunedì 14 dicembre alle 00:00.'],
            ['**A zero**', 'L\'assistente non è disponibile per te. Chiedi a chi amministra QNET2.'],
          ],
        },
        {
          type: 'list',
          items: [
            'Se più limiti sono raggiunti insieme, il messaggio nomina quello che si azzera per ultimo, perché fino ad allora la persona resta ferma.',
            'Con un limite a zero il messaggio non ha data: un azzeramento non cambierebbe nulla.',
            'Dopo un azzeramento, o dopo che il limite è stato alzato, il messaggio successivo parte senza ricaricare la pagina.',
          ],
        },
      ],
    },
  ],
}

export default guide
