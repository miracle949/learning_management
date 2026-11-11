<?php
require_once "../core/Model.php";

class Admin extends Model
{
    // ─── NEW: private helper for activity log timestamps ───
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
    // ACTIVITY LOGS — pulls from existing tables, no new table needed
    // (moved here from SuperAdmin.php so the Admin dashboard can use it)
    // ============================================================
    public function getActivityLogs($limit = 15)
    {
        $sql = "
    SELECT * FROM (

        SELECT
            'module_created' AS action,
            CONCAT(COALESCE(u.name, 'A teacher'), ' created module ', im.title, ' in ', s.subject_name) AS description,
            'teacher' AS role,
            COALESCE(u.name, 'Unknown') AS user_name,
            im.created_at AS created_at
        FROM tbl_interactive_modules im
        JOIN tbl_subjects s      ON s.id = im.subject_id
        LEFT JOIN tbl_teachers t ON t.id = im.teacher_id
        LEFT JOIN tbl_users u    ON u.id = t.user_id

        UNION ALL

        SELECT
            'activity_submitted' AS action,
            CONCAT(u.name, ' submitted assignment ', a.title, ' in ', s.subject_name) AS description,
            'student' AS role,
            u.name AS user_name,
            asub.submitted_at AS created_at
        FROM tbl_assignment_submissions asub
        JOIN tbl_assignments a ON a.id  = asub.assignment_id
        JOIN tbl_subjects s    ON s.id  = a.subject_id
        JOIN tbl_students st   ON st.id = asub.student_id
        JOIN tbl_users u       ON u.id  = st.user_id

        UNION ALL

        SELECT
            CASE WHEN (SUM(qr.is_correct) / COUNT(*)) >= 0.75 THEN 'quiz_passed' ELSE 'quiz_submitted' END AS action,
            CONCAT(
                u.name,
                CASE WHEN (SUM(qr.is_correct) / COUNT(*)) >= 0.75 THEN ' passed' ELSE ' submitted' END,
                ' quiz (', qr.quiz_title, ') in ', s.subject_name,
                ' (', SUM(qr.is_correct), '/', COUNT(*), ')'
            ) AS description,
            'student' AS role,
            u.name AS user_name,
            MAX(qr.taken_at) AS created_at
        FROM tbl_quiz_results qr
        JOIN tbl_lessons l               ON l.id  = qr.lesson_id
        JOIN tbl_interactive_modules im  ON im.id = l.interactive_module_id
        JOIN tbl_subjects s              ON s.id  = im.subject_id
        JOIN tbl_students st             ON st.id = qr.student_id
        JOIN tbl_users u                 ON u.id  = st.user_id
        GROUP BY qr.student_id, qr.lesson_id, qr.quiz_id, u.name, s.subject_name

        UNION ALL

        SELECT
            'activity_submitted' AS action,
            CONCAT(u.name, ' submitted activity in ', s.subject_name) AS description,
            'student' AS role,
            u.name AS user_name,
            act_sub.submitted_at AS created_at
        FROM tbl_activity_submissions act_sub
        JOIN tbl_interactive_contents ic ON ic.id = act_sub.content_id
        JOIN tbl_lessons l               ON l.id  = ic.lesson_id
        JOIN tbl_interactive_modules im  ON im.id = l.interactive_module_id
        JOIN tbl_subjects s              ON s.id  = im.subject_id
        JOIN tbl_students st             ON st.id = act_sub.student_id
        JOIN tbl_users u                 ON u.id  = st.user_id

        UNION ALL

        SELECT
            'subject_created' AS action,
            CONCAT('Subject ', s.subject_name, ' was created · ', COALESCE(gl.name, '')) AS description,
            'admin' AS role,
            'Admin' AS user_name,
            s.created_at AS created_at
        FROM tbl_subjects s
        LEFT JOIN tbl_grade_level gl ON gl.id = s.grade_level_id
        WHERE s.created_at IS NOT NULL

        UNION ALL

        SELECT
            'subject_updated' AS action,
            CONCAT('Subject ', s.subject_name, ' was updated · ', COALESCE(gl.name, '')) AS description,
            'admin' AS role,
            'Admin' AS user_name,
            s.updated_at AS created_at
        FROM tbl_subjects s
        LEFT JOIN tbl_grade_level gl ON gl.id = s.grade_level_id
                WHERE s.updated_at IS NOT NULL
          AND s.updated_at <> s.created_at

        UNION ALL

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
            MAX(se.enrolled_at) AS created_at
        FROM tbl_student_enrollments se
        JOIN tbl_subjects s   ON s.id   = se.subject_id
        JOIN tbl_sections sec ON sec.id = se.section_id
        GROUP BY se.subject_id, se.section_id,
                 DATE_FORMAT(se.enrolled_at, '%Y-%m-%d %H:%i'),
                 s.subject_name, sec.section_name
        HAVING COUNT(DISTINCT se.student_id) > 1

    ) AS combined
    WHERE created_at IS NOT NULL
    ORDER BY created_at DESC
    LIMIT ?
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        $logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        // student password reset requests (+ teacher approve / reject)
        $logs = array_merge($logs, $this->getPasswordResetActivityLogs($limit));
        usort($logs, fn($a, $b) => strtotime($b['created_at']) <=> strtotime($a['created_at']));
        $logs = array_slice($logs, 0, $limit);

        foreach ($logs as &$log) {
            $log['time_ago'] = $this->timeAgo($log['created_at']);
        }
        unset($log);

        return $logs;
    }

    // ============================================================
    // ACTIVITY LOG SOURCE — student password reset requests
    // Safe if tbl_password_reset_requests doesn't exist yet.
    // ============================================================
    private function getPasswordResetActivityLogs(int $limit = 50): array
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

            // 1) the student's request
            $logs[] = [
                'action' => 'password_reset_requested',
                'description' => $r['student_name'] . ' requested a password reset' . $section,
                'role' => 'student',
                'user_name' => $r['student_name'],
                'target' => 'tbl_password_reset_requests',
                'status' => $pending ? 'Review' : 'Success',
                'created_at' => $r['requested_at'],
            ];

