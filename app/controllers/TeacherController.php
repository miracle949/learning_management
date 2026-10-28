<?php

// require_once __DIR__ . '../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require_once __DIR__ . '/../../vendor/autoload.php';

require_once "../app/models/User.php";
require_once "../app/models/Teacher.php";


class TeacherController
{
    private $user;

    public function __construct()
    {
        $this->user = new User();
    }

    public function index()
    {
        date_default_timezone_set('Asia/Manila');

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $user_id = $_SESSION['user_id'];
        $teacher_id = $this->user->getTeacherId($user_id);
        $teacherInfo = $this->user->getTeacherInfo($user_id);

        $teacherModel = new Teacher();

        $missingList = $teacherModel->getMissingClassworks($teacher_id, 100);

        // Store teacher_id in session for reuse
        $_SESSION['teacher_id'] = $teacher_id;

        $classes = $teacherModel->getTeacherClassesPerSection($teacher_id);
        $stats = $this->user->getTeacherStats($teacher_id);
        $totalStudents = $teacherModel->getEnrolledStudentsByTeacher($teacher_id);
        $submittedCount = $teacherModel->getTotalSubmittedAssignments($teacher_id);
        $totalSections = $teacherModel->getTotalSectionsByTeacher($teacher_id);
        $pendingCount = $teacherModel->countPendingSubmissions($teacher_id);
        $pendingList = $teacherModel->getPendingReviewSubmissions($teacher_id, 100);
        $upcomingList = $teacherModel->getUpcomingAssignments($teacher_id, 7, 50);
        $upcomingCount = count(array_unique(array_column($upcomingList, 'id')));
        $teacherAnnouncements = $teacherModel->getAnnouncementsByTeacher($teacher_id);
        $batchInfo = $teacherModel->getTeacherBatchInfo($teacher_id);

        extract([
            'teacherInfo' => $teacherInfo,
            'classes' => $classes,
            'stats' => $stats,
            'totalStudents' => $totalStudents,
            'submittedCount' => $submittedCount,
            'teacherAnnouncements' => $teacherAnnouncements,
            'totalSections' => $totalSections,
            'pendingCount' => $pendingCount,
            'pendingList' => $pendingList,
            'upcomingList' => $upcomingList,
            'upcomingCount' => $upcomingCount,
            'batchInfo' => $batchInfo,
            'missingList' => $missingList
        ]);

        require "../app/view/teacher.php";
    }

    // ============================================================
// PASSWORD REQUESTS
// ============================================================
    private function currentTeacherId(Teacher $teacherModel): int
    {
        $teacher_id = (int) ($_SESSION['teacher_id'] ?? 0);
        if (!$teacher_id) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacher_id = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacher_id;
        }
        return $teacher_id;
    }

    public function password_requests()
    {
        date_default_timezone_set('Asia/Manila');

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $teacherModel = new Teacher();
        $teacherModel->ensurePasswordResetSchema();
        $teacher_id = $this->currentTeacherId($teacherModel);

        $requests = $teacherModel->getPasswordResetRequests($teacher_id, true);
        $history = $teacherModel->getPasswordResetRequests($teacher_id, false, 20);
        $pendingCount = count($requests);

        extract([
            'requests' => $requests,
            'history' => $history,
            'pendingCount' => $pendingCount,
        ]);

        require "../teacher_folder/password_requests.php";
    }

    public function approve_password_reset()
    {
        header('Content-Type: application/json');

        if (
            !isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher'
            || $_SERVER['REQUEST_METHOD'] !== 'POST'
        ) {
            echo json_encode(['success' => false, 'message' => 'Please log in again.']);
            exit;
        }

        $teacherModel = new Teacher();
        $teacher_id = $this->currentTeacherId($teacherModel);
        $requestId = (int) ($_POST['request_id'] ?? 0);

        $result = $requestId
            ? $teacherModel->approvePasswordReset($requestId, $teacher_id, (int) $_SESSION['user_id'])
            : null;

        if (!$result) {
            echo json_encode(['success' => false, 'message' => 'This request is no longer available.']);
            exit;
        }

        echo json_encode([
            'success' => true,
            'student_name' => $result['student_name'],
            'lrn' => $result['lrn'],
            'temp_password' => $result['temp_password'],
        ]);
        exit;
    }

    public function reject_password_reset()
    {
        header('Content-Type: application/json');

        if (
            !isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher'
            || $_SERVER['REQUEST_METHOD'] !== 'POST'
        ) {
            echo json_encode(['success' => false, 'message' => 'Please log in again.']);
            exit;
        }

        $teacherModel = new Teacher();
        $teacher_id = $this->currentTeacherId($teacherModel);
        $requestId = (int) ($_POST['request_id'] ?? 0);

        $ok = $requestId
            && $teacherModel->rejectPasswordReset($requestId, $teacher_id, (int) $_SESSION['user_id']);

        echo json_encode($ok
            ? ['success' => true]
            : ['success' => false, 'message' => 'This request is no longer available.']);
        exit;
    }

    public function return_submission()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $teacherModel = new Teacher();

        $submissionId = (int) ($_POST['submission_id'] ?? 0);
        $assignmentId = (int) ($_POST['assignment_id'] ?? 0);
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $gradeId = (int) ($_POST['grade_id'] ?? 0);
        $sectionId = (int) ($_POST['section_id'] ?? 0);
        $studentIndex = (int) ($_POST['student_index'] ?? 0);
        $feedback = trim($_POST['feedback'] ?? '');
        $fromRecords = (($_POST['from'] ?? '') === 'records');

        $teacherId = $_SESSION['teacher_id'] ?? 0;
        if (!$teacherId) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacherId = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacherId;
        }

        $back = "/learning_management/public/?url=works&assignment_id={$assignmentId}"
            . "&subject_id={$subjectId}&grade_id={$gradeId}&section_id={$sectionId}"
            . ($fromRecords ? '&from=records' : '')
            . "&student_index={$studentIndex}";

        // Only the private comment is required. Any grade typed in the box is ignored here.
        if ($feedback === '') {
            $_SESSION['return_error'] = 'Please write a private comment before returning.';
            header("Location: {$back}");
            exit;
        }

        if ($submissionId) {
            $teacherModel->returnWithFeedback($submissionId, (int) $teacherId, $feedback);
            $teacherModel->refreshClassRecords($subjectId, $sectionId, (int) $teacherId);
        }

        $studentId = (int) ($_POST['student_id'] ?? 0);

        $back = "/learning_management/public/?url=works&assignment_id={$assignmentId}"
            . "&subject_id={$subjectId}&grade_id={$gradeId}&section_id={$sectionId}"
            . ($fromRecords ? '&from=records' : '')
            . "&student_id={$studentId}";

        header("Location: {$back}");
        exit;
    }

    // ============================================================
    // VIEW CLASS
    // ============================================================
    public function viewClass()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $subject_id = (int) ($_GET['id'] ?? 0);
        $grade_level_id = (int) ($_GET['grade_id'] ?? 0);
        $section_id = (int) ($_GET['section_id'] ?? 0);

        $teacherModel = new Teacher();

        $teacher_id = $_SESSION['teacher_id'] ?? 0;
        if (!$teacher_id) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacher_id = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacher_id;
        }

        // Admin > Subject Access: a class that is switched OFF can't be opened
        if (!$teacherModel->isClassVisibleToTeacher((int) $teacher_id, $subject_id, $section_id)) {
            header("Location: /learning_management/public/?url=classes_teacher");
            exit;
        }

        $classInfo = $teacherModel->getClassInfo($subject_id, $grade_level_id, $section_id);

        $cfModules = $teacherModel->getModules($subject_id, $teacher_id, $section_id);
        foreach ($cfModules as &$mod) {
            $mod['materials'] = $teacherModel->getMaterialsByModule($mod['id']);
        }
        unset($mod);

        $imModules = $teacherModel->getInteractiveModulesWithCount($subject_id, $teacher_id, $section_id);
        foreach ($imModules as &$im) {
            $im['lessons'] = $teacherModel->getLessonsByModule($im['id']);
        }
        unset($im);

        $studentCount = $teacherModel->getStudentCountBySection($subject_id, $section_id);

        $totalLessons = 0;
        foreach ($imModules as $im) {
            $totalLessons += (int) $im['lesson_count'];
        }

        $enrolledStudents = $teacherModel->getEnrolledStudentsBySection($subject_id, $section_id);

        // NEW — masterlist status for the People tab banner
        $masterlistStatus = $teacherModel->getMasterlistStatusForSection(
            $grade_level_id,
            $section_id,
            $subject_id
        );

        $userId = $_SESSION['user_id'];
        $notifications = $teacherModel->getTeacherNotifications($userId);
        $unreadCount = $teacherModel->countUnreadNotifications($userId);

        extract([
            'subject_id' => $subject_id,
            'grade_level_id' => $grade_level_id,
            'section_id' => $section_id,
            'classInfo' => $classInfo,
            'cfModules' => $cfModules,
            'imModules' => $imModules,
            'studentCount' => $studentCount,
            'totalLessons' => $totalLessons,
            'teacherModel' => $teacherModel,
            'enrolledStudents' => $enrolledStudents,
            'masterlistStatus' => $masterlistStatus,   // ADD THIS
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ]);

        require "../teacher_folder/records.php";
    }

    // NEW endpoint — mark notifications as read (called via AJAX when bell is opened)
    public function mark_notifications_read()
    {
        header('Content-Type: application/json');
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            echo json_encode(['success' => false]);
            exit;
        }
        $teacherModel = new Teacher();
        $teacherModel->markNotificationsRead($_SESSION['user_id']);
        echo json_encode(['success' => true]);
        exit;
    }

    // ============================================================
    // BULK ENROLLMENT — teacher uploads CSV roster (LRNs)
    // ============================================================
    public function bulk_enroll_students()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $teacherModel = new Teacher();
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $gradeLevelId = (int) ($_POST['grade_level_id'] ?? 0);
        $sectionId = (int) ($_POST['section_id'] ?? 0);

        $teacherId = $_SESSION['teacher_id'] ?? 0;
        if (!$teacherId) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacherId = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacherId;
        }

        $redirectBack = "/learning_management/public/?url=teacher_class"
            . "&id={$subjectId}&grade_id={$gradeLevelId}&section_id={$sectionId}";

        // Bulk enrollment is one-time per class: stop if students are already enrolled
        if ($teacherModel->getStudentCountBySection($subjectId, $sectionId) > 0) {
            $_SESSION['bulk_enroll_error'] = "This class already has enrolled students. Bulk enrollment can only be done once.";
            header("Location: {$redirectBack}#people");
            exit;
        }

        if (empty($_FILES['roster_csv']['tmp_name']) || $_FILES['roster_csv']['error'] !== UPLOAD_ERR_OK) {
            $_SESSION['bulk_enroll_error'] = "Please upload a valid CSV file.";
            header("Location: {$redirectBack}");
            exit;
        }

        // Parse CSV — accepts a header row containing "LRN" / "student_lrn",
        // or a plain single-column list of LRNs with no header.
        $lrns = [];
        if (($handle = fopen($_FILES['roster_csv']['tmp_name'], 'r')) !== false) {
            $rowIndex = 0;
            $lrnColIndex = 0;

            while (($row = fgetcsv($handle)) !== false) {
                $rowIndex++;
                if (empty($row))
                    continue;

                if ($rowIndex === 1) {
                    $headers = array_map('strtolower', array_map('trim', $row));
                    $headerMatch = array_search('lrn', $headers);
                    if ($headerMatch === false) {
                        $headerMatch = array_search('student_lrn', $headers);
                    }
                    if ($headerMatch !== false) {
                        $lrnColIndex = $headerMatch;
                        continue; // skip header row, don't treat it as data
                    }
                    // no header detected — fall through, first row is data
                }

                $value = trim($row[$lrnColIndex] ?? '');
                if ($value !== '' && preg_match('/^\d+$/', $value)) {
                    $lrns[] = $value;
                }
            }
            fclose($handle);
        }

        if (empty($lrns)) {
            $_SESSION['bulk_enroll_error'] = "No valid LRNs found in the uploaded file.";
            header("Location: {$redirectBack}");
            exit;
        }

        $result = $teacherModel->bulkEnrollByLRNs(
            $teacherId,
            $subjectId,
            $gradeLevelId,
            $sectionId,
            $lrns
        );

        // add the newly enrolled students to the Records grid
        $teacherModel->refreshClassRecords($subjectId, $sectionId, (int) $teacherId);

        $_SESSION['bulk_enroll_result'] = $result;
        header("Location: {$redirectBack}#people");
        exit;
    }

    // ============================================================
