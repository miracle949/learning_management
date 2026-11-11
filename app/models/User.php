<?php

require_once "../core/Model.php";

class User extends Model
{

    // ============================================================
    // FORGOT PASSWORD — email + 6-digit code (students AND teachers)
    // ============================================================
    private const MAIL_USER = 'bonojaira25@gmail.com';        // <- your Gmail
    private const MAIL_PASS = 'szyb nqag benc qgye';           // <- Gmail App Password

    public function ensureResetCodeSchema(): void
    {
        if (!empty($_SESSION['_rc_schema_ok'])) {
            return;
        }
        try {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS tbl_password_reset_codes (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    code_hash VARCHAR(255) NOT NULL,
                    attempts INT NOT NULL DEFAULT 0,
                    expires_at DATETIME NOT NULL,
                    created_at DATETIME NOT NULL,
                    requested_ip VARCHAR(45) NULL,
                    INDEX idx_user (user_id),
                    INDEX idx_ip (requested_ip, created_at)
                )
            ");
            $col = $this->db->query("SHOW COLUMNS FROM tbl_users LIKE 'password_changed_at'");
            if ($col && $col->num_rows === 0) {
                $this->db->query("ALTER TABLE tbl_users ADD COLUMN password_changed_at DATETIME NULL DEFAULT NULL");
            }
            $_SESSION['_rc_schema_ok'] = 1;
        } catch (\Throwable $e) {
            error_log('[ensureResetCodeSchema] ' . $e->getMessage());
        }
    }

    private function findResetUserByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare("
            SELECT id, name, email FROM tbl_users
            WHERE email = ? AND role IN ('student', 'teacher')
            LIMIT 1
        ");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    // Returns ['status' => 'created'|'not_found'|'wait'|'throttled', ...]
    public function createResetCode(string $email, string $ip): array
    {
        $this->ensureResetCodeSchema();

        $this->db->query("DELETE FROM tbl_password_reset_codes WHERE expires_at < DATE_SUB(NOW(), INTERVAL 1 DAY)");

        $stmt = $this->db->prepare("
            SELECT COUNT(*) AS total FROM tbl_password_reset_codes
            WHERE requested_ip = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
        ");
        $stmt->bind_param("s", $ip);
        $stmt->execute();
        if ((int) $stmt->get_result()->fetch_assoc()['total'] >= 5) {
            return ['status' => 'throttled'];
        }

        $user = $this->findResetUserByEmail($email);
        if (!$user) {
            return ['status' => 'not_found'];
        }
        $userId = (int) $user['id'];

        $stmt = $this->db->prepare("
            SELECT id FROM tbl_password_reset_codes
            WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 60 SECOND) LIMIT 1
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            return ['status' => 'wait'];
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $hash = password_hash($code, PASSWORD_DEFAULT);

        $ins = $this->db->prepare("
            INSERT INTO tbl_password_reset_codes (user_id, code_hash, attempts, expires_at, created_at, requested_ip)
            VALUES (?, ?, 0, DATE_ADD(NOW(), INTERVAL 10 MINUTE), NOW(), ?)
        ");
        $ins->bind_param("iss", $userId, $hash, $ip);
        $ins->execute();

        return ['status' => 'created', 'name' => $user['name'], 'email' => $user['email'], 'code' => $code];
    }

    public function sendResetCodeEmail(string $toEmail, string $toName, string $code): bool
    {
        $base = dirname(__DIR__, 2) . '/PHPMailer/src/';
        if (!is_file($base . 'PHPMailer.php') || !is_file($base . 'SMTP.php') || !is_file($base . 'Exception.php')) {
            $GLOBALS['mail_error'] = 'PHPMailer files not found in ' . $base;
            error_log('[sendResetCodeEmail] ' . $GLOBALS['mail_error']);
            return false;
        }
        require_once $base . 'Exception.php';
        require_once $base . 'PHPMailer.php';
        require_once $base . 'SMTP.php';

        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = self::MAIL_USER;
            $mail->Password = self::MAIL_PASS;
            $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            // localhost (XAMPP) certificate fix — remove this on a real server
            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true,
                ]
            ];
            $mail->CharSet = 'UTF-8';
            $mail->setFrom(self::MAIL_USER, 'SHS Strand');
            $mail->addAddress($toEmail, $toName);
            $mail->isHTML(true);
            $mail->Subject = 'Your SHS Strand password reset code';
            $mail->Body = '<div style="font-family:Arial,sans-serif;max-width:420px;margin:auto">'
                . '<h2 style="color:#0077cc">SHS Strand</h2>'
                . '<p>Hi ' . htmlspecialchars($toName) . ',</p>'
                . '<p>Your password reset code is:</p>'
                . '<p style="font-size:32px;font-weight:bold;letter-spacing:8px;margin:16px 0">' . $code . '</p>'
                . '<p>This code expires in 10 minutes. If you did not ask for it, you can ignore this email.</p>'
                . '</div>';
            $mail->AltBody = "Your SHS Strand password reset code is $code. It expires in 10 minutes.";
            $mail->send();
            error_log('[reset] mail sent to ' . $toEmail);
            return true;
        } catch (\Throwable $e) {
            $GLOBALS['mail_error'] = $mail->ErrorInfo ?: $e->getMessage();
            error_log('[sendResetCodeEmail] ' . $GLOBALS['mail_error']);
            return false;
        }
    }

