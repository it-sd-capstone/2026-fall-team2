<?php

require_once __DIR__ . '/auth.php';
$userId = requireLogin();

require __DIR__ . '/db.php';
require_once __DIR__ . '/recipes.php';
require_once __DIR__ . '/recipe-management.php';

$recipeId = null;
$errorMessage = '';
$errors = [];

$recipeCategories = $pdo->query(
    'SELECT category_id, category_name
     FROM categories
     ORDER BY category_name'
)->fetchAll(PDO::FETCH_ASSOC);

$ingredientNames = $pdo->query(
    'SELECT name FROM ingredients ORDER BY name'
)->fetchAll(PDO::FETCH_COLUMN);

$data = [
    'title' => '',
    'prep_time' => '',
    'bake_time' => '0',
    'bake_temp' => '',
    'notes' => '',
    'categories' => [],
    'ingredients' => [],
    'steps' => [],
];

if ($editing) {
    $recipeId = filter_var(
        inputText($_GET, 'id'),
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 4000]]
    );

    if ($recipeId === false) {
        http_response_code(400);
        $errorMessage = 'Choose a recipe using a valid recipe ID.';
    } else {
        $recipe = getOwnedRecipe($pdo, $recipeId, $userId);

        if ($recipe === null) {
            http_response_code(404);
            $errorMessage = 'This recipe is unavailable or belongs to another user.';
        } else {
            $data = array_merge($data, $recipe);
            $data['bake_temp'] = $recipe['bake_temp'] ?? '';
            $data['notes'] = $recipe['notes'] ?? '';
            $data['ingredients'] = getRecipeIngredients($pdo, $recipeId);
            $data['steps'] = array_column(
                getRecipeSteps($pdo, $recipeId),
                'instruction'
            );

            $statement = $pdo->prepare(
                'SELECT category_id
                 FROM recipe_categories
                 WHERE recipe_id = ?'
            );

            $statement->execute([$recipeId]);
            $data['categories'] = $statement->fetchAll(PDO::FETCH_COLUMN);
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    if ($errorMessage === '') {
        [$data, $errors] = validateRecipeInput($_POST, $recipeCategories);

        if ($errors === []) {
            try {
                $savedId = saveOwnedRecipe($pdo, $userId, $recipeId, $data);

                header('Location: recipe.php?id=' . $savedId);
                exit;
            } catch (InvalidArgumentException $error) {
                $errors[] = $error->getMessage();
            } catch (PDOException $error) {
                error_log($error->getMessage());
                http_response_code(500);
                $errors[] = 'The recipe could not be saved. Please try again.';
            } catch (RuntimeException $error) {
                http_response_code(409);
                $errors[] = $error->getMessage();
            }
        }
    }
}

include __DIR__ . '/header.php';
?>

<section class="account-panel">
    <h2><?php echo $editing ? 'Edit Recipe' : 'Add Recipe'; ?></h2>

    <?php if ($errorMessage !== ''): ?>
        <p role="alert"><?php echo escapeHtml($errorMessage); ?></p>
        <p><a href="my-recipes.php">Back to My Recipes</a></p>
    <?php else: ?>
        <?php include __DIR__ . '/form-errors.php'; ?>

        <form method="post" class="entry-form">
            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo escapeHtml(csrfToken()); ?>"
            >

            <label for="title">Recipe title</label>
            <input
                id="title"
                name="title"
                maxlength="150"
                value="<?php echo escapeHtml($data['title']); ?>"
                required
            >

            <div class="time-fields">
                <div>
                    <label for="prep-time">Prep time (minutes)</label>
                    <input
                        id="prep-time"
                        name="prep_time"
                        type="number"
                        min="0"
                        max="4000"
                        step="1"
                        value="<?php echo escapeHtml($data['prep_time']); ?>"
                        required
                    >
                </div>

                <div>
                    <label for="bake-time">Bake time (minutes)</label>
                    <input
                        id="bake-time"
                        name="bake_time"
                        type="number"
                        min="0"
                        max="4000"
                        step="1"
                        value="<?php echo escapeHtml($data['bake_time']); ?>"
                        required
                    >
                </div>
            </div>

            <label for="bake-temp">Oven temperature (°F, optional)</label>
            <input
                id="bake-temp"
                name="bake_temp"
                type="number"
                min="1"
                max="2000"
                step="1"
                value="<?php echo escapeHtml($data['bake_temp']); ?>"
            >

            <fieldset>
                <legend>Categories — choose at least one</legend>

                <?php foreach ($recipeCategories as $category): ?>
                    <label class="category-option">
                        <input
                            type="checkbox"
                            name="categories[]"
                            value="<?php echo (int)$category['category_id']; ?>"
                            <?php
                            echo in_array(
                                $category['category_id'],
                                $data['categories']
                            ) ? 'checked' : '';
                            ?>
                        >
                        <?php echo escapeHtml($category['category_name']); ?>
                    </label>
                <?php endforeach; ?>
            </fieldset>

            <fieldset>
                <legend>Ingredients</legend>
                <p>
                    Use an existing name or enter a new ingredient.
                    Leave unused rows blank.
                </p>

                <datalist id="ingredient-names">
                    <?php foreach ($ingredientNames as $name): ?>
                        <option value="<?php echo escapeHtml($name); ?>"></option>
                    <?php endforeach; ?>
                </datalist>

                <div id="ingredient-rows">
                    <?php
                    foreach (
                        $data['ingredients'] ?: [['name' => '', 'quantity' => '']]
                        as $ingredient
                    ):
                    ?>
                        <div class="ingredient-row">
                            <label>
                                Quantity
                                <input
                                    name="ingredient_quantities[]"
                                    maxlength="100"
                                    value="<?php echo escapeHtml($ingredient['quantity']); ?>"
                                >
                            </label>

                            <label>
                                Ingredient
                                <input
                                    name="ingredient_names[]"
                                    list="ingredient-names"
                                    maxlength="100"
                                    value="<?php echo escapeHtml($ingredient['name']); ?>"
                                >
                            </label>

                            <button type="button" data-remove-row>
                                Remove ingredient
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button type="button" id="add-ingredient">
                    Add ingredient
                </button>
            </fieldset>

            <fieldset>
                <legend>Steps — shown in the order entered</legend>

                <div id="step-rows">
                    <?php foreach ($data['steps'] ?: [''] as $index => $instruction): ?>
                        <div class="step-row">
                            <label for="step-<?php echo (int)$index; ?>">
                                Instruction
                            </label>

                            <textarea
                                id="step-<?php echo (int)$index; ?>"
                                name="steps[]"
                                rows="3"
                            ><?php echo escapeHtml($instruction); ?></textarea>

                            <button type="button" data-remove-row>
                                Remove step
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <button type="button" id="add-step">
                    Add step
                </button>
            </fieldset>

            <label for="notes">Notes (optional)</label>
            <textarea
                id="notes"
                name="notes"
                rows="4"
            ><?php echo escapeHtml($data['notes']); ?></textarea>

            <button type="submit">
                <?php echo $editing ? 'Save changes' : 'Save recipe'; ?>
            </button>

            <a href="my-recipes.php">Cancel</a>
        </form>

        <script src="js/recipe-form.js"></script>
    <?php endif; ?>
</section>

<?php include __DIR__ . '/footer.php'; ?>