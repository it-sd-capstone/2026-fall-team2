<?php
require 'includes/db.php';
require 'includes/recipes.php';

$category = trim($_GET['category'] ?? '');
$sort = $_GET['sort'] ?? 'newest';

// (int) makes sure only whole numbers get through, 0 means "Any".
$filters = [
    'max_prep'  => (int) ($_GET['max_prep'] ?? 0),
    'max_bake'  => (int) ($_GET['max_bake'] ?? 0),
    'max_total' => (int) ($_GET['max_total'] ?? 0),
    'max_steps' => (int) ($_GET['max_steps'] ?? 0)
];

if ($category !== '') {
    $recipes = getRecipesByCategory($pdo, $category, $sort, $filters);
} else {
    $recipes = getRecipeCards($pdo, $sort, $filters);
}

include 'includes/header.php'; ?>

<?php if ($category === ''): ?>
    <section class="hero">
        <h2>Find your next favorite meal</h2>
        <p>Discover delicious recipes for every meal!</p>
    </section>
<?php endif; ?>

<div class="results-header">
    <h2>
        <?php if ($category !== ''): ?>
            <?php echo htmlspecialchars(ucfirst($category), ENT_QUOTES, 'UTF-8'); ?> Recipes
        <?php else: ?>
            All Recipes
        <?php endif; ?>
    </h2>
    <?php include 'includes/sort-form.php'; ?>
</div>

<?php include 'includes/filter-form.php'; ?>

<?php if (empty($recipes)): ?>
    <p>No recipes match. Try a different category or fewer filters.</p>
<?php else: ?>
    <div class="recipe-grid">
        <?php foreach ($recipes as $recipe): ?>
            <?php include 'includes/recipe-card.php'; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>