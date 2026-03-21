<?php
/**
 * theme.php — Dynamic theme CSS injector
 * Place at root: joetech_business/theme.php
 * Every page loads: <link rel="stylesheet" href="[root]/theme.php">
 *
 * Outputs CSS variables for the active theme.
 * Falls back to Ocean (default) if no theme is set.
 */

header('Content-Type: text/css; charset=UTF-8');
header('Cache-Control: public, max-age=3600');

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

// ── Theme definitions ──────────────────────────────────────────────────────
// Each theme: [sidebar_bg, accent, accent_dark, accent_light, sidebar_accent]
$themes = [

    'ocean' => [
        'label'          => 'Ocean',
        'sidebar_bg'     => '#0D2137',
        'accent'         => '#185FA5',
        'accent_dark'    => '#0C447C',
        'accent_light'   => '#E6F1FB',
        'sidebar_accent' => '#4DA3FF',
        'btn_primary'    => '#185FA5',
    ],

    'forest' => [
        'label'          => 'Forest',
        'sidebar_bg'     => '#0B1F0F',
        'accent'         => '#1A7A35',
        'accent_dark'    => '#125726',
        'accent_light'   => '#E6F5EB',
        'sidebar_accent' => '#4DC472',
        'btn_primary'    => '#1A7A35',
    ],

    'graphite' => [
        'label'          => 'Graphite',
        'sidebar_bg'     => '#1A1A1A',
        'accent'         => '#3D3D3D',
        'accent_dark'    => '#252525',
        'accent_light'   => '#F0F0F0',
        'sidebar_accent' => '#AAAAAA',
        'btn_primary'    => '#3D3D3D',
    ],

    'ember' => [
        'label'          => 'Ember',
        'sidebar_bg'     => '#1C1008',
        'accent'         => '#C2600A',
        'accent_dark'    => '#954908',
        'accent_light'   => '#FDF0E6',
        'sidebar_accent' => '#F59042',
        'btn_primary'    => '#C2600A',
    ],

    'slate' => [
        'label'          => 'Slate',
        'sidebar_bg'     => '#16172B',
        'accent'         => '#5C5FD4',
        'accent_dark'    => '#4244A8',
        'accent_light'   => '#EDEDFC',
        'sidebar_accent' => '#8B8EF0',
        'btn_primary'    => '#5C5FD4',
    ],

];

// ── Load active theme ──────────────────────────────────────────────────────
$saved = getSetting('theme', 'ocean');
$t     = $themes[$saved] ?? $themes['ocean'];

// ── Output CSS variables ───────────────────────────────────────────────────
echo ":root {
    /* Active theme: {$t['label']} */
    --accent:           {$t['accent']};
    --accent-dark:      {$t['accent_dark']};
    --accent-light:     {$t['accent_light']};
    --sidebar-bg:       {$t['sidebar_bg']};
    --sidebar-accent:   {$t['sidebar_accent']};

    /* Derived button color */
    --btn-primary-bg:   {$t['btn_primary']};
    --btn-primary-dark: {$t['accent_dark']};
}

/* Override btn-primary with theme color */
.btn-primary {
    background: var(--btn-primary-bg) !important;
    border-color: var(--btn-primary-bg) !important;
}
.btn-primary:hover {
    background: var(--btn-primary-dark) !important;
    border-color: var(--btn-primary-dark) !important;
}

/* Override active menu border with theme accent */
.menu-item.active {
    border-left-color: var(--sidebar-accent) !important;
}

/* Override sidebar avatar */
.sidebar-avatar {
    background: rgba(255,255,255,0.1) !important;
    color: var(--sidebar-accent) !important;
    border-color: rgba(255,255,255,0.15) !important;
}

/* Login card top stripe */
.login-card::before {
    background: linear-gradient(90deg, var(--accent) 0%, var(--sidebar-accent) 60%, var(--accent) 100%) !important;
}

/* POS complete button */
.btn-complete {
    background: var(--btn-primary-bg) !important;
}
.btn-complete:hover {
    background: var(--btn-primary-dark) !important;
}
";