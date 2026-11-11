<?php

require_once "../core/Model.php";
require_once "../app/models/Admin.php";
require_once "../app/models/Grade_level.php";
require_once "../app/models/subjects.php";
require_once "../app/models/Teacher.php";

class AdminController
{
    public $adminModel, $subjectModel, $gradeLevel;

    public function __construct()
    {
        $this->adminModel = new Admin();
        $this->subjectModel = new subjects();
        $this->gradeLevel = new Grade_level();
    }

    public function index()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            header("Location: ?url=login");
            exit;
        }

        [$academicYears, $selectedYear, $yStart, $yEnd] = $this->resolveAcademicYear();

        $totalStudents = $this->adminModel->countAllStudentsFiltered('', '', '', '', '', '', $yStart, $yEnd);
        $totalTeachers = $this->adminModel->getTotalTeachers();
        $totalSubjects = $this->adminModel->getTotalSubjects();
        $totalSections = $this->adminModel->getTotalSections();

        if ($selectedYear) {
            $t = $this->adminModel->countTeachersCreatedBetween($yStart, $yEnd);
            $c = $this->adminModel->countSectionsActiveBetween($yStart, $yEnd);
            if ($t !== null)
                $totalTeachers = $t;
            if ($c !== null)
                $totalSections = $c;
        }

        $masterlistStatus = $this->adminModel->getMasterlistStatusCounts($yStart, $yEnd);
        $pendingMasterlistCount = $masterlistStatus['pending'];
        $enrolledMasterlistCount = $masterlistStatus['enrolled'];
        $pendingMasterlist = $this->adminModel->getRecentPendingMasterlist(5, $yStart, $yEnd);

        $recentEnrollments = $this->adminModel->getRecentEnrollments(5, $yStart, $yEnd);
        $announcements = $this->adminModel->getRecentAnnouncements(5, $yStart, $yEnd);
        $teacherWorkload = $this->adminModel->getTeacherWorkload($yStart, $yEnd);
        $enrollmentByGrade = $this->adminModel->getEnrollmentByGrade($yStart, $yEnd);

        $activityLogs = $this->adminModel->getActivityLogs(15);
        if ($selectedYear) {
            $activityLogs = array_values(array_filter(
                $this->adminModel->getActivityLogs(200),
                fn($l) => $l['created_at'] >= $yStart && $l['created_at'] <= $yEnd
            ));
            $activityLogs = array_slice($activityLogs, 0, 15);
        }

        extract([
            'totalStudents' => $totalStudents,
            'totalTeachers' => $totalTeachers,
            'totalSubjects' => $totalSubjects,
            'totalSections' => $totalSections,
            'pendingMasterlistCount' => $pendingMasterlistCount,
            'enrolledMasterlistCount' => $enrolledMasterlistCount,
            'pendingMasterlist' => $pendingMasterlist,
            'recentEnrollments' => $recentEnrollments,
            'announcements' => $announcements,
            'teacherWorkload' => $teacherWorkload,
            'enrollmentByGrade' => $enrollmentByGrade,
            'activityLogs' => $activityLogs,
            'academicYears' => $academicYears,
            'selectedYear' => $selectedYear,
        ]);

        require "../app/view/admin.php";
    }

    // ============================================================
    // TEACHERS (Admin side)
    // ============================================================
    public function teacherRecords()
    {
        [$academicYears, $selectedYear, $yStart, $yEnd] = $this->resolveAcademicYear();

        $this->adminModel->backfillJoinCodes();

        $grade11Subjects = $this->subjectModel->getGrade11Subjects();
        $grade12Subjects = $this->subjectModel->getGrade12Subjects();
        $grade11Sections = $this->gradeLevel->getGrade11Sections();
        $grade12Sections = $this->gradeLevel->getGrade12Sections();

        $search = trim($_GET['search'] ?? '');
        $grade = trim($_GET['grade'] ?? '');
        $section = trim($_GET['section'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $teacherStats = $this->adminModel->getTeacherStatusCounts($yStart, $yEnd);
        $totalTeachers = $this->adminModel->countAllTeachersFiltered($search, $grade, $section, $status, $yStart, $yEnd);
        $totalPages = (int) ceil($totalTeachers / $limit);

        $teachers = $this->adminModel->getAllTeachersFilteredPaginated(
            $search,
            $grade,
            $section,
            $status,
            $limit,
            $offset,
            $yStart,
            $yEnd,
            'newest'
        );

        $teacherModel = new Teacher();
        $pairsMap = $teacherModel->getPairsForTeachers(
            array_map('intval', array_column($teachers, 'teacher_id'))
        );
        foreach ($teachers as &$t) {
            $t['pairs'] = $pairsMap[(int) $t['teacher_id']] ?? [];
        }
        unset($t);

        foreach ($teachers as &$teacher) {
            foreach ($teacher['subjects'] as &$subject) {
                $subject['students'] = !empty($subject['id'])
                    ? $this->adminModel->getEnrolledStudentsBySubject(
                        (int) $subject['id'],
                        (int) $teacher['teacher_id']
                    )
                    : [];
            }
        }
        unset($teacher, $subject);

        // Forgot-password tab
        $pwRequests = $this->adminModel->getTeacherPasswordRequests(true);
        $pwHistory = $this->adminModel->getTeacherPasswordRequests(false, 20);
        $pwPendingCount = count($pwRequests);
        $teacherOptions = $this->adminModel->getAllTeachersForDropdown();
        $activeTab = ($_GET['tab'] ?? '') === 'passwords' ? 'passwords' : 'teachers';

        extract(compact(
            'teachers',
            'totalTeachers',
            'totalPages',
            'page',
            'limit',
            'offset',
            'grade11Subjects',
            'grade12Subjects',
            'grade11Sections',
            'grade12Sections',
            'search',
            'grade',
            'section',
            'status',
            'teacherStats', // NEW
            'academicYears',
            'selectedYear',
            'pwRequests',
            'pwHistory',
            'pwPendingCount',
            'teacherOptions',
            'activeTab'
        ));

        require_once "../admin_folder/teacher_users.php";
    }

    public function createTeacher()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = '12345678'; // default password shown in the create-teacher modal

            $redirect = "/learning_management/public/?url=teacher_users";
            $fail = function (string $msg) use ($redirect) {
                $_SESSION['flash'] = ['type' => 'error', 'message' => $msg, 'page' => 'teacher_users'];
                header("Location: " . $redirect);
                exit;
            };

            if ($name === '' || $username === '' || $email === '') {
                $fail('Name, username and email are required.');
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $fail('Please enter a valid email address.');
            }
            if ($this->adminModel->emailExists($email)) {
                $fail('That email is already used by another account.');
            }

            $this->adminModel->createTeacher($name, $username, $password, $email);

            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => 'Teacher created successfully.',
                'page' => 'teacher_users'
            ];
            header("Location: " . $redirect);
            exit;
        }
    }

    /** Enrolls every masterlist student of the section into this teacher's subject. Returns how many were newly enrolled. */
    private function autoEnrollClass(int $teacherId, int $subjectId, int $gradeLevelId, int $sectionId): int
    {
        if (!$teacherId || !$subjectId || !$gradeLevelId || !$sectionId) {
            return 0;
        }
        $teacherModel = new Teacher();
        $result = $teacherModel->bulkEnrollFromMasterlist($teacherId, $subjectId, $gradeLevelId, $sectionId);
        $teacherModel->refreshClassRecords($subjectId, $sectionId, $teacherId);
        return count($result['enrolled'] ?? []);
    }

    public function updateTeacher()
    {
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: /learning_management/public/?url=teacher_users");
            exit;
        }

        $redirectTo = $_SERVER['HTTP_REFERER'] ?? "/learning_management/public/?url=teacher_users";
        $urlPage = 'teacher_users';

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

        if (empty($name) || empty($username)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Name and username are required.', 'page' => $urlPage];
            header("Location: " . $redirectTo);
            exit;
        }

        if ($email !== '') {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $_SESSION['flash'] = ['type' => 'error', 'message' => 'Please enter a valid email address.', 'page' => $urlPage];
                header("Location: " . $redirectTo);
                exit;
            }
            if ($this->adminModel->emailExists($email, $teacher_id)) {
                $_SESSION['flash'] = ['type' => 'error', 'message' => 'That email is already used by another account.', 'page' => $urlPage];
                header("Location: " . $redirectTo);
                exit;
            }
        }

        set_time_limit(300);

        // remember what was assigned before, so only NEW classes get auto-enrolled
        $before = (new Teacher())->getPairsForTeachers([$teacher_id])[$teacher_id] ?? [];

        $wasActive = !empty($before);

        // a Not Active teacher who now has subjects checked becomes Active
        if ($teacher_status === 'Not Active' && !$wasActive && !empty($pairs)) {
            $teacher_status = 'Active';
        }

        $this->adminModel->updateTeacherInfo($teacher_id, $name, $username, $email);

        $this->adminModel->deleteTeacherAssignments($teacher_id);
        $enrolled = 0;
        if ($teacher_status !== 'Not Active' && !empty($pairs)) {
            $this->adminModel->assignPairs($teacher_id, $pairs);

            foreach ($pairs as $sectionId => $subjectIds) {
                $sectionId = (int) $sectionId;
                $gradeId = $this->adminModel->getGradeLevelIdBySection($sectionId);
                $oldSubjects = $before[(string) $sectionId] ?? [];

                foreach ($subjectIds as $subjectId) {
                    $subjectId = (int) $subjectId;
                    if (in_array($subjectId, $oldSubjects, true)) {
                        continue; // already assigned before
                    }
                    $enrolled += $this->autoEnrollClass($teacher_id, $subjectId, $gradeId, $sectionId);
                }
            }
        }

        $_SESSION['flash'] = [
            'type' => 'success',
            'message' => 'Teacher updated successfully.'
                . ($enrolled > 0 ? " {$enrolled} student(s) were enrolled automatically." : ''),
            'page' => $urlPage
        ];

        header("Location: " . $redirectTo);
        exit;
    }

    private function adminJsonGuard(): void
    {
        header('Content-Type: application/json');
        if (
            !isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin'
            || $_SERVER['REQUEST_METHOD'] !== 'POST'
        ) {
            echo json_encode(['success' => false, 'message' => 'Please log in again.']);
            exit;
        }
    }

    // Approve a teacher's forgot-password request → reset to default password
    public function approveTeacherPasswordReset()
    {
        $this->adminJsonGuard();

        $requestId = (int) ($_POST['request_id'] ?? 0);
        $teacherId = $requestId ? $this->adminModel->getTeacherIdByRequest($requestId) : 0;
        $result = $teacherId
            ? $this->adminModel->resetTeacherPassword($teacherId, (int) $_SESSION['user_id'], $requestId)
            : null;

        if (!$result) {
            echo json_encode(['success' => false, 'message' => 'This request is no longer available.']);
            exit;
        }
        echo json_encode(['success' => true] + $result);
        exit;
    }

    public function rejectTeacherPasswordReset()
    {
        $this->adminJsonGuard();

        $requestId = (int) ($_POST['request_id'] ?? 0);
        $ok = $requestId && $this->adminModel->rejectTeacherPasswordRequest($requestId, (int) $_SESSION['user_id']);

        echo json_encode($ok
            ? ['success' => true]
            : ['success' => false, 'message' => 'This request is no longer available.']);
        exit;
    }

    // ============================================================
