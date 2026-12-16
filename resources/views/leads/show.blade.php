@extends('layout')

@section('title', 'Lead Details')
@section('subtitle', 'View Lead Information')

@section('content')


<style>
    /* ==========================================================
       Cards - same building block reused for every section
       ========================================================== */
    .custom-card {
        border-radius: 14px;
        border: 1px solid #eef0f3;
        background: #fff;
        box-shadow: 0 2px 10px rgba(26, 31, 43, 0.04);
    }

    .custom-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 15px 20px;
        border-bottom: 1px solid #eef0f3;
        font-weight: 700;
        font-size: 14.5px;
        color: #1a1f2b;
    }

    .custom-header .head-left {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
    }

    .custom-header .head-left span {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .icon-chip {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        background: #eef0ff;
        color: #5b52e0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
        flex-shrink: 0;
    }

    /* ==========================================================
       Accordion - CSS-grid driven (0fr <-> 1fr row track), no JS
       height math. The track's intrinsic size always matches the
       real content, at any length, on resize, on every open/close
       cycle - so there is no stale pixel value that can desync
       from actual content and clip/overlap what's below it.
       ========================================================== */
    .collapsible-header {
        cursor: pointer;
        user-select: none;
    }

    .collapse-icon {
        color: #a4aab5;
        font-size: 20px;
        transition: transform 0.25s ease;
        flex-shrink: 0;
    }

    .collapse-icon.rotated {
        transform: rotate(180deg);
    }

    .collapsible-body {
        display: grid;
        grid-template-rows: 0fr;
        transition: grid-template-rows 0.28s ease;
    }

    .collapsible-body.is-open {
        grid-template-rows: 1fr;
    }

    .collapsible-inner {
        overflow: hidden;
        min-height: 0;
    }

    .collapsible-inner .card-body {
        padding: 14px 20px 18px;
    }

    /* ==========================================================
       Detail rows (label + value) inside a card body
       ========================================================== */
    .detail-row {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-start;
        gap: 3px 14px;
        padding: 11px 0;
        border-bottom: 1px solid #f4f5f8;
        font-size: 13.5px;
    }

    .detail-row:last-child {
        border-bottom: none;
    }

    .detail-row i.row-icon {
        width: 22px;
        color: #6c63ff;
        font-size: 16px;
        flex-shrink: 0;
        margin-top: 1px;
    }

    .label {
        font-weight: 600;
        font-size: 14px;
        color: #020202;
        min-width: 180px;
        padding-top: 1px;
    }

    .detail-row .value {
        color: #020202;
        flex: 1 1 180px;
        min-width: 0;
        word-break: break-word;
    }

    /* Lead Overview - compact inline "Label: value" variant of the
       same detail-row markup above (same HTML, tighter rules so it
       reads as one scannable line per fact instead of a stacked
       label-then-value block). Scoped so every other accordion
       keeps its normal spacious layout. */
    .overview-body .detail-row {
        padding: 8px 0;
        gap: 4px 8px;
    }

    .overview-body .label {
        min-width: 0;
        flex: 0 0 auto;
    }

    .overview-body .label::after {
        content: ':';
    }

    .overview-body .value {
        flex: 1 1 auto;
    }

    /* Lead Assignment Details - the Assigned Team and Assign Account
       Manager parts, one after the other in a single accordion. */
    .assignment-panel + .assignment-panel {
        border-top: 1px solid #eef0f3;
    }

    .assignment-panel-title {
        padding: 14px 20px 0;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 0.3px;
        text-transform: uppercase;
        color: #8a92a3;
    }

    .assignment-panel-title i {
        color: #6c63ff;
        margin-right: 4px;
    }

    /* Lead Overview is the first, full-width accordion - its facts
       flow into as many columns as fit, so the section stays short. */
    .overview-body {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
        column-gap: 28px;
    }

    .overview-body .detail-row:last-child {
        border-bottom: 1px solid #f4f5f8;
    }

    .value-sub {
        display: block;
        font-size: 12px;
        color: #8a92a3;
        margin-top: 2px;
    }

    /* "D" - duplicate MPAN (header) + the banner linking to the matches */
    .duplicate-mpan-flag {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background: #fdeaea;
        color: #c62828;
        font-size: 12px;
        font-weight: 700;
        flex-shrink: 0;
    }

    .duplicate-mpan-banner {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        margin-bottom: 1.5rem;
        padding: 12px 16px;
        border: 1px solid #f6caca;
        border-radius: 12px;
        background: #fff6f6;
        color: #7a1f1f;
        font-size: 13.5px;
    }

    .duplicate-mpan-row {
        margin-top: 2px;
        word-break: break-word;
    }

    .duplicate-mpan-row a {
        color: #c62828;
        font-weight: 600;
        text-decoration: underline;
    }

    /* Reminders + Lead Logs, side by side above Notes & Documents */
    .lead-quick-cards {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 1.5rem;
    }

    @media (max-width: 767.98px) {
        .lead-quick-cards {
            grid-template-columns: 1fr;
        }
    }

    /* Lead Stages header - History button + chevron */
    .header-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .stage-history-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 10px;
        border: 1px solid #e3e1ff;
        border-radius: 999px;
        background: #f3f1ff;
        color: #5b52e0;
        font-size: 12.5px;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.15s ease;
    }

    .stage-history-btn:hover,
    .stage-history-btn:focus-visible {
        background: #e7e4ff;
        outline: none;
    }

    .stage-history-btn i {
        font-size: 15px;
    }

    .stage-history-count {
        min-width: 20px;
        padding: 0 6px;
        border-radius: 999px;
        background: #5b52e0;
        color: #fff;
        font-size: 11px;
        line-height: 18px;
        text-align: center;
    }

    /* Stage History modal - vertical timeline. The header (title +
       current stage) stays fixed; only the list below it scrolls. */
    .reminder-modal-box.stage-history-modal {
        display: flex;
        flex-direction: column;
        max-height: 85vh;
        overflow: hidden;
    }

    .stage-history-modal .reminder-modal-header {
        flex-shrink: 0;
    }

    .stage-history-modal .reminder-modal-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
    }

    .stage-history-current {
        margin-top: 6px;
        font-size: 12.5px;
        color: #8a92a3;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .stage-timeline-item {
        position: relative;
        display: flex;
        gap: 14px;
        padding-bottom: 18px;
    }

    .stage-timeline-item:not(:last-child)::before {
        content: '';
        position: absolute;
        left: 15px;
        top: 32px;
        bottom: 0;
        width: 2px;
        background: #eef0f3;
    }

    .stage-timeline-dot {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        background: #f3f4f8;
        color: #8a92a3;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }

    .stage-timeline-item.is-latest .stage-timeline-dot {
        background: #6c63ff;
        color: #fff;
        box-shadow: 0 0 0 4px #ecebff;
    }

    .stage-timeline-content {
        flex: 1;
        min-width: 0;
        padding: 10px 14px;
        border: 1px solid #eef0f3;
        border-radius: 10px;
        background: #fff;
    }

    .stage-timeline-move {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
    }

    .stage-timeline-move > .mdi-arrow-right {
        color: #a4aab5;
    }

    .stage-timeline-latest {
        margin-left: auto;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        color: #6c63ff;
    }

    .stage-timeline-meta {
        display: flex;
        flex-wrap: wrap;
        gap: 4px 16px;
        margin-top: 8px;
        font-size: 12.5px;
        color: #6c7280;
    }

    .stage-timeline-meta em {
        color: #8a92a3;
        font-style: normal;
    }

    .stage-timeline-note {
        margin-top: 8px;
        padding: 8px 10px;
        border-radius: 8px;
        background: #f7f8fb;
        font-size: 12.5px;
        color: #3a4150;
        word-break: break-word;
    }

    .stage-timeline-empty {
        text-align: center;
        color: #8a92a3;
        padding: 24px 0;
    }

    .stage-timeline-empty i {
        font-size: 32px;
        color: #c5c9d2;
    }

    /* ==========================================================
       Status badge
       ========================================================== */
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 13px;
        border-radius: 20px;
        font-size: 12.5px;
        font-weight: 600;
    }

    .status-badge::before {
        content: '';
        width: 6px;
        height: 6px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .status-complete {
        background: #d4f4e2;
        color: #1a7a4c;
    }
    .status-complete::before { background: #1a7a4c; }

    .status-progress {
        background: #fff3cd;
        color: #8a6d00;
    }
    .status-progress::before { background: #e0a800; }

    .status-assigned {
        background: #e7f1ff;
        color: #2264d1;
    }
    .status-assigned::before { background: #2264d1; }

    .status-inprogress {
        background: #e0f5f3;
        color: #0b7a6f;
    }
    .status-inprogress::before { background: #0f9d8f; }

    .status-review {
        background: #efe8fb;
        color: #6438c2;
    }
    .status-review::before { background: #7048c9; }

    .status-sentback {
        background: #fdeede;
        color: #b45f06;
    }
    .status-sentback::before { background: #e07b00; }

    .status-closed {
        background: #eceff3;
        color: #4b5563;
    }
    .status-closed::before { background: #6b7280; }

    .status-hold {
        background: #e6f4fb;
        color: #0a6c93;
    }
    .status-hold::before { background: #1394c4; }

    .status-lost {
        background: #fdeaea;
        color: #c62828;
    }
    .status-lost::before { background: #d33a3a; }

    /* Assigned Team card - current owner banner, team rows, workflow
       actions. Reuses the Assigned card's avatar look above. */
    .team-owner {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 12px 14px;
        margin-bottom: 14px;
        border: 1px solid #dfe6f5;
        border-radius: 10px;
        background: #f5f8ff;
    }

    .team-owner .assigned-avatar {
        width: 38px;
        height: 38px;
        flex-shrink: 0;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #e7f1ff;
        color: #2264d1;
        font-size: 19px;
    }

    .team-owner-eyebrow {
        display: block;
        font-size: 10.5px;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #8a92a3;
    }

    .team-owner-name {
        font-size: 14px;
        font-weight: 700;
        color: #1f2937;
        overflow-wrap: anywhere;
    }

    .team-role-chip {
        display: inline-block;
        margin-left: 6px;
        padding: 1px 8px;
        border-radius: 10px;
        background: #e7f1ff;
        color: #2264d1;
        font-size: 11px;
        font-weight: 600;
        vertical-align: 1px;
    }

    .team-list {
        margin-bottom: 14px;
    }

    .team-row {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 12px;
        padding: 9px 0;
        border-bottom: 1px dashed #eceff4;
        font-size: 13px;
    }

    .team-row:last-child { border-bottom: 0; }

    .team-row .team-label {
        flex: 0 0 auto;
        color: #8a92a3;
        font-weight: 500;
    }

    .team-row .team-value {
        text-align: right;
        color: #1f2937;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .team-row .team-sub {
        display: block;
        margin-top: 1px;
        font-size: 11.5px;
        font-weight: 500;
        color: #8a92a3;
    }

    .team-row .team-value.is-muted { color: #9aa0ac; font-weight: 500; }

    .workflow-actions {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-bottom: 10px;
    }

    .ls2-btn-workflow {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        width: 100%;
        padding: 10px 16px;
        font-size: 13.5px;
        font-weight: 600;
        border: 0;
        border-radius: 9px;
        color: #fff;
        background: #5b52e0;
        transition: background 0.12s ease, transform 0.12s ease;
    }

    .ls2-btn-workflow:hover { background: #4a43d1; color: #fff; transform: translateY(-1px); }
    .ls2-btn-workflow.is-success { background: #1a8f5a; }
    .ls2-btn-workflow.is-success:hover { background: #157a4c; }
    .ls2-btn-workflow.is-warning { background: #e07b00; }
    .ls2-btn-workflow.is-warning:hover { background: #c46c00; }
    .ls2-btn-workflow.is-status { background: #2264d1; }
    .ls2-btn-workflow.is-status:hover { background: #1b52ad; }
    .ls2-btn-workflow:disabled { opacity: 0.6; cursor: not-allowed; transform: none; }

    /* Loading / success states, shared by every workflow button
       (card buttons, modal confirm buttons, Assign / Reassign). The
       button keeps its size and colour, gets a spinner + a "-ing..."
       label while the request runs, and a check on success. */
    .wf-action.is-busy:disabled { opacity: 1; cursor: progress; }
    .wf-action.is-success-state:disabled { opacity: 1; cursor: default; }

    .wf-spinner {
        display: inline-block;
        width: 15px;
        height: 15px;
        flex-shrink: 0;
        border: 2px solid rgba(255, 255, 255, 0.4);
        border-top-color: #fff;
        border-radius: 50%;
        animation: wfSpin 0.7s linear infinite;
    }

    /* Soft (light) buttons: Assign / Reassign, Cancel-style */
    .ls2-btn-soft-primary .wf-spinner {
        border-color: rgba(91, 82, 224, 0.25);
        border-top-color: #5b52e0;
    }

    .ls2-btn-workflow.is-success-state { background: #1a8f5a; }

    /* The same spinner on every other button that sends a request
       (pricing, notes, reminders, delete confirmations) - see
       setButtonLoading(). The button keeps its size and colour. */
    .is-loading {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        cursor: progress !important;
    }

    .is-loading:disabled { opacity: 1; }

    .btn-light .wf-spinner,
    .ls2-btn-outline .wf-spinner,
    .swal-btn-cancel .wf-spinner {
        border-color: rgba(0, 0, 0, 0.15);
        border-top-color: currentColor;
    }

    @keyframes wfSpin { to { transform: rotate(360deg); } }

    @media (prefers-reduced-motion: reduce) {
        .wf-spinner { animation-duration: 1.6s; }
    }

    /* Update Lead Status - the Account Manager's Hold / Lost / Close picker */
    .status-options {
        display: flex;
        flex-direction: column;
        gap: 8px;
        margin-bottom: 16px;
    }

    .status-option {
        display: flex;
        align-items: center;
        gap: 12px;
        margin: 0;
        padding: 11px 14px;
        border: 1px solid #e2e5eb;
        border-radius: 10px;
        background: #fff;
        cursor: pointer;
        transition: border-color 0.12s ease, background 0.12s ease, box-shadow 0.12s ease;
    }

    .status-option:hover { background: #f9fafc; }

    .status-option input { position: absolute; opacity: 0; pointer-events: none; }

    .status-option:has(input:checked) {
        border-color: #5b52e0;
        background: #f6f5ff;
        box-shadow: 0 0 0 3px rgba(91, 82, 224, 0.12);
    }

    .status-option:has(input:focus-visible) { box-shadow: 0 0 0 3px rgba(91, 82, 224, 0.3); }

    .status-option:has(input:disabled) { opacity: 0.55; cursor: not-allowed; background: #f6f7fa; }

    .status-option-icon {
        width: 34px;
        height: 34px;
        flex-shrink: 0;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
    }

    .status-option-icon.tone-hold { background: #e6f4fb; color: #0a6c93; }
    .status-option-icon.tone-lost { background: #fdeaea; color: #d33a3a; }
    .status-option-icon.tone-closed { background: #e2f5e9; color: #1a7a4c; }

    .status-option strong { display: block; font-size: 13.5px; color: #1f2937; }
    .status-option small { display: block; font-size: 12px; color: #8a92a3; line-height: 1.35; }

    .workflow-hint {
        margin: 0 0 10px;
        padding: 9px 12px;
        border-radius: 8px;
        background: #f6f7fa;
        font-size: 12.5px;
        color: #6c7280;
    }

    /* Workflow modals + history table */
    .workflow-modal-lead {
        margin: 0 0 14px;
        font-size: 13px;
        color: #6c7280;
    }

    .workflow-note-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-left: 6px;
        padding: 1px 9px;
        border-radius: 10px;
        font-size: 11px;
        font-weight: 600;
    }
    .workflow-note-sent_back { background: #fdeede; color: #b45f06; }
    .workflow-note-resubmitted { background: #e2f5f3; color: #0f766e; }
    .workflow-note-stage_changed { background: #efe8fb; color: #6438c2; }
    .workflow-note-closed { background: #e2f5e9; color: #1a7a4c; }
    .workflow-note-hold { background: #e6f4fb; color: #0a6c93; }
    .workflow-note-lost { background: #fdeaea; color: #c62828; }
    .workflow-note-pricing_approved { background: #e2f5e9; color: #1a7a4c; }
    .workflow-note-pricing_declined { background: #fdeaea; color: #c62828; }

    /* Copy-to-clipboard icon in the Pricing card header. */
    .pricing-copy-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        border: 1px solid #e3e6ef;
        border-radius: 8px;
        background: #fff;
        color: #5b6275;
        font-size: 16px;
        cursor: pointer;
    }

    .pricing-copy-btn:hover { background: #f3f5fb; color: #1f4fa3; }

    .pricing-header-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .history-table-wrap { overflow-x: auto; }

    .history-table {
        width: 100%;
        min-width: 640px;
        border-collapse: collapse;
        font-size: 12.5px;
    }

    .history-table th {
        padding: 10px 12px;
        text-align: left;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        color: #8a92a3;
        background: #f9fafc;
        border-bottom: 1px solid #eceff4;
        white-space: nowrap;
    }

    .history-table td {
        padding: 10px 12px;
        vertical-align: top;
        border-bottom: 1px solid #f1f3f7;
        color: #1f2937;
    }

    .history-table tr:last-child td { border-bottom: 0; }
    .history-table .history-when { white-space: nowrap; }
    .history-table .history-role { display: block; font-size: 11px; color: #8a92a3; }
    .history-table .history-note { display: block; margin-top: 3px; font-size: 11.5px; color: #6c7280; font-style: italic; }
    .history-table .history-arrow { color: #9aa0ac; padding: 0 4px; }
    .history-current td { background: #f5f8ff; }


    /* ==========================================================
       Page header
       ========================================================== */
    .ls2-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 16px;
        flex-wrap: wrap;
    }

    .ls2-header-main {
        min-width: 0;
    }

    .ls2-eyebrow {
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

    .ls2-eyebrow::before {
        content: '';
        width: 16px;
        height: 2px;
        background: #6c63ff;
        display: inline-block;
    }

    .ls2-title-row {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }

    .ls2-title {
        font-weight: 700;
        font-size: 24px;
        color: #1a1f2b;
        letter-spacing: -0.3px;
        margin: 0;
        word-break: break-word;
    }

    .ls2-header-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-shrink: 0;
    }

    /* ==========================================================
       Buttons
       ========================================================== */
    .ls2-btn-primary {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 10px 20px;
        font-weight: 500;
        font-size: 13.5px;
        border-radius: 9px;
        white-space: nowrap;
        background: #6c63ff;
        border: none;
        color: #fff;
        box-shadow: 0 2px 6px rgba(108, 99, 255, 0.28);
        transition: transform 0.12s ease, box-shadow 0.12s ease, background 0.12s ease;
    }

    .ls2-btn-primary:hover {
        background: #5b52e8;
        color: #fff;
        transform: translateY(-1px);
        box-shadow: 0 6px 14px rgba(108, 99, 255, 0.34);
    }

    .ls2-btn-ghost {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 10px 18px;
        font-weight: 500;
        font-size: 13.5px;
        border-radius: 9px;
        white-space: nowrap;
        background: #fff;
        border: 1px solid #e2e5eb;
        color: #6c7280;
        transition: background 0.12s ease, color 0.12s ease;
    }

    .ls2-btn-ghost:hover {
        background: #f4f5f7;
        color: #384153;
    }

    .ls2-btn-icon-danger,
    .ls2-btn-icon-primary {
        width: 42px;
        height: 42px;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 50%;
        border: none;
        font-size: 17px;
        flex-shrink: 0;
        transition: transform 0.12s ease, box-shadow 0.12s ease;
    }

    .ls2-btn-icon-danger {
        background: #fdeaea;
        color: #d33a3a;
    }

    .ls2-btn-icon-danger:hover,
    .ls2-btn-icon-danger:focus,
    .ls2-btn-icon-danger:active {
        color: #d33a3a;
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(211, 58, 58, 0.28);
    }

    .ls2-btn-icon-primary {
        background: #eef0ff;
        color: #5b52e0;
    }

    .ls2-btn-icon-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(91, 82, 224, 0.28);
        color: #5b52e0;
    }

    .ls2-btn-soft-primary {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 9px 16px;
        font-weight: 500;
        font-size: 13px;
        border-radius: 9px;
        border: none;
        background: #eef0ff;
        color: #5b52e0;
        transition: background 0.12s ease;
        flex: 1 1 auto;
    }

    .ls2-btn-soft-primary:hover {
        background: #e1e3ff;
        color: #4a43d1;
    }

    .ls2-btn-outline {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 9px 16px;
        font-weight: 500;
        font-size: 13px;
        border-radius: 9px;
        border: 1px solid #e2e5eb;
        background: #fff;
        color: #6c7280;
        transition: background 0.12s ease, color 0.12s ease;
        flex: 1 1 auto;
    }

    .ls2-btn-outline:hover {
        background: #f4f5f7;
        color: #384153;
    }

    .ls2-btn-outline.is-danger {
        color: #c0392b;
        border-color: #f3d3cf;
    }

    .ls2-btn-outline.is-danger:hover {
        background: #fdf1ef;
        color: #a93226;
    }

    /* Icon tooltip - dark bubble, positioned via JS off the
       trigger's own bounding rect (see script below). Same style
       used for the Users page's Product-info tooltip, reused here
       for the Edit/Delete action icons so tooltips look identical
       across the whole app. Fixed positioning + a high z-index
       keeps it fully visible above any card/section, never clipped
       by a scrolling or overflow:hidden container. */
    .field-info-tooltip {
        position: fixed;
        max-width: 190px;
        padding: 7px 10px;
        border-radius: 7px;
        background: #1a1f2b;
        color: #fff;
        font-size: 11.5px;
        font-weight: 500;
        line-height: 1.4;
        text-align: center;
        white-space: normal;
        pointer-events: none;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.2);
        z-index: 3000;
    }

    /* ==========================================================
       Sidebar - Reminders quick actions card
       ========================================================== */
    .ls2-reminders-body {
        padding: 4px 20px 20px;
    }

    .ls2-reminders-body p {
        font-size: 13px;
        color: #8a92a3;
        margin: 0 0 14px;
        line-height: 1.5;
    }

    .ls2-reminders-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    /* Reminders accordion - same body spacing as the other accordion
       sections (.collapsible-inner .card-body), so the text isn't
       pressed against the header's bottom border. */
    #remindersCard .ls2-reminders-body {
        padding: 16px 20px 20px;
    }

    #remindersCard .ls2-reminders-body p {
        margin: 0 0 16px;
        color: #6b7280;
    }

    /* Assigned card - current AE + AE picker */
    .assigned-current {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 12px;
        margin-bottom: 12px;
        border: 1px solid #eef0f3;
        border-radius: 10px;
        background: #f9fafc;
    }

    .assigned-current .assigned-avatar {
        width: 34px;
        height: 34px;
        flex-shrink: 0;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #e7f1ff;
        color: #2264d1;
        font-size: 17px;
    }

    .assigned-current .assigned-name {
        font-size: 13.5px;
        font-weight: 600;
        color: #1f2937;
        line-height: 1.25;
    }

    .assigned-current .assigned-email,
    .assigned-current .assigned-empty {
        font-size: 12px;
        color: #8a92a3;
        margin: 0;
    }

    #assignAmSelect,
    #stageSelect {
        width: 100%;
        height: 40px;
        padding: 0 12px;
        margin-bottom: 12px;
        border: 1px solid #dfe3ec;
        border-radius: 9px;
        background: #fff;
        font-size: 13px;
        color: #1f2937;
    }

    #assignAmSelect:focus,
    #stageSelect:focus {
        outline: none;
        border-color: #6c63ff;
        box-shadow: 0 0 0 3px rgba(108, 99, 255, 0.15);
    }

    #assignAmSelect:disabled,
    #stageSelect:disabled {
        background: #f4f5f8;
        cursor: not-allowed;
    }

    #stageSelect:disabled + .workflow-hint {
        margin-top: 0;
    }

    #stageNote {
        margin-bottom: 12px;
        font-size: 13px;
        border-radius: 9px;
    }

    #stageNoteLabel {
        font-size: 12.5px;
        color: #6c7280;
    }

    /* Contract Live - CSD / CED, shown under the stage dropdown */
    .contract-dates-fields {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
        margin-bottom: 12px;
    }

    .contract-dates-fields[hidden] {
        display: none;
    }

    .contract-dates-fields .form-label {
        font-size: 12.5px;
        color: #6c7280;
    }

    .contract-dates-fields .form-control {
        height: 40px;
        font-size: 13px;
        border-radius: 9px;
    }

    .contract-dates-fields .field-error {
        margin-top: 4px;
        font-size: 12px;
        color: #dc3545;
    }

    @media (max-width: 575.98px) {
        .contract-dates-fields {
            grid-template-columns: 1fr;
        }
    }

    /* NFS Submitted - the lender checkboxes */
    .stage-lenders-field {
        margin-bottom: 12px;
    }

    .stage-lenders-field .form-label {
        font-size: 12.5px;
        color: #6c7280;
    }

    .stage-lender-list {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(190px, 1fr));
        gap: 4px 12px;
        max-height: 220px;
        overflow-y: auto;
        padding: 8px 10px;
        border: 1px solid #dee2e6;
        border-radius: 9px;
    }

    .stage-lender-list.is-invalid {
        border-color: #dc3545;
    }

    .lender-calculator {
        padding: 16px;
        margin-bottom: 14px;
        border-radius: 12px;
        background: linear-gradient(180deg, #f7f8ff 0%, #fbfcfe 100%);
        border: 1px solid #e6e8f5;
    }

    .lender-calculator-head {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 14px;
    }

    .lender-calculator-icon {
        width: 36px;
        height: 36px;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        background: #eef0ff;
        color: #5b52e0;
        font-size: 19px;
    }

    .lender-calculator-title {
        font-weight: 600;
        font-size: 14px;
        color: #1f2937;
        line-height: 1.3;
    }

    .lender-calculator-sub {
        margin: 0 0 14px !important;
        font-size: 12.5px;
        color: #8a92a3;
    }

    .lender-calculator-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
        margin-bottom: 14px;
    }

    .lender-calc-field {
        min-width: 0;
    }

    .lender-calc-label {
        display: block;
        margin-bottom: 6px;
        font-size: 12.5px;
        font-weight: 500;
        color: #6c7280;
    }

    /* Yes / No - a two-button toggle */
    .lender-calc-toggle {
        display: flex;
        height: 40px;
        padding: 3px;
        border: 1px solid #dfe3ec;
        border-radius: 9px;
        background: #fff;
    }

    .lender-calc-toggle.is-invalid,
    .lender-calc-input.is-invalid {
        border-color: #dc3545;
    }

    .lender-calc-toggle label {
        flex: 1 1 0;
        margin: 0;
        cursor: pointer;
    }

    .lender-calc-toggle input {
        position: absolute;
        opacity: 0;
        pointer-events: none;
    }

    .lender-calc-toggle span {
        display: flex;
        align-items: center;
        justify-content: center;
        height: 100%;
        border-radius: 7px;
        font-size: 13px;
        font-weight: 500;
        color: #6c7280;
        transition: background 0.12s ease, color 0.12s ease;
    }

    .lender-calc-toggle label:hover span {
        background: #f4f5fb;
    }

    .lender-calc-toggle input:checked + span {
        background: #5b52e0;
        color: #fff;
    }

    .lender-calc-toggle input:focus-visible + span {
        box-shadow: 0 0 0 3px rgba(108, 99, 255, 0.25);
    }

    /* £ / months - an input with a unit inside the box */
    .lender-calc-input {
        display: flex;
        align-items: center;
        height: 40px;
        border: 1px solid #dfe3ec;
        border-radius: 9px;
        background: #fff;
        overflow: hidden;
    }

    .lender-calc-input:focus-within {
        border-color: #6c63ff;
        box-shadow: 0 0 0 3px rgba(108, 99, 255, 0.15);
    }

    .lender-calc-input input {
        flex: 1 1 auto;
        min-width: 0;
        height: 100%;
        padding: 0 10px;
        border: none;
        outline: none;
        background: transparent;
        font-size: 13px;
        color: #1f2937;
    }

    .lender-calc-input.has-prefix input {
        padding-left: 4px;
    }

    .lender-calc-affix {
        padding: 0 10px;
        font-size: 12.5px;
        color: #8a92a3;
        white-space: nowrap;
    }

    .lender-calc-input.has-prefix .lender-calc-affix {
        padding-right: 2px;
        font-weight: 600;
        color: #4b5563;
    }

    .lender-calculator .field-error {
        margin-top: 4px;
        font-size: 12px;
        color: #dc3545;
    }

    .lender-calculator-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .lender-calculator-summary {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px 12px;
        min-height: 34px;
    }

    .lender-calculator-result {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        border-radius: 20px;
        background: #e3f5eb;
        font-size: 12.5px;
        font-weight: 600;
        color: #1b7f4b;
    }

    .lender-calculator-result.is-none {
        background: #fdecea;
        color: #c62828;
    }

    .lender-calc-link {
        padding: 0;
        border: none;
        background: none;
        font-size: 12.5px;
        font-weight: 500;
        color: #5b52e0;
    }

    .lender-calc-link:hover {
        text-decoration: underline;
    }

    .lender-calc-btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        height: 38px;
        padding: 0 18px;
        border: none;
        border-radius: 9px;
        background: #5b52e0;
        color: #fff;
        font-size: 13px;
        font-weight: 500;
        transition: background 0.12s ease;
    }

    .lender-calc-btn:hover {
        background: #4a41cf;
    }

    .lender-calc-btn:disabled {
        opacity: 0.7;
        cursor: wait;
    }

    @media (max-width: 991.98px) {
        .lender-calculator-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 575.98px) {
        .lender-calculator-grid {
            grid-template-columns: 1fr;
        }

        .lender-calc-btn {
            width: 100%;
            justify-content: center;
        }
    }

    /* Next Review Period (NFS) */
    .nrp-header-date {
        margin-left: 8px;
        padding: 2px 9px;
        border-radius: 20px;
        background: #f1efff;
        color: #5b52e0;
        font-size: 12px;
        font-weight: 600;
    }

    .nrp-current {
        display: flex;
        gap: 14px;
        padding: 14px;
        margin-bottom: 14px;
        border-radius: 12px;
        background: #f7f8ff;
        border: 1px solid #e6e8f5;
    }

    .nrp-current.is-due {
        background: #fff7ec;
        border-color: #f6dfbd;
    }

    .nrp-current-date {
        width: 64px;
        flex-shrink: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 6px 0;
        border-radius: 10px;
        background: #fff;
        border: 1px solid #e6e8f5;
        line-height: 1.1;
    }

    .nrp-month {
        font-size: 11.5px;
        font-weight: 700;
        text-transform: uppercase;
        color: #5b52e0;
    }

    .nrp-day {
        font-size: 22px;
        font-weight: 700;
        color: #1f2937;
    }

    .nrp-year {
        font-size: 11px;
        color: #8a92a3;
    }

    .nrp-current-title {
        font-size: 14px;
        font-weight: 600;
        color: #1f2937;
    }

    .nrp-note {
        margin: 4px 0 6px !important;
        font-size: 13px !important;
        color: #4b5563 !important;
    }

    .nrp-meta {
        font-size: 12px;
        color: #8a92a3;
    }

    .nrp-empty {
        display: flex;
        gap: 8px;
        align-items: flex-start;
        margin: 0 0 14px !important;
        font-size: 13px !important;
        color: #6b7280 !important;
    }

    .nrp-form {
        padding: 14px;
        border-radius: 12px;
        border: 1px dashed #dfe3ec;
    }

    .nrp-form-grid {
        display: grid;
        grid-template-columns: 200px 1fr;
        gap: 12px;
        margin-bottom: 12px;
    }

    .nrp-form .form-control {
        height: 40px;
        font-size: 13px;
        border-radius: 9px;
    }

    .nrp-form .field-error {
        margin-top: 4px;
        font-size: 12px;
        color: #dc3545;
    }

    .nrp-form-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
    }

    .nrp-history {
        margin-top: 16px;
    }

    .nrp-history-title {
        margin-bottom: 6px;
        font-size: 12.5px;
        font-weight: 600;
        color: #6c7280;
        text-transform: uppercase;
        letter-spacing: 0.03em;
    }

    .nrp-row {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 0;
        border-top: 1px solid #f0f1f5;
    }

    .nrp-row-date {
        width: 92px;
        flex-shrink: 0;
        font-size: 13px;
        font-weight: 600;
        color: #1f2937;
    }

    .nrp-row-body {
        flex: 1 1 auto;
        min-width: 0;
    }

    .nrp-row-note {
        font-size: 13px;
        color: #4b5563;
    }

    .nrp-chip {
        flex-shrink: 0;
        padding: 2px 9px;
        border-radius: 20px;
        background: #eef0ff;
        color: #5b52e0;
        font-size: 11.5px;
        font-weight: 600;
        white-space: nowrap;
    }

    .nrp-chip.is-due {
        background: #fff1dc;
        color: #b36200;
    }

    .nrp-chip.is-done {
        background: #e3f5eb;
        color: #1b7f4b;
    }

    .nrp-delete {
        flex-shrink: 0;
        padding: 2px 4px;
        border: none;
        background: none;
        color: #b0b6c3;
        font-size: 17px;
    }

    .nrp-delete:hover {
        color: #dc3545;
    }

    @media (max-width: 575.98px) {
        .nrp-form-grid {
            grid-template-columns: 1fr;
        }
    }

    .lender-calculator-meta {
        font-size: 12px;
        color: #8a92a3;
    }

    .lender-results {
        margin-top: 16px;
        padding-top: 14px;
        border-top: 1px solid #eef0f3;
    }

    .lender-results-title {
        display: flex;
        align-items: center;
        gap: 6px;
        margin-bottom: 10px;
        font-size: 13px;
        font-weight: 600;
        color: #1b7f4b;
    }

    .lender-chips {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .lender-chip {
        padding: 4px 10px;
        border-radius: 20px;
        background: #f1f2f6;
        color: #6c7280;
        font-size: 12.5px;
    }

    .lender-chip.is-eligible {
        background: #e3f5eb;
        color: #1b7f4b;
        font-weight: 500;
    }

    .lender-results-more {
        margin-top: 12px;
    }

    .lender-results-more summary {
        margin-bottom: 8px;
        font-size: 12.5px;
        font-weight: 500;
        color: #8a92a3;
        cursor: pointer;
    }

    .stage-lenders-hint.is-warning {
        color: #a2651d;
    }

    .lender-eligibility-tag {
        margin-left: auto;
        padding: 1px 7px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .stage-lender-option.is-eligible .lender-eligibility-tag {
        background: #e3f5eb;
        color: #1b7f4b;
    }

    .stage-lender-option.is-not-eligible {
        opacity: 0.55;
        cursor: not-allowed;
    }

    .stage-lender-option:has(input:disabled) {
        cursor: not-allowed;
    }

    /* These have their own display - keep the hidden attribute working. */
    .stage-lenders-hint[hidden],
    .lender-calc-link[hidden],
    .lender-eligibility-tag[hidden],
    .logs-count-badge[hidden] {
        display: none !important;
    }

    .stage-lenders-hint {
        display: flex;
        align-items: center;
        gap: 6px;
        margin: 0 0 8px !important;
        font-size: 12.5px !important;
        color: #8a92a3;
    }

    .stage-lender-option.is-not-eligible .lender-eligibility-tag {
        background: #fdecea;
        color: #c62828;
    }

    .stage-lender-option {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        cursor: pointer;
    }

    .stage-lenders-field .field-error {
        margin-top: 4px;
        font-size: 12px;
        color: #dc3545;
    }

    /* Contract section (under Pricing) - document rows reuse the
       Notes & Documents row design, tinted by file type */
    .custom-header .head-left .contract-count {
        overflow: visible;
        font-weight: 600;
    }

    .contract-list .activity-row:first-child {
        padding-top: 0;
    }

    .contract-icon.is-pdf { background: #fdeaea; color: #d33a3a; }
    .contract-icon.is-image { background: #e7f1ff; color: #2264d1; }
    .contract-icon.is-sheet { background: #e2f5e9; color: #1a7a4c; }

    .contract-meta {
        font-size: 12.5px;
        margin: 2px 0 0;
    }

    .contract-meta .activity-user {
        font-weight: 600;
        color: #384153;
    }

    .contract-upload {
        margin-top: 18px;
        padding-top: 16px;
        border-top: 1px solid #eef0f3;
    }

    .contract-upload-hint {
        margin: 8px 0 0;
        font-size: 12px;
        color: #8a92a3;
    }

    .contract-chosen {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 10px;
    }

    .contract-chosen .activity-file-chip {
        margin-top: 0;
    }

    #contractError {
        margin: 10px 0 0;
        font-size: 12px;
        color: #c62828;
    }

    .contract-upload .ls2-reminders-actions {
        margin-top: 14px;
    }

    /* Applicant & Address Details (NFS) */
    .applicant-block {
        padding: 14px 0;
        border-bottom: 1px solid #eef0f3;
    }

    .applicant-block:first-child { padding-top: 0; }
    .applicant-block:last-child { border-bottom: 0; padding-bottom: 0; }

    .applicant-block-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 10px;
    }

    .applicant-eyebrow {
        display: block;
        font-size: 11.5px;
        font-weight: 600;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        color: #8a92a3;
    }

    .applicant-history-chip {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        background: #fdf3e6;
        color: #b45f06;
    }

    .applicant-history-chip.is-complete { background: #e2f5e9; color: #1a7a4c; }

    .applicant-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
        gap: 10px 16px;
        margin-bottom: 12px;
        font-size: 13.5px;
    }

    .applicant-grid .label {
        display: block;
        font-size: 12px;
        color: #8a92a3;
    }

    .applicant-grid .value {
        color: #384153;
        font-weight: 500;
        word-break: break-word;
    }

    .applicant-address-table {
        width: 100%;
        font-size: 13px;
        border-collapse: collapse;
    }

    .applicant-address-table th {
        padding: 6px 8px;
        font-size: 12px;
        font-weight: 600;
        color: #8a92a3;
        background: #f7f8fa;
        text-align: left;
    }

    .applicant-address-table td {
        padding: 8px;
        border-bottom: 1px solid #f1f2f5;
        vertical-align: top;
        color: #384153;
    }

    .applicant-address-table td:nth-child(2),
    .applicant-address-table td:nth-child(3) { white-space: nowrap; }

    .applicant-address-tag {
        display: inline-block;
        margin-right: 6px;
        padding: 1px 7px;
        border-radius: 6px;
        font-size: 11px;
        font-weight: 600;
        background: #eef0fb;
        color: #5b52e0;
    }

    /* Editor */
    .applicants-modal { max-width: 820px; }

    .applicant-editor-person {
        margin-bottom: 16px;
        padding: 14px;
        border: 1px solid #e6e8ee;
        border-radius: 10px;
    }

    .applicant-editor-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 10px;
    }

    .applicant-editor-head strong { font-size: 14px; }

    .applicant-editor-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 10px 14px;
        margin-bottom: 10px;
    }

    .applicant-editor-address {
        display: grid;
        grid-template-columns: 1fr 170px auto;
        gap: 10px;
        align-items: start;
        margin-bottom: 10px;
    }

    @media (max-width: 600px) {
        .applicant-editor-address { grid-template-columns: 1fr; }
    }

    .applicant-remove-btn {
        border: 0;
        background: none;
        color: #c62828;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }

    .applicant-remove-btn.is-icon { margin-top: 26px; font-size: 18px; }

    .applicant-coverage {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        font-size: 12.5px;
        font-weight: 600;
        color: #b45f06;
    }

    .applicant-coverage.is-complete { color: #1a7a4c; }

    .applicant-field-error {
        display: block;
        margin-top: 3px;
        font-size: 12px;
        color: #c62828;
    }

    .applicant-add-person { margin-bottom: 6px; }

    /* Voice Log (NFS) - recording rows with an in-page player; the
       upload area reuses the Contract section's styles. */
    .voice-log-list .activity-row:first-child {
        padding-top: 0;
    }

    .voice-log-icon { background: #f1eafd; color: #7b3fd1; }

    .voice-log-player {
        display: block;
        width: 100%;
        max-width: 420px;
        height: 36px;
        margin-top: 8px;
    }

    #voiceLogError {
        margin: 10px 0 0;
        font-size: 12px;
        color: #c62828;
    }

    #assignAmError,
    #stageError {
        margin: -4px 0 10px;
        font-size: 12px;
        color: #c62828;
    }

    /* Reminder rows - the details (Date & Time / Created By / Note)
       show directly here using the same detail-row pattern as every
       other information card on this page - no separate "View"
       step. Only Edit/Delete are interactive. */
    .reminder-item {
        border: 1px solid #eef0f3;
        border-radius: 10px;
        padding: 6px 15px;
        margin-bottom: 10px;
        background: #fff;
    }

    .reminder-item:last-child {
        margin-bottom: 0;
    }

    .reminder-item .reminder-details {
        flex: 1 1 auto;
        min-width: 0;
    }

    /* Pricing History list rows - visually identical to .reminder-item
       above, but its own class rather than reusing that name, since
       this is a different feature (Pricing) than Reminders. */
    .pricing-history-item {
        border: 1px solid #eef0f3;
        border-radius: 10px;
        padding: 6px 15px;
        margin-bottom: 10px;
        background: #fff;
    }

    .pricing-history-item:last-child {
        margin-bottom: 0;
    }

    .pricing-history-item .pricing-history-details {
        flex: 1 1 auto;
        min-width: 0;
    }

    /* Yellow "you have a reminder" banner near the header - reuses
       the exact same amber tokens as .status-progress, not a new
       color. Hidden by default; shown by JS only when this lead
       actually has at least one reminder. */
    .ls2-reminder-banner {
        display: none;
        align-items: center;
        gap: 10px;
        background: #fff3cd;
        color: #8a6d00;
        border-radius: 10px;
        padding: 10px 16px;
        font-size: 13px;
        font-weight: 500;
        margin-bottom: 16px;
        flex-wrap: wrap;
    }

    .ls2-reminder-banner.show {
        display: flex;
    }

    .ls2-reminder-banner i {
        font-size: 17px;
        flex-shrink: 0;
    }

    .ls2-reminder-banner span {
        flex: 1 1 auto;
    }

    .ls2-reminder-banner button {
        border: none;
        background: rgba(138, 109, 0, 0.12);
        color: #8a6d00;
        font-size: 12.5px;
        font-weight: 600;
        padding: 6px 14px;
        border-radius: 8px;
        flex-shrink: 0;
        transition: background 0.12s ease;
    }

    .ls2-reminder-banner button:hover {
        background: rgba(138, 109, 0, 0.2);
    }

    /* Additional Note row inside Company Information - same
       detail-row markup as the rest of that card, just needs
       pre-line wrapping since the source field is a free-text area. */
    .detail-row .value.notes-value {
        white-space: pre-line;
    }

    /* ==========================================================
       Notes & Documents - shared composer + two feed lists, both
       rendered from the same LeadActivity payload.
       ========================================================== */
    .feed-composer {
        margin-bottom: 22px;
    }

    /* Choose-file control - one joined control (readonly filename +
       Browse), not two separate boxes with a gap between them.
       Clicking anywhere in it - the text area or the button -
       triggers the hidden native file input. */
    .file-upload-field {
        display: flex;
        align-items: stretch;
        border: 1px solid #e2e5eb;
        border-radius: 8px;
        overflow: hidden;
        cursor: pointer;
        transition: border-color 0.12s ease, box-shadow 0.12s ease;
    }

    .file-upload-field:hover,
    .file-upload-field:focus-within {
        border-color: #6c63ff;
        box-shadow: 0 0 0 3px rgba(108, 99, 255, 0.12);
    }

    .file-upload-field .file-upload-default {
        position: absolute;
        width: 1px;
        height: 1px;
        opacity: 0;
        overflow: hidden;
    }

    .file-upload-field .file-upload-info {
        flex: 1 1 auto;
        min-width: 0;
        border: none;
        background: #fff;
        color: #8a92a3;
        font-size: 13.5px;
        padding: 10px 12px;
        cursor: pointer;
    }

    .file-upload-field .file-upload-info:focus {
        outline: none;
    }

    .file-upload-field .file-upload-info.has-file {
        color: #384153;
    }

    .file-upload-field .file-upload-browse {
        flex: 0 0 auto;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        border: none;
        border-left: 1px solid #e2e5eb;
        background: #f4f5f8;
        color: #5b52e0;
        font-size: 13px;
        font-weight: 500;
        padding: 10px 16px;
        white-space: nowrap;
        transition: background 0.12s ease;
    }

    .file-upload-field .file-upload-browse:hover {
        background: #eef0ff;
    }

    .feed-section + .feed-section {
        margin-top: 22px;
        padding-top: 18px;
        border-top: 1px solid #eef0f3;
    }

    /* Document Type badge on a Notes & Documents entry. */
    .document-type-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        margin-left: 6px;
        padding: 1px 9px;
        border-radius: 10px;
        font-size: 11px;
        font-weight: 600;
        background: #eef1fb;
        color: #3a4a8c;
    }

    .composer-hint {
        margin: 4px 0 0;
        font-size: 12.5px;
        color: #8a92a3;
    }

    .feed-heading {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 700;
        color: #1a1f2b;
        margin-bottom: 10px;
    }

    .feed-heading i {
        color: #6c63ff;
        font-size: 16px;
    }

    .feed-count {
        margin-left: auto;
        font-size: 11.5px;
        font-weight: 600;
        color: #8a92a3;
        background: #f4f5f8;
        padding: 2px 9px;
        border-radius: 20px;
    }

    .activity-row {
        display: flex;
        gap: 12px;
        align-items: flex-start;
        padding: 12px 0;
        border-bottom: 1px solid #f4f5f8;
    }

    .activity-row:last-child {
        border-bottom: none;
    }

    .activity-row-main {
        flex: 1;
        min-width: 0;
    }

    .activity-meta {
        font-size: 14px;
        color: #8a92a3;
        margin-bottom: 4px;
        display: flex;
        align-items: center;
        gap: 6px;
        flex-wrap: wrap;
    }

    .activity-user {
        font-weight: 600;
        color: #020202;
    }

    .activity-dot {
        color: #d7dae0;
    }

    .activity-content {
        font-size: 13.5px;
        color: #384153;
        line-height: 1.55;
        word-break: break-word;
    }

    .activity-file-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        margin-top: 8px;
        font-size: 12.5px;
        color: #5b52e0;
        background: #eef0ff;
        padding: 5px 11px;
        border-radius: 8px;
        text-decoration: none;
    }

    .activity-file-chip:hover {
        background: #e1e3ff;
        color: #4a43d1;
    }

    .document-row {
        align-items: center;
    }

    .document-icon {
        width: 36px;
        height: 36px;
        border-radius: 9px;
        background: #d4f4e2;
        color: #1a7a4c;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 17px;
        flex-shrink: 0;
    }

    .document-name {
        font-size: 13.5px;
        font-weight: 600;
        color: #384153;
        text-decoration: none;
        display: inline-block;
        word-break: break-word;
    }

    .document-name:hover {
        color: #5b52e0;
    }

    .activity-actions {
        display: flex;
        gap: 4px;
        flex-shrink: 0;
    }

    /* Same edit/remove icon-button design as leads/index2.blade.php
       (.action-btns .btn-edit / .btn-remove) - persistently tinted,
       not just colored on hover - reused here for Notes, Documents
       and Reminders alike. */
    .activity-action-btn {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        border: none;
        background: #eef0ff;
        color: #5b52e0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
        transition: transform 0.12s ease, box-shadow 0.12s ease;
    }

    .activity-action-btn.activity-action-danger {
        background: #fdeaea;
        color: #d33a3a;
    }

    .activity-action-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(26, 31, 43, 0.14);
    }

    .feed-empty {
        text-align: center;
        color: #8a92a3;
        font-size: 13px;
        padding: 20px 0;
    }

    /* Notes & Documents - one combined list, internal scroll so a
       lead with many entries doesn't inflate the whole page (same
       idea as the Logs console, just light-themed for this card). */
    #activityFeed {
        max-height: 420px;
        overflow-y: auto;
        padding-right: 4px;
    }

    #activityFeed::-webkit-scrollbar {
        width: 6px;
    }

    #activityFeed::-webkit-scrollbar-thumb {
        background: #e2e5eb;
        border-radius: 6px;
    }

    /* ==========================================================
       Lead Logs - compact "console" style audit feed. Genuinely
       reflects the existing lead_logs data (action/module/user/
       timestamp) - not a claim of live/real-time updates, just a
       denser, more scannable presentation for a list that can
       reasonably reach 100+ rows.
       ========================================================== */
    .logs-count-badge {
        font-size: 11.5px;
        font-weight: 600;
        color: #6c7280;
        background: #f4f5f8;
        padding: 3px 10px;
        border-radius: 20px;
    }

    .logs-live-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #34c777;
        flex-shrink: 0;
    }

    .logs-console {
        background: #1a1f2b;
        padding: 4px 4px;
        max-height: 400px;
        overflow-y: auto;
        border-radius: 0 0 14px 14px;
    }

    /* Inside the Logs modal there's no card chrome below it to
       protect, so it can use more of the available height. */
    .logs-console-modal {
        max-height: 60vh;
    }

    .logs-console::-webkit-scrollbar {
        width: 8px;
    }

    .logs-console::-webkit-scrollbar-thumb {
        background: #333a4d;
        border-radius: 8px;
    }

    .log-row {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        padding: 10px 16px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        flex-wrap: wrap;
    }

    .log-row:last-child {
        border-bottom: none;
    }

    .log-row-time {
        display: flex;
        flex-direction: column;
        gap: 1px;
        font-family: 'SFMono-Regular', Consolas, 'Courier New', monospace;
        flex-shrink: 0;
        min-width: 92px;
    }

    .log-date {
        font-size: 10.5px;
        color: #c8cbd4;
    }

    .log-time {
        font-size: 11.5px;
        color: #c8cbd4;
    }

    .log-badge {
        flex-shrink: 0;
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 0.4px;
        padding: 3px 8px;
        border-radius: 5px;
        align-self: flex-start;
        margin-top: 1px;
        white-space: nowrap;
    }

    .log-badge-create { background: rgba(26, 122, 76, .28); color: #7fe3ab; }
    .log-badge-update { background: rgba(91, 82, 224, .3); color: #a7a1ff; }
    .log-badge-delete { background: rgba(211, 58, 58, .3); color: #ff9d9d; }
    .log-badge-status { background: rgba(224, 168, 0, .25); color: #ffd873; }
    .log-badge-info,
    .log-badge-system { background: rgba(154, 163, 181, .2); color: #aab1c0; }

    .log-row-body {
        flex: 1;
        min-width: 180px;
    }

    .log-row-desc {
        font-size: 12.8px;
        color: #dfe2e8;
        line-height: 1.5;
        word-break: break-word;
        display: flex;
        align-items: flex-start;
        gap: 6px;
    }

    .log-row-desc i {
        font-size: 14px;
        color: #7d84f2;
        margin-top: 1px;
        flex-shrink: 0;
    }

    .log-row-user {
        font-size: 11px;
        color: #6c7280;
        margin-top: 3px;
    }

    .logs-empty {
        text-align: center;
        color: #6c7280;
        font-size: 13px;
        padding: 26px 0;
    }

    .logs-error {
        color: #ff9d9d;
    }

    /* ==========================================================
       Modals (hand-rolled overlay, same behavior as before)
       ========================================================== */
    .reminder-modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 99999;
        background: rgba(26, 31, 43, 0.45);
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    /* SweetAlert2's own container defaults to a much lower z-index
       than our modals above - so a Swal.fire() triggered while a
       reminder/note/lead modal is open was rendering *behind* it
       (invisible, but still open and clickable once the modal in
       front of it closed). Forcing it above 99999 here guarantees
       every confirm dialog / toast always shows on top, regardless
       of which of our own modals is currently open. */
    .swal2-container {
        z-index: 100000 !important;
    }

    .reminder-modal-overlay.show {
        display: flex;
    }

    .reminder-modal-box {
        width: 100%;
        max-width: 480px;
        max-height: 90vh;
        overflow-y: auto;
        overscroll-behavior: contain;
        background: #fff;
        border-radius: 14px;
        box-shadow: 0 12px 40px rgba(0,0,0,.18);
    }

    .reminder-modal-box.large {
        max-width: 700px;
    }

    .reminder-modal-header {
        background: #fff;
        color: #1a1f2b;
        padding: 22px 24px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid #eef0f3;
    }

    .reminder-modal-header h5 {
        margin: 0;
        font-size: 17px;
        font-weight: 700;
        color: #1a1f2b;
    }

    .reminder-modal-header .btn-close {
        background: none;
        border: none;
        font-size: 20px;
        line-height: 1;
        color: #a4aab5;
        cursor: pointer;
        padding: 4px;
    }

    .reminder-modal-header .btn-close:hover {
        color: #384153;
    }

    .reminder-modal-body {
        padding: 22px 24px;
    }

    .reminder-modal-body .form-label {
        font-size: 13.5px;
        font-weight: 500;
        color: #384153;
        margin-bottom: 6px;
    }

    .reminder-modal-body .form-control,
    .reminder-modal-body .form-select {
        box-sizing: border-box;
        height: 42px;
        border: 1px solid #e2e5eb;
        border-radius: 8px;
        padding: 0 12px;
        font-size: 13.5px;
        width: 100%;
        background-color: #fff;
    }

    .reminder-modal-body textarea.form-control {
        height: auto;
        padding: 10px 12px;
    }

    .reminder-modal-body .form-control:focus,
    .reminder-modal-body .form-select:focus {
        border-color: #6c63ff;
        box-shadow: 0 0 0 3px rgba(108, 99, 255, 0.14);
        outline: none;
    }

    .reminder-modal-body .form-control:disabled {
        background-color: #f5f6f8;
        color: #7c8494;
    }

    .reminder-modal-body .mb-3 {
        margin-bottom: 20px !important;
    }

    .reminder-modal-footer {
        padding: 16px 24px 22px;
        border-top: none;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }

    .reminder-modal-footer .btn-primary {
        background: #6c63ff;
        border-color: #6c63ff;
        border-radius: 9px;
        padding: 9px 22px;
        font-size: 13.5px;
        font-weight: 500;
    }

    .reminder-modal-footer .btn-primary:hover {
        background: #5b52e8;
        border-color: #5b52e8;
    }

    .reminder-modal-footer .btn-light {
        border-radius: 9px;
        padding: 9px 20px;
        font-size: 13.5px;
        border: 1px solid #e2e5eb;
        background: #fff;
        color: #384153;
    }

    .reminder-modal-footer .btn-danger {
        background: #fdeaea;
        border: none;
        color: #d33a3a;
        border-radius: 9px;
        padding: 9px 20px;
        font-size: 13.5px;
        font-weight: 500;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .reminder-modal-footer .btn-danger:hover {
        background: #fbdada;
    }

    .reminder-modal-body .form-error {
        color: #d33a3a;
        font-size: 12.5px;
        margin-top: 4px;
    }

    /* ==========================================================
       SweetAlert2 - delete confirmation, same soft-alert style
       used on leads/index2.blade.php, reused verbatim here.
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

    .swal-leads-popup.swal2-show {
        animation: swalLeadsPopIn 0.22s ease-out;
    }

    @keyframes swalLeadsPopIn {
        from {
            opacity: 0;
            transform: scale(0.92);
        }
        to {
            opacity: 1;
            transform: scale(1);
        }
    }

    .swal-leads-popup .swal2-html-container {
        margin: 0 !important;
    }

    .swal-leads-popup .swal2-actions {
        margin-top: 22px !important;
        gap: 10px;
    }

    .swal-btn-danger {
        background: #d33a3a !important;
        color: #fff !important;
        font-size: 13.5px !important;
        font-weight: 500 !important;
        padding: 9px 20px !important;
        border-radius: 9px !important;
        box-shadow: none !important;
    }

    .swal-btn-danger:hover {
        background: #b92e2e !important;
    }

    .swal-btn-cancel {
        background: #fff !important;
        color: #6c7280 !important;
        border: 1px solid #e2e5eb !important;
        font-size: 13.5px !important;
        font-weight: 500 !important;
        padding: 9px 20px !important;
        border-radius: 9px !important;
        box-shadow: none !important;
    }

    .swal-btn-cancel:hover {
        background: #f4f5f7 !important;
    }

    /* Soft-alert tones for non-destructive confirmations (Start
       Process, Reassign) - same popup, title, text and button shape as
       the delete confirmation above, only the icon / confirm colours
       change (matching .ls2-btn-soft-primary and the orange
       "Sent Back" accent used elsewhere on this page). */
    .swal-delete-icon.tone-primary { background: #eef0ff; color: #5b52e0; }
    .swal-delete-icon.tone-warning { background: #fdeede; color: #e07b00; }

    .swal-btn-primary,
    .swal-btn-warning {
        color: #fff !important;
        font-size: 13.5px !important;
        font-weight: 500 !important;
        padding: 9px 20px !important;
        border-radius: 9px !important;
        box-shadow: none !important;
    }

    .swal-btn-primary { background: #5b52e0 !important; }
    .swal-btn-primary:hover { background: #4a43d1 !important; }
    .swal-btn-warning { background: #e07b00 !important; }
    .swal-btn-warning:hover { background: #c46c00 !important; }

    /* ==========================================================
       Pricing modal - its own namespace (.pricing-modal-*), not
       .reminder-modal-* - Reminders/Notes/Logs already use that name
       for their own modals, and Pricing is a different feature, so it
       gets independent classes rather than reusing theirs. Visually
       matches that same rounded/purple look on purpose, built as its
       own copy so a future change to either one can't accidentally
       break the other.
       ========================================================== */

    .pricing-modal-overlay {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 99999;
        background: rgba(26, 31, 43, 0.45);
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .pricing-modal-overlay.show {
        display: flex;
    }

    /* Fixed header + fixed footer, only the body scrolls: the box
       itself is a flex column capped at 90vh, header/footer are
       flex: 0 0 auto (never shrink, never scroll), and
       .pricing-modal-body is the one flexible item that grows to
       fill whatever's left and scrolls internally once content
       overflows it. The Add/Edit forms wrap body+footer in a <form>,
       so that also needs to be a flex column (.pricing-modal-box
       form below) for the same split to reach through it; the
       History modal has no <form>, so .pricing-modal-body there is
       a direct flex child of the box instead - the same rule covers
       both. */
    .pricing-modal-box {
        width: 100%;
        max-width: 480px;
        max-height: 90vh;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        background: #fff;
        border-radius: 14px;
        box-shadow: 0 12px 40px rgba(0,0,0,.18);
    }

    .pricing-modal-box.large {
        max-width: 700px;
    }

    /* Pricing History - floating, draggable panel (see
       initPricingHistoryDrag()). The layer itself lets clicks and
       scrolling through to the page; only the panel catches them. Just
       below the other lead modals (99999), so the View modal opened
       from it still comes up on top. */
    .pricing-float-panel {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 99990;
        pointer-events: none;
    }

    .pricing-float-panel.show {
        display: block;
    }

    .pricing-float-panel .pricing-modal-box {
        position: absolute;
        width: calc(100vw - 32px);
        max-height: 80vh;
        pointer-events: auto;
        box-shadow: 0 18px 50px rgba(15, 23, 42, .28), 0 0 0 1px rgba(15, 23, 42, .06);
    }

    .pricing-float-handle {
        cursor: move;
        user-select: none;
        touch-action: none;
    }

    .pricing-float-handle h5 .mdi-drag {
        color: #a4aab5;
        margin-right: 2px;
    }

    /* Price difference vs the record before it (Pricing History) */
    .pricing-diff {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .pricing-diff.is-saving { background: #e9f8ef; color: #1a7f4b; }
    .pricing-diff.is-increase { background: #fdecec; color: #c62f2f; }
    .pricing-diff.is-same { background: #f3f4f8; color: #6b7285; }

    .pricing-float-panel.is-dragging .pricing-modal-box {
        box-shadow: 0 24px 60px rgba(15, 23, 42, .34), 0 0 0 1px rgba(108, 99, 255, .35);
    }

    .pricing-modal-box form {
        display: flex;
        flex-direction: column;
        flex: 1 1 auto;
        min-height: 0;
    }

    .pricing-modal-header {
        flex: 0 0 auto;
        background: #fff;
        color: #1a1f2b;
        padding: 22px 24px 18px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 1px solid #eef0f3;
    }

    .pricing-modal-header h5 {
        margin: 0;
        font-size: 17px;
        font-weight: 700;
        color: #1a1f2b;
    }

    .pricing-modal-header .btn-close {
        background: none;
        border: none;
        font-size: 20px;
        line-height: 1;
        color: #a4aab5;
        cursor: pointer;
        padding: 4px;
    }

    .pricing-modal-header .btn-close:hover {
        color: #384153;
    }

    .pricing-modal-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        overscroll-behavior: contain;
        padding: 22px 24px;
    }

    .pricing-modal-body label {
        font-size: 13.5px;
        font-weight: 500;
        color: #384153;
    }

    .pricing-modal-body .form-control,
    .pricing-modal-body .form-select {
        box-sizing: border-box;
        height: 42px;
        border: 1px solid #e2e5eb;
        border-radius: 8px;
        padding: 0 12px;
        font-size: 13.5px;
        width: 100%;
        background-color: #fff;
    }

    .pricing-modal-body .form-control:focus,
    .pricing-modal-body .form-select:focus {
        border-color: #6c63ff;
        box-shadow: 0 0 0 3px rgba(108, 99, 255, 0.14);
        outline: none;
    }

    .pricing-modal-body .form-control:disabled {
        background-color: #f5f6f8;
        color: #7c8494;
    }

    .pricing-modal-body .form-control.is-invalid,
    .pricing-modal-body .form-select.is-invalid,
    .pricing-modal-body .select2-selection--single.is-invalid {
        border-color: #d33a3a;
    }

    .pricing-modal-body .invalid-feedback {
        color: #d33a3a;
        font-size: 12px;
    }

    .pricing-modal-footer {
        flex: 0 0 auto;
        padding: 16px 24px 22px;
        border-top: 1px solid #eef0f3;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }

    .pricing-modal-footer .btn-primary {
        background: #6c63ff;
        border-color: #6c63ff;
        border-radius: 9px;
        padding: 9px 22px;
        font-size: 13.5px;
        font-weight: 500;
    }

    .pricing-modal-footer .btn-primary:hover {
        background: #5b52e8;
        border-color: #5b52e8;
    }

    .pricing-modal-footer .btn-light {
        border-radius: 9px;
        padding: 9px 20px;
        font-size: 13.5px;
        border: 1px solid #e2e5eb;
        background: #fff;
        color: #384153;
    }

    .pricing-modal-body .form-error {
        color: #d33a3a;
        font-size: 12.5px;
        margin-top: 4px;
    }

    /* Select2 reskinned to match the .form-control boxes above -
       same height, border, radius, purple focus ring - instead of
       the library's generic default look, so it reads as "one of
       these fields" rather than a different kind of control.
       Deliberately NOT display:flex on the outer box: Select2's own
       base CSS already makes .select2-selection__rendered a
       full-width block, which is what lets its clear ("x") button's
       float:right land at the true right edge of the box instead of
       immediately next to the selected text. */
    .pricing-modal-body .select2-container--default .select2-selection--single {
        box-sizing: border-box;
        height: 42px;
        border: 1px solid #e2e5eb;
        border-radius: 8px;
        padding: 0;
    }

    .pricing-modal-body .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 40px;
        padding-left: 12px;
        padding-right: 34px;
        font-size: 13.5px;
        color: #1a1f2b;
    }

    .pricing-modal-body .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #a4aab5;
    }

    .pricing-modal-body .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 40px;
        right: 8px;
    }

    .pricing-modal-body .select2-container--default .select2-selection--single .select2-selection__clear {
        margin: 8px 30px 0px 0px;
        color: #a4aab5;
        font-size: 15px;
    }

    .pricing-modal-body .select2-container--default .select2-selection--single .select2-selection__clear:hover {
        color: #384153;
    }

    .pricing-modal-body .select2-container--default.select2-container--open .select2-selection--single,
    .pricing-modal-body .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: #6c63ff;
        box-shadow: 0 0 0 3px rgba(108, 99, 255, 0.14);
    }

    /* Select2's dropdown panel is appended to <body> (dropdownParent),
       as a SIBLING of our modal overlay - so without an explicit
       z-index above the overlay's 99999, the open results list renders
       BEHIND the modal and looks empty/invisible. Same root cause
       already fixed for SweetAlert2 above (.swal2-container). */
    .select2-dropdown {
        z-index: 100000;
    }

    /* Select2's results list scrolls internally (overflow-y: auto,
       from its own base CSS) - overscroll-behavior: contain stops the
       scroll from "chaining" through to whatever's scrollable behind
       it (the modal body, and beyond that the page) once you hit the
       top/bottom of the list, instead of continuing to scroll them. */
    .select2-results__options {
        overscroll-behavior: contain;
    }

    /* Annual Spend is the headline number this whole form exists to
       produce, so it gets its own full-width, visually distinct row
       instead of sitting in a plain input field like the rest. */
    .pricing-annual-spend-summary {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: #f0efff;
        border: 1px solid #d9d7f5;
        border-radius: 10px;
        padding: 14px 16px;
        margin-bottom: 4px;
    }

    .pricing-annual-spend-summary .pricing-annual-spend-label {
        font-size: 13px;
        font-weight: 600;
        color: #384153;
    }

    .pricing-annual-spend-summary .pricing-annual-spend-label small {
        display: block;
        font-weight: 400;
        font-size: 11.5px;
        color: #7c8494;
        margin-top: 2px;
    }

    .pricing-annual-spend-summary .pricing-annual-spend-value {
        font-size: 22px;
        font-weight: 700;
        color: #6c63ff;
        white-space: nowrap;
    }

    /* Total Contract Value - the secondary figure under Annual Spend. */
    .pricing-annual-spend-summary.pricing-contract-value-summary {
        margin-top: 8px;
        background: #fff;
        border-color: #e2e5eb;
    }

    .pricing-contract-value-summary .pricing-annual-spend-value {
        font-size: 18px;
        color: #384153;
    }

    .pricing-calc-breakdown {
        background: #f7f7fc;
        border: 1px solid #e9e8fb;
        border-radius: 10px;
        padding: 14px 16px;
        margin-top: 4px;
    }

    #pricingCalcBreakdown {
        margin-top: 10px;
    }

    /* display: flex (not inline-flex) so each toggle button always
       takes its own row and stacks under the one before it - as
       inline-flex, two of these next to each other (Show More / View
       Calculation) with nothing but a hidden, zero-height div between
       them would sit side by side on the same line instead. */
    .pricing-calc-toggle {
        background: none;
        border: none;
        color: #6c63ff;
        font-size: 12.5px;
        font-weight: 500;
        padding: 6px 0 0;
        cursor: pointer;
        display: flex;
        width: fit-content;
        align-items: center;
        gap: 5px;
    }

    .pricing-calc-toggle:hover {
        text-decoration: underline;
    }

    .pricing-calc-breakdown h6 {
        font-size: 12.5px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .04em;
        color: #6c63ff;
        margin: 0 0 10px;
    }

    .pricing-calc-breakdown .pricing-calc-formula {
        font-size: 12px;
        color: #7c8494;
        margin-bottom: 10px;
        font-family: 'SFMono-Regular', Consolas, monospace;
        white-space: pre-wrap;
        line-height: 1.6;
    }

    .pricing-calc-breakdown .pricing-calc-line {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        font-size: 13px;
        color: #384153;
        padding: 4px 0;
        font-family: 'SFMono-Regular', Consolas, monospace;
    }

    .pricing-calc-breakdown .pricing-calc-line.total {
        border-top: 1px dashed #d9d7f5;
        margin-top: 6px;
        padding-top: 8px;
        font-weight: 700;
        color: #1a1f2b;
        font-family: inherit;
    }

    /* ==========================================================
       Mobile
       ========================================================== */
    @media (max-width: 768px) {
        .ls2-header {
            flex-direction: column;
        }

        .ls2-header-actions {
            width: 100%;
        }

        .ls2-header-actions .ls2-btn-ghost {
            flex: 1 1 auto;
            justify-content: center;
        }

        .label {
            min-width: 140px;
        }

        .logs-console {
            max-height: 320px;
        }

        .log-row {
            padding: 10px 12px;
        }
    }
</style>

@php
    // Badge colour per stored status (see Lead::statusLabels()).
    $statusBadgeClasses = [
        'published' => 'status-complete',
        'assigned' => 'status-assigned',
        'in_progress' => 'status-inprogress',
        'with_account_manager' => 'status-review',
        'sent_back' => 'status-sentback',
        'hold' => 'status-hold',
        'lost' => 'status-lost',
        'closed' => 'status-closed',
    ];

    // Lead Staging stages - one colour per group (Lead::stageGroupSlugs()),
    // plus the few stages that need their own.
    $stageGroupBadges = [
        'lead' => 'status-complete',
        'pricing' => 'status-progress',
        'tender' => 'status-review',
        'closing' => 'status-lost',
        'loa' => 'status-assigned',
        'contracts' => 'status-inprogress',
    ];
    foreach (\App\Models\Lead::stageGroupSlugs() as $stage => $slug) {
        $statusBadgeClasses[$stage] = $stageGroupBadges[$slug];
    }
    foreach (\App\Models\Lead::AE_RETURN_STAGES as $stage) {
        $statusBadgeClasses[$stage] = 'status-sentback';
    }
    $statusBadgeClasses['contract_live'] = 'status-complete';
@endphp

{{-- Full width up to 1200px; 10/12 from there, leaving room on the right. --}}
<div class="row">
    <div class="col-12 col-xl-10 grid-margin">

        {{-- ============================================================
             Page header - identity, status, primary actions
             ============================================================ --}}
        <div class="card custom-card mb-4">
            <div class="card-body">
                <div class="ls2-header">

                    <div class="ls2-header-main">
                        <div class="ls2-eyebrow">
                            <i class="mdi mdi-file-account-outline"></i>
                            Lead Details
                        </div>

                        <div class="ls2-title-row">
                            <h3 class="ls2-title">
                                {{ $lead->company_business_name ?? $lead->customer_name ?? 'Lead #'.$lead->display_id }}
                            </h3>

                            <span
                                class="status-badge {{ $statusBadgeClasses[$lead->status] ?? 'status-progress' }}"
                                id="headerStatusBadge"
                            >{{ $lead->status_label }}</span>

                            @if($lead->mpan_duplicate)
                                <span class="duplicate-mpan-flag" id="duplicateMpanFlag" data-tooltip="Duplicate MPAN - another lead has the same MPAN">D</span>
                            @endif
                        </div>
                    </div>

                    {{-- Edit / Delete permissions --}}
                    @php
                        $user = Auth::user();

                        $isAdmin = $user->isAdminOrAbove();

                        // See LeadPolicy::update() - a draft only by its
                        // creator; once published, everyone who can view
                        // the lead except an Account Executive.
                        $canEdit = $user->can('update', $lead);


                        // See LeadPolicy::delete() - a draft only by its
                        // creator, a published lead only by Admin /
                        // Super Admin.
                        $canDelete = $user->can('delete', $lead);

                        // Pricing: MIS User, Admin, Super Admin can add/
                        // edit/delete (see LeadPricingPolicy); everyone
                        // else who can view the lead sees it read-only.
                        $canManagePricing = $user->can('create', \App\Models\LeadPricing::class);

                        $leadLabel = $lead->company_business_name ?? $lead->customer_name ?? ('Lead #'.$lead->display_id);
                    @endphp

                    <div class="ls2-header-actions button-group">

                        {{-- Edit - icon only, same style/behavior as Delete --}}
                        @if($canEdit)
                            <a
                                href="{{ route('leads.edit', $lead) }}"
                                class="btn ls2-btn-icon-primary"
                                data-tooltip="Edit lead"
                            >
                                <i class="mdi mdi-pencil-box"></i>
                            </a>
                        @endif

                        {{-- Delete - LeadPolicy::delete(), same as the row-level
                             delete button on index.blade.php.
                             Always rendered (not conditionally) so the inline status
                             toggle in Lead Overview can show/hide it live when
                             the status changes, the same way index.blade.php's
                             table re-renders its own delete button on every
                             status update - no page reload needed either way. --}}
                        <button
                            type="button"
                            class="btn ls2-btn-icon-danger"
                            id="deleteLeadBtn"
                            data-id="{{ $lead->id }}"
                            data-label="{{ $leadLabel }}"
                            data-tooltip="Delete lead"
                            @unless($canDelete) style="display:none;" @endunless
                        >
                            <i class="mdi mdi-delete"></i>
                        </button>

                        {{-- Back --}}
                        <a
                            href="{{ route('leads.index') }}"
                            class="btn ls2-btn-ghost"
                        >
                            <i class="mdi mdi-arrow-left"></i>
                            Back
                        </a>

                    </div>

                </div>
            </div>
        </div>

        {{-- Duplicate MPAN - created with an MPAN another lead already had
             (confirmed on Add Lead). Always shown, with a link to each
             lead holding the same MPAN that the viewer can open. --}}
        @if($lead->mpan_duplicate)
            @php
                $duplicateMatches = $lead->duplicateMpanMatches();
            @endphp
            <div class="duplicate-mpan-banner" id="duplicateMpanBanner">
                <span class="duplicate-mpan-flag">D</span>
                <div>
                    <strong>Duplicate MPAN</strong>
                    @forelse($duplicateMatches as $mpan => $holders)
                        <div class="duplicate-mpan-row">
                            MPAN {{ $mpan }} is also on:
                            @foreach($holders as $holder)
                                @can('view', $holder)
                                    <a href="{{ route('leads.show', $holder) }}" target="_blank" rel="noopener">Lead #{{ $holder->display_id }}@if($holder->company_business_name ?? $holder->customer_name) - {{ $holder->company_business_name ?? $holder->customer_name }}@endif</a>@if(!$loop->last), @endif
                                @else
                                    <span>Lead #{{ $holder->display_id }}</span>@if(!$loop->last), @endif
                                @endcan
                            @endforeach
                        </div>
                    @empty
                        <div class="duplicate-mpan-row">No other lead holds this MPAN any more.</div>
                    @endforelse
                </div>
            </div>
        @endif

        {{-- Yellow reminder banner - hidden until JS confirms this lead
             actually has reminders (GET /leads/{lead}/reminders, same
             endpoint the Reminders card already uses). --}}
        @if($canViewReminders)
        <div class="ls2-reminder-banner" id="reminderBanner">
            <i class="mdi mdi-bell-alert-outline"></i>
            <span id="reminderBannerText">You have reminders set for this lead.</span>
            <button type="button" onclick="openRemindersModal()">View</button>
        </div>
        @endif

        {{-- ============================================================
             Body - one column: accordions for Lead Overview (open), the
             lead's own details, Pricing, Contract, Lead Stages, Lead
             Assignment Details and Reminders (collapsed; toggleCard() /
             initAccordions()), then Lead Logs (Admin / Super Admin) and
             Notes & Documents, always visible.
             ============================================================ --}}

        {{-- Lead Overview - the first section, open by default: the
             lead's key facts as label / value rows, laid out in as many
             columns as fit. --}}
        <div class="card custom-card mb-4">

            <div class="card-header custom-header collapsible-header" data-section="overview" data-default-open="true" onclick="toggleCard(this)">
                <div class="head-left">
                    <div class="icon-chip"><i class="mdi mdi-information-outline"></i></div>
                    <span>Lead Overview</span>
                </div>
                <i class="mdi mdi-chevron-down collapse-icon"></i>
            </div>

            <div class="collapsible-body">
                <div class="collapsible-inner">
                    <div class="card-body overview-body">

                        <div class="detail-row">
                            <i class="mdi mdi-package-variant row-icon"></i>
                            <span class="label">Product</span>
                            <span class="value">{{ $lead->product->name ?? '-' }}</span>
                        </div>

                        <div class="detail-row">
                            <i class="mdi mdi-pound-box-outline row-icon"></i>
                            <span class="label">Lead ID</span>
                            <span class="value">#{{ $lead->display_id }}</span>
                        </div>

                        {{-- Single / Multiple Site and how many - see Lead::siteSummary(). --}}
                        @if($siteSummary = $lead->siteSummary())
                            <div class="detail-row">
                                <i class="mdi mdi-domain row-icon"></i>
                                <span class="label">Sites</span>
                                <span class="value" id="overviewSitesValue">
                                    {{ $siteSummary['label'] }}
                                    @if($siteSummary['detail'])
                                        <span class="value-sub">{{ $siteSummary['detail'] }}</span>
                                    @endif
                                </span>
                            </div>
                        @endif

                        <div class="detail-row">
                            <i class="mdi mdi-account-circle-outline row-icon"></i>
                            <span class="label">Created By</span>
                            <span class="value">{{ $lead->creator->name ?? '-' }}</span>
                        </div>

                        @if($lead->lead_date)
                        <div class="detail-row">
                            <i class="mdi mdi-calendar-star row-icon"></i>
                            <span class="label">Lead Date</span>
                            <span class="value">{{ $lead->lead_date->format('d M Y') }}</span>
                        </div>
                        @endif

                        <div class="detail-row">
                            <i class="mdi mdi-calendar-outline row-icon"></i>
                            <span class="label">Created On</span>
                            <span class="value">{{ $lead->created_at?->format('d M Y, h:i A') ?? '-' }}</span>
                        </div>

                        <div class="detail-row">
                            <i class="mdi mdi-update row-icon"></i>
                            <span class="label">Last Updated</span>
                            <span class="value">{{ $lead->updated_at?->format('d M Y, h:i A') ?? '-' }}</span>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        {{-- Company / Customer Contact Information - not for an Account
             Executive (see LeadController::show()). --}}
        @unless($hideFromAe)
        {{-- Company Information --}}
        <div class="card custom-card mb-4">

            <div class="card-header custom-header collapsible-header" data-section="company" onclick="toggleCard(this)">
                <div class="head-left">
                    <div class="icon-chip"><i class="mdi mdi-office-building-outline"></i></div>
                    <span>Company Information</span>
                </div>
                <i class="mdi mdi-chevron-down collapse-icon"></i>
            </div>

            <div class="collapsible-body">
                <div class="collapsible-inner">
                    <div class="card-body">

                        <div class="detail-row">
                            <i class="mdi mdi-office-building row-icon"></i>
                            <span class="label">Company / Business Name:</span>
                            <span class="value">{{ $lead->company_business_name ?? '-' }}</span>
                        </div>

                        <div class="detail-row">
                            <i class="mdi mdi-pound row-icon"></i>
                            <span class="label">Company Number:</span>
                            <span class="value">{{ $lead->company_number ?? '-' }}</span>
                        </div>

                        <div class="detail-row">
                            <i class="mdi mdi-domain row-icon"></i>
                            <span class="label">Company Type:</span>
                            <span class="value">{{ $lead->company_type ?? '-' }}</span>
                        </div>

                        <div class="detail-row">
                            <i class="mdi mdi-briefcase-outline row-icon"></i>
                            <span class="label">Business Type:</span>
                            <span class="value">{{ $lead->business_type ?? '-' }}</span>
                        </div>

                        <div class="detail-row">
                            <i class="mdi mdi-calendar row-icon"></i>
                            <span class="label">Business Start Date:</span>
                            <span class="value">{{ $lead->business_start_date?->format('d M Y') ?? '-' }}</span>
                        </div>

                        <div class="detail-row">
                            <i class="mdi mdi-map-marker row-icon"></i>
                            <span class="label">Registered Address:</span>
                            <span class="value">{{ $lead->business_registered_address ?? '-' }}</span>
                        </div>

                        {{-- Supply Address (formerly Trading Address) - for every
                             product, AU Savers included; older leads only have
                             business_trading_address. --}}
                        <div class="detail-row">
                            <i class="mdi mdi-map-marker-outline row-icon"></i>
                            <span class="label">Supply Address:</span>
                            <span class="value">{{ $lead->supply_address ?: ($lead->business_trading_address ?: '-') }}</span>
                        </div>

                        {{-- Additional Note - lives on the Lead itself
                             ($lead->notes), shown here as part of Company
                             Information rather than as its own section. --}}
                        <div class="detail-row">
                            <i class="mdi mdi-note-text-outline row-icon"></i>
                            <span class="label">Additional Note:</span>
                            <span class="value notes-value">{{ $lead->notes ?? 'No additional notes have been added for this lead.' }}</span>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        {{-- Customer Contact Information --}}
        <div class="card custom-card mb-4">

            <div class="card-header custom-header collapsible-header" data-section="customer" onclick="toggleCard(this)">
                <div class="head-left">
                    <div class="icon-chip"><i class="mdi mdi-account-box-outline"></i></div>
                    <span>Customer Contact Information</span>
                </div>
                <i class="mdi mdi-chevron-down collapse-icon"></i>
            </div>

            <div class="collapsible-body">
                <div class="collapsible-inner">
                    <div class="card-body">

                        <div class="detail-row">
                            <i class="mdi mdi-account row-icon"></i>
                            <span class="label">Customer Name:</span>
                            <span class="value">{{ $lead->customer_name ?? '-' }}</span>
                        </div>

                        <div class="detail-row">
                            <i class="mdi mdi-account-tie row-icon"></i>
                            <span class="label">Contact Person:</span>
                            <span class="value">{{ $lead->contact_person ?? '-' }}</span>
                        </div>

                        <div class="detail-row">
                            <i class="mdi mdi-account row-icon"></i>
                            <span class="label">Date of Birth:</span>
                            <span class="value">{{ $lead->dateOfBirthLabel() }}</span>
                        </div>

                        <div class="detail-row">
                            <i class="mdi mdi-email row-icon"></i>
                            <span class="label">Email:</span>
                            <span class="value">{{ $lead->email ?? '-' }}</span>
                        </div>

                        <div class="detail-row">
                            <i class="mdi mdi-phone row-icon"></i>
                            <span class="label">Phone:</span>
                            <span class="value">{{ $lead->phone_no ? '+44 '.$lead->phone_no : '-' }}</span>
                        </div>

                        <div class="detail-row">
                            <i class="mdi mdi-cellphone row-icon"></i>
                            <span class="label">Mobile:</span>
                            <span class="value">{{ $lead->mobile_no ? '+44 '.$lead->mobile_no : '-' }}</span>
                        </div>

                    </div>
                </div>
            </div>
        </div>
        @endunless

        {{-- Financial Information (NFS / AF4U only) --}}
        @if(in_array(strtolower($lead->product->name ?? ''), ['nfs', 'af4u']))
            <div class="card custom-card mb-4">

                <div class="card-header custom-header collapsible-header" data-section="financial" onclick="toggleCard(this)">
                    <div class="head-left">
                        <div class="icon-chip"><i class="mdi mdi-cash-multiple"></i></div>
                        <span>Financial Information</span>
                    </div>
                    <i class="mdi mdi-chevron-down collapse-icon"></i>
                </div>

                <div class="collapsible-body">
                    <div class="collapsible-inner">
                        <div class="card-body">

                            <div class="detail-row">
                                <i class="mdi mdi-cash-multiple row-icon"></i>
                                <span class="label">Gross Sales:</span>
                                <span class="value">{{ $lead->gross_sales ? '£'.number_format($lead->gross_sales, 2) : '-' }}</span>
                            </div>

                            <div class="detail-row">
                                <i class="mdi mdi-cash row-icon"></i>
                                <span class="label">Funds Required:</span>
                                <span class="value">{{ $lead->funds_required ? '£'.number_format($lead->funds_required, 2) : '-' }}</span>
                            </div>

                            <div class="detail-row">
                                <i class="mdi mdi-calendar-range row-icon"></i>
                                <span class="label">Funds Term (Months):</span>
                                <span class="value">{{ $lead->funds_term_months ?? '-' }}</span>
                            </div>

                            <div class="detail-row">
                                <i class="mdi mdi-home-outline row-icon"></i>
                                <span class="label">Home Owner:</span>
                                <span class="value">{{ $lead->home_owner ?? '-' }}</span>
                            </div>

                            <div class="detail-row">
                                <i class="mdi mdi-file-percent-outline row-icon"></i>
                                <span class="label">VAT Registered:</span>
                                <span class="value">{{ $lead->vat_registered ?? '-' }}</span>
                            </div>

                            <div class="detail-row">
                                <i class="mdi mdi-target row-icon"></i>
                                <span class="label">Loan Purpose:</span>
                                <span class="value">{{ $lead->loan_purpose ?? '-' }}</span>
                            </div>

                            {{-- Only relevant when the loan is for "Other" --}}
                            @if(strcasecmp(trim($lead->loan_purpose ?? ''), 'Other') === 0)
                                <div class="detail-row">
                                    <i class="mdi mdi-text-box-outline row-icon"></i>
                                    <span class="label">Funds Usage Details:</span>
                                    <span class="value">{{ $lead->funds_usage_details ?? '-' }}</span>
                                </div>
                            @endif

                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Applicant & Address Details (NFS) - the main applicant and every
             other owner / director, each with a home owner status and a
             home address history covering the last 3 years. Filled in by
             the Funding Manager while following up with the customer
             (LeadPolicy::viewApplicants() / editApplicants()). --}}
        @if($canViewApplicants)
            @php
                $primaryApplicant = $applicants->firstWhere('is_primary', true);
                $otherApplicants = $applicants->where('is_primary', false)->values();
                // A person's addresses, newest first, each with how long they lived there.
                $addressRows = function ($applicant) {
                    $newer = null;

                    return $applicant->addresses->map(function ($address) use (&$newer) {
                        $row = ['address' => $address, 'period' => \App\Models\LeadApplicant::periodLabel($address->living_since, $newer)];
                        $newer = $address->living_since;

                        return $row;
                    });
                };
            @endphp
            <div class="card custom-card mb-4" id="applicantsCard">

                <div class="card-header custom-header collapsible-header" data-section="applicants" onclick="toggleCard(this)">
                    <div class="head-left">
                        <div class="icon-chip"><i class="mdi mdi-home-account"></i></div>
                        <span>Applicant &amp; Address Details</span>
                        @if($otherApplicants->isNotEmpty())
                            <span class="logs-count-badge contract-count">{{ $applicants->count() }}</span>
                        @endif
                    </div>
                    <div class="header-actions">
                        @if($canEditApplicants)
                            <button type="button" class="stage-history-btn" id="editApplicantsBtn"
                                    onclick="event.stopPropagation(); openApplicantsEditor()">
                                <i class="mdi {{ $applicants->isEmpty() ? 'mdi-plus' : 'mdi-pencil-outline' }}"></i>
                                <span>{{ $applicants->isEmpty() ? 'Add Details' : 'Edit' }}</span>
                            </button>
                        @endif
                        <i class="mdi mdi-chevron-down collapse-icon"></i>
                    </div>
                </div>

                <div class="collapsible-body">
                    <div class="collapsible-inner">
                        <div class="card-body">

                            @if($applicants->isEmpty())
                                <p class="text-muted mb-0">
                                    No applicant &amp; address details yet.
                                    @unless($canEditApplicants)
                                        The {{ $lead->amLabel() }} adds them while following up with the customer.
                                    @endunless
                                </p>
                            @else
                                @foreach($applicants as $applicant)
                                    <div class="applicant-block">
                                        <div class="applicant-block-head">
                                            <div>
                                                <span class="applicant-eyebrow">{{ $applicant->is_primary ? 'Main Applicant' : 'Owner / Director' }}</span>
                                                <strong>{{ $applicant->is_primary ? ($lead->customer_name ?? $lead->contact_person ?? '-') : $applicant->name }}</strong>
                                            </div>
                                            @if($applicant->hasFullHistory())
                                                <span class="applicant-history-chip is-complete"><i class="mdi mdi-check-circle-outline"></i> {{ \App\Models\LeadApplicant::HISTORY_YEARS }}-year address history</span>
                                            @else
                                                <span class="applicant-history-chip"><i class="mdi mdi-alert-outline"></i> Only {{ $applicant->historyLabel() }} of address history</span>
                                            @endif
                                        </div>

                                        <div class="applicant-grid">
                                            <div><span class="label">Date of Birth</span><span class="value">{{ $applicant->is_primary ? $lead->dateOfBirthLabel() : ($applicant->date_of_birth?->format('d M Y') ?? '-') }}</span></div>
                                            <div><span class="label">Email</span><span class="value">{{ ($applicant->is_primary ? $lead->email : $applicant->email) ?: '-' }}</span></div>
                                            @php $mobile = $applicant->is_primary ? ($lead->mobile_no ?: $lead->phone_no) : $applicant->mobile_no; @endphp
                                            <div><span class="label">Mobile</span><span class="value">{{ $mobile ? '+44 ' . $mobile : '-' }}</span></div>
                                            <div><span class="label">Home Owner Status</span><span class="value">{{ $applicant->home_owner_status }}</span></div>
                                        </div>

                                        <table class="applicant-address-table">
                                            <thead>
                                                <tr><th>Home Address</th><th>Living Since</th><th>Period</th></tr>
                                            </thead>
                                            <tbody>
                                                @foreach($addressRows($applicant) as $row)
                                                    <tr>
                                                        <td>
                                                            <span class="applicant-address-tag">{{ $loop->first ? 'Current' : 'Previous' }}</span>
                                                            {!! nl2br(e($row['address']->address)) !!}
                                                        </td>
                                                        <td>{{ $row['address']->living_since->format('d M Y') }}</td>
                                                        <td>{{ $row['period'] }}</td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endforeach
                            @endif

                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Lenders Qualifying Calculator (NFS) - the Funding Manager on the
             lead (and Admin / Super Admin) enter the customer's details to
             find the eligible lenders (LenderEligibilityController). The
             details are saved on the lead; at the Submitted stage only the
             eligible lenders can be picked. --}}
        @if($canViewLenderCalculator)
            @php
                $calcEligible = $lenderEligibility->where('eligible', true)->values();
                $calcNotEligible = $lenderEligibility->where('eligible', false)->values();
            @endphp
            <div class="card custom-card mb-4" id="lenderCalculatorCard">

                <div class="card-header custom-header collapsible-header" data-section="lender-calculator" onclick="toggleCard(this)">
                    <div class="head-left">
                        <div class="icon-chip"><i class="mdi mdi-calculator-variant"></i></div>
                        <span>Lenders Qualifying Calculator</span>
                        <span class="logs-count-badge contract-count" id="lenderCalcBadge" @if(!$lead->hasLenderCalculation()) hidden @endif>{{ $calcEligible->count() }}</span>
                    </div>
                    <i class="mdi mdi-chevron-down collapse-icon"></i>
                </div>

                <div class="collapsible-body">
                    <div class="collapsible-inner">
                        <div class="card-body">

                            <div class="lender-calculator" id="lenderCalculator">
                                <p class="lender-calculator-sub">Enter the customer's details to find the lenders they qualify for. Only eligible lenders can be selected when the lead is moved to <strong>Submitted</strong>.</p>

                                <div class="lender-calculator-grid">
                                    <div class="lender-calc-field">
                                        <span class="lender-calc-label">Limited Company <span class="text-danger">*</span></span>
                                        <div class="lender-calc-toggle" id="calcLimitedCompany" role="radiogroup" aria-label="Limited Company" tabindex="-1">
                                            <label><input type="radio" class="{{ $canUseLenderCalculator ? 'wf-action' : '' }}" name="calcLimitedCompany" value="yes" @checked($lead->calc_limited_company === true) @disabled(!$canUseLenderCalculator) onchange="setFieldError(document.getElementById('calcLimitedCompany'), '')"><span>Yes</span></label>
                                            <label><input type="radio" class="{{ $canUseLenderCalculator ? 'wf-action' : '' }}" name="calcLimitedCompany" value="no" @checked($lead->calc_limited_company === false) @disabled(!$canUseLenderCalculator) onchange="setFieldError(document.getElementById('calcLimitedCompany'), '')"><span>No</span></label>
                                        </div>
                                        <div class="field-error" id="calcLimitedCompanyError" hidden></div>
                                    </div>
                                    <div class="lender-calc-field">
                                        <label class="lender-calc-label" for="calcMonthlyTurnover">Monthly Turnover <span class="text-danger">*</span></label>
                                        <div class="lender-calc-input has-prefix">
                                            <span class="lender-calc-affix">£</span>
                                            <input type="text" id="calcMonthlyTurnover" class="{{ $canUseLenderCalculator ? 'wf-action' : '' }}" inputmode="decimal" autocomplete="off" placeholder="0"
                                                   value="{{ $lead->calc_monthly_turnover !== null ? rtrim(rtrim(number_format((float) $lead->calc_monthly_turnover, 2), '0'), '.') : '' }}"
                                                   @disabled(!$canUseLenderCalculator) oninput="setFieldError(this, ''); formatMoneyInput(this)">
                                        </div>
                                        <div class="field-error" id="calcMonthlyTurnoverError" hidden></div>
                                    </div>
                                    <div class="lender-calc-field">
                                        <span class="lender-calc-label">Homeowner <span class="text-danger">*</span></span>
                                        <div class="lender-calc-toggle" id="calcHomeowner" role="radiogroup" aria-label="Homeowner" tabindex="-1">
                                            <label><input type="radio" class="{{ $canUseLenderCalculator ? 'wf-action' : '' }}" name="calcHomeowner" value="yes" @checked($lead->calc_homeowner === true) @disabled(!$canUseLenderCalculator) onchange="setFieldError(document.getElementById('calcHomeowner'), '')"><span>Yes</span></label>
                                            <label><input type="radio" class="{{ $canUseLenderCalculator ? 'wf-action' : '' }}" name="calcHomeowner" value="no" @checked($lead->calc_homeowner === false) @disabled(!$canUseLenderCalculator) onchange="setFieldError(document.getElementById('calcHomeowner'), '')"><span>No</span></label>
                                        </div>
                                        <div class="field-error" id="calcHomeownerError" hidden></div>
                                    </div>
                                    <div class="lender-calc-field">
                                        <label class="lender-calc-label" for="calcTradingMonths">Trading Months <span class="text-danger">*</span></label>
                                        <div class="lender-calc-input has-suffix">
                                            <input type="number" id="calcTradingMonths" class="{{ $canUseLenderCalculator ? 'wf-action' : '' }}" min="0" step="1" placeholder="0"
                                                   value="{{ $lead->calc_trading_months }}" @disabled(!$canUseLenderCalculator) oninput="setFieldError(this, '')">
                                            <span class="lender-calc-affix">months</span>
                                        </div>
                                        <div class="field-error" id="calcTradingMonthsError" hidden></div>
                                    </div>
                                </div>

                                <div class="lender-calculator-actions">
                                    <div class="lender-calculator-summary" id="lenderCalcSummary">
                                        @if($lead->hasLenderCalculation())
                                            <span class="lender-calculator-result {{ $calcEligible->isEmpty() ? 'is-none' : '' }}">
                                                <i class="mdi {{ $calcEligible->isEmpty() ? 'mdi-alert-circle-outline' : 'mdi-check-circle-outline' }}"></i>
                                                {{ $calcEligible->isEmpty() ? 'No lenders match these details.' : $calcEligible->count() . ' of ' . $lenderEligibility->count() . ' lenders are eligible.' }}
                                            </span>
                                            <span class="lender-calculator-meta">Checked by {{ $lead->calculatorCheckedBy?->name ?? '-' }} &middot; {{ $lead->calc_checked_at->format('d M Y, h:i A') }}</span>
                                        @else
                                            <span class="lender-calculator-meta">Not checked yet.</span>
                                        @endif
                                    </div>
                                    @if($canUseLenderCalculator)
                                        <button type="button" class="lender-calc-btn wf-action" id="lenderCalcBtn" onclick="checkEligibleLenders()">
                                            <i class="mdi mdi-magnify"></i>
                                            <span>{{ $lead->hasLenderCalculation() ? 'Check Again' : 'Check Eligible Lenders' }}</span>
                                        </button>
                                    @endif
                                </div>
                                <div class="field-error" id="lenderCalcError" hidden></div>
                            </div>

                            {{-- Filled in place by renderLenderResults() after a check - no page reload. --}}
                            <div id="lenderResultsWrap">
                                @if($lead->hasLenderCalculation())
                                    <div class="lender-results" id="lenderResults">
                                        <div class="lender-results-title is-eligible"><i class="mdi mdi-check-decagram"></i> Eligible Lenders ({{ $calcEligible->count() }})</div>
                                        @if($calcEligible->isEmpty())
                                            <p class="text-muted mb-0">None.</p>
                                        @else
                                            <div class="lender-chips">
                                                @foreach($calcEligible as $row)
                                                    <span class="lender-chip is-eligible">{{ $row['lender']->name }}</span>
                                                @endforeach
                                            </div>
                                        @endif

                                        @if($calcNotEligible->isNotEmpty())
                                            <details class="lender-results-more">
                                                <summary>Not eligible ({{ $calcNotEligible->count() }})</summary>
                                                <div class="lender-chips">
                                                    @foreach($calcNotEligible as $row)
                                                        <span class="lender-chip">{{ $row['lender']->name }}</span>
                                                    @endforeach
                                                </div>
                                            </details>
                                        @endif
                                    </div>
                                @endif
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Next Review Period (NFS) - when the business doesn't qualify or
             the funding doesn't go through, the user sets the date to look
             at the lead again. On that date they're reminded in the portal
             and by email (NextReviewReminderService). --}}
        @if($canViewNextReviews)
            @php
                $upcomingReview = $nextReviews->filter(fn ($review) => !$review->isPast())->sortBy('review_date')->first();
            @endphp
            <div class="card custom-card mb-4" id="nextReviewCard">

                <div class="card-header custom-header collapsible-header" data-section="next-review" onclick="toggleCard(this)">
                    <div class="head-left">
                        <div class="icon-chip"><i class="mdi mdi-calendar-clock"></i></div>
                        <span>Next Review Period</span>
                        @if($upcomingReview)
                            <span class="nrp-header-date">{{ $upcomingReview->review_date->format('d M Y') }}</span>
                        @endif
                    </div>
                    <i class="mdi mdi-chevron-down collapse-icon"></i>
                </div>

                <div class="collapsible-body">
                    <div class="collapsible-inner">
                        <div class="card-body">

                            @if($upcomingReview)
                                <div class="nrp-current {{ $upcomingReview->isDueToday() ? 'is-due' : '' }}">
                                    <div class="nrp-current-date">
                                        <span class="nrp-month">{{ $upcomingReview->review_date->format('M') }}</span>
                                        <span class="nrp-day">{{ $upcomingReview->review_date->format('d') }}</span>
                                        <span class="nrp-year">{{ $upcomingReview->review_date->format('Y') }}</span>
                                    </div>
                                    <div class="nrp-current-body">
                                        <div class="nrp-current-title">
                                            {{ $upcomingReview->isDueToday() ? 'Due for review today' : 'Next review in ' . now()->startOfDay()->diffForHumans($upcomingReview->review_date, ['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE, 'parts' => 2]) }}
                                        </div>
                                        @if($upcomingReview->note)
                                            <p class="nrp-note">{!! nl2br(e($upcomingReview->note)) !!}</p>
                                        @endif
                                        <span class="nrp-meta">Set by {{ $upcomingReview->creator?->name ?? '-' }} &middot; {{ $upcomingReview->created_at->format('d M Y, h:i A') }} &middot; a reminder and email go to them on the day</span>
                                    </div>
                                </div>
                            @else
                                <p class="nrp-empty"><i class="mdi mdi-calendar-blank-outline"></i> No upcoming review. If the business doesn't qualify or the funding doesn't go through, set the date to review the lead again.</p>
                            @endif

                            @if($canAddNextReview)
                                <div class="nrp-form">
                                    <div class="nrp-form-grid">
                                        <div>
                                            <label class="lender-calc-label" for="nextReviewDate">Next Review Date <span class="text-danger">*</span></label>
                                            <input type="date" id="nextReviewDate" class="form-control wf-action" min="{{ now()->toDateString() }}" oninput="setFieldError(this, '')">
                                            <div class="field-error" id="nextReviewDateError" hidden></div>
                                        </div>
                                        <div>
                                            <label class="lender-calc-label" for="nextReviewNote">Reason / Note</label>
                                            <input type="text" id="nextReviewNote" class="form-control wf-action" maxlength="2000" placeholder="e.g. Funding Circle declined - reapply in 6 months" oninput="setFieldError(this, '')">
                                            <div class="field-error" id="nextReviewNoteError" hidden></div>
                                        </div>
                                    </div>
                                    <div class="nrp-form-actions">
                                        <span class="nrp-meta"><i class="mdi mdi-bell-ring-outline"></i> You'll get a reminder and an email on that day.</span>
                                        <button type="button" class="lender-calc-btn wf-action" id="nextReviewBtn" onclick="addNextReview()">
                                            <i class="mdi mdi-calendar-plus"></i>
                                            <span>Set Next Review</span>
                                        </button>
                                    </div>
                                    <div class="field-error" id="nextReviewError" hidden></div>
                                </div>
                            @endif

                            @if($nextReviews->isNotEmpty())
                                <div class="nrp-history">
                                    <div class="nrp-history-title">History</div>
                                    @foreach($nextReviews as $review)
                                        <div class="nrp-row">
                                            <div class="nrp-row-date">{{ $review->review_date->format('d M Y') }}</div>
                                            <div class="nrp-row-body">
                                                @if($review->note)<div class="nrp-row-note">{{ $review->note }}</div>@endif
                                                <span class="nrp-meta">{{ $review->creator?->name ?? '-' }} &middot; {{ $review->created_at->format('d M Y') }}</span>
                                            </div>
                                            @if($review->reminded_at)
                                                <span class="nrp-chip is-done"><i class="mdi mdi-check-all"></i> Reminded</span>
                                            @elseif($review->isDueToday())
                                                <span class="nrp-chip is-due">Due today</span>
                                            @else
                                                <span class="nrp-chip">Upcoming</span>
                                            @endif
                                            @can('deleteNextReview', [$lead, $review])
                                                <button type="button" class="nrp-delete wf-action" title="Remove" aria-label="Remove"
                                                        onclick="deleteNextReview({{ $review->id }}, @js($review->review_date->format('d M Y')), this)">
                                                    <i class="mdi mdi-delete-outline"></i>
                                                </button>
                                            @endcan
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Utility / Supply Information (AU Savers only) - not for an
             Account Executive. --}}
        @if($lead->isAuSavers() && !$hideFromAe)
            <div class="card custom-card mb-4">

                <div class="card-header custom-header collapsible-header" data-section="utility" onclick="toggleCard(this)">
                    <div class="head-left">
                        <div class="icon-chip"><i class="mdi mdi-flash-outline"></i></div>
                        <span>Utility / Supply Information</span>
                    </div>
                    <i class="mdi mdi-chevron-down collapse-icon"></i>
                </div>

                <div class="collapsible-body">
                    <div class="collapsible-inner">
                        <div class="card-body">

                            <div class="detail-row">
                                <i class="mdi mdi-fire row-icon"></i>
                                <span class="label">Fuel Type:</span>
                                <span class="value">{{ $lead->fuel_types ? implode(', ', $lead->fuel_types) : '-' }}</span>
                            </div>

                            <div class="detail-row">
                                <i class="mdi mdi-flash-outline row-icon"></i>
                                <span class="label">MPAN:</span>
                                <span class="value">{{ $lead->mpan ?? '-' }}</span>
                            </div>

                            <div class="detail-row">
                                <i class="mdi mdi-gas-cylinder row-icon"></i>
                                <span class="label">MPRN:</span>
                                <span class="value">{{ $lead->mprn ?? '-' }}</span>
                            </div>

                            <div class="detail-row">
                                <i class="mdi mdi-barcode row-icon"></i>
                                <span class="label">SPID:</span>
                                <span class="value">{{ $lead->spid ?? '-' }}</span>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Pricing (AU Savers only). MIS User, Admin and Super
             Admin can add/edit/delete (see LeadPricingPolicy);
             the Account Manager the lead is assigned to sees it
             read-only; nobody else sees it at all (see
             LeadPolicy::viewPricing()). A lead can have many
             pricing records - the most recent one is shown here as
             "current", older ones remain available via Pricing
             History. --}}
        @if($lead->isAuSavers() && $canViewPricing)
            @php
                $pricing = $lead->currentPricing;
                // The one added before it - same order as Lead::pricings().
                $previousPricing = $pricing ? $lead->pricings()->skip(1)->first() : null;
            @endphp
            <div class="card custom-card mb-4">

                <div class="card-header custom-header collapsible-header" data-section="pricing" onclick="toggleCard(this)">
                    <div class="head-left">
                        <div class="icon-chip"><i class="mdi mdi-currency-gbp"></i></div>
                        <span>Pricing</span>
                    </div>
                    <div class="pricing-header-actions">
                        <button
                            type="button"
                            class="pricing-copy-btn"
                            id="pricingCopyBtn"
                            title="Copy pricing details"
                            aria-label="Copy pricing details"
                            style="{{ $pricing ? '' : 'display:none;' }}"
                            onclick="event.stopPropagation(); copyPricingDetails()"
                        >
                            <i class="mdi mdi-content-copy"></i>
                        </button>
                        <i class="mdi mdi-chevron-down collapse-icon"></i>
                    </div>
                </div>

                <div class="collapsible-body">
                    <div class="collapsible-inner">
                        <div class="card-body">

                            <div id="pricingEmptyState" class="{{ $pricing ? 'd-none' : '' }}">
                                <p class="text-muted mb-3">No pricing has been added for this lead yet.</p>
                            </div>

                            <div id="pricingCurrent" class="{{ $pricing ? '' : 'd-none' }}">

                                <div class="detail-row">
                                    <i class="mdi mdi-domain row-icon"></i>
                                    <span class="label">Supplier:</span>
                                    <span class="value" id="pricingSupplier">{{ $pricing?->supplier?->name ?? '-' }}</span>
                                </div>

                                <div class="detail-row">
                                    <i class="mdi mdi-flash-outline row-icon"></i>
                                    <span class="label">Rate Type:</span>
                                    <span class="value" id="pricingRateType">{{ $pricing?->rate_type === 'multi' ? 'Multi-Rate (Day/Evening/Night/Weekend)' : 'Single-Rate' }}</span>
                                </div>

                                <div class="detail-row">
                                    <i class="mdi mdi-calendar-range-outline row-icon"></i>
                                    <span class="label">Contract Term:</span>
                                    <span class="value" id="pricingContractTerm">{{ $pricing ? $pricing->contract_term_label : '-' }}</span>
                                </div>

                                <div class="detail-row">
                                    <i class="mdi mdi-lightning-bolt-outline row-icon"></i>
                                    <span class="label">Total EAC:</span>
                                    <span class="value" id="pricingEac">{{ $pricing ? number_format((float) $pricing->total_eac_kwh, 2).' kWh' : '-' }}</span>
                                </div>

                                <div class="detail-row">
                                    <i class="mdi mdi-cash-multiple row-icon"></i>
                                    <span class="label">Annual Spend:</span>
                                    <span class="value" id="pricingAnnualSpend"><strong>{{ $pricing ? '£'.number_format((float) $pricing->annual_spend, 2) : '-' }}</strong></span>
                                </div>

                                {{-- Price difference vs the pricing added before it (previous - current
                                     Annual Spend). Same as pricingDiffBadge() in the JS. --}}
                                <div class="detail-row">
                                    <i class="mdi mdi-swap-vertical row-icon"></i>
                                    <span class="label">Difference:</span>
                                    <span class="value" id="pricingDiff">
                                        @if($pricing && $previousPricing)
                                            @php $priceDiff = round((float) $previousPricing->annual_spend - (float) $pricing->annual_spend, 2); @endphp
                                            @if($priceDiff > 0)
                                                <span class="pricing-diff is-saving">&#9660; £{{ number_format($priceDiff, 2) }} saving vs previous</span>
                                            @elseif($priceDiff < 0)
                                                <span class="pricing-diff is-increase">&#9650; £{{ number_format(abs($priceDiff), 2) }} more vs previous</span>
                                            @else
                                                <span class="pricing-diff is-same">No change vs previous</span>
                                            @endif
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </span>
                                </div>

                                <div class="detail-row">
                                    <i class="mdi mdi-file-sign row-icon"></i>
                                    <span class="label">Total Contract Value:</span>
                                    <span class="value" id="pricingContractValue">{{ $pricing && $pricing->total_contract_value !== null ? '£'.number_format($pricing->total_contract_value, 2) : '-' }}</span>
                                </div>

                                {{-- Sits right after Annual Spend so the extra fields it
                                     reveals (consumption, rates, SC, uplift) appear as a
                                     continuation of the field list above - not sandwiched
                                     between it and the toggle buttons below, which stay
                                     put after everything regardless of expand state. --}}
                                <div class="d-none" id="pricingSummaryMore"></div>

                                <button type="button" class="pricing-calc-toggle" id="pricingShowMoreToggle" onclick="togglePricingSummaryMore()">
                                    <i class="mdi mdi-chevron-down" id="pricingShowMoreIcon"></i>
                                    <span id="pricingShowMoreLabel">Show More</span>
                                </button>

                                <button type="button" class="pricing-calc-toggle" id="pricingCalcToggle" onclick="togglePricingCalcBreakdown()">
                                    <i class="mdi mdi-calculator-variant"></i>
                                    View Calculation
                                </button>

                                <div class="pricing-calc-breakdown d-none" id="pricingCalcBreakdown"></div>

                            </div>

                            <div class="ls2-reminders-actions mt-3">
                                @if($canManagePricing)
                                    <button type="button" class="ls2-btn-soft-primary" onclick="openAddPricingModal()">
                                        <i class="mdi mdi-plus"></i>
                                        Add Pricing
                                    </button>
                                    <button
                                        type="button"
                                        class="ls2-btn-outline"
                                        id="editPricingDraftBtn"
                                        style="{{ $pricing && $pricing->status === 'draft' ? '' : 'display:none;' }}"
                                        onclick="openEditPricingModal({{ $pricing?->id }})"
                                    >
                                        <i class="mdi mdi-pencil-box"></i>
                                        Edit Draft
                                    </button>
                                    {{-- The current record isn't listed in Pricing History,
                                         so it's deleted from here (same rule as History's
                                         Delete: draft / published only). --}}
                                    <button
                                        type="button"
                                        class="ls2-btn-outline is-danger"
                                        id="deleteCurrentPricingBtn"
                                        style="{{ $pricing && in_array($pricing->status, ['draft', 'published'], true) ? '' : 'display:none;' }}"
                                        onclick="deletePricingRecord({{ $pricing?->id }})"
                                    >
                                        <i class="mdi mdi-delete"></i>
                                        Delete
                                    </button>
                                @endif
                                <button type="button" class="ls2-btn-outline" onclick="openPricingHistoryModal()">
                                    <i class="mdi mdi-history"></i>
                                    Pricing History
                                </button>
                            </div>

                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Contract (AU Savers) - under Pricing, but its own card. Super
             Admin and the lead's Account Manager only: they see its
             documents and upload one or more at a time
             (LeadPolicy::viewContracts() / uploadContract()). --}}
        @if($canViewContracts)
            <div class="card custom-card mb-4" id="contractCard">

                <div class="card-header custom-header collapsible-header" data-section="contract" onclick="toggleCard(this)">
                    <div class="head-left">
                        <div class="icon-chip"><i class="mdi mdi-file-document-edit-outline"></i></div>
                        <span>Contract</span>
                        <span class="logs-count-badge contract-count">{{ $contractDocuments->count() }}</span>
                    </div>
                    <i class="mdi mdi-chevron-down collapse-icon"></i>
                </div>

                <div class="collapsible-body">
                    <div class="collapsible-inner">
                        <div class="card-body">

                            @if($contractDocuments->isNotEmpty())
                                <div class="contract-list">
                                    @foreach($contractDocuments as $document)
                                        @php
                                            $type = (string) $document->file_type;
                                            [$docIcon, $docTone] = match (true) {
                                                str_contains($type, 'pdf') => ['mdi-file-pdf-box', 'is-pdf'],
                                                str_starts_with($type, 'image/') => ['mdi-file-image-outline', 'is-image'],
                                                str_contains($type, 'sheet') || str_contains($type, 'excel') || str_contains($type, 'csv') => ['mdi-file-excel-outline', 'is-sheet'],
                                                default => ['mdi-file-document-outline', ''],
                                            };
                                        @endphp
                                        <div class="activity-row document-row">
                                            <div class="document-icon contract-icon {{ $docTone }}"><i class="mdi {{ $docIcon }}"></i></div>
                                            <div class="activity-row-main">
                                                {{-- View only: opened in the browser, never downloaded (PDFs without the viewer's toolbar). --}}
                                                <a class="document-name" href="{{ $document->url }}{{ $document->isPdf() ? '#toolbar=0' : '' }}" target="_blank" rel="noopener">{{ $document->original_name }}</a>
                                                <div class="activity-meta contract-meta">
                                                    <span class="activity-user">{{ $document->uploader?->name ?? 'Unknown' }}</span>
                                                    <span class="activity-dot">&middot;</span>
                                                    <span>{{ $document->created_at?->format('d M Y, h:i A') }}</span>
                                                    @if($document->file_size)
                                                        <span class="activity-dot">&middot;</span>
                                                        <span>{{ $document->size_label }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="activity-actions">
                                                <a class="activity-action-btn" href="{{ $document->url }}{{ $document->isPdf() ? '#toolbar=0' : '' }}" target="_blank" rel="noopener" data-tooltip="View">
                                                    <i class="mdi mdi-eye-outline"></i>
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-muted mb-0">No contract documents have been uploaded yet.</p>
                            @endif

                            @if($canUploadContract)
                                <div class="contract-upload">
                                    <div class="feed-heading">
                                        <i class="mdi mdi-upload-outline"></i>
                                        Upload Contract Documents
                                    </div>

                                    <div class="file-upload-field" id="contractFileField">
                                        <input type="text" id="contractFileName" class="file-upload-info" placeholder="No files chosen" readonly>
                                        <input type="file" id="contractFiles" class="file-upload-default" multiple
                                               accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.txt,.jpg,.jpeg,.png">
                                        <button type="button" class="file-upload-browse">
                                            <i class="mdi mdi-paperclip"></i>
                                            Browse
                                        </button>
                                    </div>
                                    <p class="contract-upload-hint">You can choose several files at once - PDF, Word, Excel, CSV, text or image, up to 10 files of 10 MB each.</p>

                                    <div class="contract-chosen" id="contractChosen" hidden></div>

                                    <div id="contractError" hidden></div>

                                    <div class="ls2-reminders-actions">
                                        <button type="button" class="ls2-btn-soft-primary" id="contractUploadBtn" onclick="uploadContracts()">
                                            <i class="mdi mdi-upload"></i>
                                            <span>Upload Contract</span>
                                        </button>
                                    </div>
                                </div>
                            @endif

                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Voice Log (NFS) - call recordings, played in the page. Admin,
             Super Admin, MIS and Account Manager hear them and upload new
             ones (LeadPolicy::viewVoiceLogs() / uploadVoiceLog()). --}}
        @if($canViewVoiceLogs)
            <div class="card custom-card mb-4" id="voiceLogCard">

                <div class="card-header custom-header collapsible-header" data-section="voice-log" onclick="toggleCard(this)">
                    <div class="head-left">
                        <div class="icon-chip"><i class="mdi mdi-microphone-outline"></i></div>
                        <span>Voice Log</span>
                        <span class="logs-count-badge contract-count">{{ $voiceLogs->count() }}</span>
                    </div>
                    <i class="mdi mdi-chevron-down collapse-icon"></i>
                </div>

                <div class="collapsible-body">
                    <div class="collapsible-inner">
                        <div class="card-body">

                            @if($voiceLogs->isNotEmpty())
                                <div class="voice-log-list">
                                    @foreach($voiceLogs as $voiceLog)
                                        <div class="activity-row document-row">
                                            <div class="document-icon voice-log-icon"><i class="mdi mdi-waveform"></i></div>
                                            <div class="activity-row-main">
                                                <span class="document-name">{{ $voiceLog->original_name }}</span>
                                                <div class="activity-meta contract-meta">
                                                    <span class="activity-user">{{ $voiceLog->uploader?->name ?? 'Unknown' }}</span>
                                                    <span class="activity-dot">&middot;</span>
                                                    <span>{{ $voiceLog->created_at?->format('d M Y, h:i A') }}</span>
                                                    @if($voiceLog->file_size)
                                                        <span class="activity-dot">&middot;</span>
                                                        <span>{{ $voiceLog->size_label }}</span>
                                                    @endif
                                                </div>
                                                <audio class="voice-log-player" controls preload="metadata" controlslist="nodownload">
                                                    <source src="{{ $voiceLog->url }}" type="{{ $voiceLog->contentType() }}">
                                                    Your browser can't play this recording.
                                                </audio>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="text-muted mb-0">No voice logs have been uploaded yet.</p>
                            @endif

                            @if($canUploadVoiceLog)
                                <div class="contract-upload">
                                    <div class="feed-heading">
                                        <i class="mdi mdi-upload-outline"></i>
                                        Upload Voice Log
                                    </div>

                                    <div class="file-upload-field" id="voiceLogFileField">
                                        <input type="text" id="voiceLogFileName" class="file-upload-info" placeholder="No recordings chosen" readonly>
                                        <input type="file" id="voiceLogFiles" class="file-upload-default" multiple
                                               accept=".mp3,.wav,.m4a,.aac,.ogg,.oga,.opus,.webm,audio/*">
                                        <button type="button" class="file-upload-browse">
                                            <i class="mdi mdi-paperclip"></i>
                                            Browse
                                        </button>
                                    </div>
                                    <p class="contract-upload-hint">MP3, WAV, M4A, AAC, OGG, OPUS or WEBM - up to 5 recordings of 25 MB each.</p>

                                    <div class="contract-chosen" id="voiceLogChosen" hidden></div>

                                    <div id="voiceLogError" hidden></div>

                                    <div class="ls2-reminders-actions">
                                        <button type="button" class="ls2-btn-soft-primary" id="voiceLogUploadBtn" onclick="uploadVoiceLogs()">
                                            <i class="mdi mdi-upload"></i>
                                            <span>Upload Voice Log</span>
                                        </button>
                                    </div>
                                </div>
                            @endif

                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- Lead Staging (AU Savers) - shown to everyone who can see
             the lead, assigned or not. Only the UI name: the selected
             stage IS the lead's status (Stage Management) - an AU
             Savers lead is published straight to Lead Submitted to
             Pricing. Whoever may edit the lead changes it, to one of
             their role's stages; everyone else sees it read-only.
             Same fetch() + toast + reload pattern as the Assign card. --}}
        {{-- The AE sees this only while the draft is at Call Back /
             Awaiting Additional Information (LeadController::show()). --}}
        @if($showStagingCard)
        <div class="card custom-card mb-4" id="stagingCard">

            <div class="card-header custom-header collapsible-header" data-section="stages" onclick="toggleCard(this)">
                <div class="head-left">
                    <div class="icon-chip"><i class="mdi mdi-stairs"></i></div>
                    <span>Lead Stages</span>
                </div>
                <div class="header-actions">
                    {{-- Stage History - opens the modal without toggling the section. --}}
                    <button type="button" class="stage-history-btn" id="stageHistoryBtn"
                            title="Stage History" aria-label="Stage History"
                            onclick="event.stopPropagation(); openStageHistory()">
                        <i class="mdi mdi-history"></i>
                        <span>History</span>
                        <span class="stage-history-count">{{ $stageHistory->count() }}</span>
                    </button>
                    <i class="mdi mdi-chevron-down collapse-icon"></i>
                </div>
            </div>

            <div class="collapsible-body">
                <div class="collapsible-inner">
                    <div class="ls2-reminders-body">

                        <div class="team-list">
                            <div class="team-row">
                                <span class="team-label">Current Stage</span>
                                <span class="team-value">
                                    <span class="status-badge {{ $statusBadgeClasses[$lead->status] ?? 'status-progress' }}">{{ $lead->status_label }}</span>
                                </span>
                            </div>

                            @if($lead->contract_start_date || $lead->contract_end_date)
                                <div class="team-row">
                                    <span class="team-label">CSD (Contract Start Date)</span>
                                    <span class="team-value">{{ $lead->contract_start_date?->format('d M Y') ?? '-' }}</span>
                                </div>
                                <div class="team-row">
                                    <span class="team-label">CED (Contract End Date)</span>
                                    <span class="team-value">{{ $lead->contract_end_date?->format('d M Y') ?? '-' }}</span>
                                </div>
                            @endif

                            {{-- NFS: the lenders submitted to, and the funding details. --}}
                            @if($lead->isNfs() && $lead->submittedLenders->isNotEmpty())
                                <div class="team-row">
                                    <span class="team-label">Submitted to Lenders</span>
                                    <span class="team-value">{{ $lead->submittedLenders->pluck('name')->implode(', ') }}</span>
                                </div>
                            @endif

                            @if($lead->isNfs() && $lead->funded_date)
                                <div class="team-row">
                                    <span class="team-label">Funded</span>
                                    <span class="team-value">
                                        {{ $lead->funded_date->format('d M Y') }} &middot; {{ $lead->fundedLender?->name ?? '-' }}
                                        <span class="team-sub">
                                            Amount £{{ number_format((float) $lead->funded_amount, 2) }}
                                            &middot; Payback £{{ number_format((float) $lead->payback_amount, 2) }}
                                            &middot; {{ $lead->loan_term_months }} months
                                            &middot; Split {{ rtrim(rtrim(number_format((float) $lead->split_percent, 2), '0'), '.') }}%
                                        </span>
                                    </span>
                                </div>
                                <div class="team-row">
                                    <span class="team-label">Expected Renewal Date</span>
                                    <span class="team-value">{{ $lead->expected_renewal_date?->format('d M Y') ?? '-' }}</span>
                                </div>
                            @endif

                            @if($lastStage)
                                <div class="team-row">
                                    <span class="team-label">Last Stage</span>
                                    <span class="team-value">{{ \App\Models\Lead::statusLabel($lastStage) }}</span>
                                </div>
                            @endif

                            @if($sentBack)
                                <div class="team-row">
                                    <span class="team-label">Sent Back By</span>
                                    <span class="team-value">
                                        {{ $sentBack->performed_by_name ?? '-' }}
                                        <span class="team-sub">{{ $sentBack->created_at?->format('d M Y, h:i A') }}</span>
                                    </span>
                                </div>
                                @if($isSentBackToMe && $sentBack->note)
                                    <div class="team-row">
                                        <span class="team-label">Required</span>
                                        <span class="team-value">{!! nl2br(e($sentBack->note)) !!}</span>
                                    </div>
                                @endif
                            @endif
                        </div>

                        {{-- Shown to every role, offering their role's stages
                             ($stageOptions - see LeadController::stageOptions()).
                             Enabled for whoever may change the stage right now
                             (with the note + button); a draft's creator picks its
                             stage (Call Back / Awaiting Additional Information /
                             Lead Submitted to Pricing); the AE keeps their own
                             stages in view, Call Back / Awaiting greyed out, while
                             the lead is at Lead Submitted to Pricing; everyone else
                             sees the stage read-only. The current stage is always
                             listed, even when it belongs to another role. --}}
                        @php
                            $currentStage = $lead->isDraft() ? $lead->draft_stage : $lead->status;
                            $stageSelectable = $canUpdateStage || $canSetDraftStage || $aeAtSubmission;
                            $hasCurrentOption = collect($stageOptions)->contains(fn ($stages) => isset($stages[$currentStage ?? '']));
                        @endphp
                        <select id="stageSelect" aria-label="Select Lead Stage"
                                @if($stageSelectable) class="wf-action" @if($canUpdateStage) onchange="onStageChoice()" @endif @else disabled @endif
                                data-current="{{ $currentStage }}" data-ae="{{ $stageAe?->name }}">
                            @unless($hasCurrentOption)
                                <option value="" selected>Select stage</option>
                            @endunless
                            @foreach($stageOptions as $group => $stages)
                                <optgroup label="{{ $group }}">
                                    @foreach($stages as $value => $option)
                                        {{-- "Sent Back to AE" is also unavailable when the lead has no AE creator to send it to. --}}
                                        <option value="{{ $value }}"
                                            @selected($currentStage === $value)
                                            @disabled($option['disabled'] || (in_array($value, \App\Models\Lead::SEND_BACK_STAGES, true) && !$stageAe))
                                        >{{ $option['label'] }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>

                        @if($canUpdateStage)
                            {{-- Contract Live only: CSD and CED, both required (onStageChoice()). --}}
                            <div class="contract-dates-fields" id="contractDatesFields" hidden>
                                <div>
                                    <label class="form-label" for="contractStartDate">CSD (Contract Start Date) <span class="text-danger">*</span></label>
                                    <input type="date" id="contractStartDate" class="form-control wf-action"
                                           value="{{ $lead->contract_start_date?->format('Y-m-d') }}"
                                           aria-describedby="contractStartDateError" oninput="setFieldError(this, ''); updateContractEndMin()">
                                    <div class="field-error" id="contractStartDateError" hidden></div>
                                </div>
                                <div>
                                    <label class="form-label" for="contractEndDate">CED (Contract End Date) <span class="text-danger">*</span></label>
                                    {{-- No past dates (min = today; updateContractEndMin() also keeps it after CSD). --}}
                                    <input type="date" id="contractEndDate" class="form-control wf-action"
                                           value="{{ $lead->contract_end_date?->format('Y-m-d') }}"
                                           min="{{ now()->toDateString() }}" data-today="{{ now()->toDateString() }}"
                                           aria-describedby="contractEndDateError" oninput="setFieldError(this, '')">
                                    <div class="field-error" id="contractEndDateError" hidden></div>
                                </div>
                            </div>

                            @if($lenders->isNotEmpty())
                                {{-- NFS Submitted only: the lenders the application went to (onStageChoice()). --}}
                                <div class="stage-lenders-field" id="stageLendersField" hidden>
                                    <p class="stage-lenders-hint" id="stageLendersHintInfo" @if(!$lead->hasLenderCalculation()) hidden @endif><i class="mdi mdi-information-outline"></i> Only the lenders found eligible in the <a href="#lenderCalculatorCard" onclick="openLenderCalculator(event)">Lenders Qualifying Calculator</a> can be selected.</p>
                                    <button type="button" class="lender-calc-link wf-action mb-2" id="selectEligibleLendersBtn" onclick="selectEligibleLenders()" @if(!$eligibleLenderIds) hidden @endif>
                                        <i class="mdi mdi-checkbox-multiple-marked-outline"></i> Select all eligible
                                    </button>
                                    <p class="stage-lenders-hint is-warning" id="stageLendersHintWarning" @if($lead->hasLenderCalculation()) hidden @endif><i class="mdi mdi-alert-outline"></i> Check the eligible lenders in the <a href="#lenderCalculatorCard" onclick="openLenderCalculator(event)">Lenders Qualifying Calculator</a> first - only eligible lenders can be selected.</p>

                                    <label class="form-label">Lenders submitted to <span class="text-danger">*</span></label>
                                    <div class="stage-lender-list" id="stageLenders" tabindex="-1" aria-describedby="stageLendersError">
                                        {{-- Eligible lenders first; the rest can't be ticked (LeadWorkflowService::setStage() refuses them too). --}}
                                        @php
                                            $orderedLenders = $lenders->sortBy(fn ($lender) => in_array($lender->id, $eligibleLenderIds, true) ? 0 : 1, SORT_REGULAR)->values();
                                        @endphp
                                        @foreach($orderedLenders as $lender)
                                            @php $isEligible = in_array($lender->id, $eligibleLenderIds, true); @endphp
                                            <label class="stage-lender-option {{ $lead->hasLenderCalculation() ? ($isEligible ? 'is-eligible' : 'is-not-eligible') : '' }}" data-lender="{{ $lender->id }}" data-order="{{ $lender->sort_order }}">
                                                {{-- No wf-action when disabled: endWorkflowBusy() would re-enable it. --}}
                                                <input type="checkbox" class="{{ $isEligible ? 'wf-action' : '' }}" name="stage_lender_ids[]" value="{{ $lender->id }}"
                                                       @disabled(!$isEligible)
                                                       onchange="setFieldError(document.getElementById('stageLenders'), '')">
                                                <span>{{ $lender->name }}</span>
                                                <span class="lender-eligibility-tag" @if(!$lead->hasLenderCalculation()) hidden @endif>{{ $isEligible ? 'Eligible' : 'Not eligible' }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <div class="field-error" id="stageLendersError" hidden></div>
                                </div>

                                {{-- NFS Funded only: every funding detail is required (onStageChoice()). --}}
                                <div class="contract-dates-fields" id="fundedFields" hidden>
                                    <div>
                                        <label class="form-label" for="fundedDate">Date Funded <span class="text-danger">*</span></label>
                                        <input type="date" id="fundedDate" class="form-control wf-action" max="{{ now()->toDateString() }}"
                                               value="{{ $lead->funded_date?->format('Y-m-d') }}" oninput="setFieldError(this, '')">
                                        <div class="field-error" id="fundedDateError" hidden></div>
                                    </div>
                                    <div>
                                        <label class="form-label" for="fundedAmount">Amount Funded (£) <span class="text-danger">*</span></label>
                                        <input type="number" id="fundedAmount" class="form-control wf-action" min="0.01" step="0.01"
                                               value="{{ $lead->funded_amount }}" oninput="setFieldError(this, '')">
                                        <div class="field-error" id="fundedAmountError" hidden></div>
                                    </div>
                                    <div>
                                        <label class="form-label" for="paybackAmount">Payback Amount (£) <span class="text-danger">*</span></label>
                                        <input type="number" id="paybackAmount" class="form-control wf-action" min="0.01" step="0.01"
                                               value="{{ $lead->payback_amount }}" oninput="setFieldError(this, '')">
                                        <div class="field-error" id="paybackAmountError" hidden></div>
                                    </div>
                                    <div>
                                        <label class="form-label" for="loanTermMonths">Loan Term (months) <span class="text-danger">*</span></label>
                                        <input type="number" id="loanTermMonths" class="form-control wf-action" min="1" max="600" step="1"
                                               value="{{ $lead->loan_term_months }}" oninput="setFieldError(this, '')">
                                        <div class="field-error" id="loanTermMonthsError" hidden></div>
                                    </div>
                                    <div>
                                        <label class="form-label" for="splitPercent">Split % <span class="text-danger">*</span></label>
                                        <input type="number" id="splitPercent" class="form-control wf-action" min="0" max="100" step="0.01"
                                               value="{{ $lead->split_percent }}" oninput="setFieldError(this, '')">
                                        <div class="field-error" id="splitPercentError" hidden></div>
                                    </div>
                                    <div>
                                        <label class="form-label" for="fundedLender">Lender Name <span class="text-danger">*</span></label>
                                        <select id="fundedLender" class="form-select wf-action" onchange="setFieldError(this, '')">
                                            <option value="">Select lender</option>
                                            @foreach($lenders as $lender)
                                                <option value="{{ $lender->id }}" @selected((int) $lead->funded_lender_id === $lender->id)>{{ $lender->name }}</option>
                                            @endforeach
                                        </select>
                                        <div class="field-error" id="fundedLenderError" hidden></div>
                                    </div>
                                    <div>
                                        <label class="form-label" for="expectedRenewalDate">Expected Renewal Date <span class="text-danger">*</span></label>
                                        <input type="date" id="expectedRenewalDate" class="form-control wf-action"
                                               value="{{ $lead->expected_renewal_date?->format('Y-m-d') }}" oninput="setFieldError(this, '')">
                                        <div class="field-error" id="expectedRenewalDateError" hidden></div>
                                    </div>
                                </div>
                            @endif

                            <label class="form-label" id="stageNoteLabel" for="stageNote">Stage Notes (required) - saved to Notes &amp; Documents</label>
                            <textarea id="stageNote" class="form-control wf-action" rows="2" maxlength="1000" required></textarea>

                            <div id="stageError" hidden></div>

                            <div class="ls2-reminders-actions">
                                <button type="button" class="ls2-btn-soft-primary wf-action" id="stageBtn" onclick="updateLeadStage()">
                                    <i class="mdi mdi-swap-vertical-circle-outline"></i>
                                    <span>Update Stage</span>
                                </button>
                            </div>

                            @if(!$stageAe && collect($stageOptions)->contains(fn ($stages) => isset($stages[$lead->sendBackStage()])))
                                <p class="workflow-hint mt-2 mb-0">
                                    <i class="mdi mdi-information-outline"></i>
                                    "{{ \App\Models\Lead::statusLabel($lead->sendBackStage()) }}" {{ $lead->relabel('is unavailable - this lead was not created by an Account Executive.') }}
                                </p>
                            @endif
                        @elseif($canSetDraftStage)
                            <div id="stageError" hidden></div>

                            <div class="ls2-reminders-actions">
                                <button type="button" class="ls2-btn-soft-primary wf-action" id="draftStageBtn" onclick="updateDraftStage()">
                                    <i class="mdi mdi-content-save-outline"></i>
                                    <span>Update Stage</span>
                                </button>
                            </div>

                            <p class="workflow-hint mt-2 mb-0">
                                <i class="mdi mdi-information-outline"></i>
                                Lead Submitted to Pricing sends the lead to MIS - after that it can't be edited, deleted or moved back to Call Back / Awaiting Additional Information.
                            </p>
                        @elseif($lead->isDraft())
                            <p class="workflow-hint mb-0"><i class="mdi mdi-file-document-edit-outline"></i> Goes to MIS once it is saved at Lead Submitted to Pricing.</p>
                        @elseif($aeAtSubmission)
                            <p class="workflow-hint mt-2 mb-0"><i class="mdi mdi-send-check-outline"></i> Submitted to pricing - MIS takes it from here.</p>
                        @elseif($lead->isOnHold())
                            <p class="workflow-hint mb-0"><i class="mdi mdi-pause-circle-outline"></i> This lead is on Hold - its stage cannot be changed.</p>
                        @elseif($lead->isFinished())
                            <p class="workflow-hint mb-0"><i class="mdi mdi-check-circle-outline"></i> This lead has been {{ $lead->isLost() ? 'marked as lost' : 'closed' }} - its stage cannot be changed.</p>
                        @elseif($isSentBackToMe)
                            <p class="workflow-hint mb-0">
                                <i class="mdi mdi-note-edit-outline"></i>
                                This lead has been handed back to you - <a href="{{ route('leads.edit', $lead) }}">edit the lead</a>
                                or add the requested information in <strong>Notes &amp; Documents</strong>.
                                {{ $sentBack->performed_by_name ?? 'MIS' }} will be notified.
                            </p>
                        @else
                            <p class="workflow-hint mb-0"><i class="mdi mdi-eye-outline"></i> {{ $lead->relabel("View only - each stage is updated by the role responsible for it (MIS, the lead's Account Manager or Admin).") }}</p>
                        @endif

                        @if($sentBack && $stageAe && !$isSentBackToMe)
                            <p class="workflow-hint mt-2 mb-0">
                                <i class="mdi mdi-timer-sand"></i>
                                Waiting on <strong>{{ $stageAe->name }}</strong> to update the lead or add the information in Notes &amp; Documents -
                                {{ $sentBack->performed_by_name ?? 'the sender' }} is notified when they do.
                            </p>
                        @endif


                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Lead Assignment Details - one section for the whole assignment
             workflow: the Assigned Team (current owner, MIS / AE / Account
             Manager, the Account Manager's Hold / Lost / Close and the
             Assignment History) and, for Admin / Super Admin / MIS, assigning
             or reassigning the Account Manager. Each part keeps its own
             visibility rule and id (#workflowCard / #assignedCard). --}}
        @if($canSeeWorkflow || $canSeeAssignment)
        <div class="card custom-card mb-4" id="assignmentDetailsCard">

            <div class="card-header custom-header collapsible-header" data-section="assignment" onclick="toggleCard(this)">
                <div class="head-left">
                    <div class="icon-chip"><i class="mdi mdi-account-group-outline"></i></div>
                    <span>Lead Assignment Details</span>
                </div>
                <i class="mdi mdi-chevron-down collapse-icon"></i>
            </div>

            <div class="collapsible-body">
                <div class="collapsible-inner">

                    {{-- Assigned Team - who is on this lead (MIS / Account
                         Manager, plus the AE on an old-workflow lead), who holds
                         it right now, and the workflow actions available to the
                         current user. Visible to Admin / Super Admin / MIS, the
                         Account Manager on the lead and (view only) the AE. Every action reloads the page
                         so this card, the badges and the history stay in step. --}}
                    @if($canSeeWorkflow)
                    @php
                        $when = fn ($date) => $date ? $date->format('d M Y, h:i A') : null;
                        $owner = $lead->assignee;
                        // Role names as the lead's product calls them (NFS: Funding Manager / Specialist).
                        $ownerRole = $lead->roleLabel($owner);
                        // Only leads from the old MIS -> AE -> Account Manager
                        // workflow have an AE - the row is hidden otherwise.
                        $aeOnLead = $lead->accountExecutive ?? ($lead->isWithAe() ? $owner : null);
                    @endphp
                    <div class="assignment-panel" id="workflowCard">
                        <div class="assignment-panel-title"><i class="mdi mdi-account-group-outline"></i> Assigned Team</div>
                    <div class="ls2-reminders-body">

                        {{-- Current owner - the one person responsible right now --}}
                        <div class="team-owner">
                            <div class="assigned-avatar"><i class="mdi mdi-account-star-outline"></i></div>
                            <div>
                                <span class="team-owner-eyebrow">Current Owner</span>
                                @if($owner)
                                    <span class="team-owner-name">{{ $owner->name }}</span>
                                    @if($ownerRole)<span class="team-role-chip">{{ $ownerRole }}</span>@endif
                                @else
                                    <span class="team-owner-name">Not assigned yet</span>
                                @endif
                            </div>
                        </div>

                        <div class="team-list">

                            <div class="team-row">
                                <span class="team-label">Stage</span>
                                <span class="team-value">
                                    <span class="status-badge {{ $statusBadgeClasses[$lead->status] ?? 'status-progress' }}">{{ $lead->status_label }}</span>
                                </span>
                            </div>

                            <div class="team-row">
                                <span class="team-label">MIS</span>
                                @if($lead->assigner)
                                    <span class="team-value">
                                        {{ $lead->assigner->name }}
                                        @if($lead->assigner->role)<span class="team-sub">{{ $lead->roleLabel($lead->assigner) }}</span>@endif
                                    </span>
                                @else
                                    <span class="team-value is-muted">-</span>
                                @endif
                            </div>

                            @if($aeOnLead)
                                <div class="team-row">
                                    <span class="team-label">{{ $lead->isNfs() ? $lead->aeLabel() : 'AE' }}</span>
                                    <span class="team-value">
                                        {{ $aeOnLead->name }}
                                        @if($lead->ae_assigned_at)<span class="team-sub">Assigned {{ $when($lead->ae_assigned_at) }}</span>@endif
                                    </span>
                                </div>
                            @endif

                            <div class="team-row">
                                <span class="team-label">{{ $lead->amLabel() }}</span>
                                @if($lead->accountManager)
                                    <span class="team-value">
                                        {{ $lead->accountManager->name }}
                                        @if($lead->am_assigned_at)<span class="team-sub">Assigned {{ $when($lead->am_assigned_at) }}</span>@endif
                                    </span>
                                @else
                                    <span class="team-value is-muted">Not assigned</span>
                                @endif
                            </div>

                            @if($lead->process_started_at)
                                <div class="team-row">
                                    <span class="team-label">Process Started</span>
                                    <span class="team-value">
                                        {{ $when($lead->process_started_at) }}
                                        @if($lead->processStarter)<span class="team-sub">by {{ $lead->processStarter->name }}</span>@endif
                                    </span>
                                </div>
                            @endif

                            {{-- Who moved it to its current Hold / Lost / Closed state, and when --}}
                            @php
                                $endRow = match ($lead->status) {
                                    'hold' => ['by' => 'Put On Hold By', 'on' => 'On Hold Since', 'user' => $lead->holder, 'at' => $lead->hold_at],
                                    'lost' => ['by' => 'Marked Lost By', 'on' => 'Marked Lost On', 'user' => $lead->lostBy, 'at' => $lead->lost_at],
                                    'closed' => ['by' => 'Closed By', 'on' => 'Closed On', 'user' => $lead->closer, 'at' => $lead->closed_at],
                                    default => null,
                                };
                            @endphp
                            @if($endRow && $endRow['at'])
                                <div class="team-row">
                                    <span class="team-label">{{ $endRow['by'] }}</span>
                                    <span class="team-value">
                                        {{ $endRow['user']?->name ?? '-' }}
                                        @if($endRow['user']?->role)<span class="team-sub">{{ $lead->roleLabel($endRow['user']) }}</span>@endif
                                    </span>
                                </div>
                                <div class="team-row">
                                    <span class="team-label">{{ $endRow['on'] }}</span>
                                    <span class="team-value">{{ $when($endRow['at']) }}</span>
                                </div>
                            @endif

                        </div>

                        {{-- Workflow actions - only the ones this user may take now. --}}
                        @if($canUpdateStatus)
                            <div class="workflow-actions">
                                <button type="button" class="ls2-btn-workflow is-status wf-action" id="updateStatusBtn" onclick="openUpdateStatusModal()">
                                    <i class="mdi mdi-swap-vertical-circle-outline"></i> Update Lead Status
                                </button>
                            </div>
                        @elseif(Auth::user()->isManager() && $lead->isWithAe())
                            <p class="workflow-hint"><i class="mdi mdi-timer-sand"></i> {{ $lead->relabel('This lead is with an Account Executive from the old workflow - an Admin or MIS can reassign it.') }}</p>
                        @elseif($lead->isFinished())
                            <p class="workflow-hint"><i class="mdi mdi-check-circle-outline"></i> This lead has been {{ $lead->isLost() ? 'marked as lost' : 'closed' }}.</p>
                        @endif

                        <div class="ls2-reminders-actions">
                            <button type="button" class="ls2-btn-outline" onclick="openWorkflowModal('assignmentHistoryModal')">
                                <i class="mdi mdi-history"></i>
                                Assignment History ({{ $assignmentHistory->count() }})
                            </button>
                        </div>

                    </div>
                    </div>
                    @endif

                    {{-- Assign Account Manager - Admin / Super Admin / MIS only.
                         This is the only place a lead is assigned or reassigned
                         (with or without pricing). Works like
                         the Reminders card (quick-action card + fetch() to a JSON
                         endpoint + toast). --}}
                    @if($canSeeAssignment)
                    @php
                        $holder = $lead->assignee;
                        $holderRole = $lead->roleLabel($holder);
                        $holdsAsAm = $lead->isWithAccountManager();
                        $assignLabel = ($lead->account_manager_id || $holder) ? 'Reassign to ' . $lead->amLabel() : 'Assign to ' . $lead->amLabel();
                    @endphp
                    <div class="assignment-panel" id="assignedCard">
                        <div class="assignment-panel-title"><i class="mdi mdi-account-arrow-right-outline"></i> Assign {{ $lead->amLabel() }}</div>
                    <div class="ls2-reminders-body">

                        <div class="assigned-current" id="assignedCurrent">
                            <div class="assigned-avatar"><i class="mdi mdi-account"></i></div>
                            <div>
                                @if($holder)
                                    <div class="assigned-name">{{ $holder->name }}@if($holderRole)<span class="team-role-chip">{{ $holderRole }}</span>@endif</div>
                                    <p class="assigned-email">{{ $holder->email }} &middot; {{ $lead->isFinished() ? 'was the last owner' : 'holds it now' }}</p>
                                @else
                                    <div class="assigned-name">Not assigned yet</div>
                                    <p class="assigned-empty">No {{ $lead->amLabel() }} has this lead.</p>
                                @endif
                            </div>
                        </div>

                        {{-- Imported for a particular Account Manager - they
                             get it automatically once it's assignable (see
                             LeadWorkflowService::assignIntendedAccountManager()). --}}
                        @if($lead->intendedAccountManager)
                            <p class="workflow-hint mb-2">
                                <i class="mdi mdi-account-clock-outline"></i>
                                Imported for <strong>{{ $lead->intendedAccountManager->name }}</strong> -
                                it will be assigned to them automatically once it is published.
                                Assigning it to someone else below replaces this.
                            </p>
                        @endif

                        @if($canAssign)
                            @if($accountManagers->isNotEmpty())
                                <select id="assignAmSelect" aria-label="Select {{ $lead->amLabel() }}"
                                        data-holder="{{ $holdsAsAm || $lead->isWithAe() ? $holder?->name : '' }}" data-holder-role="{{ $holderRole }}">
                                    <option value="">Select {{ $lead->amLabel() }}</option>
                                    @foreach($accountManagers as $manager)
                                        <option value="{{ $manager->id }}" @selected($holdsAsAm && (int) $lead->assigned_to === $manager->id)>
                                            {{ $manager->name }}
                                        </option>
                                    @endforeach
                                </select>

                                <div id="assignAmError" hidden></div>

                                <div class="ls2-reminders-actions">
                                    <button
                                        type="button"
                                        class="ls2-btn-soft-primary wf-action"
                                        id="assignAmBtn"
                                        onclick="assignLeadToAm()"
                                    >
                                        <i class="mdi mdi-account-arrow-right"></i>
                                        <span id="assignAmBtnText">{{ $assignLabel }}</span>
                                    </button>
                                </div>

                                @if($holdsAsAm || $lead->isWithAe())
                                    <p class="workflow-hint mt-2 mb-0">
                                        Reassigning hands this lead from <strong>{{ $holder?->name }}</strong> to the {{ $lead->amLabel() }} you pick
                                        and notifies both of them. Every reassignment is kept in the Assignment History.
                                    </p>
                                @endif
                            @else
                                <p class="mb-0">No active {{ $lead->amLabel() }}s have access to this lead's product.</p>
                            @endif
                        @elseif($lead->isFinished())
                            <p class="mb-0">A {{ $lead->isLost() ? 'lost' : 'closed' }} lead cannot be reassigned.</p>
                        @else
                            <p class="mb-0">Only an Open lead can be assigned - publish this lead first.</p>
                        @endif

                    </div>
                    </div>
                    @endif

                </div>
            </div>
        </div>
        @endif

        {{-- Reminders - an accordion like the other sections, always
             collapsed when the page opens (no data-section, so it's never
             reopened after a reload either). An AE gets it only at Call
             Back / Awaiting Additional Information with a reminder set,
             view-only (LeadController::show()). --}}
        @if($canViewReminders)
        <div class="card custom-card mb-4" id="remindersCard">

            <div class="card-header custom-header collapsible-header" onclick="toggleCard(this)">
                <div class="head-left">
                    <div class="icon-chip"><i class="mdi mdi-bell-outline"></i></div>
                    <span>Reminders</span>
                </div>
                <i class="mdi mdi-chevron-down collapse-icon"></i>
            </div>

            <div class="collapsible-body">
                <div class="collapsible-inner">
                    <div class="ls2-reminders-body">
                        @if($canAddReminder)
                        <p>Stay on top of follow-ups for this lead - schedule a new reminder or review what's already set.</p>
                        @else
                        <p>Review the follow-up reminders set for this lead.</p>
                        @endif

                        <div class="ls2-reminders-actions">
                            @if($canAddReminder)
                            <button
                                type="button"
                                class="ls2-btn-soft-primary"
                                onclick="openAddReminderModal()"
                            >
                                <i class="mdi mdi-bell-plus"></i>
                                Add Reminder
                            </button>
                            @endif

                            <button
                                type="button"
                                class="ls2-btn-outline"
                                onclick="openRemindersModal()"
                            >
                                <i class="mdi mdi-bell"></i>
                                View Reminders
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endif

        {{-- Lead Logs - Admin / Super Admin only (LeadPolicy::viewLogs()).
             The console-style audit trail itself lives in a modal (see
             below) so 100+ entries never inflate this page; this card is
             just a compact summary + trigger. --}}
        @if($canViewLogs)
        <div class="card custom-card mb-4">

            <div class="custom-header">
                <div class="head-left">
                    <div class="icon-chip"><i class="mdi mdi-history"></i></div>
                    <span class="logs-live-dot"></span>
                    <span>Lead Logs</span>
                </div>
                <span class="logs-count-badge" id="logsCountBadge">0 logs</span>
            </div>

            <div class="ls2-reminders-body">
                <p>Full audit trail for this lead - status changes, notes, documents and reminders, newest first.</p>

                <div class="ls2-reminders-actions">
                    <button type="button" class="ls2-btn-soft-primary" onclick="openLogsModal()">
                        <i class="mdi mdi-eye-outline"></i>
                        View Logs
                    </button>
                </div>
            </div>
        </div>
        @endif

        {{-- ============================================================
             Notes & Documents - one shared feed (LeadActivity), split
             into two lists client-side: items with text go under Notes,
             file-only items go under Documents.
             ============================================================ --}}
        <div class="card custom-card mb-4">

            <div class="custom-header">
                <div class="head-left">
                    <div class="icon-chip"><i class="mdi mdi-note-multiple-outline"></i></div>
                    <span>Notes &amp; Documents</span>
                </div>
                <span class="logs-count-badge" id="feedCount">0</span>
            </div>

            <div class="card-body">

                <div class="feed-section">
                    <div id="activityFeed">
                        <div class="feed-empty">Loading...</div>
                    </div>
                </div>

                <div class="feed-composer feed-section">
                    <div class="feed-heading">
                        <i class="mdi mdi-pencil-plus-outline"></i>
                        Add Document
                    </div>

                    {{-- Document Type + the document itself - required for every
                         type, Other included. No typed notes here. --}}
                    <div class="form-group mb-0">
                        <label class="form-label" for="documentType">Document Type</label>
                        <select id="documentType" class="form-control" onchange="applyDocumentType()">
                            <option value="">Select document type</option>
                            @foreach(\App\Models\LeadActivity::documentTypesFor($lead) as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="composer-hint" id="documentTypeHint">Choose a document type, then upload the document.</p>
                    </div>

                    <div id="activityDocumentField" class="mt-3">
                        <label class="form-label" id="documentFileLabel">Upload Document</label>
                        <div class="file-upload-field" id="documentFileField">
                            <input type="text" id="documentFileName" class="file-upload-info" placeholder="No file chosen" readonly>
                            <input type="file" id="documentFile" class="file-upload-default">
                            <button type="button" class="file-upload-browse">
                                <i class="mdi mdi-paperclip"></i>
                                Browse
                            </button>
                        </div>
                    </div>

                    @if($lead->isNfs())
                        {{-- NFS "Other Documents": a description is required
                             along with the document. --}}
                        <div id="otherDocumentNoteField" class="mt-3" hidden>
                            <label class="form-label" for="otherDocumentNote">Description <span class="text-danger">*</span></label>
                            <textarea id="otherDocumentNote"></textarea>
                        </div>
                    @endif

                    <button type="button" class="btn ls2-btn-primary mt-3" id="sentBtn" onclick="sendActivity()">
                        <span id="sentBtnText">Sent</span>
                    </button>
                </div>

            </div>
        </div>

    </div>
</div>

@php
    // Call Back / Awaiting Additional Information: every reminder needs
    // notes (LeadController::storeReminder() / updateReminder()).
    $reminderNoteRequired = $lead->requiresReminderNote();
    $reminderNoteMessage = "Please enter the reminder notes - they're required while the lead is at {$lead->status_label}.";
@endphp
<div id="addReminderModal" class="reminder-modal-overlay">
    <div class="reminder-modal-box">

        <div class="reminder-modal-header">
            <h5>Add Reminder</h5>
            <button type="button" class="btn-close" onclick="closeAddReminderModal()">&times;</button>
        </div>

        <form id="addReminderForm" method="POST" action="{{ route('leads.reminders.store', $lead) }}">
            @csrf

            <div class="reminder-modal-body">

                <div class="mb-3">
                    <label class="form-label">Date</label>
                    <input type="date" name="reminder_date" class="form-control"
                           min="{{ date('Y-m-d') }}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Time</label>
                    <input type="time" name="reminder_time" class="form-control" required>
                </div>

                <div class="mb-3">
                    @if($reminderNoteRequired)
                        <label class="form-label" for="addReminderNote">Notes <span class="text-danger">*</span></label>
                        <textarea name="note" id="addReminderNote" class="form-control" rows="4" maxlength="2000"
                                  placeholder="What to follow up on" data-note-required="1"></textarea>
                        <small class="text-muted">Required while this lead is at {{ $lead->status_label }}.</small>
                    @else
                        <label class="form-label" for="addReminderNote">Note (Optional)</label>
                        <textarea name="note" id="addReminderNote" class="form-control" rows="4" maxlength="2000" placeholder=""></textarea>
                    @endif
                </div>

                <div class="form-error" id="addReminderError" hidden></div>

            </div>

            <div class="reminder-modal-footer">
                <button type="button" class="btn btn-light" onclick="closeAddReminderModal()">Cancel</button>
                <button type="submit" class="btn btn-primary" id="addReminderSubmitBtn">Save Reminder</button>
            </div>

        </form>
    </div>
</div>
<div id="remindersModal" class="reminder-modal-overlay">
    <div class="reminder-modal-box large">

        <div class="reminder-modal-header">
            <h5>Lead Reminders</h5>
            <button type="button" class="btn-close" onclick="closeRemindersModal()">&times;</button>
        </div>

        <div class="reminder-modal-body">

            <div id="remindersLoading" class="text-center py-4">
                <div class="spinner-border"></div>
                <div class="mt-2 text-muted">Loading reminders...</div>
            </div>

            <div id="remindersList"></div>

        </div>

    </div>
</div>

<!-- View Reminder Modal -->
<!-- Edit Reminder Modal -->
<div id="editReminderModal" class="reminder-modal-overlay">
    <div class="reminder-modal-box">

        <div class="reminder-modal-header">
            <h5>Edit Reminder</h5>
            <button type="button" class="btn-close" onclick="closeEditReminderModal()">&times;</button>
        </div>

        <div class="reminder-modal-body">

            <div class="mb-3">
                <label class="form-label">Date</label>
                <input type="date" id="editReminderDate" class="form-control" min="{{ date('Y-m-d') }}" required>
            </div>

            <div class="mb-3">
                <label class="form-label">Time</label>
                <input type="time" id="editReminderTime" class="form-control" required>
            </div>

            <div class="mb-3">
                @if($reminderNoteRequired)
                    <label class="form-label" for="editReminderNote">Notes <span class="text-danger">*</span></label>
                    <textarea id="editReminderNote" class="form-control" rows="4" maxlength="2000"
                              placeholder="What to follow up on" data-note-required="1"></textarea>
                    <small class="text-muted">Required while this lead is at {{ $lead->status_label }}.</small>
                @else
                    <label class="form-label" for="editReminderNote">Note (Optional)</label>
                    <textarea id="editReminderNote" class="form-control" rows="4" maxlength="2000"></textarea>
                @endif
            </div>

            <div class="form-error" id="editReminderError" hidden></div>

        </div>

        <div class="reminder-modal-footer">
            <button type="button" class="btn btn-light" onclick="closeEditReminderModal()">Cancel</button>
            <button type="button" class="btn btn-primary" id="saveReminderBtn" onclick="saveEditedReminder()">Save Changes</button>
        </div>

    </div>
</div>

@if($canViewLogs)
<!-- Lead Logs Modal - same console markup/behavior as before, now
     shown on demand instead of taking up permanent page space. -->
<div id="logsModal" class="reminder-modal-overlay">
    <div class="reminder-modal-box large">

        <div class="reminder-modal-header">
            <h5>Lead Logs</h5>
            <button type="button" class="btn-close" onclick="closeLogsModal()">&times;</button>
        </div>

        <div class="logs-console logs-console-modal">
            <div id="activityLogFeed">
                <div class="logs-empty" id="logsLoading">Loading activity log...</div>
            </div>
        </div>

    </div>
</div>
@endif

@if($showStaging)
<!-- Stage History Modal - every Lead Staging change, newest first
     (the stage_changed rows of lead_assignments). -->
<div id="stageHistoryModal" class="reminder-modal-overlay" onclick="if (event.target === this) closeStageHistory()">
    <div class="reminder-modal-box large stage-history-modal" role="dialog" aria-modal="true" aria-labelledby="stageHistoryTitle">

        <div class="reminder-modal-header">
            <div>
                <h5 id="stageHistoryTitle">Stage History</h5>
                <div class="stage-history-current">
                    Current stage
                    <span class="status-badge {{ $statusBadgeClasses[$lead->status] ?? 'status-progress' }}">{{ $lead->status_label }}</span>
                </div>
            </div>
            <button type="button" class="btn-close" onclick="closeStageHistory()" aria-label="Close">&times;</button>
        </div>

        <div class="reminder-modal-body">
            @forelse($stageHistory as $entry)
                <div class="stage-timeline-item {{ $loop->first ? 'is-latest' : '' }}">
                    <div class="stage-timeline-dot"><i class="mdi {{ $loop->first ? 'mdi-flag-variant' : 'mdi-swap-horizontal' }}"></i></div>
                    <div class="stage-timeline-content">
                        <div class="stage-timeline-move">
                            <span class="status-badge {{ $statusBadgeClasses[$entry->from_status] ?? 'status-progress' }}">{{ $lead->relabel(\App\Models\Lead::statusLabel($entry->from_status)) }}</span>
                            <i class="mdi mdi-arrow-right"></i>
                            <span class="status-badge {{ $statusBadgeClasses[$entry->to_status] ?? 'status-progress' }}">{{ $lead->relabel(\App\Models\Lead::statusLabel($entry->to_status)) }}</span>
                            @if($loop->first)<span class="stage-timeline-latest">Latest</span>@endif
                        </div>
                        <div class="stage-timeline-meta">
                            <span><i class="mdi mdi-account-outline"></i> {{ $entry->performed_by_name ?? '-' }}@if($entry->performed_by_role) <em>({{ $lead->relabel($entry->performed_by_role) }})</em>@endif</span>
                            <span><i class="mdi mdi-clock-outline"></i> {{ $entry->created_at?->format('d M Y, h:i A') }}</span>
                        </div>
                        @if($entry->note)
                            <div class="stage-timeline-note"><i class="mdi mdi-note-text-outline"></i> {!! nl2br(e($entry->note)) !!}</div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="stage-timeline-empty">
                    <i class="mdi mdi-timeline-clock-outline"></i>
                    <p class="mb-0">No stage changes yet.</p>
                </div>
            @endforelse
        </div>

    </div>
</div>
@endif

@if($canSeeWorkflow)
<!-- Assignment History Modal - the full MIS -> Account Manager trail,
     oldest first, straight from lead_assignments. -->
<div id="assignmentHistoryModal" class="reminder-modal-overlay">
    <div class="reminder-modal-box large" style="max-width: 900px;">

        <div class="reminder-modal-header">
            <h5>Assignment History</h5>
            <button type="button" class="btn-close" onclick="closeWorkflowModal('assignmentHistoryModal')">&times;</button>
        </div>

        <div class="history-table-wrap">
            @if($assignmentHistory->isEmpty())
                <div class="logs-empty" style="color:#8a92a3;padding:24px;text-align:center;">No assignments yet.</div>
            @else
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Date &amp; Time</th>
                            <th>Action</th>
                            <th>From</th>
                            <th>To</th>
                            <th>Stage</th>
                            <th>Performed By</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($assignmentHistory as $entry)
                            <tr @class(['history-current' => $loop->last])>
                                <td class="history-when">{{ $entry->created_at->format('d M Y, h:i A') }}</td>
                                <td>
                                    <strong>{{ $lead->relabel($entry->action_label) }}</strong>
                                    @if($entry->note)<span class="history-note">"{{ $entry->note }}"</span>@endif
                                </td>
                                <td>
                                    @if($entry->from_user_name)
                                        {{ $entry->from_user_name }}
                                        @if($entry->from_role)<span class="history-role">{{ $lead->relabel($entry->from_role) }}</span>@endif
                                    @else - @endif
                                </td>
                                <td>
                                    @if($entry->to_user_name)
                                        {{ $entry->to_user_name }}
                                        @if($entry->to_role)<span class="history-role">{{ $lead->relabel($entry->to_role) }}</span>@endif
                                    @else - @endif
                                </td>
                                <td>
                                    {{ $lead->relabel(\App\Models\Lead::statusLabel($entry->from_status)) }}
                                    <span class="history-arrow">&rarr;</span>
                                    {{ $lead->relabel(\App\Models\Lead::statusLabel($entry->to_status)) }}
                                </td>
                                <td>
                                    {{ $entry->performed_by_name ?? '-' }}
                                    @if($entry->performed_by_role)<span class="history-role">{{ $lead->relabel($entry->performed_by_role) }}</span>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

    </div>
</div>
@endif

@if($canUpdateStatus)
<!-- Update Lead Status - the Account Manager's one control for Hold / Lost / Close. -->
<div id="updateStatusModal" class="reminder-modal-overlay">
    <div class="reminder-modal-box">

        <div class="reminder-modal-header">
            <h5>Update Lead Status</h5>
            <button type="button" class="btn-close" onclick="closeWorkflowModal('updateStatusModal')">&times;</button>
        </div>

        <div class="reminder-modal-body">
            <p class="workflow-modal-lead">Choose the new status for Lead #{{ $lead->display_id }}. You stay the lead's owner.</p>

            <div class="status-options" role="radiogroup" aria-label="New lead status">
                <label class="status-option">
                    <input type="radio" name="amStatus" value="hold" onchange="onUpdateStatusChoice()" @disabled($lead->isOnHold())>
                    <span class="status-option-icon tone-hold"><i class="mdi mdi-pause-circle-outline"></i></span>
                    <span>
                        <strong>Hold</strong>
                        <small>{{ $lead->isOnHold() ? 'This lead is already on hold.' : 'Pause the lead - it stays with you.' }}</small>
                    </span>
                </label>

                <label class="status-option">
                    <input type="radio" name="amStatus" value="lost" onchange="onUpdateStatusChoice()">
                    <span class="status-option-icon tone-lost"><i class="mdi mdi-close-circle-outline"></i></span>
                    <span>
                        <strong>Lost</strong>
                        <small>The customer will not proceed. A reason is required.</small>
                    </span>
                </label>

                <label class="status-option">
                    <input type="radio" name="amStatus" value="closed" onchange="onUpdateStatusChoice()">
                    <span class="status-option-icon tone-closed"><i class="mdi mdi-check-circle-outline"></i></span>
                    <span>
                        <strong>Close</strong>
                        <small>The process is complete.</small>
                    </span>
                </label>
            </div>

            <label class="form-label" for="updateStatusNote" id="updateStatusNoteLabel">Note (optional) - saved to Notes &amp; Documents</label>
            <textarea id="updateStatusNote" class="form-control" rows="3" maxlength="1000"></textarea>

            <div class="form-error" id="updateStatusError" hidden></div>
        </div>

        <div class="reminder-modal-footer">
            <button type="button" class="btn btn-light wf-action" onclick="closeWorkflowModal('updateStatusModal')">Cancel</button>
            <button type="button" class="btn btn-primary wf-action" id="updateStatusConfirmBtn" onclick="submitUpdateStatus()" disabled>Select a status</button>
        </div>

    </div>
</div>
@endif

@if($canEditApplicants)
{{-- Applicant & Address Details editor (NFS) - built by
     renderApplicantsEditor() from the saved details. --}}
<div id="applicantsModal" class="reminder-modal-overlay">
    <div class="reminder-modal-box large applicants-modal">

        <div class="reminder-modal-header">
            <h5>Applicant &amp; Address Details</h5>
            <button type="button" class="btn-close" onclick="closeWorkflowModal('applicantsModal')">&times;</button>
        </div>

        <div class="reminder-modal-body">
            <p class="workflow-modal-lead">
                Add the home address and home owner status for the main applicant and every other owner / director.
                Each person needs {{ \App\Models\LeadApplicant::HISTORY_YEARS }} years of address history - if they have lived at their
                current address for less than that, add their previous address(es).
            </p>

            <div id="applicantsEditor"></div>

            <button type="button" class="ls2-btn-outline wf-action applicant-add-person" onclick="addApplicant()">
                <i class="mdi mdi-account-plus-outline"></i> Add Owner / Director
            </button>

            <div class="form-error" id="applicantsError" hidden></div>
        </div>

        <div class="reminder-modal-footer">
            <button type="button" class="btn btn-light wf-action" onclick="closeWorkflowModal('applicantsModal')">Cancel</button>
            <button type="button" class="btn btn-primary wf-action" id="saveApplicantsBtn" onclick="saveApplicants()">Save Details</button>
        </div>

    </div>
</div>
@endif

@if($assignViaStage)
{{-- Assign to AM - a stage change and the Account Manager assignment
     together (POST leads.stage with account_manager_id). Opened by
     picking Assign to AM in Lead Stages, or by the Assign button. The
     stage list is the Lead Stages one, Assign to AM preselected. --}}
<div id="assignStageModal" class="reminder-modal-overlay">
    <div class="reminder-modal-box">

        <div class="reminder-modal-header">
            <h5>Assign to {{ $lead->amLabel() }}</h5>
            <button type="button" class="btn-close" onclick="closeWorkflowModal('assignStageModal')">&times;</button>
        </div>

        <div class="reminder-modal-body">
            <p class="workflow-modal-lead">
                Please change the stage to <strong>{{ \App\Models\Lead::statusLabel($lead->assignStage()) }}</strong>
                to assign Lead #{{ $lead->display_id }} to {{ $lead->relabel('an Account Manager') }}.
            </p>

            <div class="mb-3">
                <label class="form-label" for="assignStageSelect">Lead Stage</label>
                <select id="assignStageSelect" class="form-select wf-action">
                    @foreach($stageOptions as $group => $stages)
                        <optgroup label="{{ $group }}">
                            @foreach($stages as $value => $option)
                                <option value="{{ $value }}"
                                    @selected($value === $lead->assignStage())
                                    @disabled($option['disabled'] || in_array($value, \App\Models\Lead::SEND_BACK_STAGES, true))
                                >{{ $option['label'] }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="form-label" for="assignStageAm">{{ $lead->amLabel() }}</label>
                <select id="assignStageAm" class="form-select wf-action">
                    <option value="">Select {{ $lead->amLabel() }}</option>
                    @foreach($accountManagers as $manager)
                        <option value="{{ $manager->id }}">{{ $manager->name }}</option>
                    @endforeach
                </select>
            </div>

            <label class="form-label" for="assignStageNote">Stage Notes (required) - saved to Notes &amp; Documents</label>
            <textarea id="assignStageNote" class="form-control wf-action" rows="3" maxlength="1000"></textarea>

            <div class="form-error" id="assignStageError" hidden></div>
        </div>

        <div class="reminder-modal-footer">
            <button type="button" class="btn btn-light wf-action" onclick="closeWorkflowModal('assignStageModal')">Cancel</button>
            <button type="button" class="btn btn-primary wf-action" id="assignStageBtn" onclick="submitAssignStage()">Update Stage &amp; Assign</button>
        </div>

    </div>
</div>
@endif

<!-- Edit Note Modal -->
<div id="editActivityModal" class="reminder-modal-overlay">
    <div class="reminder-modal-box">

        <div class="reminder-modal-header">
            <h5>Edit Note</h5>
            <button type="button" class="btn-close" onclick="closeEditModal()">&times;</button>
        </div>

        <div class="reminder-modal-body">
            <label class="form-label">Note</label>
            <div id="quillEditEditor" style="height: 150px; background:#fff;"></div>
        </div>

        <div class="reminder-modal-footer">
            <button type="button" class="btn btn-light" onclick="closeEditModal()">Cancel</button>
            <button type="button" class="btn btn-primary" id="saveActivityBtn" onclick="saveEditedActivity()">Save</button>
        </div>

    </div>
</div>

@if($lead->isAuSavers() && $canViewPricing && $canManagePricing)
<!-- Add Pricing Modal -->
<div id="addPricingModal" class="pricing-modal-overlay">
    <div class="pricing-modal-box large">

        <div class="pricing-modal-header">
            <h5>Add Pricing</h5>
            <button type="button" class="btn-close" onclick="closeAddPricingModal()">&times;</button>
        </div>

        <form id="addPricingForm">
            <div class="pricing-modal-body">
                @include('leads.partials.pricing-form-fields', ['prefix' => 'addPricing'])
                <div class="form-error" id="addPricingError" hidden></div>
            </div>

            <div class="pricing-modal-footer">
                <button type="button" class="btn btn-light" onclick="closeAddPricingModal()">Cancel</button>
                <button type="button" class="btn btn-light" id="addPricingDraftBtn" onclick="submitPricingForm('addPricing', 'draft')">Save as Draft</button>
                <button type="button" class="btn btn-primary" id="addPricingPublishBtn" onclick="submitPricingForm('addPricing', 'published')">Publish</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Pricing (Draft) Modal -->
<div id="editPricingModal" class="pricing-modal-overlay">
    <div class="pricing-modal-box large">

        <div class="pricing-modal-header">
            <h5>Edit Pricing Draft</h5>
            <button type="button" class="btn-close" onclick="closeEditPricingModal()">&times;</button>
        </div>

        <form id="editPricingForm">
            <div class="pricing-modal-body">
                @include('leads.partials.pricing-form-fields', ['prefix' => 'editPricing'])
                <div class="form-error" id="editPricingError" hidden></div>
            </div>

            <div class="pricing-modal-footer">
                <button type="button" class="btn btn-light" onclick="closeEditPricingModal()">Cancel</button>
                <button type="button" class="btn btn-light" id="editPricingDraftBtn2" onclick="submitPricingForm('editPricing', 'draft')">Save as Draft</button>
                <button type="button" class="btn btn-primary" id="editPricingPublishBtn" onclick="submitPricingForm('editPricing', 'published')">Publish</button>
            </div>
        </form>
    </div>
</div>
@endif

@if($lead->isAuSavers() && $canViewPricing)
<!-- Pricing History - a floating panel, not a modal: no backdrop and
     the page still scrolls, so it can be dragged aside (by its header)
     to compare with the current pricing behind it. Its own class keeps
     it out of the shared overlay's dim / blur / scroll lock
     (includes/modal-overlay). -->
<div id="pricingHistoryModal" class="pricing-float-panel" role="dialog" aria-labelledby="pricingHistoryTitle">
    <div class="pricing-modal-box large" id="pricingHistoryBox">

        <div class="pricing-modal-header pricing-float-handle" id="pricingHistoryHandle" title="Drag to move">
            <h5 id="pricingHistoryTitle"><i class="mdi mdi-drag" aria-hidden="true"></i> Pricing History</h5>
            <button type="button" class="btn-close" onclick="closePricingHistoryModal()" aria-label="Close">&times;</button>
        </div>

        <div class="pricing-modal-body">

            <div id="pricingHistoryLoading" class="text-center py-4">
                <div class="spinner-border"></div>
                <div class="mt-2 text-muted">Loading pricing history...</div>
            </div>

            <div id="pricingHistoryList"></div>

        </div>

    </div>
</div>

<!-- Pricing View Modal - full field detail for one history record -->
<div id="pricingViewModal" class="pricing-modal-overlay">
    <div class="pricing-modal-box large">

        <div class="pricing-modal-header">
            <h5>Pricing Details</h5>
            <button type="button" class="btn-close" onclick="closePricingViewModal()">&times;</button>
        </div>

        <div class="pricing-modal-body" id="pricingViewModalBody"></div>

    </div>
</div>
@endif

@if($lead->isNfs())
{{-- NFS "Other Documents" description editor - TinyMCE 7, GPL build from jsDelivr. --}}
<script src="https://cdn.jsdelivr.net/npm/tinymce@7/tinymce.min.js" referrerpolicy="origin"></script>
@endif
<script>
    const quillEdit = new Quill('#quillEditEditor', {
        theme: 'snow',
        modules: {
            toolbar: [
                ['bold', 'italic', 'underline', 'strike'],
                [{ list: 'ordered' }, { list: 'bullet' }],
                ['link', 'clean'],
            ],
        },
    });

    /*
    * Icon tooltip - same [data-tooltip] driven, position:fixed
    * bubble used on the Leads/Users/Roles listing pages (originally
    * built for the Users page's Products field-info icon), reused
    * here for the header Edit/Delete icons and the Notes/Documents/
    * Reminders Edit/Delete icons so every tooltip in the app looks
    * and behaves identically. Fixed positioning + a high z-index
    * (see .field-info-tooltip) keeps it fully visible even though a
    * trigger can sit inside a card or a scrolling container, and
    * :focus covers tap-to-show on touch devices for focusable
    * triggers (buttons/links).
    */
    let fieldTooltipEl = null;

    function showFieldTooltip(icon)
    {
        hideFieldTooltip();

        const text = icon.getAttribute('data-tooltip');

        if (!text) {
            return;
        }

        fieldTooltipEl = document.createElement('div');
        fieldTooltipEl.className = 'field-info-tooltip';
        fieldTooltipEl.textContent = text;
        document.body.appendChild(fieldTooltipEl);

        const iconRect = icon.getBoundingClientRect();
        const tipRect = fieldTooltipEl.getBoundingClientRect();

        let top = iconRect.top - tipRect.height - 8;

        if (top < 8) {
            top = iconRect.bottom + 8;
        }

        let left = iconRect.left + (iconRect.width / 2) - (tipRect.width / 2);
        left = Math.max(8, Math.min(left, window.innerWidth - tipRect.width - 8));

        fieldTooltipEl.style.top = top + 'px';
        fieldTooltipEl.style.left = left + 'px';
    }

    function hideFieldTooltip()
    {
        if (fieldTooltipEl) {
            fieldTooltipEl.remove();
            fieldTooltipEl = null;
        }
    }

    document.addEventListener('mouseover', function (e) {
        const icon = e.target.closest('[data-tooltip]');
        if (icon) showFieldTooltip(icon);
    });

    document.addEventListener('mouseout', function (e) {
        const icon = e.target.closest('[data-tooltip]');
        if (icon) hideFieldTooltip();
    });

    document.addEventListener('focus', function (e) {
        const icon = e.target.closest && e.target.closest('[data-tooltip]');
        if (icon) showFieldTooltip(icon);
    }, true);

    document.addEventListener('blur', function (e) {
        const icon = e.target.closest && e.target.closest('[data-tooltip]');
        if (icon) hideFieldTooltip();
    }, true);

    window.addEventListener('resize', hideFieldTooltip);
    document.addEventListener('scroll', hideFieldTooltip, true);

    const leadId = {{ $lead->id }};
    const currentUserId = {{ Auth::id() }};
    // Admin / Super Admin get full manage access to notes, documents
    // and reminders regardless of who created them - mirrors the
    // exact backend check in LeadActivityController/LeadController,
    // so the UI never offers an action the server would then reject.
    const isAdmin = @js($isAdmin);
    const canAddReminder = @js($canAddReminder);
    const canManagePricing = @js($canManagePricing ?? false);
    let editingActivityId = null;
    let editingReminderId = null;
    let feedItems = [];
    let remindersCache = [];
    let pricingHistoryCache = [];

    function csrfToken()
    {
        return document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    }

    function escapeHtml(value)
    {
        const div = document.createElement('div');
        div.textContent = value ?? '';
        return div.innerHTML;
    }

    /*
    * ============================================================
    * ACCORDIONS - CSS grid (0fr/1fr) driven, toggled by a single
    * class. Lead Overview opens by default; every other section
    * starts closed (see initAccordions()).
    * ============================================================
    */
    function toggleCard(header)
    {
        const body = header.nextElementSibling;
        const icon = header.querySelector('.collapse-icon');
        const isOpen = body.classList.toggle('is-open');
        icon.classList.toggle('rotated', isOpen);
    }

    /*
    * Lead Overview (data-default-open) starts open on every screen;
    * every other section starts collapsed - except the ones that were
    * open when an action reloaded the page (see reloadAfterToast()),
    * so the user lands back where they were working.
    */
    const OPEN_SECTIONS_KEY = 'leadOpenSections:{{ $lead->id }}';

    function initAccordions()
    {
        let reopen = [];

        try {
            reopen = JSON.parse(sessionStorage.getItem(OPEN_SECTIONS_KEY) || '[]');
            sessionStorage.removeItem(OPEN_SECTIONS_KEY);
        } catch (e) {
            reopen = [];
        }

        document.querySelectorAll('.collapsible-header').forEach(function (header) {
            const body = header.nextElementSibling;
            const icon = header.querySelector('.collapse-icon');
            const shouldOpen = header.dataset.defaultOpen === 'true' || reopen.includes(header.dataset.section);

            body.classList.toggle('is-open', shouldOpen);
            icon.classList.toggle('rotated', shouldOpen);
        });
    }

    function openStageHistory()
    {
        document.getElementById('stageHistoryModal').classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeStageHistory()
    {
        document.getElementById('stageHistoryModal').classList.remove('show');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function (e) {
        const modal = document.getElementById('stageHistoryModal');

        if (e.key === 'Escape' && modal && modal.classList.contains('show')) {
            closeStageHistory();
        }
    });

    function rememberOpenSections()
    {
        const open = Array.from(document.querySelectorAll('.collapsible-header'))
            .filter(header => header.dataset.section && header.nextElementSibling.classList.contains('is-open'))
            .map(header => header.dataset.section);

        try {
            sessionStorage.setItem(OPEN_SECTIONS_KEY, JSON.stringify(open));
        } catch (e) {
            // Storage unavailable - the page simply reopens with the defaults.
        }
    }

    /*
    * ============================================================
    * ASSIGNED - assign / reassign this lead to an Account
    * Manager (POST /leads/{lead}/assign). Same fetch() + toast
    * pattern as Reminders; on success the page reloads (after a
    * short toast) so the team card, badges and history refresh.
    * ============================================================
    */
    function assignLeadToAm()
    {
        const select = document.getElementById('assignAmSelect');
        const errorBox = document.getElementById('assignAmError');

        errorBox.hidden = true;

        // Assigning goes with the Assign to AM stage - in its modal.
        if (document.getElementById('assignStageModal')) {
            openAssignStageModal({ amId: select.value });
            return;
        }

        if (!select.value) {
            errorBox.textContent = @json($lead->relabel('Please select an Account Manager.'));
            errorBox.hidden = false;
            return;
        }

        // Someone is working it - make the consequence explicit first.
        const holder = select.dataset.holder;

        if (!holder) {
            submitAssignment();
            return;
        }

        const fromLabel = holder + (select.dataset.holderRole ? ' (' + select.dataset.holderRole + ')' : '');

        softConfirm({
            icon: 'mdi-account-switch-outline',
            tone: 'warning',
            title: 'Reassign this lead?',
            textHtml: `It will move from <strong>${escapeHtml(fromLabel)}</strong> to
                <strong>${escapeHtml(select.options[select.selectedIndex].text.trim())}</strong>.`,
            confirmText: 'Reassign',
        }).then(result => {
            if (result.isConfirmed) submitAssignment();
        });
    }

    function submitAssignment()
    {
        const select = document.getElementById('assignAmSelect');
        const reassigning = !!select.dataset.holder;

        runWorkflowAction({
            url: @json(route('leads.assign', $lead)),
            payload: { account_manager_id: select.value },
            button: document.getElementById('assignAmBtn'),
            busyText: reassigning ? 'Reassigning lead...' : 'Assigning lead...',
            successText: reassigning ? 'Lead reassigned' : 'Lead assigned',
            errorEl: document.getElementById('assignAmError'),
        });
    }

    /*
    * ============================================================
    * LEAD STAGING - set the lead's status to a stage
    * (POST /leads/{lead}/stage). Every stage change needs Stage
    * Notes; for "Sent back to AE" they say what the AE must provide,
    * and it is confirmed first, since the AE is notified.
    * ============================================================
    */
    const CONTRACT_LIVE = @json(\App\Models\Lead::STATUS_CONTRACT_LIVE);
    const CONTRACT_DATE_FIELDS = ['contractStartDate', 'contractEndDate'];

    /*
    * An input's own error, shown under it (its #<id>Error box) with
    * the red border; an empty message clears it.
    */
    function setFieldError(input, message)
    {
        if (!input) return;

        const box = document.getElementById(input.id + 'Error');

        input.classList.toggle('is-invalid', !!message);
        if (box) {
            box.textContent = message || '';
            box.hidden = !message;
        }
    }

    /*
    * The CED picker's earliest date: today, or the day after the CSD
    * when that is later.
    */
    function updateContractEndMin()
    {
        const start = document.getElementById('contractStartDate');
        const end = document.getElementById('contractEndDate');

        if (!start || !end) return;

        let min = end.dataset.today;

        if (start.value) {
            const next = new Date(start.value + 'T00:00:00Z');
            next.setUTCDate(next.getUTCDate() + 1);
            const dayAfterStart = next.toISOString().slice(0, 10);
            if (dayAfterStart > min) min = dayAfterStart;
        }

        end.min = min;
    }

    // NFS Submitted (lenders) / Funded (funding details) - field name => input id.
    const SUBMITTED_TO_LENDERS = @json(\App\Models\Lead::STATUS_SUBMITTED_TO_LENDERS);
    const FUNDED = @json(\App\Models\Lead::STATUS_FUNDED);
    const FUNDED_FIELDS = {
        funded_date: 'fundedDate',
        funded_amount: 'fundedAmount',
        payback_amount: 'paybackAmount',
        loan_term_months: 'loanTermMonths',
        split_percent: 'splitPercent',
        funded_lender_id: 'fundedLender',
        expected_renewal_date: 'expectedRenewalDate',
    };
    const FUNDED_FIELD_IDS = Object.values(FUNDED_FIELDS);

    /*
    * LENDERS QUALIFYING CALCULATOR (NFS) - asks the server which lenders
    * the customer qualifies for, tags every lender and lists the
    * eligible ones first. Nothing is ticked - the user picks the lenders.
    */
    const LENDER_CALC_FIELDS = {
        limited_company: 'calcLimitedCompany',
        monthly_turnover: 'calcMonthlyTurnover',
        homeowner: 'calcHomeowner',
        trading_months: 'calcTradingMonths',
    };

    // A Yes / No toggle's value (its checked radio), or a number box's.
    function lenderCalcValue(id)
    {
        const el = document.getElementById(id);
        const checked = el.querySelector('input[type="radio"]:checked');

        // Monthly Turnover is shown with commas (50,000) - sent without them.
        return el.tagName === 'INPUT' ? el.value.replace(/,/g, '').trim() : (checked ? checked.value : '');
    }

    /*
    * Adds thousands commas while typing (50000 -> 50,000), keeping up to
    * two decimals and the caret in place.
    */
    function formatMoneyInput(input)
    {
        const caret = input.selectionStart;
        const digitsBefore = input.value.slice(0, caret).replace(/[^\d.]/g, '').length;

        let [whole, ...rest] = input.value.replace(/[^\d.]/g, '').split('.');
        whole = whole.replace(/^0+(?=\d)/, '');
        const decimals = rest.length ? '.' + rest.join('').slice(0, 2) : '';
        const formatted = whole.replace(/\B(?=(\d{3})+(?!\d))/g, ',') + decimals;

        input.value = formatted;

        // Put the caret back after the same number of digits.
        let pos = 0;
        for (let seen = 0; pos < formatted.length && seen < digitsBefore; pos++) {
            if (/[\d.]/.test(formatted[pos])) seen++;
        }
        input.setSelectionRange(pos, pos);
    }

    function checkEligibleLenders()
    {
        const fields = Object.fromEntries(Object.entries(LENDER_CALC_FIELDS).map(([field, id]) => [field, document.getElementById(id)]));
        const values = Object.fromEntries(Object.entries(LENDER_CALC_FIELDS).map(([field, id]) => [field, lenderCalcValue(id)]));

        Object.values(fields).forEach(el => setFieldError(el, ''));
        const missing = Object.keys(values).filter(field => values[field] === '');
        missing.forEach(field => setFieldError(fields[field], 'This field is required.'));

        if (missing.length) {
            (fields[missing[0]].querySelector('input') || fields[missing[0]]).focus();
            return;
        }

        // Saved on the lead; the results are shown in place (no page
        // reload), so a stage already chosen in Lead Stages stays chosen.
        runWorkflowAction({
            url: @json(route('leads.eligibleLenders', $lead)),
            payload: values,
            button: document.getElementById('lenderCalcBtn'),
            busyText: 'Checking...',
            successText: 'Checked',
            errorEl: document.getElementById('lenderCalcError'),
            fieldErrors: fields,
            onSuccess: renderLenderResults,
        });
    }

    // Shows a check's result in the calculator and in the Submitted stage's lender list.
    function renderLenderResults(data)
    {
        const lenders = data.lenders || [];
        const eligible = lenders.filter(l => l.eligible);
        const notEligible = lenders.filter(l => !l.eligible);
        const chips = (list, cls) => '<div class="lender-chips">' + list.map(l => `<span class="lender-chip ${cls}">${escapeHtml(l.name)}</span>`).join('') + '</div>';

        // Calculator card
        const badge = document.getElementById('lenderCalcBadge');
        if (badge) { badge.textContent = eligible.length; badge.hidden = false; }

        const summary = document.getElementById('lenderCalcSummary');
        if (summary) {
            summary.innerHTML =
                `<span class="lender-calculator-result ${eligible.length ? '' : 'is-none'}">`
                + `<i class="mdi ${eligible.length ? 'mdi-check-circle-outline' : 'mdi-alert-circle-outline'}"></i> ${escapeHtml(data.message || '')}</span>`
                + `<span class="lender-calculator-meta">Checked by ${escapeHtml(data.checked_by || '-')} &middot; ${escapeHtml(data.checked_at || '')}</span>`;
        }

        const btnLabel = document.querySelector('#lenderCalcBtn span');
        if (btnLabel) btnLabel.textContent = 'Check Again';

        const wrap = document.getElementById('lenderResultsWrap');
        if (wrap) {
            wrap.innerHTML = '<div class="lender-results" id="lenderResults">'
                + `<div class="lender-results-title is-eligible"><i class="mdi mdi-check-decagram"></i> Eligible Lenders (${eligible.length})</div>`
                + (eligible.length ? chips(eligible, 'is-eligible') : '<p class="text-muted mb-0">None.</p>')
                + (notEligible.length
                    ? `<details class="lender-results-more"><summary>Not eligible (${notEligible.length})</summary>${chips(notEligible, '')}</details>`
                    : '')
                + '</div>';
        }

        // Lead Stages - Submitted lender list (the chosen stage is left alone)
        const list = document.getElementById('stageLenders');
        if (!list) return;

        const eligibleIds = new Set(eligible.map(l => String(l.id)));
        const options = Array.from(list.querySelectorAll('.stage-lender-option'));

        options.forEach(option => {
            const isEligible = eligibleIds.has(option.dataset.lender);
            const box = option.querySelector('input[type="checkbox"]');
            const tag = option.querySelector('.lender-eligibility-tag');

            option.classList.toggle('is-eligible', isEligible);
            option.classList.toggle('is-not-eligible', !isEligible);

            // No wf-action when disabled: endWorkflowBusy() would re-enable it.
            box.classList.toggle('wf-action', isEligible);
            box.disabled = !isEligible;
            if (!isEligible) box.checked = false;

            if (tag) { tag.textContent = isEligible ? 'Eligible' : 'Not eligible'; tag.hidden = false; }
        });

        // Eligible first, then the usual lender order.
        options
            .sort((a, b) => (eligibleIds.has(b.dataset.lender) - eligibleIds.has(a.dataset.lender)) || (a.dataset.order - b.dataset.order))
            .forEach(option => list.appendChild(option));

        const info = document.getElementById('stageLendersHintInfo');
        const warning = document.getElementById('stageLendersHintWarning');
        const selectAll = document.getElementById('selectEligibleLendersBtn');
        if (info) info.hidden = false;
        if (warning) warning.hidden = true;
        if (selectAll) selectAll.hidden = eligible.length === 0;

        setFieldError(list, '');
    }

    /*
    * NEXT REVIEW PERIOD (NFS) - set a review date (POST) or remove one
    * (DELETE); the page reloads after a toast.
    */
    function addNextReview()
    {
        const date = document.getElementById('nextReviewDate');
        const note = document.getElementById('nextReviewNote');

        setFieldError(date, '');

        if (!date.value) {
            setFieldError(date, 'Please choose the next review date.');
            date.focus();
            return;
        }

        runWorkflowAction({
            url: @json(route('leads.next-reviews.store', $lead)),
            payload: { review_date: date.value, note: note.value.trim() },
            button: document.getElementById('nextReviewBtn'),
            busyText: 'Saving...',
            successText: 'Saved',
            errorEl: document.getElementById('nextReviewError'),
            fieldErrors: { review_date: date, note: note },
        });
    }

    function deleteNextReview(id, label, button)
    {
        softConfirm({
            icon: 'mdi-delete-outline',
            tone: 'warning',
            title: 'Remove this review?',
            textHtml: `The next review of <strong>${escapeHtml(label)}</strong> will be removed and no reminder will be sent for it.`,
            confirmText: 'Remove',
        }).then(result => {
            if (!result.isConfirmed) return;

            runWorkflowAction({
                url: @json(url('/leads/' . $lead->getRouteKey() . '/next-reviews')) + '/' + id,
                method: 'DELETE',
                button: button,
                busyText: 'Removing...',
                successText: 'Removed',
            });
        });
    }

    // From the Submitted stage's hint: open and scroll to the calculator.
    function openLenderCalculator(event)
    {
        const card = document.getElementById('lenderCalculatorCard');
        if (!card) return;

        event.preventDefault();
        const header = card.querySelector('.collapsible-header');
        if (header && !header.nextElementSibling.classList.contains('is-open')) toggleCard(header);
        card.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    // Ticks every lender the calculator found eligible.
    function selectEligibleLenders()
    {
        document.querySelectorAll('#stageLenders .stage-lender-option.is-eligible input[type="checkbox"]').forEach(box => { box.checked = true; });
        setFieldError(document.getElementById('stageLenders'), '');
    }

    function selectedLenderIds()
    {
        return Array.from(document.querySelectorAll('input[name="stage_lender_ids[]"]:checked')).map(box => box.value);
    }

    // Stages that hand the lead back to its creator (note required) - Lead::SEND_BACK_STAGES.
    const SEND_BACK_STAGES = @json(\App\Models\Lead::SEND_BACK_STAGES);

    function onStageChoice()
    {
        const select = document.getElementById('stageSelect');
        const label = document.getElementById('stageNoteLabel');
        const note = document.getElementById('stageNote');

        if (!select) return;

        const sendingBack = SEND_BACK_STAGES.includes(select.value);

        document.getElementById('contractDatesFields').hidden = select.value !== CONTRACT_LIVE;

        // NFS Submitted / Funded - their extra fields.
        const lendersField = document.getElementById('stageLendersField');
        const fundedFields = document.getElementById('fundedFields');
        if (lendersField) lendersField.hidden = select.value !== SUBMITTED_TO_LENDERS;
        if (fundedFields) fundedFields.hidden = select.value !== FUNDED;
        setFieldError(document.getElementById('stageLenders'), '');
        FUNDED_FIELD_IDS.forEach(id => setFieldError(document.getElementById(id), ''));
        updateContractEndMin();
        CONTRACT_DATE_FIELDS.forEach(id => setFieldError(document.getElementById(id), ''));

        label.textContent = (sendingBack ? @json($lead->relabel('What does the AE need to provide? (required)')) : 'Stage Notes (required)') + ' - saved to Notes & Documents';
        note.placeholder = sendingBack ? @json($lead->relabel('Describe the information or documents the AE needs to add.')) : '';
    }

    function updateLeadStage()
    {
        const select = document.getElementById('stageSelect');
        const note = document.getElementById('stageNote');
        const errorBox = document.getElementById('stageError');

        errorBox.hidden = true;

        if (!select.value) {
            errorBox.textContent = 'Please choose a stage.';
            errorBox.hidden = false;
            return;
        }

        if (select.value === select.dataset.current) {
            errorBox.textContent = 'The lead is already at this stage.';
            errorBox.hidden = false;
            return;
        }

        // Assign to AM needs an Account Manager - picked in its modal.
        if (select.value === ASSIGN_TO_AM && document.getElementById('assignStageModal')) {
            openAssignStageModal({ note: note.value });
            return;
        }

        if (select.value === CONTRACT_LIVE) {
            const start = document.getElementById('contractStartDate');
            const end = document.getElementById('contractEndDate');
            const startError = !start.value ? 'Please enter the Contract Start Date (CSD).' : '';
            const endError = !end.value ? 'Please enter the Contract End Date (CED).'
                : end.value < end.dataset.today ? 'The Contract End Date (CED) cannot be in the past.'
                : (start.value && end.value <= start.value) ? 'The Contract End Date (CED) must be after the Contract Start Date (CSD).'
                : '';

            setFieldError(start, startError);
            setFieldError(end, endError);

            if (startError || endError) {
                (startError ? start : end).focus();
                return;
            }
        }

        if (select.value === SUBMITTED_TO_LENDERS && !selectedLenderIds().length) {
            const list = document.getElementById('stageLenders');
            setFieldError(list, 'Please choose the lenders the application was submitted to.');
            list.focus();
            return;
        }

        if (select.value === FUNDED) {
            const missing = FUNDED_FIELD_IDS.map(id => document.getElementById(id)).filter(input => !input.value.trim());

            FUNDED_FIELD_IDS.forEach(id => setFieldError(document.getElementById(id), ''));
            missing.forEach(input => setFieldError(input, 'This field is required.'));

            if (missing.length) {
                missing[0].focus();
                return;
            }
        }

        if (!note.value.trim()) {
            errorBox.textContent = SEND_BACK_STAGES.includes(select.value)
                ? @json($lead->relabel('Please enter the information the AE needs to provide.'))
                : 'Please enter the stage notes.';
            errorBox.hidden = false;
            note.focus();
            return;
        }

        if (!SEND_BACK_STAGES.includes(select.value)) {
            submitLeadStage();
            return;
        }

        softConfirm({
            icon: 'mdi-undo-variant',
            tone: 'warning',
            title: @json($lead->relabel('Send this lead back to the AE?')),
            textHtml: `<strong>${escapeHtml(select.dataset.ae)}</strong> will be notified, and can edit the lead and add the required information until its stage is changed again.`,
            confirmText: 'Send Back',
        }).then(result => {
            if (result.isConfirmed) submitLeadStage();
        });
    }

    /*
    * A draft's own stage, from the Lead Stages section (PATCH
    * /leads/{lead}/status with lead_stage - the same rules as the
    * stage dialog on Edit). Submitting to pricing is confirmed first:
    * it's one-way.
    */
    function updateDraftStage()
    {
        const select = document.getElementById('stageSelect');
        const errorBox = document.getElementById('stageError');

        errorBox.hidden = true;

        if (!select.value) {
            errorBox.textContent = 'Please choose a stage.';
            errorBox.hidden = false;
            return;
        }

        if (select.value === select.dataset.current) {
            errorBox.textContent = 'The lead is already at this stage.';
            errorBox.hidden = false;
            return;
        }

        const save = () => runWorkflowAction({
            url: @json(route('leads.updateStatus', $lead)),
            method: 'PATCH',
            payload: { lead_stage: select.value },
            button: document.getElementById('draftStageBtn'),
            busyText: 'Saving...',
            successText: 'Stage updated',
            errorEl: errorBox,
        });

        if (select.value !== @json(\App\Models\Lead::STATUS_LEAD_SUBMITTED_TO_PRICING)) {
            save();
            return;
        }

        softConfirm({
            icon: 'mdi-send-outline',
            tone: 'primary',
            title: 'Submit this lead to pricing?',
            textHtml: 'MIS will be notified. You will no longer be able to edit or delete it, or move it back to Call Back or Awaiting Additional Information.',
            confirmText: 'Submit',
        }).then(result => {
            if (result.isConfirmed) save();
        });
    }

    /*
    * ASSIGN TO AM - the stage change and the Account Manager in one
    * request (POST /leads/{lead}/stage with account_manager_id).
    */
    // This product's assignment stage (Assign to AM / Lead Assigned to FM).
    const ASSIGN_TO_AM = @json($lead->assignStage());

    function openAssignStageModal({ amId = '', note = '' } = {})
    {
        const stage = document.getElementById('assignStageSelect');
        const am = document.getElementById('assignStageAm');
        const noteBox = document.getElementById('assignStageNote');

        stage.value = ASSIGN_TO_AM;
        if (amId) am.value = amId;
        if (note) noteBox.value = note;
        document.getElementById('assignStageError').hidden = true;

        openWorkflowModal('assignStageModal');
    }

    function submitAssignStage()
    {
        const stage = document.getElementById('assignStageSelect');
        const am = document.getElementById('assignStageAm');
        const note = document.getElementById('assignStageNote');
        const errorBox = document.getElementById('assignStageError');

        errorBox.hidden = true;

        const error = !stage.value ? 'Please choose a stage.'
            : !am.value ? @json($lead->relabel('Please select an Account Manager.'))
            : !note.value.trim() ? 'Please enter the stage notes.'
            : null;

        if (error) {
            errorBox.textContent = error;
            errorBox.hidden = false;
            return;
        }

        runWorkflowAction({
            url: @json(route('leads.stage', $lead)),
            payload: { status: stage.value, note: note.value.trim(), account_manager_id: am.value },
            button: document.getElementById('assignStageBtn'),
            busyText: 'Assigning...',
            successText: 'Lead assigned',
            errorEl: errorBox,
        });
    }

    function submitLeadStage()
    {
        const select = document.getElementById('stageSelect');

        runWorkflowAction({
            url: @json(route('leads.stage', $lead)),
            payload: Object.assign(
                { status: select.value, note: document.getElementById('stageNote').value.trim() },
                select.value === CONTRACT_LIVE ? {
                    contract_start_date: document.getElementById('contractStartDate').value,
                    contract_end_date: document.getElementById('contractEndDate').value,
                } : {},
                select.value === SUBMITTED_TO_LENDERS ? { lender_ids: selectedLenderIds() } : {},
                select.value === FUNDED
                    ? Object.fromEntries(Object.entries(FUNDED_FIELDS).map(([field, id]) => [field, document.getElementById(id).value]))
                    : {}
            ),
            button: document.getElementById('stageBtn'),
            fieldErrors: Object.assign({
                contract_start_date: document.getElementById('contractStartDate'),
                contract_end_date: document.getElementById('contractEndDate'),
                lender_ids: document.getElementById('stageLenders'),
            }, Object.fromEntries(Object.entries(FUNDED_FIELDS).map(([field, id]) => [field, document.getElementById(id)]))),
            busyText: 'Updating stage...',
            successText: 'Stage updated',
            errorEl: document.getElementById('stageError'),
        });
    }

    /*
    * ============================================================
    * WORKFLOW - Assign / Reassign /
    * Update Lead Status (Hold, Lost, Close). Every action goes through
    * runWorkflowAction(): the button shows a spinner and a
    * "...ing" label straight away, every workflow control is
    * disabled until the server answers (no double clicks), a
    * success shows a check + toast and reloads the page so the
    * Assigned Team card, badges and Assignment History show the
    * new state, and a failure restores everything and reports the
    * error without leaving the page.
    * ============================================================
    */
    let workflowBusy = false;

    /*
    * Shared button loading state for every action on this page that
    * sends a request: spinner + a "...ing" label, disabled so it can't
    * be clicked twice, and restored exactly as it was afterwards.
    */
    function setButtonLoading(button, busyText)
    {
        if (!button || button.classList.contains('is-loading')) return;

        button.dataset.originalHtml = button.innerHTML;
        button.disabled = true;
        button.classList.add('is-loading', 'is-busy');
        button.setAttribute('aria-busy', 'true');
        button.innerHTML = '<span class="wf-spinner" aria-hidden="true"></span><span>' + escapeHtml(busyText) + '</span>';
    }

    function resetButtonLoading(button)
    {
        if (!button || !button.classList.contains('is-loading')) return;

        button.classList.remove('is-loading', 'is-busy');
        button.removeAttribute('aria-busy');
        if (button.dataset.originalHtml !== undefined) button.innerHTML = button.dataset.originalHtml;
        button.disabled = false;
    }

    /*
    * A delete-style confirmation whose Confirm button shows the
    * loading state while `request` runs (the dialog stays open and
    * can't be dismissed until it finishes). `request` returns a
    * promise; the result's .value is { ok, data } - ok is false for
    * an HTTP error or a network failure.
    */
    function confirmWithLoading(options, busyText, request)
    {
        let running = false;

        return Swal.fire({
            ...options,
            allowOutsideClick: () => !running,
            allowEscapeKey: () => !running,
            preConfirm: () => {
                running = true;

                setButtonLoading(Swal.getConfirmButton(), busyText);
                const cancel = Swal.getCancelButton();
                if (cancel) cancel.disabled = true;

                return Promise.resolve()
                    .then(request)
                    .then(res => res.json().catch(() => ({})).then(data => ({ ok: res.ok, data })))
                    .catch(error => ({ ok: false, data: {}, error }))
                    .finally(() => { running = false; });
            },
        });
    }

    function openWorkflowModal(id)
    {
        if (workflowBusy) return;

        document.getElementById(id).classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeWorkflowModal(id)
    {
        // Keep the modal (and its spinner) up while a request is running.
        if (workflowBusy) return;

        document.getElementById(id).classList.remove('show');
        document.body.style.overflow = '';
    }

    function reloadAfterToast(message)
    {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: message,
            showConfirmButton: false,
            timer: 1400,
            timerProgressBar: true,
        }).then(() => {
            rememberOpenSections();
            window.location.reload();
        });
    }

    function successToast(message)
    {
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: message, showConfirmButton: false, timer: 2500, timerProgressBar: true });
    }

    function workflowErrorToast(message)
    {
        Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: message, showConfirmButton: false, timer: 3500 });
    }

    function startWorkflowBusy(button, busyText)
    {
        workflowBusy = true;

        document.querySelectorAll('.wf-action').forEach(el => { el.disabled = true; });
        setButtonLoading(button, busyText);
    }

    function endWorkflowBusy(button)
    {
        workflowBusy = false;

        resetButtonLoading(button);
        document.querySelectorAll('.wf-action').forEach(el => { el.disabled = false; });

        // Controls that are only enabled by a choice re-check themselves.
        if (typeof onUpdateStatusChoice === 'function' && document.getElementById('updateStatusConfirmBtn')) onUpdateStatusChoice();
    }

    function showWorkflowSuccess(button, successText)
    {
        button.classList.remove('is-busy', 'is-loading');
        button.classList.add('is-success-state');
        button.innerHTML = '<i class="mdi mdi-check-circle-outline"></i><span>' + escapeHtml(successText) + '</span>';
    }

    /*
    * POSTs one workflow action. opts: url, payload, button (the
    * control that was clicked), busyText, successText, errorEl
    * (optional inline error box - otherwise a toast is used).
    */
    function runWorkflowAction({ url, method = 'POST', payload, button, busyText, successText, errorEl, fieldErrors = {}, onSuccess = null })
    {
        if (workflowBusy) return;

        if (errorEl) errorEl.hidden = true;

        startWorkflowBusy(button, busyText);

        const fail = message => {
            endWorkflowBusy(button);

            if (errorEl) {
                errorEl.textContent = message;
                errorEl.hidden = false;
            } else {
                workflowErrorToast(message);
            }
        };

        fetch(url, {
            method: method,
            headers: {
                'X-CSRF-TOKEN': csrfToken(),
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(payload || {}),
        })
        .then(res => res.json().catch(() => ({})).then(body => ({ ok: res.ok, body })))
        .then(({ ok, body }) => {
            if (!ok) {
                const errors = Object.assign({}, body && body.errors);

                // Errors for a field in fieldErrors show under that field.
                const fieldKeys = Object.keys(errors).filter(key => fieldErrors[key]);
                fieldKeys.forEach(key => {
                    setFieldError(fieldErrors[key], errors[key][0]);
                    delete errors[key];
                });

                const firstError = Object.values(errors)[0];

                if (fieldKeys.length && !firstError) {
                    endWorkflowBusy(button);
                    fieldErrors[fieldKeys[0]].focus();
                    return;
                }

                fail((firstError && firstError[0]) || (body && body.message) || 'Something went wrong. Please try again.');
                return;
            }

            // A Multiple Site draft just submitted into its batch of site
            // leads - this lead's own ID changed, so go to its new page.
            if (body && body.expanded && body.lead_id) {
                showWorkflowSuccess(button, successText);
                window.location.href = `{{ url('/leads') }}/${body.lead_id}`;
                return;
            }

            // onSuccess: the caller updates the page itself - no reload,
            // so whatever else the user has chosen on the page stays.
            if (typeof onSuccess === 'function') {
                endWorkflowBusy(button);
                onSuccess(body);
                successToast(body.message || successText);
                return;
            }

            // Stays disabled (workflowBusy) until the reload.
            showWorkflowSuccess(button, successText);
            reloadAfterToast(body.message || successText);
        })
        .catch(() => fail('Could not reach the server. Please check your connection and try again.'));
    }

    /*
    * The project's soft confirmation alert (same popup as the delete
    * confirmations on this page) for non-destructive actions.
    * tone: 'primary' | 'warning'. textHtml must already be escaped.
    * Returns the SweetAlert promise.
    */
    function softConfirm({ icon, tone, title, textHtml, confirmText })
    {
        return Swal.fire({
            html: `
                <div class="swal-delete-icon tone-${tone}">
                    <i class="mdi ${icon}"></i>
                </div>
                <h2 class="swal-delete-title">${escapeHtml(title)}</h2>
                <p class="swal-delete-text">${textHtml}</p>
            `,
            showCancelButton: true,
            confirmButtonText: confirmText,
            cancelButtonText: 'Cancel',
            buttonsStyling: false,
            reverseButtons: true,
            customClass: {
                popup: 'swal-leads-popup',
                confirmButton: tone === 'warning' ? 'swal-btn-warning' : 'swal-btn-primary',
                cancelButton: 'swal-btn-cancel',
            },
        });
    }

    /*
    * Update Lead Status - Hold / Lost / Close, one control. What
    * each choice says on the confirm button, while it runs, and on
    * success:
    */
    const UPDATE_STATUS_TEXT = {
        hold:   { confirm: 'Put on Hold',   busy: 'Putting lead on hold...', done: 'Lead put on hold', note: 'Note (optional)' },
        lost:   { confirm: 'Mark as Lost',  busy: 'Marking lead as lost...', done: 'Lead marked as lost', note: 'Reason (required)' },
        closed: { confirm: 'Close Lead',    busy: 'Closing lead...',         done: 'Lead closed', note: 'Closing note (optional)' },
    };

    function selectedUpdateStatus()
    {
        const checked = document.querySelector('input[name="amStatus"]:checked');
        return checked ? checked.value : null;
    }

    function openUpdateStatusModal()
    {
        openWorkflowModal('updateStatusModal');
        onUpdateStatusChoice();
    }

    function onUpdateStatusChoice()
    {
        const status = selectedUpdateStatus();
        const button = document.getElementById('updateStatusConfirmBtn');
        const noteLabel = document.getElementById('updateStatusNoteLabel');

        if (!button || workflowBusy) return;

        button.disabled = !status;
        button.textContent = status ? UPDATE_STATUS_TEXT[status].confirm : 'Select a status';
        noteLabel.textContent = (status ? UPDATE_STATUS_TEXT[status].note : 'Note (optional)') + ' - saved to Notes & Documents';
        document.getElementById('updateStatusError').hidden = true;
    }

    function submitUpdateStatus()
    {
        const status = selectedUpdateStatus();
        const errorBox = document.getElementById('updateStatusError');
        const note = document.getElementById('updateStatusNote').value;

        if (!status) {
            errorBox.textContent = 'Please choose Hold, Lost or Close.';
            errorBox.hidden = false;
            return;
        }

        if (status === 'lost' && !note.trim()) {
            errorBox.textContent = 'Please enter the reason this lead was lost.';
            errorBox.hidden = false;
            return;
        }

        const run = () => runWorkflowAction({
            url: @json(route('leads.accountManagerStatus', $lead)),
            payload: { status, note },
            button: document.getElementById('updateStatusConfirmBtn'),
            busyText: UPDATE_STATUS_TEXT[status].busy,
            successText: UPDATE_STATUS_TEXT[status].done,
            errorEl: errorBox,
        });

        // Closing is final - make the user confirm it first.
        if (status === 'closed') {
            softConfirm({
                icon: 'mdi-alert-outline',
                tone: 'warning',
                title: 'Close this lead?',
                textHtml: `Once Lead <strong>#${escapeHtml(@json($lead->display_id))}</strong> is closed, it <strong>cannot be reopened or recovered</strong>. Are you sure you want to continue?`,
                confirmText: 'Yes, Close Lead',
            }).then(result => {
                if (result.isConfirmed) run();
            });
            return;
        }

        run();
    }

    /*
    * ============================================================
    * NOTES & DOCUMENTS - one feed (LeadActivity), rendered as two
    * lists. `feedItems` is kept as the source of truth and both
    * lists are re-rendered from it on every change - simpler and
    * more reliable than patching two DOM lists by hand.
    * ============================================================
    */
    function hasNoteContent(item)
    {
        return !!(item.content && item.content.trim().length);
    }

    function hasAttachedFile(item)
    {
        return !!item.file_path;
    }

    // Edit is for text notes only - typed under "Other" (or an older
    // note with no type). An uploaded document can only be deleted.
    // Mirrors LeadActivity::isEditableNote().
    function isEditableNote(item)
    {
        const isOtherOrUntyped = !item.document_type || item.document_type === @json(\App\Models\LeadActivity::DOCUMENT_TYPE_OTHER);
        const text = (item.content || '').replace(/<[^>]*>/g, '').trim();

        return isOtherOrUntyped && text.length > 0;
    }

    function formatFeedWhen(iso)
    {
        return new Date(iso).toLocaleString('en-GB', {
            day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit',
            hour12: false, timeZone: 'Europe/London',
        });
    }

    function formatFileSize(bytes)
    {
        if (!bytes) return '';
        const kb = bytes / 1024;
        if (kb < 1024) return `${kb.toFixed(0)} KB`;
        return `${(kb / 1024).toFixed(1)} MB`;
    }

    function renderItemActions(item)
    {
        // Workflow notes (pricing decisions, Hold / Lost / Close) are a permanent record.
        if (item.workflow_action) return '';

        const isOwner = Number(item.created_by) === Number(currentUserId);
        if (!isOwner && !isAdmin) return '';

        const editButton = isEditableNote(item) ? `
                <button type="button" class="activity-action-btn" data-tooltip="Edit" onclick="openEditModal(${item.id})">
                    <i class="mdi mdi-pencil-box"></i>
                </button>` : '';

        return `
            <div class="activity-actions">${editButton}
                <button type="button" class="activity-action-btn activity-action-danger" data-tooltip="Delete" onclick="deleteActivity(${item.id})">
                    <i class="mdi mdi-delete"></i>
                </button>
            </div>
        `;
    }

    function workflowNoteBadge(item)
    {
        if (!item.workflow_action) return '';

        const label = {
            closed: 'Lead Closed',
            sent_back: @json($lead->relabel('Sent Back to AE')),
            resubmitted: 'Resubmitted to MIS',
            stage_changed: 'Stage Changed',
            hold: 'Lead On Hold',
            lost: 'Lead Lost',
            pricing_approved: 'Pricing Approved',
            pricing_declined: 'Pricing Declined',
        }[item.workflow_action] || 'Workflow';

        return `<span class="workflow-note-badge workflow-note-${item.workflow_action}"><i class="mdi mdi-lock-outline"></i> ${label}</span>`;
    }

    function documentTypeBadge(item)
    {
        if (!item.document_type_label) return '';

        return `<span class="document-type-badge"><i class="mdi mdi-tag-outline"></i> ${escapeHtml(item.document_type_label)}</span>`;
    }

    function renderNoteItem(item)
    {
        const when = formatFeedWhen(item.created_at);

        const fileBlock = hasAttachedFile(item) ? `
            <a class="activity-file-chip" href="/storage/${item.file_path}" target="_blank">
                <i class="mdi mdi-paperclip"></i> ${escapeHtml(item.original_name)}
            </a>
        ` : '';

        return `
            <div class="activity-row" data-activity-id="${item.id}" data-raw-content="${item.content ? encodeURIComponent(item.content) : ''}">
                <div class="activity-row-main">
                    <div class="activity-meta">
                        <span class="activity-user">${escapeHtml(item.creator?.name ?? 'Unknown')}</span>
                        <span class="activity-dot">&middot;</span>
                        <span>${when}</span>
                        ${workflowNoteBadge(item)}
                        ${documentTypeBadge(item)}
                    </div>
                    <div class="activity-content">${item.content}</div>
                    ${fileBlock}
                </div>
                ${renderItemActions(item)}
            </div>
        `;
    }

    function renderDocumentItem(item)
    {
        const when = formatFeedWhen(item.created_at);
        const sizeLabel = formatFileSize(item.file_size);

        return `
            <div class="activity-row document-row" data-activity-id="${item.id}" data-raw-content="${item.content ? encodeURIComponent(item.content) : ''}">
                <div class="document-icon"><i class="mdi mdi-file-document-outline"></i></div>
                <div class="activity-row-main">
                    <a class="document-name" href="/storage/${item.file_path}" target="_blank">${escapeHtml(item.original_name)}</a>
                    <div class="activity-meta">
                        <span class="activity-user">${escapeHtml(item.creator?.name ?? 'Unknown')}</span>
                        <span class="activity-dot">&middot;</span>
                        <span>${when}</span>
                        ${sizeLabel ? `<span class="activity-dot">&middot;</span><span>${sizeLabel}</span>` : ''}
                        ${documentTypeBadge(item)}
                    </div>
                </div>
                ${renderItemActions(item)}
            </div>
        `;
    }

    /*
    * One combined list - each item renders as a note row (if it has
    * text, attachment shown inline within it) or a document row (if
    * it's file-only). feedItems is already newest-first (backend
    * orders by latest()), and upsert/remove below keep it that way.
    */
    function renderFeedLists(items)
    {
        const feed = document.getElementById('activityFeed');

        feed.innerHTML = items.length
            ? items.map(item => hasNoteContent(item) ? renderNoteItem(item) : renderDocumentItem(item)).join('')
            : '<div class="feed-empty">No notes or documents yet.</div>';

        document.getElementById('feedCount').textContent = items.length;
    }

    function loadFeed()
    {
        const feed = document.getElementById('activityFeed');
        feed.innerHTML = '<div class="feed-empty">Loading...</div>';

        fetch(`/leads/${leadId}/activities`, { headers: { 'Accept': 'application/json' } })
            .then(res => res.json())
            .then(items => {
                feedItems = items;
                renderFeedLists(feedItems);
            })
            .catch(err => {
                feed.innerHTML = '<div class="alert alert-danger">Unable to load notes and documents.</div>';
                console.error(err);
            });
    }

    function upsertActivityItem(item)
    {
        const idx = feedItems.findIndex(i => i.id === item.id);

        if (idx >= 0) {
            feedItems[idx] = item;
        } else {
            feedItems.unshift(item);
        }

        renderFeedLists(feedItems);
    }

    function removeActivityItem(id)
    {
        feedItems = feedItems.filter(i => i.id !== id);
        renderFeedLists(feedItems);
    }

    /*
    * Choose-file control - a hidden native input triggered by the
    * visible "Browse" button, with the chosen filename mirrored
    * into a readonly text field. Same pattern already used on the
    * Agency/Users/Profile pages; wired directly here (rather than
    * relying on assets/js/file-upload.js) since that shared script
    * isn't actually included by the app's layout.
    */
    function resetDocumentFileField()
    {
        const nameField = document.getElementById('documentFileName');
        nameField.value = '';
        nameField.classList.remove('has-file');
    }

    document.addEventListener('DOMContentLoaded', function () {
        const fileInput = document.getElementById('documentFile');
        const fieldWrapper = document.getElementById('documentFileField');
        const nameField = document.getElementById('documentFileName');

        if (!fileInput || !fieldWrapper || !nameField) return;

        // One click target for the whole control - the readonly
        // text area and the Browse button both bubble up here, so
        // there's no separate listener needed per element.
        fieldWrapper.addEventListener('click', () => fileInput.click());

        fileInput.addEventListener('change', () => {
            if (fileInput.files.length) {
                nameField.value = fileInput.files[0].name;
                nameField.classList.add('has-file');
            } else {
                resetDocumentFileField();
            }
        });
    });

    /*
    * CONTRACT - one or more documents per upload
    * (POST /leads/{lead}/contracts), same picker as Notes & Documents
    * but with `multiple`; the page reloads (after a toast) so the list
    * and its count show the new files.
    */
    document.addEventListener('DOMContentLoaded', function () {
        const fileInput = document.getElementById('contractFiles');
        const fieldWrapper = document.getElementById('contractFileField');
        const nameField = document.getElementById('contractFileName');

        if (!fileInput || !fieldWrapper || !nameField) return;

        fieldWrapper.addEventListener('click', () => fileInput.click());

        const chosen = document.getElementById('contractChosen');

        fileInput.addEventListener('change', () => {
            const files = Array.from(fileInput.files);

            nameField.value = files.length === 1 ? files[0].name : (files.length ? files.length + ' files chosen' : '');
            nameField.classList.toggle('has-file', files.length > 0);

            // Every chosen file as a chip, so a multi-file pick can be checked before uploading.
            chosen.innerHTML = files.map(f => `<span class="activity-file-chip"><i class="mdi mdi-paperclip"></i>${escapeHtml(f.name)} &middot; ${formatFileSize(f.size)}</span>`).join('');
            chosen.hidden = files.length < 2;
        });
    });

    function uploadContracts()
    {
        const fileInput = document.getElementById('contractFiles');
        const errorBox = document.getElementById('contractError');
        const button = document.getElementById('contractUploadBtn');

        errorBox.hidden = true;

        if (!fileInput.files.length) {
            errorBox.textContent = 'Please choose at least one contract document.';
            errorBox.hidden = false;
            return;
        }

        const formData = new FormData();
        Array.from(fileInput.files).forEach(file => formData.append('files[]', file));

        setButtonLoading(button, 'Uploading...');

        fetch(@json(route('leads.contracts.store', $lead)), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken(), 'Accept': 'application/json' },
            body: formData,
        })
        .then(res => res.json().catch(() => ({})).then(body => ({ ok: res.ok, body })))
        .then(({ ok, body }) => {
            if (!ok) {
                const firstError = body && body.errors && Object.values(body.errors)[0];
                resetButtonLoading(button);
                errorBox.textContent = (firstError && firstError[0]) || (body && body.message) || 'Could not upload the documents. Please try again.';
                errorBox.hidden = false;
                return;
            }

            reloadAfterToast(body.message || 'Contract uploaded');
        })
        .catch(() => {
            resetButtonLoading(button);
            errorBox.textContent = 'Could not reach the server. Please check your connection and try again.';
            errorBox.hidden = false;
        });
    }

@if($canEditApplicants)
    @php
        $applicantsData = $applicants->map(fn ($applicant) => [
            'name' => $applicant->name ?? '',
            'date_of_birth' => $applicant->date_of_birth?->format('Y-m-d') ?? '',
            'email' => $applicant->email ?? '',
            'mobile_no' => $applicant->mobile_no ?? '',
            'home_owner_status' => $applicant->home_owner_status,
            'addresses' => $applicant->addresses->map(fn ($address) => [
                'address' => $address->address,
                'living_since' => $address->living_since->format('Y-m-d'),
            ])->values()->all(),
        ])->values()->all();
    @endphp
    /*
    * APPLICANT & ADDRESS DETAILS (NFS) - an editor for the main
    * applicant (index 0 - their personal details are the lead's) and
    * every other owner / director. Typing updates applicantsState;
    * adding / removing a person or address re-renders. Saved as a whole
    * (PUT leads.applicants.update); the server checks the same 3-year
    * address history rule shown live here.
    */
    const APPLICANT_STATUSES = @json(\App\Models\LeadApplicant::HOME_OWNER_STATUSES);
    const APPLICANT_HISTORY_YEARS = {{ \App\Models\LeadApplicant::HISTORY_YEARS }};
    const APPLICANT_PRIMARY_NAME = @json($lead->customer_name ?? $lead->contact_person ?? '');
    const SAVED_APPLICANTS = @json($applicantsData);

    let applicantsState = [];

    const blankAddress = () => ({ address: '', living_since: '' });
    const blankApplicant = () => ({ name: '', date_of_birth: '', email: '', mobile_no: '', home_owner_status: '', addresses: [blankAddress()] });

    function todayIso()
    {
        const d = new Date();

        return [d.getFullYear(), String(d.getMonth() + 1).padStart(2, '0'), String(d.getDate()).padStart(2, '0')].join('-');
    }

    // Whole months from fromIso to toIso (today by default).
    function monthsBetween(fromIso, toIso)
    {
        const [fy, fm, fd] = fromIso.split('-').map(Number);
        const [ty, tm, td] = (toIso || todayIso()).split('-').map(Number);

        let months = (ty - fy) * 12 + (tm - fm);
        if (td < fd) months--;

        return Math.max(0, months);
    }

    function periodText(months)
    {
        const y = Math.floor(months / 12);
        const m = months % 12;
        const parts = [];

        if (y) parts.push(y + (y === 1 ? ' year' : ' years'));
        if (m) parts.push(m + (m === 1 ? ' month' : ' months'));

        return parts.length ? parts.join(' ') : 'less than a month';
    }

    function applicantCoverage(person)
    {
        const dates = person.addresses.map(a => a.living_since).filter(Boolean).sort();

        if (!dates.length) return { complete: false, text: 'Enter the Living Since date to check the ' + APPLICANT_HISTORY_YEARS + '-year address history.' };

        const months = monthsBetween(dates[0]);

        // The same rule as the server: the oldest address started on or before today minus 3 years.
        const complete = dates[0] <= todayIso().replace(/^\d{4}/, y => String(Number(y) - APPLICANT_HISTORY_YEARS));

        return complete
            ? { complete: true, text: 'Address history covers ' + periodText(months) + ' - ' + APPLICANT_HISTORY_YEARS + ' years complete.' }
            : { complete: false, text: 'Address history covers only ' + periodText(months) + ' - add the previous address to complete ' + APPLICANT_HISTORY_YEARS + ' years.' };
    }

    function applicantFieldHtml(i, field, label, type, value, extra = '')
    {
        return `<div>
            <label class="form-label">${label}</label>
            <input type="${type}" class="form-control" data-person="${i}" data-field="${field}" value="${escapeHtml(value || '')}" ${extra}>
            <span class="applicant-field-error" data-error="applicants.${i}.${field}" hidden></span>
        </div>`;
    }

    function applicantHtml(person, i)
    {
        const primary = i === 0;
        const title = primary
            ? 'Main Applicant' + (APPLICANT_PRIMARY_NAME ? ' - ' + escapeHtml(APPLICANT_PRIMARY_NAME) : '')
            : 'Owner / Director ' + i;

        const personal = primary ? '' : `<div class="applicant-editor-grid">
            ${applicantFieldHtml(i, 'name', 'Name <span class="text-danger">*</span>', 'text', person.name, 'maxlength="255"')}
            ${applicantFieldHtml(i, 'date_of_birth', 'Date of Birth <span class="text-danger">*</span>', 'date', person.date_of_birth, `max="${todayIso()}"`)}
            ${applicantFieldHtml(i, 'email', 'Email', 'email', person.email, 'maxlength="255"')}
            ${applicantFieldHtml(i, 'mobile_no', 'Mobile (10 digits)', 'text', person.mobile_no, 'maxlength="10" inputmode="numeric"')}
        </div>`;

        const statusOptions = APPLICANT_STATUSES.map(status =>
            `<option value="${escapeHtml(status)}" ${person.home_owner_status === status ? 'selected' : ''}>${escapeHtml(status)}</option>`
        ).join('');

        const addresses = person.addresses.map((address, j) => `<div class="applicant-editor-address">
            <div>
                <label class="form-label">${j === 0 ? 'Current Home Address' : 'Previous Address ' + j} <span class="text-danger">*</span></label>
                <textarea class="form-control" rows="2" maxlength="2000" data-person="${i}" data-address="${j}" data-field="address">${escapeHtml(address.address || '')}</textarea>
                <span class="applicant-field-error" data-error="applicants.${i}.addresses.${j}.address" hidden></span>
            </div>
            <div>
                <label class="form-label">Living Since <span class="text-danger">*</span></label>
                <input type="date" class="form-control" max="${todayIso()}" data-person="${i}" data-address="${j}" data-field="living_since" value="${escapeHtml(address.living_since || '')}">
                <span class="applicant-field-error" data-error="applicants.${i}.addresses.${j}.living_since" hidden></span>
            </div>
            ${j === 0 ? '<span></span>' : `<button type="button" class="applicant-remove-btn is-icon" title="Remove address" onclick="removeApplicantAddress(${i}, ${j})"><i class="mdi mdi-close-circle-outline"></i></button>`}
        </div>`).join('');

        const coverage = applicantCoverage(person);

        return `<div class="applicant-editor-person">
            <div class="applicant-editor-head">
                <strong>${title}</strong>
                ${primary ? '' : `<button type="button" class="applicant-remove-btn" onclick="removeApplicant(${i})"><i class="mdi mdi-delete-outline"></i> Remove</button>`}
            </div>
            ${personal}
            <div class="applicant-editor-grid">
                <div>
                    <label class="form-label">Home Owner Status <span class="text-danger">*</span></label>
                    <select class="form-select" data-person="${i}" data-field="home_owner_status">
                        <option value="">Select status</option>
                        ${statusOptions}
                    </select>
                    <span class="applicant-field-error" data-error="applicants.${i}.home_owner_status" hidden></span>
                </div>
            </div>
            ${addresses}
            <div class="applicant-coverage ${coverage.complete ? 'is-complete' : ''}" id="applicantCoverage${i}">
                <span><i class="mdi ${coverage.complete ? 'mdi-check-circle-outline' : 'mdi-alert-outline'}"></i> <span class="applicant-coverage-text">${coverage.text}</span></span>
                <button type="button" class="ls2-btn-outline" onclick="addApplicantAddress(${i})"><i class="mdi mdi-plus"></i> Add Previous Address</button>
            </div>
            <span class="applicant-field-error" data-error="applicants.${i}.addresses" hidden></span>
        </div>`;
    }

    function renderApplicantsEditor()
    {
        document.getElementById('applicantsEditor').innerHTML = applicantsState.map(applicantHtml).join('');
    }

    function refreshApplicantCoverage(i)
    {
        const box = document.getElementById('applicantCoverage' + i);
        if (!box) return;

        const coverage = applicantCoverage(applicantsState[i]);
        box.classList.toggle('is-complete', coverage.complete);
        box.querySelector('.mdi').className = 'mdi ' + (coverage.complete ? 'mdi-check-circle-outline' : 'mdi-alert-outline');
        box.querySelector('.applicant-coverage-text').textContent = coverage.text;
    }

    function openApplicantsEditor()
    {
        applicantsState = SAVED_APPLICANTS.length
            ? JSON.parse(JSON.stringify(SAVED_APPLICANTS))
            : [blankApplicant()];

        document.getElementById('applicantsError').hidden = true;
        renderApplicantsEditor();
        openWorkflowModal('applicantsModal');
    }

    function addApplicant()
    {
        applicantsState.push(blankApplicant());
        renderApplicantsEditor();
    }

    function removeApplicant(i)
    {
        applicantsState.splice(i, 1);
        renderApplicantsEditor();
    }

    function addApplicantAddress(i)
    {
        applicantsState[i].addresses.push(blankAddress());
        renderApplicantsEditor();
    }

    function removeApplicantAddress(i, j)
    {
        applicantsState[i].addresses.splice(j, 1);
        renderApplicantsEditor();
    }

    document.addEventListener('input', applicantFieldChanged);
    document.addEventListener('change', applicantFieldChanged);

    function applicantFieldChanged(e)
    {
        const el = e.target;
        if (!el.closest || !el.closest('#applicantsEditor') || el.dataset.person === undefined) return;

        const person = applicantsState[Number(el.dataset.person)];

        if (el.dataset.address !== undefined) {
            person.addresses[Number(el.dataset.address)][el.dataset.field] = el.value;
        } else {
            person[el.dataset.field] = el.value;
        }

        if (el.dataset.field === 'living_since') refreshApplicantCoverage(Number(el.dataset.person));
    }

    function saveApplicants()
    {
        const button = document.getElementById('saveApplicantsBtn');
        const errorBox = document.getElementById('applicantsError');

        if (workflowBusy) return;

        errorBox.hidden = true;
        document.querySelectorAll('#applicantsEditor [data-error]').forEach(el => { el.hidden = true; el.textContent = ''; });

        startWorkflowBusy(button, 'Saving...');

        fetch(@json(route('leads.applicants.update', $lead)), {
            method: 'PUT',
            headers: { 'X-CSRF-TOKEN': csrfToken(), 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ applicants: applicantsState }),
        })
        .then(res => res.json().catch(() => ({})).then(body => ({ ok: res.ok, body })))
        .then(({ ok, body }) => {
            if (ok) {
                showWorkflowSuccess(button, 'Saved');
                reloadAfterToast(body.message || 'Details saved');
                return;
            }

            endWorkflowBusy(button);

            // Each error under its own field; anything without one in the summary.
            let first = null;
            let unplaced = null;

            Object.entries((body && body.errors) || {}).forEach(([key, messages]) => {
                const slot = document.querySelector(`#applicantsEditor [data-error="${key}"]`);

                if (slot) {
                    slot.textContent = messages[0];
                    slot.hidden = false;
                    first = first || slot;
                } else {
                    unplaced = unplaced || messages[0];
                }
            });

            if (unplaced || !first) {
                errorBox.textContent = unplaced || (body && body.message) || 'Could not save the details. Please try again.';
                errorBox.hidden = false;
            } else {
                errorBox.textContent = 'Please correct the highlighted fields.';
                errorBox.hidden = false;
            }

            if (first) first.scrollIntoView({ behavior: 'smooth', block: 'center' });
        })
        .catch(() => {
            endWorkflowBusy(button);
            errorBox.textContent = 'Could not reach the server. Please check your connection and try again.';
            errorBox.hidden = false;
        });
    }
@endif

    /*
    * VOICE LOG (NFS) - one or more recordings per upload
    * (POST /leads/{lead}/voice-logs), same picker as Contract; the page
    * reloads (after a toast) so the new recordings show with a player.
    */
    document.addEventListener('DOMContentLoaded', function () {
        const fileInput = document.getElementById('voiceLogFiles');
        const fieldWrapper = document.getElementById('voiceLogFileField');
        const nameField = document.getElementById('voiceLogFileName');
        const chosen = document.getElementById('voiceLogChosen');

        if (!fileInput || !fieldWrapper || !nameField) return;

        fieldWrapper.addEventListener('click', () => fileInput.click());

        fileInput.addEventListener('change', () => {
            const files = Array.from(fileInput.files);

            nameField.value = files.length === 1 ? files[0].name : (files.length ? files.length + ' recordings chosen' : '');
            nameField.classList.toggle('has-file', files.length > 0);

            chosen.innerHTML = files.map(f => `<span class="activity-file-chip"><i class="mdi mdi-microphone-outline"></i>${escapeHtml(f.name)} &middot; ${formatFileSize(f.size)}</span>`).join('');
            chosen.hidden = files.length < 2;
        });
    });

    // Only one recording plays at a time.
    document.addEventListener('play', function (e) {
        if (!e.target.classList || !e.target.classList.contains('voice-log-player')) return;

        document.querySelectorAll('.voice-log-player').forEach(player => {
            if (player !== e.target) player.pause();
        });
    }, true);

    function uploadVoiceLogs()
    {
        const fileInput = document.getElementById('voiceLogFiles');
        const errorBox = document.getElementById('voiceLogError');
        const button = document.getElementById('voiceLogUploadBtn');

        errorBox.hidden = true;

        if (!fileInput.files.length) {
            errorBox.textContent = 'Please choose at least one recording.';
            errorBox.hidden = false;
            return;
        }

        const formData = new FormData();
        Array.from(fileInput.files).forEach(file => formData.append('files[]', file));

        setButtonLoading(button, 'Uploading...');

        fetch(@json(route('leads.voice-logs.store', $lead)), {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrfToken(), 'Accept': 'application/json' },
            body: formData,
        })
        .then(res => res.json().catch(() => ({})).then(body => ({ ok: res.ok, status: res.status, body })))
        .then(({ ok, status, body }) => {
            if (!ok) {
                const firstError = body && body.errors && Object.values(body.errors)[0];
                resetButtonLoading(button);
                errorBox.textContent = (firstError && firstError[0])
                    || (status === 413 ? 'The recordings are too large to upload in one go. Please upload fewer at a time.' : null)
                    || (body && body.message)
                    || 'Could not upload the recordings. Please try again.';
                errorBox.hidden = false;
                return;
            }

            reloadAfterToast(body.message || 'Voice log uploaded');
        })
        .catch(() => {
            resetButtonLoading(button);
            errorBox.textContent = 'Could not reach the server. Please check your connection and try again.';
            errorBox.hidden = false;
        });
    }

    /*
    * Document Type: names the upload ("Upload LOA", ...) - a document
    * is required for every type.
    */
    function applyDocumentType()
    {
        const type = document.getElementById('documentType').value;

        toggleOtherDocumentNote(type);

        document.getElementById('documentTypeHint').hidden = !!type;

        const label = document.getElementById('documentType').selectedOptions[0].textContent.trim();
        document.getElementById('documentFileLabel').textContent = type ? `Upload ${label}` : 'Upload Document';
    }

    /*
    * NFS "Other Documents" - a TinyMCE description box, shown and
    * required only for that type. Started on first use.
    */
    const OTHER_NOTE_REQUIRED = @json($lead->isNfs());
    const OTHER_DOCUMENT_TYPE = @json(\App\Models\LeadActivity::DOCUMENT_TYPE_OTHER);
    let otherNoteEditor = null;

    function needsOtherNote(type)
    {
        return OTHER_NOTE_REQUIRED && type === OTHER_DOCUMENT_TYPE;
    }

    function toggleOtherDocumentNote(type)
    {
        const field = document.getElementById('otherDocumentNoteField');
        if (!field) return;

        field.hidden = !needsOtherNote(type);

        if (!field.hidden && !otherNoteEditor && window.tinymce) {
            tinymce.init({
                selector: '#otherDocumentNote',
                license_key: 'gpl',
                menubar: false,
                branding: false,
                promotion: false,
                height: 220,
                plugins: 'lists link autolink',
                toolbar: 'undo redo | bold italic underline | bullist numlist | link | removeformat',
                valid_elements: 'p,br,strong/b,em/i,u,s,ul,ol,li,a[href|target|rel],blockquote',
                link_default_target: '_blank',
                setup: editor => { otherNoteEditor = editor; },
            });
        }
    }

    function otherNoteHtml()
    {
        if (otherNoteEditor) return otherNoteEditor.getContent().trim();
        return (document.getElementById('otherDocumentNote')?.value || '').trim();
    }

    function otherNoteIsBlank(html)
    {
        const box = document.createElement('div');
        box.innerHTML = html;
        return box.textContent.replace(/\u00a0/g, ' ').trim() === '';
    }

    function composerError(message)
    {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'error',
            title: message,
            showConfirmButton: false,
            timer: 2400,
            timerProgressBar: true,
        });
    }

    function sendActivity()
    {
        const documentType = document.getElementById('documentType').value;

        const fileInput = document.getElementById('documentFile');
        const hasFile = fileInput.files.length > 0;

        if (!documentType) {
            composerError('Please select a document type.');
            return;
        }

        if (!hasFile) {
            composerError('Please choose a document to upload.');
            return;
        }

        const noteHtml = needsOtherNote(documentType) ? otherNoteHtml() : '';

        if (needsOtherNote(documentType) && otherNoteIsBlank(noteHtml)) {
            composerError('Please enter the description for Other Documents.');
            otherNoteEditor?.focus();
            return;
        }

        const btn = document.getElementById('sentBtn');
        if (btn.classList.contains('is-loading')) return;
        setButtonLoading(btn, 'Uploading...');

        const formData = new FormData();
        formData.append('document_type', documentType);
        formData.append('file', fileInput.files[0]);
        if (noteHtml) formData.append('content', noteHtml);

        fetch(`/leads/${leadId}/activities`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken(),
                'Accept': 'application/json',
            },
            body: formData,
        })
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                fileInput.value = '';
                resetDocumentFileField();
                otherNoteEditor?.setContent('');
                document.getElementById('documentType').value = '';
                applyDocumentType();
                upsertActivityItem(result.activity);
                loadLogs();
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Document uploaded successfully.',
                    showConfirmButton: false,
                    timer: 1800,
                    timerProgressBar: true,
                });
            } else {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: (result.errors && Object.values(result.errors)[0]?.[0]) || result.message || 'Unable to save.',
                    showConfirmButton: false,
                    timer: 2400,
                    timerProgressBar: true,
                });
            }
        })
        .catch(err => {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: 'Unable to save. Please try again.',
                showConfirmButton: false,
                timer: 2400,
                timerProgressBar: true,
            });
            console.error(err);
        })
        .finally(() => resetButtonLoading(btn));
    }

    function openEditModal(id)
    {
        const row = document.querySelector(`[data-activity-id="${id}"]`);
        const raw = row?.dataset.rawContent ? decodeURIComponent(row.dataset.rawContent) : '';

        editingActivityId = id;
        quillEdit.root.innerHTML = raw;

        document.getElementById('editActivityModal').classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeEditModal()
    {
        document.getElementById('editActivityModal').classList.remove('show');
        document.body.style.overflow = '';
        editingActivityId = null;
    }

    function saveEditedActivity()
    {
        const contentHtml = quillEdit.root.innerHTML.trim();

        if (!contentHtml || contentHtml === '<p><br></p>') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: 'Note cannot be empty.',
                showConfirmButton: false,
                timer: 2400,
                timerProgressBar: true,
            });
            return;
        }

        const saveBtn = document.getElementById('saveActivityBtn');
        if (saveBtn.classList.contains('is-loading')) return;
        setButtonLoading(saveBtn, 'Saving...');

        fetch(`/lead-activities/${editingActivityId}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'Accept': 'application/json',
            },
            body: JSON.stringify({ content: contentHtml }),
        })
        .then(res => res.json())
        .then(result => {
            if (result.success) {
                upsertActivityItem(result.activity);
                closeEditModal();
                loadLogs();
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Notes updated successfully.',
                    showConfirmButton: false,
                    timer: 1800,
                    timerProgressBar: true,
                });
            } else {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'error',
                    title: result.message ?? 'Unable to update.',
                    showConfirmButton: false,
                    timer: 2400,
                    timerProgressBar: true,
                });
            }
        })
        .catch(err => {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'error',
                title: 'Unable to update.',
                showConfirmButton: false,
                timer: 2400,
                timerProgressBar: true,
            });
            console.error(err);
        })
        .finally(() => resetButtonLoading(saveBtn));
    }

    function deleteActivity(id)
    {
        const row = document.querySelector(`[data-activity-id="${id}"]`);
        const isDocument = row?.classList.contains('document-row');

        confirmWithLoading({
            html: `
                <div class="swal-delete-icon">
                    <i class="mdi mdi-trash-can-outline"></i>
                </div>
                <h2 class="swal-delete-title">Delete this ${isDocument ? 'document' : 'note'}?</h2>
                <p class="swal-delete-text">This action can't be undone.</p>
            `,
            showCancelButton: true,
            confirmButtonText: 'Delete',
            cancelButtonText: 'Cancel',
            buttonsStyling: false,
            reverseButtons: true,
            customClass: {
                popup: 'swal-leads-popup',
                confirmButton: 'swal-btn-danger',
                cancelButton: 'swal-btn-cancel',
            },
        }, 'Deleting...', () => fetch(`/lead-activities/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken(),
                'Accept': 'application/json',
            },
        })).then(result => {
            if (!result.isConfirmed) return;

            const { ok, data, error } = result.value;

            if (ok && data.success) {
                removeActivityItem(id);
                loadLogs();
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Notes deleted successfully.', showConfirmButton: false, timer: 1600, timerProgressBar: true });
            } else {
                if (error) console.error(error);
                Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: 'Unable to delete.', showConfirmButton: false, timer: 2400, timerProgressBar: true });
            }
        });
    }

    document.addEventListener('DOMContentLoaded', loadFeed);

    /*
    * ============================================================
    * LEAD LOGS - read-only console-style audit feed. Loaded once
    * on page load, same single-fetch pattern as loadFeed() above.
    * No edit/delete UI is ever wired to these entries - the log
    * is write-once. Only existing action/module values are used.
    * ============================================================
    */
    function logIcon(item)
    {
        const icons = {
            lead_created: 'mdi-plus-circle-outline',
            lead_updated: 'mdi-pencil-outline',
            lead_status_changed: 'mdi-flag-outline',
            lead_deleted: 'mdi-delete-outline',
            lead_restored: 'mdi-backup-restore',
            lead_viewed: 'mdi-eye-outline',
            note_created: 'mdi-note-plus-outline',
            note_updated: 'mdi-note-edit-outline',
            note_deleted: 'mdi-note-remove-outline',
            document_uploaded: 'mdi-file-upload-outline',
            document_deleted: 'mdi-file-remove-outline',
            reminder_created: 'mdi-bell-plus-outline',
            reminder_deleted: 'mdi-bell-remove-outline',
            lead_assigned: 'mdi-account-check-outline',
            lead_process_started: 'mdi-play-circle-outline',
            lead_moved_to_am: 'mdi-account-arrow-right-outline',
            lead_sent_back: 'mdi-undo-variant',
            lead_closed: 'mdi-check-circle-outline',
            lead_on_hold: 'mdi-pause-circle-outline',
            lead_lost: 'mdi-close-circle-outline',
            pricing_approved: 'mdi-check-decagram',
            pricing_declined: 'mdi-cash-remove',
        };

        return icons[item.action] || 'mdi-information-outline';
    }

    function logBadgeInfo(item)
    {
        const action = item.action || '';

        if (action === 'lead_status_changed') return { label: 'STATUS', cls: 'log-badge-status' };
        if (['lead_assigned', 'lead_process_started', 'lead_moved_to_am', 'lead_sent_back', 'lead_on_hold', 'lead_lost', 'lead_closed', 'pricing_approved', 'pricing_declined', 'lead_stage_changed'].includes(action)) return { label: 'WORKFLOW', cls: 'log-badge-status' };
        if (action === 'lead_viewed') return { label: 'INFO', cls: 'log-badge-info' };
        if (action === 'lead_restored') return { label: 'SYSTEM', cls: 'log-badge-system' };
        if (action === 'document_uploaded' || action === 'contract_uploaded' || action.endsWith('_created')) return { label: 'CREATE', cls: 'log-badge-create' };
        if (action.endsWith('_updated')) return { label: 'UPDATE', cls: 'log-badge-update' };
        if (action.endsWith('_deleted')) return { label: 'DELETE', cls: 'log-badge-delete' };

        return { label: (item.module || 'lead').toUpperCase(), cls: 'log-badge-info' };
    }

    function formatLogWhen(iso)
    {
        const d = new Date(iso);

        return {
            date: d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric', timeZone: 'Europe/London' }),
            // 'en-US' (not 'en-GB') so the AM/PM marker renders uppercase,
            // matching the "h:i A" convention used everywhere else in the app.
            time: d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true, timeZone: 'Europe/London' }),
        };
    }

    function renderLog(item)
    {
        const when = formatLogWhen(item.created_at);
        const badge = logBadgeInfo(item);
        const userName = escapeHtml(item.user_name || item.user?.name || 'Someone');

        return `
            <div class="log-row">
                <div class="log-row-time">
                    <span class="log-date">${when.date}</span>
                    <span class="log-time">${when.time}</span>
                </div>
                <span class="log-badge ${badge.cls}">${badge.label}</span>
                <div class="log-row-body">
                    <div class="log-row-desc">
                        <i class="mdi ${logIcon(item)}"></i>
                        ${escapeHtml(item.description)}
                    </div>
                    <div class="log-row-user">${userName}</div>
                </div>
            </div>
        `;
    }

    function loadLogs()
    {
        const feed = document.getElementById('activityLogFeed');
        const countBadge = document.getElementById('logsCountBadge');

        // Lead Logs is Admin / Super Admin only - nothing to load otherwise.
        if (!feed) return;

        feed.innerHTML = '<div class="logs-empty">Loading activity log...</div>';

        fetch(`/leads/${leadId}/logs`, { headers: { 'Accept': 'application/json' } })
            .then(res => res.json())
            .then(items => {
                if (countBadge) {
                    countBadge.textContent = items.length === 1 ? '1 log' : `${items.length} logs`;
                }

                if (!items.length) {
                    feed.innerHTML = '<div class="logs-empty">No activity recorded yet.</div>';
                    return;
                }

                feed.innerHTML = items.map(renderLog).join('');
            })
            .catch(err => {
                feed.innerHTML = '<div class="logs-empty logs-error">Unable to load the activity log.</div>';
                console.error(err);
            });
    }

    document.addEventListener('DOMContentLoaded', loadLogs);

    function openLogsModal()
    {
        document.getElementById('logsModal').classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeLogsModal()
    {
        document.getElementById('logsModal').classList.remove('show');
        document.body.style.overflow = '';
    }

    /*
    * ============================================================
    * PRICING (AU Savers only). Add/Edit forms are submitted via
    * fetch() (same pattern as Add Reminder above); Annual Spend is
    * recalculated live client-side as a preview using the exact same
    * formula as App\Support\LeadPricingCalculator, but the server's
    * calculation on save is always the value actually stored.
    * ============================================================
    */

    function pricingNumVal(id)
    {
        const el = document.getElementById(id);
        const value = el ? parseFloat(el.value) : NaN;
        return isNaN(value) ? 0 : value;
    }

    function togglePricingRateFields(prefix)
    {
        const rateTypeEl = document.getElementById(prefix + 'RateType');
        if (!rateTypeEl) return;

        const isMulti = rateTypeEl.value === 'multi';

        document.getElementById(prefix + 'SingleEacWrap').style.display = isMulti ? 'none' : '';

        ['DayWrap', 'EveningConsumptionWrap', 'NightConsumptionWrap', 'WeekendConsumptionWrap', 'TotalEacDisplayWrap', 'NightRateWrap', 'EveningRateWrap', 'WeekendRateWrap']
            .forEach(function (suffix) {
                document.getElementById(prefix + suffix).style.display = isMulti ? '' : 'none';
            });

        document.getElementById(prefix + 'UnitRateLabel').textContent = isMulti
            ? 'Day Unit Rate p/kWh'
            : 'Unit Rate p/kWh';

        recalculatePricingPreview(prefix);
    }

    function formatMoney(n)
    {
        return '£' + Number(n || 0).toFixed(2);
    }

    // Mirrors LeadPricing::contractTermLabel(): "3 years", or
    // "18 months" for a term that isn't whole years (older records).
    function contractTermLabel(months)
    {
        months = Number(months) || 0;
        if (!months) return '-';
        if (months % 12 === 0) {
            const years = months / 12;
            return `${years} ${years === 1 ? 'year' : 'years'}`;
        }
        return `${months} months`;
    }

    // Mirrors LeadPricingCalculator::totalContractValue(): Annual
    // Spend x the term in years. Null until a term is chosen.
    function totalContractValue(annualSpend, months)
    {
        months = Number(months) || 0;
        if (!months) return null;
        return Math.round(Number(annualSpend || 0) * (months / 12) * 100) / 100;
    }

    /*
    * Rate/charge fields go up to 4 decimal places (step="0.0001"),
    * but shouldn't be padded out with trailing zeros the user never
    * typed - 20.1 should read as "20.1p", not "20.10p". Rounds to 4dp
    * first (avoiding stray floating-point digits like
    * 20.099999999999998) then lets toString() drop trailing zeros.
    */
    function formatPence(n)
    {
        const rounded = Math.round((Number(n) || 0) * 10000) / 10000;
        return rounded.toString() + 'p';
    }

    function formatKwh(n)
    {
        return Number(n || 0).toLocaleString('en-GB', { maximumFractionDigits: 2 }) + ' kWh';
    }

    /*
    * Single source of truth (client-side) for turning a pricing
    * record's raw fields into the same Annual Spend figure and a
    * human-readable breakdown of how it was reached. Mirrors
    * App\Support\LeadPricingCalculator::annualSpend() exactly - kept
    * in sync manually since there's no shared JS/PHP calculation
    * layer in this app. Used by the live form preview, the current
    * pricing summary card and the pricing history list, so "how is
    * this calculated" always reads the same way everywhere it's shown.
    * The server always recalculates and stores the authoritative
    * figure independently in LeadPricingController before saving.
    */
    function computePricingBreakdown(d)
    {
        const uplift = Number(d.uplift_pence) || 0;
        const sc = Number(d.sc_pence_per_day) || 0;
        const standingCharge = (sc * 365) / 100;
        const lines = [];
        let formula;
        let total;
        let totalEac;

        if (d.rate_type === 'multi') {
            const day = Number(d.day_consumption_kwh) || 0;
            const evening = Number(d.evening_consumption_kwh) || 0;
            const night = Number(d.night_consumption_kwh) || 0;
            const weekend = Number(d.weekend_consumption_kwh) || 0;
            const dayBase = Number(d.unit_rate_pence) || 0;
            const eveningBase = Number(d.evening_unit_rate_pence) || 0;
            const nightBase = Number(d.night_unit_rate_pence) || 0;
            const weekendBase = Number(d.weekend_unit_rate_pence) || 0;

            const dayRate = dayBase + uplift;
            const eveningRate = eveningBase + uplift;
            const nightRate = nightBase + uplift;
            const weekendRate = weekendBase + uplift;

            const dayCost = (day * dayRate) / 100;
            const eveningCost = (evening * eveningRate) / 100;
            const nightCost = (night * nightRate) / 100;
            // Optional band - mirrors LeadPricingCalculator: no weekend
            // kWh, no weekend cost.
            const weekendCost = weekend > 0 ? (weekend * weekendRate) / 100 : 0;

            totalEac = day + evening + night + weekend;
            total = dayCost + eveningCost + nightCost + weekendCost + standingCharge;

            formula = `Annual Spend = [(Day kWh x Day Rate) + (Evening kWh x Evening Rate) + (Night kWh x Night Rate)${weekend > 0 ? ' + (Weekend kWh x Weekend Rate)' : ''}] / 100 + (SC p/day x 365 / 100)\n`
                + `Day Rate incl. Uplift = ${formatPence(dayBase)} base + ${formatPence(uplift)} uplift = ${formatPence(dayRate)}/kWh\n`
                + `Evening Rate incl. Uplift = ${formatPence(eveningBase)} base + ${formatPence(uplift)} uplift = ${formatPence(eveningRate)}/kWh\n`
                + `Night Rate incl. Uplift = ${formatPence(nightBase)} base + ${formatPence(uplift)} uplift = ${formatPence(nightRate)}/kWh`
                + (weekend > 0 ? `\nWeekend Rate incl. Uplift = ${formatPence(weekendBase)} base + ${formatPence(uplift)} uplift = ${formatPence(weekendRate)}/kWh` : '');

            lines.push({ label: `Day: ${formatKwh(day)} x ${formatPence(dayRate)}`, value: formatMoney(dayCost) });
            lines.push({ label: `Evening: ${formatKwh(evening)} x ${formatPence(eveningRate)}`, value: formatMoney(eveningCost) });
            lines.push({ label: `Night: ${formatKwh(night)} x ${formatPence(nightRate)}`, value: formatMoney(nightCost) });
            if (weekend > 0) {
                lines.push({ label: `Weekend: ${formatKwh(weekend)} x ${formatPence(weekendRate)}`, value: formatMoney(weekendCost) });
            }
        } else {
            totalEac = Number(d.total_eac_kwh) || 0;
            const base = Number(d.unit_rate_pence) || 0;
            const upliftedRate = base + uplift;
            const usageCost = (totalEac * upliftedRate) / 100;

            total = usageCost + standingCharge;

            formula = 'Annual Spend = Total EAC x (Unit Rate incl. Uplift / 100) + (SC p/day x 365 / 100)\n'
                + `Unit Rate incl. Uplift = ${formatPence(base)} base + ${formatPence(uplift)} uplift = ${formatPence(upliftedRate)}/kWh`;

            lines.push({ label: `Usage: ${formatKwh(totalEac)} x ${formatPence(upliftedRate)}`, value: formatMoney(usageCost) });
        }

        lines.push({ label: `Standing Charge: ${formatPence(sc)}/day x 365`, value: formatMoney(standingCharge) });

        const termMonths = Number(d.contract_term_months) || 0;
        const contractValue = totalContractValue(total, termMonths);

        if (contractValue !== null) {
            formula += `\nTotal Contract Value = Annual Spend x ${contractTermLabel(termMonths)}`;
        }

        return { formula, lines, total, totalEac, termMonths, contractValue };
    }

    function renderPricingCalcHtml(d)
    {
        const breakdown = computePricingBreakdown(d);

        const lineHtml = breakdown.lines.map(function (line) {
            return `
                <div class="pricing-calc-line">
                    <span>${escapeHtml(line.label)}</span>
                    <span>${line.value}</span>
                </div>
            `;
        }).join('');

        return `
            <h6>How this is calculated</h6>
            <div class="pricing-calc-formula">${escapeHtml(breakdown.formula)}</div>
            ${lineHtml}
            <div class="pricing-calc-line total">
                <span>Annual Spend</span>
                <span>${formatMoney(breakdown.total)}</span>
            </div>
            ${breakdown.contractValue !== null ? `
            <div class="pricing-calc-line total">
                <span>Total Contract Value (${escapeHtml(contractTermLabel(breakdown.termMonths))})</span>
                <span>${formatMoney(breakdown.contractValue)}</span>
            </div>` : ''}
        `;
    }

    function recalculatePricingPreview(prefix)
    {
        const data = collectPricingFormData(prefix);
        const breakdown = computePricingBreakdown(data);

        if (data.rate_type === 'multi') {
            document.getElementById(prefix + 'TotalEacDisplay').value = formatKwh(breakdown.totalEac);
        }

        document.getElementById(prefix + 'AnnualSpendPreview').textContent = formatMoney(breakdown.total);
        document.getElementById(prefix + 'ContractValuePreview').textContent = breakdown.contractValue !== null
            ? formatMoney(breakdown.contractValue)
            : '-';
        document.getElementById(prefix + 'ContractValueHint').textContent = breakdown.contractValue !== null
            ? `Annual Spend x ${contractTermLabel(breakdown.termMonths)}.`
            : 'Annual Spend x the contract term - select a contract term.';
        document.getElementById(prefix + 'CalcBreakdown').innerHTML = renderPricingCalcHtml(data);
    }

    function collectPricingFormData(prefix, status)
    {
        const rateType = document.getElementById(prefix + 'RateType').value;

        const data = {
            supplier_id: document.getElementById(prefix + 'Supplier').value,
            rate_type: rateType,
            contract_term_months: document.getElementById(prefix + 'ContractTerm').value,
            sc_pence_per_day: document.getElementById(prefix + 'Sc').value,
            unit_rate_pence: document.getElementById(prefix + 'UnitRate').value,
            uplift_pence: document.getElementById(prefix + 'Uplift').value,
        };

        if (status) {
            data.status = status;
        }

        if (rateType === 'multi') {
            data.day_consumption_kwh = document.getElementById(prefix + 'DayConsumption').value;
            data.evening_consumption_kwh = document.getElementById(prefix + 'EveningConsumption').value;
            data.night_consumption_kwh = document.getElementById(prefix + 'NightConsumption').value;
            data.night_unit_rate_pence = document.getElementById(prefix + 'NightRate').value;
            data.evening_unit_rate_pence = document.getElementById(prefix + 'EveningRate').value;
            data.weekend_consumption_kwh = document.getElementById(prefix + 'WeekendConsumption').value;
            data.weekend_unit_rate_pence = document.getElementById(prefix + 'WeekendRate').value;
        } else {
            data.total_eac_kwh = document.getElementById(prefix + 'TotalEac').value;
        }

        return data;
    }

    function setPricingFormError(prefix, message)
    {
        const el = document.getElementById(prefix + 'Error');
        if (!el) return;

        el.hidden = !message;
        el.textContent = message || '';
    }

    /*
    * Clears every per-field error slot and .is-invalid border in the
    * given form - called at the start of every submit attempt so a
    * fixed field's old error doesn't linger next to it.
    */
    function clearPricingFieldErrors(prefix)
    {
        const form = document.getElementById(prefix + 'Form');
        if (!form) return;

        form.querySelectorAll('.invalid-feedback').forEach(el => { el.textContent = ''; });
        form.querySelectorAll('.is-invalid').forEach(el => { el.classList.remove('is-invalid'); });
    }

    /*
    * Renders a Laravel validation error bag ({field: [messages]})
    * directly under each field it belongs to, via each .form-group
    * wrapper's data-field attribute - so "Please select a supplier"
    * shows under Supplier, not lumped into one banner at the bottom
    * of the form. Uses this app's normal Bootstrap .is-invalid /
    * .invalid-feedback pattern (public/assets/css/vertical-layout-
    * light/style.css already themes both, including for Select2).
    * Any error for a field this form doesn't have (e.g. a
    * multi-rate-only field while single-rate is selected) falls back
    * to the generic banner instead of being silently dropped.
    */
    function setPricingFieldErrors(prefix, errors)
    {
        const form = document.getElementById(prefix + 'Form');
        if (!form || !errors) return;

        const leftover = [];

        Object.keys(errors).forEach(function (field) {
            const message = [].concat(errors[field])[0];
            const wrapper = form.querySelector(`[data-field="${field}"]`);

            if (!wrapper) {
                leftover.push(message);
                return;
            }

            const errorEl = wrapper.querySelector('.invalid-feedback');
            const input = wrapper.querySelector('select, input');

            if (errorEl) errorEl.textContent = message;
            if (input) input.classList.add('is-invalid');

            // Select2 hides the real <select> and renders its own
            // box - the theme's red-border rule targets THAT box
            // specifically (.select2-selection--single.is-invalid),
            // not the outer .select2-container.
            const select2Selection = wrapper.querySelector('.select2-selection--single');
            if (select2Selection) select2Selection.classList.add('is-invalid');
        });

        if (leftover.length) {
            setPricingFormError(prefix, leftover.join(' '));
        }
    }

    function updatePricingSummary(pricing)
    {
        const empty = document.getElementById('pricingEmptyState');
        const current = document.getElementById('pricingCurrent');
        const editBtn = document.getElementById('editPricingDraftBtn');
        const deleteBtn = document.getElementById('deleteCurrentPricingBtn');

        if (!empty || !current) return;

        const copyBtn = document.getElementById('pricingCopyBtn');

        if (!pricing) {
            empty.classList.remove('d-none');
            current.classList.add('d-none');
            if (editBtn) editBtn.style.display = 'none';
            if (deleteBtn) deleteBtn.style.display = 'none';
            if (copyBtn) copyBtn.style.display = 'none';
            return;
        }

        empty.classList.add('d-none');
        current.classList.remove('d-none');
        if (copyBtn) copyBtn.style.display = '';

        document.getElementById('pricingSupplier').textContent = pricing.supplier?.name ?? '-';

        document.getElementById('pricingRateType').textContent = pricing.rate_type === 'multi'
            ? 'Multi-Rate (Day/Evening/Night/Weekend)'
            : 'Single-Rate';

        document.getElementById('pricingContractTerm').textContent = contractTermLabel(pricing.contract_term_months);

        const contractValue = totalContractValue(pricing.annual_spend, pricing.contract_term_months);
        document.getElementById('pricingContractValue').textContent = contractValue !== null ? formatMoney(contractValue) : '-';

        document.getElementById('pricingEac').textContent = `${Number(pricing.total_eac_kwh).toFixed(2)} kWh`;
        document.getElementById('pricingAnnualSpend').innerHTML = `<strong>£${Number(pricing.annual_spend).toFixed(2)}</strong>`;

        const diffEl = document.getElementById('pricingDiff');
        if (diffEl) diffEl.innerHTML = pricingDiffValue(pricing, previousPricingOf(pricing));

        document.getElementById('pricingSummaryMore').innerHTML = renderPricingSummaryExtraRows(pricing);
        document.getElementById('pricingCalcBreakdown').innerHTML = renderPricingCalcHtml(pricing);

        if (editBtn) {
            if (pricing.status === 'draft') {
                editBtn.style.display = '';
                editBtn.setAttribute('onclick', `openEditPricingModal(${pricing.id})`);
            } else {
                editBtn.style.display = 'none';
            }
        }

        if (deleteBtn) {
            const deletable = ['draft', 'published'].includes(pricing.status);
            deleteBtn.style.display = deletable ? '' : 'none';
            deleteBtn.setAttribute('onclick', `deletePricingRecord(${pricing.id})`);
        }
    }

    function togglePricingSummaryMore()
    {
        const box = document.getElementById('pricingSummaryMore');
        const icon = document.getElementById('pricingShowMoreIcon');
        const label = document.getElementById('pricingShowMoreLabel');
        if (!box) return;

        const nowVisible = box.classList.toggle('d-none') === false;
        if (icon) icon.className = nowVisible ? 'mdi mdi-chevron-up' : 'mdi mdi-chevron-down';
        if (label) label.textContent = nowVisible ? 'Show Less' : 'Show More';
    }

    function togglePricingCalcBreakdown()
    {
        const box = document.getElementById('pricingCalcBreakdown');
        const toggle = document.getElementById('pricingCalcToggle');
        if (!box || !toggle) return;

        const nowVisible = box.classList.toggle('d-none') === false;
        toggle.innerHTML = nowVisible
            ? '<i class="mdi mdi-calculator-variant"></i> Hide Calculation'
            : '<i class="mdi mdi-calculator-variant"></i> View Calculation';
    }

    function loadPricingHistoryAndRefreshSummary()
    {
        return fetch(`/leads/${leadId}/pricing`, { headers: { 'Accept': 'application/json' } })
            .then(res => res.json())
            .then(records => {
                pricingHistoryCache = records;
                updatePricingSummary(records[0] || null);
                return records;
            })
            .catch(() => []);
    }

    function submitPricingForm(prefix, status)
    {
        setPricingFormError(prefix, '');
        clearPricingFieldErrors(prefix);

        const isEdit = prefix === 'editPricing';
        const data = collectPricingFormData(prefix, status);

        // Spinner on the button that was clicked; the rest of the
        // footer (the other save button, Cancel) is locked too, so the
        // same pricing can't be saved twice.
        const modal = document.getElementById(isEdit ? 'editPricingModal' : 'addPricingModal');
        const footerButtons = Array.from(modal.querySelectorAll('.pricing-modal-footer button'));
        const clicked = document.getElementById({
            addPricing: { draft: 'addPricingDraftBtn', published: 'addPricingPublishBtn' },
            editPricing: { draft: 'editPricingDraftBtn2', published: 'editPricingPublishBtn' },
        }[prefix][status]);

        if (clicked.classList.contains('is-loading')) return;

        footerButtons.forEach(button => { button.disabled = true; });
        setButtonLoading(clicked, status === 'draft' ? 'Saving draft...' : 'Publishing...');

        const unlock = () => {
            resetButtonLoading(clicked);
            footerButtons.forEach(button => { button.disabled = false; });
        };

        const url = isEdit
            ? `/lead-pricing/${document.getElementById('editPricingModal').dataset.pricingId}`
            : `/leads/${leadId}/pricing`;

        fetch(url, {
            method: isEdit ? 'PUT' : 'POST',
            headers: {
                'X-CSRF-TOKEN': csrfToken(),
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data),
        })
        .then(res => res.json().then(payload => ({ ok: res.ok, payload })))
        .then(({ ok, payload }) => {
            if (ok && payload.success) {
                // Stays in its loading state until the reload below.
                updatePricingSummary(payload.pricing);

                if (isEdit) {
                    closeEditPricingModal();
                } else {
                    closeAddPricingModal();
                }

                // A new / published record changes the pricing summary and
                // whether the lead can be assigned - reload so those
                // cards show the new state.
                reloadAfterToast(payload.message || 'Pricing saved.');
            } else if (payload.errors) {
                unlock();
                setPricingFieldErrors(prefix, payload.errors);
            } else {
                unlock();
                setPricingFormError(prefix, payload.message || 'Unable to save pricing.');
            }
        })
        .catch(err => {
            unlock();
            setPricingFormError(prefix, 'Unable to save pricing. Please try again.');
            console.error(err);
        });
    }

    /*
    * Select2-enhanced <select> elements (Supplier, Rate Type) hide
    * the real element and render their own UI from it - setting
    * .value directly (as a plain <select> would need) updates the
    * hidden element but not what's actually displayed. jQuery's
    * .val().trigger('change') is what Select2 listens for to redraw.
    */
    function setPricingSelectValue(elementId, value)
    {
        const select = document.getElementById(elementId);
        if (!select) return;

        if (window.jQuery && window.jQuery.fn.select2) {
            window.jQuery(select).val(value ?? '').trigger('change');
        } else {
            select.value = value ?? '';
        }
    }

    /*
    * Contract Term select - a record saved with a term that isn't one
    * of the standard options (older pricing, CSV import) gets its
    * value added to the list so editing keeps it.
    */
    function setContractTermValue(elementId, months)
    {
        const select = document.getElementById(elementId);
        if (!select) return;

        const value = months ? String(months) : '';

        if (value && !Array.from(select.options).some(o => o.value === value)) {
            select.add(new Option(contractTermLabel(value), value));
        }

        select.value = value;
    }

    /*
    * Copy icon in the Pricing card header - every field of the
    * current pricing as plain "Label: value" lines.
    */
    function pricingDetailsText(pricing)
    {
        const lines = [
            ['Supplier', pricing.supplier?.name ?? '-'],
            ['MPAN / MPRN', @json($lead->mpan ?: ($lead->mprn ?: '-'))],
            ['Rate Type', pricing.rate_type === 'multi' ? 'Multi-Rate (Day/Evening/Night/Weekend)' : 'Single-Rate'],
            ['Contract Term', contractTermLabel(pricing.contract_term_months)],
            ['Total EAC', formatKwh(pricing.total_eac_kwh)],
            ...pricingRateDetailRows(pricing).map(([, label, value]) => [label, value]),
            ['Annual Spend', `£${Number(pricing.annual_spend).toFixed(2)}`],
            ['Total Contract Value', (v => v !== null ? formatMoney(v) : '-')(totalContractValue(pricing.annual_spend, pricing.contract_term_months))],
        ];

        return [`Pricing - Lead #${@json($lead->display_id)}`, ...lines.map(([label, value]) => `${label}: ${value}`)].join('\n');
    }

    function copyTextToClipboard(text)
    {
        if (navigator.clipboard && window.isSecureContext) {
            return navigator.clipboard.writeText(text);
        }

        // Plain-http fallback (the Clipboard API needs a secure context).
        return new Promise((resolve, reject) => {
            const area = document.createElement('textarea');
            area.value = text;
            area.setAttribute('readonly', '');
            area.style.position = 'fixed';
            area.style.opacity = '0';
            document.body.appendChild(area);
            area.select();
            const ok = document.execCommand('copy');
            document.body.removeChild(area);
            ok ? resolve() : reject();
        });
    }

    function copyPricingDetails()
    {
        const load = pricingHistoryCache && pricingHistoryCache.length
            ? Promise.resolve(pricingHistoryCache)
            : loadPricingHistoryAndRefreshSummary();

        load
            .then(records => {
                const pricing = records && records[0];
                if (!pricing) throw new Error('No pricing');
                return copyTextToClipboard(pricingDetailsText(pricing));
            })
            .then(() => Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Pricing details copied.', showConfirmButton: false, timer: 1600, timerProgressBar: true }))
            .catch(() => Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: 'Unable to copy pricing details.', showConfirmButton: false, timer: 2400, timerProgressBar: true }));
    }

    function openAddPricingModal()
    {
        const form = document.getElementById('addPricingForm');
        if (!form) return;

        form.reset();
        setPricingSelectValue('addPricingSupplier', '');
        setPricingSelectValue('addPricingRateType', 'single');
        togglePricingRateFields('addPricing');
        setPricingFormError('addPricing', '');
        clearPricingFieldErrors('addPricing');

        document.getElementById('addPricingModal').classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeAddPricingModal()
    {
        document.getElementById('addPricingModal').classList.remove('show');
        document.body.style.overflow = '';
    }

    function openEditPricingModal(id)
    {
        if (!id) return;

        fetch(`/leads/${leadId}/pricing`, { headers: { 'Accept': 'application/json' } })
            .then(res => res.json())
            .then(records => {
                pricingHistoryCache = records;

                const pricing = records.find(p => Number(p.id) === Number(id));
                if (!pricing) return;

                document.getElementById('editPricingModal').dataset.pricingId = pricing.id;

                setPricingSelectValue('editPricingSupplier', pricing.supplier_id);
                setPricingSelectValue('editPricingRateType', pricing.rate_type);
                setContractTermValue('editPricingContractTerm', pricing.contract_term_months);
                document.getElementById('editPricingSc').value = pricing.sc_pence_per_day;
                document.getElementById('editPricingUnitRate').value = pricing.unit_rate_pence;
                document.getElementById('editPricingUplift').value = pricing.uplift_pence;

                if (pricing.rate_type === 'multi') {
                    document.getElementById('editPricingDayConsumption').value = pricing.day_consumption_kwh;
                    document.getElementById('editPricingEveningConsumption').value = pricing.evening_consumption_kwh;
                    document.getElementById('editPricingNightConsumption').value = pricing.night_consumption_kwh;
                    document.getElementById('editPricingNightRate').value = pricing.night_unit_rate_pence;
                    document.getElementById('editPricingEveningRate').value = pricing.evening_unit_rate_pence;
                    document.getElementById('editPricingWeekendConsumption').value = pricing.weekend_consumption_kwh ?? '';
                    document.getElementById('editPricingWeekendRate').value = pricing.weekend_unit_rate_pence ?? '';
                } else {
                    document.getElementById('editPricingTotalEac').value = pricing.total_eac_kwh;
                }

                togglePricingRateFields('editPricing');
                setPricingFormError('editPricing', '');
                clearPricingFieldErrors('editPricing');

                document.getElementById('editPricingModal').classList.add('show');
                document.body.style.overflow = 'hidden';
            });
    }

    function closeEditPricingModal()
    {
        document.getElementById('editPricingModal').classList.remove('show');
        document.body.style.overflow = '';
    }

    /*
    * The full field list for one pricing record - Rate Type, Contract
    * Term, EAC (split into Day/Evening/Night when multi-rate), every
    * rate, SC and Uplift - the same fields the Add/Edit form collects.
    * Hidden behind "Show More" in the history list by default so the
    * compact summary stays scannable; same fields the current-pricing
    * card on the page shows for the latest record.
    */
    /*
    * The full field list for one pricing record - Supplier, Status,
    * Rate Type, Contract Term, EAC (split into Day/Evening/Night when
    * multi-rate), every rate, SC, Uplift, Annual Spend and who/when
    * it was added. No calculation breakdown - just the data itself.
    * Used by the Pricing View modal (see openPricingViewModal) and by
    * "Show More" on the current-pricing summary card.
    */
    function detailRowsHtml(rows)
    {
        return rows.map(([icon, label, value]) => `
            <div class="detail-row">
                <i class="mdi ${icon} row-icon"></i>
                <span class="label">${label}</span>
                <span class="value">${value}</span>
            </div>
        `).join('');
    }

    /*
    * The consumption/rate/SC/uplift rows - shared between the
    * "Show More" section on the current-pricing summary card (which
    * already shows Supplier/Status/Rate Type/Contract Term/Total
    * EAC/Annual Spend separately, so only needs "the rest") and the
    * Pricing View modal (which shows everything, see
    * renderPricingFullDetailRows below).
    */
    function pricingRateDetailRows(pricing)
    {
        const rows = [];

        if (pricing.rate_type === 'multi') {
            rows.push(['mdi-weather-sunny', 'Day Consumption', formatKwh(pricing.day_consumption_kwh)]);
            rows.push(['mdi-weather-sunset', 'Evening Consumption', formatKwh(pricing.evening_consumption_kwh)]);
            rows.push(['mdi-weather-night', 'Night Consumption', formatKwh(pricing.night_consumption_kwh)]);
            if (pricing.weekend_consumption_kwh !== null && pricing.weekend_consumption_kwh !== undefined) {
                rows.push(['mdi-calendar-weekend', 'Weekend Consumption', formatKwh(pricing.weekend_consumption_kwh)]);
            }
            rows.push(['mdi-cash', 'Day Unit Rate', `${formatPence(pricing.unit_rate_pence)}/kWh`]);
            rows.push(['mdi-cash', 'Evening Unit Charge', `${formatPence(pricing.evening_unit_rate_pence)}/kWh`]);
            rows.push(['mdi-cash', 'Night Unit Charge', `${formatPence(pricing.night_unit_rate_pence)}/kWh`]);
            if (pricing.weekend_unit_rate_pence !== null && pricing.weekend_unit_rate_pence !== undefined) {
                rows.push(['mdi-cash', 'Weekend Unit Charge', `${formatPence(pricing.weekend_unit_rate_pence)}/kWh`]);
            }
        } else {
            rows.push(['mdi-cash', 'Unit Rate', `${formatPence(pricing.unit_rate_pence)}/kWh`]);
        }

        rows.push(['mdi-cash', 'SC p/day', `${formatPence(pricing.sc_pence_per_day)}/day`]);
        rows.push(['mdi-trending-up', 'Uplift', `${formatPence(pricing.uplift_pence)}/kWh`]);

        // What the customer pays per kWh (LeadPricingCalculator::customerRate()).
        if (pricing.rate_type !== 'multi') {
            const upliftedRate = (Number(pricing.unit_rate_pence) || 0) + (Number(pricing.uplift_pence) || 0);
            rows.push(['mdi-cash-plus', 'Unit Rate incl. Uplift', `${formatPence(upliftedRate)}/kWh`]);
        }

        return rows;
    }

    /*
    * Every field for one pricing record, data only (no calculation -
    * that's intentionally left to the summary card's own "View
    * Calculation" toggle). Used by the Pricing View modal.
    */
    function renderPricingFullDetailRows(pricing)
    {
        const createdBy = escapeHtml(pricing.creator?.name ?? 'Unknown');
        const createdAt = pricing.created_at ? new Date(pricing.created_at).toLocaleString('en-GB') : '-';

        return detailRowsHtml([
            ['mdi-domain', 'Supplier', escapeHtml(pricing.supplier?.name ?? '-')],
            ['mdi-flash-outline', 'Rate Type', pricing.rate_type === 'multi' ? 'Multi-Rate (Day/Evening/Night/Weekend)' : 'Single-Rate'],
            ['mdi-calendar-range-outline', 'Contract Term', contractTermLabel(pricing.contract_term_months)],
            ['mdi-lightning-bolt-outline', 'Total EAC', formatKwh(pricing.total_eac_kwh)],
            ...pricingRateDetailRows(pricing),
            ['mdi-cash-multiple', 'Annual Spend', `<strong>£${Number(pricing.annual_spend).toFixed(2)}</strong>`],
            ['mdi-file-sign', 'Total Contract Value', (v => v !== null ? formatMoney(v) : '-')(totalContractValue(pricing.annual_spend, pricing.contract_term_months))],
            ['mdi-account-circle-outline', 'Added By', `${createdBy} - ${createdAt}`],
        ]);
    }

    /*
    * "Show More" on the current-pricing summary card - just the
    * fields not already shown there (consumption breakdown, rates,
    * SC, uplift).
    */
    function renderPricingSummaryExtraRows(pricing)
    {
        return detailRowsHtml(pricingRateDetailRows(pricing));
    }

    /*
    * Price difference between a pricing record and the one before it,
    * by Annual Spend (previous - this one): green when it's cheaper,
    * red when it costs more. Empty when there's nothing before it.
    */
    function pricingDiffBadge(pricing, before)
    {
        if (!pricing || !before) return '';

        const diff = Math.round((Number(before.annual_spend || 0) - Number(pricing.annual_spend || 0)) * 100) / 100;
        const amount = '£' + Math.abs(diff).toLocaleString('en-GB', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        if (diff > 0) return `<span class="pricing-diff is-saving">&#9660; ${amount} saving vs previous</span>`;
        if (diff < 0) return `<span class="pricing-diff is-increase">&#9650; ${amount} more vs previous</span>`;
        return '<span class="pricing-diff is-same">No change vs previous</span>';
    }

    // The record added just before `pricing` (pricingHistoryCache is
    // newest first). A record not in it yet is new - the newest cached
    // one came before it.
    function previousPricingOf(pricing)
    {
        if (!pricing || !pricingHistoryCache) return null;

        const i = pricingHistoryCache.findIndex(p => Number(p.id) === Number(pricing.id));

        return i === -1 ? (pricingHistoryCache[0] || null) : (pricingHistoryCache[i + 1] || null);
    }

    function pricingDiffValue(pricing, before)
    {
        return before ? pricingDiffBadge(pricing, before) : '<span class="text-muted">-</span>';
    }

    // before: the record added before this one (for its price difference).
    function renderPricingHistoryItem(pricing, before)
    {
        const createdBy = escapeHtml(pricing.creator?.name ?? 'Unknown');
        const createdAt = pricing.created_at ? new Date(pricing.created_at).toLocaleString('en-GB') : '-';

        const editButton = (canManagePricing && pricing.status === 'draft') ? `
            <button type="button" class="activity-action-btn" data-tooltip="Edit" onclick="openEditPricingModal(${pricing.id})">
                <i class="mdi mdi-pencil-box"></i>
            </button>
        ` : '';

        // Approved / declined records are the Account Manager's
        // decision on record - LeadPricingController::destroy() refuses them.
        const deleteButton = (canManagePricing && ['draft', 'published'].includes(pricing.status)) ? `
            <button type="button" class="activity-action-btn activity-action-danger" data-tooltip="Delete" onclick="deletePricingRecord(${pricing.id})">
                <i class="mdi mdi-delete"></i>
            </button>
        ` : '';

        return `
            <div class="pricing-history-item" data-pricing-id="${pricing.id}">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="pricing-history-details">
                        <div class="detail-row">
                            <i class="mdi mdi-domain row-icon"></i>
                            <span class="label">Supplier</span>
                            <span class="value">${escapeHtml(pricing.supplier?.name ?? '-')}</span>
                        </div>
                        <div class="detail-row">
                            <i class="mdi mdi-cash-multiple row-icon"></i>
                            <span class="label">Annual Spend</span>
                            <span class="value"><strong>£${Number(pricing.annual_spend).toFixed(2)}</strong></span>
                        </div>
                        <div class="detail-row">
                            <i class="mdi mdi-swap-vertical row-icon"></i>
                            <span class="label">Difference</span>
                            <span class="value">${pricingDiffValue(pricing, before)}</span>
                        </div>
                        <div class="detail-row">
                            <i class="mdi mdi-account-circle-outline row-icon"></i>
                            <span class="label">Added By</span>
                            <span class="value">${createdBy} - ${createdAt}</span>
                        </div>
                    </div>
                    <div class="activity-actions">
                        <button type="button" class="activity-action-btn" data-tooltip="View" onclick="openPricingViewModal(${pricing.id})">
                            <i class="mdi mdi-eye-outline"></i>
                        </button>
                        ${editButton}
                        ${deleteButton}
                    </div>
                </div>
            </div>
        `;
    }

    /*
    * "View" on a history row - opens a dedicated modal with every
    * field for that record (data only, no calculation - that's
    * intentionally not shown here, only on the current-pricing
    * summary card via its own "View Calculation" toggle).
    */
    function openPricingViewModal(id)
    {
        const pricing = pricingHistoryCache.find(p => Number(p.id) === Number(id));
        if (!pricing) return;

        document.getElementById('pricingViewModalBody').innerHTML = renderPricingFullDetailRows(pricing);
        document.getElementById('pricingViewModal').classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closePricingViewModal()
    {
        document.getElementById('pricingViewModal').classList.remove('show');
        document.body.style.overflow = '';
    }

    /*
    * Pricing History panel position - centred the first time, then
    * wherever it was last dragged to (for as long as the page is open),
    * always kept inside the window.
    */
    let pricingHistoryPos = null;

    function placePricingHistory(left, top)
    {
        const box = document.getElementById('pricingHistoryBox');
        const margin = 8;

        if (left === undefined) {
            left = pricingHistoryPos ? pricingHistoryPos.left : (window.innerWidth - box.offsetWidth) / 2;
            top = pricingHistoryPos ? pricingHistoryPos.top : Math.max(margin, (window.innerHeight - box.offsetHeight) / 2);
        }

        // At least the header stays reachable, so it can always be dragged back.
        const maxLeft = Math.max(margin, window.innerWidth - box.offsetWidth - margin);
        const maxTop = Math.max(margin, window.innerHeight - 64);

        left = Math.min(Math.max(margin, left), maxLeft);
        top = Math.min(Math.max(margin, top), maxTop);

        box.style.left = left + 'px';
        box.style.top = top + 'px';

        return { left, top };
    }

    function initPricingHistoryDrag()
    {
        const panel = document.getElementById('pricingHistoryModal');
        const handle = document.getElementById('pricingHistoryHandle');
        const box = document.getElementById('pricingHistoryBox');

        if (!panel || !handle) return;

        let drag = null;

        handle.addEventListener('pointerdown', function (e) {
            if (e.button !== 0 || e.target.closest('.btn-close')) return;

            const rect = box.getBoundingClientRect();
            drag = { dx: e.clientX - rect.left, dy: e.clientY - rect.top };

            handle.setPointerCapture(e.pointerId);
            panel.classList.add('is-dragging');
            e.preventDefault();
        });

        handle.addEventListener('pointermove', function (e) {
            if (!drag) return;
            placePricingHistory(e.clientX - drag.dx, e.clientY - drag.dy);
        });

        const stop = function (e) {
            if (!drag) return;
            drag = null;
            panel.classList.remove('is-dragging');
            if (handle.hasPointerCapture(e.pointerId)) handle.releasePointerCapture(e.pointerId);
            pricingHistoryPos = { left: parseFloat(box.style.left), top: parseFloat(box.style.top) };
        };

        handle.addEventListener('pointerup', stop);
        handle.addEventListener('pointercancel', stop);

        window.addEventListener('resize', function () {
            if (panel.classList.contains('show')) {
                pricingHistoryPos = placePricingHistory(parseFloat(box.style.left), parseFloat(box.style.top));
            }
        });

        document.addEventListener('keydown', function (e) {
            // Not while the View modal (opened from it) is on top.
            const view = document.getElementById('pricingViewModal');
            if (e.key === 'Escape' && panel.classList.contains('show') && !(view && view.classList.contains('show'))) {
                closePricingHistoryModal();
            }
        });
    }

    document.addEventListener('DOMContentLoaded', initPricingHistoryDrag);

    function openPricingHistoryModal()
    {
        document.getElementById('pricingHistoryModal').classList.add('show');
        // No scroll lock - the page behind stays usable.
        placePricingHistory();

        const loading = document.getElementById('pricingHistoryLoading');
        const list = document.getElementById('pricingHistoryList');

        loading.style.display = '';
        list.innerHTML = '';

        fetch(`/leads/${leadId}/pricing`, { headers: { 'Accept': 'application/json' } })
            .then(res => res.json())
            .then(records => {
                pricingHistoryCache = records;
                loading.style.display = 'none';

                // records[0] is the current pricing (Lead::currentPricing()
                // - newest first), already shown in the Pricing section;
                // History lists only the earlier ones.
                const previous = records.slice(1);
                list.innerHTML = previous.length
                    // Each compared with the one added before it (records are newest first).
                    ? previous.map((pricing, i) => renderPricingHistoryItem(pricing, previous[i + 1])).join('')
                    : '<p class="text-muted">No previous pricing records yet.</p>';

                // Taller now - keep it inside the window (first open: re-centre).
                if (!pricingHistoryPos) placePricingHistory();

                updatePricingSummary(records[0] || null);
            })
            .catch(() => {
                loading.style.display = 'none';
                list.innerHTML = '<p class="text-danger">Unable to load pricing history.</p>';
            });
    }

    function closePricingHistoryModal()
    {
        document.getElementById('pricingHistoryModal').classList.remove('show');
    }

    function deletePricingRecord(id)
    {
        confirmWithLoading({
            title: 'Delete this pricing record?',
            text: 'This cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Delete',
        }, 'Deleting...', () => fetch(`/lead-pricing/${id}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken(),
                'Accept': 'application/json',
            },
        })).then(result => {
            if (!result.isConfirmed) return;

            const { ok, data } = result.value;

            if (ok && data.success) {
                // The current record may have changed - reload so
                // the summary follows it.
                reloadAfterToast(data.message || 'Pricing record deleted.');
            } else {
                workflowErrorToast(data.message || 'Unable to delete this pricing record.');
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (window.jQuery && window.jQuery.fn.select2) {
            window.jQuery('.pricing-supplier-select').select2({
                placeholder: 'Select supplier',
                allowClear: true,
                width: '100%',
                dropdownParent: window.jQuery('body'),
            });

            // Rate Type only ever has 2 fixed options and always
            // needs one selected - no search box, no clear button -
            // but still Select2 so its dropdown/background matches
            // the Supplier field instead of a plain native <select>.
            window.jQuery('.pricing-rate-type-select').select2({
                width: '100%',
                dropdownParent: window.jQuery('body'),
                minimumResultsForSearch: Infinity,
            });
        }

        if (document.getElementById('pricingCurrent')) {
            loadPricingHistoryAndRefreshSummary();
        }
    });

    /*
    * ============================================================
    * PAGE INIT - accordions + delete-lead confirmation (soft-alert
    * style reused from leads/index2.blade.php).
    * ============================================================
    */
    document.addEventListener('DOMContentLoaded', function () {
        initAccordions();

        const deleteButton = document.getElementById('deleteLeadBtn');

        if (!deleteButton) {
            return;
        }

        deleteButton.addEventListener('click', function () {

            const id = this.dataset.id;
            const escapedLeadLabel = escapeHtml(this.dataset.label || 'This lead');

            confirmWithLoading({
                html: `
                    <div class="swal-delete-icon">
                        <i class="mdi mdi-trash-can-outline"></i>
                    </div>
                    <h2 class="swal-delete-title">Delete this lead?</h2>
                    <p class="swal-delete-text">
                        <strong>${escapedLeadLabel}</strong> will be permanently
                        removed. This action can't be undone.
                    </p>
                `,
                showCancelButton: true,
                confirmButtonText: 'Delete',
                cancelButtonText: 'Cancel',
                buttonsStyling: false,
                reverseButtons: true,
                customClass: {
                    popup: 'swal-leads-popup',
                    confirmButton: 'swal-btn-danger',
                    cancelButton: 'swal-btn-cancel',
                },
            }, 'Deleting...', () => fetch(`/leads/${id}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken(),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            })).then(function (result) {

                if (!result.isConfirmed) {
                    return;
                }

                const { ok, data, error } = result.value;

                if (!ok) {
                    if (error) console.error(error);

                    Swal.fire(
                        'Error',
                        data.message || 'Something went wrong while deleting. Please try again.',
                        'error'
                    );

                    return;
                }

                Swal.fire({
                    title: 'Deleted!',
                    text: data.message || 'The Lead has been deleted.',
                    icon: 'success',
                    confirmButtonColor: '#3085d6'
                }).then(() => {

                    window.location.href = "{{ route('leads.index') }}";

                });

            });

        });
    });

    /*
    * ============================================================
    * REMINDERS - unchanged endpoints/behavior; delete confirmation
    * upgraded from a bare confirm() to the same soft-alert style.
    * ============================================================
    */

    /*
    * A reminder is "due" only on its exact reminder date - not
    * before it, and not once it's passed either. Only the date is
    * compared (not time), so a reminder scheduled for later today
    * still counts as due, but one from yesterday or earlier no
    * longer does.
    */
    /*
    * reminder_date arrives as a bare "YYYY-MM-DD" (no time/zone -
    * see LeadReminder's `date:Y-m-d` cast). Parsed this way instead
    * of `new Date("YYYY-MM-DD")`, which the JS spec parses as UTC
    * midnight - fine for timezones ahead of UTC, but one day behind
    * for any timezone behind UTC. Splitting and constructing the
    * Date explicitly makes it always land on the intended local
    * calendar day, regardless of the viewer's timezone.
    */
    function parseReminderDate(dateStr)
    {
        const [year, month, day] = dateStr.split('-').map(Number);
        return new Date(year, month - 1, day);
    }

    /*
    * "Today" is anchored to the UK calendar day (the office's
    * operating timezone), not the viewer's device - otherwise a
    * reminder could flip in/out of "due" depending on where in the
    * world someone happens to be viewing from.
    */
    function todayInLondon()
    {
        const parts = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Europe/London',
            year: 'numeric', month: '2-digit', day: '2-digit',
        }).formatToParts(new Date());

        const lookup = {};
        parts.forEach(p => { lookup[p.type] = p.value; });

        return new Date(Number(lookup.year), Number(lookup.month) - 1, Number(lookup.day));
    }

    function isReminderDue(reminder)
    {
        const today = todayInLondon();

        const date = parseReminderDate(reminder.reminder_date);
        date.setHours(0, 0, 0, 0);

        return date.getTime() === today.getTime();
    }

    /*
    * Yellow banner near the header - a lightweight one-off check on
    * page load (same GET /leads/{lead}/reminders endpoint the
    * Reminders card already uses) purely to decide whether the
    * banner should show. Only counts reminders whose date is today -
    * a reminder scheduled for next week shouldn't raise an alert
    * today, and one from last week shouldn't keep raising it either.
    * Not tied to the List/View/Edit modal flow.
    */
    function checkReminderBanner()
    {
        fetch('{{ route('leads.reminders', $lead) }}', {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        })
        .then(res => res.ok ? res.json() : [])
        .then(reminders => {
            const banner = document.getElementById('reminderBanner');
            if (!banner) return;

            const due = reminders.filter(isReminderDue);

            if (due.length) {
                document.getElementById('reminderBannerText').textContent = due.length === 1
                    ? 'You have 1 reminder due for this lead.'
                    : `You have ${due.length} reminders due for this lead.`;
                banner.classList.add('show');
            } else {
                banner.classList.remove('show');
            }
        })
        .catch(() => {});
    }

    document.addEventListener('DOMContentLoaded', checkReminderBanner);

    function openAddReminderModal()
    {
        document
            .getElementById('addReminderModal')
            .classList.add('show');

        document.body.style.overflow = 'hidden';
    }

    function closeAddReminderModal()
    {
        document
            .getElementById('addReminderModal')
            .classList.remove('show');

        document.body.style.overflow = '';

        document.getElementById('addReminderForm').reset();
        setAddReminderError('');
    }

    // Call Back / Awaiting Additional Information - the server checks too.
    const REMINDER_NOTE_REQUIRED = @json($reminderNoteMessage);

    function reminderNoteMissing(field)
    {
        return !!field && field.dataset.noteRequired === '1' && field.value.trim() === '';
    }

    function setAddReminderError(message)
    {
        const el = document.getElementById('addReminderError');
        el.hidden = !message;
        el.textContent = message || '';
    }

    /*
    * Add Reminder - submitted via fetch() instead of a plain form
    * POST, so success shows a toast (not the app-wide redirect-back
    * alert) and the yellow banner updates immediately, with no page
    * reload either way.
    */
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('addReminderForm');
        if (!form) return;

        form.addEventListener('submit', function (e) {
            e.preventDefault();

            setAddReminderError('');

            const noteField = document.getElementById('addReminderNote');
            if (reminderNoteMissing(noteField)) {
                setAddReminderError(REMINDER_NOTE_REQUIRED);
                noteField.focus();
                return;
            }

            const submitBtn = document.getElementById('addReminderSubmitBtn');
            if (submitBtn.classList.contains('is-loading')) return;
            setButtonLoading(submitBtn, 'Saving...');

            fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken(),
                    'Accept': 'application/json',
                },
                body: new FormData(form),
            })
            .then(res => res.json().then(data => ({ ok: res.ok, data })))
            .then(({ ok, data }) => {
                if (ok && data.success) {
                    closeAddReminderModal();
                    checkReminderBanner();
                    loadLogs();

                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: data.message || 'Reminder added successfully.',
                        showConfirmButton: false,
                        timer: 2000,
                        timerProgressBar: true,
                    });
                } else {
                    const message = data.errors
                        ? Object.values(data.errors).flat().join(' ')
                        : (data.message || 'Unable to add reminder.');
                    setAddReminderError(message);
                }
            })
            .catch(err => {
                setAddReminderError('Unable to add reminder. Please try again.');
                console.error(err);
            })
            .finally(() => resetButtonLoading(submitBtn));
        });
    });

    /*
    * List / View / Edit are one stack - only one of the three is
    * ever visible at a time. hideReminderOverlay() swaps which one
    * is on top without touching the page scroll-lock;
    * returnToRemindersList() is the single "go back" path used by
    * every exit (X, Cancel, a successful Save, a successful
    * Delete), so there's never a modal left open-but-hidden behind
    * another one - which was the actual cause of Delete appearing
    * to "go back" to a stale reminder modal.
    */
    function hideReminderOverlay(id)
    {
        document.getElementById(id)?.classList.remove('show');
    }

    function returnToRemindersList()
    {
        hideReminderOverlay('editReminderModal');

        document.getElementById('remindersModal').classList.add('show');
        document.body.style.overflow = 'hidden';

        loadReminders();

        // Keeps the yellow banner's count and the logs list in sync
        // the moment a reminder is edited or deleted, without a
        // page refresh.
        checkReminderBanner();
        loadLogs();
    }

    function openRemindersModal()
    {
        returnToRemindersList();
    }

    function closeRemindersModal()
    {
        document
            .getElementById('remindersModal')
            .classList.remove('show');

        document.body.style.overflow = '';
    }
    function formatReminderWhen(reminder)
    {
        const date = parseReminderDate(reminder.reminder_date);

        const formattedDate = date.toLocaleDateString('en-GB', {
            day: '2-digit', month: 'short', year: 'numeric',
        });

        const time = reminder.reminder_time ? reminder.reminder_time.substring(0, 5) : '';

        return time ? `${formattedDate}, ${time}` : formattedDate;
    }

    function canManageReminder(reminder)
    {
        // View-only for an Account Executive (LeadController::canManageReminder()).
        if (!canAddReminder) return false;

        return isAdmin || Number(reminder.created_by) === Number(currentUserId);
    }

    function findReminder(id)
    {
        return remindersCache.find(r => Number(r.id) === Number(id));
    }

    /*
    * Reminder details render directly in the list - same three
    * fields the old separate "View Reminder" modal used to show
    * (Date & Time / Created By / Note), laid out with the same
    * detail-row pattern used across the rest of this page. Nothing
    * here opens another modal; only Edit/Delete do.
    */
    function renderReminderItem(reminder)
    {
        const canManage = canManageReminder(reminder);
        const creatorName = escapeHtml(reminder.creator?.name ?? 'Unknown');

        const noteRow = reminder.note ? `
            <div class="detail-row">
                <i class="mdi mdi-note-text-outline row-icon"></i>
                <span class="label">Note</span>
                <span class="value notes-value">${escapeHtml(reminder.note)}</span>
            </div>
        ` : '';

        const actions = canManage ? `
            <div class="activity-actions">
                <button type="button" class="activity-action-btn" data-tooltip="Edit" onclick="openEditReminderModal(${reminder.id})">
                    <i class="mdi mdi-pencil-box"></i>
                </button>
                <button type="button" class="activity-action-btn activity-action-danger" data-tooltip="Delete" onclick="deleteReminder(${reminder.id})">
                    <i class="mdi mdi-delete"></i>
                </button>
            </div>
        ` : '';

        return `
            <div class="reminder-item" data-reminder-id="${reminder.id}">
                <div class="d-flex justify-content-between align-items-start">
                    <div class="reminder-details">
                        <div class="detail-row">
                            <i class="mdi mdi-calendar-clock row-icon"></i>
                            <span class="label">Date &amp; Time</span>
                            <span class="value">${formatReminderWhen(reminder)}</span>
                        </div>
                        <div class="detail-row">
                            <i class="mdi mdi-account-circle-outline row-icon"></i>
                            <span class="label">Created By</span>
                            <span class="value">${creatorName}</span>
                        </div>
                        ${noteRow}
                    </div>
                    ${actions}
                </div>
            </div>
        `;
    }


    /*
    * EDIT REMINDER - PUT /lead-reminders/{id}, same validation rules
    * as Add Reminder. Owner or Admin/Super Admin only - the button
    * that opens this is itself gated by canManageReminder(), and the
    * backend (LeadController@updateReminder) enforces the same rule
    * independently.
    */
    function openEditReminderModal(id)
    {
        const reminder = findReminder(id);
        if (!reminder) return;

        editingReminderId = id;

        document.getElementById('editReminderDate').value = reminder.reminder_date ? reminder.reminder_date.substring(0, 10) : '';
        document.getElementById('editReminderTime').value = reminder.reminder_time ? reminder.reminder_time.substring(0, 5) : '';
        document.getElementById('editReminderNote').value = reminder.note ?? '';
        setEditReminderError('');

        // Only one reminder overlay at a time - hide the List behind
        // Edit instead of leaving both open.
        hideReminderOverlay('remindersModal');

        document.getElementById('editReminderModal').classList.add('show');
        document.body.style.overflow = 'hidden';
    }

    function closeEditReminderModal()
    {
        editingReminderId = null;
        hideReminderOverlay('editReminderModal');
        returnToRemindersList();
    }

    function setEditReminderError(message)
    {
        const el = document.getElementById('editReminderError');
        el.hidden = !message;
        el.textContent = message || '';
    }

    function saveEditedReminder()
    {
        const reminder_date = document.getElementById('editReminderDate').value;
        const reminder_time = document.getElementById('editReminderTime').value;
        const note = document.getElementById('editReminderNote').value;

        if (!reminder_date || !reminder_time) {
            setEditReminderError('Please select both a date and a time.');
            return;
        }

        const noteField = document.getElementById('editReminderNote');
        if (reminderNoteMissing(noteField)) {
            setEditReminderError(REMINDER_NOTE_REQUIRED);
            noteField.focus();
            return;
        }

        setEditReminderError('');

        const saveBtn = document.getElementById('saveReminderBtn');
        if (saveBtn.classList.contains('is-loading')) return;
        setButtonLoading(saveBtn, 'Saving...');

        fetch(`/lead-reminders/${editingReminderId}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'Accept': 'application/json',
            },
            body: JSON.stringify({ reminder_date, reminder_time, note }),
        })
        .then(res => res.json().then(data => ({ ok: res.ok, data })))
        .then(({ ok, data }) => {
            if (ok && data.success) {
                closeEditReminderModal();
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: data.message || 'Reminder updated.',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true,
                });
            } else {
                const message = data.errors
                    ? Object.values(data.errors).flat().join(' ')
                    : (data.message || 'Unable to update reminder.');
                setEditReminderError(message);
            }
        })
        .catch(err => {
            setEditReminderError('Unable to update reminder. Please try again.');
            console.error(err);
        })
        .finally(() => resetButtonLoading(saveBtn));
    }

    function loadReminders()
    {
        const loading = document.getElementById('remindersLoading');
        const list = document.getElementById('remindersList');

        loading.style.display = 'block';
        list.innerHTML = '';

        fetch('{{ route('leads.reminders', $lead) }}', {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Failed to load reminders.');
            }

            return response.json();
        })
        .then(reminders => {

            loading.style.display = 'none';
            remindersCache = reminders;

            if (!reminders.length) {

                list.innerHTML = `
                    <div class="text-center py-5 text-muted">

                        <i
                            class="mdi mdi-bell-off-outline"
                            style="font-size:40px;"
                        ></i>

                        <div class="mt-2">
                            No reminders found for this lead.
                        </div>

                    </div>
                `;

                return;
            }

            list.innerHTML = reminders.map(renderReminderItem).join('');
        })
        .catch(error => {

            loading.style.display = 'none';

            list.innerHTML = `
                <div class="alert alert-danger">
                    Unable to load reminders.
                </div>
            `;

            console.error(error);
        });
    }


    /*
    * Always triggered straight from a row in the still-open List
    * modal now (there's no separate View step any more) - on
    * success it just refreshes the list in place.
    */
    function deleteReminder(reminderId)
    {
        confirmWithLoading({
            html: `
                <div class="swal-delete-icon">
                    <i class="mdi mdi-trash-can-outline"></i>
                </div>
                <h2 class="swal-delete-title">Delete this reminder?</h2>
                <p class="swal-delete-text">This action can't be undone.</p>
            `,
            showCancelButton: true,
            confirmButtonText: 'Delete',
            cancelButtonText: 'Cancel',
            buttonsStyling: false,
            reverseButtons: true,
            customClass: {
                popup: 'swal-leads-popup',
                confirmButton: 'swal-btn-danger',
                cancelButton: 'swal-btn-cancel',
            },
        }, 'Deleting...', () => fetch(`/lead-reminders/${reminderId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrfToken(),
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
        })).then(result => {
            if (!result.isConfirmed) return;

            const { ok, data, error } = result.value;

            if (ok && data.success) {
                editingReminderId = null;
                returnToRemindersList();
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Reminder deleted successfully.', showConfirmButton: false, timer: 1800, timerProgressBar: true });
            } else {
                if (error) console.error(error);
                Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: 'Unable to delete reminder.', showConfirmButton: false, timer: 2400, timerProgressBar: true });
            }
        });
    }
</script>
@endsection