// DOWNLOAD MASTERLIST AS CSV — teacher can download then re-upload
// ============================================================
    public function download_masterlist_csv()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $gradeLevelId = (int) ($_GET['grade_level_id'] ?? 0);
        $sectionId = (int) ($_GET['section_id'] ?? 0);

        $teacherModel = new Teacher();

        $teacherId = (int) ($_SESSION['teacher_id'] ?? 0);
        if (!$teacherId) {
            $r = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacherId = (int) ($r['teacher_id'] ?? 0);
        }

        $allowed = false;
        foreach ($teacherModel->getTeacherClasses($teacherId) as $c) {
            if ((int) $c['grade_level_id'] === $gradeLevelId && (int) $c['section_id'] === $sectionId) {
                $allowed = true;
                break;
            }
        }
        if (!$allowed) {
            http_response_code(403);
            exit('You are not assigned to this section.');
        }

        $teacherModel = new Teacher();
        $students = $teacherModel->getMasterlistStudentsBySection($gradeLevelId, $sectionId);

        $filename = "masterlist_grade{$gradeLevelId}_section{$sectionId}.csv";

        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=\"{$filename}\"");

        $out = fopen('php://output', 'w');

        // Header row — matches what bulk_enroll_students() expects to parse back in
        fputcsv($out, ['LRN', 'Last Name', 'First Name']);

        foreach ($students as $s) {
            fputcsv($out, [
                $s['student_LRN'],
                $s['last_name'],
                $s['first_name'],
            ]);
        }

        fclose($out);
        exit;
    }

    private function classCtx(): array
    {
        $s = (int) ($_POST['subject_id'] ?? 0);
        $g = (int) ($_POST['grade_level_id'] ?? 0);
        $c = (int) ($_POST['section_id'] ?? 0);

        // POST arrived empty → read the class from the page the teacher came from
        if (!$s || !$c) {
            parse_str((string) (parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_QUERY) ?? ''), $q);
            $s = $s ?: (int) ($q['id'] ?? 0);
            $g = $g ?: (int) ($q['grade_id'] ?? 0);
            $c = $c ?: (int) ($q['section_id'] ?? 0);
        }
        return [$s, $g, $c];
    }

    // PHP empties $_POST/$_FILES when the upload is bigger than post_max_size
    private function uploadLimitHit(): bool
    {
        return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
            && empty($_POST) && empty($_FILES)
            && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
    }

    public function lessons()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }
        $subject_id = (int) ($_GET['id'] ?? 0);
        $grade_level_id = (int) ($_GET['grade_id'] ?? 0);
        $section_id = (int) ($_GET['section_id'] ?? 0);

        $teacherModel = new Teacher();
        $classInfo = $teacherModel->getClassInfo($subject_id, $grade_level_id, $section_id);

        extract([
            'subject_id' => $subject_id,
            'grade_level_id' => $grade_level_id,
            'section_id' => $section_id,
            'classInfo' => $classInfo,
        ]);

        require "../teacher_folder/lessons.php";
    }

    public function announce()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }
        $subject_id = (int) ($_GET['id'] ?? 0);
        $grade_level_id = (int) ($_GET['grade_id'] ?? 0);
        $section_id = (int) ($_GET['section_id'] ?? 0);
        header("Location: /learning_management/public/?url=teacher_class&id=$subject_id&grade_id=$grade_level_id&section_id=$section_id");
        exit;
    }

    public function save_announcement()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $teacherModel = new Teacher();
        $subject_id = (int) ($_POST['subject_id'] ?? 0);
        $grade_level_id = (int) ($_POST['grade_level_id'] ?? 0);
        $section_id = (int) ($_POST['section_id'] ?? 0);
        [$subject_id, $grade_level_id, $section_id] = $this->classCtx();

        $teacher_id = $_SESSION['teacher_id'] ?? 0;
        if (!$teacher_id) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacher_id = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacher_id;
        }

        $titles = $_POST['announcement_title'] ?? [];
        $messages = $_POST['announcement_message'] ?? [];

        foreach ($titles as $i => $title) {
            $title = trim($title);
            $message = trim($messages[$i] ?? '');
            if (!$title || !$message || !$subject_id || !$teacher_id)
                continue;
            $teacherModel->insertAnnouncement($subject_id, $section_id, $teacher_id, $title, $message);
            //                                              ↑ ADD THIS
        }

        $_SESSION['save_success'] = true;
        header("Location: /learning_management/public/?url=teacher_class&id={$subject_id}&grade_id={$grade_level_id}&section_id={$section_id}&saved=stream");
        exit;
    }

    public function save_assignment()
    {
        $allow_subs = $_POST['assignment_allow_submission'] ?? [];
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }
        $teacherModel = new Teacher();

        // $subject_id = (int) ($_POST['subject_id'] ?? 0);
        // $grade_level_id = (int) ($_POST['grade_level_id'] ?? 0);
        // $section_id = (int) ($_POST['section_id'] ?? 0);

        [$subject_id, $grade_level_id, $section_id] = $this->classCtx();

        $teacher_id = $_SESSION['teacher_id'] ?? 0;

        if ($this->uploadLimitHit()) {
            $_SESSION['create_error'] = 'Upload too large. The server limit is '
                . ini_get('post_max_size') . ' in total and ' . ini_get('upload_max_filesize') . ' per file.';
            header("Location: /learning_management/public/?url=teacher_class&id={$subject_id}&grade_id={$grade_level_id}&section_id={$section_id}");
            exit;
        }

        if (!$teacher_id) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacher_id = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacher_id;
        }

        $titles = $_POST['assignment_title'] ?? [];
        $descriptions = $_POST['assignment_description'] ?? [];
        $tasks = $_POST['assignment_task'] ?? [];
        $instructions = $_POST['assignment_instructions'] ?? [];
        $types = $_POST['assignment_type'] ?? [];
        $due_dates = $_POST['assignment_due_date'] ?? [];
        $due_times = $_POST['assignment_due_time'] ?? [];
        $points_arr = $_POST['assignment_points'] ?? [];
        $files = $_FILES['assignment_file'] ?? [];

        foreach ($titles as $i => $title) {
            if (empty(trim($title)))
                continue;

            // ── File upload (optional for Quiz/Exam) ──
            $fileName = $filePath = $fileType = null;
            if (!empty($files['tmp_name'][$i]) && $files['error'][$i] === UPLOAD_ERR_OK) {
                $originalName = basename($files['name'][$i]);
                $fileType = $files['type'][$i];
                $uploadDir = __DIR__ . '/../../uploads/assignments/';
                if (!is_dir($uploadDir))
                    mkdir($uploadDir, 0755, true);
                $uniqueName = uniqid() . '_' . $originalName;
                $destPath = $uploadDir . $uniqueName;
                if (move_uploaded_file($files['tmp_name'][$i], $destPath)) {
                    $fileName = $originalName;
                    $filePath = 'uploads/assignments/' . $uniqueName;
                }
            }

            $due_time = !empty($due_times[$i]) ? $due_times[$i] . ':00' : '23:59:00';
            $type = trim($types[$i] ?? 'Seatwork');

            // Quiz + Exam both carry multiple-choice questions
            $hasQuestions = in_array(strtolower($type), ['quiz', 'exam'], true);
            $questions = [];
            if ($hasQuestions) {
                foreach (($_POST['assignment_quiz'][$i] ?? []) as $q) {
                    $qText = trim($q['text'] ?? '');
                    if ($qText === '')
                        continue;
                    $correct = strtolower($q['correct'] ?? 'a');
                    $questions[] = [
                        'text' => $qText,
                        'choice_a' => trim($q['choice_a'] ?? ''),
                        'choice_b' => trim($q['choice_b'] ?? ''),
                        'choice_c' => trim($q['choice_c'] ?? ''),
                        'choice_d' => trim($q['choice_d'] ?? ''),
                        'correct' => in_array($correct, ['a', 'b', 'c', 'd'], true) ? $correct : 'a',
                    ];
                }
            }

            // 1 point per question for Quiz/Exam
            $points = ($hasQuestions && $questions)
                ? count($questions)
                : (int) ($points_arr[$i] ?? 100);

            $assignmentId = $teacherModel->insertAssignment(
                $subject_id,
                $section_id,
                $teacher_id,
                $type,
                trim($title),
                trim($descriptions[$i] ?? ''),
                trim($tasks[$i] ?? ''),
                trim($instructions[$i] ?? ''),
                trim($due_dates[$i] ?? '') ?: null,
                $due_time,
                $points,
                $fileName,
                $filePath,
                $fileType
            );

            // Quiz/Exam: teacher's switch decides. Other types: always allowed.
            if ($assignmentId) {
                $allowSub = $hasQuestions ? (int) ($allow_subs[$i] ?? 1) : 1;
                $teacherModel->setAssignmentAllowSubmission((int) $assignmentId, (int) $teacher_id, $allowSub);
            }

            if ($assignmentId && $questions) {
                foreach ($questions as $qIdx => $q) {
                    $teacherModel->insertAssignmentQuizQuestion(
                        $assignmentId,
                        $q['text'],
                        $q['choice_a'],
                        $q['choice_b'],
                        $q['choice_c'],
                        $q['choice_d'],
                        $q['correct'],
                        $qIdx
                    );
                }
            }
        }

        // keep the Records grid in sync with the new classwork
        $teacherModel->refreshClassRecords($subject_id, $section_id, (int) $teacher_id);

        $_SESSION['save_success'] = true;
        header("Location: /learning_management/public/?url=teacher_class&id={$subject_id}&grade_id={$grade_level_id}&section_id={$section_id}&saved=classwork");
        exit;
    }

    public function update_announcement()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $teacherModel = new Teacher();
        $id = (int) ($_POST['announcement_id'] ?? 0);
        $subject_id = (int) ($_POST['subject_id'] ?? 0);
        $grade_level_id = (int) ($_POST['grade_level_id'] ?? 0);
        $section_id = (int) ($_POST['section_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $body = trim($_POST['body'] ?? '');

        if ($id && $title && $body) {
            $teacherModel->updateAnnouncement($id, $_SESSION['user_id'], $title, $body);
        }

        header("Location: /learning_management/public/?url=teacher_class&id={$subject_id}&grade_id={$grade_level_id}&section_id={$section_id}&saved=stream");
        exit;
    }

    public function update_cf_module()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $teacherModel = new Teacher();
        $id = (int) ($_POST['module_id'] ?? 0);
        $subject_id = (int) ($_POST['subject_id'] ?? 0);
        $grade_level_id = (int) ($_POST['grade_level_id'] ?? 0);
        $section_id = (int) ($_POST['section_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $removeFile = !empty($_POST['remove_file']);

        $teacher_id = $_SESSION['teacher_id'] ?? 0;
        if (!$teacher_id) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacher_id = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacher_id;
        }

        $fileName = $filePath = $fileType = null;
        $fileSize = 0;

        if (!empty($_FILES['material_file']['tmp_name']) && $_FILES['material_file']['error'] === UPLOAD_ERR_OK) {
            $originalName = basename($_FILES['material_file']['name']);
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $uploadDir = dirname(__DIR__, 2) . '/uploads/modules/';
            if (!is_dir($uploadDir))
                mkdir($uploadDir, 0755, true);

            $uniqueName = uniqid() . '_' . $originalName;
            $destPath = $uploadDir . $uniqueName;

            if (move_uploaded_file($_FILES['material_file']['tmp_name'], $destPath)) {
                $fileName = $originalName;
                $filePath = 'uploads/modules/' . $uniqueName;
                $fileType = $ext;
                $fileSize = $_FILES['material_file']['size'] ?? 0;
            }
        }

        if ($id && $title) {
            $teacherModel->updateCFModule(
                $id,
                $teacher_id,
                $title,
                $description,
                $fileName,
                $filePath,
                $fileType,
                $fileSize,
                $removeFile
            );
        }

        header("Location: /learning_management/public/?url=teacher_class&id={$subject_id}&grade_id={$grade_level_id}&section_id={$section_id}&saved=stream");
        exit;
    }

    public function update_assignment_details()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $teacherModel = new Teacher();
        $id = (int) ($_POST['assignment_id'] ?? 0);
        $subject_id = (int) ($_POST['subject_id'] ?? 0);
        $grade_level_id = (int) ($_POST['grade_level_id'] ?? 0);
        $section_id = (int) ($_POST['section_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $task = trim($_POST['task'] ?? '');
        $instructions = trim($_POST['instructions'] ?? '');
        $type = trim($_POST['type'] ?? 'Seatwork');
        $due_date = trim($_POST['due_date'] ?? '') ?: null;
        $due_time = !empty($_POST['due_time']) ? $_POST['due_time'] . ':00' : '23:59:00';
        $points = (int) ($_POST['points'] ?? 100);
        $removeFile = !empty($_POST['remove_file']);

        $teacher_id = $_SESSION['teacher_id'] ?? 0;
        if (!$teacher_id) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacher_id = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacher_id;
        }

        $fileName = $filePath = $fileType = null;

        if (!empty($_FILES['assignment_edit_file']['tmp_name']) && $_FILES['assignment_edit_file']['error'] === UPLOAD_ERR_OK) {
            $originalName = basename($_FILES['assignment_edit_file']['name']);
            $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
            $uploadDir = dirname(__DIR__, 2) . '/uploads/assignments/';
            if (!is_dir($uploadDir))
                mkdir($uploadDir, 0755, true);

            $uniqueName = uniqid() . '_' . $originalName;
            $destPath = $uploadDir . $uniqueName;

            if (move_uploaded_file($_FILES['assignment_edit_file']['tmp_name'], $destPath)) {
                $fileName = $originalName;
                $filePath = 'uploads/assignments/' . $uniqueName;
                $fileType = $_FILES['assignment_edit_file']['type'] ?? $ext;
            }
        }

        // ── Quiz questions (edit) ──
        $isQuiz = in_array(strtolower($type), ['quiz', 'exam'], true);
        $quizQuestions = [];

        if ($isQuiz) {
            foreach (($_POST['quiz'] ?? []) as $q) {
                $text = trim($q['text'] ?? '');
                if ($text === '')
                    continue;
                $correct = strtolower($q['correct'] ?? 'a');
                $quizQuestions[] = [
                    'id' => (int) ($q['id'] ?? 0),
                    'text' => $text,
                    'choice_a' => trim($q['choice_a'] ?? ''),
                    'choice_b' => trim($q['choice_b'] ?? ''),
                    'choice_c' => trim($q['choice_c'] ?? ''),
                    'choice_d' => trim($q['choice_d'] ?? ''),
                    'correct' => in_array($correct, ['a', 'b', 'c', 'd'], true) ? $correct : 'a',
                ];
            }
            if ($quizQuestions) {
                $points = count($quizQuestions); // 1 point per question, same as Create
            }
        }

        if ($id && $title) {
            $teacherModel->updateAssignmentDetails(
                $id,
                $teacher_id,
                $title,
                $description,
                $task,
                $instructions,
                $type,
                $due_date,
                $due_time,
                $points,
                $fileName,
                $filePath,
                $fileType,
                $removeFile
            );

            $allowSub = $isQuiz ? (int) ($_POST['allow_submission'] ?? 1) : 1;
            $teacherModel->setAssignmentAllowSubmission($id, (int) $teacher_id, $allowSub);

            if ($isQuiz && $quizQuestions) {
                $teacherModel->syncAssignmentQuizQuestions($id, $teacher_id, $quizQuestions);
            } elseif (!$isQuiz) {
                // Type changed away from Quiz: remove its questions
                $teacherModel->syncAssignmentQuizQuestions($id, $teacher_id, []);
            }

            // title / type / points may have changed — refresh the Records grid
            $teacherModel->refreshClassRecords($subject_id, $section_id, (int) $teacher_id);
        }

        header("Location: /learning_management/public/?url=teacher_class&id={$subject_id}&grade_id={$grade_level_id}&section_id={$section_id}&saved=classwork");
        exit;
    }

    // ── PROFILE PHOTO (AJAX) — action = upload | remove ──
    public function update_profile_image()
    {
        header('Content-Type: application/json');

        $userId = (int) ($_SESSION['user_id'] ?? 0);
        if (!$userId || ($_SESSION['role'] ?? '') !== 'teacher') {
            echo json_encode(['ok' => false, 'msg' => 'Please log in again.']);
            exit;
        }

        $model = new Teacher();
        $model->ensureProfileSchema();

        $publicBase = '/learning_management/uploads/profiles/';
        $dir = dirname(__DIR__, 2) . '/uploads/profiles/';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        // delete the old file (only if it lives in our profiles folder)
        $deleteOld = function () use ($model, $userId, $publicBase, $dir) {
            $p = $model->getTeacherProfile($userId);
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

    public function class_records()
    {
        date_default_timezone_set('Asia/Manila');

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $subject_id = (int) ($_GET['id'] ?? 0);
        $grade_level_id = (int) ($_GET['grade_id'] ?? 0);
        $section_id = (int) ($_GET['section_id'] ?? 0);

        $teacherModel = new Teacher();

        $teacher_id = $_SESSION['teacher_id'] ?? 0;
        if (!$teacher_id) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacher_id = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacher_id;
        }

        // optional manual rebuild: ?url=class_records&...&refresh=1
        $teacherModel->refreshClassRecords($subject_id, $section_id, (int) $teacher_id);

        $classInfo = $teacherModel->getClassInfo($subject_id, $grade_level_id, $section_id);
        $records = $teacherModel->getClassRecords($subject_id, (int) $teacher_id, $section_id);

        extract([
            'subject_id' => $subject_id,
            'grade_level_id' => $grade_level_id,
            'section_id' => $section_id,
            'classInfo' => $classInfo,
            'students' => $records['students'],
            'assignments' => $records['assignments'],
            'scores' => $records['scores'],
        ]);

        require "../teacher_folder/class_records.php";
    }

    public function upload()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }
        $subject_id = (int) ($_GET['id'] ?? 0);
        $grade_level_id = (int) ($_GET['grade_id'] ?? 0);
        $section_id = (int) ($_GET['section_id'] ?? 0);
        header("Location: /learning_management/public/?url=lessons&id=$subject_id&grade_id=$grade_level_id&section_id=$section_id");
        exit;
    }

    // ============================================================
    // SEND INVITATION — teacher invites a student by email
    // ============================================================
    // public function send_invitation()
    // {
    //     if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    //         header("Location: ?url=login");
    //         exit;
    //     }

    //     $teacherModel = new Teacher();
    //     $teacherId = (int) ($_SESSION['teacher_id'] ?? 0);
    //     $subjectId = (int) ($_POST['subject_id'] ?? 0);
    //     $gradeLevelId = (int) ($_POST['grade_level_id'] ?? 0);
    //     $sectionId = (int) ($_POST['section_id'] ?? 0);
    //     $email = trim($_POST['student_email'] ?? '');

    //     $redirectBack = "/learning_management/public/?url=teacher_class"
    //         . "&id={$subjectId}&grade_id={$gradeLevelId}&section_id={$sectionId}#people";

    //     // Resolve teacher_id if not yet in session
    //     if (!$teacherId) {
    //         $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
    //         $teacherId = (int) ($result['teacher_id'] ?? 0);
    //         $_SESSION['teacher_id'] = $teacherId;
    //     }

    //     // Basic validation
    //     if (!$teacherId || !$subjectId || !$gradeLevelId || !$sectionId || !$email) {
    //         $_SESSION['invite_error'] = "All fields are required.";
    //         header("Location: {$redirectBack}");
    //         exit;
    //     }

    //     if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    //         $_SESSION['invite_error'] = "Please enter a valid email address.";
    //         header("Location: {$redirectBack}");
    //         exit;
    //     }

    //     // 1. Check student exists and is Approved
    //     $student = $teacherModel->getApprovedStudentByEmail($email);
    //     if (!$student) {
    //         $_SESSION['invite_error'] = "No approved student found with that email address.";
    //         header("Location: {$redirectBack}");
    //         exit;
    //     }

    //     // 2. Check not already enrolled
    //     if ($teacherModel->isAlreadyEnrolled($student['student_id'], $subjectId, $sectionId)) {
    //         $_SESSION['invite_error'] = "This student is already enrolled in this class.";
    //         header("Location: {$redirectBack}");
    //         exit;
    //     }

    //     // 3. Check for duplicate pending invitation
    //     if ($teacherModel->hasPendingInvitation($email, $subjectId, $sectionId)) {
    //         $_SESSION['invite_error'] = "An invitation has already been sent to this student for this class.";
    //         header("Location: {$redirectBack}");
    //         exit;
    //     }

    //     // 4. Create invitation token (7-day expiry)
    //     $token = $teacherModel->createInvitation(
    //         $teacherId,
    //         $subjectId,
    //         $gradeLevelId,
    //         $sectionId,
    //         $email,
    //         $student['student_id']
    //     );

    //     // 5. Gather class info for the email
    //     $classInfo = $teacherModel->getClassInfoForInviteModal($teacherId, $subjectId, $sectionId);
    //     $subjectName = $classInfo['subject_name'] ?? 'your class';
    //     $sectionName = $classInfo['section_name'] ?? '';
    //     $teacherName = $_SESSION['name'] ?? 'Your Teacher';

    //     $acceptUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http')
    //         . "://{$_SERVER['HTTP_HOST']}/learning_management/public/?url=accept_invite&token={$token}";

    //     // 6. Build the HTML email
    //     $emailSubject = "Class Invitation: {$subjectName} — iLearn";
    //     $emailBody = "
    //     <html>
    //     <body style='margin:0;padding:0;background:#f0f2f5;font-family:Segoe UI,system-ui,sans-serif;'>
    //       <table width='100%' cellpadding='0' cellspacing='0' style='padding:40px 20px;'>
    //         <tr><td align='center'>
    //           <table width='520' cellpadding='0' cellspacing='0'
    //                  style='background:#fff;border-radius:16px;overflow:hidden;
    //                         box-shadow:0 8px 40px rgba(0,0,0,.10);'>

    //             <!-- Header -->
    //             <tr>
    //               <td style='background:linear-gradient(135deg,#00C950 0%,#009e3e 100%);
    //                           padding:32px 36px;text-align:left;'>
    //                 <div style='font-size:24px;font-weight:800;color:#fff;letter-spacing:-.3px;'>
    //                   📚 iLearn
    //                 </div>
    //                 <div style='font-size:14px;color:rgba(255,255,255,.8);margin-top:4px;'>
    //                   Learning Management System
    //                 </div>
    //               </td>
    //             </tr>

    //             <!-- Body -->
    //             <tr>
    //               <td style='padding:32px 36px;'>
    //                 <p style='font-size:16px;color:#111827;font-weight:700;margin:0 0 6px;'>
    //                   Hi " . htmlspecialchars($student['name']) . " 👋
    //                 </p>
    //                 <p style='font-size:14px;color:#6b7280;margin:0 0 24px;line-height:1.6;'>
    //                   <strong style='color:#374151;'>" . htmlspecialchars($teacherName) . "</strong>
    //                   has invited you to join a class on iLearn.
    //                 </p>

    //                 <!-- Class card -->
    //                 <div style='background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;
    //                             padding:20px 24px;margin-bottom:28px;'>
    //                   <div style='font-size:18px;font-weight:800;color:#15803d;margin-bottom:6px;'>
    //                     " . htmlspecialchars($subjectName) . "
    //                   </div>
    //                   <div style='font-size:13px;color:#6b7280;'>
    //                     Section: <strong style='color:#374151;'>" . htmlspecialchars($sectionName) . "</strong>
    //                   </div>
    //                   <div style='font-size:13px;color:#6b7280;margin-top:4px;'>
    //                     Teacher: <strong style='color:#374151;'>" . htmlspecialchars($teacherName) . "</strong>
    //                   </div>
    //                 </div>

    //                 <p style='font-size:13px;color:#6b7280;margin:0 0 20px;line-height:1.6;'>
    //                   Click the button below to accept this invitation and gain access to the class.
    //                   This invitation will expire in <strong style='color:#374151;'>7 days</strong>.
    //                 </p>

    //                 <!-- CTA Button -->
    //                 <table cellpadding='0' cellspacing='0'>
    //                   <tr>
    //                     <td style='border-radius:50px;background:#00C950;
    //                                box-shadow:0 4px 20px rgba(0,201,80,.35);'>
    //                       <a href='{$acceptUrl}'
    //                          style='display:inline-block;padding:14px 36px;
    //                                 font-size:15px;font-weight:700;color:#fff;
    //                                 text-decoration:none;border-radius:50px;
    //                                 letter-spacing:.2px;'>
    //                         ✅ Accept Invitation
    //                       </a>
    //                     </td>
    //                   </tr>
    //                 </table>

    //                 <p style='font-size:12px;color:#9ca3af;margin-top:28px;line-height:1.6;'>
    //                   If you weren't expecting this invitation, you can safely ignore this email.
    //                   <br>The invitation link will expire on
    //                   <strong>" . date('F d, Y', strtotime('+7 days')) . "</strong>.
    //                 </p>
    //               </td>
    //             </tr>

    //             <!-- Footer -->
    //             <tr>
    //               <td style='background:#f9fafb;border-top:1px solid #e4e7eb;
    //                           padding:16px 36px;text-align:center;'>
    //                 <p style='font-size:12px;color:#9ca3af;margin:0;'>
    //                   iLearn Learning Management System
    //                 </p>
    //               </td>
    //             </tr>

    //           </table>
    //         </td></tr>
    //       </table>
    //     </body>
    //     </html>";

    //     $mail = new PHPMailer(true);
    //     $sent = false;

    //     try {
    //         // Server settings
    //         $mail->isSMTP();
    //         $mail->Host = 'smtp.gmail.com';
    //         $mail->SMTPAuth = true;
    //         $mail->Username = 'rogelioamoyan123@gmail.com';
    //         $mail->Password = 'yinf tvlf cnxs nfld';
    //         $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    //         $mail->Port = 587;

    //         // Sender & recipient
    //         $mail->setFrom('rogelioamoyan123@gmail.com', 'iLearnSystem');  // ← fixed
    //         $mail->addAddress($email, $student['name']);

    //         // Email content
    //         $mail->isHTML(true);
    //         $mail = new PHPMailer(true);
    //         $mail->SMTPDebug = 2;
    //         $mail->Debugoutput = function ($str, $level) {
    //             error_log("SMTP DEBUG: " . $str);
    //         };
    //         $sent = false;
    //         $mail->Subject = $emailSubject;
    //         $mail->Body = $emailBody;
    //         $mail->AltBody = "You have been invited to join {$subjectName}. Visit: {$acceptUrl}";

    //         $mail->send();
    //         $sent = true;

    //     } catch (Exception $e) {
    //         // error_log("[ILearn] PHPMailer Error for {$email}: " . $mail->ErrorInfo);
    //         error_log("[iLearn] PHPMailer Error: " . $mail->ErrorInfo);
    //         error_log("[iLearn] Exception: " . $e->getMessage());
    //     }

    //     if ($sent) {
    //         $_SESSION['invite_success'] = "Invitation sent to {$email}!";
    //     } else {
    //         $_SESSION['invite_error'] = "Failed to send email to {$email}. Check server logs.";
    //     }

    //     header("Location: {$redirectBack}");
    //     exit;
    // }


    // ============================================================
