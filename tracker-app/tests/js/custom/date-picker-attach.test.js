// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const { calendars } = vi.hoisted(() => ({ calendars: [] }));

vi.mock('vanilla-calendar-pro', () => ({
    time: { name: 'time' },
    Calendar: class {
        constructor(input, options) {
            this.input = input;
            this.options = options;
            this.init = vi.fn();
            this.set = vi.fn();
            this.hide = vi.fn();
            this.destroy = vi.fn();
            calendars.push(this);
        }
    },
}));

import { attachDatePicker } from '../../../resources/js/custom/date-picker.js';

function pointer(coarse) {
    window.matchMedia = (query) => ({ matches: coarse && query === '(pointer: coarse)' });
}

function field(value = '') {
    const input = document.createElement('input');
    input.type = 'text';
    input.placeholder = 'YYYY-MM-DD';
    input.value = value;
    document.body.appendChild(input);

    return input;
}

/** What the calendar hands back when a date (and time) is picked. */
const picked = (date, selectedTime = '') => ({ context: { selectedDates: date ? [date] : [], selectedTime }, hide: vi.fn() });

beforeEach(() => {
    calendars.length = 0;
    document.body.innerHTML = '';
});

afterEach(() => {
    delete window.matchMedia;
});

describe('attachDatePicker on a touch device', () => {
    beforeEach(() => pointer(true));

    it('becomes a native date-time field holding the native format', () => {
        // the server's format; the browser drops "2030-06-01 1:00PM" the moment the type changes
        const input = field('2030-06-01 13:00:00');

        attachDatePicker(input, { withTime: true });

        expect(input.type).toBe('datetime-local');
        expect(input.value).toBe('2030-06-01T13:00');
        expect(input.dataset.picker).toBe('native');
        expect(input.hasAttribute('placeholder')).toBe(false);
        expect(calendars).toHaveLength(0);
    });

    it('becomes a native date field without a time', () => {
        const input = field('2030-06-01');

        attachDatePicker(input);

        expect(input.type).toBe('date');
        expect(input.value).toBe('2030-06-01');
    });

    it('reports each change', () => {
        const onChange = vi.fn();
        const input = field();
        attachDatePicker(input, { onChange });

        input.value = '2030-07-04';
        input.dispatchEvent(new Event('change'));

        expect(onChange).toHaveBeenCalledWith('2030-07-04');
    });

    it('re-reads the value when attached again instead of attaching twice', () => {
        const onChange = vi.fn();
        const input = field();
        const first = attachDatePicker(input, { withTime: true, onChange });

        input.type = 'text';
        input.value = '2030-06-01 9:30AM';
        const second = attachDatePicker(input, { withTime: true, onChange });
        input.type = 'datetime-local';
        input.dispatchEvent(new Event('change'));

        expect(second).toBe(first);
        expect(input.value).toBe('2030-06-01T09:30');
        expect(onChange).toHaveBeenCalledTimes(1);
    });

    it('stops reporting once destroyed', () => {
        const onChange = vi.fn();
        const input = field();
        attachDatePicker(input, { onChange }).destroy();

        input.dispatchEvent(new Event('change'));

        expect(onChange).not.toHaveBeenCalled();
        expect(input._trackerDatePicker).toBeUndefined();
    });
});

describe('attachDatePicker with a mouse', () => {
    beforeEach(() => pointer(false));

    it('opens a calendar on the field, showing the server value in the field format', () => {
        const input = field('2030-06-01 13:00:00');
        const typed = vi.fn();
        input.addEventListener('input', typed);

        attachDatePicker(input, { withTime: true });
        const [calendar] = calendars;

        expect(input.value).toBe('2030-06-01 1:00PM');
        expect(typed).toHaveBeenCalledTimes(1);
        expect(input.dataset.picker).toBe('calendar');
        expect(input.autocomplete).toBe('off');
        expect(calendar.init).toHaveBeenCalled();
        expect(calendar.options).toMatchObject({
            inputMode: true,
            firstWeekday: 0,
            selectionTimeMode: 12,
            selectedDates: ['2030-06-01'],
            selectedYear: 2030,
            selectedMonth: 5,
            selectedTime: '01:00 PM',
        });
        expect(calendar.options.extensions).toHaveLength(1);
    });

    it('opens a date-only calendar with nothing selected on an empty field', () => {
        const input = field();

        attachDatePicker(input);

        expect(calendars[0].options).toMatchObject({ selectedDates: [], selectionTimeMode: false, extensions: [] });
        expect(input.value).toBe('');
    });

    it('leaves a value already in the field format alone', () => {
        const input = field('2030-06-01');
        const typed = vi.fn();
        input.addEventListener('input', typed);

        attachDatePicker(input);

        expect(typed).not.toHaveBeenCalled();
    });

    it('writes a picked date and time into the field and stays open for the time', () => {
        const onChange = vi.fn();
        const input = field();
        const events = [];
        input.addEventListener('input', () => events.push('input'));
        input.addEventListener('change', () => events.push('change'));
        attachDatePicker(input, { withTime: true, onChange });
        const self = picked('2030-06-02', '03:30 PM');

        calendars[0].options.onChangeToInput(self);

        expect(input.value).toBe('2030-06-02 3:30PM');
        expect(events).toEqual(['input', 'change']);
        expect(onChange).toHaveBeenCalledTimes(1);
        expect(onChange).toHaveBeenCalledWith('2030-06-02 3:30PM');
        expect(calendars[0].set).not.toHaveBeenCalled();
        expect(self.hide).not.toHaveBeenCalled();
    });

    it('closes once a date alone is picked', () => {
        const input = field();
        attachDatePicker(input);
        const self = picked('2030-06-02');

        calendars[0].options.onChangeToInput(self);

        expect(input.value).toBe('2030-06-02');
        expect(self.hide).toHaveBeenCalled();
    });

    it('empties the field when the date is cleared', () => {
        const input = field('2030-06-02');
        attachDatePicker(input);
        const self = picked(null);

        calendars[0].options.onChangeToInput(self);

        expect(input.value).toBe('');
        expect(self.hide).not.toHaveBeenCalled();
    });

    it('follows a date typed by hand', () => {
        const onChange = vi.fn();
        const input = field();
        attachDatePicker(input, { withTime: true, onChange });

        input.value = '2030-12-25 6:15PM';
        input.dispatchEvent(new Event('change'));

        expect(calendars[0].set).toHaveBeenCalledWith(
            { selectedDates: ['2030-12-25'], selectedYear: 2030, selectedMonth: 11, selectedTime: '06:15 PM' },
            { dates: true, month: true, year: true, time: true },
        );
        expect(onChange).toHaveBeenCalledWith('2030-12-25 6:15PM');
    });

    it('catches up on focus with a value other code set quietly', () => {
        const input = field();
        attachDatePicker(input);

        input.value = '2030-01-09';
        input.dispatchEvent(new Event('focus'));

        expect(calendars[0].set).toHaveBeenCalledWith(
            expect.objectContaining({ selectedDates: ['2030-01-09'], selectedMonth: 0 }),
            expect.any(Object),
        );
    });

    it('removes the calendar and its listeners when destroyed', () => {
        const onChange = vi.fn();
        const input = field();
        attachDatePicker(input, { onChange }).destroy();

        input.dispatchEvent(new Event('change'));
        input.dispatchEvent(new Event('focus'));

        expect(calendars[0].destroy).toHaveBeenCalled();
        expect(calendars[0].set).not.toHaveBeenCalled();
        expect(onChange).not.toHaveBeenCalled();
        expect(input._trackerDatePicker).toBeUndefined();
    });
});
