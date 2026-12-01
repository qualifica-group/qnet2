<?php

namespace Database\Seeders\QualificaCatalog;

use App\Enums\LayoutSectionVariant;

/**
 * The OFFERTA-context fields of the APL extracurricular internships: the
 * documents to collect BEFORE the practice is worked, from the "Prima della
 * lavorazione" column of the APL sheet (user directive 2026-11-30), which
 * REPLACES the "Campi Misure APL" fields of 2026-10-02/2026-10-07. Two
 * checkbox lists, one per party: the host company and the trainee. Pure data,
 * like ECampusAttributeCatalogue — QualificaCatalogSeeder creates and assigns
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
final class AplInternshipAttributeCatalogue
{
    /**
     * Seeded under "APL"; it replaces the legacy "Tirocini extracurriculari
     * privati", which the import files, with its products, under "[OLD] APL"
     * as history only (LegacyAplBranch, user directives 2026-10-05/2026-10-13).
     */
    public const string CATEGORY = 'Tirocinio';

    /**
     * The decree and reporting references of the APL practices, kept here
     * since the internship first carried them: today only the orientation
     * work order does (AplOrientationAttributeCatalogue), the internship and
     * the apprenticeship dropped them (see RETIRED_ATTRIBUTES).
     *
     * @var array{code: string, name: string, type: string, options: list<array{value: string, label: string}>}
     */
    public const array DECREE_STATUS = ['code' => 'decree_status', 'name' => 'Decreto', 'type' => 'enum', 'options' => [
        ['value' => 'lost', 'label' => 'Persa'],
        ['value' => 'sent', 'label' => 'Inviata'],
        ['value' => 'accepted', 'label' => 'Accolta'],
        ['value' => 'paid', 'label' => 'Pagata'],
    ]];

    /** @var array{code: string, name: string, type: string} */
    public const array DECREE_ID = ['code' => 'decree_id', 'name' => 'ID decreto', 'type' => 'text'];

    /** @var array{code: string, name: string, type: string} */
    public const array REPORTING_ID = ['code' => 'reporting_id', 'name' => 'ID rendicontazione', 'type' => 'text'];

    /** @var array{code: string, name: string, type: string} */
    public const array PRACTICE_END_DATE = ['code' => 'practice_end_date', 'name' => 'Data fine', 'type' => 'date'];

    /** A list of checkboxes, several ticked together (spec 0424 D-1). */
    private const array CHECKLIST = ['display' => 'checklist'];

    /**
     * @var list<array{code: string, name: string, type: string, config: array<string, string>, options: list<array{value: string, label: string}>}>
     */
    public const array ATTRIBUTES = [
        ['code' => 'internship_host_documents', 'name' => 'Azienda / Soggetto ospitante', 'type' => 'enum', 'config' => self::CHECKLIST, 'options' => [
            ['value' => 'completed_checklist', 'label' => 'Checklist compilata in ogni sua parte'],
            ['value' => 'signed_agreement', 'label' => 'Convenzione firmata'],
            ['value' => 'company_registry_extract', 'label' => 'Visura camerale'],
            ['value' => 'legal_representative_id', 'label' => 'C.I. del legale rappresentante'],
            ['value' => 'company_tutor_id', 'label' => 'C.I. del tutor aziendale, se diverso dal datore di lavoro, con cellulare ed email'],
            ['value' => 'inail', 'label' => 'Inail'],
        ]],
        ['code' => 'internship_trainee_documents', 'name' => 'Tirocinante', 'type' => 'enum', 'config' => self::CHECKLIST, 'options' => [
            ['value' => 'c2', 'label' => 'C2'],
            ['value' => 'identity_document', 'label' => 'C.I.'],
            ['value' => 'curriculum_vitae', 'label' => 'C.V.'],
            ['value' => 'contact_details', 'label' => 'Cellulare ed email, qualora non fossero indicati nel CV.'],
        ]],
    ];

    /**
     * The codes earlier revisions assigned and the 2026-11-30 directive took
     * off the internship: withdrawn from THIS category only, because the
     * decree and reporting fields stay on the orientation work order.
     *
     * @var list<string>
     */
    public const array RETIRED_ATTRIBUTES = [
        'registers_status', 'decree_status', 'practice_number',
        'reporting_id', 'decree_id', 'internship_type', 'vacancy_code', 'inail_position_number',
        'liability_policy_number', 'insurance_company', 'practice_start_date', 'practice_end_date', 'host_registry',
    ];

    /**
     * The offer form: the sheet's column, one list per party, each on its own
     * row so the long labels have room.
     *
     * @var list<array{0: string, 1: string, 2: list<list<string>>, 3: array{variant: LayoutSectionVariant, columns: int, description: string}}>
     */
    public const array SECTIONS = [
        ['apl-internship-documents', 'Prima della lavorazione', [
            ['internship_host_documents'],
            ['internship_trainee_documents'],
        ], ['variant' => LayoutSectionVariant::Default, 'columns' => 1, 'description' => 'Documenti da raccogliere prima di avviare la lavorazione del tirocinio.']],
    ];
}
