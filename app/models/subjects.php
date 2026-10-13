<?php

require_once "../core/Model.php";

class subjects extends Model
{

    public function getSectionForSubject($student_id, $subject_id)
    {
        $sql = "
        SELECT ta.section_id 
        FROM tbl_teacher_assignments ta
        JOIN tbl_students s ON s.section_id = ta.section_id
        WHERE s.id = ? 
        AND ta.subject_id = ?
        AND ta.grade_level_id = (
            SELECT grade_level_id FROM tbl_subjects WHERE id = ?
        )
        LIMIT 1
    ";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("iii", $student_id, $subject_id, $subject_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();

        return $row ? $row['section_id'] : null;
    }

    public function getGrade11Subjects()
    {
        return $this->getSubjectsByGradeLevel(1);
    }

    public function getGrade12Subjects()
    {
        return $this->getSubjectsByGradeLevel(2);
    }

    public function getStudentByUserId($userId)
    {
        $stmt = $this->db->prepare("SELECT * FROM tbl_students WHERE user_id = ? LIMIT 1");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getSubjectsByGradeLevel($grade_level_id)
    {
        $sql = "SELECT * FROM tbl_subjects WHERE grade_level_id = ? ORDER BY id ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $grade_level_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    public function isEnrolled($student_id, $subject_id)
    {
        $sql = "SELECT id FROM tbl_student_enrollments WHERE student_id = ? AND subject_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ii", $student_id, $subject_id);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->num_rows > 0;
    }

    public function enrollStudent($student_id, $subject_id, $section_id, $grade_level_id = null)
    {
        // tbl_student_enrollments.grade_level_id has a foreign key, so it must be a real grade level
        if (!$grade_level_id) {
            $subj = $this->getSubjectById((int) $subject_id);
            $grade_level_id = (int) ($subj['grade_level_id'] ?? 0);
        }

        $sql = "INSERT INTO tbl_student_enrollments (student_id, subject_id, section_id, grade_level_id, enrolled_at)
                VALUES (?, ?, ?, ?, NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("iiii", $student_id, $subject_id, $section_id, $grade_level_id);
        return $stmt->execute();
    }

    public function getEnrolledSubjectIds($student_id)
    {
        $sql = "SELECT subject_id FROM tbl_student_enrollments WHERE student_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("i", $student_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        return array_map('intval', array_column($rows, 'subject_id')); // ← ensure integers
    }

    public function insertSubject(
        string $subject_name,
        int $grade_level_id,
        string $subject_description = '',
        ?string $subject_image = null,
        int $is_core = 0,
        string $strand_group = '',
        ?string $group_key = null
    ) {
        $is_core = $is_core ? 1 : 0;
        $subject_code = $this->generateSubjectCode($subject_name);

        $stmt = $this->db->prepare("
        INSERT INTO tbl_subjects
            (subject_name, subject_code, grade_level_id, subject_description, subject_image, curriculum_type, strand_group, is_core, group_key, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, 'new', ?, ?, ?, NOW(), NOW())
    ");
        $stmt->bind_param(
            "ssisssis",
            $subject_name,
            $subject_code,
            $grade_level_id,
            $subject_description,
            $subject_image,
            $strand_group,
            $is_core,
            $group_key
        );
        $stmt->execute();
        return $this->db->insert_id;
    }

    /** "Computer System Servicing" -> "computer_system_servicing" (adds _2, _3 ... if taken). */
    public function generateSubjectCode(string $name, ?int $ignoreId = null): string
    {
        $base = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '_', $name), '_'));
        if ($base === '') {
            $base = 'subject';
        }
        $base = substr($base, 0, 40);

        $code = $base;
        $n = 2;
        while ($this->subjectCodeExists($code, $ignoreId)) {
            $code = $base . '_' . $n++;
        }
        return $code;
    }

