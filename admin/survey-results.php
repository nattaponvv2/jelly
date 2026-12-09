<?php
/**
 * สรุปผลแบบประเมินความพึงพอใจ (Admin)
 * แสดงค่าเฉลี่ย (x̄) ส่วนเบี่ยงเบนมาตรฐาน (S.D.) และระดับความพึงพอใจ สำหรับใช้ในบทที่ 4
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/survey.php';

requireAdmin();
ensureSurveyTable();

$sections = getSurveySections();
$types = getSurveyRespondentTypes();
$genders = getSurveyGenders();
$rows = fetchAll('SELECT * FROM satisfaction_surveys ORDER BY created_at DESC');
$total = count($rows);

// ---------- ส่งออก CSV (เปิดใน Excel ได้ภาษาไทยไม่เพี้ยน) ----------
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="satisfaction-survey-' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    $head = ['ลำดับ', 'วันที่ตอบ', 'สถานะ', 'เพศ'];
    for ($i = 1; $i <= SURVEY_QUESTION_COUNT; $i++) {
        $head[] = 'ข้อ ' . $i;
    }
    $head[] = 'ข้อเสนอแนะ';
    fputcsv($out, $head);
    $no = 0;
    foreach (array_reverse($rows) as $r) {
        $line = [++$no, $r['created_at'], $types[$r['respondent_type']] ?? $r['respondent_type'], $genders[$r['gender']] ?? $r['gender']];
        for ($i = 1; $i <= SURVEY_QUESTION_COUNT; $i++) {
            $line[] = (int) $r['q' . $i];
        }
        $line[] = (string) ($r['suggestion'] ?? '');
        fputcsv($out, $line);
    }
    fclose($out);
    exit;
}

// ---------- คำนวณสถิติ ----------
$itemStats = [];
$sectionStats = [];
$allScores = [];
foreach ($sections as $key => $section) {
    $sectionScores = [];
    foreach ($section['questions'] as $no => $text) {
        $vals = array_map(static fn($r) => (int) $r['q' . $no], $rows);
        $itemStats[$no] = surveyMeanSd($vals);
        $sectionScores = array_merge($sectionScores, $vals);
    }
    $sectionStats[$key] = surveyMeanSd($sectionScores);
    $allScores = array_merge($allScores, $sectionScores);
}
$overall = surveyMeanSd($allScores);

$countBy = static function (string $field, array $labels) use ($rows, $total): array {
    $result = [];
    foreach ($labels as $val => $label) {
        $c = count(array_filter($rows, static fn($r) => $r[$field] === $val));
        $result[] = ['label' => $label, 'count' => $c, 'pct' => $total ? $c * 100 / $total : 0];
    }
    return $result;
};
$typeBreakdown = $countBy('respondent_type', $types);
$genderBreakdown = $countBy('gender', $genders);
$suggestions = array_values(array_filter($rows, static fn($r) => trim((string) $r['suggestion']) !== ''));

$fmt = static fn(?float $v): string => $v === null ? '-' : number_format($v, 2);

$currentPage = 'survey';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ผลแบบประเมินความพึงพอใจ | <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="<?= SITE_URL ?>/assets/css/admin.css?v=20261209">
    <style>
        .survey-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .survey-kpi { background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; padding: 16px 18px; }
        .survey-kpi span { display: block; color: #777; font-size: 13px; margin-bottom: 4px; }
        .survey-kpi strong { font-size: 26px; color: #3E281D; }
        .survey-kpi small { display: block; color: #418613; font-weight: 600; margin-top: 2px; }
        .survey-table td.num, .survey-table th.num { text-align: center; white-space: nowrap; }
        .survey-table tr.section-row td { background: #f7f1e8; font-weight: 700; color: #3E281D; }
        .survey-table tr.total-row td { background: #3E281D; color: #fff; font-weight: 700; }
        .level { display: inline-block; padding: 2px 10px; border-radius: 10px; font-size: 12px; font-weight: 600; background: #e8f5e9; color: #2e7d32; }
        .bar { height: 8px; border-radius: 4px; background: #eee; overflow: hidden; margin-top: 4px; }
        .bar > i { display: block; height: 100%; background: #B85A1D; }
        .breakdown-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px; margin-bottom: 20px; }
        .breakdown-item { margin-bottom: 12px; }
        .breakdown-item div:first-child { display: flex; justify-content: space-between; font-size: 14px; }
        .suggestion-list { list-style: none; margin: 0; padding: 0; }
        .suggestion-list li { padding: 12px 0; border-bottom: 1px solid #eee; }
        .suggestion-list small { color: #999; }
        .header-actions { display: flex; gap: 10px; flex-wrap: wrap; }
        .criteria { font-size: 13px; color: #666; line-height: 1.7; }
    </style>
</head>
<body>
<div class="admin-wrapper">
    <?php include __DIR__ . '/_sidebar.php'; ?>

    <div class="admin-content">
        <div class="admin-topbar">
            <h1>⭐ ผลแบบประเมินความพึงพอใจ</h1>
            <div class="user-info">สวัสดี, <?= sanitize($_SESSION['full_name'] ?? $_SESSION['username']) ?></div>
        </div>

        <div class="content-body">
            <div class="survey-kpis">
                <div class="survey-kpi">
                    <span>จำนวนผู้ตอบ</span>
                    <strong><?= $total ?></strong> คน
                </div>
                <div class="survey-kpi">
                    <span>ค่าเฉลี่ยรวม (x̄)</span>
                    <strong><?= $fmt($overall['mean']) ?></strong>
                    <small>ระดับ<?= interpretSurveyMean($overall['mean']) ?></small>
                </div>
                <div class="survey-kpi">
                    <span>ส่วนเบี่ยงเบนมาตรฐาน (S.D.)</span>
                    <strong><?= $fmt($overall['sd']) ?></strong>
                </div>
                <div class="survey-kpi">
                    <span>ลิงก์แบบประเมินสำหรับแจกผู้ใช้</span>
                    <a href="<?= SITE_URL ?>/survey.php" target="_blank" style="word-break: break-all; font-size: 13px;"><?= SITE_URL ?>/survey.php</a>
                </div>
            </div>

            <?php if ($total === 0): ?>
                <div class="card">
                    <div class="card-body text-center" style="padding: 40px 20px;">
                        <p>ยังไม่มีผู้ตอบแบบประเมิน ส่งลิงก์ <strong><?= SITE_URL ?>/survey.php</strong> ให้กลุ่มตัวอย่างทดลองใช้งานได้เลย</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="card" style="margin-bottom: 20px;">
                    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;">
                        <h2>ตารางสรุปผลความพึงพอใจ (n = <?= $total ?>)</h2>
                        <div class="header-actions">
                            <a class="btn btn-primary" href="<?= SITE_URL ?>/admin/survey-results.php?export=csv">⬇ ดาวน์โหลด CSV (Excel)</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="admin-table survey-table">
                                <thead>
                                    <tr>
                                        <th>รายการประเมิน</th>
                                        <th class="num">x̄</th>
                                        <th class="num">S.D.</th>
                                        <th class="num">ระดับความพึงพอใจ</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sections as $key => $section): ?>
                                        <tr class="section-row">
                                            <td><?= sanitize($section['title']) ?></td>
                                            <td class="num"><?= $fmt($sectionStats[$key]['mean']) ?></td>
                                            <td class="num"><?= $fmt($sectionStats[$key]['sd']) ?></td>
                                            <td class="num"><?= interpretSurveyMean($sectionStats[$key]['mean']) ?></td>
                                        </tr>
                                        <?php foreach ($section['questions'] as $no => $text): ?>
                                            <tr>
                                                <td style="padding-left: 28px;"><?= $no ?>. <?= sanitize($text) ?></td>
                                                <td class="num"><?= $fmt($itemStats[$no]['mean']) ?></td>
                                                <td class="num"><?= $fmt($itemStats[$no]['sd']) ?></td>
                                                <td class="num"><span class="level"><?= interpretSurveyMean($itemStats[$no]['mean']) ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                    <tr class="total-row">
                                        <td>รวมทุกด้าน</td>
                                        <td class="num"><?= $fmt($overall['mean']) ?></td>
                                        <td class="num"><?= $fmt($overall['sd']) ?></td>
                                        <td class="num"><?= interpretSurveyMean($overall['mean']) ?></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <p class="criteria" style="margin-top: 14px;">
                            เกณฑ์การแปลความหมายค่าเฉลี่ย: 4.51–5.00 มากที่สุด · 3.51–4.50 มาก · 2.51–3.50 ปานกลาง · 1.51–2.50 น้อย · 1.00–1.50 น้อยที่สุด
                        </p>
                    </div>
                </div>

                <div class="breakdown-grid">
                    <?php foreach (['สถานะของผู้ตอบ' => $typeBreakdown, 'เพศของผู้ตอบ' => $genderBreakdown] as $title => $items): ?>
                        <div class="card">
                            <div class="card-header"><h2><?= $title ?></h2></div>
                            <div class="card-body">
                                <?php foreach ($items as $it): ?>
                                    <div class="breakdown-item">
                                        <div><span><?= sanitize($it['label']) ?></span><span><?= $it['count'] ?> คน (<?= number_format($it['pct'], 2) ?>%)</span></div>
                                        <div class="bar"><i style="width: <?= round($it['pct'], 2) ?>%"></i></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="card">
                    <div class="card-header"><h2>ข้อเสนอแนะจากผู้ตอบ (<?= count($suggestions) ?>)</h2></div>
                    <div class="card-body">
                        <?php if (!$suggestions): ?>
                            <p style="color: #999;">ยังไม่มีข้อเสนอแนะ</p>
                        <?php else: ?>
                            <ul class="suggestion-list">
                                <?php foreach ($suggestions as $s): ?>
                                    <li>
                                        <?= nl2br(sanitize($s['suggestion'])) ?><br>
                                        <small><?= sanitize($types[$s['respondent_type']] ?? '') ?> · <?= thaiDateTime($s['created_at']) ?></small>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
