<?php
// Shared tab bar for Sections / Subjects / Teachers.
// Include this inside the page header area of each of the 3 pages.
$acUrl = $_GET['url'] ?? '';
$acAy = (int) ($_GET['ay'] ?? ($selectedYear['id'] ?? 0));
$acQ = $acAy ? '&ay=' . $acAy : '';

// Order of the tabs (change the order here if you want)
$acTabs = [
    'Adminsections' => ['Sections', 'fa-layer-group'],
    'Adminsubjects' => ['Subjects', 'fa-book-open'],
    'teacher_users' => ['Teachers', 'fa-chalkboard-user'],
];
?>
<style>
    .academics-tabs {
        display: inline-flex;
        gap: 4px;
        padding: 4px;
        margin: 1.25rem 0 0;
        background: #fff;
        border: 1px solid #e4e7eb;
        border-radius: 999px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, .06);
    }

    .academics-tab {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 20px;
        border-radius: 999px;
        font-size: 14px;
        font-weight: 600;
        color: #6b7280;
        text-decoration: none;
        transition: background .2s, color .2s;
    }

    .academics-tab:hover {
        color: var(--neon-cyan, #0077cc);
    }

    .academics-tab.active {
        background: var(--neon-cyan, #0077cc);
        color: #fff;
    }

    .academics-hint {
        margin: 0 0 .5rem;
        font-size: 13px;
        color: #6b7280;
    }
</style>

<div class="academics-tabs">
    <?php foreach ($acTabs as $key => [$label, $icon]): ?>
        <a href="/learning_management/public/?url=<?= $key . $acQ ?>"
            class="academics-tab <?= $acUrl === $key ? 'active' : '' ?>">
            <i class="fa <?= $icon ?>"></i> <?= $label ?>
        </a>
    <?php endforeach; ?>
</div>