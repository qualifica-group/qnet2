import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'ai-assistant',
  title: 'Assistente AI',
  summary:
    'Un assistente a cui fare domande su QNet: conosce la guida della pagina in cui sei, può leggere i record che menzioni con @.',
  sections: [
    {
      id: 'overview',
      title: 'Cos\'è e a cosa serve',
      blocks: [
        {
          type: 'paragraph',
          text: 'L\'assistente AI risponde in una chat: dopo l\'invio la richiesta entra in coda, poi l\'assistente lavora e la risposta compare man mano che la prepara. Puoi chiedergli come si fa una cosa in QNet, di leggere o cambiare i tuoi dati, di riassumere un record o di preparare una bozza di email. Quando apri una conversazione nuova, la chat mostra un breve testo e tre suggerimenti: un clic su un suggerimento lo scrive nel campo, e tu lo controlli e lo invii.',
        },
        {
          type: 'note',
          text: 'L\'assistente vede ciò che gli scrivi, il tipo e l\'identificativo dei record che menzioni con @ e la guida in-app della pagina in cui ti trovi. In più può leggere i dati di QNet con i tuoi stessi permessi (per esempio «mostrami le mie commesse aperte»): non vede mai ciò che tu non potresti vedere.',
        },
      ],
    },
    {
      id: 'how-to-open',
      title: 'Come aprirlo',
      blocks: [
        {
          type: 'list',
          items: [
            'Apri la barra **Chat** in basso a destra: l\'**Assistente AI** è la prima conversazione dell\'elenco, sopra i canali dei progetti. Cliccandola si apre la sua finestra sopra la pagina in cui stai lavorando (a tutto schermo su telefono). Qui l\'assistente usa la guida della pagina corrente.',
            'Con **Riduci** la finestra diventa una barra bassa: la risposta in corso e quello che stavi scrivendo restano. Con la **X** la chiudi.',
            'Nella finestra, **Apri a pagina intera** porta alla pagina **Assistente AI** del menu laterale, con l\'elenco delle conversazioni a fianco della chat. In quella pagina l\'assistente usa la guida generale.',
            '**Nuova conversazione** inizia un discorso da zero; **Cronologia** mostra le conversazioni salvate.',
          ],
        },
        {
          type: 'warning',
          text: 'La conversazione nella barra Chat e la pagina compaiono solo se il tuo ruolo ha il permesso di usare l\'assistente e se l\'amministratore li ha attivati per la tua installazione: la finestra di chat e la pagina si attivano separatamente e di partenza sono spente. Se la pagina non è attiva, la voce di menu non compare e nella finestra manca **Apri a pagina intera**. Se l\'assistente non è ancora stato configurato dall\'amministratore, la chat mostra **Assistente non configurato** e non permette di scrivere.',
        },
      ],
    },
    {
      id: 'sending',
      title: 'Scrivere un messaggio',
      blocks: [
        {
          type: 'steps',
          items: [
            'Scrivi nel campo in basso. **Invio** manda il messaggio, **Maiusc+Invio** va a capo.',
            'Sotto il tuo messaggio compare lo stato: **In coda** finché non parte, poi i passi che l\'assistente sta facendo (per esempio «Leggo le commesse») e il testo della risposta man mano che si forma. Mentre lavora non puoi inviare un altro messaggio, ma puoi già scrivere il prossimo: resta nel campo.',
            'Se l\'invio viene rifiutato, il testo e le menzioni restano nel campo: puoi riprovare senza riscrivere nulla. Se invece è l\'assistente a fermarsi (errore, troppi passaggi, tempo scaduto, limite di spesa), il tuo messaggio resta salvato e sotto compare il motivo.',
          ],
        },
        {
          type: 'paragraph',
          text: 'Nelle risposte l\'assistente può usare grassetto, corsivo, elenchi, citazioni e codice. Il testo viene mostrato così com\'è, senza eseguire nulla.',
        },
      ],
    },
    {
      id: 'mentions',
      title: 'Menzionare un record con @',
      blocks: [
        {
          type: 'steps',
          items: [
            'Digita **@** nel campo (oppure usa il pulsante **@**): compare l\'elenco dei moduli.',
            'Scegli il modulo con le frecce e **Invio** (o con il clic). **Esc** chiude.',
            'Scrivi almeno 2 caratteri per cercare il record e sceglilo: appare come etichetta sopra il campo, rimovibile con la **x**.',
          ],
        },
        {
          type: 'paragraph',
          text: 'Moduli menzionabili: Aziende, Sedi aziendali, Referenti, Anagrafiche, Lead, Opportunità, Campagne, Preventivi, Commesse, Progetti, Task, Prodotti, Fatture, Fatture passive, Ordini di acquisto, Richieste di acquisto, Contratti, Utenti. Nell\'elenco compaiono solo quelli che il tuo ruolo può già vedere.',
        },
        {
          type: 'note',
          text: 'All\'assistente arrivano solo il tipo di record e il suo identificativo, non i suoi dati: il contenuto lo legge l\'assistente stesso, con i tuoi permessi e il mascheramento dei dati riservati. Nella chat la menzione resta come l\'hai scritta. Puoi menzionare solo record che puoi aprire; per un record che non puoi vedere l\'invio viene rifiutato.',
        },
      ],
    },
    {
      id: 'guide-questions',
      title: 'Chiedere come si fa una cosa',
      blocks: [
        {
          type: 'paragraph',
          text: 'L\'assistente distingue una **domanda di guida** da una richiesta sui dati. Una domanda di guida è, per esempio, «Come si crea un\'offerta?». L\'assistente risponde con passi numerati, con i nomi che vedi nell\'interfaccia, e spiega i concetti con parole semplici e un esempio.',
        },
        {
          type: 'list',
          items: [
            'A una domanda di guida l\'assistente **non legge e non cambia i tuoi dati**: spiega e basta.',
            'Se il messaggio mescola le due cose, per esempio «Come si crea un\'offerta? Creane una per Rossi», l\'assistente prima spiega, poi ti propone di fare l\'azione. Decidi tu se farla.',
            'Puoi chiedere la guida anche di una pagina diversa da quella in cui sei, se il tuo ruolo la può vedere. Non devi spostarti.',
            'Le risposte usano frasi brevi, forma attiva e istruzioni all\'imperativo.',
          ],
        },
        {
          type: 'tip',
          text: 'Per una guida precisa, nomina la pagina o l\'azione, per esempio «Come si registra una fattura passiva?».',
        },
      ],
    },
    {
      id: 'attachments',
      title: 'Allegare fogli di calcolo e altri file',
      blocks: [
        {
          type: 'paragraph',
          text: 'Con la graffetta puoi allegare un foglio di calcolo (.xlsx, .xls o CSV), per esempio un elenco di commesse da controllare o da creare: l\'assistente lo legge e agisce in base al suo contenuto. I fogli si possono allegare sempre, con qualunque modello. Per creare molti record da un foglio, vedi la scheda di gruppo qui sotto.',
        },
        {
          type: 'paragraph',
          text: 'Immagini (PNG, JPG, WEBP), PDF e audio si possono allegare solo se il modello scelto dall\'amministratore li accetta: se il modello non li legge, il tipo di file viene rifiutato con un messaggio. Il campo dei file mostra solo i tipi ammessi. Numero e dimensione massimi dei file sono quelli impostati dall\'amministratore.',
        },
        {
          type: 'paragraph',
          text: 'Di un file di calcolo l\'assistente legge tutti i fogli, ciascuno con il suo nome, entro un numero massimo di righe per l\'intero file, indicato sotto il campo. Se il limite viene raggiunto, sotto il messaggio compare un avviso che dice quali fogli sono stati letti solo in parte e quali non sono stati letti: dividi il file e allegalo a pezzi.',
        },
        {
          type: 'tip',
          text: 'Gli allegati già inviati restano scaricabili dalla conversazione cliccando sul loro nome, anche se il modello in uso cambia.',
        },
      ],
    },
    {
      id: 'confirm-changes',
      title: 'Chiedere una modifica e confermarla',
      blocks: [
        {
          type: 'paragraph',
          text: 'Le richieste piccole l\'assistente le esegue subito, senza chiedere conferma: l\'amministratore stabilisce quante (di partenza fino a 10 creazioni, 10 modifiche e 10 eliminazioni in 5 minuti) e te lo dice nella risposta. Una modifica che fa cadere parti o trascina altri record, e ogni richiesta oltre quel numero, passa invece da una scheda nella conversazione con il record, il valore di ogni campo **prima e dopo** e gli effetti. La modifica avviene solo quando premi **Conferma**; con **Annulla** non viene scritto nulla.',
        },
        {
          type: 'list',
          items: [
            'La scheda mostra solo ciò che il sistema ha preparato, non quello che l\'assistente scrive nel testo: controlla sempre i valori nella scheda. Per ogni azione trovi il titolo e i valori che verranno scritti; le conseguenze uguali per tutte le azioni compaiono una sola volta.',
            'La scheda è valida per **10 minuti**: il tempo rimasto è sempre visibile e, scaduto, non si può più confermare. In quel caso non è stato scritto nulla e puoi ripetere la richiesta.',
            'Se alla scheda mancano dati obbligatori, **Conferma** resta disattivato e una riga lo spiega: puoi solo annullare e ripetere la richiesta con i dati mancanti.',
            'Se chiedi molte azioni insieme oltre il numero consentito senza conferma, compare **un\'unica scheda di gruppo** con l\'elenco di tutte le azioni e un solo **Conferma**: confermi o annulli tutto il gruppo in una volta.',
            'Dopo **Conferma** ogni azione mostra il suo esito: **Scritta**, **Non scritta** (con il motivo, per esempio il limite orario o giornaliero raggiunto) oppure **Esito incerto: verificare**; se annulli o il tempo scade, ogni azione risulta **Annullata** o **Scaduta**. Un gruppo fermato a metà non annulla le azioni già scritte: controlla l\'esito di ognuna per sapere cosa resta da fare.',
            'Esiste un massimo di azioni per gruppo, un limite orario e un limite giornaliero per ogni tipo di azione: se ne raggiungi uno, le azioni che non partono sono indicate come tali e puoi riprovare più tardi. Se il limite impostato non ammette proprio la scrittura (per esempio è a 0, o il gruppo è più grande del limite), la scheda lo dice e non c\'è nulla da attendere: va cambiato dalle impostazioni dell\'assistente.',
            'Se il record è cambiato dopo la scheda, la modifica non viene scritta: l\'assistente te lo dice e puoi ripetere la richiesta.',
            'Se dopo **Conferma** l\'esito è incerto (per esempio la risposta non è arrivata), QNet non ripete la scrittura da solo: l\'assistente rilegge il record per verificare se la modifica è stata applicata e ti dice l\'esito nella conversazione.',
          ],
        },
        {
          type: 'warning',
          text: 'Scrivere «sì» nella chat non conferma nulla: serve il pulsante **Conferma** della scheda.',
        },
      ],
    },
    {
      id: 'limited-operation',
      title: 'Se compare «Assistente AI: operatività limitata»',
      blocks: [
        {
          type: 'paragraph',
          text: 'L\'avviso **Assistente AI: operatività limitata.** in cima alla chat significa che per te l\'assistente non può eseguire tutte le azioni sui dati: alcune letture, inserimenti, modifiche o cancellazioni non sono disponibili tramite l\'assistente. Se non hai nessun limite l\'avviso non compare.',
        },
        {
          type: 'list',
          items: [
            'Il tuo accesso a QNet non cambia: per ciò che l\'assistente non può fare, usa le pagine di QNet come sempre.',
            'Puoi comunque scrivere nel campo, allegare file e fare domande su un file allegato, e chiedere come si fa una cosa: l\'assistente risponde dalle guide.',
            'Se premi **Conferma** su una modifica che nel frattempo non è più consentita, la scheda dice **Assistente AI: operatività limitata. Per questa azione usa le pagine di QNET2.** e non viene scritto nulla. La conversazione prosegue; per riprovare dopo che il limite è stato tolto, ripeti la richiesta.',
            'Le conversazioni precedenti restano leggibili.',
          ],
        },
      ],
    },
    {
      id: 'spend-limit',
      title: 'Se hai raggiunto un limite di spesa',
      blocks: [
        {
          type: 'paragraph',
          text: 'L\'amministratore può fissare quanto l\'assistente può spendere per te, per la tua funzione o per tutta l\'azienda. Quando un limite è raggiunto, l\'assistente non risponde più e sotto il tuo messaggio leggi **quale** limite è e **quando si azzera**, in ora italiana. Il messaggio non mostra importi e finisce con «Si azzera» seguito dal giorno e dall\'ora.',
        },
        {
          type: 'table',
          headers: ['Messaggio', 'Che cosa significa'],
          rows: [
            ['**Hai raggiunto il tuo limite di spesa dell\'assistente.**', 'È il tuo limite personale.'],
            ['**La funzione … ha raggiunto il limite di spesa dell\'assistente.** (o **Una delle tue funzioni ha raggiunto il limite di spesa dell\'assistente.**)', 'È il limite di una delle tue funzioni aziendali: si ferma chi ne fa parte.'],
            ['**L\'azienda ha raggiunto il limite di spesa dell\'assistente.**', 'È il limite di tutta l\'azienda: si ferma chiunque.'],
            ['**L\'assistente non è disponibile per te.**', 'Il tuo limite è a zero: non c\'è un\'ora da attendere. Chiedi a chi amministra QNET2.'],
          ],
        },
        {
          type: 'list',
          items: [
            'Se sono raggiunti più limiti insieme, leggi quello che si azzera per ultimo, perché fino ad allora l\'assistente resta fermo per te.',
            'Il tuo messaggio resta salvato. Dopo l\'ora indicata, o appena l\'amministratore ti sblocca, scrivi di nuovo: il messaggio successivo parte senza ricaricare la pagina.',
            'Le conversazioni precedenti restano leggibili. Il resto di QNET2 non cambia: continui a lavorare dalle pagine.',
          ],
        },
      ],
    },
    {
      id: 'model-unavailable',
      title: 'Se il modello non risponde',
      blocks: [
        {
          type: 'list',
          items: [
            'Se il modello principale è guasto, l\'assistente passa da solo a un modello di riserva, se l\'amministratore ne ha scelti. Tu non devi fare nulla.',
            'Il passaggio non ripete le azioni già fatte nella richiesta: non ottieni scritture doppie.',
            'Se anche le riserve non rispondono, la richiesta si ferma e sotto il tuo messaggio compare il motivo. Il messaggio resta salvato: riprova più tardi.',
            'Se il servizio rifiuta la chiave, la chat lo dice: chiedi a un amministratore di controllarla.',
          ],
        },
      ],
    },
    {
      id: 'privacy',
      title: 'Cosa viene inviato all\'esterno',
      blocks: [
        {
          type: 'warning',
          text: 'L\'assistente usa il modello di intelligenza artificiale scelto dall\'amministratore: un servizio esterno a QNet (OpenRouter, Anthropic oppure OpenAI; OpenRouter inoltra la richiesta al fornitore del modello scelto). A ogni messaggio vengono inviati fuori dall\'azienda: il testo che scrivi, la guida della pagina, gli ultimi messaggi della conversazione e il tipo e l\'identificativo dei record menzionati; con un modello che accetta allegati, anche i file allegati. Anche i dati di QNet che l\'assistente legge per rispondere (per esempio le commesse aperte) fanno parte della conversazione e vengono inviati allo stesso modo. Non scrivere nella chat ciò che non può uscire dall\'azienda.',
        },
      ],
    },
    {
      id: 'history',
      title: 'Cronologia ed eliminazione',
      blocks: [
        {
          type: 'list',
          items: [
            'Le conversazioni sono salvate per ogni utente: nessun altro può leggere le tue.',
            'Una conversazione ferma da oltre **30 giorni** viene eliminata automaticamente, con i suoi file.',
            'Puoi eliminarla prima con l\'icona cestino accanto al suo titolo: dopo la conferma, messaggi e allegati vengono cancellati definitivamente.',
          ],
        },
      ],
    },
    {
      id: 'long-conversations',
      title: 'Conversazioni lunghe',
      blocks: [
        {
          type: 'list',
          items: [
            'Quando una conversazione si allunga, l\'assistente **riassume la parte precedente** e tiene per intero gli ultimi messaggi. Non devi fare nulla.',
            'I dati che l\'assistente ha letto prima **non vengono conservati**: se gli serve di nuovo un valore lo rilegge, così la risposta riflette quello che QNet mostra adesso.',
            'Dopo alcuni riassunti la chat mostra un avviso con **Apri una nuova conversazione**. Una conversazione nuova riparte pulita e risponde in modo più preciso.',
            'Nulla passa da una conversazione all\'altra: l\'assistente non ricorda quanto hai detto nelle altre. Puoi aprirne una nuova quando vuoi con **Nuova conversazione**.',
          ],
        },
      ],
    },
    {
      id: 'accuracy',
      title: 'Le risposte possono essere sbagliate',
      blocks: [
        {
          type: 'warning',
          text: 'L\'assistente può sbagliare o inventare dettagli. Verifica sempre le informazioni importanti (importi, date, scadenze, condizioni) sul record originale prima di agire o di comunicarle a terzi.',
        },
      ],
    },
  ],
}

export default guide
