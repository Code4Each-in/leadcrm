<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class LeadActivity extends Model
{
    protected $fillable = [
        'lead_id', 'created_by', 'content', 'workflow_action', 'document_type',
        'original_name', 'file_path', 'file_type', 'file_size',
    ];

    /**
     * Document Type picked in the Notes & Documents composer. "Other"
     * is a typed note (optionally with a document); every other type
     * is an uploaded document.
     */
    public const DOCUMENT_TYPE_OTHER = 'other';

    public const DOCUMENT_TYPES = [
        'loa' => 'Letter of Authority (LOA)',
        'energy_bill' => 'Energy Bill',
        'supplier_quote' => 'Supplier Quote',
        'signed_contract' => 'Signed Contract',
        'meter_reading' => 'Meter Reading / Photo',
        'company_documents' => 'Company Documents',
        'id_proof' => 'Proof of ID',
        'bank_details' => 'Bank Details / Direct Debit',
        'termination_letter' => 'Termination Letter',
        self::DOCUMENT_TYPE_OTHER => 'Other',
    ];

    /**
     * NFS replaces the list above with its funding documents. "Other
     * Documents" keeps the shared "other" key, and on NFS it needs a
     * description as well as the document.
     */
    public const NFS_DOCUMENT_TYPES = [
        'bank_statement' => 'Bank Statement',
        'merchant_card_statement' => 'Merchant Card Statement',
        'filed_accounts' => 'Filed Accounts',
        'management_accounts' => 'Management Accounts',
        'driving_license' => 'Driving License',
        'passport' => 'Passport',
        'utility_bill' => 'Utility Bill',
        'personal_bank_statement' => 'Personal Bank Statement',
        'personal_credit_card_statement' => 'Personal Credit Card Statement',
        'vat_statement' => 'VAT Statement',
        'ccj_clearance_letter' => 'CCJ Clearance Letter',
        self::DOCUMENT_TYPE_OTHER => 'Other Documents',
    ];

    protected $appends = ['document_type_label'];

    /** The Document Type list offered on this lead's Notes & Documents. */
    public static function documentTypesFor(Lead $lead): array
    {
        return $lead->isNfs() ? self::NFS_DOCUMENT_TYPES : self::DOCUMENT_TYPES;
    }

    /** NFS "Other Documents" needs a description with the document. */
    public static function requiresDescription(Lead $lead, ?string $type): bool
    {
        return $lead->isNfs() && $type === self::DOCUMENT_TYPE_OTHER;
    }

    /**
     * Only a text note - one typed under "Other" (or an older note with
     * no type) - can be edited. An uploaded document has no text to
     * edit; it can only be deleted.
     */
    public function isEditableNote(): bool
    {
        return trim(strip_tags((string) $this->content)) !== ''
            && in_array($this->document_type, [null, '', self::DOCUMENT_TYPE_OTHER], true);
    }

    public function getDocumentTypeLabelAttribute(): ?string
    {
        if (!$this->document_type) {
            return null;
        }

        // "Other" reads "Other Documents" on NFS - only when the lead is
        // already loaded, so a feed never queries it per row.
        if ($this->document_type === self::DOCUMENT_TYPE_OTHER
            && $this->relationLoaded('lead') && $this->lead?->isNfs()) {
            return self::NFS_DOCUMENT_TYPES[self::DOCUMENT_TYPE_OTHER];
        }

        // Older documents keep their label if the lead's list changed.
        return self::DOCUMENT_TYPES[$this->document_type]
            ?? self::NFS_DOCUMENT_TYPES[$this->document_type]
            ?? null;
    }

    /**
     * Written by the lead workflow (pricing approve / decline, hold /
     * lost / close) rather than
     * typed in by a user - permanent, never editable or deletable.
     */
    public function isWorkflowNote(): bool
    {
        return $this->workflow_action !== null;
    }

    public function lead()
    {
        return $this->belongsTo(Lead::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getFileUrlAttribute()
    {
        return $this->file_path ? Storage::disk('public')->url($this->file_path) : null;
    }
}