    private function subjectCodeExists(string $code, ?int $ignoreId = null): bool
    {
        $ignore = (int) ($ignoreId ?? 0);
        $stmt = $this->db->prepare("SELECT 1 FROM tbl_subjects WHERE subject_code = ? AND id <> ? LIMIT 1");
        $stmt->bind_param("si", $code, $ignore);
        $stmt->execute();
        return (bool) $stmt->get_result()->fetch_row();
    }

    /** Gives a code to every subject that doesn't have one yet. Returns how many were fixed. */
    public function backfillSubjectCodes(): int
    {
        $rows = $this->db->query("
            SELECT id, subject_name FROM tbl_subjects
            WHERE subject_code IS NULL OR subject_code = ''
        ")->fetch_all(MYSQLI_ASSOC);

        $upd = $this->db->prepare("UPDATE tbl_subjects SET subject_code = ? WHERE id = ?");
        foreach ($rows as $r) {
            $id = (int) $r['id'];
            $code = $this->generateSubjectCode($r['subject_name'], $id);
            $upd->bind_param("si", $code, $id);
            $upd->execute();
        }
        return count($rows);
    }

    public function getSubjectById(int $id): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM tbl_subjects WHERE id = ? LIMIT 1");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    public function setSubjectGroupKey(int $id, ?string $groupKey): void
    {
        $stmt = $this->db->prepare("UPDATE tbl_subjects SET group_key = ? WHERE id = ?");
        $stmt->bind_param("si", $groupKey, $id);
        $stmt->execute();
    }

    /** All members of the given groups, as [group_key => [subject rows]]. */
    public function getSubjectsByGroupKeys(array $keys): array
    {
        $keys = array_values(array_unique(array_filter($keys, fn($k) => $k !== null && $k !== '')));
        if (empty($keys)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($keys), '?'));
        $stmt = $this->db->prepare("
        SELECT s.id, s.subject_name, s.grade_level_id, s.subject_description, s.subject_image,
               s.strand_group, s.is_core, s.group_key,
               gl.name AS grade_level,
               COUNT(DISTINCT ta.teacher_id) AS teacher_count
        FROM tbl_subjects s
        JOIN tbl_grade_level gl ON gl.id = s.grade_level_id
        LEFT JOIN tbl_teacher_assignments ta ON ta.subject_id = s.id
        WHERE s.group_key IN ($placeholders)
        GROUP BY s.id, s.subject_name, s.grade_level_id, s.subject_description, s.subject_image,
                 s.strand_group, s.is_core, s.group_key, gl.name
        ORDER BY s.id ASC
    ");
        $stmt->bind_param(str_repeat('s', count($keys)), ...$keys);
        $stmt->execute();

        $grouped = [];
        foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
            $grouped[$row['group_key']][] = $row;
        }
        return $grouped;
    }

    public function getSubjectStats(?int $isCore = null): array
    {
        $sql = "
        SELECT s.id, gl.name AS grade_level
        FROM tbl_subjects s
        JOIN tbl_grade_level gl ON gl.id = s.grade_level_id
    ";
        if ($isCore !== null) {
            $sql .= " WHERE s.is_core = " . ($isCore ? 1 : 0);
        }
        $result = $this->db->query($sql);

        $total = 0;
        $g11 = 0;
        $g12 = 0;
        while ($row = $result->fetch_assoc()) {
            $total++;
            if (stripos($row['grade_level'], '11') !== false)
                $g11++;
            if (stripos($row['grade_level'], '12') !== false)
                $g12++;
        }
        return ['total' => $total, 'grade11' => $g11, 'grade12' => $g12];
    }

