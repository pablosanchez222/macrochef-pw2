<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/helpers.php';

// Solo usuarios logueados pueden crear o editar recetas
require_login();

$recipeId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$isEdit = $recipeId > 0;
$errors = [];

// Cargar categorías e ingredientes del catálogo para los desplegables
$categories = $pdo->query('SELECT id, name FROM categories ORDER BY name ASC')->fetchAll();
$ingredients = $pdo->query('SELECT id, name, supermarket, price_per_100g FROM ingredients ORDER BY name ASC, supermarket ASC')->fetchAll();

$validCategoryIds = array_map('intval', array_column($categories, 'id'));
$validIngredientIds = array_map('intval', array_column($ingredients, 'id'));

$formData = [
    'title' => '',
    'category_id' => '',
    'prep_time_min' => '',
    'servings' => '1',
    'instructions' => '',
];
$selectedRows = [
    ['ingredient_id' => '', 'grams' => ''],
];

// Si estamos editando (?id=X), comprobamos que exista y que sea tuya (o seas Admin)
if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM recipes WHERE id = ?');
    $stmt->execute([$recipeId]);
    $recipe = $stmt->fetch();

    if (!$recipe) {
        http_response_code(404);
        $pageTitle = 'Recipe Not Found';
        require_once __DIR__ . '/../src/header.php';
        echo '<div class="alert alert-warning">Recipe not found.</div>';
        echo '<a href="index.php" class="btn btn-primary">Back to Home</a>';
        require_once __DIR__ . '/../src/footer.php';
        exit;
    }

    if ((int)$recipe['user_id'] !== (int)$_SESSION['user_id'] && ($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        $pageTitle = 'Permission Denied';
        require_once __DIR__ . '/../src/header.php';
        echo '<div class="alert alert-danger"><strong>Permission Denied (403):</strong> You can only edit your own recipes.</div>';
        echo '<a href="index.php" class="btn btn-primary">Back to Home</a>';
        require_once __DIR__ . '/../src/footer.php';
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $formData = [
            'title' => $recipe['title'],
            'category_id' => (string)$recipe['category_id'],
            'prep_time_min' => (string)$recipe['prep_time_min'],
            'servings' => (string)$recipe['servings'],
            'instructions' => $recipe['instructions'],
        ];

        $stmtRows = $pdo->prepare('SELECT ingredient_id, grams FROM recipe_ingredients WHERE recipe_id = ?');
        $stmtRows->execute([$recipeId]);
        $dbRows = $stmtRows->fetchAll();
        if (!empty($dbRows)) {
            $selectedRows = $dbRows;
        }
    }
}

