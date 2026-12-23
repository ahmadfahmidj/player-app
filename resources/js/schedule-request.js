import './choices';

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
