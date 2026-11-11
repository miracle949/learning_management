<?php

require_once "../core/Model.php";

class SuperAdmin extends Model
{
    public const ROLE_PERMISSIONS = [
        'admin' => [
            'manage_student_accounts' => [
                'label' => 'Manage student accounts',
                'description' => 'Create, edit, and deactivate student records',
                'default' => true,
            ],
            'manage_teacher_accounts' => [
                'label' => 'Manage teacher accounts',
                'description' => 'Create, edit, and deactivate teacher records',
                'default' => true,
            ],
            'import_masterlist_csv' => [
                'label' => 'Import masterlist via CSV',
                'description' => 'Bulk-upload student records',
                'default' => true,
            ],
            'manage_academic_structure' => [
                'label' => 'Manage academic structure',
                'description' => 'School year, grade levels, sections',
                'default' => false,
            ],
            'manage_admin_accounts' => [
                'label' => 'Manage other admin accounts',
                'description' => 'Grant or revoke console access',
                'default' => false,
            ],
            'view_audit_log' => [
                'label' => 'View audit log',
                'description' => 'Security and activity history',
                'default' => false,
            ],
        ],
        'teacher' => [
            'manage_own_classes' => [
                'label' => 'Manage own classes',
                'description' => 'View and organize assigned subjects and sections',
                'default' => true,
            ],
            'create_lessons_activities' => [
                'label' => 'Create lessons & activities',
                'description' => 'Build modules, quizzes, and activities',
                'default' => true,
            ],
            'grade_student_work' => [
                'label' => 'Grade student work',
                'description' => 'Score quizzes, activities, and submissions',
                'default' => true,
            ],
            'post_announcements' => [
                'label' => 'Post announcements',
                'description' => 'Send updates to enrolled students',
                'default' => true,
            ],
            'view_class_reports' => [
                'label' => 'View class reports',
                'description' => 'Performance and completion reports for own classes',
                'default' => false,
            ],
        ],
        'student' => [
            'view_grades_progress' => [
                'label' => 'View grades & progress',
                'description' => 'See scores, completion, and feedback',
                'default' => true,
            ],
            'submit_assignments' => [
                'label' => 'Submit assignments & activities',
                'description' => 'Upload or answer graded work',
                'default' => true,
            ],
            'message_teachers' => [
                'label' => 'Message teachers',
                'description' => 'Send questions directly to subject teachers',
                'default' => true,
            ],
            'view_announcements' => [
                'label' => 'View announcements',
                'description' => 'See updates posted by teachers',
                'default' => true,
            ],
        ],
    ];

    public function getAcademicYears(): array
    {
        try {
            $res = $this->db->query("SELECT * FROM tbl_academic_years ORDER BY start_date DESC");
            return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        } catch (\mysqli_sql_exception $e) {
            return [];
        }
    }

    public function getCurrentAcademicYear(): ?array
    {
        try {
            $res = $this->db->query("SELECT * FROM tbl_academic_years WHERE is_current = 1 ORDER BY start_date DESC LIMIT 1");
            return $res ? ($res->fetch_assoc() ?: null) : null;
        } catch (\mysqli_sql_exception $e) {
            return null;
        }
    }