// BULK ENROLLMENT — teacher uploads CSV roster (LRNs)
// ============================================================

    // AJAX preview — fetches masterlist students for the class currently open
    public function get_masterlist_preview()
    {
        header('Content-Type: application/json');

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $gradeLevelId = (int) ($_GET['grade_level_id'] ?? 0);
        $sectionId = (int) ($_GET['section_id'] ?? 0);

        $teacherModel = new Teacher();
        $students = $teacherModel->getMasterlistStudentsBySection($gradeLevelId, $sectionId);

        echo json_encode(['success' => true, 'students' => $students]);
        exit;
    }

    // One-click enroll everyone in the masterlist for this section
    public function bulk_enroll_from_masterlist()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $teacherModel = new Teacher();
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $gradeLevelId = (int) ($_POST['grade_level_id'] ?? 0);
        $sectionId = (int) ($_POST['section_id'] ?? 0);

        $teacherId = $_SESSION['teacher_id'] ?? 0;
        if (!$teacherId) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacherId = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacherId;
        }

        $result = $teacherModel->bulkEnrollFromMasterlist($teacherId, $subjectId, $gradeLevelId, $sectionId);

        // add the newly enrolled students to the Records grid
        $teacherModel->refreshClassRecords($subjectId, $sectionId, (int) $teacherId);

        $_SESSION['bulk_enroll_result'] = $result;
        header("Location: /learning_management/public/?url=teacher_class&id={$subjectId}&grade_id={$gradeLevelId}&section_id={$sectionId}#people");
        exit;
    }

    // ============================================================
    // MODULE TEACHER
    // ============================================================
    public function module_teacher()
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

        // Only grade levels this teacher actually has a class in
        $gradeLevels = $teacherModel->getAssignedGradeLevelsForTeacher($teacher_id);

        $selectedGrade = isset($_GET['grade_id']) ? (int) $_GET['grade_id'] : 0;

        // Only subjects this teacher is actually assigned to — one card per
        // subject+section assignment, so a subject taught in two sections
        // shows two cards, each linking to its own section.
        $subjects = $teacherModel->getAssignedSubjectsForTeacher($teacher_id, $selectedGrade);

        extract([
            'gradeLevels' => $gradeLevels,
            'selectedGrade' => $selectedGrade,
            'subjects' => $subjects,
        ]);

        require "../teacher_folder/modules_teacher.php";
    }

    public function view_modules_teacher()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $teacherModel = new Teacher();
        $subjectId = isset($_GET['subject_id']) ? (int) $_GET['subject_id'] : 0;
        $gradeLevelId = isset($_GET['grade_id']) ? (int) $_GET['grade_id'] : 0;
        $sectionId = isset($_GET['section_id']) ? (int) $_GET['section_id'] : 0;

        $teacher_id = $_SESSION['teacher_id'] ?? 0;
        if (!$teacher_id) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacher_id = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacher_id;
        }

        // Admin > Subject Access: a class that is switched OFF can't be opened
        if (!$teacherModel->isClassVisibleToTeacher((int) $teacher_id, $subjectId, $sectionId)) {
            header("Location: /learning_management/public/?url=modules_teacher");
            exit;
        }

        $subjectInfo = $subjectId ? $teacherModel->getSubjectWithGrade($subjectId) : null;

        // Only THIS teacher's own interactive modules for this subject
        $modules = $subjectId ? $teacherModel->getInteractiveModulesWithCount($subjectId, $teacher_id, $sectionId) : [];

        // Resolve the section that was clicked on module_teacher.php, for the banner
        $sectionInfo = ($sectionId > 0)
            ? $teacherModel->getClassInfo($subjectId, $gradeLevelId, $sectionId)
            : null;

        $results = $subjectId
            ? $teacherModel->getInteractiveResultsForClass((int) $teacher_id, $subjectId, $sectionId)
            : [];

        extract([
            'subjectId' => $subjectId,
            'gradeLevelId' => $gradeLevelId,
            'sectionId' => $sectionId,
            'sectionInfo' => $sectionInfo,
            'subjectInfo' => $subjectInfo,
            'teacherModel' => $teacherModel,
            'modules' => $modules,
            'results' => $results
        ]);
        require "../teacher_folder/modules.php";
    }

    public function create_module()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $teacherModel = new Teacher();
        $subjectId = isset($_GET['subject_id']) ? (int) $_GET['subject_id'] : 0;
        $subject = $subjectId ? $teacherModel->getSubjectWithGrade($subjectId) : null;

        $teacher_id = $this->currentTeacherId($teacherModel);

        $grade_level_id = (int) ($_GET['grade_id'] ?? 0);
        $section_id = (int) ($_GET['section_id'] ?? 0);

        extract([
            'subject' => $subject,
            'teacher_id' => $teacher_id,
            'subject_id' => $subjectId,
            'grade_level_id' => $grade_level_id,
            'gradeLevelId' => $grade_level_id,
            'section_id' => $section_id,
            'sectionId' => $section_id,
        ]);
        require "../teacher_folder/create_module.php";
    }

    // Reads subject/grade/section from POST, then the referer page, then the teacher's only assignment
    private function moduleCtx(Teacher $teacherModel, int $teacher_id): array
    {
        $s = (int) ($_POST['subject_id'] ?? 0);
        $g = (int) ($_POST['grade_level_id'] ?? 0);
        $c = (int) ($_POST['section_id'] ?? 0);

        if (!$s || !$c) {
            parse_str((string) (parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_QUERY) ?? ''), $q);
            $s = $s ?: (int) ($q['subject_id'] ?? 0);
            $g = $g ?: (int) ($q['grade_id'] ?? 0);
            $c = $c ?: (int) ($q['section_id'] ?? 0);
        }

        if ($s && !$c) {
            $match = array_values(array_filter(
                $teacherModel->getTeacherClasses($teacher_id),
                fn($x) => (int) $x['subject_id'] === $s
            ));
            if (count($match) === 1) {
                $c = (int) $match[0]['section_id'];
                $g = $g ?: (int) $match[0]['grade_level_id'];
            }
        }
        return [$s, $g, $c];
    }
    /* ============================================================
       TeacherController.php — EDIT MODULE changes
       ------------------------------------------------------------
       1. REPLACE your whole existing save_module() method with the
          save_module() below (the block-saving switch moved into
          saveLessonBlocks() so create and edit share it).
       2. ADD the three new methods: saveLessonBlocks(),
          get_module_for_edit(), update_module().
       3. Register two routes wherever save_module is registered:
            'get_module_for_edit' => TeacherController::get_module_for_edit
            'update_module'       => TeacherController::update_module
    ============================================================ */


    public function save_module()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $teacherModel = new Teacher();
        $teacher_id = $this->currentTeacherId($teacherModel);
        [$subject_id, $grade_level_id, $section_id] = $this->moduleCtx($teacherModel, $teacher_id);

        $back = "/learning_management/public/?url=view_modules_teacher&subject_id={$subject_id}"
            . ($grade_level_id ? "&grade_id={$grade_level_id}" : '')
            . ($section_id ? "&section_id={$section_id}" : '');

        if ($this->uploadLimitHit()) {
            $_SESSION['edit_error'] = 'Upload too large. The server limit is '
                . ini_get('post_max_size') . ' in total and ' . ini_get('upload_max_filesize') . ' per file.';
            header("Location: " . ($subject_id ? $back : "/learning_management/public/?url=modules_teacher"));
            exit;
        }

        if (!$subject_id || !$teacher_id) {
            $_SESSION['edit_error'] = 'Could not tell which class this module belongs to.';
            header("Location: /learning_management/public/?url=modules_teacher");
            exit;
        }

        $skipped = ['im_modules' => [], 'lessons' => []];
        $imageDir = dirname(__DIR__, 2) . '/uploads/lessons/images/';
        if (!is_dir($imageDir)) {
            mkdir($imageDir, 0755, true);
        }

        $moduleTitles = $_POST['module_title'] ?? [];
        $moduleDescriptions = $_POST['module_description'] ?? [];
        $blocksData = $_POST['blocks'] ?? [];
        $blockImages = $_FILES['block_image'] ?? null;
        $dragDropItemImages = $_FILES['dragdrop_item_image'] ?? null;

        $created = 0;
        $errors = [];
        $imCount = $teacherModel->countInteractiveModules($subject_id, $section_id); // read ONCE
        $modPos = 0;

        foreach ($moduleTitles as $modIdx => $modTitle) {
            if (trim($modTitle) === '')
                continue;

            $modPos++;
            $imModuleNumber = $imCount + $modPos;
            $numberedIMTitle = 'Module ' . $imModuleNumber . ': ' . trim($modTitle);

            try {
                $imResult = $teacherModel->insertInteractiveModule(
                    $subject_id,
                    $numberedIMTitle,
                    trim($moduleDescriptions[$modIdx] ?? ''),
                    $imModuleNumber,
                    $teacher_id,
                    $section_id
                );
            } catch (\Throwable $e) {
                error_log('[iLearn] save_module insert module: ' . $e->getMessage());
                $errors[] = "Could not save \"{$numberedIMTitle}\".";
                continue;
            }

            $interactiveModuleId = $imResult['id'] ?? null;
            if (!$interactiveModuleId)
                continue;
            if ($imResult['existed'])
                $skipped['im_modules'][] = $numberedIMTitle;
            else
                $created++;

            $lessonTitles = $_POST['lesson_title'][$modIdx] ?? [];
            $lessonTopics = $_POST['lesson_topic'][$modIdx] ?? [];

            $lesBase = $teacherModel->countLessons($interactiveModuleId); // read ONCE per module
            $lesPos = 0;

            foreach ($lessonTitles as $lesIdx => $lesTitle) {
                if (trim($lesTitle) === '')
                    continue;

                $lesPos++;
                $numberedLesTitle = 'Lesson ' . ($lesBase + $lesPos) . ': ' . trim($lesTitle);
                // if the form sends no visibility checkboxes at all, default every lesson to visible
                $isVisible = !isset($_POST['lesson_visible']) || isset($_POST['lesson_visible'][$modIdx][$lesIdx]) ? 1 : 0;

                try {
                    $lesResult = $teacherModel->insertLesson(
                        $interactiveModuleId,
                        $numberedLesTitle,
                        trim($lessonTopics[$lesIdx] ?? ''),
                        '',
                        $isVisible
                    );

                    $lessonId = $lesResult['id'] ?? null;
                    if (!$lessonId)
                        continue;
                    if ($lesResult['existed'])
                        $skipped['lessons'][] = $numberedLesTitle . ' (in ' . $numberedIMTitle . ')';

                    $this->saveLessonBlocks(
                        $teacherModel,
                        (int) $lessonId,
                        $blocksData[$modIdx][$lesIdx] ?? [],
                        $blockImages,
                        $dragDropItemImages,
                        (int) $modIdx,
                        (int) $lesIdx,
                        $imageDir
                    );
                } catch (\Throwable $e) {
                    error_log('[iLearn] save_module lesson: ' . $e->getMessage());
                    $errors[] = "Could not fully save \"{$numberedLesTitle}\".";
                }
            }
        }

        if ($skipped['im_modules'] || $skipped['lessons'])
            $_SESSION['save_skipped'] = $skipped;

        if ($errors)
            $_SESSION['edit_error'] = implode(' ', $errors);

        if ($created > 0 || !$errors) {
            $_SESSION['save_success'] = true;
        }

        header("Location: {$back}&saved=1");
        exit;
    }

    // ============================================================
    // Saves one lesson's ordered blocks into tbl_interactive_contents.
    // Shared by save_module() (create) and update_module() (edit).
    // In edit mode, image blocks / drag-drop items may carry an
    // existing image path instead of a new upload — it's kept.
    // ============================================================
    private function saveLessonBlocks(
        Teacher $teacherModel,
        int $lessonId,
        array $lessonBlocks,
        $blockImages,
        $dragDropItemImages,
        int $modIdx,
        int $lesIdx,
        string $imageDir
    ): void {
        $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $publicImageBase = '/learning_management/uploads/lessons/images/';

        // pull one file out of PHP's split $_FILES arrays by nested keys
        $pick = function ($files, array $keys) {
            if (!$files)
                return null;
            $out = [];
            foreach (['name', 'tmp_name', 'error', 'size'] as $attr) {
                $v = $files[$attr] ?? null;
                foreach ($keys as $k) {
                    if (!is_array($v) || !array_key_exists($k, $v)) {
                        $v = null;
                        break;
                    }
                    $v = $v[$k];
                }
                $out[$attr] = $v;
            }
            return $out;
        };

        // validate + move an uploaded image; returns null if none/invalid
        $store = function (?array $file, string $prefix) use ($allowedExt, $imageDir, $publicImageBase): ?array {
            if (!$file || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['name']))
                return null;
            if ((int) ($file['size'] ?? 0) > 5 * 1024 * 1024)
                return null;
            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, $allowedExt, true))
                return null;
            $unique = uniqid($prefix) . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], $imageDir . $unique))
                return null;
            return ['path' => $publicImageBase . $unique, 'name' => $file['name'], 'ext' => $ext];
        };

        // only accept "keep this image" paths that point into our own upload folder
        $keepExisting = function ($path) use ($publicImageBase): ?string {
            $path = trim((string) $path);
            if ($path === '' || strpos($path, $publicImageBase) !== 0 || strpos($path, '..') !== false)
                return null;
            return $path;
        };

        $duration = function ($block): ?int {
            $d = (int) ($block['duration_minutes'] ?? 0);
            return $d > 0 ? min($d, 600) : null;
        };

        $attempts = function ($block): ?int {
            $n = (int) ($block['max_attempts'] ?? 0);
            return $n > 0 ? min($n, 100) : null;   // blank / 0 = unlimited
        };

        foreach ($lessonBlocks as $blockIdx => $block) {
            $type = $block['type'] ?? '';
            $sortOrder = (int) $blockIdx;

            switch ($type) {

                // ── TEXT ──
                case 'text':
                    $text = trim($block['text'] ?? '');
                    $heading = trim($block['heading'] ?? '');
                    $keyIdea = trim($block['key_idea'] ?? '');
                    if ($text === '' && $heading === '')
                        break;
                    $teacherModel->insertInteractiveContent($lessonId, 'text', [
                        'title' => $heading !== '' ? $heading : null,
                        'body' => $text !== '' ? $text : null,
                        'key_idea' => $keyIdea !== '' ? $keyIdea : null,
                        'sort_order' => $sortOrder,
                    ]);
                    break;

                // ── IMAGE (new uploads and/or kept existing images) ──
                case 'image':
                    $groupTitle = trim($block['image_title'] ?? '');
                    $existing = is_array($block['existing_images'] ?? null) ? $block['existing_images'] : [];
                    $uploads = $blockImages['name'][$modIdx][$lesIdx][$blockIdx] ?? [];
                    $indices = array_unique(array_merge(
                        array_keys(is_array($uploads) ? $uploads : []),
                        array_keys($existing)
                    ));
                    sort($indices);

                    foreach ($indices as $imgIdx) {
                        $img = $store($pick($blockImages, [$modIdx, $lesIdx, $blockIdx, $imgIdx]), 'img_');
                        if (!$img) {
                            $kept = $keepExisting($existing[$imgIdx]['path'] ?? '');
                            if ($kept) {
                                $img = [
                                    'path' => $kept,
                                    'name' => trim($existing[$imgIdx]['name'] ?? '') ?: basename($kept),
                                    'ext' => strtolower(pathinfo($kept, PATHINFO_EXTENSION)),
                                ];
                            }
                        }
                        if (!$img)
                            continue;

                        $teacherModel->insertInteractiveContent($lessonId, 'image', [
                            'title' => $groupTitle !== '' ? $groupTitle : null,
                            'file_path' => $img['path'],
                            'file_name' => $img['name'],
                            'file_type' => $img['ext'],
                            'sort_order' => $sortOrder,
                        ]);
                    }
                    break;

                // ── VIDEO ──
                case 'video':
                    $vTitle = trim($block['video_title'] ?? '');
                    $vUrl = trim($block['video_url'] ?? '');
                    if ($vTitle === '' || $vUrl === '')
                        break;
                    $teacherModel->insertInteractiveContent($lessonId, 'video', [
                        'title' => $vTitle,
                        'file_path' => $vUrl,
                        'file_type' => 'url',
                        'sort_order' => $sortOrder,
                    ]);
                    break;

                // ── QUIZ ──
                case 'quiz':
                    $qzTitle = trim($block['quiz_title'] ?? '');
                    if ($qzTitle === '')
                        break;
                    foreach (($block['questions'] ?? []) as $q) {
                        $qText = trim($q['text'] ?? '');
                        if ($qText === '')
                            continue;
                        $teacherModel->insertInteractiveContent($lessonId, 'quiz', [
                            'title' => $qzTitle,
                            'instructions' => trim($block['quiz_instructions'] ?? ''),
                            'passing_score' => (int) ($block['quiz_passing_score'] ?? 75),
                            'question' => $qText,
                            'question_type' => 'multiple_choice',
                            'choice_a' => trim($q['choice_a'] ?? '') ?: null,
                            'choice_b' => trim($q['choice_b'] ?? '') ?: null,
                            'choice_c' => trim($q['choice_c'] ?? '') ?: null,
                            'choice_d' => trim($q['choice_d'] ?? '') ?: null,
                            'correct_ans' => strtolower($q['correct'] ?? 'a'),
                            'sort_order' => $sortOrder,
                            'duration_minutes' => $duration($block),
                            'max_attempts' => $attempts($block),
                        ]);
                    }
                    break;

                // ── ACTIVITY ──
                case 'activity':
                    $actTitle = trim($block['activity_title'] ?? '');
                    if ($actTitle === '')
                        break;
                    foreach (($block['questions'] ?? []) as $q) {
                        $qText = trim($q['text'] ?? '');
                        if ($qText === '')
                            continue;
                        $qType = $q['type'] ?? 'essay';
                        $isMC = $qType === 'multiple_choice';
                        $teacherModel->insertInteractiveContent($lessonId, 'activity', [
                            'title' => $actTitle,
                            'instructions' => trim($block['activity_instructions'] ?? ''),
                            'total_points' => (int) ($block['activity_points'] ?? 0),
                            'question' => $qText,
                            'question_type' => $qType,
                            'model_answer' => !$isMC ? (trim($q['essay_answer'] ?? '') ?: null) : null,
                            'choice_a' => $isMC ? (trim($q['choice_a'] ?? '') ?: null) : null,
                            'choice_b' => $isMC ? (trim($q['choice_b'] ?? '') ?: null) : null,
                            'choice_c' => $isMC ? (trim($q['choice_c'] ?? '') ?: null) : null,
                            'choice_d' => $isMC ? (trim($q['choice_d'] ?? '') ?: null) : null,
                            'correct_ans' => $isMC ? (strtolower($q['correct'] ?? 'a') ?: null) : null,
                            'sort_order' => $sortOrder,
                        ]);
                    }
                    break;

                // ── FLASHCARD ──
                case 'flashcard':
                    foreach (($block['cards'] ?? []) as $c) {
                        $front = trim($c['front'] ?? '');
                        $back = trim($c['back'] ?? '');
                        if ($front === '' || $back === '')
                            continue;
                        $teacherModel->insertInteractiveContent($lessonId, 'flashcard', [
                            'card_type' => $c['card_type'] ?? 'term_definition',
                            'card_front' => $front,
                            'card_back' => $back,
                            'sort_order' => $sortOrder,
                        ]);
                    }
                    break;

                // ── DRAG & DROP ──
                case 'drag_drop':
                    $gameTitle = trim($block['dragdrop_title'] ?? '');
                    if ($gameTitle === '')
                        break;
                    $gameInstructions = trim($block['dragdrop_instructions'] ?? '');

                    // cat_id → category name
                    $catMap = [];
                    foreach (($block['categories'] ?? []) as $cat) {
                        $label = trim($cat['label'] ?? '');
                        $catId = $cat['cat_id'] ?? '';
                        if ($label === '' || $catId === '')
                            continue;
                        $catMap[$catId] = $label;
                    }

                    foreach (($block['items'] ?? []) as $item) {
                        $itemLabel = trim($item['label'] ?? '');
                        if ($itemLabel === '')
                            continue;
                        $category = $catMap[$item['cat_id'] ?? ''] ?? null;
                        if ($category === null)
                            continue;

                        $itemDesc = trim($item['description'] ?? '');

                        $teacherModel->insertInteractiveContent($lessonId, 'drag_drop', [
                            'title' => $gameTitle,
                            'instructions' => $gameInstructions !== '' ? $gameInstructions : null,
                            'dragdrop_item_label' => $itemLabel,
                            'dragdrop_item_description' => $itemDesc !== '' ? $itemDesc : null,
                            'dragdrop_category' => $category,
                            'sort_order' => $sortOrder,
                            'duration_minutes' => $duration($block),
                            'max_attempts' => $attempts($block),
                        ]);
                    }
                    break;

                // ── ARRANGE THE STEPS ──
                case 'arrange_steps':
                    $gameTitle = trim($block['arrange_title'] ?? '');
                    if ($gameTitle === '')
                        break;
                    $gameCategory = trim($block['arrange_category'] ?? '');
                    $gameInstructions = trim($block['arrange_instructions'] ?? '');

                    foreach (($block['steps'] ?? []) as $stepIdx => $step) {
                        $stepText = trim($step['text'] ?? '');
                        if ($stepText === '')
                            continue;
                        $teacherModel->insertInteractiveContent($lessonId, 'arrange_steps', [
                            'title' => $gameTitle,
                            'arrange_category' => $gameCategory !== '' ? $gameCategory : null,
                            'instructions' => $gameInstructions !== '' ? $gameInstructions : null,
                            'question' => $stepText,
                            'step_order' => (int) $stepIdx,
                            'sort_order' => $sortOrder,
                            'duration_minutes' => $duration($block),
                            'max_attempts' => $attempts($block),
                        ]);
                    }
                    break;

                // ── CONNECT THE DOTS ──
                case 'connect_pairs':
                    $gameTitle = trim($block['connect_title'] ?? '');
                    if ($gameTitle === '')
                        break;
                    $leftLabel = trim($block['connect_left_label'] ?? '');
                    $rightLabel = trim($block['connect_right_label'] ?? '');
                    $gameInstructions = trim($block['connect_instructions'] ?? '');

                    foreach (($block['pairs'] ?? []) as $pairIdx => $pair) {
                        $leftText = trim($pair['left_text'] ?? '');
                        $rightText = trim($pair['right_text'] ?? '');
                        if ($leftText === '' || $rightText === '')
                            continue;
                        $teacherModel->insertInteractiveContent($lessonId, 'connect_pairs', [
                            'title' => $gameTitle,
                            'instructions' => $gameInstructions !== '' ? $gameInstructions : null,
                            'connect_left_label' => $leftLabel !== '' ? $leftLabel : null,
                            'connect_right_label' => $rightLabel !== '' ? $rightLabel : null,
                            'connect_left_text' => $leftText,
                            'connect_right_text' => $rightText,
                            'step_order' => (int) $pairIdx,
                            'sort_order' => $sortOrder,
                            'duration_minutes' => $duration($block),
                            'max_attempts' => $attempts($block),
                        ]);
                    }
                    break;
            }
        }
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

        // ── Filters ──
        $period = (($_GET['period'] ?? 'daily') === 'monthly') ? 'monthly' : 'daily';
        $isDate = fn($v) => (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v);
        $date = $isDate($_GET['date'] ?? '') ? $_GET['date'] : '';
        $dateFrom = $isDate($_GET['date_from'] ?? '') ? $_GET['date_from'] : '';
        $dateTo = $isDate($_GET['date_to'] ?? '') ? $_GET['date_to'] : '';

        // class filter looks like "12-3" (subject_id-section_id), or empty = all my classes
        $classKey = trim($_GET['class'] ?? '');
        $subjectFilter = 0;
        $sectionFilter = 0;
        if (preg_match('/^(\d+)-(\d+)$/', $classKey, $m)) {
            $subjectFilter = (int) $m[1];
            $sectionFilter = (int) $m[2];
        } else {
            $classKey = '';
        }

        // ── Every class (subject + section) this teacher handles ──
        $classOptions = $teacherModel->getTeacherSubjectsForReports((int) $teacher_id);

        // Seed one bucket per class so each class always gets its OWN table,
        // even when it has no students yet.
        $classes = [];
        foreach ($classOptions as $c) {
            if ($subjectFilter && ((int) $c['subject_id'] !== $subjectFilter || (int) $c['section_id'] !== $sectionFilter)) {
                continue;
            }
            $key = (int) $c['subject_id'] . '-' . (int) $c['section_id'];
            $classes[$key] = [
                'key' => $key,
                'subject_name' => $c['subject_name'],
                'section_name' => $c['section_name'],
                'grade_name' => $c['grade_name'],
                'students' => [],
            ];
        }

        // ── Student progress rows, then split them per class ──
        $rows = $teacherModel->getStudentProgressSummary((int) $teacher_id, $subjectFilter, $sectionFilter);

        foreach ($rows as $r) {
            // optional date filter on the student's latest activity
            $activity = !empty($r['last_activity']) ? substr($r['last_activity'], 0, 10) : null;
            if ($period === 'daily' && $date !== '' && $activity !== $date) {
                continue;
            }
            if ($period === 'monthly') {
                if ($dateFrom !== '' && ($activity === null || $activity < $dateFrom))
                    continue;
                if ($dateTo !== '' && ($activity === null || $activity > $dateTo))
                    continue;
            }

            $key = (int) $r['subject_id'] . '-' . (int) $r['section_id'];
            if (isset($classes[$key])) {
                $classes[$key]['students'][] = $r;
            }
        }

        $totalStudents = 0;
        foreach ($classes as $c) {
            $totalStudents += count($c['students']);
        }

        extract([
            'period' => $period,
            'date' => $date,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'classKey' => $classKey,
            'classOptions' => $classOptions,
            'classes' => $classes,
            'totalStudents' => $totalStudents,
        ]);

        require "../teacher_folder/reports.php";
    }

    public function teacher_report_detail()
    {
        header('Content-Type: application/json');

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            echo json_encode(['success' => false, 'message' => 'Please log in again.']);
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

        if (!$studentId || !$subjectId || !$sectionId) {
            echo json_encode(['success' => false, 'message' => 'Missing student or class.']);
            exit;
        }

        // the teacher may only open details for a class they actually teach
        $owns = false;
        foreach ($teacherModel->getTeacherSubjectsForReports((int) $teacher_id) as $c) {
            if ((int) $c['subject_id'] === $subjectId && (int) $c['section_id'] === $sectionId) {
                $owns = true;
                break;
            }
        }
        if (!$owns) {
            echo json_encode(['success' => false, 'message' => 'This class is not assigned to you.']);
            exit;
        }

        try {
            $rows = $teacherModel->getStudentProgressDetail($studentId, $subjectId, (int) $teacher_id, $sectionId);
        } catch (\Throwable $e) {
            error_log('[iLearn] teacher_report_detail failed: ' . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Could not load the details. Please try again.']);
            exit;
        }

        echo json_encode(['success' => true, 'rows' => $rows]);
        exit;
    }

    // ============================================================
    // EDIT MODULE — who is editing?
    // teacher    → their teacher_id (can only edit their own modules)
    // superadmin → null (can edit any module)
    // ============================================================
    private function editOwnerId(Teacher $teacherModel): ?int
    {
        if (($_SESSION['role'] ?? '') === 'superadmin') {
            return null;
        }

        $teacher_id = $_SESSION['teacher_id'] ?? 0;
        if (!$teacher_id) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacher_id = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacher_id;
        }
        return (int) $teacher_id;
    }

    // ============================================================
    // EDIT MODULE — JSON used to prefill the edit modal
    // Route: ?url=get_module_for_edit&module_id=X
    // ============================================================
    public function get_module_for_edit()
    {
        header('Content-Type: application/json');

        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['teacher', 'superadmin'], true)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $teacherModel = new Teacher();
        $ownerId = $this->editOwnerId($teacherModel);

        $moduleId = (int) ($_GET['module_id'] ?? 0);
        $module = $moduleId ? $teacherModel->getModuleForEdit($moduleId, $ownerId) : null;

        if (!$module) {
            echo json_encode(['success' => false, 'message' => 'Module not found, or it is not yours to edit.']);
            exit;
        }

        echo json_encode(['success' => true, 'module' => $module]);
        exit;
    }

    // ============================================================
    // EDIT MODULE — save changes from the edit modal
    // Route: ?url=update_module (POST)
    // ============================================================
    public function update_module()
    {
        if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['teacher', 'superadmin'], true)) {
            header("Location: ?url=login");
            exit;
        }

        $teacherModel = new Teacher();
        $ownerId = $this->editOwnerId($teacherModel);
        $isSuperAdmin = $ownerId === null;

        $moduleId = (int) ($_POST['module_id'] ?? 0);
        $subject_id = (int) ($_POST['subject_id'] ?? 0);
        $grade_level_id = (int) ($_POST['grade_level_id'] ?? 0);
        $section_id = (int) ($_POST['section_id'] ?? 0);

        // where to go back to: super admin → create_activities, teacher → view_modules_teacher
        $page = $isSuperAdmin ? 'create_activities' : 'view_modules_teacher';
        $redirect = "/learning_management/public/?url={$page}&subject_id={$subject_id}"
            . ($grade_level_id ? "&grade_id={$grade_level_id}" : '')
            . ($section_id ? "&section_id={$section_id}" : '');

        // the form's return_url wins, but only if it points back into this app
        $returnUrl = trim($_POST['return_url'] ?? '');
        if ($returnUrl !== '' && strpos($returnUrl, '/learning_management/public/') === 0) {
            $redirect = preg_replace('/&(updated|saved)=1/', '', $returnUrl);
        }

        $module = $moduleId ? $teacherModel->getInteractiveModuleOwned($moduleId, $ownerId) : null;
        if (!$module) {
            $_SESSION['edit_error'] = 'Module not found, or it is not yours to edit.';
            header("Location: {$redirect}");
            exit;
        }

        $title = trim($_POST['module_title'][0] ?? '');
        if ($title === '') {
            $_SESSION['edit_error'] = 'Module title is required.';
            header("Location: {$redirect}");
            exit;
        }

        // keep the module's original number ("Module 3: ...")
        $number = preg_match('/^Module\s+(\d+):/i', $module['title'], $m) ? (int) $m[1] : 0;
        $numberedTitle = $number ? "Module {$number}: {$title}" : $title;
        $description = trim($_POST['module_description'][0] ?? '');

        $imageDir = dirname(__DIR__, 2) . '/uploads/lessons/images/';
        if (!is_dir($imageDir)) {
            mkdir($imageDir, 0755, true);
        }

        $lessonIds = $_POST['lesson_id'][0] ?? [];
        $lessonTitles = $_POST['lesson_title'][0] ?? [];
        $lessonTopics = $_POST['lesson_topic'][0] ?? [];
        $dirtyFlags = $_POST['lesson_dirty'][0] ?? [];
        $blocksData = $_POST['blocks'][0] ?? [];
        $blockImages = $_FILES['block_image'] ?? null;
        $dragDropItemImages = $_FILES['dragdrop_item_image'] ?? null;

        $existingIds = array_map('intval', array_column($teacherModel->getLessonsByModule($moduleId), 'id'));

        $teacherModel->beginTransaction();
        try {
            $teacherModel->updateInteractiveModuleInfo($moduleId, $ownerId, $numberedTitle, $description);

            // lessons still in the form (with a title) are kept; the rest are deleted
            $keptIds = [];
            foreach ($lessonTitles as $lesIdx => $lesTitle) {
                $lid = (int) ($lessonIds[$lesIdx] ?? 0);
                if (trim($lesTitle) !== '' && in_array($lid, $existingIds, true)) {
                    $keptIds[] = $lid;
                }
            }
            foreach (array_diff($existingIds, $keptIds) as $removedId) {
                $teacherModel->deleteLesson((int) $removedId, $moduleId);
            }

            $position = 0;
            foreach ($lessonTitles as $lesIdx => $lesTitle) {
                $lesTitle = trim($lesTitle);
                if ($lesTitle === '')
                    continue;

                $position++;
                $numberedLesson = 'Lesson ' . $position . ': ' . $lesTitle;
                $topic = trim($lessonTopics[$lesIdx] ?? '');
                $lid = (int) ($lessonIds[$lesIdx] ?? 0);
                $isVisible = isset($_POST['lesson_visible'][0][$lesIdx]) ? 1 : 0;

                if ($lid && in_array($lid, $existingIds, true)) {
                    $teacherModel->updateLessonInfo($lid, $moduleId, $numberedLesson, $topic, $isVisible);

                    // content untouched in the modal → leave its rows alone
                    if (($dirtyFlags[$lesIdx] ?? '1') !== '1')
                        continue;

                    $teacherModel->deleteLessonContents($lid);
                } else {
                    $lid = $teacherModel->addLessonToModule($moduleId, $numberedLesson, $topic, $isVisible);
                }

                $this->saveLessonBlocks(
                    $teacherModel,
                    (int) $lid,
                    $blocksData[$lesIdx] ?? [],
                    $blockImages,
                    $dragDropItemImages,
                    0,
                    (int) $lesIdx,
                    $imageDir
                );
            }

            $teacherModel->commitTransaction();
        } catch (\Throwable $e) {
            $teacherModel->rollbackTransaction();
            error_log('[iLearn] update_module failed: ' . $e->getMessage());
            $_SESSION['edit_error'] = 'Something went wrong while saving. Nothing was changed.';
            header("Location: {$redirect}");
            exit;
        }

        header("Location: {$redirect}&updated=1");
        exit;
    }

    // ============================================================
