<?php
// Time and step filters for pages that list recipes.
// The page sets $filters, $sort and $category before including this.
$filterOptions = [
    'max_prep'  => ['label' => 'Prep time',  'unit' => 'min',   'values' => [5, 10, 15, 30]],
    'max_bake'  => ['label' => 'Bake time',  'unit' => 'min',   'values' => [15, 30, 60]],
    'max_total' => ['label' => 'Total time', 'unit' => 'min',   'values' => [15, 30, 45, 60]],
    'max_steps' => ['label' => 'Steps',      'unit' => 'steps', 'values' => [2, 3, 5]]
];
?>
<form class="filter-form" method="get">
    <?php // Keep the category and sort when filters are applied ?>
    <?php if (!empty($category)): ?>
        <input type="hidden" name="category" value="<?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>">
    <?php endif; ?>
    <input type="hidden" name="sort" value="<?php echo htmlspecialchars($sort, ENT_QUOTES, 'UTF-8'); ?>">

    <?php foreach ($filterOptions as $name => $option): ?>
        <?php // Wrapping the select in its label ties them together for screen readers ?>
        <label>
            <?php echo $option['label']; ?>
            <select name="<?php echo $name; ?>">
                <option value="0">Any</option>
                <?php foreach ($option['values'] as $value): ?>
                    <option value="<?php echo $value; ?>" <?php if ($filters[$name] === $value) echo 'selected'; ?>>
                        Up to <?php echo $value . ' ' . $option['unit']; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
    <?php endforeach; ?>

    <button type="submit">Apply filters</button>
    <a href="index.php<?php echo !empty($category) ? '?category=' . urlencode($category) : ''; ?>">Clear</a>
</form>