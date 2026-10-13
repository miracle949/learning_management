<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Work</title>
    <link rel="stylesheet" href="../css_folder/works.css">
    <link rel="stylesheet" href="../css_folder/components.css">
    <link rel="stylesheet" href="../bootstrap_folder/css/bootstrap.min.css">
    <link rel="stylesheet" href="../font-awesome-icon/css/all.min.css">
</head>

<body>

    <?php
    $assignment_id = isset($_GET['assignment_id']) ? (int) $_GET['assignment_id'] : 0;
    $subject_id = isset($_GET['subject_id']) ? (int) $_GET['subject_id'] : 0;
    $grade_id = isset($_GET['grade_id']) ? (int) $_GET['grade_id'] : 0;
    $section_id = isset($_GET['section_id']) ? (int) $_GET['section_id'] : 0;
    $student_index = isset($_GET['student_index']) ? (int) $_GET['student_index'] : 0;

    $ctx = "&subject_id={$subject_id}&grade_id={$grade_id}&section_id={$section_id}";

    // Only true when the teacher arrived from Class Records
    $fromRecords = (($_GET['from'] ?? '') === 'records');
    $recordsUrl = "/learning_management/public/?url=class_records&id={$subject_id}&grade_id={$grade_id}&section_id={$section_id}";
    if ($fromRecords) {
        $ctx .= '&from=records'; // keep the flag when using prev/next or Return
    }

    $baseUrl = "/learning_management/public/?url=works&assignment_id={$assignment_id}{$ctx}&student_id=";

    require_once "../app/models/Teacher.php";
    $teacherModel = new Teacher();
    $assignmentInfo = $assignment_id ? $teacherModel->getAssignmentById($assignment_id) : null;

    if (!empty($assignmentInfo['section_id'])) {
        $section_id = (int) $assignmentInfo['section_id'];
        $ctx = "&subject_id={$subject_id}&grade_id={$grade_id}&section_id={$section_id}" . ($fromRecords ? '&from=records' : '');
        $recordsUrl = "/learning_management/public/?url=class_records&id={$subject_id}&grade_id={$grade_id}&section_id={$section_id}";
    }

    $roster = $assignment_id ? $teacherModel->getSubmissionRoster($assignment_id, $subject_id, $section_id) : [];

    // Old links only carry student_index (from the Student Works list): convert it to a student id
    $student_id = isset($_GET['student_id']) ? (int) $_GET['student_id'] : 0;
    if (!$student_id && isset($_GET['student_index'])) {
        $oldList = $assignment_id ? $teacherModel->getSubmissions($assignment_id, $section_id) : [];
        $student_id = (int) ($oldList[$student_index]['student_id'] ?? 0);
    }

    $student_index = 0;
    foreach ($roster as $i => $s) {
        if ((int) $s['student_id'] === $student_id) {
            $student_index = $i;
            break;
        }
    }

    $totalStudents = count($roster);
    $currentSub = $roster[$student_index] ?? null;

    $submission_id = (int) ($currentSub['id'] ?? 0);      // 0 = no submission yet
    $currentStudentId = (int) ($currentSub['student_id'] ?? 0);
    $savedGrade = $currentSub['points_earned'] ?? '';
    $savedFeedback = $currentSub['feedback'] ?? '';

    // Build file path
    $filePath = $currentSub['file_path'] ?? '';
    $fileName = basename($filePath);
    $cleanName = preg_replace('/^[a-f0-9]+_/', '', $fileName);

    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $isVideo = in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv']);
    $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'heic']);
    $isOffice = in_array($ext, ['doc', 'docx', 'ppt', 'pptx']);
    if ($isVideo) {
        $fileIcon = 'fa-file-video';
        $iconColor = '#7c3aed';
    } elseif ($isImage) {
        $fileIcon = 'fa-file-image';
        $iconColor = '#16a34a';
    } elseif (in_array($ext, ['doc', 'docx'])) {
        $fileIcon = 'fa-file-word';
        $iconColor = '#2b579a';
    } elseif (in_array($ext, ['ppt', 'pptx'])) {
        $fileIcon = 'fa-file-powerpoint';
        $iconColor = '#d97706';
    } else {
        $fileIcon = 'fa-file-pdf';
        $iconColor = '#e53e3e';
    }

    if ($filePath && !str_starts_with($filePath, '/') && !str_starts_with($filePath, 'http')) {
        $filePath = '/learning_management/' . $filePath;
    }

    $initials = strtoupper(substr($currentSub['student_name'] ?? 'S', 0, 1));
    $submittedAt = !empty($currentSub['submitted_at'])
        ? date('M d, g:i A', strtotime($currentSub['submitted_at']))
        : '—';
    $status = $submission_id ? ucfirst($currentSub['status'] ?? 'submitted') : 'No submission';
    $points = (int) ($assignmentInfo['points'] ?? 100);

    // error message sent back by return_submission() (shown once)
    $returnError = $_SESSION['return_error'] ?? '';
    unset($_SESSION['return_error']);

    // Prev / Next indexes
    $prevIndex = $student_index > 0 ? $student_index - 1 : null;
    $nextIndex = $student_index < $totalStudents - 1 ? $student_index + 1 : null;

    $baseUrl = "/learning_management/public/?url=works&assignment_id={$assignment_id}{$ctx}&student_id=";
    ?>

    <div class="container-fluid p-0">

        <div class="rightbar">

            <main>
                <div class="name-student">
                    <div class="student-sub-header">
                        <div class="student-header">
                            <div class="icon">
                                <p><?= $initials ?></p>
                            </div>
                            <p><?= htmlspecialchars($currentSub['student_name'] ?? '—') ?></p>
                        </div>

                        <div class="next-student">
                            <?php $isReturned = !empty($currentSub['returned_at']); ?>
                            <p><?= $isReturned ? 'Returned' : $status ?></p>
                            <?php if ($prevIndex !== null || $nextIndex !== null): ?>
                                <div class="change-buttons">
                                    <?php if ($prevIndex !== null): ?>
                                        <button type="button"
                                            onclick="window.location.href='<?= $baseUrl . (int) $roster[$prevIndex]['student_id'] ?>'">
                                            <i class="fa fa-chevron-left"></i>
                                        </button>
                                    <?php endif; ?>

                                    <?php if ($nextIndex !== null): ?>
                                        <button type="button"
                                            onclick="window.location.href='<?= $baseUrl . (int) $roster[$nextIndex]['student_id'] ?>'">
                                            <i class="fa fa-chevron-right"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="return">
                        <?php if ($fromRecords): ?>
                            <a href="<?= $recordsUrl ?>" style="margin-right:10px;">
                                <i class="fa fa-chevron-left"></i>
                                Back to Class Records</a>
                        <?php endif; ?>
                        <a
                            href="/learning_management/public/?url=student_works&assignment_id=<?= $assignment_id ?><?= $ctx ?>">
                            <i class="fa fa-chevron-left"></i>
                            Back to Student Works
                        </a>
                    </div>
                </div>

                <div class="passed-grade">
                    <div class="passed-pdf">
                        <?php if ($filePath && $isVideo): ?>
                            <div
                                style="display:flex;align-items:center;justify-content:center;height:100%;background:#000;">
                                <video controls src="<?= htmlspecialchars($filePath) ?>"
                                    style="max-width:100%;max-height:100%;"></video>
                            </div>
                        <?php elseif ($filePath && $isImage): ?>
                            <div style="display:flex;align-items:center;justify-content:center;height:100%;">
                                <img src="<?= htmlspecialchars($filePath) ?>" alt=""
                                    style="max-width:100%;max-height:100%;object-fit:contain;">
                            </div>
                        <?php elseif ($filePath && $isOffice): ?>
                            <div
                                style="display:flex;flex-direction:column;align-items:center;justify-content:center;height:400px;gap:10px;color:#6b7280;">
                                <i class="fa <?= $fileIcon ?>" style="font-size:3rem;color:<?= $iconColor ?>;"></i>
                                <p>This file can't be previewed in the browser.</p>
                                <a href="<?= htmlspecialchars($filePath) ?>" download>Download file</a>
                            </div>
                        <?php elseif ($filePath): ?>
                            <iframe src="<?= htmlspecialchars($filePath) ?>" width="100%" height="100%"
                                style="border:none; display:block;"></iframe>
                        <?php else: ?>
                            <div style="display:flex;align-items:center;justify-content:center;height:400px;color:#9ca3af;">
                                <p>No file submitted.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="grade-pdf">
                        <h5>Files</h5>
                        <p>Submitted on <?= $submittedAt ?></p>

                        <div class="submit-pdf">
                            <?php if ($cleanName): ?>
                                <a href="<?= htmlspecialchars($filePath) ?>" target="_blank"
                                    style="text-decoration:none;color:inherit;">
                                    <div style="border-radius:8px;display:flex;align-items:center;gap:8px;">
                                        <i class="fa <?= $fileIcon ?>"
                                            style="color:<?= $iconColor ?>;font-size:1.2rem;"></i>
                                        <span
                                            style="font-size:13px;font-weight:600;"><?= htmlspecialchars($cleanName) ?></span>
                                    </div>
                                </a>
                            <?php endif; ?>
                        </div>

                        <?php if ($isReturned): ?>
                            <div
                                style="background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;border-radius:10px;padding:10px 12px;font-size:13px;font-weight:600;margin:12px 24px 28px;">
                                <i class="fa fa-rotate-left"></i>
                                Returned to the student on
                                <?= date('M d, g:i A', strtotime($currentSub['returned_at'])) ?>.
                                Waiting for them to turn it in again.
                            </div>
                        <?php endif; ?>

                        <form method="POST" id="gradeForm" action="/learning_management/public/?url=save_grade"
                            novalidate>
                            <?php if ($fromRecords): ?>
                                <input type="hidden" name="from" value="records">
                            <?php endif; ?>

                            <input type="hidden" name="grade_id" value="<?= $grade_id ?>">
                            <input type="hidden" name="section_id" value="<?= $section_id ?>">
                            <input type="hidden" name="submission_id" value="<?= $submission_id ?>">
                            <input type="hidden" name="assignment_id" value="<?= $assignment_id ?>">
                            <input type="hidden" name="subject_id" value="<?= $subject_id ?>">
                            <input type="hidden" name="student_index" value="<?= $student_index ?>">

                            <input type="hidden" name="student_id" value="<?= $currentStudentId ?>">

                            <div class="input-grade">
                                <p>Grade</p>
                                <div class="input-grade-text">
                                    <input type="number" id="gradeInput" name="points_earned" min="0"
                                        max="<?= $points ?>" value="<?= htmlspecialchars($savedGrade) ?>"
                                        placeholder="/<?= $points ?>" <?= $isReturned ? 'disabled' : '' ?>
                                        oninput="if (this.value > <?= $points ?>) this.value = <?= $points ?>; if (this.value < 0) this.value = 0;">

                                    <!-- ADD THIS -->
                                    <div class="field-error" id="gradeError">A grade is required before saving.</div>

                                    <?php if ($isReturned): ?>
                                        <div style="font-size:12.5px;color:#6b7280;margin-top:6px;">
                                            Grading is locked until the student turns it in again.
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="private-comments">
                                <p>Private Comments</p>
                                <input type="text" id="feedbackInput" name="feedback"
                                    value="<?= htmlspecialchars($savedFeedback) ?>" placeholder="Add private comment..."
                                    required>
                                <div class="field-error" id="feedbackError">A private comment is required before
                                    returning.</div>

                                <?php if ($returnError): ?>
                                    <div class="field-error show"><?= htmlspecialchars($returnError) ?></div>
                                <?php endif; ?>

                                <div class="post">
                                    <?php if ($submission_id): ?>
                                        <button type="button" id="returnBtn">
                                            <?= $isReturned ? 'Return again' : 'Return' ?>
                                        </button>
                                    <?php endif; ?>
                                    <?php if (!$isReturned): ?>
                                        <button type="submit">Save</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Return confirmation modal -->
    <div class="rt-overlay" id="returnModal" aria-hidden="true">
        <div class="rt-box" role="dialog" aria-labelledby="rtTitle">
            <div class="rt-icon"><i class="fa fa-rotate-left"></i></div>
            <h4 id="rtTitle">
                <?= $isReturned ? 'Return again?' : 'Return this work?' ?>
            </h4>
            <p>This sends the work back to the student with the grade and your comment.</p>
            <div class="rt-btns">
                <button type="button" class="rt-cancel" id="rtCancel">Cancel</button>
                <button type="button" class="rt-confirm" id="rtConfirm">Yes, return it</button>
            </div>
        </div>
    </div>

    <style>
        .field-error {
            display: none;
            color: #dc2626;
            font-size: 12.5px;
            font-weight: 600;
            margin-top: 6px;
        }

        .field-error.show {
            display: block;
        }

        .has-error {
            border-color: #dc2626 !important;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, .12);
        }

        .rt-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, .45);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .rt-overlay.open {
            display: flex;
        }

        .rt-box {
            background: #fff;
            border-radius: 14px;
            padding: 2rem 2rem 1.5rem;
            max-width: 380px;
            width: 100%;
            text-align: center;
            box-shadow: 0 12px 40px rgba(0, 0, 0, .18);
        }

        .rt-icon {
            font-size: 36px;
            color: #0077cc;
            margin-bottom: .8rem;
        }

        .rt-box h4 {
            font-size: 17px;
            font-weight: 800;
            color: #111827;
            margin: 0 0 .4rem;
        }

        .rt-box p {
            font-size: 13.5px;
            color: #6b7280;
            margin: 0 0 1.4rem;
        }

        .rt-btns {
            display: flex;
            gap: .8rem;
        }

        .rt-btns button {
            flex: 1;
            border: 0;
            border-radius: 8px;
            padding: 10px 16px;
            font-size: 13.5px;
            font-weight: 700;
            cursor: pointer;
        }

        .rt-cancel {
            background: #e8eef8;
            color: #111827;
        }

        .rt-confirm {
            background: #0077cc;
            color: #fff;
        }

        .rt-confirm:disabled {
            opacity: .6;
            cursor: default;
        }
    </style>

    <script>
        (function () {
            const form = document.getElementById('gradeForm');
            const returnBtn = document.getElementById('returnBtn');
            if (!form) return;

            const grade = document.getElementById('gradeInput');
            const feedback = document.getElementById('feedbackInput');
            const gradeErr = document.getElementById('gradeError');
            const feedbackErr = document.getElementById('feedbackError');
            const modal = document.getElementById('returnModal');
            const confirmBtn = document.getElementById('rtConfirm');

            function setError(input, box, bad) {
                if (input) input.classList.toggle('has-error', bad);
                if (box) box.classList.toggle('show', bad);
            }

            // also hides the server-side message (the one from $returnError)
            function clearServerError() {
                document.querySelectorAll('.field-error.show:not(#gradeError):not(#feedbackError)')
                    .forEach(el => el.classList.remove('show'));
            }

            // clear each error as soon as the teacher types in its box
            grade.addEventListener('input', () => setError(grade, gradeErr, false));
            feedback.addEventListener('input', () => setError(feedback, feedbackErr, false));

            function openModal() {
                modal.classList.add('open');
                modal.setAttribute('aria-hidden', 'false');
            }
            function closeModal() {
                modal.classList.remove('open');
                modal.setAttribute('aria-hidden', 'true');
            }

            // ── SAVE: needs a grade. Hides the comment error. ──
            form.addEventListener('submit', function (e) {
                clearServerError();
                setError(feedback, feedbackErr, false);   // comment error disappears

                if (grade.value.trim() === '') {          // 0 is still a valid grade
                    e.preventDefault();
                    setError(grade, gradeErr, true);      // grade error appears
                    grade.focus({ preventScroll: true });
                    gradeErr.scrollIntoView({ block: 'nearest' });
                }
            });

            // ── RETURN: needs a comment. Hides the grade error. ──
            if (returnBtn) {
                returnBtn.addEventListener('click', function () {
                    clearServerError();
                    setError(grade, gradeErr, false);     // grade error disappears

                    const noComment = feedback.value.trim() === '';
                    setError(feedback, feedbackErr, noComment);

                    if (noComment) {
                        feedback.focus({ preventScroll: true });
                        feedbackErr.scrollIntoView({ block: 'nearest' });
                        return;
                    }
                    openModal();
                });
            }

            document.getElementById('rtCancel').addEventListener('click', closeModal);
            modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });
            document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

            confirmBtn.addEventListener('click', function () {
                confirmBtn.disabled = true;
                confirmBtn.textContent = 'Returning…';
                form.action = '/learning_management/public/?url=return_submission';
                form.submit();
            });
        })();
    </script>

    <script src="../bootstrap_folder/js/bootstrap.bundle.min.js"></script>
</body>

</html>