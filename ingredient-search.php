<?php
require 'includes/db.php';
require 'includes/recipes.php';

$allIngredients = getAllIngredients($pdo);

// ingredients[] comes back as a list of the checked ids
$selectedIds = $_GET['ingredients'] ?? [];
if (!is_array($selectedIds)) {
    $selectedIds = [];
}

// intval turns anything that isn't a number into 0, then we drop the 0s and duplicates
$selectedIds = array_values(array_unique(array_filter(array_map('intval', $selectedIds))));

$recipes = [];
if (!empty($selectedIds)) {
    $recipes = findRecipesByIngredients($pdo, $selectedIds);
}

include 'includes/header.php'; ?>

<h2>Ingredient Search</h2>
<p>Check the ingredients you have and we'll show what you can make, best matches first.</p>

<form class="ingredient-form" method="get">
    <fieldset>
        <legend>Your ingredients</legend>
        <div class="ingredient-list">
            <?php foreach ($allIngredients as $ingredient): ?>
                <label>
                    <input type="checkbox" name="ingredients[]" value="<?php echo (int) $ingredient['ingredient_id']; ?>"
                        <?php if (in_array((int) $ingredient['ingredient_id'], $selectedIds)) echo 'checked'; ?>>
                    <?php echo htmlspecialchars($ingredient['name'], ENT_QUOTES, 'UTF-8'); ?>
                </label>
            <?php endforeach; ?>
        </div>
    </fieldset>
    <button type="submit">Find recipes</button>
</form>

<?php if (!empty($selectedIds)): ?>
    <?php if (empty($recipes)): ?>
        <p>No recipes use those ingredients yet.</p>
    <?php else: ?>
        <div class="recipe-grid">
            <?php foreach ($recipes as $recipe): ?>
                <div class="recipe-card">
                    <h3>
                        <a href="recipe.php?id=<?php echo (int) $recipe['recipe_id']; ?>">
                            <?php echo htmlspecialchars($recipe['title'], ENT_QUOTES, 'UTF-8'); ?>
                        </a>
                    </h3>
                    <p>You have <?php echo (int) $recipe['matched']; ?> of <?php echo (int) $recipe['total_ingredients']; ?> ingredients</p>
                    <?php if ($recipe['missing']): ?>
                        <p class="missing">Missing: <?php echo htmlspecialchars($recipe['missing'], ENT_QUOTES, 'UTF-8'); ?></p>
                    <?php else: ?>
                        <p class="have-all">You have everything!</p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>