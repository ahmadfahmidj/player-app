/**
 * Groups of checkboxes marked with data-choices. An exclusive option ("Tidak ada") cannot be combined with the others,
 * and a group marked with data-choices="required" needs at least one option.
 */
document.querySelectorAll('[data-choices]').forEach((group) => {
    const choices = Array.from(group.querySelectorAll('input[type="checkbox"]'));

    function requireChoice() {
        const isMissing = group.dataset.choices === 'required' && !choices.some((choice) => choice.checked);
        choices[0].setCustomValidity(isMissing ? 'Pilih minimal satu.' : '');
    }

    group.addEventListener('change', ({ target }) => {
        if (target.checked) {
            choices
                .filter((choice) => choice !== target && ('exclusive' in target.dataset || 'exclusive' in choice.dataset))
                .forEach((choice) => {
                    choice.checked = false;
                });
        }

        requireChoice();
    });

    requireChoice();
});