    public function getAllSubjectsFiltered(
        string $search = '',
        string $grade = '',
        int $limit = 10,
        int $offset = 0,
        string $strand = '',
        ?int $isCore = null
    ): array {
        $where = ["1=1"];
        $params = [];
        $types = '';

        if ($isCore !== null) {
            $where[] = "s.is_core = ?";
            $params[] = $isCore ? 1 : 0;
            $types .= 'i';
        }
        if ($search !== '') {
            $where[] = "s.subject_name LIKE ?";
            $params[] = '%' . $search . '%';
            $types .= 's';
        }
        if ($grade !== '') {
            $where[] = "LOWER(gl.name) = ?";
            $params[] = strtolower($grade);
            $types .= 's';
        }
        if ($strand !== '') {
            $where[] = "LOWER(s.strand_group) = ?";
            $params[] = strtolower($strand);
            $types .= 's';
        }
        $whereClause = implode(' AND ', $where);

        $sql = "
        SELECT s.id, s.subject_name, s.subject_code, s.grade_level_id, s.subject_description, s.subject_image,
            s.curriculum_type, s.strand_group, s.is_core, s.group_key,
            gl.name AS grade_level,
            COUNT(DISTINCT ta.teacher_id) AS teacher_count
        FROM tbl_subjects s
        JOIN tbl_grade_level gl ON gl.id = s.grade_level_id
        LEFT JOIN tbl_teacher_assignments ta ON ta.subject_id = s.id
        WHERE $whereClause
        GROUP BY s.id, s.subject_name, s.subject_code, s.grade_level_id, s.subject_description, s.subject_image,
            s.curriculum_type, s.strand_group, s.is_core, s.group_key, gl.name
        ORDER BY s.id DESC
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

    public function countAllSubjectsFiltered(
        string $search = '',
        string $grade = '',
        string $strand = '',
        ?int $isCore = null
    ): int {
        $where = ["1=1"];
        $params = [];
        $types = '';

        if ($isCore !== null) {
            $where[] = "s.is_core = ?";
            $params[] = $isCore ? 1 : 0;
            $types .= 'i';
        }
        if ($search !== '') {
            $where[] = "s.subject_name LIKE ?";
            $params[] = '%' . $search . '%';
            $types .= 's';
        }
        if ($grade !== '') {
            $where[] = "LOWER(gl.name) = ?";
            $params[] = strtolower($grade);
            $types .= 's';
        }
        if ($strand !== '') {
            $where[] = "LOWER(s.strand_group) = ?";
            $params[] = strtolower($strand);
            $types .= 's';
        }
        $whereClause = implode(' AND ', $where);

        $sql = "
        SELECT COUNT(*) AS total
        FROM tbl_subjects s
        JOIN tbl_grade_level gl ON gl.id = s.grade_level_id
        WHERE $whereClause
    ";

        $stmt = $this->db->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        return (int) $stmt->get_result()->fetch_assoc()['total'];
    }

    /** Core subjects for one section, with its on/off state (default = ON). */
    public function getCoreSubjectsForSection(int $gradeLevelId, int $sectionId, bool $onlyEnabled = false): array
    {
        $sql = "
        SELECT s.id, s.subject_name, s.subject_description, s.subject_image,
               COALESCE(a.is_enabled, 1) AS is_enabled
        FROM tbl_subjects s
        LEFT JOIN tbl_subject_section_access a
            ON a.subject_id = s.id AND a.section_id = ?
        WHERE s.grade_level_id = ? AND s.is_core = 1
    ";
        if ($onlyEnabled) {
            $sql .= " AND COALESCE(a.is_enabled, 1) = 1";
        }
        $sql .= " ORDER BY s.subject_name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->bind_param("ii", $sectionId, $gradeLevelId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as &$r) {
            $r['is_enabled'] = (int) $r['is_enabled'];
        }
        return $rows;
    }

    public function getCoreCountsForSection(int $gradeLevelId, int $sectionId): array
    {
        $rows = $this->getCoreSubjectsForSection($gradeLevelId, $sectionId);
        $enabled = 0;
        foreach ($rows as $r) {
            if ($r['is_enabled'])
                $enabled++;
        }
        return ['enabled' => $enabled, 'total' => count($rows)];
    }

