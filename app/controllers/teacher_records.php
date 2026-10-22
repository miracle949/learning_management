<?php

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require_once __DIR__ . '/../../vendor/autoload.php';

require_once "../app/models/Grade_level.php";
require_once "../app/models/subjects.php";
require_once "../app/models/Teacher.php";

class teacher_records
{
    public $subjectModel, $gradeLevel, $teacherModel;

    public function __construct()
    {
        $this->subjectModel = new subjects();
        $this->gradeLevel = new Grade_level();
        $this->teacherModel = new Teacher();
    }

    public function ClassView()
    {
        $teacher_id = $_SESSION['teacher_id'] ?? null;

        $user_id = $_SESSION['user_id'] ?? null;

        $result = $this->teacherModel->getTeacherIdByUserId($user_id);
        $teacher_id = $result['teacher_id'] ?? null;

        if (!$teacher_id) {
            die("Teacher record not found.");
        }

        $_SESSION['teacher_id'] = $teacher_id;

        $classes = $this->teacherModel->getTeacherClasses($teacher_id);
        $stats = $this->teacherModel->getTeacherStats($teacher_id);
        $totalStudents = array_sum(array_column($classes, 'student_count'));
        $teacherInfo = ['name' => $_SESSION['teacher_name'] ?? $_SESSION['name'] ?? 'Teacher'];

        require_once "../teacher_folder/classes.php"; // ← which classes.php loads here?
    }

    public function teacherDashboard()
    {
        date_default_timezone_set('Asia/Manila'); // overdue check uses PHP time

        $teacher_id = $_SESSION['teacher_id'] ?? null;

        if (!$teacher_id) {
            $user_id = $_SESSION['user_id'] ?? null;
            if (!$user_id) {
                header("Location: /learning_management/public/?url=login");
                exit;
            }
            $result = $this->teacherModel->getTeacherIdByUserId($user_id);
            $teacher_id = $result['teacher_id'] ?? null;
            if (!$teacher_id)
                die("Teacher record not found.");
            $_SESSION['teacher_id'] = $teacher_id;
        }

        $classes = $this->teacherModel->getTeacherClasses($teacher_id);
        $stats = $this->teacherModel->getTeacherStats($teacher_id);
        $totalStudents = array_sum(array_column($classes, 'student_count'));
        $submittedCount = $this->teacherModel->getTotalSubmittedAssignments($teacher_id);
        $submittedAssignments = $this->teacherModel->getSubmittedAssignmentsByTeacher($teacher_id);
        $progressTrend = $this->teacherModel->getWeeklyProgressTrend($teacher_id);
        $progressStats = $this->teacherModel->getProgressStats($teacher_id);
        $recentMaterials = $this->teacherModel->getRecentLearningMaterials($teacher_id);
        $progressOverview = $this->teacherModel->getClassProgressOverview($teacher_id);
        $teacherInfo = ['name' => $_SESSION['teacher_name'] ?? $_SESSION['name'] ?? 'Teacher'];

        // what teacher.php actually reads
        $pendingCount = $this->teacherModel->countPendingSubmissions($teacher_id);
        $pendingList = $this->teacherModel->getPendingReviewSubmissions($teacher_id, 100);
        $upcomingList = $this->teacherModel->getUpcomingAssignments($teacher_id, 7, 50);
        $upcomingCount = count(array_unique(array_column($upcomingList, 'id')));
        $teacherAnnouncements = $this->teacherModel->getAnnouncementsByTeacher($teacher_id);
        $batchInfo = $this->teacherModel->getTeacherBatchInfo($teacher_id);

        // MISSING CLASSWORKS — overdue work students haven't submitted
        // (seatwork, quiz, exam, activity, homework, performance task)
        $missingList = $this->teacherModel->getMissingClassworks((int) $teacher_id, 100);

        // Students' scores in interactive lessons (quiz + games), per class
        $interactiveResults = $this->teacherModel->getInteractiveResultsForTeacher((int) $teacher_id, 200);

        require_once "../app/view/teacher.php";
    }

    // ── AJAX endpoint used by student_users.php to refresh the Enrolled
    //    Students / Masterlist tables in place — no full page reload.
    //    GET ?url=student_users_search&tab=enrolled|masterlist&... filters
    //    Returns: { success, rows_html, pagination_html, total, stats? }
    //    Builds its own HTML below (no external partial files needed).

    // ── HTML builders used by studentRecordsAjax() (self-contained, no
    //    external files — must stay in sync with admin_folder/student_users.php) ──

    public function create_super_admin_Teacher()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $password = '12345678';
            $pairs = $_POST['pairs'] ?? [];

            if ($name === '' || $username === '') {
                $_SESSION['flash'] = ['type' => 'error', 'message' => 'Name and username are required.', 'page' => 'teacher_users'];
                header("Location: /learning_management/public/?url=teacher_users");
                exit;
            }

