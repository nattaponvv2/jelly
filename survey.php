<?php
/**
 * แบบประเมินความพึงพอใจของผู้ใช้บริการ
 * ร้านเฉาก๊วยออนไลน์
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/survey.php';

$sections = getSurveySections();
$scale = getSurveyScale();
$types = getSurveyRespondentTypes();
$genders = getSurveyGenders();

$errors = [];
$old = [];
$submitted = !empty($_SESSION['survey_submitted']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = $_POST;
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'เซสชันหมดอายุ กรุณาส่งแบบประเมินอีกครั้ง';
    } elseif ($submitted) {
        $errors[] = 'คุณส่งแบบประเมินไปแล้ว ขอบคุณค่ะ';
    } else {
        $userId = isLoggedIn() ? (int) $_SESSION['user_id'] : null;
        $result = saveSurveyResponse($_POST, $userId);
        if ($result['success']) {
            $_SESSION['survey_submitted'] = true;
            header('Location: ' . SITE_URL . '/survey.php?thanks=1');
            exit;
        }
        $errors = $result['errors'];
    }
}

$oldVal = static function (string $key) use ($old): string {
    return is_string($old[$key] ?? null) ? $old[$key] : '';
};

$pageTitle = 'แบบประเมินความพึงพอใจ';
$pageStylesheet = 'survey.css';
include __DIR__ . '/includes/header.php';
?>

<section class="form-page survey-page">
    <div class="container">
        <div class="form-container wide survey-container">
            <?php if (isset($_GET['thanks']) || $submitted): ?>
                <div class="survey-thanks">
                    <div class="survey-thanks-icon" aria-hidden="true">🍮</div>
                    <h1>ขอบคุณที่ช่วยประเมินค่ะ</h1>
                    <p>คำตอบของคุณช่วยให้ร้านเฉาก๊วยออนไลน์ปรับปรุงเว็บไซต์และบริการให้ดีขึ้น</p>
                    <div class="survey-thanks-actions">
                        <a class="btn btn-primary" href="<?= SITE_URL ?>/products.php">กลับไปเลือกเมนู</a>
                        <a class="btn btn-outline" href="<?= SITE_URL ?>/">หน้าแรก</a>
                    </div>
                </div>
            <?php else: ?>
                <header class="form-header">
                    <span class="survey-eyebrow">ใช้เวลาไม่ถึง 2 นาที</span>
                    <h1>แบบประเมินความพึงพอใจ</h1>
                    <p>การสั่งซื้อเฉาก๊วยผ่านร้านเฉาก๊วยออนไลน์ โปรดเลือกระดับความพึงพอใจที่ตรงกับความรู้สึกของคุณมากที่สุด</p>
                </header>

                <?php if ($errors): ?>
                    <div class="alert alert-error" role="alert">
                        <?php foreach ($errors as $e): ?>
                            <div><?= sanitize($e) ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="<?= SITE_URL ?>/survey.php" class="survey-form" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= sanitize(getCsrfToken()) ?>">

                    <fieldset class="survey-block">
                        <legend><span class="survey-step">1</span> ข้อมูลทั่วไปของผู้ตอบ</legend>

                        <div class="survey-field">
                            <span class="survey-label">สถานะ</span>
                            <div class="survey-chips">
                                <?php foreach ($types as $val => $label): ?>
                                    <label class="survey-chip">
                                        <input type="radio" name="respondent_type" value="<?= $val ?>" <?= $oldVal('respondent_type') === $val ? 'checked' : '' ?> required>
                                        <span><?= sanitize($label) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="survey-field">
                            <span class="survey-label">เพศ</span>
                            <div class="survey-chips">
                                <?php foreach ($genders as $val => $label): ?>
                                    <label class="survey-chip">
                                        <input type="radio" name="gender" value="<?= $val ?>" <?= $oldVal('gender') === $val ? 'checked' : '' ?> required>
                                        <span><?= sanitize($label) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </fieldset>

                    <fieldset class="survey-block">
                        <legend><span class="survey-step">2</span> ระดับความพึงพอใจ</legend>
                        <p class="survey-hint">5 = มากที่สุด · 4 = มาก · 3 = ปานกลาง · 2 = น้อย · 1 = น้อยที่สุด</p>

                        <?php foreach ($sections as $section): ?>
                            <h3 class="survey-section-title"><?= sanitize($section['title']) ?></h3>
                            <?php foreach ($section['questions'] as $no => $text): ?>
                                <div class="survey-question" role="radiogroup" aria-labelledby="q<?= $no ?>-label">
                                    <p class="survey-question-text" id="q<?= $no ?>-label">
                                        <span class="survey-qno"><?= $no ?>.</span> <?= sanitize($text) ?>
                                    </p>
                                    <div class="survey-scale">
                                        <?php foreach ($scale as $score => $label): ?>
                                            <label class="survey-score" title="<?= sanitize($label) ?>">
                                                <input type="radio" name="q<?= $no ?>" value="<?= $score ?>" <?= $oldVal('q' . $no) === (string) $score ? 'checked' : '' ?> required>
                                                <span class="survey-score-num"><?= $score ?></span>
                                                <span class="survey-score-label"><?= sanitize($label) ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </fieldset>

                    <fieldset class="survey-block">
                        <legend><span class="survey-step">3</span> ข้อเสนอแนะเพิ่มเติม</legend>
                        <textarea class="form-control" name="suggestion" rows="4" maxlength="2000"
                                  placeholder="อยากให้ร้านเพิ่มเมนูหรือปรับปรุงอะไร บอกเราได้เลย (ไม่บังคับ)"><?= sanitize($oldVal('suggestion')) ?></textarea>
                    </fieldset>

                    <button class="btn btn-primary btn-lg btn-block" type="submit">ส่งแบบประเมิน</button>
                    <p class="survey-privacy">ร้านเก็บคำตอบไว้เพื่อสรุปผลในรายงานโครงงาน และไม่เปิดเผยข้อมูลส่วนตัวของผู้ตอบ</p>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
