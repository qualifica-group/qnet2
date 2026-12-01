import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'leads',
  title: 'Lead',
  summary: "Il lead è un contatto generato da una campagna, sempre legato a un'anagrafica e a una campagna.",
  sections: [
    {
      id: 'create-a-lead',
      title: 'Creare un lead',
      blocks: [
        {
          type: 'steps',
          items: [
            'Apri **Commerciale › Marketing e Lead › Lead** e clicca **Nuovo lead**: il modulo ha lo stesso aspetto della scheda, con le stesse sezioni e **righe chiuse**.',
            "Fai clic su una riga (o sulla matita) per aprirla, scegli il valore e premi **Fatto** per tenerlo o **Ripristina** per riportarlo com'era (vedi tabella).",
            'Clicca **Salva**: QNet controlla tutto e crea il lead. Se esci senza salvare ti viene chiesta conferma.',
          ],
        },
        {
          type: 'table',
          headers: ['Campo', 'Note'],
          rows: [
            ['**Anagrafica**', "Obbligatoria: un'anagrafica già presente."],
            ['**Campagna**', 'Obbligatoria.'],
            ['**Sede**', 'La sede operativa del lead.'],
            ['**Operatore**', "Chi segue il lead; l'elenco mostra solo gli operatori della sede scelta. Se l'operatore è collegato a un referente, quel referente diventa il **Commerciale** dell'anagrafica (anche cambiando operatore o assegnando in massa): un Commerciale scelto a mano non viene sostituito."],
            ['**Fonte**', 'Obbligatoria. Precompilata dalla Fonte della campagna, se presente; modificabile.'],
            ['Prodotti di interesse', 'Limitati alle categorie della campagna.'],
            ['**Note**', 'Testo libero, massimo 5000 caratteri.'],
            ['Dati importati', 'Coppie **Chiave** e **Valore**, di solito da un import: si apre la riga e si aggiungono con **Aggiungi campo**.'],
          ],
        },
        {
          type: 'paragraph',
          text: 'Se cambi campagna e alcuni prodotti non sono più coperti, QNet chiede conferma: clicca **Rimuovi e continua**.',
        },
        {
          type: 'tip',
          text: "Attiva **Converti automaticamente in Opportunità** per creare subito l'opportunità insieme al lead (serve il permesso di creare opportunità).",
        },
      ],
    },
    {
      id: 'editing-a-lead',
      title: 'Modificare un lead',
      blocks: [
        {
          type: 'paragraph',
          text: 'Non esiste una pagina di modifica separata: il lead si modifica **direttamente dalla sua scheda**, un campo alla volta.',
        },
        {
          type: 'steps',
          items: [
            "Apri il lead dall'elenco.",
            'Passa col mouse sul campo da cambiare e premi la **matita** (o fai clic sul valore).',
            'Modifica il valore nel controllo che compare.',
            "Premi **Salva** per salvare quel campo; **Annulla** (o Esc, o un clic fuori dal campo aperto) lo chiude lasciandolo com'era, senza salvare.",
          ],
        },
        {
          type: 'note',
          text: "Alcuni campi ne aggiornano altri, come in creazione: cambiare la **Campagna** precompila Sede e Fonte (se la campagna le ha) e può chiedere di rimuovere i prodotti non più coperti; cambiare la **Sede** svuota l'Operatore; scegliere un **Operatore** compila la Sede se è vuota. Il salvataggio porta con sé anche questi campi.",
        },
        {
          type: 'note',
          text: 'Un campo senza matita non è modificabile da te: i permessi del tuo ruolo lo rendono in sola lettura (oppure non puoi modificare un campo che quel cambio aggiornerebbe).',
        },
      ],
    },
    {
      id: 'lead-status',
      title: 'Stato del lead',
      blocks: [
        { type: 'paragraph', text: 'Lo **Stato lead** si aggiorna da solo:' },
        {
          type: 'table',
          headers: ['Stato lead', 'Quando'],
          rows: [
            ['**Non associato**', 'Il lead non ha ancora un operatore.'],
            ['**Associato**', 'Il lead ha un operatore assegnato.'],
            ["**Convertito in opportunità**", "Dal lead è nata un'opportunità."],
          ],
        },
        {
          type: 'paragraph',
          text: 'Le colonne **Assegnato** e **Convertito** permettono di filtrare i lead per stato.',
        },
      ],
    },
    {
      id: 'assign-operators',
      title: 'Assegnare i lead agli operatori',
      blocks: [
        {
          type: 'steps',
          items: [
            'Nella tabella **Lead** seleziona i lead.',
            'Clicca **Assegna operatori**.',
            'Scegli il **Tipo di assegnazione**: **Smistamento equo** (distribuisce bilanciando il carico) o **Assegna a operatore** (tutti allo stesso operatore).',
            'Con **Smistamento equo** compare la lista degli operatori raggruppati per Sede: sono tutti selezionati, deseleziona chi non deve ricevere lead (per gruppo intero o singolo operatore).',
            'Sotto la lista, l’interruttore **Tieni conto del carico attuale** (acceso di default) dà più lead a chi ne ha meno in carico; spento, divide i lead in parti uguali tra gli operatori selezionati senza contare quelli che hanno già.',
            'Clicca **Assegna**.',
          ],
        },
        {
          type: 'paragraph',
          text: 'Compaiono solo gli operatori della sede competenti per i lead scelti, con il numero di lead già in carico a ciascuno; i lead senza operatore competente vengono indicati come esclusi.',
        },
        {
          type: 'warning',
          text: 'Alcune modalità non sono disponibili se la selezione contiene lead di campagne diverse. Un gruppo lasciato senza operatori selezionati non riceve i suoi lead.',
        },
      ],
    },
    {
      id: 'convert-to-opportunity',
      title: 'Convertire un lead in opportunità',
      blocks: [
        { type: 'paragraph', text: 'Tre modi, senza compilare moduli:' },
        {
          type: 'list',
          items: [
            'dalla scheda del lead, con **Crea opportunità** (poi il pulsante diventa **Vai all\'opportunità**, visibile se hai il permesso di vedere le opportunità);',
            'dalla tabella, selezionando più lead e cliccando **Converti in opportunità**;',
            'alla fine di un import, con la conversione automatica.',
          ],
        },
        {
          type: 'table',
          headers: ["Nell'opportunità", 'Da dove arriva'],
          rows: [
            ['Anagrafica, Note generali', 'Dal lead.'],
            ['Sede operativa', 'La sede del lead, modificabile.'],
            ['Gestori account', 'L\'operatore del lead diventa il secondo gestore account.'],
            ['Righe di classificazione', 'Funzioni aziendali e categorie della campagna (o del suo progetto).'],
            ['Prodotti di interesse', 'Quelli del lead.'],
          ],
        },
        {
          type: 'paragraph',
          text: "Insieme all'opportunità nasce un'offerta collegata, con una riga per ogni prodotto di interesse vendibile (quantità 1, prezzo del prodotto).",
        },
        {
          type: 'paragraph',
          text: "Se assegni o cambi l'**Operatore** del lead dopo la conversione, anche le richieste nate dal lead passano al nuovo operatore, che riceve la notifica se non era già tra i Gestori account della richiesta. Restano invariate le richieste chiuse e quelle a cui hai assegnato a mano un altro operatore in Gestione Richieste; togliere l'operatore dal lead non lo toglie dalle richieste.",
        },
        {
          type: 'paragraph',
          text: "La conversione viene bloccata se il lead ha già un'opportunità, se la campagna non ha funzione aziendale o categoria prodotto, o se l'anagrafica ha già un'opportunità aperta (in quel caso aggiungi l'offerta a quella esistente).",
        },
        {
          type: 'warning',
          text: 'La conversione multipla vale tutta o niente. Se un solo lead non è convertibile, QNet elenca quelli bloccati e il motivo: deselezionali e riprova.',
        },
      ],
    },
  ],
}

export default guide
