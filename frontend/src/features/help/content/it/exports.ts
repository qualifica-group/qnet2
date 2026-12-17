import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'exports',
  title: 'I miei export',
  summary:
    'L’elenco degli export che hai avviato: stato, scarico del file, eliminazione e scadenza. I file grandi si preparano in background e ti avvisano a fine lavoro.',
  sections: [
    {
      id: 'overview',
      title: 'Cosa mostra la pagina',
      blocks: [
        {
          type: 'paragraph',
          text: 'La pagina elenca solo i TUOI export, dal più recente: nome, stato, formato, numero di righe, data di avvio, data del primo scarico e data di scadenza. Si apre dal link **I miei export** in fondo al menu laterale, accanto a **Notifiche**.',
        },
        {
          type: 'note',
          text: 'Accanto al link nel menu compare il numero degli export pronti che non hai ancora scaricato.',
        },
      ],
    },
    {
      id: 'sync-and-background',
      title: 'Export immediati e in background',
      blocks: [
        {
          type: 'paragraph',
          text: 'Ogni export apre il pannello **Esporta dati** con **Preparazione del file in corso…**: il download parte appena il file è pronto. Se il file è grande, sotto compare una frase che ti dice che ci vorrà un po’ e che puoi chiudere il pannello. Se resti, il download parte comunque quando il file è pronto; se chiudi, l’export prosegue in background e a fine lavoro ricevi una notifica nella campanella (e una email, se hai attivato le email nelle **Impostazioni**) con il collegamento a questa pagina.',
        },
        {
          type: 'note',
          text: 'Anche gli export scaricati subito compaiono in elenco, ma non generano notifica.',
        },
      ],
    },
    {
      id: 'new-badge',
      title: 'Il badge "Nuovo"',
      blocks: [
        {
          type: 'paragraph',
          text: 'Il badge **Nuovo** accanto al nome segna un export completato che non hai ancora scaricato. Sparisce al primo scarico, quando si valorizza la colonna **Scaricato il**.',
        },
      ],
    },
    {
      id: 'download',
      title: 'Scaricare un export',
      blocks: [
        {
          type: 'steps',
          items: [
            'Trova la riga dell’export completato.',
            'Premi l’icona **Scarica** (la freccia in giù) nella colonna delle azioni.',
          ],
        },
        {
          type: 'note',
          text: 'Mentre l’export è in corso (stato **In corso**) non c’è nulla da scaricare: la pagina si aggiorna da sola ogni pochi secondi finché c’è un export in lavorazione.',
        },
      ],
    },
    {
      id: 'delete',
      title: 'Eliminare gli export',
      blocks: [
        {
          type: 'list',
          items: [
            'L’icona **Elimina** (il cestino) sulla riga cancella quell’export e il suo file, dopo conferma. Non è disponibile finché l’export è in corso.',
            'Come nelle altre tabelle, puoi spuntare più righe e scegliere **Elimina selezionati** dalle azioni sulla selezione: gli export ancora in corso vengono saltati.',
            '**Elimina già scaricati**, in alto a destra, cancella in un colpo solo tutti i tuoi export già scaricati, dopo conferma; un messaggio dice quanti ne ha eliminati.',
          ],
        },
      ],
    },
    {
      id: 'expiry',
      title: 'Scadenza dei file',
      blocks: [
        {
          type: 'paragraph',
          text: 'I file restano disponibili per **7 giorni** dal completamento (colonna **Scade il**). Passato il termine il file viene cancellato e la riga resta in elenco con stato **Scaduto**: per riaverlo, rilancia l’export dalla pagina d’origine.',
        },
      ],
    },
    {
      id: 'failed',
      title: 'Export non riusciti',
      blocks: [
        {
          type: 'paragraph',
          text: 'Se un export non riesce, la riga ha stato **Fallito** e mostra il motivo accanto al nome; ricevi anche la notifica "Export non riuscito". Non esiste un "riprova": rilancia l’export dalla pagina d’origine. Le righe fallite più vecchie di 7 giorni vengono eliminate in automatico.',
        },
      ],
    },
  ],
}

export default guide
