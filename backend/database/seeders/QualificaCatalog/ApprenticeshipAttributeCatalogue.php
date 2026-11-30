<?php

namespace Database\Seeders\QualificaCatalog;

use App\Enums\LayoutSectionVariant;

/**
 * The OFFERTA-context fields of the apprenticeship practices: the documents to
 * collect BEFORE the practice is worked and the training data to write on the
 * checklist, from the "Prima della lavorazione" column of the APL sheet (user
 * directive 2026-11-30), which REPLACES the "Apprendistato - Campi Operatore"
 * fields of 2026-10-05. Two checkbox lists, one per party (the company and the
 * apprentice), and the training mode, one choice only. Pure data, like
 * AplInternshipAttributeCatalogue — QualificaCatalogSeeder creates and assigns
 * them on the CATEGORY, QualificaQuoteLayoutSeeder lays them out in the
 * SECTIONS below, QualificaAplPracticeChecklistSeeder brings an installation
 * already seeded up to them.
 *
 * They are the category's WHOLE offer form: it is cut off the "APL" root
 * (CategoryInheritanceRules), so a field assigned on the root never reaches it.
 *
 * `code` is the English identifier; `name` and the option labels are the
 * user-facing values, kept in their original language.
 */
final class ApprenticeshipAttributeCatalogue
{
    /**
     * Seeded under "APL"; it replaces the legacy "Formazione Apprendistato",
     * which the import files, with its products, under "[OLD] APL" as history
     * only (LegacyAplBranch, user directives 2026-10-05/2026-10-13).
     */
    public const string CATEGORY = 'Apprendistato';

    /** A list of checkboxes, several ticked together (spec 0424 D-1). */
    private const array CHECKLIST = ['display' => 'checklist'];

    /** One option only: "Bisogna flaggarne solo uno". */
    private const array RADIO = ['display' => 'radio'];

    /**
     * @var list<array{code: string, name: string, type: string, config: array<string, string>, options: list<array{value: string, label: string}>}>
     */
    public const array ATTRIBUTES = [
        ['code' => 'apprenticeship_company_documents', 'name' => 'Azienda', 'type' => 'enum', 'config' => self::CHECKLIST, 'options' => [
            ['value' => 'completed_checklist', 'label' => 'Checklist compilata'],
            ['value' => 'company_registry_extract', 'label' => 'Visura camerale'],
            ['value' => 'legal_representative_id', 'label' => 'C.I. del legale rappresentante'],
            ['value' => 'company_tutor_id', 'label' => 'C.I. del tutor aziendale, se diverso dal datore di lavoro, con cellulare ed email'],
            ['value' => 'apprenticeship_portal_credentials', 'label' => 'Credenziali del portale apprendistatoregionecampania.it; se assenti, l\'azienda deve crearle.'],
        ]],
        ['code' => 'apprenticeship_apprentice_documents', 'name' => 'Apprendista', 'type' => 'enum', 'config' => self::CHECKLIST, 'options' => [
            ['value' => 'psp', 'label' => 'PSP'],
            ['value' => 'c2', 'label' => 'C2'],
            ['value' => 'identity_document', 'label' => 'C.I.'],
            ['value' => 'curriculum_vitae', 'label' => 'C.V.'],
            ['value' => 'contact_details', 'label' => 'Cellulare ed email. Se non presenti sul CV.'],
        ]],
        ['code' => 'apprenticeship_training_mode', 'name' => 'Dati formazione', 'type' => 'enum', 'config' => self::RADIO, 'options' => [
            ['value' => 'internal', 'label' => 'Formazione interna (l\'azienda ha capacità formativa e la svolge in proprio)'],
            ['value' => 'external_with_internal_capacity', 'label' => 'Formazione esterna, con capacità formativa interna, tramite un ente accreditato (D.G.R. 242/2013, elenco D.D. 156/2016)'],
            ['value' => 'external_without_internal_capacity', 'label' => 'Formazione esterna, senza capacità formativa interna, tramite un ente accreditato'],
        ]],
    ];

    /**
     * The codes the 2026-10-05 revision assigned and the 2026-11-30 directive
     * took off the apprenticeship: withdrawn from THIS category only, because
     * the decree and reporting fields stay on the orientation work order, and
     * every code on the categories that were given it by hand.
     *
     * @var list<string>
     */
    public const array RETIRED_ATTRIBUTES = [
        'decree_status', 'decree_id', 'teaching_tutor', 'hiring_date', 'contract_duration_months',
        'contract_end_date', 'reporting_id', 'company_training_capacity',
        'apprenticeship_y1_uf1_done_by_us', 'apprenticeship_y1_uf1_reason', 'apprenticeship_y1_uf1_sessions',
        'apprenticeship_y1_uf2_done_by_us', 'apprenticeship_y1_uf2_reason', 'apprenticeship_y1_uf2_sessions',
        'apprenticeship_y1_uf3_done_by_us', 'apprenticeship_y1_uf3_reason', 'apprenticeship_y1_uf3_sessions',
        'apprenticeship_y1_stage_done_by_us', 'apprenticeship_y1_stage_reason', 'apprenticeship_y1_stage_sessions',
        'apprenticeship_y2_uf1_done_by_us', 'apprenticeship_y2_uf1_reason', 'apprenticeship_y2_uf1_sessions',
        'apprenticeship_y2_uf4_done_by_us', 'apprenticeship_y2_uf4_reason', 'apprenticeship_y2_uf4_sessions',
        'apprenticeship_y2_uf5_done_by_us', 'apprenticeship_y2_uf5_reason', 'apprenticeship_y2_uf5_sessions',
        'apprenticeship_y2_stage_done_by_us', 'apprenticeship_y2_stage_reason', 'apprenticeship_y2_stage_sessions',
        'apprenticeship_y3_uf2_done_by_us', 'apprenticeship_y3_uf2_reason', 'apprenticeship_y3_uf2_sessions',
        'apprenticeship_y3_uf5_done_by_us', 'apprenticeship_y3_uf5_reason', 'apprenticeship_y3_uf5_sessions',
        'apprenticeship_y3_stage_done_by_us', 'apprenticeship_y3_stage_reason', 'apprenticeship_y3_stage_sessions',
    ];

    /**
     * The offer form in the sheet's order: the documents, one list per party
     * on its own row, then the training data. The sheet's key rule leads the
     * first section, where the operator starts.
     *
     * @var list<array{0: string, 1: string, 2: list<list<string>>, 3: array{variant: LayoutSectionVariant, columns: int, description: string}}>
     */
    public const array SECTIONS = [
        ['apprenticeship-documents', 'Prima della lavorazione', [
            ['apprenticeship_company_documents'],
            ['apprenticeship_apprentice_documents'],
        ], ['variant' => LayoutSectionVariant::Default, 'columns' => 1, 'description' => 'Documenti da raccogliere prima di avviare la lavorazione. REGOLA CHIAVE: prima il CPI, poi l\'UNILAV. Informare subito l\'azienda che il candidato deve essere inviato al CPI.']],
        ['apprenticeship-checklist-data', 'Dati da inserire sulla checklist', [
            ['apprenticeship_training_mode'],
        ], ['variant' => LayoutSectionVariant::Default, 'columns' => 1, 'description' => 'Bisogna flaggarne solo uno.']],
    ];
}