    // Returns the user id if the code is right, otherwise null. Max 5 wrong tries per code.
    public function verifyResetCode(string $email, string $code): ?int
    {
        $this->ensureResetCodeSchema();

        $user = $this->findResetUserByEmail($email);
        if (!$user || !preg_match('/^\d{6}$/', $code)) {
            return null;
        }
        $userId = (int) $user['id'];

        $stmt = $this->db->prepare("
            SELECT id, code_hash, attempts FROM tbl_password_reset_codes
            WHERE user_id = ? AND expires_at > NOW()
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row || (int) $row['attempts'] >= 5) {
            return null;
        }

        if (!password_verify($code, $row['code_hash'])) {
            $rowId = (int) $row['id'];
            $upd = $this->db->prepare("UPDATE tbl_password_reset_codes SET attempts = attempts + 1 WHERE id = ?");
            $upd->bind_param("i", $rowId);
            $upd->execute();
            return null;
        }
        return $userId;
    }

    public function resetPasswordWithCode(string $email, string $code, string $new, string $confirm): array
    {
        if (strlen($new) < 8) {
            return ['success' => false, 'message' => 'Your new password needs at least 8 characters.'];
        }
        if ($new !== $confirm) {
            return ['success' => false, 'message' => 'The new passwords do not match.'];
        }

        $userId = $this->verifyResetCode($email, $code);
        if (!$userId) {
            return ['success' => false, 'message' => 'That code is wrong or expired. Please request a new one.'];
        }

        $hash = password_hash($new, PASSWORD_DEFAULT);
        $upd = $this->db->prepare("UPDATE tbl_users SET password = ?, password_changed_at = NOW() WHERE id = ?");
        $upd->bind_param("si", $hash, $userId);
        $upd->execute();

        $del = $this->db->prepare("DELETE FROM tbl_password_reset_codes WHERE user_id = ?");
        $del->bind_param("i", $userId);
        $del->execute();

        return ['success' => true, 'message' => 'Your password has been changed. You can now log in.'];
    }

