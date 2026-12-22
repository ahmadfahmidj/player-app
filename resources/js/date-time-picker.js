const pad = (number) => String(number).padStart(2, '0');
const byId = (id) => (id ? document.getElementById(id) : null);

/** Accepts 8, 830, 0830, 8:30 and 08.30. Returns minutes since midnight, or null. */
function parseTime(text) {
    const match = text.trim().match(/^(\d{1,2})(?:[:.\s]?(\d{2}))?$/);

    if (!match || Number(match[1]) > 23 || Number(match[2] || 0) > 59) {
        return null;
    }

    return Number(match[1]) * 60 + Number(match[2] || 0);
}

const formatTime = (minutes) => `${pad(Math.floor(minutes / 60))}:${pad(minutes % 60)}`;

const toIso = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;

function fromIso(iso) {
    const [year, month, day] = iso.split('-').map(Number);

    return new Date(year, month - 1, day);
}

/** Turns dd/mm/yyyy into yyyy-mm-dd, or null when the date does not exist. */
function parseDate(text) {
    const match = text.trim().match(/^(\d{1,2})[/\s.-]?(\d{1,2})[/\s.-]?(\d{4})$/);

    if (!match) {
        return null;
    }

    const iso = `${match[3]}-${pad(match[2])}-${pad(match[1])}`;

    return toIso(fromIso(iso)) === iso ? iso : null;
}

const formatDate = (iso) => iso.split('-').reverse().join('/');

/** Adds the separator while typing at the end of a field, but never while deleting. */
function insertSeparator(event, pattern, separator) {
    const field = event.target;

    if (event.inputType === 'insertText' && field.selectionStart === field.value.length) {
        field.value = `${field.value}${pattern.test(field.value) ? separator : ''}`.replace(/([/:])\1+/g, '$1');
    }
}

const insertDateSeparator = (event) => insertSeparator(event, /^(\d{2}|\d{1,2}\/\d{2})$/, '/');

const calendar = byId('calendar-picker');
const clock = byId('clock-picker');

