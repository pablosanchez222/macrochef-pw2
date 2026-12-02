<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';

$recipeId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$recipe = null;

if ($recipeId > 0) {
    $stmt = $pdo->prepare(
        'SELECT r.*, c.name AS category_name, u.username AS author_name
         FROM recipes r
         JOIN categories c ON r.category_id = c.id
         JOIN users u ON r.user_id = u.id
         WHERE r.id = ?'
    );
    $stmt->execute([$recipeId]);
    $recipe = $stmt->fetch();
}

if (!$recipe) {
    http_response_code(404);
    $pageTitle = 'Recipe Not Found';
    require_once __DIR__ . '/../src/header.php';
    echo '<div class="alert alert-warning"><strong>404 - Recipe not found.</strong> This recipe does not exist or was deleted.</div>';
    echo '<a href="index.php" class="btn btn-primary">Back to Home</a>';
    require_once __DIR__ . '/../src/footer.php';
    exit;
}

$canManage = is_logged_in() && (
    (int)$recipe['user_id'] === (int)$_SESSION['user_id'] ||
    ($_SESSION['role'] ?? '') === 'admin'
);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    require_login();
    verify_csrf();

    if (!$canManage) {
        http_response_code(403);
        $pageTitle = 'Permission Denied';
        require_once __DIR__ . '/../src/header.php';
        echo '<div class="alert alert-danger"><strong>Permission Denied (403):</strong> You can only delete your own recipes.</div>';
        echo '<a href="index.php" class="btn btn-primary">Back to Home</a>';
        require_once __DIR__ . '/../src/footer.php';
        exit;
    }

    $delStmt = $pdo->prepare('DELETE FROM recipes WHERE id = ?');
    $delStmt->execute([$recipeId]);
    header('Location: index.php?msg=deleted');
    exit;
}

$stmtItems = $pdo->prepare(
    'SELECT ri.grams, i.name, i.supermarket, i.kcal_per_100g, i.protein_per_100g,
            i.carbs_per_100g, i.fat_per_100g, i.price_per_100g, i.allergen_info
     FROM recipe_ingredients ri
     JOIN ingredients i ON ri.ingredient_id = i.id
     WHERE ri.recipe_id = ?
     ORDER BY i.name ASC'
);
$stmtItems->execute([$recipeId]);
$items = $stmtItems->fetchAll();

$totalKcal = 0.0;
$totalProtein = 0.0;
$totalCarbs = 0.0;
$totalFat = 0.0;
$totalCost = 0.0;
$allergens = [];

foreach ($items as $item) {
    $factor = (float)$item['grams'] / 100.0;
    $totalKcal += (float)$item['kcal_per_100g'] * $factor;
    $totalProtein += (float)$item['protein_per_100g'] * $factor;
    $totalCarbs += (float)$item['carbs_per_100g'] * $factor;
    $totalFat += (float)$item['fat_per_100g'] * $factor;
    $totalCost += (float)$item['price_per_100g'] * $factor;

    $allergen = trim($item['allergen_info']);
    if ($allergen !== '' && strtolower($allergen) !== 'none') {
        $allergens[] = $allergen;
    }
}
$allergens = array_unique($allergens);

$servings = max(1, (int)$recipe['servings']);
$kcalPerServing = $totalKcal / $servings;
$proteinPerServing = $totalProtein / $servings;
$carbsPerServing = $totalCarbs / $servings;
$fatPerServing = $totalFat / $servings;
$costPerServing = $totalCost / $servings;

// Leer la cookie de objetivo diario de calorías (por defecto 2000 kcal)
$dailyGoal = isset($_COOKIE['daily_kcal_goal']) ? (int)$_COOKIE['daily_kcal_goal'] : 2000;
if ($dailyGoal < 800 || $dailyGoal > 6000) {
    $dailyGoal = 2000;
}
$dailyPercent = round(($kcalPerServing / $dailyGoal) * 100);

$totalMacroGrams = $proteinPerServing + $carbsPerServing + $fatPerServing;
$protPct = $totalMacroGrams > 0 ? round(($proteinPerServing / $totalMacroGrams) * 100) : 0;
$carbPct = $totalMacroGrams > 0 ? round(($carbsPerServing / $totalMacroGrams) * 100) : 0;
$fatPct = $totalMacroGrams > 0 ? max(0, 100 - $protPct - $carbPct) : 0;

$pageTitle = $recipe['title'];
require_once __DIR__ . '/../src/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
    <a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; Back to Recipes</a>
    <div class="d-flex gap-2">
        <button type="button" id="print-recipe-btn" class="btn btn-dark btn-sm">Print Recipe Sheet</button>
        <?php if ($canManage): ?>
            <a href="recipe_form.php?id=<?= (int)$recipe['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
            <form method="POST" action="recipe.php?id=<?= (int)$recipe['id'] ?>" class="d-inline js-confirm-delete"
                  data-item="<?= e($recipe['title']) ?>">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete">
                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
            </form>
        <?php endif; ?>
    </div>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'saved'): ?>
    <div class="alert alert-success no-print">Recipe saved successfully!</div>
