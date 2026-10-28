<?php

require_once "../core/Model.php";
require_once "../app/models/subjects.php";
require_once "../app/models/Students.php";
require_once "../app/models/Teacher.php";

class StudentsController
{

    public function unsubmit_assignment()
    {
        header('Content-Type: application/json');

        $studentId = $_SESSION['student_id'] ?? 0;

        if (!$studentId && !empty($_SESSION['user_id'])) {
            $subjectModel = new subjects();
            $studentRow = $subjectModel->getStudentByUserId($_SESSION['user_id']);
            if ($studentRow) {
                $studentId = (int) $studentRow['id'];
                $_SESSION['student_id'] = $studentId;
            }
        }

        if (!$studentId) {
            echo json_encode(['success' => false, 'message' => 'Not logged in.']);
            exit;
        }

        $assignmentId = (int) ($_POST['assignment_id'] ?? 0);
        if (!$assignmentId) {
            echo json_encode(['success' => false, 'message' => 'Invalid assignment.']);
            exit;
        }

        $studentModel = new Students();

        if (!$studentModel->isAssignmentForStudent($assignmentId, (int) $studentId)) {
            echo json_encode(['success' => false, 'message' => 'This work is not for your section.']);
            exit;
        }

        // ✅ NEW — graded classwork (not quiz/exam) can no longer be unsubmitted
        if ($studentModel->isSubmissionLockedByGrade($assignmentId, $studentId)) {
            echo json_encode([
                'success' => false,
                'graded' => true,
                'message' => 'This work has already been graded, so it can no longer be unsubmitted.',
            ]);
            exit;
        }

        $result = $studentModel->deleteAssignmentSubmission($assignmentId, $studentId);



        if ($result) {
            $studentModel->syncQuizScoreToSubmission($assignmentId, $studentId);
            echo json_encode(['success' => true]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Could not delete submission.']);
        }
        exit;
    }

    // Public (no login needed): student asks for a password reset
    public function request_password_reset()
    {
        header('Content-Type: application/json');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Invalid request.']);
            exit;
        }

        $lrn = trim($_POST['lrn'] ?? '');
        if (!preg_match('/^\d{12}$/', $lrn)) {
            echo json_encode(['success' => false, 'message' => 'Please enter your 12-digit LRN.']);
            exit;
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '';

        try {
            $result = (new Students())->createPasswordResetRequest($lrn, $ip);
        } catch (\Throwable $e) {
            error_log('[request_password_reset] ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Something went wrong. Please try again later.']);
            exit;
        }

        if ($result === 'throttled') {
            echo json_encode(['success' => false, 'message' => 'Too many requests. Please try again later.']);
            exit;
        }

        // Same message for created / duplicate / not_found,
        // so nobody can use this form to check which LRNs exist.
        echo json_encode([
            'success' => true,
            'message' => 'If your LRN is registered, your request has been sent to your teacher. '
                . 'Please see your teacher to get your temporary password.',
        ]);
        exit;
    }

    public function get_assignment_due()
    {
        header('Content-Type: application/json');
        $assignmentId = (int) ($_GET['id'] ?? 0);
        if (!$assignmentId) {
            echo json_encode(['due_date' => null]);
            exit;
        }
        $studentModel = new Students();
        $row = $studentModel->getAssignmentDueDate($assignmentId);
        echo json_encode([
            'due_date' => $row['due_date'] ?? null,
            'due_time' => $row['due_time'] ?? null,
        ]);
        exit;
    }

