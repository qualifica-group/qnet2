import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'quote-workflows',
  title: 'Configuratore Stati Offerta',
  summary:
    "Il configuratore workflow definisce gli stati di lavorazione delle offerte, con criteri che decidono a quali offerte si applica ciascun workflow.",
  sections: [
    {
      id: 'overview',
      title: "Cos'è un workflow",
      blocks: [
        {
          type: 'paragraph',
          text: 'Si trova nel menu **Configurazione › Commerciale** (pagina **Configuratore Stati Offerta**) e definisce gli stati di lavorazione delle offerte. Ogni workflow ha un nome, dei criteri che decidono a quali offerte si applica e un proprio elenco di stati.',
        },
      ],
    },
    {
      id: 'edit-in-place',
      title: 'Modificare un workflow',
      blocks: [
        {
          type: 'paragraph',
          text: 'Non c\'è una pagina di modifica: apri il workflow dall\'elenco e modifica direttamente nel dettaglio. Passa il mouse su **Nome**, **Attivo**, **Criteri** o **Stati** (su touch la matita è sempre visibile) e clicca la matita: compare l\'editor di quella riga, che confermi con **Salva** o annulli con **Annulla**. Si modifica una riga alla volta e il salvataggio riguarda solo quella riga. Le matite compaiono solo se hai il permesso di modifica.',
        },
        {
          type: 'paragraph',
          text: 'Con **Nuovo workflow** si apre lo stesso dettaglio in creazione: **Nome** e **Attivo** sono righe da confermare con **Fatto** (o **Ripristina**), mentre gli editor di **Criteri** e **Stati** sono già aperti. Il workflow nasce solo con **Salva**; se esci prima, QNet chiede conferma.',
        },
        {
          type: 'paragraph',
          text: "Con **Duplica**, nel menu azioni di una riga dell'elenco, si apre la creazione già compilata dal workflow scelto: nome **Copia di** seguito dal nome originale, attivo, con gli stessi stati (anche quelli fissi, con i loro nomi). I criteri sono vuoti: scegli quelli del nuovo workflow, perché due workflow non possono avere gli stessi. Il workflow originale non cambia. All'installazione ogni categoria principale senza un workflow proprio, Formazione esclusa, riceve una copia del workflow **Consulenza** con il nome della categoria, valida per tutto il suo ramo.",
        },
      ],
    },
    {
      id: 'criteria',
      title: 'Criteri',
      blocks: [
        {
          type: 'paragraph',
          text: 'Un workflow vale per le offerte che soddisfano tutti i suoi criteri (almeno uno): **Fonte**, **Funzione aziendale**, **Categoria prodotto**, **Categoria prodotto (ramo)** (include le sottocategorie) e i campi personalizzati di tipo Relazione delle Opportunità. La Fonte è un campo dell\'offerta; i campi personalizzati vengono dall\'opportunità ("Ereditato dall\'opportunità").',
        },
        {
          type: 'paragraph',
          text: 'Se un\'offerta corrisponde a più workflow, vince quello con più criteri; a parità, quello con la categoria più vicina. Due workflow non possono avere gli stessi criteri.',
        },
      ],
    },
    {
      id: 'processing-statuses',
      title: 'Stati di lavorazione',
      blocks: [
        {
          type: 'paragraph',
          text: 'Ogni workflow nasce con tre stati fissi: **Aperto** in testa, **Chiuso con esito positivo** e **Chiuso con esito negativo** in coda. In mezzo aggiungi stati con **Aggiungi stato** e li riordini trascinandoli. Per ognuno indichi **Nome stato**, **Stato di sistema** (uno di quelli di **Stati di sistema offerta**: Aperto, In attesa, Vinto provvisorio, Vinto, Perso e quelli che aggiungi), **Descrizione dello stato** e **Richiede una nota esplicativa**. Lo stato di sistema è obbligatorio e collega lo stato di lavorazione a ciò che si vede in Offerte: cambiando uno dei due, cambia anche l\'altro. Negli stati fissi il collegamento non si cambia. **Vinto provvisorio** prende il posto del vecchio **Validato**.',
        },
        {
          type: 'paragraph',
          text: "Gli stati collegati a uno stato di sistema vinto, compreso **Chiuso con esito positivo**, hanno anche **Genera il contratto**, acceso di default. Spegnilo su uno stato vinto in cui il lavoro continua (per esempio **Da convocare**): l'offerta resta vinta, ma il contratto non nasce e l'offerta resta modificabile da chi la lavora. Il contratto nasce quando l'offerta arriva in uno stato vinto con l'interruttore acceso.",
        },
        {
          type: 'paragraph',
          text: 'Le offerte senza workflow attivo usano gli **Stati di default globali**, modificabili con **Stati di default**.',
        },
      ],
    },
    {
      id: 'status-email',
      title: 'Email automatica su uno stato',
      blocks: [
        {
          type: 'paragraph',
          text: "Sotto **Richiede una nota esplicativa** ogni stato ha **Invia una notifica email**. Accendendolo si apre **Notifica email dello stato**: scrivi **Oggetto** e **Testo** e scegli i **Destinatari**. Quando un utente porta un'offerta in quello stato, QNet manda l'email. **Modifica** riapre la configurazione; spegnendo l'interruttore la notifica viene tolta. Vale anche per gli **Stati di default** e per gli stati scelti da Offerte tramite lo stato di sistema.",
        },
        {
          type: 'list',
          items: [
            "**Persone dell'offerta**: Supervisore, Operatore e Gestori Account dell'offerta;",
            '**Utenti** e **Ruoli**: le persone scelte e chi ha i ruoli scelti (solo utenti attivi);',
            "**Altri indirizzi email**: anche esterni; ricevono solo l'email, senza la scheda dell'offerta.",
          ],
        },
        {
          type: 'paragraph',
          text: "Serve almeno un destinatario. Gli utenti ricevono la notifica nella campanella e l'email, se l'hanno attiva nel profilo. Chi cambia lo stato non la riceve. Sotto il testo l'email mostra chi ha cambiato lo stato, la scheda dell'offerta e il pulsante per aprirla. Non parte se l'offerta è già in quello stato, se lo stato cambia da solo per il ricalcolo del workflow o durante import e migrazioni.",
        },
      ],
    },
    {
      id: 'typical-path',
      title: 'Percorso tipico',
      blocks: [
        {
          type: 'list',
          items: [
            'Aperto è lo stato di partenza di ogni offerta.',
            'Da Aperto si passa agli stati In attesa oppure direttamente a uno stato collegato a Vinto provvisorio.',
            'Dagli stati In attesa o Vinto provvisorio si arriva a Chiuso con esito positivo oppure a Chiuso con esito negativo.',
            "Gli stati vinti con **Genera il contratto** acceso, come Chiuso con esito positivo, fanno nascere il contratto; se l'offerta ne esce, il contratto viene tolto o sospeso.",
          ],
        },
        {
          type: 'paragraph',
          text: "QNet non impone un ordine fisso, ma applica queste regole:",
        },
        {
          type: 'list',
          items: [
            "un'offerta può passare solo agli stati del workflow che le corrisponde in quel momento;",
            'per gli stati collegati a Vinto provvisorio serve almeno una riga prodotto ("Non puoi portare l\'offerta a questo stato senza almeno una riga prodotto."); Chiuso con esito positivo e Chiuso con esito negativo non la richiedono;',
            "se lo stato richiede una nota, va scritta; viene salvata tra le note dell'opportunità;",
            "se lo stato ha **Invia una notifica email**, all'ingresso dell'offerta parte l'email configurata;",
            'entrando in uno stato vinto con **Genera il contratto** acceso nasce il contratto, salvo che la categoria abbia **Prevede un contratto** spento;',
            "se l'offerta esce da questi stati, anche verso uno stato vinto con **Genera il contratto** spento, il contratto su cui nessuno ha lavorato viene cancellato, quello già lavorato passa a **Sospeso**;",
            "se i dati dell'offerta cambiano, QNet ricalcola il workflow: lo stato resta se esiste anche nel nuovo, altrimenti diventa lo stato fisso equivalente o **Aperto**;",
            "uno stato usato da almeno un'offerta non si può eliminare, e nemmeno il workflow che lo contiene: prima sposta le offerte su un altro stato. Il messaggio di errore elenca i codici delle offerte (fino a 10 per stato, poi quante altre).",
          ],
        },
        {
          type: 'tip',
          text: 'Per sospendere un workflow, spegni **Attivo** invece di eliminarlo.',
        },
      ],
    },
  ],
}

export default guide
