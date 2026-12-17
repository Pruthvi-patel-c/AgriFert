<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

$data = advisor_data();
$soils = $data['soils'];
$crops = $data['crops'];
$seasons = $data['seasons'] ?? [];
$cycles = $data['crop_cycle'] ?? [];

$soilKey = (string) ($_GET['soil'] ?? ($_POST['soil'] ?? ''));
$cropKey = (string) ($_GET['crop'] ?? ($_POST['crop'] ?? ''));
$seasonKey = (string) ($_GET['season'] ?? ($_POST['season'] ?? ''));
$months = (int) ($_GET['months'] ?? ($_POST['months'] ?? 0));
$testParams = advisor_test_params();
$rawTest = [];
foreach ($testParams as $testKey => $testParam) {
    $rawTest[$testKey] = $_POST[$testKey] ?? ($_GET[$testKey] ?? '');
}
$testValues = advisor_test_clean($rawTest);
$testQuery = advisor_test_query($testValues);

$soilKey = isset($soils[$soilKey]) ? $soilKey : '';
$cropKey = isset($crops[$cropKey]) ? $cropKey : '';
$seasonKey = isset($seasons[$seasonKey]) ? $seasonKey : '';
$months = max(0, min(24, $months));

// If the season was left empty, use the season the crop is normally sown in.
if ($seasonKey === '' && $cropKey !== '') {
    $default = (string) ($cycles[$cropKey]['season'] ?? '');
    $seasonKey = isset($seasons[$default]) ? $default : '';
}

$planQuery = static function (string $soil, string $crop, string $season, int $month) use ($testQuery): string {
    return 'soil=' . urlencode($soil)
        . '&crop=' . urlencode($crop)
        . '&season=' . urlencode($season)
        . '&months=' . $month
        . $testQuery;
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) ($_POST['action'] ?? '');

    if ($soilKey !== '' && $cropKey !== '') {
        if ($action === 'add_all') {
            $plan = advisor_plan($soilKey, $cropKey, $seasonKey, $months, $testValues);
            foreach ($plan['items'] as $item) {
                cart_add((int) $item['product']['id'], 1);
            }
            flash('success', t('advisor_added'));
            redirect('advisor.php?' . $planQuery($soilKey, $cropKey, $seasonKey, $months));
        }

        if ($action === 'save') {
            if (current_user() === null) {
                flash('error', t('advisor_save_login'));
                redirect('login.php?next=' . urlencode('advisor.php?' . $planQuery($soilKey, $cropKey, $seasonKey, $months)));
            }
            $stmt = db()->prepare('INSERT IGNORE INTO soil_profiles (user_id, soil_key, crop_key) VALUES (?, ?, ?)');
            $stmt->execute([(int) current_user()['id'], $soilKey, $cropKey]);
            flash('success', t('advisor_saved'));
            redirect('advisor.php?' . $planQuery($soilKey, $cropKey, $seasonKey, $months));
        }
    }
}

$plan = ($soilKey !== '' && $cropKey !== '')
    ? advisor_plan($soilKey, $cropKey, $seasonKey, $months, $testValues)
    : null;
$testReport = $plan !== null ? $plan['test'] : advisor_soil_test($testValues);

if ($plan !== null && !empty($plan['season']['key'])) {
    $seasonKey = (string) $plan['season']['key'];
}
if ($plan !== null && !empty($plan['stage']['key'])) {
    $months = (int) $plan['months'];
}

$monthMax = 12;
if ($cropKey !== '' && isset($cycles[$cropKey]['months'])) {
    $monthMax = max(12, (int) $cycles[$cropKey]['months']);
}

$active = 'advisor';
$pageTitle = t('advisor_title');
$pageDescription = t('advisor_text');
include __DIR__ . '/includes/header.php';
?>