    public function bulkSetCoreAccess(int $sectionId, int $gradeLevelId, bool $enabled): void
    {
        $isEnabled = $enabled ? 1 : 0;
        $subjects = $this->getCoreSubjectsForSection($gradeLevelId, $sectionId);
        if (empty($subjects))
            return;

        $insert = $this->db->prepare("
        INSERT INTO tbl_subject_section_access (section_id, subject_id, is_enabled)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE is_enabled = VALUES(is_enabled)
    ");
        foreach ($subjects as $s) {
            $subjectId = (int) $s['id'];
            $insert->bind_param("iii", $sectionId, $subjectId, $isEnabled);
            $insert->execute();
        }
    }

    public function getDistinctStrandGroups(?int $isCore = null): array
    {
        $sql = "
        SELECT DISTINCT strand_group
        FROM tbl_subjects
        WHERE strand_group IS NOT NULL AND strand_group <> ''
    ";
        if ($isCore !== null) {
            $sql .= " AND is_core = " . ($isCore ? 1 : 0);
        }
        $sql .= " ORDER BY strand_group ASC";

        $result = $this->db->query($sql);
        return array_column($result->fetch_all(MYSQLI_ASSOC), 'strand_group');
    }

    public function updateSubject(
        int $id,
        string $name,
        int $gradeLevelId,
        string $subject_description = '',
        ?string $subject_image = null,
        int $is_core = 0,
        string $strand_group = ''
    ): void {
        $is_core = $is_core ? 1 : 0;

        if ($subject_image) {
            $stmt = $this->db->prepare("
            UPDATE tbl_subjects
            SET subject_name = ?, grade_level_id = ?, subject_description = ?, subject_image = ?,
                is_core = ?, strand_group = ?, updated_at = NOW()
            WHERE id = ?
        ");
            $stmt->bind_param(
                "sissisi",
                $name,
                $gradeLevelId,
                $subject_description,
                $subject_image,
                $is_core,
                $strand_group,
                $id
            );
        } else {
            $stmt = $this->db->prepare("
            UPDATE tbl_subjects
            SET subject_name = ?, grade_level_id = ?, subject_description = ?,
                is_core = ?, strand_group = ?, updated_at = NOW()
            WHERE id = ?
        ");
            $stmt->bind_param(
                "sisisi",
                $name,
                $gradeLevelId,
                $subject_description,
                $is_core,
                $strand_group,
                $id
            );
        }
        $stmt->execute();
    }

    public function deleteSubject(int $id): bool
    {
        $check = $this->db->prepare("SELECT COUNT(*) AS cnt FROM tbl_teacher_assignments WHERE subject_id = ?");
        $check->bind_param("i", $id);
        $check->execute();
        $count = (int) $check->get_result()->fetch_assoc()['cnt'];
        if ($count > 0) {
            return false;
        }
        $stmt = $this->db->prepare("DELETE FROM tbl_subjects WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return true;
    }

    public function getCoreSubjects(int $gradeLevelId, string $curriculumType = 'legacy'): array
    {
        $stmt = $this->db->prepare("
        SELECT id, subject_name, subject_description, subject_image
        FROM tbl_subjects
        WHERE grade_level_id = ? AND is_core = 1
        ORDER BY subject_name ASC
    ");
        $stmt->bind_param("i", $gradeLevelId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getElectiveSubjectsGrouped(int $gradeLevelId, string $curriculumType, int $sectionId): array
    {
        // $gradeLevelId / $curriculumType are kept in the signature so
        // existing controller calls don't need to change, but they're no
        // longer used to filter here.
        $stmt = $this->db->prepare("
        SELECT DISTINCT s.id, s.subject_name, s.subject_description, s.subject_image,
               COALESCE(NULLIF(s.strand_group, ''), 'Uncategorized') AS strand_group,
               COALESCE(a.is_enabled, 0) AS is_enabled
        FROM tbl_teacher_assignments ta
        JOIN tbl_subjects s ON s.id = ta.subject_id
        LEFT JOIN tbl_subject_section_access a
            ON a.subject_id = s.id AND a.section_id = ta.section_id
        WHERE ta.section_id = ? AND s.is_core = 0
        ORDER BY strand_group ASC, s.subject_name ASC
    ");
        $stmt->bind_param("i", $sectionId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        $grouped = [];
        foreach ($rows as $row) {
            $key = $row['strand_group'];
            if (!isset($grouped[$key])) {
                $grouped[$key] = ['strand_group' => $key, 'subjects' => []];
            }
            $row['is_enabled'] = (int) $row['is_enabled'];
            $grouped[$key]['subjects'][] = $row;
        }
        return array_values($grouped);
    }

    public function getElectiveCountsForSection(int $gradeLevelId, string $curriculumType, int $sectionId): array
    {
        $stmt = $this->db->prepare("
        SELECT COUNT(DISTINCT ta.subject_id) AS total
        FROM tbl_teacher_assignments ta
        JOIN tbl_subjects s ON s.id = ta.subject_id
        WHERE ta.section_id = ? AND s.is_core = 0
    ");
        $stmt->bind_param("i", $sectionId);
        $stmt->execute();
        $total = (int) $stmt->get_result()->fetch_assoc()['total'];

        $stmt2 = $this->db->prepare("
        SELECT COUNT(DISTINCT a.subject_id) AS enabled
        FROM tbl_subject_section_access a
        JOIN tbl_teacher_assignments ta
            ON ta.subject_id = a.subject_id AND ta.section_id = a.section_id
        JOIN tbl_subjects s ON s.id = a.subject_id
        WHERE a.section_id = ? AND a.is_enabled = 1 AND s.is_core = 0
    ");
        $stmt2->bind_param("i", $sectionId);
        $stmt2->execute();
        $enabled = (int) $stmt2->get_result()->fetch_assoc()['enabled'];

        return ['enabled' => $enabled, 'total' => $total];
    }

    public function setSubjectAccess(int $sectionId, int $subjectId, bool $enabled): void
    {
        $isEnabled = $enabled ? 1 : 0;
        $stmt = $this->db->prepare("
        INSERT INTO tbl_subject_section_access (section_id, subject_id, is_enabled)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE is_enabled = VALUES(is_enabled)
    ");
        $stmt->bind_param("iii", $sectionId, $subjectId, $isEnabled);
        $stmt->execute();
    }

    public function bulkSetStrandAccess(int $sectionId, string $strandGroup, string $curriculumType, bool $enabled): void
    {
        $isEnabled = $enabled ? 1 : 0;

        $stmt = $this->db->prepare("
        SELECT DISTINCT s.id
        FROM tbl_teacher_assignments ta
        JOIN tbl_subjects s ON s.id = ta.subject_id
        WHERE ta.section_id = ? AND s.is_core = 0
          AND COALESCE(NULLIF(s.strand_group,''), 'Uncategorized') = ?
    ");
        $stmt->bind_param("is", $sectionId, $strandGroup);
        $stmt->execute();
        $subjectIds = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id');
        if (empty($subjectIds))
            return;

        $insert = $this->db->prepare("
        INSERT INTO tbl_subject_section_access (section_id, subject_id, is_enabled)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE is_enabled = VALUES(is_enabled)
    ");
        foreach ($subjectIds as $subjectId) {
            $insert->bind_param("iii", $sectionId, $subjectId, $isEnabled);
            $insert->execute();
        }
    }

    // Use this wherever students currently fetch their subject list,
// so the toggle actually affects what they see.
    public function getVisibleSubjectsForStudent(int $gradeLevelId, int $sectionId): array
    {
        $stmt = $this->db->prepare("
        SELECT s.*
        FROM tbl_subjects s
        LEFT JOIN tbl_subject_section_access a
            ON a.subject_id = s.id AND a.section_id = ?
        WHERE s.grade_level_id = ?
          AND (
                (s.is_core = 1 AND COALESCE(a.is_enabled, 1) = 1)
             OR (s.is_core = 0 AND COALESCE(a.is_enabled, 0) = 1)
          )
        ORDER BY s.id ASC
    ");
        $stmt->bind_param("ii", $sectionId, $gradeLevelId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Every subject a student can see, based on Admin > Subject Access:
     *  - Core: same grade level, ON by default unless switched off for the section
     *  - Elective: assigned to the section by a teacher AND switched ON
     * Also returns the teacher(s) of that subject for this section.
     */
    public function getAccessibleSubjectsForStudent(int $userId): array
    {
        $student = $this->getStudentByUserId($userId);
        if (!$student || empty($student['section_id'])) {
            return [];
        }
        $sectionId = (int) $student['section_id'];
        $gradeLevelId = (int) $student['grade_level_id'];

        $stmt = $this->db->prepare("
        SELECT s.id, s.subject_name, s.subject_code, s.subject_description, s.subject_image, s.is_core,
               (SELECT GROUP_CONCAT(DISTINCT u.name ORDER BY u.name SEPARATOR ', ')
                FROM tbl_teacher_assignments ta
                JOIN tbl_teachers t ON t.id = ta.teacher_id
                JOIN tbl_users u ON u.id = t.user_id
                WHERE ta.subject_id = s.id AND ta.section_id = ?) AS teacher_name
        FROM tbl_subjects s
        LEFT JOIN tbl_subject_section_access a
            ON a.subject_id = s.id AND a.section_id = ?
        WHERE (s.is_core = 1 AND s.grade_level_id = ? AND COALESCE(a.is_enabled, 1) = 1)
           OR (s.is_core = 0 AND COALESCE(a.is_enabled, 0) = 1
               AND EXISTS (SELECT 1 FROM tbl_teacher_assignments ta2
                           WHERE ta2.subject_id = s.id AND ta2.section_id = ?))
        ORDER BY s.is_core ASC, s.subject_name ASC
    ");
        $stmt->bind_param("iiii", $sectionId, $sectionId, $gradeLevelId, $sectionId);
        $stmt->execute();

        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        foreach ($rows as &$r) {
        $r['section_id'] = $sectionId;
        }

        // Electives and Core are mutually exclusive
        $hasElective = false;
        foreach ($rows as $r) {
            if ((int) $r['is_core'] === 0) {
                $hasElective = true;
                break;
            }
        }
        if ($hasElective) {
            $rows = array_values(array_filter($rows, fn($r) => (int) $r['is_core'] === 0));
        }
        
        return $rows;
    }

    /** Turn ON/OFF every teacher-assigned elective of a section (all strand groups). */
    public function bulkSetAllElectives(int $sectionId, bool $enabled): void
    {
        $isEnabled = $enabled ? 1 : 0;

        $stmt = $this->db->prepare("
        SELECT DISTINCT s.id
        FROM tbl_teacher_assignments ta
        JOIN tbl_subjects s ON s.id = ta.subject_id
        WHERE ta.section_id = ? AND s.is_core = 0
    ");
        $stmt->bind_param("i", $sectionId);
        $stmt->execute();
        $subjectIds = array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'id');
        if (empty($subjectIds))
            return;

        $insert = $this->db->prepare("
        INSERT INTO tbl_subject_section_access (section_id, subject_id, is_enabled)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE is_enabled = VALUES(is_enabled)
    ");
        foreach ($subjectIds as $subjectId) {
            $subjectId = (int) $subjectId;
            $insert->bind_param("iii", $sectionId, $subjectId, $isEnabled);
            $insert->execute();
        }
    }

    /** Every subject currently ON for a section (core default = ON, electives default = OFF). */
    /** Electives OR core, never both. If any elective is ON -> electives only; otherwise -> core only. */
    public function getEnabledSubjectIdsForSection(int $gradeLevelId, int $sectionId): array
    {
        $stmt = $this->db->prepare("
        SELECT DISTINCT a.subject_id
        FROM tbl_subject_section_access a
        JOIN tbl_teacher_assignments ta
            ON ta.subject_id = a.subject_id AND ta.section_id = a.section_id
        JOIN tbl_subjects s ON s.id = a.subject_id
        WHERE a.section_id = ? AND a.is_enabled = 1 AND s.is_core = 0
    ");
        $stmt->bind_param("i", $sectionId);
        $stmt->execute();
        $electiveIds = array_map('intval', array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'subject_id'));

        if (!empty($electiveIds)) {
            return array_values(array_unique($electiveIds));
        }

        $coreIds = [];
        foreach ($this->getCoreSubjectsForSection($gradeLevelId, $sectionId, true) as $r) {
            $coreIds[] = (int) $r['id'];
        }
        return array_values(array_unique($coreIds));
    }

    /** Strand(s) of the students in a section, taken from the masterlist. */
    /** Strand of a section, read straight from tbl_sections. */
    public function getStrandsForSection(int $sectionId): array
    {
        $stmt = $this->db->prepare("
        SELECT strand
        FROM tbl_sections
        WHERE id = ? AND strand IS NOT NULL AND strand <> ''
    ");
        $stmt->bind_param("i", $sectionId);
        $stmt->execute();
        return array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC), 'strand');
    }

    public function isCoreSubject(int $subjectId): bool
    {
        $stmt = $this->db->prepare("SELECT is_core FROM tbl_subjects WHERE id = ?");
        $stmt->bind_param("i", $subjectId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        return $row && (int) $row['is_core'] === 1;
    }
    /**
     * Student sidebar data, driven by Admin > Subject Access.
     *
     * - "electives": subjects whose strand/group is an ELECTIVE CLUSTER
     *   (strand_group starts with "Elective Cluster") that are assigned to
     *   the student's section AND switched ON for that section.
     *   -> shown one by one under "My Classes".
     * - "has_strand_based": true when the section has at least one switched-ON
     *   subject whose strand/group is NOT an elective cluster (strand-based).
     *   -> shows the "All Classes" link.
     */
    public function getSidebarSubjectsForStudent(int $userId): array
    {
        $result = ['electives' => [], 'has_strand_based' => false, 'section_id' => 0];
        if ($userId <= 0) {
            return $result;
        }

        $student = $this->getStudentByUserId($userId);
        if (!$student || empty($student['section_id'])) {
            return $result;
        }
        $sectionId = (int) $student['section_id'];
        $result['section_id'] = $sectionId;

        $stmt = $this->db->prepare("
            SELECT DISTINCT s.id, s.subject_name, s.subject_code,
                   COALESCE(NULLIF(s.strand_group, ''), 'Uncategorized') AS strand_group
            FROM tbl_teacher_assignments ta
            JOIN tbl_subjects s ON s.id = ta.subject_id
            JOIN tbl_subject_section_access a
                ON a.subject_id = s.id AND a.section_id = ta.section_id
            WHERE ta.section_id = ? AND s.is_core = 0 AND a.is_enabled = 1
            ORDER BY s.subject_name ASC
        ");
        $stmt->bind_param("i", $sectionId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

        foreach ($rows as $row) {
            if (self::isElectiveClusterGroup($row['strand_group'])) {
                $result['electives'][] = $row;
            } else {
                $result['has_strand_based'] = true;
            }
        }
        return $result;
    }

    /** "Elective Cluster — CSS", "elective cluster - ICT", etc. */
    public static function isElectiveClusterGroup(?string $strandGroup): bool
    {
        return stripos(trim((string) $strandGroup), 'elective cluster') === 0;
    }
}