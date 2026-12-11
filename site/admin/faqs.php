<?php
require __DIR__ . '/init.php';
$pageTitle = 'Frequently Asked Questions';
$adminPage = 'faqs';
$errors = [];

if (is_post()) {
    verify_csrf();
    $action = input('action');
    $id = (int) input('id');
    if ($action === 'delete') {
        db()->prepare('DELETE FROM faqs WHERE id = ?')->execute([$id]);
        flash('success', 'Question deleted.');
        redirect('admin/faqs.php');
    }
    if ($action === 'save') {
        $question = input('question');
        $answer = input('answer');
        $order = max(0, (int) input('sort_order'));
        $active = isset($_POST['is_active']) ? 1 : 0;
        if (mb_strlen($question) < 10 || mb_strlen($question) > 255) {
            $errors['question'] = 'The question must be 10 to 255 characters.';
        }
        if (mb_strlen($answer) < 10) {
            $errors['answer'] = 'The answer must be at least 10 characters.';
        }
        if (!$errors) {
            if ($id > 0) {
                db()->prepare('UPDATE faqs SET question = ?, answer = ?, sort_order = ?, is_active = ? WHERE id = ?')->execute([$question, $answer, $order, $active, $id]);
                flash('success', 'Question updated.');
            } else {
                db()->prepare('INSERT INTO faqs (question, answer, sort_order, is_active) VALUES (?, ?, ?, ?)')->execute([$question, $answer, $order, $active]);
                flash('success', 'Question added.');
            }
            redirect('admin/faqs.php');
        }
    }
}

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = db()->prepare('SELECT * FROM faqs WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $editing = $stmt->fetch() ?: null;
}
$search = query_param('q');
$stmt = db()->prepare('SELECT * FROM faqs WHERE question LIKE ? OR answer LIKE ? ORDER BY sort_order, id');
$stmt->execute(["%$search%", "%$search%"]);
$faqs = $stmt->fetchAll();
$nextOrder = (int) db()->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM faqs')->fetchColumn();
$v = fn(string $k, string $d = '') => old($k, (string) ($editing[$k] ?? $d));
require __DIR__ . '/layout-top.php';
?>
<div class="admin-two-col">
    <section class="panel">
        <h2><?= $editing ? 'Edit question' : 'Add a question' ?></h2>
        <form method="post" class="admin-form" novalidate data-validate>
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <label class="field"><span>Question</span><input type="text" name="question" required minlength="10" maxlength="255" value="<?= $v('question') ?>"><?php if (isset($errors['question'])): ?><small class="error"><?= e($errors['question']) ?></small><?php endif; ?></label>
            <label class="field"><span>Answer</span><textarea name="answer" rows="5" required minlength="10"><?= $v('answer') ?></textarea><?php if (isset($errors['answer'])): ?><small class="error"><?= e($errors['answer']) ?></small><?php endif; ?></label>
            <label class="field"><span>Display order</span><input type="number" name="sort_order" min="0" value="<?= $v('sort_order', (string) $nextOrder) ?>"></label>
            <label class="check"><input type="checkbox" name="is_active" value="1"<?= ($editing === null && !is_post()) || !empty($_POST['is_active']) || !empty($editing['is_active']) ? ' checked' : '' ?>> <span>Show on the FAQ page</span></label>
            <div class="form-actions"><button class="btn btn-primary" type="submit">Save question</button><?php if ($editing): ?><a class="btn btn-ghost" href="<?= url('admin/faqs.php') ?>">Cancel</a><?php endif; ?></div>
        </form>
    </section>
    <section class="panel">
        <div class="panel-head"><form method="get" class="admin-search"><input type="search" name="q" value="<?= e($search) ?>" placeholder="Search questions" aria-label="Search questions"><button class="btn btn-primary btn-sm" type="submit">Search</button></form></div>
        <div class="table-wrap">
            <table class="data-table">
                <thead><tr><th>Order</th><th>Question</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($faqs as $f): ?>
                    <tr><td><?= (int) $f['sort_order'] ?></td><td class="wrap-cell"><?= e($f['question']) ?></td><td><?= $f['is_active'] ? status_badge('active') : status_badge('hidden') ?></td>
                        <td class="actions"><a class="btn btn-ghost btn-sm" href="?edit=<?= (int) $f['id'] ?>">Edit</a><?= admin_delete_form((string) $f['id'], 'Delete', 'Delete this question?') ?></td></tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php require __DIR__ . '/layout-bottom.php'; ?>
