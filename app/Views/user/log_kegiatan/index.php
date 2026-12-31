<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Lapor Kegiatan Harian<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<link rel="stylesheet" href="<?= base_url('assets/vendor/flatpickr/flatpickr.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/vendor/flatpickr/themes/airbnb.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/vendor/select2/select2.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/vendor/select2/select2-bootstrap-5-theme.min.css') ?>">
<style>
    :root {
        --ecc-surface: #ffffff;
        --ecc-surface-muted: #f8fafc;
        --ecc-border: #e2e8f0;
        --ecc-border-strong: #cbd5e1;
        --ecc-border-subtle: #f1f5f9;
        --ecc-text-primary: #0f172a;
        --ecc-text-secondary: #334155;
        --ecc-text-muted: #475569;
        --ecc-text-placeholder: #64748b;
        --ecc-primary: #0d6efd;
        --ecc-primary-dark: #1e40af;
        --ecc-primary-tint: #eff6ff;
        --ecc-success: #10b981;
        --ecc-success-tint: #ecfdf5;
        --ecc-warning: #f59e0b;
        --ecc-danger: #ef4444;
        --ecc-danger-tint: #fef2f2;
        --ecc-focus-ring: 0 0 0 3px rgba(13, 110, 253, 0.15);
    }

    .num-tabular {
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
    }
    .ecc-text-muted-aa {
        color: var(--ecc-text-muted);
    }

    /* Proportional Desktop Table (No Forced Horizontal Overflow) */
    .tabel-log-wrapper {
        overflow-x: visible;
    }
    .tabel-log-bento {
        width: 100%;
        table-layout: fixed;
        border-collapse: separate;
        border-spacing: 0;
        margin-bottom: 0;
    }
    .tabel-log-bento thead th {
        background-color: var(--ecc-surface-muted) !important;
        color: var(--ecc-text-muted) !important;
        font-weight: 700;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        border-bottom: 2px solid var(--ecc-border);
        padding: 12px 16px;
        vertical-align: middle;
        white-space: normal;
        overflow-wrap: break-word;
    }
    .tabel-log-bento tbody td {
        padding: 12px 16px;
        vertical-align: top !important;
        border-color: var(--ecc-border-subtle);
        transition: background-color 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        overflow-wrap: break-word;
    }
    .tabel-log-bento tbody td.td-no {
        padding: 16px 8px 12px;
    }
    .tabel-log-bento tbody td.td-aksi {
        padding: 12px 8px;
    }
    .tabel-log-bento tbody tr:not(#rowHeaderPokok):not(#rowHeaderTambahan) {
        transition: background-color 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .tabel-log-bento tbody tr:not(#rowHeaderPokok):not(#rowHeaderTambahan):hover td {
        background-color: var(--ecc-surface-muted);
    }
    .tabel-log-bento tbody tr:last-child td {
        border-bottom: 0;
    }

    .col-no-log {
        width: 48px;
        white-space: nowrap !important;
        padding-left: 8px !important;
        padding-right: 8px !important;
    }
    .col-target-log {
        width: 27%;
    }
    .col-deskripsi-log {
        width: auto;
    }
    .col-capaian-log {
        width: 18%;
    }
    .col-bukti-log {
        width: 15%;
    }
    .col-aksi-log {
        width: 72px;
        white-space: nowrap !important;
        padding-left: 8px !important;
        padding-right: 8px !important;
    }
    .tabel-log-bento.is-locked-table .col-target-log {
        width: 28%;
    }
    .tabel-log-bento.is-locked-table .col-deskripsi-log {
        width: auto;
    }
    .tabel-log-bento.is-locked-table .col-capaian-log {
        width: 19%;
    }
    .tabel-log-bento.is-locked-table .col-bukti-log {
        width: 16%;
    }

    /* Section Header Controls (8-Point Grid) */
    .btn-section-action {
        min-height: 32px;
        padding: 4px 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        font-size: 0.8125rem;
    }
    .btn-remun-shortcut {
        min-height: 32px;
        padding: 4px 12px;
        border-radius: 50rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        font-size: 0.8125rem;
        font-weight: 600;
        color: var(--ecc-primary-dark);
        text-decoration: none;
        transition: background-color 0.2s cubic-bezier(0.16, 1, 0.3, 1), color 0.2s ease;
    }
    .btn-remun-shortcut:hover {
        background-color: var(--ecc-primary-tint);
        color: var(--ecc-primary);
    }
    .btn-remun-shortcut:focus-visible {
        outline: none;
        box-shadow: var(--ecc-focus-ring);
    }

    /* Uniform Native Select for Bagian B Penugasan Link */
    .tabel-log-bento select.select-remun-link {
        min-height: 36px;
        padding: 8px 32px 8px 12px;
        font-size: 0.875rem;
        line-height: 1.45;
        color: var(--ecc-text-primary);
        border: 1px solid var(--ecc-border-strong);
        border-radius: 8px;
        background-color: var(--ecc-surface);
        text-overflow: ellipsis;
    }

    /* Panduan & Aturan Modal (8-Point Grid & Clean Typography) */
    .btn-panduan-trigger {
        min-height: 36px;
        padding: 4px 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        font-size: 0.8125rem;
        font-weight: 600;
        color: var(--ecc-text-secondary);
        background-color: var(--ecc-surface);
        border: 1px solid var(--ecc-border-strong);
        border-radius: 50rem;
    }
    .btn-panduan-trigger:hover {
        color: var(--ecc-primary-dark);
        background-color: var(--ecc-primary-tint);
        border-color: var(--ecc-primary);
    }
    .btn-panduan-trigger:focus-visible {
        outline: none;
        box-shadow: var(--ecc-focus-ring);
    }
    .panduan-section {
        background-color: var(--ecc-surface-muted);
        border: 1px solid var(--ecc-border);
        border-radius: 12px;
        padding: 16px;
    }
    .panduan-section-title {
        font-size: 0.9375rem;
        font-weight: 700;
        color: var(--ecc-text-primary);
        margin-bottom: 12px;
    }
    .panduan-steps {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .panduan-step-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
        font-size: 0.875rem;
        line-height: 1.5;
        color: var(--ecc-text-secondary);
    }
    .panduan-step-num {
        flex: 0 0 24px;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        background-color: var(--ecc-primary);
        color: #ffffff;
        font-size: 0.75rem;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        margin-top: 2px;
    }
    .panduan-list {
        margin: 0;
        padding-left: 20px;
        display: flex;
        flex-direction: column;
        gap: 8px;
        font-size: 0.875rem;
        line-height: 1.5;
        color: var(--ecc-text-secondary);
    }
    .panduan-list li strong {
        color: var(--ecc-text-primary);
    }
    .panduan-legend-row {
        display: flex;
        flex-wrap: wrap;
        gap: 8px 16px;
        margin-top: 8px;
    }

    .input-capaian-num::-webkit-outer-spin-button,
    .input-capaian-num::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .input-capaian-num {
        -moz-appearance: textfield;
        min-width: 0;
    }

    /* Unified Horizontal Capaian Control (Tugas Pokok & Tugas Tambahan) */
    .capaian-input-group {
        display: flex;
        flex-wrap: nowrap;
        align-items: stretch;
        gap: 1px;
        width: 100%;
        border: 1px solid var(--ecc-border-strong);
        border-radius: 8px;
        background-color: var(--ecc-border);
        transition: border-color 0.2s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .capaian-input-group:focus-within {
        border-color: var(--ecc-primary);
        box-shadow: var(--ecc-focus-ring);
    }
    .capaian-input-group:has(.is-invalid) {
        border-color: var(--ecc-danger);
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.15);
    }
    .capaian-input-group .input-capaian-num {
        flex: 0 0 72px;
        width: 72px;
        min-width: 72px;
        height: 36px;
        border: 0 !important;
        border-radius: 8px 0 0 8px !important;
        padding: 4px 8px !important;
        font-size: 0.875rem;
        background-color: var(--ecc-surface);
        box-shadow: none !important;
        text-align: center;
    }
    .capaian-input-group .badge-capaian-satuan,
    .capaian-input-group .input-satuan-tambahan {
        flex: 1 1 0;
        min-width: 0;
        width: auto;
        height: 36px;
        border: 0 !important;
        border-radius: 0 8px 8px 0 !important;
        padding: 4px 8px !important;
        font-size: 0.75rem !important;
        line-height: 1.4;
        background-color: var(--ecc-surface-muted);
        color: var(--ecc-text-muted);
        text-align: center;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        box-shadow: none !important;
    }
    .capaian-input-group .badge-capaian-satuan {
        display: block;
        line-height: 28px;
        font-weight: 600;
        transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.2s ease, color 0.2s ease;
    }
    .capaian-input-group .input-satuan-tambahan {
        color: var(--ecc-text-primary);
        font-weight: 500;
        transition: background-color 0.2s ease, color 0.2s ease;
    }
    .capaian-input-group .input-satuan-tambahan::placeholder {
        color: var(--ecc-text-placeholder);
        font-weight: 400;
    }
    .capaian-input-group .input-satuan-tambahan:focus {
        background-color: var(--ecc-surface);
        text-overflow: clip;
    }
    .capaian-input-group .input-capaian-num:focus,
    .capaian-input-group .input-satuan-tambahan:focus {
        box-shadow: none !important;
        border-color: transparent !important;
    }
    .col-capaian-log .readonly-capaian-box {
        width: 100%;
        min-height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 0.875rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Auto-Grow Textarea & Multi-Line Target RHK Dropdown (Tanpa Search) */
    .tabel-log-bento textarea.auto-grow-textarea.form-control {
        overflow-y: hidden !important;
        resize: none !important;
        width: 100%;
        height: auto;
        min-height: 56px;
        field-sizing: content;
        line-height: 1.45;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }
    .tabel-log-bento .select2-container--bootstrap-5 {
        width: 100% !important;
    }
    .select2-container--bootstrap-5 .select2-selection--single.target-rhk-selection {
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        background-color: #ffffff !important;
        background-position: right 12px center !important;
        min-height: 36px !important;
        height: auto !important;
        max-height: none !important;
        overflow: visible !important;
        padding: 8px 32px 8px 12px !important;
        font-size: 0.875rem !important;
        transition: border-color 0.2s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .select2-container--bootstrap-5 .select2-selection--single.target-rhk-selection .select2-selection__rendered {
        display: block;
        padding: 0 !important;
        white-space: normal !important;
        overflow-wrap: anywhere;
        word-break: break-word;
        line-height: 1.45 !important;
        color: #0f172a !important;
        font-size: 0.875rem !important;
    }
    .select2-container--bootstrap-5 .select2-selection--single.target-rhk-selection .select2-selection__placeholder {
        color: #64748b !important;
    }
    .select2-container--bootstrap-5.select2-container--focus .select2-selection--single.target-rhk-selection,
    .select2-container--bootstrap-5.select2-container--open .select2-selection--single.target-rhk-selection {
        border-color: var(--ecc-primary, #0d6efd) !important;
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.15) !important;
    }
    select.is-invalid + .select2-container--bootstrap-5 .select2-selection--single.target-rhk-selection {
        border-color: #ef4444 !important;
        box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.15) !important;
        animation: invalidPulse 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .select2-container--bootstrap-5 .select2-dropdown.target-rhk-dropdown {
        border: 1px solid #cbd5e1 !important;
        border-radius: 12px !important;
        box-shadow: 0 12px 24px rgba(15, 23, 42, 0.12) !important;
        overflow: hidden;
        min-width: 360px;
        max-width: min(480px, calc(100vw - 32px));
    }
    .select2-container--bootstrap-5 .select2-dropdown.target-rhk-dropdown .select2-results__options {
        max-height: 360px !important;
        overflow-y: auto;
    }
    .select2-container--bootstrap-5 .select2-dropdown.target-rhk-dropdown .select2-results__option {
        white-space: normal !important;
        overflow-wrap: anywhere;
        word-break: break-word;
        padding: 8px 12px !important;
        font-size: 0.875rem !important;
        line-height: 1.45;
        color: #0f172a;
        border-bottom: 1px solid #f1f5f9;
    }
    .select2-container--bootstrap-5 .select2-dropdown.target-rhk-dropdown .select2-results__option:last-child {
        border-bottom: 0;
    }
    .select2-container--bootstrap-5 .select2-dropdown.target-rhk-dropdown .select2-results__option--highlighted,
    .select2-container--bootstrap-5 .select2-dropdown.target-rhk-dropdown .select2-results__option--selectable:hover {
        background-color: #eff6ff !important;
        color: #1e40af !important;
    }
    .select2-container--bootstrap-5 .select2-dropdown.target-rhk-dropdown .select2-results__option--selected {
        background-color: #0d6efd !important;
        color: #ffffff !important;
        font-weight: 600;
    }

    /* Table Input Focus & Hover Micro-Interactions */
    .tabel-log-bento input.form-control,
    .tabel-log-bento textarea.form-control,
    .tabel-log-bento select.form-select {
        transition: border-color 0.2s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.2s ease;
        border-radius: 8px;
    }
    .tabel-log-bento input.form-control:focus,
    .tabel-log-bento textarea.form-control:focus,
    .tabel-log-bento select.form-select:focus {
        border-color: var(--bs-primary) !important;
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.15) !important;
        background-color: #ffffff !important;
    }

    /* Validation Error Attention Pulse */
    @keyframes invalidPulse {
        0% { transform: translateX(0); }
        20% { transform: translateX(-3px); }
        40% { transform: translateX(3px); }
        60% { transform: translateX(-2px); }
        80% { transform: translateX(2px); }
        100% { transform: translateX(0); }
    }
    .form-control.is-invalid,
    .form-select.is-invalid {
        animation: invalidPulse 0.4s cubic-bezier(0.16, 1, 0.3, 1);
        border-color: var(--bs-danger) !important;
    }

    .readonly-box {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 8px 12px;
        font-size: 0.875rem;
        line-height: 1.45;
        white-space: normal;
        overflow-wrap: anywhere;
        word-break: break-word;
        transition: background-color 0.2s ease, border-color 0.2s ease;
    }
    .readonly-box:hover {
        background-color: #ffffff;
        border-color: var(--bs-border-color);
    }

    /* Motion Design & Natural Deceleration Transitions */
    @keyframes rowSlideInPokok {
        0% {
            opacity: 0;
            transform: translateY(-8px);
            background-color: #eff6ff;
        }
        100% {
            opacity: 1;
            transform: translateY(0);
            background-color: transparent;
        }
    }
    .row-tugas-pokok.row-slide-in {
        animation: rowSlideInPokok 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    @keyframes rowSlideInTambahan {
        0% {
            opacity: 0;
            transform: translateY(-8px);
            background-color: #ecfdf5;
        }
        100% {
            opacity: 1;
            transform: translateY(0);
            background-color: transparent;
        }
    }
    .row-tugas-tambahan.row-slide-in {
        animation: rowSlideInTambahan 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    @keyframes rowSlideOut {
        0% {
            opacity: 1;
            transform: translateX(0);
            background-color: #fef2f2;
        }
        100% {
            opacity: 0;
            transform: translateX(16px);
            background-color: #fef2f2;
        }
    }
    .row-slide-out {
        animation: rowSlideOut 0.22s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        pointer-events: none;
    }

    .badge-satuan-pop {
        transform: scale(1.08);
        background-color: #eff6ff !important;
        color: #0d6efd !important;
        font-weight: 700;
    }

    /* Live Progres Stacked Bar (Terkirim + Draf + Input Aktif) — 8-Point Grid & Token ECC */
    .rhk-progress-box {
        margin-top: 8px;
        padding: 8px 12px;
        border-radius: 8px;
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        text-align: left;
        transition: background-color 0.2s ease, border-color 0.2s ease;
    }
    .rhk-progress-box.is-complete {
        background-color: var(--bs-success-bg-subtle);
        border-color: var(--bs-success-border-subtle);
    }
    .rhk-progress-header {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 8px;
        font-size: 0.75rem;
        line-height: 1.35;
        margin-bottom: 4px;
    }
    .rhk-progress-numbers {
        color: #334155;
        min-width: 0;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .rhk-prog-current {
        display: inline-block;
        font-weight: 700;
        color: var(--bs-primary, #0d6efd);
        transition: transform 0.18s cubic-bezier(0.16, 1, 0.3, 1), color 0.18s ease;
    }
    .rhk-progress-box.is-complete .rhk-prog-current {
        color: var(--bs-success-text-emphasis);
    }
    .rhk-prog-current.rhk-val-bump {
        transform: scale(1.12);
    }
    .rhk-prog-target {
        font-weight: 700;
        color: #0f172a;
    }
    .rhk-prog-pct {
        flex-shrink: 0;
        font-weight: 700;
        font-size: 0.75rem;
        color: var(--bs-primary-text-emphasis);
    }
    .rhk-progress-box.is-complete .rhk-prog-pct {
        color: var(--bs-success-text-emphasis);
    }
    .rhk-progress-track {
        display: flex;
        width: 100%;
        height: 8px;
        border-radius: 9999px;
        background-color: #e2e8f0;
        overflow: hidden;
    }
    .rhk-seg {
        height: 100%;
        width: 0;
        flex-shrink: 0;
        transition: width 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .rhk-seg-sent {
        background-color: #10b981;
    }
    .rhk-seg-draft {
        background-color: #f59e0b;
    }
    .rhk-seg-input {
        background-color: var(--bs-primary, #0d6efd);
    }
    .rhk-progress-breakdown {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 4px 8px;
        margin-top: 8px;
        font-size: 0.75rem;
        line-height: 1.3;
        color: #475569;
    }
    .rhk-bk-item {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        white-space: nowrap;
    }
    .rhk-bk-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }
    .rhk-bk-dot-sent {
        background-color: #10b981;
    }
    .rhk-bk-dot-draft {
        background-color: #f59e0b;
    }
    .rhk-bk-dot-input {
        background-color: var(--bs-primary, #0d6efd);
    }
    .rhk-progress-meta {
        margin-top: 4px;
        font-size: 0.75rem;
        line-height: 1.35;
        color: #475569;
    }
    .rhk-progress-box.is-complete .rhk-progress-meta {
        color: var(--bs-success-text-emphasis);
    }

    .btn-tactile {
        transition: transform 0.15s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.2s ease, border-color 0.2s ease;
        position: relative;
        overflow: hidden;
    }
    .btn-tactile:hover {
        transform: translateY(-1px);
    }
    .btn-tactile:active {
        transform: scale(0.97);
    }

    .btn-hapus-baris {
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
    }
    .date-nav-btn:focus-visible,
    .date-today-btn:focus-visible,
    .btn-hapus-baris:focus-visible,
    .btn-bukti-link:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.15) !important;
    }

    /* Proof Link Button */
    .btn-bukti-link {
        height: 32px;
        padding: 4px 12px;
        border-radius: 50rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 4px;
        transition: transform 0.18s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.18s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .btn-bukti-link:hover {
        transform: translateY(-1px);
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
    }

    /* Flatpickr Custom Styling */
    .flatpickr-calendar {
        border-radius: 16px !important;
        border: 1px solid #e2e8f0 !important;
        box-shadow: 0 12px 24px rgba(15, 23, 42, 0.12) !important;
        overflow: hidden;
        animation: calendarPopIn 0.24s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .flatpickr-rContainer,
    .flatpickr-days,
    .dayContainer {
        width: 100% !important;
        min-width: 100% !important;
        max-width: 100% !important;
    }
    @keyframes calendarPopIn {
        from {
            opacity: 0;
            transform: scale(0.97) translateY(-8px);
        }
        to {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }
    .flatpickr-months {
        background-color: var(--ecc-surface-muted);
        border-bottom: 1px solid var(--ecc-border);
        padding: 4px 0;
    }
    .flatpickr-current-month {
        font-weight: 700;
        font-size: 0.875rem;
    }
    .flatpickr-weekday {
        font-weight: 700 !important;
        font-size: 0.75rem !important;
        color: var(--ecc-text-muted) !important;
    }
    .flatpickr-day,
    span.flatpickr-day,
    span.flatpickr-day.prevMonthDay,
    span.flatpickr-day.nextMonthDay {
        border-radius: 8px !important;
        border: 1px solid transparent !important;
        box-sizing: border-box !important;
        position: relative !important;
        font-weight: 500;
        width: 14.2857143% !important;
        flex: 0 0 14.2857143% !important;
        max-width: 14.2857143% !important;
        height: 40px;
        line-height: 36px;
        margin: 0 !important;
        transition: background-color 0.15s ease, transform 0.15s ease;
    }
    .flatpickr-day:hover {
        background-color: #eff6ff !important;
        transform: scale(1.04);
    }
    .flatpickr-day.selected,
    span.flatpickr-day.selected {
        background: #0d6efd !important;
        border-color: #0d6efd !important;
        color: #ffffff !important;
        font-weight: 700;
        transform: scale(1.04);
    }
    .flatpickr-day.today,
    span.flatpickr-day.today:not(.selected) {
        border-color: var(--bs-primary-border-subtle) !important;
    }
    .flatpickr-day .fp-dot {
        position: absolute;
        bottom: 4px;
        left: 50%;
        transform: translateX(-50%);
        width: 4px;
        height: 4px;
        border-radius: 50%;
        pointer-events: none;
    }
    .flatpickr-day.selected .fp-dot {
        background-color: #ffffff !important;
    }
    .fp-dot-sent {
        background-color: #10b981;
    }
    .fp-dot-draft {
        background-color: #f59e0b;
    }
    .fp-dot-missing {
        background-color: #ef4444;
    }
    .flatpickr-day.flatpickr-disabled,
    .flatpickr-day.flatpickr-disabled:hover {
        transform: none !important;
        background-color: transparent !important;
        cursor: not-allowed !important;
    }
    .flatpickr-day.is-holiday:not(.flatpickr-disabled):not(.prevMonthDay):not(.nextMonthDay),
    .flatpickr-day.is-weekend:not(.flatpickr-disabled):not(.prevMonthDay):not(.nextMonthDay) {
        color: #dc2626 !important;
        font-weight: 700;
        opacity: 1;
    }
    .flatpickr-day.flatpickr-disabled.is-holiday,
    .flatpickr-day.flatpickr-disabled.is-weekend,
    .flatpickr-day.flatpickr-disabled.is-holiday:hover,
    .flatpickr-day.flatpickr-disabled.is-weekend:hover,
    .flatpickr-day.notAllowed.is-holiday,
    .flatpickr-day.notAllowed.is-weekend {
        color: #fca5a5 !important;
        opacity: 0.35 !important;
        font-weight: 400 !important;
        cursor: not-allowed !important;
        background: transparent !important;
        transform: none !important;
    }
    .flatpickr-day.is-holiday.prevMonthDay,
    .flatpickr-day.is-holiday.nextMonthDay,
    .flatpickr-day.is-weekend.prevMonthDay,
    .flatpickr-day.is-weekend.nextMonthDay {
        color: #fca5a5 !important;
        opacity: 0.3 !important;
        font-weight: 400 !important;
    }
    .flatpickr-day.selected.is-holiday,
    .flatpickr-day.selected.is-weekend {
        background: #0d6efd !important;
        border-color: #0d6efd !important;
        color: #ffffff !important;
        opacity: 1 !important;
        font-weight: 700;
    }
    .flatpickr-weekday:nth-child(6),
    .flatpickr-weekday:nth-child(7) {
        color: #ef4444 !important;
        font-weight: 800 !important;
    }

    /* Date Selector Toolbar (8-Point Grid) */
    .date-nav-btn {
        width: 36px;
        height: 36px;
        min-width: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px !important;
        border: 1px solid var(--bs-primary-border-subtle) !important;
        background-color: #ffffff !important;
        color: var(--bs-primary-text-emphasis) !important;
        font-size: 0.875rem;
        font-weight: 600;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        text-decoration: none;
    }
    .date-nav-btn:hover:not(.disabled):not(:disabled) {
        background-color: #eff6ff !important;
        border-color: var(--bs-primary) !important;
        color: var(--bs-primary) !important;
        transform: translateY(-1px);
    }
    .date-nav-btn:disabled {
        cursor: not-allowed;
    }
    .date-selector-wrapper {
        width: 280px;
        max-width: 100%;
    }
    .date-selector-box {
        height: 36px;
        border-radius: 8px !important;
        border: 1px solid var(--bs-primary-border-subtle) !important;
        background-color: #ffffff !important;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        cursor: pointer;
    }
    .date-selector-box:hover,
    .date-selector-box:focus-within {
        background-color: var(--ecc-primary-tint) !important;
        border-color: var(--ecc-primary) !important;
        box-shadow: var(--ecc-focus-ring) !important;
    }
    .date-selector-box:active {
        transform: scale(0.985);
    }
    .date-btn-input {
        background-color: transparent !important;
        color: #0f172a !important;
        font-weight: 700 !important;
        font-size: 0.75rem !important;
        cursor: pointer !important;
        padding-left: 8px !important;
        padding-right: 4px !important;
        height: 100% !important;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .date-today-btn {
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px !important;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 0 12px;
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .legend-status-pill {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 50rem;
        min-height: 32px;
        padding: 4px 12px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        display: inline-flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
    }
    .legend-item {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-weight: 600;
        font-size: 0.75rem;
        white-space: nowrap;
    }
    .legend-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }
    .legend-dot-success {
        background-color: #10b981;
    }
    .legend-dot-warning {
        background-color: #f59e0b;
    }
    .legend-dot-danger {
        background-color: #ef4444;
    }

    /* Tablet & Mobile Card Stack (< 992px) */
    @media (max-width: 991.98px) {
        .form-control,
        .form-select {
            font-size: var(--bs-body-font-size, 1rem) !important;
        }
        .date-nav-btn,
        .date-selector-box,
        .date-today-btn,
        .btn-hapus-baris,
        .btn-bukti-link,
        .btn-section-action,
        .btn-remun-shortcut,
        .btn-panduan-trigger,
        .btn-action-container .btn {
            min-height: 44px;
        }
        .btn-hapus-baris {
            min-width: 44px;
        }
        .capaian-input-group .input-capaian-num {
            flex: 0 0 80px;
            width: 80px;
            min-width: 80px;
            height: 44px;
            min-height: 44px;
        }
        .capaian-input-group .badge-capaian-satuan,
        .capaian-input-group .input-satuan-tambahan {
            height: 44px;
            min-height: 44px;
            font-size: var(--bs-body-font-size, 1rem) !important;
        }
        .capaian-input-group .badge-capaian-satuan {
            line-height: 36px;
        }
        .select2-container--bootstrap-5 .select2-selection--single.target-rhk-selection,
        .tabel-log-bento select.select-remun-link {
            min-height: 44px !important;
            padding: 12px 32px 12px 12px !important;
        }
        .select2-container--bootstrap-5 .select2-dropdown.target-rhk-dropdown {
            min-width: 0;
            max-width: calc(100vw - 32px);
        }
        .date-nav-btn {
            width: 44px;
            min-width: 44px;
        }
        .date-selector-wrapper {
            flex: 1 1 200px;
            width: auto;
        }
        .tabel-log-wrapper {
            border: 0 !important;
            box-shadow: none !important;
            background: transparent !important;
        }
        .tabel-log-bento thead {
            display: none;
        }
        .tabel-log-bento,
        .tabel-log-bento tbody,
        .tabel-log-bento tr,
        .tabel-log-bento td {
            display: block;
            width: 100% !important;
        }
        .tabel-log-bento #rowHeaderPokok td,
        .tabel-log-bento #rowHeaderTambahan td {
            border-radius: 12px;
            margin-bottom: 12px;
            padding: 12px 16px;
        }
        .tabel-log-bento tr.row-tugas-pokok,
        .tabel-log-bento tr.row-tugas-tambahan {
            background-color: var(--ecc-surface);
            border: 1px solid var(--ecc-border);
            border-radius: 12px;
            margin-bottom: 12px;
            padding: 12px;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        }
        .tabel-log-bento tr.row-tugas-pokok td,
        .tabel-log-bento tr.row-tugas-tambahan td {
            border: 0;
            padding: 8px 4px;
            text-align: left !important;
        }
        .tabel-log-bento tr.row-tugas-pokok td.td-no,
        .tabel-log-bento tr.row-tugas-tambahan td.td-no {
            border-bottom: 1px solid var(--ecc-border-subtle);
            padding-bottom: 8px;
            margin-bottom: 4px;
        }
        .tabel-log-bento tr.row-tugas-pokok td.td-no::before,
        .tabel-log-bento tr.row-tugas-tambahan td.td-no::before {
            content: attr(data-label) " ";
            font-weight: 700;
            color: var(--ecc-text-muted);
            margin-right: 4px;
        }
        .tabel-log-bento td[data-label]:not(.td-no)::before {
            content: attr(data-label);
            display: block;
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--ecc-text-muted);
            text-transform: uppercase;
            letter-spacing: 0.4px;
            margin-bottom: 4px;
        }
        .tabel-log-bento td.td-aksi {
            border-top: 1px solid var(--ecc-border-subtle);
            margin-top: 4px;
            padding-top: 12px;
        }
    }

    @media (max-width: 767.98px) {
        .btn-action-container {
            flex-direction: column-reverse;
            align-items: stretch !important;
        }
        .btn-action-container .btn {
            width: 100%;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .row-tugas-pokok.row-slide-in,
        .row-tugas-tambahan.row-slide-in,
        .row-slide-out,
        .badge-satuan-pop,
        .rhk-prog-current,
        .rhk-seg,
        .btn-tactile,
        .flatpickr-calendar,
        .date-nav-btn,
        .date-selector-box,
        .date-today-btn,
        .form-control.is-invalid,
        .form-select.is-invalid {
            animation: none !important;
            transform: none !important;
            transition-property: background-color, border-color, color, box-shadow !important;
        }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$showAksiCol = !$is_locked;
$tableColspan = $showAksiCol ? 6 : 5;

$formatInputDecimal = static function ($val): string {
    if ($val === null || $val === '') {
        return '';
    }
    $numStr = trim((string) $val);
    if (strpos($numStr, '.') !== false) {
        $numStr = rtrim(rtrim($numStr, '0'), '.');
    }
    return $numStr === '' ? '0' : $numStr;
};

$formatDisplayDecimal = static function ($val): string {
    if ($val === null || $val === '') {
        return '0';
    }
    $formatted = str_replace('.', ',', trim((string) $val));
    if (strpos($formatted, ',') !== false) {
        $formatted = rtrim(rtrim($formatted, '0'), ',');
    }
    return $formatted === '' ? '0' : $formatted;
};

$prevDay               = date('Y-m-d', strtotime($tanggal_terpilih . ' -1 day'));
$nextDay               = date('Y-m-d', strtotime($tanggal_terpilih . ' +1 day'));
$today                 = $today ?? date('Y-m-d');
$maxAllowedDate        = $max_future_date ?? date('Y-m-t', strtotime($today));
$allowEditSubmittedLog = !empty($allow_edit_submitted_log);
$isEditingSubmittedLog = (!$is_locked && $allowEditSubmittedLog && !empty($has_submitted_logs));
$penugasanRemunList    = is_array($daftar_penugasan_remunerasi ?? null) ? $daftar_penugasan_remunerasi : [];
$linkedRemunList       = is_array($linked_penugasan_remunerasi ?? null) ? $linked_penugasan_remunerasi : [];
$penugasanRemunMap     = [];
foreach (array_merge($penugasanRemunList, $linkedRemunList) as $prItem) {
    $penugasanRemunMap[(int) ($prItem['id'] ?? 0)] = $prItem;
}
$formatRemunLabel = static function (array $pr): string {
    $judul = trim((string) ($pr['judul_kegiatan'] ?? ''));
    $noSt  = trim((string) ($pr['nomor_surat_tugas'] ?? ''));
    if ($judul === '') {
        return $noSt !== '' ? $noSt : 'Penugasan Remunerasi';
    }
    return $noSt !== '' ? ($judul . ' — ' . $noSt) : $judul;
};
$isRemunTtEnabledView  = !empty($is_remun_tt_enabled);
?>

<div class="container-fluid px-2 px-md-3">
    <!-- PAGE HEADER -->
    <div class="d-flex justify-content-between flex-wrap align-items-center pt-2 pb-3 mb-3 border-bottom gap-2 bento-stagger bento-stagger-1">
        <div>
            <h1 class="h3 mb-1 fw-bold text-dark">Lapor Kegiatan Harian</h1>
            <p class="ecc-text-muted-aa small mb-0">Catat realisasi aktivitas kerja harian beserta tautan bukti pekerjaan.</p>
        </div>
        <div>
            <button type="button" class="btn btn-sm btn-panduan-trigger btn-tactile" data-bs-toggle="modal" data-bs-target="#modalPanduanLogKegiatan">
                <i class="bi bi-book" aria-hidden="true"></i>
                <span>Panduan &amp; Aturan</span>
            </button>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm py-2 px-3 small mb-3 rounded-3 bento-stagger bento-stagger-1" role="alert">
            <?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm py-2 px-3 small mb-3 rounded-3 bento-stagger bento-stagger-1" role="alert">
            <?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm border-0 mb-4 rounded-4 overflow-hidden bento-stagger bento-stagger-2">
        <div class="card-body p-3 p-md-4">

            <!-- Filter Tanggal Toolbar -->
            <div class="mb-3 p-3 bg-light rounded-4 border border-light-subtle">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                    <div>
                        <label id="labelTanggalKegiatan" for="tanggalPicker" class="form-label fw-bold text-dark small mb-2 d-block">
                            Tanggal Kegiatan
                        </label>

                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <a href="<?= site_url('log-kegiatan') ?>?tanggal=<?= $prevDay ?>" class="date-nav-btn btn-tactile" title="Hari Sebelumnya (<?= date('d/m/Y', strtotime($prevDay)) ?>)" aria-label="Hari Sebelumnya">
                                <i class="bi bi-chevron-left" aria-hidden="true"></i>
                            </a>

                            <div class="date-selector-wrapper position-relative">
                                <div class="input-group input-group-sm rounded-3 overflow-hidden date-selector-box d-flex align-items-center px-1" id="dateSelectorGroup" title="Pilih tanggal kegiatan">
                                    <span class="input-group-text bg-primary text-white border-0 rounded-2 px-2 py-1">
                                        <i class="bi bi-calendar-date-fill" aria-hidden="true"></i>
                                    </span>
                                    <input type="text" id="tanggalPicker" class="form-control border-0 fw-bold date-btn-input shadow-none h-100" value="<?= esc($tanggal_terpilih) ?>" placeholder="Pilih tanggal..." aria-label="Pilih Tanggal Kegiatan" readonly>
                                    <span class="input-group-text bg-transparent border-0 text-primary px-2 h-100">
                                        <i class="bi bi-chevron-down fw-bold" aria-hidden="true"></i>
                                    </span>
                                </div>
                            </div>

                            <?php if ($nextDay <= $maxAllowedDate): ?>
                                <a href="<?= site_url('log-kegiatan') . '?tanggal=' . $nextDay ?>" class="date-nav-btn btn-tactile" title="Hari Berikutnya (<?= date('d/m/Y', strtotime($nextDay)) ?>)" aria-label="Hari Berikutnya">
                                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                </a>
                            <?php else: ?>
                                <button type="button" class="date-nav-btn opacity-50" disabled aria-disabled="true" tabindex="-1" title="Batas akhir tanggal tersedia" aria-label="Hari Berikutnya">
                                    <i class="bi bi-chevron-right" aria-hidden="true"></i>
                                </button>
                            <?php endif; ?>

                            <?php if ($tanggal_terpilih !== $today && $today <= $maxAllowedDate): ?>
                                <a href="<?= site_url('log-kegiatan') ?>?tanggal=<?= $today ?>" class="btn btn-sm btn-primary date-today-btn btn-tactile text-nowrap ms-1" title="Kembali ke Hari Ini">
                                    Hari Ini
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="text-md-end">
                        <div class="legend-status-pill">
                            <span class="ecc-text-muted-aa fw-bold small">Indikator:</span>
                            <span class="legend-item text-success-emphasis" title="Laporan sudah dikirim">
                                <span class="legend-dot legend-dot-success"></span>
                                <span>Terkirim</span>
                            </span>
                            <span class="legend-item text-warning-emphasis" title="Laporan masih draf">
                                <span class="legend-dot legend-dot-warning"></span>
                                <span>Draf</span>
                            </span>
                            <span class="legend-item text-danger-emphasis" title="Hari kerja yang belum diisi">
                                <span class="legend-dot legend-dot-danger"></span>
                                <span>Belum Diisi</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SINGLE UNIFIED TOP ALERT NOTIFICATION -->
            <?php if ($is_locked): ?>
                <div class="alert alert-warning mb-3 shadow-sm py-3 px-3 d-flex align-items-center gap-2 small rounded-4" role="alert">
                    <i class="bi bi-lock-fill text-warning-emphasis fs-5 flex-shrink-0" aria-hidden="true"></i>
                    <div>
                        <strong>Laporan Terkunci.</strong> <?= esc(!empty($lock_reason) ? $lock_reason : 'Laporan tanggal ini sudah dikirim dan tidak dapat diubah.') ?>
                    </div>
                </div>
            <?php elseif (!empty($is_future_date)): ?>
                <div class="alert alert-info border-info-subtle bg-info-subtle text-info-emphasis mb-3 shadow-sm py-3 px-3 small rounded-4" role="status">
                    <strong>Rencana Kegiatan.</strong> Simpan sebagai draf terlebih dahulu. Laporan baru dapat dikirim saat hari kegiatan tiba.
                </div>
            <?php elseif ($isEditingSubmittedLog): ?>
                <div class="alert alert-info border-info-subtle bg-info-subtle text-info-emphasis mb-3 shadow-sm py-3 px-3 small rounded-4" role="status">
                    <strong>Laporan Sudah Terkirim.</strong> Anda masih dapat mengubah kegiatan, lalu klik <strong>Perbarui Laporan</strong> untuk menyimpan perubahan.
                </div>
            <?php elseif (isset($target_status) && $target_status === 'belum_ada'): ?>
                <div class="alert alert-danger mb-3 shadow-sm py-3 px-3 small rounded-4" role="alert">
                    <strong>Target Belum Ada.</strong> Buat target di menu <strong>Target Kinerja Bulanan</strong> terlebih dahulu.
                </div>
            <?php elseif (isset($target_status) && $target_status === 'belum_disetujui'): ?>
                <div class="alert alert-warning mb-3 shadow-sm py-3 px-3 small rounded-4" role="alert">
                    <strong>Target Belum Disetujui.</strong> Menunggu persetujuan atasan sebelum dapat mengisi laporan.
                </div>
            <?php endif; ?>

            <datalist id="daftarSatuanStandar">
                <option value="Laporan">
                <option value="Dokumen">
                <option value="Pertemuan">
                <option value="Kegiatan">
                <option value="Mahasiswa">
                <option value="Peserta">
                <option value="Sertifikat">
                <option value="Paket Kegiatan">
                <option value="Jam Pelajaran (JP)">
                <option value="Surat Keputusan (SK)">
            </datalist>

            <!-- SINGLE UNIFIED FORM FOR BOTH TUGAS POKOK & TAMBAHAN -->
            <form action="<?= site_url('log-kegiatan/store') ?>" method="POST" id="formLog" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="tanggal" value="<?= esc($tanggal_terpilih) ?>">

                <div class="tabel-log-wrapper mb-3 border rounded-4 shadow-sm bg-white overflow-hidden">
                    <table class="table table-bordered table-hover mb-0 tabel-log-bento <?= $is_locked ? 'is-locked-table' : '' ?>" id="tabelLog">
                        <thead>
                            <tr>
                                <th scope="col" class="col-no-log text-center">No</th>
                                <th scope="col" class="col-target-log">Indikator RHK / Tugas</th>
                                <th scope="col" class="col-deskripsi-log">Deskripsi Kegiatan</th>
                                <th scope="col" class="col-capaian-log text-center">Capaian</th>
                                <th scope="col" class="col-bukti-log">Bukti Pekerjaan</th>
                                <?php if ($showAksiCol): ?>
                                    <th scope="col" class="col-aksi-log text-center">Aksi</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- ==================== BAGIAN A: TUGAS POKOK (RHK) ==================== -->
                            <tr class="table-primary text-primary-emphasis fw-bold" id="rowHeaderPokok">
                                <td colspan="<?= $tableColspan ?>" class="py-3 px-3 bg-primary-subtle text-primary-emphasis border-primary-subtle">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 header-section-wrapper">
                                        <span class="fs-6 fw-bold">A. Tugas Pokok (RHK)</span>
                                        <?php if (!$is_locked): ?>
                                            <button type="button" id="tambahBaris" class="btn btn-sm btn-primary btn-tactile btn-section-action rounded-pill shadow-sm fw-semibold">
                                                + Tambah Kegiatan
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>

                            <!-- BARIS TUGAS POKOK -->
                            <?php $rowIndex = 1; ?>
                            <?php if (!empty($rekap_data)): ?>
                                <?php foreach ($rekap_data as $row): ?>
                                    <?php $currentNum = $rowIndex++; ?>
                                    <?php $isPokokRowLocked = ($is_locked || (!$allowEditSubmittedLog && isset($row['status']) && $row['status'] === 'terkirim')); ?>
                                    <tr class="row-tugas-pokok">
                                        <td class="td-no text-center fw-bold ecc-text-muted-aa" data-label="Baris">
                                            <span class="nomor-baris"><?= $currentNum ?></span>
                                            <?php if (!$isPokokRowLocked): ?>
                                                <input type="hidden" name="log_id[]" value="<?= esc($row['id']) ?>">
                                            <?php endif; ?>
                                        </td>
                                        <?php if ($isPokokRowLocked): ?>
                                            <!-- Read-only View -->
                                            <td data-label="Indikator RHK / Tugas">
                                                <?php
                                                $targetName = '-';
                                                if (!empty($row['indikator_kinerja'])) {
                                                    $targetName = esc($row['indikator_kinerja']) . (!empty($row['satuan']) ? ' (' . (!empty($row['target_bulanan']) ? $formatDisplayDecimal($row['target_bulanan']) . ' ' : '') . esc($row['satuan']) . ')' : '');
                                                } else {
                                                    foreach ($daftar_target as $target) {
                                                        if ($target['id'] == $row['target_id']) {
                                                            $targetName = esc($target['indikator_kinerja']) . ' (' . $formatDisplayDecimal($target['target_bulanan']) . ' ' . esc($target['satuan']) . ')';
                                                            break;
                                                        }
                                                    }
                                                }
                                                ?>
                                                <input type="hidden" class="target-select-hidden" value="<?= esc($row['target_id']) ?>" data-capaian-locked="<?= esc((float) ($row['jumlah_capaian'] ?? 0)) ?>">
                                                <div class="readonly-box text-dark fw-semibold"><?= $targetName ?></div>
                                            </td>
                                            <td data-label="Deskripsi Kegiatan">
                                                <div class="readonly-box text-body-secondary"><?= nl2br(esc($row['deskripsi_kegiatan'])) ?></div>
                                            </td>
                                            <td class="col-capaian-log" data-label="Capaian">
                                                <div class="readonly-box text-center fw-bold text-primary-emphasis num-tabular readonly-capaian-box" title="<?= $formatDisplayDecimal($row['jumlah_capaian']) ?> <?= esc($row['satuan'] ?? '') ?>">
                                                    <?= $formatDisplayDecimal($row['jumlah_capaian']) ?> <?= esc($row['satuan'] ?? '') ?>
                                                </div>
                                                <div class="rhk-progress-box d-none"></div>
                                            </td>
                                            <td data-label="Bukti Pekerjaan">
                                                <?php
                                                $safeLink = !empty($row['link_bukti']) && preg_match('#^https?://#i', trim($row['link_bukti'])) ? trim($row['link_bukti']) : null;
                                                ?>
                                                <?php if ($safeLink): ?>
                                                    <div class="text-center">
                                                        <a href="<?= esc($safeLink) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-light text-primary border btn-bukti-link btn-tactile" title="Buka tautan bukti pekerjaan">
                                                            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Bukti
                                                        </a>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="readonly-box text-center ecc-text-muted-aa">-</div>
                                                <?php endif; ?>
                                            </td>
                                            <?php if ($showAksiCol): ?>
                                                <td class="td-aksi text-center">
                                                    <i class="bi bi-lock-fill text-warning-emphasis fs-6" title="Terkunci" aria-hidden="true"></i>
                                                    <span class="visually-hidden">Terkunci</span>
                                                </td>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <!-- Editable Draft View -->
                                            <td data-label="Indikator RHK / Tugas">
                                                <select name="target_id[]" class="form-select form-select-sm target-rhk-select" aria-label="Pilih Target RHK baris <?= $currentNum ?>">
                                                    <option value="">Pilih Target RHK</option>
                                                    <?php
                                                    $foundSelected = false;
                                                    foreach ($daftar_target as $target):
                                                        $cleanIndikator = str_replace('`', '', esc($target['indikator_kinerja']));
                                                        $cleanSatuan = str_replace('`', '', esc($target['satuan']));
                                                        $labelTarget = $cleanIndikator . ' (' . $formatDisplayDecimal($target['target_bulanan']) . ' ' . $cleanSatuan . ')';
                                                        $selected = ($target['id'] == $row['target_id']) ? 'selected' : '';
                                                        if ($selected) {
                                                            $foundSelected = true;
                                                        }
                                                    ?>
                                                        <option value="<?= esc($target['id']) ?>" data-satuan="<?= $cleanSatuan ?>" <?= $selected ?>><?= $labelTarget ?></option>
                                                    <?php endforeach; ?>
                                                    <?php if (!$foundSelected && !empty($row['target_id']) && !empty($row['indikator_kinerja'])): ?>
                                                        <?php $fallbackLabel = esc($row['indikator_kinerja']) . ' (' . esc($row['satuan'] ?? '') . ')'; ?>
                                                        <option value="<?= esc($row['target_id']) ?>" data-satuan="<?= esc($row['satuan'] ?? '') ?>" selected><?= $fallbackLabel ?></option>
                                                    <?php endif; ?>
                                                </select>
                                            </td>
                                            <td data-label="Deskripsi Kegiatan">
                                                <textarea name="deskripsi_kegiatan[]" class="form-control form-control-sm auto-grow-textarea" rows="2" placeholder="Jelaskan apa yang Anda kerjakan hari ini..." aria-label="Deskripsi Kegiatan Pokok baris <?= $currentNum ?>"><?= esc($row['deskripsi_kegiatan']) ?></textarea>
                                            </td>
                                            <td class="col-capaian-log" data-label="Capaian">
                                                <div class="capaian-input-group">
                                                    <input type="text" inputmode="decimal" maxlength="20" autocomplete="off" name="jumlah_capaian[]" class="form-control input-capaian-num input-target-val text-center num-tabular fw-bold text-primary" placeholder="0" value="<?= esc($formatInputDecimal($row['jumlah_capaian'])) ?>" title="<?= $formatDisplayDecimal($row['jumlah_capaian']) ?>" aria-label="Jumlah Capaian Pokok baris <?= $currentNum ?>">
                                                    <span class="badge-capaian-satuan" title="<?= esc($row['satuan'] ?? '-') ?>"><?= esc($row['satuan'] ?? '-') ?></span>
                                                </div>
                                                <div class="rhk-progress-box d-none"></div>
                                            </td>
                                            <td data-label="Bukti Pekerjaan">
                                                <input type="url" name="link_bukti[]" class="form-control form-control-sm" placeholder="https://..." value="<?= esc($row['link_bukti']) ?>" title="<?= esc($row['link_bukti']) ?>" aria-label="Tautan Bukti Pekerjaan Pokok baris <?= $currentNum ?>">
                                            </td>
                                            <?php if ($showAksiCol): ?>
                                                <td class="td-aksi text-center">
                                                    <button type="button" class="btn btn-outline-danger btn-sm rounded-circle hapus-baris btn-tactile btn-hapus-baris" data-id="<?= esc($row['id']) ?>" title="Hapus baris" aria-label="Hapus kegiatan pokok baris <?= $currentNum ?>">
                                                        <i class="bi bi-trash3" aria-hidden="true"></i>
                                                    </button>
                                                </td>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <?php if (!$is_locked && empty($rekap_data)): ?>
                                <!-- Baris Input Baru Default Tugas Pokok -->
                                <tr class="row-tugas-pokok input-row">
                                    <td class="td-no text-center fw-bold ecc-text-muted-aa" data-label="Baris">
                                        <span class="nomor-baris">1</span>
                                        <input type="hidden" name="log_id[]" value="">
                                    </td>
                                    <td data-label="Indikator RHK / Tugas">
                                        <select name="target_id[]" class="form-select form-select-sm target-rhk-select" aria-label="Pilih Target RHK baris 1">
                                            <option value="">Pilih Target RHK</option>
                                            <?php foreach ($daftar_target as $target): ?>
                                                <?php
                                                $cleanIndikator = str_replace('`', '', esc($target['indikator_kinerja']));
                                                $cleanSatuan = str_replace('`', '', esc($target['satuan']));
                                                $labelTarget = $cleanIndikator . ' (' . $formatDisplayDecimal($target['target_bulanan']) . ' ' . $cleanSatuan . ')';
                                                ?>
                                                <option value="<?= esc($target['id']) ?>" data-satuan="<?= $cleanSatuan ?>"><?= $labelTarget ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td data-label="Deskripsi Kegiatan">
                                        <textarea name="deskripsi_kegiatan[]" class="form-control form-control-sm auto-grow-textarea" rows="2" placeholder="Jelaskan apa yang Anda kerjakan hari ini..." aria-label="Deskripsi Kegiatan Pokok baris 1"></textarea>
                                    </td>
                                    <td class="col-capaian-log" data-label="Capaian">
                                        <div class="capaian-input-group">
                                            <input type="text" inputmode="decimal" maxlength="20" autocomplete="off" name="jumlah_capaian[]" class="form-control input-capaian-num input-target-val text-center num-tabular fw-bold text-primary" placeholder="0" aria-label="Jumlah Capaian Pokok baris 1">
                                            <span class="badge-capaian-satuan" title="-">-</span>
                                        </div>
                                        <div class="rhk-progress-box d-none"></div>
                                    </td>
                                    <td data-label="Bukti Pekerjaan">
                                        <input type="url" name="link_bukti[]" class="form-control form-control-sm" placeholder="https://..." aria-label="Tautan Bukti Pekerjaan Pokok baris 1">
                                    </td>
                                    <td class="td-aksi text-center">
                                        <button type="button" class="btn btn-outline-danger btn-sm rounded-circle hapus-baris btn-tactile btn-hapus-baris" title="Hapus baris" aria-label="Hapus kegiatan pokok baris 1">
                                            <i class="bi bi-trash3" aria-hidden="true"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endif; ?>

                            <!-- ==================== BAGIAN B: TUGAS TAMBAHAN ==================== -->
                            <tr class="table-light text-dark fw-bold" id="rowHeaderTambahan">
                                <td colspan="<?= $tableColspan ?>" class="py-3 px-3 bg-light border-top border-bottom border-secondary-subtle">
                                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 header-section-wrapper">
                                        <span class="text-dark fs-6 fw-bold">B. Tugas Tambahan</span>
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <?php if ($isRemunTtEnabledView): ?>
                                                <a href="<?= site_url('tugas-tambahan-remunerasi') ?>" class="btn-remun-shortcut" title="Buka halaman pengajuan tugas tambahan remunerasi">
                                                    Ajukan Tugas Tambahan Remunerasi <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if (!$is_locked): ?>
                                                <button type="button" id="tambahBarisTambahan" class="btn btn-sm btn-outline-success btn-tactile btn-section-action rounded-pill shadow-sm fw-semibold">
                                                    + Tambah Tugas
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>

                            <!-- BARIS TUGAS TAMBAHAN -->
                            <?php $rowTmbIndex = 1; ?>
                            <?php if (!empty($rekap_data_tambahan)): ?>
                                <?php foreach ($rekap_data_tambahan as $rowTmb): ?>
                                    <?php $currentTmbNum = $rowTmbIndex++; ?>
                                    <?php $isTmbRowLocked = ($is_locked || (!$allowEditSubmittedLog && isset($rowTmb['status']) && $rowTmb['status'] === 'terkirim')); ?>
                                    <tr class="row-tugas-tambahan">
                                        <td class="td-no text-center fw-bold ecc-text-muted-aa" data-label="Baris">
                                            <span class="nomor-baris-tmb"><?= $currentTmbNum ?></span>
                                            <?php if (!$isTmbRowLocked): ?>
                                                <input type="hidden" name="log_tambahan_id[]" value="<?= esc($rowTmb['id']) ?>">
                                            <?php endif; ?>
                                        </td>
                                        <?php if ($isTmbRowLocked): ?>
                                            <!-- Read-only View -->
                                            <td data-label="Kategori">
                                                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-1 rounded-pill fw-semibold">
                                                    Tugas Tambahan
                                                </span>
                                                <?php
                                                $linkedPrId = (int) ($rowTmb['tugas_tambahan_remunerasi_id'] ?? 0);
                                                $linkedPr = ($linkedPrId > 0 && isset($penugasanRemunMap[$linkedPrId])) ? $penugasanRemunMap[$linkedPrId] : null;
                                                ?>
                                                <?php if ($linkedPr): ?>
                                                    <div class="small text-primary-emphasis fw-semibold mt-2" title="<?= esc($formatRemunLabel($linkedPr)) ?>">
                                                        <?= esc($formatRemunLabel($linkedPr)) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td data-label="Deskripsi Kegiatan">
                                                <div class="readonly-box text-body-secondary"><?= nl2br(esc($rowTmb['deskripsi_kegiatan'])) ?></div>
                                            </td>
                                            <td class="col-capaian-log" data-label="Capaian">
                                                <?php $hasCapaianTmb = isset($rowTmb['jumlah_capaian']) && $rowTmb['jumlah_capaian'] !== null && $rowTmb['jumlah_capaian'] !== ''; ?>
                                                <div class="readonly-box text-center fw-bold text-success-emphasis num-tabular readonly-capaian-box" title="<?= $hasCapaianTmb ? $formatDisplayDecimal($rowTmb['jumlah_capaian']) : '-' ?> <?= esc($rowTmb['satuan'] ?? '') ?>">
                                                    <?= $hasCapaianTmb ? $formatDisplayDecimal($rowTmb['jumlah_capaian']) : '-' ?> <?= esc($rowTmb['satuan'] ?? '') ?>
                                                </div>
                                            </td>
                                            <td data-label="Bukti Pekerjaan">
                                                <?php
                                                $safeLinkTmb = !empty($rowTmb['link_bukti']) && preg_match('#^https?://#i', trim($rowTmb['link_bukti'])) ? trim($rowTmb['link_bukti']) : null;
                                                ?>
                                                <?php if ($safeLinkTmb): ?>
                                                    <div class="text-center">
                                                        <a href="<?= esc($safeLinkTmb) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-light text-primary border btn-bukti-link btn-tactile" title="Buka tautan bukti pekerjaan">
                                                            <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i> Bukti
                                                        </a>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="readonly-box text-center ecc-text-muted-aa">-</div>
                                                <?php endif; ?>
                                            </td>
                                            <?php if ($showAksiCol): ?>
                                                <td class="td-aksi text-center">
                                                    <i class="bi bi-lock-fill text-warning-emphasis fs-6" title="Terkunci" aria-hidden="true"></i>
                                                    <span class="visually-hidden">Terkunci</span>
                                                </td>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <!-- Editable Draft View -->
                                            <?php
                                            $rowLinkedPrId = (int) ($rowTmb['tugas_tambahan_remunerasi_id'] ?? 0);
                                            $rowLinkedPr = ($rowLinkedPrId > 0 && isset($penugasanRemunMap[$rowLinkedPrId])) ? $penugasanRemunMap[$rowLinkedPrId] : null;
                                            $isRowLinkedLogHarian = ($rowLinkedPr !== null && (string) ($rowLinkedPr['status_approval'] ?? '') === 'LOG_HARIAN');
                                            ?>
                                            <td data-label="<?= (!$isRowLinkedLogHarian && !empty($penugasanRemunList)) ? 'Tautan Penugasan' : 'Kategori' ?>">
                                                <?php if ($isRowLinkedLogHarian): ?>
                                                    <span class="badge bg-light text-secondary border px-3 py-1 rounded-pill fw-semibold">
                                                        Catatan Harian
                                                    </span>
                                                    <div class="small text-secondary fw-semibold mt-2" title="<?= esc($formatRemunLabel($rowLinkedPr)) ?>">
                                                        <?= esc($formatRemunLabel($rowLinkedPr)) ?>
                                                    </div>
                                                    <input type="hidden" name="tugas_tambahan_remunerasi_id[]" value="<?= $rowLinkedPrId ?>">
                                                <?php elseif (!empty($penugasanRemunList)): ?>
                                                    <select name="tugas_tambahan_remunerasi_id[]" class="form-select select-remun-link" aria-label="Tautkan Penugasan baris <?= $currentTmbNum ?>">
                                                        <option value="">Tanpa tautan penugasan</option>
                                                        <?php foreach ($penugasanRemunList as $prOpt): ?>
                                                            <?php $prLabel = $formatRemunLabel($prOpt); ?>
                                                            <option value="<?= (int) $prOpt['id'] ?>" <?= ($rowLinkedPrId === (int) $prOpt['id']) ? 'selected' : '' ?>>
                                                                <?= esc($prLabel) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                <?php else: ?>
                                                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-1 rounded-pill fw-semibold">
                                                        Tugas Tambahan
                                                    </span>
                                                    <input type="hidden" name="tugas_tambahan_remunerasi_id[]" value="<?= esc($rowTmb['tugas_tambahan_remunerasi_id'] ?? '') ?>">
                                                <?php endif; ?>
                                            </td>
                                            <td data-label="Deskripsi Kegiatan">
                                                <textarea name="deskripsi_kegiatan_tambahan[]" class="form-control form-control-sm auto-grow-textarea" rows="2" placeholder="Jelaskan tugas tambahan yang Anda kerjakan hari ini..." aria-label="Deskripsi Kegiatan Tambahan baris <?= $currentTmbNum ?>"><?= esc($rowTmb['deskripsi_kegiatan']) ?></textarea>
                                            </td>
                                            <td class="col-capaian-log" data-label="Capaian">
                                                <?php
                                                $rawCapaianTmb = $rowTmb['jumlah_capaian'] ?? null;
                                                $isZeroDraftTmb = ($rawCapaianTmb === null || $rawCapaianTmb === '' || (((float) $rawCapaianTmb) == 0.0 && ($rowTmb['status'] ?? 'draft') === 'draft'));
                                                $valCapaianTmb = $isZeroDraftTmb ? '' : $formatInputDecimal($rawCapaianTmb);
                                                $titleCapaianTmb = $isZeroDraftTmb ? '' : $formatDisplayDecimal($rawCapaianTmb);
                                                ?>
                                                <div class="capaian-input-group">
                                                    <input type="text" inputmode="decimal" maxlength="20" autocomplete="off" name="jumlah_capaian_tambahan[]" class="form-control input-capaian-num input-target-val text-center num-tabular fw-bold text-success-emphasis" placeholder="0" value="<?= esc($valCapaianTmb) ?>" title="<?= esc($titleCapaianTmb) ?>" aria-label="Jumlah Capaian Tambahan baris <?= $currentTmbNum ?>">
                                                    <input type="text" name="satuan_tambahan[]" class="form-control input-satuan-val input-satuan-tambahan text-center" placeholder="Satuan" list="daftarSatuanStandar" value="<?= esc($rowTmb['satuan'] ?? '') ?>" title="<?= esc($rowTmb['satuan'] ?? '') ?>" aria-label="Satuan Capaian Tambahan baris <?= $currentTmbNum ?>">
                                                </div>
                                            </td>
                                            <td data-label="Bukti Pekerjaan">
                                                <input type="url" name="link_bukti_tambahan[]" class="form-control form-control-sm" placeholder="https://..." value="<?= esc($rowTmb['link_bukti']) ?>" title="<?= esc($rowTmb['link_bukti']) ?>" aria-label="Tautan Bukti Pekerjaan Tambahan baris <?= $currentTmbNum ?>">
                                            </td>
                                            <?php if ($showAksiCol): ?>
                                                <td class="td-aksi text-center">
                                                    <button type="button" class="btn btn-outline-danger btn-sm rounded-circle hapus-baris-tmb btn-tactile btn-hapus-baris" data-id="<?= esc($rowTmb['id']) ?>" title="Hapus baris" aria-label="Hapus tugas tambahan baris <?= $currentTmbNum ?>">
                                                        <i class="bi bi-trash3" aria-hidden="true"></i>
                                                    </button>
                                                </td>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- SINGLE UNIFIED BUTTON TOOLBAR AT BOTTOM -->
                <?php if (!$is_locked): ?>
                    <div class="d-flex justify-content-end align-items-center mt-4 gap-2 btn-action-container bento-stagger bento-stagger-3">
                        <?php if (!$isEditingSubmittedLog): ?>
                            <button type="button" id="btnSimpanSementara" class="btn <?= empty($is_future_date) ? 'btn-outline-primary fw-semibold' : 'btn-primary fw-bold' ?> btn-tactile rounded-pill shadow-sm px-4 py-2">
                                Simpan Draf
                            </button>
                        <?php endif; ?>
                        <?php if (empty($is_future_date)): ?>
                            <button type="submit" class="btn btn-primary btn-tactile rounded-pill shadow-sm px-4 py-2 fw-bold">
                                <?= $isEditingSubmittedLog ? 'Perbarui Laporan' : 'Kirim Laporan' ?>
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </form>

            <!-- Template DOM HTML untuk Baris Baru -->
            <template id="templateRowPokok">
                <tr class="row-tugas-pokok input-row row-slide-in">
                    <td class="td-no text-center fw-bold ecc-text-muted-aa" data-label="Baris">
                        <span class="nomor-baris">1</span>
                        <input type="hidden" name="log_id[]" value="">
                    </td>
                    <td data-label="Indikator RHK / Tugas">
                        <select name="target_id[]" class="form-select form-select-sm target-rhk-select" aria-label="Pilih Target RHK">
                            <option value="">Pilih Target RHK</option>
                            <?php if (!empty($daftar_target)): ?>
                                <?php foreach ($daftar_target as $target): ?>
                                    <?php
                                    $cleanIndikator = str_replace('`', '', esc($target['indikator_kinerja']));
                                    $cleanSatuan = str_replace('`', '', esc($target['satuan']));
                                    $labelTarget = $cleanIndikator . ' (' . $formatDisplayDecimal($target['target_bulanan']) . ' ' . $cleanSatuan . ')';
                                    ?>
                                    <option value="<?= esc($target['id']) ?>" data-satuan="<?= $cleanSatuan ?>"><?= $labelTarget ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </td>
                    <td data-label="Deskripsi Kegiatan">
                        <textarea name="deskripsi_kegiatan[]" class="form-control form-control-sm auto-grow-textarea" rows="2" placeholder="Jelaskan apa yang Anda kerjakan hari ini..." aria-label="Deskripsi Kegiatan Pokok"></textarea>
                    </td>
                    <td class="col-capaian-log" data-label="Capaian">
                        <div class="capaian-input-group">
                            <input type="text" inputmode="decimal" maxlength="20" autocomplete="off" name="jumlah_capaian[]" class="form-control input-capaian-num input-target-val text-center num-tabular fw-bold text-primary" placeholder="0" aria-label="Jumlah Capaian Pokok">
                            <span class="badge-capaian-satuan" title="-">-</span>
                        </div>
                        <div class="rhk-progress-box d-none"></div>
                    </td>
                    <td data-label="Bukti Pekerjaan">
                        <input type="url" name="link_bukti[]" class="form-control form-control-sm" placeholder="https://..." aria-label="Tautan Bukti Pekerjaan Pokok">
                    </td>
                    <td class="td-aksi text-center">
                        <button type="button" class="btn btn-outline-danger btn-sm rounded-circle hapus-baris btn-tactile btn-hapus-baris" title="Hapus baris" aria-label="Hapus kegiatan pokok">
                            <i class="bi bi-trash3" aria-hidden="true"></i>
                        </button>
                    </td>
                </tr>
            </template>

            <template id="templateRowTambahan">
                <tr class="row-tugas-tambahan row-slide-in">
                    <td class="td-no text-center fw-bold ecc-text-muted-aa" data-label="Baris">
                        <span class="nomor-baris-tmb">1</span>
                        <input type="hidden" name="log_tambahan_id[]" value="">
                    </td>
                    <td data-label="<?= !empty($penugasanRemunList) ? 'Tautan Penugasan' : 'Kategori' ?>">
                        <?php if (!empty($penugasanRemunList)): ?>
                            <select name="tugas_tambahan_remunerasi_id[]" class="form-select select-remun-link" aria-label="Tautkan Penugasan">
                                <option value="">Tanpa tautan penugasan</option>
                                <?php foreach ($penugasanRemunList as $prOpt): ?>
                                    <?php $prLabel = $formatRemunLabel($prOpt); ?>
                                    <option value="<?= (int) $prOpt['id'] ?>">
                                        <?= esc($prLabel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-1 rounded-pill fw-semibold">
                                Tugas Tambahan
                            </span>
                            <input type="hidden" name="tugas_tambahan_remunerasi_id[]" value="">
                        <?php endif; ?>
                    </td>
                    <td data-label="Deskripsi Kegiatan">
                        <textarea name="deskripsi_kegiatan_tambahan[]" class="form-control form-control-sm auto-grow-textarea" rows="2" placeholder="Jelaskan tugas tambahan yang Anda kerjakan hari ini..." aria-label="Deskripsi Kegiatan Tambahan"></textarea>
                    </td>
                    <td class="col-capaian-log" data-label="Capaian">
                        <div class="capaian-input-group">
                            <input type="text" inputmode="decimal" maxlength="20" autocomplete="off" name="jumlah_capaian_tambahan[]" class="form-control input-capaian-num input-target-val text-center num-tabular fw-bold text-success-emphasis" placeholder="0" aria-label="Jumlah Capaian Tambahan">
                            <input type="text" name="satuan_tambahan[]" class="form-control input-satuan-val input-satuan-tambahan text-center" placeholder="Satuan" list="daftarSatuanStandar" aria-label="Satuan Capaian Tambahan">
                        </div>
                    </td>
                    <td data-label="Bukti Pekerjaan">
                        <input type="url" name="link_bukti_tambahan[]" class="form-control form-control-sm" placeholder="https://..." aria-label="Tautan Bukti Pekerjaan Tambahan">
                    </td>
                    <td class="td-aksi text-center">
                        <button type="button" class="btn btn-outline-danger btn-sm rounded-circle hapus-baris-tmb btn-tactile btn-hapus-baris" title="Hapus" aria-label="Hapus tugas tambahan">
                            <i class="bi bi-trash3" aria-hidden="true"></i>
                        </button>
                    </td>
                </tr>
            </template>
        </div>
    </div>
</div>

<!-- MODAL PANDUAN & ATURAN LAPOR KEGIATAN HARIAN -->
<div class="modal fade" id="modalPanduanLogKegiatan" tabindex="-1" aria-labelledby="modalPanduanLogLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <h2 class="modal-title h5 fw-bold text-dark mb-1" id="modalPanduanLogLabel">Panduan &amp; Aturan Lapor Kegiatan Harian</h2>
                    <p class="small ecc-text-muted-aa mb-0">Ringkasan tata cara pengisian dan ketentuan pelaporan harian di Evidence Command Center (ECC).</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body px-4 py-4">
                <div class="d-flex flex-column gap-3">
                    <!-- 1. Alur Pengisian -->
                    <section class="panduan-section" aria-labelledby="panduanAlurTitle">
                        <h3 class="panduan-section-title" id="panduanAlurTitle">1. Alur Pengisian Harian</h3>
                        <ol class="panduan-steps">
                            <li class="panduan-step-item">
                                <span class="panduan-step-num num-tabular" aria-hidden="true">1</span>
                                <div>
                                    <strong>Pastikan Target Bulanan Disetujui.</strong> Buat target pada menu <strong>Target Kinerja Bulanan</strong> dan tunggu persetujuan atasan langsung sebelum mengisi laporan harian.
                                </div>
                            </li>
                            <li class="panduan-step-item">
                                <span class="panduan-step-num num-tabular" aria-hidden="true">2</span>
                                <div>
                                    <strong>Pilih Tanggal Kegiatan.</strong> Gunakan pemilih tanggal atau tombol panah kiri/kanan. Warna titik pada kalender menandakan status harian:
                                    <div class="panduan-legend-row">
                                        <span class="legend-item text-success-emphasis"><span class="legend-dot legend-dot-success" aria-hidden="true"></span> Terkirim</span>
                                        <span class="legend-item text-warning-emphasis"><span class="legend-dot legend-dot-warning" aria-hidden="true"></span> Draf</span>
                                        <span class="legend-item text-danger-emphasis"><span class="legend-dot legend-dot-danger" aria-hidden="true"></span> Hari kerja belum diisi</span>
                                    </div>
                                </div>
                            </li>
                            <li class="panduan-step-item">
                                <span class="panduan-step-num num-tabular" aria-hidden="true">3</span>
                                <div>
                                    <strong>Lengkapi Bagian A (Tugas Pokok) atau Bagian B (Tugas Tambahan).</strong> Isi uraian pekerjaan, angka capaian, dan tautan bukti pekerjaan (contoh: Google Drive diawali <code>https://</code>).
                                </div>
                            </li>
                            <li class="panduan-step-item">
                                <span class="panduan-step-num num-tabular" aria-hidden="true">4</span>
                                <div>
                                    <strong>Simpan Draf atau Kirim Laporan.</strong> Pilih <strong>Simpan Draf</strong> jika pekerjaan masih berlangsung. Pilih <strong>Kirim Laporan</strong> jika seluruh data hari tersebut sudah lengkap.
                                </div>
                            </li>
                        </ol>
                    </section>

                    <!-- 2. Perbedaan Tugas Pokok & Tugas Tambahan -->
                    <section class="panduan-section" aria-labelledby="panduanBagianTitle">
                        <h3 class="panduan-section-title" id="panduanBagianTitle">2. Tugas Pokok vs Tugas Tambahan</h3>
                        <ul class="panduan-list">
                            <li>
                                <strong>Bagian A — Tugas Pokok (RHK):</strong> Pekerjaan yang sesuai dengan target RHK bulanan Anda. Setiap angka capaian langsung dihitung terhadap progres target bulan berjalan.
                            </li>
                            <li>
                                <strong>Bagian B — Tugas Tambahan:</strong> Pekerjaan di luar target RHK bulanan, termasuk:
                                <ul class="mt-2 mb-0 ps-3 d-flex flex-column gap-1">
                                    <li>Tugas penunjang harian atau kegiatan yang sudah menerima <strong>uang perjalanan dinas, lembur, honorarium, atau tunjangan lain</strong> tetap wajib dicatat di Bagian B sebagai bukti kinerja harian (tidak perlu diajukan untuk tambahan remunerasi).</li>
                                    <li>Tugas tambahan murni di luar tupoksi tanpa imbalan lain dapat diajukan pada menu <strong>Tugas Tambahan Remunerasi</strong> agar dinilai bobot remunerasinya.</li>
                                </ul>
                            </li>
                        </ul>
                    </section>

                    <?php if ($isRemunTtEnabledView): ?>
                    <!-- 3. Kaitan dengan Tugas Tambahan Remunerasi -->
                    <section class="panduan-section" aria-labelledby="panduanRemunTitle">
                        <h3 class="panduan-section-title" id="panduanRemunTitle">3. Kaitan dengan Tugas Tambahan Remunerasi</h3>
                        <ul class="panduan-list">
                            <li>
                                <strong>Tautan Penugasan Remunerasi:</strong> Pilihan tautan penugasan di Bagian B hanya menampilkan penugasan yang sudah <strong>Disetujui</strong> dan sesuai <strong>rentang tanggal pelaksanaan</strong> (pengajuan draf, menunggu persetujuan, ditolak, atau di luar tanggal penugasan tidak muncul). Anda tetap dapat mencatat tugas tambahan harian tanpa tautan.
                            </li>
                            <li>
                                <strong>Kegiatan 1 Hari:</strong> Jika Anda mencentang opsi pencatatan otomatis saat mengajukan di menu <strong>Tugas Tambahan Remunerasi</strong>, catatan harian akan otomatis dibuat setelah pengajuan resmi dikirim.
                            </li>
                            <li>
                                <strong>Kegiatan Multi-Hari atau Lintas Bulan:</strong> Ajukan <strong>1 kali saja</strong> per surat tugas pada menu <strong>Tugas Tambahan Remunerasi</strong> (periode mengikuti tanggal selesai), lalu catat aktivitas harian pada setiap tanggal pelaksanaan di Bagian B dan tautkan ke penugasan tersebut.
                            </li>
                            <li>
                                <strong>Persiapan Sebelum Hari-H &amp; Pencegahan Pembayaran Ganda:</strong> Aktivitas persiapan harian (misalnya rapat atau gladi resik) tetap dapat dicatat di laporan harian. Jika hari pelaksanaan atau persiapan sudah dibayarkan melalui uang lembur atau perjalanan dinas, kegiatan tersebut hanya dicatat sebagai laporan harian tanpa tambahan bobot remunerasi.
                            </li>
                        </ul>
                    </section>
                    <?php endif; ?>

                    <!-- 4. Ketentuan Penting -->
                    <section class="panduan-section" aria-labelledby="panduanAturanTitle">
                        <h3 class="panduan-section-title" id="panduanAturanTitle"><?= $isRemunTtEnabledView ? '4.' : '3.' ?> Ketentuan Penting</h3>
                        <ul class="panduan-list">
                            <li>
                                <strong>Rencana Tanggal Mendatang:</strong> Tanggal yang belum tiba hanya dapat disimpan sebagai <strong>Draf</strong> dan baru dapat dikirim saat hari pelaksanaan tiba.
                            </li>
                            <li>
                                <strong>Syarat Kirim Laporan:</strong> Isi minimal 1 baris kegiatan. Setiap baris yang diisi wajib memiliki uraian kegiatan, capaian lebih dari <code>0</code>, dan tautan bukti pekerjaan yang benar (<code>https://...</code>).
                            </li>
                            <li>
                                <strong>Laporan Terkunci:</strong> Setelah laporan terkirim dan terkunci, perubahan hanya dapat dilakukan jika atasan langsung membuka kunci revisi.
                            </li>
                            <li>
                                <strong>Ketertiban Pengisian:</strong> Isi laporan secara rutin setiap hari kerja agar pemantauan progres target bulanan dan penilaian kinerja oleh atasan langsung berjalan lancar.
                            </li>
                        </ul>
                    </section>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <?php if ($isRemunTtEnabledView): ?>
                    <a href="<?= site_url('tugas-tambahan-remunerasi') ?>" class="btn-remun-shortcut">
                        Buka Tugas Tambahan Remunerasi <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                    </a>
                <?php else: ?>
                    <span></span>
                <?php endif; ?>
                <button type="button" class="btn btn-primary btn-tactile rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">
                    Mengerti
                </button>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/vendor/jquery/jquery.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/select2/select2.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/flatpickr/flatpickr.min.js') ?>"></script>
<script src="<?= base_url('assets/vendor/flatpickr/l10n/id.js') ?>"></script>
<script>
    $(document).ready(function() {
        const tabelLog = $('#tabelLog tbody');
        const idNumberFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 4 });
        const pctFormatter = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });
        const targetProgressMap = <?= json_encode($target_progress_map ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const isFutureDateLog = <?= !empty($is_future_date) ? 'true' : 'false' ?>;

        function round4(num) {
            return Math.round((Number(num) || 0) * 10000) / 10000;
        }

        function parseCapaianNum(raw) {
            const cleaned = String(raw ?? '').trim().replace(',', '.');
            if (cleaned === '') return 0;
            const parsed = parseFloat(cleaned);
            if (!Number.isFinite(parsed) || parsed < 0) return 0;
            return round4(parsed);
        }

        function getRowTargetId($row) {
            const $sel = $row.find('select[name="target_id[]"]');
            if ($sel.length) {
                return String($sel.val() || '').trim();
            }
            const $hidden = $row.find('.target-select-hidden');
            if ($hidden.length) {
                return String($hidden.val() || '').trim();
            }
            return '';
        }

        function isRowLockedSent($row) {
            return $row.find('.target-select-hidden').length > 0 && $row.find('input[name="jumlah_capaian[]"]').length === 0;
        }

        function getRowCapaianValue($row) {
            const $input = $row.find('input[name="jumlah_capaian[]"]');
            if ($input.length) {
                return parseCapaianNum($input.val());
            }
            const $hidden = $row.find('.target-select-hidden');
            if ($hidden.length) {
                return parseCapaianNum($hidden.attr('data-capaian-locked'));
            }
            return 0;
        }

        function recalculateAllRhkProgress(highlightTargetId) {
            const lockedTodayByTarget = {};
            const editingTodayByTarget = {};

            tabelLog.find('tr.row-tugas-pokok').each(function() {
                const $row = $(this);
                const tid = getRowTargetId($row);
                if (!tid) return;
                const val = getRowCapaianValue($row);
                if (isRowLockedSent($row)) {
                    lockedTodayByTarget[tid] = round4((lockedTodayByTarget[tid] || 0) + val);
                } else {
                    editingTodayByTarget[tid] = round4((editingTodayByTarget[tid] || 0) + val);
                }
            });

            tabelLog.find('tr.row-tugas-pokok').each(function() {
                const $row = $(this);
                const $box = $row.find('.rhk-progress-box');
                if (!$box.length) return;

                const tid = getRowTargetId($row);
                const info = tid ? targetProgressMap[tid] : null;
                if (!info) {
                    $box.addClass('d-none').removeClass('is-complete').removeAttr('title').empty();
                    return;
                }

                const targetVal = round4(info.target || 0);
                const sentTotal = round4((Number(info.terkirim_lain) || 0) + (lockedTodayByTarget[tid] || 0));
                const draftOther = round4(Number(info.draft_lain) || 0);
                const editingToday = round4(editingTodayByTarget[tid] || 0);
                const combinedTotal = round4(sentTotal + draftOther + editingToday);

                const pctCombinedRaw = targetVal > 0 ? (combinedTotal / targetVal) * 100 : 0;
                const pctDisplay = Math.round(pctCombinedRaw * 10) / 10;

                // Lebar berjenjang 3 segmen (Terkirim -> Draf -> Input Aktif) tanpa melampaui 100%
                const sentPctRaw = targetVal > 0 ? Math.max(0, (sentTotal / targetVal) * 100) : 0;
                const draftPctRaw = targetVal > 0 ? Math.max(0, (draftOther / targetVal) * 100) : 0;
                const inputPctRaw = targetVal > 0 ? Math.max(0, (editingToday / targetVal) * 100) : 0;

                const wSent = Math.min(100, sentPctRaw);
                const wDraft = Math.min(Math.max(0, 100 - wSent), draftPctRaw);
                const wInput = Math.min(Math.max(0, 100 - wSent - wDraft), inputPctRaw);

                const isSentComplete = targetVal > 0 && sentTotal >= targetVal;
                const isCombinedComplete = targetVal > 0 && combinedTotal >= targetVal;
                const isCombinedOver = targetVal > 0 && combinedTotal > targetVal;
                const sisa = round4(Math.max(0, targetVal - combinedTotal));
                const lebih = round4(Math.max(0, combinedTotal - targetVal));

                const currentStr = idNumberFormatter.format(combinedTotal);
                const targetStr = idNumberFormatter.format(targetVal);
                const pctStr = pctFormatter.format(pctDisplay) + '%';
                const inputLabel = isFutureDateLog ? 'Rencana' : 'Input';

                let metaText = '';
                if (targetVal > 0) {
                    if (isSentComplete && sentTotal > targetVal) {
                        metaText = 'Melebihi target (+' + idNumberFormatter.format(round4(sentTotal - targetVal)) + ')';
                    } else if (isSentComplete) {
                        metaText = 'Target terkirim tercapai';
                    } else if (isCombinedOver) {
                        metaText = 'Proyeksi melebihi target (+' + idNumberFormatter.format(lebih) + ')';
                    } else if (isCombinedComplete) {
                        metaText = 'Target terpenuhi setelah dikirim';
                    } else {
                        metaText = 'Sisa ' + idNumberFormatter.format(sisa);
                    }
                }

                const tooltipParts = [
                    'Terkirim: ' + idNumberFormatter.format(sentTotal),
                    'Draf lain: ' + idNumberFormatter.format(draftOther),
                    inputLabel + ' ini: ' + idNumberFormatter.format(editingToday)
                ];
                if (info.satuan) {
                    tooltipParts.push('Satuan: ' + info.satuan);
                }

                if (!$box.find('.rhk-progress-track').length) {
                    $box.html(
                        '<div class="rhk-progress-header">' +
                            '<div class="rhk-progress-numbers">' +
                                'Total <span class="rhk-prog-current num-tabular"></span>' +
                                ' / <span class="rhk-prog-target num-tabular"></span>' +
                            '</div>' +
                            '<span class="rhk-prog-pct num-tabular"></span>' +
                        '</div>' +
                        '<div class="rhk-progress-track" role="progressbar" aria-valuemin="0" aria-label="Progres gabungan capaian RHK">' +
                            '<div class="rhk-seg rhk-seg-sent"></div>' +
                            '<div class="rhk-seg rhk-seg-draft"></div>' +
                            '<div class="rhk-seg rhk-seg-input"></div>' +
                        '</div>' +
                        '<div class="rhk-progress-breakdown num-tabular">' +
                            '<span class="rhk-bk-item rhk-bk-sent"><span class="rhk-bk-dot rhk-bk-dot-sent" aria-hidden="true"></span><span class="rhk-bk-text"></span></span>' +
                            '<span class="rhk-bk-item rhk-bk-draft d-none"><span class="rhk-bk-dot rhk-bk-dot-draft" aria-hidden="true"></span><span class="rhk-bk-text"></span></span>' +
                            '<span class="rhk-bk-item rhk-bk-input d-none"><span class="rhk-bk-dot rhk-bk-dot-input" aria-hidden="true"></span><span class="rhk-bk-text"></span></span>' +
                        '</div>' +
                        '<div class="rhk-progress-meta num-tabular"></div>'
                    );
                }

                $box.removeClass('d-none')
                    .toggleClass('is-complete', isSentComplete)
                    .attr('title', tooltipParts.join(' · '));

                $box.find('.rhk-prog-current').text(currentStr);
                $box.find('.rhk-prog-target').text(targetStr);
                $box.find('.rhk-prog-pct').text(pctStr);
                $box.find('.rhk-progress-track')
                    .attr('aria-valuemax', targetVal)
                    .attr('aria-valuenow', combinedTotal);
                $box.find('.rhk-seg-sent').css('width', wSent.toFixed(1) + '%');
                $box.find('.rhk-seg-draft').css('width', wDraft.toFixed(1) + '%');
                $box.find('.rhk-seg-input').css('width', wInput.toFixed(1) + '%');

                $box.find('.rhk-bk-sent .rhk-bk-text').text('Terkirim ' + idNumberFormatter.format(sentTotal));
                const $bkDraft = $box.find('.rhk-bk-draft');
                if (draftOther > 0) {
                    $bkDraft.removeClass('d-none').find('.rhk-bk-text').text('Draf ' + idNumberFormatter.format(draftOther));
                } else {
                    $bkDraft.addClass('d-none');
                }
                const $bkInput = $box.find('.rhk-bk-input');
                if (editingToday > 0) {
                    $bkInput.removeClass('d-none').find('.rhk-bk-text').text(inputLabel + ' +' + idNumberFormatter.format(editingToday));
                } else {
                    $bkInput.addClass('d-none');
                }

                const $meta = $box.find('.rhk-progress-meta');
                if (metaText) {
                    $meta.text(metaText).removeClass('d-none');
                } else {
                    $meta.text('').addClass('d-none');
                }

                if (highlightTargetId && String(highlightTargetId) === tid) {
                    const $valEl = $box.find('.rhk-prog-current');
                    $valEl.addClass('rhk-val-bump');
                    setTimeout(function() {
                        $valEl.removeClass('rhk-val-bump');
                    }, 180);
                }
            });
        }

        const supportsFieldSizing = typeof CSS !== 'undefined' && typeof CSS.supports === 'function' && CSS.supports('field-sizing', 'content');

        function autoGrowTextarea(el) {
            if (supportsFieldSizing || !el) return;
            el.style.height = 'auto';
            el.style.height = Math.max(56, el.scrollHeight + 4) + 'px';
        }

        function resizeAllTextareas(container) {
            if (supportsFieldSizing) return;
            const textareas = $(container || document).find('textarea.auto-grow-textarea').get();
            if (!textareas.length) return;
            textareas.forEach(function(el) {
                el.style.height = 'auto';
            });
            const heights = textareas.map(function(el) {
                return Math.max(56, el.scrollHeight + 4);
            });
            textareas.forEach(function(el, idx) {
                el.style.height = heights[idx] + 'px';
            });
        }

        function initTargetRhkSelect(scope) {
            if (!$.fn.select2) return;
            $(scope || tabelLog).find('select.target-rhk-select').each(function() {
                const $sel = $(this);
                if ($sel.hasClass('select2-hidden-accessible')) {
                    return;
                }
                const ariaLabel = $sel.attr('aria-label') || 'Pilih Target RHK';
                $sel.select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    minimumResultsForSearch: Infinity,
                    selectionCssClass: 'target-rhk-selection',
                    dropdownCssClass: 'target-rhk-dropdown'
                });
                $sel.next('.select2-container').find('.select2-selection--single').attr('aria-label', ariaLabel);
            });
        }

        function updateCapaianTooltip(inputEl) {
            const raw = ($(inputEl).val() || '').trim().replace(',', '.');
            const num = parseFloat(raw);
            if (!raw || isNaN(num)) {
                $(inputEl).removeAttr('title');
            } else {
                $(inputEl).attr('title', 'Terbaca: ' + idNumberFormatter.format(num));
            }
        }

        if (!supportsFieldSizing) {
            resizeAllTextareas(document);
            $(window).one('load', function() {
                resizeAllTextareas(document);
            });
            let resizeDebounceTimer = null;
            $(window).on('resize', function() {
                clearTimeout(resizeDebounceTimer);
                resizeDebounceTimer = setTimeout(function() {
                    resizeAllTextareas(document);
                }, 100);
            });

            tabelLog.on('input', 'textarea.auto-grow-textarea', function() {
                autoGrowTextarea(this);
            });
        }

        tabelLog.on('input change', 'input[type="url"]', function() {
            $(this).attr('title', $(this).val() || '');
        });

        tabelLog.on('input change', '.input-capaian-num', function() {
            const cleaned = String(this.value || '').replace(/[^0-9.,]/g, '');
            if (this.value !== cleaned) {
                this.value = cleaned;
            }
            updateCapaianTooltip(this);
            const $row = $(this).closest('tr.row-tugas-pokok');
            if ($row.length) {
                recalculateAllRhkProgress(getRowTargetId($row));
            }
        });
        tabelLog.find('.input-capaian-num').each(function() {
            updateCapaianTooltip(this);
        });

        function updateRowNumbers() {
            tabelLog.find('tr.row-tugas-pokok').each(function(index) {
                const num = index + 1;
                $(this).find('.nomor-baris').text(num);
                const $targetSelect = $(this).find('select[name="target_id[]"]');
                $targetSelect.attr('aria-label', `Pilih Target RHK baris ${num}`);
                $targetSelect.next('.select2-container').find('.select2-selection--single').attr('aria-label', `Pilih Target RHK baris ${num}`);
                $(this).find('textarea[name="deskripsi_kegiatan[]"]').attr('aria-label', `Deskripsi Kegiatan Pokok baris ${num}`);
                $(this).find('input[name="jumlah_capaian[]"]').attr('aria-label', `Jumlah Capaian Pokok baris ${num}`);
                $(this).find('input[name="link_bukti[]"]').attr('aria-label', `Tautan Bukti Pekerjaan Pokok baris ${num}`);
                $(this).find('.hapus-baris').attr('aria-label', `Hapus kegiatan pokok baris ${num}`);
            });
            tabelLog.find('tr.row-tugas-tambahan').each(function(index) {
                const num = index + 1;
                $(this).find('.nomor-baris-tmb').text(num);
                $(this).find('select[name="tugas_tambahan_remunerasi_id[]"]').attr('aria-label', `Tautkan Penugasan baris ${num}`);
                $(this).find('textarea[name="deskripsi_kegiatan_tambahan[]"]').attr('aria-label', `Deskripsi Kegiatan Tambahan baris ${num}`);
                $(this).find('input[name="jumlah_capaian_tambahan[]"]').attr('aria-label', `Jumlah Capaian Tambahan baris ${num}`);
                $(this).find('input[name="satuan_tambahan[]"]').attr('aria-label', `Satuan Capaian Tambahan baris ${num}`);
                $(this).find('input[name="link_bukti_tambahan[]"]').attr('aria-label', `Tautan Bukti Pekerjaan Tambahan baris ${num}`);
                $(this).find('.hapus-baris-tmb').attr('aria-label', `Hapus tugas tambahan baris ${num}`);
            });
        }

        function updateDropdownOptions() {
            tabelLog.find('select[name="target_id[]"]').each(function() {
                $(this).find('option').prop('disabled', false).show();
            });
        }

        function setRowControlsDisabled(disabled) {
            $('#tambahBaris, #tambahBarisTambahan').prop('disabled', disabled);
            tabelLog.find('.hapus-baris, .hapus-baris-tmb').prop('disabled', disabled);
            $('#formLog button[type="submit"]').prop('disabled', disabled);
        }

        const isEditingSubmittedLogPage = <?= $isEditingSubmittedLog ? 'true' : 'false' ?>;
        const defaultSubmitBtnLabel = isEditingSubmittedLogPage ? 'Perbarui Laporan' : 'Kirim Laporan';

        // Pulihkan tombol jika pengguna kembali lewat tombol Back browser
        window.addEventListener('pageshow', function() {
            const $submitBtn = $('#formLog button[type="submit"]');
            if ($submitBtn.length) {
                $submitBtn.prop('disabled', false).text(defaultSubmitBtnLabel);
            }
            const $draftBtn = $('#btnSimpanSementara');
            if ($draftBtn.length) {
                $draftBtn.prop('disabled', false).text('Simpan Draf');
            }
            setRowControlsDisabled(false);
        });

        // Tambah Baris Tugas Pokok (selalu instansiasi bersih dari template agar Select2 tidak terduplikasi)
        $('#tambahBaris').on('click', function() {
            const tpl = document.getElementById('templateRowPokok');
            if (!tpl) return;
            const newRow = $(tpl.content.cloneNode(true)).find('tr');

            $('#rowHeaderTambahan').before(newRow);
            initTargetRhkSelect(newRow);
            updateRowNumbers();
            updateDropdownOptions();
            resizeAllTextareas(newRow);

            setTimeout(() => {
                const $s2Trigger = newRow.find('.select2-selection--single');
                if ($s2Trigger.length) {
                    $s2Trigger.trigger('focus');
                } else {
                    newRow.find('select[name="target_id[]"]').trigger('focus');
                }
            }, 80);
        });

        // Hapus Baris Tugas Pokok
        tabelLog.on('click', '.hapus-baris', function() {
            const pokokRows = tabelLog.find('tr.row-tugas-pokok');
            const idLog = $(this).attr('data-id');
            const row = $(this).closest('tr');

            const targetVal = row.find('select[name="target_id[]"]').val();
            const deskripsiVal = row.find('textarea[name="deskripsi_kegiatan[]"]').val();
            const isRowEmpty = !targetVal && (!deskripsiVal || !deskripsiVal.trim());
            const hasTambahan = tabelLog.find('tr.row-tugas-tambahan').length > 0;
            const canDelete = pokokRows.length > 1 || isRowEmpty || hasTambahan || Boolean(idLog);

            const animateRemoveRow = function() {
                row.addClass('row-slide-out');
                setTimeout(() => {
                    if ($.fn.select2) {
                        row.find('select.select2-hidden-accessible').select2('destroy');
                    }
                    row.remove();
                    if (tabelLog.find('tr.row-tugas-pokok').length === 0 && tabelLog.find('tr.row-tugas-tambahan').length === 0) {
                        if (isEditingSubmittedLogPage) {
                            window.location.href = '<?= site_url('log-kegiatan') ?>?tanggal=<?= urlencode($tanggal_terpilih) ?>';
                            return;
                        }
                        const tpl = document.getElementById('templateRowPokok');
                        if (tpl) {
                            const emptyRow = $(tpl.content.cloneNode(true)).find('tr');
                            $('#rowHeaderTambahan').before(emptyRow);
                            initTargetRhkSelect(emptyRow);
                        }
                    }
                    updateRowNumbers();
                    updateDropdownOptions();
                    recalculateAllRhkProgress();
                }, 220);
            };

            if (canDelete) {
                if (idLog) {
                    const doDeletePokok = function() {
                        let csrfTokenName = '<?= csrf_token() ?>';
                        let csrfHash = $('input[name="' + csrfTokenName + '"]').val() || '<?= csrf_hash() ?>';
                        let postData = { id: idLog };
                        postData[csrfTokenName] = csrfHash;

                        $.ajax({
                            url: '<?= site_url('log-kegiatan/hapus') ?>',
                            type: 'POST',
                            data: postData,
                            dataType: 'json',
                            success: function(response) {
                                if (response.csrf_hash) {
                                    $('input[name="' + csrfTokenName + '"]').val(response.csrf_hash);
                                    $('input[name="csrf_test_name"]').val(response.csrf_hash);
                                }
                                if (response.success) {
                                    animateRemoveRow();
                                    if (typeof Swal !== 'undefined') {
                                        Swal.fire({
                                            icon: 'success',
                                            title: 'Terhapus',
                                            text: 'Kegiatan berhasil dihapus.',
                                            timer: 1500,
                                            showConfirmButton: false
                                        });
                                    } else {
                                        alert('Kegiatan berhasil dihapus.');
                                    }
                                } else {
                                    if (typeof Swal !== 'undefined') {
                                        Swal.fire('Gagal', response.message || 'Gagal menghapus.', 'error');
                                    } else {
                                        alert('Gagal: ' + (response.message || 'Gagal menghapus.'));
                                    }
                                }
                            },
                            error: function() {
                                if (typeof Swal !== 'undefined') {
                                    Swal.fire('Gagal', 'Terjadi kendala. Silakan coba lagi.', 'error');
                                } else {
                                    alert('Terjadi kendala. Silakan coba lagi.');
                                }
                            }
                        });
                    };

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: 'Hapus Kegiatan?',
                            text: 'Kegiatan ini akan dihapus.',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonColor: '#dc3545',
                            cancelButtonColor: '#6c757d',
                            confirmButtonText: 'Ya, Hapus',
                            cancelButtonText: 'Batal'
                        }).then((result) => {
                            if (result.isConfirmed) {
                                doDeletePokok();
                            }
                        });
                    } else if (confirm('Kegiatan ini akan dihapus.')) {
                        doDeletePokok();
                    }
                } else {
                    animateRemoveRow();
                }
            } else {
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Laporan Kosong', 'Isi minimal 1 kegiatan pokok atau tugas tambahan.', 'info');
                } else {
                    alert('Isi minimal 1 kegiatan pokok atau tugas tambahan.');
                }
            }
        });

        // Tambah Baris Tugas Tambahan (selalu instansiasi bersih dari template agar tidak membawa atribut baris lama)
        $('#tambahBarisTambahan').on('click', function() {
            const tplTmb = document.getElementById('templateRowTambahan');
            if (!tplTmb) return;
            const newRow = $(tplTmb.content.cloneNode(true)).find('tr');

            tabelLog.append(newRow);
            updateRowNumbers();
            resizeAllTextareas(newRow);

            setTimeout(() => {
                $(newRow).find('textarea[name="deskripsi_kegiatan_tambahan[]"]').trigger('focus');
            }, 80);
        });

        $(document).on('input change', '.input-satuan-val', function() {
            $(this).attr('title', $(this).val());
        });

        // Hapus Baris Tugas Tambahan
        tabelLog.on('click', '.hapus-baris-tmb', function() {
            const tr = $(this).closest('tr');
            const logId = $(this).data('id');

            const animateRemoveTmb = function() {
                tr.addClass('row-slide-out');
                setTimeout(() => {
                    tr.remove();
                    if (isEditingSubmittedLogPage && tabelLog.find('tr.row-tugas-pokok').length === 0 && tabelLog.find('tr.row-tugas-tambahan').length === 0) {
                        window.location.href = '<?= site_url('log-kegiatan') ?>?tanggal=<?= urlencode($tanggal_terpilih) ?>';
                        return;
                    }
                    updateRowNumbers();
                }, 220);
            };

            if (logId) {
                const doDeleteTambahan = function() {
                    const csrfToken = $('input[name="<?= csrf_token() ?>"]').val() || $('input[name="csrf_test_name"]').val();
                    $.ajax({
                        url: '<?= site_url("log-kegiatan/hapusTugasTambahan") ?>',
                        type: 'POST',
                        data: {
                            id: logId,
                            '<?= csrf_token() ?>': csrfToken
                        },
                        success: function(response) {
                            if (response.csrf_hash) {
                                $('input[name="<?= csrf_token() ?>"]').val(response.csrf_hash);
                                $('input[name="csrf_test_name"]').val(response.csrf_hash);
                            }
                            if (response.success) {
                                animateRemoveTmb();
                                if (typeof Swal !== 'undefined') {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'Terhapus',
                                        text: 'Tugas tambahan berhasil dihapus.',
                                        timer: 1500,
                                        showConfirmButton: false
                                    });
                                } else {
                                    alert('Tugas tambahan berhasil dihapus.');
                                }
                            } else {
                                if (typeof Swal !== 'undefined') {
                                    Swal.fire('Gagal', response.message || 'Gagal menghapus.', 'error');
                                } else {
                                    alert('Gagal: ' + (response.message || 'Gagal menghapus.'));
                                }
                            }
                        },
                        error: function() {
                            if (typeof Swal !== 'undefined') {
                                Swal.fire('Gagal', 'Terjadi kendala. Silakan coba lagi.', 'error');
                            } else {
                                alert('Terjadi kendala. Silakan coba lagi.');
                            }
                        }
                    });
                };

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Hapus Tugas Tambahan?',
                        text: 'Tugas tambahan ini akan dihapus.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc3545',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Ya, Hapus',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            doDeleteTambahan();
                        }
                    });
                } else if (confirm('Tugas tambahan ini akan dihapus.')) {
                    doDeleteTambahan();
                }
            } else {
                animateRemoveTmb();
            }
        });

        // Update satuan saat Target RHK berubah
        tabelLog.on('change', 'select[name="target_id[]"]', function() {
            const $sel = $(this);
            $sel.removeClass('is-invalid');
            const selectedOption = $sel.find('option:selected');
            let satuan = selectedOption.data('satuan') || selectedOption.attr('data-satuan');
            if (!satuan) {
                const selectedText = selectedOption.text();
                const matches = selectedText.match(/\((\d+(?:[\.,]\d+)?)\s+(.+)\)$/);
                satuan = matches ? matches[2] : '-';
            }
            const badge = $sel.closest('tr').find('.badge-capaian-satuan');
            badge.text(satuan || '-').attr('title', satuan || '-').addClass('badge-satuan-pop');
            setTimeout(() => {
                badge.removeClass('badge-satuan-pop');
            }, 200);
            updateDropdownOptions();
            recalculateAllRhkProgress($sel.val());
        });

        initTargetRhkSelect(tabelLog);
        updateDropdownOptions();
        recalculateAllRhkProgress();

        function checkUpperBounds() {
            let valid = true;
            tabelLog.find('input.input-capaian-num').each(function() {
                const raw = ($(this).val() || '').trim().replace(',', '.');
                if (raw === '') return;
                const val = parseFloat(raw);
                if (!isNaN(val) && val >= 1000000000000000) {
                    $(this).addClass('is-invalid');
                    valid = false;
                }
            });
            return valid;
        }

        function isValidProofLink(raw) {
            const val = String(raw || '').trim();
            if (!val || val === 'https://...' || val === 'http://...') {
                return false;
            }
            const normalized = /^https?:\/\//i.test(val) ? val : ('https://' + val);
            return /^https?:\/\/[a-z0-9]/i.test(normalized);
        }

        // Validasi Form saat klik "Kirim Laporan"
        $('#formLog').on('submit', function(e) {
            const isFutureDatePage = <?= !empty($is_future_date) ? 'true' : 'false' ?>;
            if (isFutureDatePage) {
                e.preventDefault();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'info',
                        title: 'Rencana Kegiatan',
                        text: 'Rencana kegiatan hanya dapat disimpan sebagai draf.',
                        confirmButtonColor: '#0d6efd',
                        confirmButtonText: 'Saya Mengerti'
                    });
                } else {
                    alert('Rencana kegiatan hanya dapat disimpan sebagai draf.');
                }
                return false;
            }

            $('#formLog .is-invalid').removeClass('is-invalid');

            let isValid = true;
            let hasPokok = false;
            let hasTambahan = false;
            let errorHints = [];

            $('#formLog tr.row-tugas-pokok').each(function(idx) {
                let rowNum = idx + 1;
                let targetElem = $(this).find('select[name="target_id[]"]');
                let deskripsiElem = $(this).find('textarea[name="deskripsi_kegiatan[]"]');
                let capaianElem = $(this).find('input[name="jumlah_capaian[]"]');
                let linkElem = $(this).find('input[name="link_bukti[]"]');
                let logIdVal = $(this).find('input[name="log_id[]"]').val() || '';

                if (!targetElem.length && !deskripsiElem.length) {
                    return;
                }

                let targetId = targetElem.val() ? targetElem.val().trim() : '';
                let deskripsi = deskripsiElem.val() ? deskripsiElem.val().trim() : '';
                let capaian = capaianElem.val() ? capaianElem.val().trim() : '';
                let link = linkElem.val() ? linkElem.val().trim() : '';

                if (targetId || deskripsi || capaian !== '' || link || logIdVal) {
                    hasPokok = true;
                    let missingCols = [];

                    if (!targetId) {
                        targetElem.addClass('is-invalid');
                        missingCols.push('Target RHK');
                    }
                    if (!deskripsi) {
                        deskripsiElem.addClass('is-invalid');
                        missingCols.push('Deskripsi');
                    }
                    let capaianVal = parseFloat(capaian.replace(',', '.'));
                    if (capaian === '' || isNaN(capaianVal) || capaianVal <= 0) {
                        capaianElem.addClass('is-invalid');
                        missingCols.push(capaianVal <= 0 ? 'Capaian (> 0)' : 'Capaian');
                    } else if (capaianVal >= 1000000000000000) {
                        capaianElem.addClass('is-invalid');
                        missingCols.push('Capaian maksimal 999.999.999.999.999');
                    }
                    if (!isValidProofLink(link)) {
                        linkElem.addClass('is-invalid');
                        missingCols.push('Tautan Bukti');
                    }

                    if (missingCols.length > 0) {
                        isValid = false;
                        errorHints.push(`<b>Tugas Pokok Baris ${rowNum}</b>: ${missingCols.join(', ')} belum sesuai.`);
                    }
                }
            });

            $('#formLog tr.row-tugas-tambahan').each(function(idx) {
                let rowNum = idx + 1;
                let deskripsiElem = $(this).find('textarea[name="deskripsi_kegiatan_tambahan[]"]');
                let capaianElem = $(this).find('input[name="jumlah_capaian_tambahan[]"]');
                let satuanElem = $(this).find('input[name="satuan_tambahan[]"]');
                let linkElem = $(this).find('input[name="link_bukti_tambahan[]"]');
                let logTmbIdVal = $(this).find('input[name="log_tambahan_id[]"]').val() || '';

                if (!deskripsiElem.length && !capaianElem.length) {
                    return;
                }

                let deskripsiTmb = deskripsiElem.val() ? deskripsiElem.val().trim() : '';
                let capaianTmb = capaianElem.val() ? capaianElem.val().trim() : '';
                let satuanTmb = satuanElem.val() ? satuanElem.val().trim() : '';
                let hasSatuanTmb = Boolean(satuanTmb && satuanTmb !== 'Satuan');
                let linkTmb = linkElem.val() ? linkElem.val().trim() : '';

                if (deskripsiTmb || capaianTmb !== '' || hasSatuanTmb || linkTmb || logTmbIdVal) {
                    hasTambahan = true;
                    let missingCols = [];

                    if (!deskripsiTmb) {
                        deskripsiElem.addClass('is-invalid');
                        missingCols.push('Deskripsi');
                    }
                    let capaianValTmb = parseFloat(capaianTmb.replace(',', '.'));
                    if (capaianTmb === '' || isNaN(capaianValTmb) || capaianValTmb <= 0) {
                        capaianElem.addClass('is-invalid');
                        missingCols.push(capaianValTmb <= 0 ? 'Capaian (> 0)' : 'Capaian');
                    } else if (capaianValTmb >= 1000000000000000) {
                        capaianElem.addClass('is-invalid');
                        missingCols.push('Capaian maksimal 999.999.999.999.999');
                    }
                    if (!isValidProofLink(linkTmb)) {
                        linkElem.addClass('is-invalid');
                        missingCols.push('Tautan Bukti');
                    }

                    if (missingCols.length > 0) {
                        isValid = false;
                        errorHints.push(`<b>Tugas Tambahan Baris ${rowNum}</b>: ${missingCols.join(', ')} belum sesuai.`);
                    }
                }
            });

            if (!hasPokok && !hasTambahan) {
                e.preventDefault();
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Laporan Kosong',
                        text: 'Isi minimal 1 kegiatan pokok atau tugas tambahan.'
                    });
                } else {
                    alert('Isi minimal 1 kegiatan pokok atau tugas tambahan.');
                }
                return false;
            }

            if (!isValid) {
                e.preventDefault();
                let draftHint = $('#btnSimpanSementara').length
                    ? `<p class="mt-2 ecc-text-muted-aa mb-0">Gunakan tombol <b>Simpan Draf</b> jika belum selesai.</p>`
                    : '';
                let hintHtml = `<div class="text-start small mt-2"><p class="mb-2 text-danger fw-bold">Periksa kembali kolom berikut:</p><ul class="ps-3 mb-0">` +
                    errorHints.map(h => `<li class="mb-1">${h}</li>`).join('') +
                    `</ul>${draftHint}</div>`;

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Data Belum Lengkap',
                        html: hintHtml,
                        confirmButtonText: 'Saya Mengerti'
                    });
                } else {
                    alert('Data belum lengkap. Silakan periksa kolom yang ditandai.');
                }
                return false;
            }

            let submitBtn = $(this).find('button[type="submit"]');
            submitBtn.html('<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> ' + (isEditingSubmittedLogPage ? 'Menyimpan...' : 'Mengirim...')).prop('disabled', true);
            $('#btnSimpanSementara').prop('disabled', true);
            setRowControlsDisabled(true);
        });

        // Single Unified Submit "Simpan Draf" (AJAX)
        $('#btnSimpanSementara').on('click', function() {
            $('#formLog .is-invalid').removeClass('is-invalid');
            if (!checkUpperBounds()) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Capaian Terlalu Besar', 'Nilai capaian maksimal adalah 999.999.999.999.999.', 'warning');
                } else {
                    alert('Nilai capaian maksimal adalah 999.999.999.999.999.');
                }
                return false;
            }

            let btn = $(this);
            let originalText = btn.html();
            let isSolidPrimary = btn.hasClass('btn-primary');
            let baseVariantClass = isSolidPrimary ? 'btn-primary' : 'btn-outline-primary';
            let successVariantClass = isSolidPrimary ? 'btn-success' : 'btn-outline-success';

            setRowControlsDisabled(true);
            btn.html('<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Menyimpan...').prop('disabled', true);

            $.ajax({
                url: '<?= site_url('log-kegiatan/store') ?>',
                type: 'POST',
                data: $('#formLog').serialize() + '&action=draft',
                dataType: 'json',
                success: function(response) {
                    if (response.csrf_hash) {
                        $('input[name="<?= csrf_token() ?>"]').val(response.csrf_hash);
                        $('input[name="csrf_test_name"]').val(response.csrf_hash);
                    }

                    if (response.success) {
                        if (response.empty_draft) {
                            btn.html(originalText).prop('disabled', false);
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({
                                    icon: 'info',
                                    title: 'Belum Ada Isian',
                                    text: response.message || 'Belum ada isian untuk disimpan.',
                                    timer: 2000,
                                    showConfirmButton: false
                                });
                            } else {
                                alert(response.message || 'Belum ada isian untuk disimpan.');
                            }
                            return;
                        }

                        btn.html('Tersimpan').removeClass(baseVariantClass).addClass(successVariantClass);

                        if (response.new_ids) {
                            tabelLog.find('tr.row-tugas-pokok').filter(function() {
                                return $(this).find('input[name="log_id[]"]').length > 0;
                            }).each(function(idx) {
                                let inputHidden = $(this).find('input[name="log_id[]"]');
                                let btnHapus = $(this).find('.hapus-baris');
                                if (Object.prototype.hasOwnProperty.call(response.new_ids, idx) && response.new_ids[idx]) {
                                    inputHidden.val(response.new_ids[idx]);
                                    btnHapus.attr('data-id', response.new_ids[idx]);
                                }
                            });
                        }

                        if (response.new_tambahan_ids) {
                            tabelLog.find('tr.row-tugas-tambahan').filter(function() {
                                return $(this).find('input[name="log_tambahan_id[]"]').length > 0;
                            }).each(function(jdx) {
                                let inputHidden = $(this).find('input[name="log_tambahan_id[]"]');
                                let btnHapus = $(this).find('.hapus-baris-tmb');
                                if (Object.prototype.hasOwnProperty.call(response.new_tambahan_ids, jdx) && response.new_tambahan_ids[jdx]) {
                                    inputHidden.val(response.new_tambahan_ids[jdx]);
                                    btnHapus.attr('data-id', response.new_tambahan_ids[jdx]);
                                }
                            });
                        }

                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Tersimpan',
                                text: response.message || 'Draf berhasil disimpan.',
                                timer: 2000,
                                showConfirmButton: false
                            });
                        } else {
                            alert(response.message || 'Draf berhasil disimpan.');
                        }

                        setTimeout(() => {
                            btn.html(originalText).removeClass(successVariantClass).addClass(baseVariantClass).prop('disabled', false);
                        }, 2500);
                    } else {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire('Gagal', response.message || 'Gagal menyimpan.', 'error');
                        } else {
                            alert('Gagal: ' + (response.message || 'Gagal menyimpan.'));
                        }
                        btn.html(originalText).prop('disabled', false);
                    }
                },
                error: function() {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('Gagal', 'Terjadi kendala. Silakan coba lagi.', 'error');
                    } else {
                        alert('Terjadi kendala. Silakan coba lagi.');
                    }
                    btn.html(originalText).prop('disabled', false);
                },
                complete: function() {
                    setRowControlsDisabled(false);
                }
            });
        });

        // Flatpickr Datepicker with Colored Status Dots
        const dateStatusMap = <?= json_encode($date_status_map ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const holidayMap = <?= json_encode($holiday_map ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        const todayStr = '<?= date('Y-m-d') ?>';

        if (typeof flatpickr !== 'undefined' && document.getElementById('tanggalPicker')) {
            const fpInstance = flatpickr('#tanggalPicker', {
                dateFormat: 'Y-m-d',
                altInput: true,
                altFormat: 'l, j F Y',
                altInputClass: 'form-control border-0 fw-bold date-btn-input shadow-none',
                defaultDate: '<?= esc($tanggal_terpilih) ?>',
                maxDate: '<?= esc($max_future_date ?? date('Y-m-t', strtotime($today ?? date('Y-m-d')))) ?>',
                locale: 'id',
                disableMobile: true,
                onReady: function(selectedDates, dateStr, fp) {
                    if (fp && fp.altInput) {
                        fp.input.setAttribute('aria-hidden', 'true');
                        fp.altInput.setAttribute('id', 'tanggalPickerDisplay');
                        fp.altInput.setAttribute('aria-labelledby', 'labelTanggalKegiatan');
                        const lbl = document.getElementById('labelTanggalKegiatan');
                        if (lbl) {
                            lbl.setAttribute('for', 'tanggalPickerDisplay');
                        }
                    }
                },
                onDayCreate: function(dObj, dStr, fp, dayElem) {
                    const dateStr = fp.formatDate(dayElem.dateObj, 'Y-m-d');
                    const dayOfWeek = dayElem.dateObj.getDay();
                    const isWeekend = (dayOfWeek === 0 || dayOfWeek === 6);
                    const isHoliday = !!holidayMap[dateStr];
                    const isWorkingDay = (!isWeekend && !isHoliday);
                    const isPastOrToday = (dateStr <= todayStr);

                    if (isHoliday) {
                        dayElem.classList.add('is-holiday');
                        dayElem.setAttribute('title', holidayMap[dateStr]);
                    } else if (isWeekend) {
                        dayElem.classList.add('is-weekend', 'is-holiday');
                        dayElem.setAttribute('title', dayOfWeek === 0 ? 'Minggu' : 'Sabtu');
                    }

                    const status = dateStatusMap[dateStr];
                    const baseAriaLabel = dayElem.getAttribute('aria-label') || dateStr;
                    if (status === 'terkirim') {
                        dayElem.classList.add('has-log-sent');
                        dayElem.setAttribute('aria-label', baseAriaLabel + ' — Laporan terkirim');
                        dayElem.innerHTML += '<span class="fp-dot fp-dot-sent" aria-hidden="true" title="Laporan Terkirim"></span>';
                    } else if (status === 'draft') {
                        dayElem.classList.add('has-log-draft');
                        dayElem.setAttribute('aria-label', baseAriaLabel + ' — Draf tersimpan');
                        dayElem.innerHTML += '<span class="fp-dot fp-dot-draft" aria-hidden="true" title="Draf Tersimpan"></span>';
                    } else if (isWorkingDay && isPastOrToday) {
                        dayElem.classList.add('has-log-missing');
                        dayElem.setAttribute('aria-label', baseAriaLabel + ' — Hari kerja belum diisi');
                        dayElem.innerHTML += '<span class="fp-dot fp-dot-missing" aria-hidden="true" title="Hari Kerja Belum Diisi"></span>';
                    }
                },
                onChange: function(selectedDates, dateStr) {
                    if (dateStr && dateStr !== '<?= esc($tanggal_terpilih) ?>') {
                        window.location.href = '<?= site_url('log-kegiatan') ?>?tanggal=' + dateStr;
                    }
                }
            });

            $('#dateSelectorGroup').on('click', function() {
                fpInstance.open();
            });
        }

        function syncRemunSelectTitle(el) {
            if (!el || !el.options || el.selectedIndex < 0) return;
            const opt = el.options[el.selectedIndex];
            el.title = opt ? (opt.textContent || '').trim() : '';
        }
        document.querySelectorAll('.select-remun-link').forEach(syncRemunSelectTitle);
        $(document).on('change', '.select-remun-link', function() {
            syncRemunSelectTitle(this);
        });
    });
</script>
<?= $this->endSection() ?>
