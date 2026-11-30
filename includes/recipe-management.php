<?php

function getOwnedRecipe(PDO $pdo, int $recipeId, int $userId): ?array
{
    $statement = $pdo->prepare(
        'SELECT recipe_id, title, prep_time, bake_time, bake_temp, notes
         FROM recipes
         WHERE recipe_id = :recipe_id AND user_id = :user_id'
    );

    $statement->execute([
        'recipe_id' => $recipeId,
        'user_id' => $userId,
    ]);

    $recipe = $statement->fetch(PDO::FETCH_ASSOC);

    return $recipe === false ? null : $recipe;
}

function validTextLength(string $text, int $maximum): bool
{
    $length = preg_match_all('/./us', $text);

    return $length !== false && $length <= $maximum;
}

function validateRecipeInput(array $input, array $availableCategories): array
{
    $data = [
        'title' => trim(inputText($input, 'title')),
        'prep_time' => trim(inputText($input, 'prep_time')),
        'bake_time' => trim(inputText($input, 'bake_time')),
        'bake_temp' => trim(inputText($input, 'bake_temp')),
        'notes' => trim(inputText($input, 'notes')),
        'categories' => [],
        'ingredients' => [],
        'steps' => [],
    ];

    $errors = [];

    if ($data['title'] === '' || !validTextLength($data['title'], 150)) {
        $errors[] = 'Enter a recipe title (up to 150 characters).';
    }

    foreach (['prep_time' => 'Prep time', 'bake_time' => 'Bake time'] as $field => $label) {
        if (filter_var(
            $data[$field],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 0, 'max_range' => 4294967295]]
        ) === false) {
            $errors[] = $label . ' must be a whole number of minutes, zero or greater.';
        }
    }

    if ($data['bake_temp'] !== '' && filter_var(
        $data['bake_temp'],
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1, 'max_range' => 2147483647]]
    ) === false) {
        $errors[] = 'Oven temperature must be a positive whole number, or left blank.';
    }

    if (strlen($data['notes']) > 65535) {
        $errors[] = 'Your recipe notes are too long. Please shorten and try again.';
    }

    $categoryInput = $input['categories'] ?? [];

    if (!is_array($categoryInput)) {
        $errors[] = 'Choose valid recipe categories.';
        $categoryInput = [];
    }

    $validCategories = array_column($availableCategories, 'category_id');

    foreach ($categoryInput as $id) {
        if (
            !is_string($id)
            || !ctype_digit($id)
            || !in_array((int)$id, $validCategories)
        ) {
            $errors[] = 'Choose valid recipe categories.';
            continue;
        }

        $data['categories'][] = (int)$id;
    }

    $data['categories'] = array_values(array_unique($data['categories']));

    if ($data['categories'] === []) {
        $errors[] = 'Choose at least one category.';
    }

    $names = $input['ingredient_names'] ?? [];
    $quantities = $input['ingredient_quantities'] ?? [];

    if (
        !is_array($names)
        || !is_array($quantities)
        || array_keys($names) !== array_keys($quantities)
    ) {
        $errors[] = 'Enter ingredient names and quantities in matching rows.';
        $names = [];
        $quantities = [];
    }

    foreach ($names as $index => $name) {
        if (!is_string($name) || !is_string($quantities[$index])) {
            $errors[] = 'Enter text for each ingredient and quantity.';
            continue;
        }

        $name = trim($name);
        $quantity = trim($quantities[$index]);

        if ($name === '' && $quantity === '') {
            continue;
        }

        $data['ingredients'][] = [
            'name' => $name,
            'quantity' => $quantity,
        ];

        if (
            $name === ''
            || $quantity === ''
            || !validTextLength($name, 100)
            || !validTextLength($quantity, 100)
        ) {
            $errors[] = 'Each ingredient needs a name and quantity.';
        }
    }

    if ($data['ingredients'] === []) {
        $errors[] = 'Add at least one ingredient with a quantity.';
    }

    $stepInput = $input['steps'] ?? [];

    if (!is_array($stepInput)) {
        $errors[] = 'Enter recipe steps as text.';
        $stepInput = [];
    }

    foreach ($stepInput as $instruction) {
        if (!is_string($instruction)) {
            $errors[] = 'Enter recipe steps as text.';
            continue;
        }

        $instruction = trim($instruction);

        if ($instruction !== '') {
            $data['steps'][] = $instruction;

            if (strlen($instruction) > 65535) {
                $errors[] = 'A recipe step is too long. Please shorten and try again.';
            }
        }
    }

    if ($data['steps'] === []) {
        $errors[] = 'Add at least one recipe step.';
    }

    return [$data, array_values(array_unique($errors))];
}

