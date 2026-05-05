<style>
.games-theme {
    --games-card-bg: var(--bs-card-bg, #fff);
    --games-body-color: var(--bs-body-color, #333);
    --games-muted-color: var(--bs-text-muted, #666);
    --games-border-color: var(--bs-card-border-color, #c0c9d4);
    --games-field-border: #aeb8c5;
    --games-field-hover: #8f9eb1;
    --games-soft-bg: var(--bs-gray-smoke-light, #f8fafb);
    --games-primary: var(--bs-primary, #3c8dbc);
    --games-primary-contrast: var(--bs-primary-contrast, #fff);
    --games-success: var(--bs-success, #008d4c);
    --games-warning: var(--bs-warning, #b26b00);
    --games-shadow: 0 5px 14px rgba(0,0,0,.10);
    --games-focus-ring: 0 0 0 3px rgba(60, 141, 188, .16);
}
body.dark .games-theme {
    --games-card-bg: var(--bs-card-bg, #1f2937);
    --games-body-color: var(--bs-body-color, #e5e7eb);
    --games-muted-color: var(--bs-text-muted, #b8c2cc);
    --games-border-color: var(--bs-card-border-color, #374151);
    --games-field-border: #4b5563;
    --games-field-hover: #6b7280;
    --games-soft-bg: var(--bs-gray-smoke-light, #17212e);
    --games-warning: #f6c343;
    --games-shadow: 0 8px 20px rgba(0,0,0,.35);
    --games-focus-ring: 0 0 0 3px rgba(115, 103, 240, .25);
}
.games-theme,
.games-theme .box,
.games-theme .nav-tabs-custom,
.games-theme .tab-content,
.games-theme .template-card,
.games-theme .game-card,
.games-theme .question-card,
.games-theme .sim-card,
.games-theme .sim-player-shell,
.games-theme .sim-side-panel {
    color: var(--games-body-color);
}
.games-theme .games-list-toolbar,
.games-theme .library-intro,
.games-theme .template-selector-shell,
.games-theme .builder-intro,
.games-theme .template-quick-guide span,
.games-theme .game-card,
.games-theme .question-card,
.games-theme .answer-option,
.games-theme .drag-pool,
.games-theme .drop-zone,
.games-theme .drag-token,
.games-theme .match-left,
.games-theme .flashcard-face,
.games-theme .sim-lab-hero,
.games-theme .sim-card,
.games-theme .sim-interactions span,
.games-theme .sim-meta span,
.games-theme .sim-player-shell,
.games-theme .sim-side-panel,
.games-theme .sim-player-pill.muted {
    background-color: var(--games-card-bg);
    border-color: var(--games-border-color);
    color: var(--games-body-color);
}
.games-theme .builder-intro,
.games-theme .library-intro,
.games-theme .games-list-toolbar,
.games-theme .drag-pool,
.games-theme .drop-zone,
.games-theme .flashcard-back,
.games-theme .sim-thumb,
.games-theme .sim-frame-wrap,
.games-theme .sim-player-pill.muted,
.games-theme .template-quick-guide span,
.games-theme .sim-meta span {
    background-color: var(--games-soft-bg);
}
.games-theme .text-muted,
.games-theme .small,
.games-theme .builder-intro span,
.games-theme .template-card em,
.games-theme .template-engine,
.games-theme .selected-count,
.games-theme .game-card-meta span,
.games-theme .game-detail-stats span,
.games-theme .sim-lab-hero p,
.games-theme .sim-lab-count span,
.games-theme .sim-card p,
.games-theme .sim-interactions span,
.games-theme .sim-player-header p,
.games-theme .sim-attribution,
.games-theme .sim-side-panel p,
.games-theme .sim-side-panel ul,
.games-theme .drop-placeholder {
    color: var(--games-muted-color) !important;
}
.games-theme .template-card strong,
.games-theme .template-group-title h4,
.games-theme .game-card h4,
.games-theme .sim-card h4,
.games-theme .sim-player-header h2,
.games-theme .sim-side-panel h4 {
    color: var(--games-body-color);
}
.games-theme .template-icon,
.games-theme .template-selected-mark,
.games-theme .drag-token.selected,
.games-theme .sim-player-pill,
.games-theme .sim-subject {
    background-color: var(--games-primary);
    color: var(--games-primary-contrast);
}
.games-theme .template-card small,
.games-theme .template-engine i,
.games-theme .template-quick-guide i,
.games-theme .sim-eyebrow,
.games-theme .sim-lab-count strong,
.games-theme .sim-card-footer,
.games-theme .sim-player-pill.muted {
    color: var(--games-primary);
}
.games-theme .template-card,
.games-theme .game-card,
.games-theme .sim-card,
.games-theme .question-card,
.games-theme .answer-option,
.games-theme .drag-token,
.games-theme .match-left,
.games-theme .flashcard-face,
.games-theme .game-detail-image,
.games-theme .game-hero-image,
.games-theme .question-media,
.games-theme .sim-frame-wrap,
.games-theme .sim-side-panel {
    border-color: var(--games-border-color);
}
.games-theme .template-card:hover,
.games-theme .game-card:hover,
.games-theme .sim-card:hover,
.games-theme .answer-option:hover,
.games-theme .drag-token:hover {
    border-color: var(--games-primary);
}
.games-theme .status-completed { color: var(--games-success); font-weight: 600; }
.games-theme .status-pending,
.games-theme .timer-box { color: var(--games-warning); font-weight: 600; }
.games-theme .form-control,
.games-theme .btn,
.games-theme .input-group-addon,
.games-theme .bootstrap-select > .dropdown-toggle,
.games-theme select,
.games-theme textarea,
.games-theme input[type="text"],
.games-theme input[type="number"],
.games-theme input[type="datetime-local"],
.games-theme input[type="email"],
.games-theme input[type="url"] {
    background-color: var(--games-card-bg);
    border: 1px solid var(--games-field-border);
    color: var(--games-body-color);
    transition: border-color .15s ease, box-shadow .15s ease, background-color .15s ease;
}
.games-theme .form-control::placeholder,
.games-theme textarea::placeholder,
.games-theme input[type="text"]::placeholder,
.games-theme input[type="number"]::placeholder,
.games-theme input[type="datetime-local"]::placeholder,
.games-theme input[type="email"]::placeholder,
.games-theme input[type="url"]::placeholder {
    color: var(--games-muted-color);
    opacity: 1;
}
.games-theme .btn-default {
    background-color: var(--games-card-bg);
    color: var(--games-body-color);
}
.games-theme .btn-default,
.games-theme .btn-primary,
.games-theme .btn-success,
.games-theme .btn-danger,
.games-theme .btn-warning {
    border-width: 1px;
}
.games-theme .form-control:hover,
.games-theme .btn:hover,
.games-theme .input-group-addon:hover,
.games-theme .bootstrap-select > .dropdown-toggle:hover,
.games-theme select:hover,
.games-theme textarea:hover,
.games-theme input[type="text"]:hover,
.games-theme input[type="number"]:hover,
.games-theme input[type="datetime-local"]:hover,
.games-theme input[type="email"]:hover,
.games-theme input[type="url"]:hover {
    border-color: var(--games-field-hover);
}
.games-theme .form-control:focus,
.games-theme .btn:focus,
.games-theme .btn:active:focus,
.games-theme .input-group-addon:focus,
.games-theme .bootstrap-select > .dropdown-toggle:focus,
.games-theme select:focus,
.games-theme textarea:focus,
.games-theme input[type="text"]:focus,
.games-theme input[type="number"]:focus,
.games-theme input[type="datetime-local"]:focus,
.games-theme input[type="email"]:focus,
.games-theme input[type="url"]:focus {
    border-color: var(--games-primary);
    box-shadow: var(--games-focus-ring);
    outline: 0;
}
.games-theme .checkbox label,
.games-theme .radio label {
    color: var(--games-body-color);
}
.games-theme .checkbox input[type="checkbox"],
.games-theme .radio input[type="radio"] {
    outline: 1px solid transparent;
    accent-color: var(--games-primary);
}
.games-theme .box,
.games-theme .nav-tabs-custom {
    border: 1px solid var(--games-border-color);
}
.games-theme .nav-tabs-custom > .nav-tabs > li > a {
    color: var(--games-body-color);
}
.games-theme .nav-tabs-custom > .nav-tabs > li.active > a,
.games-theme .nav-tabs-custom > .nav-tabs > li.active:hover > a {
    border-left-color: var(--games-border-color);
    border-right-color: var(--games-border-color);
    border-top-color: var(--games-primary);
}
.games-theme .table > thead > tr > th,
.games-theme .table > tbody > tr > th,
.games-theme .table > tbody > tr > td {
    border-color: var(--games-border-color);
}
.games-theme .help-block,
.games-theme .form-text {
    color: var(--games-muted-color);
}
.games-theme .btn-primary:focus,
.games-theme .btn-success:focus,
.games-theme .btn-danger:focus,
.games-theme .btn-warning:focus,
.games-theme .btn-default:focus {
    box-shadow: var(--games-focus-ring);
}
body.dark .games-theme .table > thead > tr > th,
body.dark .games-theme .table > tbody > tr > th,
body.dark .games-theme .table > tbody > tr > td {
    color: var(--games-body-color);
    border-color: var(--games-border-color);
}
body.dark .games-theme .small-box {
    border: 1px solid var(--games-border-color);
}
</style>
