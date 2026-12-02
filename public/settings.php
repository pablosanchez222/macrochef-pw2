<?php
require_once __DIR__ . '/../src/helpers.php';

$errors = [];
$currentGoal = isset($_COOKIE['daily_kcal_goal']) ? (int)$_COOKIE['daily_kcal_goal'] : 2000;
if ($currentGoal < 800 || $currentGoal > 6000) {
    $currentGoal = 2000;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? 'save';

    if ($action === 'reset') {
        setcookie('daily_kcal_goal', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        header('Location: settings.php?msg=reset');
        exit;
    }

    $goalInput = $_POST['daily_kcal_goal'] ?? '';
    if (!ctype_digit((string)$goalInput) || (int)$goalInput < 800 || (int)$goalInput > 6000) {
        $errors['daily_kcal_goal'] = 'Daily calorie goal must be a whole number between 800 and 6000 kcal.';
        $currentGoal = $goalInput;
    } else {
        $goalValue = (int)$goalInput;
        setcookie('daily_kcal_goal', (string)$goalValue, [
            'expires' => time() + (30 * 24 * 60 * 60), // Dura 30 días
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        header('Location: settings.php?msg=saved');
        exit;
    }
}

$pageTitle = 'Daily Goal & Preferences';
require_once __DIR__ . '/../src/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7">
        <div class="card shadow-sm mb-4">
            <div class="card-body p-4">
                <h1 class="h3 mb-2">Daily Calorie Goal (Cookie Preference)</h1>
                <p class="text-muted small mb-3">
                    Set your personal daily calorie target. MacroChef saves this preference in a non-sensitive browser cookie (valid for 30 days) to calculate how much of your daily goal each recipe represents.
                </p>

                <?php if (isset($_GET['msg']) && $_GET['msg'] === 'saved'): ?>
                    <div class="alert alert-success">Daily calorie goal updated! Open any recipe to see your new percentage.</div>
                <?php elseif (isset($_GET['msg']) && $_GET['msg'] === 'reset'): ?>
                    <div class="alert alert-info">Daily calorie goal reset to default (2000 kcal).</div>
                <?php endif; ?>

                <form method="POST" action="settings.php" class="mb-3">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="save">

                    <div class="mb-3">
                        <label for="daily_kcal_goal" class="form-label fw-semibold">Your Daily Goal (kcal)</label>
                        <input type="number" id="daily_kcal_goal" name="daily_kcal_goal" min="800" max="6000"
                               class="form-control <?= isset($errors['daily_kcal_goal']) ? 'is-invalid' : '' ?>"
                               value="<?= e((string)$currentGoal) ?>" required>
                        <div class="form-text">Examples: 1800 (cutting), 2000 (standard), 2800 (bulking).</div>
                        <?php if (isset($errors['daily_kcal_goal'])): ?>
                            <div class="invalid-feedback"><?= e($errors['daily_kcal_goal']) ?></div>
                        <?php endif; ?>
                    </div>

                    <button type="submit" class="btn btn-primary">Save Preference</button>
                </form>

                <form method="POST" action="settings.php" class="d-inline">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="action" value="reset">
                    <button type="submit" class="btn btn-outline-secondary btn-sm">Reset to Default (2000 kcal)</button>
                </form>
            </div>
        </div>

        <?php if (is_logged_in()): ?>
            <div class="card shadow-sm">
                <div class="card-body p-4">
                    <h2 class="h5 mb-2">Your Account Plan</h2>
                    <?php $role = $_SESSION['role'] ?? 'user'; ?>
                    <?php if ($role === 'student'): ?>
                        <p class="mb-0">
                            <span class="badge bg-success me-1">Student Plan (-50% Discount)</span>
                            Simulated price: <strong>4.99 &euro;/month</strong> (instead of 9.99 &euro;/month).
                        </p>
                    <?php elseif ($role === 'admin'): ?>
                        <p class="mb-0">
                            <span class="badge bg-warning text-dark me-1">Administrator</span>
                            Full catalog and moderation access.
                        </p>
                    <?php else: ?>
                        <p class="mb-0">
                            <span class="badge bg-secondary me-1">Fitness / Regular Plan</span>
                            Simulated price: <strong>9.99 &euro;/month</strong>.
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/../src/footer.php'; ?>