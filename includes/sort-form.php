<?php
// Shared sort dropdown for every page that lists recipes.
// Before including this file, the page must set $sort
// ('newest', 'oldest', 'title', 'title_desc', 'steps' or 'steps_desc').
// It also uses $search, $category and $filters if the page has them.
?>

<?php // No action, so the form sends the choice back to whatever page it's on ?>
<form class="sort-form" method="get">

    <?php
    // A GET form drops the old URL values when it submits.
    // These hidden inputs carry the search word or category along
    // so sorting doesn't lose them. They only show up when the page has one.
    ?>
    <?php if (!empty($search)): ?>
        <input type="hidden" name="query" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <?php if (!empty($category)): ?>
        <input type="hidden" name="category" value="<?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>

    <?php // Keep any picked filters when the sort changes ?>
    <?php foreach (($filters ?? []) as $name => $value): ?>
        <?php if ($value > 0): ?>
            <input type="hidden" name="<?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>" value="<?php echo (int) $value; ?>">
        <?php endif; ?>
    <?php endforeach; ?>

    <?php // for="sort" ties the label to the dropdown so screen readers announce it ?>
    <label for="sort">Sort by</label>

    <?php // onchange submits the form as soon as a new option is picked ?>
    <select name="sort" id="sort" onchange="this.form.submit()">
        <?php
        // Values must match the keys in getOrderBy() in includes/recipes.php.
        // "selected" keeps the current sort showing after the page reloads.
        ?>
        <option value="newest" <?php if ($sort === 'newest') echo 'selected'; ?>>Newest</option>
        <option value="oldest" <?php if ($sort === 'oldest') echo 'selected'; ?>>Oldest</option>
        <option value="title" <?php if ($sort === 'title') echo 'selected'; ?>>Title (A-Z)</option>
        <option value="title_desc" <?php if ($sort === 'title_desc') echo 'selected'; ?>>Title (Z-A)</option>
        <option value="steps" <?php if ($sort === 'steps') echo 'selected'; ?>>Fewest steps</option>
        <option value="steps_desc" <?php if ($sort === 'steps_desc') echo 'selected'; ?>>Most steps</option>
    </select>
</form>