<?php
require_once "../core/Model.php";

class Teacher extends Model
{

    // Adds section_id / teacher_id to tbl_interactive_modules if missing (runs once per session)
    public function ensureInteractiveModuleSchema(): void
    {
        if (!empty($_SESSION['_im_schema_ok'])) {
            return;
        }
        try {
            foreach (['section_id', 'teacher_id'] as $colName) {
                $col = $this->db->query("SHOW COLUMNS FROM tbl_interactive_modules LIKE '$colName'");
                if ($col && $col->num_rows === 0) {
                    $this->db->query("ALTER TABLE tbl_interactive_modules ADD COLUMN $colName INT NULL DEFAULT NULL");
                }
            }
            $_SESSION['_im_schema_ok'] = 1;
        } catch (\Throwable $e) {
            error_log('[ensureInteractiveModuleSchema] ' . $e->getMessage());
        }
    }

    // ============================================================
    // PASSWORD RESET REQUESTS (student asks -> teacher approves)
    // ============================================================

    public function ensurePasswordResetSchema(): void
    {
        if (!empty($_SESSION['_prt_schema_ok'])) {
            return;
        }
        try {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS tbl_password_reset_requests (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    student_id INT NOT NULL,
                    section_id INT NOT NULL DEFAULT 0,
                    status VARCHAR(15) NOT NULL DEFAULT 'pending',
                    requested_ip VARCHAR(45) NULL,
                    requested_at DATETIME NOT NULL,
                    handled_by INT NULL,
                    handled_at DATETIME NULL,
                    INDEX idx_section_status (section_id, status),
                    INDEX idx_student_status (student_id, status)
                )
            ");
            $_SESSION['_prt_schema_ok'] = 1;
        } catch (\Throwable $e) {
            error_log('[ensurePasswordResetSchema] ' . $e->getMessage());
        }
    }

