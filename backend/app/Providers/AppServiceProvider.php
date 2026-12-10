<?php

namespace App\Providers;

use App\Authorization\Denials\AuthorizationDenialLog;
use App\Authorization\FieldPermissionRepository;
use App\CustomFields\CustomFieldEntityRegistry;
use App\CustomFields\CustomFieldProvider;
use App\CustomFields\CustomFieldRequestBag;
use App\FieldChangeRequests\ProtectedFieldRegistry;
use App\Imports\Recognition\CampaignRecognizer;
use App\Mail\StagingMailRedirector;
use App\Mail\Transport\MicrosoftGraphTransport;
use App\Models\AbsenceAllowance;
use App\Models\AbsenceRequest;
use App\Models\AbsenceType;
use App\Models\Address;
use App\Models\AgentFiscalProfile;
use App\Models\AiAssistantSetting;
use App\Models\AiConversation;
use App\Models\AiDirectModelPrice;
use App\Models\AiEmptyScreenSetting;
use App\Models\AiFallbackModel;
use App\Models\AiInstructionSection;
use App\Models\AiMessage;
use App\Models\AiOperatingParameterSetting;
use App\Models\AiServiceCredential;
use App\Models\AiWritePolicySetting;
use App\Models\Attachment;
use App\Models\Attribute;
use App\Models\AttributeLayout;
use App\Models\BankReconciliation;
use App\Models\BusinessFunction;
use App\Models\Campaign;
use App\Models\ChartAccount;
use App\Models\CommissionAccrual;
use App\Models\CommissionConfiguration;
use App\Models\CommissionSettlement;
use App\Models\CommissionSettlementRun;
use App\Models\Company;
use App\Models\CompanyClosure;
use App\Models\CompanySite;
use App\Models\Contact;
use App\Models\Contract;
use App\Models\ContractRenewal;
use App\Models\ContractStatus;
use App\Models\ContractType;
use App\Models\CostType;
use App\Models\CustomFieldDefinition;
use App\Models\CustomFieldOption;
use App\Models\DocumentBundle;
use App\Models\DocumentChecklist;
use App\Models\DocumentChecklistCategory;
use App\Models\DocumentiOkSetting;
use App\Models\DocumentLayout;
use App\Models\DocumentRequest;
use App\Models\EmailTemplate;
use App\Models\EmploymentContract;
use App\Models\EmploymentProfile;
use App\Models\EnasarcoParameter;
use App\Models\FieldChangeRequest;
use App\Models\FinancialAccount;
use App\Models\InstallmentCompensation;
use App\Models\Invoice;
use App\Models\InvoiceInstallment;
use App\Models\InvoiceTag;
use App\Models\JobActivity;
use App\Models\JobRole;
use App\Models\Lead;
use App\Models\Note;
use App\Models\OperationalSite;
use App\Models\Opportunity;
use App\Models\OutboundEmail;
use App\Models\PaymentMethod;
use App\Models\PayrollCost;
use App\Models\Payslip;
use App\Models\PersonalData;
use App\Models\PipelineStatus;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductTypology;
use App\Models\ProformaRequest;
use App\Models\Project;
use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceInstallment;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\PurchaseOrderReceipt;
use App\Models\PurchaseOrderReceiptLine;
use App\Models\PurchaseOrderStatusLabel;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestLine;
use App\Models\PurchaseRequestLineStatusLabel;
use App\Models\PurchaseRequestPriority;
use App\Models\Quote;
use App\Models\QuoteLineCommission;
use App\Models\QuoteSystemStatus;
use App\Models\QuoteWorkflow;
use App\Models\QuoteWorkflowStatus;
use App\Models\Referent;
use App\Models\ReferentType;
use App\Models\Registry;
use App\Models\RevenueType;
use App\Models\Reward;
use App\Models\RewardStatus;
use App\Models\RewardType;
use App\Models\Role;
use App\Models\Sector;
use App\Models\Skill;
use App\Models\Source;
use App\Models\StaffCourse;
use App\Models\StaffTraining;
use App\Models\SupportTopic;
use App\Models\Tag;
use App\Models\Task;
use App\Models\TaskCategory;
use App\Models\TaskImportance;
use App\Models\TaskPriority;
use App\Models\TaskStatus;
use App\Models\TaskTemplate;
use App\Models\TaskTemplateItem;
use App\Models\TaskTemplateStage;
use App\Models\TaskType;
use App\Models\TimeEntry;
use App\Models\TimeEntryDayNote;
use App\Models\TreasuryMovement;
use App\Models\TreasuryType;
use App\Models\UnitOfMeasure;
use App\Models\User;
use App\Models\UserSkill;
use App\Models\UserTablePreference;
use App\Models\VatRate;
use App\Models\WorkOrder;
use App\Models\WorkOrderChatMessage;
use App\Models\WorkOrderCost;
use App\Models\WorkOrderLinePayment;
use App\Models\WorkOrderPage;
use App\Models\WorkOrderPaymentStatus;
use App\Models\WorkOrderProgressEntry;
use App\Models\WorkOrderStage;
use App\Models\WorkOrderWorkflow;
use App\Models\WorkOrderWorkflowStatus;
use App\Models\Workspace;
use App\Services\Assignment\ActorCompetenceReach;
use App\Services\Graph\GraphMailClient;
use App\Services\Notifications\TaskNotifier;
use App\Services\Opportunities\OpportunityDefaultStatusResolver;
use App\Services\Opportunities\OpportunityStatusResolver;
use App\Services\ProductLines\EffectiveBusinessFunctions;
use App\Support\QuoteWorkflows\CategoryBranchResolver;
use App\Tables\Opportunities\OpportunitySystemStatusColumn;
use Illuminate\Auth\Access\Events\GateEvaluated;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Singleton so FieldPermissionRepository::forRoleIds() memoizes its
        // one query across the WHOLE request (spec 0006), even though
        // AuthorizationRegistry::resolve() may build several
        // ResourceAuthorization instances per request (e.g. the FormRequest's
        // EnforcesFieldPermissions AND the controller's permissions block).
        $this->app->singleton(FieldPermissionRepository::class);

        // Scoped so the quote-less fallback of the computed Opportunity
        // status (D-8) costs its queries once per request. Four resources
        // build that status with a fresh `app()` call PER ROW (RewardResource,
        // RequestManagementResource, OpportunityResource, RecordDetails): a
        // new instance per row would mean re-reading the workflow set per row,
        // so a page of N quote-less rows cost N times what one costs.
        // OpportunityDefaultStatusResolver is scoped for the same reason and
        // additionally because the two SIDES of the status (this badge and
        // the `status` set filter, OpportunityStatusScope/
        // OpportunityStatusColumn, which reach it through the container) must
        // share the one memoized workflow set. Scoped, not singleton: the
        // memo must not outlive the request (a queue worker would otherwise
        // serve a stale name/color, or a stale workflow, forever).
        $this->app->scoped(OpportunityStatusResolver::class);
        $this->app->scoped(OpportunityDefaultStatusResolver::class);
        // Spec 0446: the effective business function of every category, read once per request.
        $this->app->scoped(EffectiveBusinessFunctions::class);
        // Spec 0409: the grid definition and its relation columns share one memo of the `open` system status.
        $this->app->scoped(OpportunitySystemStatusColumn::class);

        // Singleton so the custom-fieldable entity map (spec 0021) — built by
        // intersecting config/tables.php with config/authorization.php and
        // resolving a TableDefinition per match — is computed at most once
        // per request instead of once per call site (meta, table decorator,
        // write pipeline all consult it).
        $this->app->singleton(CustomFieldEntityRegistry::class);

        // Scoped so the per-request memo of active custom field definitions
        // (spec 0021) is shared by every decorator in ONE request (table, meta,
        // write all resolve it) yet reset between requests.
        $this->app->scoped(CustomFieldProvider::class);

        // Scoped so the write pipeline's CustomFieldRequestBag (spec 0021 —
        // INNESTO WRITE) is shared by every consumer within ONE request
        // (CaptureCustomFields middleware writes it, HasCustomFields'
        // saving/saved observers read it) but reset between requests under
        // Octane/long-running workers.
        $this->app->scoped(CustomFieldRequestBag::class);

        // Scoped so the product-category tree projection behind the
        // quote-workflow branch criterion (spec 0092) is read ONCE per
        // request: QuoteCriterionFieldRegistry (which values a quote matches)
        // and QuoteWorkflowResolver (how far up it matched) both depend on it,
        // and a fresh instance per injection would mean a second query plus a
        // second per-quote memo. Scoped, not singleton: a reparented category
        // must not be resolved against a stale tree forever on a worker.
        $this->app->scoped(CategoryBranchResolver::class);

        // Scoped so the `viewCompetence` visibility tier (spec 0340) resolves
        // an actor's competence reach once per request, not once per table
        // row; scoped, not singleton, so a changed competence is never
        // shadowed on a long-running worker.
        $this->app->scoped(ActorCompetenceReach::class);

        // Scoped so a bulk Task operation and the TaskCompletionService it
        // drives share ONE TaskNotifier (spec 0428): the closures the
        // operation causes are collected on it and sent as one summary per
        // recipient. Scoped, not singleton: the buffer must not outlive the
        // request or the queued job.
        $this->app->scoped(TaskNotifier::class);

        // Scoped so an import run resolves each DISTINCT campaign code once
        // (spec 0108): StagedRowBuilder resolves every recognizer through the
        // container once per staged row, so a fresh instance would turn one
        // lookup per code into one query per row. Scoped, not singleton: a
        // campaign created while a worker is up must be resolvable by the
        // next job, not shadowed by a memo that never expires.
        $this->app->scoped(CampaignRecognizer::class);

        // Singleton, same reasoning as FieldPermissionRepository above: the
        // protected-fields config (spec 0078) is parsed once per request even
        // though it is consulted on every field-permission resolution
        // (ProtectedFieldAwareAuthorization) AND by permissions:sync.
        $this->app->singleton(ProtectedFieldRegistry::class);

        // Scoped (spec 0327): the denied Gate evaluations of ONE request, read
        // when that request ends in a 403 to say which permission was missing.
        $this->app->scoped(AuthorizationDenialLog::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Stable morph aliases: the *_type columns (polymorphic relations plus
        // activity-log subject/causer) store these short strings instead of
        // fully-qualified class names. Defence in depth against morph-type
        // injection — enforceMorphMap makes any unmapped model throw rather than
        // silently persisting an arbitrary FQCN — and immunity to class
        // renames/moves. The 'user' alias matches the public attachable alias
        // already used by config/attachments.php.
        //
        // Because enforcement is strict, EVERY model that can appear in a morph
        // column (here: any audited subject/causer and every polymorphic owner)
        // must be listed.
        Relation::enforceMorphMap([
            'user' => User::class,
            'role' => Role::class,
            'personal_data' => PersonalData::class,
            'contact' => Contact::class,
            'address' => Address::class,
            'attachment' => Attachment::class,
            // Spec 0347: HasAttachments owner of the assistant's uploaded files.
            'ai_message' => AiMessage::class,
            'user_table_preference' => UserTablePreference::class,
            'business_function' => BusinessFunction::class,
            'company' => Company::class,
            'company_site' => CompanySite::class,
            'operational_site' => OperationalSite::class,
            'employment_profile' => EmploymentProfile::class,
            'referent' => Referent::class,
            'referent_type' => ReferentType::class,
            'attribute' => Attribute::class,
            'attribute_layout' => AttributeLayout::class,
            'product_category' => ProductCategory::class,
            'product' => Product::class,
            'unit_of_measure' => UnitOfMeasure::class,
            'financial_account' => FinancialAccount::class,
            'agent_fiscal_profile' => AgentFiscalProfile::class,
            'commission_accrual' => CommissionAccrual::class,
            'commission_settlement' => CommissionSettlement::class,
            'commission_settlement_run' => CommissionSettlementRun::class,
            'enasarco_parameter' => EnasarcoParameter::class,
            'payroll_cost' => PayrollCost::class,
            'payslip' => Payslip::class,
            'proforma_request' => ProformaRequest::class,
            'purchase_request' => PurchaseRequest::class,
            'purchase_request_line' => PurchaseRequestLine::class,
            'purchase_invoice' => PurchaseInvoice::class,
            'purchase_invoice_installment' => PurchaseInvoiceInstallment::class,
            'purchase_order' => PurchaseOrder::class,
            'purchase_order_line' => PurchaseOrderLine::class,
            'purchase_order_receipt' => PurchaseOrderReceipt::class,
            'purchase_order_receipt_line' => PurchaseOrderReceiptLine::class,
            'cost_type' => CostType::class,
            'chart_account' => ChartAccount::class,
            'revenue_type' => RevenueType::class,
            // spec 0360: treasury movements and financial sub-accounts.
            'treasury_movement' => TreasuryMovement::class,
            'treasury_type' => TreasuryType::class,
            // spec 0363: audited subject (LogsModelActivity).
            'bank_reconciliation' => BankReconciliation::class,
            // spec 0364: audited subject (LogsModelActivity).
            'installment_compensation' => InstallmentCompensation::class,
            'job_role' => JobRole::class,
            'job_activity' => JobActivity::class,
            'employment_contract' => EmploymentContract::class,
            // spec 0290: contract types catalogue.
            'contract_type' => ContractType::class,
            // spec 0278: HR absences.
            'absence_type' => AbsenceType::class,
            'absence_request' => AbsenceRequest::class,
            'absence_allowance' => AbsenceAllowance::class,
            // spec 0304: company closures.
            'company_closure' => CompanyClosure::class,
            // spec 0284: HR staff training.
            'staff_course' => StaffCourse::class,
            'staff_training' => StaffTraining::class,
            // spec 0286: HR skills.
            'skill' => Skill::class,
            'user_skill' => UserSkill::class,
            'purchase_request_priority' => PurchaseRequestPriority::class,
            'purchase_order_status_label' => PurchaseOrderStatusLabel::class,
            'purchase_request_line_status_label' => PurchaseRequestLineStatusLabel::class,
            'invoice_tag' => InvoiceTag::class,
            'invoice' => Invoice::class,
            'invoice_installment' => InvoiceInstallment::class,
            'product_typology' => ProductTypology::class,
            'source' => Source::class,
            'sector' => Sector::class,
            'tag' => Tag::class,
            'registry' => Registry::class,
            'custom_field' => CustomFieldDefinition::class,
            'custom_field_option' => CustomFieldOption::class,
            'pipeline_status' => PipelineStatus::class,
            'project' => Project::class,
            'campaign' => Campaign::class,
            'lead' => Lead::class,
            'note' => Note::class,
            'opportunity' => Opportunity::class,
            'reward' => Reward::class,
            'reward_type' => RewardType::class,
            'reward_status' => RewardStatus::class,
            'vat_rate' => VatRate::class,
            'quote' => Quote::class,
            'quote_workflow' => QuoteWorkflow::class,
            'quote_workflow_status' => QuoteWorkflowStatus::class,
            // Spec 0404 part A: LogsModelActivity.
            'quote_system_status' => QuoteSystemStatus::class,
            'commission_configuration' => CommissionConfiguration::class,
            'quote_line_commission' => QuoteLineCommission::class,
            'payment_method' => PaymentMethod::class,
            // Spec 0069 (document-layouts module, wave 1 backend): DocumentLayout
            // uses LogsModelActivity, whose bootLogsActivity() unconditionally
            // calls Activity::subject()->associate($model) on every create/update
            // — i.e. $model->getMorphClass() — BEFORE checking whether logging is
            // even enabled. With Relation::enforceMorphMap() active (strict mode,
            // see the comment above), an unregistered model throws
            // ClassMorphViolationException on its very first save, not just when
            // its images() morphMany (also declared on the model) is used. This
            // one-line registration was verified against
            // vendor/spatie/laravel-activitylog and vendor/laravel/framework
            // (Model::getMorphClass()/MorphOneOrMany::__construct) before adding
            // it — it is not a guess. No other file in this list was touched.
            'document_layout' => DocumentLayout::class,
            // Spec 0072 (contracts module): Contract/ContractStatus both use
            // LogsModelActivity — same reasoning as document_layout above.
            // Contract is also a HasAttachments owner, so this 'contract'
            // alias must match config('attachments.attachable_types').
            'contract' => Contract::class,
            'contract_renewal' => ContractRenewal::class,
            'contract_status' => ContractStatus::class,
            // Spec 0078 (field-change-requests module): FieldChangeRequest
            // uses LogsModelActivity, same reasoning as document_layout above.
            'field_change_request' => FieldChangeRequest::class,
            // Spec 0093 (work-orders module): WorkOrder uses LogsModelActivity,
            // same reasoning as document_layout above.
            'work_order' => WorkOrder::class,
            'work_order_chat_message' => WorkOrderChatMessage::class,
            'work_order_page' => WorkOrderPage::class,
            // Spec 0322: both audited (LogsModelActivity), so strict morph map needs them.
            'work_order_workflow' => WorkOrderWorkflow::class,
            'work_order_workflow_status' => WorkOrderWorkflowStatus::class,
            // Spec 0101 (tasks module): Task and its five configurators all use
            // LogsModelActivity, same reasoning as document_layout above — without
            // these aliases the very first save() of any of them throws
            // ClassMorphViolationException under the strict map.
            'task' => Task::class,
            'task_status' => TaskStatus::class,
            'task_type' => TaskType::class,
            'task_category' => TaskCategory::class,
            'support_topic' => SupportTopic::class,
            'task_priority' => TaskPriority::class,
            'task_importance' => TaskImportance::class,
            // Spec 0122 (time-entries module): TimeEntry/TimeEntryDayNote both
            // use LogsModelActivity, same reasoning as document_layout above.
            'time_entry' => TimeEntry::class,
            'time_entry_day_note' => TimeEntryDayNote::class,
            // Spec 0124 (task-templates module): TaskTemplate/TaskTemplateItem
            // both use LogsModelActivity, same reasoning as document_layout
            // above. TaskTemplateItem is also a HasAttachments owner, so this
            // 'task_template_item' alias must match
            // config('attachments.attachable_types').
            'task_template' => TaskTemplate::class,
            'task_template_item' => TaskTemplateItem::class,
            // Spec 0146 (task board module): TaskTemplateStage/WorkOrderStage
            // both use LogsModelActivity, same reasoning as document_layout
            // above.
            'task_template_stage' => TaskTemplateStage::class,
            'work_order_stage' => WorkOrderStage::class,
            // Spec 0190: WorkOrderCost uses LogsModelActivity, same reasoning.
            'work_order_cost' => WorkOrderCost::class,
            // Spec 0201: both use LogsModelActivity, same reasoning.
            'work_order_payment_status' => WorkOrderPaymentStatus::class,
            'work_order_line_payment' => WorkOrderLinePayment::class,
            // Spec 0321: LogsModelActivity, same reasoning.
            'work_order_progress_entry' => WorkOrderProgressEntry::class,
            // Spec 0175 (work-order emails module): EmailTemplate/DocumentBundle
            // both use LogsModelActivity, same reasoning as document_layout
            // above. DocumentBundle and OutboundEmail are also HasAttachments
            // owners, so their aliases must match
            // config('attachments.attachable_types'). OutboundEmail carries no
            // activity log (D-15) but still needs its alias: it is itself an
            // `attachable` owner (its own `email_attachments` collection).
            'email_template' => EmailTemplate::class,
            'document_bundle' => DocumentBundle::class,
            // Spec 0403: activity-log subject of the document checklists.
            'document_checklist' => DocumentChecklist::class,
            'document_checklist_category' => DocumentChecklistCategory::class,
            'archivio_smart_setting' => ArchivioSmartSetting::class,
            // Spec 0433: activity-log subject of the assistant settings.
            'ai_assistant_setting' => AiAssistantSetting::class,
            // Spec 0456: activity-log subjects of the assistant improvements.
            'ai_service_credential' => AiServiceCredential::class,
            'ai_fallback_model' => AiFallbackModel::class,
            'ai_direct_model_price' => AiDirectModelPrice::class,
            'ai_operating_parameter_setting' => AiOperatingParameterSetting::class,
            'ai_instruction_section' => AiInstructionSection::class,
            'ai_empty_screen_setting' => AiEmptyScreenSetting::class,
            'ai_write_policy_setting' => AiWritePolicySetting::class,
            'documenti_ok_setting' => DocumentiOkSetting::class,
            // Spec 0428: activity-log subject of the document requests.
            'document_request' => DocumentRequest::class,
            'outbound_email' => OutboundEmail::class,
            // Spec 0317: menu apps configured by the super-admin (audited).
            'workspace' => Workspace::class,
        ]);

        Gate::before(function (User $user, string $ability, array $arguments = []): ?bool {
            // AI conversations are private to their owner (interview Q5): not even the super-admin passes.
            if (($arguments[0] ?? null) instanceof AiConversation) {
                return null;
            }

            if ($user->hasRole('super-admin')) {
                return true;
            }

            return null;
        });

        Event::listen(GateEvaluated::class, fn (GateEvaluated $event) => app(AuthorizationDenialLog::class)->record($event));

        // Registers the "microsoft-graph" Symfony transport (spec 0175, D-1):
        // config('mail.mailers.microsoft-graph') resolves through this
        // factory instead of one of Laravel's built-in transports, so
        // SendOutboundEmailJob's `Mail::mailer('microsoft-graph')->send()`
        // stays a plain Mailable send -- Mail::fake() and
        // StagingMailRedirector's alwaysTo() apply exactly as they do to
        // every other mailer.
        Mail::extend('microsoft-graph', fn (array $config): MicrosoftGraphTransport => new MicrosoftGraphTransport(
            new GraphMailClient(
                tenant: (string) ($config['tenant'] ?? ''),
                clientId: (string) ($config['client'] ?? ''),
                clientSecret: (string) ($config['secret'] ?? ''),
                baseUrl: (string) ($config['base_url'] ?? 'https://graph.microsoft.com/v1.0'),
                authUrl: (string) ($config['auth_url'] ?? 'https://login.microsoftonline.com'),
                timeout: (int) ($config['timeout'] ?? 30),
            ),
        ));

        // Staging safety net: with MAIL_ALWAYS_TO set, every email is funnelled
        // to that one mailbox instead of the real contacts. No-op when unset.
        $this->app->make(StagingMailRedirector::class)->handle();
    }
}
