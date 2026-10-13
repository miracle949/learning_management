<?php
$subjects = $subjects ?? [];
$groupMembers = $groupMembers ?? [];
$subjectStats = $subjectStats ?? ['total' => 0, 'grade11' => 0, 'grade12' => 0];
$gradeLevels = $gradeLevels ?? [];
$search = $search ?? '';
$grade = $grade ?? '';
$strandFilter = $strandFilter ?? '';
$subjectType = $subjectType ?? 'electives'; // 'electives' | 'core'
$page = $page ?? 1;
$totalPages = $totalPages ?? 1;
$totalSubjects = $totalSubjects ?? 0;
$limit = $limit ?? 10;
$offset = $offset ?? 0;

$typeDescriptions = [
    'electives' => 'Showing elective subjects and elective clusters.',
    'core' => 'Showing core subjects shared by all strands.',
];

// ── Data handed to the JavaScript (view / edit modals) ──
$toData = fn(array $r) => [
    'id' => (int) $r['id'],
    'name' => $r['subject_name'],
    'grade_level_id' => (int) $r['grade_level_id'],
    'grade_level' => $r['grade_level'] ?? '',
    'description' => $r['subject_description'] ?? '',
    'image' => $r['subject_image'] ?? '',
    'type' => !empty($r['is_core']) ? 'core' : 'electives',
    'strand_group' => $r['strand_group'] ?? '',
    'group_key' => $r['group_key'] ?? '',
    'teachers' => (int) ($r['teacher_count'] ?? 0),
];

$academicYears = $academicYears ?? [];
$selectedYear = $selectedYear ?? null;
$ayId = (int) ($selectedYear['id'] ?? 0);

$subjectData = [];   // id => subject info
$groupIds = [];      // group_key => [ids]
foreach ($subjects as $r) {
    $subjectData[(int) $r['id']] = $toData($r);
}
foreach ($groupMembers as $key => $rows) {
    foreach ($rows as $r) {
        $subjectData[(int) $r['id']] = $toData($r);
        $groupIds[$key][] = (int) $r['id'];
    }
}
$gradeData = array_map(fn($g) => ['id' => (int) $g['id'], 'name' => $g['name']], $gradeLevels);
$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Subjects</title>
    <link rel="stylesheet" href="../css_folder/Adminsubjects.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
    <style>
        .subject-clickable {
            cursor: pointer;
        }

        .subject-clickable:hover td {
            background: rgba(13, 110, 253, .04);
        }

        .group-chip {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            margin-left: 8px;
            padding: 2px 9px;
            border-radius: 999px;
            background: #dbeafe;
            color: #1d4ed8;
            font-size: 11.5px;
            font-weight: 600;
            vertical-align: middle;
            white-space: nowrap;
        }

        .group-banner {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            margin-bottom: 14px;
            border-radius: 10px;
            background: #eff6ff;
            color: #1d4ed8;
            font-size: 13.5px;
            font-weight: 500;
        }

        .member-view {
            display: flex;
            gap: 14px;
            padding: 12px;
            margin-bottom: 10px;
            border: 1px solid #e4e7eb;
            border-radius: 12px;
            background: #fff;
        }

        .member-view.is-selected {
            border-color: #93c5fd;
            background: #f8fbff;
        }

        .member-view .mv-img {
            width: 64px;
            height: 64px;
            flex-shrink: 0;
            border-radius: 10px;
            object-fit: cover;
            border: 1px solid #e4e7eb;
        }

        .member-view .mv-ph {
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            color: #9ca3af;
        }

        .member-view h6 {
            margin: 0 0 4px;
            font-weight: 600;
        }

        .member-view .mv-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 4px;
        }

        .member-view .mv-desc {
            margin: 0;
            font-size: 13px;
            color: #6b7280;
        }

        .member-edit.is-selected {
            border-color: #93c5fd;
        }

        .member-edit .current-img {
            width: 100%;
            max-height: 160px;
            object-fit: cover;
            margin-bottom: 8px;
            border-radius: 8px;
            border: 1px solid #e4e7eb;
        }

        .container-fluid .rightbar .main-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
    </style>
</head>

