const room = document.getElementById('channel_id');
const bookings = document.getElementById('bookings');

if (room && bookings) {
    const items = Array.from(bookings.children);
    const roomLabel = document.getElementById('bookings-room');
    const empty = document.getElementById('bookings-empty');
    const allRooms = roomLabel.textContent;

    /** Lists only the bookings of the chosen room, or every booking while no room is chosen. */
    function showBookings() {
        items.forEach((item) => {
            item.hidden = Boolean(room.value) && !item.dataset.rooms.split(' ').includes(room.value);
        });

        const isEmpty = items.every((item) => item.hidden);
        roomLabel.textContent = room.value ? room.selectedOptions[0].textContent : allRooms;
        empty.classList.toggle('hidden', !isEmpty);
    }

    room.addEventListener('change', showBookings);
    showBookings();
}

/** At least one option is needed, and an exclusive option ("Tidak ada") cannot be combined with the others. */
document.querySelectorAll('[data-choices]').forEach((group) => {
    const choices = Array.from(group.querySelectorAll('input[type="checkbox"]'));

    function requireChoice() {
        const isMissing = !choices.some((choice) => choice.checked);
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
