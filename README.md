# MacroChef - Smart Recipe Nutrition and Cost Analyzer

- **Course:** WWW Development Technologies 2026 (Practical Work II)
- **Team:** NutriLab (Individual project, approved by professor)
- **Author:** Pablo Sanchez (pablo@student.vu.lt)

## 1. Purpose
MacroChef is a web application with a database. Users can create recipes by choosing real supermarket ingredients from a catalog and writing the grams. The system calculates calories, protein, carbs, fat, total price, price per serving, and shows a print-friendly nutrition label.

## 2. Tech Stack & Requirements
- **Local Server:** XAMPP (Apache, MariaDB/MySQL, PHP 8)
- **Backend:** PHP 8 with PDO
- **Database:** MySQL / MariaDB
- **Frontend:** HTML5, CSS3, Bootstrap 5.3.3 (CDN), Vanilla JavaScript

## 3. Local Installation & Setup
1. Install **XAMPP** and start **Apache** and **MySQL**.
2. Copy or unzip the project folder into `C:\xampp\htdocs\macrochef-pw2` (or any folder name inside `htdocs`).
3. Open `http://localhost/phpmyadmin` in your browser.
4. Open the **SQL** tab, paste the contents of `database/schema.sql`, and click **Go** to create `macrochef_db` and the 5 tables.
5. Open the **SQL** tab again, paste the contents of `database/seed.sql`, and click **Go** to insert the test users, categories, supermarket ingredients, and sample recipes.
6. Check `src/db.php` if your MySQL username/password is different from default XAMPP (`127.0.0.1`, user `root`, empty password).
7. Open `http://localhost/macrochef-pw2/public/` in your browser.

## 4. Demo Accounts
All test accounts use the password: **`MacroChef2026`**
- **Admin:** `admin` (`admin@macrochef.local`) — Can manage the Master Ingredient Catalog.
- **Student:** `pablo_student` (`pablo@student.vu.lt`) — Shows the simulated Student Plan (-50% discount: 4.99 EUR/month).
- **Fitness / Normal User:** `alex_fit` (`alex@fitness.local`) — Standard Plan (9.99 EUR/month).

## 5. Main Features & Permissions
- **Public (Guests):** View and search recipes by text/ingredient/supermarket, category, and max prep time; view nutrition labels; print recipe sheets; set daily calorie goal cookie (`settings.php`).
- **Logged-in Users & Students:** Create new recipes with dynamic ingredient rows (`recipe_form.php`), manage own recipes (`my_recipes.php`), edit/delete only their own recipes.
- **Admin:** Full CRUD on the Master Ingredient Catalog (`admin_ingredients.php`) and can edit/delete any recipe.

## 6. Testing & Known Limitations
- **Testing:** Manual test matrix, browser checks, W3C validation, and security tests are documented in `tests/test_matrix.md`.
- **Known Limitations:**
  - The Student vs Fitness membership plan price is simulated for demonstration (no real online payments).
  - Categories are preloaded via `database/seed.sql` and do not have a separate admin edit page in the UI.
  - Recipes do not support custom image file uploads yet.

## 7. Third-Party Resources & AI Declaration
- **CSS Framework:** Bootstrap 5.3.3 (via jsDelivr CDN), customized in `public/css/styles.css`.
- **Documentation & Course Materials:** Course Labs 7 & 8, PHP Manual (PDO, password_hash, sessions), MDN Web Docs.
- **AI Assistance Declaration:** An AI assistant was used as a step-by-step coding tutor to help learn PHP syntax, structure queries, and organize the documentation. All code, tests, and database structures were reviewed, tested, and verified by the author.