if (calendar && clock) {
    const messages = JSON.parse(calendar.dataset.messages);
    const dateFields = Array.from(document.querySelectorAll('[data-date-field]'));
    const timeFields = Array.from(document.querySelectorAll('[data-time-field]'));

    /** The earliest date a field accepts as yyyy-mm-dd, or an empty string when there is no limit. */
    function earliestDate(field) {
        const previous = byId(field.dataset.after);
        const limits = [field.dataset.min || '', (previous && parseDate(previous.value)) || ''];

        return limits.sort()[1];
    }

    /** The start time in minutes when it falls on the same day as this end time, otherwise null. */
    function startOnSameDay(field) {
        const start = byId(field.dataset.after);

        if (!start || parseDate(byId(start.dataset.date).value) !== parseDate(byId(field.dataset.date).value)) {
            return null;
        }

        return parseTime(start.value);
    }

    /** The chosen time has to be later than this many minutes since midnight. */
    function latestForbiddenTime(field) {
        const dateField = byId(field.dataset.date);
        const isToday = Boolean(dateField.dataset.min) && parseDate(dateField.value) === dateField.dataset.min;
        const now = new Date();
        const start = startOnSameDay(field);

        return Math.max(isToday ? now.getHours() * 60 + now.getMinutes() : -1, start === null ? -1 : start);
    }

    function dateError(field) {
        const date = parseDate(field.value);

        if (!field.value) {
            return '';
        }

        if (!date) {
            return messages.dateFormat;
        }

        if (field.dataset.min && date < field.dataset.min) {
            return messages.datePast;
        }

        return date < earliestDate(field) ? messages.dateOrder : '';
    }

    function timeError(field) {
        const time = parseTime(field.value);

        if (!field.value) {
            return '';
        }

        if (time === null) {
            return messages.timeFormat;
        }

        const start = startOnSameDay(field);

        return start !== null && time <= start ? messages.timeOrder : '';
    }

    function validate() {
        dateFields.forEach((field) => field.setCustomValidity(dateError(field)));
        timeFields.forEach((field) => field.setCustomValidity(timeError(field)));
    }

    function normalize() {
        dateFields.forEach((field) => {
            const date = parseDate(field.value);
            field.value = date ? formatDate(date) : field.value;
        });
        timeFields.forEach((field) => {
            const time = parseTime(field.value);
            field.value = time === null ? field.value : formatTime(time);
        });
        validate();
    }

    /** Most events end on the day they start, so the end date follows the start date until it is later. */
    function dateChanged(field) {
        const date = parseDate(field.value);

        dateFields
            .filter((other) => date && other.dataset.after === field.id)
            .filter((other) => !other.value || parseDate(other.value) < date)
            .forEach((other) => {
                other.value = formatDate(date);
            });
        validate();
    }

    function openDialog(dialog, field) {
        dialog.querySelector('[data-picker-title]').textContent = field.dataset.title;
        dialog.showModal();
    }

    [calendar, clock].forEach((dialog) => {
        dialog.querySelector('[data-picker-cancel]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => {
            if (event.target === dialog) {
                dialog.close();
            }
        });
    });

    const openCalendar = setUpCalendar();
    const openClock = setUpClock();

    function setUpField(field, open) {
        field.inputMode = 'none';
        field.addEventListener('click', () => open(field));
        field.addEventListener('blur', normalize);
        field.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                open(field);
            }
        });
        document.querySelector(`[data-picker-open="${field.id}"]`).addEventListener('click', () => open(field));
    }

    dateFields.forEach((field) => {
        setUpField(field, openCalendar);
        field.addEventListener('input', (event) => {
            insertDateSeparator(event);
            dateChanged(field);
        });
    });
    timeFields.forEach((field) => {
        setUpField(field, openClock);
        field.addEventListener('input', (event) => {
            insertSeparator(event, /^\d{2}$/, ':');
            validate();
        });
    });
    new Set([...dateFields, ...timeFields].map((field) => field.form)).forEach((form) => {
        form.addEventListener('submit', normalize);
    });
    validate();

    function setUpCalendar() {
        const locale = calendar.dataset.locale;
        const monthFormat = new Intl.DateTimeFormat(locale, { month: 'long', year: 'numeric' });
        const weekdayFormat = new Intl.DateTimeFormat(locale, { weekday: 'short' });
        const dayFormat = new Intl.DateTimeFormat(locale, { dateStyle: 'full' });
        const box = calendar.querySelector('[data-calendar-box]');
        const monthTitle = calendar.querySelector('[data-calendar-month]');
        const dayGrid = calendar.querySelector('[data-calendar-days]');
        const dayButtons = Array.from(dayGrid.children);
        const moveButtons = Array.from(calendar.querySelectorAll('[data-calendar-move]'));
        const todayButton = calendar.querySelector('[data-calendar-today]');
        const hint = calendar.querySelector('[data-picker-hint]');
        const submitButton = calendar.querySelector('[type="submit"]');
        let target = null;
        let earliest = '';
        let selected = '';
        let month = new Date();

        /** 1 January 2023 was a Sunday, the first column of the calendar. */
        calendar.querySelectorAll('[data-calendar-weekday]').forEach((label, index) => {
            label.textContent = weekdayFormat.format(new Date(2023, 0, 1 + index));
        });

        function render() {
            const year = month.getFullYear();
            const offset = month.getDay();
            const dayCount = new Date(year, month.getMonth() + 1, 0).getDate();
            const today = toIso(new Date());
            const isSelectedVisible = selected.slice(0, 7) === toIso(month).slice(0, 7);

            monthTitle.textContent = monthFormat.format(month);
            moveButtons[0].disabled = toIso(month) <= earliest;
            todayButton.disabled = today < earliest;
            todayButton.classList.toggle('invisible', today < earliest);

            dayButtons.forEach((button, index) => {
                const day = index - offset + 1;
                const isInMonth = day >= 1 && day <= dayCount;
                const date = new Date(year, month.getMonth(), day);
                const iso = toIso(date);

                button.classList.toggle('invisible', !isInMonth);
                button.dataset.date = isInMonth ? iso : '';
                button.textContent = isInMonth ? day : '';
                button.tabIndex = isInMonth && (isSelectedVisible ? iso === selected : day === 1) ? 0 : -1;
                button.setAttribute('aria-label', dayFormat.format(date));
                button.setAttribute('aria-pressed', String(iso === selected));
                button.setAttribute('aria-disabled', String(iso < earliest));
                button.toggleAttribute('data-selected', isInMonth && iso === selected);
                button.toggleAttribute('data-today', iso === today && iso !== selected);
                button.toggleAttribute('data-disabled', iso < earliest);
            });

            const isTooEarly = Boolean(selected) && selected < earliest;
            submitButton.disabled = !selected || isTooEarly;
            hint.textContent = isTooEarly ? messages.dateHint.replace(':date', formatDate(earliest)) : '';
        }

        function select(iso) {
            selected = iso;
            month = fromIso(`${iso.slice(0, 7)}-01`);
            box.value = formatDate(iso);
            render();
        }

        function apply() {
            target.value = formatDate(selected);
            dateChanged(target);
        }

        function pick(iso) {
            if (iso && iso >= earliest) {
                select(iso);
                apply();
                calendar.close();
            }
        }

        function focusSelected() {
            const button = dayButtons.find((candidate) => candidate.dataset.date === selected);

            if (button) {
                button.focus();
            }
        }

        moveButtons.forEach((button) => {
            button.addEventListener('click', () => {
                month = new Date(month.getFullYear(), month.getMonth() + Number(button.dataset.calendarMove), 1);
                render();
            });
        });
        todayButton.addEventListener('click', () => pick(toIso(new Date())));
        dayGrid.addEventListener('click', (event) => pick(event.target.dataset.date));
        dayGrid.addEventListener('keydown', (event) => {
            if (/^\d$/.test(event.key)) {
                box.value = '';
                box.focus();

                return;
            }

            const date = fromIso(event.target.dataset.date);
            const days = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[event.key];
            const months = { PageUp: -1, PageDown: 1 }[event.key];

            if (days) {
                date.setDate(date.getDate() + days);
            } else if (months) {
                const lastDay = new Date(date.getFullYear(), date.getMonth() + months + 1, 0);
                lastDay.setDate(Math.min(date.getDate(), lastDay.getDate()));
                date.setTime(lastDay.getTime());
            } else {
                return;
            }

            event.preventDefault();
            select(toIso(date) < earliest ? earliest : toIso(date));
            focusSelected();
        });

        box.addEventListener('focus', () => box.select());
        box.addEventListener('input', (event) => {
            insertDateSeparator(event);

            const date = parseDate(box.value);
            selected = date || '';
            month = date ? fromIso(`${date.slice(0, 7)}-01`) : month;
            render();

            if (!date && box.value.length === box.maxLength) {
                hint.textContent = messages.dateFormat;
            }
        });
        calendar.querySelector('form').addEventListener('submit', apply);

        return (field) => {
            const today = toIso(new Date());

            target = field;
            earliest = earliestDate(field);
            select(parseDate(field.value) || (today < earliest ? earliest : today));
            openDialog(calendar, field);
            focusSelected();
        };
    }

    function setUpClock() {
        const boxes = {
            hour: clock.querySelector('[data-clock-box="hour"]'),
            minute: clock.querySelector('[data-clock-box="minute"]'),
        };
        const faces = {
            hour: clock.querySelector('[data-clock-face="hour"]'),
            minute: clock.querySelector('[data-clock-face="minute"]'),
        };
        const dial = clock.querySelector('[data-clock-dial]');
        const hand = clock.querySelector('[data-clock-hand]');
        const hint = clock.querySelector('[data-picker-hint]');
        const keyboardButton = clock.querySelector('[data-clock-keyboard]');
        const submitButton = clock.querySelector('[type="submit"]');
        const time = { hour: 0, minute: 0 };
        let target = null;
        let limit = -1;
        let active = 'hour';
        let hasPicked = false;

        const isDisabled = (part, value) => (part === 'hour' ? value * 60 + 59 : time.hour * 60 + value) <= limit;

        /** The box being typed in is left alone, so its caret and half-typed value survive. */
        function render(typingIn = null) {
            Object.keys(boxes).forEach((part) => {
                if (part !== typingIn) {
                    boxes[part].value = pad(time[part]);
                }

                boxes[part].toggleAttribute('data-active', part === active);
                faces[part].hidden = part !== active;
            });

            faces[active].querySelectorAll('[data-value]').forEach((number) => {
                const value = Number(number.dataset.value);
                number.toggleAttribute('data-selected', value === time[active]);
                number.toggleAttribute('data-disabled', isDisabled(active, value));
            });

            const isInnerRing = active === 'hour' && (time.hour === 0 || time.hour > 12);
            hand.style.height = isInnerRing ? '27%' : '42%';
            hand.style.transform = `rotate(${active === 'hour' ? time.hour * 30 : time.minute * 6}deg)`;

            const isTooEarly = time.hour * 60 + time.minute <= limit;
            submitButton.disabled = isTooEarly;
            hint.textContent = isTooEarly ? messages.timeHint.replace(':time', formatTime(limit)) : '';
        }

        function activate(part) {
            boxes[part].focus();
            boxes[part].select();
        }

        function setKeyboardMode(isTyping) {
            dial.hidden = isTyping;
            keyboardButton.setAttribute('aria-pressed', String(isTyping));
            Object.values(boxes).forEach((box) => {
                box.inputMode = isTyping ? 'numeric' : 'none';
            });
        }

        function pickFromPointer(event) {
            const box = dial.getBoundingClientRect();
            const x = event.clientX - box.left - box.width / 2;
            const y = event.clientY - box.top - box.height / 2;
            const step = (Math.round((Math.atan2(x, -y) * 6) / Math.PI) + 12) % 12;
            let value = step * 5;

            if (active === 'hour') {
                const isInnerRing = Math.hypot(x, y) < box.width * 0.345;
                value = isInnerRing ? (step === 0 ? 0 : step + 12) : step || 12;
            }

            if (isDisabled(active, value)) {
                return false;
            }

            time[active] = value;
            render();

            return true;
        }

        dial.addEventListener('mousedown', (event) => event.preventDefault());
        dial.addEventListener('pointerdown', (event) => {
            dial.setPointerCapture(event.pointerId);
            hasPicked = pickFromPointer(event);
        });
        dial.addEventListener('pointermove', (event) => {
            if (dial.hasPointerCapture(event.pointerId)) {
                hasPicked = pickFromPointer(event) || hasPicked;
            }
        });
        dial.addEventListener('pointerup', () => {
            if (hasPicked && active === 'hour') {
                activate('minute');
            }
        });

        Object.entries(boxes).forEach(([part, box]) => {
            const size = part === 'hour' ? 24 : 60;

            box.addEventListener('focus', () => {
                active = part;
                render();
                box.select();
            });
            box.addEventListener('click', () => box.select());
            box.addEventListener('blur', () => render());
            box.addEventListener('input', () => {
                box.value = box.value.replace(/\D/g, '');

                if (box.value === '' || Number(box.value) >= size) {
                    return;
                }

                time[part] = Number(box.value);
                render(part);

                if (part === 'hour' && box.value.length === 2) {
                    activate('minute');
                }
            });
            box.addEventListener('keydown', (event) => {
                const change = { ArrowUp: 1, ArrowDown: -1 }[event.key];

                if (change) {
                    event.preventDefault();
                    time[part] = (time[part] + change + size) % size;
                    render();
                    box.select();
                }
            });
        });

        keyboardButton.addEventListener('click', () => {
            setKeyboardMode(!dial.hidden);
            activate(active);
        });
        clock.querySelector('form').addEventListener('submit', () => {
            target.value = formatTime(time.hour * 60 + time.minute);
            validate();
        });

        return (field) => {
            target = field;
            limit = latestForbiddenTime(field);

            const current = parseTime(field.value);
            const start = startOnSameDay(field);
            let suggestion = start === null ? 8 * 60 : start + 60;

            if (suggestion <= limit) {
                suggestion = (Math.floor(limit / 60) + 1) * 60;
            }

            const initial = current === null ? Math.min(suggestion, 23 * 60 + 55) : current;
            time.hour = Math.floor(initial / 60);
            time.minute = initial % 60;
            active = 'hour';

            setKeyboardMode(false);
            render();
            openDialog(clock, field);
            activate('hour');
        };
    }
}
