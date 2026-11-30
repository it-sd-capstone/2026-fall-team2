let nextStepId = document.querySelectorAll('#step-rows textarea').length;

function addRecipeRow(containerId) {
    const container = document.getElementById(containerId);
    const newRow = container.firstElementChild.cloneNode(true);

    newRow.querySelectorAll('input, textarea').forEach(function (field) {
        field.value = '';
    });

    if (containerId === 'step-rows') {
        const textarea = newRow.querySelector('textarea');
        const label = newRow.querySelector('label');

        textarea.id = 'step-' + nextStepId;
        label.htmlFor = textarea.id;
        nextStepId++;
    }

    container.appendChild(newRow);
    newRow.querySelector('input, textarea').focus();
}

document.getElementById('add-ingredient').addEventListener('click', function () {
    addRecipeRow('ingredient-rows');
});

document.getElementById('add-step').addEventListener('click', function () {
    addRecipeRow('step-rows');
});

document.querySelector('.entry-form').addEventListener('click', function (event) {
    const button = event.target.closest('button[data-remove-row]');

    if (!button) {
        return;
    }

    const row = button.parentElement;
    const container = row.parentElement;

    if (container.children.length > 1) {
        row.remove();
    } else {
        row.querySelectorAll('input, textarea').forEach(function (field) {
            field.value = '';
        });
    }
});