<div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
        <a href="index.php"><?= e(t('breadcrumb_home')) ?></a><span>/</span>
        <span><?= e(t('advisor_title')) ?></span>
    </nav>

    <div class="page-head">
        <p class="eyebrow"><?= e(t('advisor_band_kicker')) ?></p>
        <h1><?= e(t('advisor_title')) ?></h1>
        <p><?= e(t('advisor_text')) ?></p>
    </div>

    <div class="advisor-form-card">
        <form action="advisor.php" method="get">
            <div class="advisor-selects">
                <div class="field">
                    <label for="soil"><?= e(t('advisor_soil')) ?></label>
                    <select id="soil" name="soil" required>
                        <option value=""><?= e(t('advisor_select_soil')) ?></option>
                        <?php foreach ($soils as $key => $soil): ?>
                            <option value="<?= e($key) ?>" <?= $key === $soilKey ? 'selected' : '' ?>><?= e(localized($soil['name'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="crop"><?= e(t('advisor_crop')) ?></label>
                    <select id="crop" name="crop" required>
                        <option value=""><?= e(t('advisor_select_crop')) ?></option>
                        <?php foreach ($crops as $key => $crop): ?>
                            <option value="<?= e($key) ?>" <?= $key === $cropKey ? 'selected' : '' ?>><?= e(localized($crop['name'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="season"><?= e(t('advisor_season')) ?></label>
                    <select id="season" name="season" required>
                        <option value=""><?= e(t('advisor_select_season')) ?></option>
                        <?php foreach ($seasons as $key => $season): ?>
                            <option value="<?= e($key) ?>" <?= $key === $seasonKey ? 'selected' : '' ?>><?= e(localized($season['name'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="months"><?= e(t('advisor_months')) ?></label>
                    <select id="months" name="months">
                        <?php for ($m = 0; $m <= $monthMax; $m++): ?>
                            <option value="<?= $m ?>" <?= $m === $months ? 'selected' : '' ?>>
                                <?= e($m === 0 ? t('advisor_month_zero') : t('advisor_month_n', $m)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    <small class="admin-help"><?= e(t('advisor_months_hint')) ?></small>
                </div>
                <button class="btn btn-primary" type="submit"><?= e(t('advisor_generate')) ?></button>
            </div>

            <div class="advisor-test">
                <h2><?= e(t('advisor_test_title')) ?></h2>
                <p class="admin-help"><?= e(t('advisor_test_text')) ?></p>
                <div class="form-grid advisor-test-grid">
                    <?php foreach ($testParams as $testKey => $testParam): ?>
                        <div class="field">
                            <label for="test_<?= e($testKey) ?>"><?= e(t('test_' . $testKey)) ?><?= $testParam['unit'] !== '' ? ' (' . e($testParam['unit']) . ')' : '' ?></label>
                            <input
                                id="test_<?= e($testKey) ?>"
                                name="<?= e($testKey) ?>"
                                type="number"
                                inputmode="decimal"
                                min="<?= e((string) $testParam['min']) ?>"
                                max="<?= e((string) $testParam['max']) ?>"
                                step="<?= e((string) $testParam['step']) ?>"
                                placeholder="<?= e(t('test_' . $testKey . '_ph')) ?>"
                                value="<?= array_key_exists($testKey, $testValues) ? e((string) $testValues[$testKey]) : '' ?>"
                            >
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </form>

        <?php if ($soilKey !== '' || $cropKey !== '' || $seasonKey !== ''): ?>
            <div class="advisor-notes">
                <?php if ($soilKey !== ''): ?>
                    <div class="advisor-note">
                        <h3><?= e(t('advisor_soil_note', localized($soils[$soilKey]['name']))) ?></h3>
                        <p><?= e(localized($soils[$soilKey]['note'])) ?></p>
                    </div>
                <?php endif; ?>
                <?php if ($cropKey !== ''): ?>
                    <div class="advisor-note">
                        <h3><?= e(t('advisor_crop_note', localized($crops[$cropKey]['name']))) ?></h3>
                        <p><?= e(localized($crops[$cropKey]['note'])) ?></p>
                    </div>
                <?php endif; ?>
                <?php if ($seasonKey !== '' && isset($seasons[$seasonKey])): ?>
                    <div class="advisor-note">
                        <h3><?= e(t('advisor_season') . ': ' . localized($seasons[$seasonKey]['name'])) ?></h3>
                        <p><?= e(localized($seasons[$seasonKey]['note'])) ?></p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($plan === null): ?>
        <div class="empty-state">
            <h2><?= e(t('advisor_empty')) ?></h2>
            <p><?= e(t('advisor_band_text')) ?></p>
        </div>
    <?php else: ?>
        <?php
        $seasonName = !empty($plan['season']) ? localized($plan['season']['name']) : '';
        $stageName = !empty($plan['stage']) ? localized($plan['stage']['name']) : '';
        $stageNote = !empty($plan['stage']) ? localized($plan['stage']['note']) : '';
        ?>
        <div class="plan-head">
            <div>
                <p class="eyebrow"><?= e(t('advisor_plan_title')) ?></p>
                <h2><?= e(t('advisor_plan_title')) ?></h2>
                <p><?= e(t('advisor_plan_text_stage', localized($plan['crop']['name']), localized($plan['soil']['name']), $seasonName, $months)) ?></p>
            </div>
        </div>

        <?php if ($stageName !== ''): ?>
            <div class="advisor-form-card" style="margin-bottom:18px">
                <div class="advisor-notes">
                    <div class="advisor-note">
                        <h3><?= e(t('advisor_stage_title') . ': ' . $stageName) ?></h3>
                        <p><?= e($stageNote) ?></p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($testReport !== []): ?>
            <div class="advisor-form-card test-report-card">
                <h2><?= e(t('test_report_title')) ?></h2>
                <div class="table-wrap">
                    <table class="test-table">
                        <thead>
                            <tr>
                                <th><?= e(t('test_col_parameter')) ?></th>
                                <th><?= e(t('test_col_value')) ?></th>
                                <th><?= e(t('test_col_status')) ?></th>
                                <th><?= e(t('test_col_action')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($testReport as $row): ?>
                                <?php
                                $adviceKey = 'test_action_' . $row['key'] . '_' . $row['status'];
                                if ($row['status'] === 'low' || ($row['status'] === 'high' && in_array($row['key'], ['ph', 'oc', 'n', 'p', 'k', 's'], true))) {
                                    $advice = t($adviceKey);
                                } else {
                                    $advice = t('test_action_ok');
                                }
                                ?>
                                <tr>
                                    <td><?= e($row['label']) ?></td>
                                    <td><?= e($row['display'] . ($row['unit'] !== '' ? ' ' . $row['unit'] : '')) ?></td>
                                    <td><span class="test-status test-status--<?= e($row['status']) ?>"><?= e($row['status_label']) ?></span></td>
                                    <td><?= e($advice) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>

        <div class="plan-grid">
            <?php foreach ($plan['items'] as $item): ?>
                <?php $product = $item['product']; ?>
                <article class="plan-item">
                    <?= product_art($product) ?>
                    <div>
                        <h3><a href="product.php?slug=<?= e($product['slug']) ?>"><?= e(localized($product['name'])) ?></a></h3>
                        <p class="plan-meta"><?= e($product['unit']) ?> · <?= e(money((int) $product['price'])) ?></p>
                        <p class="plan-reason"><strong><?= e(t('advisor_reason')) ?>:</strong> <?= e($item['reason']) ?></p>
                        <p class="plan-dose"><strong><?= e(t('advisor_dose')) ?>:</strong> <?= e(localized($product['dose'])) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="plan-actions">
            <form action="advisor.php" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add_all">
                <input type="hidden" name="soil" value="<?= e($soilKey) ?>">
                <input type="hidden" name="crop" value="<?= e($cropKey) ?>">
                <input type="hidden" name="season" value="<?= e($seasonKey) ?>">
                <input type="hidden" name="months" value="<?= (int) $months ?>">
                <?php foreach ($testValues as $testKey => $testVal): ?>
                    <input type="hidden" name="<?= e($testKey) ?>" value="<?= e((string) $testVal) ?>">
                <?php endforeach; ?>
                <button class="btn btn-primary" type="submit"><?= e(t('advisor_add_all')) ?></button>
            </form>
            <form action="advisor.php" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="soil" value="<?= e($soilKey) ?>">
                <input type="hidden" name="crop" value="<?= e($cropKey) ?>">
                <input type="hidden" name="season" value="<?= e($seasonKey) ?>">
                <input type="hidden" name="months" value="<?= (int) $months ?>">
                <?php foreach ($testValues as $testKey => $testVal): ?>
                    <input type="hidden" name="<?= e($testKey) ?>" value="<?= e((string) $testVal) ?>">
                <?php endforeach; ?>
                <button class="btn btn-ghost" type="submit"><?= e(t('advisor_save')) ?></button>
            </form>
            <?php if (current_user() === null): ?>
                <a class="link-arrow" href="login.php?next=<?= e(urlencode('advisor.php?' . $planQuery($soilKey, $cropKey, $seasonKey, $months))) ?>"><?= e(t('advisor_save_login')) ?></a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
