# MacroChef - Tests

## 1. Browsers and Basic Checks
- Chrome (version: 158.0.8127.108 ): Works ok.
- Microsoft Edge (version: 158.0.4370.61 ): Works ok.
- Mobile view (375px width) and 200% zoom: Looks good, no horizontal page scroll. Menu hides into button and tables scroll inside their box.
- Keyboard only (Tab key): Can reach all buttons and links, orange focus border is visible.
- Browser Console & Network (F12): No red errors or 404 files on normal pages.
- W3C HTML & CSS Validator: 0 errors in styles.css, HTML checked in validator.w3.org.

## 2. Normal Use Tests
| What I tested | Steps | Expected | Result |
|---------------|-------|----------|--------|
| Register | Register a new student account | Creates user in DB and goes to login | OK - works |
| Login | Log in with pablo_student / MacroChef2026 | Logs in and shows "Student -50%" in menu | OK - works |
| Admin Ingredients | As admin, add, edit and delete a test ingredient | Saves changes and asks before deleting | OK - works |
| Create Recipe | Add a recipe with 2 ingredients (+ Add Ingredient button) | Saves recipe and opens recipe page | OK - works |
| Calculations | Open recipe 1 | Shows calories, macros, price, badges and nutrition label | OK - works |
| Search | Search "Lidl" + category "High Protein Lunch" + max 25 min | Shows matching recipe from the database | OK - works |
| Print View | Click "Print Recipe Sheet" on a recipe | Hides menu, footer and buttons in print preview | OK - works |
| Calorie Goal Cookie | Change daily goal to 3000 in Daily Goal page | Saves cookie (30 days) and updates % on recipes | OK - works |
| Logout | Click Logout | Closes session and goes back to login | OK - works |

## 3. Error and Security Tests
| What I tested | Steps | Expected | Result |
|---------------|-------|----------|--------|
| Short password | Try to register with 4 letters (also removing HTML limit in F12) | Rejects it and keeps typed username/email | OK - rejected |
| SQL Injection | Type `' OR '1'='1` in Login and Search bar | Does not log in and does not break search | OK - safe |
| XSS script | Write `<script>alert(1)</script>` in search or recipe title | Prints text normally, no alert popup | OK - safe |
| Bad CSRF token | Change hidden `csrf_token` in F12 and submit form | Blocks request with 403 error | OK - blocked |
| Normal user in Admin page | Log in as pablo_student and open `admin_ingredients.php` | Blocks access with 403 error | OK - blocked |
| Edit other user recipe | Log in as pablo_student and open `recipe_form.php?id=3` | Blocks access (403 Permission Denied) | OK - blocked |
| Delete used ingredient | As admin, try to delete Chicken Breast (Lidl) | Blocks delete (RESTRICT) and shows red message | OK - blocked safely |
| Missing recipe | Open `recipe.php?id=999` | Shows 404 Recipe not found page | OK - works |