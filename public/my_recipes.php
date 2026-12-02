<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';

require_login();

$stmt = $pdo->prepare(
    'SELECT r.id, r.title, r.prep_time_min, r.servings, c.name AS category_name
     FROM recipes r
     JOIN categories c ON r.category_id = c.id
     WHERE r.user_id = ?
     ORDER BY r.created_at DESC'
);
$stmt->execute([(int)$_SESSION['user_id']]);
$myRecipes = $stmt->fetchAll();

$pageTitle = 'My Recipes';
require_once __DIR__ . '/../src/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2 mb-0">My Recipes</h1>
    <a href="recipe_form.php" class="btn btn-primary">+ New Recipe</a>
</div>

<?php if (empty($myRecipes)): ?>
    <div class="alert alert-info">
        You have not created any recipes yet. <a href="recipe_form.php" class="alert-link">Create your first recipe!</a>
    </div>
<?php else: ?>
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Recipe Title</th>
                        <th>Category</th>
                        <th>Prep Time</th>
                        <th>Servings</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($myRecipes as $recipe): ?>
                        <tr>
                            <td class="fw-semibold">
                                <a href="recipe.php?id=<?= (int)$recipe['id'] ?>" class="text-decoration-none">
                                    <?= e($recipe['title']) ?>
                                </a>
                            </td>
                            <td><span class="badge bg-primary"><?= e($recipe['category_name']) ?></span></td>
                            <td><?= (int)$recipe['prep_time_min'] ?> min</td>
                            <td><?= (int)$recipe['servings'] ?></td>
                            <td class="text-end text-nowrap">
                                <a href="recipe.php?id=<?= (int)$recipe['id'] ?>" class="btn btn-sm btn-outline-secondary">View</a>
                                <a href="recipe_form.php?id=<?= (int)$recipe['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
                                <form method="POST" action="recipe.php?id=<?= (int)$recipe['id'] ?>"
                                      class="d-inline js-confirm-delete" data-item="<?= e($recipe['title']) ?>">
                                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/../src/footer.php'; ?>