<?php endif; ?>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card shadow-sm mb-4">
            <div class="card-body">
                <span class="badge bg-primary mb-2"><?= e($recipe['category_name']) ?></span>
                <h1 class="h2 mb-2"><?= e($recipe['title']) ?></h1>
                <p class="text-muted small mb-3">
                    By <strong><?= e($recipe['author_name']) ?></strong> &bull;
                    Prep time: <?= (int)$recipe['prep_time_min'] ?> min &bull;
                    Servings: <?= $servings ?>
                </p>

                <!-- Insignias Inteligentes Automáticas -->
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <?php if ($proteinPerServing >= 30): ?>
                        <span class="badge bg-success">High Protein (&ge;30g)</span>
                    <?php endif; ?>
                    <?php if ($costPerServing <= 2.50): ?>
                        <span class="badge bg-info text-dark">Student Budget (&le;2.50 &euro;)</span>
                    <?php endif; ?>
                    <?php if ((int)$recipe['prep_time_min'] <= 15): ?>
                        <span class="badge bg-secondary">Quick Meal (&le;15 min)</span>
                    <?php endif; ?>
                    <?php if (!empty($allergens)): ?>
                        <span class="badge bg-warning text-dark">Allergens: <?= e(implode(', ', $allergens)) ?></span>
                    <?php else: ?>
                        <span class="badge bg-light text-dark border">No listed allergens</span>
                    <?php endif; ?>
                </div>

                <h2 class="h5 border-bottom pb-2">Ingredients &amp; Shopping List</h2>
                <?php if (empty($items)): ?>
                    <p class="text-muted">No ingredients added to this recipe yet.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush mb-4">
                        <?php foreach ($items as $item): ?>
                            <?php $itemCost = ((float)$item['grams'] / 100.0) * (float)$item['price_per_100g']; ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div>
                                    <strong><?= number_format((float)$item['grams'], 0) ?>g</strong>
                                    <?= e($item['name']) ?>
                                    <span class="badge bg-light text-dark border ms-1"><?= e($item['supermarket']) ?></span>
                                </div>
                                <span class="text-muted small"><?= number_format($itemCost, 2) ?> &euro;</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <h2 class="h5 border-bottom pb-2">Instructions</h2>
                <p class="mb-0"><?= nl2br(e($recipe['instructions'])) ?></p>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="nutrition-label shadow-sm mb-3">
            <h2>Nutrition Facts</h2>
            <p class="small mb-2">
                Values <strong>per serving</strong> (<?= $servings ?> serving<?= $servings > 1 ? 's' : '' ?> total)
            </p>
            <div class="nutrition-row thick-border fw-bold fs-5">
                <span>Calories</span>
                <span><?= number_format($kcalPerServing, 0) ?> kcal</span>
            </div>
            <div class="nutrition-row">
                <span><strong>Protein</strong></span>
                <span><?= number_format($proteinPerServing, 1) ?> g</span>
            </div>
            <div class="nutrition-row">
                <span><strong>Carbohydrates</strong></span>
                <span><?= number_format($carbsPerServing, 1) ?> g</span>
            </div>
            <div class="nutrition-row thick-border">
                <span><strong>Fat</strong></span>
                <span><?= number_format($fatPerServing, 1) ?> g</span>
            </div>
            <div class="nutrition-row fw-bold text-success fs-5">
                <span>Estimated Cost / Serving</span>
                <span><?= number_format($costPerServing, 2) ?> &euro;</span>
            </div>
            <div class="nutrition-row small text-muted border-0">
                <span>Total Recipe Cost</span>
                <span><?= number_format($totalCost, 2) ?> &euro;</span>
            </div>
            <hr class="my-2">
            <p class="small mb-1">
                <strong>Daily Goal Progress:</strong>
                This serving is <strong><?= $dailyPercent ?>%</strong> of your <?= $dailyGoal ?> kcal goal.
            </p>
        </div>

        <div class="card shadow-sm no-print">
            <div class="card-body">
                <h3 class="h6 mb-2">Macro Breakdown (by weight)</h3>
                <div class="progress mb-2" style="height: 20px;">
                    <div class="progress-bar bg-success" style="width: <?= $protPct ?>%"><?= $protPct ?>% P</div>
                    <div class="progress-bar bg-primary" style="width: <?= $carbPct ?>%"><?= $carbPct ?>% C</div>
                    <div class="progress-bar bg-warning text-dark" style="width: <?= $fatPct ?>%"><?= $fatPct ?>% F</div>
                </div>
                <p class="small text-muted mb-0">Green: Protein &bull; Blue: Carbs &bull; Yellow: Fat</p>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../src/footer.php'; ?>