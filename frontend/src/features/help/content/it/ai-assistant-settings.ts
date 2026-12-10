import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'ai-assistant-settings',
  title: 'Impostazioni assistente AI',
  summary:
    'Qui il super-admin sceglie il servizio e il modello dell\'assistente AI (OpenRouter, Anthropic o OpenAI), imposta come OpenRouter instrada le richieste, scrive le istruzioni aggiuntive e accende o spegne l\'assistente.',
  sections: [
    {
      id: 'overview',
      title: 'Cos\'è e chi la vede',
      blocks: [
        {
          type: 'paragraph',
          text: 'La pagina è in **Develop › Impostazioni assistente AI** ed è riservata al ruolo **super-admin**: gli altri utenti non vedono la voce di menu e il server rifiuta le loro richieste. L\'assistente usa subito i valori salvati, senza riavvii.',
        },
        {
          type: 'note',
          text: 'Le chiavi dei servizi si impostano nella sezione **Servizio e chiavi**. Una chiave salvata non si mostra più: la pagina dice solo se è **Presente** o **Non impostata**, con le ultime quattro cifre, e puoi sostituirla o rimuoverla.',
        },
      ],
    },
    {
      id: 'model',
      title: 'Scegliere il modello',
      blocks: [
        {
          type: 'list',
          items: [
            'Vedi i modelli del **servizio in uso**. Con OpenRouter o Anthropic vedi prima la griglia delle **famiglie** di modelli (per esempio Opus, Sonnet e Haiku per Anthropic), con il numero di modelli e la data dell\'ultimo uscito. Un clic su una famiglia apre i suoi **modelli**, dal più recente; **Torna alle famiglie** riporta all\'elenco. Con OpenAI l\'elenco si apre direttamente sui modelli.',
            'La **ricerca** sopra la griglia cerca in tutte le famiglie per nome, famiglia o id. Il clic su un modello lo sceglie come principale: poi premi **Salva**.',
            'L\'elenco mostra solo modelli che chiamano strumenti e leggono e scrivono **solo testo**. Le colonne danno data di uscita, **contesto** (per esempio 128K o 1M), uscita massima, **prezzi in dollari per milione di token** (ingresso, uscita, lettura da cache), **ingressi** accettati (testo, immagini, documenti, audio, video) e livelli di ragionamento. Clic sull\'intestazione per ordinare per costo o per data.',
            'Le colonne **Tendenza** e **Uso con strumenti (7 giorni)** dicono quanto il modello è usato su OpenRouter: la tendenza è la posizione nella classifica settimanale (1 = il più usato), l\'uso sono i token consumati con chiamata di strumenti negli ultimi 7 giorni. L\'uso è noto solo per i primi 50 modelli: gli altri mostrano «—». Si possono ordinare entrambe.',
            'Sotto la griglia dei modelli compare la fonte: **Fonte: OpenRouter (openrouter.ai/rankings), aggiornato al** una data. I dati si aggiornano una volta al giorno. Senza chiave OpenRouter, o se la classifica non risponde, le due colonne restano vuote e un testo lo spiega: il resto della pagina funziona.',
            'L\'elenco arriva da QNET2, che lo legge dal servizio con la chiave salvata e lo tiene per pochi minuti. Se il servizio non risponde compare un messaggio e puoi riprovare più tardi. Un modello fuori dall\'elenco non si può salvare. Quando cambi il modello principale, il livello di ragionamento salvato resta solo se il nuovo modello lo offre.',
            'Anthropic e OpenAI non hanno le colonne di uso. L\'elenco Anthropic non mostra prezzi (il servizio non li pubblica); quello OpenAI prende contesto, ingressi e livelli dal catalogo pubblico di OpenRouter e ne mostra i prezzi quando elenca il modello.',
          ],
        },
      ],
    },
    {
      id: 'direct-prices',
      title: 'Anthropic e OpenAI: i prezzi',
      blocks: [
        {
          type: 'paragraph',
          text: 'Con Anthropic o OpenAI attivo, il costo di ogni risposta si calcola dai **prezzi per milione di token** che salvi nella sezione **Servizio e chiavi**: ingresso, uscita e, se il servizio li ha, lettura e scrittura della cache. **Ingresso e uscita sono obbligatori per ogni modello che l\'assistente usa**, quello principale e le riserve: senza, la sezione non si salva e, se un prezzo manca, l\'assistente si ferma con un messaggio fisso e non chiama nulla.',
        },
        {
          type: 'list',
          items: [
            'Per i modelli che hai già scelto la sezione propone **Imposta i prezzi di** quel modello: il prezzo è precompilato con quello del catalogo pubblico di OpenRouter, quando elenca il modello, e puoi correggerlo. Gli altri modelli si aggiungono con il loro identificativo.',
            'Lettura e scrittura della cache sono facoltative: se vuote vale il prezzo d\'ingresso.',
            'I tetti di spesa mensili contano anche questi costi. Con OpenRouter attivo il costo è quello che OpenRouter comunica e non ci sono prezzi da impostare.',
          ],
        },
      ],
    },
    {
      id: 'routing',
      title: 'Instradamento',
      blocks: [
        {
          type: 'table',
          headers: ['Impostazione', 'Significato'],
          rows: [
            ['**Solo conservazione zero dei dati**', 'Le richieste arrivano solo a fornitori che non conservano i prompt.'],
            ['**Raccolta dei dati**', '"Non consentire" esclude i fornitori che potrebbero raccogliere dati.'],
            ['**Richiedi il supporto degli strumenti**', 'Esclude i fornitori che ignorano un parametro della richiesta, come gli strumenti.'],
          ],
        },
      ],
    },
    {
      id: 'instructions',
      title: 'Istruzioni aggiuntive',
      blocks: [
        {
          type: 'paragraph',
          text: 'Le istruzioni sono tutto ciò che l\'assistente sa del suo compito, in sette sezioni: ruolo, vincoli, contesto, formato, esempi, risultati da evitare e criteri di riuscita. Ogni sezione si modifica e si salva da sola, e **Ripristina predefinito** riporta al testo di partenza una sezione o tutte. I permessi di ciascuna persona non si cambiano da qui: li applica sempre QNet. C\'è un limite di caratteri per sezione, indicato sotto il campo.',
        },
      ],
    },
    {
      id: 'switch-and-caps',
      title: 'Interruttore generale e tetti di spesa',
      blocks: [
        {
          type: 'list',
          items: [
            'Con l\'assistente **spento**, tutti ricevono un messaggio fisso e nessun modello viene chiamato.',
            'I **tetti di spesa mensili** (per persona e totale) sono in dollari; lascia vuoto un campo per nessun tetto.',
            'Ogni salvataggio registra chi ha cambiato le impostazioni e quando: lo vedi in fondo alla pagina.',
          ],
        },
      ],
    },
    {
      id: 'writes',
      title: 'Scritture',
      blocks: [
        {
          type: 'paragraph',
          text: 'La sezione **Scritture** regola quante azioni l\'assistente può eseguire senza chiedere conferma e quante in un\'ora o in un giorno. Per ogni tipo (creazioni, modifiche, eliminazioni) imposti la soglia nella **finestra** indicata (di partenza 10 azioni in 5 minuti); oltre la soglia l\'assistente mostra un\'unica scheda di gruppo con un solo **Conferma**, fino al **massimo di azioni per gruppo**. Ci sono poi un **limite orario** e un **limite giornaliero** per tipo.',
        },
        {
          type: 'list',
          items: [
            'Accanto a ogni campo vedi il **massimo** indicato dal connettore: puoi scendere, non salire. Un valore sopra il massimo viene rifiutato con un messaggio fisso e non viene salvato.',
            'Con tutte le soglie a **0** l\'assistente chiede la conferma per ogni azione.',
            'Se il massimo non è leggibile (connettore non raggiungibile o non configurato) la pagina lo dice e puoi salvare lo stesso: il connettore applica comunque il valore più basso fra il tuo e il proprio massimo.',
            'Le modifiche valgono per le richieste che iniziano dopo il salvataggio: una richiesta già in corso finisce con i valori con cui è partita.',
          ],
        },
        {
          type: 'note',
          text: 'Le azioni dell\'assistente si contano a parte da quelle di ChatGPT e Claude della stessa persona, anche per i limiti orari e giornalieri.',
        },
      ],
    },
  ],
}

export default guide