    // Returns ['success' => bool, 'id' => int, 'error' => string]
    public function addAcademicYear(string $start, string $end): array
    {
        $s = \DateTime::createFromFormat('Y-m-d', $start);
        $e = \DateTime::createFromFormat('Y-m-d', $end);
        if (!$s || !$e || $s->format('Y-m-d') !== $start || $e->format('Y-m-d') !== $end) {
            return ['success' => false, 'error' => 'Please enter a valid start and end date.'];
        }
        if ($e <= $s) {
            return ['success' => false, 'error' => 'The end date must be after the start date.'];
        }
        if ((int) $e->format('Y') !== (int) $s->format('Y') + 1) {
            return ['success' => false, 'error' => 'A school year should run across two years, e.g. June 2026 to May 2027.'];
        }

        $label = $s->format('Y') . '-' . $e->format('Y');

        // no duplicate label and no overlapping dates (a student must belong to exactly one year)
        $chk = $this->db->prepare("
        SELECT label FROM tbl_academic_years
        WHERE label = ? OR (start_date <= ? AND end_date >= ?)
        LIMIT 1
    ");
        $chk->bind_param("sss", $label, $end, $start);
        $chk->execute();
        if ($chk->get_result()->fetch_assoc()) {
            return ['success' => false, 'error' => "SY {$label} already exists or overlaps another school year."];
        }

        $stmt = $this->db->prepare("
        INSERT INTO tbl_academic_years (label, start_date, end_date, is_current)
        VALUES (?, ?, ?, 0)
    ");
        $stmt->bind_param("sss", $label, $start, $end);
        $stmt->execute();

        return ['success' => true, 'id' => (int) $this->db->insert_id];
    }

    public function setCurrentAcademicYear(int $id): bool
    {
        $this->db->begin_transaction();
        try {
            $chk = $this->db->prepare("SELECT id FROM tbl_academic_years WHERE id = ? LIMIT 1");
            $chk->bind_param("i", $id);
            $chk->execute();
            if (!$chk->get_result()->fetch_assoc()) {
                $this->db->rollback();
                return false;
            }

            $this->db->query("UPDATE tbl_academic_years SET is_current = 0");
            $stmt = $this->db->prepare("UPDATE tbl_academic_years SET is_current = 1 WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollback();
            return false;
        }
    }

    public function countStudentsEnrolledBetween(string $start, string $end): int
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(DISTINCT student_id) AS total
        FROM tbl_student_enrollments
        WHERE enrolled_at BETWEEN ? AND ?
    ");
        $stmt->bind_param("ss", $start, $end);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function getRolePermissions(string $role): array
    {
        $definitions = self::ROLE_PERMISSIONS[$role] ?? [];
        $permissions = [];
        foreach ($definitions as $key => $def) {
            $permissions[$key] = $def['default'];
        }

        $stmt = $this->db->prepare("SELECT permission_key, allowed FROM tbl_role_permissions WHERE role = ?");
        $stmt->bind_param("s", $role);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as $row) {
            if (isset($permissions[$row['permission_key']])) {
                $permissions[$row['permission_key']] = (bool) $row['allowed'];
            }
        }
        return $permissions;
    }

    public function setRolePermission(string $role, string $permissionKey, bool $allowed): bool
    {
        if (!isset(self::ROLE_PERMISSIONS[$role][$permissionKey])) {
            return false;
        }
        $stmt = $this->db->prepare("
        INSERT INTO tbl_role_permissions (role, permission_key, allowed, updated_at)
        VALUES (?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE allowed = VALUES(allowed), updated_at = NOW()
    ");
        $allowedInt = $allowed ? 1 : 0;
        $stmt->bind_param("ssi", $role, $permissionKey, $allowedInt);
        return $stmt->execute();
    }

    public function roleHasPermission(string $role, string $permissionKey): bool
    {
        if (!isset(self::ROLE_PERMISSIONS[$role][$permissionKey])) {
            return false;
        }
        $stmt = $this->db->prepare("SELECT allowed FROM tbl_role_permissions WHERE role = ? AND permission_key = ? LIMIT 1");
        $stmt->bind_param("ss", $role, $permissionKey);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? (bool) $row['allowed'] : self::ROLE_PERMISSIONS[$role][$permissionKey]['default'];
    }

    private function timeAgo($datetime)
    {
        if (!$datetime)
            return 'just now';

        $now = new DateTime('now', new DateTimeZone('Asia/Manila'));
        $ago = new DateTime($datetime, new DateTimeZone('Asia/Manila'));
        $diff = $now->getTimestamp() - $ago->getTimestamp();

        if ($diff < 0)
            $diff = 0;
        if ($diff < 60)
            return $diff . 's ago';
        if ($diff < 3600)
            return floor($diff / 60) . 'm ago';
        if ($diff < 86400)
            return floor($diff / 3600) . 'h ago';
        if ($diff < 604800)
            return floor($diff / 86400) . 'd ago';
        return $ago->format('M j, Y');
    }

    // ============================================================
    // SUBJECTS
    // ============================================================
    public function getAllSubjects()
    {
        $result = $this->db->query("
        SELECT s.id, s.subject_name, s.subject_description, s.subject_code,
               s.subject_image, s.grade_level_id,
               gl.name AS grade_name
        FROM tbl_subjects s
        LEFT JOIN tbl_grade_level gl ON gl.id = s.grade_level_id
        ORDER BY gl.name ASC, s.subject_name ASC
    ");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getSubjectsByGradeLevel($gradeLevelId)
    {
        $stmt = $this->db->prepare("
        SELECT s.id, s.subject_name, s.subject_description, s.subject_code,
               s.subject_image, s.grade_level_id,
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

    public function getSubjectById($id)
    {
        $stmt = $this->db->prepare("
        SELECT s.id, s.subject_name, s.subject_description, s.subject_code,
               s.subject_image, s.grade_level_id,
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

    // ============================================================
    // SUBJECT CARDS for activities.php — one card per subject +
    // section (like the teacher's modules_teacher.php). Sections come
    // from tbl_teacher_assignments, so only real classes show up.
    // A subject with no assigned section still shows once
    // (section_id / section_name = NULL).
    // ============================================================
    public function getSubjectsWithSections($gradeLevelId = 0)
    {
        $sql = "
        SELECT s.id, s.subject_name, s.subject_description, s.subject_code,
               s.subject_image, s.grade_level_id,
               gl.name AS grade_name,
               sec.id AS section_id, sec.section_name
        FROM tbl_subjects s
        LEFT JOIN tbl_grade_level gl ON gl.id = s.grade_level_id
        LEFT JOIN (
            SELECT DISTINCT subject_id, section_id FROM tbl_teacher_assignments
        ) ta ON ta.subject_id = s.id
        LEFT JOIN tbl_sections sec ON sec.id = ta.section_id
    ";
        if ($gradeLevelId) {
            $sql .= " WHERE s.grade_level_id = ?";
        }
        $sql .= " ORDER BY gl.name ASC, s.subject_name ASC, sec.section_name ASC";

        $stmt = $this->db->prepare($sql);
        if ($gradeLevelId) {
            $stmt->bind_param("i", $gradeLevelId);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // ============================================================
    // GRADE LEVELS
    // ============================================================
    public function getAllGradeLevels()
    {
        $result = $this->db->query("SELECT id, name FROM tbl_grade_level ORDER BY name ASC");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // ============================================================
    // INTERACTIVE MODULES (moved from Teacher.php)
    // ============================================================
    public function countInteractiveModules($subjectId)
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) AS total FROM tbl_interactive_modules WHERE subject_id = ?
        ");
        $stmt->bind_param("i", $subjectId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function getInteractiveModuleByTitle($subjectId, $title)
    {
        $stmt = $this->db->prepare("
            SELECT id FROM tbl_interactive_modules
            WHERE subject_id = ? AND title = ? LIMIT 1
        ");
        $stmt->bind_param("is", $subjectId, $title);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? $row['id'] : null;
    }

    public function insertInteractiveModule($subjectId, $title, $description, $sortOrder = 0, $createdBy = null)
    {
        $existingId = $this->getInteractiveModuleByTitle($subjectId, $title);
        if ($existingId)
            return ['id' => $existingId, 'existed' => true];

        $teacherId = null;

        $stmt = $this->db->prepare("
        INSERT INTO tbl_interactive_modules (subject_id, teacher_id, title, description, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
        $stmt->bind_param("iiss", $subjectId, $teacherId, $title, $description);
        $stmt->execute();
        return ['id' => $this->db->insert_id, 'existed' => false];
    }

    // ============================================================
    // LESSONS (moved from Teacher.php)
    // ============================================================
    public function countLessons($interactiveModuleId)
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) AS total FROM tbl_lessons WHERE interactive_module_id = ?
        ");
        $stmt->bind_param("i", $interactiveModuleId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function getLessonByTitle($interactiveModuleId, $title)
    {
        $stmt = $this->db->prepare("
            SELECT id FROM tbl_lessons
            WHERE interactive_module_id = ? AND title = ? LIMIT 1
        ");
        $stmt->bind_param("is", $interactiveModuleId, $title);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? $row['id'] : null;
    }

    public function insertLesson($interactiveModuleId, $title, $topic)
    {
        $existingId = $this->getLessonByTitle($interactiveModuleId, $title);
        if ($existingId)
            return ['id' => $existingId, 'existed' => true];

        $stmt = $this->db->prepare("
        INSERT INTO tbl_lessons (interactive_module_id, title, topic)
        VALUES (?, ?, ?)
    ");
        $stmt->bind_param("iss", $interactiveModuleId, $title, $topic);
        $stmt->execute();
        return ['id' => $this->db->insert_id, 'existed' => false];
    }

    // ============================================================
// LESSON CONTENT — replaces the old per-block 'text' rows in
// tbl_interactive_contents. All text blocks for a lesson are
// concatenated (in block order) and stored on the lesson itself.
// ============================================================
    public function updateLessonContent($lessonId, $content)
    {
        $stmt = $this->db->prepare("UPDATE tbl_lessons SET content = ? WHERE id = ?");
        $stmt->bind_param("si", $content, $lessonId);
        $stmt->execute();
    }

    // ============================================================
    // INTERACTIVE CONTENTS (moved from Teacher.php)
    // ------------------------------------------------------------
    // FIX (see notes below the class): the bind_param() type string
    // previously had 3 'i's in a row ("...iii...") instead of 2,
    // which shifted $cardFront (a string) into an integer slot —
    // silently corrupting/zeroing flashcard front text on every
    // insert. Also added explicit prepare()/execute() error checks
    // so a schema mismatch throws instead of failing silently and
    // still reporting "save_success" back to the admin.
    // ============================================================
    public function insertInteractiveContent($lessonId, $type, $data = [])
    {
        $title = $data['title'] ?? null;
        $body = $data['body'] ?? null;
        $keyIdea = $data['key_idea'] ?? null;
        $instructions = $data['instructions'] ?? null;
        $question = $data['question'] ?? null;
        $questionType = $data['question_type'] ?? null;
        $choiceA = $data['choice_a'] ?? null;
        $choiceB = $data['choice_b'] ?? null;
        $choiceC = $data['choice_c'] ?? null;
        $choiceD = $data['choice_d'] ?? null;
        $correctAns = $data['correct_ans'] ?? null;
        $modelAnswer = $data['model_answer'] ?? null;
        $passingScore = $data['passing_score'] ?? null;
        $totalPoints = $data['total_points'] ?? null;
        $cardFront = $data['card_front'] ?? null;
        $cardBack = $data['card_back'] ?? null;
        $cardType = $data['card_type'] ?? null;
        $filePath = $data['file_path'] ?? null;
        $fileName = $data['file_name'] ?? null;
        $fileType = $data['file_type'] ?? null;

        $stmt = $this->db->prepare("
        INSERT INTO tbl_interactive_contents (
            lesson_id, type, title, body, key_idea, instructions,
            question, question_type,
            choice_a, choice_b, choice_c, choice_d,
            correct_ans, model_answer,
            passing_score, total_points,
            card_front, card_back, card_type,
            file_path, file_name, file_type,
            created_at
        ) VALUES (
            ?, ?, ?, ?, ?, ?,
            ?, ?,
            ?, ?, ?, ?,
            ?, ?,
            ?, ?,
            ?, ?, ?,
            ?, ?, ?,
            NOW()
        )
    ");

        if (!$stmt) {
            throw new \RuntimeException(
                'insertInteractiveContent: prepare() failed — ' . $this->db->error
            );
        }

        // lessonId(i), type(s), title(s), body(s), key_idea(s), instructions(s),
        // question(s), question_type(s), choice_a(s), choice_b(s),
        // choice_c(s), choice_d(s), correct_ans(s), model_answer(s)
        //   -> 1 i + 13 s
        // passing_score(i), total_points(i)              -> 2 i
        // card_front(s), card_back(s), card_type(s),
        // file_path(s), file_name(s), file_type(s)        -> 6 s
        // Total: 22 params: "i" + "s"x13 + "i"x2 + "s"x6
        $stmt->bind_param(
            "isssssssssssssiissssss",
            $lessonId,
            $type,
            $title,
            $body,
            $keyIdea,
            $instructions,
            $question,
            $questionType,
            $choiceA,
            $choiceB,
            $choiceC,
            $choiceD,
            $correctAns,
            $modelAnswer,
            $passingScore,
            $totalPoints,
            $cardFront,
            $cardBack,
            $cardType,
            $filePath,
            $fileName,
            $fileType
        );

        if (!$stmt->execute()) {
            throw new \RuntimeException(
                'insertInteractiveContent: execute() failed — ' . $stmt->error
            );
        }

        return $this->db->insert_id;
    }

    public function createSubject($name, $code, $description, $gradeLevelId, $imagePath = null)
    {
        $stmt = $this->db->prepare("
        INSERT INTO tbl_subjects (subject_name, subject_code, subject_description, grade_level_id, subject_image)
        VALUES (?, ?, ?, ?, ?)
    ");
        $stmt->bind_param("sssis", $name, $code, $description, $gradeLevelId, $imagePath);
        $stmt->execute();
        return $this->db->insert_id;
    }

    public function updateSubject($id, $name, $code, $description, $gradeLevelId, $imagePath = null)
    {
        if ($imagePath) {
            $stmt = $this->db->prepare("
            UPDATE tbl_subjects
            SET subject_name = ?, subject_code = ?, subject_description = ?,
                grade_level_id = ?, subject_image = ?
            WHERE id = ?
        ");
            $stmt->bind_param("sssisi", $name, $code, $description, $gradeLevelId, $imagePath, $id);
        } else {
            $stmt = $this->db->prepare("
            UPDATE tbl_subjects
            SET subject_name = ?, subject_code = ?, subject_description = ?,
                grade_level_id = ?
            WHERE id = ?
        ");
            $stmt->bind_param("sssii", $name, $code, $description, $gradeLevelId, $id);
        }
        $stmt->execute();
    }

    public function getTotalStudents()
    {
        $result = $this->db->query("SELECT COUNT(*) AS total FROM tbl_students s JOIN tbl_users u ON s.user_id = u.id WHERE u.role = 'student'");
        return (int) $result->fetch_assoc()['total'];
    }

    public function getTotalTeachers()
    {
        $result = $this->db->query("SELECT COUNT(*) AS total FROM tbl_teachers t JOIN tbl_users u ON t.user_id = u.id WHERE u.role = 'teacher'");
        return (int) $result->fetch_assoc()['total'];
    }

    public function getTotalSubjects()
    {
        $result = $this->db->query("SELECT COUNT(*) AS total FROM tbl_subjects");
        return (int) $result->fetch_assoc()['total'];
    }

    public function getTotalSections()
    {
        $result = $this->db->query("SELECT COUNT(*) AS total FROM tbl_sections");
        return (int) $result->fetch_assoc()['total'];
    }

    // ============================================================
    // ADMIN ACCOUNTS
    // ------------------------------------------------------------
    // ASSUMPTION: sub-admins (distinct from the logged-in Super Admin)
    // are stored in tbl_users with role = 'admin'. If your app tracks
    // admins in a separate tbl_admins table instead, swap the query
    // below to count from that table.
    // ============================================================
    public function getTotalAdmins()
    {
        $result = @$this->db->query("
            SELECT COUNT(*) AS total FROM tbl_users WHERE role = 'admin'
        ");
        return $result ? (int) $result->fetch_assoc()['total'] : 0;
    }

    // ============================================================
    // STRANDS
    // ------------------------------------------------------------
    // ASSUMPTION: strand (STEM, ABM, HUMSS, GAS, TVL, etc.) is stored
    // as a `strand` column on tbl_sections. If you instead have a
    // dedicated tbl_strands table, point these two methods at it —
    // they're written defensively (the @ + null check) so a missing
    // column/table returns an empty result instead of a fatal error.
    // ============================================================
    public function getStrandsOffered()
    {
        $result = @$this->db->query("
            SELECT DISTINCT strand
            FROM tbl_sections
            WHERE strand IS NOT NULL AND strand <> ''
            ORDER BY strand ASC
        ");
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getEnrollmentByStrand()
    {
        $result = @$this->db->query("
            SELECT sec.strand AS strand, COUNT(se.student_id) AS total
            FROM tbl_student_enrollments se
            JOIN tbl_sections sec ON sec.id = se.section_id
            WHERE sec.strand IS NOT NULL AND sec.strand <> ''
            GROUP BY sec.strand
            ORDER BY sec.strand ASC
        ");
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    // ============================================================
    // BACKUPS
    // ------------------------------------------------------------
    // ASSUMPTION: whatever job runs your backups writes a row to
    // tbl_system_backups(created_at, status, type, size_mb) each time
    // it runs. Point this at your real backup log table/columns, or
    // create that table if backups aren't logged anywhere yet.
    // ============================================================
    public function getLastBackup()
    {
        try {
            $result = $this->db->query("
            SELECT created_at, status, type, size_mb
            FROM tbl_system_backups
            ORDER BY created_at DESC
            LIMIT 1
        ");
            return $result ? $result->fetch_assoc() : null;
        } catch (\mysqli_sql_exception $e) {
            // Table doesn't exist yet — no backups logged. Fail gracefully.
            return null;
        }
    }

    // ============================================================
    // ACTIVE SESSIONS
    // ------------------------------------------------------------
    // ASSUMPTION: tbl_users has a `last_activity` DATETIME column
    // that gets touched on every authenticated request (e.g. in your
    // auth middleware). "Active" = activity within $minutesThreshold
    // minutes. If you track sessions in a separate table instead,
    // swap the query to read from there.
    // ============================================================
    public function getActiveSessionsSummary($minutesThreshold = 5)
    {
        $summary = ['total' => 0, 'student' => 0, 'teacher' => 0, 'admin' => 0, 'superadmin' => 0];

        try {
            $result = $this->db->query("
            SELECT role, COUNT(*) AS total
            FROM tbl_users
            WHERE last_activity IS NOT NULL
              AND last_activity >= DATE_SUB(NOW(), INTERVAL {$minutesThreshold} MINUTE)
            GROUP BY role
        ");

            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $role = $row['role'];
                    if (!isset($summary[$role])) {
                        $summary[$role] = 0;
                    }
                    $summary[$role] = (int) $row['total'];
                    $summary['total'] += (int) $row['total'];
                }
            }
        } catch (\mysqli_sql_exception $e) {
            // last_activity column doesn't exist yet — return zeroed summary
        }

        return $summary;
    }

    // ============================================================
    // SYSTEM ALERTS (Dashboard "Alerts That Need Attention")
    // ------------------------------------------------------------
    // Built from real, already-available signals (pending approvals)
    // plus two optional signals (failed backups, repeated failed
    // logins) that only fire if those tables exist — safe to leave
    // in even if you haven't built backup/login-attempt logging yet.
    // ============================================================
    public function getSystemAlerts($pendingApprovalsCount = 0)
    {
        $alerts = [];

        if ($pendingApprovalsCount > 0) {
            $alerts[] = [
                'severity' => 'warn',
                'title' => $pendingApprovalsCount . ' student' . ($pendingApprovalsCount === 1 ? '' : 's') . ' awaiting approval',
                'detail' => 'New enrollments are waiting for a super admin to approve.',
                'link' => '/learning_management/public/?url=super_admin_student_users',
                'action' => 'Review',
            ];
        }

        $lastBackup = $this->getLastBackup();
        if ($lastBackup && strtolower($lastBackup['status'] ?? '') === 'failed') {
            $alerts[] = [
                'severity' => 'err',
                'title' => 'Automated backup failed',
                'detail' => 'Last run on ' . date('M j, Y g:i A', strtotime($lastBackup['created_at'])) . ' did not complete.',
                'link' => '#',
                'action' => 'Retry',
            ];
        }

        // ASSUMPTION: failed login attempts are logged to
        // tbl_login_attempts(user_email, success, created_at).
        // This block silently no-ops if that table doesn't exist.
        $failedLogins = null;
        try {
            $failedLogins = $this->db->query("
        SELECT user_email, COUNT(*) AS attempts, MAX(created_at) AS last_attempt
        FROM tbl_login_attempts
        WHERE success = 0 AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
        GROUP BY user_email
        HAVING attempts >= 3
    ");
        } catch (\mysqli_sql_exception $e) {
            // tbl_login_attempts doesn't exist yet — skip this alert type
        }

        if ($failedLogins) {
            while ($row = $failedLogins->fetch_assoc()) {
                $alerts[] = [
                    'severity' => 'err',
                    'title' => 'Repeated failed logins',
                    'detail' => $row['attempts'] . ' failed attempts for ' . $row['user_email']
                        . ' (last at ' . date('g:i A', strtotime($row['last_attempt'])) . ')',
                    'link' => '#',
                    'action' => 'Review',
                ];
            }
        }

        return $alerts;
    }

    public function getRecentEnrollments($limit = 5)
    {
        $stmt = $this->db->prepare("
        SELECT u.name, s.subject_name, sec.section_name,
               gl.name AS grade_level, se.enrolled_at
        FROM tbl_student_enrollments se
        JOIN tbl_students st ON st.id = se.student_id
        JOIN tbl_users u ON u.id = st.user_id
        JOIN tbl_subjects s ON s.id = se.subject_id
        JOIN tbl_sections sec ON sec.id = se.section_id
        JOIN tbl_grade_level gl ON gl.id = sec.grade_level_id
        ORDER BY se.enrolled_at DESC LIMIT ?
    ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getRecentAnnouncements($limit = 5)
    {
        $stmt = $this->db->prepare("
            SELECT n.title, n.message, n.created_at,
                   s.subject_name, u.name AS teacher_name
            FROM tbl_notifications n
            JOIN tbl_subjects s ON s.id = n.subject_id
            JOIN tbl_users u ON u.id = n.sender_id
            WHERE n.type = 'announcement'
            ORDER BY n.created_at DESC LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getTeacherWorkload()
    {
        $result = $this->db->query("
            SELECT u.name AS teacher_name,
                   COUNT(DISTINCT ta.subject_id) AS class_count
            FROM tbl_teachers t
            JOIN tbl_users u ON t.user_id = u.id
            LEFT JOIN tbl_teacher_assignments ta ON ta.teacher_id = t.id
            WHERE u.role = 'teacher'
            GROUP BY t.id, u.name
            ORDER BY class_count DESC
            LIMIT 5
        ");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function getEnrollmentByGrade()
    {
        $result = $this->db->query("
            SELECT gl.name AS grade_level, COUNT(se.student_id) AS total
            FROM tbl_student_enrollments se
            JOIN tbl_sections sec ON sec.id = se.section_id
            JOIN tbl_grade_level gl ON gl.id = sec.grade_level_id
            GROUP BY gl.id, gl.name
            ORDER BY gl.name ASC
        ");
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // ============================================================
    // ACTIVITY LOGS — pulls from existing tables, no new table needed
    // ------------------------------------------------------------
    // Each source below is its own try/catch'd query (instead of one
    // giant UNION ALL) so that a missing table/column in any single
    // source (e.g. tbl_quiz_results not having the exact column name
    // assumed here) just drops that source's entries instead of
    // fataling the whole dashboard. If quiz entries stop appearing,
    // check getQuizActivityLogs() below against your actual
    // tbl_quiz_results columns.
    // ============================================================
    public function getActivityLogs($limit = 15)
    {
        // Pull a generous batch from every source, then merge/sort/slice.
        $fetchLimit = max($limit * 4, 50);

        $logs = [];
        $logs = array_merge($logs, $this->getModuleCreatedActivityLogs($fetchLimit));
        $logs = array_merge($logs, $this->getBulkEnrollmentActivityLogs($fetchLimit));
        $logs = array_merge($logs, $this->getAssignmentSubmittedActivityLogs($fetchLimit));
        $logs = array_merge($logs, $this->getQuizActivityLogs($fetchLimit));
        $logs = array_merge($logs, $this->getActivitySubmissionActivityLogs($fetchLimit));
        $logs = array_merge($logs, $this->getSubjectCreatedActivityLogs($fetchLimit));
        $logs = array_merge($logs, $this->getSubjectUpdatedActivityLogs($fetchLimit));

        $logs = array_merge($logs, $this->getBackupActivityLogs());
        $logs = array_merge($logs, $this->getFailedLoginActivityLogs());
        $logs = array_merge($logs, $this->getPasswordResetActivityLogs($fetchLimit));

        usort($logs, fn($a, $b) => strtotime($b['created_at']) <=> strtotime($a['created_at']));
        $logs = array_slice($logs, 0, $limit);

        foreach ($logs as &$log) {
            $log['time_ago'] = $this->timeAgo($log['created_at']);
        }

        return $logs;
    }

    private function getEnrollmentActivityLogs($limit = 50): array
    {
        try {
            // Enrollment happens through bulk import, so show one entry per
            // student + section (not one per subject).
            $stmt = $this->db->prepare("
                SELECT
                    'enrollment' AS action,
                    CONCAT('Enrolled via bulk import · ', sec.section_name) AS description,
                    'student' AS role,
                    u.name AS user_name,
                    'tbl_student_enrollments' AS target,
                    'Success' AS status,
                    MAX(se.enrolled_at) AS created_at
                FROM tbl_student_enrollments se
                JOIN tbl_students st  ON st.id  = se.student_id
                JOIN tbl_users u      ON u.id   = st.user_id
                JOIN tbl_sections sec ON sec.id = se.section_id
                GROUP BY se.student_id, se.section_id, u.name, sec.section_name
                ORDER BY created_at DESC
                LIMIT ?
            ");
            $stmt->bind_param("i", $limit);
            $stmt->execute();
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } catch (\mysqli_sql_exception $e) {
            return [];
        }
    }

    private function getModuleCreatedActivityLogs($limit = 50): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT
                    'module_created' AS action,
                    CONCAT('Created module ', im.title, ' in ', s.subject_name) AS description,
                    'teacher' AS role,
                    COALESCE(u.name, 'Unknown') AS user_name,
                    'tbl_interactive_modules' AS target,
                    'Success' AS status,
                    im.created_at AS created_at
                FROM tbl_interactive_modules im
                JOIN tbl_subjects s      ON s.id = im.subject_id
                LEFT JOIN tbl_teachers t ON t.id = im.teacher_id
                LEFT JOIN tbl_users u    ON u.id = t.user_id
                ORDER BY im.created_at DESC
                LIMIT ?
            ");
            $stmt->bind_param("i", $limit);
            $stmt->execute();
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } catch (\mysqli_sql_exception $e) {
            return [];
        }
    }

    private function getAssignmentSubmittedActivityLogs($limit = 50): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT
                    'activity_submitted' AS action,
                    CONCAT('Submitted assignment ', a.title, ' in ', s.subject_name) AS description,
                    'student' AS role,
                    u.name AS user_name,
                    'tbl_assignment_submissions' AS target,
                    'Success' AS status,
                    asub.submitted_at AS created_at
                FROM tbl_assignment_submissions asub
                JOIN tbl_assignments a ON a.id  = asub.assignment_id
                JOIN tbl_subjects s    ON s.id  = a.subject_id
                JOIN tbl_students st   ON st.id = asub.student_id
                JOIN tbl_users u       ON u.id  = st.user_id
                ORDER BY asub.submitted_at DESC
                LIMIT ?
            ");
            $stmt->bind_param("i", $limit);
            $stmt->execute();
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } catch (\mysqli_sql_exception $e) {
            return [];
        }
    }

    // ASSUMPTION: tbl_quiz_results has a `passed` column. If your schema
    // names it differently (e.g. is_passed, result), update the two
    // references to qr.passed below to match, or this source will just
    // silently return no entries (caught below) instead of fataling.
    // tbl_quiz_results holds one row per question, so group it into one entry per quiz attempt.
    private function getQuizActivityLogs($limit = 50): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT
                    CASE WHEN (SUM(qr.is_correct) / COUNT(*)) >= 0.75
                         THEN 'quiz_passed' ELSE 'quiz_submitted' END AS action,
                    CONCAT(
                        CASE WHEN (SUM(qr.is_correct) / COUNT(*)) >= 0.75 THEN 'Passed' ELSE 'Submitted' END,
                        ' quiz (', qr.quiz_title, ') in ', s.subject_name,
                        ' (', SUM(qr.is_correct), '/', COUNT(*), ')'
                    ) AS description,
                    'student' AS role,
                    u.name AS user_name,
                    'tbl_quiz_results' AS target,
                    CASE WHEN (SUM(qr.is_correct) / COUNT(*)) >= 0.75
                         THEN 'Success' ELSE 'Review' END AS status,
                    MAX(qr.taken_at) AS created_at
                FROM tbl_quiz_results qr
                JOIN tbl_lessons l               ON l.id  = qr.lesson_id
                JOIN tbl_interactive_modules im  ON im.id = l.interactive_module_id
                JOIN tbl_subjects s              ON s.id  = im.subject_id
                JOIN tbl_students st             ON st.id = qr.student_id
                JOIN tbl_users u                 ON u.id  = st.user_id
                GROUP BY qr.student_id, qr.lesson_id, qr.quiz_id, qr.quiz_title, u.name, s.subject_name
                ORDER BY created_at DESC
                LIMIT ?
            ");

            // prepare() returns false on a bad query: skip this source instead of crashing
            if (!$stmt) {
                error_log('[getQuizActivityLogs] ' . $this->db->error);
                return [];
            }

            $stmt->bind_param("i", $limit);
            $stmt->execute();
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } catch (\Throwable $e) {
            error_log('[getQuizActivityLogs] ' . $e->getMessage());
            return [];
        }
    }

    private function getActivitySubmissionActivityLogs($limit = 50): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT
                    'activity_submitted' AS action,
                    CONCAT('Submitted activity in ', s.subject_name) AS description,
                    'student' AS role,
                    u.name AS user_name,
                    'tbl_activity_submissions' AS target,
                    'Success' AS status,
                    act_sub.submitted_at AS created_at
                FROM tbl_activity_submissions act_sub
                JOIN tbl_interactive_contents ic ON ic.id = act_sub.content_id
                JOIN tbl_lessons l               ON l.id  = ic.lesson_id
                JOIN tbl_interactive_modules im  ON im.id = l.interactive_module_id
                JOIN tbl_subjects s              ON s.id  = im.subject_id
                JOIN tbl_students st             ON st.id = act_sub.student_id
                JOIN tbl_users u                 ON u.id  = st.user_id
                ORDER BY act_sub.submitted_at DESC
                LIMIT ?
            ");
            $stmt->bind_param("i", $limit);
            $stmt->execute();
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } catch (\mysqli_sql_exception $e) {
            return [];
        }
    }

    private function getSubjectCreatedActivityLogs($limit = 50): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT
                    'subject_created' AS action,
                    CONCAT('Created subject ', s.subject_name, ' · ', COALESCE(gl.name, '')) AS description,
                    'admin' AS role,
                    'Admin' AS user_name,
                    'tbl_subjects' AS target,
                    'Success' AS status,
                    s.created_at AS created_at
                FROM tbl_subjects s
                LEFT JOIN tbl_grade_level gl ON gl.id = s.grade_level_id
                WHERE s.created_at IS NOT NULL
                ORDER BY s.created_at DESC
                LIMIT ?
            ");
            $stmt->bind_param("i", $limit);
            $stmt->execute();
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } catch (\mysqli_sql_exception $e) {
            return [];
        }
    }

    private function getSubjectUpdatedActivityLogs($limit = 50): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT
                    'subject_updated' AS action,
                    CONCAT('Updated subject ', s.subject_name, ' · ', COALESCE(gl.name, '')) AS description,
                    'admin' AS role,
                    'Admin' AS user_name,
                    'tbl_subjects' AS target,
                    'Success' AS status,
                    s.updated_at AS created_at
                FROM tbl_subjects s
                LEFT JOIN tbl_grade_level gl ON gl.id = s.grade_level_id
                WHERE s.updated_at IS NOT NULL
                  AND s.updated_at <> s.created_at
                ORDER BY s.updated_at DESC
                LIMIT ?
            ");
            $stmt->bind_param("i", $limit);
            $stmt->execute();
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } catch (\mysqli_sql_exception $e) {
            return [];
        }
    }

    private function getBackupActivityLogs($limit = 5)
    {
        try {
            $result = $this->db->query("SELECT created_at, status FROM tbl_system_backups ORDER BY created_at DESC LIMIT {$limit}");
            if (!$result)
                return [];
            $rows = [];
            while ($row = $result->fetch_assoc()) {
                $ok = strtolower($row['status'] ?? '') !== 'failed';
                $rows[] = [
                    'action' => 'automated_backup',
                    'description' => 'Automated backup',
                    'role' => 'system',
                    'user_name' => 'system',
                    'target' => 'database',
                    'status' => $ok ? 'Success' : 'Flagged',
                    'created_at' => $row['created_at'],
                ];
            }
            return $rows;
        } catch (\mysqli_sql_exception $e) {
            return [];
        }
    }

    private function getFailedLoginActivityLogs($limit = 5)
    {
        try {
            $result = $this->db->query("SELECT user_email, created_at FROM tbl_login_attempts WHERE success = 0 ORDER BY created_at DESC LIMIT {$limit}");
            if (!$result)
                return [];
            $rows = [];
            while ($row = $result->fetch_assoc()) {
                $rows[] = [
                    'action' => 'failed_login',
                    'description' => 'Failed login attempt',
                    'role' => 'unknown',
                    'user_name' => $row['user_email'],
                    'target' => 'tbl_users',
                    'status' => 'Flagged',
                    'created_at' => $row['created_at'],
                ];
            }
            return $rows;
        } catch (\mysqli_sql_exception $e) {
            return [];
        }
    }

    // student password reset requests (+ teacher approve / reject)
    private function getPasswordResetActivityLogs($limit = 50): array
    {
        try {
            $stmt = $this->db->prepare("
                SELECT r.status, r.requested_at, r.handled_at,
                       u.name  AS student_name,
                       sec.section_name,
                       hu.name AS handler_name
                FROM tbl_password_reset_requests r
                JOIN tbl_users u           ON u.id   = r.user_id
                LEFT JOIN tbl_sections sec ON sec.id = r.section_id
                LEFT JOIN tbl_users hu     ON hu.id  = r.handled_by
                ORDER BY r.requested_at DESC
                LIMIT ?
            ");
            $stmt->bind_param("i", $limit);
            $stmt->execute();
            $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } catch (\Throwable $e) {
            return [];
        }

        $logs = [];
        foreach ($rows as $r) {
            $section = !empty($r['section_name']) ? ' · ' . $r['section_name'] : '';
            $pending = $r['status'] === 'pending';

            $logs[] = [
                'action' => 'password_reset_requested',
                'description' => 'Requested a password reset' . $section,
                'role' => 'student',
                'user_name' => $r['student_name'],
                'target' => 'tbl_password_reset_requests',
                'status' => $pending ? 'Review' : 'Success',
                'created_at' => $r['requested_at'],
            ];

            if (!$pending && !empty($r['handled_at'])) {
                $approved = $r['status'] === 'approved';
                $handler = $r['handler_name'] ?: 'A teacher';

                $logs[] = [
                    'action' => $approved ? 'password_reset_approved' : 'password_reset_rejected',
                    'description' => ($approved ? 'Approved' : 'Rejected') . ' the password reset request of '
                        . $r['student_name'] . $section,
                    'role' => 'teacher',
                    'user_name' => $handler,
                    'target' => 'tbl_password_reset_requests',
                    'status' => $approved ? 'Success' : 'Flagged',
                    'created_at' => $r['handled_at'],
                ];
            }
        }
        return $logs;
    }

    // ============================================================
// TEACHERS (Super Admin side)
// ============================================================
    public function getAllTeachersFilteredPaginated(
        string $search = '',
        string $grade = '',
        string $section = '',
        string $status = '',
        int $limit = 10,
        int $offset = 0,
        ?string $start = null,
        ?string $end = null
    ): array {
        $params = [];
        $types = '';
        $yearSql = '';
        if ($start && $end) {
            $yearSql = " AND u.created_at BETWEEN ? AND ?";
            $params[] = $start;
            $params[] = $end;
            $types .= 'ss';
        }

        $innerSQL = "
        SELECT
            t.id   AS teacher_id,
            u.name,
            u.username AS email,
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
        WHERE u.role = 'teacher' {$yearSql}
        GROUP BY t.id, u.name, u.username
    ";

        $outerWhere = [];

        if ($search !== '') {
            $like = '%' . $search . '%';
            $outerWhere[] = "(name LIKE ? OR email LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $types .= 'ss';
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

        return array_slice($all, $offset, $limit);
    }

    public function countAllTeachersFiltered(
        string $search = '',
        string $grade = '',
        string $section = '',
        string $status = '',
        ?string $start = null,
        ?string $end = null
    ): int {
        $params = [];
        $types = '';
        $yearSql = '';
        if ($start && $end) {
            $yearSql = " AND u.created_at BETWEEN ? AND ?";
            $params[] = $start;
            $params[] = $end;
            $types .= 'ss';
        }

        $innerSQL = "
        SELECT
            t.id AS teacher_id,
            u.name,
            u.username AS email,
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
        WHERE u.role = 'teacher' {$yearSql}
        GROUP BY t.id, u.name, u.username
    ";

        $outerWhere = [];

        if ($search !== '') {
            $like = '%' . $search . '%';
            $outerWhere[] = "(name LIKE ? OR email LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $types .= 'ss';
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

    public function getTeacherStatusCounts(?string $start = null, ?string $end = null): array
    {
        $yearSql = ($start && $end) ? " AND u.created_at BETWEEN ? AND ?" : '';

        $sql = "
        SELECT t.id AS teacher_id, COUNT(DISTINCT ta.id) AS class_count
        FROM tbl_teachers t
        JOIN tbl_users u ON t.user_id = u.id
        LEFT JOIN tbl_teacher_assignments ta ON ta.teacher_id = t.id
        WHERE u.role = 'teacher' {$yearSql}
        GROUP BY t.id
    ";

        if ($yearSql) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param("ss", $start, $end);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
        }

        $active = 0;
        $inactive = 0;
        while ($row = $result->fetch_assoc()) {
            if ((int) $row['class_count'] > 0) {
                $active++;
            } else {
                $inactive++;
            }
        }

        return [
            'total' => $active + $inactive,
            'active' => $active,
            'inactive' => $inactive,
        ];
    }

    // ============================================================
// SECTIONS (Super Admin side)
// ============================================================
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
// STUDENTS (Super Admin side) — tbl_students holds already-
// enrolled students only, no approval workflow.
// ============================================================
    public function getAllStudentsFilteredPaginated(
        int $limit,
        int $offset,
        string $search = '',
        string $grade = '',
        string $section = '',
        ?string $start = null,
        ?string $end = null
    ): array {
        $where = ["u.role = 'student'"];
        $params = [];
        $types = '';

        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = "(u.name LIKE ? OR s.student_LRN LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $types .= 'ss';
        }
        if ($grade !== '') {
            $where[] = "LOWER(gl.name) = ?";
            $params[] = strtolower($grade);
            $types .= 's';
        }
        if ($section !== '') {
            $where[] = "LOWER(sec.section_name) = ?";
            $params[] = strtolower($section);
            $types .= 's';
        }
        if ($start && $end) {
            $where[] = "EXISTS (SELECT 1 FROM tbl_student_enrollments se
                                WHERE se.student_id = s.id AND se.enrolled_at BETWEEN ? AND ?)";
            $params[] = $start;
            $params[] = $end;
            $types .= 'ss';
        }

        $whereClause = implode(' AND ', $where);
        $sql = "
        SELECT s.id AS student_id, s.user_id, s.grade_level_id, s.section_id,
               s.student_LRN, u.name,
               gl.name AS grade_level, sec.section_name
        FROM tbl_students s
        JOIN tbl_users u ON s.user_id = u.id
        JOIN tbl_grade_level gl ON s.grade_level_id = gl.id
        JOIN tbl_sections sec ON s.section_id = sec.id
        WHERE $whereClause
        ORDER BY u.name ASC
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

    public function countAllStudentsFiltered(
        string $search = '',
        string $grade = '',
        string $section = '',
        ?string $start = null,
        ?string $end = null
    ): int {
        $where = ["u.role = 'student'"];
        $params = [];
        $types = '';

        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = "(u.name LIKE ? OR s.student_LRN LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $types .= 'ss';
        }
        if ($grade !== '') {
            $where[] = "LOWER(gl.name) = ?";
            $params[] = strtolower($grade);
            $types .= 's';
        }
        if ($section !== '') {
            $where[] = "LOWER(sec.section_name) = ?";
            $params[] = strtolower($section);
            $types .= 's';
        }
        if ($start && $end) {
            $where[] = "EXISTS (SELECT 1 FROM tbl_student_enrollments se
                                WHERE se.student_id = s.id AND se.enrolled_at BETWEEN ? AND ?)";
            $params[] = $start;
            $params[] = $end;
            $types .= 'ss';
        }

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

    public function updateStudentInfo(
        int $user_id,
        string $name,
        int $grade_level_id,
        int $section_id,
        string $student_LRN,
        int $student_id
    ): void {
        $stmt = $this->db->prepare("UPDATE tbl_users SET name = ? WHERE id = ?");
        $stmt->bind_param("si", $name, $user_id);
        $stmt->execute();
        $stmt->close();

        $stmt2 = $this->db->prepare("
        UPDATE tbl_students
        SET grade_level_id = ?, section_id = ?, student_LRN = ?, updated_at = NOW()
        WHERE id = ?
    ");
        $stmt2->bind_param("iisi", $grade_level_id, $section_id, $student_LRN, $student_id);
        $stmt2->execute();
        $stmt2->close();
    }

    // One entry per teacher bulk enrollment, same grouping as the Admin dashboard:
// "<Teacher> enrolled N students in <Subject> · <Section>"
    private function getBulkEnrollmentActivityLogs($limit = 50): array
    {
        try {
            $stmt = $this->db->prepare("
            SELECT
                'enrollment' AS action,
                CONCAT(
                    COALESCE((SELECT u2.name
                              FROM tbl_teacher_assignments ta
                              JOIN tbl_teachers t2 ON t2.id = ta.teacher_id
                              JOIN tbl_users u2    ON u2.id = t2.user_id
                              WHERE ta.subject_id = se.subject_id
                                AND ta.section_id = se.section_id
                              LIMIT 1), 'A teacher'),
                    ' enrolled ', COUNT(DISTINCT se.student_id), ' students in ',
                    s.subject_name, ' · ', sec.section_name
                ) AS description,
                'teacher' AS role,
                'Teacher' AS user_name,
                'tbl_student_enrollments' AS target,
                'Success' AS status,
                MAX(se.enrolled_at) AS created_at
            FROM tbl_student_enrollments se
            JOIN tbl_subjects s   ON s.id   = se.subject_id
            JOIN tbl_sections sec ON sec.id = se.section_id
            GROUP BY se.subject_id, se.section_id,
                     DATE_FORMAT(se.enrolled_at, '%Y-%m-%d %H:%i'),
                     s.subject_name, sec.section_name
            HAVING COUNT(DISTINCT se.student_id) > 1
            ORDER BY created_at DESC
            LIMIT ?
        ");
            $stmt->bind_param("i", $limit);
            $stmt->execute();
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } catch (\mysqli_sql_exception $e) {
            return [];
        }
    }

    // ============================================================
// ADMINS (Super Admin side)
// ------------------------------------------------------------
// ASSUMPTION: sub-admins live in tbl_users with role = 'admin',
// same assumption as getTotalAdmins() above — no separate
// tbl_admins table. Columns assumed: id, name, username,
// password, role, created_at, last_activity (last_activity is
// optional — same defensive try/catch as getActiveSessionsSummary()).
// ============================================================
    public function getAllAdminsFilteredPaginated(int $limit, int $offset, string $search = ''): array
    {
        $where = ["role = 'admin'"];
        $params = [];
        $types = '';

        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = "(name LIKE ? OR username LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $types .= 'ss';
        }

        $whereClause = implode(' AND ', $where);
        $sql = "
        SELECT id, name, username, created_at
        FROM tbl_users
        WHERE $whereClause
        ORDER BY name ASC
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

    public function countAllAdminsFiltered(string $search = ''): int
    {
        $where = ["role = 'admin'"];
        $params = [];
        $types = '';

        if ($search !== '') {
            $like = '%' . $search . '%';
            $where[] = "(name LIKE ? OR username LIKE ?)";
            $params[] = $like;
            $params[] = $like;
            $types .= 'ss';
        }

        $whereClause = implode(' AND ', $where);
        $sql = "SELECT COUNT(*) AS total FROM tbl_users WHERE $whereClause";

        if ($params) {
            $stmt = $this->db->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            return (int) $stmt->get_result()->fetch_assoc()['total'];
        }
        return (int) $this->db->query($sql)->fetch_assoc()['total'];
    }

    public function countAdminsAddedThisMonth(): int
    {
        try {
            $result = $this->db->query("
            SELECT COUNT(*) AS total FROM tbl_users
            WHERE role = 'admin'
              AND created_at >= DATE_FORMAT(NOW(), '%Y-%m-01')
        ");
            return $result ? (int) $result->fetch_assoc()['total'] : 0;
        } catch (\mysqli_sql_exception $e) {
            return 0;
        }
    }

    public function countActiveAdminsNow(int $minutesThreshold = 5): int
    {
        try {
            $stmt = $this->db->prepare("
            SELECT COUNT(*) AS total FROM tbl_users
            WHERE role = 'admin'
              AND last_activity IS NOT NULL
              AND last_activity >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
        ");
            // column missing -> prepare() returns false: show 0 instead of crashing
            if (!$stmt) {
                return 0;
            }
            $stmt->bind_param("i", $minutesThreshold);
            $stmt->execute();
            return (int) $stmt->get_result()->fetch_assoc()['total'];
        } catch (\Throwable $e) {
            return 0;
        }
    }

    public function getAdminByUsername(string $username)
    {
        $stmt = $this->db->prepare("SELECT id FROM tbl_users WHERE username = ? LIMIT 1");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function createAdmin(string $name, string $username, string $password): array
    {
        if ($this->getAdminByUsername($username)) {
            return ['success' => false, 'error' => 'Username is already taken.'];
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $role = 'admin';

        $stmt = $this->db->prepare("
        INSERT INTO tbl_users (name, username, password, role, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
        $stmt->bind_param("ssss", $name, $username, $hashed, $role);
        $stmt->execute();

        return ['success' => true, 'id' => $this->db->insert_id];
    }

    public function updateAdminInfo(int $id, string $name, string $username, ?string $password = null): void
    {
        if ($password !== null && $password !== '') {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("
            UPDATE tbl_users SET name = ?, username = ?, password = ?
            WHERE id = ? AND role = 'admin'
        ");
            $stmt->bind_param("sssi", $name, $username, $hashed, $id);
        } else {
            $stmt = $this->db->prepare("
            UPDATE tbl_users SET name = ?, username = ?
            WHERE id = ? AND role = 'admin'
        ");
            $stmt->bind_param("ssi", $name, $username, $id);
        }
        $stmt->execute();
    }

    public function deleteAdmin(int $id): void
    {
        $stmt = $this->db->prepare("DELETE FROM tbl_users WHERE id = ? AND role = 'admin'");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }

    // ============================================================
// SCHOOL PROFILE
// ------------------------------------------------------------
// tbl_school_profile is a single-row table (id = 1) holding the
// school's identity info shown on the landing page and reports.
// ============================================================
    public function getSchoolProfile()
    {
        $result = $this->db->query("SELECT * FROM tbl_school_profile WHERE id = 1 LIMIT 1");
        $profile = $result ? $result->fetch_assoc() : null;

        // Defensive default so the form never renders against a null row,
        // e.g. on a fresh install before the seed INSERT has run.
        return $profile ?: [
            'id' => 1,
            'school_name' => '',
            'deped_school_id' => '',
            'region_division' => '',
            'principal_name' => '',
            'address' => '',
            'contact_number' => '',
            'current_school_year' => '',
            'grade_levels_offered' => '',
        ];
    }

    public function updateSchoolProfile(array $data): void
    {
        // Insert-or-update, so this still works if the seed row (id=1)
        // was never created (fresh install).
        $stmt = $this->db->prepare("
        INSERT INTO tbl_school_profile (
            id, school_name, deped_school_id, region_division,
            principal_name, address, contact_number,
            current_school_year, grade_levels_offered, updated_at
        ) VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE
            school_name = VALUES(school_name),
            deped_school_id = VALUES(deped_school_id),
            region_division = VALUES(region_division),
            principal_name = VALUES(principal_name),
            address = VALUES(address),
            contact_number = VALUES(contact_number),
            current_school_year = VALUES(current_school_year),
            grade_levels_offered = VALUES(grade_levels_offered),
            updated_at = NOW()
    ");
        $stmt->bind_param(
            "ssssssss",
            $data['school_name'],
            $data['deped_school_id'],
            $data['region_division'],
            $data['principal_name'],
            $data['address'],
            $data['contact_number'],
            $data['current_school_year'],
            $data['grade_levels_offered']
        );
        $stmt->execute();
    }

    // ============================================================
// STRAND SETTINGS (Academic Setup toggles on the School Profile page)
// ------------------------------------------------------------
// Not wired to the landing page yet — landingpage.php still has
// the strand cards hardcoded. This just persists which strands
// are currently "offered" so that switch-over can happen later
// without changing this page again.
// ============================================================
    public function getAllStrandSettings(): array
    {
        $result = $this->db->query("
        SELECT id, strand_code, strand_name, track, category_label,
               short_description, image_url, is_offered
        FROM tbl_strand_settings
        WHERE is_related_recommendation = 0
        ORDER BY sort_order ASC, strand_name ASC
    ");
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    // Saves the description/image text edited on the School Profile page,
// per strand row.
    public function updateStrandContent(
        array $descriptions,
        array $images,
        array $codes = [],
        array $names = [],
        array $tracks = []
    ): void {
        $allowedTracks = ['Academic Track', 'TVL Track', 'Sports Track', 'Arts & Design Track'];

        foreach ($descriptions as $id => $desc) {
            $id = (int) $id;
            if ($id <= 0)
                continue;

            $desc = trim($desc);
            $img = trim($images[$id] ?? '');
            $code = trim($codes[$id] ?? '');
            $name = trim($names[$id] ?? '');
            $track = trim($tracks[$id] ?? '');
            if (!in_array($track, $allowedTracks, true)) {
                $track = '';   // unknown value: keep what is saved
            }

            // An empty code / name / track keeps the current value
            $stmt = $this->db->prepare("
                UPDATE tbl_strand_settings
                SET short_description = ?,
                    image_url   = ?,
                    strand_code = COALESCE(NULLIF(?, ''), strand_code),
                    strand_name = COALESCE(NULLIF(?, ''), strand_name),
                    track       = COALESCE(NULLIF(?, ''), track)
                WHERE id = ? AND is_related_recommendation = 0
            ");
            $stmt->bind_param("sssssi", $desc, $img, $code, $name, $track, $id);
            $stmt->execute();
        }
    }

    // ============================================================
// LANDING PAGE DATA (public-facing, no auth required)
// ============================================================
    public function getOfferedStrandsForLanding(): array
    {
        $result = $this->db->query("
        SELECT strand_code, strand_name, track, category_label, short_description, image_url
        FROM tbl_strand_settings
        WHERE is_offered = 1
        ORDER BY sort_order ASC, strand_name ASC
    ");
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getRelatedStrandRecommendations(): array
    {
        $result = $this->db->query("
        SELECT strand_code, strand_name, category_label, related_blurb, image_url
        FROM tbl_strand_settings
        WHERE is_related_recommendation = 1
        ORDER BY sort_order ASC
    ");
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function setStrandOfferedStates(array $offeredIds): void
    {
        // Anything not in $offeredIds gets turned off; anything in it gets turned on.
        // Simplest correct approach: reset all, then flip on the submitted ones.
        $this->db->query("UPDATE tbl_strand_settings SET is_offered = 0");

        if (!empty($offeredIds)) {
            $ids = array_map('intval', $offeredIds);
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $types = str_repeat('i', count($ids));

            $stmt = $this->db->prepare("
            UPDATE tbl_strand_settings SET is_offered = 1 WHERE id IN ($placeholders)
        ");
            $stmt->bind_param($types, ...$ids);
            $stmt->execute();
        }
    }

    // ============================================================
// RELATED STRANDS (the 3 recommendation cards on the landing page)
// Stored in tbl_strand_settings with is_related_recommendation = 1.
// ============================================================
    public function getRelatedStrandsForEdit(): array
    {
        $result = $this->db->query("
        SELECT id, strand_code, strand_name, category_label, related_blurb, image_url, sort_order
        FROM tbl_strand_settings
        WHERE is_related_recommendation = 1
        ORDER BY sort_order ASC, id ASC
    ");
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    // $rows: [id => [...fields]] for existing cards, ['new_1' => [...]] for added ones
    // $deleteIds: ids of existing cards the admin removed
    public function saveRelatedStrands(array $rows, array $deleteIds = []): void
    {
        foreach ($deleteIds as $id) {
            $id = (int) $id;
            if ($id <= 0)
                continue;
            $stmt = $this->db->prepare("DELETE FROM tbl_strand_settings WHERE id = ? AND is_related_recommendation = 1");
            $stmt->bind_param("i", $id);
            $stmt->execute();
        }

        $order = 0;
        foreach ($rows as $key => $row) {
            $order++;
            $code = trim($row['strand_code'] ?? '');
            $name = trim($row['strand_name'] ?? '');
            $category = trim($row['category_label'] ?? '');
            $blurb = trim($row['related_blurb'] ?? '');
            $image = trim($row['image_url'] ?? '');

            if (ctype_digit((string) $key)) {
                $id = (int) $key;
                if (in_array($id, array_map('intval', $deleteIds), true))
                    continue;
                $stmt = $this->db->prepare("
                UPDATE tbl_strand_settings
                SET strand_code = ?, strand_name = ?, category_label = ?, related_blurb = ?, image_url = ?, sort_order = ?
                WHERE id = ? AND is_related_recommendation = 1
            ");
                $stmt->bind_param("sssssii", $code, $name, $category, $blurb, $image, $order, $id);
                $stmt->execute();
            } elseif ($name !== '') {
                $track = 'TVL Track';
                $stmt = $this->db->prepare("
                INSERT INTO tbl_strand_settings
                    (strand_code, strand_name, track, category_label, short_description, related_blurb,
                     image_url, is_offered, is_related_recommendation, sort_order)
                VALUES (?, ?, ?, ?, '', ?, ?, 0, 1, ?)
            ");
                $stmt->bind_param("ssssssi", $code, $name, $track, $category, $blurb, $image, $order);
                $stmt->execute();
            }
        }
    }

    // New strand added from Academic Setup → shows in "Strands Offered"
    // and in the landing page's "Compare Tracks" tabs.
    public function addStrand(string $code, string $name, string $track, string $category, string $description, string $image, bool $offered = true): void
    {
        $res = $this->db->query("SELECT COALESCE(MAX(sort_order), 0) + 1 AS next_order FROM tbl_strand_settings WHERE is_related_recommendation = 0");
        $nextOrder = $res ? (int) $res->fetch_assoc()['next_order'] : 1;
        $isOffered = $offered ? 1 : 0;

        $stmt = $this->db->prepare("
        INSERT INTO tbl_strand_settings
            (strand_code, strand_name, track, category_label, short_description, related_blurb,
             image_url, is_offered, is_related_recommendation, sort_order)
        VALUES (?, ?, ?, ?, ?, '', ?, ?, 0, ?)
    ");
        $stmt->bind_param("ssssssii", $code, $name, $track, $category, $description, $image, $isOffered, $nextOrder);
        $stmt->execute();
    }

    // Remove strands from Academic Setup (only real strands, never the related cards)
    public function deleteStrands(array $ids): void
    {
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id <= 0)
                continue;
            $stmt = $this->db->prepare("DELETE FROM tbl_strand_settings WHERE id = ? AND is_related_recommendation = 0");
            $stmt->bind_param("i", $id);
            $stmt->execute();
        }
    }

    // ============================================================
// YOUTUBE HELPERS — admins paste a normal YouTube link; only the
// 11-character video ID is stored for "Strands in Action".
// ============================================================
    public static function extractYoutubeId(string $input): string
    {
        $input = trim($input);
        if (preg_match('~(?:youtu\.be/|[?&]v=|/embed/|/shorts/|/live/)([A-Za-z0-9_-]{11})~', $input, $m)) {
            return $m[1];
        }
        return preg_match('~^[A-Za-z0-9_-]{11}$~', $input) ? $input : '';
    }

    public static function youtubeWatchUrl(string $videoId): string
    {
        return $videoId !== '' ? 'https://www.youtube.com/watch?v=' . $videoId : '';
    }

    // ============================================================
// STRANDS IN ACTION — add / remove videos
// ============================================================
    public function addLandingVideo(string $title, string $category, string $duration, string $videoId, bool $isActive): void
    {
        $res = $this->db->query("SELECT COALESCE(MAX(sort_order), 0) + 1 AS next_order FROM tbl_landing_videos");
        $nextOrder = $res ? (int) $res->fetch_assoc()['next_order'] : 1;
        $active = $isActive ? 1 : 0;

        $stmt = $this->db->prepare("
        INSERT INTO tbl_landing_videos (title, category_label, duration_label, youtube_video_id, sort_order, is_active)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
        $stmt->bind_param("ssssii", $title, $category, $duration, $videoId, $nextOrder, $active);
        $stmt->execute();
    }

    public function deleteLandingVideos(array $ids): void
    {
        foreach ($ids as $id) {
            $id = (int) $id;
            if ($id <= 0)
                continue;
            $stmt = $this->db->prepare("DELETE FROM tbl_landing_videos WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
        }
    }

    // ============================================================
// LANDING PAGE TEXT ("Why It Matters" + "Compare Tracks")
// Key/value rows in tbl_landing_content. Anything not saved yet
// falls back to the text currently on the landing page.
// ============================================================
    public const LANDING_CONTENT_DEFAULTS = [
        'why_eyebrow' => 'Why It Matters',
        'why_heading' => 'Your Strand Shapes',
        'why_heading_bold' => 'Your Next Step',
        'why_paragraph_1' => 'Choosing a Senior High School strand is one of the biggest decisions before college or work. Every track — Academic, Technical-Vocational-Livelihood, Sports, and Arts & Design — leads to a different mix of subjects, skills, and opportunities after graduation.',
        'why_paragraph_2' => "This page brings every option together so you can compare what each strand teaches, the tools and equipment you'll actually use, and the careers or college courses each one prepares you for — before you have to choose.",
        'why_video_id' => 'https://www.youtube.com/watch?v=ML_hMpuXTHk',   // stored as a full YouTube URL
        'why_tags' => 'Academic Track, TVL Track, Sports Track, Arts & Design, Deped K-12, Career Guidance',
        'compare_eyebrow' => 'Compare Tracks',
        'compare_heading' => 'What Each Track Focuses On',
        'compare_intro' => "Every strand belongs to one of four major tracks. ...",
        'compare_visible' => '1',   // 1 = show section on landing page, 0 = hide

        // Explore Every Strand section
        'strands_eyebrow' => 'All Strands',
        'strands_heading' => 'Explore Every Strand',
        'strands_intro' => 'A quick look at the strands offered under each Senior High School track, so you can see the full picture before narrowing things down.',

        // Strands in Action (video) section
        'video_eyebrow' => 'Watch & Learn',
        'video_heading' => 'Strands in Action',
        'video_intro' => 'See what day-to-day life actually looks like across different strands — straight from real classrooms and labs.',
    ];

    public function getLandingContent(): array
    {
        $content = self::LANDING_CONTENT_DEFAULTS;
        try {
            $result = $this->db->query("SELECT content_key, content_value FROM tbl_landing_content");
            if ($result) {
                foreach ($result->fetch_all(MYSQLI_ASSOC) as $row) {
                    if (array_key_exists($row['content_key'], $content) && $row['content_value'] !== null) {
                        $content[$row['content_key']] = $row['content_value'];
                    }
                }
            }
        } catch (\mysqli_sql_exception $e) {
            // table not created yet — defaults are fine
        }
        return $content;
    }

    public function saveLandingContent(array $values): void
    {
        $stmt = $this->db->prepare("
        INSERT INTO tbl_landing_content (content_key, content_value) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE content_value = VALUES(content_value)
    ");
        foreach (self::LANDING_CONTENT_DEFAULTS as $key => $default) {
            if (!array_key_exists($key, $values))
                continue;
            $value = trim((string) $values[$key]);
            $stmt->bind_param("ss", $key, $value);
            $stmt->execute();
        }
    }

    // ============================================================
// LANDING VIDEOS ("Strands in Action" section)
// ============================================================
    public function getAllLandingVideos(): array
    {
        $result = $this->db->query("
        SELECT id, title, category_label, duration_label, youtube_video_id, sort_order, is_active
        FROM tbl_landing_videos
        ORDER BY sort_order ASC, id ASC
    ");
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getActiveLandingVideos(): array
    {
        $result = $this->db->query("
        SELECT title, category_label, duration_label, youtube_video_id
        FROM tbl_landing_videos
        WHERE is_active = 1
        ORDER BY sort_order ASC, id ASC
    ");
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function updateLandingVideo(int $id, string $title, string $category, string $duration, string $videoId, bool $isActive): void
    {
        $active = $isActive ? 1 : 0;
        $stmt = $this->db->prepare("
        UPDATE tbl_landing_videos
        SET title = ?, category_label = ?, duration_label = ?, youtube_video_id = ?, is_active = ?
        WHERE id = ?
    ");
        $stmt->bind_param("ssssii", $title, $category, $duration, $videoId, $active, $id);
        $stmt->execute();
    }

    // ============================================================
// ROLES & PERMISSIONS (admin page-level access)
// ------------------------------------------------------------
// Only the 'admin' role has configurable access — superadmin,
// teacher, and student stay fixed. An admin with no row for a
// given page_key defaults to ALLOWED, so this only ever narrows
// access once a super admin explicitly restricts a page.
// ============================================================
    public const PERMISSION_PAGES = [
        'teacher_users' => 'Teachers',
        'student_users' => 'Students',
        'Adminsubjects' => 'Subjects',
        'Adminsections' => 'Sections',
        'Reports' => 'Reports',
        'subject_access' => 'Subject Access',
    ];

    public function getAllAdminsForPermissions(): array
    {
        $result = $this->db->query("
        SELECT id, name, username FROM tbl_users
        WHERE role = 'admin'
        ORDER BY name ASC
    ");
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getPermissionsForAdmin(int $userId): array
    {
        $stmt = $this->db->prepare("
        SELECT page_key, allowed FROM tbl_admin_permissions WHERE user_id = ?
    ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // Default every known page to allowed, then overlay any stored rows
        $permissions = array_fill_keys(array_keys(self::PERMISSION_PAGES), true);
        foreach ($rows as $row) {
            $permissions[$row['page_key']] = (bool) $row['allowed'];
        }
        return $permissions;
    }

    public function saveAdminPermissions(int $userId, array $allowedPageKeys): void
    {
        $stmt = $this->db->prepare("
        INSERT INTO tbl_admin_permissions (user_id, page_key, allowed)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE allowed = VALUES(allowed)
    ");

        foreach (array_keys(self::PERMISSION_PAGES) as $pageKey) {
            $allowed = in_array($pageKey, $allowedPageKeys, true) ? 1 : 0;
            $stmt->bind_param("isi", $userId, $pageKey, $allowed);
            $stmt->execute();
        }
    }

    public function adminCanAccessPage(int $userId, string $pageKey): bool
    {
        $stmt = $this->db->prepare("
        SELECT allowed FROM tbl_admin_permissions WHERE user_id = ? AND page_key = ? LIMIT 1
    ");
        $stmt->bind_param("is", $userId, $pageKey);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        // No row = default allowed
        return $row ? (bool) $row['allowed'] : true;
    }

    // Backup code

    public function getAllBackups(int $limit = 50): array
    {
        $stmt = $this->db->prepare("
        SELECT id, filename, file_path, type, status, size_mb, created_at
        FROM tbl_system_backups
        ORDER BY created_at DESC
        LIMIT ?
    ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as &$row) {
            $row['time_ago'] = $this->timeAgo($row['created_at']);
        }
        return $rows;
    }

    public function getBackupById(int $id)
    {
        $stmt = $this->db->prepare("SELECT * FROM tbl_system_backups WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getBackupStats(): array
    {
        $result = $this->db->query("
        SELECT
            COUNT(*) AS total_backups,
            COALESCE(SUM(size_mb), 0) AS total_size_mb,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed_count
        FROM tbl_system_backups
    ");
        $stats = $result ? $result->fetch_assoc() : ['total_backups' => 0, 'total_size_mb' => 0, 'failed_count' => 0];
        $stats['total_backups'] = (int) $stats['total_backups'];
        $stats['total_size_mb'] = round((float) $stats['total_size_mb'], 2);
        $stats['failed_count'] = (int) $stats['failed_count'];
        return $stats;
    }

    public function recordBackup(string $filename, string $filePath, string $type, string $status, float $sizeMb, ?int $createdBy): int
    {
        $stmt = $this->db->prepare("
        INSERT INTO tbl_system_backups (filename, file_path, type, status, size_mb, created_by, created_at)
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
        $stmt->bind_param("ssssdi", $filename, $filePath, $type, $status, $sizeMb, $createdBy);
        $stmt->execute();
        return $this->db->insert_id;
    }

    public function deleteBackupRecord(int $id): ?array
    {
        $backup = $this->getBackupById($id);
        if (!$backup) {
            return null;
        }
        $stmt = $this->db->prepare("DELETE FROM tbl_system_backups WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $backup;
    }

    /**
     * Dumps every table in the current database to a single .sql file.
     * Returns ['success' => bool, 'filename', 'file_path', 'size_mb', 'error'].
     */
    public function createFullBackup(string $backupDir): array
    {
        try {
            if (!is_dir($backupDir)) {
                mkdir($backupDir, 0755, true);
            }

            $filename = 'backup_' . date('Ymd_His') . '.sql';
            $fullPath = rtrim($backupDir, '/') . '/' . $filename;

            $handle = fopen($fullPath, 'w');
            if (!$handle) {
                return ['success' => false, 'error' => 'Could not open backup file for writing.'];
            }

            fwrite($handle, "-- Generated backup — " . date('Y-m-d H:i:s') . "\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n\n");

            $tablesResult = $this->db->query("SHOW TABLES");
            while ($tableRow = $tablesResult->fetch_array()) {
                $table = $tableRow[0];

                // Structure
                $createResult = $this->db->query("SHOW CREATE TABLE `{$table}`");
                $createRow = $createResult->fetch_assoc();
                fwrite($handle, "DROP TABLE IF EXISTS `{$table}`;\n");
                fwrite($handle, $createRow['Create Table'] . ";\n\n");

                // Data
                $dataResult = $this->db->query("SELECT * FROM `{$table}`");
                $numFields = $dataResult->field_count;

                while ($row = $dataResult->fetch_row()) {
                    $values = array_map(function ($value) {
                        if ($value === null) {
                            return 'NULL';
                        }
                        return "'" . $this->db->real_escape_string($value) . "'";
                    }, $row);
                    fwrite($handle, "INSERT INTO `{$table}` VALUES (" . implode(',', $values) . ");\n");
                }
                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($handle);

            $sizeMb = round(filesize($fullPath) / (1024 * 1024), 2);

            return [
                'success' => true,
                'filename' => $filename,
                'file_path' => $fullPath,
                'size_mb' => $sizeMb,
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Restores the database from an uploaded .sql file's contents.
     * Naive statement splitter (splits on ';' at end of line) — fine
     * for dumps produced by createFullBackup() above, since none of
     * its INSERT values contain literal ";\n" (real_escape_string
     * escapes quotes/backslashes but not semicolons; this only matters
     * if you restore a hand-edited or externally-produced .sql file
     * with stored procedures / triggers, which this does not support).
     */
    public function restoreFromSql(string $sqlContent): array
    {
        try {
            $this->db->query("SET FOREIGN_KEY_CHECKS=0");

            $statements = array_filter(array_map('trim', explode(";\n", $sqlContent)));
            $executed = 0;
            $errors = [];

            foreach ($statements as $statement) {
                if ($statement === '' || str_starts_with($statement, '--')) {
                    continue;
                }
                if (!$this->db->query($statement)) {
                    $errors[] = $this->db->error;
                } else {
                    $executed++;
                }
            }

            $this->db->query("SET FOREIGN_KEY_CHECKS=1");

            return [
                'success' => empty($errors),
                'executed' => $executed,
                'errors' => $errors,
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'executed' => 0, 'errors' => [$e->getMessage()]];
        }
    }

    public function getFilteredActivityLogs(
        string $search = '',
        string $role = '',
        string $status = '',
        int $limit = 15,
        int $offset = 0
    ): array {
        // Pull a generous batch from the existing combined feed, then
        // filter/paginate over it. 500 comfortably covers a typical
        // audit trail page; raise this if your school's activity volume
        // is much higher.
        $allLogs = $this->getActivityLogs(500);

        $filtered = array_filter($allLogs, function ($log) use ($search, $role, $status) {
            if ($role !== '' && strtolower($log['role']) !== strtolower($role)) {
                return false;
            }
            if ($status !== '' && strtolower($log['status']) !== strtolower($status)) {
                return false;
            }
            if ($search !== '') {
                $haystack = strtolower($log['description'] . ' ' . $log['user_name'] . ' ' . $log['action']);
                if (strpos($haystack, strtolower($search)) === false) {
                    return false;
                }
            }
            return true;
        });

        $filtered = array_values($filtered);

        return [
            'logs' => array_slice($filtered, $offset, $limit),
            'total' => count($filtered),
        ];
    }

    public function getActivityLogStats(): array
    {
        $allLogs = $this->getActivityLogs(500);

        $total = count($allLogs);
        $success = 0;
        $flagged = 0;
        $today = 0;
        $todayDate = date('Y-m-d');

        foreach ($allLogs as $log) {
            $statusLower = strtolower($log['status']);
            if ($statusLower === 'success') {
                $success++;
            } elseif (in_array($statusLower, ['flagged', 'review'], true)) {
                $flagged++;
            }
            if (substr($log['created_at'], 0, 10) === $todayDate) {
                $today++;
            }
        }

        return [
            'total' => $total,
            'success' => $success,
            'flagged' => $flagged,
            'today' => $today,
        ];
    }

    // ============================================================
    // DASHBOARD — Learning Content card
    // Quizzes / activities / games are stored one row per question
    // (or item), so they're counted as distinct lesson + title.
    // ============================================================
    public function getLearningContentCounts($start = null, $end = null): array
    {
        $count = function (string $sql): int {
            try {
                $res = $this->db->query($sql);
                return $res ? (int) ($res->fetch_row()[0] ?? 0) : 0;
            } catch (\mysqli_sql_exception $e) {
                return 0;
            }
        };

        $w = $start
            ? " AND im.created_at BETWEEN '" . $this->db->real_escape_string($start) . "' AND '" . $this->db->real_escape_string($end) . "'"
            : '';

        $from = "FROM tbl_interactive_contents ic
             JOIN tbl_lessons l ON l.id = ic.lesson_id
             JOIN tbl_interactive_modules im ON im.id = l.interactive_module_id";

        return [
            'modules' => $count("SELECT COUNT(*) FROM tbl_interactive_modules im WHERE 1=1 $w"),
            'lessons' => $count("SELECT COUNT(*) FROM tbl_lessons l JOIN tbl_interactive_modules im ON im.id = l.interactive_module_id WHERE 1=1 $w"),
            'quizzes' => $count("SELECT COUNT(*) FROM (SELECT DISTINCT ic.lesson_id, ic.title $from WHERE ic.type = 'quiz' $w) q"),
            'activities' => $count("SELECT COUNT(*) FROM (SELECT DISTINCT ic.lesson_id, ic.title $from WHERE ic.type = 'activity' $w) a"),
            'games' => $count("SELECT COUNT(*) FROM (SELECT DISTINCT ic.lesson_id, ic.type, ic.title $from WHERE ic.type IN ('drag_drop','arrange_steps','connect_pairs') $w) g"),
        ];
    }

    // ── School-year filtered counts (return null if the column doesn't exist,
//    so the dashboard falls back to the overall total instead of crashing) ──
    public function countTeachersCreatedBetween(string $start, string $end): ?int
    {
        try {
            $stmt = $this->db->prepare("
            SELECT COUNT(*) AS total
            FROM tbl_teachers t
            JOIN tbl_users u ON t.user_id = u.id
            WHERE u.role = 'teacher' AND u.created_at BETWEEN ? AND ?
        ");
            $stmt->bind_param("ss", $start, $end);
            $stmt->execute();
            return (int) $stmt->get_result()->fetch_assoc()['total'];
        } catch (\mysqli_sql_exception $e) {
            return null;
        }
    }

    public function countSubjectsCreatedBetween(string $start, string $end): ?int
    {
        try {
            $stmt = $this->db->prepare("
            SELECT COUNT(*) AS total FROM tbl_subjects
            WHERE created_at BETWEEN ? AND ?
        ");
            $stmt->bind_param("ss", $start, $end);
            $stmt->execute();
            return (int) $stmt->get_result()->fetch_assoc()['total'];
        } catch (\mysqli_sql_exception $e) {
            return null;
        }
    }

    // Sections that had students enrolled during the school year
    public function countSectionsActiveBetween(string $start, string $end): ?int
    {
        try {
            $stmt = $this->db->prepare("
            SELECT COUNT(DISTINCT section_id) AS total
            FROM tbl_student_enrollments
            WHERE enrolled_at BETWEEN ? AND ?
        ");
            $stmt->bind_param("ss", $start, $end);
            $stmt->execute();
            return (int) $stmt->get_result()->fetch_assoc()['total'];
        } catch (\mysqli_sql_exception $e) {
            return null;
        }
    }

    public function getSectionsPerGradeActiveBetween(string $start, string $end): ?array
    {
        try {
            $stmt = $this->db->prepare("
            SELECT gl.id, gl.name AS grade_name, COUNT(DISTINCT se.section_id) AS total
            FROM tbl_grade_level gl
            LEFT JOIN tbl_sections sec ON sec.grade_level_id = gl.id
            LEFT JOIN tbl_student_enrollments se
                   ON se.section_id = sec.id
                  AND se.enrolled_at BETWEEN ? AND ?
            GROUP BY gl.id, gl.name
            ORDER BY gl.name ASC
        ");
            $stmt->bind_param("ss", $start, $end);
            $stmt->execute();
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } catch (\mysqli_sql_exception $e) {
            return null;
        }
    }

    // List for the Sections modal. With a school year: only sections that had
// enrollments in it. Without: every section.
    public function getSectionsList($start = null, $end = null): array
    {
        try {
            if ($start && $end) {
                $stmt = $this->db->prepare("
                SELECT sec.id, sec.section_name, gl.name AS grade_name,
                       COUNT(DISTINCT se.student_id) AS students
                FROM tbl_sections sec
                JOIN tbl_grade_level gl ON gl.id = sec.grade_level_id
                JOIN tbl_student_enrollments se
                  ON se.section_id = sec.id AND se.enrolled_at BETWEEN ? AND ?
                GROUP BY sec.id, sec.section_name, gl.name
                ORDER BY gl.name ASC, sec.section_name ASC
            ");
                $stmt->bind_param("ss", $start, $end);
                $stmt->execute();
                return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
            }

            $res = $this->db->query("
            SELECT sec.id, sec.section_name, gl.name AS grade_name,
                   COUNT(st.id) AS students
            FROM tbl_sections sec
            JOIN tbl_grade_level gl ON gl.id = sec.grade_level_id
            LEFT JOIN tbl_students st ON st.section_id = sec.id
            GROUP BY sec.id, sec.section_name, gl.name
            ORDER BY gl.name ASC, sec.section_name ASC
        ");
            return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        } catch (\mysqli_sql_exception $e) {
            return [];
        }
    }

    // ============================================================
    // DASHBOARD — Academic Structure card (sections per grade level)
    // ============================================================
    public function getSectionsPerGrade(): array
    {
        $result = $this->db->query("
            SELECT gl.id, gl.name AS grade_name, COUNT(sec.id) AS total
            FROM tbl_grade_level gl
            LEFT JOIN tbl_sections sec ON sec.grade_level_id = gl.id
            GROUP BY gl.id, gl.name
            ORDER BY gl.name ASC
        ");
        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    // ============================================================
    // DASHBOARD — System Status card
    // database : a real query against the DB
    // lms      : always online if this page is rendering
    // storage  : uploads folder exists + is writable (+ free space)
    // ============================================================
    public function getSystemStatus(string $uploadDir): array
    {
        $dbOnline = false;
        try {
            $dbOnline = (bool) $this->db->query("SELECT 1");
        } catch (\mysqli_sql_exception $e) {
            $dbOnline = false;
        }

        $storageOnline = is_dir($uploadDir) && is_writable($uploadDir);
        $freeBytes = $storageOnline ? @disk_free_space($uploadDir) : false;
        $storageDetail = $storageOnline
            ? ($freeBytes !== false ? round($freeBytes / 1073741824, 1) . ' GB free' : 'Writable')
            : 'Uploads folder not writable';

        return [
            ['label' => 'Database', 'online' => $dbOnline, 'detail' => $dbOnline ? 'Connected' : 'Not responding'],
            ['label' => 'LMS', 'online' => true, 'detail' => 'Running'],
            ['label' => 'Storage', 'online' => $storageOnline, 'detail' => $storageDetail],
        ];
    }
}