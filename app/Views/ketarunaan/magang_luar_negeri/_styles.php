<style>
    .ecc-mln-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    .ecc-mln-kpi {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 16px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
        height: 100%;
    }
    .ecc-tab-nav {
        display: flex;
        flex-wrap: nowrap;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        gap: 8px;
        border-bottom: 1px solid #e2e8f0;
        margin-bottom: 24px;
    }
    .ecc-tab-link {
        min-height: 40px;
        padding: 8px 16px;
        border-radius: 8px 8px 0 0;
        font-size: 0.875rem;
        font-weight: 600;
        color: #475569;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        white-space: nowrap;
        flex-shrink: 0;
        border: none;
        border-bottom: 2px solid transparent;
        transition: background-color 0.16s cubic-bezier(0.16, 1, 0.3, 1), color 0.16s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.16s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .ecc-tab-link:hover {
        background-color: #f8fafc;
        color: #1e40af;
    }
    .ecc-tab-link.active {
        background-color: #eff6ff;
        color: #1e40af;
        border-bottom-color: #1e40af;
    }
    .ecc-control-sm {
        min-height: 36px;
        border-radius: 8px;
        font-size: 0.875rem;
    }
    .ecc-table-mln-wrap {
        max-height: 480px;
        overflow: auto;
    }
    .ecc-table-mln thead th {
        background-color: #f8fafc;
        color: #475569;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 16px;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .ecc-table-mln-wrap .ecc-table-mln thead th {
        position: sticky;
        top: 0;
        z-index: 2;
    }
    .ecc-table-mln tbody td {
        padding: 12px 16px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.875rem;
        color: #1e293b;
    }
    .ecc-table-mln tbody tr:last-child td {
        border-bottom: 0;
    }
    .ecc-num {
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
    }
    .ecc-text-muted-aa {
        color: #475569 !important;
    }
    .mln-prog-box {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px;
        background: #ffffff;
        height: 100%;
    }
    .mln-touch-ctrl:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.15) !important;
    }
    @media (max-width: 767.98px) {
        .ecc-mln-card {
            padding: 16px;
        }
        .mln-touch-ctrl {
            min-height: 44px;
            font-size: 16px !important;
        }
    }
    @media (prefers-reduced-motion: reduce) {
        .ecc-tab-link {
            transition: none !important;
        }
    }
</style>