    public function isLRNTaken($student_lrn)
    {
        $stmt = $this->db->prepare("SELECT id FROM tbl_students WHERE student_LRN = ?");
        $stmt->bind_param("s", $student_lrn);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    public function isEmailTaken($email)
    {
        $stmt = $this->db->prepare("SELECT id FROM tbl_users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    public function login($email)
    {
        $stmt = $this->db->prepare("SELECT u.* FROM tbl_users u WHERE u.email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // ------------------------------------------------------------
    // STUDENT LOGIN — used by AuthController::login() when
    // login_type = "student". Joins tbl_students on student_LRN so
    // we get back the account's role/password plus their approval
    // status. Deliberately selects "s.status" (not "s.*") so the
    // student row's id column doesn't overwrite u.id in the merged
    // array — $user['id'] must stay the tbl_users.id used for the
    // session and getName()/getStudentInfo() lookups.
    // ------------------------------------------------------------
    public function loginByLRN($student_lrn)
    {
        $stmt = $this->db->prepare("
        SELECT u.*
        FROM tbl_users u
        JOIN tbl_students s ON s.user_id = u.id
        WHERE s.student_LRN = ?
        LIMIT 1
    ");
        $stmt->bind_param("s", $student_lrn);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // ------------------------------------------------------------
    // STAFF LOGIN — used by AuthController::login() when
    // login_type = "staff". Matches by username OR email. LEFT JOIN
    // (not JOIN) because teacher/admin/superadmin accounts have no
    // tbl_students row at all — s.status will just come back NULL
    // for them, which AuthController's Pending/Rejected checks
    // correctly skip over.
    // ------------------------------------------------------------
    public function loginByIdentifier($identifier)
    {
        $stmt = $this->db->prepare("
        SELECT u.*
        FROM tbl_users u
        WHERE u.email = ? OR u.username = ?
        LIMIT 1
    ");
        $stmt->bind_param("ss", $identifier, $identifier);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function signup($student_no, $name, $email, $username, $password, $grade_level_id, $section_id)
    {
        $sql = "INSERT INTO tbl_users (name, email, username, password, role) 
            VALUES (?, ?, ?, ?, 'student')";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ssss", $name, $email, $username, $password);
        $stmt->execute();
        $user_id = $this->db->insert_id;

        $sql2 = "INSERT INTO tbl_students (student_LRN, user_id, grade_level_id, section_id, status) 
         VALUES (?, ?, ?, ?, 'Pending')";
        $stmt2 = $this->db->prepare($sql2);
        $stmt2->bind_param("siii", $student_no, $user_id, $grade_level_id, $section_id);
        $stmt2->execute();
    }

    public function getGrades()
    {
        $result = $this->db->query("SELECT * FROM tbl_grade_level");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getSections()
    {
        $result = $this->db->query("SELECT * FROM tbl_sections");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getName($id)
    {
        $stmt = $this->db->prepare("SELECT name FROM tbl_users WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc()['name'] ?? null;
    }

    public function getStudentInfo($user_id)
    {
        $stmt = $this->db->prepare("
            SELECT g.name AS tbl_grade_level, sec.section_name
            FROM tbl_students s
            JOIN tbl_grade_level g ON s.grade_level_id = g.id
            JOIN tbl_sections sec ON s.section_id = sec.id
            WHERE s.user_id = ?
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // -------------------------------------------------------
    // Teacher methods
    // -------------------------------------------------------

    /**
     * Returns one row per subject + grade level combination.
     * e.g. "Computer System Servicing - Grade 11" and
     *      "Computer System Servicing - Grade 12" as separate class cards.
     * Sections are grouped within each subject+grade.
     */
    public function getAssignedClasses($teacher_id)
    {
        $stmt = $this->db->prepare("
            SELECT 
                s.id          AS subject_id,
                s.subject_name,
                g.id          AS grade_level_id,
                g.name        AS grade_name,
                GROUP_CONCAT(DISTINCT sec.section_name ORDER BY sec.id SEPARATOR ', ') AS sections
            FROM tbl_teacher_assignments ta
            JOIN tbl_subjects s    ON ta.subject_id     = s.id
            JOIN tbl_grade_level g ON ta.grade_level_id = g.id
            JOIN tbl_sections sec  ON ta.section_id     = sec.id
            WHERE ta.teacher_id = ?
            GROUP BY s.id, g.id
            ORDER BY s.subject_name, g.id
        ");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Counts distinct subject+grade combos as total classes.
     */
    public function getTeacherStats($teacher_id)
    {
        $stmt = $this->db->prepare("
            SELECT
                COUNT(DISTINCT CONCAT(ta.subject_id, '-', ta.grade_level_id)) AS total_classes
            FROM tbl_teacher_assignments ta
            WHERE ta.teacher_id = ?
        ");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Fetches subject name + grade + all sections for a subject+grade combo.
     * Pass grade_level_id for a specific grade, or omit for all grades.
     */
    public function getClassInfo($subject_id, $grade_level_id = null)
    {
        if ($grade_level_id) {
            $stmt = $this->db->prepare("
                SELECT 
                    s.subject_name,
                    g.name AS grade,
                    GROUP_CONCAT(DISTINCT sec.section_name ORDER BY sec.id SEPARATOR ', ') AS section
                FROM tbl_subjects s
                JOIN tbl_teacher_assignments ta ON ta.subject_id     = s.id
                JOIN tbl_grade_level g          ON ta.grade_level_id = g.id
                JOIN tbl_sections sec           ON ta.section_id     = sec.id
                WHERE s.id = ? AND g.id = ?
                GROUP BY s.id, g.id
            ");
            $stmt->bind_param("ii", $subject_id, $grade_level_id);
        } else {
            $stmt = $this->db->prepare("
                SELECT 
                    s.subject_name,
                    GROUP_CONCAT(DISTINCT g.name ORDER BY g.id SEPARATOR ', ')             AS grade,
                    GROUP_CONCAT(DISTINCT sec.section_name ORDER BY sec.id SEPARATOR ', ') AS section
                FROM tbl_subjects s
                LEFT JOIN tbl_teacher_assignments ta ON ta.subject_id     = s.id
                LEFT JOIN tbl_grade_level g          ON ta.grade_level_id = g.id
                LEFT JOIN tbl_sections sec           ON ta.section_id     = sec.id
                WHERE s.id = ?
                GROUP BY s.id
            ");
            $stmt->bind_param("i", $subject_id);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getTeacherInfo($user_id)
    {
        $stmt = $this->db->prepare("
            SELECT id, name, email, username
            FROM tbl_users
            WHERE id = ?
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getTeacherId($user_id)
    {
        $stmt = $this->db->prepare("
            SELECT id FROM tbl_teachers WHERE user_id = ?
        ");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row['id'] ?? null;
    }


}