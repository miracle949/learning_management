<?php

require_once "../app/models/User.php";

class AuthController
{
    // Public (no login needed): forgot password by email code, for students AND teachers
    // POST action = send | verify | reset
    public function request_password_reset()
    {
        ob_start();
        header('Content-Type: application/json');

        $reply = function (array $data) {
            if (ob_get_length() !== false) {
                ob_end_clean();
            }
            echo json_encode($data);
            exit;
        };

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $reply(['success' => false, 'message' => 'Invalid request.']);
        }

        $action = $_POST['action'] ?? 'send';
        $email = strtolower(trim($_POST['email'] ?? ''));
        $code = trim($_POST['code'] ?? '');

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $reply(['success' => false, 'message' => 'Please enter a valid email address.']);
        }

        try {
            $model = new User();

            if ($action === 'send') {
                $r = $model->createResetCode($email, $_SERVER['REMOTE_ADDR'] ?? '');

                error_log('[reset] status=' . $r['status'] . ' email=' . $email);

                if ($r['status'] === 'throttled') {
                    $reply(['success' => false, 'message' => 'Too many requests. Please try again later.']);
                }
                if ($r['status'] === 'created' && !$model->sendResetCodeEmail($r['email'], $r['name'], $r['code'])) {
                    $reply(['success' => false, 'message' => 'We could not send the email right now. ' . ($GLOBALS['mail_error'] ?? '')]);
                }

                // same answer for found / not found / wait, so nobody can check which emails exist
                $reply(['success' => true, 'message' => 'If this email is registered, a 6-digit code was sent.']);
            }

            if ($action === 'verify') {
                $reply($model->verifyResetCode($email, $code)
                    ? ['success' => true]
                    : ['success' => false, 'message' => 'That code is wrong or expired.']);
            }

            if ($action === 'reset') {
                $reply($model->resetPasswordWithCode(
                    $email,
                    $code,
                    $_POST['password'] ?? '',
                    $_POST['confirm'] ?? ''
                ));
            }

            $reply(['success' => false, 'message' => 'Invalid request.']);
        } catch (\Throwable $e) {
            error_log('[request_password_reset] ' . $e->getMessage());
            $reply(['success' => false, 'message' => 'Something went wrong. Please try again later.']);
        }
    }
    /**
     * Call this at the top of any protected page.
     * Redirects to login if not logged in, or to the correct dashboard if the role doesn't match.
     */
    private function checkAuth($allowed_roles = [])
    {
        if (!isset($_SESSION['user_id'])) {
            header("Location: /learning_management/public/?url=login");
            exit;
        }

        if (!empty($allowed_roles) && !in_array($_SESSION['role'], $allowed_roles)) {
            // Redirect them back to their own dashboard
            $this->redirectToDashboard($_SESSION['role']);
        }
    }

    private function redirectToDashboard($role)
    {
        switch ($role) {
            case 'superadmin':
                header("Location: /learning_management/public/?url=super_admin");
                break;
            case 'admin':
                header("Location: /learning_management/public/?url=admin");
                break;
            case 'teacher':
                header("Location: /learning_management/public/?url=teacher");
                break;
            case 'student':
                header("Location: /learning_management/public/?url=dashboard");
                break;
            default:
                header("Location: /learning_management/public/?url=login");
                break;
        }
        exit;
    }

    // ============================================================
    // LOGIN — single form, single route. A hidden "login_type" field
    // ("student" or "staff") tells us which credential path to use:
    //   - student -> LRN + password, must resolve to role = student
    //   - staff   -> username/email + password, must resolve to
    //                role = teacher/admin/superadmin
    // ============================================================
    public function login()
    {
        // If already logged in, redirect to their dashboard
        if (isset($_SESSION['user_id'])) {
            $this->redirectToDashboard($_SESSION['role']);
        }

        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $identifier = trim($_POST['identifier'] ?? '');
            $password = $_POST['password'] ?? null;

            $genericError = "Incorrect LRN/email or password. Please try again.";

            $userModel = new User();
            $user = null;

            if ($identifier === '' || !$password) {
                $error = $genericError;
            } else {
                // 12 digits = LRN (student). Anything else = email or username.
                if (preg_match('/^\d{12}$/', $identifier)) {
                    $user = $userModel->loginByLRN($identifier)
                        ?: $userModel->loginByIdentifier($identifier);
                } else {
                    $user = $userModel->loginByIdentifier($identifier);
                }

                if (!$user) {
                    $error = $genericError;
                }
            }

            if ($user) {
                if (!password_verify($password, $user['password'])) {
                    $error = $genericError;
                } else {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['name'] = $userModel->getName($user['id']);

                    if ($user['role'] === 'student') {
                        $studentInfo = $userModel->getStudentInfo($user['id']);
                        $_SESSION['grade_level'] = $studentInfo['grade_level'] ?? null;
                        $_SESSION['section'] = $studentInfo['section_name'] ?? null;
                        $_SESSION['student_lrn'] = $studentInfo['student_LRN'] ?? null;
                    }

                    // role decides where they land: student / teacher / admin / superadmin
                    $this->redirectToDashboard($user['role']);
                }
            }
        }

        require "../app/view/login.php";
    }

    public function dashboard()
    {
        $this->checkAuth(['student']);
        $studentsController = new StudentsController();
        $studentsController->dashboardView();
    }
    public function admin()
    {
        $this->checkAuth(['admin']);
        require "../app/view/admin.php";
    }

    public function super_admin()
    {
        $this->checkAuth(['superadmin']);
        require "../app/view/super_admin.php";
    }

    public function teacher()
    {
        $this->checkAuth(['teacher']);
        require "../app/view/teacher.php";
    }

    // ============================================================
    // SIGNUP — LRN must exist in tbl_master_lrn before an account
    // can be created. Auto-approves on match; otherwise blocks signup.
    // ============================================================
    public function signup()
    {
        // Prevent logged-in users from accessing signup
        if (isset($_SESSION['user_id'])) {
            $this->redirectToDashboard($_SESSION['role']);
        }

        if ($_SERVER["REQUEST_METHOD"] === "POST") {

            $student_id = trim($_POST["student_id"] ?? '');
            $firstname = $_POST["firstname"] ?? null;
            $middle = $_POST["middle"] ?? null;
            $lastname = $_POST["lastname"] ?? null;
            $email = $_POST["email"] ?? null;
            $username = $_POST["username"] ?? null;
            $password = $_POST["password"] ?? null;
            $confirm_password = $_POST["confirm_password"] ?? null;
            $grade_level_id = $_POST["grade_level_id"] ?? null;
            $section_id = $_POST["section_id"] ?? null;

            $userModel = new User();
            $errors = [];

            if (!$student_id || !$firstname || !$lastname || !$email || !$username || !$password || !$grade_level_id || !$section_id) {
                die("Please fill in all required fields.");
            }

            // ── Verify LRN against the admin-imported masterlist FIRST ──
            $masterRecord = $userModel->matchAgainstMasterlist($student_id);
            if (!$masterRecord) {
                $errors['student_id'] = "This LRN was not found in our official student list. Please contact your school registrar.";
            }

            if ($userModel->isLRNTaken($student_id)) {
                $errors['student_id'] = "This LRN is already registered.";
            }

            if ($userModel->isEmailTaken($email)) {
                $errors['email'] = "This email is already in use.";
            }

            if ($password !== $confirm_password) {
                $errors['confirm_password'] = "Passwords do not match.";
            }

            $sections = $userModel->getSections();
            $sectionBelongsToGrade = false;
            foreach ($sections as $section) {
                if ($section['id'] == $section_id && $section['grade_level_id'] == $grade_level_id) {
                    $sectionBelongsToGrade = true;
                    break;
                }
            }

            if (!$sectionBelongsToGrade) {
                $errors['section_id'] = "The chosen section does not belong to the selected grade level.";
            }

            if (!empty($errors)) {
                $grades = $userModel->getGrades();
                $sections = $userModel->getSections();
                require "../app/view/signup.php";
                exit;
            }

            $name = trim($firstname . ' ' . ($middle ? $middle . '. ' : '') . $lastname);
            $password_HASH = password_hash($password, PASSWORD_DEFAULT);

            $newStudentId = $userModel->signup(
                $student_id,
                $name,
                $email,
                $username,
                $password_HASH,
                $grade_level_id,
                $section_id
            );

            if ($newStudentId) {
                $userModel->linkPendingEnrollments($student_id, $newStudentId);
            }

            $_SESSION['signup_success'] = true;
            header("Location: /learning_management/public/?url=signup");
            exit;
        }

        $studentModel = new User();
        $grades = $studentModel->getGrades();
        $sections = $studentModel->getSections();

        require "../app/view/signup.php";
    }

    public function logout()
    {
        session_destroy();
        header("Location: /learning_management/public/?url=login");
        exit;
    }
}