    public function submit_assignment()
    {
        header('Content-Type: application/json');
        date_default_timezone_set('Asia/Manila');

        $studentId = $_SESSION['student_id'] ?? 0;

        if (!$studentId && !empty($_SESSION['user_id'])) {
            $subjectModel = new subjects();
            $studentRow = $subjectModel->getStudentByUserId($_SESSION['user_id']);
            if ($studentRow) {
                $studentId = (int) $studentRow['id'];
                $_SESSION['student_id'] = $studentId;
            }
        }

        $assignmentId = (int) ($_POST['assignment_id'] ?? 0);
        $message = trim($_POST['comment'] ?? '');

        if (!$studentId) {
            echo json_encode(['success' => false, 'message' => 'Not logged in.']);
            exit;
        }

        // PASTE HERE
        if (!(new Students())->isAssignmentForStudent($assignmentId, (int) $studentId)) {
            echo json_encode(['success' => false, 'message' => 'This work is not for your section.']);
            exit;
        }

        // ADD: deadline check, before saving any file
        $studentModel = new Students();
        $due = $studentModel->getAssignmentDueDate($assignmentId);
        if (!empty($due['due_date'])) {
            $dueTs = strtotime($due['due_date'] . ' ' . ($due['due_time'] ?: '23:59:59'));
            if ($dueTs < time()) {
                echo json_encode([
                    'success' => false,
                    'message' => 'The deadline has passed. Submissions are closed.',
                ]);
                exit;
            }
        }

        $filePath = null;


        if (!empty($_FILES['submission_file']['name'])) {
            $uploadDir = '../uploads/submissions/';
            if (!is_dir($uploadDir))
                mkdir($uploadDir, 0777, true);

            $originalName = basename($_FILES['submission_file']['name']);
            $uniqueName = uniqid() . '_' . $originalName;
            $destination = $uploadDir . $uniqueName;

            if (move_uploaded_file($_FILES['submission_file']['tmp_name'], $destination)) {
                $filePath = 'uploads/submissions/' . $uniqueName;
            } else {
                echo json_encode(['success' => false, 'message' => 'File upload failed.']);
                exit;
            }
        }

        if (!$filePath && !$message) {
            echo json_encode(['success' => false, 'message' => 'Please attach a file or add a message.']);
            exit;
        }

        $studentModel = new Students();

        if (!$studentModel->isFileSubmissionAllowed($assignmentId)) {
            echo json_encode(['success' => false, 'message' => 'File submission is turned off for this quiz.']);
            exit;
        }

        // Check if already submitted
        $existing = $studentModel->getAssignmentSubmission($assignmentId, $studentId);

        if ($existing && empty($existing['returned_at'])) {
            echo json_encode(['success' => false, 'message' => 'You have already submitted this assignment.']);
            exit;
        }

        if ($existing) {
            // Teacher returned it, so the student may resubmit (works even after the deadline)
            $result = $studentModel->resubmitAssignment($assignmentId, $studentId, $filePath, $message);
            if ($result) {
                $studentModel->syncQuizScoreToSubmission($assignmentId, $studentId);
            }
        } else {
            $result = $studentModel->saveAssignmentSubmission($assignmentId, $studentId, $filePath, $message);
        }

        if ($result) {
            echo json_encode([
                'success' => true,
                'file_path' => $filePath,     // e.g. "uploads/submissions/abc123_file.pdf"
                'file_name' => $originalName, // e.g. "ILMS CHAPTER 3 FINAL.pdf"
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
        }
        exit;
    }

    public function assignment_view()
    {
        date_default_timezone_set('Asia/Manila');
        $studentModel = new Students();
        $assignmentId = isset($_GET['id']) ? (int) trim($_GET['id']) : 0;
        $subjectSlug = isset($_GET['subject']) ? trim($_GET['subject']) : '';
        $assignment = $studentModel->getAssignmentByIdAndSlug($assignmentId, $subjectSlug);
        $templates = $assignment ? $studentModel->getAssignmentTemplates($assignmentId) : [];

        // Quiz-type assignment → load its questions (without answers)
        $isQuiz = $assignment && in_array(strtolower(trim($assignment['type'] ?? '')), ['quiz', 'exam'], true);
        $quizQuestions = $isQuiz ? $studentModel->getAssignmentQuizQuestionsForStudent($assignmentId) : [];

        $studentId = $_SESSION['student_id'] ?? 0;
        if (!$studentId && !empty($_SESSION['user_id'])) {
            $subjectModel = new subjects();
            $studentRow = $subjectModel->getStudentByUserId($_SESSION['user_id']);
            if ($studentRow) {
                $studentId = (int) $studentRow['id'];
                $_SESSION['student_id'] = $studentId;
            }
        }

        if ($assignmentId && !$studentModel->isAssignmentForStudent($assignmentId, (int) $studentId)) {
            header("Location: /learning_management/public/?url=all_subjects");
            exit;
        }

        $existingSubmission = ($assignment && $studentId)
            ? $studentModel->getAssignmentSubmission($assignmentId, $studentId)
            : null;

        // Opening a returned work counts as reading its notification
        if ($existingSubmission && !empty($existingSubmission['returned_at'])) {
            $retKey = 'ret:' . (int) $existingSubmission['id'] . ':'
                . preg_replace('/\D/', '', $existingSubmission['returned_at']);
            $studentModel->markNotificationRead((int) ($_SESSION['user_id'] ?? 0), $retKey);
        }

        $quizAttempt = ($isQuiz && $studentId)
            ? $studentModel->getAssignmentQuizAttempt($assignmentId, $studentId)
            : null;

        $quizAnswers = $quizAttempt
            ? $studentModel->getAssignmentQuizAnswers((int) $quizAttempt['id'])
            : [];

        require_once "../app/view/assignment_view.php";
    }

    public function assignment_quiz()
    {
        date_default_timezone_set('Asia/Manila');
        $studentModel = new Students();
        $assignmentId = (int) ($_GET['id'] ?? 0);
        $subjectSlug = trim($_GET['subject'] ?? '');
        $backUrl = '/learning_management/public/?url=assignment_view&subject='
            . urlencode($subjectSlug) . '&id=' . $assignmentId;

        $assignment = $studentModel->getAssignmentByIdAndSlug($assignmentId, $subjectSlug);
        if (!$assignment || !in_array(strtolower(trim($assignment['type'] ?? '')), ['quiz', 'exam'], true)) {
            header("Location: {$backUrl}");
            exit;
        }

        $studentId = $_SESSION['student_id'] ?? 0;
        if (!$studentId && !empty($_SESSION['user_id'])) {
            $subjectModel = new subjects();
            $studentRow = $subjectModel->getStudentByUserId($_SESSION['user_id']);
            if ($studentRow) {
                $studentId = (int) $studentRow['id'];
                $_SESSION['student_id'] = $studentId;
            }
        }
        if (!$studentId) {
            header("Location: /learning_management/public/?url=login");
            exit;
        }

        if (!$studentModel->isAssignmentForStudent($assignmentId, (int) $studentId)) {
            header("Location: /learning_management/public/?url=all_subjects");
            exit;
        }

        $quizQuestions = $studentModel->getAssignmentQuizQuestionsForStudent($assignmentId);

        // Already taken → show the result screen + answer review
        $quizAttempt = $studentModel->getAssignmentQuizAttempt($assignmentId, $studentId);
        $quizReview = $quizAttempt
            ? $studentModel->getAssignmentQuizReview((int) $quizAttempt['id'])
            : [];

        if (!$quizAttempt) {
            // Not taken: only allow before the deadline and when there are questions
            if (!empty($assignment['due_date'])) {
                $dueTs = strtotime($assignment['due_date'] . ' ' . ($assignment['due_time'] ?: '23:59:59'));
                if ($dueTs < time()) {
                    header("Location: {$backUrl}");
                    exit;
                }
            }
            if (empty($quizQuestions)) {
                header("Location: {$backUrl}");
                exit;
            }
        }

        require "../app/view/assignment_quiz.php";
    }

    public function submit_assignment_quiz()
    {
        header('Content-Type: application/json');
        date_default_timezone_set('Asia/Manila');

        $studentId = $_SESSION['student_id'] ?? 0;
        if (!$studentId && !empty($_SESSION['user_id'])) {
            $subjectModel = new subjects();
            $studentRow = $subjectModel->getStudentByUserId($_SESSION['user_id']);
            if ($studentRow) {
                $studentId = (int) $studentRow['id'];
                $_SESSION['student_id'] = $studentId;
            }
        }
        if (!$studentId) {
            echo json_encode(['success' => false, 'message' => 'Not logged in.']);
            exit;
        }

        $assignmentId = (int) ($_POST['assignment_id'] ?? 0);
        $answers = $_POST['answers'] ?? [];
        if (!$assignmentId || !is_array($answers)) {
            echo json_encode(['success' => false, 'message' => 'Invalid quiz.']);
            exit;
        }

        $studentModel = new Students();

        if (!in_array(strtolower((string) $studentModel->getAssignmentType($assignmentId)), ['quiz', 'exam'], true)) {
            echo json_encode(['success' => false, 'message' => 'This assignment is not a quiz.']);
            exit;
        }

        if ($studentModel->getAssignmentQuizAttempt($assignmentId, $studentId)) {
            echo json_encode(['success' => false, 'message' => 'You have already taken this quiz.']);
            exit;
        }

        // Deadline check on the server too, not just in the browser
        $due = $studentModel->getAssignmentDueDate($assignmentId);
        if (!empty($due['due_date'])) {
            $dueTs = strtotime($due['due_date'] . ' ' . ($due['due_time'] ?: '23:59:59'));
            if ($dueTs < time()) {
                echo json_encode(['success' => false, 'message' => 'This quiz is already closed.']);
                exit;
            }
        }

        $questions = $studentModel->getAssignmentQuizQuestionsForStudent($assignmentId);
        foreach ($questions as $q) {
            if (empty($answers[$q['id']])) {
                echo json_encode(['success' => false, 'message' => 'Please answer every question before submitting.']);
                exit;
            }
        }

        try {
            $result = $studentModel->saveAssignmentQuizAttempt($assignmentId, $studentId, $answers);
        } catch (\Throwable $e) {
            error_log('[submit_assignment_quiz] ' . $e->getMessage());
            $result = null;
        }

        if (!$result) {
            echo json_encode(['success' => false, 'message' => 'Could not save your quiz. Please try again.']);
            exit;
        }

        // save each picked answer so the teacher can see per-question results
        try {
            $studentModel->saveQuizAttemptAnswers($assignmentId, $studentId, $answers);
        } catch (\Throwable $e) {
            error_log('[submit_assignment_quiz] answers not saved: ' . $e->getMessage());
        }

        echo json_encode(['success' => true] + $result);
        exit;
    }

    // Teacher clicks a student on the People tab → JSON for the modal
    public function student_classwork_summary()
    {
        header('Content-Type: application/json');
        date_default_timezone_set('Asia/Manila');

        if (empty($_SESSION['teacher_id'])) {
            echo json_encode(['success' => false, 'message' => 'Not allowed.']);
            exit;
        }

        $subjectId = (int) ($_GET['subject_id'] ?? 0);
        $sectionId = (int) ($_GET['section_id'] ?? 0);
        $studentId = (int) ($_GET['student_id'] ?? 0);
        $nameParam = trim($_GET['name'] ?? '');

        $studentModel = new Students();

        if (!$studentId && $nameParam !== '') {
            $studentId = $studentModel->getStudentIdByNameInClass($nameParam, $subjectId);
        }
        if (!$studentId || !$subjectId) {
            echo json_encode(['success' => false, 'message' => 'Student not found in this class.']);
            exit;
        }

        $name = $studentModel->getStudentNameInClass($studentId, $subjectId);
        if ($name === null) {
            echo json_encode(['success' => false, 'message' => 'Student not found in this class.']);
            exit;
        }

        echo json_encode(['success' => true, 'name' => $name]
            + $studentModel->getStudentClassworkSummary($studentId, $subjectId, $sectionId));
        exit;
    }

    // ── INTERACTIVE MODULES ────────────────────────────────────
    public function modules()
    {
        $studentModel = new Students();
        $subject = $_GET['subject'] ?? null;
        // $subjectInfo = $subject ? $studentModel->getSubjectBySlug($subject) : null;
        // $modules = $subject ? $studentModel->getInteractiveModules($subject) : [];
        $studentId = $_SESSION['student_id'] ?? 0;

        if (!$studentId && !empty($_SESSION['user_id'])) {
            $subjectModel = new subjects();
            $studentRow = $subjectModel->getStudentByUserId($_SESSION['user_id']);
            if ($studentRow) {
                $studentId = (int) $studentRow['id'];
                $_SESSION['student_id'] = $studentId;
            }
        }

        $modules = $studentId ? $studentModel->getInteractiveModulesForStudent($studentId) : [];
        $enrolledSubjects = $studentId ? $studentModel->getEnrolledSubjects($studentId) : [];

        // Only keep subjects that Subject Access has switched ON for the student's section
        $subjectModel = new subjects();
        $accessible = $studentId
            ? $subjectModel->getAccessibleSubjectsForStudent((int) ($_SESSION['user_id'] ?? 0))
            : [];
        $allowedIds = array_map('intval', array_column($accessible, 'id'));
        $allowedCodes = array_column($accessible, 'subject_code');

        $enrolledSubjects = array_values(array_filter(
            $enrolledSubjects,
            fn($s) => in_array((int) $s['id'], $allowedIds, true)
        ));
        $enrolledSubjects = $this->getAccessibleEnrolledSubjects($studentId);
        $allowedCodes = array_column($enrolledSubjects, 'subject_code');

        $modules = $studentId ? $studentModel->getInteractiveModulesForStudent($studentId) : [];
        $modules = array_values(array_filter(
            $modules,
            fn($m) => in_array($m['subject_code'], $allowedCodes, true)
        ));

        $startedModuleIds = $studentId ? $studentModel->getStartedModuleIds($studentId) : [];
        $moduleProgress = $studentId ? $studentModel->getModuleProgressMap($studentId) : [];

        // ✅ NEW — real overall progress across ALL modules in this subject
        $overallProgress = $studentModel->getOverallModuleProgress($studentId, count($modules));

        $lessonCounts = [];
        $imageCounts = [];
        $videoCounts = [];
        $activityCounts = [];
        $quizCounts = [];
        $dragDropCounts = [];
        $arrangeStepsCounts = [];
        $connectPairsCounts = [];

        foreach ($modules as $mod) {
            $lessonCounts[$mod['id']] = $studentModel->countIMlessons($mod['id']);
            $imageCounts[$mod['id']] = $studentModel->countIMimages($mod['id']);
            $videoCounts[$mod['id']] = $studentModel->countIMvideos($mod['id']);
            $activityCounts[$mod['id']] = $studentModel->countIMactivities($mod['id']);
            $quizCounts[$mod['id']] = $studentModel->countIMquizzes($mod['id']);
            $dragDropCounts[$mod['id']] = $studentModel->countIMdragdrops($mod['id']);
            $arrangeStepsCounts[$mod['id']] = $studentModel->countIMarrangesteps($mod['id']);
            $connectPairsCounts[$mod['id']] = $studentModel->countIMconnectpairs($mod['id']); // ← add
        }

        $totalModulesAll = count($modules);
        $enrolledClassesCount = count($enrolledSubjects);

        $totalQuizzesAll = $studentId ? $studentModel->countTotalQuizzesForStudent($studentId) : 0;
        $completedQuizzesAll = $studentId ? $studentModel->countCompletedQuizzesForStudent($studentId) : 0;
        $inProgressModulesAll = $studentId ? $studentModel->countModulesInProgressForStudent($studentId) : 0;
        $upcomingDeadlines = $studentId ? $studentModel->getUpcomingDeadlines($studentId, 60) : [];
        $totalActivitiesAll = $studentId ? $studentModel->countTotalActivitiesForStudent($studentId) : 0;
        $activitiesThisWeek = $studentId ? $studentModel->countActivitiesCompletedThisWeek($studentId) : 0;

        $completedQuizCounts = $studentId ? $studentModel->getCompletedQuizCountsByModule($studentId) : [];
        $activitiesWeekCounts = $studentId ? $studentModel->getActivitiesThisWeekByModule($studentId) : [];

        // Build a simple list of in-progress modules (for "Your Current Progress")
        $inProgressModules = [];
        foreach ($modules as $mod) {
            $prog = $moduleProgress[$mod['id']] ?? null;
            if ($prog && (int) $prog['is_finished'] !== 1 && (float) $prog['completion_percentage'] > 0) {
                $inProgressModules[] = [
                    'id' => $mod['id'],
                    'title' => $mod['title'],
                    'percentage' => (float) $prog['completion_percentage'],
                ];
            }
        }

        require "../app/view/modules.php";
    }

    // ── MARK MODULE STARTED (AJAX) ─────────────────────────────
    public function mark_module_started()
    {
        header('Content-Type: application/json');

        $studentId = $_SESSION['student_id'] ?? 0;
        if (!$studentId && !empty($_SESSION['user_id'])) {
            $subjectModel = new subjects();
            $studentRow = $subjectModel->getStudentByUserId($_SESSION['user_id']);
            if ($studentRow) {
                $studentId = (int) $studentRow['id'];
                $_SESSION['student_id'] = $studentId;
            }
        }

        $moduleId = (int) ($_POST['module_id'] ?? 0);
        if ($studentId && $moduleId) {
            $studentModel = new Students();
            $studentModel->markModuleStarted($moduleId, $studentId);

            $enrolledSubjects = $studentId ? $studentModel->getEnrolledSubjects($studentId) : [];

            // ✅ NEW — log "opened a module" for the recent activity feed
            $moduleInfo = $studentModel->getInteractiveModuleById($moduleId);
            if ($moduleInfo) {
                $studentModel->logActivity(
                    $studentId,
                    'module_opened',
                    $moduleInfo['title'],
                    $moduleInfo['subject_name'],
                    30 // don't re-log the same module for 30 min
                );
            }

            echo json_encode(['ok' => true]);
        } else {
            echo json_encode(['ok' => false, 'student_id' => $studentId, 'module_id' => $moduleId]);
        }
        exit;
    }

    // ── SUBJECT LESSONS — add markModuleStarted safety net ────
    public function subject_lessons()
    {
        $studentModel = new Students();

        $moduleId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $subject = isset($_GET['subject']) ? trim($_GET['subject']) : '';
        $lessonId = isset($_GET['lesson']) ? (int) $_GET['lesson'] : 0;
        $studentId = $_SESSION['student_id'] ?? 0;

        if ($moduleId && $studentId && !$studentModel->isModuleForStudent($moduleId, (int) $studentId)) {
            header("Location: /learning_management/public/?url=all_subjects");
            exit;
        }
        $module = $moduleId ? $studentModel->getInteractiveModuleById($moduleId) : null;
        $lessons = $module ? $studentModel->getIMLessonsWithCounts($moduleId) : [];

        $subjectModulesList = $subject ? $studentModel->getInteractiveModules($subject, (int) $studentId) : [];
        $moduleTotal = count($subjectModulesList);
        $modulePosition = 0;
        foreach ($subjectModulesList as $idx => $m) {
            if ((int) $m['id'] === $moduleId) {
                $modulePosition = $idx + 1;
                break;
            }
        }

        // Locked lessons (is_visible = 0) are shown but can't be opened
        $lockedLessons = [];
        foreach ($lessons as $l) {
            if ((int) ($l['is_visible'] ?? 1) === 0) {
                $lockedLessons[(int) $l['id']] = true;
            }
        }

        // No lesson chosen, or a locked one typed into the URL → first unlocked lesson
        if (!$lessonId || isset($lockedLessons[$lessonId])) {
            $lessonId = 0;
            foreach ($lessons as $l) {
                if (!isset($lockedLessons[(int) $l['id']])) {
                    $lessonId = (int) $l['id'];
                    break;
                }
            }
        }

        if (
            $module && !$studentModel->isSubjectEnabledForStudent(
                (int) ($studentModel->getSubjectBySlug($module['subject_code'])['id'] ?? 0),
                (int) $studentId
            )
        ) {
            header("Location: /learning_management/public/?url=all_subjects");
            exit;
        }

        // ✅ safety net: always mark started when student opens a lesson
        if ($studentId && $moduleId) {
            $studentModel->markModuleStarted($moduleId, $studentId);
        }

        $isModuleStarted = ($studentId && $moduleId);

        // ... rest unchanged
        $lesson = $lessonId ? $studentModel->getIMLessonById($lessonId) : null;

        // ✅ NEW — log "opened a lesson"
        if ($studentId && $lesson) {
            $studentModel->logActivity(
                $studentId,
                'lesson_opened',
                $lesson['title'],
                $lesson['subject_name']
            );
        }

        // Ordered text/image/video blocks (builder order via sort_order) —
        // replaces the old separate $lesson['content'] / $images / $videos
        // sections, since text no longer lives on tbl_lessons.content.
        $contentBlocks = $lessonId ? $studentModel->getLessonContentBlocks($lessonId) : [];

        $flashcards = $lessonId ? $studentModel->getLessonFlashcards($lessonId) : [];
        $activities = $lessonId ? $studentModel->getLessonActivities($lessonId) : [];
        $quizzes = $lessonId ? $studentModel->getLessonQuizzes($lessonId) : [];

        // ✅ Self-healing: resync tbl_module_progress every time this page
        // loads, so the stored percentage can never drift from what
        // isLessonCompleted() actually says. This is safe — it only
        // recomputes from real completion state, it never marks anything
        // as visited by itself.
        if ($studentId && $moduleId) {
            $studentModel->updateModuleProgress($moduleId, $studentId);
        }

        $activityData = [];
        foreach ($activities as $act) {
            $activityData[$act['id']] = [
                'activity' => $act,
                'questions' => $studentModel->getIMActivityQuestions($act['id']),
                'submission' => $studentId ? $studentModel->getIMActivitySubmission($act['id'], $studentId) : null,
            ];
        }

        $dragDropGames = $lessonId ? $studentModel->getLessonDragDrops($lessonId) : [];
        $dragDropData = [];
        foreach ($dragDropGames as $title => $game) {
            $sub = $studentId ? $studentModel->getDragDropSubmission($lessonId, $title, $studentId) : null;
            $att = $studentModel->attemptInfo((int) $studentId, (int) $lessonId, 'dragdrop', $title, (int) ($game['game']['max_attempts'] ?? 0), (bool) $sub);
            $dragDropData[$title] = [
                'game' => $game['game'],
                'categories' => $game['categories'],
                'category_hints' => $game['category_hints'] ?? [],
                'items' => $game['items'],
                'submission' => $att['retrying'] ? null : $sub,   // retake in progress = show it as new
                'has_previous' => (bool) $sub,
                'attempts' => $att,
            ];
        }

        $arrangeGames = $lessonId ? $studentModel->getLessonArrangeStepsData($lessonId) : [];
        $arrangeStepsData = [];
        foreach ($arrangeGames as $title => $game) {
            $sub = $studentId ? $studentModel->getArrangeStepsSubmission($lessonId, $title, $studentId) : null;
            $att = $studentModel->attemptInfo((int) $studentId, (int) $lessonId, 'arrange', $title, (int) ($game['game']['max_attempts'] ?? 0), (bool) $sub);
            $arrangeStepsData[$title] = [
                'game' => $game['game'],
                'steps' => $game['steps'],
                'submission' => $att['retrying'] ? null : $sub,
                'has_previous' => (bool) $sub,
                'attempts' => $att,
            ];
        }

        $connectGames = $lessonId ? $studentModel->getLessonConnectPairsData($lessonId) : [];
        $connectPairsData = [];
        foreach ($connectGames as $title => $game) {
            $sub = $studentId ? $studentModel->getConnectPairsSubmission($lessonId, $title, $studentId) : null;
            $att = $studentModel->attemptInfo((int) $studentId, (int) $lessonId, 'connect', $title, (int) ($game['game']['max_attempts'] ?? 0), (bool) $sub);
            $connectPairsData[$title] = [
                'game' => $game['game'],
                'pairs' => $game['pairs'],
                'submission' => $att['retrying'] ? null : $sub,
                'has_previous' => (bool) $sub,
                'attempts' => $att,
            ];
        }

        $quizData = [];
        foreach ($quizzes as $qz) {
            $res = $studentId ? $studentModel->getIMQuizResult($qz['id'], $studentId) : null;
            $att = $studentModel->attemptInfo((int) $studentId, (int) $lessonId, 'quiz', (string) $qz['id'], (int) ($qz['max_attempts'] ?? 0), (bool) $res);
            $quizData[$qz['id']] = [
                'quiz' => $qz,
                'questions' => $studentModel->getIMQuizQuestions($qz['id']),
                'result' => $att['retrying'] ? null : $res,
                'has_previous' => (bool) $res,
                'attempts' => $att,
            ];
        }

        // the quiz shows as one block, so a retake is offered only if every quiz in the lesson can be retaken
        $quizRetry = ['can_retry' => false, 'max' => 0, 'used' => 0];
        if ($quizData) {
            $allCan = true;
            foreach ($quizData as $d) {
                if (!$d['has_previous'] || !$d['attempts']['can_retry'])
                    $allCan = false;
            }
            $firstAtt = reset($quizData)['attempts'];
            $quizRetry = ['can_retry' => $allCan, 'max' => $firstAtt['max'], 'used' => $firstAtt['used']];
        }

        $lessonCompletion = [];
        $totalLessons = count($lessons);
        $completedCount = 0;
        foreach ($lessons as $l) {
            $done = $studentId ? $studentModel->isLessonCompleted($l['id'], $studentId) : false;
            $lessonCompletion[$l['id']] = $done;
            if ($done)
                $completedCount++;
        }

        // Sidebar: every lesson with its parts (reading, video, quiz, games…)
        $lessonOutline = $module
            ? $studentModel->getModuleLessonOutline($moduleId, (int) $studentId, $lessonCompletion)
            : [];

        $currentIndex = 0;
        $prevLessonId = null;
        $nextLessonId = null;
        foreach ($lessons as $i => $l) {
            if ($l['id'] == $lessonId) {
                $currentIndex = $i + 1;
                $prevLessonId = $lessons[$i - 1]['id'] ?? null;
                $nextLessonId = $lessons[$i + 1]['id'] ?? null;
                break;
            }
        }

        $studentName = $_SESSION['student_name'] ?? null;
        $studentLrn = $_SESSION['student_lrn'] ?? null;

        require "../app/view/subject_lessons.php";
    }

    public function all_subjects()
    {
        $subjectModel = new subjects();
        $userId = (int) ($_SESSION['user_id'] ?? 0);

        $studentRow = $userId ? $subjectModel->getStudentByUserId($userId) : null;
        $studentId = $studentRow ? (int) $studentRow['id'] : 0;
        if ($studentId) {
            $_SESSION['student_id'] = $studentId;
        }

        // Same source as Modules / Progress / Classworks:
        // enabled subject IDs for the section → one row per subject (also auto-enrolls)
        $visibleSubjects = $this->getAccessibleEnrolledSubjects($studentId);

        $studentModel = new Students();
        foreach ($visibleSubjects as &$sub) {
            $t = $studentModel->getTeacherBySubjectAndSection((int) $sub['id'], (int) $sub['section_id']);
            $sub['teacher_name'] = $t['name'] ?? '';
        }
        unset($sub);

        $electiveSubjects = array_values(array_filter($visibleSubjects, fn($s) => (int) $s['is_core'] === 0));
        $coreSubjects = array_values(array_filter($visibleSubjects, fn($s) => (int) $s['is_core'] === 1));

        require "../app/view/all_subjects.php";
    }

    public function teacher_reports()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $teacherModel = new Teacher();

        $teacher_id = $_SESSION['teacher_id'] ?? 0;
        if (!$teacher_id) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacher_id = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacher_id;
        }

        // Every subject+section this teacher handles (for the dropdown)
        $classes = $teacherModel->getTeacherSubjectsForReports((int) $teacher_id);

        // ?class=12-5  → subject 12, section 5.  Anything else → all classes
        $classFilter = $_GET['class'] ?? 'all';
        $subjectId = 0;
        $sectionId = 0;
        if (preg_match('/^(\d+)-(\d+)$/', (string) $classFilter, $m)) {
            $subjectId = (int) $m[1];
            $sectionId = (int) $m[2];
        } else {
            $classFilter = 'all';
        }

        $rows = $teacherModel->getStudentProgressSummary((int) $teacher_id, $subjectId, $sectionId);

        // ── One group per class (subject + section) ──
        // Seed from the teacher's classes so a class with no students
        // still shows up (with an empty table) instead of disappearing.
        $groups = [];
        foreach ($classes as $c) {
            if ($subjectId && ((int) $c['subject_id'] !== $subjectId || (int) $c['section_id'] !== $sectionId)) {
                continue;
            }
            $key = (int) $c['subject_id'] . '-' . (int) $c['section_id'];
            $groups[$key] = [
                'key' => $key,
                'subject_id' => (int) $c['subject_id'],
                'section_id' => (int) $c['section_id'],
                'grade_name' => $c['grade_name'],
                'subject_name' => $c['subject_name'],
                'section_name' => $c['section_name'],
                'students' => [],
            ];
        }

        foreach ($rows as $r) {
            $key = (int) $r['subject_id'] . '-' . (int) $r['section_id'];
            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'key' => $key,
                    'subject_id' => (int) $r['subject_id'],
                    'section_id' => (int) $r['section_id'],
                    'grade_name' => $r['grade_level'],
                    'subject_name' => $r['subject_name'],
                    'section_name' => $r['section_name'],
                    'students' => [],
                ];
            }
            $groups[$key]['students'][] = $r;
        }

        // Order: grade → section → subject, so classes of the same
        // section sit together under one section heading.
        uasort($groups, function ($a, $b) {
            return [$a['grade_name'], $a['section_name'], $a['subject_name']]
                <=> [$b['grade_name'], $b['section_name'], $b['subject_name']];
        });
        $groups = array_values($groups);

        $totalStudents = count(array_unique(array_column($rows, 'student_id')));

        $filterLabel = 'All Classes';
        if ($subjectId && !empty($groups)) {
            $g = $groups[0];
            $filterLabel = $g['grade_name'] . ' · ' . $g['subject_name'] . ' · ' . $g['section_name'];
        }

        extract([
            'classes' => $classes,
            'classFilter' => $classFilter,
            'groups' => $groups,
            'totalStudents' => $totalStudents,
            'filterLabel' => $filterLabel,
        ]);

        require "../teacher_folder/teacher_reports.php";
    }

    // ============================================================
    // REPORTS — "View Detail" drill-down (JSON)
    // Route: ?url=teacher_report_detail&student_id=&subject_id=&section_id=
    // ============================================================
    public function teacher_report_detail()
    {
        header('Content-Type: application/json');

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $teacherModel = new Teacher();

        $teacher_id = $_SESSION['teacher_id'] ?? 0;
        if (!$teacher_id) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacher_id = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacher_id;
        }

        $studentId = (int) ($_GET['student_id'] ?? 0);
        $subjectId = (int) ($_GET['subject_id'] ?? 0);
        $sectionId = (int) ($_GET['section_id'] ?? 0);

        // Teacher may only open students of a class they actually handle
        $allowed = false;
        foreach ($teacherModel->getTeacherSubjectsForReports((int) $teacher_id) as $c) {
            if ((int) $c['subject_id'] === $subjectId && (int) $c['section_id'] === $sectionId) {
                $allowed = true;
                break;
            }
        }

        if (!$studentId || !$allowed) {
            echo json_encode(['success' => false, 'message' => 'You can only view students in your own classes.']);
            exit;
        }

        $rows = $teacherModel->getStudentProgressDetail($studentId, $subjectId, (int) $teacher_id, $sectionId);

        echo json_encode(['success' => true, 'rows' => $rows]);
        exit;
    }

    // ✅ ADD THIS NEW METHOD — called when student clicks Finish
    public function finish_module()
    {
        header('Content-Type: application/json');

        $studentId = $_SESSION['student_id'] ?? 0;
        if (!$studentId && !empty($_SESSION['user_id'])) {
            $subjectModel = new subjects();
            $studentRow = $subjectModel->getStudentByUserId($_SESSION['user_id']);
            if ($studentRow) {
                $studentId = (int) $studentRow['id'];
                $_SESSION['student_id'] = $studentId;
            }
        }

        $moduleId = (int) ($_POST['module_id'] ?? 0);

        if (!$studentId || !$moduleId) {
            echo json_encode(['ok' => false, 'msg' => 'Missing student or module']);
            exit;
        }

        $studentModel = new Students();
        $studentModel->finishModule($moduleId, $studentId);

        echo json_encode(['ok' => true]);
        exit;
    }

    // ── PROFILE PHOTO (AJAX) — action = upload | remove ──
    public function update_profile_image()
    {
        header('Content-Type: application/json');

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if (!$userId || ($_SESSION['role'] ?? '') !== 'student') {
            echo json_encode(['ok' => false, 'msg' => 'Please log in again.']);
            exit;
        }

        $model = new Students();
        $model->ensureProfileSchema();

        $publicBase = '/learning_management/uploads/profiles/';
        $dir = dirname(__DIR__, 2) . '/uploads/profiles/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        // delete the old file (only if it lives in our profiles folder)
        $deleteOld = function () use ($model, $userId, $publicBase, $dir) {
            $p = $model->getStudentProfile($userId);
            $old = $p['profile_image'] ?? '';
            if ($old && strpos($old, $publicBase) === 0) {
                $file = $dir . basename($old);
                if (is_file($file)) {
                    @unlink($file);
                }
            }
        };

        $action = $_POST['action'] ?? 'upload';

        if ($action === 'remove') {
            $deleteOld();
            $model->setProfileImage($userId, null);
            echo json_encode(['ok' => true, 'url' => null]);
            exit;
        }

        // ── upload ──
        $f = $_FILES['profile_image'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['ok' => false, 'msg' => 'Please choose an image.']);
            exit;
        }
        if ($f['size'] > 3 * 1024 * 1024) {
            echo json_encode(['ok' => false, 'msg' => 'Image must be 3 MB or smaller.']);
            exit;
        }
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) || !@getimagesize($f['tmp_name'])) {
            echo json_encode(['ok' => false, 'msg' => 'Only JPG, PNG, GIF or WEBP images are allowed.']);
            exit;
        }

        $name = 'u' . $userId . '_' . uniqid() . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], $dir . $name)) {
            echo json_encode(['ok' => false, 'msg' => 'Upload failed. Please try again.']);
            exit;
        }

        $deleteOld();
        $url = $publicBase . $name;
        $model->setProfileImage($userId, $url);

        echo json_encode(['ok' => true, 'url' => $url]);
        exit;
    }

    // Pages only (not the JSON endpoints)
    private function requireSubjectEnabled(string $slug): void
    {
        $studentId = (int) ($_SESSION['student_id'] ?? 0);
        if (!$studentId && !empty($_SESSION['user_id'])) {
            $row = (new subjects())->getStudentByUserId($_SESSION['user_id']);
            if ($row) {
                $studentId = (int) $row['id'];
                $_SESSION['student_id'] = $studentId;
            }
        }
        $model = new Students();
        $subject = $slug !== '' ? $model->getSubjectBySlug($slug) : null;

        if (!$subject || !$model->isSubjectEnabledForStudent((int) $subject['id'], $studentId)) {
            header("Location: /learning_management/public/?url=all_subjects");
            exit;
        }
    }


    public function subject_activity()
    {
        $studentModel = new Students();

        $activityId = isset($_GET['activity']) ? (int) $_GET['activity'] : 0;
        $subject = isset($_GET['subject']) ? trim($_GET['subject']) : '';
        $studentId = $_SESSION['student_id'] ?? 0;

        if (!$studentId && !empty($_SESSION['user_id'])) {
            $subjectModel = new subjects();
            $studentRow = $subjectModel->getStudentByUserId($_SESSION['user_id']);
            if ($studentRow) {
                $studentId = (int) $studentRow['id'];
                $_SESSION['student_id'] = $studentId;
            }
        }

        $activity = $activityId ? $studentModel->getIMActivityById($activityId) : null;

        if (!$activity) {
            header("Location: /learning_management/public/?url=modules&subject=" . urlencode($subject));
            exit;
        }



        $lessonId = (int) $activity['lesson_id'];
        $moduleId = (int) $activity['module_id'];

        $questions = $studentModel->getIMActivityQuestions($activityId);
        $submission = $studentId ? $studentModel->getIMActivitySubmission($activityId, $studentId) : null;

        // ── Handle answer submission ───────────────────────────
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $studentId && !$submission) {
            $answers = [];
            foreach ($questions as $q) {
                $key = 'answer_' . $q['id'];
                if (isset($_POST[$key])) {
                    $answers[$q['id']] = trim($_POST[$key]);
                }
            }
            $studentModel->saveIMActivitySubmission($activityId, $studentId, json_encode($answers));
            $studentModel->markLessonVisited($lessonId, $studentId);
            $studentModel->updateModuleProgress($moduleId, $studentId);
            header("Location: /learning_management/public/?url=subject_activity&subject={$subject}&id={$moduleId}&activity={$activityId}");
            exit;
        }

        $module = $studentModel->getInteractiveModuleById($moduleId);
        $lessons = $module ? $studentModel->getIMLessonsWithCounts($moduleId) : [];
        $lesson = $studentModel->getIMLessonById($lessonId);

        // ── Build sidebar context: every activity/quiz across the whole module ──
        $allModuleActivities = [];
        $allModuleQuizzes = [];
        foreach ($lessons as $l) {
            foreach ($studentModel->getLessonActivities($l['id']) as $act) {
                $allModuleActivities[$act['id']] = [
                    'activity' => $act,
                    'questions' => $studentModel->getIMActivityQuestions($act['id']),
                    'submission' => $studentId ? $studentModel->getIMActivitySubmission($act['id'], $studentId) : null,
                ];
            }
            foreach ($studentModel->getLessonQuizzes($l['id']) as $qz) {
                $allModuleQuizzes[$qz['id']] = [
                    'quiz' => $qz,
                    'questions' => $studentModel->getIMQuizQuestions($qz['id']),
                    'result' => $studentId ? $studentModel->getIMQuizResult($qz['id'], $studentId) : null,
                ];
            }
        }

        $lessonCompletion = [];
        $totalLessons = count($lessons);
        $completedCount = 0;
        foreach ($lessons as $l) {
            $done = $studentId ? $studentModel->isLessonCompleted($l['id'], $studentId) : false;
            $lessonCompletion[$l['id']] = $done;
            if ($done)
                $completedCount++;
        }

        $currentActivityId = $activityId;
        $isSubmitted = ($submission !== null);

        $studentName = $_SESSION['student_name'] ?? null;
        $studentLrn = $_SESSION['student_lrn'] ?? null;

        require "../app/view/subject_activity.php";
    }

    // ── SUBJECT LESSONS ────────────────────────────────────────
    // ?url=subject_lessons&subject=philosophy&id=1&lesson=7
    // public function subject_lessons()
    // {
    //     $studentModel = new Students();

    //     $moduleId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
    //     $subject = isset($_GET['subject']) ? trim($_GET['subject']) : '';
    //     $lessonId = isset($_GET['lesson']) ? (int) $_GET['lesson'] : 0;
    //     $studentId = $_SESSION['student_id'] ?? 0;

    //     // Module + all lessons with counts
    //     $module = $moduleId ? $studentModel->getInteractiveModuleById($moduleId) : null;
    //     $lessons = $module ? $studentModel->getIMLessonsWithCounts($moduleId) : [];

    //     // Default to first lesson
    //     if (!$lessonId && !empty($lessons)) {
    //         $lessonId = $lessons[0]['id'];
    //     }

    //     // Active lesson content
    //     $lesson = $lessonId ? $studentModel->getIMLessonById($lessonId) : null;
    //     $images = $lessonId ? $studentModel->getLessonImages($lessonId) : [];
    //     $videos = $lessonId ? $studentModel->getLessonVideos($lessonId) : [];
    //     $flashcards = $lessonId ? $studentModel->getLessonFlashcards($lessonId) : [];
    //     $activities = $lessonId ? $studentModel->getLessonActivities($lessonId) : [];
    //     $quizzes = $lessonId ? $studentModel->getLessonQuizzes($lessonId) : [];

    //     // Per-activity: questions + submission
    //     $activityData = [];
    //     foreach ($activities as $act) {
    //         $activityData[$act['id']] = [
    //             'activity' => $act,
    //             'questions' => $studentModel->getIMActivityQuestions($act['id']),
    //             'submission' => $studentId
    //                 ? $studentModel->getIMActivitySubmission($act['id'], $studentId)
    //                 : null,
    //         ];
    //     }

    //     // Per-quiz: questions + result
    //     $quizData = [];
    //     foreach ($quizzes as $qz) {
    //         $quizData[$qz['id']] = [
    //             'quiz' => $qz,
    //             'questions' => $studentModel->getIMQuizQuestions($qz['id']),
    //             'result' => $studentId
    //                 ? $studentModel->getIMQuizResult($qz['id'], $studentId)
    //                 : null,
    //         ];
    //     }

    //     // Completion status per lesson for sidebar checkmarks
    //     $lessonCompletion = [];
    //     $totalLessons = count($lessons);
    //     $completedCount = 0;

    //     foreach ($lessons as $l) {
    //         $done = $studentId ? $studentModel->isLessonCompleted($l['id'], $studentId) : false;
    //         $lessonCompletion[$l['id']] = $done;
    //         if ($done)
    //             $completedCount++;
    //     }

    //     // ── ADD THESE LINES ──────────────────────────────────────
    //     $currentIndex = 0;
    //     $prevLessonId = null;
    //     $nextLessonId = null;
    //     foreach ($lessons as $i => $l) {
    //         if ($l['id'] == $lessonId) {
    //             $currentIndex = $i + 1;
    //             $prevLessonId = $lessons[$i - 1]['id'] ?? null;
    //             $nextLessonId = $lessons[$i + 1]['id'] ?? null;
    //             break;
    //         }
    //     }
    //     // ─────────────────────────────────────────────────────────

    //     // Also get student name for sidebar display
    //     $studentName = $_SESSION['student_name'] ?? null;
    //     $studentLrn = $_SESSION['student_lrn'] ?? null;

    //     require "../app/view/subject_lessons.php";
    // }

    // ── SAVE LESSON ANSWERS (AJAX — called on Next/Finish) ────
    // Saves activity answers + quiz results for a lesson from POST data
    // Returns JSON: {"ok":true}
    public function save_lesson_answers()
    {
        header('Content-Type: application/json');
        $studentId = $_SESSION['student_id'] ?? 0;
        if (!$studentId) {
            echo json_encode(['ok' => false, 'msg' => 'not logged in']);
            exit;
        }

        $studentModel = new Students();
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) {
            echo json_encode(['ok' => false, 'msg' => 'no data']);
            exit;
        }

        if (!empty($data['activities'])) {
            foreach ($data['activities'] as $actId => $answers) {
                $actId = (int) $actId;
                if (!$actId)
                    continue;
                $existing = $studentModel->getIMActivitySubmission($actId, $studentId);
                if (!$existing) {
                    $studentModel->saveIMActivitySubmission($actId, $studentId, json_encode($answers));
                    $actInfo = $studentModel->getIMActivityById($actId);
                    if ($actInfo) {
                        $studentModel->logActivity($studentId, 'activity_completed', $actInfo['title'], $actInfo['subject_name']);
                    }
                }
            }
        }

        if (!empty($data['quizzes'])) {
            $quizLessonId = (int) ($data['lesson_id'] ?? 0);
            foreach ($data['quizzes'] as $qzId => $info) {
                $qzId = (int) $qzId;
                $answers = $info['answers'] ?? [];
                if (!$qzId || empty($answers))
                    continue;

                if (!$studentModel->getIMQuizResult($qzId, $studentId)) {
                    $studentModel->saveIMQuizResult($qzId, $studentId, $answers, $quizLessonId);

                    $quizInfo = $studentModel->getIMQuizById($qzId);
                    $studentModel->logActivity(
                        $studentId,
                        'quiz_completed',
                        $quizInfo['title'] ?? 'Quiz',
                        $quizInfo['subject_name'] ?? null
                    );
                }
            }
        }

        $lessonId = (int) ($data['lesson_id'] ?? 0);
        if ($lessonId) {
            $studentModel->markLessonVisited($lessonId, $studentId);
        }

        $moduleId = 0;
        if ($lessonId) {
            $lessonRow = $studentModel->getIMLessonById($lessonId);
            if ($lessonRow) {
                $moduleId = (int) $lessonRow['module_id'];
                $studentModel->updateModuleProgress($moduleId, $studentId);
            }
        }

        $completedCount = 0;
        $totalLessons = 0;
        if ($lessonId) {
            $lesson = $studentModel->getIMLessonById($lessonId);
            if ($lesson) {
                $moduleId = (int) $lesson['module_id'];
                $allLessons = $studentModel->getIMLessons($moduleId);
                $totalLessons = count($allLessons);
                foreach ($allLessons as $l) {
                    if ($studentModel->isLessonCompleted($l['id'], $studentId)) {
                        $completedCount++;
                    }
                }
            }
        }

        echo json_encode([
            'ok' => true,
            'completed_count' => $completedCount,
            'total_lessons' => $totalLessons,
        ]);
        exit;
    }

    public function mark_flashcards_viewed()
    {
        header('Content-Type: application/json');
        $studentId = $_SESSION['student_id'] ?? 0;
        $lessonId = (int) ($_POST['lesson_id'] ?? 0);

        if ($studentId && $lessonId) {
            $studentModel = new Students();
            $lesson = $studentModel->getIMLessonById($lessonId);
            if ($lesson) {
                $studentModel->logActivity(
                    $studentId,
                    'flashcards_viewed',
                    $lesson['title'] . ' — Flashcards',
                    $lesson['subject_name'],
                    15
                );
            }
            echo json_encode(['ok' => true]);
        } else {
            echo json_encode(['ok' => false]);
        }
        exit;
    }

    public function submit_activity()
    {
        header('Content-Type: application/json');

        $studentId = $_SESSION['student_id'] ?? 0;
        if (!$studentId && !empty($_SESSION['user_id'])) {
            $subjectModel = new subjects();
            $studentRow = $subjectModel->getStudentByUserId($_SESSION['user_id']);
            if ($studentRow) {
                $studentId = (int) $studentRow['id'];
                $_SESSION['student_id'] = $studentId;
            }
        }

        if (!$studentId) {
            echo json_encode(['ok' => false, 'msg' => 'not logged in']);
            exit;
        }

        $activityId = (int) ($_POST['activity_id'] ?? 0);
        $lessonId = (int) ($_POST['lesson_id'] ?? 0);

        if (!$activityId) {
            echo json_encode(['ok' => false, 'msg' => 'no activity_id']);
            exit;
        }

        $studentModel = new Students();

        $existing = $studentModel->getIMActivitySubmission($activityId, $studentId);
        if (!$existing) {
            $answers = $_POST['answers'] ?? [];
            $studentModel->saveIMActivitySubmission($activityId, $studentId, json_encode($answers));

            // ✅ NEW — update progress right here, don't depend on save_lesson_answers()
            $actInfo = $studentModel->getIMActivityById($activityId);
            if ($actInfo) {
                $studentModel->logActivity($studentId, 'activity_completed', $actInfo['title'], $actInfo['subject_name']);
            }

            if ($lessonId) {
                $studentModel->markLessonVisited($lessonId, $studentId);
                $lessonRow = $studentModel->getIMLessonById($lessonId);
                if ($lessonRow) {
                    $studentModel->updateModuleProgress((int) $lessonRow['module_id'], $studentId);
                }
            }
        }

        echo json_encode(['ok' => true]);
        exit;
    }

    // ── MARK SUBJECT STARTED (AJAX) ────────────────────────────
    public function mark_subject_started()
    {
        header('Content-Type: application/json');

        // Get student_id — try session first, then look up from user_id
        $studentId = $_SESSION['student_id'] ?? 0;
        if (!$studentId && !empty($_SESSION['user_id'])) {
            $subjectModel = new subjects();
            $studentRow = $subjectModel->getStudentByUserId($_SESSION['user_id']);
            if ($studentRow) {
                $studentId = (int) $studentRow['id'];
                $_SESSION['student_id'] = $studentId;
            }
        }

        $slug = trim($_POST['slug'] ?? '');
        if ($studentId && $slug) {
            $studentModel = new Students();
            $studentModel->markSubjectStarted($slug, $studentId);
            echo json_encode(['ok' => true, 'student_id' => $studentId, 'slug' => $slug]);
        } else {
            echo json_encode([
                'ok' => false,
                'student_id' => $studentId,
                'slug' => $slug,
                'session' => [
                    'user_id' => $_SESSION['user_id'] ?? 'NOT SET',
                    'student_id' => $_SESSION['student_id'] ?? 'NOT SET',
                    'grade' => $_SESSION['grade_level'] ?? 'NOT SET',
                ]
            ]);
        }
        exit;
    }

    // ── MARK LESSON VISITED (AJAX) ─────────────────────────────
    // Called by JS when student navigates away from a lesson
    // Returns JSON: {"ok":true}
    public function mark_lesson_visited()
    {
        header('Content-Type: application/json');
        $studentId = $_SESSION['student_id'] ?? 0;
        $lessonId = (int) ($_POST['lesson_id'] ?? 0);

        if ($studentId && $lessonId) {
            $studentModel = new Students();
            $studentModel->markLessonVisited($lessonId, $studentId);
            echo json_encode(['ok' => true]);
        } else {
            echo json_encode(['ok' => false]);
        }
        exit;
    }

    // ── SAVE LESSON ACTIVITY ───────────────────────────────────
    public function save_lesson_activity()
    {
        $studentModel = new Students();
        $studentId = $_SESSION['student_id'] ?? 0;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $studentId) {
            $activityId = (int) ($_POST['activity_id'] ?? 0);
            $existing = $studentModel->getIMActivitySubmission($activityId, $studentId);
            if (!$existing && $activityId) {
                $answers = [];
                foreach ($_POST as $key => $val) {
                    if (strpos($key, 'answer_') === 0) {
                        $answers[str_replace('answer_', '', $key)] = trim($val);
                    }
                }
                $studentModel->saveIMActivitySubmission($activityId, $studentId, json_encode($answers));
            }
        }

        $moduleId = (int) ($_POST['module_id'] ?? 0);
        $lessonId = (int) ($_POST['lesson_id'] ?? 0);
        $subject = $_POST['subject'] ?? '';
        header("Location: /learning_management/public/?url=subject_lessons&subject={$subject}&id={$moduleId}&lesson={$lessonId}");
        exit;
    }

    // ── SAVE LESSON QUIZ ───────────────────────────────────────
    public function save_lesson_quiz()
    {
        $studentModel = new Students();
        $studentId = $_SESSION['student_id'] ?? 0;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $studentId) {
            $quizId = (int) ($_POST['quiz_id'] ?? 0);
            $passingScore = (int) ($_POST['passing_score'] ?? 75);
            $existing = $studentModel->getIMQuizResult($quizId, $studentId);

            if (!$existing && $quizId) {
                $answers = [];
                foreach ($studentModel->getIMQuizQuestions($quizId) as $q) {
                    $answers[$q['id']] = $_POST['answer_' . $q['id']] ?? '';
                }
                $studentModel->saveIMQuizResult($quizId, $studentId, $answers, $lessonId ?? null);
            }
        }

        $moduleId = (int) ($_POST['module_id'] ?? 0);
        $lessonId = (int) ($_POST['lesson_id'] ?? 0);
        $subject = $_POST['subject'] ?? '';
        header("Location: /learning_management/public/?url=subject_lessons&subject={$subject}&id={$moduleId}&lesson={$lessonId}");
        exit;
    }

    // ── MODULE DETAIL ──────────────────────────────────────────
    public function module_detail()
    {
        $studentModel = new Students();
        $moduleId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $subject = isset($_GET['subject']) ? trim($_GET['subject']) : '';
        $studentId = $_SESSION['student_id'] ?? 0;

        $module = $moduleId ? $studentModel->getInteractiveModuleById($moduleId) : null;
        $lessons = $module ? $studentModel->getIMLessons($moduleId) : [];
        $flashcards = $module ? $studentModel->getIMFlashcards($moduleId) : [];
        $activity = $module ? $studentModel->getIMActivity($moduleId) : null;
        $quiz = $module ? $studentModel->getIMQuiz($moduleId) : null;
        $activityDone = ($activity && $studentId) ? $studentModel->getIMActivitySubmission($activity['id'], $studentId) : null;
        $quizDone = ($quiz && $studentId) ? $studentModel->getIMQuizResult($quiz['id'], $studentId) : null;
        $activityQuestions = $activity ? $studentModel->getIMActivityQuestions($activity['id']) : [];
        $quizQuestions = $quiz ? $studentModel->getIMQuizQuestions($quiz['id']) : [];

        require "../app/view/subject_lessons.php";
    }

    // ── LESSON VIEW ────────────────────────────────────────────
    public function lesson_view()
    {
        $studentModel = new Students();
        $lessonId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $lesson = $lessonId ? $studentModel->getIMLessonById($lessonId) : null;
        $pdfs = $lesson ? $studentModel->getIMLessonPdfs($lessonId) : [];
        $adjacent = $lesson
            ? $studentModel->getAdjacentIMLessons($lessonId, $lesson['module_id'])
            : ['prev' => null, 'next' => null];
        require "../app/view/lesson_view.php";
    }

    // ── SAVE ACTIVITY (module-level) ───────────────────────────
    public function save_activity()
    {
        $studentModel = new Students();
        $studentId = $_SESSION['student_id'] ?? 0;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $studentId) {
            $activityId = (int) ($_POST['activity_id'] ?? 0);
            $existing = $studentModel->getIMActivitySubmission($activityId, $studentId);
            if (!$existing && $activityId) {
                $answers = [];
                foreach ($_POST as $key => $val) {
                    if (strpos($key, 'answer_') === 0) {
                        $answers[str_replace('answer_', '', $key)] = trim($val);
                    }
                }
                $studentModel->saveIMActivitySubmission($activityId, $studentId, json_encode($answers));
            }
        }
        $moduleId = (int) ($_POST['module_id'] ?? 0);
        $subject = $_POST['subject'] ?? '';
        header("Location: /learning_management/public/?url=module_detail&subject={$subject}&id={$moduleId}&tab=activity");
        exit;
    }

    // ── SAVE QUIZ (module-level) ───────────────────────────────
    public function save_quiz()
    {
        $studentModel = new Students();
        $studentId = $_SESSION['student_id'] ?? 0;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && $studentId) {
            $quizId = (int) ($_POST['quiz_id'] ?? 0);
            $passingScore = (int) ($_POST['passing_score'] ?? 75);
            $existing = $studentModel->getIMQuizResult($quizId, $studentId);
            if (!$existing && $quizId) {
                $answers = [];
                foreach ($studentModel->getIMQuizQuestions($quizId) as $q) {
                    $answers[$q['id']] = $_POST['answer_' . $q['id']] ?? '';
                }
                $studentModel->saveIMQuizResult($quizId, $studentId, $answers, $lessonId ?? null);
            }
        }
        $moduleId = (int) ($_POST['module_id'] ?? 0);
        $subject = $_POST['subject'] ?? '';
        header("Location: /learning_management/public/?url=module_detail&subject={$subject}&id={$moduleId}&tab=quiz");
        exit;
    }

    public function progress()
    {
        date_default_timezone_set('Asia/Manila');

        $studentId = $_SESSION['student_id'] ?? 0;
        if (!$studentId && !empty($_SESSION['user_id'])) {
            $subjectModel = new subjects();
            $studentRow = $subjectModel->getStudentByUserId($_SESSION['user_id']);
            if ($studentRow) {
                $studentId = (int) $studentRow['id'];
                $_SESSION['student_id'] = $studentId;
            }
        }

        $studentModel = new Students();
        $enrolledSubjects = $this->getAccessibleEnrolledSubjects($studentId);
        $allowedCodes = array_column($enrolledSubjects, 'subject_code');

        $moduleTotalsBySubject = $studentId ? $studentModel->getModuleTotalsBySubject($studentId) : [];
        $moduleTotalsBySubject = array_intersect_key($moduleTotalsBySubject, array_flip($allowedCodes));
        $byAccess = fn($r) => in_array($r['subject_code'], $allowedCodes, true);

        // ── Top stat cards ──
        $modulesTaken = $studentModel->countModulesStartedForStudent($studentId);

        // ── Top stat cards ──
        $modulesTaken = $studentModel->countModulesStartedForStudent($studentId);
        $completeModules = $studentModel->countModulesFinishedForStudent($studentId);
        $quizzesTaken = $studentModel->countDistinctQuizzesTakenForStudent($studentId);
        $assignmentsCompletedCount = $studentModel->countCompletedAssignments($studentId);

        // ── Assignments section ──
        $pendingAssignments = array_values(array_filter($studentModel->getPendingAssignments($studentId), $byAccess));
        $missingAssignments = array_values(array_filter($studentModel->getMissingAssignments($studentId), $byAccess));
        $completedAssignments = array_values(array_filter($studentModel->getCompletedAssignments($studentId), $byAccess));
        $assignmentsTotalCount = count($pendingAssignments) + count($missingAssignments) + count($completedAssignments);

        // ── Quizzes section ──
        $quizProgress = array_values(array_filter($studentModel->getQuizProgressForStudent($studentId), $byAccess));

        // ── Modules section ──
        $moduleProgressList = array_values(array_filter($studentModel->getModuleProgressListForStudent($studentId), $byAccess));
        $totalModulesEnrolled = array_sum($moduleTotalsBySubject);
        $completeModules = count(array_filter($moduleProgressList, fn($m) => (int) $m['is_finished'] === 1));
        $modulesTaken = count($moduleProgressList);
        $quizzesTaken = count($quizProgress);
        $assignmentsCompletedCount = count($completedAssignments);

        $inProgressModulesCount = 0;
        foreach ($moduleProgressList as $m) {
            if (!$m['is_finished'] && (float) $m['completion_percentage'] > 0) {
                $inProgressModulesCount++;
            }
        }

        // ── Games section ──
        $dragDropProgress = $studentModel->getDragDropProgressForStudent($studentId);
        $arrangeStepsProgress = $studentModel->getArrangeStepsProgressForStudent($studentId);
        $connectPairsProgress = $studentModel->getConnectPairsProgressForStudent($studentId);

        $allGameRows = array_merge($dragDropProgress, $arrangeStepsProgress, $connectPairsProgress);
        $gameOverallPercentage = 0;
        if (!empty($allGameRows)) {
            $sum = array_sum(array_column($allGameRows, 'percentage'));
            $gameOverallPercentage = (int) round($sum / count($allGameRows));
        }

        // ── Charts ──
        $performanceBySubject = $studentModel->getQuizPerformanceBySubject($studentId);

        // ── BonBon study tips: lesson quiz + game scores, per lesson ──
        $lessonInsights = array_values(array_filter($studentModel->getLessonInsightsForStudent($studentId), $byAccess));

        require "../app/view/progress.php";
    }

    // Subjects the admin switched ON for this student's section (electives AND core).
