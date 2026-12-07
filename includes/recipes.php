<?php

// Turns the sort choice from the URL into a safe ORDER BY.
// Only these sorts are allowed. Anything else falls back to the default.
function getOrderBy(string $sort, string $default = 'title'): string
{
    $sortOptions = [
        'newest'     => 'created_at DESC, recipe_id DESC',
        'oldest'     => 'created_at ASC, recipe_id ASC',
        'title'      => 'title ASC',
        'title_desc' => 'title DESC',
        'steps'      => 'step_count ASC, title ASC',
        'steps_desc' => 'step_count DESC, title ASC'
    ];

    return $sortOptions[$sort] ?? $sortOptions[$default];
}

// Builds the WHERE conditions for the time and step filters.
// Only the filters the user picked get added. 0 means "Any".
function buildFilterConditions(array $filters): array
{
    $conditions = [];
    $params = [];

    if (($filters['max_prep'] ?? 0) > 0) {
        $conditions[] = 'prep_time <= :max_prep';
        $params['max_prep'] = $filters['max_prep'];
    }
    if (($filters['max_bake'] ?? 0) > 0) {
        $conditions[] = 'bake_time <= :max_bake';
        $params['max_bake'] = $filters['max_bake'];
    }
    if (($filters['max_total'] ?? 0) > 0) {
        $conditions[] = 'prep_time + bake_time <= :max_total';
        $params['max_total'] = $filters['max_total'];
    }
    if (($filters['max_steps'] ?? 0) > 0) {
        $conditions[] = '(SELECT COUNT(*) FROM steps WHERE steps.recipe_id = recipes.recipe_id) <= :max_steps';
        $params['max_steps'] = $filters['max_steps'];
    }

    return [$conditions, $params];
}

