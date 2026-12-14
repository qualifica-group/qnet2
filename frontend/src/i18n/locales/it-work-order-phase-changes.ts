/**
 * Dominio di sola lettura `work-order-phase-changes` (spec 0459 D-5): storico dei cambi di stato di tutte le
 * commesse, letto dall'API tabellare. Non ha pagina: servono solo le etichette delle colonne.
 */
export const workOrderPhaseChanges = {
  columns: {
    work_order_id: 'ID commessa',
    work_order_code: 'Commessa n.',
    work_order_title: 'Titolo commessa',
    from_phase: 'Stato di partenza',
    to_phase: 'Stato di arrivo',
    changed_at: 'Data cambio',
    changed_by: 'Utente',
    origin: 'Provenienza',
  },
}
