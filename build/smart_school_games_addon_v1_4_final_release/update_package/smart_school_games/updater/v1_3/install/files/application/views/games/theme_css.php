<style>
.games-theme {
    --games-card-bg: var(--bs-card-bg, #fff);
    --games-body-color: var(--bs-body-color, #333);
    --games-muted-color: var(--bs-text-muted, #666);
    --games-border-color: var(--bs-card-border-color, #d2d6de);
    --games-soft-bg: var(--bs-gray-smoke-light, #f8fafb);
    --games-primary: var(--bs-primary, #3c8dbc);
    --games-primary-contrast: var(--bs-primary-contrast, #fff);
    --games-success: var(--bs-success, #008d4c);
    --games-warning: var(--bs-warning, #b26b00);
    --games-shadow: 0 5px 14px rgba(0,0,0,.10);
}
body.dark .games-theme {
    --games-card-bg: var(--bs-card-bg, #1f2937);
    --games-body-color: var(--bs-body-color, #e5e7eb);
    --games-muted-color: var(--bs-text-muted, #b8c2cc);
    --games-border-color: var(--bs-card-border-color, #374151);
    --games-soft-bg: var(--bs-gray-smoke-light, #17212e);
    --games-warning: #f6c343;
    --games-shadow: 0 8px 20px rgba(0,0,0,.35);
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
.games-theme select,
.games-theme textarea,
.games-theme input[type="text"],
.games-theme input[type="number"],
.games-theme input[type="datetime-local"] {
    background-color: var(--games-card-bg);
    border-color: var(--games-border-color);
    color: var(--games-body-color);
}
.games-theme .form-control:focus,
.games-theme select:focus,
.games-theme textarea:focus {
    border-color: var(--games-primary);
    box-shadow: none;
}
.games-theme .help-block,
.games-theme .form-text {
    color: var(--games-muted-color);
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