// Every recipe for the home page, sorted and filtered by the user's choices
function getRecipeCards(PDO $pdo, string $sort = 'newest', array $filters = []): array
{
    $orderBy = getOrderBy($sort, 'newest');
    [$conditions, $params] = buildFilterConditions($filters);

    // Only add WHERE if at least one filter was picked
    $where = $conditions ? 'WHERE ' . implode(' AND ', $conditions) : '';

    $stmt = $pdo->prepare(
        "SELECT recipe_id, title, prep_time, bake_time,
            (SELECT COUNT(*) FROM steps WHERE steps.recipe_id = recipes.recipe_id) AS step_count
        FROM recipes
        $where
        ORDER BY $orderBy"
    );
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Recipes in one category, like Breakfast, with any filters applied.
// Uses EXISTS instead of JOIN because recipe_id is in more than one of these tables,
// and sorting by it with a JOIN made MySQL unsure which one to use.
function getRecipesByCategory(PDO $pdo, string $category, string $sort = 'newest', array $filters = []): array
{
    $orderBy = getOrderBy($sort, 'newest');
    [$conditions, $params] = buildFilterConditions($filters);

    // The category is just one more condition, added to the front
    array_unshift($conditions, "EXISTS (
        SELECT 1
        FROM recipe_categories rc
        JOIN categories c ON c.category_id = rc.category_id
        WHERE rc.recipe_id = recipes.recipe_id
            AND c.category_name = :category
    )");
    $params['category'] = $category;

    $where = 'WHERE ' . implode(' AND ', $conditions);

    $stmt = $pdo->prepare(
        "SELECT recipe_id, title, prep_time, bake_time,
            (SELECT COUNT(*) FROM steps WHERE steps.recipe_id = recipes.recipe_id) AS step_count
        FROM recipes
        $where
        ORDER BY $orderBy"
    );
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Every category name, for the sidebar dropdown
function getCategories(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT category_name FROM categories ORDER BY category_name");
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Finds recipes where every search word matches the title, notes, steps or ingredients
function searchRecipes(PDO $pdo, string $search, string $sort = 'title'): array
{
    $orderBy = getOrderBy($sort, 'title');

    // Split the search into words so "banana oats" can match "Banana Overnight Oats".
    // preg_split cuts on a pattern instead of exact text.
    // '/\s+/' means one or more spaces, tabs or new lines in a row,
    // so "banana   oats" becomes ["banana", "oats"] with no empty words.
    $searchWords = preg_split('/\s+/', trim($search));

    $conditions = [];
    $params = [];

    foreach ($searchWords as $n => $word) {
        // Each word gets its own numbered placeholders, like :title0 and :title1
        $conditions[] = "(title LIKE :title$n
            OR notes LIKE :notes$n
            OR EXISTS (
                SELECT 1
                FROM steps
                WHERE steps.recipe_id = recipes.recipe_id
                    AND steps.instruction LIKE :step$n
            )
            OR EXISTS (
                SELECT 1
                FROM recipe_ingredients ri
                JOIN ingredients i ON ri.ingredient_id = i.ingredient_id
                WHERE ri.recipe_id = recipes.recipe_id
                    AND i.name LIKE :ingredient$n
            ))";

        $like = '%' . $word . '%';
        $params["title$n"] = $like;
        $params["notes$n"] = $like;
        $params["step$n"] = $like;
        $params["ingredient$n"] = $like;
    }

    // implode glues each word's condition together with AND,
    // so every word has to match somewhere in the recipe
    $where = implode(' AND ', $conditions);

    $stmt = $pdo->prepare(
        "SELECT recipe_id, title, prep_time, bake_time,
            (SELECT COUNT(*) FROM steps WHERE steps.recipe_id = recipes.recipe_id) AS step_count
        FROM recipes
        WHERE $where
        ORDER BY $orderBy"
    );
    $stmt->execute($params);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Builds a list of every real word on the site (titles, notes, steps and ingredient names)
// so we have something to compare a misspelled search against
function getSearchWords(PDO $pdo): array
{
    // UNION stacks all the text into one list.
    // Steps and notes needed to be included so cooking words like "dice" and "roast" can be suggested.
    $stmt = $pdo->query(
        "SELECT title AS text FROM recipes
        UNION
        SELECT notes FROM recipes WHERE notes IS NOT NULL
        UNION
        SELECT instruction FROM steps
        UNION
        SELECT name FROM ingredients"
    );

    $words = [];

    // FETCH_COLUMN gives us a simple list of text instead of rows
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $text) {
        // Split on anything that isn't a letter, so "cucumber." becomes "cucumber".
        // PREG_SPLIT_NO_EMPTY drops the empty pieces left between punctuation.
        foreach (preg_split('/[^a-z]+/', strtolower($text), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            // Skip tiny words like "a" and "to" so they don't get suggested
            if (strlen($word) >= 3) {
                $words[] = $word;
            }
        }
    }

    // Remove duplicates like "banana" showing up in two titles
    return array_unique($words);
}

// Finds the real word closest to what the user typed.
// Returns null if nothing is close enough to be a typo.
function suggestWord(string $search, array $words): ?string
{
    $search = strtolower($search);
    $closestWord = null;

    // Only accept words that are 2 or fewer letter changes away
    $fewestChanges = 3;

    foreach ($words as $word) {
        // levenshtein counts how many letter changes turn one word into the other.
        // "bananna" to "banana" = 1
        $letterChanges = levenshtein($search, $word);

        // Keep this word if it's closer than the best one so far
        if ($letterChanges < $fewestChanges) {
            $fewestChanges = $letterChanges;
            $closestWord = $word;
        }
    }

    return $closestWord;
}

// Fixes each misspelled word in a search, like "bananna oats" to "banana oats".
// Returns the fixed search, or null if nothing needed fixing.
function suggestSearch(string $search, array $words): ?string
{
    $searchWords = preg_split('/\s+/', strtolower(trim($search)));
    $changed = false;

    foreach ($searchWords as $n => $searchWord) {
        // Skip words that are already real words on the site
        if (in_array($searchWord, $words)) {
            continue;
        }

        $closestWord = suggestWord($searchWord, $words);
        if ($closestWord !== null) {
            $searchWords[$n] = $closestWord;
            $changed = true;
        }
    }

    // Only return a suggestion if at least one word changed.
    // implode glues the fixed words back into one search, like "banana oats".
    return $changed ? implode(' ', $searchWords) : null;
}

// Every ingredient, for the bubble list
function getAllIngredients(PDO $pdo): array
{
    $stmt = $pdo->query("SELECT ingredient_id, name FROM ingredients ORDER BY name");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Finds recipes that use any of the chosen ingredients.
// Most matches first. Ties go to the recipe with fewer total ingredients, so fewer missing.
function findRecipesByIngredients(PDO $pdo, array $ingredientIds): array
{
    // One ? for each chosen ingredient, like "?, ?, ?"
    $placeholders = implode(', ', array_fill(0, count($ingredientIds), '?'));

    $stmt = $pdo->prepare(
        "SELECT r.recipe_id, r.title,
            COUNT(*) AS total_ingredients,
            SUM(ri.ingredient_id IN ($placeholders)) AS matched,
            GROUP_CONCAT(
                CASE WHEN ri.ingredient_id NOT IN ($placeholders) THEN i.name END
                ORDER BY i.name SEPARATOR ', '
            ) AS missing
        FROM recipes r
        JOIN recipe_ingredients ri ON ri.recipe_id = r.recipe_id
        JOIN ingredients i ON i.ingredient_id = ri.ingredient_id
        GROUP BY r.recipe_id, r.title
        HAVING matched > 0
        ORDER BY matched DESC, total_ingredients ASC, r.title ASC"
    );

    // The list is used twice in the query, once for matched and once for missing
    $stmt->execute(array_merge($ingredientIds, $ingredientIds));

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Detail queries are separate so multiple ingredients and steps stay distinct.
function getRecipeById(PDO $pdo, int $recipeId): ?array
{
    $statement = $pdo->prepare(
        'SELECT recipe_id, title, prep_time, bake_time, bake_temp, notes
         FROM recipes
         WHERE recipe_id = :recipe_id'
    );
    $statement->execute(['recipe_id' => $recipeId]);

    $recipe = $statement->fetch(PDO::FETCH_ASSOC);
    return $recipe === false ? null : $recipe;
}

function getRecipeIngredients(PDO $pdo, int $recipeId): array
{
    $statement = $pdo->prepare(
        'SELECT i.name, ri.quantity
         FROM recipe_ingredients ri
         JOIN ingredients i ON i.ingredient_id = ri.ingredient_id
         WHERE ri.recipe_id = :recipe_id
         ORDER BY i.name, i.ingredient_id'
    );
    $statement->execute(['recipe_id' => $recipeId]);

    return $statement->fetchAll(PDO::FETCH_ASSOC);
}

function getRecipeSteps(PDO $pdo, int $recipeId): array
{
    $statement = $pdo->prepare(
        'SELECT step_number, instruction
         FROM steps
         WHERE recipe_id = :recipe_id
         ORDER BY step_number, step_id'
    );
    $statement->execute(['recipe_id' => $recipeId]);

    return $statement->fetchAll(PDO::FETCH_ASSOC);
}