    // Pending requests (oldest first) or history (newest first) for this teacher's sections
    public function getPasswordResetRequests(int $teacherId, bool $pending = true, int $limit = 100): array
    {
        $this->ensurePasswordResetSchema();

        $statusSql = $pending ? "r.status = 'pending'" : "r.status <> 'pending'";
        $order = $pending ? "r.requested_at ASC" : "r.handled_at DESC";

        $stmt = $this->db->prepare("
            SELECT r.id, r.status, r.requested_at, r.handled_at,
                   u.name AS student_name, st.student_LRN,
                   gl.name AS grade_name, sec.section_name
            FROM tbl_password_reset_requests r
            JOIN tbl_students st ON st.id = r.student_id
            JOIN tbl_users u     ON u.id  = r.user_id
            LEFT JOIN tbl_sections sec   ON sec.id = r.section_id
            LEFT JOIN tbl_grade_level gl ON gl.id  = sec.grade_level_id
            WHERE $statusSql
              AND EXISTS (
                  SELECT 1 FROM tbl_teacher_assignments ta
                  WHERE ta.teacher_id = ? AND ta.section_id = r.section_id
              )
            ORDER BY $order
            LIMIT ?
        ");
        $stmt->bind_param("ii", $teacherId, $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function countPendingPasswordRequests(int $teacherId): int
    {
        $this->ensurePasswordResetSchema();

        $stmt = $this->db->prepare("
            SELECT COUNT(*) AS total
            FROM tbl_password_reset_requests r
            WHERE r.status = 'pending'
              AND EXISTS (
                  SELECT 1 FROM tbl_teacher_assignments ta
                  WHERE ta.teacher_id = ? AND ta.section_id = r.section_id
              )
        ");
        $stmt->bind_param("i", $teacherId);
        $stmt->execute();
        return (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);
    }

    // Returns ['student_name','lrn','temp_password'] or null if not allowed / already handled.
    public function approvePasswordReset(int $requestId, int $teacherId, int $teacherUserId): ?array
    {
        $this->ensurePasswordResetSchema();

        $this->db->begin_transaction();
        try {
            $stmt = $this->db->prepare("
                SELECT r.id, r.user_id, u.name AS student_name, st.student_LRN
                FROM tbl_password_reset_requests r
                JOIN tbl_students st ON st.id = r.student_id
                JOIN tbl_users u     ON u.id  = r.user_id AND u.role = 'student'
                WHERE r.id = ? AND r.status = 'pending'
                  AND EXISTS (
                      SELECT 1 FROM tbl_teacher_assignments ta
                      WHERE ta.teacher_id = ? AND ta.section_id = r.section_id
                  )
                LIMIT 1 FOR UPDATE
            ");
            $stmt->bind_param("ii", $requestId, $teacherId);
            $stmt->execute();
            $req = $stmt->get_result()->fetch_assoc();
            if (!$req) {
                $this->db->rollback();
                return null;
            }

            $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
            $temp = '';
            for ($i = 0; $i < 8; $i++) {
                $temp .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $hash = password_hash($temp, PASSWORD_DEFAULT);

            $upd = $this->db->prepare("
                UPDATE tbl_users SET password = ?, password_changed_at = NULL
                WHERE id = ? AND role = 'student'
            ");
            $userId = (int) $req['user_id'];
            $upd->bind_param("si", $hash, $userId);
            $upd->execute();

            $done = $this->db->prepare("
                UPDATE tbl_password_reset_requests
                SET status = 'approved', handled_by = ?, handled_at = NOW()
                WHERE id = ? AND status = 'pending'
            ");
            $done->bind_param("ii", $teacherUserId, $requestId);
            $done->execute();

            $this->db->commit();

            return [
                'student_name' => $req['student_name'],
                'lrn' => $req['student_LRN'],
                'temp_password' => $temp,
            ];
        } catch (\Throwable $e) {
            $this->db->rollback();
            error_log('[approvePasswordReset] ' . $e->getMessage());
            return null;
        }
    }

    public function rejectPasswordReset(int $requestId, int $teacherId, int $teacherUserId): bool
    {
        $this->ensurePasswordResetSchema();

        $stmt = $this->db->prepare("
            UPDATE tbl_password_reset_requests r
            SET r.status = 'rejected', r.handled_by = ?, r.handled_at = NOW()
            WHERE r.id = ? AND r.status = 'pending'
              AND EXISTS (
                  SELECT 1 FROM tbl_teacher_assignments ta
                  WHERE ta.teacher_id = ? AND ta.section_id = r.section_id
              )
        ");
        $stmt->bind_param("iii", $teacherUserId, $requestId, $teacherId);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }

    public function getTeacherIdByUserId($user_id)
    {
        $stmt = $this->db->prepare("SELECT id AS teacher_id FROM tbl_teachers WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // ============================================================
    // SUBJECT ACCESS (Admin > Subject Access) — teacher side
    // A teacher's class (subject + section) is visible when:
    //  - it's an ELECTIVE that is switched ON for that section, or
    //  - it's a CORE subject that is ON (default ON) AND no elective
    //    is switched ON in that section (electives/core never mix)
    // Pass SQL column names (or "?" placeholders).
    // ============================================================
    private function visibleClassSql(string $teacherCol, string $subjectCol, string $sectionCol): string
    {
        return "EXISTS (
        SELECT 1
        FROM tbl_teacher_assignments vta
        JOIN tbl_subjects vs ON vs.id = vta.subject_id
        LEFT JOIN tbl_subject_section_access va
               ON va.subject_id = vta.subject_id AND va.section_id = vta.section_id
        WHERE vta.teacher_id = {$teacherCol}
          AND vta.subject_id = {$subjectCol}
          AND vta.section_id = {$sectionCol}
          AND (
                (COALESCE(vs.is_core, 1) = 0 AND COALESCE(va.is_enabled, 1) = 1)
            OR (COALESCE(vs.is_core, 1) = 1 AND COALESCE(va.is_enabled, 1) = 1
                AND NOT EXISTS (
                    SELECT 1
                    FROM tbl_subject_section_access ea
                    JOIN tbl_subjects es ON es.id = ea.subject_id AND es.is_core = 0
                    JOIN tbl_teacher_assignments eta
                            ON eta.subject_id = ea.subject_id AND eta.section_id = ea.section_id
                    WHERE ea.section_id = vta.section_id AND ea.is_enabled = 1
                ))
            )
    )";
    }

    /** true if this class (subject + section) is currently switched ON for the teacher */
    public function isClassVisibleToTeacher(int $teacherId, int $subjectId, int $sectionId): bool
    {
        $stmt = $this->db->prepare("SELECT " . $this->visibleClassSql('?', '?', '?') . " AS ok");
        $stmt->bind_param("iii", $teacherId, $subjectId, $sectionId);
        $stmt->execute();
        return (int) ($stmt->get_result()->fetch_assoc()['ok'] ?? 0) === 1;
    }

    public function getTeacherClasses($teacher_id)
    {
        $this->ensureInteractiveModuleSchema();

        $sql = "
    SELECT
        ta.subject_id,
        ta.grade_level_id,
        ta.section_id,
        s.subject_name,
        gl.name AS grade_name,
        sec.section_name AS section,

        -- same rule as the People tab: enrollment must have a real student + user
        (
            SELECT COUNT(DISTINCT se.student_id)
            FROM tbl_student_enrollments se
            JOIN tbl_students st ON st.id = se.student_id
            JOIN tbl_users u     ON u.id  = st.user_id
            WHERE se.subject_id = ta.subject_id
              AND se.section_id = ta.section_id
        ) AS student_count,

        -- same rule as the Stream tab: this class's materials only
        (
            SELECT COUNT(*) FROM tbl_modules m
            WHERE m.subject_id = ta.subject_id
              AND m.section_id = ta.section_id
              AND m.teacher_id = ta.teacher_id
        ) AS material_count,

        -- same rule as the Stream tab: this class's announcements only
        (
            SELECT COUNT(*) FROM tbl_notifications n
            WHERE n.subject_id = ta.subject_id
              AND n.section_id = ta.section_id
              AND n.type = 'announcement'
        ) AS announcement_count,

        (
            SELECT COUNT(*) FROM tbl_interactive_modules im
            WHERE im.subject_id = ta.subject_id
              AND im.section_id = ta.section_id
              AND im.teacher_id = ta.teacher_id
        ) AS interactive_module_count
    FROM tbl_teacher_assignments ta
    JOIN tbl_subjects s     ON ta.subject_id     = s.id
    JOIN tbl_grade_level gl  ON ta.grade_level_id = gl.id
    JOIN tbl_sections sec    ON ta.section_id     = sec.id
    WHERE ta.teacher_id = ?
      AND " . $this->visibleClassSql('ta.teacher_id', 'ta.subject_id', 'ta.section_id') . "
    ORDER BY gl.name, s.subject_name, sec.section_name
    ";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getUserIdByTeacherId($teacher_id)
    {
        $stmt = $this->db->prepare("SELECT user_id FROM tbl_teachers WHERE id = ?");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row['user_id'] ?? null;
    }

    // ============================================================
    // Get class info for ONE specific section.
    // ============================================================
    public function getClassInfo($subjectId, $gradeLevelId, $sectionId = 0)
    {
        $sql = "
        SELECT
            s.subject_name,
            s.subject_code,
            gl.name          AS grade,
            sec.section_name AS section,
            sec.id           AS section_id,
            gl.id            AS grade_level_id
        FROM tbl_subjects s
        JOIN tbl_grade_level gl  ON gl.id  = s.grade_level_id
        JOIN tbl_sections    sec ON sec.grade_level_id = gl.id
        WHERE s.id = ? AND gl.id = ?
    ";
        $params = [$subjectId, $gradeLevelId];
        $types = "ii";

        if ($sectionId > 0) {
            $sql .= " AND sec.id = ?";
            $params[] = $sectionId;
            $types .= "i";
        }
        $sql .= " LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // ============================================================
// Class progress overview (Submitted / Graded / Pending / %)
// ============================================================
    public function getClassProgressStats($subjectId, $teacherId, $sectionId = 0)
    {
        $sql = "
    SELECT
        COUNT(*) AS total_submitted,
        SUM(CASE WHEN asub.points_earned IS NOT NULL THEN 1 ELSE 0 END) AS total_graded
    FROM tbl_assignment_submissions asub
    JOIN tbl_assignments a ON a.id = asub.assignment_id
    JOIN tbl_students st   ON st.id = asub.student_id
    WHERE a.subject_id = ? AND a.teacher_id = ?
";
        $params = [$subjectId, $teacherId];
        $types = "ii";

        if ($sectionId > 0) {
            $sql .= " AND a.section_id = ? AND st.section_id = ?";
            $params[] = $sectionId;
            $params[] = $sectionId;
            $types .= "ii";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc() ?: ['total_submitted' => 0, 'total_graded' => 0];

        $submitted = (int) ($row['total_submitted'] ?? 0);
        $graded = (int) ($row['total_graded'] ?? 0);
        $pending = max(0, $submitted - $graded);
        $percentage = $submitted > 0 ? (int) round(($graded / $submitted) * 100) : 0;

        return [
            'submitted' => $submitted,
            'graded' => $graded,
            'pending' => $pending,
            'percentage' => $percentage,
            'total_students' => $this->getStudentCountBySection($subjectId, $sectionId),
        ];
    }

    // ============================================================
    // Count students enrolled in a specific subject + section.
    // ============================================================
    public function getStudentCountBySection($subjectId, $sectionId = 0)
    {
        $sql = "
        SELECT COUNT(DISTINCT se.student_id) AS total
        FROM tbl_student_enrollments se
        JOIN tbl_students st ON st.id = se.student_id
        JOIN tbl_users u     ON u.id  = st.user_id
        WHERE se.subject_id = ?
    ";

        if ($sectionId > 0) {
            $sql .= " AND se.section_id = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("ii", $subjectId, $sectionId);
        } else {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("i", $subjectId);
        }

        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function getTeacherStats($teacher_id)
    {
        $sql = "SELECT COUNT(*) AS total_classes, 0 AS total_modules
                FROM tbl_teacher_assignments ta
                WHERE ta.teacher_id = ?
                  AND " . $this->visibleClassSql('ta.teacher_id', 'ta.subject_id', 'ta.section_id');
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getStudentCountPerClass($teacher_id)
    {
        $sql = "
            SELECT ta.subject_id, ta.section_id, COUNT(se.student_id) AS total_students
            FROM tbl_teacher_assignments ta
            LEFT JOIN tbl_student_enrollments se
                ON se.subject_id = ta.subject_id AND se.section_id = ta.section_id
            WHERE ta.teacher_id = ?
            GROUP BY ta.subject_id, ta.section_id
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // ============================================================
// EDIT — Announcement
// ============================================================
    public function getAnnouncementById($id)
    {
        $stmt = $this->db->prepare("
        SELECT id, title, message AS body, subject_id, section_id, sender_id
        FROM tbl_notifications
        WHERE id = ? AND type = 'announcement'
        LIMIT 1
    ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function updateAnnouncement($id, $userId, $title, $body)
    {
        $stmt = $this->db->prepare("
        UPDATE tbl_notifications
        SET title = ?, message = ?
        WHERE id = ? AND sender_id = ? AND type = 'announcement'
    ");
        $stmt->bind_param("ssii", $title, $body, $id, $userId);
        return $stmt->execute();
    }

    // ============================================================
// EDIT — CF Module (Stream material), with file support
// ============================================================
    public function updateCFModule(
        $id,
        $teacherId,
        $title,
        $description,
        $fileName = null,
        $filePath = null,
        $fileType = null,
        $fileSize = null,
        $removeFile = false
    ) {
        if ($fileName !== null) {
            // New file uploaded — replace
            $stmt = $this->db->prepare("
            UPDATE tbl_modules
            SET title = ?, description = ?, file_name = ?, file_path = ?, file_type = ?, file_size = ?
            WHERE id = ? AND teacher_id = ?
        ");
            $stmt->bind_param(
                "sssssiii",
                $title,
                $description,
                $fileName,
                $filePath,
                $fileType,
                $fileSize,
                $id,
                $teacherId
            );
        } elseif ($removeFile) {
            // Explicitly cleared the attached file
            $stmt = $this->db->prepare("
            UPDATE tbl_modules
            SET title = ?, description = ?, file_name = NULL, file_path = NULL, file_type = NULL, file_size = 0
            WHERE id = ? AND teacher_id = ?
        ");
            $stmt->bind_param("ssii", $title, $description, $id, $teacherId);
        } else {
            // Keep existing file untouched
            $stmt = $this->db->prepare("
            UPDATE tbl_modules
            SET title = ?, description = ?
            WHERE id = ? AND teacher_id = ?
        ");
            $stmt->bind_param("ssii", $title, $description, $id, $teacherId);
        }
        return $stmt->execute();
    }

    // ============================================================
// EDIT — Assignment, with file support
// ============================================================
    public function updateAssignmentDetails(
        $id,
        $teacherId,
        $title,
        $description,
        $task,
        $instructions,
        $type,
        $dueDate,
        $dueTime,
        $points,
        $fileName = null,
        $filePath = null,
        $fileType = null,
        $removeFile = false
    ) {
        if ($fileName !== null) {
            $stmt = $this->db->prepare("
            UPDATE tbl_assignments
            SET title = ?, description = ?, task = ?, instructions = ?, type = ?,
                due_date = ?, due_time = ?, points = ?,
                file_name = ?, file_path = ?, file_type = ?
            WHERE id = ? AND teacher_id = ?
        ");
            $stmt->bind_param(
                "sssssssisssii",
                $title,
                $description,
                $task,
                $instructions,
                $type,
                $dueDate,
                $dueTime,
                $points,
                $fileName,
                $filePath,
                $fileType,
                $id,
                $teacherId
            );
        } elseif ($removeFile) {
            $stmt = $this->db->prepare("
            UPDATE tbl_assignments
            SET title = ?, description = ?, task = ?, instructions = ?, type = ?,
                due_date = ?, due_time = ?, points = ?,
                file_name = NULL, file_path = NULL, file_type = NULL
            WHERE id = ? AND teacher_id = ?
        ");
            $stmt->bind_param(
                "sssssssiii",
                $title,
                $description,
                $task,
                $instructions,
                $type,
                $dueDate,
                $dueTime,
                $points,
                $id,
                $teacherId
            );
        } else {
            $stmt = $this->db->prepare("
            UPDATE tbl_assignments
            SET title = ?, description = ?, task = ?, instructions = ?, type = ?,
                due_date = ?, due_time = ?, points = ?
            WHERE id = ? AND teacher_id = ?
        ");
            $stmt->bind_param(
                "sssssssiii",
                $title,
                $description,
                $task,
                $instructions,
                $type,
                $dueDate,
                $dueTime,
                $points,
                $id,
                $teacherId
            );
        }
        return $stmt->execute();
    }

    public function getRecentStudents($limit = 5)
    {
        $sql = "
            SELECT u.name, gl.name AS grade_level_name, sec.section_name
            FROM tbl_students s
            JOIN tbl_users u ON s.user_id = u.id
            JOIN tbl_grade_level gl ON s.grade_level_id = gl.id
            JOIN tbl_sections sec ON s.section_id = sec.id
            WHERE u.role = 'student' AND u.status = '1'
            ORDER BY s.id DESC LIMIT ?
        ";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $result = $stmt->get_result();
        $students = [];
        while ($row = $result->fetch_assoc())
            $students[] = $row;
        return $students;
    }

    public function createTeacher($name, $username, $password)
    {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $this->db->prepare("INSERT INTO tbl_users (name, username, password, role) VALUES (?, ?, ?, 'teacher')");
        $stmt->bind_param("sss", $name, $username, $hashed);
        $stmt->execute();
        $user_id = $this->db->insert_id;

        $stmt2 = $this->db->prepare("INSERT INTO tbl_teachers (user_id) VALUES (?)");
        $stmt2->bind_param("i", $user_id);
        $stmt2->execute();
        return $this->db->insert_id;
    }

    private function generateJoinCode($length = 7)
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        do {
            $code = '';
            for ($i = 0; $i < $length; $i++) {
                $code .= $characters[random_int(0, strlen($characters) - 1)];
            }
            $stmt = $this->db->prepare("SELECT COUNT(*) AS cnt FROM tbl_teacher_assignments WHERE join_code = ?");
            $stmt->bind_param("s", $code);
            $stmt->execute();
            $count = (int) $stmt->get_result()->fetch_assoc()['cnt'];
            $stmt->close();
        } while ($count > 0);

        return $code;
    }

    public function assignSubjectsAndSections($teacher_id, $assigned_subjects, $assigned_sections)
    {
        foreach ($assigned_subjects as $subject_id) {

            $stmt = $this->db->prepare("SELECT grade_level_id FROM tbl_subjects WHERE id = ?");
            $stmt->bind_param("i", $subject_id);
            $stmt->execute();
            $subject = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            $grade_level_id = $subject['grade_level_id'] ?? null;

            foreach ($assigned_sections as $section_id) {
                $check = $this->db->prepare("SELECT id FROM tbl_sections WHERE id = ? AND grade_level_id = ?");
                $check->bind_param("ii", $section_id, $grade_level_id);
                $check->execute();
                $match = $check->get_result()->fetch_assoc();
                $check->close();

                if ($match) {
                    $exist = $this->db->prepare("
                    SELECT id, join_code FROM tbl_teacher_assignments
                    WHERE teacher_id = ? AND subject_id = ? AND section_id = ?
                ");
                    $exist->bind_param("iii", $teacher_id, $subject_id, $section_id);
                    $exist->execute();
                    $existing = $exist->get_result()->fetch_assoc();
                    $exist->close();

                    if ($existing) {
                        if (empty($existing['join_code'])) {
                            $join_code = $this->generateJoinCode(7);
                            $upd = $this->db->prepare("UPDATE tbl_teacher_assignments SET join_code = ? WHERE id = ?");
                            $upd->bind_param("si", $join_code, $existing['id']);
                            $upd->execute();
                            $upd->close();
                        }
                    } else {
                        $join_code = $this->generateJoinCode(7);
                        $insert = $this->db->prepare("
                        INSERT INTO tbl_teacher_assignments (teacher_id, subject_id, grade_level_id, section_id, join_code)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                        $insert->bind_param("iiiis", $teacher_id, $subject_id, $grade_level_id, $section_id, $join_code);
                        $insert->execute();
                        $insert->close();
                    }
                }
            }
        }
    }

    public function getAllStudents($limit = 10, $offset = 0)
    {
        $sql = "
        SELECT 
            s.id AS student_id,
            s.user_id,
            s.grade_level_id,
            s.section_id,
            s.student_LRN,
            s.status,
            u.name,
            gl.name AS grade_level,
            sec.section_name
        FROM tbl_students s
        JOIN tbl_users u ON s.user_id = u.id
        JOIN tbl_grade_level gl ON s.grade_level_id = gl.id
        JOIN tbl_sections sec ON s.section_id = sec.id
        WHERE u.role = 'student'
        ORDER BY gl.name ASC, sec.section_name ASC, u.name ASC
        LIMIT ? OFFSET ?
    ";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ii", $limit, $offset);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function countAllStudents()
    {
        $sql = "
        SELECT COUNT(*) AS total
        FROM tbl_students s
        JOIN tbl_users u ON s.user_id = u.id
        WHERE u.role = 'student'
    ";
        $result = $this->db->query($sql);
        return (int) $result->fetch_assoc()['total'];
    }

    public function getAllTeachersFiltered(
        string $search = '',
        string $grade = '',
        string $section = '',
        string $status = ''
    ): array {

        $innerSQL = "
            SELECT
                t.id   AS teacher_id,
                u.name,
                COUNT(DISTINCT ta.id) AS class_count,
                GROUP_CONCAT(
                    DISTINCT CONCAT(s.id, '~~', s.subject_name)
                    ORDER BY s.subject_name SEPARATOR '||'
                ) AS subjects_raw,
                GROUP_CONCAT(
                    DISTINCT CONCAT(gl.name, ' - ', sec.section_name)
                    ORDER BY gl.name, sec.section_name SEPARATOR '||'
                ) AS sections_raw,
                GROUP_CONCAT(
                    DISTINCT LOWER(gl.name)
                    ORDER BY gl.name SEPARATOR '|'
                ) AS grades_raw
            FROM tbl_teachers t
            JOIN  tbl_users u  ON t.user_id = u.id
            LEFT JOIN tbl_teacher_assignments ta ON ta.teacher_id = t.id
            LEFT JOIN tbl_subjects s             ON ta.subject_id   = s.id
            LEFT JOIN tbl_sections sec           ON ta.section_id   = sec.id
            LEFT JOIN tbl_grade_level gl         ON ta.grade_level_id = gl.id
            WHERE u.role = 'teacher'
            GROUP BY t.id, u.name
        ";

        $outerWhere = [];
        $params = [];
        $types = '';

        if ($search !== '') {
            $like = '%' . $search . '%';
            $outerWhere[] = "(name LIKE ?)";
            $params[] = $like;
            $types .= 's';
        }

        if ($grade !== '') {
            $outerWhere[] = "FIND_IN_SET(LOWER(?), REPLACE(LOWER(COALESCE(grades_raw,'')), '|', ',')) > 0";
            $params[] = strtolower($grade);
            $types .= 's';
        }

        if ($section !== '') {
            $outerWhere[] = "LOWER(COALESCE(sections_raw,'')) LIKE ?";
            $params[] = '%' . strtolower($section) . '%';
            $types .= 's';
        }

        $outerWhereClause = $outerWhere
            ? 'WHERE ' . implode(' AND ', $outerWhere)
            : '';

        $sql = "
            SELECT *
            FROM ({$innerSQL}) AS teacher_agg
            {$outerWhereClause}
            ORDER BY name ASC
        ";

        if ($params) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
        }

        $teachers = [];
        while ($row = $result->fetch_assoc()) {

            if (!empty($row['subjects_raw'])) {
                $pairs = explode('||', $row['subjects_raw']);
                $row['subjects'] = array_map(function ($pair) {
                    $parts = explode('~~', $pair, 2);
                    return ['id' => $parts[0] ?? '', 'name' => $parts[1] ?? '', 'join_code' => ''];
                }, $pairs);
            } else {
                $row['subjects'] = [];
            }

            $row['sections'] = !empty($row['sections_raw'])
                ? explode('||', $row['sections_raw'])
                : [];

            unset($row['subjects_raw'], $row['sections_raw'], $row['grades_raw']);

            $isActive = (int) $row['class_count'] > 0;
            $row['status_label'] = $isActive ? 'Active' : 'Not Active';

            if ($status !== '' && strtolower($status) !== strtolower($row['status_label'])) {
                continue;
            }

            $teachers[] = $row;
        }

        return $teachers;
    }

    public function updateTeacherInfo(int $teacher_id, string $name, string $username): void
    {
        $stmt = $this->db->prepare("SELECT user_id FROM tbl_teachers WHERE id = ?");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row)
            return;

        $stmt = $this->db->prepare("UPDATE tbl_users SET name = ?, username = ? WHERE id = ?");
        $stmt->bind_param("ssi", $name, $username, $row['user_id']);
        $stmt->execute();
        $stmt->close();
    }

    public function deleteTeacherAssignments(int $teacher_id): void
    {
        $stmt = $this->db->prepare("DELETE FROM tbl_teacher_assignments WHERE teacher_id = ?");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        $stmt->close();
    }

    public function updateTeacherAssignments(int $teacher_id, array $subject_ids, array $section_ids): void
    {
        $del = $this->db->prepare("DELETE FROM tbl_teacher_assignments WHERE teacher_id = ?");
        $del->bind_param("i", $teacher_id);
        $del->execute();
        $del->close();

        if (!empty($subject_ids) && !empty($section_ids)) {
            $this->assignSubjectsAndSections($teacher_id, $subject_ids, $section_ids);
        }
    }

    public function getAllTeachers()
    {
        $sql = "
    SELECT t.id AS teacher_id, u.name,
        GROUP_CONCAT(DISTINCT CONCAT(s.id, '~~', s.subject_name)
            ORDER BY s.subject_name SEPARATOR '||') AS subjects,
        COUNT(DISTINCT ta.id) AS class_count,
        GROUP_CONCAT(DISTINCT CONCAT(gl.name, ' - ', sec.section_name)
            ORDER BY gl.name SEPARATOR '||') AS sections
    FROM tbl_teachers t
    JOIN tbl_users u ON t.user_id = u.id
    LEFT JOIN tbl_teacher_assignments ta ON ta.teacher_id = t.id
    LEFT JOIN tbl_subjects s ON ta.subject_id = s.id
    LEFT JOIN tbl_sections sec ON ta.section_id = sec.id
    LEFT JOIN tbl_grade_level gl ON ta.grade_level_id = gl.id
    WHERE u.role = 'teacher'
    GROUP BY t.id, u.name ORDER BY u.name ASC
    ";

        $result = $this->db->query($sql);
        $teachers = [];
        while ($row = $result->fetch_assoc()) {
            if ($row['subjects']) {
                $pairs = explode('||', $row['subjects']);
                $row['subjects'] = array_map(function ($pair) {
                    $parts = explode('~~', $pair, 2);
                    return [
                        'id' => $parts[0] ?? '',
                        'name' => $parts[1] ?? '',
                        'join_code' => ''
                    ];
                }, $pairs);
            } else {
                $row['subjects'] = [];
            }
            $row['sections'] = $row['sections'] ? explode('||', $row['sections']) : [];
            $teachers[] = $row;
        }
        return $teachers;
    }

    public function getEnrolledStudentsBySubject($subject_id, $teacher_id)
    {
        $stmt = $this->db->prepare("
        SELECT u.name,
               gl.name AS grade_level,
               sec.section_name,
               sec.id AS section_id,
               ta.join_code
        FROM tbl_student_enrollments se
        JOIN tbl_students st  ON st.id  = se.student_id
        JOIN tbl_users u      ON u.id   = st.user_id
        JOIN tbl_sections sec ON sec.id = se.section_id
        JOIN tbl_grade_level gl ON gl.id = sec.grade_level_id
        LEFT JOIN tbl_teacher_assignments ta
            ON ta.subject_id  = se.subject_id
            AND ta.section_id  = se.section_id
            AND ta.teacher_id  = ?
        WHERE se.subject_id = ?
        ORDER BY sec.section_name ASC, u.name ASC
    ");
        $stmt->bind_param("ii", $teacher_id, $subject_id);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $grouped = [];
        foreach ($rows as $row) {
            $key = $row['grade_level'] . ' - ' . $row['section_name'];
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'section_label' => $key,
                    'join_code' => $row['join_code'] ?? '',
                    'students' => []
                ];
            }
            $grouped[$key]['students'][] = $row;
        }

        return array_values($grouped);
    }

    // ============================================================
    // NOTIFICATIONS (formerly announcements)
    // ============================================================
    public function getAnnouncements($subjectId, $teacherId, $sectionId = 0)
    {
        $sql = "SELECT id, title, message AS body, created_at AS posted_at 
            FROM tbl_notifications 
            WHERE subject_id = ? AND type = 'announcement'";
        $params = [$subjectId];
        $types = "i";

        if ($sectionId > 0) {
            $sql .= " AND section_id = ?";
            $params[] = $sectionId;
            $types .= "i";
        }
        $sql .= " ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function insertAnnouncement($subjectId, $sectionId, $teacherId, $title, $body)
    {
        $userId = $this->getUserIdByTeacherId($teacherId);
        if (!$userId)
            return null;

        $stmt = $this->db->prepare("
        INSERT INTO tbl_notifications (sender_id, subject_id, section_id, title, message, type, created_at)
        VALUES (?, ?, ?, ?, ?, 'announcement', NOW())
    ");
        $stmt->bind_param("iiiss", $userId, $subjectId, $sectionId, $title, $body);
        $stmt->execute();
        return $this->db->insert_id;
    }

    // ============================================================
    // ASSIGNMENTS
    // ============================================================
    public function getAssignments($subjectId, $teacherId, $sectionId = 0)
    {
        $sql = "SELECT id, title, description, task, instructions, type, due_date, due_time, points, created_at,
                   file_name, file_path, file_type, allow_submission,
                   (SELECT COUNT(*) FROM tbl_assignment_quiz_questions q
                    WHERE q.assignment_id = tbl_assignments.id) AS quiz_question_count
            FROM tbl_assignments
            WHERE subject_id = ? AND teacher_id = ?";

        $params = [$subjectId, $teacherId];
        $types = "ii";

        if ($sectionId > 0) {
            // section_id = 0 means "all sections" (same convention used elsewhere in this model)
            $sql .= " AND section_id = ?";
            $params[] = $sectionId;
            $types .= "i";
        }

        $sql .= " ORDER BY created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function insertAssignment(
        $subjectId,
        $sectionId,
        $teacherId,
        $type,
        $title,
        $description,
        $task,
        $instructions,
        $dueDate,
        $due_time,
        $points,
        $fileName = null,
        $filePath = null,
        $fileType = null
    ) {
        $desc = $description ?? null;
        $task = $task ?? null;
        $instr = $instructions ?? null;
        $type = $type ?? 'seatwork';
        $due = $dueDate ?? null;
        $dTime = $due_time ?? '23:59:00';
        $fName = $fileName ?? null;
        $fPath = $filePath ?? null;
        $fType = $fileType ?? null;

        $stmt = $this->db->prepare("
        INSERT INTO tbl_assignments 
            (subject_id, section_id, teacher_id, type, title, description, task, instructions, 
             due_date, due_time, points, file_name, file_path, file_type, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
        $stmt->bind_param(
            "iiisssssssisss",
            $subjectId,
            $sectionId,
            $teacherId,
            $type,
            $title,
            $desc,
            $task,
            $instr,
            $due,
            $dTime,
            $points,
            $fName,
            $fPath,
            $fType
        );
        $stmt->execute();
        return $this->db->insert_id;
    }


    // ============================================================
    // STUDENT SUBMISSIONS
    // ============================================================
    public function getSubmissions($assignmentId, $sectionId = 0)
    {
        $this->ensureReturnSchema();
        $sql = "
    SELECT
        asub.id, asub.student_id, asub.file_path, asub.submitted_at, asub.status,
        asub.points_earned, asub.feedback, asub.returned_at,
        u.name AS student_name
    FROM tbl_assignment_submissions asub
    JOIN tbl_students st ON st.id = asub.student_id
    JOIN tbl_users    u  ON u.id  = st.user_id
    WHERE asub.assignment_id = ?";
        $params = [$assignmentId];
        $types = "i";
        if ($sectionId > 0) {
            $sql .= " AND st.section_id = ?";
            $params[] = $sectionId;
            $types .= "i";
        }
        $sql .= " ORDER BY asub.submitted_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getEnrolledStudentsBySection($subject_id, $section_id)
    {
        $stmt = $this->db->prepare("
        SELECT se.student_id, u.name, sec.section_name, gl.name AS grade_level
        FROM tbl_student_enrollments se
        JOIN tbl_students st    ON st.id  = se.student_id
        JOIN tbl_users u        ON u.id   = st.user_id
        JOIN tbl_sections sec   ON sec.id = se.section_id
        JOIN tbl_grade_level gl ON gl.id  = sec.grade_level_id
        LEFT JOIN tbl_master_lrn ml ON ml.id = st.master_lrn_id
        WHERE se.subject_id = ? AND se.section_id = ?
        GROUP BY se.student_id, u.name, sec.section_name, gl.name,
                 ml.last_name, ml.first_name
        ORDER BY COALESCE(NULLIF(ml.last_name, ''), SUBSTRING_INDEX(u.name, ' ', -1)) ASC,
                 COALESCE(NULLIF(ml.first_name, ''), u.name) ASC
    ");
        $stmt->bind_param("ii", $subject_id, $section_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getPairsForTeachers(array $teacherIds): array
    {
        if (empty($teacherIds))
            return [];

        $placeholders = implode(',', array_fill(0, count($teacherIds), '?'));
        $stmt = $this->db->prepare("
        SELECT teacher_id, section_id, subject_id
        FROM tbl_teacher_assignments
        WHERE teacher_id IN ($placeholders)
    ");
        $stmt->bind_param(str_repeat('i', count($teacherIds)), ...$teacherIds);
        $stmt->execute();

        $out = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            $out[(int) $r['teacher_id']][(string) $r['section_id']][] = (int) $r['subject_id'];
        }
        return $out;
    }

    // ============================================================
    // MODULES
    // ============================================================
    public function countModules($subjectId)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) AS total FROM tbl_modules WHERE subject_id = ?");
        $stmt->bind_param("i", $subjectId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    // $sectionId > 0 → count only that section's modules, so every
    // section's numbering starts at "Module 1".
    public function countInteractiveModules($subjectId, $sectionId = 0)
    {
        $this->ensureInteractiveModuleSchema();
        if ($sectionId > 0) {
            $stmt = $this->db->prepare("SELECT COUNT(*) AS total FROM tbl_interactive_modules WHERE subject_id = ? AND section_id = ?");
            $stmt->bind_param("ii", $subjectId, $sectionId);
        } else {
            $stmt = $this->db->prepare("SELECT COUNT(*) AS total FROM tbl_interactive_modules WHERE subject_id = ?");
            $stmt->bind_param("i", $subjectId);
        }
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function countLessons($interactiveModuleId)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) AS total FROM tbl_lessons WHERE interactive_module_id = ?");
        $stmt->bind_param("i", $interactiveModuleId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function backfillJoinCodes()
    {
        $stmt = $this->db->prepare("SELECT id FROM tbl_teacher_assignments WHERE join_code IS NULL OR join_code = ''");
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($rows as $row) {
            $join_code = $this->generateJoinCode(7);
            $upd = $this->db->prepare("UPDATE tbl_teacher_assignments SET join_code = ? WHERE id = ?");
            $upd->bind_param("si", $join_code, $row['id']);
            $upd->execute();
            $upd->close();
        }
    }

    public function getModules($subjectId, $teacherId = null, $sectionId = 0)
    {
        $sql = "SELECT id, title, description, posted_at,
                   file_name, file_path, file_type, file_size
            FROM tbl_modules WHERE subject_id = ?";
        $params = [$subjectId];
        $types = "i";

        if ($teacherId) {
            $sql .= " AND teacher_id = ?";
            $params[] = $teacherId;
            $types .= "i";
        }
        if ($sectionId > 0) {
            $sql .= " AND section_id = ?";
            $params[] = $sectionId;
            $types .= "i";
        }
        $sql .= " ORDER BY posted_at ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getMaterialsByModule($moduleId)
    {
        $stmt = $this->db->prepare("
            SELECT id, file_name, file_type, file_size, file_path
            FROM tbl_modules WHERE id = ?
        ");
        $stmt->bind_param("i", $moduleId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row && $row['file_name']) {
            return [$row];
        }
        return [];
    }

    // $sectionId > 0 → only modules created for that section
    public function getInteractiveModulesWithCount($subjectId, $teacherId = 0, $sectionId = 0)
    {

        $this->ensureModuleHiddenSchema();

        $sql = "
    SELECT 
        im.id, im.title, im.description, im.created_at,
        im.is_hidden,
        COUNT(DISTINCT l.id) AS lesson_count,
        COUNT(DISTINCT CASE WHEN ic.type = 'video' THEN ic.id END) AS video_count,
        COUNT(DISTINCT CASE WHEN ic.type = 'image' THEN ic.id END) AS image_count,
        COUNT(DISTINCT CASE WHEN ic.type = 'activity' THEN CONCAT(ic.lesson_id, '-', ic.title) END) AS activity_count,
        COUNT(DISTINCT CASE WHEN ic.type = 'quiz' THEN CONCAT(ic.lesson_id, '-', ic.title) END) AS quiz_count,
        COUNT(DISTINCT CASE WHEN ic.type = 'arrange_steps' THEN CONCAT(ic.lesson_id, '-', ic.title) END) AS arrange_steps_count,
        COUNT(DISTINCT CASE WHEN ic.type = 'connect_pairs' THEN CONCAT(ic.lesson_id, '-', ic.title) END) AS connect_pairs_count
    FROM tbl_interactive_modules im
    LEFT JOIN tbl_lessons l ON l.interactive_module_id = im.id
    LEFT JOIN tbl_interactive_contents ic ON ic.lesson_id = l.id
    WHERE im.subject_id = ?
";
        $params = [$subjectId];
        $types = "i";

        if ($teacherId > 0) {
            $sql .= " AND im.teacher_id = ?";
            $params[] = $teacherId;
            $types .= "i";
        }

        if ($sectionId > 0) {
            $sql .= " AND im.section_id = ?";
            $params[] = $sectionId;
            $types .= "i";
        }

        $sql .= " GROUP BY im.id ORDER BY im.created_at ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getLessonConnectPairsData($lessonId)
    {
        $stmt = $this->db->prepare("
        SELECT title, instructions, connect_left_label, connect_right_label,
               connect_left_text, connect_right_text, step_order, max_attempts
        FROM tbl_interactive_contents
        WHERE lesson_id = ? AND type = 'connect_pairs'
        ORDER BY id ASC
    ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $grouped = [];
        foreach ($rows as $row) {
            $key = $row['title'];
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'game' => [
                        'title' => $row['title'],
                        'instructions' => $row['instructions'],
                        'left_label' => $row['connect_left_label'] ?: 'Column A',
                        'right_label' => $row['connect_right_label'] ?: 'Column B',
                        'max_attempts' => $row['max_attempts'],
                    ],
                    'pairs' => [],
                ];
            }
            $grouped[$key]['pairs'][] = [
                'left' => $row['connect_left_text'],
                'right' => $row['connect_right_text'],
                'order' => $row['step_order'],
            ];
        }

        foreach ($grouped as &$game) {
            usort($game['pairs'], fn($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
        }
        unset($game);

        return $grouped;
    }

    // ============================================================
    // PROGRESS REPORTS (teacher) — reads tbl_student_progress
    // DFD 9.0 "View Progress Reports" / T9
    // ============================================================

    // Subjects+sections this teacher can filter the report by
    public function getTeacherSubjectsForReports(int $teacherId): array
    {
        $stmt = $this->db->prepare("
            SELECT DISTINCT ta.subject_id, ta.section_id,
                   s.subject_name, sec.section_name, gl.name AS grade_name
            FROM tbl_teacher_assignments ta
            JOIN tbl_subjects s ON s.id = ta.subject_id
            JOIN tbl_sections sec ON sec.id = ta.section_id
            JOIN tbl_grade_level gl ON gl.id = ta.grade_level_id
            WHERE ta.teacher_id = ?
              AND " . $this->visibleClassSql('ta.teacher_id', 'ta.subject_id', 'ta.section_id') . "
            ORDER BY gl.name, s.subject_name, sec.section_name
        ");
        $stmt->bind_param("i", $teacherId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // One row per student — aggregated progress, only for THIS teacher's classes
    // One row per student per subject+section the teacher handles — real data
    public function getStudentProgressSummary(int $teacherId, int $subjectId = 0, int $sectionId = 0): array
    {
        $scope = "a.subject_id = se.subject_id
                  AND a.teacher_id = ta.teacher_id
                  AND (a.section_id = 0 OR a.section_id = se.section_id)";

        $sql = "
            SELECT DISTINCT
                st.id AS student_id,
                u.name AS student_name,
                gl.name AS grade_level,
                sec.section_name,
                s.subject_name,
                se.subject_id,
                se.section_id,

                COALESCE(NULLIF(ml.last_name, ''), SUBSTRING_INDEX(u.name, ' ', -1)) AS sort_last,
                COALESCE(NULLIF(ml.first_name, ''), u.name) AS sort_first,

                (SELECT COUNT(*) FROM tbl_assignments a
                  WHERE $scope) AS total_classworks,

                (SELECT COUNT(DISTINCT asub.assignment_id)
                   FROM tbl_assignment_submissions asub
                   JOIN tbl_assignments a ON a.id = asub.assignment_id
                  WHERE asub.student_id = st.id AND $scope) AS classworks_submitted,

                (SELECT COUNT(DISTINCT asub.assignment_id)
                   FROM tbl_assignment_submissions asub
                   JOIN tbl_assignments a ON a.id = asub.assignment_id
                  WHERE asub.student_id = st.id AND $scope
                    AND LOWER(a.type) IN ('quiz','exam')) AS quizzes_taken,

                (SELECT ROUND(AVG(asub.points_earned / a.points * 100), 1)
                   FROM tbl_assignment_submissions asub
                   JOIN tbl_assignments a ON a.id = asub.assignment_id
                  WHERE asub.student_id = st.id AND $scope
                    AND asub.points_earned IS NOT NULL AND a.points > 0) AS avg_score,

                (SELECT COUNT(*)
                   FROM tbl_assignment_submissions asub
                   JOIN tbl_assignments a ON a.id = asub.assignment_id
                  WHERE asub.student_id = st.id AND $scope
                    AND asub.points_earned IS NOT NULL AND a.points > 0
                    AND (asub.points_earned / a.points * 100) >= 75) AS items_passed,

                (SELECT MAX(asub.submitted_at)
                   FROM tbl_assignment_submissions asub
                   JOIN tbl_assignments a ON a.id = asub.assignment_id
                  WHERE asub.student_id = st.id AND $scope) AS last_submission,

                (SELECT COUNT(DISTINCT sp.content_id) FROM tbl_student_progress sp
                  WHERE sp.student_id = st.id AND sp.subject_id = se.subject_id
                    AND sp.content_type = 'lesson' AND sp.status = 'completed') AS lessons_completed,

                (SELECT MAX(sp.last_accessed_at) FROM tbl_student_progress sp
                  WHERE sp.student_id = st.id AND sp.subject_id = se.subject_id) AS last_progress

            FROM tbl_student_enrollments se
            JOIN tbl_students st    ON st.id  = se.student_id
            LEFT JOIN tbl_master_lrn ml ON ml.id = st.master_lrn_id
            JOIN tbl_users u        ON u.id   = st.user_id
            JOIN tbl_subjects s     ON s.id   = se.subject_id
            JOIN tbl_sections sec   ON sec.id = se.section_id
            JOIN tbl_grade_level gl ON gl.id  = sec.grade_level_id
            JOIN tbl_teacher_assignments ta
                 ON ta.subject_id = se.subject_id
                AND ta.section_id = se.section_id
                AND ta.teacher_id = ?
            WHERE " . $this->visibleClassSql('ta.teacher_id', 'ta.subject_id', 'ta.section_id') . "
        ";
        $params = [$teacherId];
        $types = "i";

        if ($subjectId > 0) {
            $sql .= " AND se.subject_id = ?";
            $params[] = $subjectId;
            $types .= "i";
        }
        if ($sectionId > 0) {
            $sql .= " AND se.section_id = ?";
            $params[] = $sectionId;
            $types .= "i";
        }

        $sql .= " ORDER BY gl.name, s.subject_name, sec.section_name, sort_last ASC, sort_first ASC, u.name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // latest activity = newest of submission / lesson progress
        foreach ($rows as &$r) {
            $dates = array_filter([$r['last_submission'], $r['last_progress']]);
            $r['last_activity'] = $dates ? max($dates) : null;
        }
        unset($r);

        return $rows;
    }

    // Drill-down — every classwork of the class (even not submitted) + lesson progress
    public function getStudentProgressDetail(int $studentId, int $subjectId, int $teacherId, int $sectionId): array
    {
        $stmt = $this->db->prepare("
            (SELECT
                CONCAT(UPPER(LEFT(a.type,1)), LOWER(SUBSTRING(a.type,2))) AS content_type,
                COALESCE(NULLIF(a.title,''), a.task) AS title,
                COALESCE(asub.status, 'Not submitted') AS status,
                asub.points_earned AS score,
                a.points AS total_points,
                CASE WHEN asub.points_earned IS NOT NULL AND a.points > 0
                     THEN ROUND(asub.points_earned / a.points * 100, 1) END AS percentage,
                CASE WHEN asub.points_earned IS NULL OR a.points = 0 THEN NULL
                     WHEN asub.points_earned / a.points * 100 >= 75 THEN 1 ELSE 0 END AS passed,
                asub.submitted_at AS last_accessed_at
             FROM tbl_assignments a
             LEFT JOIN tbl_assignment_submissions asub
                    ON asub.assignment_id = a.id AND asub.student_id = ?
             WHERE a.subject_id = ? AND a.teacher_id = ?
               AND (a.section_id = 0 OR a.section_id = ?))
            UNION ALL
            (SELECT
                sp.content_type,
                CONCAT(sp.content_type, ' #', sp.content_id) AS title,
                sp.status, sp.score, sp.total_points, sp.percentage, sp.passed,
                COALESCE(sp.last_accessed_at, sp.started_at) AS last_accessed_at
             FROM tbl_student_progress sp
             WHERE sp.student_id = ? AND sp.subject_id = ?)
            ORDER BY last_accessed_at IS NULL, last_accessed_at DESC
        ");
        $stmt->bind_param("iiiiii", $studentId, $subjectId, $teacherId, $sectionId, $studentId, $subjectId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // ============================================================
    // CLASS RECORDS — rebuilds tbl_class_records for ONE class
    // (subject + section). Call after a classwork is created/edited
    // or students are enrolled. Scores are kept in sync by DB triggers.
    // section_id = 0 classworks ("all sections") are included.
    // ============================================================
    public function refreshClassRecords(int $subjectId, int $sectionId, int $teacherId): void
    {
        // 1. add/update a row for every enrolled student × classwork
        $stmt = $this->db->prepare("
        INSERT INTO tbl_class_records
            (subject_id, section_id, teacher_id, student_id, student_name,
             assignment_id, assignment_type, assignment_title, max_points,
             submission_id, points_earned, percentage, status, submitted_at)
        SELECT
            a.subject_id, e.section_id, a.teacher_id,
            e.student_id, COALESCE(u.name, ''),
            a.id, COALESCE(a.type, 'Classwork'),
            COALESCE(NULLIF(a.title, ''), a.task), a.points,
            sub.id, sub.points_earned,
            CASE WHEN sub.points_earned IS NOT NULL AND a.points > 0
                 THEN ROUND(sub.points_earned / a.points * 100, 2) END,
            CASE WHEN sub.id IS NULL THEN 'missing'
                 WHEN sub.points_earned IS NULL THEN 'pending'
                 ELSE 'graded' END,
            sub.submitted_at
        FROM tbl_assignments a
        JOIN tbl_student_enrollments e
             ON e.subject_id = a.subject_id
            AND (a.section_id = 0 OR e.section_id = a.section_id)
        JOIN tbl_students s ON s.id = e.student_id
        LEFT JOIN tbl_users u ON u.id = s.user_id
        LEFT JOIN tbl_assignment_submissions sub
             ON sub.assignment_id = a.id AND sub.student_id = e.student_id
        WHERE a.subject_id = ?
          AND a.teacher_id = ?
          AND e.section_id = ?
        ON DUPLICATE KEY UPDATE
            student_name     = VALUES(student_name),
            assignment_type  = VALUES(assignment_type),
            assignment_title = VALUES(assignment_title),
            max_points       = VALUES(max_points),
            submission_id    = VALUES(submission_id),
            points_earned    = VALUES(points_earned),
            percentage       = VALUES(percentage),
            status           = VALUES(status),
            submitted_at     = VALUES(submitted_at)
    ");
        if (!$stmt) {
            die('prepare failed: ' . $this->db->error);
        }
        $stmt->bind_param("iii", $subjectId, $teacherId, $sectionId);
        if (!$stmt->execute()) {
            die('execute failed: ' . $stmt->error);
        }

        // 2. remove rows of students no longer enrolled in this class
        $stmt = $this->db->prepare("
        DELETE cr FROM tbl_class_records cr
        LEFT JOIN tbl_student_enrollments e
               ON e.student_id = cr.student_id
              AND e.subject_id = cr.subject_id
              AND e.section_id = cr.section_id
        WHERE cr.subject_id = ?
          AND cr.section_id = ?
          AND e.student_id IS NULL
    ");
        $stmt->bind_param("ii", $subjectId, $sectionId);
        $stmt->execute();
    }

    // ============================================================
    // RECORDS PAGE — reads tbl_class_records only (no JOINs).
    //   students    → [ ['student_id'=>, 'name'=>], ... ]
    //   assignments → [ ['id'=>, 'type'=>, 'title'=>, 'points'=>], ... ]
    //   scores      → [student_id][assignment_id] = ['points_earned'=> float|null, ...]
    //                 (no entry = missing, points_earned null = pending)
    // ============================================================
    public function getClassRecords(int $subjectId, int $teacherId, int $sectionId): array
    {
        $this->ensureReturnSchema();
        $stmt = $this->db->prepare("
                SELECT cr.student_id, cr.student_name, ml.last_name, ml.first_name,
            cr.assignment_id, cr.assignment_type, cr.assignment_title, cr.max_points,
            cr.points_earned, cr.percentage, cr.status,
            sub.returned_at,
            a.due_date, a.due_time
        FROM tbl_class_records cr
        LEFT JOIN tbl_assignments a ON a.id = cr.assignment_id
        LEFT JOIN tbl_students st   ON st.id = cr.student_id
        LEFT JOIN tbl_master_lrn ml ON ml.id = st.master_lrn_id
        LEFT JOIN tbl_assignment_submissions sub
            ON sub.assignment_id = cr.assignment_id AND sub.student_id = cr.student_id
        WHERE cr.subject_id = ? AND cr.section_id = ? AND cr.teacher_id = ?
    ");
        $stmt->bind_param("iii", $subjectId, $sectionId, $teacherId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $students = [];
        $assignments = [];
        $scores = [];

        foreach ($rows as $r) {
            $sid = (int) $r['student_id'];
            $aid = (int) $r['assignment_id'];

            if (!isset($students[$sid])) {
                $display = (!empty($r['last_name']) && !empty($r['first_name']))
                    ? $r['last_name'] . ', ' . $r['first_name']
                    : $r['student_name'];
                $students[$sid] = ['student_id' => $sid, 'name' => $display];
            }

            if (!isset($assignments[$aid])) {
                $assignments[$aid] = [
                    'id' => $aid,
                    'type' => $r['assignment_type'],
                    'title' => $r['assignment_title'],
                    'points' => (int) $r['max_points'],
                    'due_date' => $r['due_date'],
                    'due_time' => $r['due_time'],
                ];
            }

            if ($r['status'] !== 'missing') {
                $status = $r['status'];

                // graded-less work that was sent back is waiting on the student, not on the teacher
                if ($status === 'pending' && !empty($r['returned_at'])) {
                    $status = 'returned';
                }

                $scores[$sid][$aid] = [
                    'points_earned' => $r['points_earned'] !== null ? (float) $r['points_earned'] : null,
                    'percentage' => $r['percentage'] !== null ? (float) $r['percentage'] : null,
                    'status' => $status,
                    'returned_at' => $r['returned_at'],
                ];
            }
        }

        ksort($assignments); // oldest classwork first (left → right)

        return [
            'students' => array_values($students),
            'assignments' => array_values($assignments),
            'scores' => $scores,
        ];
    }

    // ============================================================
    // DASHBOARD — Missing classworks
    // Same source + same rule as class_records.php:
    //   no submission AND the due date/time has already passed.
    // ============================================================
    public function getMissingClassworks($teacher_id, $limit = 100)
    {
        $teacher_id = (int) $teacher_id;
        if ($teacher_id <= 0) {
            return [];
        }

        // every class (subject + section) this teacher handles and can see
        $stmt = $this->db->prepare("
            SELECT DISTINCT ta.subject_id, ta.section_id, ta.grade_level_id,
                   s.subject_name, sec.section_name, gl.name AS grade_level
            FROM tbl_teacher_assignments ta
            JOIN tbl_subjects s     ON s.id   = ta.subject_id
            JOIN tbl_sections sec   ON sec.id = ta.section_id
            JOIN tbl_grade_level gl ON gl.id  = ta.grade_level_id
            WHERE ta.teacher_id = ?
              AND " . $this->visibleClassSql('ta.teacher_id', 'ta.subject_id', 'ta.section_id') . "
        ");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        $classes = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $now = time(); // PHP clock (Asia/Manila, set in the controller)
        $list = [];

        foreach ($classes as $c) {
            $subjectId = (int) $c['subject_id'];
            $sectionId = (int) $c['section_id'];

            // make sure the records grid is up to date, then read it
            $this->refreshClassRecords($subjectId, $sectionId, $teacher_id);
            $rec = $this->getClassRecords($subjectId, $teacher_id, $sectionId);

            foreach ($rec['assignments'] as $a) {
                if (empty($a['due_date'])) {
                    continue; // no due date = can't be overdue
                }
                $dueTs = strtotime($a['due_date'] . ' ' . (!empty($a['due_time']) ? $a['due_time'] : '23:59:00'));
                if ($dueTs === false || $dueTs >= $now) {
                    continue; // not overdue yet
                }

                foreach ($rec['students'] as $stu) {
                    $sid = (int) $stu['student_id'];
                    if (isset($rec['scores'][$sid][(int) $a['id']])) {
                        continue; // submitted / pending / graded / returned
                    }

                    $list[] = [
                        'assignment_id' => (int) $a['id'],
                        'title' => $a['title'],
                        'task' => $a['title'],
                        'type' => $a['type'],
                        'points' => (int) $a['points'],
                        'due_date' => $a['due_date'],
                        'due_time' => $a['due_time'],
                        'due_ts' => $dueTs,
                        'subject_id' => $subjectId,
                        'subject_name' => $c['subject_name'],
                        'section_id' => $sectionId,
                        'grade_level_id' => (int) $c['grade_level_id'],
                        'section_name' => $c['section_name'],
                        'grade_level' => $c['grade_level'],
                        'student_id' => $sid,
                        'student_name' => $stu['name'],
                    ];
                }
            }
        }

        // most recently overdue first, then by student name
        usort($list, function ($x, $y) {
            return [$y['due_ts'], $x['student_name']] <=> [$x['due_ts'], $y['student_name']];
        });

        return array_slice($list, 0, (int) $limit);
    }


    // Adds tbl_users.profile_image if it doesn't exist yet (runs once per session)
    public function ensureProfileSchema(): void
    {
        if (!empty($_SESSION['_tp_schema_ok'])) {
            return;
        }
        try {
            $col = $this->db->query("SHOW COLUMNS FROM tbl_users LIKE 'profile_image'");
            if ($col && $col->num_rows === 0) {
                $this->db->query("ALTER TABLE tbl_users ADD COLUMN profile_image VARCHAR(255) NULL DEFAULT NULL");
            }
            $_SESSION['_tp_schema_ok'] = 1;
        } catch (\Throwable $e) {
            // If the DB user can't alter tables, add the column manually:
            // ALTER TABLE tbl_users ADD COLUMN profile_image VARCHAR(255) NULL DEFAULT NULL;
        }
    }

    public function getTeacherProfile(int $userId): ?array
    {
        $stmt = $this->db->prepare("
        SELECT u.name, u.email, u.profile_image,
               (SELECT COUNT(*) FROM tbl_teacher_assignments ta
                 JOIN tbl_teachers t ON t.id = ta.teacher_id
                WHERE t.user_id = u.id) AS class_count
        FROM tbl_users u
        WHERE u.id = ? LIMIT 1
    ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    public function setProfileImage(int $userId, ?string $path): bool
    {
        $stmt = $this->db->prepare("UPDATE tbl_users SET profile_image = ? WHERE id = ?");
        $stmt->bind_param("si", $path, $userId);
        return $stmt->execute();
    }


    public function getLessonArrangeStepsData($lessonId)
    {
        $stmt = $this->db->prepare("
        SELECT title, arrange_category, instructions, question AS step_text, step_order, max_attempts
        FROM tbl_interactive_contents
        WHERE lesson_id = ? AND type = 'arrange_steps'
        ORDER BY id ASC
    ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $grouped = [];
        foreach ($rows as $row) {
            $key = $row['title'];
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'game' => [
                        'title' => $row['title'],
                        'arrange_category' => $row['arrange_category'],   // NEW
                        'instructions' => $row['instructions'],
                        'max_attempts' => $row['max_attempts'],
                    ],
                    'steps' => [],
                ];
            }
            $grouped[$key]['steps'][] = [
                'text' => $row['step_text'],
                'order' => $row['step_order'],
            ];
        }

        foreach ($grouped as &$game) {
            usort($game['steps'], fn($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
        }
        unset($game);

        return $grouped;
    }

    // tbl_lessons.is_visible: 1 = students can see the lesson, 0 = hidden
    public function ensureLessonVisibilitySchema(): void
    {
        if (!empty($_SESSION['_lv_schema_ok']))
            return;
        try {
            $col = $this->db->query("SHOW COLUMNS FROM tbl_lessons LIKE 'is_visible'");
            if ($col && $col->num_rows === 0) {
                $this->db->query("ALTER TABLE tbl_lessons ADD COLUMN is_visible TINYINT(1) NOT NULL DEFAULT 1");
            }
            $_SESSION['_lv_schema_ok'] = 1;
        } catch (\Throwable $e) {
            error_log('[ensureLessonVisibilitySchema] ' . $e->getMessage());
        }
    }

    public function getLessonDragDropData($lessonId)
    {
        $stmt = $this->db->prepare("
        SELECT title, instructions, dragdrop_item_label, dragdrop_item_description, dragdrop_category, max_attempts
        FROM tbl_interactive_contents
        WHERE lesson_id = ? AND type = 'drag_drop'
        ORDER BY id ASC
    ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $grouped = [];
        foreach ($rows as $row) {
            $key = $row['title'];
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'game' => [
                        'title' => $row['title'],
                        'instructions' => $row['instructions'],
                        'max_attempts' => $row['max_attempts'],
                    ],
                    'categories' => [],
                    'category_hints' => [], // kept empty so older views don't break
                    'items' => [],
                ];
            }

            $catName = $row['dragdrop_category'];
            if (!in_array($catName, $grouped[$key]['categories'], true)) {
                $grouped[$key]['categories'][] = $catName;
            }

            $grouped[$key]['items'][] = [
                'label' => $row['dragdrop_item_label'],
                'description' => $row['dragdrop_item_description'],
                'category' => $catName,
            ];
        }
        return $grouped;
    }

    public function getSectionsByTeacherSubject($subject_id, $teacher_id)
    {
        $stmt = $this->db->prepare("
        SELECT ta.join_code, sec.section_name, gl.name AS grade_name
        FROM tbl_teacher_assignments ta
        JOIN tbl_sections sec ON sec.id = ta.section_id
        JOIN tbl_grade_level gl ON gl.id = ta.grade_level_id
        WHERE ta.subject_id = ? AND ta.teacher_id = ?
        ORDER BY gl.name, sec.section_name
    ");
        $stmt->bind_param("ii", $subject_id, $teacher_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getLessonsByModule($interactiveModuleId)
    {
        $this->ensureLessonVisibilitySchema();
        $stmt = $this->db->prepare("
        SELECT id, title, topic, is_visible FROM tbl_lessons
        WHERE interactive_module_id = ? ORDER BY id ASC
    ");
        $stmt->bind_param("i", $interactiveModuleId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getStudentCount($subjectId)
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) AS total FROM tbl_student_enrollments WHERE subject_id = ?");
        $stmt->bind_param("i", $subjectId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function getClassProgressOverview($teacher_id)
    {
        $sql = "
        SELECT
            s.subject_name,
            ROUND(AVG(asub.points_earned / a.points * 100), 1) AS avg_percentage,
            COUNT(asub.id) AS submission_count
        FROM tbl_assignment_submissions asub
        JOIN tbl_assignments a ON a.id = asub.assignment_id
        JOIN tbl_subjects s ON s.id = a.subject_id
        WHERE a.teacher_id = ?
          AND asub.points_earned IS NOT NULL
          AND a.points > 0
        GROUP BY s.subject_name
        ORDER BY s.subject_name ASC
    ";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }


    // ============================================================
// DASHBOARD — Progress trend (for line chart)
// ============================================================
    public function getWeeklyProgressTrend($teacher_id, $points = 7)
    {
        $sql = "
        SELECT
            DATE(asub.submitted_at) AS week_start,
            ROUND(AVG(asub.points_earned / a.points * 100), 1) AS avg_percentage
        FROM tbl_assignment_submissions asub
        JOIN tbl_assignments a ON a.id = asub.assignment_id
        WHERE a.teacher_id = ?
          AND asub.points_earned IS NOT NULL
          AND a.points > 0
        GROUP BY DATE(asub.submitted_at)
        ORDER BY week_start DESC
        LIMIT ?
    ";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ii", $teacher_id, $points);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        return array_reverse($rows);
    }

    public function getProgressStats($teacher_id)
    {
        $sql = "
        SELECT
            ROUND(AVG(asub.points_earned / a.points * 100), 0) AS avg_pct,
            ROUND(MAX(asub.points_earned / a.points * 100), 0) AS max_pct,
            ROUND(MIN(asub.points_earned / a.points * 100), 0) AS min_pct
        FROM tbl_assignment_submissions asub
        JOIN tbl_assignments a ON a.id = asub.assignment_id
        WHERE a.teacher_id = ?
          AND asub.points_earned IS NOT NULL
          AND a.points > 0
    ";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: ['avg_pct' => 0, 'max_pct' => 0, 'min_pct' => 0];
    }

    // ============================================================
// DASHBOARD — Pending reviews (ungraded submissions)
// ============================================================
    public function getPendingReviewSubmissions($teacher_id, $limit = 5)
    {
        $this->ensureReturnSchema();
        $stmt = $this->db->prepare("
        SELECT
            asub.id AS submission_id,
            a.id AS assignment_id,
            a.title AS assignment_title,
            a.type,
            s.id AS subject_id,
            s.subject_name,
            u.name AS student_name,
            sec.section_name,
            gl.name AS grade_level,
            asub.submitted_at
        FROM tbl_assignment_submissions asub
        JOIN tbl_assignments a ON a.id = asub.assignment_id
        JOIN tbl_subjects s ON s.id = a.subject_id
        JOIN tbl_students st ON st.id = asub.student_id
        JOIN tbl_users u ON u.id = st.user_id   
        LEFT JOIN tbl_sections sec ON sec.id = st.section_id
        LEFT JOIN tbl_grade_level gl ON gl.id = st.grade_level_id
        WHERE a.teacher_id = ? AND asub.points_earned IS NULL AND asub.returned_at IS NULL
          AND " . $this->visibleClassSql('a.teacher_id', 'a.subject_id', 'st.section_id') . "
        ORDER BY asub.submitted_at ASC
        LIMIT ?
    ");
        $stmt->bind_param("ii", $teacher_id, $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // ============================================================
// DASHBOARD — Students' scores in interactive lessons
// (lesson quizzes + Drag & Drop + Arrange the Steps + Connect the Dots)
// One row per student per quiz/game, only for this teacher's classes.
// subject_id / section_id / grade_level_id match the dashboard tabs.
// ============================================================
    public function getInteractiveResultsForTeacher(int $teacherId, int $limit = 200): array
    {
        if ($teacherId <= 0) {
            return [];
        }

        $sources = [
            ['kind' => 'quiz', 'table' => 'tbl_quiz_results', 'title' => 'quiz_title', 'time' => 'taken_at'],
            ['kind' => 'dragdrop', 'table' => 'tbl_dragdrop_results', 'title' => 'game_title', 'time' => 'completed_at'],
            ['kind' => 'arrange', 'table' => 'tbl_arrange_steps_results', 'title' => 'game_title', 'time' => 'submitted_at'],
            ['kind' => 'connect', 'table' => 'tbl_connectpairs_results', 'title' => 'game_title', 'time' => 'completed_at'],
        ];

        $visible = $this->visibleClassSql('ta.teacher_id', 'ta.subject_id', 'ta.section_id');
        $all = [];

        foreach ($sources as $src) {
            $sql = "
            SELECT st.id AS student_id, u.name AS student_name,
                   ta.subject_id, ta.section_id, ta.grade_level_id,
                   s.subject_name, sec.section_name,
                   l.title AS lesson_title,
                   x.{$src['title']} AS item_title,
                   COUNT(*) AS total_items,
                   SUM(x.is_correct) AS correct_items,
                   MAX(x.{$src['time']}) AS done_at
            FROM {$src['table']} x
            JOIN tbl_students st ON st.id = x.student_id
            JOIN tbl_users u     ON u.id  = st.user_id
            JOIN tbl_lessons l   ON l.id  = x.lesson_id
            JOIN tbl_interactive_modules im ON im.id = l.interactive_module_id
            JOIN tbl_subjects s  ON s.id  = im.subject_id
            JOIN tbl_teacher_assignments ta
                 ON ta.teacher_id = ?
                AND ta.subject_id = im.subject_id
                AND ta.section_id = st.section_id
            JOIN tbl_sections sec ON sec.id = ta.section_id
            WHERE (im.section_id IS NULL OR im.section_id = 0 OR im.section_id = st.section_id)
              AND {$visible}
            GROUP BY st.id, u.name, ta.subject_id, ta.section_id, ta.grade_level_id,
                     s.subject_name, sec.section_name, l.id, l.title, x.{$src['title']}
            ORDER BY done_at DESC
            LIMIT ?
        ";

            try {
                $stmt = $this->db->prepare($sql);
                if (!$stmt) {
                    error_log('[getInteractiveResultsForTeacher] ' . $this->db->error);
                    continue;
                }
                $stmt->bind_param("ii", $teacherId, $limit);
                $stmt->execute();
                foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
                    $total = (int) $r['total_items'];
                    $correct = (int) $r['correct_items'];
                    $r['kind'] = $src['kind'];
                    $r['score'] = $correct;
                    $r['total'] = $total;
                    $r['percentage'] = $total > 0 ? (int) round(($correct / $total) * 100) : 0;
                    $all[] = $r;
                }
            } catch (\Throwable $e) {
                error_log('[getInteractiveResultsForTeacher] ' . $e->getMessage());
            }
        }

        usort($all, fn($a, $b) => strtotime($b['done_at']) <=> strtotime($a['done_at']));
        return array_slice($all, 0, $limit);
    }

    // ============================================================
// MODULES PAGE — students' scores for ONE class (subject + section)
// lesson quizzes + Drag & Drop + Arrange the Steps + Connect the Dots
// ============================================================
    public function getInteractiveResultsForClass(int $teacherId, int $subjectId, int $sectionId, int $limit = 500): array
    {
        if ($teacherId <= 0 || $subjectId <= 0) {
            return [];
        }

        $sources = [
            ['kind' => 'quiz', 'table' => 'tbl_quiz_results', 'title' => 'quiz_title', 'time' => 'taken_at'],
            ['kind' => 'dragdrop', 'table' => 'tbl_dragdrop_results', 'title' => 'game_title', 'time' => 'completed_at'],
            ['kind' => 'arrange', 'table' => 'tbl_arrange_steps_results', 'title' => 'game_title', 'time' => 'submitted_at'],
            ['kind' => 'connect', 'table' => 'tbl_connectpairs_results', 'title' => 'game_title', 'time' => 'completed_at'],
        ];

        $all = [];
        foreach ($sources as $src) {
            $sql = "
            SELECT st.id AS student_id, u.name AS student_name,
                   im.id AS module_id, im.title AS module_title,
                   l.title AS lesson_title,
                   x.{$src['title']} AS item_title,
                   COUNT(*) AS total_items,
                   SUM(x.is_correct) AS correct_items,
                   MAX(x.{$src['time']}) AS done_at
            FROM {$src['table']} x
            JOIN tbl_students st ON st.id = x.student_id
            JOIN tbl_users u     ON u.id  = st.user_id
            JOIN tbl_lessons l   ON l.id  = x.lesson_id
            JOIN tbl_interactive_modules im ON im.id = l.interactive_module_id
            WHERE im.subject_id = ?
              AND im.teacher_id = ?
              AND st.section_id = ?
              AND (im.section_id IS NULL OR im.section_id = 0 OR im.section_id = ?)
            GROUP BY st.id, u.name, im.id, im.title, l.id, l.title, x.{$src['title']}
            ORDER BY done_at DESC
            LIMIT ?
        ";
            try {
                $stmt = $this->db->prepare($sql);
                if (!$stmt) {
                    error_log('[getInteractiveResultsForClass] ' . $this->db->error);
                    continue;
                }
                $stmt->bind_param("iiiii", $subjectId, $teacherId, $sectionId, $sectionId, $limit);
                $stmt->execute();
                foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
                    $total = (int) $r['total_items'];
                    $correct = (int) $r['correct_items'];
                    $r['kind'] = $src['kind'];
                    $r['score'] = $correct;
                    $r['total'] = $total;
                    $r['percentage'] = $total > 0 ? (int) round(($correct / $total) * 100) : 0;
                    $all[] = $r;
                }
            } catch (\Throwable $e) {
                error_log('[getInteractiveResultsForClass] ' . $e->getMessage());
            }
        }

        usort($all, fn($a, $b) => strtotime($b['done_at']) <=> strtotime($a['done_at']));
        return array_slice($all, 0, $limit);
    }

    // ============================================================
// DASHBOARD — Recent learning materials (modules/pdf/video)
// ============================================================
    public function getRecentLearningMaterials($teacher_id, $limit = 5)
    {
        $stmt = $this->db->prepare("
        SELECT
            m.id, m.title, m.file_type, m.posted_at,
            m.subject_id, m.section_id,
            ta.grade_level_id,
            s.subject_name,
            gl.name AS grade_level,
            sec.section_name
        FROM tbl_modules m
        JOIN tbl_subjects s ON s.id = m.subject_id
        JOIN tbl_teacher_assignments ta
            ON ta.subject_id = m.subject_id
           AND ta.section_id = m.section_id
           AND ta.teacher_id = m.teacher_id
        JOIN tbl_sections sec ON sec.id = m.section_id
        JOIN tbl_grade_level gl ON gl.id = ta.grade_level_id
        WHERE m.teacher_id = ?
          AND " . $this->visibleClassSql('ta.teacher_id', 'ta.subject_id', 'ta.section_id') . "
        ORDER BY m.posted_at DESC
        LIMIT ?
    ");
        $stmt->bind_param("ii", $teacher_id, $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getModuleByTitle($subjectId, $title)
    {
        $stmt = $this->db->prepare("SELECT id FROM tbl_modules WHERE subject_id = ? AND title = ? LIMIT 1");
        $stmt->bind_param("is", $subjectId, $title);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? $row['id'] : null;
    }

    public function insertModule(
        $subjectId,
        $title,
        $description,
        $teacherId,
        $fileName = null,
        $filePath = null,
        $fileType = null,
        $fileSize = null
    ) {
        $existingId = $this->getModuleByTitle($subjectId, $title);
        if ($existingId)
            return ['id' => $existingId, 'existed' => true];

        $fName = $fileName ?? null;
        $fPath = $filePath ?? null;
        $fType = $fileType ?? null;
        $fSize = (int) ($fileSize ?? 0);

        $stmt = $this->db->prepare("
    INSERT INTO tbl_modules (subject_id, teacher_id, title, description, posted_at,
                         file_name, file_path, file_type, file_size)
    VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?)
");
        $stmt->bind_param(
            "iisssssi",
            $subjectId,
            $teacherId,
            $title,
            $description,
            $fName,
            $fPath,
            $fType,
            $fSize
        );
        $stmt->execute();
        return ['id' => $this->db->insert_id, 'existed' => false];
    }

    // Same title in another section is NOT a duplicate.
    public function getInteractiveModuleByTitle($subjectId, $title, $sectionId = 0)
    {
        if ($sectionId > 0) {
            $stmt = $this->db->prepare("SELECT id FROM tbl_interactive_modules WHERE subject_id = ? AND section_id = ? AND title = ? LIMIT 1");
            $stmt->bind_param("iis", $subjectId, $sectionId, $title);
        } else {
            $stmt = $this->db->prepare("SELECT id FROM tbl_interactive_modules WHERE subject_id = ? AND title = ? LIMIT 1");
            $stmt->bind_param("is", $subjectId, $title);
        }
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? $row['id'] : null;
    }

    public function insertInteractiveModule($subjectId, $title, $description, $sortOrder, $teacherId = null, $sectionId = null)
    {
        $this->ensureInteractiveModuleSchema();
        $sectionId = ((int) $sectionId > 0) ? (int) $sectionId : null;

        $existingId = $this->getInteractiveModuleByTitle($subjectId, $title, (int) $sectionId);
        if ($existingId)
            return ['id' => $existingId, 'existed' => true];

        $stmt = $this->db->prepare("
        INSERT INTO tbl_interactive_modules (subject_id, section_id, teacher_id, title, description)
        VALUES (?, ?, ?, ?, ?)
    ");
        if (!$stmt) {
            throw new \RuntimeException('insertInteractiveModule prepare failed: ' . $this->db->error);
        }
        $stmt->bind_param("iiiss", $subjectId, $sectionId, $teacherId, $title, $description);
        if (!$stmt->execute()) {
            throw new \RuntimeException('insertInteractiveModule execute failed: ' . $stmt->error);
        }
        return ['id' => $this->db->insert_id, 'existed' => false];
    }

    public function getLessonByTitle($interactiveModuleId, $title)
    {
        $stmt = $this->db->prepare("SELECT id FROM tbl_lessons WHERE interactive_module_id = ? AND title = ? LIMIT 1");
        $stmt->bind_param("is", $interactiveModuleId, $title);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? $row['id'] : null;
    }

    public function insertLesson($interactiveModuleId, $title, $topic, $content, int $isVisible = 1)
    {
        $this->ensureLessonVisibilitySchema();
        $existingId = $this->getLessonByTitle($interactiveModuleId, $title);
        if ($existingId)
            return ['id' => $existingId, 'existed' => true];
        $stmt = $this->db->prepare("INSERT INTO tbl_lessons (interactive_module_id, title, topic, content, is_visible) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("isssi", $interactiveModuleId, $title, $topic, $content, $isVisible);
        $stmt->execute();
        return ['id' => $this->db->insert_id, 'existed' => false];
    }

    public function insertInteractiveContent($lessonId, $type, $data = [])
    {
        $this->ensureDurationSchema();
        $columns = [
            'lesson_id' => (int) $lessonId,
            'type' => $type,
            'title' => $data['title'] ?? null,
            'arrange_category' => $data['arrange_category'] ?? null,
            'body' => $data['body'] ?? null,
            'key_idea' => $data['key_idea'] ?? null,
            'instructions' => $data['instructions'] ?? null,
            'question' => $data['question'] ?? null,
            'question_type' => $data['question_type'] ?? null,
            'choice_a' => $data['choice_a'] ?? null,
            'choice_b' => $data['choice_b'] ?? null,
            'choice_c' => $data['choice_c'] ?? null,
            'choice_d' => $data['choice_d'] ?? null,
            'correct_ans' => $data['correct_ans'] ?? null,
            'model_answer' => $data['model_answer'] ?? null,
            'passing_score' => $data['passing_score'] ?? null,
            'total_points' => $data['total_points'] ?? null,
            'card_front' => $data['card_front'] ?? null,
            'card_back' => $data['card_back'] ?? null,
            'card_type' => $data['card_type'] ?? null,
            'file_path' => $data['file_path'] ?? null,
            'file_name' => $data['file_name'] ?? null,
            'file_type' => $data['file_type'] ?? null,
            'dragdrop_category' => $data['dragdrop_category'] ?? null,
            'dragdrop_item_label' => $data['dragdrop_item_label'] ?? null,
            'dragdrop_item_description' => $data['dragdrop_item_description'] ?? null,
            'connect_left_label' => $data['connect_left_label'] ?? null,
            'connect_right_label' => $data['connect_right_label'] ?? null,
            'connect_left_text' => $data['connect_left_text'] ?? null,
            'connect_right_text' => $data['connect_right_text'] ?? null,
            'step_order' => $data['step_order'] ?? null,
            'duration_minutes' => isset($data['duration_minutes']) ? (int) $data['duration_minutes'] : null,
            'max_attempts' => isset($data['max_attempts']) ? (int) $data['max_attempts'] : null,   // NEW
        ];
        $intColumns = ['lesson_id', 'passing_score', 'total_points', 'step_order', 'duration_minutes', 'max_attempts'];

        $names = array_keys($columns);
        $sql = "INSERT INTO tbl_interactive_contents (" . implode(', ', $names) . ", created_at)
                VALUES (" . implode(', ', array_fill(0, count($names), '?')) . ", NOW())";

        $stmt = $this->db->prepare($sql);
        if (!$stmt) {
            throw new \RuntimeException('insertInteractiveContent: prepare() failed — ' . $this->db->error);
        }

        $types = '';
        foreach ($names as $name) {
            $types .= in_array($name, $intColumns, true) ? 'i' : 's';
        }
        $values = array_values($columns);
        $stmt->bind_param($types, ...$values);

        if (!$stmt->execute()) {
            throw new \RuntimeException('insertInteractiveContent: execute() failed — ' . $stmt->error);
        }
        return $this->db->insert_id;
    }

    // ============================================================
// ARRANGE THE STEPS — student submission
// ============================================================
    public function saveArrangeStepsSubmission(
        $studentId,
        $lessonId,
        $gameTitle,
        array $submittedOrder,
        array $correctOrder
    ) {
        $totalSteps = count($correctOrder);
        $score = 0;
        foreach ($submittedOrder as $i => $step) {
            if (isset($correctOrder[$i]) && $correctOrder[$i] === $step) {
                $score++;
            }
        }
        $isCorrect = ($score === $totalSteps && $totalSteps > 0) ? 1 : 0;

        $stmt = $this->db->prepare("SELECT COUNT(*) AS total FROM tbl_arrange_steps_results WHERE student_id = ? AND lesson_id = ? AND game_title = ?");
        $stmt->bind_param("iis", $studentId, $lessonId, $gameTitle);
        $stmt->execute();
        $attemptNumber = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0) + 1;

        $submittedJson = json_encode(array_values($submittedOrder));
        $correctJson = json_encode(array_values($correctOrder));

        $stmt = $this->db->prepare("
        INSERT INTO tbl_arrange_steps_results
            (student_id, lesson_id, game_title, submitted_order, correct_order,
             score, total_steps, is_correct, attempt_number, submitted_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
        $stmt->bind_param(
            "iisssiiii",
            $studentId,
            $lessonId,
            $gameTitle,
            $submittedJson,
            $correctJson,
            $score,
            $totalSteps,
            $isCorrect,
            $attemptNumber
        );
        $stmt->execute();
        return $this->db->insert_id;
    }

    public function getArrangeStepsResults($studentId, $lessonId, $gameTitle)
    {
        $stmt = $this->db->prepare("
        SELECT * FROM tbl_arrange_steps_results
        WHERE student_id = ? AND lesson_id = ? AND game_title = ?
        ORDER BY attempt_number DESC
    ");
        $stmt->bind_param("iis", $studentId, $lessonId, $gameTitle);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getTotalSubmittedAssignments($teacher_id)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(asub.id) AS total
        FROM tbl_assignment_submissions asub
        JOIN tbl_assignments a ON a.id = asub.assignment_id
        WHERE a.teacher_id = ?
    ");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function getEnrolledStudentsByTeacher($teacher_id)
    {
        $stmt = $this->db->prepare("
        SELECT DISTINCT
            u.name,
            gl.name AS grade_level,
            sec.section_name
        FROM tbl_teacher_assignments ta
        JOIN tbl_student_enrollments se
            ON se.subject_id = ta.subject_id AND se.section_id = ta.section_id
        JOIN tbl_students st ON st.id = se.student_id
        JOIN tbl_users u ON u.id = st.user_id
        JOIN tbl_grade_level gl ON gl.id = ta.grade_level_id
        JOIN tbl_sections sec ON sec.id = ta.section_id
        WHERE ta.teacher_id = ?
        ORDER BY gl.name, sec.section_name, u.name
    ");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getSubmittedAssignmentsByTeacher($teacher_id)
    {
        $stmt = $this->db->prepare("
        SELECT
            a.title AS assignment_title,
            a.task,
            s.subject_name,
            u.name AS student_name,
            gl.name AS grade_level,
            sec.section_name,
            asub.submitted_at,
            asub.status,
            a.id AS assignment_id,
            a.subject_id,
            st.grade_level_id,
            st.section_id
        FROM tbl_assignment_submissions asub
        JOIN tbl_assignments a ON a.id = asub.assignment_id
        JOIN tbl_subjects s ON s.id = a.subject_id
        JOIN tbl_students st ON st.id = asub.student_id
        JOIN tbl_users u ON u.id = st.user_id
        JOIN tbl_sections sec ON sec.id = st.section_id
        JOIN tbl_grade_level gl ON gl.id = st.grade_level_id
        WHERE a.teacher_id = ?
          AND " . $this->visibleClassSql('a.teacher_id', 'a.subject_id', 'st.section_id') . "
        ORDER BY asub.submitted_at DESC
    ");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getAssignmentById($assignment_id)
    {
        $stmt = $this->db->prepare("
        SELECT id, title, description, type, due_date, due_time, points,
       file_name, file_path, file_type, section_id, subject_id
        FROM tbl_assignments
        WHERE id = ?
        LIMIT 1
    ");
        $stmt->bind_param("i", $assignment_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // ============================================================
// QUIZ RESULTS — per question and per student (correct / wrong)
// ============================================================
    // Finds the table where students' quiz answers are stored.

    // ============================================================
    // QUIZ RESULTS — per question and per student (correct / wrong)
    // ============================================================
    // Fallback: answers saved as JSON inside tbl_assignment_submissions

    // ============================================================
    // QUIZ RESULTS — per question and per student (correct / wrong)
    // Looks for answers linked by attempt_id (current) and, if none,
    // by submission_id (older saves). Falls back to saved scores only
    // when no usable answers exist, and says why in 'reason'.
    // ============================================================
    private function studentInSection(int $studentId, int $sectionId): bool
    {
        $stmt = $this->db->prepare("SELECT 1 FROM tbl_students WHERE id = ? AND section_id = ? LIMIT 1");
        $stmt->bind_param("ii", $studentId, $sectionId);
        $stmt->execute();
        return (bool) $stmt->get_result()->fetch_assoc();
    }

    public function getAssignmentQuizResults(int $assignmentId, int $sectionId = 0): array
    {
        $questions = $this->getAssignmentQuizQuestions($assignmentId);
        $submissions = $this->getSubmissions($assignmentId, $sectionId);
        $totalQ = count($questions);

        $students = [];
        foreach ($submissions as $s) {
            $students[(int) $s['student_id']] = [
                'name' => $s['student_name'],
                'correct' => 0,
                'wrong' => 0,
                'unanswered' => 0,
                'points' => $s['points_earned'],
            ];
        }

        // $answers[student_id][question_id] = ['ans' => 'a|b|c|d or text', 'ok' => 0|1|null]
        $answers = [];
        $available = false;
        $reason = 'none';
        $rows = [];

        $queries = [
            // current way: answers linked to the quiz attempt
            "SELECT att.id AS attempt_id, att.student_id,
                    ans.question_id, ans.student_answer, ans.is_correct
             FROM tbl_assignment_quiz_attempts att
             JOIN tbl_assignment_quiz_answers ans ON ans.attempt_id = att.id
             WHERE att.assignment_id = ?
             ORDER BY att.id ASC",
            // older way: answers linked to the submission
            "SELECT sub.id AS attempt_id, sub.student_id,
                    ans.question_id, ans.student_answer, ans.is_correct
             FROM tbl_assignment_submissions sub
             JOIN tbl_assignment_quiz_answers ans ON ans.submission_id = sub.id
             WHERE sub.assignment_id = ?
             ORDER BY sub.id ASC",
        ];

        foreach ($queries as $sql) {
            try {
                $stmt = $this->db->prepare($sql);
                if (!$stmt) {
                    error_log('[quiz results] prepare failed: ' . $this->db->error);
                    continue;
                }
                $stmt->bind_param("i", $assignmentId);
                $stmt->execute();
                $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                if ($rows) {
                    break;
                }
            } catch (\Throwable $e) {
                // e.g. the column doesn't exist — try the next way
                error_log('[quiz results] ' . $e->getMessage());
                $rows = [];
            }
        }

        if ($rows) {
            // use only each student's latest attempt
            $latest = [];
            foreach ($rows as $r) {
                $latest[(int) $r['student_id']] = (int) $r['attempt_id'];
            }
            foreach ($rows as $r) {
                $sid = (int) $r['student_id'];
                if ((int) $r['attempt_id'] !== $latest[$sid]) {
                    continue;
                }
                $answers[$sid][(int) $r['question_id']] = [
                    'ans' => trim((string) $r['student_answer']),
                    'ok' => $r['is_correct'] === null ? null : (int) $r['is_correct'],
                ];
            }

            // answers exist — do they match the CURRENT question ids?
            $currentIds = array_map('intval', array_column($questions, 'id'));
            $matched = false;
            foreach ($answers as $perStudent) {
                if (array_intersect(array_keys($perStudent), $currentIds)) {
                    $matched = true;
                    break;
                }
            }

            if ($matched) {
                $available = true;
            } else {
                $reason = 'edited'; // questions were replaced after students answered
                $answers = [];
            }

            // a student with answers but no submission row still counts
            foreach (array_keys($answers) as $sid) {
                if (!isset($students[$sid])) {
                    if ($sectionId > 0 && !$this->studentInSection($sid, $sectionId)) {
                        continue;
                    }
                }
            }
        }

        // ── No usable answers: fall back to each student's saved score ──
        if (!$available) {
            foreach ($students as &$stu) {
                $pts = ($stu['points'] !== null && $stu['points'] !== '') ? (int) $stu['points'] : 0;
                $pts = max(0, min($pts, $totalQ));
                $stu['correct'] = $pts;
                $stu['wrong'] = $totalQ - $pts;
                $stu['unanswered'] = 0;
            }
            unset($stu);

            foreach ($questions as &$q) {
                $q['correct_count'] = 0;
                $q['wrong_count'] = 0;
                $q['results'] = [];
            }
            unset($q);

            return [
                'questions' => $questions,
                'students' => $students,
                'answers_available' => false,
                'reason' => $reason,
            ];
        }

        // ── Grade each answer ──
        foreach ($questions as &$q) {
            $q['correct_count'] = 0;
            $q['wrong_count'] = 0;
            $q['results'] = [];
            $right = strtolower(trim($q['correct_ans'] ?? ''));

            foreach ($students as $sid => &$stu) {
                $entry = $answers[$sid][(int) $q['id']] ?? null;
                $raw = $entry['ans'] ?? '';
                $picked = null;

                if ($raw !== '') {
                    $lower = strtolower($raw);
                    if (in_array($lower, ['a', 'b', 'c', 'd'], true)) {
                        $picked = $lower;
                    } else {
                        // answer saved as the choice text — convert it to a letter
                        foreach (['a', 'b', 'c', 'd'] as $letter) {
                            if (strtolower(trim((string) ($q['choice_' . $letter] ?? ''))) === $lower) {
                                $picked = $letter;
                                break;
                            }
                        }
                    }
                }

                if ($entry === null || $raw === '') {
                    $stu['unanswered']++;
                    $q['wrong_count']++;
                    $q['results'][] = ['sid' => $sid, 'name' => $stu['name'], 'selected' => null, 'is_correct' => false];
                    continue;
                }

                // letter match first, otherwise trust the saved is_correct flag
                $ok = ($picked !== null) ? ($picked === $right) : ((int) ($entry['ok'] ?? 0) === 1);

                if ($ok) {
                    $q['correct_count']++;
                    $stu['correct']++;
                } else {
                    $q['wrong_count']++;
                    $stu['wrong']++;
                }
                $q['results'][] = [
                    'sid' => $sid,
                    'name' => $stu['name'],
                    'selected' => $picked ?? mb_substr($raw, 0, 20),
                    'is_correct' => $ok,
                ];
            }
            unset($stu);
        }
        unset($q);

        return [
            'questions' => $questions,
            'students' => $students,
            'answers_available' => true,
            'reason' => 'ok',
        ];
    }

    // Small helper used above when a student has answers but no submission row
    private function getStudentNameById(int $studentId): string
    {
        $stmt = $this->db->prepare("
            SELECT u.name FROM tbl_students st
            JOIN tbl_users u ON u.id = st.user_id
            WHERE st.id = ? LIMIT 1
        ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row['name'] ?? 'Student';
    }


    public function saveGrade($submission_id, $points_earned, $feedback)
    {
        $this->ensureReturnSchema();
        $stmt = $this->db->prepare("
        UPDATE tbl_assignment_submissions
        SET points_earned = ?, feedback = ?, graded_at = NOW()
        WHERE id = ? AND returned_at IS NULL
    ");
        $stmt->bind_param("isi", $points_earned, $feedback, $submission_id);
        $stmt->execute();
    }

    // Subject codes (e.g. CSS) + latest school year for this teacher's classes
    public function getTeacherBatchInfo(int $teacherId): array
    {
        // 1) subject_code, 2) section name prefix ("CSS 12-1" -> "CSS"), 3) initials of subject name
        $stmt = $this->db->prepare("
        SELECT DISTINCT
            UPPER(COALESCE(
                NULLIF(TRIM(s.subject_code), ''),
                NULLIF(SUBSTRING_INDEX(TRIM(sec.section_name), ' ', 1), ''),
                s.subject_name
            )) AS code
        FROM tbl_teacher_assignments ta
        JOIN tbl_subjects s   ON s.id   = ta.subject_id
        JOIN tbl_sections sec ON sec.id = ta.section_id
        WHERE ta.teacher_id = ?
          AND " . $this->visibleClassSql('ta.teacher_id', 'ta.subject_id', 'ta.section_id') . "
        ORDER BY code ASC
    ");
        $stmt->bind_param("i", $teacherId);
        $stmt->execute();
        $codes = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'code');

        // school year: enrollments first, then the masterlist
        $schoolYear = null;
        $stmt = $this->db->prepare("
        SELECT MAX(se.school_year) AS sy
        FROM tbl_student_enrollments se
        JOIN tbl_teacher_assignments ta
          ON ta.subject_id = se.subject_id AND ta.section_id = se.section_id
        WHERE ta.teacher_id = ? AND se.school_year IS NOT NULL AND se.school_year <> ''
    ");
        $stmt->bind_param("i", $teacherId);
        $stmt->execute();
        $schoolYear = $stmt->get_result()->fetch_assoc()['sy'] ?? null;

        if (!$schoolYear) {
            $stmt = $this->db->prepare("
            SELECT MAX(ml.school_year) AS sy
            FROM tbl_master_lrn ml
            JOIN tbl_teacher_assignments ta
              ON ta.grade_level_id = ml.grade_level_id AND ta.section_id = ml.section_id
            WHERE ta.teacher_id = ? AND ml.school_year IS NOT NULL AND ml.school_year <> ''
        ");
            $stmt->bind_param("i", $teacherId);
            $stmt->execute();
            $schoolYear = $stmt->get_result()->fetch_assoc()['sy'] ?? null;
        }

        return ['codes' => $codes, 'school_year' => $schoolYear];
    }

    // Adds tbl_assignment_submissions.returned_at if missing (runs once per session)
    public function ensureReturnSchema(): void
    {
        if (!empty($_SESSION['_ret_schema_ok'])) {
            return;
        }
        try {
            $col = $this->db->query("SHOW COLUMNS FROM tbl_assignment_submissions LIKE 'returned_at'");
            if ($col && $col->num_rows === 0) {
                $this->db->query("ALTER TABLE tbl_assignment_submissions ADD COLUMN returned_at DATETIME NULL DEFAULT NULL");
            }
            $_SESSION['_ret_schema_ok'] = 1;
        } catch (\Throwable $e) {
            // If the DB user can't alter tables, run manually:
            // ALTER TABLE tbl_assignment_submissions ADD COLUMN returned_at DATETIME NULL DEFAULT NULL;
        }
    }

    // Return = send the comment + mark as returned. Does NOT touch the grade.
    public function returnWithFeedback(int $submissionId, int $teacherId, string $feedback): bool
    {
        $this->ensureReturnSchema();
        $stmt = $this->db->prepare("
        UPDATE tbl_assignment_submissions asub
        JOIN tbl_assignments a ON a.id = asub.assignment_id
        SET asub.feedback    = ?,
            asub.returned_at = NOW()
        WHERE asub.id = ? AND a.teacher_id = ?
    ");
        $stmt->bind_param("sii", $feedback, $submissionId, $teacherId);
        $stmt->execute();
        return $stmt->affected_rows >= 0;
    }

    public function getAllGradeLevels()
    {
        $result = $this->db->query("SELECT id, name FROM tbl_grade_level ORDER BY name ASC");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getAllSubjectsWithGrade()
    {
        $result = $this->db->query("
        SELECT s.id, s.subject_name, s.subject_description,
               s.subject_code, s.subject_image, s.grade_level_id,
               gl.name AS grade_name
        FROM tbl_subjects s
        LEFT JOIN tbl_grade_level gl ON gl.id = s.grade_level_id
        ORDER BY gl.name ASC, s.subject_name ASC
    ");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // tbl_interactive_modules.is_hidden: 1 = teacher hid this module, 0 = visible
    public function ensureModuleHiddenSchema(): void
    {
        if (!empty($_SESSION['_mh_schema_ok'])) {
            return;
        }
        try {
            $col = $this->db->query("SHOW COLUMNS FROM tbl_interactive_modules LIKE 'is_hidden'");
            if ($col && $col->num_rows === 0) {
                $this->db->query("ALTER TABLE tbl_interactive_modules ADD COLUMN is_hidden TINYINT(1) NOT NULL DEFAULT 0");
            }
            $_SESSION['_mh_schema_ok'] = 1;
        } catch (\Throwable $e) {
            error_log('[ensureModuleHiddenSchema] ' . $e->getMessage());
        }
    }

    // Hide / unhide one module (only the teacher who owns it)
    public function setModuleHidden(int $moduleId, int $teacherId, int $hidden): bool
    {
        $this->ensureModuleHiddenSchema();
        $hidden = $hidden ? 1 : 0;
        $stmt = $this->db->prepare("
        UPDATE tbl_interactive_modules
        SET is_hidden = ?
        WHERE id = ? AND teacher_id = ?
    ");
        $stmt->bind_param("iii", $hidden, $moduleId, $teacherId);
        $stmt->execute();
        return $stmt->affected_rows >= 0;
    }

    public function getSubjectsByGradeLevel($gradeLevelId)
    {
        $stmt = $this->db->prepare("
        SELECT s.id, s.subject_name, s.subject_description,
               s.subject_code, s.subject_image, s.grade_level_id,
               gl.name AS grade_name
        FROM tbl_subjects s
        LEFT JOIN tbl_grade_level gl ON gl.id = s.grade_level_id
        WHERE s.grade_level_id = ?
        ORDER BY s.subject_name ASC
    ");
        $stmt->bind_param("i", $gradeLevelId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getSubjectWithGrade($id)
    {
        $stmt = $this->db->prepare("
        SELECT s.id, s.subject_name, s.subject_description,
               s.subject_code, s.subject_image, s.grade_level_id,
               gl.name AS grade_name
        FROM tbl_subjects s
        LEFT JOIN tbl_grade_level gl ON gl.id = s.grade_level_id
        WHERE s.id = ?
        LIMIT 1
    ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getModuleById($moduleId)
    {
        $stmt = $this->db->prepare("
        SELECT id, title, description, created_at 
        FROM tbl_interactive_modules 
        WHERE id = ? 
        LIMIT 1
    ");
        $stmt->bind_param("i", $moduleId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getLessonById($lessonId)
    {
        $stmt = $this->db->prepare("
        SELECT id, title, topic, content, is_visible FROM tbl_lessons WHERE id = ? LIMIT 1
    ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getLessonImages($lessonId)
    {
        $stmt = $this->db->prepare("
        SELECT title, file_path, file_name, file_type 
        FROM tbl_interactive_contents 
        WHERE lesson_id = ? AND type = 'image'
        ORDER BY id ASC
    ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getLessonVideos($lessonId)
    {
        $stmt = $this->db->prepare("
        SELECT title, file_path, file_type 
        FROM tbl_interactive_contents 
        WHERE lesson_id = ? AND type = 'video'
        ORDER BY id ASC
    ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getLessonFlashcards($lessonId)
    {
        $stmt = $this->db->prepare("
        SELECT card_front, card_back, card_type 
        FROM tbl_interactive_contents 
        WHERE lesson_id = ? AND type = 'flashcard'
        ORDER BY id ASC
    ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // ============================================================
    // LESSON PREVIEW (teacher + super admin "View Lessons")
    // ------------------------------------------------------------
    // Text / image / video blocks of a lesson, in the order they
    // were built (insert order = builder order).
    // ============================================================
    public function getLessonContentBlocks($lessonId)
    {
        $stmt = $this->db->prepare("
        SELECT id, type, title, body, key_idea, file_path, file_name, file_type
        FROM tbl_interactive_contents
        WHERE lesson_id = ? AND type IN ('text', 'image', 'video')
        ORDER BY id ASC
    ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Everything the student lesson page needs, shaped the same way
    // the student side shapes it — but with no student answers
    // (submission / result = null), so every quiz and game shows
    // in its "not taken yet" state.
    public function getLessonPreviewData($lessonId)
    {
        $data = [
            'contentBlocks' => $this->getLessonContentBlocks($lessonId),
            'flashcards' => $this->getLessonFlashcards($lessonId),
            'activityData' => [],
            'quizData' => [],
            'dragDropData' => [],
            'arrangeStepsData' => [],
            'connectPairsData' => [],
        ];

        foreach ($this->getLessonActivityData($lessonId) as $group) {
            $id = (int) ($group['questions'][0]['id'] ?? 0);
            $group['activity']['id'] = $id;
            $group['submission'] = null;
            $data['activityData'][$id] = $group;
        }

        foreach ($this->getLessonQuizData($lessonId) as $group) {
            $id = (int) ($group['questions'][0]['id'] ?? 0);
            $group['quiz']['id'] = $id;
            $group['result'] = null;
            $data['quizData'][$id] = $group;
        }

        foreach ($this->getLessonDragDropData($lessonId) as $title => $group) {
            $group['submission'] = null;
            $data['dragDropData'][$title] = $group;
        }

        foreach ($this->getLessonArrangeStepsData($lessonId) as $title => $group) {
            $group['game']['category'] = $group['game']['arrange_category'] ?? '';
            $group['submission'] = null;
            $data['arrangeStepsData'][$title] = $group;
        }

        foreach ($this->getLessonConnectPairsData($lessonId) as $title => $group) {
            $group['submission'] = null;
            $data['connectPairsData'][$title] = $group;
        }

        return $data;
    }

    public function getLessonActivityData($lessonId, $studentId = 0)
    {
        $stmt = $this->db->prepare("
        SELECT id, title, instructions, total_points,
               question, question_type,
               choice_a, choice_b, choice_c, choice_d,
               correct_ans, model_answer
        FROM tbl_interactive_contents
        WHERE lesson_id = ? AND type = 'activity'
        ORDER BY id ASC
    ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $grouped = [];
        foreach ($rows as $row) {
            $key = $row['title'];
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'activity' => [
                        'title' => $row['title'],
                        'instructions' => $row['instructions'],
                        'total_points' => $row['total_points'],
                    ],
                    'questions' => []
                ];
            }
            $grouped[$key]['questions'][] = $row;
        }
        return $grouped;
    }

    public function getLessonQuizData($lessonId, $studentId = 0)
    {
        $stmt = $this->db->prepare("
        SELECT id, title, instructions, passing_score, max_attempts,
               question, question_type,
               choice_a, choice_b, choice_c, choice_d,
               correct_ans
        FROM tbl_interactive_contents
        WHERE lesson_id = ? AND type = 'quiz'
        ORDER BY id ASC
    ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $grouped = [];
        foreach ($rows as $row) {
            $key = $row['title'];
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'quiz' => [
                        'title' => $row['title'],
                        'instructions' => $row['instructions'],
                        'passing_score' => $row['passing_score'],
                        'max_attempts' => $row['max_attempts'],
                    ],
                    'questions' => []
                ];
            }
            $grouped[$key]['questions'][] = $row;
        }
        return $grouped;
    }

    public function countDistinctStudentsByTeacher($teacher_id)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(DISTINCT se.student_id) AS total
        FROM tbl_student_enrollments se
        WHERE se.subject_id IN (
            SELECT DISTINCT subject_id 
            FROM tbl_teacher_assignments 
            WHERE teacher_id = ?
        )
    ");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function getStudentById($student_id)
    {
        $stmt = $this->db->prepare("
        SELECT s.id AS student_id, s.student_LRN, u.id AS user_id,
               u.name,
               gl.id AS grade_level_id, gl.name AS grade_level,
               sec.id AS section_id, sec.section_name
        FROM tbl_students s
        JOIN tbl_users u ON s.user_id = u.id
        JOIN tbl_grade_level gl ON s.grade_level_id = gl.id
        JOIN tbl_sections sec ON s.section_id = sec.id
        WHERE s.id = ?
        LIMIT 1
    ");
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function updateStudent($user_id, $name, $status, $grade_level_id, $section_id, $student_LRN, $student_id, $decline_reason = '', $approved_by = null)
    {
        $stmt = $this->db->prepare("UPDATE tbl_users SET name = ? WHERE id = ?");
        $stmt->bind_param("si", $name, $user_id);
        $stmt->execute();
        $stmt->close();

        $stmt2 = $this->db->prepare("
        UPDATE tbl_students 
        SET grade_level_id = ?, section_id = ?, student_LRN = ?, updated_at = NOW()
        WHERE id = ?
    ");
        $stmt2->bind_param(
            "iisi",
            $grade_level_id,
            $section_id,
            $student_LRN,
            $student_id
        );
        $stmt2->execute();
        $stmt2->close();
    }

    public function getAllSections()
    {
        $result = $this->db->query("
        SELECT sec.id, sec.section_name, gl.id AS grade_level_id, gl.name AS grade_name
        FROM tbl_sections sec
        JOIN tbl_grade_level gl ON gl.id = sec.grade_level_id
        ORDER BY gl.name ASC, sec.section_name ASC
    ");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // ============================================================
    // ENROLLMENT — direct enroll (no invitation table)
    // ============================================================

    // ============================================================
// BULK ENROLLMENT — teacher uploads a CSV of LRNs
// ============================================================
    public function bulkEnrollByLRNs(
        int $teacherId,
        int $subjectId,
        int $gradeLevelId,
        int $sectionId,
        array $lrns
    ): array {
        $enrolled = [];
        $alreadyEnrolled = [];
        $notInMasterlist = [];

        // The teacher's tbl_users.id — used as "approved_by" for auto-created accounts
        $teacherUserId = (int) ($this->getUserIdByTeacherId($teacherId) ?? 0);

        foreach ($lrns as $lrn) {
            $lrn = trim($lrn);
            if ($lrn === '')
                continue;

            // Match against the MASTERLIST — the student may not have an account yet.
            $stmt = $this->db->prepare("
                SELECT id AS master_lrn_id, student_LRN, first_name, last_name, school_year
                FROM tbl_master_lrn
                WHERE student_LRN = ?
                LIMIT 1
            ");
            $stmt->bind_param("s", $lrn);
            $stmt->execute();
            $master = $stmt->get_result()->fetch_assoc();

            if (!$master) {
                $notInMasterlist[] = $lrn;
                continue;
            }

            $schoolYear = $master['school_year'];
            $fullName = trim($master['first_name'] . ' ' . $master['last_name']);

            // Does a student account already exist for this LRN?
            $studentStmt = $this->db->prepare("SELECT id FROM tbl_students WHERE student_LRN = ? LIMIT 1");
            $studentStmt->bind_param("s", $lrn);
            $studentStmt->execute();
            $existingStudent = $studentStmt->get_result()->fetch_assoc();

            if ($existingStudent) {
                $studentId = (int) $existingStudent['id'];
            } else {
                // ── AUTO-CREATE ACCOUNT: tbl_users + tbl_students ──
                $username = $lrn;
                $defaultPassword = password_hash($lrn, PASSWORD_DEFAULT);

                $userStmt = $this->db->prepare("
                    INSERT INTO tbl_users (name, username, password, role, created_at, updated_at)
                    VALUES (?, ?, ?, 'student', NOW(), NOW())
                ");
                $userStmt->bind_param("sss", $fullName, $username, $defaultPassword);
                $userStmt->execute();
                $newUserId = (int) $this->db->insert_id;

                $status = 'Approved'; // auto-approved since teacher enrolled them directly
                $masterLrnId = (int) $master['master_lrn_id'];

                $stuStmt = $this->db->prepare("
                    INSERT INTO tbl_students
                        (student_LRN, master_lrn_id, grade_level_id, section_id, user_id, created_at, updated_at)
                    VALUES (?, ?, ?, ?, ?, NOW(), NOW())
                ");
                $stuStmt->bind_param(
                    "siiii",
                    $lrn,
                    $masterLrnId,
                    $gradeLevelId,
                    $sectionId,
                    $newUserId
                );
                $stuStmt->execute();
                $studentId = $this->db->insert_id;
            }

            // Sync masterlist match status regardless of new or existing account
            $syncStmt = $this->db->prepare("
                UPDATE tbl_master_lrn
                SET is_matched = 1, matched_student_id = ?, enrollment_status = 'Enrolled'
                WHERE student_LRN = ?
            ");
            $syncStmt->bind_param("is", $studentId, $lrn);
            $syncStmt->execute();

            // Already enrolled in this subject/year?
            $check = $this->db->prepare("
                SELECT id FROM tbl_student_enrollments
                WHERE student_lrn = ? AND subject_id = ? AND school_year = ?
                LIMIT 1
            ");
            $check->bind_param("sis", $lrn, $subjectId, $schoolYear);
            $check->execute();
            if ($check->get_result()->fetch_assoc()) {
                $alreadyEnrolled[] = $fullName;
                continue;
            }

            $insert = $this->db->prepare("
                INSERT INTO tbl_student_enrollments
                    (student_id, student_lrn, subject_id, section_id, grade_level_id, school_year, enrolled_by_teacher_id, enrolled_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $insert->bind_param(
                "isiiisi",
                $studentId,
                $lrn,
                $subjectId,
                $sectionId,
                $gradeLevelId,
                $schoolYear,
                $teacherId
            );
            $insert->execute();

            $enrolled[] = $fullName;
        }

        return [
            'enrolled' => $enrolled,
            'already_enrolled' => $alreadyEnrolled,
            'not_registered' => $notInMasterlist, // renamed to match records.php's toast script
        ];
    }

    public function getMasterlistFiltered($limit, $offset, $search = '', $grade = '', $section = '', $strand = '', $schoolYear = '', $status = '')
    {
        $where = ["1=1"];
        $params = [];
        $types = '';

        if ($search) {
            $where[] = "(ml.student_LRN LIKE ? OR ml.first_name LIKE ? OR ml.last_name LIKE ?)";
            $like = "%$search%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $types .= 'sss';
        }
        if ($grade) {
            $where[] = "LOWER(gl.name) = ?";
            $params[] = strtolower($grade);
            $types .= 's';
        }
        if ($section) {
            $where[] = "LOWER(sec.section_name) = ?";
            $params[] = strtolower($section);
            $types .= 's';
        }
        if ($strand) {
            $where[] = "LOWER(ml.strand) = ?";
            $params[] = strtolower($strand);
            $types .= 's';
        }
        if ($schoolYear) {
            $where[] = "ml.school_year = ?";
            $params[] = $schoolYear;
            $types .= 's';
        }
        if ($status !== '') {
            // status is 'enrolled' or 'pending' from the dropdown
            $where[] = "ml.is_matched = ?";
            $params[] = (strtolower($status) === 'enrolled') ? 1 : 0;
            $types .= 'i';
        }

        $whereClause = implode(' AND ', $where);
        $sql = "
    SELECT ml.id, ml.student_LRN, ml.first_name, ml.last_name, ml.middle_name,
           ml.strand, ml.school_year, ml.is_matched, ml.matched_student_id,
           ml.grade_level_id, ml.section_id,
           gl.name AS grade_level, sec.section_name
    FROM tbl_master_lrn ml
    LEFT JOIN tbl_grade_level gl ON ml.grade_level_id = gl.id
    LEFT JOIN tbl_sections sec ON ml.section_id = sec.id
    WHERE $whereClause
    ORDER BY ml.last_name ASC, ml.first_name ASC
    LIMIT ? OFFSET ?
";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function countMasterlistFiltered($search = '', $grade = '', $section = '', $strand = '', $schoolYear = '', $status = '')
    {
        $where = ["1=1"];
        $params = [];
        $types = '';

        if ($search) {
            $where[] = "(ml.student_LRN LIKE ? OR ml.first_name LIKE ? OR ml.last_name LIKE ?)";
            $like = "%$search%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $types .= 'sss';
        }
        if ($grade) {
            $where[] = "LOWER(gl.name) = ?";
            $params[] = strtolower($grade);
            $types .= 's';
        }
        if ($section) {
            $where[] = "LOWER(sec.section_name) = ?";
            $params[] = strtolower($section);
            $types .= 's';
        }
        if ($strand) {
            $where[] = "LOWER(ml.strand) = ?";
            $params[] = strtolower($strand);
            $types .= 's';
        }
        if ($schoolYear) {
            $where[] = "ml.school_year = ?";
            $params[] = $schoolYear;
            $types .= 's';
        }
        if ($status !== '') {
            $where[] = "ml.is_matched = ?";
            $params[] = (strtolower($status) === 'enrolled') ? 1 : 0;
            $types .= 'i';
        }

        $whereClause = implode(' AND ', $where);
        $sql = "
    SELECT COUNT(*) AS total
    FROM tbl_master_lrn ml
    LEFT JOIN tbl_grade_level gl ON ml.grade_level_id = gl.id
    LEFT JOIN tbl_sections sec ON ml.section_id = sec.id
    WHERE $whereClause
";

        if ($params) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            return (int) $stmt->get_result()->fetch_assoc()['total'];
        }
        return (int) $this->db->query($sql)->fetch_assoc()['total'];
    }

    // ── NEW — distinct values for the masterlist filter dropdowns ──
    public function getDistinctMasterlistStrands(): array
    {
        $result = $this->db->query("
        SELECT DISTINCT strand FROM tbl_master_lrn
        WHERE strand IS NOT NULL AND strand != ''
        ORDER BY strand ASC
    ");
        return array_column($result->fetch_all(MYSQLI_ASSOC), 'strand');
    }

    public function getDistinctMasterlistSchoolYears(): array
    {
        $result = $this->db->query("
        SELECT DISTINCT school_year FROM tbl_master_lrn
        WHERE school_year IS NOT NULL AND school_year != ''
        ORDER BY school_year DESC
    ");
        return array_column($result->fetch_all(MYSQLI_ASSOC), 'school_year');
    }

    public function getEnrollmentsWithTeacherName($subjectId, $sectionId)
    {
        $stmt = $this->db->prepare("
        SELECT se.*, u.name AS enrolled_by_name
        FROM tbl_student_enrollments se
        LEFT JOIN tbl_teachers t ON t.id = se.enrolled_by_teacher_id
        LEFT JOIN tbl_users u    ON u.id = t.user_id
        WHERE se.subject_id = ? AND se.section_id = ?
    ");
        $stmt->bind_param("ii", $subjectId, $sectionId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // ============================================================
// BACKFILL — link tbl_students created outside bulkEnrollByLRNs
// back to their tbl_master_lrn row and mark them Enrolled
// ============================================================
    public function backfillMasterlistMatches(): array
    {
        $stmt = $this->db->prepare("
        SELECT s.id AS student_id, s.student_LRN
        FROM tbl_students s
        JOIN tbl_master_lrn ml ON ml.student_LRN = s.student_LRN
        WHERE ml.is_matched = 0 OR ml.matched_student_id IS NULL
    ");
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $fixed = [];
        foreach ($rows as $row) {
            $upd = $this->db->prepare("
            UPDATE tbl_master_lrn
            SET is_matched = 1, matched_student_id = ?, enrollment_status = 'Enrolled'
            WHERE student_LRN = ?
        ");
            $upd->bind_param("is", $row['student_id'], $row['student_LRN']);
            $upd->execute();
            $fixed[] = $row['student_LRN'];
        }
        return $fixed;
    }

    // ============================================================
// Preview: masterlist students belonging to this grade+section
// ============================================================
    public function getMasterlistStudentsBySection(int $gradeLevelId, int $sectionId): array
    {
        $stmt = $this->db->prepare("
        SELECT ml.student_LRN, ml.first_name, ml.last_name, ml.school_year,
               s.id AS student_id
        FROM tbl_master_lrn ml
        LEFT JOIN tbl_students s ON s.student_LRN = ml.student_LRN
        WHERE ml.grade_level_id = ? AND ml.section_id = ?
        ORDER BY ml.last_name ASC, ml.first_name ASC
    ");
        $stmt->bind_param("ii", $gradeLevelId, $sectionId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Enroll every masterlist LRN matching this section in one click
    public function bulkEnrollFromMasterlist(int $teacherId, int $subjectId, int $gradeLevelId, int $sectionId): array
    {
        $masterlistStudents = $this->getMasterlistStudentsBySection($gradeLevelId, $sectionId);
        $lrns = array_column($masterlistStudents, 'student_LRN');

        if (empty($lrns)) {
            return ['enrolled' => [], 'already_enrolled' => [], 'not_in_masterlist' => []];
        }

        return $this->bulkEnrollByLRNs($teacherId, $subjectId, $gradeLevelId, $sectionId, $lrns);
    }

    public function linkPendingEnrollments(string $lrn, int $studentId): void
    {
        $stmt = $this->db->prepare("
        UPDATE tbl_student_enrollments
        SET student_id = ?
        WHERE student_lrn = ? AND student_id IS NULL
    ");
        $stmt->bind_param("is", $studentId, $lrn);
        $stmt->execute();
    }

    // ============================================================
// PEOPLE TAB — masterlist status summary for this class/section
// ============================================================
    public function getMasterlistStatusForSection(int $gradeLevelId, int $sectionId, int $subjectId): array
    {
        // Does a masterlist even exist for this grade + section?
        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total
        FROM tbl_master_lrn
        WHERE grade_level_id = ? AND section_id = ?
    ");
        $stmt->bind_param("ii", $gradeLevelId, $sectionId);
        $stmt->execute();
        $total = (int) ($stmt->get_result()->fetch_assoc()['total'] ?? 0);

        if ($total === 0) {
            return ['has_masterlist' => false, 'total' => 0, 'enrolled' => 0, 'pending' => 0];
        }

        // Of those masterlist LRNs, how many are already enrolled in THIS subject?
        $stmt = $this->db->prepare("
        SELECT COUNT(DISTINCT ml.student_LRN) AS enrolled
        FROM tbl_master_lrn ml
        JOIN tbl_student_enrollments se
            ON se.student_lrn = ml.student_LRN AND se.subject_id = ?
        WHERE ml.grade_level_id = ? AND ml.section_id = ?
    ");
        $stmt->bind_param("iii", $subjectId, $gradeLevelId, $sectionId);
        $stmt->execute();
        $enrolled = (int) ($stmt->get_result()->fetch_assoc()['enrolled'] ?? 0);

        return [
            'has_masterlist' => true,
            'total' => $total,
            'enrolled' => $enrolled,
            'pending' => max(0, $total - $enrolled),
        ];
    }

    public function getApprovedStudentByEmail(string $email)
    {
        $stmt = $this->db->prepare("
        SELECT s.id AS student_id, u.id AS user_id, u.name, s.status,
               s.grade_level_id, s.section_id
        FROM tbl_students s
        JOIN tbl_users u ON u.id = s.user_id
        WHERE u.email = ? AND u.role = 'student' AND s.status = 'Approved'
        LIMIT 1
    ");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // ============================================================
// NOTIFY TEACHERS — masterlist imported by admin for a grade+section
// ============================================================
    public function notifyTeachersOfMasterlistImport(int $gradeLevelId, int $sectionId, int $studentCount): void
    {
        // Find every teacher currently assigned to this grade+section
        $stmt = $this->db->prepare("
        SELECT DISTINCT ta.teacher_id, t.user_id
        FROM tbl_teacher_assignments ta
        JOIN tbl_teachers t ON t.id = ta.teacher_id
        WHERE ta.grade_level_id = ? AND ta.section_id = ?
    ");
        $stmt->bind_param("ii", $gradeLevelId, $sectionId);
        $stmt->execute();
        $teachers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        if (empty($teachers))
            return;

        $sectionInfo = $this->db->prepare("
        SELECT sec.section_name, gl.name AS grade_name
        FROM tbl_sections sec
        JOIN tbl_grade_level gl ON gl.id = sec.grade_level_id
        WHERE sec.id = ? LIMIT 1
    ");
        $sectionInfo->bind_param("i", $sectionId);
        $sectionInfo->execute();
        $info = $sectionInfo->get_result()->fetch_assoc();

        $sectionName = $info['section_name'] ?? '';
        $gradeName = $info['grade_name'] ?? '';

        $title = "New Masterlist Available";
        $message = "{$studentCount} student(s) were added to the official roster for "
            . "{$gradeName} - {$sectionName}. Open Bulk Enrollment to add them to your class.";

        foreach ($teachers as $t) {
            $stmt2 = $this->db->prepare("
            INSERT INTO tbl_notifications
                (sender_id, recipient_id, grade_level_id, section_id, title, message, type, created_at)
            VALUES (0, ?, ?, ?, ?, ?, 'masterlist_import', NOW())
        ");
            $stmt2->bind_param(
                "iiiss",
                $t['user_id'],
                $gradeLevelId,
                $sectionId,
                $title,
                $message
            );
            $stmt2->execute();
        }
    }

    // ============================================================
// GET NOTIFICATIONS — for the bell icon in records.php
// ============================================================
    public function getTeacherNotifications(int $userId, int $limit = 10): array
    {
        $stmt = $this->db->prepare("
        SELECT n.id, n.title, n.message, n.grade_level_id, n.section_id,
               n.is_read, n.created_at,
               sec.section_name, gl.name AS grade_name
        FROM tbl_notifications n
        LEFT JOIN tbl_sections sec ON sec.id = n.section_id
        LEFT JOIN tbl_grade_level gl ON gl.id = n.grade_level_id
        WHERE n.recipient_id = ? AND n.type = 'masterlist_import'
        ORDER BY n.created_at DESC
        LIMIT ?
    ");
        $stmt->bind_param("ii", $userId, $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function countUnreadNotifications(int $userId): int
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total FROM tbl_notifications
        WHERE recipient_id = ? AND type = 'masterlist_import' AND is_read = 0
    ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function markNotificationsRead(int $userId): void
    {
        $stmt = $this->db->prepare("
        UPDATE tbl_notifications
        SET is_read = 1
        WHERE recipient_id = ? AND type = 'masterlist_import'
    ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
    }

    public function isAlreadyEnrolled(int $studentId, int $subjectId, int $sectionId): bool
    {
        $stmt = $this->db->prepare("
        SELECT id FROM tbl_student_enrollments
        WHERE student_id = ? AND subject_id = ? AND section_id = ?
        LIMIT 1
    ");
        $stmt->bind_param("iii", $studentId, $subjectId, $sectionId);
        $stmt->execute();
        return (bool) $stmt->get_result()->fetch_assoc();
    }

    public function getClassInfoForInviteModal(int $teacherId, int $subjectId, int $sectionId): ?array
    {
        $stmt = $this->db->prepare("
        SELECT s.subject_name, gl.name AS grade_name, sec.section_name,
               ta.grade_level_id
        FROM tbl_teacher_assignments ta
        JOIN tbl_subjects s     ON s.id  = ta.subject_id
        JOIN tbl_grade_level gl  ON gl.id = ta.grade_level_id
        JOIN tbl_sections sec    ON sec.id = ta.section_id
        WHERE ta.teacher_id = ? AND ta.subject_id = ? AND ta.section_id = ?
        LIMIT 1
    ");
        $stmt->bind_param("iii", $teacherId, $subjectId, $sectionId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    // public function getAllApprovedStudents(): array
    // {
    //     $stmt = $this->db->prepare("
    //     SELECT u.email, u.name
    //     FROM tbl_users u
    //     JOIN tbl_students s ON s.user_id = u.id
    //     WHERE u.role = 'student' AND s.status = 'Approved'
    //     ORDER BY u.name ASC
    // ");
    //     $stmt->execute();
    //     return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    // }

    // Add these three methods to your Teacher class

    public function hasPendingInvitation(string $email, int $subjectId, int $sectionId): bool
    {
        $stmt = $this->db->prepare("
        SELECT id FROM tbl_enrollment_invitations
        WHERE student_email = ? AND subject_id = ? AND section_id = ?
          AND status = 'pending'
          AND expires_at > NOW()
        LIMIT 1
    ");
        $stmt->bind_param("sii", $email, $subjectId, $sectionId);
        $stmt->execute();
        return (bool) $stmt->get_result()->fetch_assoc();
    }

    public function createInvitation(
        int $teacherId,
        int $subjectId,
        int $gradeLevelId,
        int $sectionId,
        string $email,
        int $studentId
    ): string {
        $token = bin2hex(random_bytes(32));
        $expires = date('Y-m-d H:i:s', strtotime('+7 days'));
        $stmt = $this->db->prepare("
        INSERT INTO tbl_enrollment_invitations
            (token, teacher_id, subject_id, grade_level_id, section_id,
             student_email, student_id, status, expires_at, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW())
    ");
        $stmt->bind_param(
            "siiissis",
            $token,
            $teacherId,
            $subjectId,
            $gradeLevelId,
            $sectionId,
            $email,
            $studentId,
            $expires
        );
        $stmt->execute();
        return $token;
    }

    public function getInvitationStatus(string $email, int $subjectId, int $sectionId): ?array
    {
        $stmt = $this->db->prepare("
        SELECT status FROM tbl_enrollment_invitations
        WHERE student_email = ? AND subject_id = ? AND section_id = ?
        ORDER BY created_at DESC
        LIMIT 1
    ");
        $stmt->bind_param("sii", $email, $subjectId, $sectionId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    public function acceptInvitation(string $token): array
    {
        $stmt = $this->db->prepare("
        SELECT * FROM tbl_enrollment_invitations
        WHERE token = ? AND status = 'pending' AND expires_at > NOW()
        LIMIT 1
    ");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $inv = $stmt->get_result()->fetch_assoc();

        if (!$inv) {
            return ['success' => false, 'message' => 'Invitation is invalid or has expired.'];
        }

        // Enroll the student
        $stmt2 = $this->db->prepare("
        INSERT IGNORE INTO tbl_student_enrollments
            (student_id, subject_id, section_id, enrolled_at)
        VALUES (?, ?, ?, NOW())
    ");
        $stmt2->bind_param("iii", $inv['student_id'], $inv['subject_id'], $inv['section_id']);
        $stmt2->execute();

        // Mark invitation as accepted
        $stmt3 = $this->db->prepare("
        UPDATE tbl_enrollment_invitations SET status = 'accepted' WHERE token = ?
    ");
        $stmt3->bind_param("s", $token);
        $stmt3->execute();

        return ['success' => true, 'message' => 'You have been enrolled successfully!'];
    }

    public function getUpcomingAssignments($teacher_id, $days = 5, $limit = 10)
    {
        $stmt = $this->db->prepare("
        SELECT DISTINCT
            a.id,
            a.subject_id,
            a.title,
            a.due_date,
            a.due_time,
            a.type,
            a.points,
            s.subject_name,
            sec.section_name,
            gl.name AS grade_level
        FROM tbl_assignments a
        JOIN tbl_subjects s ON s.id = a.subject_id
        JOIN tbl_teacher_assignments ta
            ON ta.subject_id  = a.subject_id
            AND ta.teacher_id = a.teacher_id
            AND (a.section_id = 0 OR a.section_id = ta.section_id)
        JOIN tbl_sections sec ON sec.id = ta.section_id
        JOIN tbl_grade_level gl ON gl.id = sec.grade_level_id
        WHERE a.teacher_id = ?
          AND " . $this->visibleClassSql('ta.teacher_id', 'ta.subject_id', 'ta.section_id') . "
          AND a.due_date IS NOT NULL
          AND (
              a.due_date > CURDATE()
              OR (
                  a.due_date = CURDATE()
                  AND COALESCE(a.due_time, '23:59:00') >= CURTIME()
              )
          )
          AND a.due_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
        ORDER BY a.due_date ASC, a.due_time ASC
        LIMIT ?
    ");
        $stmt->bind_param("iii", $teacher_id, $days, $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getTotalSectionsByTeacher($teacher_id)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(DISTINCT section_id) AS total
        FROM tbl_teacher_assignments
        WHERE teacher_id = ?
    ");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function countPendingSubmissions($teacher_id)
    {
        $this->ensureReturnSchema(); // ADD
        $stmt = $this->db->prepare("
        SELECT COUNT(asub.id) AS total
        FROM tbl_assignment_submissions asub
        JOIN tbl_assignments a ON a.id = asub.assignment_id
        JOIN tbl_students st ON st.id = asub.student_id
        WHERE a.teacher_id = ? AND asub.points_earned IS NULL AND asub.returned_at IS NULL
          AND " . $this->visibleClassSql('a.teacher_id', 'a.subject_id', 'st.section_id') . "
    ");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function getAnnouncementsByTeacher($teacher_id)
    {
        $stmt = $this->db->prepare("
        SELECT n.title, n.message, n.created_at, n.subject_id, n.section_id,
               ta.grade_level_id, s.subject_name, sec.section_name, u.name AS teacher_name
        FROM tbl_notifications n
        JOIN tbl_subjects s ON s.id = n.subject_id
        JOIN tbl_teacher_assignments ta
            ON ta.subject_id = n.subject_id
           AND ta.section_id = n.section_id
           AND ta.teacher_id = ?
        JOIN tbl_sections sec ON sec.id = ta.section_id
        JOIN tbl_users u ON u.id = n.sender_id
        WHERE n.type = 'announcement'
          AND " . $this->visibleClassSql('ta.teacher_id', 'ta.subject_id', 'ta.section_id') . "
        ORDER BY n.created_at DESC
        LIMIT 10
    ");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // ============================================================
    // CF MODULE — maps to tbl_modules
    // ============================================================
    public function insertCFModule($subjectId, $sectionId, $teacherId, $title, $description)
    {
        $stmt = $this->db->prepare("
        SELECT id FROM tbl_modules 
        WHERE subject_id = ? AND section_id = ? AND teacher_id = ? AND title = ? 
        LIMIT 1
    ");
        $stmt->bind_param("iiis", $subjectId, $sectionId, $teacherId, $title);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc())
            return null;

        $stmt = $this->db->prepare("
        INSERT INTO tbl_modules (subject_id, section_id, teacher_id, title, description, posted_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
        $stmt->bind_param("iiiss", $subjectId, $sectionId, $teacherId, $title, $description);
        $stmt->execute();
        return $this->db->insert_id;
    }

    public function insertModuleMaterial($moduleId, $originalName, $filePath, $fileType, $fileSize)
    {
        $stmt = $this->db->prepare("SELECT file_name FROM tbl_modules WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $moduleId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        if (empty($row['file_name'])) {
            $stmt = $this->db->prepare("
            UPDATE tbl_modules 
            SET file_name = ?, file_path = ?, file_type = ?, file_size = ?
            WHERE id = ?
        ");
            $stmt->bind_param("sssii", $originalName, $filePath, $fileType, $fileSize, $moduleId);
            $stmt->execute();
        } else {
            $stmt = $this->db->prepare("
            SELECT subject_id, section_id, teacher_id, title, description FROM tbl_modules WHERE id = ?
        ");
            $stmt->bind_param("i", $moduleId);
            $stmt->execute();
            $mod = $stmt->get_result()->fetch_assoc();

            $stmt = $this->db->prepare("
            INSERT INTO tbl_modules (subject_id, section_id, teacher_id, title, description,
                                 file_name, file_path, file_type, file_size, posted_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
            $stmt->bind_param(
                "iiisssssi",
                $mod['subject_id'],
                $mod['section_id'],
                $mod['teacher_id'],
                $mod['title'],
                $mod['description'],
                $originalName,
                $filePath,
                $fileType,
                $fileSize
            );
            $stmt->execute();
        }
        return $this->db->insert_id;
    }

    public function updateTeacherStatus(int $teacher_id, string $status): void
    {
        $stmt = $this->db->prepare("
        UPDATE tbl_teacher_assignments SET Status = ? WHERE teacher_id = ?
    ");
        $stmt->bind_param("si", $status, $teacher_id);
        $stmt->execute();
        $stmt->close();
    }

    public function assignPairs(int $teacher_id, array $pairs): void
    {
        foreach ($pairs as $section_id => $subject_ids) {
            $section_id = (int) $section_id;

            $stmt = $this->db->prepare("SELECT grade_level_id FROM tbl_sections WHERE id = ?");
            $stmt->bind_param("i", $section_id);
            $stmt->execute();
            $sec = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$sec)
                continue;
            $grade_level_id = (int) $sec['grade_level_id'];

            foreach ($subject_ids as $subject_id) {
                $subject_id = (int) $subject_id;

                $exist = $this->db->prepare("
                SELECT id, join_code FROM tbl_teacher_assignments
                WHERE teacher_id = ? AND subject_id = ? AND section_id = ?
            ");
                $exist->bind_param("iii", $teacher_id, $subject_id, $section_id);
                $exist->execute();
                $existing = $exist->get_result()->fetch_assoc();
                $exist->close();

                if ($existing) {
                    if (empty($existing['join_code'])) {
                        $code = $this->generateJoinCode(7);
                        $upd = $this->db->prepare("UPDATE tbl_teacher_assignments SET join_code = ? WHERE id = ?");
                        $upd->bind_param("si", $code, $existing['id']);
                        $upd->execute();
                        $upd->close();
                    }
                } else {
                    $join_code = $this->generateJoinCode(7);
                    $insert = $this->db->prepare("
                    INSERT INTO tbl_teacher_assignments 
                        (teacher_id, subject_id, grade_level_id, section_id, join_code)
                    VALUES (?, ?, ?, ?, ?)
                ");
                    $insert->bind_param("iiiis", $teacher_id, $subject_id, $grade_level_id, $section_id, $join_code);
                    $insert->execute();
                    $insert->close();
                }
            }
        }
    }

    public function getAllStudentsFiltered($limit, $offset, $search = '', $grade = '', $section = '', $status = '')
    {
        $where = ["u.role = 'student'"];
        $params = [];
        $types = '';

        if ($search) {
            $where[] = "(u.name LIKE ? OR s.student_LRN LIKE ?)";
            $like = "%$search%";
            $params[] = $like;
            $params[] = $like;
            $types .= 'ss';
        }
        if ($grade) {
            $where[] = "LOWER(gl.name) = ?";
            $params[] = strtolower($grade);
            $types .= 's';
        }
        if ($section) {
            $where[] = "LOWER(sec.section_name) = ?";
            $params[] = strtolower($section);
            $types .= 's';
        }
        // status filter removed — no approval workflow in this schema

        $whereClause = implode(' AND ', $where);
        $sql = "
        SELECT s.id AS student_id, s.user_id, s.grade_level_id, s.section_id,
        s.student_LRN, u.name,
        u.id AS id,
        gl.name AS grade_level, sec.section_name
        FROM tbl_students s
        JOIN tbl_users u ON s.user_id = u.id
        JOIN tbl_grade_level gl ON s.grade_level_id = gl.id
        JOIN tbl_sections sec ON s.section_id = sec.id
        WHERE $whereClause
        ORDER BY u.id ASC
        LIMIT ? OFFSET ?
    ";
        $params[] = $limit;
        $params[] = $offset;
        $types .= 'ii';

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function countAllStudentsFiltered($search = '', $grade = '', $section = '', $status = '')
    {
        $where = ["u.role = 'student'"];
        $params = [];
        $types = '';

        if ($search) {
            $where[] = "(u.name LIKE ?)";
            $like = "%$search%";
            $params[] = $like;
            $types .= 's';
        }
        if ($grade) {
            $where[] = "LOWER(gl.name) = ?";
            $params[] = strtolower($grade);
            $types .= 's';
        }
        if ($section) {
            $where[] = "LOWER(sec.section_name) = ?";
            $params[] = strtolower($section);
            $types .= 's';
        }
        // status filter removed — no approval workflow in this schema

        $whereClause = implode(' AND ', $where);
        $sql = "
        SELECT COUNT(*) AS total
        FROM tbl_students s
        JOIN tbl_users u ON s.user_id = u.id
        JOIN tbl_grade_level gl ON s.grade_level_id = gl.id
        JOIN tbl_sections sec ON s.section_id = sec.id
        WHERE $whereClause
    ";

        if ($params) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            return (int) $stmt->get_result()->fetch_assoc()['total'];
        }

        return (int) $this->db->query($sql)->fetch_assoc()['total'];
    }

    public function countStudentsByStatus(string $status): int
    {
        return 0;
    }

    public function getAllTeachersFilteredPaginated(
        string $search = '',
        string $grade = '',
        string $section = '',
        string $status = '',
        int $limit = 10,
        int $offset = 0
    ): array {
        $innerSQL = "
            SELECT
                t.id AS teacher_id,
                u.name,
                u.username,
                COUNT(DISTINCT ta.id) AS class_count,
                MAX(ta.Status) AS status_raw,
                GROUP_CONCAT(
                    DISTINCT CONCAT(s.id, '~~', s.subject_name)
                    ORDER BY s.subject_name SEPARATOR '||'
                ) AS subjects_raw,
                GROUP_CONCAT(
                    DISTINCT CONCAT(gl.name, ' - ', sec.section_name)
                    ORDER BY gl.name, sec.section_name SEPARATOR '||'
                ) AS sections_raw,
                GROUP_CONCAT(
                    DISTINCT LOWER(gl.name)
                    ORDER BY gl.name SEPARATOR '|'
                ) AS grades_raw
            FROM tbl_teachers t
            JOIN  tbl_users u  ON t.user_id = u.id
            LEFT JOIN tbl_teacher_assignments ta ON ta.teacher_id = t.id
            LEFT JOIN tbl_subjects s             ON ta.subject_id   = s.id
            LEFT JOIN tbl_sections sec           ON ta.section_id   = sec.id
            LEFT JOIN tbl_grade_level gl         ON ta.grade_level_id = gl.id
            WHERE u.role = 'teacher'
            GROUP BY t.id, u.name, u.username
        ";

        $outerWhere = [];
        $params = [];
        $types = '';

        if ($search !== '') {
            $like = '%' . $search . '%';
            $outerWhere[] = "(name LIKE ?)";
            $params[] = $like;
            $types .= 's';
        }
        if ($grade !== '') {
            $outerWhere[] = "FIND_IN_SET(LOWER(?), REPLACE(LOWER(COALESCE(grades_raw,'')), '|', ',')) > 0";
            $params[] = strtolower($grade);
            $types .= 's';
        }
        if ($section !== '') {
            $outerWhere[] = "LOWER(COALESCE(sections_raw,'')) LIKE ?";
            $params[] = '%' . strtolower($section) . '%';
            $types .= 's';
        }

        $outerWhereClause = $outerWhere ? 'WHERE ' . implode(' AND ', $outerWhere) : '';

        $sql = "
        SELECT *
        FROM ({$innerSQL}) AS teacher_agg
        {$outerWhereClause}
        ORDER BY name ASC
    ";

        if ($params) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
        }

        $all = [];
        while ($row = $result->fetch_assoc()) {
            $isActive = (int) $row['class_count'] > 0;
            $row['status_label'] = $isActive ? 'Active' : 'Not Active';

            if ($status !== '' && strtolower($status) !== strtolower($row['status_label'])) {
                continue;
            }

            if (!empty($row['subjects_raw'])) {
                $pairs = explode('||', $row['subjects_raw']);
                $row['subjects'] = array_map(function ($pair) {
                    $parts = explode('~~', $pair, 2);
                    return ['id' => $parts[0] ?? '', 'name' => $parts[1] ?? '', 'join_code' => ''];
                }, $pairs);
            } else {
                $row['subjects'] = [];
            }

            $row['sections'] = !empty($row['sections_raw'])
                ? explode('||', $row['sections_raw'])
                : [];

            unset($row['subjects_raw'], $row['sections_raw'], $row['grades_raw']);

            $all[] = $row;
        }

        $pageRows = array_slice($all, $offset, $limit);
        $pairs = $this->getPairsForTeachers(array_map('intval', array_column($pageRows, 'teacher_id')));

        foreach ($pageRows as &$row) {
            $row['pairs'] = $pairs[(int) $row['teacher_id']] ?? [];
        }
        unset($row);

        return $pageRows;
    }

    public function insertAssignmentQuizQuestion($assignmentId, $question, $a, $b, $c, $d, $correct, $sortOrder)
    {
        $stmt = $this->db->prepare("
        INSERT INTO tbl_assignment_quiz_questions
            (assignment_id, question, choice_a, choice_b, choice_c, choice_d, correct_ans, sort_order)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
        $stmt->bind_param("issssssi", $assignmentId, $question, $a, $b, $c, $d, $correct, $sortOrder);
        $stmt->execute();
        return $this->db->insert_id;
    }

    public function getAssignmentQuizQuestions($assignmentId)
    {
        $stmt = $this->db->prepare("
        SELECT id, question, choice_a, choice_b, choice_c, choice_d, correct_ans
        FROM tbl_assignment_quiz_questions
        WHERE assignment_id = ?
        ORDER BY sort_order ASC, id ASC
    ");
        $stmt->bind_param("i", $assignmentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // ============================================================
// EDIT — Assignment quiz questions
// Updates existing questions by id, inserts new ones, deletes removed ones.
// Keeps question ids stable so student answers stay linked.
// ============================================================
    public function syncAssignmentQuizQuestions(int $assignmentId, int $teacherId, array $questions): bool
    {
        // Only the teacher who owns the assignment can change its questions
        $own = $this->db->prepare("SELECT id FROM tbl_assignments WHERE id = ? AND teacher_id = ? LIMIT 1");
        $own->bind_param("ii", $assignmentId, $teacherId);
        $own->execute();
        if (!$own->get_result()->fetch_assoc()) {
            return false;
        }

        $stmt = $this->db->prepare("SELECT id FROM tbl_assignment_quiz_questions WHERE assignment_id = ?");
        $stmt->bind_param("i", $assignmentId);
        $stmt->execute();
        $existingIds = array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id'));

        $this->db->begin_transaction();
        try {
            $keepIds = [];

            $upd = $this->db->prepare("
            UPDATE tbl_assignment_quiz_questions
            SET question = ?, choice_a = ?, choice_b = ?, choice_c = ?, choice_d = ?,
                correct_ans = ?, sort_order = ?
            WHERE id = ? AND assignment_id = ?
        ");

            foreach (array_values($questions) as $i => $q) {
                $qid = (int) ($q['id'] ?? 0);

                if ($qid && in_array($qid, $existingIds, true)) {
                    $upd->bind_param(
                        "ssssssiii",
                        $q['text'],
                        $q['choice_a'],
                        $q['choice_b'],
                        $q['choice_c'],
                        $q['choice_d'],
                        $q['correct'],
                        $i,
                        $qid,
                        $assignmentId
                    );
                    $upd->execute();
                    $keepIds[] = $qid;
                } else {
                    $keepIds[] = (int) $this->insertAssignmentQuizQuestion(
                        $assignmentId,
                        $q['text'],
                        $q['choice_a'],
                        $q['choice_b'],
                        $q['choice_c'],
                        $q['choice_d'],
                        $q['correct'],
                        $i
                    );
                }
            }

            // Delete questions the teacher removed in the modal
            if ($keepIds) {
                $ph = implode(',', array_fill(0, count($keepIds), '?'));
                $del = $this->db->prepare("
                DELETE FROM tbl_assignment_quiz_questions
                WHERE assignment_id = ? AND id NOT IN ($ph)
            ");
                $params = array_merge([$assignmentId], $keepIds);
                $del->bind_param(str_repeat('i', count($params)), ...$params);
            } else {
                $del = $this->db->prepare("DELETE FROM tbl_assignment_quiz_questions WHERE assignment_id = ?");
                $del->bind_param("i", $assignmentId);
            }
            $del->execute();

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }
    }

    public function countAllTeachersFiltered(
        string $search = '',
        string $grade = '',
        string $section = '',
        string $status = ''
    ): int {
        $innerSQL = "
        SELECT
            t.id AS teacher_id,
            u.name,
            COUNT(DISTINCT ta.id) AS class_count,
            GROUP_CONCAT(
                DISTINCT LOWER(gl.name)
                ORDER BY gl.name SEPARATOR '|'
            ) AS grades_raw,
            GROUP_CONCAT(
                DISTINCT CONCAT(gl.name, ' - ', sec.section_name)
                ORDER BY gl.name, sec.section_name SEPARATOR '||'
            ) AS sections_raw
        FROM tbl_teachers t
        JOIN  tbl_users u  ON t.user_id = u.id
        LEFT JOIN tbl_teacher_assignments ta ON ta.teacher_id = t.id
        LEFT JOIN tbl_subjects s             ON ta.subject_id   = s.id
        LEFT JOIN tbl_sections sec           ON ta.section_id   = sec.id
        LEFT JOIN tbl_grade_level gl         ON ta.grade_level_id = gl.id
        WHERE u.role = 'teacher'
        GROUP BY t.id, u.name
    ";

        $outerWhere = [];
        $params = [];
        $types = '';

        if ($search !== '') {
            $like = '%' . $search . '%';
            $outerWhere[] = "(name LIKE ?)";
            $params[] = $like;
            $types .= 's';
        }
        if ($grade !== '') {
            $outerWhere[] = "FIND_IN_SET(LOWER(?), REPLACE(LOWER(COALESCE(grades_raw,'')), '|', ',')) > 0";
            $params[] = strtolower($grade);
            $types .= 's';
        }
        if ($section !== '') {
            $outerWhere[] = "LOWER(COALESCE(sections_raw,'')) LIKE ?";
            $params[] = '%' . strtolower($section) . '%';
            $types .= 's';
        }

        $outerWhereClause = $outerWhere ? 'WHERE ' . implode(' AND ', $outerWhere) : '';

        $sql = "
        SELECT *
        FROM ({$innerSQL}) AS teacher_agg
        {$outerWhereClause}
        ORDER BY name ASC
    ";

        if ($params) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
        }

        $count = 0;
        while ($row = $result->fetch_assoc()) {
            $isActive = (int) $row['class_count'] > 0;
            $statusLabel = $isActive ? 'Active' : 'Not Active';
            if ($status !== '' && strtolower($status) !== strtolower($statusLabel)) {
                continue;
            }
            $count++;
        }
        return $count;
    }

    public function bulkApproveStudents(array $studentIds): void
    {
        // No-op — no approval workflow in this schema.
    }

    public function updateAssignmentDueDate($assignmentId, $dueDate, $dueTime)
    {
        $stmt = $this->db->prepare("
        UPDATE tbl_assignments SET due_date = ?, due_time = ? WHERE id = ?
    ");
        $stmt->bind_param("ssi", $dueDate, $dueTime, $assignmentId);
        return $stmt->execute();
    }

    public function setAssignmentAllowSubmission(int $assignmentId, int $teacherId, int $allow): void
    {
        $allow = $allow ? 1 : 0;
        $stmt = $this->db->prepare("
            UPDATE tbl_assignments SET allow_submission = ?
            WHERE id = ? AND teacher_id = ?
        ");
        $stmt->bind_param("iii", $allow, $assignmentId, $teacherId);
        $stmt->execute();
    }

    public function getAllPendingStudentIds(): array
    {
        return [];
    }

    // ============================================================
    // MODULES PAGE — only grade levels / subjects+sections this
    // teacher is actually assigned to (via tbl_teacher_assignments)
    // ============================================================

    // ============================================================
    // EDIT MODULE
    // ============================================================

    public function beginTransaction(): void
    {
        $this->db->begin_transaction();
    }

    public function commitTransaction(): void
    {
        $this->db->commit();
    }

    public function rollbackTransaction(): void
    {
        $this->db->rollback();
    }

    // The module, only if it belongs to this teacher
    public function getInteractiveModuleOwned($moduleId, ?int $teacherId)
    {
        if ($teacherId === null) {
            // super admin — any module
            $stmt = $this->db->prepare("SELECT * FROM tbl_interactive_modules WHERE id = ? LIMIT 1");
            $stmt->bind_param("i", $moduleId);
        } else {
            // teacher — only their own (keep your existing query here)
            $stmt = $this->db->prepare("SELECT * FROM tbl_interactive_modules WHERE id = ? AND teacher_id = ? LIMIT 1");
            $stmt->bind_param("ii", $moduleId, $teacherId);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Module + lessons + blocks, shaped for the edit modal
    public function getModuleForEdit(int $moduleId, ?int $teacherId): ?array
    {
        $module = $this->getInteractiveModuleOwned($moduleId, $teacherId);
        if (!$module) {
            return null;
        }

        // "Module 3: Motherboard" → number 3, title "Motherboard"
        $number = 0;
        $title = $module['title'];
        if (preg_match('/^Module\s+(\d+):\s*(.*)$/is', $title, $m)) {
            $number = (int) $m[1];
            $title = $m[2];
        }

        $lessons = [];
        foreach ($this->getLessonsByModule($moduleId) as $l) {
            $lessonTitle = $l['title'];
            if (preg_match('/^Lesson\s+\d+:\s*(.*)$/is', $lessonTitle, $m)) {
                $lessonTitle = $m[1];
            }
            $lessons[] = [
                'id' => (int) $l['id'],
                'title' => $lessonTitle,
                'topic' => $l['topic'] ?? '',
                'is_visible' => (int) ($l['is_visible'] ?? 1),   // NEW
                'blocks' => $this->getLessonBlocksForEdit((int) $l['id']),
            ];
        }

        return [
            'id' => (int) $module['id'],
            'number' => $number,
            'title' => $title,
            'description' => $module['description'] ?? '',
            'lessons' => $lessons,
        ];
    }

    // Rebuilds the builder's blocks from content rows (saved in
    // block order). Consecutive rows of the same type + title
    // belong to one block (e.g. one quiz = N question rows).
    private function getLessonBlocksForEdit(int $lessonId): array
    {
        $stmt = $this->db->prepare("
            SELECT * FROM tbl_interactive_contents
            WHERE lesson_id = ?
            ORDER BY id ASC
        ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $known = ['text', 'image', 'video', 'quiz', 'activity', 'flashcard', 'drag_drop', 'arrange_steps', 'connect_pairs'];
        $blocks = [];
        $lastKey = null;

        foreach ($rows as $r) {
            $type = $r['type'];
            if (!in_array($type, $known, true)) {
                continue;
            }

            // text and video rows are always their own block
            $key = in_array($type, ['text', 'video'], true)
                ? null
                : $type . '|' . ($type === 'flashcard' ? '' : (string) $r['title']);

            if ($key === null || $key !== $lastKey) {
                $blocks[] = ['type' => $type];
            }
            $lastKey = $key;
            $i = count($blocks) - 1;

            switch ($type) {
                case 'text':
                    $blocks[$i]['heading'] = $r['title'] ?? '';
                    $blocks[$i]['text'] = $r['body'] ?? '';
                    $blocks[$i]['key_idea'] = $r['key_idea'] ?? '';
                    break;

                case 'video':
                    $blocks[$i]['video_title'] = $r['title'] ?? '';
                    $blocks[$i]['video_url'] = $r['file_path'] ?? '';
                    break;

                case 'image':
                    $blocks[$i]['image_title'] = $r['title'] ?? '';
                    $blocks[$i]['images'][] = [
                        'path' => $r['file_path'] ?? '',
                        'name' => $r['file_name'] ?? '',
                    ];
                    break;

                case 'quiz':
                    $blocks[$i]['quiz_title'] = $r['title'] ?? '';
                    $blocks[$i]['quiz_instructions'] = $r['instructions'] ?? '';
                    $blocks[$i]['quiz_passing_score'] = (int) ($r['passing_score'] ?? 75);
                    $blocks[$i]['questions'][] = [
                        'text' => $r['question'] ?? '',
                        'choice_a' => $r['choice_a'] ?? '',
                        'choice_b' => $r['choice_b'] ?? '',
                        'choice_c' => $r['choice_c'] ?? '',
                        'choice_d' => $r['choice_d'] ?? '',
                        'correct' => strtolower($r['correct_ans'] ?? 'a') ?: 'a',
                    ];
                    $blocks[$i]['duration_minutes'] = $r['duration_minutes'] ?? '';
                    $blocks[$i]['max_attempts'] = $r['max_attempts'] ?? '';
                    break;

                case 'activity':
                    $blocks[$i]['activity_title'] = $r['title'] ?? '';
                    $blocks[$i]['activity_instructions'] = $r['instructions'] ?? '';
                    $blocks[$i]['activity_points'] = (int) ($r['total_points'] ?? 0);
                    $blocks[$i]['questions'][] = [
                        'type' => $r['question_type'] ?: 'essay',
                        'text' => $r['question'] ?? '',
                        'essay_answer' => $r['model_answer'] ?? '',
                        'choice_a' => $r['choice_a'] ?? '',
                        'choice_b' => $r['choice_b'] ?? '',
                        'choice_c' => $r['choice_c'] ?? '',
                        'choice_d' => $r['choice_d'] ?? '',
                        'correct' => strtolower($r['correct_ans'] ?? 'a') ?: 'a',
                    ];
                    break;

                case 'flashcard':
                    $blocks[$i]['cards'][] = [
                        'card_type' => $r['card_type'] ?: 'term_definition',
                        'front' => $r['card_front'] ?? '',
                        'back' => $r['card_back'] ?? '',
                    ];
                    break;

                case 'drag_drop':
                    $blocks[$i]['dragdrop_title'] = $r['title'] ?? '';
                    $blocks[$i]['dragdrop_instructions'] = $r['instructions'] ?? '';
                    if (!isset($blocks[$i]['categories'])) {
                        $blocks[$i]['categories'] = [];
                    }

                    $catLabel = (string) ($r['dragdrop_category'] ?? '');
                    if (!in_array($catLabel, array_column($blocks[$i]['categories'], 'label'), true)) {
                        $blocks[$i]['categories'][] = ['label' => $catLabel];
                    }

                    $blocks[$i]['items'][] = [
                        'label' => $r['dragdrop_item_label'] ?? '',
                        'description' => $r['dragdrop_item_description'] ?? '',
                        'category' => $catLabel,
                    ];
                    $blocks[$i]['duration_minutes'] = $r['duration_minutes'] ?? '';
                    $blocks[$i]['max_attempts'] = $r['max_attempts'] ?? '';
                    break;

                case 'arrange_steps':
                    $blocks[$i]['arrange_title'] = $r['title'] ?? '';
                    $blocks[$i]['arrange_category'] = $r['arrange_category'] ?? '';
                    $blocks[$i]['arrange_instructions'] = $r['instructions'] ?? '';
                    $blocks[$i]['steps'][] = $r['question'] ?? '';
                    $blocks[$i]['duration_minutes'] = $r['duration_minutes'] ?? '';
                    $blocks[$i]['max_attempts'] = $r['max_attempts'] ?? '';
                    break;

                case 'connect_pairs':
                    $blocks[$i]['connect_title'] = $r['title'] ?? '';
                    $blocks[$i]['connect_left_label'] = $r['connect_left_label'] ?? '';
                    $blocks[$i]['connect_right_label'] = $r['connect_right_label'] ?? '';
                    $blocks[$i]['connect_instructions'] = $r['instructions'] ?? '';
                    $blocks[$i]['pairs'][] = [
                        'left' => $r['connect_left_text'] ?? '',
                        'right' => $r['connect_right_text'] ?? '',
                    ];
                    $blocks[$i]['duration_minutes'] = $r['duration_minutes'] ?? '';
                    $blocks[$i]['max_attempts'] = $r['max_attempts'] ?? '';
                    break;
            }
        }

        return $blocks;
    }

    public function updateInteractiveModuleInfo(int $moduleId, ?int $teacherId, string $title, string $description): bool
    {
        if ($teacherId === null) {
            // super admin — any module
            $stmt = $this->db->prepare("
                UPDATE tbl_interactive_modules
                SET title = ?, description = ?
                WHERE id = ?
            ");
            $stmt->bind_param("ssi", $title, $description, $moduleId);
        } else {
            // teacher — only their own module
            $stmt = $this->db->prepare("
                UPDATE tbl_interactive_modules
                SET title = ?, description = ?
                WHERE id = ? AND teacher_id = ?
            ");
            $stmt->bind_param("ssii", $title, $description, $moduleId, $teacherId);
        }
        return $stmt->execute();
    }

    public function updateLessonInfo(int $lessonId, int $moduleId, string $title, string $topic, int $isVisible = 1): bool
    {
        $this->ensureLessonVisibilitySchema();
        $stmt = $this->db->prepare("
        UPDATE tbl_lessons
        SET title = ?, topic = ?, is_visible = ?
        WHERE id = ? AND interactive_module_id = ?
    ");
        $stmt->bind_param("ssiii", $title, $topic, $isVisible, $lessonId, $moduleId);
        return $stmt->execute();
    }

    // Plain insert (no title de-duplication like insertLesson())
    public function addLessonToModule(int $moduleId, string $title, string $topic, int $isVisible = 1): int
    {
        $this->ensureLessonVisibilitySchema();
        $content = '';
        $stmt = $this->db->prepare("
        INSERT INTO tbl_lessons (interactive_module_id, title, topic, content, is_visible)
        VALUES (?, ?, ?, ?, ?)
    ");
        $stmt->bind_param("isssi", $moduleId, $title, $topic, $content, $isVisible);
        $stmt->execute();
        return (int) $this->db->insert_id;
    }

    public function deleteLessonContents(int $lessonId): void
    {
        $stmt = $this->db->prepare("DELETE FROM tbl_interactive_contents WHERE lesson_id = ?");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
    }

    public function deleteLesson(int $lessonId, int $moduleId): void
    {
        $this->deleteLessonContents($lessonId);
        $stmt = $this->db->prepare("DELETE FROM tbl_lessons WHERE id = ? AND interactive_module_id = ?");
        $stmt->bind_param("ii", $lessonId, $moduleId);
        $stmt->execute();
    }

    public function getAssignedGradeLevelsForTeacher(int $teacherId): array
    {
        $stmt = $this->db->prepare("
            SELECT DISTINCT gl.id, gl.name
            FROM tbl_teacher_assignments ta
            JOIN tbl_grade_level gl ON gl.id = ta.grade_level_id
            WHERE ta.teacher_id = ?
              AND " . $this->visibleClassSql('ta.teacher_id', 'ta.subject_id', 'ta.section_id') . "
            ORDER BY gl.name ASC
        ");
        $stmt->bind_param("i", $teacherId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getAssignedSubjectsForTeacher(int $teacherId, int $gradeLevelId = 0): array
    {
        // One row per subject+section assignment — a subject taught in two
        // sections shows up as two cards, each carrying its own section_id,
        // so module_teacher.php can pass the exact section clicked.
        // Only classes switched ON in Admin > Subject Access are returned.
        $sql = "
            SELECT
                ta.subject_id,
                ta.grade_level_id,
                ta.section_id,
                s.subject_name,
                s.subject_description,
                s.subject_image,
                gl.name AS grade_name,
                sec.section_name
            FROM tbl_teacher_assignments ta
            JOIN tbl_subjects s     ON s.id   = ta.subject_id
            JOIN tbl_grade_level gl ON gl.id  = ta.grade_level_id
            JOIN tbl_sections sec   ON sec.id = ta.section_id
            WHERE ta.teacher_id = ?
              AND " . $this->visibleClassSql('ta.teacher_id', 'ta.subject_id', 'ta.section_id') . "
        ";
        $params = [$teacherId];
        $types = "i";

        if ($gradeLevelId > 0) {
            $sql .= " AND ta.grade_level_id = ?";
            $params[] = $gradeLevelId;
            $types .= "i";
        }

        $sql .= " ORDER BY gl.name ASC, s.subject_name ASC, sec.section_name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // ============================================================
// PASTE THESE METHODS INSIDE class Teacher { ... } in Teacher.php
// (put them at the bottom, just before the final closing brace)
// ============================================================

    // ============================================================
    // TEACHER NOTIFICATION BELL — used by components/teacher_notifications.php
    // ============================================================

    /**
     * Creates the small bits of database this feature needs, only if missing:
     *  - tbl_notification_seen : when each user last opened the bell
     *  - tbl_users.password_changed_at : NULL = still on the password they were given
     * Same table/column the student bell uses, so it is safe to run for both.
     */
    public function ensureNotificationSchema(): void
    {
        if (!empty($_SESSION['_tn_schema_ok2'])) {
            return;
        }
        try {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS tbl_notification_seen (
                    user_id INT NOT NULL PRIMARY KEY,
                    seen_at DATETIME NOT NULL
                )
            ");
            $this->db->query("
                CREATE TABLE IF NOT EXISTS tbl_notification_reads (
                    user_id  INT NOT NULL,
                    item_key VARCHAR(64) NOT NULL,
                    read_at  DATETIME NOT NULL,
                    PRIMARY KEY (user_id, item_key)
                )
            ");
            $col = $this->db->query("SHOW COLUMNS FROM tbl_users LIKE 'password_changed_at'");
            if ($col && $col->num_rows === 0) {
                $this->db->query("ALTER TABLE tbl_users ADD COLUMN password_changed_at DATETIME NULL DEFAULT NULL");
            }
            $_SESSION['_tn_schema_ok2'] = 1;
        } catch (\Throwable $e) {
            // If the DB user can't alter tables, create the tables/column manually.
        }
    }

    public function teacherNeedsPasswordChange(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }
        try {
            $stmt = $this->db->prepare("SELECT password_changed_at FROM tbl_users WHERE id = ? LIMIT 1");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            return $row && empty($row['password_changed_at']);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function getNotificationSeenAt(int $userId): ?string
    {
        try {
            $stmt = $this->db->prepare("SELECT seen_at FROM tbl_notification_seen WHERE user_id = ? LIMIT 1");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            return $row['seen_at'] ?? null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function markTeacherNotificationsSeen(int $userId): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO tbl_notification_seen (user_id, seen_at) VALUES (?, NOW())
            ON DUPLICATE KEY UPDATE seen_at = NOW()
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();

        // keep the old is_read flag in sync (used by the old bell in records.php)
        $this->markNotificationsRead($userId);
    }

    // keys of the notifications this teacher already clicked, e.g. "sub:12", "ml:3"
    public function getReadNotificationKeys(int $userId): array
    {
        try {
            $stmt = $this->db->prepare("SELECT item_key FROM tbl_notification_reads WHERE user_id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            return array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'item_key');
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function ensureDurationSchema(): void
    {
        if (!empty($_SESSION['_dur_schema_ok2'])) {
            return;
        }
        try {
            foreach (['duration_minutes', 'max_attempts'] as $colName) {
                $col = $this->db->query("SHOW COLUMNS FROM tbl_interactive_contents LIKE '$colName'");
                if ($col && $col->num_rows === 0) {
                    $this->db->query("ALTER TABLE tbl_interactive_contents ADD COLUMN $colName INT NULL DEFAULT NULL");
                }
            }
            $_SESSION['_dur_schema_ok2'] = 1;
        } catch (\Throwable $e) {
        }
    }

    public function markNotificationRead(int $userId, string $key): void
    {
        $stmt = $this->db->prepare("
        INSERT INTO tbl_notification_reads (user_id, item_key, read_at) VALUES (?, ?, NOW())
        ON DUPLICATE KEY UPDATE read_at = NOW()
    ");
        $stmt->bind_param("is", $userId, $key);
        $stmt->execute();
    }

    /**
     * Everything for the teacher's bell, newest first:
     *  - masterlist imports for their grade + section (last 30 days)
     *  - new student submissions not graded yet (last 14 days)
     */
    public function getTeacherBellNotifications(int $teacherId, int $userId, int $limit = 15): array
    {
        $this->ensureReturnSchema();
        if ($teacherId <= 0 || $userId <= 0) {
            return [];
        }
        $items = [];
        $masterItems = [];

        // Masterlist imports
        $stmt = $this->db->prepare("
            SELECT n.id, n.title, n.message, n.grade_level_id, n.section_id, n.created_at,
                   sec.section_name, gl.name AS grade_name,
                   (SELECT ta.subject_id FROM tbl_teacher_assignments ta
                    WHERE ta.teacher_id = ? AND ta.grade_level_id = n.grade_level_id
                      AND ta.section_id = n.section_id LIMIT 1) AS subject_id
            FROM tbl_notifications n
            LEFT JOIN tbl_sections sec ON sec.id = n.section_id
            LEFT JOIN tbl_grade_level gl ON gl.id = n.grade_level_id
            WHERE n.recipient_id = ? AND n.type = 'masterlist_import'
            ORDER BY n.created_at DESC
            LIMIT 20
        ");
        $stmt->bind_param("ii", $teacherId, $userId);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            $link = '/learning_management/public/?url=modules_teacher';
            if (!empty($r['subject_id'])) {
                $link = '/learning_management/public/?url=teacher_class&id=' . (int) $r['subject_id']
                    . '&grade_id=' . (int) $r['grade_level_id']
                    . '&section_id=' . (int) $r['section_id'] . '#people';
            }
            $items[] = [
                'key' => 'ml:' . (int) $r['id'],
                'kind' => 'masterlist',
                'title' => $r['title'],
                'text' => $r['message'],
                'subject' => trim(($r['grade_name'] ?? '') . ' - ' . ($r['section_name'] ?? ''), ' -'),
                'date' => $r['created_at'],
                'link' => $link,
                'download' => '/learning_management/public/?url=download_masterlist_csv&grade_level_id=' . (int) $r['grade_level_id'] . '&section_id=' . (int) $r['section_id'],
            ];
        }

        // Student password reset requests (still pending only).

        // New submissions: ungraded work + every quiz/exam (those are auto-graded)
        $stmt = $this->db->prepare("
            SELECT asub.id, asub.assignment_id, asub.submitted_at, asub.points_earned,
                   a.title, a.task, a.type, a.points, a.subject_id,
                   s.subject_name, u.name AS student_name,
                   st.grade_level_id, st.section_id
            FROM tbl_assignment_submissions asub
            JOIN tbl_assignments a ON a.id = asub.assignment_id
            JOIN tbl_subjects s    ON s.id = a.subject_id
            JOIN tbl_students st   ON st.id = asub.student_id
            JOIN tbl_users u       ON u.id = st.user_id
            WHERE a.teacher_id = ?
              AND (asub.points_earned IS NULL OR LOWER(a.type) IN ('quiz', 'exam'))
              AND asub.returned_at IS NULL
              AND asub.submitted_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
        ");
        $stmt->bind_param("i", $teacherId);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            $what = !empty($r['title']) ? $r['title'] : $r['task'];
            $type = strtolower((string) $r['type']);
            $isQuiz = in_array($type, ['quiz', 'exam'], true);

            if ($isQuiz) {
                // show the score so the teacher sees the result right away
                if ($r['points_earned'] !== null && $r['points_earned'] !== '') {
                    $what .= ' · Score: ' . (int) $r['points_earned'] . '/' . (int) $r['points'];
                }
                $items[] = [
                    'key' => 'sub:' . (int) $r['id'],
                    'kind' => 'quiz',
                    'title' => $r['student_name'] . ' submitted ' . ($type === 'exam' ? 'an exam' : 'a quiz'),
                    'text' => $what,
                    'subject' => $r['subject_name'],
                    'date' => $r['submitted_at'],
                    // opens the quiz results page for that assignment
                    'link' => '/learning_management/public/?url=student_works'
                        . '&assignment_id=' . (int) $r['assignment_id']
                        . '&subject_id=' . (int) $r['subject_id']
                        . '&grade_id=' . (int) $r['grade_level_id']
                        . '&section_id=' . (int) $r['section_id'],
                ];
            } else {
                $items[] = [
                    'key' => 'sub:' . (int) $r['id'],
                    'kind' => 'submission',
                    'title' => $r['student_name'] . ' submitted an assignment',
                    'text' => $what,
                    'subject' => $r['subject_name'],
                    'date' => $r['submitted_at'],
                    // opens the submissions page for that assignment
                    'link' => '/learning_management/public/?url=student_works'
                        . '&assignment_id=' . (int) $r['assignment_id']
                        . '&subject_id=' . (int) $r['subject_id']
                        . '&grade_id=' . (int) $r['grade_level_id']
                        . '&section_id=' . (int) $r['section_id'],
                ];
            }
        }

        // submissions are capped; masterlist items always stay
        usort($items, fn($a, $b) => strtotime($b['date']) <=> strtotime($a['date']));
        $items = array_slice($items, 0, $limit);

        $all = array_merge($masterItems, $items);
        usort($all, fn($a, $b) => strtotime($b['date']) <=> strtotime($a['date']));
        return $all;
    }

    // Every enrolled student of the class, with their submission if they have one.
    public function getSubmissionRoster($assignmentId, $subjectId, $sectionId)
    {
        $this->ensureReturnSchema();
        $sql = "
        SELECT DISTINCT
            st.id AS student_id,
            u.name AS student_name,
            asub.id, asub.file_path, asub.submitted_at, asub.status,
            asub.points_earned, asub.feedback, asub.returned_at,
            COALESCE(NULLIF(ml.last_name, ''), SUBSTRING_INDEX(u.name, ' ', -1)) AS sort_last,
            COALESCE(NULLIF(ml.first_name, ''), u.name) AS sort_first
        FROM tbl_student_enrollments se
        JOIN tbl_students st ON st.id = se.student_id
        JOIN tbl_users u     ON u.id  = st.user_id
        LEFT JOIN tbl_master_lrn ml ON ml.id = st.master_lrn_id
        LEFT JOIN tbl_assignment_submissions asub
               ON asub.assignment_id = ? AND asub.student_id = st.id
        WHERE se.subject_id = ?
    ";
        $params = [$assignmentId, $subjectId];
        $types = "ii";
        if ($sectionId > 0) {
            $sql .= " AND se.section_id = ?";
            $params[] = $sectionId;
            $types .= "i";
        }
        $sql .= " ORDER BY sort_last ASC, sort_first ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Grade a student by student id. Updates the submission if there is one,
// otherwise creates it (no file), so students who never turned in can be graded.
    public function saveGradeByStudent($assignmentId, $studentId, $pointsEarned, $feedback)
    {
        $chk = $this->db->prepare("
        SELECT id FROM tbl_assignment_submissions
        WHERE assignment_id = ? AND student_id = ? LIMIT 1
    ");
        $chk->bind_param("ii", $assignmentId, $studentId);
        $chk->execute();
        $row = $chk->get_result()->fetch_assoc();

        if ($row) {
            $this->saveGrade((int) $row['id'], $pointsEarned, $feedback);
            return (int) $row['id'];
        }

        $ins = $this->db->prepare("
        INSERT INTO tbl_assignment_submissions
            (assignment_id, student_id, file_path, message, submitted_at, status,
             points_earned, feedback, graded_at)
        VALUES (?, ?, NULL, '', NOW(), 'submitted', ?, ?, NOW())
    ");
        $ins->bind_param("iiis", $assignmentId, $studentId, $pointsEarned, $feedback);
        $ins->execute();
        return (int) $this->db->insert_id;
    }

    /**
     * Change the logged-in teacher's password.
     * Returns ['success' => bool, 'message' => string]
     */
    public function changeTeacherPassword(int $userId, string $current, string $new, string $confirm): array
    {
        if ($userId <= 0) {
            return ['success' => false, 'message' => 'Please log in again.'];
        }
        if ($current === '' || $new === '' || $confirm === '') {
            return ['success' => false, 'message' => 'Please fill in all the boxes.'];
        }
        if (strlen($new) < 8) {
            return ['success' => false, 'message' => 'Your new password needs at least 8 characters.'];
        }
        if ($new !== $confirm) {
            return ['success' => false, 'message' => 'The new passwords do not match.'];
        }

        $stmt = $this->db->prepare("SELECT password FROM tbl_users WHERE id = ? AND role = 'teacher' LIMIT 1");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row || !password_verify($current, $row['password'])) {
            return ['success' => false, 'message' => 'Your current password is wrong.'];
        }
        if (password_verify($new, $row['password'])) {
            return ['success' => false, 'message' => 'Please choose a password different from your current one.'];
        }

        $hash = password_hash($new, PASSWORD_DEFAULT);
        $upd = $this->db->prepare("UPDATE tbl_users SET password = ?, password_changed_at = NOW() WHERE id = ?");
        $upd->bind_param("si", $hash, $userId);
        $upd->execute();

        return ['success' => true, 'message' => 'Your password has been changed.'];
    }
}