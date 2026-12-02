<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';

// Categorías para el desplegable del buscador
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();

// Leer filtros enviados por GET
$searchQuery = trim($_GET['q'] ?? '');
$categoryId = isset($_GET['category_id']) ? (int)$_GET['category_id'] : 0;
$maxTime = isset($_GET['max_time']) && $_GET['max_time'] !== '' ? (int)$_GET['max_time'] : 0;

$sql = "SELECT r.id, r.title, r.prep_time_min, r.servings,
               c.name AS category_name, u.username AS author_name
        FROM recipes r
        JOIN categories c ON r.category_id = c.id
        JOIN users u ON r.user_id = u.id
        WHERE 1=1";
$params = [];

if ($searchQuery !== '') {
    $like = '%' . $searchQuery . '%';
    $sql .= " AND (r.title LIKE ? OR EXISTS (
                SELECT 1 FROM recipe_ingredients ri
                JOIN ingredients i ON ri.ingredient_id = i.id
                WHERE ri.recipe_id = r.id AND (i.name LIKE ? OR i.supermarket LIKE ?)
             ))";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($categoryId > 0) {
    $sql .= " AND r.category_id = ?";
    $params[] = $categoryId;
}

if ($maxTime > 0) {
    $sql .= " AND r.prep_time_min <= ?";
    $params[] = $maxTime;
}

$sql .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$recipes = $stmt->fetchAll();

$dailyGoal = isset($_COOKIE['daily_kcal_goal']) ? (int)$_COOKIE['daily_kcal_goal'] : 2000;
if ($dailyGoal < 800 || $dailyGoal > 6000) {
    $dailyGoal = 2000;
}

$hasFilters = ($searchQuery !== '' || $categoryId > 0 || $maxTime > 0);

$pageTitle = 'Home';
require_once __DIR__ . '/../src/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h2 mb-1">Welcome to MacroChef</h1>
        <p class="text-muted mb-0">Smart Recipe Nutrition &amp; Supermarket Cost Analyzer</p>
    </div>
    <div class="text-end">
        <a href="settings.php" class="btn btn-outline-dark btn-sm">
            Daily Goal: <strong><?= $dailyGoal ?> kcal</strong>
        </a>
    </div>
</div>

<?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
    <div class="alert alert-success">Recipe deleted successfully.</div>
<?php endif; ?>

<!-- Buscador combinado con múltiples criterios y varias tablas -->
<section class="card shadow-sm mb-4" aria-label="Search recipes">
    <div class="card-body">
        <form method="GET" action="index.php" class="row g-3 align-items-end">
            <div class="col-md-5">
                <label for="q" class="form-label">Recipe, Ingredient or Supermarket</label>
                <input type="search" id="q" name="q" class="form-control"
                       placeholder="e.g. Chicken, Oats, Lidl..." value="<?= e($searchQuery) ?>">
            </div>

            <div class="col-md-3">
                <label for="category_id" class="form-label">Category</label>
                <select id="category_id" name="category_id" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['id'] ?>" <?= $categoryId === (int)$cat['id'] ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label for="max_time" class="form-label">Max Time (min)</label>
                <input type="number" id="max_time" name="max_time" min="1" max="1440"
                       class="form-control" placeholder="e.g. 20"
                       value="<?= $maxTime > 0 ? $maxTime : '' ?>">
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100">Search</button>
                <?php if ($hasFilters): ?>
                    <a href="index.php" class="btn btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</section>

<p class="text-muted small mb-3" role="status">
    Showing <strong><?= count($recipes) ?></strong> recipe<?= count($recipes) === 1 ? '' : 's' ?>
    <?= $hasFilters ? ' matching your filters.' : '.' ?>
</p>

<?php if (empty($recipes)): ?>
    <div class="alert alert-info">
        No recipes found matching your search.
        <?php if ($hasFilters): ?>
            <a href="index.php" class="alert-link">Reset filters</a> to see all recipes.
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($recipes as $recipe): ?>
            <div class="col-md-4">
                <article class="card h-100 shadow-sm recipe-card">
                    <div class="card-body d-flex flex-column">
                        <div>
                            <span class="badge bg-primary mb-2"><?= e($recipe['category_name']) ?></span>
                            <h2 class="h5 card-title"><?= e($recipe['title']) ?></h2>
                            <p class="card-text text-muted small">
                                By <strong><?= e($recipe['author_name']) ?></strong> &bull;
                                <?= (int)$recipe['prep_time_min'] ?> min &bull;
                                <?= (int)$recipe['servings'] ?> serving(s)
                            </p>
                        </div>
                        <div class="mt-auto pt-2">
                            <a href="recipe.php?id=<?= (int)$recipe['id'] ?>" class="btn btn-outline-primary btn-sm stretched-link">
                                View Nutrition &amp; Cost &rarr;
                            </a>
                        </div>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../src/footer.php'; ?>