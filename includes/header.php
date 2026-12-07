<?php require_once __DIR__ . '/auth.php'; ?>

<?php
// The sidebar needs the database to list categories.
// require_once skips these if the page already loaded them.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/recipes.php';

// Named sidebarCategories so it doesn't overwrite a page's own $categories
$sidebarCategories = getCategories($pdo);

// Keep the list open when you're already on a category page
$currentCategory = strtolower($_GET['category'] ?? '');
$categoryOpen = $currentCategory !== '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>What's Cookin'</title>
    <link rel="stylesheet" href="css/style.css">
        <link rel="icon" href="images/favicon.png" type="image/png">
</head>
<body>
    <header>
                <h1>
            <a href="index.php">
                <?php // alt is empty because the title text already says the name, so screen readers don't say it twice ?>
                <img src="images/favicon.png" alt="" class="logo">
                What's Cookin'
            </a>
        </h1>
        <div class="header-right">
            <form class="search-form" action="search.php" method="get">
                <input type="search" name="query" placeholder="Search recipes" aria-label="Search recipes">
                <button type="submit">Search</button>
            </form>
            <?php if (currentUserId() !== null): ?>
                <span>
                    Hi, <?php echo escapeHtml($_SESSION['username']); ?>
                </span>
                <form action="logout.php" method="post">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?php echo escapeHtml(csrfToken()); ?>"
                    >
                    <button type="submit" aria-label="Log out">Log out</button>
                </form>
            <?php else: ?>
                <a href="login.php">Log In</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </div>
    </header>
    <button id="sidebar-toggle" aria-label="Show or hide the sidebar" aria-controls="sidebar">☰</button>
    <nav id="sidebar" class="sidebar">
        <h2>Categories</h2>
                <ul>
            <li class="category-menu">
                <a href="index.php">All Recipes</a>
                <?php // aria-expanded tells screen readers if the list is open or closed ?>
                <button
                    type="button"
                    id="category-toggle"
                    class="category-toggle"
                    aria-expanded="<?php echo $categoryOpen ? 'true' : 'false'; ?>"
                    aria-controls="category-list"
                    aria-label="Show categories"
                >▾</button>

                <ul id="category-list" class="category-list" <?php if (!$categoryOpen) echo 'hidden'; ?>>
                    <?php foreach ($sidebarCategories as $name): ?>
                        <li>
                            <a href="index.php?category=<?php echo urlencode(strtolower($name)); ?>"
                                <?php if (strtolower($name) === $currentCategory) echo 'aria-current="page"'; ?>>
                                <?php echo escapeHtml($name); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </li>
        </ul>
        <ul>
            <li><a href="ingredient-search.php">Ingredient Search</a></li>
            <li><a href="add-recipe.php">Add Recipe</a></li>
            <li><a href="favorites.php">My Favorites</a></li>
            <li><a href="my-recipes.php">My Recipes</a></li>
        </ul>
    </nav>
    <main>