function saveOwnedRecipe(
    PDO $pdo,
    int $userId,
    ?int $recipeId,
    array $data
): int {
    $pdo->beginTransaction();

    try {
        $values = [
            'user_id' => $userId,
            'title' => $data['title'],
            'prep_time' => (int)$data['prep_time'],
            'bake_time' => (int)$data['bake_time'],
            'bake_temp' => $data['bake_temp'] === ''
                ? null
                : (int)$data['bake_temp'],
            'notes' => $data['notes'] === '' ? null : $data['notes'],
        ];

        if ($recipeId === null) {
            $statement = $pdo->prepare(
                'INSERT INTO recipes
                    (user_id, title, prep_time, bake_time, bake_temp, notes)
                 VALUES
                    (:user_id, :title, :prep_time, :bake_time, :bake_temp, :notes)'
            );

            $statement->execute($values);
            $recipeId = (int)$pdo->lastInsertId();
        } else {

            $statement = $pdo->prepare(
                'SELECT recipe_id
                 FROM recipes
                 WHERE recipe_id = :recipe_id AND user_id = :user_id
                 FOR UPDATE'
            );

            $statement->execute([
                'recipe_id' => $recipeId,
                'user_id' => $userId,
            ]);

            if ($statement->fetchColumn() === false) {
                throw new RuntimeException(
                    'This recipe is no longer available to edit.'
                );
            }

            $values['recipe_id'] = $recipeId;

            $statement = $pdo->prepare(
                'UPDATE recipes
                 SET title = :title,
                     prep_time = :prep_time,
                     bake_time = :bake_time,
                     bake_temp = :bake_temp,
                     notes = :notes
                 WHERE recipe_id = :recipe_id AND user_id = :user_id'
            );

            $statement->execute($values);

            foreach (['recipe_categories', 'recipe_ingredients', 'steps'] as $table) {
                $statement = $pdo->prepare(
                    "DELETE FROM $table WHERE recipe_id = :recipe_id"
                );

                $statement->execute(['recipe_id' => $recipeId]);
            }
        }

        $statement = $pdo->prepare(
            'INSERT INTO recipe_categories (recipe_id, category_id)
             VALUES (?, ?)'
        );

        foreach ($data['categories'] as $categoryId) {
            $statement->execute([$recipeId, $categoryId]);
        }

        $ingredientStatement = $pdo->prepare(
            'INSERT INTO ingredients (name)
             VALUES (?)
             ON DUPLICATE KEY UPDATE
                ingredient_id = LAST_INSERT_ID(ingredient_id)'
        );

        $linkStatement = $pdo->prepare(
            'INSERT INTO recipe_ingredients
                (recipe_id, ingredient_id, quantity)
             VALUES (?, ?, ?)'
        );

        $ingredientIds = [];

        foreach ($data['ingredients'] as $ingredient) {
            $ingredientStatement->execute([$ingredient['name']]);
            $ingredientId = (int)$pdo->lastInsertId();

            if (in_array($ingredientId, $ingredientIds, true)) {
                throw new InvalidArgumentException(
                    'Combine repeated ingredients into one row.'
                );
            }

            $ingredientIds[] = $ingredientId;

            $linkStatement->execute([
                $recipeId,
                $ingredientId,
                $ingredient['quantity'],
            ]);
        }

        $statement = $pdo->prepare(
            'INSERT INTO steps (recipe_id, step_number, instruction)
             VALUES (?, ?, ?)'
        );

        foreach ($data['steps'] as $index => $instruction) {
            $statement->execute([
                $recipeId,
                $index + 1,
                $instruction,
            ]);
        }

        $pdo->commit();

        return $recipeId;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $error;
    }
}