// Procesar el envío del formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $formData['title'] = trim($_POST['title'] ?? '');
    $formData['category_id'] = $_POST['category_id'] ?? '';
    $formData['prep_time_min'] = $_POST['prep_time_min'] ?? '';
    $formData['servings'] = $_POST['servings'] ?? '';
    $formData['instructions'] = trim($_POST['instructions'] ?? '');

    $postedIngIds = $_POST['ingredient_ids'] ?? [];
    $postedGrams = $_POST['grams'] ?? [];

    $selectedRows = [];
    $cleanIngredients = [];
    $seenIds = [];

    if (is_array($postedIngIds) && is_array($postedGrams)) {
        $count = count($postedIngIds);
        for ($i = 0; $i < $count; $i++) {
            $ingId = (int)($postedIngIds[$i] ?? 0);
            $g = $postedGrams[$i] ?? '';
            $selectedRows[] = ['ingredient_id' => (string)$ingId, 'grams' => (string)$g];

            if (!in_array($ingId, $validIngredientIds, true)) {
                $errors['ingredients'] = 'Please choose a valid ingredient in every row.';
            } elseif (in_array($ingId, $seenIds, true)) {
                $errors['ingredients'] = 'You selected the same ingredient twice. Please combine the grams into one row.';
            } elseif (!is_numeric($g) || (float)$g <= 0 || (float)$g > 20000) {
                $errors['ingredients'] = 'Grams must be a number greater than 0.';
            } else {
                $seenIds[] = $ingId;
                $cleanIngredients[] = ['ingredient_id' => $ingId, 'grams' => (float)$g];
            }
        }
    }

    if (empty($selectedRows)) {
        $selectedRows = [['ingredient_id' => '', 'grams' => '']];
        $errors['ingredients'] = 'Please add at least one ingredient.';
    }

    // Validaciones en el servidor
    if (strlen($formData['title']) < 3 || strlen($formData['title']) > 120) {
        $errors['title'] = 'Title must be between 3 and 120 characters.';
    }
    if (!in_array((int)$formData['category_id'], $validCategoryIds, true)) {
        $errors['category_id'] = 'Please select a valid category.';
    }
    if (!ctype_digit((string)$formData['prep_time_min']) || (int)$formData['prep_time_min'] < 1 || (int)$formData['prep_time_min'] > 1440) {
        $errors['prep_time_min'] = 'Prep time must be between 1 and 1440 minutes.';
    }
    if (!ctype_digit((string)$formData['servings']) || (int)$formData['servings'] < 1 || (int)$formData['servings'] > 50) {
        $errors['servings'] = 'Servings must be between 1 and 50.';
    }
    if (strlen($formData['instructions']) < 10 || strlen($formData['instructions']) > 5000) {
        $errors['instructions'] = 'Instructions must be at least 10 characters long.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            if ($isEdit) {
                $stmtUpd = $pdo->prepare(
                    'UPDATE recipes SET category_id = ?, title = ?, instructions = ?, prep_time_min = ?, servings = ? WHERE id = ?'
                );
                $stmtUpd->execute([
                    (int)$formData['category_id'],
                    $formData['title'],
                    $formData['instructions'],
                    (int)$formData['prep_time_min'],
                    (int)$formData['servings'],
                    $recipeId,
                ]);

                $stmtDelRows = $pdo->prepare('DELETE FROM recipe_ingredients WHERE recipe_id = ?');
                $stmtDelRows->execute([$recipeId]);
                $savedId = $recipeId;
            } else {
                $stmtIns = $pdo->prepare(
                    'INSERT INTO recipes (user_id, category_id, title, instructions, prep_time_min, servings) VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmtIns->execute([
                    (int)$_SESSION['user_id'],
                    (int)$formData['category_id'],
                    $formData['title'],
                    $formData['instructions'],
                    (int)$formData['prep_time_min'],
                    (int)$formData['servings'],
                ]);
                $savedId = (int)$pdo->lastInsertId();
            }

            $stmtIng = $pdo->prepare('INSERT INTO recipe_ingredients (recipe_id, ingredient_id, grams) VALUES (?, ?, ?)');
            foreach ($cleanIngredients as $item) {
                $stmtIng->execute([$savedId, $item['ingredient_id'], $item['grams']]);
            }

            $pdo->commit();
            header('Location: recipe.php?id=' . $savedId . '&msg=saved');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Save recipe error: ' . $e->getMessage());
            $errors['general'] = 'Could not save recipe. Please try again.';
        }
    }
}