            $teacher_id = $this->teacherModel->createTeacher($name, $username, $password);

            if (!empty($pairs)) {
                $this->teacherModel->assignPairs($teacher_id, $pairs);
            }

            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Teacher created successfully.',
                'page' => 'super_admin_teacher_users'  // ✅ this one is actually correct already
            ];
            header("Location: /learning_management/public/?url=super_admin_teacher_users");
            exit;
        }
    }
    public function RecentStudents()
    {
        $grade11Subjects = $this->subjectModel->getGrade11Subjects();
        $grade12Subjects = $this->subjectModel->getGrade12Subjects();
        $grade11Sections = $this->gradeLevel->getGrade11Sections();
        $grade12Sections = $this->gradeLevel->getGrade12Sections();
        $teachers = $this->teacherModel->getAllTeachers();
        $recentStudents = $this->teacherModel->getRecentStudents(5);

        require_once "../app/view/admin.php";
    }

    public function save_grade()
    {
        $teacherModel = new Teacher();

        $submission_id = (int) ($_POST['submission_id'] ?? 0);
        $student_id = (int) ($_POST['student_id'] ?? 0);
        $points_earned = (int) ($_POST['points_earned'] ?? 0);
        $feedback = trim($_POST['feedback'] ?? '');
        $assignment_id = (int) ($_POST['assignment_id'] ?? 0);
        $subject_id = (int) ($_POST['subject_id'] ?? 0);
        $grade_id = (int) ($_POST['grade_id'] ?? 0);
        $section_id = (int) ($_POST['section_id'] ?? 0);
        $fromRecords = (($_POST['from'] ?? '') === 'records');

        if ($submission_id) {
            // student already has a submission row: update it
            $teacherModel->saveGrade($submission_id, $points_earned, $feedback);
        } elseif ($student_id && $assignment_id) {
            // student never turned anything in: create the row with the grade
            $teacherModel->saveGradeByStudent($assignment_id, $student_id, $points_earned, $feedback);
        }

        // keep the Records grid in sync with the new grade
        $teacher_id = $_SESSION['teacher_id'] ?? 0;
        if (!$teacher_id) {
            $result = $teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacher_id = (int) ($result['teacher_id'] ?? 0);
            $_SESSION['teacher_id'] = $teacher_id;
        }
        if ($teacher_id && $subject_id && $section_id) {
            $teacherModel->refreshClassRecords($subject_id, $section_id, (int) $teacher_id);
        }

        header("Location: /learning_management/public/?url=works"
            . "&assignment_id={$assignment_id}"
            . "&subject_id={$subject_id}"
            . "&grade_id={$grade_id}"
            . "&section_id={$section_id}"
            . ($fromRecords ? '&from=records' : '')
            . "&student_id={$student_id}");
        exit;
    }

    public function update_super_admin_Teacher()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: /learning_management/public/?url=teacher_users");
            exit;
        }

        $redirectTo = $_SERVER['HTTP_REFERER']
            ?? "/learning_management/public/?url=teacher_users";

        $urlPage = 'teacher_users';
        if (str_contains($redirectTo, 'super_admin_teacher_users')) {
            $urlPage = 'super_admin_teacher_users';
        }

        $teacher_id = (int) ($_POST['teacher_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $pairs = $_POST['pairs'] ?? [];
        $teacher_status = trim($_POST['teacher_status'] ?? 'Active');

        if (!$teacher_id) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid teacher ID.', 'page' => $urlPage];
            header("Location: " . $redirectTo);
            exit;
        }

        if ($name === '' || $username === '') {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Name and username are required.', 'page' => $urlPage];
            header("Location: " . $redirectTo);
            exit;
        }

        $this->teacherModel->updateTeacherInfo($teacher_id, $name, $username);

        // CURRENT (broken):
        // FIXED:
        if ($teacher_status === 'Not Active') {
            // Delete all assignments → class_count = 0 → status shows "Not Active"
            $this->teacherModel->deleteTeacherAssignments($teacher_id);
        } else {
            // Delete then reassign with new pairs
            $this->teacherModel->deleteTeacherAssignments($teacher_id);
            if (!empty($pairs)) {
                $this->teacherModel->assignPairs($teacher_id, $pairs);
            }
        }

        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Teacher updated successfully.',
            'page' => $urlPage
        ];
        header("Location: " . $redirectTo);
        exit;
    }

    public function bulk_approve_students()
    {
        header('Content-Type: application/json');
        $studentIds = $_POST['student_ids'] ?? [];

        if (empty($studentIds)) {
            echo json_encode(['success' => false, 'message' => 'No students selected.']);
            exit;
        }

        $studentIds = array_map('intval', $studentIds);
        $this->teacherModel->bulkApproveStudents($studentIds);

        echo json_encode(['success' => true]);
        exit;
    }

    public function update_super_admin_Student()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $student_id = (int) ($_POST['student_id'] ?? 0);
            $user_id = (int) ($_POST['user_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $status = trim($_POST['status'] ?? '');
            $grade_level_id = (int) ($_POST['grade_level_id'] ?? 0);
            $section_id = (int) ($_POST['section_id'] ?? 0);
            $student_LRN = trim($_POST['student_LRN'] ?? '');
            $decline_reason = trim($_POST['decline_reason'] ?? '');

            // Always use session user_id as approver
            $approver_id = (int) ($_SESSION['user_id'] ?? 0);

            // Use the model properly — no reflection hack
            require_once "../app/models/SuperAdmin.php";
            $superAdminModel = new SuperAdmin();

            $superAdminModel->updateStudentApproval(
                $student_id,
                $grade_level_id,
                $section_id,
                $student_LRN,
                $status,
                $decline_reason,
                $approver_id,   // ← always pass this
                $user_id,
                $name,
                $email
            );

            if ($status === 'Approved') {
                $message = "Student approved successfully.";
                $this->sendStatusEmail($email, $name, 'Approved');
            } elseif ($status === 'Rejected') {
                $message = "Student rejected successfully.";
                $this->sendStatusEmail($email, $name, 'Rejected', $decline_reason);
            } else {
                $message = "Student updated successfully.";
            }

            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => $message,
                'page' => 'super_admin_student_users'
            ];

            header("Location: /learning_management/public/?url=super_admin_student_users");
            exit;
        }
    }

    public function getAllPendingIds()
    {
        header('Content-Type: application/json');
        $ids = $this->teacherModel->getAllPendingStudentIds();
        echo json_encode(['ids' => $ids]);
        exit;
    }

    // ── Email helper ──────────────────────────────────────────────
    private function sendStatusEmail(string $to, string $studentName, string $status, string $reason = ''): void
    {

        $isApproved = $status === 'Approved';

        $headingText = $isApproved ? 'Account Approved' : 'Account Rejected';

        $emailSubject = $isApproved
            ? 'iLearn – Your account has been approved!'
            : 'iLearn – Your account was not approved';

        $accentColor = $isApproved ? '#00C950' : '#e53e3e';
        $iconEmoji = $isApproved ? '✅' : '❌';
        $headingText = $isApproved ? 'Account Approved' : 'Account rejected';
        $bodyText = $isApproved
            ? 'Great news! Your student account on <strong>iLearn</strong> has been <strong>approved</strong>. You can now log in and start accessing your classes and modules.'
            : 'We regret to inform you that your student account on <strong>iLearn</strong> has been <strong>rejected</strong>. You will need to create a new account to continue.';
        $ctaLabel = '';
        if ($isApproved) {
            $ctaLabel = 'Log In to iLearn';
        }
        $ctaUrl = $isApproved
            ? 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . '/learning_management/public/?url=login'
            : 'mailto:admin@ilearn.edu';

        // ── Reason block (only for declined + reason provided) ──
        $reasonBlock = '';
        if (!$isApproved && $reason !== '') {
            $reasonBlock = "
        <tr>
          <td style='padding: 0 36px 24px;'>
            <table cellpadding='0' cellspacing='0' width='100%'>
              <tr>
                <td style='background:#fff5f5;border:1px solid #fecdd3;border-radius:10px;padding:16px 20px;'>
                  <p style='margin:0 0 6px;font-size:11px;font-weight:700;color:#991b1b;
                             text-transform:uppercase;letter-spacing:.8px;'>
                    Reason for Rejection
                  </p>
                  <p style='margin:0;font-size:14px;color:#374151;line-height:1.6;'>
                    " . htmlspecialchars($reason) . "
                  </p>
                </td>
              </tr>
            </table>
          </td>
        </tr>";
        }

        $emailBody = "
    <html>
    <body style='margin:0;padding:0;background:#f0f2f5;font-family:Segoe UI,system-ui,sans-serif;'>
      <table width='100%' cellpadding='0' cellspacing='0' style='padding:40px 20px;'>
        <tr><td align='center'>
          <table width='520' cellpadding='0' cellspacing='0'
                 style='background:#fff;border-radius:16px;overflow:hidden;
                        box-shadow:0 8px 40px rgba(0,0,0,.10);'>

            <!-- Header -->
            <tr>
              <td style='background:{$accentColor};padding:32px 36px;text-align:center;'>
                <div style='font-size:32px;'>{$iconEmoji}</div>
                <div style='font-size:22px;font-weight:800;color:#fff;margin-top:8px;'>
                  {$headingText}
                </div>
              </td>
            </tr>

            <!-- Body -->
            <tr>
              <td style='padding:32px 36px 20px;'>
                <p style='font-size:16px;color:#111827;font-weight:700;margin:0 0 6px;'>
                  Hi " . htmlspecialchars($studentName) . " 👋
                </p>
                <p style='font-size:14px;color:#6b7280;margin:0;line-height:1.6;'>
                  {$bodyText}
                </p>
              </td>
            </tr>

            <!-- Reason block (injected here if declined) -->
            {$reasonBlock}

            <!-- CTA -->
            <tr>
                <td align='center' style='padding:8px 0;'>
                    
                </td>
            </tr>
            <!-- Footer -->
            <tr>
              <td style='background:#f9fafb;border-top:1px solid #e4e7eb;
                          padding:16px 36px;text-align:center;'>
                <p style='font-size:12px;color:#9ca3af;margin:0;'>
                  &copy; " . date('Y') . " iLearn &mdash; All rights reserved.
                </p>
              </td>
            </tr>

          </table>
        </td></tr>
      </table>
    </body>
    </html>";

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'rogelioamoyan123@gmail.com';
            $mail->Password = 'cmdq rxjr sufp hnul';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;

            $mail->setFrom('rogelioamoyan123@gmail.com', 'iLearn');
            $mail->addAddress($to, $studentName);
            $mail->isHTML(true);
            $mail->Subject = $emailSubject;
            $mail->Body = $emailBody;
            $mail->AltBody = $isApproved
                ? "Your iLearn account has been approved. Log in at: {$ctaUrl}"
                : "Your iLearn account has been reject." . ($reason ? " Reason: {$reason}" : '') . " Register your account again.";

            $mail->send();

        } catch (Exception $e) {
            error_log("[iLearn] Status email failed for {$to}: " . $mail->ErrorInfo);
            error_log("[iLearn] Exception: " . $e->getMessage());
        }
    }

    public function update_due_date()
    {
        ob_start();

        header('Content-Type: application/json');

        $assignmentId = (int) ($_POST['assignment_id'] ?? 0);
        $dueDate = trim($_POST['due_date'] ?? '');
        $dueTime = trim($_POST['due_time'] ?? '23:59:00');

        if (!$assignmentId || !$dueDate) {
            echo json_encode(['success' => false, 'message' => 'Invalid data.']);
            exit;
        }

        $result = $this->teacherModel->updateAssignmentDueDate($assignmentId, $dueDate, $dueTime);

        if ($result) {
            echo json_encode([
                'success' => true,
                'formatted' => date('M d, h:i A', strtotime($dueDate . ' ' . $dueTime))
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Update failed.']);
        }
        exit;
    }

    public function reportsPage()
    {
        $teacher_id = $_SESSION['teacher_id'] ?? null;
        if (!$teacher_id) {
            $user_id = $_SESSION['user_id'] ?? null;
            $result = $this->teacherModel->getTeacherIdByUserId($user_id);
            $teacher_id = $result['teacher_id'] ?? null;
            if (!$teacher_id)
                die("Teacher record not found.");
            $_SESSION['teacher_id'] = $teacher_id;
        }

        $subjectId = (int) ($_GET['subject_id'] ?? 0);
        $sectionId = (int) ($_GET['section_id'] ?? 0);

        $filterOptions = $this->teacherModel->getTeacherSubjectsForReports($teacher_id);
        $progressSummary = $this->teacherModel->getStudentProgressSummary($teacher_id, $subjectId, $sectionId);

        $teacherInfo = ['name' => $_SESSION['teacher_name'] ?? $_SESSION['name'] ?? 'Teacher'];

        extract([
            'teacherInfo' => $teacherInfo,
            'filterOptions' => $filterOptions,
            'progressSummary' => $progressSummary,
            'selectedSubjectId' => $subjectId,
            'selectedSectionId' => $sectionId,
        ]);

        require_once "../teacher_folder/reports.php";
    }

    // AJAX — drill-down detail for one student
    public function progressDetailAjax()
    {
        header('Content-Type: application/json');
        $studentId = (int) ($_GET['student_id'] ?? 0);
        $subjectId = (int) ($_GET['subject_id'] ?? 0);
        $sectionId = (int) ($_GET['section_id'] ?? 0);

        $teacher_id = $_SESSION['teacher_id'] ?? null;
        if (!$teacher_id) {
            $result = $this->teacherModel->getTeacherIdByUserId($_SESSION['user_id'] ?? 0);
            $teacher_id = $result['teacher_id'] ?? null;
        }

        if (!$studentId || !$subjectId || !$teacher_id) {
            echo json_encode(['success' => false, 'message' => 'Missing student or subject.']);
            exit;
        }

        $rows = $this->teacherModel->getStudentProgressDetail($studentId, $subjectId, (int) $teacher_id, $sectionId);
        echo json_encode(['success' => true, 'rows' => $rows]);
        exit;
    }
}