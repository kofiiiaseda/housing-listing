<?php
require __DIR__ . '/init.php';
admin_only();
$pageTitle = 'Website Settings';
$adminPage = 'settings';
$fields = [
    'site_name'      => ['Website name', 'text'],
    'tagline'        => ['Tagline', 'text'],
    'email'          => ['Contact email', 'email'],
    'phone'          => ['Phone number', 'tel'],
    'address'        => ['Studio address', 'text'],
    'opening_hours'  => ['Opening hours', 'text'],
    'facebook'       => ['Facebook link', 'url'],
    'instagram'      => ['Instagram link', 'url'],
    'items_per_page' => ['Items per page on public lists', 'number'],
];
$errors = [];
$values = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);

if (is_post()) {
    verify_csrf();
    $new = [];
    foreach ($fields as $key => [$label, $type]) {
        $value = input($key);
        if ($value === '') {
            $errors[$key] = $label . ' is required.';
        } elseif ($type === 'email' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $errors[$key] = 'Enter a valid email.';
        } elseif ($type === 'url' && (!filter_var($value, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $value))) {
            $errors[$key] = 'Enter a full link starting with https://';
        } elseif ($type === 'number' && (!ctype_digit($value) || (int) $value < 3 || (int) $value > 24)) {
            $errors[$key] = 'Enter a number from 3 to 24.';
        }
        $new[$key] = $value;
    }
    if (!$errors) {
        $stmt = db()->prepare('INSERT INTO settings (setting_key, setting_value, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_by = VALUES(updated_by)');
        db()->beginTransaction();
        try {
            foreach ($new as $key => $value) {
                $stmt->execute([$key, $value, $admin['id']]);
            }
            db()->commit();
        } catch (Throwable $e) {
            db()->rollBack();
            error_log($e->getMessage());
            flash('error', 'The settings could not be saved. Please try again.');
            redirect('admin/settings.php');
        }
        log_activity((int) $admin['id'], 'settings_update', 'Updated website settings');
        flash('success', 'Settings saved.');
        redirect('admin/settings.php');
    }
}
require __DIR__ . '/layout-top.php';
?>
<section class="panel">
    <form method="post" class="admin-form" novalidate data-validate>
        <?= csrf_field() ?>
        <div class="form-row">
            <?php foreach ($fields as $key => [$label, $type]): ?>
                <label class="field"><span><?= e($label) ?></span>
                    <?php if (in_array($key, ['tagline', 'address', 'facebook', 'instagram'], true)): ?>
                        <textarea name="<?= $key ?>" rows="2" required><?= old($key, $values[$key] ?? '') ?></textarea>
                    <?php else: ?>
                        <input type="<?= $type ?>" name="<?= $key ?>" required value="<?= old($key, $values[$key] ?? '') ?>"<?= $type === 'number' ? ' min="3" max="24"' : '' ?>>
                    <?php endif; ?>
                    <?php if (isset($errors[$key])): ?><small class="error"><?= e($errors[$key]) ?></small><?php endif; ?>
                </label>
            <?php endforeach; ?>
        </div>
        <div class="form-actions"><button class="btn btn-primary" type="submit" data-confirm="Save these settings? Changes appear on the website straight away.">Save settings</button></div>
    </form>
</section>
<?php require __DIR__ . '/layout-bottom.php'; ?>