// HIDE / UNHIDE MODULE (teacher side)
// Route: ?url=toggle_module_hidden (POST: module_id, hidden=1|0)
// ============================================================
    public function toggle_module_hidden()
    {
        header('Content-Type: application/json');

        if (
            !isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher'
            || $_SERVER['REQUEST_METHOD'] !== 'POST'
        ) {
            echo json_encode(['success' => false, 'message' => 'Please log in again.']);
            exit;
        }

        $teacherModel = new Teacher();
        $teacher_id = $this->currentTeacherId($teacherModel);

        $moduleId = (int) ($_POST['module_id'] ?? 0);
        $hidden = !empty($_POST['hidden']) ? 1 : 0;

        // must be this teacher's own module
        $module = $moduleId ? $teacherModel->getInteractiveModuleOwned($moduleId, $teacher_id) : null;
        if (!$module) {
            echo json_encode(['success' => false, 'message' => 'Module not found, or it is not yours.']);
            exit;
        }

        $teacherModel->setModuleHidden($moduleId, $teacher_id, $hidden);

        echo json_encode(['success' => true, 'hidden' => $hidden]);
        exit;
    }

    // ============================================================
    // LESSON PREVIEW — shared by subject_lessons_teacher() and
    // subject_lessons_admin(). Loads one lesson in the same shape
    // the student lesson page uses, so the preview looks the same.
    // $role = 'teacher' | 'admin' (only changes the links).
    // ============================================================
    private function loadLessonPreview(string $role): array
    {
        $teacherModel = new Teacher();
        $subjectId = (int) ($_GET['subject_id'] ?? 0);
        $moduleId = (int) ($_GET['id'] ?? 0);
        $lessonId = (int) ($_GET['lesson'] ?? 0);
        $gradeLevelId = (int) ($_GET['grade_id'] ?? 0);
        $sectionId = (int) ($_GET['section_id'] ?? 0);

        $module = $teacherModel->getModuleById($moduleId) ?: [];
        $lessons = $teacherModel->getLessonsByModule($moduleId);

        // lesson must belong to this module — otherwise use the first one
        $lessonIds = array_map('intval', array_column($lessons, 'id'));
        if (!in_array($lessonId, $lessonIds, true)) {
            $lessonId = $lessonIds[0] ?? 0;
        }

        $lesson = $lessonId ? $teacherModel->getLessonById($lessonId) : null;

        $currentIndex = 1;
        $prevLessonId = null;
        $nextLessonId = null;
        foreach ($lessons as $i => $l) {
            if ((int) $l['id'] === $lessonId) {
                $currentIndex = $i + 1;
                $prevLessonId = $lessons[$i - 1]['id'] ?? null;
                $nextLessonId = $lessons[$i + 1]['id'] ?? null;
                break;
            }
        }

        $subjectInfo = $subjectId ? $teacherModel->getSubjectWithGrade($subjectId) : null;
        if ($subjectInfo) {
            $module['subject_name'] = $subjectInfo['subject_name'];
        }

        $keep = "&subject_id={$subjectId}"
            . ($gradeLevelId ? "&grade_id={$gradeLevelId}" : '')
            . ($sectionId ? "&section_id={$sectionId}" : '');

        if ($role === 'admin') {
            $pvBackUrl = "/learning_management/public/?url=create_activities{$keep}";
            $pvLessonBase = "/learning_management/public/?url=subject_lessons_admin{$keep}&id={$moduleId}";
            $pvRoleLabel = 'Super Admin';
        } else {
            $pvBackUrl = "/learning_management/public/?url=view_modules_teacher{$keep}";
            $pvLessonBase = "/learning_management/public/?url=subject_lessons_teacher{$keep}&id={$moduleId}";
            $pvRoleLabel = 'Teacher';
        }

        $preview = $lessonId ? $teacherModel->getLessonPreviewData($lessonId) : [
            'contentBlocks' => [],
            'flashcards' => [],
            'activityData' => [],
            'quizData' => [],
            'dragDropData' => [],
            'arrangeStepsData' => [],
            'connectPairsData' => [],
        ];

        return array_merge($preview, [
            'subjectId' => $subjectId,
            'moduleId' => $moduleId,
            'lessonId' => $lessonId,
            'module' => $module,
            'lessons' => $lessons,
            'lesson' => $lesson,
            'totalLessons' => count($lessons),
            'currentIndex' => $currentIndex,
            'prevLessonId' => $prevLessonId,
            'nextLessonId' => $nextLessonId,
            'pvBackUrl' => $pvBackUrl,
            'pvLessonBase' => $pvLessonBase,
            'pvRoleLabel' => $pvRoleLabel,
            // values the student page expects — neutral for a preview
            'subject' => $subjectInfo['subject_code'] ?? '',
            'studentId' => 0,
            'studentName' => $_SESSION['name'] ?? $pvRoleLabel,
            'studentLrn' => $pvRoleLabel . ' preview',
            'lessonCompletion' => [],
            'completedCount' => 0,
            'isModuleStarted' => true,
            'modulePosition' => 1,
            'moduleTotal' => 1,
        ]);
    }

    public function subject_lessons_teacher()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        extract($this->loadLessonPreview('teacher'));
        require "../teacher_folder/subject_lessons.php";
    }

    public function submit_arrange_steps()
    {
        header('Content-Type: application/json');

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $teacherModel = new Teacher();
        $studentId = (int) ($_SESSION['student_id'] ?? 0);
        $lessonId = (int) ($_POST['lesson_id'] ?? 0);
        $gameTitle = trim($_POST['game_title'] ?? '');
        $submittedOrder = json_decode($_POST['submitted_order'] ?? '[]', true) ?: [];
        $correctOrder = json_decode($_POST['correct_order'] ?? '[]', true) ?: [];

        if (!$studentId || !$lessonId || !$gameTitle || empty($correctOrder)) {
            echo json_encode(['success' => false, 'message' => 'Missing required data.']);
            exit;
        }

        $resultId = $teacherModel->saveArrangeStepsSubmission(
            $studentId,
            $lessonId,
            $gameTitle,
            $submittedOrder,
            $correctOrder
        );

        echo json_encode(['success' => true, 'result_id' => $resultId]);
        exit;
    }

    // ============================================================
    // SAVE LESSONS — handles both classes_feed and interactive_module
    // Posted from lessons.php forms
    // ============================================================
    public function save_lessons()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $teacherModel = new Teacher();

        // $subject_id = (int) ($_POST['subject_id'] ?? 0);
        // $grade_level_id = (int) ($_POST['grade_level_id'] ?? 0);
        // $section_id = (int) ($_POST['section_id'] ?? 0);

        [$subject_id, $grade_level_id, $section_id] = $this->classCtx();
        $save_type = trim($_POST['save_type'] ?? '');

        $save_type = trim($_POST['save_type'] ?? '');

        $teacher_id = $_SESSION['teacher_id'] ?? 0;
        if (!$teacher_id) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacher_id = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacher_id;
        }

        $redirectBack = "/learning_management/public/?url=teacher_class"
            . "&id={$subject_id}&grade_id={$grade_level_id}&section_id={$section_id}";

        if ($this->uploadLimitHit()) {
            $_SESSION['create_error'] = 'Upload too large. The server limit is '
                . ini_get('post_max_size') . ' in total and ' . ini_get('upload_max_filesize') . ' per file.';
            header("Location: {$redirectBack}");
            exit;
        }

        // ── CLASSES FEED (plain modules with optional PDF/file attachments) ──
        if ($save_type === 'classes_feed') {

            $cfTitles = $_POST['cf_module_title'] ?? [];
            $cfDescriptions = $_POST['cf_module_description'] ?? [];
            $cfFiles = $_FILES['cf_module_pdf'] ?? [];

            $uploadDir = dirname(__DIR__, 2) . '/uploads/modules/';
            if (!is_dir($uploadDir))
                mkdir($uploadDir, 0755, true);

            $inserted = 0;
            $problems = [];

            foreach ($cfTitles as $idx => $title) {
                $title = trim($title);
                if (!$title)
                    continue;

                $moduleId = $teacherModel->insertCFModule(
                    $subject_id,
                    $section_id,
                    $teacher_id,
                    $title,
                    trim($cfDescriptions[$idx] ?? '')
                );

                if (!$moduleId) {
                    $problems[] = "A material named \"{$title}\" already exists in this class.";
                    continue;
                }
                $inserted++;

                $fileNames = $cfFiles['name'][$idx] ?? [];
                $fileTmps = $cfFiles['tmp_name'][$idx] ?? [];
                $fileErrors = $cfFiles['error'][$idx] ?? [];
                $fileSizes = $cfFiles['size'][$idx] ?? [];

                foreach ($fileNames as $fIdx => $originalName) {
                    if (empty($originalName))
                        continue;
                    $err = $fileErrors[$fIdx] ?? UPLOAD_ERR_NO_FILE;
                    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
                        $problems[] = "\"{$originalName}\" is larger than " . ini_get('upload_max_filesize') . '.';
                        continue;
                    }
                    if ($err !== UPLOAD_ERR_OK)
                        continue;
                    if (($fileSizes[$fIdx] ?? 0) > 50 * 1024 * 1024) {
                        $problems[] = "\"{$originalName}\" is larger than 50 MB.";
                        continue;
                    }

                    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                    $uniqueName = uniqid() . '_' . $originalName;

                    if (move_uploaded_file($fileTmps[$fIdx], $uploadDir . $uniqueName)) {
                        $teacherModel->insertModuleMaterial(
                            $moduleId,
                            $originalName,
                            'uploads/modules/' . $uniqueName,
                            $ext,
                            $fileSizes[$fIdx] ?? 0
                        );
                    } else {
                        $problems[] = "Could not save \"{$originalName}\" (check the uploads/modules folder permissions).";
                    }
                }
            }

            if ($problems) {
                $_SESSION['create_error'] = implode(' ', $problems);
            }
            header("Location: {$redirectBack}" . ($inserted ? '&saved=stream' : ''));
            exit;
        }

        // ── INTERACTIVE MODULE (modules → lessons → videos/images/activities/quizzes/flashcards) ──
        if ($save_type === 'interactive_module') {

            $skipped = ['im_modules' => [], 'lessons' => []];
            $baseUpload = dirname(__DIR__, 2) . '/uploads/';
            $imageDir = $baseUpload . 'lessons/images/';
            $videoDir = $baseUpload . 'lessons/videos/';

            foreach ([$imageDir, $videoDir] as $dir) {
                if (!is_dir($dir))
                    mkdir($dir, 0755, true);
            }

            $moduleTitles = $_POST['module_title'] ?? [];
            $moduleContents = $_POST['module_content'] ?? [];

            foreach ($moduleTitles as $modIdx => $modTitle) {
                $modTitle = trim($modTitle);
                if (!$modTitle)
                    continue;

                $existingCount = $teacherModel->countInteractiveModules($subject_id, $section_id);
                $moduleNumber = $existingCount + $modIdx + 1;
                $numberedTitle = 'Module ' . $moduleNumber . ': ' . $modTitle;

                $imResult = $teacherModel->insertInteractiveModule(
                    $subject_id,
                    $numberedTitle,
                    trim($moduleContents[$modIdx] ?? ''),
                    $moduleNumber,
                    $teacher_id,
                    $section_id
                );
                $interactiveModuleId = $imResult['id'] ?? null;
                if (!$interactiveModuleId)
                    continue;
                if ($imResult['existed'])
                    $skipped['im_modules'][] = $numberedTitle;

                $lessonTitles = $_POST['lesson_title'][$modIdx] ?? [];
                $lessonTopics = $_POST['lesson_topic'][$modIdx] ?? [];
                $lessonContents = $_POST['lesson_content'][$modIdx] ?? [];

                foreach ($lessonTitles as $lesIdx => $lesTitle) {
                    $lesTitle = trim($lesTitle);
                    if (!$lesTitle)
                        continue;

                    $existingLes = $teacherModel->countLessons($interactiveModuleId);
                    $lessonNumber = $existingLes + $lesIdx + 1;
                    $numberedLes = 'Lesson ' . $lessonNumber . ': ' . $lesTitle;

                    $lesResult = $teacherModel->insertLesson(
                        $interactiveModuleId,
                        $numberedLes,
                        trim($lessonTopics[$lesIdx] ?? ''),
                        trim($lessonContents[$lesIdx] ?? '')
                    );
                    $lessonId = $lesResult['id'] ?? null;
                    if (!$lessonId)
                        continue;
                    if ($lesResult['existed'])
                        $skipped['lessons'][] = $numberedLes . ' (in ' . $numberedTitle . ')';

                    // ── VIDEOS ──
                    $videoTitles = $_POST['video_title'][$modIdx][$lesIdx] ?? [];
                    $videoUrls = $_POST['video_url'][$modIdx][$lesIdx] ?? [];
                    foreach ($videoTitles as $vIdx => $vTitle) {
                        $vTitle = trim($vTitle);
                        $vUrl = trim($videoUrls[$vIdx] ?? '');
                        if (!$vTitle || !$vUrl)
                            continue;
                        $teacherModel->insertInteractiveContent($lessonId, 'video', [
                            'title' => $vTitle,
                            'file_path' => $vUrl,
                            'file_type' => 'url',
                        ]);
                    }

                    // ── IMAGES ──
                    $imageFiles = $_FILES['image_file'] ?? [];
                    $imageTitles = $_POST['image_title'][$modIdx][$lesIdx] ?? [];
                    $imgNames = $imageFiles['name'][$modIdx][$lesIdx] ?? [];
                    $imgTmps = $imageFiles['tmp_name'][$modIdx][$lesIdx] ?? [];
                    $imgErrors = $imageFiles['error'][$modIdx][$lesIdx] ?? [];
                    $imgSizes = $imageFiles['size'][$modIdx][$lesIdx] ?? [];

                    foreach ($imgNames as $iIdx => $imgFileName) {
                        if (($imgErrors[$iIdx] ?? 1) !== UPLOAD_ERR_OK)
                            continue;
                        if (empty($imgFileName))
                            continue;
                        if (($imgSizes[$iIdx] ?? 0) > 5 * 1024 * 1024)
                            continue;
                        $ext = strtolower(pathinfo($imgFileName, PATHINFO_EXTENSION));
                        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']))
                            continue;
                        $uniqueName = uniqid('img_') . '.' . $ext;
                        if (move_uploaded_file($imgTmps[$iIdx], $imageDir . $uniqueName)) {
                            $teacherModel->insertInteractiveContent($lessonId, 'image', [
                                'title' => trim($imageTitles[$iIdx] ?? ''),
                                'file_path' => '/learning_management/uploads/lessons/images/' . $uniqueName,
                                'file_name' => $imgFileName,
                                'file_type' => $ext,
                            ]);
                        }
                    }

                    // ── ACTIVITIES ──
                    $actTitles = $_POST['activity_title'][$modIdx][$lesIdx] ?? [];
                    $actInstructions = $_POST['activity_instructions'][$modIdx][$lesIdx] ?? [];
                    $actPoints = $_POST['activity_points'][$modIdx][$lesIdx] ?? [];

                    foreach (array_keys($actTitles) as $aIdx) {
                        $aTitle = trim($actTitles[$aIdx]);
                        if (!$aTitle)
                            continue;

                        $qTypes = $_POST['activity_question_type'][$modIdx][$lesIdx][$aIdx] ?? [];
                        $qTexts = $_POST['activity_question_text'][$modIdx][$lesIdx][$aIdx] ?? [];
                        $qAnswers = $_POST['activity_essay_answer'][$modIdx][$lesIdx][$aIdx] ?? [];
                        $qChoiceA = $_POST['activity_choice_a'][$modIdx][$lesIdx][$aIdx] ?? [];
                        $qChoiceB = $_POST['activity_choice_b'][$modIdx][$lesIdx][$aIdx] ?? [];
                        $qChoiceC = $_POST['activity_choice_c'][$modIdx][$lesIdx][$aIdx] ?? [];
                        $qChoiceD = $_POST['activity_choice_d'][$modIdx][$lesIdx][$aIdx] ?? [];
                        $qCorrect = $_POST['activity_correct_answer'][$modIdx][$lesIdx][$aIdx] ?? [];

                        foreach ($qTexts as $qIdx => $qText) {
                            $qText = trim($qText);
                            if (!$qText)
                                continue;
                            $qType = $qTypes[$qIdx] ?? 'essay';
                            $teacherModel->insertInteractiveContent($lessonId, 'activity', [
                                'title' => $aTitle,
                                'instructions' => trim($actInstructions[$aIdx] ?? ''),
                                'total_points' => (int) ($actPoints[$aIdx] ?? 0),
                                'question' => $qText,
                                'question_type' => $qType,
                                'model_answer' => $qType === 'essay'
                                    ? (trim($qAnswers[$qIdx] ?? '') ?: null) : null,
                                'choice_a' => $qType === 'multiple_choice'
                                    ? (trim($qChoiceA[$qIdx] ?? '') ?: null) : null,
                                'choice_b' => $qType === 'multiple_choice'
                                    ? (trim($qChoiceB[$qIdx] ?? '') ?: null) : null,
                                'choice_c' => $qType === 'multiple_choice'
                                    ? (trim($qChoiceC[$qIdx] ?? '') ?: null) : null,
                                'choice_d' => $qType === 'multiple_choice'
                                    ? (trim($qChoiceD[$qIdx] ?? '') ?: null) : null,
                                'correct_ans' => $qType === 'multiple_choice'
                                    ? (strtolower($qCorrect[$qIdx] ?? 'a') ?: null) : null,
                            ]);
                        }
                    }

                    // ── QUIZZES ──
                    $quizTitles = $_POST['quiz_title'][$modIdx][$lesIdx] ?? [];
                    $quizInstruct = $_POST['quiz_instructions'][$modIdx][$lesIdx] ?? [];
                    $quizPassing = $_POST['quiz_passing_score'][$modIdx][$lesIdx] ?? [];

                    foreach (array_keys($quizTitles) as $qzIdx) {
                        $qzTitle = trim($quizTitles[$qzIdx]);
                        if (!$qzTitle)
                            continue;

                        $qqTexts = $_POST['question_text'][$modIdx][$lesIdx][$qzIdx] ?? [];
                        $qqChoiceA = $_POST['choice_a'][$modIdx][$lesIdx][$qzIdx] ?? [];
                        $qqChoiceB = $_POST['choice_b'][$modIdx][$lesIdx][$qzIdx] ?? [];
                        $qqChoiceC = $_POST['choice_c'][$modIdx][$lesIdx][$qzIdx] ?? [];
                        $qqChoiceD = $_POST['choice_d'][$modIdx][$lesIdx][$qzIdx] ?? [];
                        $qqCorrect = $_POST['correct_answer'][$modIdx][$lesIdx][$qzIdx] ?? [];

                        foreach ($qqTexts as $qqIdx => $qqText) {
                            $qqText = trim($qqText);
                            if (!$qqText)
                                continue;
                            $teacherModel->insertInteractiveContent($lessonId, 'quiz', [
                                'title' => $qzTitle,
                                'instructions' => trim($quizInstruct[$qzIdx] ?? ''),
                                'passing_score' => (int) ($quizPassing[$qzIdx] ?? 75),
                                'question' => $qqText,
                                'question_type' => 'multiple_choice',
                                'choice_a' => trim($qqChoiceA[$qqIdx] ?? '') ?: null,
                                'choice_b' => trim($qqChoiceB[$qqIdx] ?? '') ?: null,
                                'choice_c' => trim($qqChoiceC[$qqIdx] ?? '') ?: null,
                                'choice_d' => trim($qqChoiceD[$qqIdx] ?? '') ?: null,
                                'correct_ans' => strtolower($qqCorrect[$qqIdx] ?? 'a'),
                            ]);
                        }
                    }

                    // ── FLASHCARDS ──
                    $fcFronts = $_POST['flashcard_front'][$modIdx][$lesIdx] ?? [];
                    $fcBacks = $_POST['flashcard_back'][$modIdx][$lesIdx] ?? [];
                    $fcTypes = $_POST['flashcard_type'][$modIdx][$lesIdx] ?? [];

                    foreach ($fcFronts as $fcIdx => $fcFront) {
                        $fcFront = trim($fcFront);
                        $fcBack = trim($fcBacks[$fcIdx] ?? '');
                        if (!$fcFront || !$fcBack)
                            continue;
                        $teacherModel->insertInteractiveContent($lessonId, 'flashcard', [
                            'card_type' => $fcTypes[$fcIdx] ?? 'term_definition',
                            'card_front' => $fcFront,
                            'card_back' => $fcBack,
                        ]);
                    }
                }
            }

            $hasSkipped = !empty($skipped['im_modules']) || !empty($skipped['lessons']);
            if ($hasSkipped)
                $_SESSION['save_skipped'] = $skipped;
            $_SESSION['save_success'] = true;

            header("Location: {$redirectBack}");
            exit;
        }

        // Fallback — unknown save_type
        header("Location: {$redirectBack}&saved=stream");
        exit;
    }

    public function view_modules_admin()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
            header("Location: ?url=login");
            exit;
        }

        $teacherModel = new Teacher();
        $subjectId = isset($_GET['subject_id']) ? (int) $_GET['subject_id'] : 0;

        // Super admin views ALL modules regardless of teacher
        $subjectInfo = $subjectId ? $teacherModel->getSubjectWithGrade($subjectId) : null;
        $modules = $subjectId ? $teacherModel->getInteractiveModulesWithCount($subjectId) : [];

        extract([
            'subjectId' => $subjectId,
            'subjectInfo' => $subjectInfo,
            'modules' => $modules,
            'teacherModel' => $teacherModel,   // needed inside module.php for getLessonsByModule()
        ]);

        require "../super_admin_folder/module.php";
    }

    // ── subject_lessons_admin ───────────────────────────────────
// Mirrors subject_lessons_teacher.
// Route: ?url=subject_lessons_admin&subject_id=X&id=MODULE_ID&lesson=LESSON_ID
// View:  ../super_admin_folder/lessons.php
// ────────────────────────────────────────────────────────────
    public function subject_lessons_admin()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
            header("Location: ?url=login");
            exit;
        }

        extract($this->loadLessonPreview('admin'));
        require "../super_admin_folder/subject_lessons.php";
    }
}