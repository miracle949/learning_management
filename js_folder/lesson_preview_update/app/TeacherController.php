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
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $user_id = $_SESSION['user_id'];
        $teacher_id = $this->user->getTeacherId($user_id);
        $teacherInfo = $this->user->getTeacherInfo($user_id);

        $teacherModel = new Teacher();

        // Store teacher_id in session for reuse
        $_SESSION['teacher_id'] = $teacher_id;

        $classes = $teacherModel->getTeacherClassesPerSection($teacher_id);
        $stats = $this->user->getTeacherStats($teacher_id);
        $totalStudents = $teacherModel->getEnrolledStudentsByTeacher($teacher_id);
        $submittedCount = $teacherModel->getTotalSubmittedAssignments($teacher_id);
        $upcomingAssignments = $teacherModel->getUpcomingAssignments($teacher_id);
        $teacherAnnouncements = $teacherModel->getAnnouncementsByTeacher($teacher_id);

        extract([
            'teacherInfo' => $teacherInfo,
            'classes' => $classes,
            'stats' => $stats,
            'totalStudents' => $totalStudents,
            'submittedCount' => $submittedCount,
            'upcomingAssignments' => $upcomingAssignments,
            'teacherAnnouncements' => $teacherAnnouncements,
        ]);

        require "../app/view/teacher.php";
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
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }
        $teacherModel = new Teacher();
        $subject_id = (int) ($_POST['subject_id'] ?? 0);
        $grade_level_id = (int) ($_POST['grade_level_id'] ?? 0);
        $section_id = (int) ($_POST['section_id'] ?? 0);

        $teacher_id = $_SESSION['teacher_id'] ?? 0;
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
        $due_times = $_POST['assignment_due_time'] ?? [];   // ← ADD THIS
        $points_arr = $_POST['assignment_points'] ?? [];
        $files = $_FILES['assignment_file'] ?? [];

        foreach ($titles as $i => $title) {
            if (empty(trim($title)))
                continue;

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

            $teacherModel->insertAssignment(
                $subject_id,
                $section_id,          // ← ADD THIS (already in $_POST)
                $teacher_id,
                trim($types[$i] ?? 'seatwork'),
                trim($title),
                trim($descriptions[$i] ?? ''),
                trim($tasks[$i] ?? ''),
                trim($instructions[$i] ?? ''),
                trim($due_dates[$i] ?? '') ?: null,
                $due_time,
                (int) ($points_arr[$i] ?? 100),
                $fileName,
                $filePath,
                $fileType
            );
        }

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
        }

        header("Location: /learning_management/public/?url=teacher_class&id={$subject_id}&grade_id={$grade_level_id}&section_id={$section_id}&saved=classwork");
        exit;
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

        $subjectInfo = $subjectId ? $teacherModel->getSubjectWithGrade($subjectId) : null;

        // Only THIS teacher's own interactive modules for this subject
        $modules = $subjectId ? $teacherModel->getInteractiveModulesWithCount($subjectId, $teacher_id, $sectionId) : [];

        // Resolve the section that was clicked on module_teacher.php, for the banner
        $sectionInfo = ($sectionId > 0)
            ? $teacherModel->getClassInfo($subjectId, $gradeLevelId, $sectionId)
            : null;

        extract([
            'subjectId' => $subjectId,
            'gradeLevelId' => $gradeLevelId,
            'sectionId' => $sectionId,
            'sectionInfo' => $sectionInfo,
            'subjectInfo' => $subjectInfo,
            'teacherModel' => $teacherModel,
            'modules' => $modules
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

        $teacher_id = $_SESSION['teacher_id'] ?? 0;
        if (!$teacher_id) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacher_id = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacher_id;
        }

        extract(['subject' => $subject, 'teacher_id' => $teacher_id]);
        require "../teacher_folder/create_module.php";
    }

    public function save_module()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
            header("Location: ?url=login");
            exit;
        }

        $teacherModel = new Teacher();
        $subject_id = (int) ($_POST['subject_id'] ?? 0);
        $grade_level_id = (int) ($_POST['grade_level_id'] ?? 0);
        $section_id = (int) ($_POST['section_id'] ?? 0);

        $teacher_id = $_SESSION['teacher_id'] ?? 0;
        if (!$teacher_id) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacher_id = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacher_id;
        }

        if (!$subject_id || !$teacher_id) {
            header("Location: /learning_management/public/?url=modules_teacher");
            exit;
        }

        $skipped = ['im_modules' => [], 'lessons' => []];
        $baseUpload = dirname(__DIR__, 2) . '/uploads/';
        $imageDir = $baseUpload . 'lessons/images/';

        if (!is_dir($imageDir)) {
            mkdir($imageDir, 0755, true);
        }

        $moduleTitles = $_POST['module_title'] ?? [];
        $moduleDescriptions = $_POST['module_description'] ?? [];
        $blocksData = $_POST['blocks'] ?? [];
        $blockImages = $_FILES['block_image'] ?? null;
        $dragDropItemImages = $_FILES['dragdrop_item_image'] ?? null;

        foreach ($moduleTitles as $modIdx => $modTitle) {
            if (empty(trim($modTitle)))
                continue;

            $existingIMCount = $teacherModel->countInteractiveModules($subject_id, $section_id);
            $imModuleNumber = $existingIMCount + $modIdx + 1;
            $numberedIMTitle = 'Module ' . $imModuleNumber . ': ' . trim($modTitle);

            $imResult = $teacherModel->insertInteractiveModule(
                $subject_id,
                $numberedIMTitle,
                trim($moduleDescriptions[$modIdx] ?? ''),
                $imModuleNumber,
                $teacher_id,
                $section_id          // module belongs to this section only
            );
            $interactiveModuleId = $imResult['id'] ?? null;
            if (!$interactiveModuleId)
                continue;
            if ($imResult['existed'])
                $skipped['im_modules'][] = $numberedIMTitle;

            $lessonTitles = $_POST['lesson_title'][$modIdx] ?? [];
            $lessonTopics = $_POST['lesson_topic'][$modIdx] ?? [];

            foreach ($lessonTitles as $lesIdx => $lesTitle) {
                if (empty(trim($lesTitle)))
                    continue;

                $existingLesCount = $teacherModel->countLessons($interactiveModuleId);
                $lessonNumber = $existingLesCount + $lesIdx + 1;
                $numberedLesTitle = 'Lesson ' . $lessonNumber . ': ' . trim($lesTitle);

                // content is left blank here — the lesson's body is now
                // made up of ordered "text" blocks stored in
                // tbl_interactive_contents, not a single content column.
                $lesResult = $teacherModel->insertLesson(
                    $interactiveModuleId,
                    $numberedLesTitle,
                    trim($lessonTopics[$lesIdx] ?? ''),
                    ''
                );
                $lessonId = $lesResult['id'] ?? null;
                if (!$lessonId)
                    continue;
                if ($lesResult['existed'])
                    $skipped['lessons'][] = $numberedLesTitle . ' (in ' . $numberedIMTitle . ')';

                $lessonBlocks = $blocksData[$modIdx][$lesIdx] ?? [];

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

                        // ── IMAGE ──
                        case 'image':
                            $groupTitle = trim($block['image_title'] ?? '');
                            $imgNames = $blockImages['name'][$modIdx][$lesIdx][$blockIdx] ?? [];
                            foreach ($imgNames as $imgIdx => $imgName) {
                                $file = [
                                    'name' => $blockImages['name'][$modIdx][$lesIdx][$blockIdx][$imgIdx] ?? null,
                                    'tmp_name' => $blockImages['tmp_name'][$modIdx][$lesIdx][$blockIdx][$imgIdx] ?? null,
                                    'error' => $blockImages['error'][$modIdx][$lesIdx][$blockIdx][$imgIdx] ?? UPLOAD_ERR_NO_FILE,
                                    'size' => $blockImages['size'][$modIdx][$lesIdx][$blockIdx][$imgIdx] ?? 0,
                                ];
                                if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || empty($file['name']))
                                    continue;
                                if (($file['size'] ?? 0) > 5 * 1024 * 1024)
                                    continue;
                                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']))
                                    continue;
                                $uniqueName = uniqid('img_') . '.' . $ext;
                                if (move_uploaded_file($file['tmp_name'], $imageDir . $uniqueName)) {
                                    $teacherModel->insertInteractiveContent($lessonId, 'image', [
                                        'title' => $groupTitle !== '' ? $groupTitle : null,
                                        'file_path' => '/learning_management/uploads/lessons/images/' . $uniqueName,
                                        'file_name' => $file['name'],
                                        'file_type' => $ext,
                                        'sort_order' => $sortOrder,
                                    ]);
                                }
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

                        // ── QUIZ (one block = one quiz, N questions) ──
                        case 'quiz':
                            $qzTitle = trim($block['quiz_title'] ?? '');
                            if ($qzTitle === '')
                                break;
                            $questions = $block['questions'] ?? [];
                            foreach ($questions as $q) {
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
                                ]);
                            }
                            break;

                        // ── ACTIVITY (one block = one activity, N questions) ──
                        case 'activity':
                            $actTitle = trim($block['activity_title'] ?? '');
                            if ($actTitle === '')
                                break;
                            $questions = $block['questions'] ?? [];
                            foreach ($questions as $q) {
                                $qText = trim($q['text'] ?? '');
                                if ($qText === '')
                                    continue;
                                $qType = $q['type'] ?? 'essay';
                                $teacherModel->insertInteractiveContent($lessonId, 'activity', [
                                    'title' => $actTitle,
                                    'instructions' => trim($block['activity_instructions'] ?? ''),
                                    'total_points' => (int) ($block['activity_points'] ?? 0),
                                    'question' => $qText,
                                    'question_type' => $qType,
                                    'model_answer' => $qType === 'essay' ? (trim($q['essay_answer'] ?? '') ?: null) : null,
                                    'choice_a' => $qType === 'multiple_choice' ? (trim($q['choice_a'] ?? '') ?: null) : null,
                                    'choice_b' => $qType === 'multiple_choice' ? (trim($q['choice_b'] ?? '') ?: null) : null,
                                    'choice_c' => $qType === 'multiple_choice' ? (trim($q['choice_c'] ?? '') ?: null) : null,
                                    'choice_d' => $qType === 'multiple_choice' ? (trim($q['choice_d'] ?? '') ?: null) : null,
                                    'correct_ans' => $qType === 'multiple_choice' ? (strtolower($q['correct'] ?? 'a') ?: null) : null,
                                    'sort_order' => $sortOrder,
                                ]);
                            }
                            break;

                        // ── FLASHCARD (one block = N cards) ──
                        case 'flashcard':
                            $cards = $block['cards'] ?? [];
                            foreach ($cards as $c) {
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

                        // ── DRAG & DROP (one block = one matching game) ──
                        case 'drag_drop':
                            $gameTitle = trim($block['dragdrop_title'] ?? '');
                            if ($gameTitle === '')
                                break;
                            $gameInstructions = trim($block['dragdrop_instructions'] ?? '');

                            // cat_id -> [label, description] lookup
                            $catMap = [];
                            foreach (($block['categories'] ?? []) as $cat) {
                                $label = trim($cat['label'] ?? '');
                                $catId = $cat['cat_id'] ?? '';
                                if ($label === '' || $catId === '')
                                    continue;
                                $catMap[$catId] = [
                                    'label' => $label,
                                    'description' => trim($cat['description'] ?? ''),
                                ];
                            }

                            foreach (($block['items'] ?? []) as $itemIdx => $item) {
                                $itemLabel = trim($item['label'] ?? '');
                                if ($itemLabel === '')
                                    continue;
                                $catId = $item['cat_id'] ?? '';
                                $categoryInfo = $catMap[$catId] ?? null;
                                if ($categoryInfo === null)
                                    continue; // item pointing at a deleted/unnamed category — skip

                                $categoryLabel = $categoryInfo['label'];
                                $categoryDescription = $categoryInfo['description'];
                                $itemSubtitle = trim($item['subtitle'] ?? '');

                                // ── handle optional item image ──
                                $itemImagePath = null;
                                $imgErr = $dragDropItemImages['error'][$modIdx][$lesIdx][$blockIdx][$itemIdx] ?? UPLOAD_ERR_NO_FILE;
                                if ($imgErr === UPLOAD_ERR_OK) {
                                    $imgFileName = $dragDropItemImages['name'][$modIdx][$lesIdx][$blockIdx][$itemIdx] ?? '';
                                    $imgTmpName = $dragDropItemImages['tmp_name'][$modIdx][$lesIdx][$blockIdx][$itemIdx] ?? '';
                                    $imgSize = $dragDropItemImages['size'][$modIdx][$lesIdx][$blockIdx][$itemIdx] ?? 0;
                                    $imgExt = strtolower(pathinfo($imgFileName, PATHINFO_EXTENSION));

                                    if ($imgSize <= 5 * 1024 * 1024 && in_array($imgExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                                        $uniqueImgName = uniqid('ddi_') . '.' . $imgExt;
                                        if (move_uploaded_file($imgTmpName, $imageDir . $uniqueImgName)) {
                                            $itemImagePath = '/learning_management/uploads/lessons/images/' . $uniqueImgName;
                                        }
                                    }
                                }

                                $teacherModel->insertInteractiveContent($lessonId, 'drag_drop', [
                                    'title' => $gameTitle,
                                    'instructions' => $gameInstructions !== '' ? $gameInstructions : null,
                                    'dragdrop_item_label' => $itemLabel,
                                    'dragdrop_item_subtitle' => $itemSubtitle !== '' ? $itemSubtitle : null,
                                    'dragdrop_item_image' => $itemImagePath,
                                    'dragdrop_category' => $categoryLabel,
                                    'dragdrop_category_description' => $categoryDescription !== '' ? $categoryDescription : null, // NEW
                                    'sort_order' => $sortOrder,
                                ]);
                            }
                            break;
                        // ── ARRANGE THE STEPS (one block = one sequencing game) ──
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
                                ]);
                            }
                            break;

                        // ── CONNECT THE DOTS (one block = one pair-matching game) ──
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
                                ]);
                            }
                            break;
                    }
                }
            }
        }

        $hasSkipped = !empty($skipped['im_modules']) || !empty($skipped['lessons']);
        if ($hasSkipped)
            $_SESSION['save_skipped'] = $skipped;
        $_SESSION['save_success'] = true;

        header("Location: /learning_management/public/?url=view_modules_teacher&subject_id={$subject_id}"
            . ($grade_level_id ? "&grade_id={$grade_level_id}" : '')
            . ($section_id ? "&section_id={$section_id}" : '')
            . "&saved=1");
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
            'contentBlocks' => [], 'flashcards' => [], 'activityData' => [], 'quizData' => [],
            'dragDropData' => [], 'arrangeStepsData' => [], 'connectPairsData' => [],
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
        $subject_id = (int) ($_POST['subject_id'] ?? 0);
        $grade_level_id = (int) ($_POST['grade_level_id'] ?? 0);
        $section_id = (int) ($_POST['section_id'] ?? 0);
        $save_type = trim($_POST['save_type'] ?? '');

        $teacher_id = $_SESSION['teacher_id'] ?? 0;
        if (!$teacher_id) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacher_id = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacher_id;
        }

        $redirectBack = "/learning_management/public/?url=teacher_class"
            . "&id={$subject_id}&grade_id={$grade_level_id}&section_id={$section_id}";

        // ── CLASSES FEED (plain modules with optional PDF/file attachments) ──
        if ($save_type === 'classes_feed') {

            $cfTitles = $_POST['cf_module_title'] ?? [];
            $cfDescriptions = $_POST['cf_module_description'] ?? [];
            $cfFiles = $_FILES['cf_module_pdf'] ?? [];

            $uploadDir = dirname(__DIR__, 2) . '/uploads/modules/';
            if (!is_dir($uploadDir))
                mkdir($uploadDir, 0755, true);

            foreach ($cfTitles as $idx => $title) {
                $title = trim($title);
                if (!$title)
                    continue;

                $moduleId = $teacherModel->insertCFModule(
                    $subject_id,
                    $section_id,    // ← ADD THIS
                    $teacher_id,
                    $title,
                    trim($cfDescriptions[$idx] ?? '')
                );

                if (!$moduleId)
                    continue;

                // Handle multiple file attachments per module
                $fileNames = $cfFiles['name'][$idx] ?? [];
                $fileTmps = $cfFiles['tmp_name'][$idx] ?? [];
                $fileErrors = $cfFiles['error'][$idx] ?? [];
                $fileSizes = $cfFiles['size'][$idx] ?? [];

                foreach ($fileNames as $fIdx => $originalName) {
                    if (($fileErrors[$fIdx] ?? 1) !== UPLOAD_ERR_OK)
                        continue;
                    if (empty($originalName))
                        continue;
                    if (($fileSizes[$fIdx] ?? 0) > 50 * 1024 * 1024)
                        continue; // 50 MB max

                    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
                    $uniqueName = uniqid() . '_' . $originalName;
                    $destPath = $uploadDir . $uniqueName;

                    if (move_uploaded_file($fileTmps[$fIdx], $destPath)) {
                        $teacherModel->insertModuleMaterial(
                            $moduleId,
                            $originalName,
                            'uploads/modules/' . $uniqueName,
                            $ext,
                            $fileSizes[$fIdx] ?? 0
                        );
                    }
                }
            }

            $_SESSION['save_success'] = true;
            header("Location: {$redirectBack}&saved=stream");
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