$pageTitle = $isEdit ? 'Edit Recipe' : 'Create Recipe';
require_once __DIR__ . '/../src/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h1 class="h3 mb-3"><?= $isEdit ? 'Edit Recipe' : 'Create New Recipe' ?></h1>

                <?php if (!empty($errors['general'])): ?>
                    <div class="alert alert-danger"><?= e($errors['general']) ?></div>
                <?php endif; ?>

                <form method="POST" action="recipe_form.php<?= $isEdit ? '?id=' . $recipeId : '' ?>">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">

                    <div class="mb-3">
                        <label for="title" class="form-label">Recipe Title</label>
                        <input type="text" id="title" name="title"
                               class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
                               value="<?= e($formData['title']) ?>" required minlength="3" maxlength="120"
                               placeholder="e.g. High Protein Chicken Bowl">
                        <?php if (isset($errors['title'])): ?>
                            <div class="invalid-feedback"><?= e($errors['title']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="category_id" class="form-label">Category</label>
                            <select id="category_id" name="category_id"
                                    class="form-select <?= isset($errors['category_id']) ? 'is-invalid' : '' ?>" required>
                                <option value="">-- Select category --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= (int)$cat['id'] ?>" <?= (string)$formData['category_id'] === (string)$cat['id'] ? 'selected' : '' ?>>
                                        <?= e($cat['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['category_id'])): ?>
                                <div class="invalid-feedback"><?= e($errors['category_id']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-3 col-6">
                            <label for="prep_time_min" class="form-label">Prep Time (min)</label>
                            <input type="number" id="prep_time_min" name="prep_time_min" min="1" max="1440"
                                   class="form-control <?= isset($errors['prep_time_min']) ? 'is-invalid' : '' ?>"
                                   value="<?= e($formData['prep_time_min']) ?>" required>
                            <?php if (isset($errors['prep_time_min'])): ?>
                                <div class="invalid-feedback"><?= e($errors['prep_time_min']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-3 col-6">
                            <label for="servings" class="form-label">Servings</label>
                            <input type="number" id="servings" name="servings" min="1" max="50"
                                   class="form-control <?= isset($errors['servings']) ? 'is-invalid' : '' ?>"
                                   value="<?= e($formData['servings']) ?>" required>
                            <?php if (isset($errors['servings'])): ?>
                                <div class="invalid-feedback"><?= e($errors['servings']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="instructions" class="form-label">Cooking Instructions</label>
                        <textarea id="instructions" name="instructions" rows="4"
                                  class="form-control <?= isset($errors['instructions']) ? 'is-invalid' : '' ?>"
                                  required minlength="10" maxlength="5000"
                                  placeholder="1. Cook the chicken..."><?= e($formData['instructions']) ?></textarea>
                        <?php if (isset($errors['instructions'])): ?>
                            <div class="invalid-feedback"><?= e($errors['instructions']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label mb-0 fw-bold">Ingredients (from Supermarket Catalog)</label>
                            <button type="button" id="add-ingredient-btn" class="btn btn-sm btn-outline-success">
                                + Add Ingredient
                            </button>
                        </div>

                        <?php if (isset($errors['ingredients'])): ?>
                            <div class="alert alert-danger py-2 small"><?= e($errors['ingredients']) ?></div>
                        <?php endif; ?>

                        <div id="ingredients-container">
                            <?php foreach ($selectedRows as $row): ?>
                                <div class="row g-2 mb-2 align-items-center ingredient-row">
                                    <div class="col-sm-7">
                                        <select name="ingredient_ids[]" class="form-select" required aria-label="Select ingredient">
                                            <option value="">-- Choose ingredient --</option>
                                            <?php foreach ($ingredients as $ing): ?>
                                                <option value="<?= (int)$ing['id'] ?>" <?= (string)$row['ingredient_id'] === (string)$ing['id'] ? 'selected' : '' ?>>
                                                    <?= e($ing['name']) ?> (<?= e($ing['supermarket']) ?>) - <?= e((string)$ing['price_per_100g']) ?> &euro;/100g
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-sm-3 col-7">
                                        <input type="number" step="0.01" min="0.1" max="20000" name="grams[]"
                                               class="form-control" placeholder="Grams (g)"
                                               value="<?= e((string)$row['grams']) ?>" required aria-label="Grams">
                                    </div>
                                    <div class="col-sm-2 col-5">
                                        <button type="button" class="btn btn-outline-danger w-100 js-remove-row">Remove</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Recipe' : 'Save Recipe' ?></button>
                        <a href="<?= $isEdit ? 'recipe.php?id=' . $recipeId : 'index.php' ?>" class="btn btn-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Plantilla invisible que usa JavaScript para añadir filas nuevas de ingredientes -->
<template id="ingredient-row-template">
    <div class="row g-2 mb-2 align-items-center ingredient-row">
        <div class="col-sm-7">
            <select name="ingredient_ids[]" class="form-select" required aria-label="Select ingredient">
                <option value="">-- Choose ingredient --</option>
                <?php foreach ($ingredients as $ing): ?>
                    <option value="<?= (int)$ing['id'] ?>">
                        <?= e($ing['name']) ?> (<?= e($ing['supermarket']) ?>) - <?= e((string)$ing['price_per_100g']) ?> &euro;/100g
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-sm-3 col-7">
            <input type="number" step="0.01" min="0.1" max="20000" name="grams[]"
                   class="form-control" placeholder="Grams (g)" required aria-label="Grams">
        </div>
        <div class="col-sm-2 col-5">
            <button type="button" class="btn btn-outline-danger w-100 js-remove-row">Remove</button>
        </div>
    </div>
</template>

<?php require_once __DIR__ . '/../src/footer.php'; ?>