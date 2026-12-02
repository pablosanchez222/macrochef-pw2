document.querySelectorAll('.js-confirm-delete').forEach((form) => {
    form.addEventListener('submit', (event) => {
        const itemName = form.dataset.item || 'this item';
        if (!confirm(`Are you sure you want to delete "${itemName}"?`)) {
            event.preventDefault();
        }
    });
});

const printBtn = document.querySelector('#print-recipe-btn');
if (printBtn) {
    printBtn.addEventListener('click', () => {
        window.print();
    });
}

const ingredientsContainer = document.querySelector('#ingredients-container');
const addIngredientBtn = document.querySelector('#add-ingredient-btn');
const rowTemplate = document.querySelector('#ingredient-row-template');

if (ingredientsContainer && addIngredientBtn && rowTemplate) {
    addIngredientBtn.addEventListener('click', () => {
        const clone = rowTemplate.content.cloneNode(true);
        ingredientsContainer.appendChild(clone);
    });

    ingredientsContainer.addEventListener('click', (event) => {
        const removeBtn = event.target.closest('.js-remove-row');
        if (!removeBtn) return;

        const rows = ingredientsContainer.querySelectorAll('.ingredient-row');
        if (rows.length <= 1) {
            alert('A recipe must have at least one ingredient.');
            return;
        }
        removeBtn.closest('.ingredient-row').remove();
    });
}