<?php

require_once __DIR__ . '/../../includes/functions.php';

$user = requireLogin('../auth/login.php', ['resident']);

$error = null;
$old   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf()) {
        $error = 'csrf';
    } else {
        $result = submitIssue($user, $_POST, $_FILES['photo'] ?? []);

        if ($result['success']) {
            header('Location: issues.php?sent=1');  
            exit;
        }
        $error = $result['error'];
        $old   = $_POST;                              
    }
}
?>

<?php if ($error): ?>
    <p class="form-error"><?= e(issueErrorMessage($error)) ?></p>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">
    <?= csrfField() ?>

    <label>Category
        <select name="category" required>
            <option value="">Choose…</option>
            <?php foreach (issueCategories() as $c): ?>
                <option <?= ($old['category'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
        </select>
    </label>

    <label>What is wrong?
        <input type="text" name="title" maxlength="100" required placeholder="e.g. Leaking tap"
               value="<?= e($old['title'] ?? '') ?>">
    </label>

    <label>Describe the problem
        <textarea name="description" rows="4" maxlength="2000" required><?= e($old['description'] ?? '') ?></textarea>
    </label>

    <label>Photo (optional)
        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
    </label>

    <label><input type="checkbox" name="urgent" value="1" <?= !empty($old['urgent']) ? 'checked' : '' ?>>
        This is urgent (safety, power or water)</label>

    <button type="submit">Send report</button>
</form>