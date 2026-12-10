import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'settings',
  title: 'Impostazioni',
  summary:
    'La pagina delle tue preferenze personali: profilo e lingua, password e impostazioni di sistema (apertura dei moduli, dimensione dell’interfaccia, formato data, colore tema, notifiche via email, tour di benvenuto).',
  sections: [
    {
      id: 'overview',
      title: 'Cos’è e dove si trova',
      blocks: [
        {
          type: 'paragraph',
          text: 'Si apre da **Impostazioni**, in fondo al menu laterale. Ogni utente vede e cambia solo le proprie preferenze. A sinistra trovi il tuo nome e la tua email e l’elenco delle sezioni: **Profilo**, **Password** e **Impostazioni sistema**; a destra, la sezione scelta.',
        },
      ],
    },
    {
      id: 'profile',
      title: 'Profilo',
      blocks: [
        {
          type: 'steps',
          items: [
            'Apri **Profilo**.',
            'Per l’avatar carica un’immagine (JPEG, PNG, GIF o WebP, fino a 10 MB) oppure rimuovi quella attuale.',
            'Aggiorna **Nome** e scegli la **Lingua** (Italiano o Inglese).',
            'Premi **Salva modifiche**.',
          ],
        },
        { type: 'note', text: 'L’email del profilo non si modifica da qui.' },
      ],
    },
    {
      id: 'password',
      title: 'Password',
      blocks: [
        {
          type: 'steps',
          items: [
            'Apri **Password**.',
            'Compila **La password attuale**, **Nuova password** e **Ripeti la nuova password**.',
            'Premi **Cambia la password**.',
          ],
        },
        { type: 'note', text: 'La nuova password deve avere almeno 8 caratteri e le due copie devono coincidere.' },
      ],
    },
    {
      id: 'system-settings',
      title: 'Impostazioni sistema',
      blocks: [
        {
          type: 'paragraph',
          text: 'La sezione è fatta di schede, raggiungibili anche dall’elenco a sinistra sotto **Impostazioni sistema**. Valgono solo per te.',
        },
        {
          type: 'table',
          headers: ['Scheda', 'Cosa decide'],
          rows: [
            ['**Modalità apertura moduli**', 'Se creazione, modifica e dettaglio si aprono in un pannello (**Solo modale**), a pagina intera (**Solo pagina singola**) oppure modulo per modulo (**Personalizzata**). **Ripristina default** riporta tutti i moduli alla pagina singola.'],
            ['**Risoluzione interfaccia**', 'Ingrandisce o rimpicciolisce testi, layout e tabelle di tutta l’app; 100% è la dimensione normale.'],
            ['**Formato data**', 'Come vedi date (Giorno/Mese/Anno, Mese/Giorno/Anno, Anno-Mese-Giorno) e orari (24 ore o 12 ore), con anteprima.'],
            ['**Colore tema**', 'La palette di pulsanti, evidenziazioni e menu laterale, tra otto combinazioni; vale col tema chiaro e con quello scuro.'],
            ['**Notifiche via email**', 'L’interruttore **Ricevi le notifiche anche via email**: spento, le notifiche restano solo nella campanella. Si salva subito. Le email di accesso (benvenuto e reimpostazione password) arrivano comunque.'],
            ['**Tour di benvenuto**', 'Il pulsante **Avvia tour** ripropone la presentazione del menu laterale e delle icone dell’intestazione. Non è disponibile mentre impersoni un altro utente.'],
          ],
        },
      ],
    },
  ],
}

export default guide
