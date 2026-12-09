<?php
/**
 * แบบประเมินความพึงพอใจ (ใช้ร่วมกันทั้งหน้าร้านและหลังบ้าน)
 * ร้านเฉาก๊วยออนไลน์ — ตามวัตถุประสงค์ข้อ 1.2.2 และวิธีดำเนินการข้อ 1.6.3
 */

require_once __DIR__ . '/db.php';

/** จำนวนข้อคำถามแบบมาตราส่วนประมาณค่า 5 ระดับ */
const SURVEY_QUESTION_COUNT = 10;

/**
 * ข้อคำถาม แบ่งเป็นด้าน
 * key = เลขข้อ (ตรงกับคอลัมน์ q1..q10 ในฐานข้อมูล)
 */
function getSurveySections(): array {
    return [
        'design' => [
            'title' => 'ด้านการออกแบบเว็บไซต์',
            'questions' => [
                1 => 'ความสวยงามและความน่าสนใจของหน้าเว็บไซต์',
                2 => 'ความง่ายในการใช้งานและการค้นหาเมนู',
                3 => 'ความชัดเจนของข้อมูลและรูปภาพสินค้า',
            ],
        ],
        'ordering' => [
            'title' => 'ด้านระบบสั่งซื้อและชำระเงิน',
            'questions' => [
                4 => 'ความสะดวกในการเลือกสินค้าและใช้ตะกร้าสินค้า',
                5 => 'ความสะดวกในการชำระเงินและแนบสลิป',
                6 => 'ความชัดเจนในการติดตามสถานะคำสั่งซื้อ',
            ],
        ],
        'product' => [
            'title' => 'ด้านสินค้าและบริการ',
            'questions' => [
                7 => 'ความหลากหลายของเมนูเฉาก๊วย',
                8 => 'ความเหมาะสมของราคาสินค้า',
                9 => 'ความรวดเร็วในการจัดส่งสินค้า',
            ],
        ],
        'overall' => [
            'title' => 'ด้านภาพรวม',
            'questions' => [
                10 => 'ความพึงพอใจโดยรวมต่อการสั่งซื้อเฉาก๊วยออนไลน์',
            ],
        ],
    ];
}

/** ระดับคะแนน 5 → 1 */
function getSurveyScale(): array {
    return [
        5 => 'มากที่สุด',
        4 => 'มาก',
        3 => 'ปานกลาง',
        2 => 'น้อย',
        1 => 'น้อยที่สุด',
    ];
}

/** สถานะผู้ตอบ ตามขอบเขตกลุ่มเป้าหมายในบทที่ 1 */
function getSurveyRespondentTypes(): array {
    return [
        'student' => 'นักเรียน / นักศึกษา',
        'staff' => 'บุคลากรภายในวิทยาลัย',
        'public' => 'ประชาชนทั่วไป',
    ];
}

function getSurveyGenders(): array {
    return [
        'male' => 'ชาย',
        'female' => 'หญิง',
        'other' => 'ไม่ระบุ / อื่น ๆ',
    ];
}

/**
 * แปลความหมายค่าเฉลี่ย (เกณฑ์ของ บุญชม ศรีสะอาด ที่ใช้กันทั่วไปในรายงานโครงงาน)
 */
function interpretSurveyMean(?float $mean): string {
    if ($mean === null) {
        return '-';
    }
    if ($mean >= 4.51) return 'มากที่สุด';
    if ($mean >= 3.51) return 'มาก';
    if ($mean >= 2.51) return 'ปานกลาง';
    if ($mean >= 1.51) return 'น้อย';
    return 'น้อยที่สุด';
}

/**
 * สร้างตารางอัตโนมัติถ้ายังไม่มี (สะดวกตอนอัปโหลดขึ้นโฮสต์จริง)
 */
function ensureSurveyTable(): void {
    static $done = false;
    if ($done) {
        return;
    }
    $cols = [];
    for ($i = 1; $i <= SURVEY_QUESTION_COUNT; $i++) {
        $cols[] = "q{$i} TINYINT UNSIGNED NOT NULL";
    }
    getConnection()->exec(
        "CREATE TABLE IF NOT EXISTS satisfaction_surveys (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT NULL,
            respondent_type ENUM('student','staff','public') NOT NULL,
            gender ENUM('male','female','other') NOT NULL,
            " . implode(",\n            ", $cols) . ",
            suggestion TEXT DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_survey_created (created_at),
            CONSTRAINT fk_survey_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
    $done = true;
}

/**
 * บันทึกแบบประเมิน
 * @return array{success: bool, errors: string[]}
 */
function saveSurveyResponse(array $input, ?int $userId): array {
    $errors = [];
    $types = getSurveyRespondentTypes();
    $genders = getSurveyGenders();

    $type = is_string($input['respondent_type'] ?? null) ? $input['respondent_type'] : '';
    $gender = is_string($input['gender'] ?? null) ? $input['gender'] : '';
    if (!isset($types[$type])) {
        $errors[] = 'กรุณาเลือกสถานะของผู้ตอบ';
    }
    if (!isset($genders[$gender])) {
        $errors[] = 'กรุณาเลือกเพศ';
    }

    $scores = [];
    $missing = [];
    for ($i = 1; $i <= SURVEY_QUESTION_COUNT; $i++) {
        $raw = $input['q' . $i] ?? null;
        $val = is_string($raw) && ctype_digit($raw) ? (int) $raw : 0;
        if ($val < 1 || $val > 5) {
            $missing[] = $i;
        }
        $scores[$i] = $val;
    }
    if ($missing) {
        $errors[] = 'กรุณาให้คะแนนให้ครบทุกข้อ (ยังไม่ได้ตอบข้อ ' . implode(', ', $missing) . ')';
    }

    $suggestion = is_string($input['suggestion'] ?? null) ? trim($input['suggestion']) : '';
    if (mb_strlen($suggestion, 'UTF-8') > 2000) {
        $errors[] = 'ข้อเสนอแนะยาวเกิน 2,000 ตัวอักษร';
    }

    if ($errors) {
        return ['success' => false, 'errors' => $errors];
    }

    ensureSurveyTable();
    $qCols = $qMarks = [];
    for ($i = 1; $i <= SURVEY_QUESTION_COUNT; $i++) {
        $qCols[] = 'q' . $i;
        $qMarks[] = '?';
    }
    query(
        'INSERT INTO satisfaction_surveys (user_id, respondent_type, gender, ' . implode(', ', $qCols) . ', suggestion)
         VALUES (?, ?, ?, ' . implode(', ', $qMarks) . ', ?)',
        array_merge([$userId, $type, $gender], array_values($scores), [$suggestion !== '' ? $suggestion : null])
    );

    return ['success' => true, 'errors' => []];
}

/**
 * คำนวณค่าเฉลี่ย (x̄) และส่วนเบี่ยงเบนมาตรฐาน (S.D. แบบกลุ่มตัวอย่าง n-1)
 * @param int[] $values
 * @return array{n: int, mean: ?float, sd: ?float}
 */
function surveyMeanSd(array $values): array {
    $n = count($values);
    if ($n === 0) {
        return ['n' => 0, 'mean' => null, 'sd' => null];
    }
    $mean = array_sum($values) / $n;
    if ($n < 2) {
        return ['n' => $n, 'mean' => $mean, 'sd' => 0.0];
    }
    $sq = 0.0;
    foreach ($values as $v) {
        $sq += ($v - $mean) ** 2;
    }
    return ['n' => $n, 'mean' => $mean, 'sd' => sqrt($sq / ($n - 1))];
}
