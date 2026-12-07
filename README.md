# What's Cookin'

What's Cookin' is a community recipe-sharing website built with HTML,
CSS, JavaScript, PHP, and MySQL/MariaDB. Visitors can browse recipes,
search by keywords or available ingredients, filter results, and sort
recipes. Registered users can add, edit, and delete their own recipes
and save favorites.

Live website: https://whatscookin.gt.tc/

## Installation

1. Install XAMPP, which includes Apache, PHP, and MariaDB/MySQL-compatible
database services.
2. Start Apache and MySQL from the XAMPP Control Panel.
3. Clone the repository from GitHub into C:\xampp\htdocs.
4. Open phpMyAdmin at http://localhost/phpmyadmin/.
5. On a fresh local database, import database/schema.sql and then database/sample-data.sql once in phpMyAdmin to create and populate whatscookin.
6. Optionally import database/lunch-recipes.sql afterward to add the two sample lunch recipes. Select the whatscookin database before importing this file.
7. Default XAMPP settings work without a configuration file. For other settings, create tests/config.php with the correct database values. For
a local server on port 3307, use DB_HOST=127.0.0.1,
DB_NAME=whatscookin, DB_USER=root, an empty DB_PASSWORD, and
DB_PORT=3307 as PHP variables prefixed with $. The live site
also reads its settings from tests/config.php.
8. Open http://localhost/2026-fall-team2/ in a web browser.

## Testing

The technology stack was validated using manual tests. 

PHP Validation: A PHP test script was executed through Apache using XAMPP.
The browser successfully displayed a PHP test message and confirmed PHP
version 8.2.12.

MySQL Validation: A test database named whatscookin_test was created. A
sample table was used to insert and retrieve a Chocolate Chip Cookies recipe.

PHP/MySQL Integration: A PHP script connected to MySQL using PDO and
successfully retrieved the sample recipe.

These tests demonstrate that PHP and MySQL can communicate and support the
planned backend functionality.

### Running Validation Tests

1. Start Apache and MySQL in the XAMPP Control Panel.
2. Open phpMyAdmin at http://localhost/phpmyadmin/.
3. Run database/database-test.sql in phpMyAdmin to create the whatscookin_test
database and insert a sample recipe.
4. Open http://localhost/2026-fall-team2/tests/php-test.php to verify PHP
execution.
5. Open http://localhost/2026-fall-team2/tests/db-test.php to verify the
PHP/MySQL connection.

### Expected Results:

PHP displays a successful execution message and its version number.

MySQL creates a database and stores the sample recipe.

PHP connects to MySQL and retrieves the Chocolate Chip Cookies recipe.

The live site reads its settings from tests/config.php.

These tests confirm that the backend technologies can work together to
support the What's Cookin' application.

## Usage

Open https://whatscookin.gt.tc/ to use the hosted website.

Visitors can browse all recipes or choose a category under All
Recipes. The search box finds recipes using keywords.
Ingredient Search finds recipes using selected ingredients. Recipe
lists provide sorting options, and the home and category pages include
time and step filters.

Create an account and log in to submit recipes. Use My Recipes to edit
or delete recipes you own. Open a recipe and select Add to favorites
to save it, then use My Favorites to view saved recipes. Favorites are
separate for each account.

Recipe details include a Print recipe button. Print styles hide site
navigation and favorites controls.

For local development outside htdocs, open Git Bash in the project
folder and run:
---bash
  /c/xampp/php/php.exe -S 127.0.0.1:8000
---
Keep MySQL running in XAMPP and open http://127.0.0.1:8000/.
Keep the server terminal open while using the local website.

Private tests/config.php settings are not included in the repository
or release ZIP. Create that file for your own database when needed.

### Recipe detail page

Recipe card titles on Home/Browse, category pages, and search results link to
recipe.php?id=RECIPE_ID. The page displays prep and bake times in minutes,
oven temperature in Fahrenheit when present, ingredient quantities, ordered
steps, and notes when present.

To check locally with the sample data, open recipe.php?id=1, recipe.php?id=2,
and recipe.php?id=3. Recipe 1 should show a bake time of 0 minutes and no
oven temperature. Recipe 2 should show 425 degrees Fahrenheit and no notes.
Check that ingredients appear once and the steps follow their step numbers.

A missing, malformed, zero, or negative ID returns HTTP 400 with a message
and a link back to all recipes. An ID such as 99999 that is valid but absent
returns HTTP 404. Database text is escaped before it is displayed.

### Functional testing
Use two separate accounts to check that My Recipes and My Favorites
show only the current user's records. Verify that users cannot edit or
delete another user's recipes by changing the recipe ID in a URL.

Check registration, duplicate usernames, emails, login, logout, and
the temporary login lockout after five consecutive failed attempts.
Protected pages should redirect logged-out visitors to login.

Test adding, editing, and deleting recipes. Missing categories,
ingredients or quantities, and instructions should produce validation
messages without saving incomplete changes.

Check that favorites remain saved after refreshing, can be removed,
and appear only for the account that saved them. Confirm print preview
hides favorites controls and temperatures display without a space before °F.