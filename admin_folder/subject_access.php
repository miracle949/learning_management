<?php
function sac_icon_color(string $seed): array
{
    $palette = [
        ['bg' => '#fee2e2', 'fg' => '#b91c1c'],
        ['bg' => '#dbeafe', 'fg' => '#1d4ed8'],
        ['bg' => '#dcfce7', 'fg' => '#15803d'],
        ['bg' => '#fef3c7', 'fg' => '#b45309'],
        ['bg' => '#ede9fe', 'fg' => '#6d28d9'],
        ['bg' => '#cffafe', 'fg' => '#0e7490'],
        ['bg' => '#fce7f3', 'fg' => '#be185d'],
    ];
    $index = crc32($seed) % count($palette);
    return $palette[$index];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subject Access Control</title>
    <link rel="stylesheet" href="../css_folder/subject_access.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
</head>

<body>
    <div class="container-fluid p-0">
        <?php include("../components/offcanvas.php"); ?>
        <?php include("../admin_folder/sidebar.php"); ?>

        <div class="rightbar">
            <div class="sac-header">
                <h2>Subject Students Access Control</h2>
                <p>Editing under
                    <strong><?= $curriculumType === 'new' ? 'Current Curriculum (SY 2026–2027 onward)' : 'Previous Curriculum (before SY 2026–2027)' ?></strong>.
                    Turn subjects on or off for an entire grade &amp; section — every student in it updates at once.
                </p>
            </div>

            <!-- GRADE TABS (Grade 12 is the default) -->
            <div class="sac-grade-tabs">
                <?php foreach ($gradeLevels as $gl): ?>
                    <?php
                    $tabUrl = '?' . http_build_query([
                        'url' => 'subject_access',
                        'curriculum' => $curriculumType,
                        'grade' => $gl['name'],
                    ]);
                    ?>
                    <a href="<?= htmlspecialchars($tabUrl) ?>"
                        class="sac-grade-tab <?= strcasecmp($gl['name'], $activeGrade) === 0 ? 'active' : '' ?>">
                        <?= htmlspecialchars($gl['name']) ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <?php if (empty($sectionPanels)): ?>
                <div class="sac-panel-placeholder">
                    <i class="fa fa-inbox"></i>
                    <p>No sections with assigned electives found for <?= htmlspecialchars($activeGrade) ?>.</p>
                </div>
            <?php else: ?>
                <?php foreach ($sectionPanels as $panelData): ?>
                    <?php
                    $section = $panelData['section'];
                    $coreSubjects = $panelData['coreSubjects'];
                    $electiveGroups = $panelData['electiveGroups'];
                    $sectionId = (int) $section['id'];
                    $electivesOn = (int) $section['elective_enabled'] > 0;
                    $coreOn = count(array_filter($coreSubjects, fn($c) => $c['is_enabled'])) > 0;
                    ?>
                    <div class="sac-panel" data-section-panel="<?= $sectionId ?>">

                        <div class="sac-panel-header">
                            <div>
                                <h4><?= htmlspecialchars($section['section_name']) ?></h4>
                                <?php
                                $teacherNames = trim((string) ($section['teacher_names'] ?? ''));
                                $teacherLabel = str_contains($teacherNames, ',') ? 'Teachers' : 'Teacher';
                                ?>
                                <p class="text-muted mb-0">
                                    <?= htmlspecialchars($section['grade_level']) ?>
                                    <?php if (!empty($section['strand'])): ?>
                                        · <?= htmlspecialchars($section['strand']) ?>
                                    <?php endif; ?>
                                    ·
                                    <?php if ($teacherNames !== ''): ?>
                                        <?= $teacherLabel ?>: <strong><?= htmlspecialchars($teacherNames) ?></strong>
                                    <?php else: ?>
                                        <em>No teacher assigned</em>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="sac-panel-stats">
                                <div><strong><?= (int) $section['student_count'] ?></strong><span>Students</span></div>
                            </div>
                        </div>

                        <!-- Electives / Core switch (Electives is the default) -->
                        <div class="sac-view-switch">
                            <button type="button" class="sac-view-btn active" data-view="electives">
                                <i class="fa fa-book"></i> Electives
                                <span class="sac-view-count"
                                    data-elective-count-for="<?= $sectionId ?>"><?= (int) $section['elective_enabled'] ?>/<?= (int) $section['elective_total'] ?></span>
                            </button>
                            <button type="button" class="sac-view-btn" data-view="core">
                                <i class="fa fa-graduation-cap"></i> Core Subjects
                                <span class="sac-view-count"
                                    data-core-count-for="<?= $sectionId ?>"><?= count(array_filter($coreSubjects, fn($c) => $c['is_enabled'])) ?>/<?= count($coreSubjects) ?></span>
                            </button>
                        </div>

                        <!-- ELECTIVES VIEW (default) -->
                        <div class="sac-view active" data-view="electives">
                            <?php foreach ($electiveGroups as $group): ?>
                                <div class="sac-section-block">
                                    <div class="sac-block-header">
                                        <div class="sac-block-title"><?= htmlspecialchars($group['strand_group']) ?></div>
                                        <div class="sac-bulk-actions">
                                            <button type="button" class="sac-bulk-btn enabled" data-section-id="<?= $sectionId ?>"
                                                data-grade-level-id="<?= (int) $section['grade_level_id'] ?>"
                                                data-strand-group="<?= htmlspecialchars($group['strand_group']) ?>" data-enabled="1"
                                                <?= $coreOn ? 'disabled' : '' ?>>Enable all</button>
                                            <button type="button" class="sac-bulk-btn disabled" data-section-id="<?= $sectionId ?>"
                                                data-grade-level-id="<?= (int) $section['grade_level_id'] ?>"
                                                data-strand-group="<?= htmlspecialchars($group['strand_group']) ?>"
                                                data-enabled="0">Disable all</button>
                                        </div>
                                    </div>
                                    <div class="text-muted small mb-2 sac-elective-lock-note"
                                        style="<?= $coreOn ? '' : 'display:none;' ?>">
                                        <i class="fa fa-lock"></i> Turn off all core subjects for this section first to enable
                                        electives.
                                    </div>
                                    <div class="sac-subject-grid">
                                        <?php foreach ($group['subjects'] as $subj): ?>
                                            <?php $color = sac_icon_color((string) $subj['id']); ?>
                                            <div class="sac-subject-card <?= $subj['is_enabled'] ? 'sac-subject-on' : '' ?>">
                                                <div class="parent-subject">
                                                    <div class="sac-subject-icon"
                                                        style="background:<?= $color['bg'] ?>;color:<?= $color['fg'] ?>;">
                                                        <i class="fa fa-book"></i>
                                                    </div>
                                                    <div class="sac-subject-main">
                                                        <div class="sac-subject-name"><?= htmlspecialchars($subj['subject_name']) ?>
                                                        </div>
                                                        <div class="sac-subject-status">
                                                            <?= $subj['is_enabled'] ? 'Visible to this section' : 'Hidden from this section' ?>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="form-check form-switch">
                                                    <input class="form-check-input sac-subject-toggle" type="checkbox" role="switch"
                                                        data-section-id="<?= $sectionId ?>" data-subject-id="<?= (int) $subj['id'] ?>"
                                                        data-grade-level-id="<?= (int) $section['grade_level_id'] ?>"
                                                        <?= $subj['is_enabled'] ? 'checked' : '' ?>
                                                        <?= ($coreOn && !$subj['is_enabled']) ? 'disabled' : '' ?>>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- CORE VIEW -->
                        <div class="sac-view" data-view="core">
                            <div class="sac-section-block">
                                <div class="sac-block-header">
                                    <div class="sac-block-title">Core Subjects (all strands)</div>
                                    <?php if (!empty($coreSubjects)): ?>
                                        <div class="sac-bulk-actions">
                                            <button type="button" class="sac-bulk-btn enabled" data-scope="core"
                                                data-section-id="<?= $sectionId ?>"
                                                data-grade-level-id="<?= (int) $section['grade_level_id'] ?>" data-enabled="1"
                                                <?= $electivesOn ? 'disabled' : '' ?>>Enable all</button>
                                            <button type="button" class="sac-bulk-btn disabled" data-scope="core"
                                                data-section-id="<?= $sectionId ?>"
                                                data-grade-level-id="<?= (int) $section['grade_level_id'] ?>"
                                                data-enabled="0">Disable all</button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="text-muted small mb-2 sac-core-lock-note"
                                    style="<?= $electivesOn ? '' : 'display:none;' ?>">
                                    <i class="fa fa-lock"></i> Turn off all electives for this section first to enable core
                                    subjects.
                                </div>
                                <div class="sac-subject-grid">

                                    <?php foreach ($coreSubjects as $subj): ?>
                                        <?php $color = sac_icon_color('core-' . $subj['id']); ?>
                                        <div class="sac-subject-card <?= $subj['is_enabled'] ? 'sac-subject-on' : '' ?>">
                                            <div class="parent-subject">
                                                <div class="sac-subject-icon"
                                                    style="background:<?= $color['bg'] ?>;color:<?= $color['fg'] ?>;">
                                                    <i class="fa fa-graduation-cap"></i>
                                                </div>
                                                <div class="sac-subject-main">
                                                    <div class="sac-subject-name"><?= htmlspecialchars($subj['subject_name']) ?>
                                                    </div>
                                                    <div class="sac-subject-status">
                                                        <?= $subj['is_enabled'] ? 'Visible to this section' : 'Hidden from this section' ?>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="form-check form-switch">
                                                <input class="form-check-input sac-subject-toggle" type="checkbox" role="switch"
                                                    data-section-id="<?= $sectionId ?>" data-subject-id="<?= (int) $subj['id'] ?>"
                                                    data-grade-level-id="<?= (int) $section['grade_level_id'] ?>"
                                                    <?= $subj['is_enabled'] ? 'checked' : '' ?>
                                                    <?= ($electivesOn && !$subj['is_enabled']) ? 'disabled' : '' ?>>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    <?php if (empty($coreSubjects)): ?>
                                        <div class="text-muted small">No core subjects defined for this grade.</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

        </div>
    </div>

    <script src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>
    <script>
        const CURRICULUM = "<?= $curriculumType ?>";
        const TXT_ON = 'Visible to this section';
        const TXT_OFF = 'Hidden from this section';

        // ── Remember which tab (Electives / Core) each section card is on ──
        const TAB_KEY = 'sac_tabs';

        function readTabs() {
            try { return JSON.parse(sessionStorage.getItem(TAB_KEY)) || {}; }
            catch (e) { return {}; }
        }

        function saveTab(sectionId, view) {
            const tabs = readTabs();
            tabs[sectionId] = view;
            sessionStorage.setItem(TAB_KEY, JSON.stringify(tabs));
        }

        function showView(panel, view) {
            panel.querySelectorAll('.sac-view-btn').forEach(b => b.classList.toggle('active', b.dataset.view === view));
            panel.querySelectorAll('.sac-view').forEach(v => v.classList.toggle('active', v.dataset.view === view));
        }

        // On page load, put every card back on the tab it was on
        document.addEventListener('DOMContentLoaded', function () {
            const tabs = readTabs();
            document.querySelectorAll('.sac-panel').forEach(panel => {
                const view = tabs[panel.dataset.sectionPanel];
                if (view) showView(panel, view);
            });
        });

        // Electives <-> Core switch (per section card)
        document.addEventListener('click', function (e) {
            const sw = e.target.closest('.sac-view-btn');
            if (!sw) return;

            const panel = sw.closest('.sac-panel');
            const view = sw.dataset.view;

            showView(panel, view);
            saveTab(panel.dataset.sectionPanel, view);
        });

        function applyLocks(sectionId, electivesOn, coreOn) {
            const panel = document.querySelector(`.sac-panel[data-section-panel="${sectionId}"]`);
            if (!panel) return;

            // Core side: locked while any elective is ON
            const core = panel.querySelector('.sac-view[data-view="core"]');
            core.querySelectorAll('.sac-subject-toggle').forEach(t => {
                t.disabled = electivesOn && !t.checked;
            });
            const coreEnableAll = core.querySelector('.sac-bulk-btn.enabled');
            if (coreEnableAll) coreEnableAll.disabled = electivesOn;
            const coreNote = core.querySelector('.sac-core-lock-note');
            if (coreNote) coreNote.style.display = electivesOn ? '' : 'none';

            // Electives side: locked while any core is ON
            const el = panel.querySelector('.sac-view[data-view="electives"]');
            el.querySelectorAll('.sac-subject-toggle').forEach(t => {
                t.disabled = coreOn && !t.checked;
            });
            el.querySelectorAll('.sac-bulk-btn.enabled').forEach(b => b.disabled = coreOn);
            el.querySelectorAll('.sac-elective-lock-note').forEach(n => n.style.display = coreOn ? '' : 'none');
        }

        // Re-draw one section card from the server's answer (no page reload)
        function syncPanel(sectionId, data) {
            const panel = document.querySelector(`.sac-panel[data-section-panel="${sectionId}"]`);
            if (!panel) return;

            const on = new Set((data.enabled_ids || []).map(String));
            panel.querySelectorAll('.sac-subject-toggle').forEach(t => {
                const isOn = on.has(String(t.dataset.subjectId));
                t.checked = isOn;
                const card = t.closest('.sac-subject-card');
                card.classList.toggle('sac-subject-on', isOn);
                card.querySelector('.sac-subject-status').textContent = isOn ? TXT_ON : TXT_OFF;
            });

            document.querySelectorAll(`[data-elective-count-for="${sectionId}"]`)
                .forEach(el => el.textContent = data.counts.enabled + "/" + data.counts.total);
            document.querySelectorAll(`[data-core-count-for="${sectionId}"]`)
                .forEach(el => el.textContent = data.core_counts.enabled + "/" + data.core_counts.total);

            applyLocks(sectionId, data.counts.enabled > 0, data.core_counts.enabled > 0);
        }

        // Toggle one subject on/off (no page reload)
        document.addEventListener('change', function (e) {
            if (!e.target.matches('.sac-subject-toggle')) return;

            const toggle = e.target;
            const sectionId = toggle.dataset.sectionId;
            const subjectId = toggle.dataset.subjectId;
            const gradeLevelId = toggle.dataset.gradeLevelId;
            const enabled = toggle.checked ? '1' : '0';

            const card = toggle.closest('.sac-subject-card');
            const label = card.querySelector('.sac-subject-status');
            label.textContent = "Saving...";

            const body = new URLSearchParams({
                section_id: sectionId, subject_id: subjectId,
                grade_level_id: gradeLevelId, curriculum: CURRICULUM, enabled
            });

            const revert = (msg) => {
                toggle.checked = !toggle.checked;
                label.textContent = toggle.checked ? TXT_ON : TXT_OFF;
                alert(msg || 'Failed to update.');
            };

            fetch("/learning_management/public/?url=toggle_subject_access", { method: 'POST', body })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        syncPanel(sectionId, data);
                    } else {
                        revert(data.message);
                    }
                })
                .catch(() => revert('Something went wrong. Please try again.'));
        });

        // Bulk enable/disable (no page reload)
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('.sac-bulk-btn');
            if (!btn || btn.disabled) return;

            const sectionId = btn.dataset.sectionId;
            const originalText = btn.dataset.enabled === '1' ? 'Enable all' : 'Disable all';

            btn.disabled = true;
            btn.textContent = 'Saving...';

            const body = new URLSearchParams({
                section_id: sectionId,
                strand_group: btn.dataset.strandGroup || '',
                grade_level_id: btn.dataset.gradeLevelId,
                curriculum: CURRICULUM,
                enabled: btn.dataset.enabled,
                scope: btn.dataset.scope || 'electives'
            });

            const restore = () => {
                btn.disabled = false;
                btn.textContent = originalText;
            };

            fetch("/learning_management/public/?url=bulk_toggle_subject_access", { method: 'POST', body })
                .then(r => r.json())
                .then(data => {
                    restore();
                    if (data.success) {
                        syncPanel(sectionId, data); // re-applies the locks, incl. this button
                    } else {
                        alert(data.message || 'Failed to update.');
                    }
                })
                .catch(() => {
                    restore();
                    alert('Something went wrong. Please try again.');
                });
        });
    </script>
</body>

</html>