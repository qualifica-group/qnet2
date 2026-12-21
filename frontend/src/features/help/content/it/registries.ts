import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'registries',
  title: 'Anagrafiche',
  summary: 'Le Anagrafiche raccolgono le schede di clienti e fornitori della tua organizzazione.',
  sections: [
    {
      id: 'overview',
      title: 'Il gruppo Anagrafiche',
      blocks: [
        {
          type: 'paragraph',
          text: 'Il gruppo Anagrafiche contiene le schede di clienti e fornitori, delle persone di contatto (Referenti) e della tua organizzazione (Società aziendali, Società sedi, Sedi operative).',
        },
        {
          type: 'list',
          items: [
            "Un'anagrafica può avere più Referenti, oltre a un Commerciale, un Partner commerciale e un Segnalatore. Uno dei Referenti è il **Referente principale** (Referente 1, di norma il primo inserito): è quello che opportunità e attività propongono quando scegli l'anagrafica. Un altro può essere il **Referente secondario** (Referente 2): se è vuoto, il prossimo referente che aggiungi lo diventa da solo (di norma il secondo inserito).",
            'Supervisore e Gestori account sono utenti di QNet, non referenti.',
            'Ogni Società sede appartiene a una Società aziendale; le Sedi operative sono indipendenti e si scelgono, per esempio, nelle opportunità.',
          ],
        },
      ],
    },
    {
      id: 'searching-a-registry',
      title: "Cercare un'anagrafica",
      blocks: [
        {
          type: 'steps',
          items: [
            'Apri Anagrafiche › Anagrafiche.',
            "Scrivi nel campo Cerca… in alto nella tabella: l'elenco si aggiorna mentre scrivi.",
            "La ricerca trova il nome o la ragione sociale (anche una parte interna), la partita IVA o il codice fiscale, un numero di telefono dell'anagrafica (principale o no, con o senza spazi) e il nome o il telefono di un referente collegato. Per partita IVA, codice fiscale, telefoni e referenti scrivi l'inizio della parola o del numero, almeno 3 caratteri: per esempio \"ros\" trova il referente Rossi, \"02 6885\" trova 02 6885 7892.",
            'Usa le schede sopra la tabella per separare le anagrafiche: Tutte, Persone fisiche o Aziende. La colonna Tipo mostra a quale gruppo appartiene ogni riga.',
            'Per restringere la ricerca usa i filtri sulle colonne, per esempio Fonte, Fornitore o Stato convenzione.',
            "Le colonne Commerciale, Partner commerciale, Supervisore, Segnalatore e Operatori mostrano il team dell'anagrafica: Operatori riporta i Gestori account nel loro ordine. Puoi filtrarle per nome e ordinarle, tranne Operatori che si filtra soltanto.",
            'Per vedere la scheda, apri il menu Azioni della riga e scegli Visualizza.',
          ],
        },
        {
          type: 'tip',
          text: 'Se usi spesso gli stessi filtri, salvali con Salva vista in Filtri salvati. La vista può essere Privata, condivisa con Tutti o solo con le Persone che scegli; per ripartire da zero usa Azzera filtri.',
        },
      ],
    },
    {
      id: 'registry-record',
      title: 'La scheda anagrafica',
      blocks: [
        {
          type: 'paragraph',
          text: "Per creare una scheda premi **Nuova anagrafica**: il modulo ha lo stesso aspetto del dettaglio, con le stesse sezioni e **righe chiuse**. Fai clic sulla riga (o sulla matita) per aprirla, poi **Fatto** per tenere il valore o **Ripristina** per riportarlo com'era. Nei **Dati anagrafici** scegli prima il Tipo, Persona fisica o Azienda (i campi cambiano di conseguenza): con Fatto il nome compare in testa alla scheda. Contatti e Indirizzi sono nella colonna di destra, con i campi già pronti da compilare: Email, Telefono (obbligatorio), PEC, Fax e Sito web, più **Aggiungi contatto** per altri recapiti, e un indirizzo con il suo Tipo sede, più **Aggiungi indirizzo** per le altre sedi. **Salva** controlla tutto e crea l'anagrafica; se esci senza salvare ti viene chiesta conferma.",
        },
        {
          type: 'table',
          headers: ['Sezione', 'Cosa contiene'],
          rows: [
            ['Dati anagrafici', 'Ragione sociale (aziende) oppure Nome e Cognome (persone fisiche), codice fiscale, partita IVA e, per le persone fisiche, data e luogo di nascita. Il codice fiscale di un\'azienda è di 11 cifre; per una ditta individuale puoi inserire il codice fiscale di 16 caratteri del titolare, diverso dalla partita IVA.'],
            ['Relazioni', 'Fonte, Settori merceologici, Commerciale, Partner commerciale e Segnalatore.'],
            ['Team', 'Supervisore e Gestori account, in ordine di importanza dal primo in alto; riordinali con Sposta su e Sposta giù.'],
            ['Dati commerciali', 'Gruppo IVA, Fornitore, Fornitore qualificato (solo per i fornitori), Stato convenzione (In trattativa, Respinta o Concordata), Classe dimensionale, Numero dipendenti e Note convenzione.'],
            ['Note generali', "Il riquadro giallo, lo stesso di Gestione richieste (nel dettaglio in cima ai dati dell'anagrafica, nella creazione in cima alla colonna di destra): un testo libero (fino a 5000 caratteri) con ciò che chi apre l'anagrafica deve leggere per primo."],
            ['Contatti', 'Email, Telefono (obbligatorio), PEC, Fax e Sito web; con Aggiungi contatto ne inserisci altri e indichi il Contatto principale.'],
            ['Indirizzi', 'Uno o più indirizzi, ciascuno con un Tipo sede: Sede legale, Consegna, Fatturazione o Sede operativa. Nazione, Regione, Provincia e Comune sono sempre visibili: per un indirizzo estero scegli la Nazione.'],
            ['Referenti', 'Le persone di contatto del cliente, a tutta larghezza sotto le altre sezioni: ogni card mostra il nome, sotto il suo Tipo referente (per esempio Amministratore, Contabilità o Titolare) e i contatti principali. Il Referente principale porta il badge Principale e si sceglie dalla riga **Referente principale** (solo tra i referenti collegati; se togli quello principale passa al primo rimasto). Il Referente secondario porta il badge Secondario e si sceglie dalla riga **Referente secondario** tra gli altri referenti collegati, oppure Nessuno; quando è vuoto e aggiungi un referente, si imposta da solo su quello appena aggiunto (puoi cambiarlo o rimetterlo a Nessuno prima di salvare); se lo togli dai referenti o lo scegli come principale, il secondario resta vuoto. Sono il Referente 1 e il Referente 2 che la commessa mostra in Info cliente.'],
            ['Altri campi', "I campi personalizzati delle anagrafiche, tra cui Tag: scegli uno o più tag dall'elenco gestito nel modulo Tag. Compaiono anche nel dettaglio, raggruppati come nel modulo."],
          ],
        },
        {
          type: 'warning',
          text: 'Solo le anagrafiche segnate come Fornitore compaiono tra i fornitori selezionabili nella scheda prodotto.',
        },
        {
          type: 'tip',
          text: 'Su un’anagrafica che viene dal vecchio QNet, sotto i Contatti trovi **Non trovi un contatto? Controlla nel vecchio QNet**: il link apre la scheda di quell’anagrafica nel vecchio QNet, in una nuova scheda. Il vecchio QNet può chiederti di accedere.',
        },
      ],
    },
    {
      id: 'editing-a-registry',
      title: "Modificare un'anagrafica",
      blocks: [
        {
          type: 'paragraph',
          text: "Non esiste una pagina di modifica separata: l'anagrafica si modifica **direttamente dal suo dettaglio**, un campo alla volta, campi personalizzati compresi.",
        },
        {
          type: 'steps',
          items: [
            "Apri l'anagrafica dall'elenco.",
            'Passa col mouse sul campo da cambiare e premi la **matita** (o fai clic sul valore).',
            'Modifica il valore nel controllo che compare.',
            "Premi **Salva** (o Invio nei campi di testo e numero) per salvare solo quel campo; **Annulla** (o Esc, o un clic fuori dal campo aperto) per chiuderlo lasciandolo com'era, senza salvare.",
          ],
        },
        {
          type: 'note',
          text: "I **Dati anagrafici** (tipo, nome o ragione sociale, codice fiscale, partita IVA…) si modificano insieme: la matita apre l'intera scheda e Salva aggiorna anche il nome dell'anagrafica. **Contatti** e **Indirizzi**, in fondo ai dati della scheda, si aggiungono, modificano ed eliminano lì stesso e si salvano subito.",
        },
        {
          type: 'note',
          text: 'Un campo senza matita non è modificabile da te: i permessi del tuo ruolo lo rendono in sola lettura.',
        },
        {
          type: 'note',
          text: "Le **Note generali** si scrivono dentro il loro riquadro in cima ai dati dell'anagrafica: fai clic sul testo (o sulla matita), scrivi e premi **Salva**. Se l'anagrafica non ha note e non puoi modificarle, il riquadro non compare.",
        },
      ],
    },
    {
      id: 'list-editing',
      title: "Modifica rapida dall'elenco",
      blocks: [
        {
          type: 'paragraph',
          text: "Un clic su una cella modificabile (Fonte, Fornitore, Stato convenzione, Classe dimensionale, Commerciale, Partner commerciale, Supervisore, Segnalatore, Operatori) la modifica **direttamente nell'elenco**, con le **stesse regole del dettaglio**: un valore non valido o un campo che non puoi modificare viene rifiutato con un messaggio e la cella torna al valore di prima.",
        },
        {
          type: 'note',
          text: "Togliendo la spunta **Fornitore** si toglie anche Fornitore qualificato, come dal dettaglio. Togliendo o aggiungendo persone negli **Operatori** gli altri restano nella loro posizione. Il **Nome** deriva dai dati anagrafici e si cambia dal dettaglio; Contatto principale e Creato il restano in sola lettura.",
        },
      ],
    },
    {
      id: 'registry-notes',
      title: "Note dell'anagrafica",
      blocks: [
        {
          type: 'paragraph',
          text: 'Nella colonna di destra del dettaglio c’è la scheda **Note**, la prima: qui discuti il cliente o il fornitore con i colleghi, menzionandoli con **@** come nelle Opportunità. Dalla tabella apri le stesse note con l’azione **Note** della riga, che mostra quante ce ne sono. Le note scritte nel vecchio QNet arrivano con la migrazione.',
        },
        {
          type: 'tip',
          text: 'La scheda e l’azione Note compaiono a chi può vedere l’anagrafica; per scrivere una nota serve anche il permesso di creare note. Le note sono diverse dal campo **Note generali**, che resta un testo del record.',
        },
      ],
    },
    {
      id: 'registry-documents',
      title: "Documenti dell'anagrafica",
      blocks: [
        {
          type: 'paragraph',
          text: "Ogni anagrafica raccoglie i suoi file (visure, contratti quadro, certificazioni) nella scheda Documenti, nella colonna di destra del dettaglio. Dalla tabella li apri anche con l'azione Documenti della riga, che mostra quanti file ci sono.",
        },
        {
          type: 'steps',
          items: [
            "Apri il dettaglio dell'anagrafica e scegli la scheda Documenti, oppure premi Documenti nella riga della tabella.",
            "Trascina uno o più file nell'area di caricamento, oppure cliccala per sceglierli.",
            'Attendi la fine del caricamento: il file compare nella lista, pronto da scaricare.',
          ],
        },
        {
          type: 'paragraph',
          text: "Gli stessi file si consultano anche dal dettaglio di Opportunità, Offerte e Commesse di quell'anagrafica, nella scheda Documenti anagrafica: lì sono in sola lettura, si caricano ed eliminano solo dall'anagrafica.",
        },
        {
          type: 'tip',
          text: "La scheda e l'azione Documenti compaiono solo con il permesso Visualizza documenti delle Anagrafiche; per caricare o eliminare file servono anche i permessi sui Documenti. Eliminando un'anagrafica si eliminano anche i suoi documenti.",
        },
      ],
    },
    {
      id: 'related-records',
      title: 'Opportunità, offerte, commesse e task del cliente',
      blocks: [
        {
          type: 'paragraph',
          text: "Sotto la scheda dell'anagrafica trovi le schede Opportunità, Offerte, Commesse e Task: ognuna mostra la stessa tabella del modulo, con i soli record di quel cliente. Il numero accanto al nome compare dopo aver aperto la scheda.",
        },
        {
          type: 'list',
          items: [
            'Ricerca, filtri, colonne ed esportazione funzionano come nella pagina del modulo, ma restano limitati al cliente.',
            "Le azioni della riga (Visualizza, Note, Documenti, Elimina…) aprono il record in un pannello sopra l'anagrafica, senza lasciarla.",
            'Le Offerte sono quelle delle opportunità del cliente; le Commesse quelle nate dalle sue offerte; i Task quelli collegati al cliente, anche tramite una sua commessa.',
          ],
        },
        {
          type: 'steps',
          items: [
            'Apri la scheda del modulo che ti serve.',
            'Premi il pulsante Nuova opportunità, Nuova offerta, Nuova commessa o Nuovo task sopra la tabella.',
            "Compila il modulo: l'Opportunità e il Task partono già sull'anagrafica (l'opportunità prende anche Commerciale, Partner commerciale, Segnalatore, Supervisore e Gestori account del cliente); per l'Offerta e la Commessa la scelta dell'opportunità o dell'offerta propone solo quelle del cliente.",
            'Salva: la tabella della scheda si aggiorna.',
          ],
        },
        {
          type: 'tip',
          text: 'Vedi solo le schede dei moduli che puoi consultare, e il pulsante di creazione solo se puoi creare in quel modulo.',
        },
      ],
    },
    {
      id: 'configured-commissions',
      title: 'Commissioni configurate',
      blocks: [
        {
          type: 'paragraph',
          text: "Su ogni anagrafica, che sia segnata come **Fornitore** o no, accanto alle altre schede trovi **Commissioni configurate**: la tabella del Configuratore Commissioni con le sole regole che hanno questa anagrafica come **Destinatario**. Le regole Fornitore valide per tutti i fornitori non compaiono qui.",
        },
        {
          type: 'steps',
          items: [
            'Apri la scheda **Commissioni configurate**.',
            'Usa **Visualizza** sulla riga per aprire la regola in un pannello sopra l\'anagrafica, oppure **Elimina** se non è in uso.',
            "Per una nuova regola premi **Nuova configurazione**: il modulo parte con Ruolo destinatario **Fornitore**, ambito **Destinatario specifico** e questa anagrafica come Destinatario. Scrivi il nome, completa Calcolo e Validità e premi **Salva**.",
          ],
        },
        {
          type: 'tip',
          text: 'La scheda compare solo se puoi consultare il Configuratore Commissioni; il pulsante Nuova configurazione solo se puoi crearne.',
        },
      ],
    },
    {
      id: 'new-client-flow',
      title: 'Flusso tipico: un nuovo cliente con referenti e sedi',
      blocks: [
        {
          type: 'steps',
          items: [
            'Se i referenti non esistono ancora, creali da Anagrafiche › Referenti con Nuovo referente.',
            'Apri Anagrafiche › Anagrafiche e premi Nuova anagrafica.',
            'Apri i Dati anagrafici, scegli il Tipo, compilali e premi Fatto.',
            'Se compare Possibile duplicato, in cima alla colonna di destra, controlla prima di continuare.',
            'Nei Contatti, nella colonna di destra, compila almeno il Telefono.',
            'Compila l\'indirizzo con il Tipo sede giusto; con Aggiungi indirizzo inserisci le altre sedi.',
            'Apri le righe che ti servono: in Relazioni, se serve, Commerciale, Partner commerciale e Segnalatore; in Team Supervisore e Gestori account; in Referenti le persone di contatto. Conferma ogni riga con Fatto.',
            'Premi Salva.',
          ],
        },
      ],
    },
    {
      id: 'managing-duplicates',
      title: 'Gestire i duplicati',
      blocks: [
        {
          type: 'paragraph',
          text: "Quando crei un'anagrafica o un referente, QNet cerca schede simili. Se ne trova, mostra Possibile duplicato, con il tipo di scheda (Utente, Anagrafica o Referente) e il dato uguale: email, telefono, codice fiscale o partita IVA. Lo stesso avviso compare quando inserisci un nuovo cliente da Gestione Richieste.",
        },
        {
          type: 'paragraph',
          text: 'Codice fiscale e partita IVA vengono confrontati tra loro: per le aziende il codice fiscale di solito coincide con la partita IVA, quindi un codice fiscale uguale alla partita IVA di un\'altra scheda viene segnalato come possibile duplicato.',
        },
        {
          type: 'steps',
          items: [
            'Leggi il nome indicato nel riquadro.',
            'Cerca quella scheda nella tabella per verificare.',
            'Se è la stessa persona o azienda, premi Annulla e usa la scheda esistente. Se i doppioni sono già in elenco, uniscili (vedi **Unire i duplicati**).',
            'Se è un caso diverso, puoi salvare lo stesso.',
          ],
        },
        {
          type: 'warning',
          text: "**Codice fiscale e partita IVA** sono univoci **dentro lo stesso modulo**: non possono esserci due anagrafiche, due referenti o due utenti con lo stesso codice, e il salvataggio viene bloccato. La stessa partita IVA può invece stare su un'anagrafica, su un referente e su un utente: in quel caso l'avviso Possibile duplicato compare, ma puoi salvare. Il **telefono** già presente su un'altra scheda, di qualsiasi tipo, blocca il salvataggio. Le regole valgono ovunque inserisci il dato: creazione, modifica, contatti del dettaglio e Gestione Richieste. Fa eccezione il telefono condiviso tra un'anagrafica e i suoi referenti collegati: l'azienda può avere lo stesso numero del proprio referente (e viceversa), anche se quel numero è già salvato su altre aziende del referente (ad esempio il cellulare del titolare usato per tutte le sue società). Resta bloccato il numero di un referente non collegato all'anagrafica, e un numero salvato su un'altra azienda che il referente collegato non ha. L'email invece genera solo l'avviso: tocca a te decidere se la scheda è davvero un duplicato.",
        },
      ],
    },
    {
      id: 'merging-duplicates',
      title: 'Unire i duplicati',
      blocks: [
        {
          type: 'paragraph',
          text: "Se nell'elenco trovi la stessa persona o azienda più volte, puoi **unire i duplicati** in una sola anagrafica senza perdere nulla: opportunità, offerte, commesse, attività, fatture, acquisti, provvigioni, note e documenti passano sull'anagrafica che mantieni.",
        },
        {
          type: 'steps',
          items: [
            'Nella tabella spunta da **2 a 5 righe** da unire.',
            'Apri il menu **Azioni** e scegli **Unisci duplicati**: si apre la finestra con un\'anteprima.',
            'In alto scegli con **Mantieni questo** il record che resta: QNet ti consiglia quello con più collegamenti, a parità il più vecchio.',
            'Nella sezione **Dati** vedi i campi che differiscono (spunta **Mostra anche i campi uguali** per vederli tutti): per ognuno scegli da quale record prendere il valore. Per le note lunghe puoi anche scegliere **Unisci i testi**.',
            'Nelle sezioni sotto (contatti, indirizzi, settori, referenti, gestori interni, note, documenti) togli la spunta alle informazioni dei duplicati che non vuoi portare sul record mantenuto. Quelle già presenti sul principale sono segnate **Già presente** e non vengono duplicate.',
            'Controlla **Collegamenti che passano al record mantenuto**, poi premi **Unisci** e conferma.',
          ],
        },
        {
          type: 'warning',
          text: "Dopo la conferma i duplicati vengono **eliminati** e l'operazione **non si può annullare**. I collegamenti con gli altri moduli passano sempre sul record mantenuto; si scartano solo le informazioni che togli dalla spunta.",
        },
        {
          type: 'note',
          text: "L'azione è disponibile solo se hai i permessi per **modificare** e per **eliminare** le anagrafiche. Se la scheda risultante non è valida (per esempio un'azienda senza ragione sociale) o i gestori interni sono troppi, la finestra ti mostra il motivo e non cambia nulla.",
        },
      ],
    },
    {
      id: 'protected-fields',
      title: 'Campi protetti',
      blocks: [
        {
          type: 'paragraph',
          text: 'Alcuni campi sono protetti: la modifica va proposta e poi approvata da un responsabile. Le Anagrafiche non hanno campi protetti.',
        },
        {
          type: 'note',
          text: 'Il campo Fonte è protetto in Gestione Richieste e in Gestione Iscritti: la procedura per proporne la modifica è descritta nella guida di Gestione Richieste.',
        },
      ],
    },
  ],
}

export default guide
