import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'document-checklists',
  title: 'Checklist documentali',
  summary: 'Elenchi di documenti da raccogliere, sincronizzati con DocumentiOk.',
  sections: [
    {
      id: 'overview',
      title: 'Panoramica',
      blocks: [
        {
          type: 'paragraph',
          text: 'Il modulo si trova in **Configurazione › Documenti › Checklist documentali**. Una checklist definisce i documenti da raccogliere. Ogni salvataggio viene inviato automaticamente ad **DocumentiOk**, che si occupa della raccolta e della validazione dei documenti con l\'AI. Il **codice** della checklist servirà per creare le richieste di documenti.',
        },
      ],
    },
    {
      id: 'checklist-fields',
      title: 'Campi della checklist',
      blocks: [
        {
          type: 'list',
          items: [
            '**Nome**: il nome mostrato negli elenchi.',
            '**Codice**: solo lettere, cifre, _ e -; viene salvato in maiuscolo ed è unico. Non si può più modificare dopo la prima sincronizzazione riuscita.',
            '**Categoria**: facoltativa, una sola per checklist; si sceglie tra le categorie create in **Configurazione › Documenti › Categorie checklist** e si può svuotare. Serve a filtrare checklist e richieste in DocumentiOk.',
            '**Descrizione**: nota libera.',
            '**Attiva**: per smettere di usare una checklist è meglio disattivarla che eliminarla.',
          ],
        },
      ],
    },
    {
      id: 'groups',
      title: 'I gruppi di documenti',
      blocks: [
        {
          type: 'paragraph',
          text: 'La card **Gruppi di documenti** raggruppa le voci: nel portale del cliente ogni gruppo di primo livello diventa una scheda, i sottogruppi sono sezioni apribili dentro la scheda, e le voci senza gruppo vanno in "Altri documenti". Si possono creare fino a **50 gruppi**, sottogruppi compresi, su **4 livelli** al massimo (per esempio Reddito › 2024 › Buste paga). **Nuovo gruppo** aggiunge un gruppo di primo livello, **Aggiungi sottogruppo** su una riga ne crea uno dentro quel gruppo; il **Gruppo padre** di ogni gruppo si può cambiare in qualsiasi momento per spostarlo, con tutti i suoi sottogruppi, in un altro punto dell\'albero. Ogni gruppo ha un nome, unico tra i gruppi con lo stesso padre, e una descrizione, e mostra quante voci contiene. **Sposta su** / **Sposta giù** lo scambiano con il gruppo vicino dello stesso livello. Eliminando un gruppo si eliminano anche i suoi sottogruppi; le voci non vengono cancellate: passano a "Nessun gruppo".',
        },
        {
          type: 'paragraph',
          text: 'Cosa tenere presente su DocumentiOk: rinominare un gruppo crea in DocumentiOk un gruppo nuovo, e quello con il vecchio nome resta vuoto nel backoffice di DocumentiOk finché qualcuno non lo elimina; nel portale l\'ordine dei gruppi segue l\'ordine delle voci (viene prima il gruppo della prima voce); le richieste documenti già create non cambiano, i nuovi gruppi valgono per quelle create dopo.',
        },
      ],
    },
    {
      id: 'items',
      title: 'Le voci',
      blocks: [
        {
          type: 'paragraph',
          text: 'Una checklist può avere fino a **200 voci**, una per documento richiesto. Riordinale trascinandole oppure con **Sposta su** / **Sposta giù**.',
        },
        {
          type: 'table',
          headers: ['Campo', 'Significato'],
          rows: [
            ['Nome, Descrizione', 'Come si chiama il documento e cosa deve contenere.'],
            ['Obbligatoria', 'Il documento è indispensabile.'],
            ['Gruppo', 'Si sceglie tra i gruppi della checklist, di qualsiasi livello, indicati con il percorso (per esempio Reddito › 2024); "Nessun gruppo" porta la voce in "Altri documenti".'],
            ['Tipi di file ammessi', 'pdf, jpg, jpeg, png, webp, heic, docx, odt, txt; ne serve almeno uno.'],
            ['Dimensione massima', 'Fino a 20480 KB (default 10240).'],
            ['Più documenti', 'Se attiva il cliente può caricare fino a 10 file per la voce; ogni file viene controllato da solo con lo stesso prompt e le stesse regole. Se spenta, un solo file.'],
            ['Prompt di validazione', 'Istruzione in italiano per l\'AI, per esempio "Verifica che sia una visura camerale e che riporti la ragione sociale".'],
            ['Età massima del documento', 'Facoltativa, in giorni (1-3650).'],
            ['Campo data estratto', 'Nome del campo data che l\'AI estrae dal documento (per esempio issue_date), con lettere minuscole, cifre e _. Si compila solo con l\'età massima; se vuoto vale issue_date.'],
          ],
        },
        {
          type: 'paragraph',
          text: 'Quando correggi una checklist che ha richieste di documenti aperte (in bozza, inviate o in corso), dopo il salvataggio QNet chiede se **Aggiornare le regole delle richieste aperte** o lasciarle **Solo per le nuove richieste**. Le richieste già inviate restano con le regole iniziali finché non scegli di aggiornarle; l\'aggiornamento parte quando la checklist risulta inviata a DocumentiOk. Correggi la voce esistente invece di eliminarla e crearne una nuova: una voce nuova non raggiunge le richieste aperte. La domanda compare solo a chi può modificare le richieste di documenti.',
        },
      ],
    },
    {
      id: 'list',
      title: 'L\'elenco',
      blocks: [
        {
          type: 'paragraph',
          text: 'Colonne: nome, codice, categoria, attiva, voci, sincronizzazione, ultima sincronizzazione, creata il. Lo stato di sincronizzazione può essere:',
        },
        {
          type: 'list',
          items: [
            '**Sincronizzata**: DocumentiOk è allineato.',
            '**In errore**: passa il mouse o il focus sul badge per leggere l\'errore.',
            '**In attesa**: invio in corso; lo stato si aggiorna ricaricando la pagina.',
          ],
        },
      ],
    },
    {
      id: 'actions',
      title: 'Azioni',
      blocks: [
        {
          type: 'list',
          items: [
            '**Nuova checklist**: crea una checklist.',
            '**Sincronizza di nuovo** (riga): rinvia la checklist a DocumentiOk.',
            '**Attiva** / **Disattiva** (riga).',
            '**Elimina** (riga): la checklist viene tolta anche da DocumentiOk.',
            '**Sincronizza tutte**: allineamento iniziale; invia prima tutte le categorie e poi tutte le checklist, e un messaggio indica quante sono state messe in coda.',
          ],
        },
      ],
    },
    {
      id: 'sync-log',
      title: 'Sincronizzazioni nel dettaglio',
      blocks: [
        {
          type: 'paragraph',
          text: 'Nel dettaglio di una checklist, la sezione **Sincronizzazioni** mostra le ultime 20 chiamate a DocumentiOk con data, operazione, esito, codice HTTP e messaggio.',
        },
      ],
    },
    {
      id: 'connection',
      title: 'Connessione DocumentiOk',
      blocks: [
        {
          type: 'paragraph',
          text: 'Visibile solo a chi ha il permesso dedicato. Si imposta l\'**indirizzo base dell\'API** e il **token**. Il token non viene mai mostrato: lascia il campo vuoto per non cambiarlo. Anche il **segreto del webhook** (che inizia con whsec_) non viene mai mostrato: serve a verificare gli aggiornamenti che DocumentiOk invia a QNet. Copia l\'**URL del webhook** con **Copia** e incollalo in DocumentiOk; senza segreto gli aggiornamenti non vengono accettati. **Prova connessione** verifica che i dati siano corretti.',
        },
      ],
    },
    {
      id: 'errors',
      title: 'Errori comuni',
      blocks: [
        {
          type: 'list',
          items: [
            '**Token non valido**: aggiorna il token nella connessione.',
            '**Codice già usato in DocumentiOk**: scegli un altro codice.',
            '**Connessione non configurata**: imposta indirizzo e token.',
            '**Troppe richieste**: il sistema riprova da solo; basta attendere.',
          ],
        },
      ],
    },
    {
      id: 'permissions',
      title: 'Permessi',
      blocks: [
        {
          type: 'paragraph',
          text: 'Esistono i permessi per **visualizzare**, **creare**, **modificare** ed **eliminare** le checklist; la gestione della connessione ha un permesso separato.',
        },
      ],
    },
  ],
}

export default guide
