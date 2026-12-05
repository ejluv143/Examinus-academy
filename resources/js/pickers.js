import TomSelect from 'tom-select';
import 'tom-select/dist/css/tom-select.default.css';
import flatpickr from 'flatpickr';
import 'flatpickr/dist/flatpickr.css';

/** A dropdown you can type into to find a name. The real <select> stays in the form, so it submits as before. */
export function searchable(el) {
    if (el.tomselect) return el.tomselect;

    return new TomSelect(el, { create: false, allowEmptyOption: true, maxOptions: null, selectOnTab: true, controlInput: '<input>' });
}

/** A date and time picker that submits the same Y-m-dTH:i value as the browser's datetime-local. */
export function datetime(el) {
    const picker = flatpickr(el, { enableTime: true, dateFormat: 'Y-m-d\\TH:i', altInput: true, altFormat: 'D, M j, Y · h:i K', minDate: 'today', minuteIncrement: 5, disableMobile: true });

    // A calendar icon inside the field, so it reads as a date picker; clicking it opens the calendar.
    const field = picker.altInput;
    const wrap = document.createElement('div');
    wrap.className = 'relative';
    field.parentNode.insertBefore(wrap, field);
    wrap.appendChild(field);
    field.placeholder = 'Pick a date and time';
    field.style.paddingRight = '2.75rem';

    const icon = document.createElement('button');
    icon.type = 'button';
    icon.tabIndex = -1;
    icon.setAttribute('aria-label', 'Open calendar');
    icon.className = 'material-symbols-outlined absolute inset-y-0 right-0 flex items-center px-3 text-[22px] text-primary';
    icon.textContent = 'calendar_month';
    icon.addEventListener('click', () => picker.open());
    wrap.appendChild(icon);

    return picker;
}