<body>

    <div class="container-fluid p-0">

        <?php include("../admin_folder/sidebar.php") ?>

        <div class="rightbar">

            <div id="toast-container"></div>

            <?php
            $flash = $_SESSION['flash'] ?? null;
            $currentPage = $_GET['url'] ?? '';
            if ($flash && $flash['page'] === $currentPage):
                unset($_SESSION['flash']);
                ?>
                <script>
                    document.addEventListener('DOMContentLoaded', function () {
                        showToast('<?= addslashes(htmlspecialchars($flash['message'])) ?>', '<?= addslashes($flash['type'] ?? 'success') ?>');
                    });
                </script>
            <?php elseif ($flash && $flash['page'] !== $currentPage): ?>
                <?php unset($_SESSION['flash']); ?>
            <?php endif; ?>

            <div class="main-header">
                <div class="main-text-header">
                    <h2>Subjects</h2>
                    <p>Manage elective and core subjects per grade level and group</p>
                </div>
                <?php $ayPage = 'Adminsubjects';
                include("../admin_folder/year_filter.php"); ?>
            </div>

            <!-- Curriculum Tabs -->
            <?php
            $tabBaseParams = http_build_query([
                'url' => 'Adminsubjects',
                'ay' => $ayId,
                'search' => $search,
                'grade' => $grade,
                'strand' => $strandFilter,
            ]);
            ?>
            <div class="curriculum-tabs">
                <a href="?<?= $tabBaseParams ?>&type=electives"
                    class="tab-btn <?= $subjectType === 'electives' ? 'active' : '' ?>">
                    Elective Subjects
                </a>
                <a href="?<?= $tabBaseParams ?>&type=core"
                    class="tab-btn <?= $subjectType === 'core' ? 'active' : '' ?>">
                    Core Subjects
                </a>
            </div>
            <p class="curriculum-desc"><?= htmlspecialchars($typeDescriptions[$subjectType]) ?></p>

            <div class="main-button-header">
                <button type="button" class="btn-add-subject" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
                    <i class="fa fa-plus"></i> Add Subject
                </button>
            </div>

            <div class="parent-card">
                <div class="card-box">
                    <div class="card-text">
                        <span>Total Subjects</span>
                        <p><?= (int) $subjectStats['total'] ?></p>
                        <div class="stat-data">Offered this school year</div>
                    </div>
                    <div class="card-icon"><i class="fa fa-book"></i></div>
                </div>

                <div class="card-box">
                    <div class="card-text">
                        <span>Grade 11 Subjects</span>
                        <p><?= (int) $subjectStats['grade11'] ?></p>
                        <div class="stat-data">Assigned to Grade 11</div>
                    </div>
                    <div class="card-icon"><i class="fa fa-layer-group"></i></div>
                </div>

                <div class="card-box">
                    <div class="card-text">
                        <span>Grade 12 Subjects</span>
                        <p><?= (int) $subjectStats['grade12'] ?></p>
                        <div class="stat-data">Assigned to Grade 12</div>
                    </div>
                    <div class="card-icon"><i class="fa fa-layer-group"></i></div>
                </div>
            </div>

            <form id="subjectFilterForm" method="GET" action="">
                <input type="hidden" name="url" value="Adminsubjects">
                <input type="hidden" name="ay" value="<?= $ayId ?>">
                <input type="hidden" name="type" value="<?= htmlspecialchars($subjectType) ?>">
                <div class="filter-grid">
                    <div class="input-group">
                        <div class="input-group-text">
                            <i class="fa fa-search"></i>
                        </div>
                        <input type="text" name="search" id="subjectSearch" class="form-control"
                            placeholder="Search subject name..." value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <select name="grade" id="subjectGrade" class="form-select" style="max-width: 200px;">
                        <option value="">Grade Level</option>
                        <?php foreach ($gradeLevels as $gl): ?>
                            <option value="<?= htmlspecialchars($gl['name']) ?>"
                                <?= strtolower($grade) === strtolower($gl['name']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($gl['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <select name="strand" id="subjectStrand" class="form-select" style="max-width: 220px;">
                        <option value="">Group</option>
                        <?php foreach (($strandOptions ?? []) as $sOpt): ?>
                            <option value="<?= htmlspecialchars($sOpt) ?>" <?= strtolower($strandFilter) === strtolower($sOpt) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($sOpt) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <div class="table-parent">
                <table class="table mb-0">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Subject Name</th>
                            <th>Grade Level</th>
                            <th>Group</th>
                            <th>Teachers Assigned</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="subjectsTableBody">
                        <?php if (empty($subjects)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">
                                    No subjects
                                    found<?= !empty($selectedYear['label']) ? ' for S.Y. ' . htmlspecialchars($selectedYear['label']) : '' ?>.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($subjects as $subject): ?>
                                <?php
                                $isG11 = stripos($subject['grade_level'], '11') !== false;
                                $teacherCount = (int) $subject['teacher_count'];
                                $strandLabel = $subject['strand_group'] ?? '';
                                $strandLower = strtolower($strandLabel);
                                $strandClass = 'default';
                                if (str_contains($strandLower, 'core')) {
                                    $strandClass = 'core';
                                } elseif (str_contains($strandLower, 'elective')) {
                                    $strandClass = 'elective';
                                } elseif (str_contains($strandLower, 'tvl')) {
                                    $strandClass = 'tvl';
                                } elseif (str_contains($strandLower, 'abm')) {
                                    $strandClass = 'abm';
                                } elseif (str_contains($strandLower, 'stem')) {
                                    $strandClass = 'stem';
                                } elseif (str_contains($strandLower, 'humss')) {
                                    $strandClass = 'humss';
                                }

                                $gKey = $subject['group_key'] ?? '';
                                $gSize = $gKey !== '' ? count($groupIds[$gKey] ?? []) : 0;
                                ?>
                                <tr class="subject-clickable" data-id="<?= (int) $subject['id'] ?>"
                                    title="Click to view details">
                                    <td>
                                        <?php if (!empty($subject['subject_image'])): ?>
                                            <img src="/learning_management/<?= htmlspecialchars($subject['subject_image']) ?>"
                                                alt="<?= htmlspecialchars($subject['subject_name']) ?>"
                                                style="width:44px; height:44px; object-fit:cover; border-radius:8px; border:1px solid #e4e7eb;">
                                        <?php else: ?>
                                            <div
                                                style="width:44px; height:44px; border-radius:8px; background:#f1f5f9; display:flex; align-items:center; justify-content:center; color:#9ca3af;">
                                                <i class="fa fa-image"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($subject['subject_name']) ?>
                                        <?php if ($gSize > 1): ?>
                                            <span class="group-chip"><i class="fa fa-layer-group"></i> Group · <?= $gSize ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($subject['subject_code'])): ?>
                                            <div class="text-muted" style="font-size:12px;">Code:
                                                <?= htmlspecialchars($subject['subject_code']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="tag-chip grade <?= $isG11 ? 'g11' : '' ?>">
                                            <?= htmlspecialchars($subject['grade_level']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($strandLabel !== ''): ?>
                                            <span class="tag-chip strand <?= $strandClass ?>">
                                                <?= htmlspecialchars($strandLabel) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted fst-italic" style="font-size:13px;">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="count-badge <?= $teacherCount === 0 ? 'zero' : '' ?>">
                                            <?= $teacherCount ?> teacher<?= $teacherCount === 1 ? '' : 's' ?>
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-subject"
                                            data-id="<?= (int) $subject['id'] ?>">
                                            <i class="fa fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger btn-delete-subject"
                                            data-id="<?= (int) $subject['id'] ?>"
                                            data-name="<?= htmlspecialchars($subject['subject_name'], ENT_QUOTES) ?>">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <?php
                $subjectFilterParams = http_build_query([
                    'url' => 'Adminsubjects',
                    'ay' => $ayId,
                    'search' => $search,
                    'grade' => $grade,
                    'strand' => $strandFilter,
                    'type' => $subjectType,
                ]);
                ?>
                <div class="pagination-parent">
                    <small class="text-muted">Showing <?= min($offset + $limit, $totalSubjects) ?> of
                        <?= $totalSubjects ?> subjects</small>
                    <ul class="pagination">
                        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?<?= $subjectFilterParams ?>&page=<?= $page - 1 ?>">
                                <i class="fa fa-chevron-left"></i>
                            </a>
                        </li>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                <a class="page-link" href="?<?= $subjectFilterParams ?>&page=<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?<?= $subjectFilterParams ?>&page=<?= $page + 1 ?>">
                                <i class="fa fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <!-- Add Subject Modal -->
    <div class="modal fade" id="addSubjectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <form id="addSubjectForm" method="POST" action="/learning_management/public/?url=addSubject"
                    enctype="multipart/form-data">
                    <input type="hidden" name="ay" value="<?= $ayId ?>">
                    <input type="hidden" name="subject_type" value="<?= htmlspecialchars($subjectType) ?>">
                    <div class="modal-header">
                        <h5 class="modal-title">Add Subject</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" style="padding: 16px 20px;">
                        <div class="mb-3">
                            <label class="form-label">Grade Level</label>
                            <select name="grade_level_id" class="form-select" required>
                                <option value="">Select grade level</option>
                                <?php foreach ($gradeLevels as $gl): ?>
                                    <option value="<?= (int) $gl['id'] ?>"><?= htmlspecialchars($gl['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Group</label>
                            <input type="text" name="strand_group" class="form-control" readonly
                                value="<?= $subjectType === 'core' ? 'Core Subject' : 'Elective Subject' ?>">
                        </div>

                        <div class="rows-divider">
                            <span>Subjects to add</span>
                            <small id="subjectRowCount">1 subject</small>
                        </div>
                        <small class="text-muted d-block mb-2" id="addGroupHint" style="display:none;">Subjects added
                            together are saved as one group.</small>

                        <div id="subjectRows"></div>

                        <button type="button" id="btnAddSubjectRow" class="btn-add-row">
                            <i class="fa fa-plus"></i> Add another subject
                        </button>
                    </div>
                    <div class="modal-footer"
                        style="padding: 14px 20px;border-top: 1px solid #e4e7eb; display: flex; gap: 16px; align-items: center;">
                        <button type="button" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="btnSubmitSubjects">Add Subject</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Template: one row of the Add modal -->
    <template id="subjectRowTpl">
        <div class="subject-row">
            <div class="subject-row-head">
                <span class="subject-row-title">Subject <b class="row-num">1</b></span>
                <button type="button" class="btn-remove-row" title="Remove this subject">
                    <i class="fa fa-trash"></i>
                </button>
            </div>
            <div class="mb-3">
                <label class="form-label">Subject Name</label>
                <input type="text" name="subject_name[]" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Subject Description</label>
                <textarea name="subject_description[]" class="form-control" rows="2"
                    placeholder="Short description of this subject"></textarea>
            </div>
            <div class="mb-1">
                <label class="form-label">Subject Image</label>
                <input type="file" name="subject_image[]" class="form-control" accept="image/*">
            </div>
        </div>
    </template>

    <!-- Template: one extra row of the Edit modal -->
    <template id="editSubjectRowTpl">
        <div class="subject-row">
            <div class="subject-row-head">
                <span class="subject-row-title">New subject <b class="row-num">1</b></span>
                <button type="button" class="btn-remove-row" title="Remove this subject">
                    <i class="fa fa-trash"></i>
                </button>
            </div>
            <div class="mb-3">
                <label class="form-label">Subject Name</label>
                <input type="text" name="extra_subject_name[]" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Subject Description</label>
                <textarea name="extra_subject_description[]" class="form-control" rows="2"
                    placeholder="Short description of this subject"></textarea>
            </div>
            <div class="mb-1">
                <label class="form-label">Subject Image</label>
                <input type="file" name="extra_subject_image[]" class="form-control" accept="image/*">
            </div>
        </div>
    </template>

    <!-- View Subject / Group Modal (opens when a table row is clicked) -->
    <div class="modal fade" id="viewSubjectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="viewTitle">Subject Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" style="padding: 16px 20px;" id="viewBody"></div>
                <div class="modal-footer"
                    style="padding: 14px 20px;border-top: 1px solid #e4e7eb; display: flex; gap: 16px; align-items: center;">
                    <button type="button" data-bs-dismiss="modal">Close</button>
                    <button type="button" id="viewEditBtn"><i class="fa fa-edit"></i> Edit</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Subject / Group Modal -->
    <div class="modal fade" id="editSubjectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <form id="editSubjectForm" method="POST" action="/learning_management/public/?url=updateSubject"
                    enctype="multipart/form-data">
                    <input type="hidden" name="ay" value="<?= $ayId ?>">
                    <input type="hidden" name="subject_id" id="editSubjectId">
                    <input type="hidden" name="subject_type" id="editSubjectType" value="electives">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editTitle">Edit Subject</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" style="padding: 16px 20px;">
                        <div id="editGroupBanner" class="group-banner" style="display:none;"></div>

                        <div class="mb-3">
                            <label class="form-label" id="editGradeLabel">Grade Level</label>
                            <select name="grade_level_id" id="editSubjectGradeLevel" class="form-select" required>
                                <option value="">Select grade level</option>
                                <?php foreach ($gradeLevels as $gl): ?>
                                    <option value="<?= (int) $gl['id'] ?>"><?= htmlspecialchars($gl['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Group</label>
                            <input type="text" name="strand_group" id="editSubjectStrandGroup" class="form-control"
                                readonly>
                        </div>

                        <div id="editMembers"></div>

                        <div class="rows-divider">
                            <span>Add more subjects (optional)</span>
                            <small id="editRowCount">none</small>
                        </div>
                        <small class="text-muted d-block mb-2">New subjects join this group and use the grade level
                            above.</small>

                        <div id="editSubjectRows"></div>

                        <button type="button" id="btnEditAddRow" class="btn-add-row">
                            <i class="fa fa-plus"></i> Add another subject
                        </button>
                    </div>
                    <div class="modal-footer"
                        style="padding: 14px 20px;border-top: 1px solid #e4e7eb; display: flex; gap: 16px; align-items: center;">
                        <button type="button" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" id="btnSubmitEdit">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Subject Form (hidden, submitted via JS confirm) -->
    <form method="POST" action="/learning_management/public/?url=deleteSubject" id="deleteSubjectForm"
        style="display:none;">
        <input type="hidden" name="ay" value="<?= $ayId ?>">
        <input type="hidden" name="subject_id" id="deleteSubjectId">
        <input type="hidden" name="subject_type" value="<?= htmlspecialchars($subjectType) ?>">
    </form>

    <script type="application/json"
        id="subjectData"><?= json_encode(['subjects' => $subjectData, 'groups' => $groupIds], $jsonFlags) ?></script>

    <script defer src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>
    <script>
        function showToast(message, type = 'success') {
            const container = document.getElementById('toast-container');
            if (!container) return;

            const toast = document.createElement('div');
            toast.className = `toast-msg toast-${type}`;
            toast.innerHTML = `
        <i class="fa ${type === 'success' ? 'fa-check-circle' : 'fa-circle-exclamation'}"></i>
        <span>${message}</span>
    `;

            container.appendChild(toast);

            requestAnimationFrame(() => toast.classList.add('show'));

            setTimeout(() => {
                toast.classList.remove('show');
                toast.addEventListener('transitionend', () => toast.remove(), { once: true });
            }, 3500);
        }
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const DATA = JSON.parse(document.getElementById('subjectData').textContent);
            const SUBJECTS = DATA.subjects || {};
            const GROUPS = DATA.groups || {};

            const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => (
                { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
            ));

            // ids of the group a subject belongs to (just itself when it has no group)
            function groupIdsFor(s) {
                const ids = s.group_key ? (GROUPS[s.group_key] || []) : [];
                return ids.length > 1 ? ids : [s.id];
            }
            // clicked subject first, the rest of the group after it
            function orderedIds(s) {
                const ids = groupIdsFor(s);
                return [s.id].concat(ids.filter(i => i !== s.id));
            }

            // ===== Filters =====
            const filterForm = document.getElementById('subjectFilterForm');
            const searchInput = document.getElementById('subjectSearch');

            let debounce;
            searchInput.addEventListener('input', function () {
                clearTimeout(debounce);
                debounce = setTimeout(() => filterForm.submit(), 450);
            });
            document.getElementById('subjectGrade').addEventListener('change', () => filterForm.submit());
            document.getElementById('subjectStrand').addEventListener('change', () => filterForm.submit());

            // ===== Delete =====
            document.querySelectorAll('.btn-delete-subject').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    if (confirm('Delete subject "' + this.dataset.name + '"? This cannot be undone.')) {
                        document.getElementById('deleteSubjectId').value = this.dataset.id;
                        document.getElementById('deleteSubjectForm').submit();
                    }
                });
            });

            // ===== Reusable "multiple subject rows" manager (Add + Edit) =====
            function createRowManager(opts) {
                const wrap = opts.wrap, tpl = opts.tpl, addBtn = opts.addBtn;
                const min = opts.min, max = opts.max, onChange = opts.onChange;

                function refresh() {
                    const rows = wrap.querySelectorAll('.subject-row');
                    rows.forEach((row, i) => {
                        row.querySelector('.row-num').textContent = i + 1;
                        row.querySelector('.btn-remove-row').style.display = rows.length > min ? '' : 'none';
                    });
                    addBtn.disabled = rows.length >= max;
                    onChange(rows.length);
                }

                function add(focus = true) {
                    wrap.appendChild(tpl.content.cloneNode(true));
                    refresh();
                    if (focus) {
                        const last = wrap.querySelector('.subject-row:last-child input[type="text"]');
                        last.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        last.focus();
                    }
                }

                function reset() {
                    wrap.innerHTML = '';
                    for (let i = 0; i < min; i++) add(false);
                    refresh();
                }

                addBtn.addEventListener('click', () => add());
                wrap.addEventListener('click', function (e) {
                    const btn = e.target.closest('.btn-remove-row');
                    if (!btn) return;
                    btn.closest('.subject-row').remove();
                    refresh();
                });

                reset();
                return { add, reset };
            }

            // ===== Add Subject modal =====
            const addModal = document.getElementById('addSubjectModal');
            const addRowCount = document.getElementById('subjectRowCount');
            const addSubmitBtn = document.getElementById('btnSubmitSubjects');
            const addGroupHint = document.getElementById('addGroupHint');

            const addManager = createRowManager({
                wrap: document.getElementById('subjectRows'),
                tpl: document.getElementById('subjectRowTpl'),
                addBtn: document.getElementById('btnAddSubjectRow'),
                min: 1,
                max: 20,
                onChange: function (n) {
                    addRowCount.textContent = n + (n === 1 ? ' subject' : ' subjects');
                    addSubmitBtn.textContent = n > 1 ? 'Add ' + n + ' Subjects' : 'Add Subject';
                    addGroupHint.style.display = n > 1 ? 'block' : 'none';
                }
            });

            addModal.addEventListener('hidden.bs.modal', function () {
                document.getElementById('addSubjectForm').reset();
                addManager.reset();
            });

            // ===== View modal (row click) =====
            const viewEl = document.getElementById('viewSubjectModal');
            const viewModal = bootstrap.Modal.getOrCreateInstance(viewEl);
            let viewingId = null;

            function memberView(s, selected) {
                const img = s.image
                    ? `<img class="mv-img" src="/learning_management/${esc(s.image)}" alt="">`
                    : `<div class="mv-img mv-ph"><i class="fa fa-image"></i></div>`;
                const t = s.teachers;
                return `
                <div class="member-view ${selected ? 'is-selected' : ''}">
                    ${img}
                    <div>
                        <h6>${esc(s.name)}</h6>
                        <div class="mv-meta">
                            <span class="tag-chip grade ${/11/.test(s.grade_level) ? 'g11' : ''}">${esc(s.grade_level)}</span>
                            <span class="count-badge ${t === 0 ? 'zero' : ''}">${t} teacher${t === 1 ? '' : 's'}</span>
                        </div>
                        <p class="mv-desc">${s.description ? esc(s.description) : '<em>No description.</em>'}</p>
                    </div>
                </div>`;
            }

            function openView(id) {
                const s = SUBJECTS[id];
                if (!s) return;
                viewingId = id;

                const ids = orderedIds(s);
                const grouped = ids.length > 1;

                document.getElementById('viewTitle').textContent = grouped ? 'Group Details' : 'Subject Details';
                document.getElementById('viewBody').innerHTML =
                    (grouped
                        ? `<div class="group-banner"><i class="fa fa-layer-group"></i> This subject is part of a group of ${ids.length} subjects created together.</div>`
                        : '')
                    + ids.map(i => memberView(SUBJECTS[i], i === id)).join('');
                document.getElementById('viewEditBtn').innerHTML =
                    '<i class="fa fa-edit"></i> ' + (grouped ? 'Edit group' : 'Edit');

                viewModal.show();
            }

            document.getElementById('subjectsTableBody').addEventListener('click', function (e) {
                if (e.target.closest('button, a')) return; // action buttons keep their own behavior
                const row = e.target.closest('tr.subject-clickable');
                if (row) openView(parseInt(row.dataset.id, 10));
            });

            document.getElementById('viewEditBtn').addEventListener('click', function () {
                const id = viewingId;
                viewEl.addEventListener('hidden.bs.modal', () => openEdit(id), { once: true });
                viewModal.hide();
            });

            // ===== Edit modal (single subject or whole group) =====
            const editEl = document.getElementById('editSubjectModal');
            const editModal = bootstrap.Modal.getOrCreateInstance(editEl);
            const editRowCount = document.getElementById('editRowCount');
            const editSubmitBtn = document.getElementById('btnSubmitEdit');

            const editManager = createRowManager({
                wrap: document.getElementById('editSubjectRows'),
                tpl: document.getElementById('editSubjectRowTpl'),
                addBtn: document.getElementById('btnEditAddRow'),
                min: 0,
                max: 20,
                onChange: function (n) {
                    editRowCount.textContent = n === 0 ? 'none' : n + (n === 1 ? ' new subject' : ' new subjects');
                    editSubmitBtn.textContent = n === 0
                        ? 'Save Changes'
                        : 'Save & Add ' + n + (n === 1 ? ' Subject' : ' Subjects');
                }
            });

            function memberEdit(s, n, selected, grouped) {
                const preview = s.image
                    ? `<img class="current-img" src="/learning_management/${esc(s.image)}" alt="Current image">`
                    : '';
                return `
                <div class="subject-row member-edit ${selected ? 'is-selected' : ''}">
                    <div class="subject-row-head">
                        <span class="subject-row-title">Subject ${n}${grouped && selected ? ' <em style="font-weight:400;">(the one you opened)</em>' : ''}</span>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subject Name</label>
                        <input type="text" name="member_name[${s.id}]" class="form-control" required value="${esc(s.name)}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Subject Description</label>
                        <textarea name="member_description[${s.id}]" class="form-control" rows="2">${esc(s.description)}</textarea>
                    </div>
                    <div class="mb-1">
                        <label class="form-label">Subject Image</label>
                        ${preview}
                        <input type="file" name="member_image[${s.id}]" class="form-control" accept="image/*">
                        <small class="text-muted" style="margin: 4px 0 0;">Leave empty to keep the current image.</small>
                    </div>
                </div>`;
            }

            function openEdit(id) {
                const s = SUBJECTS[id];
                if (!s) return;

                const ids = orderedIds(s);
                const grouped = ids.length > 1;

                editManager.reset();

                document.getElementById('editSubjectId').value = s.id;
                document.getElementById('editSubjectType').value = s.type || 'electives';
                document.getElementById('editSubjectGradeLevel').value = s.grade_level_id;
                document.getElementById('editSubjectStrandGroup').value = s.strand_group || '';
                document.getElementById('editTitle').textContent = grouped ? 'Edit Group' : 'Edit Subject';
                document.getElementById('editGradeLabel').textContent = grouped ? 'Grade Level (whole group)' : 'Grade Level';

                const banner = document.getElementById('editGroupBanner');
                banner.style.display = grouped ? 'flex' : 'none';
                banner.innerHTML = grouped
                    ? `<i class="fa fa-layer-group"></i> Editing all ${ids.length} subjects of this group. Change any of them, then save.`
                    : '';

                document.getElementById('editMembers').innerHTML =
                    ids.map((i, idx) => memberEdit(SUBJECTS[i], idx + 1, i === id, grouped)).join('');

                editModal.show();
            }

            document.querySelectorAll('.btn-edit-subject').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    openEdit(parseInt(this.dataset.id, 10));
                });
            });

            editEl.addEventListener('hidden.bs.modal', function () {
                editManager.reset();
            });
        });
    </script>
</body>

</html>