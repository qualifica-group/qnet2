/** Etichette italiane (namespace `aiAssistantWrites`, spec 0456, ADR 0030): scritture dell'assistente. */
export const aiAssistantWrites = {
  group: {
    label: 'Azioni del gruppo',
    state: {
      sent: 'Partita',
      not_sent: 'Non partita',
      uncertain: 'Esito incerto',
    },
    summary: '{{sent}} partite su {{total}}.',
    uncertainHint: 'Verifica le azioni con esito incerto prima di riprovare.',
    action: 'Azione {{number}}',
  },
  reasons: {
    limite_orario: 'Limite orario di scritture raggiunto: riprova più tardi.',
    limite_giornaliero: 'Limite giornaliero di scritture raggiunto: riprova domani.',
    record_cambiato: 'Il record è cambiato dopo l\'anteprima.',
    anteprima_scaduta: 'L\'anteprima è scaduta.',
    anteprima_sostituita: 'L\'anteprima è stata sostituita da un\'altra.',
    gruppo_interrotto: 'Una azione precedente del gruppo si è interrotta con un guasto.',
    other: 'Non è stata scritta: QNET2 ha rifiutato l\'azione.',
  },
  section: {
    title: 'Scritture',
    description: 'Quante azioni l\'assistente può eseguire senza chiedere conferma e quante in un\'ora o in un giorno. Il connettore indica i massimi: puoi scendere, non salire.',
    threshold: 'Senza conferma, per tipo, nella finestra',
    window: 'Finestra (minuti)',
    maxGroup: 'Azioni al massimo in un gruppo',
    hourLimit: 'Limite orario, per tipo',
    dayLimit: 'Limite giornaliero, per tipo',
    classes: { creazione: 'Creazioni', modifica: 'Modifiche', eliminazione: 'Eliminazioni' },
    ceiling: 'massimo {{max}}',
    ceilingUnknown: {
      not_configured: 'Connettore non configurato: i massimi non sono noti.',
      insecure: 'Connessione al connettore non sicura: i massimi non sono noti.',
      rejected: 'Il connettore ha rifiutato la richiesta: i massimi non sono noti.',
      unreachable: 'Il connettore non risponde: i massimi non sono noti.',
      malformed: 'Risposta del connettore non valida: i massimi non sono noti.',
    },
    ceilingUnknownHint: 'I valori si possono salvare lo stesso: il connettore applica comunque i propri massimi.',
    save: 'Salva',
    saved: 'Salvato.',
    errors: {
      invalid: 'Valori non validi: controlla gli intervalli indicati.',
      above_ceiling: 'Un valore supera il massimo del connettore: abbassalo.',
      generic: 'Non è stato possibile salvare. Riprova.',
    },
  },
}