            // 2) the teacher's decision
            if (!$pending && !empty($r['handled_at'])) {
                $approved = $r['status'] === 'approved';
                $handler = $r['handler_name'] ?: 'An admin';

                $logs[] = [
                    'action' => $approved ? 'password_reset_approved' : 'password_reset_rejected',
                    'description' => $handler . ($approved ? ' approved' : ' rejected') . ' the password reset request of '
                        . $r['student_name'] . $section,
                    'role' => 'admin',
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
// GRADES (Reports) — per student, per subject, from quiz results
// ============================================================
    public function getStudentGradesReport($dateFrom = '', $dateTo = '', int $limit = 5000, int $offset = 0): array
    {
        $where = ["u.role = 'student'"];
        $params = [];
        $types = '';

        if ($dateFrom !== '' && $dateTo !== '') {
            $where[] = "DATE(qr.taken_at) BETWEEN ? AND ?";
            $params[] = $dateFrom;
            $params[] = $dateTo;
            $types .= 'ss';
        }
        $whereClause = implode(' AND ', $where);

        $sql = "
        SELECT st.id AS student_id,
               st.student_LRN,
               u.name,
               gl.name AS grade_level,
               sec.section_name,
               s.subject_name,
               COUNT(DISTINCT CONCAT(qr.lesson_id, '-', qr.quiz_id)) AS quizzes_taken,
               SUM(qr.is_correct) AS correct_items,
               COUNT(*) AS total_items,
               ROUND(SUM(qr.is_correct) / COUNT(*) * 100, 1) AS grade_percent,
               MAX(qr.taken_at) AS last_taken
        FROM tbl_quiz_results qr
        JOIN tbl_lessons l              ON l.id  = qr.lesson_id
        JOIN tbl_interactive_modules im ON im.id = l.interactive_module_id
        JOIN tbl_subjects s             ON s.id  = im.subject_id
        JOIN tbl_students st            ON st.id = qr.student_id
        JOIN tbl_users u                ON u.id  = st.user_id
        JOIN tbl_grade_level gl         ON gl.id = st.grade_level_id
        JOIN tbl_sections sec           ON sec.id = st.section_id
        WHERE $whereClause
        GROUP BY st.id, st.student_LRN, u.name, gl.name, sec.section_name, s.id, s.subject_name
        ORDER BY gl.name ASC, sec.section_name ASC, u.name ASC, s.subject_name ASC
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

    // ── School years ──
    public function getAcademicYears(): array
    {
        try {
            $res = $this->db->query("SELECT * FROM tbl_academic_years ORDER BY start_date DESC");
            return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
        } catch (\mysqli_sql_exception $e) {
            return [];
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

    public function countStudentsByStatus(string $status): int
    {
        // No approval workflow exists in this schema — every student row is active.
        return 0;
    }

    public function getTotalStudents()
    {
        $result = $this->db->query("
        SELECT COUNT(*) AS total 
        FROM tbl_students s 
        JOIN tbl_users u ON s.user_id = u.id 
        WHERE u.role = 'student'
    ");
        return (int) $result->fetch_assoc()['total'];
    }

    public function getTotalTeachers()
    {
        $result = $this->db->query("SELECT COUNT(*) AS total FROM tbl_teachers t JOIN tbl_users u ON t.user_id = u.id WHERE u.role = 'teacher'");
        return (int) $result->fetch_assoc()['total'];
    }

    public function getTotalPendingApprovals()
    {
        // No approval workflow exists in this schema — nothing is ever pending.
        return 0;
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

    public function getPendingStudents()
    {
        // No approval workflow exists in this schema.
        return [];
    }

    /**
     * Import the masterlist CSV.
     *
     * The WHOLE file is validated first. If any row has a problem
     * (LRN not exactly 12 digits, grade level that doesn't exist such as
     * "Grade 13", duplicate LRN in the file, missing name), NOTHING is
     * imported and the problems are returned so the admin can fix the file.
     */
    public function importMasterlistFromCSV(string $filePath, string $schoolYear): array
    {
        $maxErrorsShown = 20;

        try {
            if (($handle = fopen($filePath, "r")) === false) {
                return ['success' => false, 'message' => 'Could not open uploaded file.'];
            }

            $header = fgetcsv($handle);
            if (!$header || count(array_filter($header, fn($h) => trim((string) $h) !== '')) === 0) {
                fclose($handle);
                return ['success' => false, 'message' => 'The file is empty. Please check it and try again.'];
            }

            // Normalise headers: strip Excel BOM, trim, lowercase
            $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
            $headerLower = array_map(fn($h) => str_replace(' ', '_', strtolower(trim((string) $h))), $header);
            $colIndex = array_flip($headerLower);

            $findCol = function (array $names) use ($colIndex) {
                foreach ($names as $n) {
                    if (array_key_exists($n, $colIndex)) {
                        return $colIndex[$n];
                    }
                }
                return null;
            };

            $lrnCol = $findCol(['student_lrn', 'lrn']);
            $firstCol = $findCol(['first_name', 'firstname']);
            $lastCol = $findCol(['last_name', 'lastname']);
            $middleCol = $findCol(['middle_name', 'middlename']);
            $gradeCol = $findCol(['grade_level_id', 'grade_level', 'grade']);
            $sectionIdCol = $findCol(['section_id']);
            $sectionNameCol = $findCol(['section', 'section_name']);
            $strandCol = $findCol(['strand']);
            $syCol = $findCol(['school_year', 'sy']);
            $emailCol = $findCol(['email', 'email_address']);

            $missing = [];
            if ($lrnCol === null)
                $missing[] = 'LRN';
            if ($firstCol === null)
                $missing[] = 'First Name';
            if ($lastCol === null)
                $missing[] = 'Last Name';
            if ($gradeCol === null)
                $missing[] = 'Grade Level';
            if ($missing) {
                fclose($handle);
                return ['success' => false, 'message' => 'Your file is missing these columns: ' . implode(', ', $missing) . '.'];
            }

            // ---- Grade levels from the database ----
            $gradeLevels = $this->db->query("SELECT id, name FROM tbl_grade_level")->fetch_all(MYSQLI_ASSOC);
            $gradeById = [];
            $gradeByNumber = [];
            $gradeByName = [];
            foreach ($gradeLevels as $gl) {
                $gradeById[(int) $gl['id']] = $gl['name'];
                $gradeByName[strtolower(trim($gl['name']))] = (int) $gl['id'];
                if (preg_match('/(\d+)/', $gl['name'], $m)) {
                    $gradeByNumber[(int) $m[1]] = (int) $gl['id'];
                }
            }
            $allowedGrades = implode(' and ', array_values($gradeById));

            $resolveGrade = function (string $raw) use ($gradeById, $gradeByNumber, $gradeByName): ?int {
                $v = strtolower(trim($raw));
                if ($v === '')
                    return null;
                if (isset($gradeByName[$v]))
                    return $gradeByName[$v];
                if (ctype_digit($v)) {
                    $n = (int) $v;
                    if (isset($gradeById[$n]))
                        return $n;
                    if (isset($gradeByNumber[$n]))
                        return $gradeByNumber[$n];
                    return null;
                }
                if (preg_match('/^(?:grade|g)\s*-?\s*(\d+)$/', $v, $m)) {
                    return $gradeByNumber[(int) $m[1]] ?? null;
                }
                return null;
            };

            // ---- Sections from the database (match by ID or by name) ----
            $sectionsById = [];
            $sectionsByName = [];
            $secRows = $this->db->query("SELECT id, section_name, grade_level_id FROM tbl_sections")->fetch_all(MYSQLI_ASSOC);
            foreach ($secRows as $sec) {
                $sectionsById[(int) $sec['id']] = $sec;
                // squash extra spaces so "CSS  12-3" still matches "CSS 12-3"
                $key = strtolower(preg_replace('/\s+/', ' ', trim($sec['section_name'])));
                $sectionsByName[$key] = $sec;
            }

            // ---------- PASS 1: validate every row, write nothing ----------
            $rows = [];
            $errors = [];
            $seenLrns = [];
            $line = 1;

            while (($row = fgetcsv($handle)) !== false) {
                $line++;
                if (count(array_filter($row, fn($c) => trim((string) $c) !== '')) === 0) {
                    continue;
                }

                $lrn = preg_replace('/\s+/', '', (string) ($row[$lrnCol] ?? ''));
                $firstName = trim((string) ($row[$firstCol] ?? ''));
                $lastName = trim((string) ($row[$lastCol] ?? ''));
                $middleName = $middleCol !== null ? trim((string) ($row[$middleCol] ?? '')) : '';
                $gradeRaw = trim((string) ($row[$gradeCol] ?? ''));
                $sectionIdRaw = $sectionIdCol !== null ? trim((string) ($row[$sectionIdCol] ?? '')) : '';
                $sectionNameRaw = $sectionNameCol !== null ? trim((string) ($row[$sectionNameCol] ?? '')) : '';
                $strand = $strandCol !== null ? trim((string) ($row[$strandCol] ?? '')) : '';
                $rowSy = $syCol !== null ? trim((string) ($row[$syCol] ?? '')) : '';

                $email = $emailCol !== null ? trim((string) ($row[$emailCol] ?? '')) : '';
                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $rowErrors[] = "email \"$email\" is not valid";
                }

                $rowErrors = [];

                // LRN
                if ($lrn === '') {
                    $rowErrors[] = 'no LRN';
                } elseif (!preg_match('/^\d{12}$/', $lrn)) {
                    $rowErrors[] = preg_match('/^\d+$/', $lrn)
                        ? "LRN $lrn should have 12 numbers (it has " . strlen($lrn) . ")"
                        : "LRN $lrn should only have numbers (12 numbers)";
                } elseif (isset($seenLrns[$lrn])) {
                    $rowErrors[] = "LRN $lrn is used twice (same as row {$seenLrns[$lrn]})";
                } else {
                    $seenLrns[$lrn] = $line;
                }

                // Name
                if ($firstName === '' || $lastName === '') {
                    $rowErrors[] = 'first name or last name is missing';
                }

                // Grade level
                $gradeLevelId = null;
                if ($gradeRaw === '') {
                    $rowErrors[] = 'no grade level';
                } else {
                    $gradeLevelId = $resolveGrade($gradeRaw);
                    if ($gradeLevelId === null) {
                        $shown = ctype_digit($gradeRaw) && (int) $gradeRaw > 2 ? "Grade $gradeRaw" : $gradeRaw;
                        $rowErrors[] = "\"$shown\" is not a grade level here (only $allowedGrades)";
                    }
                }

                // Section (by ID first, otherwise by name)
                $sectionId = null;
                $secRow = null;
                if ($sectionIdRaw !== '') {
                    if (ctype_digit($sectionIdRaw) && isset($sectionsById[(int) $sectionIdRaw])) {
                        $secRow = $sectionsById[(int) $sectionIdRaw];
                    } else {
                        $rowErrors[] = "section ID \"$sectionIdRaw\" does not exist";
                    }
                } elseif ($sectionNameRaw !== '') {
                    $key = strtolower(preg_replace('/\s+/', ' ', $sectionNameRaw));
                    $secRow = $sectionsByName[$key] ?? null;
                    if (!$secRow) {
                        $rowErrors[] = "section \"$sectionNameRaw\" does not exist (create it first in Sections)";
                    }
                }
                if ($secRow) {
                    if ($gradeLevelId && (int) $secRow['grade_level_id'] !== $gradeLevelId) {
                        $rowErrors[] = "section \"{$secRow['section_name']}\" is not a " . ($gradeById[$gradeLevelId] ?? 'that grade') . " section";
                    } else {
                        $sectionId = (int) $secRow['id'];
                    }
                }

                if ($sectionIdCol === null && $sectionNameCol === null)
                    $missing[] = 'Section';

                if ($sectionId === null && !$rowErrors) {
                    $rowErrors[] = 'no section (add a Section column, e.g. CSS 12-3)';
                }

                if ($rowErrors) {
                    $errors[] = "Row $line: " . implode('; ', $rowErrors) . '.';
                    continue;
                }

                $rows[] = [
                    'lrn' => $lrn,
                    'first' => $firstName,
                    'last' => $lastName,
                    'middle' => $middleName,
                    'email' => $email,
                    'grade' => $gradeLevelId,
                    'section' => $sectionId,
                    'strand' => $strand,
                    'sy' => $rowSy !== '' ? $rowSy : $schoolYear,
                ];
            }
            fclose($handle);

            if ($errors) {
                $total = count($errors);
                $shownErrors = array_slice($errors, 0, $maxErrorsShown);
                if ($total > $maxErrorsShown) {
                    $shownErrors[] = '…and ' . ($total - $maxErrorsShown) . ' more.';
                }
                return [
                    'success' => false,
                    'message' => "Nothing was uploaded. Please fix " . ($total === 1 ? "this 1 row" : "these $total rows") . " and try again:",
                    'errors' => $shownErrors,
                ];
            }

            if (!$rows) {
                return ['success' => false, 'message' => 'The file has no students in it.'];
            }

            // ---------- PASS 2: everything is valid -> save all rows ----------
            $inserted = 0;
            $updated = 0;
            $gradeSectionCounts = [];

            $stmt = $this->db->prepare("
                INSERT INTO tbl_master_lrn
                    (student_LRN, first_name, last_name, middle_name, email, grade_level_id, section_id, strand, school_year, enrollment_status, imported_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active', NOW())
                ON DUPLICATE KEY UPDATE
                    first_name = VALUES(first_name),
                    last_name = VALUES(last_name),
                    middle_name = VALUES(middle_name),
                    email = COALESCE(NULLIF(VALUES(email), ''), email),
                    grade_level_id = VALUES(grade_level_id),
                    section_id = VALUES(section_id),
                    strand = VALUES(strand),
                    school_year = VALUES(school_year),
                    updated_at = NOW()
            ");
            if (!$stmt) {
                return ['success' => false, 'message' => 'Prepare failed: ' . $this->db->error];
            }

            $this->db->begin_transaction();
            foreach ($rows as $r) {
                $stmt->bind_param(
                    "sssssiiss",
                    $r['lrn'],
                    $r['first'],
                    $r['last'],
                    $r['middle'],
                    $r['email'],
                    $r['grade'],
                    $r['section'],
                    $r['strand'],
                    $r['sy']
                );

                if (!$stmt->execute()) {
                    $this->db->rollback();
                    return [
                        'success' => false,
                        'message' => "Nothing was uploaded. Something went wrong while saving LRN {$r['lrn']}. Please try again.",
                    ];
                }

                if ($stmt->affected_rows === 1) {
                    $inserted++;
                } elseif ($stmt->affected_rows === 2) {
                    $updated++;
                }

                if (($stmt->affected_rows === 1 || $stmt->affected_rows === 2) && $r['grade'] && $r['section']) {
                    $key = $r['grade'] . '_' . $r['section'];
                    if (!isset($gradeSectionCounts[$key])) {
                        $gradeSectionCounts[$key] = [
                            'grade_level_id' => (int) $r['grade'],
                            'section_id' => (int) $r['section'],
                            'count' => 0,
                        ];
                    }
                    $gradeSectionCounts[$key]['count']++;
                }
            }
            $this->db->commit();

            return [
                'success' => true,
                'inserted' => $inserted,
                'updated' => $updated,
                'skipped' => 0,
                'errors' => [],
                'grade_section_counts' => array_values($gradeSectionCounts),
            ];

        } catch (\Throwable $e) {
            try {
                $this->db->rollback();
            } catch (\Throwable $ignored) {
            }
            return [
                'success' => false,
                'message' => 'Something went wrong while uploading. Please try again.',
            ];
        }
    }

    public function matchStudentAgainstMasterlist(string $lrn): ?array
    {
        $stmt = $this->db->prepare("
        SELECT * FROM tbl_master_lrn 
        WHERE student_LRN = ? AND is_matched = 0
    ");
        $stmt->bind_param("s", $lrn);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc(); // null if no match
    }

    public function getRecentEnrollments($limit = 5, $start = null, $end = null)
    {
        // Newly registered students (not "opened a subject")
        $where = ($start && $end) ? "AND st.created_at BETWEEN ? AND ?" : "";
        $stmt = $this->db->prepare("
        SELECT u.name,
               sec.section_name,
               gl.name AS grade_level,
               st.created_at AS enrolled_at
        FROM tbl_students st
        JOIN tbl_users u        ON u.id = st.user_id
        JOIN tbl_sections sec   ON sec.id = st.section_id
        JOIN tbl_grade_level gl ON gl.id = st.grade_level_id
        WHERE u.role = 'student' $where
        ORDER BY st.created_at DESC
        LIMIT ?
    ");
        if ($where) {
            $stmt->bind_param("ssi", $start, $end, $limit);
        } else {
            $stmt->bind_param("i", $limit);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getRecentAnnouncements($limit = 5, $start = null, $end = null)
    {
        $where = ($start && $end) ? "AND n.created_at BETWEEN ? AND ?" : "";
        $stmt = $this->db->prepare("
        SELECT n.title, n.message, n.created_at,
               s.subject_name, u.name AS teacher_name
        FROM tbl_notifications n
        JOIN tbl_subjects s ON s.id = n.subject_id
        JOIN tbl_users u ON u.id = n.sender_id
        WHERE n.type = 'announcement' $where
        ORDER BY n.created_at DESC LIMIT ?
    ");
        if ($where) {
            $stmt->bind_param("ssi", $start, $end, $limit);
        } else {
            $stmt->bind_param("i", $limit);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getTeacherWorkload($start = null, $end = null)
    {
        $join = "";
        $types = "";
        $params = [];

        if ($start && $end) {
            $join = "INNER JOIN tbl_student_enrollments se
                    ON se.subject_id = ta.subject_id
                   AND se.section_id = ta.section_id
                   AND se.enrolled_at BETWEEN ? AND ?";
            $types = "ss";
            $params = [$start, $end];
        }

        $stmt = $this->db->prepare("
        SELECT u.name AS teacher_name,
               COUNT(DISTINCT CONCAT(ta.subject_id, '-', ta.section_id)) AS class_count
        FROM tbl_teachers t
        JOIN tbl_users u ON t.user_id = u.id
        INNER JOIN tbl_teacher_assignments ta ON ta.teacher_id = t.id
        $join
        WHERE u.role = 'teacher'
        GROUP BY t.id, u.name
        HAVING class_count > 0
        ORDER BY class_count DESC
        LIMIT 5
    ");

        if ($params) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getEnrollmentByGrade($start = null, $end = null)
    {
        $where = "WHERE u.role = 'student'";
        $params = [];
        $types = '';

        if ($start && $end) {
            $where .= " AND EXISTS (SELECT 1 FROM tbl_student_enrollments se
                                WHERE se.student_id = s.id
                                  AND se.enrolled_at BETWEEN ? AND ?)";
            $params = [$start, $end];
            $types = 'ss';
        }

        $stmt = $this->db->prepare("
        SELECT gl.name AS grade_level, COUNT(*) AS total
        FROM tbl_students s
        JOIN tbl_users u        ON s.user_id = u.id
        JOIN tbl_grade_level gl ON s.grade_level_id = gl.id
        JOIN tbl_sections sec   ON s.section_id = sec.id
        $where
        GROUP BY gl.id, gl.name
        ORDER BY gl.name ASC
    ");
        if ($params) {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // ============================================================
    // TEACHERS
    // ============================================================
    public function createTeacher($name, $username, $password, $email = null)
    {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $email = ($email !== null && $email !== '') ? $email : null;

        $stmt = $this->db->prepare("INSERT INTO tbl_users (name, username, email, password, role) VALUES (?, ?, ?, ?, 'teacher')");
        $stmt->bind_param("ssss", $name, $username, $email, $hashed);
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

    public function updateTeacherInfo(int $teacher_id, string $name, string $username, ?string $email = null): void
    {
        $stmt = $this->db->prepare("SELECT user_id FROM tbl_teachers WHERE id = ?");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$row)
            return;
        $user_id = (int) $row['user_id'];
        $email = ($email !== null && $email !== '') ? $email : null;

        $stmt = $this->db->prepare("UPDATE tbl_users SET name = ?, username = ?, email = ? WHERE id = ?");
        $stmt->bind_param("sssi", $name, $username, $email, $user_id);
        $stmt->execute();
        $stmt->close();
    }

    // true if another account already uses this email.
// Pass the teacher's id when editing so their own email doesn't count; 0 when creating.
    public function emailExists(string $email, int $excludeTeacherId = 0): bool
    {
        $stmt = $this->db->prepare("
        SELECT u.id FROM tbl_users u
        WHERE u.email = ?
          AND u.id <> COALESCE((SELECT user_id FROM tbl_teachers WHERE id = ?), 0)
        LIMIT 1
    ");
        $stmt->bind_param("si", $email, $excludeTeacherId);
        $stmt->execute();
        return (bool) $stmt->get_result()->fetch_assoc();
    }

    // true if a different user already uses this email
    public function emailTakenByOtherUser(string $email, int $excludeUserId): bool
    {
        $stmt = $this->db->prepare("SELECT id FROM tbl_users WHERE email = ? AND id <> ? LIMIT 1");
        $stmt->bind_param("si", $email, $excludeUserId);
        $stmt->execute();
        return (bool) $stmt->get_result()->fetch_assoc();
    }

    public function deleteTeacherAssignments(int $teacher_id): void
    {
        $stmt = $this->db->prepare("DELETE FROM tbl_teacher_assignments WHERE teacher_id = ?");
        $stmt->bind_param("i", $teacher_id);
        $stmt->execute();
        $stmt->close();
    }

    // ============================================================
    // TEACHER FORGOT-PASSWORD (admin resets)
    // ============================================================
    public const TEACHER_DEFAULT_PASSWORD = '12345678';

    public function ensureTeacherPasswordSchema(): void
    {
        if (!empty($_SESSION['_tpr_schema_ok'])) {
            return;
        }
        try {
            $this->db->query("
                CREATE TABLE IF NOT EXISTS tbl_teacher_password_requests (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    user_id INT NOT NULL,
                    teacher_id INT NOT NULL,
                    status VARCHAR(15) NOT NULL DEFAULT 'pending',
                    requested_ip VARCHAR(45) NULL,
                    requested_at DATETIME NOT NULL,
                    handled_by INT NULL,
                    handled_at DATETIME NULL,
                    INDEX idx_teacher_status (teacher_id, status)
                )
            ");
            $col = $this->db->query("SHOW COLUMNS FROM tbl_users LIKE 'password_changed_at'");
            if ($col && $col->num_rows === 0) {
                $this->db->query("ALTER TABLE tbl_users ADD COLUMN password_changed_at DATETIME NULL DEFAULT NULL");
            }
            $_SESSION['_tpr_schema_ok'] = 1;
        } catch (\Throwable $e) {
            error_log('[ensureTeacherPasswordSchema] ' . $e->getMessage());
        }
    }

    // Call this from the login page's "Forgot password" form (by username).
    // Always safe to call: returns false if no such teacher, true otherwise.
    public function createTeacherPasswordRequest(string $username): bool
    {
        $this->ensureTeacherPasswordSchema();

        $stmt = $this->db->prepare("
            SELECT t.id AS teacher_id, u.id AS user_id
            FROM tbl_teachers t
            JOIN tbl_users u ON u.id = t.user_id
            WHERE u.username = ? AND u.role = 'teacher'
            LIMIT 1
        ");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $t = $stmt->get_result()->fetch_assoc();
        if (!$t) {
            return false;
        }

        $chk = $this->db->prepare("SELECT id FROM tbl_teacher_password_requests WHERE teacher_id = ? AND status = 'pending' LIMIT 1");
        $chk->bind_param("i", $t['teacher_id']);
        $chk->execute();
        if ($chk->get_result()->fetch_assoc()) {
            return true; // already waiting
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $ins = $this->db->prepare("
            INSERT INTO tbl_teacher_password_requests (user_id, teacher_id, status, requested_ip, requested_at)
            VALUES (?, ?, 'pending', ?, NOW())
        ");
        $ins->bind_param("iis", $t['user_id'], $t['teacher_id'], $ip);
        $ins->execute();
        return true;
    }

    public function getTeacherPasswordRequests(bool $pending = true, int $limit = 100): array
    {
        $this->ensureTeacherPasswordSchema();

        $statusSql = $pending ? "r.status = 'pending'" : "r.status <> 'pending'";
        $order = $pending ? "r.requested_at ASC" : "r.handled_at DESC";

        $stmt = $this->db->prepare("
            SELECT r.id, r.status, r.requested_at, r.handled_at,
                   u.name AS teacher_name, u.username
            FROM tbl_teacher_password_requests r
            JOIN tbl_users u ON u.id = r.user_id
            WHERE $statusSql
            ORDER BY $order
            LIMIT ?
        ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Resets a teacher to the default password. $requestId (optional) marks that request approved.
    // Returns ['teacher_name','username','temp_password'] or null.
    public function resetTeacherPassword(int $teacherId, int $adminUserId, ?int $requestId = null): ?array
    {
        $this->ensureTeacherPasswordSchema();

        $stmt = $this->db->prepare("
            SELECT u.id AS user_id, u.name, u.username
            FROM tbl_teachers t
            JOIN tbl_users u ON u.id = t.user_id
            WHERE t.id = ? AND u.role = 'teacher'
            LIMIT 1
        ");
        $stmt->bind_param("i", $teacherId);
        $stmt->execute();
        $t = $stmt->get_result()->fetch_assoc();
        if (!$t) {
            return null;
        }

        $hash = password_hash(self::TEACHER_DEFAULT_PASSWORD, PASSWORD_DEFAULT);
        $userId = (int) $t['user_id'];

        $this->db->begin_transaction();
        try {
            $upd = $this->db->prepare("UPDATE tbl_users SET password = ?, password_changed_at = NULL WHERE id = ? AND role = 'teacher'");
            $upd->bind_param("si", $hash, $userId);
            $upd->execute();

            // close this request, and any other pending one for the same teacher
            $done = $this->db->prepare("
                UPDATE tbl_teacher_password_requests
                SET status = 'approved', handled_by = ?, handled_at = NOW()
                WHERE teacher_id = ? AND status = 'pending'
            ");
            $done->bind_param("ii", $adminUserId, $teacherId);
            $done->execute();

            // direct reset (no pending request existed) → record it so it shows in history
            if ($done->affected_rows === 0) {
                $log = $this->db->prepare("
                    INSERT INTO tbl_teacher_password_requests
                        (user_id, teacher_id, status, requested_at, handled_by, handled_at)
                    VALUES (?, ?, 'approved', NOW(), ?, NOW())
                ");
                $log->bind_param("iii", $userId, $teacherId, $adminUserId);
                $log->execute();
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            error_log('[resetTeacherPassword] ' . $e->getMessage());
            return null;
        }

        return [
            'teacher_name' => $t['name'],
            'username' => $t['username'],
            'temp_password' => self::TEACHER_DEFAULT_PASSWORD,
        ];
    }

    // ============================================================
// STUDENT PASSWORD RESET REQUESTS (admin approves / rejects)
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

    // Pending (oldest first) or history (newest first) — ALL sections
    public function getStudentPasswordRequests(bool $pending = true, int $limit = 100): array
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
        ORDER BY $order
        LIMIT ?
    ");
        $stmt->bind_param("i", $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function countPendingStudentPasswordRequests(): int
    {
        $this->ensurePasswordResetSchema();
        $res = $this->db->query("SELECT COUNT(*) AS total FROM tbl_password_reset_requests WHERE status = 'pending'");
        return (int) ($res->fetch_assoc()['total'] ?? 0);
    }

    // Returns ['student_name','lrn','temp_password'] or null if already handled.
    public function approveStudentPasswordReset(int $requestId, int $adminUserId): ?array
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
            LIMIT 1 FOR UPDATE
        ");
            $stmt->bind_param("i", $requestId);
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

            $userId = (int) $req['user_id'];
            $upd = $this->db->prepare("
            UPDATE tbl_users SET password = ?, password_changed_at = NULL
            WHERE id = ? AND role = 'student'
        ");
            $upd->bind_param("si", $hash, $userId);
            $upd->execute();

            $done = $this->db->prepare("
            UPDATE tbl_password_reset_requests
            SET status = 'approved', handled_by = ?, handled_at = NOW()
            WHERE id = ? AND status = 'pending'
        ");
            $done->bind_param("ii", $adminUserId, $requestId);
            $done->execute();

            $this->db->commit();

            return [
                'student_name' => $req['student_name'],
                'lrn' => $req['student_LRN'],
                'temp_password' => $temp,
            ];
        } catch (\Throwable $e) {
            $this->db->rollback();
            error_log('[approveStudentPasswordReset] ' . $e->getMessage());
            return null;
        }
    }

    public function rejectStudentPasswordReset(int $requestId, int $adminUserId): bool
    {
        $this->ensurePasswordResetSchema();
        $stmt = $this->db->prepare("
        UPDATE tbl_password_reset_requests
        SET status = 'rejected', handled_by = ?, handled_at = NOW()
        WHERE id = ? AND status = 'pending'
    ");
        $stmt->bind_param("ii", $adminUserId, $requestId);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }

    public function rejectTeacherPasswordRequest(int $requestId, int $adminUserId): bool
    {
        $this->ensureTeacherPasswordSchema();
        $stmt = $this->db->prepare("
            UPDATE tbl_teacher_password_requests
            SET status = 'rejected', handled_by = ?, handled_at = NOW()
            WHERE id = ? AND status = 'pending'
        ");
        $stmt->bind_param("ii", $adminUserId, $requestId);
        $stmt->execute();
        return $stmt->affected_rows === 1;
    }

    public function getTeacherIdByRequest(int $requestId): int
    {
        $stmt = $this->db->prepare("SELECT teacher_id FROM tbl_teacher_password_requests WHERE id = ? AND status = 'pending' LIMIT 1");
        $stmt->bind_param("i", $requestId);
        $stmt->execute();
        return (int) ($stmt->get_result()->fetch_assoc()['teacher_id'] ?? 0);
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
            if ((int) $row['class_count'] > 0)
                $active++;
            else
                $inactive++;
        }

        return ['total' => $active + $inactive, 'active' => $active, 'inactive' => $inactive];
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

    public function getMasterlistStatusCounts($start = null, $end = null): array
    {
        $where = ($start && $end) ? "WHERE imported_at BETWEEN ? AND ?" : "";
        $stmt = $this->db->prepare("
        SELECT
            SUM(CASE WHEN is_matched = 1 THEN 1 ELSE 0 END) AS enrolled,
            SUM(CASE WHEN is_matched = 0 THEN 1 ELSE 0 END) AS pending
        FROM tbl_master_lrn
        $where
    ");
        if ($where) {
            $stmt->bind_param("ss", $start, $end);
        }
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return [
            'enrolled' => (int) ($row['enrolled'] ?? 0),
            'pending' => (int) ($row['pending'] ?? 0),
        ];
    }

    public function getRecentPendingMasterlist(int $limit = 5, $start = null, $end = null): array
    {
        $where = ($start && $end) ? "AND ml.imported_at BETWEEN ? AND ?" : "";
        $stmt = $this->db->prepare("
        SELECT ml.student_LRN, ml.first_name, ml.last_name, ml.middle_name,
               gl.name AS grade_level, sec.section_name
        FROM tbl_master_lrn ml
        LEFT JOIN tbl_grade_level gl ON ml.grade_level_id = gl.id
        LEFT JOIN tbl_sections sec ON ml.section_id = sec.id
        WHERE ml.is_matched = 0 $where
        ORDER BY ml.imported_at DESC
        LIMIT ?
    ");
        if ($where) {
            $stmt->bind_param("ssi", $start, $end, $limit);
        } else {
            $stmt->bind_param("i", $limit);
        }
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getAllTeachersFilteredPaginated(
        string $search = '',
        string $grade = '',
        string $section = '',
        string $status = '',
        int $limit = 10,
        int $offset = 0,
        ?string $start = null,
        ?string $end = null,
        string $sort = 'name_asc'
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
                u.username,
                u.email,
                COUNT(DISTINCT ta.id) AS class_count,
                GROUP_CONCAT(
                    DISTINCT CONCAT(s.id, '~~', s.subject_name)
                    ORDER BY s.subject_name SEPARATOR '||'
                ) AS subjects_raw,
                GROUP_CONCAT(
                    DISTINCT sec.section_name
                    ORDER BY gl.name, sec.section_name SEPARATOR '||'
                ) AS sections_raw,
                GROUP_CONCAT(
                    DISTINCT gl.name
                    ORDER BY gl.name SEPARATOR '||'
                ) AS grade_levels_raw,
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
            GROUP BY t.id, u.name, u.username, u.email
        ";

        $outerWhere = [];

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

        // whitelist so nothing user-supplied reaches the SQL
        $orderBy = match ($sort) {
            'newest' => 'teacher_id DESC',
            'name_desc' => 'name DESC',
            default => 'name ASC',
        };

        $sql = "
        SELECT *
        FROM ({$innerSQL}) AS teacher_agg
        {$outerWhereClause}
        ORDER BY {$orderBy}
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

            $row['grade_levels'] = !empty($row['grade_levels_raw'])
                ? explode('||', $row['grade_levels_raw'])
                : [];

            unset($row['subjects_raw'], $row['sections_raw'], $row['grade_levels_raw'], $row['grades_raw']);

            $all[] = $row;
        }

        return array_slice($all, $offset, $limit);
    }

    public function getSectionStats(?string $start = null, ?string $end = null, bool $includeUnused = false): array
    {
        $sql = "
        SELECT sec.id, gl.name AS grade_level
        FROM tbl_sections sec
        JOIN tbl_grade_level gl ON gl.id = sec.grade_level_id
    ";

        if ($start && $end) {
            [$yearSql, $types, $params] = $this->sectionYearClause($start, $end, $includeUnused);
            $stmt = $this->db->prepare($sql . " WHERE " . $yearSql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $result = $this->db->query($sql);
        }

        $total = $g11 = $g12 = 0;
        while ($row = $result->fetch_assoc()) {
            $total++;
            if (stripos($row['grade_level'], '11') !== false)
                $g11++;
            if (stripos($row['grade_level'], '12') !== false)
                $g12++;
        }
        return ['total' => $total, 'grade11' => $g11, 'grade12' => $g12];
    }

    /**
     * IDs of subjects that belong to a school year.
     * $isCurrentYear = also include subjects currently assigned to a teacher
     * or never used yet, so the current year shows everything being offered now.
     */
    public function getSubjectIdsForYear(string $start, string $end, bool $isCurrentYear = false): array
    {
        $sql = "
        SELECT s.id
        FROM tbl_subjects s
        WHERE EXISTS (SELECT 1 FROM tbl_student_enrollments se
                      WHERE se.subject_id = s.id AND se.enrolled_at BETWEEN ? AND ?)
           OR s.created_at BETWEEN ? AND ?";

        if ($isCurrentYear) {
            $sql .= "
           OR EXISTS (SELECT 1 FROM tbl_teacher_assignments ta WHERE ta.subject_id = s.id)
           OR NOT EXISTS (SELECT 1 FROM tbl_student_enrollments se2 WHERE se2.subject_id = s.id)";
        }

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ssss", $start, $end, $start, $end);
        $stmt->execute();
        return array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id'));
    }

    /** Subject IDs that any teacher is assigned to in this section. */
    public function getAssignedSubjectIdsForSection(int $sectionId): array
    {
        $stmt = $this->db->prepare("
        SELECT DISTINCT subject_id
        FROM tbl_teacher_assignments
        WHERE section_id = ?
    ");
        $stmt->bind_param("i", $sectionId);
        $stmt->execute();
        return array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'subject_id'));
    }

    public function getAllSectionsWithDetails(
        string $search = '',
        string $grade = '',
        int $limit = 10,
        int $offset = 0,
        ?string $start = null,
        ?string $end = null,
        bool $includeUnused = false
    ): array {
        $where = ["1=1"];
        $params = [];
        $types = '';

        // Student count (its placeholders come first because it sits in the SELECT)
        if ($start && $end) {
            $countSql = "(SELECT COUNT(*) FROM tbl_students s
                      WHERE s.section_id = sec.id
                        AND (s.created_at BETWEEN ? AND ?
                             OR EXISTS (SELECT 1 FROM tbl_student_enrollments se
                                        WHERE se.student_id = s.id AND se.enrolled_at BETWEEN ? AND ?)))";
            array_push($params, $start, $end, $start, $end);
            $types .= 'ssss';
        } else {
            $countSql = "(SELECT COUNT(*) FROM tbl_students s WHERE s.section_id = sec.id)";
        }

        // School year filter: only sections used in that year
        if ($start && $end) {
            [$yearSql, $yTypes, $yParams] = $this->sectionYearClause($start, $end, $includeUnused);
            $where[] = $yearSql;
            array_push($params, ...$yParams);
            $types .= $yTypes;
        }

        if ($search !== '') {
            $where[] = "sec.section_name LIKE ?";
            $params[] = '%' . $search . '%';
            $types .= 's';
        }
        if ($grade !== '') {
            $where[] = "LOWER(gl.name) = ?";
            $params[] = strtolower($grade);
            $types .= 's';
        }
        $whereClause = implode(' AND ', $where);

        $sql = "
        SELECT sec.id, sec.section_name, gl.id AS grade_level_id, gl.name AS grade_level,
               {$countSql} AS student_count,
               GROUP_CONCAT(DISTINCT u.name ORDER BY u.name SEPARATOR ', ') AS teacher_names
        FROM tbl_sections sec
        JOIN tbl_grade_level gl ON gl.id = sec.grade_level_id
        LEFT JOIN tbl_teacher_assignments ta ON ta.section_id = sec.id
        LEFT JOIN tbl_teachers t ON t.id = ta.teacher_id
        LEFT JOIN tbl_users u ON u.id = t.user_id
        WHERE $whereClause
        GROUP BY sec.id, sec.section_name, gl.id, gl.name
        ORDER BY gl.name ASC, sec.section_name ASC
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

    /**
     * SQL condition: section `sec` was used in the given school year.
     * Used = a student enrolled in a subject, or a student account in this
     * section was created, within the year's dates.
     * $includeUnused = also show brand-new sections nobody has used yet
     * (only for the current school year, so newly created sections still appear).
     */
    private function sectionYearClause(string $start, string $end, bool $includeUnused = false): array
    {
        $sql = "(
        EXISTS (SELECT 1 FROM tbl_student_enrollments se_y
                WHERE se_y.section_id = sec.id AND se_y.enrolled_at BETWEEN ? AND ?)
        OR EXISTS (SELECT 1 FROM tbl_students st_y
                   WHERE st_y.section_id = sec.id AND st_y.created_at BETWEEN ? AND ?)";
        if ($includeUnused) {
            // Sections are permanent: in the CURRENT school year show every section,
            // even if no student is enrolled yet.
            $sql .= "
        OR 1=1";
        }
        $sql .= ")";
        return [$sql, 'ssss', [$start, $end, $start, $end]];
    }

    public function countAllSectionsFiltered(
        string $search = '',
        string $grade = '',
        ?string $start = null,
        ?string $end = null,
        bool $includeUnused = false
    ): int {
        $where = ["1=1"];
        $params = [];
        $types = '';

        if ($start && $end) {
            [$yearSql, $yTypes, $yParams] = $this->sectionYearClause($start, $end, $includeUnused);
            $where[] = $yearSql;
            array_push($params, ...$yParams);
            $types .= $yTypes;
        }
        if ($search !== '') {
            $where[] = "sec.section_name LIKE ?";
            $params[] = '%' . $search . '%';
            $types .= 's';
        }
        if ($grade !== '') {
            $where[] = "LOWER(gl.name) = ?";
            $params[] = strtolower($grade);
            $types .= 's';
        }
        $whereClause = implode(' AND ', $where);

        $sql = "
        SELECT COUNT(*) AS total
        FROM tbl_sections sec
        JOIN tbl_grade_level gl ON gl.id = sec.grade_level_id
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

    public function createSection(string $name, int $gradeLevelId): void
    {
        $stmt = $this->db->prepare("
        INSERT INTO tbl_sections (section_name, grade_level_id)
        VALUES (?, ?)
    ");
        $stmt->bind_param("si", $name, $gradeLevelId);
        $stmt->execute();
    }

    public function updateSection(int $id, string $name, int $gradeLevelId): void
    {
        $stmt = $this->db->prepare("
        UPDATE tbl_sections
        SET section_name = ?, grade_level_id = ?
        WHERE id = ?
    ");
        $stmt->bind_param("sii", $name, $gradeLevelId, $id);
        $stmt->execute();
    }

    public function deleteSection(int $id): bool
    {
        $check = $this->db->prepare("SELECT COUNT(*) AS cnt FROM tbl_students WHERE section_id = ?");
        $check->bind_param("i", $id);
        $check->execute();
        $count = (int) $check->get_result()->fetch_assoc()['cnt'];
        if ($count > 0) {
            return false;
        }
        $stmt = $this->db->prepare("DELETE FROM tbl_sections WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return true;
    }

    public function getAllTeachersForDropdown(): array
    {
        $result = $this->db->query("
        SELECT t.id, u.name
        FROM tbl_teachers t
        JOIN tbl_users u ON u.id = t.user_id
        WHERE u.role = 'teacher'
        ORDER BY u.name ASC
    ");
        return $result->fetch_all(MYSQLI_ASSOC);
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
        GROUP BY t.id, u.name
    ";

        $outerWhere = [];

        if ($search !== '') {
            $outerWhere[] = "(name LIKE ?)";
            $params[] = '%' . $search . '%';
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

        $sql = "SELECT * FROM ({$innerSQL}) AS teacher_agg {$outerWhereClause} ORDER BY name ASC";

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
            $statusLabel = ((int) $row['class_count'] > 0) ? 'Active' : 'Not Active';
            if ($status !== '' && strtolower($status) !== strtolower($statusLabel)) {
                continue;
            }
            $count++;
        }
        return $count;
    }

    // ============================================================
    // STUDENTS
    // ============================================================
    public function getAllStudentsFiltered($limit, $offset, $search = '', $grade = '', $section = '', $status = '', $dateFrom = '', $dateTo = '', $yearStart = null, $yearEnd = null)
    {
        $where = ["u.role = 'student'"];
        $params = [];
        $types = '';

        if ($search) {
            $where[] = "(u.name LIKE ? OR s.student_LRN LIKE ? OR u.email LIKE ?)";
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
        if ($dateFrom !== '' && $dateTo !== '') {                    // ADD
            $where[] = "DATE(s.created_at) BETWEEN ? AND ?";         // ADD
            $params[] = $dateFrom;                                   // ADD
            $params[] = $dateTo;                                     // ADD
            $types .= 'ss';                                          // ADD
        }

        if ($yearStart && $yearEnd) {
            $where[] = "EXISTS (SELECT 1 FROM tbl_student_enrollments se
                        WHERE se.student_id = s.id AND se.enrolled_at BETWEEN ? AND ?)";
            $params[] = $yearStart;
            $params[] = $yearEnd;
            $types .= 'ss';
        }// ADD

        $whereClause = implode(' AND ', $where);
        $sql = "
        SELECT s.id AS student_id, s.user_id, s.grade_level_id, s.section_id,
        s.student_LRN, u.name, u.email,
        u.id AS id,
        gl.name AS grade_level, sec.section_name,
        s.created_at AS date_enrolled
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

    public function countAllStudentsFiltered($search = '', $grade = '', $section = '', $status = '', $dateFrom = '', $dateTo = '', $yearStart = null, $yearEnd = null)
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
        if ($dateFrom !== '' && $dateTo !== '') {
            $where[] = "DATE(s.created_at) BETWEEN ? AND ?";
            $params[] = $dateFrom;
            $params[] = $dateTo;
            $types .= 'ss';
        }
        if ($yearStart && $yearEnd) {
            $where[] = "EXISTS (SELECT 1 FROM tbl_student_enrollments se
                            WHERE se.student_id = s.id AND se.enrolled_at BETWEEN ? AND ?)";
            $params[] = $yearStart;
            $params[] = $yearEnd;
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

    public function getAllGradeLevels()
    {
        $result = $this->db->query("SELECT id, name FROM tbl_grade_level ORDER BY name ASC");
        return $result->fetch_all(MYSQLI_ASSOC);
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

    public function updateStudent($user_id, $name, $grade_level_id, $section_id, $student_LRN, $student_id, $email = null)
    {
        $email = ($email !== null && $email !== '') ? $email : null;

        $stmt = $this->db->prepare("UPDATE tbl_users SET name = ?, email = ? WHERE id = ?");
        $stmt->bind_param("ssi", $name, $email, $user_id);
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

    // ============================================================
    // MASTERLIST
    // ============================================================
    public function getMasterlistFiltered($limit, $offset, $search = '', $grade = '', $section = '', $strand = '', $schoolYear = '', $status = '', $dateFrom = '', $dateTo = '')
    {
        $where = ["1=1"];
        $params = [];
        $types = '';

        if ($search) {
            $where[] = "(ml.student_LRN LIKE ? OR ml.first_name LIKE ? OR ml.last_name LIKE ? OR u.email LIKE ? OR ml.email LIKE ?)";
            $like = "%$search%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $types .= 'sssss';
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
        if ($dateFrom !== '' && $dateTo !== '') {                    // ADD
            $where[] = "DATE(ml.imported_at) BETWEEN ? AND ?";       // ADD
            $params[] = $dateFrom;                                   // ADD
            $params[] = $dateTo;                                     // ADD
            $types .= 'ss';                                          // ADD
        }                                                             // ADD

        $whereClause = implode(' AND ', $where);
        $sql = "
            SELECT ml.id, ml.student_LRN, ml.first_name, ml.last_name, ml.middle_name,
                ml.strand, ml.school_year, ml.is_matched, ml.matched_student_id,
                ml.grade_level_id, ml.section_id, ml.imported_at,
                gl.name AS grade_level, sec.section_name,
                COALESCE(NULLIF(u.email, ''), ml.email) AS email
            FROM tbl_master_lrn ml
            LEFT JOIN tbl_grade_level gl ON ml.grade_level_id = gl.id
            LEFT JOIN tbl_sections sec ON ml.section_id = sec.id
            LEFT JOIN tbl_students st ON st.id = ml.matched_student_id
            LEFT JOIN tbl_users u ON u.id = st.user_id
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

    public function countMasterlistFiltered($search = '', $grade = '', $section = '', $strand = '', $schoolYear = '', $status = '', $dateFrom = '', $dateTo = '')
    {
        $where = ["1=1"];
        $params = [];
        $types = '';

        if ($search) {
            $where[] = "(ml.student_LRN LIKE ? OR ml.first_name LIKE ? OR ml.last_name LIKE ? OR u.email LIKE ? OR ml.email LIKE ?)";
            $like = "%$search%";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $types .= 'sssss';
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

        if ($dateFrom !== '' && $dateTo !== '') {                    // ADD
            $where[] = "DATE(ml.imported_at) BETWEEN ? AND ?";       // ADD
            $params[] = $dateFrom;                                   // ADD
            $params[] = $dateTo;                                     // ADD
            $types .= 'ss';                                          // ADD
        }                                                             // ADD

        $whereClause = implode(' AND ', $where);
        $sql = "
            SELECT COUNT(*) AS total
            FROM tbl_master_lrn ml
            LEFT JOIN tbl_grade_level gl ON ml.grade_level_id = gl.id
            LEFT JOIN tbl_sections sec ON ml.section_id = sec.id
            LEFT JOIN tbl_students st ON st.id = ml.matched_student_id
            LEFT JOIN tbl_users u ON u.id = st.user_id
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

    public function getGradeLevelIdBySection(int $sectionId): int
    {
        $stmt = $this->db->prepare("SELECT grade_level_id FROM tbl_sections WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $sectionId);
        $stmt->execute();
        return (int) ($stmt->get_result()->fetch_assoc()['grade_level_id'] ?? 0);
    }

    // every teacher+subject assigned to a grade + section
    public function getTeacherAssignmentsForSection(int $gradeLevelId, int $sectionId): array
    {
        $stmt = $this->db->prepare("
        SELECT DISTINCT teacher_id, subject_id
        FROM tbl_teacher_assignments
        WHERE grade_level_id = ? AND section_id = ?
    ");
        $stmt->bind_param("ii", $gradeLevelId, $sectionId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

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


}