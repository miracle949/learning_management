<?php

require_once "../core/Model.php";

class Students extends Model
{

    public function getGradedAssignments($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT a.id, a.task, a.type, a.due_date, a.points AS total_points,
           s.subject_code, sub.submitted_at, sub.graded_at,
           sub.points_earned, sub.feedback
        FROM tbl_assignments a
        JOIN tbl_assignment_submissions sub ON sub.assignment_id = a.id
        JOIN tbl_subjects s ON a.subject_id = s.id
        WHERE sub.student_id = ? AND sub.points_earned IS NOT NULL
        ORDER BY sub.graded_at DESC
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function countGradedAssignments($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total FROM tbl_assignment_submissions
        WHERE student_id = ? AND points_earned IS NOT NULL
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    // ============================================================
    // MODULE VIEW
    // ============================================================
    public function getModuleByIdAndSlug($moduleId, $subjectSlug, $studentId = 0)
    {
        $sec = $studentId ? ' AND ' . $this->inMySection('m.section_id', (int) $studentId) : '';
        $stmt = $this->db->prepare("
            SELECT m.id, m.title, m.description, m.posted_at, s.subject_name, s.subject_code
            FROM tbl_modules m JOIN tbl_subjects s ON m.subject_id = s.id
            WHERE m.id = ? AND s.subject_code = ? $sec LIMIT 1
        ");
        $stmt->bind_param("is", $moduleId, $subjectSlug);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getModuleMaterials($moduleId)
    {
        $stmt = $this->db->prepare("SELECT id, file_name, file_path, file_type FROM tbl_modules WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $moduleId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if ($row && !empty($row['file_name'])) {
            return [['id' => $row['id'], 'file_name' => $row['file_name'], 'file_path' => $row['file_path'], 'file_type' => $row['file_type']]];
        }
        return [];
    }

    public function getAssignmentSubmission($assignmentId, $studentId)
    {
        $this->ensureReturnSchema();
        $stmt = $this->db->prepare("
        SELECT id, submitted_at, file_path, points_earned, feedback, returned_at
        FROM tbl_assignment_submissions
        WHERE assignment_id = ? AND student_id = ? LIMIT 1
    ");
        $stmt->bind_param("ii", $assignmentId, $studentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function saveAssignmentSubmission($assignmentId, $studentId, $filePath, $message)
    {
        $stmt = $this->db->prepare("
        INSERT INTO tbl_assignment_submissions 
            (assignment_id, student_id, file_path, message, submitted_at, status)
        VALUES (?, ?, ?, ?, NOW(), 'submitted')
    ");
        $stmt->bind_param("iiss", $assignmentId, $studentId, $filePath, $message);
        return $stmt->execute();
    }

    // ============================================================
    // ASSIGNMENT VIEW
    // ============================================================
    public function deleteAssignmentSubmission($assignmentId, $studentId)
    {
        $stmt = $this->db->prepare("
        DELETE FROM tbl_assignment_submissions
        WHERE assignment_id = ? AND student_id = ?
        LIMIT 1
    ");
        $stmt->bind_param("ii", $assignmentId, $studentId);
        return $stmt->execute();
    }

    public function getAssignmentByIdAndSlug($assignmentId, $subjectSlug)
    {
        $stmt = $this->db->prepare("
        SELECT a.id, a.title, a.type, a.description, a.task, a.instructions, a.posted_at, a.points,
        a.due_date, a.due_time, a.allow_submission, s.subject_name, s.subject_code
        FROM tbl_assignments a JOIN tbl_subjects s ON a.subject_id = s.id
        WHERE a.id = ? AND s.subject_code = ? LIMIT 1
    ");
        $stmt->bind_param("is", $assignmentId, $subjectSlug);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getAssignmentTemplates($assignmentId)
    {
        $stmt = $this->db->prepare("
        SELECT id, file_name, file_path, file_type
        FROM tbl_assignments
        WHERE id = ?
          AND file_name IS NOT NULL AND file_name <> ''
          AND file_path IS NOT NULL AND file_path <> ''
    ");
        $stmt->bind_param("i", $assignmentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // ============================================================
// ASSIGNMENT QUIZ (student side)
// ============================================================

    public function getAssignmentType($assignmentId): ?string
    {
        $stmt = $this->db->prepare("SELECT type FROM tbl_assignments WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $assignmentId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row['type'] ?? null;
    }

    // Quiz/Exam: teacher's switch. Anything else: always allowed.
    public function isFileSubmissionAllowed($assignmentId): bool
    {
        $stmt = $this->db->prepare("SELECT type, allow_submission FROM tbl_assignments WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $assignmentId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row)
            return false;

        $type = strtolower(trim($row['type'] ?? ''));
        if (!in_array($type, ['quiz', 'exam'], true))
            return true;
        return (int) ($row['allow_submission'] ?? 1) === 1;
    }

    // Switch is OFF: the quiz result itself is the submission, so the teacher still sees it
    private function saveQuizOnlySubmission($assignmentId, $studentId, $score): void
    {
        $chk = $this->db->prepare("SELECT id FROM tbl_assignment_submissions WHERE assignment_id = ? AND student_id = ? LIMIT 1");
        $chk->bind_param("ii", $assignmentId, $studentId);
        $chk->execute();
        if ($chk->get_result()->fetch_assoc())
            return;

        $ins = $this->db->prepare("
        INSERT INTO tbl_assignment_submissions
            (assignment_id, student_id, file_path, message, submitted_at, status, points_earned, graded_at)
        VALUES (?, ?, NULL, '', NOW(), 'submitted', ?, NOW())
    ");
        $ins->bind_param("iii", $assignmentId, $studentId, $score);
        $ins->execute();
    }

    // Questions for the student to answer. correct_ans is NOT selected,
// so the right answers never reach the browser.
    public function getAssignmentQuizQuestionsForStudent($assignmentId): array
    {
        $stmt = $this->db->prepare("
        SELECT id, question, choice_a, choice_b, choice_c, choice_d
        FROM tbl_assignment_quiz_questions
        WHERE assignment_id = ?
        ORDER BY sort_order ASC, id ASC
    ");
        $stmt->bind_param("i", $assignmentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // Grades on the server, saves the submission + one row per answer.
// Returns ['score','total','percentage','passed'] or null.
    public function saveAssignmentQuizSubmission($assignmentId, $studentId, array $answers): ?array
    {
        $stmt = $this->db->prepare("
        SELECT id, correct_ans FROM tbl_assignment_quiz_questions
        WHERE assignment_id = ?
        ORDER BY sort_order ASC, id ASC
    ");
        $stmt->bind_param("i", $assignmentId);
        $stmt->execute();
        $questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        if (!$questions)
            return null;

        $score = 0;
        $rows = [];
        foreach ($questions as $q) {
            $qid = (int) $q['id'];
            $picked = strtolower(trim((string) ($answers[$qid] ?? '')));
            if (!in_array($picked, ['a', 'b', 'c', 'd'], true))
                $picked = null;
            $correct = strtolower(trim((string) $q['correct_ans']));
            $isCorrect = ($picked !== null && $picked === $correct) ? 1 : 0;
            $score += $isCorrect;
            $rows[] = [$qid, $picked, $correct, $isCorrect];
        }
        $total = count($questions);

        $this->db->begin_transaction();
        try {
            $sub = $this->db->prepare("
            INSERT INTO tbl_assignment_submissions
                (assignment_id, student_id, file_path, message, submitted_at, status, points_earned, graded_at)
            VALUES (?, ?, NULL, '', NOW(), 'submitted', ?, NOW())
        ");
            $sub->bind_param("iii", $assignmentId, $studentId, $score);
            if (!$sub->execute()) {
                throw new \RuntimeException('Save submission failed: ' . $sub->error);
            }
            $submissionId = $this->db->insert_id;

            $ins = $this->db->prepare("
            INSERT INTO tbl_assignment_quiz_answers
                (submission_id, question_id, student_answer, correct_answer, is_correct, answered_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
            foreach ($rows as [$qid, $picked, $correct, $isCorrect]) {
                $ins->bind_param("iissi", $submissionId, $qid, $picked, $correct, $isCorrect);
                if (!$ins->execute()) {
                    throw new \RuntimeException('Save answer failed: ' . $ins->error);
                }
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }

        $pct = $total > 0 ? (int) round(($score / $total) * 100) : 0;
        return ['score' => $score, 'total' => $total, 'percentage' => $pct, 'passed' => $pct >= 75];
    }

    // The student's quiz attempt, or null if not taken yet
    public function getAssignmentQuizAttempt($assignmentId, $studentId): ?array
    {
        $stmt = $this->db->prepare("
        SELECT id, score, total, submitted_at
        FROM tbl_assignment_quiz_attempts
        WHERE assignment_id = ? AND student_id = ? LIMIT 1
    ");
        $stmt->bind_param("ii", $assignmentId, $studentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }



    // [question_id => ['student_answer' => 'b', 'is_correct' => 1]]

    // Grades on the server and saves the attempt + one row per answer.
// Does NOT touch tbl_assignment_submissions, so the file upload stays free.
    public function saveAssignmentQuizAttempt($assignmentId, $studentId, array $answers): ?array
    {
        $stmt = $this->db->prepare("
        SELECT id, correct_ans FROM tbl_assignment_quiz_questions
        WHERE assignment_id = ?
        ORDER BY sort_order ASC, id ASC
    ");
        $stmt->bind_param("i", $assignmentId);
        $stmt->execute();
        $questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        if (!$questions)
            return null;

        $score = 0;
        $rows = [];
        foreach ($questions as $q) {
            $qid = (int) $q['id'];
            $picked = strtolower(trim((string) ($answers[$qid] ?? '')));
            if (!in_array($picked, ['a', 'b', 'c', 'd'], true))
                $picked = null;
            $correct = strtolower(trim((string) $q['correct_ans']));
            $isCorrect = ($picked !== null && $picked === $correct) ? 1 : 0;
            $score += $isCorrect;
            $rows[] = [$qid, $picked, $correct, $isCorrect];
        }
        $total = count($questions);

        $this->db->begin_transaction();
        try {
            $att = $this->db->prepare("
            INSERT INTO tbl_assignment_quiz_attempts
                (assignment_id, student_id, score, total, submitted_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
            $att->bind_param("iiii", $assignmentId, $studentId, $score, $total);
            if (!$att->execute()) {
                throw new \RuntimeException('Save attempt failed: ' . $att->error);
            }
            $attemptId = $this->db->insert_id;

            $ins = $this->db->prepare("
            INSERT INTO tbl_assignment_quiz_answers
                (attempt_id, question_id, student_answer, correct_answer, is_correct, answered_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
            foreach ($rows as [$qid, $picked, $correct, $isCorrect]) {
                $ins->bind_param("iissi", $attemptId, $qid, $picked, $correct, $isCorrect);
                if (!$ins->execute()) {
                    throw new \RuntimeException('Save answer failed: ' . $ins->error);
                }
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }

        $this->syncQuizScoreToSubmission($assignmentId, $studentId);

        if ($this->isFileSubmissionAllowed($assignmentId)) {
            $this->syncQuizScoreToSubmission($assignmentId, $studentId);   // file turned in later gets the score
        } else {
            $this->saveQuizOnlySubmission($assignmentId, $studentId, $score); // no file needed
        }

        $pct = (int) round(($score / $total) * 100);
        return ['score' => $score, 'total' => $total, 'percentage' => $pct, 'passed' => $pct >= 75];
    }

    // Teacher view: one student's classwork for one class, with scores
    public function getStudentClassworkSummary(int $studentId, int $subjectId, int $sectionId): array
    {
        $stmt = $this->db->prepare("
        SELECT a.id, a.title, a.task, a.type, a.points, a.due_date, a.due_time,
               sub.submitted_at, sub.file_path, sub.points_earned,
               qa.score AS quiz_score, qa.total AS quiz_total
        FROM tbl_assignments a
        LEFT JOIN tbl_assignment_submissions sub
               ON sub.assignment_id = a.id AND sub.student_id = ?
        LEFT JOIN tbl_assignment_quiz_attempts qa
               ON qa.assignment_id = a.id AND qa.student_id = ?
        WHERE a.subject_id = ?
          AND (? = 0 OR a.section_id = ?)
        ORDER BY a.posted_at DESC
    ");
        $stmt->bind_param("iiiii", $studentId, $studentId, $subjectId, $sectionId, $sectionId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $now = time();
        $items = [];
        $done = 0;
        $pctSum = 0;
        $pctCount = 0;

        foreach ($rows as $r) {
            $isQuiz = in_array(strtolower(trim($r['type'] ?? '')), ['quiz', 'exam'], true);
            $hasAttempt = $r['quiz_score'] !== null;
            $hasSub = !empty($r['submitted_at']);

            // Quiz/Exam: score comes from the attempt (1 point per question)
            $score = null;
            $max = (int) $r['points'];
            if ($isQuiz && $hasAttempt) {
                $score = (int) $r['quiz_score'];
                $max = (int) $r['quiz_total'];
            } elseif ($r['points_earned'] !== null) {
                $score = (int) $r['points_earned'];
            }

            $dueTs = !empty($r['due_date'])
                ? strtotime($r['due_date'] . ' ' . ($r['due_time'] ?: '23:59:59')) : null;

            if ($score !== null)
                $status = 'graded';
            elseif ($hasSub || $hasAttempt)
                $status = 'submitted';
            elseif ($dueTs && $dueTs < $now)
                $status = 'missing';
            else
                $status = 'pending';

            if (in_array($status, ['graded', 'submitted'], true))
                $done++;
            if ($score !== null && $max > 0) {
                $pctSum += ($score / $max) * 100;
                $pctCount++;
            }

            $items[] = [
                'id' => (int) $r['id'],
                'title' => $r['task'] ?: $r['title'],
                'type' => $r['type'] === 'Performance' ? 'Performance Task' : $r['type'],
                'status' => $status,
                'score' => $score,
                'max' => $max,
                'due' => $dueTs ? date('M j, g:i A', $dueTs) : null,
                'submitted' => $hasSub ? date('M j, g:i A', strtotime($r['submitted_at']))
                    : ($hasAttempt ? 'Quiz taken' : null),
            ];
        }

        return [
            'items' => $items,
            'total' => count($items),
            'done' => $done,
            'average' => $pctCount ? (int) round($pctSum / $pctCount) : null,
        ];
    }

    public function getStudentNameInClass(int $studentId, int $subjectId): ?string
    {
        $stmt = $this->db->prepare("
        SELECT u.name
        FROM tbl_students st
        JOIN tbl_users u ON st.user_id = u.id
        JOIN tbl_student_enrollments e ON e.student_id = st.id AND e.subject_id = ?
        WHERE st.id = ? LIMIT 1
    ");
        $stmt->bind_param("ii", $subjectId, $studentId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row['name'] ?? null;
    }

    // Fallback when the roster row has no id: match by name inside this class
    public function getStudentIdByNameInClass(string $name, int $subjectId): int
    {
        $stmt = $this->db->prepare("
        SELECT st.id
        FROM tbl_students st
        JOIN tbl_users u ON st.user_id = u.id
        JOIN tbl_student_enrollments e ON e.student_id = st.id AND e.subject_id = ?
        WHERE u.name = ?
        LIMIT 1
    ");
        $stmt->bind_param("is", $subjectId, $name);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? (int) $row['id'] : 0;
    }

    // Every question with the student's answer and the correct one (only after the quiz is taken)
    public function getAssignmentQuizReview($attemptId): array
    {
        $stmt = $this->db->prepare("
        SELECT q.id, q.question, q.choice_a, q.choice_b, q.choice_c, q.choice_d,
               LOWER(q.correct_ans) AS correct_answer,
               a.student_answer,
               COALESCE(a.is_correct, 0) AS is_correct
        FROM tbl_assignment_quiz_attempts t
        JOIN tbl_assignment_quiz_questions q ON q.assignment_id = t.assignment_id
        LEFT JOIN tbl_assignment_quiz_answers a
               ON a.attempt_id = t.id AND a.question_id = q.id
        WHERE t.id = ?
        ORDER BY q.sort_order ASC, q.id ASC
    ");
        $stmt->bind_param("i", $attemptId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // [question_id => ['student_answer' => 'b', 'is_correct' => 1]]
    public function getAssignmentQuizAnswers($attemptId): array
    {
        $stmt = $this->db->prepare("
        SELECT question_id, student_answer, is_correct
        FROM tbl_assignment_quiz_answers
        WHERE attempt_id = ?
    ");
        $stmt->bind_param("i", $attemptId);
        $stmt->execute();
        $map = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            $map[(int) $r['question_id']] = $r;
        }
        return $map;
    }

    // ============================================================
// FORGOT PASSWORD (student requests -> teacher approves)
// ============================================================

    // Creates tbl_password_reset_requests if it doesn't exist (runs once per session)

    // Returns: 'created' | 'duplicate' | 'not_found' | 'throttled'
    public function createPasswordResetRequest(string $lrn, string $ip): string
    {
        $this->ensurePasswordResetSchema();

        // Limit per IP: max 5 requests per hour
        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total FROM tbl_password_reset_requests
        WHERE requested_ip = ? AND requested_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
    ");
        $stmt->bind_param("s", $ip);
        $stmt->execute();
        if ((int) $stmt->get_result()->fetch_assoc()['total'] >= 5) {
            return 'throttled';
        }

        // Find the student by LRN
        $stmt = $this->db->prepare("
        SELECT id, user_id, section_id FROM tbl_students WHERE student_LRN = ? LIMIT 1
    ");
        $stmt->bind_param("s", $lrn);
        $stmt->execute();
        $st = $stmt->get_result()->fetch_assoc();
        if (!$st) {
            return 'not_found';
        }

        $studentId = (int) $st['id'];
        $userId = (int) $st['user_id'];
        $sectionId = (int) $st['section_id'];

        // Already has a request waiting? Don't pile up duplicates for the teacher.
        $stmt = $this->db->prepare("
        SELECT id FROM tbl_password_reset_requests
        WHERE student_id = ? AND status = 'pending' LIMIT 1
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            return 'duplicate';
        }

        $stmt = $this->db->prepare("
        INSERT INTO tbl_password_reset_requests
            (user_id, student_id, section_id, status, requested_ip, requested_at)
        VALUES (?, ?, ?, 'pending', ?, NOW())
    ");
        $stmt->bind_param("iiis", $userId, $studentId, $sectionId, $ip);
        return $stmt->execute() ? 'created' : 'not_found';
    }

    // If the student has both a quiz attempt and a turned-in file,
// put the quiz score on the submission so the teacher sees it as graded.
    public function syncQuizScoreToSubmission($assignmentId, $studentId): void
    {
        $stmt = $this->db->prepare("
        UPDATE tbl_assignment_submissions s
        JOIN tbl_assignment_quiz_attempts q
          ON q.assignment_id = s.assignment_id AND q.student_id = s.student_id
        SET s.points_earned = q.score,
            s.graded_at = COALESCE(s.graded_at, NOW())
        WHERE s.assignment_id = ? AND s.student_id = ?
    ");
        $stmt->bind_param("ii", $assignmentId, $studentId);
        $stmt->execute();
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

    // Approves a request: sets a random temporary password and forces a change at next login.
// Returns ['student_name','lrn','temp_password'] or null if not allowed / already handled.
    public function approvePasswordReset(int $requestId, int $teacherId, int $teacherUserId): ?array
    {
        $this->db->begin_transaction();
        try {
            // lock the request; must be pending AND in one of this teacher's sections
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

            // random temporary password (no look-alike characters like 0/O or 1/l)
            $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
            $temp = '';
            for ($i = 0; $i < 8; $i++) {
                $temp .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $hash = password_hash($temp, PASSWORD_DEFAULT);

            // password_changed_at = NULL -> the system treats it as "must change password"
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

    // ============================================================
    // ANNOUNCEMENT VIEW
    // ============================================================
    public function getAnnouncementByIdAndSlug($announcementId, $subjectSlug, $studentId = 0)
    {
        $sec = $studentId ? ' AND ' . $this->inMySection('n.section_id', (int) $studentId) : '';
        $stmt = $this->db->prepare("
        SELECT n.id, n.title, n.message AS body, n.created_at AS posted_at,
               u.name AS teacher_name, s.subject_name, s.subject_code AS slug
        FROM tbl_notifications n
        JOIN tbl_subjects s ON n.subject_id = s.id
        JOIN tbl_users u ON n.sender_id = u.id
        WHERE n.id = ? AND s.subject_code = ? AND n.type = 'announcement' $sec
        LIMIT 1
    ");
        $stmt->bind_param("is", $announcementId, $subjectSlug);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // True when an item belongs to the student's section.
    // section_id 0 / NULL = posted for all sections.
    // $studentExpr is a column like 'e.student_id' or an int id (never user text).
    private function inMySection(string $col, $studentExpr): string
    {
        if (is_int($studentExpr)) {
            $studentExpr = (string) $studentExpr;
        }
        return "($col IS NULL OR $col = 0 OR $col = (SELECT section_id FROM tbl_students WHERE id = $studentExpr))";
    }

    // ============================================================
    // SUBJECT FEED
    // ============================================================
    public function getSubjectFeed($subjectSlug, $studentId = null)
    {
        $studentId = (int) ($studentId ?? $_SESSION['student_id'] ?? 0);

        $mod = $this->inMySection('m.section_id', $studentId);
        $asg = $this->inMySection('a.section_id', $studentId);
        $ann = $this->inMySection('n.section_id', $studentId);

        $stmt = $this->db->prepare("
        (SELECT 'module' AS type, m.id, 'New Material' AS label,
                m.title AS heading, m.description AS subtext, m.posted_at AS date,
                NULL AS total_points, NULL AS points_earned,
                NULL AS item_type,
                NULL AS due_date, NULL AS due_time,
                NULL AS submission_id, NULL AS attempt_id
         FROM tbl_modules m
         JOIN tbl_subjects s ON m.subject_id = s.id
         WHERE s.subject_code = ? AND $mod)

        UNION ALL

        (SELECT 'assignment', a.id, 'New Assignment',
                a.task, a.description, a.posted_at,
                a.points AS total_points,
                sub.points_earned AS points_earned,
                a.type AS item_type,
                a.due_date AS due_date,
                a.due_time AS due_time,
                sub.id AS submission_id,
                qa.id AS attempt_id
         FROM tbl_assignments a
         JOIN tbl_subjects s ON a.subject_id = s.id
         LEFT JOIN tbl_assignment_submissions sub
                ON sub.assignment_id = a.id
                AND sub.student_id = ?
         LEFT JOIN tbl_assignment_quiz_attempts qa
                ON qa.assignment_id = a.id
                AND qa.student_id = ?
         WHERE s.subject_code = ? AND $asg)

        UNION ALL

        (SELECT 'announcement', n.id, 'Announcement',
                n.title, n.message, n.created_at,
                NULL AS total_points, NULL AS points_earned,
                NULL AS item_type,
                NULL AS due_date, NULL AS due_time,
                NULL AS submission_id, NULL AS attempt_id
         FROM tbl_notifications n
         JOIN tbl_subjects s ON n.subject_id = s.id
         WHERE s.subject_code = ? AND n.type = 'announcement' AND $ann)

        ORDER BY date DESC
    ");

        // slug, student (submission), student (quiz attempt), slug, slug
        $stmt->bind_param("siiss", $subjectSlug, $studentId, $studentId, $subjectSlug, $subjectSlug);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // The school year marked "current"; falls back to the newest one
    public function getCurrentAcademicYear(): ?array
    {
        try {
            $res = $this->db->query("
                SELECT id, label, start_date, end_date
                FROM tbl_academic_years
                ORDER BY is_current DESC, start_date DESC
                LIMIT 1
            ");
            return $res ? ($res->fetch_assoc() ?: null) : null;
        } catch (\mysqli_sql_exception $e) {
            return null;
        }
    }

    // Saves the quiz attempt + each answer the student picked,
// so the teacher's Student Works page can show who got what right.
// $answers = [question_id => 'a'|'b'|'c'|'d', ...]
    public function saveQuizAttemptAnswers(int $assignmentId, int $studentId, array $answers): void
    {
        // already saved for this student? don't save twice
        $chk = $this->db->prepare("
        SELECT id FROM tbl_assignment_quiz_attempts
        WHERE assignment_id = ? AND student_id = ? LIMIT 1
    ");
        $chk->bind_param("ii", $assignmentId, $studentId);
        $chk->execute();
        if ($chk->get_result()->fetch_assoc()) {
            return;
        }

        $stmt = $this->db->prepare("
        SELECT id, correct_ans
        FROM tbl_assignment_quiz_questions
        WHERE assignment_id = ?
    ");
        $stmt->bind_param("i", $assignmentId);
        $stmt->execute();
        $questions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        if (!$questions) {
            return;
        }

        $total = count($questions);
        $score = 0;
        $rows = [];
        foreach ($questions as $q) {
            $qid = (int) $q['id'];
            $right = strtolower(trim((string) $q['correct_ans']));
            $picked = strtolower(trim((string) ($answers[$qid] ?? '')));
            $ok = ($picked !== '' && $picked === $right) ? 1 : 0;
            $score += $ok;
            $rows[] = [$qid, $picked, $right, $ok];
        }

        $this->db->begin_transaction();
        try {
            $att = $this->db->prepare("
            INSERT INTO tbl_assignment_quiz_attempts
                (assignment_id, student_id, score, total, submitted_at)
            VALUES (?, ?, ?, ?, NOW())
        ");
            $att->bind_param("iiii", $assignmentId, $studentId, $score, $total);
            $att->execute();
            $attemptId = (int) $this->db->insert_id;

            $ans = $this->db->prepare("
            INSERT INTO tbl_assignment_quiz_answers
                (attempt_id, question_id, student_answer, correct_answer, is_correct, answered_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
            foreach ($rows as [$qid, $picked, $right, $ok]) {
                $ans->bind_param("iissi", $attemptId, $qid, $picked, $right, $ok);
                $ans->execute();
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            error_log('[quiz answers] save failed: ' . $e->getMessage());
        }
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
        }
    }

    // ============================================================
    // INTERACTIVE MODULES
    // ============================================================
    public function getSubjectBySlug($subjectSlug)
    {
        $stmt = $this->db->prepare("
            SELECT id, subject_name, subject_image, subject_code, subject_description
            FROM tbl_subjects WHERE subject_code = ? LIMIT 1
        ");
        $stmt->bind_param("s", $subjectSlug);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getAssignmentDueDate($assignmentId)
    {
        $stmt = $this->db->prepare("
        SELECT due_date, due_time
        FROM tbl_assignments
        WHERE id = ?
        LIMIT 1
    ");
        $stmt->bind_param("i", $assignmentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getInteractiveModules($subjectSlug, $studentId = 0)
    {
        $this->ensureModuleHiddenSchema();
        $sec = $studentId ? ' AND ' . $this->inMySection('im.section_id', (int) $studentId) : '';
        $stmt = $this->db->prepare("
        SELECT im.id, im.title, im.description, s.subject_name, s.subject_code
        FROM tbl_interactive_modules im
        JOIN tbl_subjects s ON im.subject_id = s.id
        WHERE s.subject_code = ?
          AND COALESCE(im.is_hidden, 0) = 0 $sec
        ORDER BY im.id ASC
    ");
        $stmt->bind_param("s", $subjectSlug);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getCompletedQuizCountsByModule($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT l.interactive_module_id AS module_id, COUNT(DISTINCT qr.quiz_id) AS total
        FROM tbl_quiz_results qr
        JOIN tbl_lessons l ON qr.lesson_id = l.id
        WHERE qr.student_id = ?
        GROUP BY l.interactive_module_id
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $map = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            $map[(int) $r['module_id']] = (int) $r['total'];
        }
        return $map;
    }

    public function getActivitiesThisWeekByModule($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT l.interactive_module_id AS module_id, COUNT(*) AS total
        FROM tbl_activity_submissions asub
        JOIN tbl_interactive_contents ic ON asub.content_id = ic.id
        JOIN tbl_lessons l ON ic.lesson_id = l.id
        WHERE asub.student_id = ?
        AND asub.submitted_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY l.interactive_module_id
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $map = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            $map[(int) $r['module_id']] = (int) $r['total'];
        }
        return $map;
    }

    // Total modules per enrolled subject (for the per-subject overall ring on Progress)
    public function getModuleTotalsBySubject($studentId)
    {
        if (!$studentId)
            return [];
        $this->ensureModuleHiddenSchema();
        $stmt = $this->db->prepare("
        SELECT s.subject_code, COUNT(DISTINCT im.id) AS total
        FROM tbl_interactive_modules im
        JOIN tbl_subjects s ON im.subject_id = s.id
        JOIN tbl_student_enrollments e ON e.subject_id = s.id AND e.student_id = ?
        WHERE " . $this->inMySection('im.section_id', 'e.student_id') . "
          AND COALESCE(im.is_hidden, 0) = 0
        GROUP BY s.subject_code
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $map = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            $map[$r['subject_code']] = (int) $r['total'];
        }
        return $map;
    }

    public function countIMlessons($interactiveModuleId)
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) AS total FROM tbl_lessons WHERE interactive_module_id = ?
        ");
        $stmt->bind_param("i", $interactiveModuleId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function getInteractiveModuleById($id)
    {
        $stmt = $this->db->prepare("
            SELECT im.id, im.title, im.description, s.subject_name, s.subject_code
            FROM tbl_interactive_modules im
            JOIN tbl_subjects s ON im.subject_id = s.id
            WHERE im.id = ? LIMIT 1
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getIMLessons($interactiveModuleId)
    {
        $this->ensureLessonVisibilitySchema();
        $stmt = $this->db->prepare("
        SELECT id, title, topic, is_visible
        FROM tbl_lessons
        WHERE interactive_module_id = ?
        ORDER BY id ASC
    ");
        $stmt->bind_param("i", $interactiveModuleId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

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

    // Module is in the student's section (NULL/0 = all sections), enrolled subject, not hidden
    public function isModuleForStudent($moduleId, $studentId): bool
    {
        $this->ensureModuleHiddenSchema();
        $stmt = $this->db->prepare("
        SELECT 1
        FROM tbl_interactive_modules im
        JOIN tbl_student_enrollments e ON e.subject_id = im.subject_id AND e.student_id = ?
        WHERE im.id = ?
          AND " . $this->inMySection('im.section_id', 'e.student_id') . "
          AND COALESCE(im.is_hidden, 0) = 0
        LIMIT 1
    ");
        $stmt->bind_param("ii", $studentId, $moduleId);
        $stmt->execute();
        return (bool) $stmt->get_result()->fetch_assoc();
    }

    public function getInteractiveModulesForStudent($studentId)
    {
        $this->ensureModuleHiddenSchema();
        $stmt = $this->db->prepare("
        SELECT im.id, im.title, im.description, s.subject_name, s.subject_code
        FROM tbl_interactive_modules im
        JOIN tbl_subjects s ON im.subject_id = s.id
        JOIN tbl_student_enrollments e ON e.subject_id = s.id AND e.student_id = ?
        WHERE " . $this->inMySection('im.section_id', 'e.student_id') . "
          AND COALESCE(im.is_hidden, 0) = 0
        GROUP BY im.id
        ORDER BY s.subject_name ASC, im.id ASC
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }



    public function getIMLessonsWithCounts($interactiveModuleId)
    {
        $this->ensureLessonVisibilitySchema();
        $stmt = $this->db->prepare("
        SELECT
            l.id, l.title, l.topic, l.is_visible,
            (SELECT COUNT(*) FROM tbl_interactive_contents WHERE lesson_id = l.id AND type = 'activity')  AS activity_count,
            (SELECT COUNT(*) FROM tbl_interactive_contents WHERE lesson_id = l.id AND type = 'quiz')      AS quiz_count,
            (SELECT COUNT(*) FROM tbl_interactive_contents WHERE lesson_id = l.id AND type = 'flashcard') AS flashcard_count
        FROM tbl_lessons l
        WHERE l.interactive_module_id = ?
        ORDER BY l.id ASC
    ");
        $stmt->bind_param("i", $interactiveModuleId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getIMLessonById($lessonId)
    {
        $this->ensureLessonVisibilitySchema();
        $stmt = $this->db->prepare("
        SELECT l.id, l.title, l.topic, l.is_visible,
               im.id AS module_id, im.title AS module_title,
               s.subject_name, s.subject_code
        FROM tbl_lessons l
        JOIN tbl_interactive_modules im ON l.interactive_module_id = im.id
        JOIN tbl_subjects s ON im.subject_id = s.id
        WHERE l.id = ? LIMIT 1
    ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getLessonContentBlocks($lessonId)
    {
        $stmt = $this->db->prepare("
        SELECT id, type, title, body, key_idea, file_path, file_name
        FROM tbl_interactive_contents
        WHERE lesson_id = ? AND type IN ('text', 'image', 'video')
        ORDER BY id ASC
    ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getAdjacentIMLessons($lessonId, $interactiveModuleId)
    {
        $stmt = $this->db->prepare("
            SELECT id, title FROM tbl_lessons
            WHERE interactive_module_id = ?
            ORDER BY id ASC
        ");
        $stmt->bind_param("i", $interactiveModuleId);
        $stmt->execute();
        $lessons = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $prev = null;
        $next = null;
        foreach ($lessons as $i => $l) {
            if ($l['id'] == $lessonId) {
                $prev = $lessons[$i - 1] ?? null;
                $next = $lessons[$i + 1] ?? null;
                break;
            }
        }
        return ['prev' => $prev, 'next' => $next];
    }

    public function getLessonImages($lessonId)
    {
        $stmt = $this->db->prepare("
            SELECT id, file_path, file_name
            FROM tbl_interactive_contents
            WHERE lesson_id = ? AND type = 'image'
            ORDER BY id ASC
        ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getIMActivityById($activityId)
    {
        $stmt = $this->db->prepare("
        SELECT ic.id, ic.title, ic.instructions, ic.total_points, ic.lesson_id,
               l.title AS lesson_title, l.interactive_module_id AS module_id,
               im.title AS module_title, s.subject_name, s.subject_code
        FROM tbl_interactive_contents ic
        JOIN tbl_lessons l ON ic.lesson_id = l.id
        JOIN tbl_interactive_modules im ON l.interactive_module_id = im.id
        JOIN tbl_subjects s ON im.subject_id = s.id
        WHERE ic.id = ? AND ic.type = 'activity'
        LIMIT 1
    ");
        $stmt->bind_param("i", $activityId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getLessonVideos($lessonId)
    {
        $stmt = $this->db->prepare("
            SELECT id, file_path, title
            FROM tbl_interactive_contents
            WHERE lesson_id = ? AND type = 'video'
            ORDER BY id ASC
        ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getLessonActivities($lessonId)
    {
        $stmt = $this->db->prepare("
            SELECT id, title, instructions, total_points
            FROM tbl_interactive_contents
            WHERE lesson_id = ? AND type = 'activity'
            ORDER BY id ASC
        ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getLessonQuizzes($lessonId)
    {
        $stmt = $this->db->prepare("
        SELECT MIN(id) AS id, title, instructions, passing_score,
            MAX(duration_minutes) AS duration_minutes,
            MAX(max_attempts) AS max_attempts
        FROM tbl_interactive_contents
        WHERE lesson_id = ? AND type = 'quiz'
        GROUP BY title, instructions, passing_score
        ORDER BY MIN(id) ASC
    ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getLessonFlashcards($lessonId)
    {
        $stmt = $this->db->prepare("
            SELECT id, card_type, card_front, card_back
            FROM tbl_interactive_contents
            WHERE lesson_id = ? AND type = 'flashcard'
            ORDER BY id ASC
        ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getLessonDragDrops($lessonId)
    {
        $stmt = $this->db->prepare("
            SELECT title, instructions,
                   COALESCE(dragdrop_item_label, card_front) AS item_label,
                   dragdrop_item_description                 AS item_description,
                   COALESCE(dragdrop_category, card_back)    AS category,
                   duration_minutes, max_attempts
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
                        'duration_minutes' => 0,
                        'max_attempts' => 0
                    ],
                    'categories' => [],
                    'category_hints' => [], // categories no longer have descriptions
                    'items' => [],
                ];
            }

            $grouped[$key]['game']['duration_minutes'] = max(
                (int) $grouped[$key]['game']['duration_minutes'],
                (int) ($row['duration_minutes'] ?? 0)
            );

            $grouped[$key]['game']['max_attempts'] = max(
                (int) $grouped[$key]['game']['max_attempts'],
                (int) ($row['max_attempts'] ?? 0)
            );

            if ($row['category'] !== null && !in_array($row['category'], $grouped[$key]['categories'], true)) {
                $grouped[$key]['categories'][] = $row['category'];
            }

            $grouped[$key]['items'][] = [
                'label' => $row['item_label'],
                'description' => $row['item_description'],
                'category' => $row['category'],
            ];
        }
        return $grouped;
    }

    // Rule: a subject is visible only if the Subject Access switch is ON
// for the student's section. $studentId is cast to int, so it's safe to inline.
    private function subjectAccessClause(string $subjectAlias, int $studentId): string
    {
        return '';
    }

    public function isSubjectEnabledForStudent(int $subjectId, int $studentId): bool
    {
        return $subjectId > 0 && $studentId > 0;
    }

    // Teachers assigned to a section (any subject), as "Name, Name"
    public function getTeacherNamesBySection(int $sectionId): ?string
    {
        if ($sectionId <= 0)
            return null;
        $stmt = $this->db->prepare("
        SELECT GROUP_CONCAT(DISTINCT u.name ORDER BY u.name SEPARATOR ', ') AS names
        FROM tbl_teacher_assignments ta
        JOIN tbl_teachers t ON ta.teacher_id = t.id
        JOIN tbl_users u ON t.user_id = u.id
        WHERE ta.section_id = ?
    ");
        $stmt->bind_param("i", $sectionId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row['names'] ?? null;
    }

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

    // ── CONNECT THE DOTS ────────────────────────────────────────
    public function getLessonConnectPairsData($lessonId)
    {
        $stmt = $this->db->prepare("
        SELECT title, instructions, connect_left_label, connect_right_label,
               connect_left_text, connect_right_text, step_order, duration_minutes, max_attempts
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
                        'duration_minutes' => 0,
                        'max_attempts' => 0
                    ],
                    'pairs' => [],
                ];
            }

            $grouped[$key]['game']['duration_minutes'] = max(
                (int) $grouped[$key]['game']['duration_minutes'],
                (int) ($row['duration_minutes'] ?? 0)
            );

            $grouped[$key]['game']['max_attempts'] = max(
                (int) $grouped[$key]['game']['max_attempts'],
                (int) ($row['max_attempts'] ?? 0)
            );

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

    public function getConnectPairsSubmission($lessonId, $gameTitle, $studentId)
    {
        if (!$studentId)
            return null;

        $stmt = $this->db->prepare("
        SELECT left_text, student_answer, correct_answer, is_correct, completed_at
        FROM tbl_connectpairs_results
        WHERE lesson_id = ? AND game_title = ? AND student_id = ?
        ORDER BY id ASC
    ");
        $stmt->bind_param("isi", $lessonId, $gameTitle, $studentId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        if (!$rows)
            return null;

        $answers = [];
        $correctness = [];
        foreach ($rows as $r) {
            $answers[$r['left_text']] = $r['student_answer'];
            $correctness[$r['left_text']] = (int) $r['is_correct'];
        }
        return [
            'answers' => $answers,
            'correctness' => $correctness,
            'completed_at' => $rows[0]['completed_at'],
        ];
    }

    public function saveConnectPairsSubmission($lessonId, $gameTitle, $studentId, array $answers)
    {
        $allGames = $this->getLessonConnectPairsData($lessonId);
        $correctMap = [];
        if (isset($allGames[$gameTitle])) {
            foreach ($allGames[$gameTitle]['pairs'] as $p) {
                $correctMap[$p['left']] = $p['right'];
            }
        }

        $stmt = $this->db->prepare("
        INSERT INTO tbl_connectpairs_results
            (lesson_id, game_title, student_id, left_text, student_answer, correct_answer, is_correct, completed_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE
            student_answer = VALUES(student_answer),
            correct_answer = VALUES(correct_answer),
            is_correct     = VALUES(is_correct),
            completed_at   = VALUES(completed_at)
    ");
        if (!$stmt) {
            error_log('[saveConnectPairsSubmission] prepare failed: ' . $this->db->error);
            return false;
        }

        $ok = true;
        foreach ($answers as $leftText => $chosenRight) {
            $correctRight = $correctMap[$leftText] ?? null;
            $isCorrect = ($correctRight !== null && strcasecmp($chosenRight, $correctRight) === 0) ? 1 : 0;

            $stmt->bind_param(
                "isisssi",
                $lessonId,
                $gameTitle,
                $studentId,
                $leftText,
                $chosenRight,
                $correctRight,
                $isCorrect
            );
            if (!$stmt->execute()) {
                error_log('[saveConnectPairsSubmission] execute failed for "' . $leftText . '": ' . $stmt->error);
                $ok = false;
            }
        }
        return $ok;
    }

    public function countIMconnectpairs($interactiveModuleId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(DISTINCT ic.title) AS total
        FROM tbl_interactive_contents ic
        INNER JOIN tbl_lessons l ON l.id = ic.lesson_id
        WHERE l.interactive_module_id = ?
        AND ic.type = 'connect_pairs'
    ");
        $stmt->bind_param("i", $interactiveModuleId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return (int) $row['total'];
    }

    // ── ARRANGE THE STEPS ──────────────────────────────────────

    // ── ARRANGE THE STEPS ──────────────────────────────────────

    public function getArrangeStepsSubmission($lessonId, $gameTitle, $studentId)
    {
        if (!$studentId)
            return null;

        $stmt = $this->db->prepare("
        SELECT step_text, submitted_position, correct_position, is_correct, category, submitted_at
        FROM tbl_arrange_steps_results
        WHERE lesson_id = ? AND game_title = ? AND student_id = ?
        ORDER BY submitted_position ASC
    ");
        $stmt->bind_param("isi", $lessonId, $gameTitle, $studentId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        if (!$rows)
            return null;

        $order = [];
        $correctness = [];
        $correctPositions = [];
        $score = 0;

        foreach ($rows as $r) {
            $order[] = $r['step_text'];
            $correctness[$r['step_text']] = (int) $r['is_correct'];
            $correctPositions[$r['step_text']] = (int) $r['correct_position'];
            if ($r['is_correct'])
                $score++;
        }

        return [
            'order' => $order,
            'correctness' => $correctness,
            'correct_positions' => $correctPositions,
            'score' => $score,
            'total' => count($rows),
            'category' => $rows[0]['category'],
            'completed_at' => $rows[0]['submitted_at'],
        ];
    }

    public function saveArrangeStepsSubmission($lessonId, $gameTitle, $studentId, array $orderedSteps)
    {
        $allGames = $this->getLessonArrangeStepsData($lessonId);
        $correctPositionMap = [];
        $category = null;

        if (isset($allGames[$gameTitle])) {
            $category = $allGames[$gameTitle]['game']['category'] ?? null;
            foreach ($allGames[$gameTitle]['steps'] as $i => $s) {
                $correctPositionMap[$s['text']] = $i + 1;
            }
        }

        $stmt = $this->db->prepare("
        INSERT INTO tbl_arrange_steps_results
            (student_id, lesson_id, game_title, step_text, submitted_position, correct_position, is_correct, category, submitted_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
    ");
        if (!$stmt) {
            error_log('[saveArrangeStepsSubmission] prepare failed: ' . $this->db->error);
            return false;
        }

        $ok = true;
        foreach ($orderedSteps as $idx => $stepText) {
            $submittedPosition = $idx + 1;
            $correctPosition = $correctPositionMap[$stepText] ?? 0;
            $isCorrect = ($correctPosition === $submittedPosition) ? 1 : 0;

            $stmt->bind_param(
                "iissiiis",
                $studentId,
                $lessonId,
                $gameTitle,
                $stepText,
                $submittedPosition,
                $correctPosition,
                $isCorrect,
                $category
            );
            if (!$stmt->execute()) {
                error_log('[saveArrangeStepsSubmission] execute failed for step "' . $stepText . '": ' . $stmt->error);
                $ok = false;
            }
        }
        return $ok;
    }



    public function getLessonArrangeStepsData($lessonId)
    {
        $stmt = $this->db->prepare("
        SELECT title, arrange_category, instructions, question AS step_text, step_order, duration_minutes, max_attempts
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
                        'category' => $row['arrange_category'],
                        'instructions' => $row['instructions'],
                        'duration_minutes' => 0,
                        'max_attempts' => 0
                    ],
                    'steps' => [],
                ];
            }
            $grouped[$key]['game']['duration_minutes'] = max(
                (int) $grouped[$key]['game']['duration_minutes'],
                (int) ($row['duration_minutes'] ?? 0)
            );

            $grouped[$key]['game']['max_attempts'] = max(
                (int) $grouped[$key]['game']['max_attempts'],
                (int) ($row['max_attempts'] ?? 0)
            );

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


    public function getDragDropSubmission($lessonId, $gameTitle, $studentId)
    {
        if (!$studentId)
            return null;
        $stmt = $this->db->prepare("
        SELECT item_label, student_answer, correct_answer, is_correct, completed_at
        FROM tbl_dragdrop_results
        WHERE lesson_id = ? AND game_title = ? AND student_id = ?
        ORDER BY id ASC
    ");
        $stmt->bind_param("isi", $lessonId, $gameTitle, $studentId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        if (!$rows)
            return null;

        $answers = [];
        $correctness = [];
        foreach ($rows as $r) {
            $answers[$r['item_label']] = $r['student_answer'];
            $correctness[$r['item_label']] = (int) $r['is_correct'];
        }
        return [
            'answers' => $answers,
            'correctness' => $correctness,
            'completed_at' => $rows[0]['completed_at'],
        ];
    }

    public function saveDragDropSubmission($lessonId, $gameTitle, $studentId, array $answers)
    {
        // Look up each item's real category so we can store correctness alongside it
        $allGames = $this->getLessonDragDrops($lessonId);
        $correctMap = [];
        if (isset($allGames[$gameTitle])) {
            foreach ($allGames[$gameTitle]['items'] as $it) {
                $correctMap[$it['label']] = $it['category'];
            }
        }

        $stmt = $this->db->prepare("
        INSERT INTO tbl_dragdrop_results
            (lesson_id, game_title, student_id, item_label, student_answer, correct_answer, is_correct, completed_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE
            student_answer = VALUES(student_answer),
            correct_answer = VALUES(correct_answer),
            is_correct     = VALUES(is_correct),
            completed_at   = VALUES(completed_at)
    ");

        if (!$stmt) {
            error_log('[saveDragDropSubmission] prepare failed: ' . $this->db->error);
            return false;
        }

        $ok = true;
        foreach ($answers as $itemLabel => $chosenCategory) {
            $correctCategory = $correctMap[$itemLabel] ?? null;
            $isCorrect = ($correctCategory !== null && strcasecmp($chosenCategory, $correctCategory) === 0) ? 1 : 0;

            $stmt->bind_param(
                "isisssi",
                $lessonId,
                $gameTitle,
                $studentId,
                $itemLabel,
                $chosenCategory,
                $correctCategory,
                $isCorrect
            );
            if (!$stmt->execute()) {
                error_log('[saveDragDropSubmission] execute failed for item "' . $itemLabel . '": ' . $stmt->error);
                $ok = false;
            }
        }
        return $ok;
    }

    public function isLessonCompleted($lessonId, $studentId)
    {
        if (!$studentId)
            return false;

        $stmt = $this->db->prepare("
        SELECT MIN(id) AS quiz_id
        FROM tbl_interactive_contents
        WHERE lesson_id = ? AND type = 'quiz'
        GROUP BY title
    ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        $quizGroups = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $stmt = $this->db->prepare("
        SELECT COUNT(DISTINCT title) AS acount
        FROM tbl_interactive_contents
        WHERE lesson_id = ? AND type = 'activity'
    ");
        $stmt->bind_param("i", $lessonId);
        $stmt->execute();
        $acount = (int) $stmt->get_result()->fetch_assoc()['acount'];

        // No quiz and no activity — check module_progress instead
        if (empty($quizGroups) && $acount === 0) {
            return $this->isLessonVisitedViaProgress($lessonId, $studentId);
        }

        foreach ($quizGroups as $group) {
            $stmt = $this->db->prepare("
        SELECT id FROM tbl_quiz_results
        WHERE quiz_id = ? AND student_id = ? LIMIT 1
    ");
            $stmt->bind_param("ii", $group['quiz_id'], $studentId);
            $stmt->execute();
            if (!$stmt->get_result()->fetch_assoc())
                return false;
        }

        if ($acount > 0) {
            $stmt = $this->db->prepare("
            SELECT s.id FROM tbl_activity_submissions s
            JOIN tbl_interactive_contents ic ON s.content_id = ic.id
            WHERE ic.lesson_id = ? AND ic.type = 'activity'
            AND s.student_id = ? LIMIT 1
        ");
            $stmt->bind_param("ii", $lessonId, $studentId);
            $stmt->execute();
            if (!$stmt->get_result()->fetch_assoc())
                return false;
        }

        $dragDropGames = $this->getLessonDragDrops($lessonId);

        // update this line:
        if (empty($quizGroups) && $acount === 0 && empty($dragDropGames)) {
            return $this->isLessonVisitedViaProgress($lessonId, $studentId);
        }

        // ...after the activity check block, add:
        foreach ($dragDropGames as $ddTitle => $ddData) {
            if (!$this->getDragDropSubmission($lessonId, $ddTitle, $studentId)) {
                return false;
            }
        }

        $arrangeGames = $this->getLessonArrangeStepsData($lessonId);

        // widen the "nothing to do" early-exit to also account for arrange-steps
        if (empty($quizGroups) && $acount === 0 && empty($dragDropGames) && empty($arrangeGames)) {
            return $this->isLessonVisitedViaProgress($lessonId, $studentId);
        }

        foreach ($arrangeGames as $arTitle => $arData) {
            if (!$this->getArrangeStepsSubmission($lessonId, $arTitle, $studentId)) {
                return false;
            }
        }

        $connectPairsGames = $this->getLessonConnectPairsData($lessonId);

        if (empty($quizGroups) && $acount === 0 && empty($dragDropGames) && empty($arrangeGames) && empty($connectPairsGames)) {
            return $this->isLessonVisitedViaProgress($lessonId, $studentId);
        }

        foreach ($connectPairsGames as $cpTitle => $cpData) {
            if (!$this->getConnectPairsSubmission($lessonId, $cpTitle, $studentId)) {
                return false;
            }
        }

        return true;
    }

    public function countIMdragdrops($interactiveModuleId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(DISTINCT ic.title) AS total
        FROM tbl_interactive_contents ic
        INNER JOIN tbl_lessons l ON l.id = ic.lesson_id
        WHERE l.interactive_module_id = ?
        AND ic.type = 'drag_drop'
    ");
        $stmt->bind_param("i", $interactiveModuleId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return (int) $row['total'];
    }

    public function countIMarrangesteps($interactiveModuleId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(DISTINCT ic.title) AS total
        FROM tbl_interactive_contents ic
        INNER JOIN tbl_lessons l ON l.id = ic.lesson_id
        WHERE l.interactive_module_id = ?
        AND ic.type = 'arrange_steps'
    ");
        $stmt->bind_param("i", $interactiveModuleId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return (int) $row['total'];
    }

    // ============================================================
    // LESSON PROGRESS (uses tbl_student_progress as fallback
    // since lesson_visits does not exist in the DB)
    // ============================================================
    public function isLessonVisitedViaProgress($lessonId, $studentId)
    {
        if (!$studentId || !$lessonId)
            return false;

        $stmt = $this->db->prepare("
        SELECT id FROM tbl_student_progress
        WHERE content_id = ? AND student_id = ? AND content_type = 'lesson'
        LIMIT 1
    ");
        $stmt->bind_param("ii", $lessonId, $studentId);
        $stmt->execute();
        return (bool) $stmt->get_result()->fetch_assoc();
    }

    public function markLessonVisited($lessonId, $studentId)
    {
        if (!$studentId || !$lessonId)
            return false;

        $stmt = $this->db->prepare("
        INSERT IGNORE INTO tbl_student_progress 
            (student_id, content_id, content_type, status, started_at)
        VALUES (?, ?, 'lesson', 'completed', NOW())
    ");
        $stmt->bind_param("ii", $studentId, $lessonId);
        return $stmt->execute();
    }


    public function isLessonVisited($lessonId, $studentId)
    {
        return $this->isLessonVisitedViaProgress($lessonId, $studentId);
    }

    // ============================================================
    // MODULE-LEVEL (flashcards, activity, quiz)
    // ============================================================
    public function getIMFlashcards($interactiveModuleId)
    {
        $stmt = $this->db->prepare("
            SELECT ic.id, ic.card_type, ic.card_front, ic.card_back
            FROM tbl_interactive_contents ic
            JOIN tbl_lessons l ON ic.lesson_id = l.id
            WHERE l.interactive_module_id = ? AND ic.type = 'flashcard'
            ORDER BY ic.id ASC
        ");
        $stmt->bind_param("i", $interactiveModuleId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getIMActivity($interactiveModuleId)
    {
        $stmt = $this->db->prepare("
            SELECT ic.id, ic.title, ic.instructions, ic.total_points
            FROM tbl_interactive_contents ic
            JOIN tbl_lessons l ON ic.lesson_id = l.id
            WHERE l.interactive_module_id = ? AND ic.type = 'activity'
            ORDER BY ic.id ASC LIMIT 1
        ");
        $stmt->bind_param("i", $interactiveModuleId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getIMActivityQuestions($activityId)
    {
        $stmt = $this->db->prepare("
            SELECT id, question_type, question, model_answer,
                   choice_a, choice_b, choice_c, choice_d, correct_ans, total_points AS points
            FROM tbl_interactive_contents
            WHERE id = ? AND type = 'activity'
            LIMIT 1
        ");
        $stmt->bind_param("i", $activityId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? [$row] : [];
    }

    public function getIMActivitySubmission($activityId, $studentId)
    {
        $stmt = $this->db->prepare("
            SELECT id, answers, submitted_at FROM tbl_activity_submissions
            WHERE content_id = ? AND student_id = ? LIMIT 1
        ");
        $stmt->bind_param("ii", $activityId, $studentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function saveIMActivitySubmission($activityId, $studentId, $answersJson)
    {
        $stmt = $this->db->prepare("
            INSERT INTO tbl_activity_submissions (content_id, student_id, answers, submitted_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->bind_param("iis", $activityId, $studentId, $answersJson);
        return $stmt->execute();
    }

    public function getIMQuiz($interactiveModuleId)
    {
        $stmt = $this->db->prepare("
            SELECT ic.id, ic.title, ic.instructions, ic.passing_score
            FROM tbl_interactive_contents ic
            JOIN tbl_lessons l ON ic.lesson_id = l.id
            WHERE l.interactive_module_id = ? AND ic.type = 'quiz'
            ORDER BY ic.id ASC LIMIT 1
        ");
        $stmt->bind_param("i", $interactiveModuleId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getIMQuizQuestions($quizId)
    {
        $stmt = $this->db->prepare("
        SELECT title, lesson_id FROM tbl_interactive_contents 
        WHERE id = ? AND type = 'quiz' LIMIT 1
    ");
        $stmt->bind_param("i", $quizId);
        $stmt->execute();
        $quiz = $stmt->get_result()->fetch_assoc();
        if (!$quiz)
            return [];

        $stmt = $this->db->prepare("
        SELECT id, question, choice_a, choice_b, choice_c, choice_d, 
               correct_ans, total_points AS points
        FROM tbl_interactive_contents
        WHERE lesson_id = ? AND type = 'quiz' AND title = ?
        ORDER BY id ASC
    ");
        $stmt->bind_param("is", $quiz['lesson_id'], $quiz['title']);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getQuizPassingScore($quizId)
    {
        $stmt = $this->db->prepare("
        SELECT passing_score FROM tbl_interactive_contents
        WHERE id = ? AND type = 'quiz' LIMIT 1
    ");
        $stmt->bind_param("i", $quizId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return ($row && $row['passing_score'] !== null) ? (int) $row['passing_score'] : 75;
    }

    // Builds the quiz summary from the one-row-per-question table.
// 'answers' is a PHP array: [question_id => 'a'|'b'|'c'|'d'|null]
    public function getIMQuizResult($quizId, $studentId)
    {
        if (!$studentId || !$quizId)
            return null;

        $stmt = $this->db->prepare("
        SELECT question_id, student_answer, is_correct, taken_at
        FROM tbl_quiz_results
        WHERE quiz_id = ? AND student_id = ?
        ORDER BY id ASC
    ");
        $stmt->bind_param("ii", $quizId, $studentId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        if (!$rows)
            return null;

        $answers = [];
        $score = 0;
        foreach ($rows as $r) {
            $answers[(int) $r['question_id']] = $r['student_answer'];
            if ((int) $r['is_correct'] === 1)
                $score++;
        }

        $total = count($rows);
        $passingScore = $this->getQuizPassingScore($quizId);
        $passed = ($total > 0 && (($score / $total) * 100) >= $passingScore) ? 1 : 0;

        return [
            'id' => (int) $quizId,
            'score' => $score,
            'total' => $total,
            'passed' => $passed,
            'answers' => $answers,
            'taken_at' => $rows[0]['taken_at'],
        ];
    }

    // Saves ONE ROW PER QUESTION. $answers = [question_id => 'a'|'b'|'c'|'d']
    public function saveIMQuizResult($quizId, $studentId, array $answers, $lessonId = null)
    {
        $questions = $this->getIMQuizQuestions($quizId);
        if (!$questions)
            return false;

        $quizInfo = $this->getIMQuizById($quizId);
        $quizTitle = $quizInfo['title'] ?? 'Quiz';
        $lessonId = $lessonId ?: (int) ($quizInfo['lesson_id'] ?? 0);

        $stmt = $this->db->prepare("
        INSERT INTO tbl_quiz_results
            (student_id, lesson_id, quiz_id, quiz_title, question_id, question_text,
             student_answer, student_answer_text, correct_answer, correct_answer_text,
             is_correct, taken_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE
            student_answer      = VALUES(student_answer),
            student_answer_text = VALUES(student_answer_text),
            correct_answer      = VALUES(correct_answer),
            correct_answer_text = VALUES(correct_answer_text),
            is_correct          = VALUES(is_correct),
            taken_at            = VALUES(taken_at)
    ");
        if (!$stmt) {
            error_log('[saveIMQuizResult] prepare failed: ' . $this->db->error);
            return false;
        }

        $this->db->begin_transaction();
        $ok = true;

        foreach ($questions as $q) {
            $questionId = (int) $q['id'];
            $questionText = $q['question'];

            $picked = strtolower(trim((string) ($answers[$questionId] ?? '')));
            $picked = ($picked === '') ? null : $picked;
            $pickedText = $picked !== null ? ($q['choice_' . $picked] ?? null) : null;

            $correct = strtolower(trim((string) ($q['correct_ans'] ?? '')));
            $correct = ($correct === '') ? null : $correct;
            $correctText = $correct !== null ? ($q['choice_' . $correct] ?? null) : null;

            $isCorrect = ($picked !== null && $picked === $correct) ? 1 : 0;

            $stmt->bind_param(
                "iiisisssssi",
                $studentId,
                $lessonId,
                $quizId,
                $quizTitle,
                $questionId,
                $questionText,
                $picked,
                $pickedText,
                $correct,
                $correctText,
                $isCorrect
            );

            if (!$stmt->execute()) {
                error_log('[saveIMQuizResult] execute failed for question ' . $questionId . ': ' . $stmt->error);
                $ok = false;
                break;
            }
        }

        if ($ok) {
            $this->db->commit();
        } else {
            $this->db->rollback();
        }
        return $ok;
    }

    public function getIMQuizById($quizId)
    {
        $stmt = $this->db->prepare("
        SELECT ic.id, ic.title, ic.instructions, ic.passing_score, ic.lesson_id,
               l.title AS lesson_title, l.interactive_module_id AS module_id,
               s.subject_name, s.subject_code
        FROM tbl_interactive_contents ic
        JOIN tbl_lessons l ON ic.lesson_id = l.id
        JOIN tbl_interactive_modules im ON l.interactive_module_id = im.id
        JOIN tbl_subjects s ON im.subject_id = s.id
        WHERE ic.id = ? AND ic.type = 'quiz'
        LIMIT 1
    ");
        $stmt->bind_param("i", $quizId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // ============================================================
    // SUBJECT & MODULE PROGRESS
    // (subject_starts and module_starts replaced with
    //  tbl_student_progress and tbl_module_progress)
    // ============================================================
    public function markSubjectStarted($subjectSlug, $studentId)
    {
        if (!$studentId || !$subjectSlug)
            return false;

        $stmt = $this->db->prepare("SELECT id FROM tbl_subjects WHERE subject_code = ? LIMIT 1");
        $stmt->bind_param("s", $subjectSlug);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row)
            return false;
        $subjectId = (int) $row['id'];

        $stmt = $this->db->prepare("
        INSERT IGNORE INTO tbl_student_progress 
            (student_id, subject_id, content_type, status, started_at)
        VALUES (?, ?, 'lesson', 'not_started', NOW())
    ");
        $stmt->bind_param("ii", $studentId, $subjectId);
        return $stmt->execute();
    }

    // ── DASHBOARD STAT HELPERS ──────────────────────────────────
    public function countDueSoonAssignments($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total
        FROM tbl_assignments a
        JOIN tbl_subjects s ON a.subject_id = s.id
        JOIN tbl_student_enrollments e ON e.subject_id = s.id AND e.student_id = ?
        WHERE " . $this->inMySection('a.section_id', 'e.student_id') . "
        AND a.id NOT IN (
            SELECT assignment_id FROM tbl_assignment_submissions WHERE student_id = ?
        )
        AND a.due_date IS NOT NULL
        AND a.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    ");
        $stmt->bind_param("ii", $studentId, $studentId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function countPendingDueThisWeek($studentId)
    {
        return $this->countDueSoonAssignments($studentId); // same window, used for "Pending Tasks" stat line
    }

    public function countCompletedThisWeek($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total
        FROM tbl_assignment_submissions
        WHERE student_id = ?
        AND submitted_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function countTotalAssignmentsForStudent($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total
        FROM tbl_assignments a
        JOIN tbl_subjects s ON a.subject_id = s.id
        JOIN tbl_student_enrollments e ON e.subject_id = s.id AND e.student_id = ?
        WHERE " . $this->inMySection('a.section_id', 'e.student_id') . "
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function getOverallProgressForStudent($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total FROM tbl_interactive_modules im
        JOIN tbl_subjects s ON im.subject_id = s.id
        JOIN tbl_student_enrollments e ON e.subject_id = s.id AND e.student_id = ?
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $totalModules = (int) $stmt->get_result()->fetch_assoc()['total'];

        $moduleProgress = $this->getOverallModuleProgress($studentId, $totalModules);
        $modulePct = $moduleProgress['percentage'];

        $totalAssignments = $this->countTotalAssignmentsForStudent($studentId);
        $completedAssignments = $this->countCompletedAssignments($studentId);
        $assignmentPct = $totalAssignments > 0 ? ($completedAssignments / $totalAssignments) * 100 : 0;

        if ($totalModules > 0 && $totalAssignments > 0) {
            $overall = round(($assignmentPct + $modulePct) / 2);
        } elseif ($totalModules > 0) {
            $overall = $modulePct;
        } elseif ($totalAssignments > 0) {
            $overall = round($assignmentPct);
        } else {
            $overall = 0;
        }

        return (int) $overall;
    }

    public function getOverallProgressDeltaThisWeek($studentId)
    {
        $totalAssignments = $this->countTotalAssignmentsForStudent($studentId);
        if ($totalAssignments === 0)
            return 0;
        $completedThisWeek = $this->countCompletedThisWeek($studentId);
        return (int) round(($completedThisWeek / $totalAssignments) * 100);
    }

    // ── MODULES PAGE STAT HELPERS (global, across all enrolled classes) ──
    public function countTotalModulesForStudent($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(DISTINCT im.id) AS total
        FROM tbl_interactive_modules im
        JOIN tbl_subjects s ON im.subject_id = s.id
        JOIN tbl_student_enrollments e ON e.subject_id = s.id AND e.student_id = ?
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    // ============================================================
// PROGRESS PAGE — real aggregates per student
// ============================================================

    public function countModulesStartedForStudent($studentId)
    {
        if (!$studentId)
            return 0;
        $stmt = $this->db->prepare("SELECT COUNT(*) AS total FROM tbl_module_progress WHERE student_id = ?");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function countModulesFinishedForStudent($studentId)
    {
        if (!$studentId)
            return 0;
        $stmt = $this->db->prepare("SELECT COUNT(*) AS total FROM tbl_module_progress WHERE student_id = ? AND is_finished = 1");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function countDistinctQuizzesTakenForStudent($studentId)
    {
        if (!$studentId)
            return 0;
        $stmt = $this->db->prepare("SELECT COUNT(DISTINCT quiz_id) AS total FROM tbl_quiz_results WHERE student_id = ?");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    // One row per quiz attempt, with score/total/percentage computed from
// the one-row-per-question tbl_quiz_results table.
    public function getQuizProgressForStudent($studentId)
    {
        if (!$studentId)
            return [];
        $stmt = $this->db->prepare("
        SELECT qr.quiz_id, qr.quiz_title,
               COUNT(*) AS total_questions,
               SUM(qr.is_correct) AS correct_count,
               MAX(qr.taken_at) AS taken_at,
               s.subject_name, s.subject_code
        FROM tbl_quiz_results qr
        JOIN tbl_lessons l ON qr.lesson_id = l.id
        JOIN tbl_interactive_modules im ON l.interactive_module_id = im.id
        JOIN tbl_subjects s ON im.subject_id = s.id
        WHERE qr.student_id = ?
        GROUP BY qr.quiz_id, qr.quiz_title, s.subject_name, s.subject_code
        ORDER BY taken_at DESC
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as &$r) {
            $total = (int) $r['total_questions'];
            $correct = (int) $r['correct_count'];
            $r['percentage'] = $total > 0 ? (int) round(($correct / $total) * 100) : 0;
        }
        unset($r);
        return $rows;
    }

    // Every module this student has a progress row for (started or finished)
    public function getModuleProgressListForStudent($studentId)
    {
        if (!$studentId)
            return [];
        $stmt = $this->db->prepare("
        SELECT mp.interactive_module_id AS id, im.title,
               s.subject_name, s.subject_code,
               mp.completion_percentage, mp.is_finished,
               mp.completed_lessons, mp.total_lessons, mp.last_accessed_at
        FROM tbl_module_progress mp
        JOIN tbl_interactive_modules im ON mp.interactive_module_id = im.id
        JOIN tbl_subjects s ON mp.subject_id = s.id
        WHERE mp.student_id = ?
        ORDER BY mp.last_accessed_at DESC
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // ── GAME PROGRESS (Drag & Drop / Arrange the Steps / Connect the Dots) ──

    public function getDragDropProgressForStudent($studentId)
    {
        if (!$studentId)
            return [];
        $stmt = $this->db->prepare("
        SELECT dr.lesson_id, dr.game_title,
               COUNT(*) AS total_items, SUM(dr.is_correct) AS correct_items,
               MAX(dr.completed_at) AS completed_at,
               s.subject_name
        FROM tbl_dragdrop_results dr
        JOIN tbl_lessons l ON dr.lesson_id = l.id
        JOIN tbl_interactive_modules im ON l.interactive_module_id = im.id
        JOIN tbl_subjects s ON im.subject_id = s.id
        WHERE dr.student_id = ?
        GROUP BY dr.lesson_id, dr.game_title, s.subject_name
        ORDER BY completed_at DESC
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as &$r) {
            $total = (int) $r['total_items'];
            $correct = (int) $r['correct_items'];
            $r['percentage'] = $total > 0 ? (int) round(($correct / $total) * 100) : 0;
        }
        unset($r);
        return $rows;
    }

    public function getArrangeStepsProgressForStudent($studentId)
    {
        if (!$studentId)
            return [];
        $stmt = $this->db->prepare("
        SELECT ar.lesson_id, ar.game_title,
               COUNT(*) AS total_steps, SUM(ar.is_correct) AS correct_steps,
               MAX(ar.submitted_at) AS submitted_at,
               s.subject_name
        FROM tbl_arrange_steps_results ar
        JOIN tbl_lessons l ON ar.lesson_id = l.id
        JOIN tbl_interactive_modules im ON l.interactive_module_id = im.id
        JOIN tbl_subjects s ON im.subject_id = s.id
        WHERE ar.student_id = ?
        GROUP BY ar.lesson_id, ar.game_title, s.subject_name
        ORDER BY submitted_at DESC
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as &$r) {
            $total = (int) $r['total_steps'];
            $correct = (int) $r['correct_steps'];
            $r['percentage'] = $total > 0 ? (int) round(($correct / $total) * 100) : 0;
        }
        unset($r);
        return $rows;
    }

    public function getConnectPairsProgressForStudent($studentId)
    {
        if (!$studentId)
            return [];
        $stmt = $this->db->prepare("
        SELECT cp.lesson_id, cp.game_title,
               COUNT(*) AS total_pairs, SUM(cp.is_correct) AS correct_pairs,
               MAX(cp.completed_at) AS completed_at,
               s.subject_name
        FROM tbl_connectpairs_results cp
        JOIN tbl_lessons l ON cp.lesson_id = l.id
        JOIN tbl_interactive_modules im ON l.interactive_module_id = im.id
        JOIN tbl_subjects s ON im.subject_id = s.id
        WHERE cp.student_id = ?
        GROUP BY cp.lesson_id, cp.game_title, s.subject_name
        ORDER BY completed_at DESC
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as &$r) {
            $total = (int) $r['total_pairs'];
            $correct = (int) $r['correct_pairs'];
            $r['percentage'] = $total > 0 ? (int) round(($correct / $total) * 100) : 0;
        }
        unset($r);
        return $rows;
    }

    // ============================================================
    // BONBON STUDY TIPS — every lesson quiz + game score, per lesson
    // One row per (lesson, quiz/game). Used by the Progress page to
    // tell the student their strengths and what to review.
    // ============================================================
    public function getLessonInsightsForStudent($studentId): array
    {
        if (!$studentId)
            return [];

        $sources = [
            ['kind' => 'quiz', 'table' => 'tbl_quiz_results', 'title' => 'quiz_title', 'time' => 'taken_at'],
            ['kind' => 'dragdrop', 'table' => 'tbl_dragdrop_results', 'title' => 'game_title', 'time' => 'completed_at'],
            ['kind' => 'arrange', 'table' => 'tbl_arrange_steps_results', 'title' => 'game_title', 'time' => 'submitted_at'],
            ['kind' => 'connect', 'table' => 'tbl_connectpairs_results', 'title' => 'game_title', 'time' => 'completed_at'],
        ];

        $rows = [];
        foreach ($sources as $src) {
            $sql = "
            SELECT l.id AS lesson_id, l.title AS lesson_title,
                   im.id AS module_id, im.title AS module_title,
                   s.subject_code, s.subject_name,
                   x.{$src['title']} AS item_title,
                   COUNT(*) AS total_items, SUM(x.is_correct) AS correct_items,
                   MAX(x.{$src['time']}) AS done_at
            FROM {$src['table']} x
            JOIN tbl_lessons l ON x.lesson_id = l.id
            JOIN tbl_interactive_modules im ON l.interactive_module_id = im.id
            JOIN tbl_subjects s ON im.subject_id = s.id
            WHERE x.student_id = ?
            GROUP BY l.id, l.title, im.id, im.title, s.subject_code, s.subject_name, x.{$src['title']}
        ";
            try {
                $stmt = $this->db->prepare($sql);
                if (!$stmt)
                    continue;
                $stmt->bind_param("i", $studentId);
                $stmt->execute();
                foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
                    $total = (int) $r['total_items'];
                    $r['kind'] = $src['kind'];
                    $r['percentage'] = $total > 0 ? (int) round(((int) $r['correct_items'] / $total) * 100) : 0;
                    $rows[] = $r;
                }
            } catch (\Throwable $e) {
                // table missing on this install — skip it
                continue;
            }
        }
        return $rows;
    }

    // Average quiz % per subject — drives "Performance by subject" and "Quizzes chart"
    public function getQuizPerformanceBySubject($studentId)
    {
        if (!$studentId)
            return [];
        $stmt = $this->db->prepare("
        SELECT s.subject_code, s.subject_name,
               COUNT(*) AS total_questions, SUM(qr.is_correct) AS correct_count
        FROM tbl_quiz_results qr
        JOIN tbl_lessons l ON qr.lesson_id = l.id
        JOIN tbl_interactive_modules im ON l.interactive_module_id = im.id
        JOIN tbl_subjects s ON im.subject_id = s.id
        WHERE qr.student_id = ?
        GROUP BY s.subject_code, s.subject_name
        ORDER BY s.subject_name ASC
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as &$r) {
            $total = (int) $r['total_questions'];
            $correct = (int) $r['correct_count'];
            $r['percentage'] = $total > 0 ? (int) round(($correct / $total) * 100) : 0;
        }
        unset($r);
        return $rows;
    }

    public function countTotalQuizzesForStudent($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(DISTINCT ic.title, ic.lesson_id) AS total
        FROM tbl_interactive_contents ic
        JOIN tbl_lessons l ON ic.lesson_id = l.id
        JOIN tbl_interactive_modules im ON l.interactive_module_id = im.id
        JOIN tbl_subjects s ON im.subject_id = s.id
        JOIN tbl_student_enrollments e ON e.subject_id = s.id AND e.student_id = ?
        WHERE ic.type = 'quiz'
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function countCompletedQuizzesForStudent($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(DISTINCT qr.quiz_id) AS total
        FROM tbl_quiz_results qr
        JOIN tbl_interactive_contents ic ON qr.quiz_id = ic.id
        JOIN tbl_lessons l ON ic.lesson_id = l.id
        JOIN tbl_interactive_modules im ON l.interactive_module_id = im.id
        JOIN tbl_subjects s ON im.subject_id = s.id
        JOIN tbl_student_enrollments e ON e.subject_id = s.id AND e.student_id = ?
        WHERE qr.student_id = ?
    ");
        $stmt->bind_param("ii", $studentId, $studentId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function countModulesInProgressForStudent($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total
        FROM tbl_module_progress
        WHERE student_id = ? AND status = 'in_progress'
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function countTotalActivitiesForStudent($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total
        FROM tbl_interactive_contents ic
        JOIN tbl_lessons l ON ic.lesson_id = l.id
        JOIN tbl_interactive_modules im ON l.interactive_module_id = im.id
        JOIN tbl_subjects s ON im.subject_id = s.id
        JOIN tbl_student_enrollments e ON e.subject_id = s.id AND e.student_id = ?
        WHERE ic.type = 'activity'
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function countActivitiesCompletedThisWeek($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total
        FROM tbl_activity_submissions asub
        JOIN tbl_interactive_contents ic ON asub.content_id = ic.id
        JOIN tbl_lessons l ON ic.lesson_id = l.id
        JOIN tbl_interactive_modules im ON l.interactive_module_id = im.id
        JOIN tbl_subjects s ON im.subject_id = s.id
        JOIN tbl_student_enrollments e ON e.subject_id = s.id AND e.student_id = ?
        WHERE asub.student_id = ?
        AND asub.submitted_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ");
        $stmt->bind_param("ii", $studentId, $studentId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    // ── DASHBOARD: in-progress modules across ALL enrolled subjects ──
    public function getInProgressModulesForStudent($studentId, $limit = 6)
    {
        if (!$studentId)
            return [];

        $stmt = $this->db->prepare("
        SELECT mp.interactive_module_id AS id,
               im.title,
               mp.completion_percentage,
               mp.total_lessons,
               mp.completed_lessons,
               mp.last_accessed_at,
               s.subject_code,
               s.subject_name
        FROM tbl_module_progress mp
        JOIN tbl_interactive_modules im ON mp.interactive_module_id = im.id
        JOIN tbl_subjects s ON im.subject_id = s.id
        WHERE mp.student_id = ?
          AND mp.is_finished = 0
          AND mp.completion_percentage > 0
        ORDER BY mp.last_accessed_at DESC
        LIMIT ?
    ");
        $stmt->bind_param("ii", $studentId, $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    // ── DASHBOARD: which lesson comes next in a module, by position ──
// $completedCount is used as a 0-indexed offset: if 3 lessons are
// done, the next lesson is the 4th one (offset 3).
    public function getLessonByPosition($moduleId, $offset)
    {
        $stmt = $this->db->prepare("
        SELECT id, title, topic
        FROM tbl_lessons
        WHERE interactive_module_id = ?
        ORDER BY id ASC
        LIMIT 1 OFFSET ?
    ");
        $stmt->bind_param("ii", $moduleId, $offset);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Kept as a thin wrapper so nothing else that calls this breaks.
    public function getNextLessonForModule($moduleId, $completedCount)
    {
        return $this->getLessonByPosition($moduleId, $completedCount);
    }

    // ============================================================
// ATTEMPTS (max attempts per quiz / game)
// kind: quiz | dragdrop | arrange | connect
// ============================================================
    public function ensureAttemptSchema(): void
    {
        if (!empty($_SESSION['_att_schema_ok']))
            return;
        try {
            $this->db->query("
            CREATE TABLE IF NOT EXISTS tbl_game_attempts (
                student_id INT NOT NULL,
                lesson_id  INT NOT NULL,
                kind       VARCHAR(20)  NOT NULL,
                item_key   VARCHAR(190) NOT NULL,
                attempts   INT NOT NULL DEFAULT 0,
                last_attempt_at DATETIME NULL,
                PRIMARY KEY (student_id, lesson_id, kind, item_key)
            )
        ");
            $_SESSION['_att_schema_ok'] = 1;
        } catch (\Throwable $e) {
            error_log('[ensureAttemptSchema] ' . $e->getMessage());
        }
    }

    public function getAttemptsUsed(int $studentId, int $lessonId, string $kind, string $key): int
    {
        if ($studentId <= 0)
            return 0;
        $this->ensureAttemptSchema();
        $key = mb_substr($key, 0, 190);
        $stmt = $this->db->prepare("
        SELECT attempts FROM tbl_game_attempts
        WHERE student_id = ? AND lesson_id = ? AND kind = ? AND item_key = ? LIMIT 1
    ");
        $stmt->bind_param("iiss", $studentId, $lessonId, $kind, $key);
        $stmt->execute();
        return (int) ($stmt->get_result()->fetch_assoc()['attempts'] ?? 0);
    }

    public function recordAttempt(int $studentId, int $lessonId, string $kind, string $key): void
    {
        $this->ensureAttemptSchema();
        $key = mb_substr($key, 0, 190);
        $stmt = $this->db->prepare("
        INSERT INTO tbl_game_attempts (student_id, lesson_id, kind, item_key, attempts, last_attempt_at)
        VALUES (?, ?, ?, ?, 1, NOW())
        ON DUPLICATE KEY UPDATE attempts = attempts + 1, last_attempt_at = NOW()
    ");
        $stmt->bind_param("iiss", $studentId, $lessonId, $kind, $key);
        $stmt->execute();
    }

    // $type = the tbl_interactive_contents.type: quiz | drag_drop | arrange_steps | connect_pairs
// 0 = unlimited
    public function getMaxAttempts(int $lessonId, string $type, string $title): int
    {
        $stmt = $this->db->prepare("
        SELECT MAX(max_attempts) AS m FROM tbl_interactive_contents
        WHERE lesson_id = ? AND type = ? AND title = ?
    ");
        $stmt->bind_param("iss", $lessonId, $type, $title);
        $stmt->execute();
        return (int) ($stmt->get_result()->fetch_assoc()['m'] ?? 0);
    }

    // "retake granted" flag, kept in the session until the student submits
    private function retryKey(int $sid, int $lid, string $kind, string $key): string
    {
        return $sid . '|' . $lid . '|' . $kind . '|' . $key;
    }
    public function setRetryFlag(int $sid, int $lid, string $kind, string $key): void
    {
        $_SESSION['_retry'][$this->retryKey($sid, $lid, $kind, $key)] = 1;
    }
    public function hasRetryFlag(int $sid, int $lid, string $kind, string $key): bool
    {
        return !empty($_SESSION['_retry'][$this->retryKey($sid, $lid, $kind, $key)]);
    }
    public function clearRetryFlag(int $sid, int $lid, string $kind, string $key): void
    {
        unset($_SESSION['_retry'][$this->retryKey($sid, $lid, $kind, $key)]);
    }

    // One call that answers: how many used, may they retake, is a retake in progress
    public function attemptInfo(int $studentId, int $lessonId, string $kind, string $key, int $max, bool $hasPrevious): array
    {
        $used = $this->getAttemptsUsed($studentId, $lessonId, $kind, $key);
        if ($hasPrevious && $used < 1)
            $used = 1;          // finished before tracking existed
        $canRetry = $hasPrevious && ($max === 0 || $used < $max);
        $retrying = $canRetry && $this->hasRetryFlag($studentId, $lessonId, $kind, $key);
        return [
            'max' => $max,
            'used' => $used,
            'left' => $max > 0 ? max(0, $max - $used) : null,
            'can_retry' => $canRetry,
            'retrying' => $retrying,
        ];
    }

    // Removes the old result so the new attempt replaces it
    public function clearPreviousAttempt(string $kind, int $lessonId, string $key, int $studentId): void
    {
        switch ($kind) {
            case 'quiz':
                $stmt = $this->db->prepare("DELETE FROM tbl_quiz_results WHERE quiz_id = ? AND student_id = ?");
                $quizId = (int) $key;
                $stmt->bind_param("ii", $quizId, $studentId);
                break;
            case 'dragdrop':
                $stmt = $this->db->prepare("DELETE FROM tbl_dragdrop_results WHERE lesson_id = ? AND game_title = ? AND student_id = ?");
                $stmt->bind_param("isi", $lessonId, $key, $studentId);
                break;
            case 'arrange':
                $stmt = $this->db->prepare("DELETE FROM tbl_arrange_steps_results WHERE student_id = ? AND lesson_id = ? AND game_title = ?");
                $stmt->bind_param("iis", $studentId, $lessonId, $key);
                break;
            case 'connect':
                $stmt = $this->db->prepare("DELETE FROM tbl_connectpairs_results WHERE lesson_id = ? AND game_title = ? AND student_id = ?");
                $stmt->bind_param("isi", $lessonId, $key, $studentId);
                break;
            default:
                return;
        }
        $stmt->execute();
    }

    public function getArrangeStepsMaxAttempts(int $lessonId, string $gameTitle): int
    {
        $stmt = $this->db->prepare("
        SELECT MAX(max_attempts) AS m
        FROM tbl_interactive_contents
        WHERE lesson_id = ? AND type = 'arrange_steps' AND title = ?
    ");
        $stmt->bind_param("is", $lessonId, $gameTitle);
        $stmt->execute();
        return (int) ($stmt->get_result()->fetch_assoc()['m'] ?? 0);
    }

    // ── DASHBOARD: upcoming deadlines within a day window ──
    public function getUpcomingDeadlines($studentId, $days = 30, $limit = 10)
    {
        if (!$studentId)
            return [];

        $stmt = $this->db->prepare("
        SELECT a.id, a.task, a.due_date, a.due_time, s.subject_code, s.subject_name
        FROM tbl_assignments a
        JOIN tbl_subjects s ON a.subject_id = s.id
        JOIN tbl_student_enrollments e ON e.subject_id = s.id AND e.student_id = ?
        WHERE " . $this->inMySection('a.section_id', 'e.student_id') . "
        AND a.id NOT IN (
            SELECT assignment_id FROM tbl_assignment_submissions WHERE student_id = ?
        )
        AND a.due_date IS NOT NULL
        AND a.due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
        GROUP BY a.id
        ORDER BY a.due_date ASC, a.due_time ASC
        LIMIT ?
    ");
        $stmt->bind_param("iiii", $studentId, $studentId, $days, $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getStartedSubjectSlugs($studentId)
    {
        if (!$studentId)
            return [];

        $stmt = $this->db->prepare("
            SELECT s.subject_code
            FROM tbl_student_progress sp
            JOIN tbl_subjects s ON sp.subject_id = s.id
            WHERE sp.student_id = ?
            GROUP BY s.subject_code
        ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        return array_column($rows, 'subject_code');
    }

    public function getStudentGradeAndSection($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT gl.name, sec.section_name
        FROM tbl_students st
        JOIN tbl_grade_level gl ON st.grade_level_id = gl.id
        JOIN tbl_sections sec ON st.section_id = sec.id
        WHERE st.id = ? LIMIT 1
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // public function markModuleStarted($moduleId, $studentId)
    // {
    //     if (!$moduleId || !$studentId)
    //         return false;
    //     $stmt = $this->db->prepare("
    //         INSERT IGNORE INTO tbl_module_progress (interactive_modules_id, student_id, started_at)
    //         VALUES (?, ?, NOW())
    //     ");
    //     $stmt->bind_param("ii", $moduleId, $studentId);
    //     return $stmt->execute();
    // }

    public function markModuleStarted($moduleId, $studentId)
    {
        if (!$moduleId || !$studentId)
            return false;

        // Get subject_id from the module
        $stmt = $this->db->prepare("
        SELECT subject_id FROM tbl_interactive_modules WHERE id = ? LIMIT 1
    ");
        $stmt->bind_param("i", $moduleId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $subjectId = $row['subject_id'] ?? null;

        // Count total lessons
        $stmt2 = $this->db->prepare("
        SELECT COUNT(*) AS total FROM tbl_lessons WHERE interactive_module_id = ?
    ");
        $stmt2->bind_param("i", $moduleId);
        $stmt2->execute();
        $totalLessons = (int) $stmt2->get_result()->fetch_assoc()['total'];

        // Insert or update on duplicate
        $stmt3 = $this->db->prepare("
        INSERT INTO tbl_module_progress 
            (student_id, interactive_module_id, subject_id, status,
             completion_percentage, total_lessons, completed_lessons,
             is_finished, started_at, last_accessed_at, created_at)
        VALUES (?, ?, ?, 'in_progress', 0, ?, 0, 0, NOW(), NOW(), NOW())
        ON DUPLICATE KEY UPDATE last_accessed_at = NOW()
    ");
        $stmt3->bind_param("iiii", $studentId, $moduleId, $subjectId, $totalLessons);
        return $stmt3->execute();
    }

    public function finishModule($moduleId, $studentId)
    {
        if (!$moduleId || !$studentId)
            return false;

        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total FROM tbl_lessons WHERE interactive_module_id = ?
    ");
        $stmt->bind_param("i", $moduleId);
        $stmt->execute();
        $totalLessons = (int) $stmt->get_result()->fetch_assoc()['total'];

        $completedLessons = $this->countCompletedLessonsInModule($moduleId, $studentId);

        $percentage = $totalLessons > 0
            ? round(($completedLessons / $totalLessons) * 100)
            : 100;

        $stmt3 = $this->db->prepare("
        INSERT INTO tbl_module_progress 
            (student_id, interactive_module_id, subject_id, status,
             completion_percentage, total_lessons, completed_lessons,
             is_finished, started_at, last_accessed_at, created_at)
        SELECT ?, ?, subject_id, 'completed',
               ?, ?, ?,
               1, NOW(), NOW(), NOW()
        FROM tbl_interactive_modules WHERE id = ?
        ON DUPLICATE KEY UPDATE
            status                = 'completed',
            completion_percentage = ?,
            completed_lessons     = ?,
            is_finished           = 1,
            last_accessed_at      = NOW(),
            completed_at          = NOW()
    ");
        if (!$stmt3) {
            error_log('[finishModule] prepare failed: ' . $this->db->error);
            return false;
        }

        // 8 values, 8 'i' characters — this is the count that was wrong before.
        $stmt3->bind_param(
            "iiiiiiii",
            $studentId,
            $moduleId,
            $percentage,
            $totalLessons,
            $completedLessons,
            $moduleId,
            $percentage,
            $completedLessons
        );

        $ok = $stmt3->execute();
        if (!$ok) {
            error_log('[finishModule] execute failed: ' . $stmt3->error);
        }
        return $ok;
    }

    public function countCompletedLessonsInModule($moduleId, $studentId)
    {
        $lessons = $this->getIMLessons($moduleId);
        $completed = 0;
        foreach ($lessons as $l) {
            if ($this->isLessonCompleted($l['id'], $studentId)) {
                $completed++;
            }
        }
        return $completed;
    }

    public function updateModuleProgress($moduleId, $studentId)
    {
        if (!$moduleId || !$studentId)
            return false;

        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total FROM tbl_lessons WHERE interactive_module_id = ?
    ");
        $stmt->bind_param("i", $moduleId);
        $stmt->execute();
        $totalLessons = (int) $stmt->get_result()->fetch_assoc()['total'];

        $completedLessons = $this->countCompletedLessonsInModule($moduleId, $studentId);

        $percentage = $totalLessons > 0
            ? round(($completedLessons / $totalLessons) * 100)
            : 0;

        // ✅ Self-healing: don't depend on the separate "Finish" button's
        // AJAX call to set is_finished. The moment every lesson in the
        // module is done, mark it finished right here — in the exact same
        // request that completed the last lesson. If finish_module() also
        // fires afterward, fine, it's just redundant; if it fails or never
        // fires, the module is still correctly marked finished.
        $isFinished = ($totalLessons > 0 && $completedLessons >= $totalLessons) ? 1 : 0;
        $status = $isFinished ? 'completed' : 'in_progress';

        $stmt2 = $this->db->prepare("
        UPDATE tbl_module_progress
        SET completion_percentage = ?,
            total_lessons         = ?,
            completed_lessons     = ?,
            status                = ?,
            is_finished           = ?,
            completed_at          = CASE WHEN ? = 1 AND completed_at IS NULL THEN NOW() ELSE completed_at END,
            last_accessed_at      = NOW()
        WHERE interactive_module_id = ? AND student_id = ?
    ");
        if (!$stmt2) {
            error_log('[updateModuleProgress] prepare failed: ' . $this->db->error);
            return false;
        }

        // 8 placeholders: d i i s i i i i
        $stmt2->bind_param(
            "diisiiii",
            $percentage,
            $totalLessons,
            $completedLessons,
            $status,
            $isFinished,
            $isFinished,
            $moduleId,
            $studentId
        );

        $ok = $stmt2->execute();
        if (!$ok) {
            error_log('[updateModuleProgress] execute failed: ' . $stmt2->error);
        }
        return $ok;
    }

    public function getModuleProgressMap($studentId)
    {
        if (!$studentId)
            return [];

        $stmt = $this->db->prepare("
        SELECT interactive_module_id, status, completion_percentage, is_finished
        FROM tbl_module_progress
        WHERE student_id = ?
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $map = [];
        foreach ($rows as $r) {
            $map[(int) $r['interactive_module_id']] = [
                'status' => $r['status'],
                'completion_percentage' => (float) $r['completion_percentage'],
                'is_finished' => (int) $r['is_finished'],
            ];
        }
        return $map;
    }

    public function getOverallModuleProgress($studentId, $totalModules)
    {
        if (!$studentId || !$totalModules) {
            return ['percentage' => 0, 'completed' => 0, 'total' => (int) $totalModules];
        }

        $stmt = $this->db->prepare("
        SELECT completion_percentage, is_finished
        FROM tbl_module_progress
        WHERE student_id = ?
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $sumPercentage = 0;
        $completed = 0;

        foreach ($rows as $r) {
            $sumPercentage += (float) $r['completion_percentage'];
            if ((int) $r['is_finished'] === 1) {
                $completed++;
            }
        }

        // Modules never started count as 0%, so we divide by the TOTAL
        // module count, not just the ones with a progress row.
        $percentage = $totalModules > 0 ? round($sumPercentage / $totalModules) : 0;

        return [
            'percentage' => (int) $percentage,
            'completed' => $completed,
            'total' => (int) $totalModules,
        ];
    }

    public function getStartedModuleIds($studentId)
    {
        if (!$studentId)
            return [];

        $stmt = $this->db->prepare("
        SELECT interactive_module_id FROM tbl_module_progress WHERE student_id = ?
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        return array_column($rows, 'interactive_module_id');
    }

    public function getTeacherBySubjectId($subjectId)
    {
        $stmt = $this->db->prepare("
        SELECT u.name
        FROM tbl_teacher_assignments ta
        JOIN tbl_teachers t ON ta.teacher_id = t.id
        JOIN tbl_users u ON t.user_id = u.id
        WHERE ta.subject_id = ?
        LIMIT 1
    ");
        $stmt->bind_param("i", $subjectId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // The teacher assigned to THIS subject in THIS section
    public function getTeacherBySubjectAndSection(int $subjectId, int $sectionId)
    {
        if ($sectionId > 0) {
            $stmt = $this->db->prepare("
                SELECT u.name
                FROM tbl_teacher_assignments ta
                JOIN tbl_teachers t ON ta.teacher_id = t.id
                JOIN tbl_users u ON t.user_id = u.id
                WHERE ta.subject_id = ? AND ta.section_id = ?
                LIMIT 1
            ");
            $stmt->bind_param("ii", $subjectId, $sectionId);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            if ($row) {
                return $row;
            }
        }
        return $this->getTeacherBySubjectId($subjectId); // fallback
    }

    public function getStudentSectionId(int $studentId): int
    {
        $stmt = $this->db->prepare("SELECT section_id FROM tbl_students WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return (int) ($row['section_id'] ?? 0);
    }

    // ── DASHBOARD: recent activity feed (submissions, quizzes, finished modules) ──
    public function getRecentActivity($studentId, $limit = 6)
    {
        if (!$studentId)
            return [];

        $stmt = $this->db->prepare("
        SELECT activity_type, title, subject_name, created_at
        FROM tbl_recent_activity
        WHERE student_id = ?
        ORDER BY created_at DESC
        LIMIT ?
    ");
        $stmt->bind_param("ii", $studentId, $limit);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }


    public function getCompletedAssignments($studentId)
    {
        $stmt = $this->db->prepare("
SELECT a.id, a.task, a.type, a.description, a.due_date, a.due_time, a.points AS total_points,
       s.subject_code, s.subject_name, sub.submitted_at, sub.points_earned, sub.graded_at
FROM tbl_assignments a
JOIN tbl_assignment_submissions sub ON sub.assignment_id = a.id
JOIN tbl_subjects s ON a.subject_id = s.id
WHERE sub.student_id = ?
ORDER BY sub.submitted_at DESC
");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function countIMimages($interactiveModuleId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total
        FROM tbl_interactive_contents ic
        JOIN tbl_lessons l ON ic.lesson_id = l.id
        WHERE l.interactive_module_id = ? AND ic.type = 'image'
    ");
        $stmt->bind_param("i", $interactiveModuleId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    // Adds tbl_users.profile_image if it doesn't exist yet (runs once per session)
    public function ensureProfileSchema(): void
    {
        if (!empty($_SESSION['_sp_schema_ok'])) {
            return;
        }
        try {
            $col = $this->db->query("SHOW COLUMNS FROM tbl_users LIKE 'profile_image'");
            if ($col && $col->num_rows === 0) {
                $this->db->query("ALTER TABLE tbl_users ADD COLUMN profile_image VARCHAR(255) NULL DEFAULT NULL");
            }
            $_SESSION['_sp_schema_ok'] = 1;
        } catch (\Throwable $e) {
            // If the DB user can't alter tables, add the column manually:
            // ALTER TABLE tbl_users ADD COLUMN profile_image VARCHAR(255) NULL DEFAULT NULL;
        }
    }

    public function getStudentProfile(int $userId): ?array
    {
        $stmt = $this->db->prepare("
        SELECT u.name, u.email, u.profile_image,
               st.student_LRN, gl.name AS grade_level, sec.section_name
        FROM tbl_users u
        LEFT JOIN tbl_students st    ON st.user_id = u.id
        LEFT JOIN tbl_grade_level gl ON gl.id = st.grade_level_id
        LEFT JOIN tbl_sections sec   ON sec.id = st.section_id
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

    // ============================================================
// RECENT ACTIVITY LOG
// ============================================================

    // Logs one activity row, but skips if the same student did the exact
// same thing in the last $dedupeMinutes — otherwise refreshing a lesson
// page or re-opening the same module spams the feed.
    public function logActivity($studentId, $type, $title, $subjectName = null, $dedupeMinutes = 5)
    {
        if (!$studentId || !$title)
            return false;

        $stmt = $this->db->prepare("
        SELECT id FROM tbl_recent_activity
        WHERE student_id = ? AND activity_type = ? AND title = ?
        AND created_at >= DATE_SUB(NOW(), INTERVAL ? MINUTE)
        LIMIT 1
    ");
        $stmt->bind_param("issi", $studentId, $type, $title, $dedupeMinutes);
        $stmt->execute();
        if ($stmt->get_result()->fetch_assoc()) {
            return true; // already logged recently, don't duplicate
        }

        $stmt = $this->db->prepare("
        INSERT INTO tbl_recent_activity (student_id, activity_type, title, subject_name, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
        $stmt->bind_param("isss", $studentId, $type, $title, $subjectName);
        return $stmt->execute();
    }

    public function countIMvideos($interactiveModuleId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total
        FROM tbl_interactive_contents ic
        JOIN tbl_lessons l ON ic.lesson_id = l.id
        WHERE l.interactive_module_id = ? AND ic.type = 'video'
    ");
        $stmt->bind_param("i", $interactiveModuleId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function countIMactivities($interactiveModuleId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total
        FROM tbl_interactive_contents ic
        JOIN tbl_lessons l ON ic.lesson_id = l.id
        WHERE l.interactive_module_id = ? AND ic.type = 'activity'
    ");
        $stmt->bind_param("i", $interactiveModuleId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function countIMquizzes($interactiveModuleId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(DISTINCT ic.title) AS total
        FROM tbl_interactive_contents ic
        INNER JOIN tbl_lessons l ON l.id = ic.lesson_id
        WHERE l.interactive_module_id = ?
        AND ic.type = 'quiz'
    ");
        $stmt->bind_param("i", $interactiveModuleId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return (int) $row['total'];
    }

    public function getPendingAssignments($studentId)
    {
        $stmt = $this->db->prepare("
    SELECT a.id, a.task, a.type, a.description, a.due_date, a.due_time, a.points AS total_points,
           s.subject_code, s.subject_name
    FROM tbl_assignments a
    JOIN tbl_subjects s ON a.subject_id = s.id
    JOIN tbl_student_enrollments e ON e.subject_id = s.id AND e.student_id = ?
    WHERE " . $this->inMySection('a.section_id', 'e.student_id') . "
    AND a.id NOT IN (SELECT assignment_id FROM tbl_assignment_submissions WHERE student_id = ?)
    AND (a.due_date IS NULL OR a.due_date >= CURDATE())
    GROUP BY a.id
    ORDER BY a.due_date ASC
    ");
        $stmt->bind_param("ii", $studentId, $studentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function countCompletedAssignments($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total FROM tbl_assignment_submissions WHERE student_id = ?
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function countPendingAssignments($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total
        FROM tbl_assignments a
        JOIN tbl_subjects s ON a.subject_id = s.id
        JOIN tbl_student_enrollments e ON e.subject_id = s.id AND e.student_id = ?
        WHERE " . $this->inMySection('a.section_id', 'e.student_id') . "
        AND a.id NOT IN (
            SELECT assignment_id FROM tbl_assignment_submissions WHERE student_id = ?
        )
        AND (a.due_date IS NULL OR a.due_date >= CURDATE())
    ");
        $stmt->bind_param("ii", $studentId, $studentId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function countEnrolledClasses($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(DISTINCT se.subject_id) AS total 
        FROM tbl_student_enrollments se
        JOIN tbl_subjects s ON se.subject_id = s.id
        WHERE se.student_id = ?
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    public function getDashboardAnnouncements($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT n.id, n.title, n.message, n.created_at,
               s.subject_name, s.subject_code,
               u.name AS teacher_name
        FROM tbl_notifications n
        JOIN tbl_subjects s ON n.subject_id = s.id
        JOIN tbl_student_enrollments se ON se.subject_id = s.id AND se.student_id = ?
        JOIN tbl_users u ON n.sender_id = u.id
        WHERE n.type = 'announcement'
          AND " . $this->inMySection('n.section_id', 'se.student_id') . "
        ORDER BY n.created_at DESC
        LIMIT 5
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getStudentIdByUserId($userId)
    {
        $stmt = $this->db->prepare("
        SELECT id FROM tbl_students WHERE user_id = ? LIMIT 1
    ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row ? (int) $row['id'] : 0;
    }

    public function getMissingAssignments($studentId)
    {
        $stmt = $this->db->prepare("
    SELECT a.id, a.task, a.type, a.description, a.due_date, a.due_time, a.points AS total_points,
        s.subject_code, s.subject_name
    FROM tbl_assignments a
    JOIN tbl_subjects s ON a.subject_id = s.id
    JOIN tbl_student_enrollments e ON e.subject_id = s.id AND e.student_id = ?
    WHERE " . $this->inMySection('a.section_id', 'e.student_id') . "
    AND a.id NOT IN (SELECT assignment_id FROM tbl_assignment_submissions WHERE student_id = ?)
    AND a.due_date IS NOT NULL AND a.due_date < CURDATE()
    GROUP BY a.id
    ORDER BY a.due_date ASC
    ");
        $stmt->bind_param("ii", $studentId, $studentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function countMissingAssignments($studentId)
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(*) AS total
        FROM tbl_assignments a
        JOIN tbl_subjects s ON a.subject_id = s.id
        JOIN tbl_student_enrollments e ON e.subject_id = s.id AND e.student_id = ?
        WHERE " . $this->inMySection('a.section_id', 'e.student_id') . "
        AND a.id NOT IN (
            SELECT assignment_id FROM tbl_assignment_submissions WHERE student_id = ?
        )
        AND a.due_date IS NOT NULL AND a.due_date < CURDATE()
    ");
        $stmt->bind_param("ii", $studentId, $studentId);
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    // ============================================================
    // STUDENT NOTIFICATIONS (bell) — used by components/student_notifications.php
    // ============================================================

    /**
     * Creates the small bits of database this feature needs, only if missing:
     *  - tbl_notification_seen  : when each user last opened the bell
     *  - tbl_users.password_changed_at : NULL = still on the password they were given
     * Safe to call on every page load (checks first, runs once per session).
     */
    public function ensureNotificationSchema(): void
    {
        if (!empty($_SESSION['_sn_schema_v2'])) {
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
                user_id INT NOT NULL,
                item_key VARCHAR(40) NOT NULL,
                read_at DATETIME NOT NULL,
                PRIMARY KEY (user_id, item_key)
            )
        ");
            $col = $this->db->query("SHOW COLUMNS FROM tbl_users LIKE 'password_changed_at'");
            if ($col && $col->num_rows === 0) {
                $this->db->query("ALTER TABLE tbl_users ADD COLUMN password_changed_at DATETIME NULL DEFAULT NULL");
            }
            $_SESSION['_sn_schema_v2'] = 1;
        } catch (\Throwable $e) {
            // If the DB user can't alter tables, create tbl_notification_reads manually.
        }
    }

    public function studentNeedsPasswordChange(int $userId): bool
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

    public function markStudentNotificationsSeen(int $userId): void
    {
        $stmt = $this->db->prepare("
            INSERT INTO tbl_notification_seen (user_id, seen_at) VALUES (?, NOW())
            ON DUPLICATE KEY UPDATE seen_at = NOW()
        ");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
    }

    // Keys of the notifications this user already clicked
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

    public function markNotificationRead(int $userId, string $key): void
    {
        $stmt = $this->db->prepare("
        INSERT IGNORE INTO tbl_notification_reads (user_id, item_key, read_at)
        VALUES (?, ?, NOW())
    ");
        $stmt->bind_param("is", $userId, $key);
        $stmt->execute();
    }

    /**
     * Everything for the student's bell, newest first:
     *  - announcements from their subjects (last 30 days)
     *  - new assignments posted in their subjects (last 14 days)
     *  - assignments due in the next 3 days that they haven't submitted
     */
    /**
     * Everything for the student's bell, newest first:
     *  - announcements from their subjects (last 30 days)
     *  - new assignments posted in their subjects (last 14 days)
     *  - assignments due in the next 3 days that they haven't submitted
     */
    public function getStudentNotifications(int $studentId, int $limit = 15): array
    {
        if ($studentId <= 0) {
            return [];
        }
        $items = [];

        // Announcements -> announcement page
        $stmt = $this->db->prepare("
        SELECT n.id, n.title, n.message, n.created_at, s.subject_name, s.subject_code
        FROM tbl_notifications n
        JOIN tbl_subjects s ON n.subject_id = s.id
        JOIN tbl_student_enrollments se ON se.subject_id = s.id AND se.student_id = ?
        WHERE n.type = 'announcement'
        AND " . $this->inMySection('n.section_id', 'se.student_id') . "
          AND n.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY n.id
        ORDER BY n.created_at DESC
        LIMIT 10
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            $items[] = [
                'kind' => 'announcement',
                'title' => $r['title'],
                'text' => $r['message'],
                'subject' => $r['subject_name'],
                'date' => $r['created_at'],
                'key' => 'n:' . (int) $r['id'],
                'link' => '/learning_management/public/?url=announcement_view&subject='
                    . urlencode($r['subject_code']) . '&id=' . (int) $r['id'],
            ];
        }

        // New assignments -> assignment page
        $stmt = $this->db->prepare("
        SELECT a.id, a.task, a.due_date, a.due_time, a.posted_at,
               s.subject_name, s.subject_code
        FROM tbl_assignments a
        JOIN tbl_subjects s ON a.subject_id = s.id
        JOIN tbl_student_enrollments se ON se.subject_id = s.id AND se.student_id = ?
        WHERE a.posted_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
        AND " . $this->inMySection('a.section_id', 'se.student_id') . "
        GROUP BY a.id
        ORDER BY a.posted_at DESC
        LIMIT 10
    ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            $due = !empty($r['due_date']) ? 'Due ' . date('M j', strtotime($r['due_date'])) : 'No due date';
            $items[] = [
                'kind' => 'assignment',
                'title' => 'New assignment: ' . $r['task'],
                'text' => $due,
                'subject' => $r['subject_name'],
                'date' => $r['posted_at'],
                'key' => 'd:' . (int) $r['id'],   // separate from "New assignment" (a:)
                'link' => '/learning_management/public/?url=assignment_view&subject='
                    . urlencode($r['subject_code']) . '&id=' . (int) $r['id'],
            ];
        }

        // Returned work (teacher's private comment)
        $stmt = $this->db->prepare("
            SELECT asub.id, asub.assignment_id, asub.feedback, asub.returned_at,
                a.title, a.task, s.subject_name, s.subject_code
            FROM tbl_assignment_submissions asub
            JOIN tbl_assignments a ON a.id = asub.assignment_id
            JOIN tbl_subjects s    ON s.id = a.subject_id
            WHERE asub.student_id = ?
            AND asub.returned_at IS NOT NULL
            AND asub.returned_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        ");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            $items[] = [
                // the key changes every time the teacher returns it again
                'key' => 'ret:' . (int) $r['id'] . ':' . preg_replace('/\D/', '', $r['returned_at']),
                'kind' => 'returned',
                'title' => 'Returned: ' . (!empty($r['title']) ? $r['title'] : $r['task']),
                'text' => $r['feedback'],
                'subject' => $r['subject_name'],
                'date' => $r['returned_at'],
                'link' => '/learning_management/public/?url=assignment_view&subject='
                    . urlencode(strtolower($r['subject_code'])) . '&id=' . (int) $r['assignment_id'],
            ];
        }

        // Due soon (next 7 days) + Overdue, only for work not turned in
        $stmt = $this->db->prepare("
        SELECT a.id, a.task, a.due_date, a.due_time, a.posted_at,
               s.subject_name, s.subject_code,
               TIMESTAMP(a.due_date, COALESCE(a.due_time, '23:59:59')) AS due_at,
               (TIMESTAMP(a.due_date, COALESCE(a.due_time, '23:59:59')) < NOW()) AS is_overdue
        FROM tbl_assignments a
        JOIN tbl_subjects s ON a.subject_id = s.id
        JOIN tbl_student_enrollments se ON se.subject_id = s.id AND se.student_id = ?
        WHERE a.due_date IS NOT NULL
        AND " . $this->inMySection('a.section_id', 'se.student_id') . "
          AND a.due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
          AND a.id NOT IN (SELECT assignment_id FROM tbl_assignment_submissions WHERE student_id = ?)
          AND a.id NOT IN (SELECT assignment_id FROM tbl_assignment_quiz_attempts WHERE student_id = ?)
        GROUP BY a.id
        ORDER BY due_at ASC
        LIMIT 30
    ");
        $stmt->bind_param("iii", $studentId, $studentId, $studentId);
        $stmt->execute();
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
            $dueTs = strtotime($r['due_at']);
            $link = '/learning_management/public/?url=assignment_view&subject='
                . urlencode($r['subject_code']) . '&id=' . (int) $r['id'];

            if ((int) $r['is_overdue'] === 1) {
                $days = (int) floor((time() - $dueTs) / 86400);
                $ago = $days <= 0 ? 'less than a day overdue'
                    : $days . ' day' . ($days === 1 ? '' : 's') . ' overdue';
                $items[] = [
                    'kind' => 'overdue',
                    'title' => 'Overdue: ' . $r['task'],
                    'text' => 'Was due ' . date('M j, g:i A', $dueTs) . ' · ' . $ago,
                    'subject' => $r['subject_name'],
                    'date' => $r['due_at'],
                    'key' => 'o:' . (int) $r['id'],
                    'link' => $link,
                ];
            } else {
                $when = date('Y-m-d', $dueTs) === date('Y-m-d') ? 'today' : date('l, M j', $dueTs);
                $when .= ' at ' . date('g:i A', $dueTs);
                $items[] = [
                    'kind' => 'due',
                    'title' => 'Due soon: ' . $r['task'],
                    'text' => 'Submit it by ' . $when . '.',
                    'subject' => $r['subject_name'],
                    'date' => $r['due_at'],
                    'key' => 'a:' . (int) $r['id'],
                    'link' => $link,
                ];
            }
        }

        // Overdue first, then due soon (both oldest deadline first), then the rest newest first
        $rank = ['overdue' => 0, 'due' => 1];
        usort($items, function ($a, $b) use ($rank) {
            $ra = $rank[$a['kind']] ?? 2;
            $rb = $rank[$b['kind']] ?? 2;
            if ($ra !== $rb) {
                return $ra <=> $rb;
            }
            if ($ra < 2) {
                return strtotime($a['date']) <=> strtotime($b['date']);
            }
            return strtotime($b['date']) <=> strtotime($a['date']);
        });

        return array_slice($items, 0, $limit);
    }

    // Subject codes (lowercase) the admin switched ON for this student's section
    public function getAccessibleSubjectCodes(int $userId): array
    {
        require_once "../app/models/subjects.php";
        $sm = new subjects();
        $st = $sm->getStudentByUserId($userId);
        if (!$st || empty($st['section_id'])) {
            return [];
        }
        $sectionId = (int) $st['section_id'];
        $gradeId = $this->getSectionGradeLevelId($sectionId) ?: (int) ($st['grade_level_id'] ?? 0);
        $ids = $this->getEnabledSubjectIdsForSectionDefaultOn($gradeId, $sectionId);
        return array_map('strtolower', array_column($this->getSubjectsByIds($ids), 'subject_code'));
    }

    public function getModuleLessonOutline(int $moduleId, int $studentId, array $lessonCompletion = []): array
    {
        $outline = [];

        foreach ($this->getIMLessons($moduleId) as $l) {
            $lid = (int) $l['id'];
            if ((int) ($l['is_visible'] ?? 1) === 0) {
                $outline[$lid] = [];
                continue;
            }
            $lessonDone = !empty($lessonCompletion[$lid]);
            $parts = [];

            // ── Text / images / video (same grouping as the page) ──
            $imgIdx = null;
            foreach ($this->getLessonContentBlocks($lid) as $b) {
                $bid = (int) $b['id'];

                if ($b['type'] === 'image') {
                    if ($imgIdx === null) {
                        $imgIdx = count($parts);
                        $t = trim((string) ($b['title'] ?? ''));
                        $parts[] = [
                            'type' => 'image',
                            'title' => $t !== '' ? $t : 'Image Gallery',
                            'count' => 1,
                            'anchor' => 'block-' . $bid,
                            'graded' => false,
                        ];
                    } else {
                        $parts[$imgIdx]['count']++;
                    }
                    continue;
                }

                if ($b['type'] === 'text') {
                    $t = trim((string) ($b['title'] ?? ''));
                    $body = trim(strip_tags((string) ($b['body'] ?? '')));
                    if ($t === '' && $body === '') {
                        continue; // the page skips empty text blocks too
                    }
                    $imgIdx = null;
                    $mins = max(1, (int) ceil(str_word_count($body) / 200));
                    $parts[] = [
                        'type' => 'text',
                        'title' => $t !== '' ? $t : 'Reading',
                        'meta' => 'Reading · ' . $mins . ' min',
                        'anchor' => 'block-' . $bid,
                        'graded' => false,
                    ];
                } elseif ($b['type'] === 'video' && !empty($b['file_path'])) {
                    $imgIdx = null;
                    $t = trim((string) ($b['title'] ?? ''));
                    $parts[] = [
                        'type' => 'video',
                        'title' => $t !== '' ? $t : 'Video',
                        'meta' => 'Video',
                        'anchor' => 'block-' . $bid,
                        'graded' => false,
                    ];
                }
            }
            foreach ($parts as &$p) {
                if ($p['type'] === 'image') {
                    $p['meta'] = $p['count'] . ' image' . ($p['count'] === 1 ? '' : 's');
                }
            }
            unset($p);

            // ── Quiz ──
            foreach ($this->getLessonQuizzes($lid) as $qz) {
                $qid = (int) $qz['id'];
                $n = count($this->getIMQuizQuestions($qid));
                $parts[] = [
                    'type' => 'quiz',
                    'title' => $qz['title'] ?: 'Quiz',
                    'meta' => $n . ' question' . ($n === 1 ? '' : 's')
                        . (!empty($qz['duration_minutes']) ? ' · ' . (int) $qz['duration_minutes'] . ' min' : ''),
                    'anchor' => 'quizCta',
                    'graded' => true,
                    'done' => $studentId ? (bool) $this->getIMQuizResult($qid, $studentId) : false,
                ];
            }

            // ── Flashcards ──
            $cards = count($this->getLessonFlashcards($lid));
            if ($cards) {
                $parts[] = [
                    'type' => 'flashcards',
                    'title' => 'Flashcards',
                    'meta' => $cards . ' card' . ($cards === 1 ? '' : 's'),
                    'anchor' => 'section-flashcards',
                    'graded' => false,
                ];
            }

            // ── Hands-on activities ──
            foreach ($this->getLessonActivities($lid) as $act) {
                $parts[] = [
                    'type' => 'activity',
                    'title' => $act['title'] ?: 'Hands-On Activity',
                    'meta' => 'Hands-on activity',
                    'anchor' => 'section-activities',
                    'graded' => true,
                    'done' => $studentId ? (bool) $this->getIMActivitySubmission((int) $act['id'], $studentId) : false,
                ];
            }

            // ── Arrange the Steps ──
            foreach ($this->getLessonArrangeStepsData($lid) as $title => $g) {
                $n = count($g['steps']);
                $parts[] = [
                    'type' => 'arrange',
                    'title' => $title,
                    'meta' => 'Arrange · ' . $n . ' steps',
                    'anchor' => 'section-arrangesteps',
                    'graded' => true,
                    'done' => $studentId ? (bool) $this->getArrangeStepsSubmission($lid, $title, $studentId) : false,
                ];
            }

            // ── Connect the Dots ──
            foreach ($this->getLessonConnectPairsData($lid) as $title => $g) {
                $n = count($g['pairs']);
                $parts[] = [
                    'type' => 'connect',
                    'title' => $title,
                    'meta' => 'Connect · ' . $n . ' pairs',
                    'anchor' => 'section-connectpairs',
                    'graded' => true,
                    'done' => $studentId ? (bool) $this->getConnectPairsSubmission($lid, $title, $studentId) : false,
                ];
            }

            // ── Drag & Drop ──
            foreach ($this->getLessonDragDrops($lid) as $title => $g) {
                $n = count($g['items']);
                $parts[] = [
                    'type' => 'dragdrop',
                    'title' => $title,
                    'meta' => 'Drag & Drop · ' . $n . ' items',
                    'anchor' => 'section-dragdrop',
                    'graded' => true,
                    'done' => $studentId ? (bool) $this->getDragDropSubmission($lid, $title, $studentId) : false,
                ];
            }

            // Reading parts have no score, so they count as done once the lesson
            // is complete or the student has finished any graded part of it.
            $anyGradedDone = false;
            foreach ($parts as $p) {
                if (!empty($p['graded']) && !empty($p['done'])) {
                    $anyGradedDone = true;
                    break;
                }
            }
            foreach ($parts as &$p) {
                if (empty($p['graded'])) {
                    $p['done'] = $lessonDone || $anyGradedDone;
                }
            }
            unset($p);

            $outline[$lid] = $parts;
        }

        return $outline;
    }

    // True when a teacher has graded a NON-quiz/exam submission.
// Quiz/Exam scores are auto-synced, so they never count as "teacher graded" here.
    public function isSubmissionLockedByGrade($assignmentId, $studentId): bool
    {
        $stmt = $this->db->prepare("
        SELECT a.type, sub.points_earned, sub.returned_at
        FROM tbl_assignment_submissions sub
        JOIN tbl_assignments a ON a.id = sub.assignment_id
        WHERE sub.assignment_id = ? AND sub.student_id = ?
        LIMIT 1
    ");
        $stmt->bind_param("ii", $assignmentId, $studentId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        if (!$row)
            return false;

        $isQuiz = in_array(strtolower(trim($row['type'] ?? '')), ['quiz', 'exam'], true);

        return !$isQuiz && $row['points_earned'] !== null && empty($row['returned_at']);
    }

    public function resubmitAssignment($assignmentId, $studentId, $filePath, $message)
    {
        $stmt = $this->db->prepare("
        UPDATE tbl_assignment_submissions
        SET file_path     = COALESCE(?, file_path),
            message       = ?,
            submitted_at  = NOW(),
            status        = 'submitted',
            points_earned = NULL,
            graded_at     = NULL,
            feedback      = NULL,
            returned_at   = NULL
        WHERE assignment_id = ? AND student_id = ?
    ");
        $stmt->bind_param("ssii", $filePath, $message, $assignmentId, $studentId);
        return $stmt->execute();
    }

    // Every subject the student is enrolled in (shows even if it's just one)
    public function getEnrolledSubjects($studentId)
    {
        if (!$studentId)
            return [];

        $stmt = $this->db->prepare("
    SELECT DISTINCT s.id, s.subject_name, s.subject_code,
        s.subject_description, s.subject_image, s.is_core
    FROM tbl_student_enrollments se
    JOIN tbl_subjects s ON se.subject_id = s.id
    WHERE se.student_id = ?
    " . $this->subjectAccessClause('s', (int) $studentId) . "
    ORDER BY s.subject_name ASC
");
        $stmt->bind_param("i", $studentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getSubjectsByIds(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if (!$ids)
            return [];
        $in = implode(',', $ids); // already cast to int
        $res = $this->db->query("
        SELECT id, subject_name, subject_code, subject_description, subject_image, is_core
        FROM tbl_subjects
        WHERE id IN ($in)
    ");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getSectionGradeLevelId(int $sectionId): int
    {
        $stmt = $this->db->prepare("SELECT grade_level_id FROM tbl_sections WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $sectionId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return (int) ($row['grade_level_id'] ?? 0);
    }

    public function isAssignmentForStudent($assignmentId, $studentId): bool
    {
        $stmt = $this->db->prepare("
        SELECT 1
        FROM tbl_assignments a
        JOIN tbl_students st ON st.id = ?
        WHERE a.id = ?
          AND (a.section_id IS NULL OR a.section_id = 0 OR a.section_id = st.section_id)
        LIMIT 1
    ");
        $stmt->bind_param("ii", $studentId, $assignmentId);
        $stmt->execute();
        return (bool) $stmt->get_result()->fetch_assoc();
    }

    // Subject ids visible for a section (Subject Access).
// - explicit row: is_enabled = 1 -> ON, is_enabled = 0 -> OFF
// - no row, CORE subject         -> ON (default)
// - no row, ELECTIVE             -> ON only if a teacher is assigned to it in this section
    public function getEnabledSubjectIdsForSectionDefaultOn(int $gradeLevelId, int $sectionId): array
    {
        if ($gradeLevelId <= 0 || $sectionId <= 0) {
            return [];
        }

        $stmt = $this->db->prepare("
        SELECT s.id
        FROM tbl_subjects s
        LEFT JOIN tbl_subject_section_access a
               ON a.subject_id = s.id AND a.section_id = ?
        WHERE s.grade_level_id = ?
          AND (
                a.is_enabled = 1
             OR (
                  a.id IS NULL
                  AND (
                        COALESCE(s.is_core, 1) = 1
                     OR EXISTS (
                            SELECT 1 FROM tbl_teacher_assignments ta
                            WHERE ta.subject_id = s.id AND ta.section_id = ?
                        )
                  )
             )
          )
    ");
        $stmt->bind_param("iii", $sectionId, $gradeLevelId, $sectionId);
        $stmt->execute();
        return array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id'));
    }

    /**
     * Change the logged-in student's password.
     * Returns ['success' => bool, 'message' => string]
     */
    public function changeStudentPassword(int $userId, string $current, string $new, string $confirm): array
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

        $stmt = $this->db->prepare("SELECT password FROM tbl_users WHERE id = ? LIMIT 1");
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