@extends('layout')
@section('title', 'Lender Management')
@section('subtitle', 'Lender Management')
@section('content')
<style>
    /* ==========================================================
       Header - same look as Stage Management
       ========================================================== */
    #lendersCard .lm-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        padding-bottom: 20px;
        border-bottom: 1px solid #eef0f3;
        margin-bottom: 22px;
        gap: 14px;
        flex-wrap: wrap;
    }

    #lendersCard .lm-eyebrow {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.6px;
        text-transform: uppercase;
        color: #6c63ff;
        margin-bottom: 10px;
    }

    #lendersCard .lm-eyebrow::before {
        content: '';
        width: 16px;
        height: 2px;
        background: #6c63ff;
        display: inline-block;
    }

    #lendersCard .lm-header h4 {
        font-weight: 700;
        font-size: 27px;
        color: #1a1f2b;
        letter-spacing: -0.3px;
        margin-bottom: 4px;
    }

    #lendersCard .lm-header p {
        color: #8a92a3;
        font-size: 13.5px;
        margin: 0;
    }

    #lendersCard .btn-add-lender {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 10px 20px;
        font-weight: 500;
        font-size: 14px;
        border-radius: 9px;
        white-space: nowrap;
        background: #6c63ff;
        border: none;
        color: #fff;
        box-shadow: 0 2px 6px rgba(108, 99, 255, 0.28);
        transition: transform 0.12s ease, box-shadow 0.12s ease, background 0.12s ease;
    }

    #lendersCard .btn-add-lender:hover {
        background: #5b52e8;
        transform: translateY(-1px);
        box-shadow: 0 6px 14px rgba(108, 99, 255, 0.34);
        color: #fff;
    }

    #lendersCard .lm-note {
        display: flex;
        gap: 8px;
        align-items: flex-start;
        margin: 0 0 18px;
        padding: 10px 12px;
        border: 1px solid #e4e3fb;
        border-radius: 10px;
        background: #f8f8ff;
        font-size: 12.5px;
        color: #4b5163;
    }

    #lendersCard .lm-note i {
        color: #6c63ff;
        font-size: 16px;
        line-height: 1.2;
    }

    /* ==========================================================
       Toolbar (search + status)
       ========================================================== */
    #lendersCard .lm-toolbar {
        display: flex;
        align-items: center;
        gap: 16px;
        background: #fff;
        border: 1px solid #eef0f3;
        border-radius: 12px;
        padding: 10px 16px;
        margin-bottom: 18px;
        flex-wrap: wrap;
    }

    #lendersCard .lm-search {
        display: flex;
        align-items: center;
        gap: 8px;
        flex: 1 1 220px;
        min-width: 160px;
    }

    #lendersCard .lm-search i {
        color: #a4aab5;
        font-size: 18px;
    }

    #lendersCard .lm-search input {
        border: none;
        outline: none;
        font-size: 13.5px;
        width: 100%;
        color: #384153;
        background: transparent;
    }

    #lendersCard .lm-filter {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-left: auto;
        font-size: 12.5px;
        color: #8a92a3;
        flex-shrink: 0;
    }

    #lendersCard .lm-filter select {
        border: 1px solid #e6e8ec;
        border-radius: 8px;
        background: #f8f9fb;
        font-size: 13px;
        color: #384153;
        padding: 6px 10px;
        min-width: 140px;
    }

    #lendersCard .lm-count {
        font-size: 12.5px;
        color: #8a92a3;
    }

    /* ==========================================================
       Table
       ========================================================== */
    .lm-table-wrap {
        border: 1px solid #eef0f3;
        border-radius: 12px;
        overflow-x: auto;
        background: #fff;
    }

    .lm-table {
        width: 100%;
        margin: 0;
    }

    .lm-table thead th {
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        color: #8a92a3;
        background: #fafbfc;
        border-top: none;
        border-bottom: 1px solid #eef0f3;
        padding: 12px 16px;
        white-space: nowrap;
    }

    .lm-table tbody td {
        padding: 11px 16px;
        font-size: 14px;
        color: #384153;
        vertical-align: middle;
        border-top: 1px solid #f3f4f7;
        white-space: nowrap;
    }

    .lm-table tbody tr:first-child td {
        border-top: none;
    }

    .lm-table tbody tr:hover {
        background-color: #f8f9fc;
    }

    .lm-table tbody tr.is-inactive td {
        color: #9aa1ae;
    }

    .lm-table .col-order { width: 80px; }
    .lm-table .col-action { width: 100px; }

    .lm-name {
        font-weight: 600;
        color: #1a1f2b;
    }

    .is-inactive .lm-name {
        color: #8a92a3;
    }

    .lm-used {
        display: block;
        font-size: 11.5px;
        font-weight: 400;
        color: #8a92a3;
    }

    .lm-order {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 28px;
        height: 24px;
        padding: 0 6px;
        border-radius: 6px;
        background: #f2f3f7;
        color: #384153;
        font-size: 12.5px;
        font-weight: 600;
    }

    .lm-yn {
        display: inline-flex;
        align-items: center;
        padding: 2px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .lm-yn.is-yes { background: #e7f1ff; color: #2264d1; }
    .lm-yn.is-no { background: #f2f3f7; color: #6c7280; }

    .lm-status {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .lm-status::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .lm-status.is-active { background: #e3f5eb; color: #1b7f4b; }
    .lm-status.is-inactive { background: #fdecea; color: #c62828; }

    .lm-empty {
        padding: 40px 16px;
        text-align: center;
        color: #8a92a3;
        font-size: 13.5px;
    }

    .lm-empty i {
        display: block;
        font-size: 32px;
        color: #c7cbd4;
        margin-bottom: 6px;
    }

    /* ==========================================================
       Action buttons
       ========================================================== */
    .action-btns {
        display: flex;
        gap: 6px;
        flex-wrap: nowrap;
    }

    .action-btns .btn-icon {
        width: 32px;
        height: 32px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        line-height: 1;
        border: none;
        transition: transform 0.12s ease, box-shadow 0.12s ease, background 0.12s ease;
    }

    .action-btns .btn-icon i {
        font-size: 15px;
        margin: 0;
    }

    .action-btns .btn-edit {
        background-color: #eef0ff;
        color: #5b52e0;
    }

    .action-btns .btn-remove {
        background-color: #fdeaea;
        color: #d33a3a;
    }

    .action-btns .btn-icon:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(26, 31, 43, 0.14);
    }

    .action-btns .btn-icon.is-loading {
        opacity: 0.6;
        pointer-events: none;
    }

    /* ==========================================================
       Modal - as Stage Management
       ========================================================== */
    .required-label::after {
        content: ' *';
        color: red;
    }

    .lm-modal {
        padding: 0 !important;
    }

    .lm-modal .modal-dialog {
        max-width: 560px !important;
        width: calc(100% - 32px);
        min-height: calc(100% - 48px);
        margin: 24px auto !important;
        display: flex;
        align-items: center;
    }

    .lm-modal .modal-dialog > form {
        width: 100%;
    }

    .lm-modal .modal-content {
        border-radius: 14px !important;
        border: none !important;
        box-shadow: 0 12px 40px rgba(0, 0, 0, 0.18);
        width: 100%;
        max-height: calc(100vh - 48px);
        display: flex;
        flex-direction: column;
    }

    .lm-modal .modal-header {
        background: #fff;
        padding: 20px 24px 16px !important;
        border-bottom: 1px solid #eef0f3 !important;
        align-items: flex-start;
    }

    .lm-modal .modal-heading {
        display: flex;
        gap: 12px;
        align-items: center;
    }

    .lm-modal .modal-heading-icon {
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        border-radius: 10px;
        background: #f0efff;
        color: #6c63ff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .lm-modal .modal-title {
        margin: 0;
        font-size: 17px;
        font-weight: 700;
        color: #1a1f2b;
    }

    .lm-modal .modal-subtitle {
        margin: 2px 0 0;
        font-size: 12.5px;
        color: #8a92a3;
    }

    .lm-modal .modal-header .close {
        background: none;
        border: none;
        font-size: 22px;
        line-height: 1;
        color: #a4aab5;
        cursor: pointer;
        opacity: 1;
        text-shadow: none;
        margin: 0 0 0 auto;
        padding: 4px;
    }

    .lm-modal .modal-header .close:hover {
        color: #384153;
    }

    .lm-modal .modal-body {
        padding: 20px 24px 4px !important;
        overflow-y: auto !important;
        min-height: 0;
    }

    .lm-modal .form-group {
        margin-bottom: 18px;
    }

    .lm-modal .form-group > label,
    .lm-modal .form-group > .lm-label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #384153;
        margin-bottom: 6px;
    }

    .lm-modal .form-control {
        border: 1px solid #e2e5eb;
        border-radius: 8px;
        padding: 10px 12px;
        font-size: 13.5px;
        height: auto;
    }

    .lm-modal .form-control:focus {
        border-color: #6c63ff;
        box-shadow: 0 0 0 3px rgba(108, 99, 255, 0.14);
    }

    .lm-modal .lm-split {
        display: grid;
        grid-template-columns: 1fr 130px;
        gap: 14px;
    }

    .lm-modal .lm-half {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 14px;
    }

    .lm-section-title {
        display: flex;
        align-items: center;
        gap: 6px;
        margin: 4px 0 12px;
        font-size: 11.5px;
        font-weight: 700;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        color: #6c63ff;
    }

    .lm-input {
        display: flex;
        align-items: stretch;
        border: 1px solid #e2e5eb;
        border-radius: 8px;
        overflow: hidden;
        background: #fff;
    }

    .lm-input:focus-within {
        border-color: #6c63ff;
        box-shadow: 0 0 0 3px rgba(108, 99, 255, 0.14);
    }

    .lm-input input {
        flex: 1 1 auto;
        min-width: 0;
        border: none;
        outline: none;
        padding: 10px 12px;
        font-size: 13.5px;
        color: #384153;
        background: transparent;
    }

    .lm-affix {
        display: flex;
        align-items: center;
        padding: 0 12px;
        background: #f6f7fa;
        color: #6c7280;
        font-size: 13px;
        font-weight: 500;
    }

    .lm-input.is-invalid {
        border-color: #d33a3a;
    }

    .lm-field-hint {
        display: block;
        margin-top: 6px;
        font-size: 12px;
        color: #7a8092;
    }

    /* Yes / No and Active / Inactive toggles. */
    .lm-toggle {
        display: inline-flex;
        padding: 3px;
        border: 1px solid #e2e5eb;
        border-radius: 9px;
        background: #f6f7fa;
        gap: 3px;
    }

    .lm-toggle label {
        margin: 0;
        cursor: pointer;
    }

    .lm-toggle input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .lm-toggle span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 64px;
        padding: 6px 14px;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 500;
        color: #6c7280;
        transition: background 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
    }

    .lm-toggle input:checked + span {
        background: #fff;
        color: #6c63ff;
        box-shadow: 0 1px 4px rgba(26, 31, 43, 0.12);
        font-weight: 600;
    }

    .lm-toggle input:focus-visible + span {
        outline: 2px solid rgba(108, 99, 255, 0.35);
        outline-offset: 1px;
    }

    .lm-toggle.is-invalid {
        border-color: #d33a3a;
    }

    .lm-modal .modal-footer {
        padding: 14px 24px 20px !important;
        border-top: 1px solid #f3f4f7 !important;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }

    .lm-modal .modal-footer .btn-primary {
        background: #6c63ff;
        border-color: #6c63ff;
        border-radius: 9px;
        padding: 9px 22px;
        font-size: 13.5px;
        font-weight: 500;
        margin: 0;
    }

    .lm-modal .modal-footer .btn-primary:hover {
        background: #5b52e8;
        border-color: #5b52e8;
    }

    .lm-modal .modal-footer .btn-secondary {
        border-radius: 9px;
        padding: 9px 20px;
        font-size: 13.5px;
        font-weight: 500;
        border: 1px solid #e2e5eb;
        background: #fff;
        color: #384153;
        margin: 0;
    }

    .lm-modal .modal-footer .btn-secondary:hover {
        background: #f4f5f7;
        color: #384153;
    }

    .lm-modal .modal-footer .btn-primary:disabled {
        opacity: 0.75;
        cursor: not-allowed;
    }

    /* ==========================================================
       SweetAlert2 - same soft dialogs as Stage Management
       ========================================================== */
    .swal-leads-popup {
        border-radius: 20px !important;
        padding: 32px 28px 28px !important;
    }

    .swal-delete-icon {
        width: 64px;
        height: 64px;
        margin: 0 auto 18px;
        border-radius: 50%;
        background: #fdeaea;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 30px;
        color: #d33a3a;
    }

    .swal-delete-icon.swal-icon-warning {
        background: #fff4e5;
        color: #d97706;
    }

    .swal-delete-title {
        font-size: 19px !important;
        color: #1a1f2b !important;
        font-weight: 700 !important;
        margin: 0 0 8px !important;
    }

    .swal-delete-text {
        font-size: 13.5px !important;
        color: #8a92a3 !important;
        line-height: 1.5;
        margin: 0 0 6px !important;
    }

    .swal-delete-text strong {
        color: #384153;
    }

    .swal-leads-popup .swal2-html-container {
        margin: 0 !important;
    }

    .swal-leads-popup .swal2-actions {
        margin-top: 22px !important;
        gap: 10px;
    }

    .swal-btn-danger,
    .swal-btn-primary,
    .swal-btn-cancel {
        font-size: 13.5px !important;
        font-weight: 500 !important;
        padding: 9px 20px !important;
        border-radius: 9px !important;
        box-shadow: none !important;
    }

    .swal-btn-danger { background: #d33a3a !important; color: #fff !important; }
    .swal-btn-danger:hover { background: #b92e2e !important; }
    .swal-btn-primary { background: #6c63ff !important; color: #fff !important; }
    .swal-btn-primary:hover { background: #5b52e8 !important; }

    .swal-btn-cancel {
        background: #fff !important;
        color: #6c7280 !important;
        border: 1px solid #e2e5eb !important;
    }

    .swal-btn-cancel:hover { background: #f4f5f7 !important; }

    /* ==========================================================
       Mobile
       ========================================================== */
    @media (max-width: 768px) {
        #lendersCard .lm-header {
            flex-direction: column;
        }

        #lendersCard .btn-add-lender {
            width: 100%;
            justify-content: center;
        }

        #lendersCard .lm-toolbar {
            flex-direction: column;
            align-items: stretch;
        }

        #lendersCard .lm-filter {
            margin-left: 0;
            justify-content: space-between;
        }
    }

    @media (max-width: 576px) {
        .lm-modal .modal-dialog {
            width: calc(100% - 24px);
            min-height: calc(100% - 32px);
            margin: 16px auto !important;
        }

        .lm-modal .modal-header {
            padding: 16px 18px 14px !important;
        }

        .lm-modal .modal-body {
            padding: 18px 18px 4px !important;
        }

        .lm-modal .lm-split,
        .lm-modal .lm-half {
            grid-template-columns: 1fr;
        }

        .lm-modal .modal-footer {
            padding: 14px 18px 18px !important;
            flex-direction: column-reverse;
        }

        .lm-modal .modal-footer .btn {
            width: 100%;
            min-height: 44px;
        }
    }
</style>

<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <div class="card" id="lendersCard">
            <div class="card-body">

                <div class="lm-header">
                    <div>
                        <div class="lm-eyebrow">Lender Management</div>
                        <h4 class="card-title mb-1">Lenders</h4>
                        <p>Manage the NFS lenders and the criteria the Lenders Qualifying Calculator checks them by.</p>
                    </div>

                    <button type="button" class="btn btn-primary btn-add-lender" id="addLenderBtn">
                        <i class="mdi mdi-plus"></i>
                        Add Lender
                    </button>
                </div>

                <p class="lm-note">
                    <i class="mdi mdi-information-outline"></i>
                    <span>
                        A customer is eligible for a lender when they meet all of its criteria: they're a homeowner and/or a limited company if the lender requires it,
                        and their monthly turnover and trading months are at least the lender's minimums.
                        Changes apply to the calculator straight away. Only active lenders are shown in the calculator and the Submitted / Funded lists.
                        A lender that has been used on a lead can't be deleted - make it Inactive instead.
                    </span>
                </p>

                <div class="lm-toolbar">
                    <div class="lm-search">
                        <i class="mdi mdi-magnify"></i>
                        <input type="search" id="lenderSearch" placeholder="Search lenders..." autocomplete="off">
                    </div>
                    <span class="lm-count" id="lenderCount"></span>
                    <label class="lm-filter mb-0" for="statusFilter">
                        Status
                        <select id="statusFilter">
                            <option value="">All</option>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </label>
                </div>

                <div class="lm-table-wrap">
                    <table class="table lm-table">
                        <thead>
                            <tr>
                                <th class="col-order">Order</th>
                                <th>Lender</th>
                                <th>Homeowner Required</th>
                                <th>Limited Company Required</th>
                                <th>Min Monthly Turnover</th>
                                <th>Min Trading Months</th>
                                <th>Status</th>
                                <th class="col-action">Action</th>
                            </tr>
                        </thead>
                        <tbody id="lenderRows">
                            <tr><td colspan="8"><div class="lm-empty"><i class="mdi mdi-loading mdi-spin"></i>Loading lenders...</div></td></tr>
                        </tbody>
                    </table>
                </div>

            </div>
        </div>
    </div>
</div>

{{-- Add / Edit Lender - one modal, filled in by JS. --}}
<div class="modal fade lm-modal" id="lenderModal" tabindex="-1">
    <div class="modal-dialog">
        <form id="lenderForm" method="POST" action="{{ route('lenders.store') }}" novalidate>
            @csrf
            <input type="hidden" name="_method" value="POST">
            <div class="modal-content">
                <div class="modal-header">
                    <div class="modal-heading">
                        <div class="modal-heading-icon"><i class="mdi mdi-bank"></i></div>
                        <div>
                            <h5 class="modal-title" id="lenderModalTitle">Add Lender</h5>
                            <p class="modal-subtitle">A lender NFS applications can be submitted to.</p>
                        </div>
                    </div>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">&times;</button>
                </div>
                <div class="modal-body">

                    <div class="lm-split">
                        <div class="form-group" data-field="name">
                            <label class="required-label" for="lenderName">Lender Name</label>
                            <input type="text" name="name" id="lenderName" class="form-control" maxlength="100" placeholder="e.g. Iwoca">
                        </div>

                        <div class="form-group" data-field="sort_order">
                            <label for="lenderOrder">Order</label>
                            <input type="number" name="sort_order" id="lenderOrder" class="form-control" min="1" max="9999" step="1" placeholder="Last">
                        </div>
                    </div>

                    <div class="lm-section-title"><i class="mdi mdi-calculator-variant"></i> Calculator Criteria</div>

                    <div class="lm-half">
                        <div class="form-group" data-field="homeowner_required">
                            <span class="lm-label required-label">Homeowner Required</span>
                            <div class="lm-toggle" role="radiogroup" aria-label="Homeowner required">
                                <label><input type="radio" name="homeowner_required" value="1"><span>Yes</span></label>
                                <label><input type="radio" name="homeowner_required" value="0"><span>No</span></label>
                            </div>
                        </div>

                        <div class="form-group" data-field="limited_company_required">
                            <span class="lm-label required-label">Limited Company Required</span>
                            <div class="lm-toggle" role="radiogroup" aria-label="Limited company required">
                                <label><input type="radio" name="limited_company_required" value="1"><span>Yes</span></label>
                                <label><input type="radio" name="limited_company_required" value="0"><span>No</span></label>
                            </div>
                        </div>
                    </div>

                    <div class="lm-half">
                        <div class="form-group" data-field="min_monthly_turnover">
                            <label class="required-label" for="lenderTurnover">Min Monthly Turnover</label>
                            <div class="lm-input">
                                <span class="lm-affix">£</span>
                                <input type="text" name="min_monthly_turnover" id="lenderTurnover" inputmode="decimal" autocomplete="off" placeholder="0">
                            </div>
                        </div>

                        <div class="form-group" data-field="min_trading_months">
                            <label class="required-label" for="lenderMonths">Min Trading Months</label>
                            <div class="lm-input">
                                <input type="number" name="min_trading_months" id="lenderMonths" min="0" max="1200" step="1" placeholder="0">
                                <span class="lm-affix">months</span>
                            </div>
                        </div>
                    </div>

                    <div class="form-group" data-field="is_active">
                        <span class="lm-label required-label">Status</span>
                        <div class="lm-toggle" role="radiogroup" aria-label="Status">
                            <label><input type="radio" name="is_active" value="1"><span>Active</span></label>
                            <label><input type="radio" name="is_active" value="0"><span>Inactive</span></label>
                        </div>
                        <small class="lm-field-hint">Inactive lenders don't show in the calculator or the Submitted / Funded lists; past leads keep the name.</small>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                    <button type="submit" id="lenderSaveBtn" class="btn btn-primary">Save</button>
                </div>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    function waitForJQuery(callback) {
        if (window.jQuery && jQuery.fn.modal) {
            callback(jQuery);
        } else {
            setTimeout(function () { waitForJQuery(callback); }, 50);
        }
    }

    waitForJQuery(function ($) {
        $(function () {
            const indexUrl = @json(route('lenders.index'));
            const storeUrl = @json(route('lenders.store'));
            const updateUrl = @json(route('lenders.update', ':id'));
            const destroyUrl = @json(route('lenders.destroy', ':id'));
            const csrf = document.querySelector('meta[name="csrf-token"]').content;

            const $rows = $('#lenderRows');
            const $search = $('#lenderSearch');
            const $status = $('#statusFilter');
            const $modal = $('#lenderModal');
            const $form = $('#lenderForm');
            const $saveBtn = $('#lenderSaveBtn');
            const $turnover = $('#lenderTurnover');

            let lenders = [];

            function escapeHtml(value) {
                return $('<div>').text(value == null ? '' : String(value)).html();
            }

            function money(value) {
                const n = Number(value) || 0;
                return '£' + n.toLocaleString('en-GB', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 });
            }

            function yesNo(value) {
                return `<span class="lm-yn ${value ? 'is-yes' : 'is-no'}">${value ? 'Yes' : 'No'}</span>`;
            }

            function plural(count, one, many) {
                return `${count} ${count === 1 ? one : many}`;
            }

            function showToast(icon, message) {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: icon,
                    title: message,
                    showConfirmButton: false,
                    timer: icon === 'success' ? 2200 : 3600,
                    timerProgressBar: true
                });
            }

            function setBtnLoading($btn, loading, text) {
                if (loading) {
                    if ($btn.data('original-html') === undefined) $btn.data('original-html', $btn.html());
                    $btn.prop('disabled', true).addClass('is-loading')
                        .html('<i class="mdi mdi-loading mdi-spin"></i> ' + (text || 'Please wait...'));
                } else {
                    $btn.prop('disabled', false).removeClass('is-loading');
                    if ($btn.data('original-html') !== undefined) $btn.html($btn.data('original-html'));
                }
            }

            // "12500" -> "12,500" while typing (max 2 decimals).
            function formatMoney(input) {
                const raw = input.value.replace(/[^\d.]/g, '');
                const [whole, ...rest] = raw.split('.');
                const decimals = rest.length ? '.' + rest.join('').slice(0, 2) : '';
                input.value = (whole.replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, ',')) + decimals;
            }

            $turnover.on('input', function () { formatMoney(this); });

            // ---- Listing ----
            function load() {
                return $.ajax({ url: indexUrl, headers: { 'Accept': 'application/json' } })
                    .done(function (res) {
                        lenders = res.lenders || [];
                        render();
                    })
                    .fail(function () {
                        $rows.html('<tr><td colspan="8"><div class="lm-empty"><i class="mdi mdi-alert-circle-outline"></i>Unable to load the lenders. Please refresh the page.</div></td></tr>');
                    });
            }

            function render() {
                const term = $search.val().trim().toLowerCase();
                const status = $status.val();

                const visible = lenders.filter(l =>
                    (!term || l.name.toLowerCase().includes(term))
                    && (!status || (status === 'active') === l.is_active)
                );

                const active = lenders.filter(l => l.is_active).length;
                $('#lenderCount').text(`${plural(lenders.length, 'lender', 'lenders')} · ${active} active`);

                if (!visible.length) {
                    $rows.html(`<tr><td colspan="8"><div class="lm-empty"><i class="mdi mdi-bank-outline"></i>${
                        lenders.length ? 'No matching lenders found.' : 'No lenders yet - add one with Add Lender.'
                    }</div></td></tr>`);
                    return;
                }

                $rows.html(visible.map(l => `
                    <tr class="${l.is_active ? '' : 'is-inactive'}">
                        <td class="col-order"><span class="lm-order">${l.sort_order}</span></td>
                        <td>
                            <span class="lm-name">${escapeHtml(l.name)}</span>
                            ${l.leads_count ? `<span class="lm-used">Used on ${plural(l.leads_count, 'lead', 'leads')}</span>` : ''}
                        </td>
                        <td>${yesNo(l.homeowner_required)}</td>
                        <td>${yesNo(l.limited_company_required)}</td>
                        <td>${money(l.min_monthly_turnover)}</td>
                        <td>${plural(l.min_trading_months, 'month', 'months')}</td>
                        <td><span class="lm-status ${l.is_active ? 'is-active' : 'is-inactive'}">${l.is_active ? 'Active' : 'Inactive'}</span></td>
                        <td class="col-action">
                            <div class="action-btns">
                                <button type="button" class="btn btn-sm btn-icon btn-edit editLenderBtn" data-id="${l.id}" title="Edit lender" aria-label="Edit lender">
                                    <i class="mdi mdi-pencil"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-icon btn-remove deleteLenderBtn" data-id="${l.id}" title="Delete lender" aria-label="Delete lender">
                                    <i class="mdi mdi-delete"></i>
                                </button>
                            </div>
                        </td>
                    </tr>`).join(''));
            }

            $search.on('input', render);
            $status.on('change', render);

            function findLender(id) {
                return lenders.find(l => l.id === Number(id));
            }

            // ---- Form errors ----
            function clearErrors() {
                $form.find('.is-invalid').removeClass('is-invalid');
                $form.find('.invalid-feedback').remove();
            }

            function showErrors(errors) {
                clearErrors();
                $.each(errors, function (field, messages) {
                    const $group = $form.find(`[data-field="${field}"]`);
                    if (!$group.length) return;

                    $group.find('.form-control, .lm-input, .lm-toggle').first().addClass('is-invalid');
                    $group.append(`<div class="invalid-feedback d-block">${escapeHtml(messages[0])}</div>`);
                });

                const $first = $form.find('.is-invalid').first();
                ($first.is('input') ? $first : $first.find('input').first()).trigger('focus');
            }

            $form.on('input change', 'input', function () {
                const $group = $(this).closest('[data-field]');
                $group.find('.is-invalid').removeClass('is-invalid');
                $group.find('.invalid-feedback').remove();
            });

            // ---- Add / Edit ----
            function openModal(lender) {
                $form[0].reset();
                clearErrors();

                $('#lenderModalTitle').text(lender ? 'Edit Lender' : 'Add Lender');
                $saveBtn.text(lender ? 'Update' : 'Save').removeData('original-html');
                $form.attr('action', lender ? updateUrl.replace(':id', lender.id) : storeUrl);
                $form.find('input[name="_method"]').val(lender ? 'PUT' : 'POST');

                const check = (name, value) => $form.find(`input[name="${name}"][value="${value ? 1 : 0}"]`).prop('checked', true);

                if (lender) {
                    $('#lenderName').val(lender.name);
                    $('#lenderOrder').val(lender.sort_order);
                    $turnover.val(lender.min_monthly_turnover);
                    formatMoney($turnover[0]);
                    $('#lenderMonths').val(lender.min_trading_months);
                    check('homeowner_required', lender.homeowner_required);
                    check('limited_company_required', lender.limited_company_required);
                    check('is_active', lender.is_active);
                } else {
                    check('is_active', true);
                }

                $modal.modal('show');
            }

            $modal.on('shown.bs.modal', function () { $('#lenderName').trigger('focus'); });

            $('#addLenderBtn').on('click', function () { openModal(null); });

            $(document).on('click', '.editLenderBtn', function () {
                const lender = findLender($(this).data('id'));
                if (lender) openModal(lender);
            });

            $form.on('submit', function (e) {
                e.preventDefault();
                if ($saveBtn.hasClass('is-loading')) return;

                setBtnLoading($saveBtn, true, 'Saving...');

                $.ajax({
                    url: $form.attr('action'),
                    method: 'POST',
                    data: new FormData($form[0]),
                    processData: false,
                    contentType: false,
                    headers: { 'Accept': 'application/json' },
                    success: function (res) {
                        $modal.modal('hide');
                        load();
                        showToast('success', res.success || 'Saved.');
                    },
                    error: function (xhr) {
                        if (xhr.status === 422 && xhr.responseJSON && xhr.responseJSON.errors) {
                            showErrors(xhr.responseJSON.errors);
                        } else {
                            showToast('error', (xhr.responseJSON && xhr.responseJSON.message) || 'Something went wrong. Please try again.');
                        }
                    },
                    complete: function () {
                        setBtnLoading($saveBtn, false);
                    }
                });
            });

            // ---- Delete ----
            function softDialog({ icon, warning, title, html, confirmText, confirmClass, cancel }) {
                return Swal.fire({
                    html: `
                        <div class="swal-delete-icon ${warning ? 'swal-icon-warning' : ''}">
                            <i class="mdi ${icon}"></i>
                        </div>
                        <h2 class="swal-delete-title">${title}</h2>
                        <p class="swal-delete-text">${html}</p>
                    `,
                    showCancelButton: !!cancel,
                    confirmButtonText: confirmText,
                    cancelButtonText: 'Cancel',
                    buttonsStyling: false,
                    reverseButtons: true,
                    customClass: {
                        popup: 'swal-leads-popup',
                        confirmButton: confirmClass,
                        cancelButton: 'swal-btn-cancel'
                    }
                });
            }

            function blocked(message) {
                return softDialog({
                    icon: 'mdi-alert-outline',
                    warning: true,
                    title: "Can't delete this lender",
                    html: escapeHtml(message),
                    confirmText: 'OK',
                    confirmClass: 'swal-btn-primary',
                });
            }

            $(document).on('click', '.deleteLenderBtn', function () {
                const $btn = $(this);
                const lender = findLender($btn.data('id'));
                if (!lender) return;

                if (lender.leads_count > 0) {
                    blocked(`"${lender.name}" is used on ${plural(lender.leads_count, 'lead', 'leads')} (submitted to or funded by it), so it can't be deleted. Make it Inactive instead - it will no longer show in the calculator.`);
                    return;
                }

                softDialog({
                    icon: 'mdi-trash-can-outline',
                    title: 'Delete this lender?',
                    html: `<strong>${escapeHtml(lender.name)}</strong> will be removed from the Lenders Qualifying Calculator and the lender lists.`,
                    confirmText: 'Delete',
                    confirmClass: 'swal-btn-danger',
                    cancel: true,
                }).then(function (result) {
                    if (!result.isConfirmed) return;

                    $btn.addClass('is-loading').find('i').attr('class', 'mdi mdi-loading mdi-spin');

                    $.ajax({
                        url: destroyUrl.replace(':id', lender.id),
                        method: 'POST',
                        data: { _method: 'DELETE', _token: csrf },
                        headers: { 'Accept': 'application/json' },
                        success: function (res) {
                            load();
                            showToast('success', res.success || 'Deleted.');
                        },
                        error: function (xhr) {
                            $btn.removeClass('is-loading').find('i').attr('class', 'mdi mdi-delete');
                            const message = (xhr.responseJSON && xhr.responseJSON.message) || 'Could not delete the lender. Please try again.';

                            // Used on a lead since the page loaded.
                            if (xhr.status === 422) {
                                blocked(message);
                                load();
                            } else {
                                showToast('error', message);
                            }
                        }
                    });
                });
            });

            load();
        });
    });
})();
</script>
@endsection