// Also auto-enrolls, so assignments/modules/progress queries (which join
// tbl_student_enrollments) include them.
    private function getAccessibleEnrolledSubjects(int $studentId): array
    {
        if (!$studentId) {
            return [];
        }
        $subjectModel = new subjects();
        $studentRow = $subjectModel->getStudentByUserId((int) ($_SESSION['user_id'] ?? 0));
        if (!$studentRow) {
            return [];
        }
        $sectionId = (int) $studentRow['section_id'];
        $studentModel = new Students();
        $gradeLevelId = $studentModel->getSectionGradeLevelId($sectionId)
            ?: (int) ($studentRow['grade_level_id'] ?? 0);

        $enabledIds = $studentModel->getEnabledSubjectIdsForSectionDefaultOn($gradeLevelId, $sectionId);

        $studentModel = new Students();
        $rows = $studentModel->getSubjectsByIds($enabledIds);

        // Electives and Core are mutually exclusive:
        // if any elective is ON -> electives only; otherwise -> core only.
        $electives = array_values(array_filter($rows, fn($r) => (int) $r['is_core'] === 0));
        $core = array_values(array_filter($rows, fn($r) => (int) $r['is_core'] === 1));
        $list = $electives ?: $core;

        foreach ($list as &$sub) {
            $sub['section_id'] = $sectionId;
            if (!$subjectModel->isEnrolled($studentId, (int) $sub['id'])) {
                $subjectModel->enrollStudent($studentId, (int) $sub['id'], $sectionId);
            }
        }
        unset($sub);

        usort($list, fn($a, $b) => strcasecmp($a['subject_name'], $b['subject_name']));
        return $list;
    }

    // ── EXISTING METHODS ───────────────────────────────────────
    public function module_view()
    {
        $studentModel = new Students();
        $moduleId = isset($_GET['id']) ? (int) trim($_GET['id']) : 0;
        $subjectSlug = isset($_GET['subject']) ? trim($_GET['subject']) : '';
        $module = $studentModel->getModuleByIdAndSlug($moduleId, $subjectSlug, (int) ($_SESSION['student_id'] ?? 0));
        $attachments = $module ? $studentModel->getModuleMaterials($moduleId) : [];
        require_once "../app/view/module_view.php";
    }

    public function getUpcomingDeadlines($studentId, $days = 30, $limit = 10)
    {
        $stmt = $this->db->prepare("
        SELECT a.id, a.task, a.due_date, a.due_time, s.subject_code, s.subject_name
        FROM tbl_assignments a
        JOIN tbl_subjects s ON a.subject_id = s.id
        JOIN tbl_student_enrollments e ON e.subject_id = s.id AND e.student_id = ?
        WHERE a.id NOT IN (
            SELECT assignment_id FROM tbl_assignment_submissions WHERE student_id = ?
        )
        AND a.due_date IS NOT NULL
        AND a.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
        ORDER BY a.due_date ASC, a.due_time ASC
        LIMIT ?
    ");
        $stmt->bind_param("iiii", $studentId, $studentId, $days, $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function dashboardView()
    {
        date_default_timezone_set('Asia/Manila');

        $user_id = (int) ($_SESSION['user_id'] ?? 0);

        if (!$user_id) {
            header("Location: ?url=login");
            exit;
        }

        $studentModel = new Students();
        $studentId = $studentModel->getStudentIdByUserId($user_id);

        if ($studentId) {
            $_SESSION['student_id'] = $studentId;
            $gradeSection = $studentModel->getStudentGradeAndSection($studentId);
            if ($gradeSection) {
                $_SESSION['grade_level'] = $gradeSection['name'];
                $_SESSION['section'] = $gradeSection['section_name'];
            }
        }

        // Only subjects Subject Access switched ON (electives OR core). Also auto-enrolls.
        $accessible = $studentId ? $this->getAccessibleEnrolledSubjects((int) $studentId) : [];
        $allowedCodes = array_column($accessible, 'subject_code');
        $allowedNames = array_column($accessible, 'subject_name');
        $byAccess = fn($r) => in_array($r['subject_code'], $allowedCodes, true);

        $pendingAssignments = $studentId ? array_values(array_filter($studentModel->getPendingAssignments($studentId), $byAccess)) : [];
        $missingAssignments = $studentId ? array_values(array_filter($studentModel->getMissingAssignments($studentId), $byAccess)) : [];
        $completedAssignments = $studentId ? array_values(array_filter($studentModel->getCompletedAssignments($studentId), $byAccess)) : [];
        $upcomingDeadlines = $studentId ? array_values(array_filter($studentModel->getUpcomingDeadlines($studentId, 60), $byAccess)) : [];
        $announcements = $studentId ? array_values(array_filter($studentModel->getDashboardAnnouncements($studentId), $byAccess)) : [];
        $inProgressModules = $studentId ? array_values(array_filter($studentModel->getInProgressModulesForStudent($studentId), $byAccess)) : [];

        $recentActivities = $studentId ? array_values(array_filter(
            $studentModel->getRecentActivity($studentId, 50),
            fn($a) => empty($a['subject_name']) || in_array($a['subject_name'], $allowedNames, true)
        )) : [];
        $recentActivities = array_slice($recentActivities, 0, 15);

        $pendingCount = count($pendingAssignments);
        $enrolledCount = count($accessible);
        $completedCount = count($completedAssignments);

        $today = strtotime('today');
        $weekEnd = strtotime('+7 days', $today);
        $weekAgo = strtotime('-7 days', $today);

        $dueSoonCount = count(array_filter($pendingAssignments, function ($a) use ($today, $weekEnd) {
            $d = !empty($a['due_date']) ? strtotime($a['due_date']) : 0;
            return $d && $d >= $today && $d <= $weekEnd;
        }));
        $pendingDueThisWeek = $dueSoonCount;
        $completedThisWeek = count(array_filter(
            $completedAssignments,
            fn($a) => !empty($a['submitted_at']) && strtotime($a['submitted_at']) >= $weekAgo
        ));

        // Overall progress, counting only accessible subjects
        $moduleTotals = $studentId
            ? array_intersect_key($studentModel->getModuleTotalsBySubject($studentId), array_flip($allowedCodes))
            : [];
        $totalModules = array_sum($moduleTotals);
        $progressList = $studentId
            ? array_filter($studentModel->getModuleProgressListForStudent($studentId), $byAccess)
            : [];
        $modulePct = $totalModules > 0
            ? min(100, (int) round(array_sum(array_column($progressList, 'completion_percentage')) / $totalModules))
            : 0;

        $totalAssignments = count($pendingAssignments) + count($missingAssignments) + count($completedAssignments);
        $assignmentPct = $totalAssignments > 0 ? ($completedCount / $totalAssignments) * 100 : 0;

        if ($totalModules > 0 && $totalAssignments > 0) {
            $overallProgressPercent = (int) round(($assignmentPct + $modulePct) / 2);
        } elseif ($totalModules > 0) {
            $overallProgressPercent = $modulePct;
        } elseif ($totalAssignments > 0) {
            $overallProgressPercent = (int) round($assignmentPct);
        } else {
            $overallProgressPercent = 0;
        }
        $overallProgressDelta = $totalAssignments > 0 ? (int) round(($completedThisWeek / $totalAssignments) * 100) : 0;

        // ✅ NEW — attach "next up" lesson info, and the current topic, for each in-progress module
        foreach ($inProgressModules as &$ip) {
            $completed = (int) ($ip['completed_lessons'] ?? 0);

            // Next up = the lesson right after the last completed one
            $nextLesson = $studentModel->getLessonByPosition((int) $ip['id'], $completed);
            $rawNextTitle = $nextLesson['title'] ?? null;
            $ip['next_lesson_title'] = $rawNextTitle
                ? preg_replace('/^Lesson\s*\d+\s*:\s*/i', '', $rawNextTitle)
                : null;
            $ip['next_lesson_number'] = $completed + 1;

            // Current topic = the topic of the last completed lesson (or the
            // 1st lesson's topic if nothing is completed yet)
            $currentOffset = $completed > 0 ? $completed - 1 : 0;
            $currentLesson = $studentModel->getLessonByPosition((int) $ip['id'], $currentOffset);
            $ip['current_topic'] = $currentLesson['topic'] ?? null;
        }
        unset($ip);

        // Real school year + strand (instead of the hardcoded "CSS Batch 2026")
        $academicYear = $studentModel->getCurrentAcademicYear();
        $schoolYearLabel = $academicYear['label'] ?? '';
        $sectionName = trim((string) ($_SESSION['section'] ?? ''));
        $strandCode = $sectionName !== '' ? strtoupper(explode(' ', $sectionName)[0]) : '';

        require "../app/view/dashboard.php";
    }

    public function assignments_view()
    {
        date_default_timezone_set('Asia/Manila');

        $studentId = 0;
        if (!empty($_SESSION['student_id'])) {
            $studentId = (int) $_SESSION['student_id'];
        }
        if (!$studentId && !empty($_SESSION['user_id'])) {
            $subjectModel = new subjects();
            $studentRow = $subjectModel->getStudentByUserId((int) $_SESSION['user_id']);
            if ($studentRow) {
                $studentId = (int) $studentRow['id'];
                $_SESSION['student_id'] = $studentId;
            }
        }

        $studentModel = new Students();

        // Enrolls first, so the assignment queries below can see core subjects too
        $enrolledSubjects = $this->getAccessibleEnrolledSubjects($studentId);
        $allowedCodes = array_column($enrolledSubjects, 'subject_code');
        $byAccess = fn($a) => in_array($a['subject_code'], $allowedCodes, true);

        $pendingAssignments = $studentId ? array_values(array_filter($studentModel->getPendingAssignments($studentId), $byAccess)) : [];
        $missingAssignments = $studentId ? array_values(array_filter($studentModel->getMissingAssignments($studentId), $byAccess)) : [];
        $completedAssignments = $studentId ? array_values(array_filter($studentModel->getCompletedAssignments($studentId), $byAccess)) : [];

        // Only keep subjects that Subject Access has switched ON for the student's section

        $pendingCount = count($pendingAssignments);
        $missingCount = count($missingAssignments);
        $completedCount = count($completedAssignments);
        $gradedCount = 0;

        // ---- Tag every assignment with one status ----
        $allItems = [];

        foreach ($pendingAssignments as $item) {
            $daysLeft = !empty($item['due_date']) ? (int) ceil((strtotime($item['due_date']) - time()) / 86400) : null;
            $urgency = 'normal';
            if ($daysLeft !== null) {
                if ($daysLeft <= 1)
                    $urgency = 'urgent';
                elseif ($daysLeft <= 3)
                    $urgency = 'soon';
            }
            $allItems[] = array_merge($item, [
                'status' => 'pending',
                'urgency' => $urgency,
                'days_left' => $daysLeft,
                'points_earned' => null,
            ]);
        }

        foreach ($missingAssignments as $item) {
            $daysOverdue = null;
            $overdueLabel = null;

            if (!empty($item['due_date'])) {
                $dueDateObj = new DateTime($item['due_date']);
                $now = new DateTime();
                $interval = $now->diff($dueDateObj); // calendar-aware — respects real month lengths

                $daysOverdue = (int) $interval->days; // kept for anything else that still needs a raw day count

                $parts = [];
                if ($interval->y > 0) {
                    $parts[] = $interval->y . ' year' . ($interval->y === 1 ? '' : 's');
                }
                if ($interval->m > 0) {
                    $parts[] = $interval->m . ' month' . ($interval->m === 1 ? '' : 's');
                }
                // Only show days once we're below a month, or if nothing else applies
                if ($interval->d > 0 && $interval->y === 0) {
                    $parts[] = $interval->d . ' day' . ($interval->d === 1 ? '' : 's');
                }
                if (empty($parts)) {
                    $parts[] = 'less than a day';
                }

                $overdueLabel = implode(', ', $parts) . ' overdue';
            }

            $allItems[] = array_merge($item, [
                'status' => 'missing',
                'urgency' => 'urgent',
                'days_overdue' => $daysOverdue,
                'overdue_label' => $overdueLabel,   // ✅ NEW
                'points_earned' => null,
            ]);
        }

        foreach ($completedAssignments as $item) {
            $isGraded = isset($item['points_earned']) && $item['points_earned'] !== null;
            if ($isGraded)
                $gradedCount++;
            $allItems[] = array_merge($item, [
                'status' => $isGraded ? 'graded' : 'completed',
                'urgency' => 'normal',
            ]);
        }

        // ✅ ADD THIS — completed-but-not-yet-graded, separate from graded
        $submittedOnlyCount = $completedCount - $gradedCount;

        // ---- Group by subject ----
        $subjectGroups = [];
        foreach ($allItems as $item) {
            $code = $item['subject_code'] ?? 'general';
            if (!isset($subjectGroups[$code])) {
                $subjectGroups[$code] = [
                    'subject_code' => $code,
                    'subject_name' => $item['subject_name'] ?? $code,
                    'items' => [],
                ];
            }
            $subjectGroups[$code]['items'][] = $item;
        }

        foreach ($subjectGroups as &$grp) {
            usort($grp['items'], function ($a, $b) {
                $rank = ['missing' => 0, 'pending' => 1, 'completed' => 2, 'graded' => 2];
                $ra = $rank[$a['status']] ?? 3;
                $rb = $rank[$b['status']] ?? 3;
                if ($ra !== $rb)
                    return $ra <=> $rb;
                return strtotime($a['due_date'] ?? $a['submitted_at'] ?? 'now') <=> strtotime($b['due_date'] ?? $b['submitted_at'] ?? 'now');
            });

            $total = count($grp['items']);
            $done = 0;
            foreach ($grp['items'] as $it) {
                if (in_array($it['status'], ['completed', 'graded'], true))
                    $done++;
            }
            $grp['total'] = $total;
            $grp['done'] = $done;
            $grp['percentage'] = $total > 0 ? round(($done / $total) * 100) : 0;
        }
        unset($grp);

        // ---- Top stats ----
        $totalAssignments = count($allItems);
        $urgentCount = 0;
        $scoreSum = 0;
        $scoreCount = 0;
        $typeCounts = [];

        foreach ($allItems as $it) {
            if ($it['urgency'] === 'urgent' && in_array($it['status'], ['pending', 'missing'], true)) {
                $urgentCount++;
            }
            if ($it['status'] === 'graded' && (int) $it['total_points'] > 0) {
                $scoreSum += ($it['points_earned'] / $it['total_points']) * 100;
                $scoreCount++;
            }
            $slug = strtolower(str_replace(' ', '-', trim((string) ($it['type'] ?? ''))));
            if ($slug !== '')
                $typeCounts[$slug] = ($typeCounts[$slug] ?? 0) + 1;
        }
        $avgScore = $scoreCount > 0 ? round($scoreSum / $scoreCount, 1) : null;

        require "../app/view/assignments.php";
    }

    public function announcement_view()
    {
        $studentModel = new Students();
        $announcementId = isset($_GET['id']) ? (int) trim($_GET['id']) : 0;
        $subjectSlug = isset($_GET['subject']) ? trim($_GET['subject']) : '';
        $announcement = $studentModel->getAnnouncementByIdAndSlug($announcementId, $subjectSlug, (int) ($_SESSION['student_id'] ?? 0));
        require_once "../app/view/announcement_view.php";
    }

    public function classes()
    {
        $subjectModel = new subjects();
        $studentModel = new Students(); // add this
        $grade_level_id = ($_SESSION['grade_level'] == "Grade 11") ? 1 : 2;
        $user_id = $_SESSION['user_id'];
        $studentRow = $subjectModel->getStudentByUserId($user_id);
        if (!$studentRow)
            die("Student record not found. Please contact your administrator.");

        $student_id = $studentRow['id'];
        $section_id = $studentRow['section_id'];
        $_SESSION['student_id'] = $student_id;
        $_SESSION['section_id'] = $section_id;

        if (isset($_GET['enroll']) && isset($_GET['subject_id']) && isset($_GET['subject_slug'])) {
            $subject_id = (int) $_GET['subject_id'];
            $subject_slug = $_GET['subject_slug'];
            if (!$subjectModel->isEnrolled($student_id, $subject_id)) {
                $correct_section_id = $subjectModel->getSectionForSubject($student_id, $subject_id);
                $subjectModel->enrollStudent($student_id, $subject_id, $correct_section_id ?? $section_id);
            }
            header("Location: /learning_management/public/?url=subjects&subject=" . urlencode($subject_slug));
            exit();
        }

        $subjects = $subjectModel->getSubjectsByGradeLevel($grade_level_id);
        $enrolledSubjectIds = $subjectModel->getEnrolledSubjectIds($student_id);

        // Build a teacher map: subject_id => teacher data
        $teacherMap = [];
        foreach ($subjects as $subject) {
            $teacher = $studentModel->getTeacherBySubjectId((int) $subject['id']);
            $teacherMap[$subject['id']] = $teacher;
        }

        require "../app/view/classes.php";
    }

    public function module_all()
    {
        $subjectModel = new subjects();
        $grade_level_id = ($_SESSION['grade_level'] == "Grade 11") ? 1 : 2;
        $user_id = $_SESSION['user_id'];
        $studentRow = $subjectModel->getStudentByUserId($user_id);
        if (!$studentRow)
            die("Student record not found. Please contact your administrator.");

        $student_id = $studentRow['id'];
        $section_id = $studentRow['section_id'];
        $_SESSION['student_id'] = $student_id;
        $_SESSION['section_id'] = $section_id;

        if (isset($_GET['enroll']) && isset($_GET['subject_id']) && isset($_GET['subject_slug'])) {
            $subject_id = (int) $_GET['subject_id'];
            $subject_slug = $_GET['subject_slug'];
            if (!$subjectModel->isEnrolled($student_id, $subject_id)) {
                $correct_section_id = $subjectModel->getSectionForSubject($student_id, $subject_id);
                $subjectModel->enrollStudent($student_id, $subject_id, $correct_section_id ?? $section_id);
            }
            header("Location: /learning_management/public/?url=subjects&subject=" . urlencode($subject_slug));
            exit();
        }

        $subjects = $subjectModel->getSubjectsByGradeLevel($grade_level_id);
        $grade11Subjects = $subjectModel->getGrade11Subjects();
        $grade12Subjects = $subjectModel->getGrade12Subjects();
        $enrolledSubjectIds = $subjectModel->getEnrolledSubjectIds($student_id);
        $studentModel = new Students();
        $startedSlugs = $studentModel->getStartedSubjectSlugs($student_id);
        require "../app/view/module_all.php";
    }

    public function join_class()
    {
        ob_start(); // catch any stray output
        header('Content-Type: application/json');

        $studentId = $_SESSION['student_id'] ?? 0;
        if (!$studentId && !empty($_SESSION['user_id'])) {
            $subjectModel = new subjects();
            $studentRow = $subjectModel->getStudentByUserId($_SESSION['user_id']);
            if ($studentRow) {
                $studentId = (int) $studentRow['id'];
                $_SESSION['student_id'] = $studentId;
                $_SESSION['section_id'] = $studentRow['section_id'];
            }
        }

        if (!$studentId) {
            ob_end_clean();
            echo json_encode(['ok' => false, 'msg' => 'Not logged in.']);
            exit;
        }

        $code = trim($_POST['subject_code'] ?? '');
        if (!$code) {
            ob_end_clean();
            echo json_encode(['ok' => false, 'msg' => 'Please enter a class code.']);
            exit;
        }

        $subjectModel = new subjects();
        $subject = $subjectModel->getSubjectByCode($code);

        if (!$subject) {
            ob_end_clean();
            echo json_encode(['ok' => false, 'msg' => 'No class found with that code. Ask your teacher for the correct code.']);
            exit;
        }

        $subjectId = (int) $subject['id'];

        if ($subjectModel->isEnrolled($studentId, $subjectId)) {
            ob_end_clean();
            echo json_encode([
                'ok' => false,
                'already_enrolled' => true,
                'redirect_url' => '/learning_management/public/?url=subjects&subject=' . urlencode($subject['subject_code']),
            ]);
            exit;
        }

        $sectionId = (int) ($subject['section_id']
            ?? $subjectModel->getSectionForSubject($studentId, $subjectId)
            ?? ($_SESSION['section_id'] ?? 0));

        $subjectModel->enrollStudent($studentId, $subjectId, $sectionId);

        ob_end_clean();
        echo json_encode([
            'ok' => true,
            'subject_name' => $subject['subject_name'],
            'redirect_url' => '/learning_management/public/?url=subjects&subject=' . urlencode($subject['subject_code']),
        ]);
        exit;
    }

    public function start_retry()
    {
        header('Content-Type: application/json');

        $studentId = (int) ($_SESSION['student_id'] ?? 0);
        if (!$studentId && !empty($_SESSION['user_id'])) {
            $row = (new subjects())->getStudentByUserId($_SESSION['user_id']);
            if ($row) {
                $studentId = (int) $row['id'];
                $_SESSION['student_id'] = $studentId;
            }
        }
        if (!$studentId) {
            echo json_encode(['ok' => false, 'msg' => 'not logged in']);
            exit;
        }

        $lessonId = (int) ($_POST['lesson_id'] ?? 0);
        $kind = trim($_POST['kind'] ?? '');
        $key = trim($_POST['key'] ?? '');
        $m = new Students();

        if ($kind === 'quiz') {
            foreach ($m->getLessonQuizzes($lessonId) as $qz) {
                $res = $m->getIMQuizResult((int) $qz['id'], $studentId);
                if (!$res)
                    continue;
                $att = $m->attemptInfo($studentId, $lessonId, 'quiz', (string) $qz['id'], (int) ($qz['max_attempts'] ?? 0), true);
                if (!$att['can_retry']) {
                    echo json_encode(['ok' => false, 'msg' => 'You have used all your attempts.']);
                    exit;
                }
                $m->setRetryFlag($studentId, $lessonId, 'quiz', (string) $qz['id']);
            }
            echo json_encode(['ok' => true]);
            exit;
        }

        switch ($kind) {
            case 'dragdrop':
                $games = $m->getLessonDragDrops($lessonId);
                $prev = $m->getDragDropSubmission($lessonId, $key, $studentId);
                break;
            case 'arrange':
                $games = $m->getLessonArrangeStepsData($lessonId);
                $prev = $m->getArrangeStepsSubmission($lessonId, $key, $studentId);
                break;
            case 'connect':
                $games = $m->getLessonConnectPairsData($lessonId);
                $prev = $m->getConnectPairsSubmission($lessonId, $key, $studentId);
                break;
            default:
                echo json_encode(['ok' => false, 'msg' => 'unknown activity']);
                exit;
        }

        if (!isset($games[$key])) {
            echo json_encode(['ok' => false, 'msg' => 'activity not found']);
            exit;
        }

        $max = (int) ($games[$key]['game']['max_attempts'] ?? 0);
        $att = $m->attemptInfo($studentId, $lessonId, $kind, $key, $max, (bool) $prev);
        if ($prev && !$att['can_retry']) {
            echo json_encode(['ok' => false, 'msg' => "You've used all {$max} attempt(s)."]);
            exit;
        }
        if ($prev)
            $m->setRetryFlag($studentId, $lessonId, $kind, $key);

        echo json_encode(['ok' => true]);
        exit;
    }

    public function submit_dragdrop()
    {
        header('Content-Type: application/json');
        try {
            $studentId = $_SESSION['student_id'] ?? 0;
            if (!$studentId && !empty($_SESSION['user_id'])) {
                $row = (new subjects())->getStudentByUserId($_SESSION['user_id']);
                if ($row) {
                    $studentId = (int) $row['id'];
                    $_SESSION['student_id'] = $studentId;
                }
            }
            if (!$studentId) {
                echo json_encode(['ok' => false, 'msg' => 'not logged in']);
                exit;
            }
            $studentId = (int) $studentId;

            $lessonId = (int) ($_POST['lesson_id'] ?? 0);
            $gameTitle = trim($_POST['game_title'] ?? '');
            $answers = $_POST['answers'] ?? [];
            if (!$lessonId || !$gameTitle) {
                echo json_encode(['ok' => false, 'msg' => 'missing data']);
                exit;
            }

            $studentModel = new Students();
            $allGames = $studentModel->getLessonDragDrops($lessonId);
            $items = $allGames[$gameTitle]['items'] ?? [];
            if (!$items) {
                echo json_encode(['ok' => false, 'msg' => 'game not found']);
                exit;
            }

            // Time ran out → cards not placed are saved as wrong ('')
            if (!is_array($answers))
                $answers = [];
            foreach ($items as $it) {
                if (!isset($answers[$it['label']]))
                    $answers[$it['label']] = '';
            }

            $existing = $studentModel->getDragDropSubmission($lessonId, $gameTitle, $studentId);
            $max = $studentModel->getMaxAttempts($lessonId, 'drag_drop', $gameTitle);
            $att = $studentModel->attemptInfo($studentId, $lessonId, 'dragdrop', $gameTitle, $max, (bool) $existing);

            if (!$existing || $att['retrying']) {
                if (!$existing && $max > 0 && $att['used'] >= $max) {
                    echo json_encode(['ok' => false, 'msg' => "You've used all {$max} attempt(s)."]);
                    exit;
                }
                if ($existing)
                    $studentModel->clearPreviousAttempt('dragdrop', $lessonId, $gameTitle, $studentId);

                if (!$studentModel->saveDragDropSubmission($lessonId, $gameTitle, $studentId, $answers)) {
                    echo json_encode(['ok' => false, 'msg' => 'db insert failed']);
                    exit;
                }
                $studentModel->recordAttempt($studentId, $lessonId, 'dragdrop', $gameTitle);
                $studentModel->clearRetryFlag($studentId, $lessonId, 'dragdrop', $gameTitle);

                $studentModel->logActivity($studentId, 'dragdrop_completed', $gameTitle);
                $studentModel->markLessonVisited($lessonId, $studentId);
                $lessonRow = $studentModel->getIMLessonById($lessonId);
                if ($lessonRow)
                    $studentModel->updateModuleProgress((int) $lessonRow['module_id'], $studentId);
            }

            $final = $studentModel->getDragDropSubmission($lessonId, $gameTitle, $studentId);
            $finalAnswers = $final['answers'] ?? $answers;

            $correct = 0;
            foreach ($items as $it) {
                $given = $finalAnswers[$it['label']] ?? null;
                if ($given !== null && strcasecmp($given, $it['category']) === 0)
                    $correct++;
            }

            echo json_encode(['ok' => true, 'score' => $correct, 'total' => count($items)]);
            exit;
        } catch (\Throwable $e) {
            error_log('[submit_dragdrop] EXCEPTION: ' . $e->getMessage());
            echo json_encode(['ok' => false, 'msg' => 'server error: ' . $e->getMessage()]);
            exit;
        }
    }

    public function submit_arrange_steps()
    {
        header('Content-Type: application/json');
        try {
            $studentId = $_SESSION['student_id'] ?? 0;
            if (!$studentId && !empty($_SESSION['user_id'])) {
                $row = (new subjects())->getStudentByUserId($_SESSION['user_id']);
                if ($row) {
                    $studentId = (int) $row['id'];
                    $_SESSION['student_id'] = $studentId;
                }
            }
            if (!$studentId) {
                echo json_encode(['ok' => false, 'msg' => 'not logged in']);
                exit;
            }
            $studentId = (int) $studentId;

            $lessonId = (int) ($_POST['lesson_id'] ?? 0);
            $gameTitle = trim($_POST['game_title'] ?? '');
            $order = $_POST['order'] ?? [];
            if (!$lessonId || !$gameTitle || empty($order)) {
                echo json_encode(['ok' => false, 'msg' => 'missing data']);
                exit;
            }

            $studentModel = new Students();
            $existing = $studentModel->getArrangeStepsSubmission($lessonId, $gameTitle, $studentId);
            $max = $studentModel->getMaxAttempts($lessonId, 'arrange_steps', $gameTitle);
            $att = $studentModel->attemptInfo($studentId, $lessonId, 'arrange', $gameTitle, $max, (bool) $existing);

            if (!$existing || $att['retrying']) {
                if (!$existing && $max > 0 && $att['used'] >= $max) {
                    echo json_encode(['ok' => false, 'msg' => "You've used all {$max} attempt(s)."]);
                    exit;
                }
                if ($existing)
                    $studentModel->clearPreviousAttempt('arrange', $lessonId, $gameTitle, $studentId);

                if (!$studentModel->saveArrangeStepsSubmission($lessonId, $gameTitle, $studentId, $order)) {
                    echo json_encode(['ok' => false, 'msg' => 'db insert failed']);
                    exit;
                }
                $studentModel->recordAttempt($studentId, $lessonId, 'arrange', $gameTitle);
                $studentModel->clearRetryFlag($studentId, $lessonId, 'arrange', $gameTitle);

                $studentModel->logActivity($studentId, 'arrange_steps_completed', $gameTitle);
                $studentModel->markLessonVisited($lessonId, $studentId);
                $lessonRow = $studentModel->getIMLessonById($lessonId);
                if ($lessonRow)
                    $studentModel->updateModuleProgress((int) $lessonRow['module_id'], $studentId);
            }

            $finalResult = $studentModel->getArrangeStepsSubmission($lessonId, $gameTitle, $studentId);
            echo json_encode([
                'ok' => true,
                'score' => $finalResult['score'] ?? 0,
                'total' => $finalResult['total'] ?? count($order),
            ]);
            exit;
        } catch (\Throwable $e) {
            error_log('[submit_arrange_steps] EXCEPTION: ' . $e->getMessage());
            echo json_encode(['ok' => false, 'msg' => 'server error: ' . $e->getMessage()]);
            exit;
        }
    }

    public function submit_connect_pairs()
    {
        header('Content-Type: application/json');
        try {
            $studentId = $_SESSION['student_id'] ?? 0;
            if (!$studentId && !empty($_SESSION['user_id'])) {
                $row = (new subjects())->getStudentByUserId($_SESSION['user_id']);
                if ($row) {
                    $studentId = (int) $row['id'];
                    $_SESSION['student_id'] = $studentId;
                }
            }
            if (!$studentId) {
                echo json_encode(['ok' => false, 'msg' => 'not logged in']);
                exit;
            }
            $studentId = (int) $studentId;

            $lessonId = (int) ($_POST['lesson_id'] ?? 0);
            $gameTitle = trim($_POST['game_title'] ?? '');
            $answers = $_POST['answers'] ?? [];
            if (!$lessonId || !$gameTitle) {
                echo json_encode(['ok' => false, 'msg' => 'missing data']);
                exit;
            }

            $studentModel = new Students();
            $allGames = $studentModel->getLessonConnectPairsData($lessonId);
            $pairs = $allGames[$gameTitle]['pairs'] ?? [];
            if (!$pairs) {
                echo json_encode(['ok' => false, 'msg' => 'game not found']);
                exit;
            }

            if (!is_array($answers))
                $answers = [];
            foreach ($pairs as $p) {
                if (!isset($answers[$p['left']]))
                    $answers[$p['left']] = '';
            }

            $existing = $studentModel->getConnectPairsSubmission($lessonId, $gameTitle, $studentId);
            $max = $studentModel->getMaxAttempts($lessonId, 'connect_pairs', $gameTitle);
            $att = $studentModel->attemptInfo($studentId, $lessonId, 'connect', $gameTitle, $max, (bool) $existing);

            if (!$existing || $att['retrying']) {
                if (!$existing && $max > 0 && $att['used'] >= $max) {
                    echo json_encode(['ok' => false, 'msg' => "You've used all {$max} attempt(s)."]);
                    exit;
                }
                if ($existing)
                    $studentModel->clearPreviousAttempt('connect', $lessonId, $gameTitle, $studentId);

                if (!$studentModel->saveConnectPairsSubmission($lessonId, $gameTitle, $studentId, $answers)) {
                    echo json_encode(['ok' => false, 'msg' => 'db insert failed']);
                    exit;
                }
                $studentModel->recordAttempt($studentId, $lessonId, 'connect', $gameTitle);
                $studentModel->clearRetryFlag($studentId, $lessonId, 'connect', $gameTitle);

                $studentModel->logActivity($studentId, 'connect_pairs_completed', $gameTitle);
                $studentModel->markLessonVisited($lessonId, $studentId);
                $lessonRow = $studentModel->getIMLessonById($lessonId);
                if ($lessonRow)
                    $studentModel->updateModuleProgress((int) $lessonRow['module_id'], $studentId);
            }

            $final = $studentModel->getConnectPairsSubmission($lessonId, $gameTitle, $studentId);
            $finalAnswers = $final['answers'] ?? $answers;

            $correct = 0;
            foreach ($pairs as $p) {
                $given = $finalAnswers[$p['left']] ?? null;
                if ($given !== null && strcasecmp($given, $p['right']) === 0)
                    $correct++;
            }

            echo json_encode(['ok' => true, 'score' => $correct, 'total' => count($pairs)]);
            exit;
        } catch (\Throwable $e) {
            error_log('[submit_connect_pairs] EXCEPTION: ' . $e->getMessage());
            echo json_encode(['ok' => false, 'msg' => 'server error: ' . $e->getMessage()]);
            exit;
        }
    }

    public function submit_quiz()
    {
        header('Content-Type: application/json');
        try {
            $studentId = $_SESSION['student_id'] ?? 0;
            if (!$studentId && !empty($_SESSION['user_id'])) {
                $row = (new subjects())->getStudentByUserId($_SESSION['user_id']);
                if ($row) {
                    $studentId = (int) $row['id'];
                    $_SESSION['student_id'] = $studentId;
                }
            }
            if (!$studentId) {
                echo json_encode(['ok' => false, 'msg' => 'not logged in']);
                exit;
            }
            $studentId = (int) $studentId;

            $quizId = (int) ($_POST['quiz_id'] ?? 0);
            $lessonId = (int) ($_POST['lesson_id'] ?? 0);
            $answers = $_POST['answers'] ?? [];
            if (!$quizId) {
                echo json_encode(['ok' => false, 'msg' => 'missing quiz_id']);
                exit;
            }

            $studentModel = new Students();
            $quizInfo = $studentModel->getIMQuizById($quizId);
            $quizTitle = $quizInfo['title'] ?? 'Quiz';
            if (!$lessonId)
                $lessonId = (int) ($quizInfo['lesson_id'] ?? 0);

            $existing = $studentModel->getIMQuizResult($quizId, $studentId);
            $max = $studentModel->getMaxAttempts($lessonId, 'quiz', $quizTitle);
            $att = $studentModel->attemptInfo($studentId, $lessonId, 'quiz', (string) $quizId, $max, (bool) $existing);

            if (!$existing || $att['retrying']) {
                if (!$existing && $max > 0 && $att['used'] >= $max) {
                    echo json_encode(['ok' => false, 'msg' => "You've used all {$max} attempt(s)."]);
                    exit;
                }
                if ($existing)
                    $studentModel->clearPreviousAttempt('quiz', $lessonId, (string) $quizId, $studentId);

                if (!$studentModel->saveIMQuizResult($quizId, $studentId, $answers, $lessonId)) {
                    echo json_encode(['ok' => false, 'msg' => 'db insert failed']);
                    exit;
                }
                $studentModel->recordAttempt($studentId, $lessonId, 'quiz', (string) $quizId);
                $studentModel->clearRetryFlag($studentId, $lessonId, 'quiz', (string) $quizId);

                $studentModel->logActivity($studentId, 'quiz_completed', $quizTitle, $quizInfo['subject_name'] ?? null);

                if ($lessonId) {
                    $studentModel->markLessonVisited($lessonId, $studentId);
                    if (!empty($quizInfo['module_id'])) {
                        $studentModel->updateModuleProgress((int) $quizInfo['module_id'], $studentId);
                    }
                }
                $existing = $studentModel->getIMQuizResult($quizId, $studentId);
            }

            echo json_encode([
                'ok' => true,
                'score' => (int) ($existing['score'] ?? 0),
                'total' => (int) ($existing['total'] ?? 0),
                'passed' => (int) ($existing['passed'] ?? 0),
            ]);
            exit;
        } catch (\Throwable $e) {
            error_log('[submit_quiz] EXCEPTION: ' . $e->getMessage());
            echo json_encode(['ok' => false, 'msg' => 'server error: ' . $e->getMessage()]);
            exit;
        }
    }
}