// STUDENT PASSWORD REQUESTS (admin approves / rejects)
// ============================================================
    public function studentPasswordRequests()
    {
        date_default_timezone_set('Asia/Manila');

        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            header("Location: ?url=login");
            exit;
        }

        $this->adminModel->ensurePasswordResetSchema();

        $requests = $this->adminModel->getStudentPasswordRequests(true);
        $history = $this->adminModel->getStudentPasswordRequests(false, 20);
        $pendingCount = count($requests);

        extract(compact('requests', 'history', 'pendingCount'));

        require "../admin_folder/password_requests.php";
    }

    public function approveStudentPasswordReset()
    {
        $this->adminJsonGuard();

        $requestId = (int) ($_POST['request_id'] ?? 0);
        $result = $requestId
            ? $this->adminModel->approveStudentPasswordReset($requestId, (int) $_SESSION['user_id'])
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

    public function rejectStudentPasswordReset()
    {
        $this->adminJsonGuard();

        $requestId = (int) ($_POST['request_id'] ?? 0);
        $ok = $requestId
            && $this->adminModel->rejectStudentPasswordReset($requestId, (int) $_SESSION['user_id']);

        echo json_encode($ok
            ? ['success' => true]
            : ['success' => false, 'message' => 'This request is no longer available.']);
        exit;
    }

    // Admin resets a teacher directly (no request needed)
    public function resetTeacherPasswordDirect()
    {
        $this->adminJsonGuard();

        $teacherId = (int) ($_POST['teacher_id'] ?? 0);
        $result = $teacherId
            ? $this->adminModel->resetTeacherPassword($teacherId, (int) $_SESSION['user_id'])
            : null;

        if (!$result) {
            echo json_encode(['success' => false, 'message' => 'Please choose a teacher.']);
            exit;
        }
        echo json_encode(['success' => true] + $result);
        exit;
    }

    private function uploadSubjectImage(): ?string
    {
        $file = $_FILES['subject_image'] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK || $file['size'] <= 0) {
            return null;
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            return null;
        }
        $uploadDir = dirname(__DIR__, 2) . '/uploads/subjects/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $uniqueName = uniqid('subj_') . '.' . $ext;
        if (move_uploaded_file($file['tmp_name'], $uploadDir . $uniqueName)) {
            return 'uploads/subjects/' . $uniqueName;
        }
        return null;
    }

    public function addSubject()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            header("Location: /learning_management/public/?url=login");
            exit;
        }

        $subjectModel = new subjects();

        $gradeLevelId = (int) ($_POST['grade_level_id'] ?? 0);
        $subjectType = ($_POST['subject_type'] ?? 'electives') === 'core' ? 'core' : 'electives';
        $isCore = $subjectType === 'core' ? 1 : 0;
        $strandGroup = trim($_POST['strand_group'] ?? ($isCore ? 'Core Subject' : 'Elective Subject'));

        // Accept both the new array fields and the old single fields
        $names = (array) ($_POST['subject_name'] ?? []);
        $descriptions = (array) ($_POST['subject_description'] ?? []);
        $files = $_FILES['subject_image'] ?? null;

        $redirect = "/learning_management/public/?url=Adminsubjects&type={$subjectType}" . $this->ayQuery();

        if (!$gradeLevelId) {
            $_SESSION['flash'] = ['page' => 'Adminsubjects', 'type' => 'error', 'message' => 'Please select a grade level.'];
            header("Location: {$redirect}");
            exit;
        }

        $uploadDir = dirname(__DIR__, 2) . '/uploads/subjects/';   // ← match your existing folder
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $allowedExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        $added = 0;
        $seen = [];

        // subjects created together (2 or more) share one group key
        $validNames = [];
        foreach ($names as $n) {
            $k = strtolower(trim($n));
            if ($k !== '')
                $validNames[$k] = true;
        }
        $groupKey = count($validNames) > 1 ? bin2hex(random_bytes(8)) : null;

        foreach ($names as $i => $name) {
            $name = trim($name);
            if ($name === '')
                continue;

            // skip duplicate names typed twice in the same submit
            $key = strtolower($name);
            if (isset($seen[$key]))
                continue;
            $seen[$key] = true;

            // image for this row (arrays line up because every row has a file input)
            $imagePath = null;
            if ($files) {
                $isMulti = is_array($files['name']);
                $fName = $isMulti ? ($files['name'][$i] ?? '') : $files['name'];
                $fTmp = $isMulti ? ($files['tmp_name'][$i] ?? '') : $files['tmp_name'];
                $fErr = $isMulti ? ($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) : $files['error'];
                $fSize = $isMulti ? ($files['size'][$i] ?? 0) : $files['size'];

                if ($fErr === UPLOAD_ERR_OK && $fName !== '' && $fSize <= 5 * 1024 * 1024) {
                    $ext = strtolower(pathinfo($fName, PATHINFO_EXTENSION));
                    if (in_array($ext, $allowedExt, true)) {
                        $unique = uniqid('subj_') . '.' . $ext;
                        if (move_uploaded_file($fTmp, $uploadDir . $unique)) {
                            $imagePath = 'uploads/subjects/' . $unique;
                        }
                    }
                }
            }

            $subjectModel->insertSubject(
                $name,
                $gradeLevelId,
                trim($descriptions[$i] ?? ''),
                $imagePath,
                $isCore,
                $strandGroup,
                $groupKey
            );
            $added++;
        }

        if ($added === 0) {
            $_SESSION['flash'] = ['page' => 'Adminsubjects', 'type' => 'error', 'message' => 'Please enter at least one subject name.'];
        } else {
            $_SESSION['flash'] = [
                'page' => 'Adminsubjects',
                'type' => 'success',
                'message' => $added === 1 ? 'Subject added successfully.' : "{$added} subjects added successfully.",
            ];
        }

        header("Location: {$redirect}");
        exit;
    }

    // ============================================================
    // REPORTS (Admin side)
    // ============================================================
    public function reportsPage()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            header("Location: ?url=login");
            exit;
        }

        $isAjax = ($_GET['ajax'] ?? '') === '1';

        // ---- Report type(s): now multi-select ----
        // Accepts report_type[] as an array from the checkbox dropdown, but also
        // tolerates a legacy single report_type string for old bookmarked links.
        $rawReportTypes = $_GET['report_type'] ?? ['all'];
        if (!is_array($rawReportTypes)) {
            $rawReportTypes = [$rawReportTypes];
        }
        $validTypes = ['grades', 'masterlist', 'teachers', 'sections', 'subjects'];
        $reportTypes = array_values(array_intersect($rawReportTypes, array_merge(['all'], $validTypes)));
        if (empty($reportTypes)) {
            $reportTypes = ['all'];
        }
        $showAll = in_array('all', $reportTypes, true);

        // ADD THIS LINE:
        $reportTypeProvided = isset($_GET['report_type']);

        $period = trim($_GET['period'] ?? 'daily'); // daily | monthly

        // ---- Date handling ----
        // Fields start blank; a date (daily) or a full From/To range (monthly)
        // is now REQUIRED before Generate/Export will actually run.
        if ($period === 'monthly') {
            $dateFrom = trim($_GET['date_from'] ?? '');
            $dateTo = trim($_GET['date_to'] ?? '');
            if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
                [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
            }
            $date = '';
            $dateProvided = $dateFrom !== '' && $dateTo !== '';
        } else {
            $date = trim($_GET['date'] ?? '');
            $dateFrom = $date;
            $dateTo = $date;
            $dateProvided = $date !== '';
        }

        // AJAX (Generate Reports / Export CSV) must always include the required date.
        // This backstops the frontend's disabled-button check.
        if ($isAjax && !$dateProvided) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => $period === 'monthly'
                    ? 'Please select both a From and To date before generating the report.'
                    : 'Please select a date before generating the report.',
            ]);
            exit;
        }

        // ---- Students: Masterlist (by period) ----
        $masterlist = $this->adminModel->getMasterlistFiltered(1000, 0, '', '', '', '', '', '', $dateFrom, $dateTo);
        $totalMasterlist = $this->adminModel->countMasterlistFiltered('', '', '', '', '', '', $dateFrom, $dateTo);

        $mlTotalEnrolled = $this->adminModel->countMasterlistFiltered('', '', '', '', '', 'enrolled');
        $mlTotalPending = $this->adminModel->countMasterlistFiltered('', '', '', '', '', 'pending');
        $mlSchoolYears = $this->adminModel->getDistinctMasterlistSchoolYears();
        $currentSchoolYear = $mlSchoolYears[0] ?? '—';

        // ---- Teachers (current structure) ----
        $teachers = $this->adminModel->getAllTeachersFilteredPaginated('', '', '', '', 1000, 0);
        $totalTeachers = $this->adminModel->countAllTeachersFiltered('', '', '', '');
        $teacherStats = $this->adminModel->getTeacherStatusCounts();

        // ---- Sections (current structure) ----
        $sections = $this->adminModel->getAllSectionsWithDetails('', '', 1000, 0);
        $totalSections = $this->adminModel->countAllSectionsFiltered('', '');
        $sectionStats = $this->adminModel->getSectionStats();

        // ---- Subjects (current structure) ----
        $subjects = $this->subjectModel->getAllSubjectsFiltered('', '', 1000, 0);
        $totalSubjects = $this->subjectModel->countAllSubjectsFiltered('', '');
        $subjectStats = $this->subjectModel->getSubjectStats();

        $visible = function (string $key) use ($showAll, $reportTypes) {
            return $showAll || in_array($key, $reportTypes, true);
        };

        // ---- Students ----
        if ($visible('students')) {
            $students = $this->adminModel->getAllStudentsFiltered(1000, 0, '', '', '', '', $dateFrom, $dateTo);
            $totalStudents = $this->adminModel->countAllStudentsFiltered('', '', '', '', $dateFrom, $dateTo);
        } else {
            $students = [];
            $totalStudents = 0;
        }

        // ---- Masterlist ----
        if ($visible('masterlist')) {
            $masterlist = $this->adminModel->getMasterlistFiltered(1000, 0, '', '', '', '', '', '', $dateFrom, $dateTo);
            $totalMasterlist = $this->adminModel->countMasterlistFiltered('', '', '', '', '', '', $dateFrom, $dateTo);
            $mlTotalEnrolled = $this->adminModel->countMasterlistFiltered('', '', '', '', '', 'enrolled', $dateFrom, $dateTo);
            $mlTotalPending = $this->adminModel->countMasterlistFiltered('', '', '', '', '', 'pending', $dateFrom, $dateTo);
        } else {
            $masterlist = [];
            $totalMasterlist = $mlTotalEnrolled = $mlTotalPending = 0;
        }

        // ---- Teachers ----
        if ($visible('teachers')) {
            $teachers = $this->adminModel->getAllTeachersFilteredPaginated('', '', '', '', 1000, 0);
            $totalTeachers = $this->adminModel->countAllTeachersFiltered('', '', '', '');
        } else {
            $teachers = [];
            $totalTeachers = 0;
        }

        // ---- Sections ----
        if ($visible('sections')) {
            $sections = $this->adminModel->getAllSectionsWithDetails('', '', 1000, 0);
            $totalSections = $this->adminModel->countAllSectionsFiltered('', '');
        } else {
            $sections = [];
            $totalSections = 0;
        }

        // ---- Subjects ----
        if ($visible('subjects')) {
            $subjects = $this->subjectModel->getAllSubjectsFiltered('', '', 1000, 0);
            $totalSubjects = $this->subjectModel->countAllSubjectsFiltered('', '');
        } else {
            $subjects = [];
            $totalSubjects = 0;
        }

        // School year label (used by Masterlist)
        $mlSchoolYears = $this->adminModel->getDistinctMasterlistSchoolYears();
        $currentSchoolYear = $mlSchoolYears[0] ?? '—';

        $visible = function (string $key) use ($showAll, $reportTypes) {
            return $showAll || in_array($key, $reportTypes, true);
        };

        // ---- Grades (by period) ----
        if ($visible('grades')) {
            $grades = $this->adminModel->getStudentGradesReport($dateFrom, $dateTo);
            $totalGrades = count($grades);
        } else {
            $grades = [];
            $totalGrades = 0;
        }

        // ---- Masterlist (by period) ----
        if ($visible('masterlist')) {
            $masterlist = $this->adminModel->getMasterlistFiltered(1000, 0, '', '', '', '', '', '', $dateFrom, $dateTo);
            $totalMasterlist = $this->adminModel->countMasterlistFiltered('', '', '', '', '', '', $dateFrom, $dateTo);
            $mlTotalEnrolled = $this->adminModel->countMasterlistFiltered('', '', '', '', '', 'enrolled', $dateFrom, $dateTo);
            $mlTotalPending = $this->adminModel->countMasterlistFiltered('', '', '', '', '', 'pending', $dateFrom, $dateTo);
        } else {
            $masterlist = [];
            $totalMasterlist = $mlTotalEnrolled = $mlTotalPending = 0;
        }

        // ---- Teachers (current structure) ----
        if ($visible('teachers')) {
            $teachers = $this->adminModel->getAllTeachersFilteredPaginated('', '', '', '', 1000, 0);
            $totalTeachers = $this->adminModel->countAllTeachersFiltered('', '', '', '');
        } else {
            $teachers = [];
            $totalTeachers = 0;
        }
        $teacherStats = $this->adminModel->getTeacherStatusCounts();

        // ---- Sections (current structure) ----
        if ($visible('sections')) {
            $sections = $this->adminModel->getAllSectionsWithDetails('', '', 1000, 0);
            $totalSections = $this->adminModel->countAllSectionsFiltered('', '');
        } else {
            $sections = [];
            $totalSections = 0;
        }
        $sectionStats = $this->adminModel->getSectionStats();

        // ---- Subjects (current structure) ----
        if ($visible('subjects')) {
            $subjects = $this->subjectModel->getAllSubjectsFiltered('', '', 1000, 0);
            $totalSubjects = $this->subjectModel->countAllSubjectsFiltered('', '');
        } else {
            $subjects = [];
            $totalSubjects = 0;
        }
        $subjectStats = $this->subjectModel->getSubjectStats();

        if ($isAjax) {
            header('Content-Type: application/json');

            echo json_encode([
                'success' => true,
                'reportTypes' => $reportTypes,
                'period' => $period,
                'sections' => [
                    'grades' => [
                        'visible' => $visible('grades'),
                        'total' => (int) $totalGrades,
                        'rows_html' => $this->renderReportGradesRowsHtml($grades),
                    ],
                    'masterlist' => [
                        'visible' => $visible('masterlist'),
                        'total' => (int) $totalMasterlist,
                        'enrolled' => (int) $mlTotalEnrolled,
                        'pending' => (int) $mlTotalPending,
                        'school_year' => $currentSchoolYear,
                        'rows_html' => $this->renderMasterlistRowsHtml($masterlist, true),
                    ],
                    'teachers' => [
                        'visible' => $visible('teachers'),
                        'total' => (int) $totalTeachers,
                        'rows_html' => $this->renderReportTeachersRowsHtml($teachers),
                    ],
                    'sections' => [
                        'visible' => $visible('sections'),
                        'total' => (int) $totalSections,
                        'rows_html' => $this->renderReportSectionsRowsHtml($sections),
                    ],
                    'subjects' => [
                        'visible' => $visible('subjects'),
                        'total' => (int) $totalSubjects,
                        'rows_html' => $this->renderReportSubjectsRowsHtml($subjects),
                    ],
                ],
            ]);
            exit;
        }

        extract(compact(
            'date',
            'dateFrom',
            'dateTo',
            'reportTypes',
            'showAll',
            'reportTypeProvided',
            'period',
            'grades',
            'totalGrades',
            'masterlist',
            'totalMasterlist',
            'mlTotalEnrolled',
            'mlTotalPending',
            'currentSchoolYear',
            'teachers',
            'totalTeachers',
            'teacherStats',
            'sections',
            'totalSections',
            'sectionStats',
            'subjects',
            'totalSubjects',
            'subjectStats'
        ));

        require "../admin_folder/reports.php";
    }

    private function renderReportGradesRowsHtml(array $grades): string
    {
        if (empty($grades)) {
            return '<tr><td colspan="8" class="text-center text-muted py-3">No grades found.</td></tr>';
        }

        $html = '';
        foreach ($grades as $g) {
            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($g['student_LRN']) . '</td>';
            $html .= '<td>' . htmlspecialchars($g['name']) . '</td>';
            $html .= '<td>' . htmlspecialchars($g['grade_level']) . '</td>';
            $html .= '<td>' . htmlspecialchars($g['section_name']) . '</td>';
            $html .= '<td>' . htmlspecialchars($g['subject_name']) . '</td>';
            $html .= '<td>' . (int) $g['quizzes_taken'] . '</td>';
            $html .= '<td>' . (int) $g['correct_items'] . '/' . (int) $g['total_items'] . '</td>';
            $html .= '<td>' . number_format((float) $g['grade_percent'], 1) . '%</td>';
            $html .= '</tr>';
        }
        return $html;
    }

    private function renderReportTeachersRowsHtml(array $teachers): string
    {
        if (empty($teachers)) {
            return '<tr><td colspan="5" class="text-center text-muted py-3">No teachers found.</td></tr>';
        }

        $html = '';
        foreach ($teachers as $t) {
            $gradeLevels = !empty($t['grade_levels']) ? implode(', ', (array) $t['grade_levels']) : '-';
            $sectionNames = !empty($t['sections']) ? implode(', ', (array) $t['sections']) : '-';
            $status = $t['status'] ?? ($t['teacher_status'] ?? 'Active');
            $statusClass = strtolower($status) === 'active' ? 'enrolled' : 'pending';

            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($t['name']) . '</td>';
            $html .= '<td>' . htmlspecialchars($t['username']) . '</td>';
            $html .= '<td>' . htmlspecialchars($gradeLevels) . '</td>';
            $html .= '<td>' . htmlspecialchars($sectionNames) . '</td>';
            $html .= '<td><span class="status-chip ' . $statusClass . '">' . htmlspecialchars($status) . '</span></td>';
            $html .= '</tr>';
        }
        return $html;
    }

    private function renderReportSectionsRowsHtml(array $sections): string
    {
        if (empty($sections)) {
            return '<tr><td colspan="4" class="text-center text-muted py-3">No sections found.</td></tr>';
        }

        $html = '';
        foreach ($sections as $sec) {
            $teacherNames = !empty($sec['teacher_names']) ? $sec['teacher_names'] : null;
            $studentCount = (int) ($sec['student_count'] ?? 0);
            $statusClass = $studentCount > 0 ? 'enrolled' : 'pending';

            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($sec['section_name']) . '</td>';
            $html .= '<td>' . htmlspecialchars($sec['grade_level']) . '</td>';
            $html .= '<td>' . ($teacherNames
                ? htmlspecialchars($teacherNames)
                : '<span class="text-muted fst-italic">No teacher assigned yet</span>') . '</td>';
            $html .= '<td><span class="status-chip ' . $statusClass . '">' . $studentCount . ' students</span></td>';
            $html .= '</tr>';
        }
        return $html;
    }

    private function renderReportSubjectsRowsHtml(array $subjects): string
    {
        if (empty($subjects)) {
            return '<tr><td colspan="3" class="text-center text-muted py-3">No subjects found.</td></tr>';
        }

        $html = '';
        foreach ($subjects as $subj) {
            $teacherCount = (int) ($subj['teacher_count'] ?? 0);
            $statusClass = $teacherCount > 0 ? 'enrolled' : 'pending';
            $label = $teacherCount . ' teacher' . ($teacherCount === 1 ? '' : 's');

            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($subj['subject_name']) . '</td>';
            $html .= '<td>' . htmlspecialchars($subj['grade_level']) . '</td>';
            $html .= '<td><span class="status-chip ' . $statusClass . '">' . $label . '</span></td>';
            $html .= '</tr>';
        }
        return $html;
    }

    // ============================================================
    // STUDENTS (Admin side)
    // ============================================================
    public function studentRecords()
    {
        [$academicYears, $selectedYear, $yStart, $yEnd] = $this->resolveAcademicYear();
        $yearLabel = $selectedYear['label'] ?? '';

        $search = trim($_GET['search'] ?? '');
        $grade = trim($_GET['grade'] ?? '');
        $section = trim($_GET['section'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $mlSearch = trim($_GET['ml_search'] ?? '');
        $mlGrade = trim($_GET['ml_grade'] ?? '');
        $mlSection = trim($_GET['ml_section'] ?? '');
        $mlStrand = trim($_GET['ml_strand'] ?? '');
        $mlSchoolYear = $yearLabel;   // driven by the top School Year dropdown
        $mlStatus = strtolower(trim($_GET['ml_status'] ?? '')) === 'enrolled' ? 'enrolled' : 'pending';
        $mlPage = max(1, (int) ($_GET['ml_page'] ?? 1));
        $mlLimit = 20;
        $mlOffset = ($mlPage - 1) * $mlLimit;

        $masterlist = $this->adminModel->getMasterlistFiltered($mlLimit, $mlOffset, $mlSearch, $mlGrade, $mlSection, $mlStrand, $mlSchoolYear, $mlStatus);
        $totalMasterlist = $this->adminModel->countMasterlistFiltered($mlSearch, $mlGrade, $mlSection, $mlStrand, $mlSchoolYear, $mlStatus);
        $totalMlPages = (int) ceil($totalMasterlist / $mlLimit);

        $mlStrands = $this->adminModel->getDistinctMasterlistStrands();
        $mlSchoolYears = $this->adminModel->getDistinctMasterlistSchoolYears();

        $mlTotalEnrolled = $this->adminModel->countMasterlistFiltered('', '', '', '', $mlSchoolYear, 'enrolled');
        $mlTotalPending = $this->adminModel->countMasterlistFiltered('', '', '', '', $mlSchoolYear, 'pending');

        $gradeLevels = $this->adminModel->getAllGradeLevels();
        $allSections = $this->adminModel->getAllSections();
        $totalPending = $this->adminModel->countStudentsByStatus('Pending');

        $activeTab = ($_GET['active_tab'] ?? '') === 'masterlist' ? 'masterlist' : 'enrolled';

        $students = $this->adminModel->getAllStudentsFiltered($limit, $offset, $search, $grade, $section, $status, '', '', $yStart, $yEnd);
        $totalStudents = $this->adminModel->countAllStudentsFiltered($search, $grade, $section, $status, '', '', $yStart, $yEnd);
        $totalPages = (int) ceil($totalStudents / $limit);

        $totalGrade12 = $this->adminModel->countAllStudentsFiltered('', 'grade 12', '', '', '', '', $yStart, $yEnd);
        $totalGrade11 = $this->adminModel->countAllStudentsFiltered('', 'grade 11', '', '', '', '', $yStart, $yEnd);

        extract(compact(
            'students',
            'totalStudents',
            'totalPages',
            'page',
            'limit',
            'offset',
            'gradeLevels',
            'allSections',
            'totalPending',
            'masterlist',
            'totalMasterlist',
            'totalMlPages',
            'mlPage',
            'mlLimit',
            'mlOffset',
            'mlSearch',
            'mlGrade',
            'mlSection',
            'mlStrand',
            'mlSchoolYear',
            'mlStatus',
            'mlStrands',
            'mlSchoolYears',
            'mlTotalEnrolled',
            'mlTotalPending',
            'activeTab',
            'totalGrade12',
            'totalGrade11',
            'academicYears',
            'selectedYear'
        ));
        require "../admin_folder/student_users.php";
    }

    public function studentRecordsAjax()
    {
        header('Content-Type: application/json');

        [, $selectedYear, $yStart, $yEnd] = $this->resolveAcademicYear();
        $yearLabel = $selectedYear['label'] ?? '';

        $tab = trim($_GET['tab'] ?? 'enrolled');

        if ($tab === 'masterlist') {
            $mlSearch = trim($_GET['ml_search'] ?? '');
            $mlGrade = trim($_GET['ml_grade'] ?? '');
            $mlSection = trim($_GET['ml_section'] ?? '');
            $mlStrand = trim($_GET['ml_strand'] ?? '');
            $mlSchoolYear = $yearLabel;
            $mlStatus = trim($_GET['ml_status'] ?? '');
            $mlPage = max(1, (int) ($_GET['ml_page'] ?? 1));
            $mlLimit = 20;
            $mlOffset = ($mlPage - 1) * $mlLimit;

            $masterlist = $this->adminModel->getMasterlistFiltered($mlLimit, $mlOffset, $mlSearch, $mlGrade, $mlSection, $mlStrand, $mlSchoolYear, $mlStatus);
            $totalMasterlist = $this->adminModel->countMasterlistFiltered($mlSearch, $mlGrade, $mlSection, $mlStrand, $mlSchoolYear, $mlStatus);
            $totalMlPages = (int) ceil($totalMasterlist / $mlLimit);

            $mlTotalEnrolled = $this->adminModel->countMasterlistFiltered('', '', '', '', $mlSchoolYear, 'enrolled');
            $mlTotalPending = $this->adminModel->countMasterlistFiltered('', '', '', '', $mlSchoolYear, 'pending');
            $mlTotalAll = $this->adminModel->countMasterlistFiltered('', '', '', '', $mlSchoolYear, '');

            echo json_encode([
                'success' => true,
                'rows_html' => $this->renderMasterlistRowsHtml($masterlist, false, true),
                'pagination_html' => $this->renderMasterlistPaginationHtml($mlPage, $mlLimit, $mlOffset, $totalMasterlist, $totalMlPages),
                'total' => (int) $totalMasterlist,
                'stats' => [
                    'total' => (int) $mlTotalAll,
                    'enrolled' => (int) $mlTotalEnrolled,
                    'pending' => (int) $mlTotalPending,
                ],
            ]);
            exit;
        }

        [, , $yStart, $yEnd] = $this->resolveAcademicYear();

        $search = trim($_GET['search'] ?? '');
        $grade = trim($_GET['grade'] ?? '');
        $section = trim($_GET['section'] ?? '');
        $status = trim($_GET['status'] ?? '');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;

        $students = $this->adminModel->getAllStudentsFiltered($limit, $offset, $search, $grade, $section, $status, '', '', $yStart, $yEnd);
        $totalStudents = $this->adminModel->countAllStudentsFiltered($search, $grade, $section, $status, '', '', $yStart, $yEnd);
        $totalPages = (int) ceil($totalStudents / $limit);

        echo json_encode([
            'success' => true,
            'rows_html' => $this->renderEnrolledRowsHtml($students),
            'pagination_html' => $this->renderEnrolledPaginationHtml($page, $limit, $offset, $totalStudents, $totalPages),
            'total' => (int) $totalStudents,
        ]);
        exit;
    }

    private function renderEnrolledRowsHtml(array $students): string
    {
        if (empty($students)) {
            return '<tr><td colspan="7" class="text-center text-muted py-3">No students found.</td></tr>';
        }

        $html = '';
        foreach ($students as $student) {
            $dateEnrolled = !empty($student['date_enrolled'])
                ? date('M j, Y', strtotime($student['date_enrolled']))
                : '-';
            $html .= '<tr class="students-data"'
                . ' data-lrn="' . htmlspecialchars(strtolower($student['student_LRN'])) . '"'
                . ' data-name="' . htmlspecialchars(strtolower($student['name'])) . '"'
                . ' data-grade="' . htmlspecialchars(strtolower($student['grade_level'])) . '"'
                . ' data-section="' . htmlspecialchars(strtolower($student['section_name'])) . '">';
            $html .= '<td>' . htmlspecialchars($student['student_LRN']) . '</td>';
            $html .= '<td>' . htmlspecialchars($student['name']) . '</td>';
            $html .= '<td>' . (!empty($student['email'])
                ? htmlspecialchars($student['email'])
                : '<span class="text-muted small">—</span>') . '</td>';
            $html .= '<td>' . htmlspecialchars($student['grade_level']) . '</td>';
            $html .= '<td>' . htmlspecialchars($student['section_name']) . '</td>';
            $html .= '<td>' . htmlspecialchars($dateEnrolled) . '</td>';
            $html .= '<td><button class="btn btn-sm btn-outline-secondary btn-edit-student"'
                . ' data-student-id="' . (int) $student['student_id'] . '"'
                . ' data-user-id="' . (int) $student['user_id'] . '"'
                . ' data-name="' . htmlspecialchars($student['name'], ENT_QUOTES) . '"'
                . ' data-email="' . htmlspecialchars($student['email'] ?? '', ENT_QUOTES) . '"'
                . ' data-grade-level-id="' . (int) $student['grade_level_id'] . '"'
                . ' data-section-id="' . (int) $student['section_id'] . '"'
                . ' data-lrn="' . htmlspecialchars($student['student_LRN'], ENT_QUOTES) . '">'
                . '<i class="fa fa-edit"></i></button></td>';
            $html .= '</tr>';
        }
        return $html;
    }

    private function renderEnrolledPaginationHtml(int $page, int $limit, int $offset, int $totalStudents, int $totalPages): string
    {
        if ($totalPages <= 1) {
            return '';
        }

        $showing = min($offset + $limit, $totalStudents);
        $prevDisabled = $page <= 1 ? ' disabled' : '';
        $nextDisabled = $page >= $totalPages ? ' disabled' : '';

        return '<div class="pagination-parent">'
            . '<small class="text-muted">Showing ' . $showing . ' of ' . $totalStudents . ' students</small>'
            . '<div class="pager">'
            . '<a class="pager-btn ajax-page-link' . $prevDisabled . '" href="javascript:void(0)" data-page="' . ($page - 1) . '"><i class="fa fa-chevron-left"></i></a>'
            . '<span class="pager-info">' . $page . ' of ' . $totalPages . '</span>'
            . '<a class="pager-btn ajax-page-link' . $nextDisabled . '" href="javascript:void(0)" data-page="' . ($page + 1) . '"><i class="fa fa-chevron-right"></i></a>'
            . '</div></div>';
    }

    /**
     * @param bool $withDate  true = include the "Date Imported" column (Reports page, 8 cols)
     *                        false = Students > Masterlist tab (7 cols, no date)
     */
    private function renderMasterlistRowsHtml(array $masterlist, bool $withDate = false, bool $withEmail = false): string
    {
        if (empty($masterlist)) {
            $colspan = 7 + ($withDate ? 1 : 0) + ($withEmail ? 1 : 0);
            return '<tr><td colspan="' . $colspan . '" class="text-center text-muted py-3">No masterlist records found.</td></tr>';
        }

        $html = '';
        foreach ($masterlist as $row) {
            $fullName = trim($row['last_name'] . ', ' . $row['first_name'] . ' ' . ($row['middle_name'] ?? ''));
            $isMatched = !empty($row['is_matched']) && (int) $row['is_matched'] === 1;
            $dateImported = !empty($row['imported_at']) ? date('M j, Y', strtotime($row['imported_at'])) : '-';

            $html .= '<tr>';
            $html .= '<td>' . htmlspecialchars($row['student_LRN']) . '</td>';
            $html .= '<td>' . htmlspecialchars($fullName) . '</td>';
            if ($withEmail) {
                $html .= '<td style="word-break:break-all;">' . (!empty($row['email'])
                    ? htmlspecialchars($row['email'])
                    : '<span class="text-muted small">—</span>') . '</td>';
            }
            $html .= '<td>' . htmlspecialchars($row['grade_level'] ?? '-') . '</td>';
            $html .= '<td>' . htmlspecialchars($row['section_name'] ?? '-') . '</td>';
            $html .= '<td>' . htmlspecialchars($row['strand'] ?? '-') . '</td>';
            $html .= '<td>' . htmlspecialchars($row['school_year'] ?? '-') . '</td>';
            if ($withDate) {
                $html .= '<td>' . htmlspecialchars($dateImported) . '</td>';
            }
            $html .= '<td>' . ($isMatched
                ? '<span class="status-chip enrolled">Enrolled</span>'
                : '<span class="status-chip pending">Pending</span>') . '</td>';
            $html .= '</tr>';
        }
        return $html;
    }

    private function renderMasterlistPaginationHtml(int $mlPage, int $mlLimit, int $mlOffset, int $totalMasterlist, int $totalMlPages): string
    {
        if ($totalMlPages <= 1) {
            return '';
        }

        $showing = min($mlOffset + $mlLimit, $totalMasterlist);
        $prevDisabled = $mlPage <= 1 ? ' disabled' : '';
        $nextDisabled = $mlPage >= $totalMlPages ? ' disabled' : '';

        return '<div class="pagination-parent">'
            . '<small class="text-muted">Showing ' . $showing . ' of ' . $totalMasterlist . ' masterlist records</small>'
            . '<div class="pager">'
            . '<a class="pager-btn ajax-ml-page-link' . $prevDisabled . '" href="javascript:void(0)" data-page="' . ($mlPage - 1) . '"><i class="fa fa-chevron-left"></i></a>'
            . '<span class="pager-info">' . $mlPage . ' of ' . $totalMlPages . '</span>'
            . '<a class="pager-btn ajax-ml-page-link' . $nextDisabled . '" href="javascript:void(0)" data-page="' . ($mlPage + 1) . '"><i class="fa fa-chevron-right"></i></a>'
            . '</div></div>';
    }

    public function updateStudent()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $student_id = (int) ($_POST['student_id'] ?? 0);
            $user_id = (int) ($_POST['user_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $grade_level_id = (int) ($_POST['grade_level_id'] ?? 0);
            $section_id = (int) ($_POST['section_id'] ?? 0);
            $student_LRN = trim($_POST['student_LRN'] ?? '');

            $redirect = "/learning_management/public/?url=student_users";
            $fail = function (string $msg) use ($redirect) {
                $_SESSION['flash'] = ['type' => 'error', 'message' => $msg, 'page' => 'student_users'];
                header("Location: " . $redirect);
                exit;
            };

            if ($email !== '') {
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $fail('Please enter a valid email address.');
                }
                if ($this->adminModel->emailTakenByOtherUser($email, $user_id)) {
                    $fail('That email is already used by another account.');
                }
            }

            $this->adminModel->updateStudent(
                $user_id,
                $name,
                $grade_level_id,
                $section_id,
                $student_LRN,
                $student_id,
                $email
            );

            $_SESSION['flash'] = [
                'type' => 'success',
                'message' => "Student updated successfully.",
                'page' => 'student_users'
            ];

            header("Location: " . $redirect);
            exit;
        }
    }

    public function importMasterlist()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            header('Content-Type: application/json');
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        header('Content-Type: application/json');

        if (!isset($_FILES['masterlist_csv']) || $_FILES['masterlist_csv']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'message' => 'Please choose a file to upload.']);
            exit;
        }

        $ext = strtolower(pathinfo($_FILES['masterlist_csv']['name'], PATHINFO_EXTENSION));
        if ($ext !== 'csv') {
            echo json_encode(['success' => false, 'message' => 'Please upload a CSV file. In Excel, click File > Save As and choose CSV.']);
            exit;
        }

        // A real CSV is plain text. Catch Excel/zip/PDF files that were just renamed to .csv
        $tmpPath = $_FILES['masterlist_csv']['tmp_name'];
        $firstBytes = (string) @file_get_contents($tmpPath, false, null, 0, 4);
        if ($_FILES['masterlist_csv']['size'] <= 0 || $firstBytes === '') {
            echo json_encode(['success' => false, 'message' => 'The CSV file is empty.']);
            exit;
        }
        if (strncmp($firstBytes, "PK", 2) === 0 || strncmp($firstBytes, "%PDF", 4) === 0 || strpos($firstBytes, "\0") !== false) {
            echo json_encode(['success' => false, 'message' => 'This file is not a real CSV file. Open it in Excel, click File > Save As, and choose CSV.']);
            exit;
        }

        $schoolYear = trim($_POST['school_year'] ?? '');
        if ($schoolYear === '') {
            // default to the active school year set by the Super Admin
            foreach ($this->adminModel->getAcademicYears() as $ay) {
                if (!empty($ay['is_current'])) {
                    $schoolYear = $ay['label'];
                    break;
                }
            }
        }

        $result = $this->adminModel->importMasterlistFromCSV($_FILES['masterlist_csv']['tmp_name'], $schoolYear);

        if (!empty($result['success']) && !empty($result['grade_section_counts'])) {
            set_time_limit(300);
            $teacherModel = new Teacher();
            $enrolled = 0;

            foreach ($result['grade_section_counts'] as $pair) {
                $gradeId = (int) $pair['grade_level_id'];
                $sectionId = (int) $pair['section_id'];

                // classes of this section that already have a teacher -> enroll now
                foreach ($this->adminModel->getTeacherAssignmentsForSection($gradeId, $sectionId) as $a) {
                    $enrolled += $this->autoEnrollClass((int) $a['teacher_id'], (int) $a['subject_id'], $gradeId, $sectionId);
                }

                $teacherModel->notifyTeachersOfMasterlistImport($gradeId, $sectionId, (int) $pair['count']);
            }
            $result['enrolled'] = $enrolled;
        }

        echo json_encode($result);

        exit;

    }

    private function countGradeSectionPairsInCsv(string $csvPath): array
    {
        $counts = [];

        if (($handle = fopen($csvPath, 'r')) === false) {
            return $counts;
        }

        $rowIndex = 0;
        $gradeCol = null;
        $sectionCol = null;

        while (($row = fgetcsv($handle)) !== false) {
            $rowIndex++;
            if (empty($row))
                continue;

            if ($rowIndex === 1) {
                $headers = array_map('strtolower', array_map('trim', $row));
                $gradeCol = array_search('grade_level_id', $headers);
                $sectionCol = array_search('section_id', $headers);
                continue;
            }

            if ($gradeCol === false || $sectionCol === false)
                continue;

            $gradeLevelId = (int) trim($row[$gradeCol] ?? 0);
            $sectionId = (int) trim($row[$sectionCol] ?? 0);
            if (!$gradeLevelId || !$sectionId)
                continue;

            $key = "{$gradeLevelId}_{$sectionId}";
            if (!isset($counts[$key])) {
                $counts[$key] = [
                    'grade_level_id' => $gradeLevelId,
                    'section_id' => $sectionId,
                    'count' => 0,
                ];
            }
            $counts[$key]['count']++;
        }

        fclose($handle);
        return array_values($counts);
    }

    public function SectionPage()
    {
        [$academicYears, $selectedYear, $yStart, $yEnd] = $this->resolveAcademicYear();

        $search = trim($_GET['search'] ?? '');
        $grade = trim($_GET['grade'] ?? '');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;

        // In the current school year, also show brand-new sections nobody has used yet
        $includeUnused = !empty($selectedYear['is_current']);

        $sectionStats = $this->adminModel->getSectionStats($yStart, $yEnd, $includeUnused);
        $totalSections = $this->adminModel->countAllSectionsFiltered($search, $grade, $yStart, $yEnd, $includeUnused);
        $totalPages = (int) ceil($totalSections / $limit);
        $sections = $this->adminModel->getAllSectionsWithDetails($search, $grade, $limit, $offset, $yStart, $yEnd, $includeUnused);
        $gradeLevels = $this->adminModel->getAllGradeLevels();

        extract(compact(
            'sectionStats',
            'sections',
            'gradeLevels',
            'search',
            'grade',
            'page',
            'limit',
            'offset',
            'totalSections',
            'totalPages',
            'academicYears',
            'selectedYear'
        ));

        require "../admin_folder/sections.php";
    }

    public function createSection()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['section_name'] ?? '');
            $gradeLevelId = (int) ($_POST['grade_level_id'] ?? 0);

            if (empty($name) || !$gradeLevelId) {
                $_SESSION['flash'] = ['type' => 'error', 'message' => 'Section name and grade level are required.', 'page' => 'Adminsections'];
                header("Location: /learning_management/public/?url=Adminsections");
                exit;
            }

            $this->adminModel->createSection($name, $gradeLevelId);

            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Section created successfully.', 'page' => 'Adminsections'];
            header("Location: /learning_management/public/?url=Adminsections");
            exit;
        }
    }

    public function updateSection()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int) ($_POST['section_id'] ?? 0);
            $name = trim($_POST['section_name'] ?? '');
            $gradeLevelId = (int) ($_POST['grade_level_id'] ?? 0);

            if (!$id || empty($name) || !$gradeLevelId) {
                $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid section data.', 'page' => 'Adminsections'];
                header("Location: /learning_management/public/?url=Adminsections");
                exit;
            }

            $this->adminModel->updateSection($id, $name, $gradeLevelId);

            $_SESSION['flash'] = ['type' => 'success', 'message' => 'Section updated successfully.', 'page' => 'Adminsections'];
            header("Location: /learning_management/public/?url=Adminsections");
            exit;
        }
    }

    public function deleteSection()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int) ($_POST['section_id'] ?? 0);
            $deleted = $this->adminModel->deleteSection($id);

            $_SESSION['flash'] = $deleted
                ? ['type' => 'success', 'message' => 'Section deleted successfully.', 'page' => 'Adminsections']
                : ['type' => 'error', 'message' => 'Cannot delete a section that still has enrolled students.', 'page' => 'Adminsections'];

            header("Location: /learning_management/public/?url=Adminsections");
            exit;
        }
    }

    public function SubjectPage()
    {
        [$academicYears, $selectedYear, $yStart, $yEnd] = $this->resolveAcademicYear();

        $this->subjectModel->backfillSubjectCodes();
        $search = trim($_GET['search'] ?? '');
        $grade = trim($_GET['grade'] ?? '');
        $strandFilter = trim($_GET['strand'] ?? '');
        $subjectType = ($_GET['type'] ?? 'electives') === 'core' ? 'core' : 'electives';
        $isCore = $subjectType === 'core' ? 1 : 0;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $limit = 10;
        $offset = ($page - 1) * $limit;

        if ($selectedYear) {
            // Keep only subjects that belong to the selected school year
            $yearIds = array_flip($this->adminModel->getSubjectIdsForYear(
                $yStart,
                $yEnd,
                !empty($selectedYear['is_current'])
            ));
            $inYear = fn(array $rows) => array_values(array_filter(
                $rows,
                fn($r) => isset($yearIds[(int) $r['id']])
            ));

            // Table + pagination (search / grade / group filters still apply)
            $matching = $inYear($this->subjectModel->getAllSubjectsFiltered($search, $grade, 100000, 0, $strandFilter, $isCore));
            $totalSubjects = count($matching);
            $subjects = array_slice($matching, $offset, $limit);

            // Stat cards (whole tab for that year, ignoring search)
            $allOfType = $inYear($this->subjectModel->getAllSubjectsFiltered('', '', 100000, 0, '', $isCore));
            $subjectStats = ['total' => count($allOfType), 'grade11' => 0, 'grade12' => 0];
            foreach ($allOfType as $r) {
                if (stripos($r['grade_level'] ?? '', '11') !== false)
                    $subjectStats['grade11']++;
                if (stripos($r['grade_level'] ?? '', '12') !== false)
                    $subjectStats['grade12']++;
            }
        } else {
            // No school years set up -> old behavior
            $subjectStats = $this->subjectModel->getSubjectStats($isCore);
            $totalSubjects = $this->subjectModel->countAllSubjectsFiltered($search, $grade, $strandFilter, $isCore);
            $subjects = $this->subjectModel->getAllSubjectsFiltered($search, $grade, $limit, $offset, $strandFilter, $isCore);
        }

        $totalPages = (int) ceil($totalSubjects / $limit);
        $groupMembers = $this->subjectModel->getSubjectsByGroupKeys(array_column($subjects, 'group_key'));
        $strandOptions = $this->subjectModel->getDistinctStrandGroups($isCore);
        $gradeLevels = $this->adminModel->getAllGradeLevels();

        extract(compact(
            'subjectStats',
            'subjects',
            'gradeLevels',
            'search',
            'grade',
            'strandFilter',
            'strandOptions',
            'subjectType',
            'page',
            'limit',
            'offset',
            'totalSubjects',
            'totalPages',
            'groupMembers',
            'academicYears',
            'selectedYear'
        ));

        require "../admin_folder/subjects.php";
    }

    /** "&ay=3" when a school year was selected, so redirects stay on that year. */

    private function resolveAcademicYear(): array
    {
        $academicYears = $this->adminModel->getAcademicYears();
        $selectedYearId = (int) ($_GET['ay'] ?? 0);
        $selectedYear = null;
        foreach ($academicYears as $ay) {
            if ((int) $ay['id'] === $selectedYearId || (!$selectedYearId && $ay['is_current'])) {
                $selectedYear = $ay;
                break;
            }
        }
        $yStart = $selectedYear ? $selectedYear['start_date'] . ' 00:00:00' : null;
        $yEnd = $selectedYear ? $selectedYear['end_date'] . ' 23:59:59' : null;
        return [$academicYears, $selectedYear, $yStart, $yEnd];
    }

    private function ayQuery(): string
    {
        $ay = (int) ($_POST['ay'] ?? $_GET['ay'] ?? 0);
        return $ay ? "&ay={$ay}" : '';
    }

    /** Creates the extra subject rows submitted from the Edit modal. Returns how many were added. */
    /** Saves one uploaded image from a multi-file field ($_FILES['x'] with array keys). */
    private function storeUploadedImage(?array $files, $index): ?string
    {
        if (!$files || !is_array($files['name'] ?? null)) {
            return null;
        }
        $fName = $files['name'][$index] ?? '';
        $fTmp = $files['tmp_name'][$index] ?? '';
        $fErr = $files['error'][$index] ?? UPLOAD_ERR_NO_FILE;
        $fSize = $files['size'][$index] ?? 0;

        if ($fErr !== UPLOAD_ERR_OK || $fName === '' || $fSize > 5 * 1024 * 1024) {
            return null;
        }
        $ext = strtolower(pathinfo($fName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
            return null;
        }

        $uploadDir = dirname(__DIR__, 2) . '/uploads/subjects/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        $unique = uniqid('subj_') . '.' . $ext;
        return move_uploaded_file($fTmp, $uploadDir . $unique) ? 'uploads/subjects/' . $unique : null;
    }

    /** Creates the extra rows submitted from the Edit modal. Returns how many were added. */
    private function insertExtraSubjects(
        array $names,
        array $descriptions,
        ?array $files,
        int $gradeLevelId,
        int $isCore,
        string $strandGroup,
        array $skipNames = [],
        ?string $groupKey = null
    ): int {
        $added = 0;
        $seen = $skipNames; // lowercase name => true

        foreach ($names as $i => $name) {
            $name = trim($name);
            if ($name === '')
                continue;

            $key = strtolower($name);
            if (isset($seen[$key]))
                continue;
            $seen[$key] = true;

            $this->subjectModel->insertSubject(
                $name,
                $gradeLevelId,
                trim($descriptions[$i] ?? ''),
                $this->storeUploadedImage($files, $i),
                $isCore,
                $strandGroup,
                $groupKey
            );
            $added++;
        }
        return $added;
    }

    public function updateSubject()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return;
        }

        $primaryId = (int) ($_POST['subject_id'] ?? 0);
        $gradeLevelId = (int) ($_POST['grade_level_id'] ?? 0);
        $subjectType = ($_POST['subject_type'] ?? 'electives') === 'core' ? 'core' : 'electives';
        $is_core = $subjectType === 'core' ? 1 : 0;
        $strand_group = $is_core ? 'Core Subject' : 'Elective Subject';

        $names = (array) ($_POST['member_name'] ?? []);
        $descriptions = (array) ($_POST['member_description'] ?? []);

        $redirectTo = "/learning_management/public/?url=Adminsubjects&type=" . $subjectType . $this->ayQuery();

        $primary = $primaryId ? $this->subjectModel->getSubjectById($primaryId) : null;
        if (!$primary || !$gradeLevelId || empty($names)) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid subject data.', 'page' => 'Adminsubjects'];
            header("Location: " . $redirectTo);
            exit;
        }

        // Which subjects may be edited: only this one, or its whole group (read from the DB, not the form)
        $groupKey = trim((string) ($primary['group_key'] ?? ''));
        $allowedIds = [$primaryId];
        if ($groupKey !== '') {
            $members = $this->subjectModel->getSubjectsByGroupKeys([$groupKey])[$groupKey] ?? [];
            $allowedIds = array_map('intval', array_column($members, 'id')) ?: [$primaryId];
        }

        $updated = 0;
        $taken = [];
        foreach ($allowedIds as $sid) {
            $nm = trim((string) ($names[$sid] ?? ''));
            if ($nm === '' || isset($taken[strtolower($nm)])) {
                continue;
            }
            $taken[strtolower($nm)] = true;

            $this->subjectModel->updateSubject(
                $sid,
                $nm,
                $gradeLevelId,
                trim((string) ($descriptions[$sid] ?? '')),
                $this->storeUploadedImage($_FILES['member_image'] ?? null, $sid),
                $is_core,
                $strand_group
            );
            $updated++;
        }

        if ($updated === 0) {
            $_SESSION['flash'] = ['type' => 'error', 'message' => 'Invalid subject data.', 'page' => 'Adminsubjects'];
            header("Location: " . $redirectTo);
            exit;
        }

        // Extra rows -> new subjects in the same group (a group is created if this subject had none)
        $extraNames = (array) ($_POST['extra_subject_name'] ?? []);
        $hasExtra = count(array_filter(array_map('trim', $extraNames), 'strlen')) > 0;

        $newKey = null;
        if ($hasExtra) {
            if ($groupKey === '') {
                $groupKey = bin2hex(random_bytes(8));
                $this->subjectModel->setSubjectGroupKey($primaryId, $groupKey);
            }
            $newKey = $groupKey;
        }

        $added = $this->insertExtraSubjects(
            $extraNames,
            (array) ($_POST['extra_subject_description'] ?? []),
            $_FILES['extra_subject_image'] ?? null,
            $gradeLevelId,
            $is_core,
            $strand_group,
            $taken,
            $newKey
        );

        $parts = [$updated === 1 ? 'Subject updated' : $updated . ' subjects updated'];
        if ($added > 0) {
            $parts[] = $added . ' new subject' . ($added === 1 ? '' : 's') . ' added';
        }

        $_SESSION['flash'] = ['type' => 'success', 'message' => implode(' and ', $parts) . '.', 'page' => 'Adminsubjects'];
        header("Location: " . $redirectTo);
        exit;
    }

    public function deleteSubject()
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = (int) ($_POST['subject_id'] ?? 0);
            $type = ($_POST['subject_type'] ?? 'electives') === 'core' ? 'core' : 'electives';

            $deleted = $this->subjectModel->deleteSubject($id);

            $_SESSION['flash'] = $deleted
                ? ['type' => 'success', 'message' => 'Subject deleted successfully.', 'page' => 'Adminsubjects']
                : ['type' => 'error', 'message' => 'Cannot delete a subject that has teachers assigned.', 'page' => 'Adminsubjects'];

            header("Location: /learning_management/public/?url=Adminsubjects&type={$type}" . $this->ayQuery());
            exit;
        }
    }


    public function subjectAccessPage()
    {
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            header("Location: ?url=login");
            exit;
        }

        $curriculumType = ($_GET['curriculum'] ?? 'legacy') === 'new' ? 'new' : 'legacy';

        // Tabs: Grade 12 first, then Grade 11
        $gradeLevels = $this->adminModel->getAllGradeLevels();
        usort($gradeLevels, fn($a, $b) => strcmp($b['name'], $a['name']));

        // Active tab: ?grade=... if valid, otherwise default to Grade 12
        $requested = trim($_GET['grade'] ?? '');
        $activeGrade = '';
        foreach ($gradeLevels as $gl) {
            if (strcasecmp($gl['name'], $requested) === 0) {
                $activeGrade = $gl['name'];
                break;
            }
        }
        if ($activeGrade === '') {
            foreach ($gradeLevels as $gl) {
                if (strpos($gl['name'], '12') !== false) {
                    $activeGrade = $gl['name'];
                    break;
                }
            }
        }
        if ($activeGrade === '' && !empty($gradeLevels)) {
            $activeGrade = $gradeLevels[0]['name'];
        }

        // Only the sections of the active grade level
        $sections = $this->adminModel->getAllSectionsWithDetails('', $activeGrade, 1000, 0);

        $sectionPanels = [];
        foreach ($sections as $sec) {
            $counts = $this->subjectModel->getElectiveCountsForSection(
                (int) $sec['grade_level_id'],
                $curriculumType,
                (int) $sec['id']
            );
            $sec['elective_enabled'] = $counts['enabled'];
            $sec['elective_total'] = $counts['total'];
            $sec['strand'] = implode(', ', $this->subjectModel->getStrandsForSection((int) $sec['id']));

            $electiveGroups = $this->subjectModel->getElectiveSubjectsGrouped(
                (int) $sec['grade_level_id'],
                $curriculumType,
                (int) $sec['id']
            );

            // skip sections with no teacher-assigned elective
            // only core subjects a teacher is assigned to in this section
            $coreSubjects = $this->assignedCoreSubjects((int) $sec['id'], (int) $sec['grade_level_id']);

            // skip sections with nothing assigned at all
            if (empty($electiveGroups) && empty($coreSubjects)) {
                continue;
            }

            $sectionPanels[] = [
                'section' => $sec,
                'coreSubjects' => $coreSubjects,
                'electiveGroups' => $electiveGroups,
            ];
        }

        extract(compact(
            'sectionPanels',
            'gradeLevels',
            'activeGrade',
            'curriculumType'
        ));

        require "../admin_folder/subject_access.php";
    }

    public function subjectAccessSectionAjax()
    {
        header('Content-Type: application/json');

        $sectionId = (int) ($_GET['section_id'] ?? 0);
        $curriculumType = ($_GET['curriculum'] ?? 'legacy') === 'new' ? 'new' : 'legacy';

        $sections = $this->adminModel->getAllSectionsWithDetails('', '', 1000, 0);
        $selectedSection = null;
        foreach ($sections as $sec) {
            if ((int) $sec['id'] === $sectionId) {
                $selectedSection = $sec;
                break;
            }
        }
        if (!$selectedSection) {
            echo json_encode(['success' => false, 'message' => 'Section not found.']);
            exit;
        }

        $counts = $this->subjectModel->getElectiveCountsForSection((int) $selectedSection['grade_level_id'], $curriculumType, $sectionId);
        $selectedSection['elective_enabled'] = $counts['enabled'];
        $selectedSection['elective_total'] = $counts['total'];

        $coreSubjects = $this->assignedCoreSubjects($sectionId, (int) $selectedSection['grade_level_id']);
        $electiveGroups = $this->subjectModel->getElectiveSubjectsGrouped(
            (int) $selectedSection['grade_level_id'],
            $curriculumType,
            $sectionId
        );

        $selectedSectionId = $sectionId;

        ob_start();
        require "../admin_folder/subject_access_panel.php";
        $html = ob_get_clean();

        echo json_encode(['success' => true, 'html' => $html]);
        exit;
    }

    /**
     * Keeps Electives and Core mutually exclusive.
     * - Something turned ON in $scope  -> turn the other side fully OFF.
     * - $scope has nothing left ON     -> turn the other side fully ON.
     * Returns true if the other side was changed.
     */

    /**
     * If $scope has nothing left ON, switch the OTHER side fully ON.
     * Returns true if the other side was changed (page should reload).
     */
    private function autoSwitchOtherSide(int $sectionId, int $gradeLevelId, string $curriculumType, string $scope, bool $enabled): bool
    {
        if ($enabled) {
            return false;
        }

        $elective = $this->subjectModel->getElectiveCountsForSection($gradeLevelId, $curriculumType, $sectionId);
        $core = $this->assignedCoreCounts($sectionId, $gradeLevelId);

        $own = $scope === 'core' ? $core : $elective;
        $other = $scope === 'core' ? $elective : $core;

        if ($own['enabled'] > 0 || $other['total'] === 0) {
            return false;
        }

        if ($scope === 'core') {
            $this->subjectModel->bulkSetAllElectives($sectionId, true);
        } else {
            $this->setAssignedCoreAccess($sectionId, $gradeLevelId, true);
        }
        return true;
    }

    /** Core subjects of a section that a teacher actually teaches there. */
    private function assignedCoreSubjects(int $sectionId, int $gradeLevelId): array
    {
        $assigned = array_flip($this->adminModel->getAssignedSubjectIdsForSection($sectionId));
        return array_values(array_filter(
            $this->subjectModel->getCoreSubjectsForSection($gradeLevelId, $sectionId),
            fn($s) => isset($assigned[(int) $s['id']])
        ));
    }

    /** Enabled / total, counting only teacher-assigned core subjects. */
    private function assignedCoreCounts(int $sectionId, int $gradeLevelId): array
    {
        $core = $this->assignedCoreSubjects($sectionId, $gradeLevelId);
        return [
            'enabled' => count(array_filter($core, fn($c) => !empty($c['is_enabled']))),
            'total' => count($core),
        ];
    }

    /** Turn core access on/off; "on" only touches teacher-assigned core subjects. */
    private function setAssignedCoreAccess(int $sectionId, int $gradeLevelId, bool $enabled): void
    {
        if (!$enabled) {
            $this->subjectModel->bulkSetCoreAccess($sectionId, $gradeLevelId, false);
            return;
        }
        foreach ($this->assignedCoreSubjects($sectionId, $gradeLevelId) as $c) {
            $this->subjectModel->setSubjectAccess($sectionId, (int) $c['id'], true);
        }
    }

    private function sectionState(int $sectionId, int $gradeLevelId, string $curriculumType): array
    {
        return [
            'counts' => $this->subjectModel->getElectiveCountsForSection($gradeLevelId, $curriculumType, $sectionId),
            'core_counts' => $this->assignedCoreCounts($sectionId, $gradeLevelId),
            'enabled_ids' => $this->subjectModel->getEnabledSubjectIdsForSection($gradeLevelId, $sectionId),
        ];
    }

    public function toggleSubjectAccessAjax()
    {
        header('Content-Type: application/json');
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $sectionId = (int) ($_POST['section_id'] ?? 0);
        $subjectId = (int) ($_POST['subject_id'] ?? 0);
        $gradeLevelId = (int) ($_POST['grade_level_id'] ?? 0);
        $curriculumType = ($_POST['curriculum'] ?? 'legacy') === 'new' ? 'new' : 'legacy';
        $enabled = ($_POST['enabled'] ?? '0') === '1';

        if (!$sectionId || !$subjectId) {
            echo json_encode(['success' => false, 'message' => 'Missing section or subject.']);
            exit;
        }

        $scope = $this->subjectModel->isCoreSubject($subjectId) ? 'core' : 'electives';

        if ($enabled && $scope === 'core') {
            $el = $this->subjectModel->getElectiveCountsForSection($gradeLevelId, $curriculumType, $sectionId);
            if ($el['enabled'] > 0) {
                echo json_encode(['success' => false, 'message' => 'Turn off all electives first.']);
                exit;
            }
        }
        if ($enabled && $scope === 'electives') {
            $co = $this->assignedCoreCounts($sectionId, $gradeLevelId);
            if ($co['enabled'] > 0) {
                echo json_encode(['success' => false, 'message' => 'Turn off all core subjects first.']);
                exit;
            }
        }

        $this->subjectModel->setSubjectAccess($sectionId, $subjectId, $enabled);
        $this->autoSwitchOtherSide($sectionId, $gradeLevelId, $curriculumType, $scope, $enabled);

        echo json_encode(['success' => true] + $this->sectionState($sectionId, $gradeLevelId, $curriculumType));
        exit;
    }

    public function bulkToggleSubjectAccessAjax()
    {
        header('Content-Type: application/json');
        if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
            http_response_code(403);
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }

        $sectionId = (int) ($_POST['section_id'] ?? 0);
        $strandGroup = trim($_POST['strand_group'] ?? '');
        $gradeLevelId = (int) ($_POST['grade_level_id'] ?? 0);
        $curriculumType = ($_POST['curriculum'] ?? 'legacy') === 'new' ? 'new' : 'legacy';
        $enabled = ($_POST['enabled'] ?? '0') === '1';
        $scope = ($_POST['scope'] ?? '') === 'core' ? 'core' : 'electives';

        if (!$sectionId) {
            echo json_encode(['success' => false, 'message' => 'Missing section.']);
            exit;
        }

        if ($scope === 'core') {
            if ($enabled) {
                $el = $this->subjectModel->getElectiveCountsForSection($gradeLevelId, $curriculumType, $sectionId);
                if ($el['enabled'] > 0) {
                    echo json_encode(['success' => false, 'message' => 'Turn off all electives first.']);
                    exit;
                }
            }
            $this->setAssignedCoreAccess($sectionId, $gradeLevelId, $enabled);
        } else {
            if ($strandGroup === '') {
                echo json_encode(['success' => false, 'message' => 'Missing strand.']);
                exit;
            }
            if ($enabled) {
                $co = $this->assignedCoreCounts($sectionId, $gradeLevelId);
                if ($co['enabled'] > 0) {
                    echo json_encode(['success' => false, 'message' => 'Turn off all core subjects first.']);
                    exit;
                }
            }
            $this->subjectModel->bulkSetStrandAccess($sectionId, $strandGroup, $curriculumType, $enabled);
        }

        $this->autoSwitchOtherSide($sectionId, $gradeLevelId, $curriculumType, $scope, $enabled);

        echo json_encode(['success' => true] + $this->sectionState($sectionId, $gradeLevelId, $curriculumType));
        exit;
    }
}