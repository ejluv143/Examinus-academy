import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import listPlugin from '@fullcalendar/list';
import interactionPlugin, { Draggable } from '@fullcalendar/interaction';

/**
 * Mounts a FullCalendar on `el`. Loaded on demand (see app.js), so pages without a calendar do not download it.
 *
 * A read-only calendar needs only `events`. The coordinator's calendar is Google-Calendar style: pass `editable` to drag a
 * defense to a new time (`onMove` decides, and a rejected promise puts it back) and `onSelect` to create one by clicking or
 * dragging an empty slot. A defense always lasts `slotMinutes`, so only its start moves.
 *
 * @param {HTMLElement} el
 * @param {{
 *   events: object[], initialDate?: string, initialView?: string, slotMinutes?: number, editable?: boolean,
 *   onEventClick?: (event: object, at: { x: number, y: number }) => void,
 *   onSelect?: (start: Date, at?: { x: number, y: number }) => void,
 *   onMove?: (event: object, start: Date) => Promise<unknown>,
 *   onDrop?: (start: Date, at: { x: number, y: number } | undefined, teamId: number, track: string) => void,
 * }} options
 */
/**
 * A small month for jumping around (the left rail). Clicking a day calls `onPick(date)`.
 *
 * @param {HTMLElement} el
 * @param {{ initialDate?: string, onPick?: (date: Date) => void }} options
 */
export function mountMini(el, { initialDate, onPick } = {}) {
    const mini = new Calendar(el, {
        plugins: [dayGridPlugin, interactionPlugin],
        initialView: 'dayGridMonth',
        initialDate,
        firstDay: 1,
        height: 'auto',
        fixedWeekCount: false,
        headerToolbar: { left: 'title', right: 'prev,next' },
        dayHeaderFormat: { weekday: 'narrow' },
        dayCellContent: (arg) => ({ html: String(arg.date.getDate()) }),
        dateClick: (info) => onPick?.(info.date),
    });
    mini.render();

    return mini;
}

/**
 * Makes every `.team-chip` inside `el` draggable onto a calendar that was mounted with `onDrop`.
 * The chip's `data-team` is handed to `onDrop`; no event is created by the drag itself.
 *
 * @param {HTMLElement} el
 */
export function teamDrag(el) {
    return new Draggable(el, { itemSelector: '.team-chip', eventData: () => ({ create: false }) });
}

export function mount(el, { events = [], initialDate, initialView = 'timeGrid7', slotMinutes = 90, editable = false, onEventClick, onSelect, onMove, onDrop } = {}) {
    const calendar = new Calendar(el, {
        plugins: [dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin],
        initialView,
        initialDate,
        // Everything before now is shaded: nothing can be scheduled or moved there, so the grid says so.
        events: editable || onSelect || onDrop ? [...events, { id: 'past', start: new Date(Date.now() - 400 * 864e5), end: new Date(), display: 'background', classNames: ['fc-past'] }] : events,
        height: 'auto',
        nowIndicator: true,
        navLinks: true,
        weekends: true,
        firstDay: 1,
        slotMinTime: '07:00:00',
        slotMaxTime: '19:00:00',
        slotDuration: '00:30:00',
        slotLabelInterval: '01:00:00',
        snapDuration: '00:15:00',
        slotLabelFormat: { hour: 'numeric', hour12: true, meridiem: 'short' },
        allDaySlot: false,
        eventDisplay: 'block',
        dayHeaderFormat: { weekday: 'short', day: 'numeric' },
        // Google style: a small weekday over a large date number (the number is a filled circle on today).
        dayHeaderContent: (arg) => {
            if (! arg.view.type.startsWith('timeGrid')) return undefined;
            const wrap = document.createElement('div');
            wrap.className = 'fc-gday';
            const dow = document.createElement('span');
            dow.className = 'fc-gday-dow';
            dow.textContent = arg.date.toLocaleDateString('en-US', { weekday: 'short' });
            const num = document.createElement('span');
            num.className = 'fc-gday-num';
            num.textContent = arg.date.getDate();
            wrap.append(dow, num);
            return { domNodes: [wrap] };
        },
        // The week starts today, so the first column is always the present day.
        views: { timeGrid7: { type: 'timeGrid', duration: { days: 7 }, buttonText: 'Week' } },
        headerToolbar: { left: 'today prev,next title', center: '', right: 'timeGridDay,timeGrid7,dayGridMonth,listWeek' },
        buttonText: { today: 'Today', day: 'Day', week: 'Week', timeGrid7: 'Week', month: 'Month', list: 'Agenda' },

        // Drag a defense to move it. Only the start changes; the server has the last word and a "no" snaps it back.
        editable,
        eventDurationEditable: false,
        eventAllow: (info) => info.start > new Date(),
        eventDrop: async (info) => {
            try {
                await onMove?.(info.event, info.event.start);
            } catch (e) {
                info.revert();
            }
        },

        // Click or drag on an empty slot to start a new defense there.
        selectable: Boolean(onSelect),
        selectMirror: true,
        selectAllow: (info) => info.start > new Date(),
        select: (info) => {
            calendar.unselect();
            // A ghost "(No title)" block marks the slot while the popover is open, like Google Calendar.
            calendar.getEventById('draft')?.remove();
            calendar.addEvent({ id: 'draft', title: '(No title)', start: info.start, end: new Date(info.start.getTime() + slotMinutes * 60000), classNames: ['fc-draft'], editable: false });
            const e = info.jsEvent;
            onSelect?.(info.start, e ? { x: e.clientX, y: e.clientY } : undefined);
        },

        // Drop a team chip on a slot to schedule that team there.
        droppable: Boolean(onDrop),
        drop: (info) => {
            if (info.date <= new Date()) return;
            calendar.getEventById('draft')?.remove();
            calendar.addEvent({ id: 'draft', title: info.draggedEl.dataset.alias + ' · (new)', start: info.date, end: new Date(info.date.getTime() + slotMinutes * 60000), classNames: ['fc-draft'], editable: false });
            const e = info.jsEvent;
            onDrop?.(info.date, e ? { x: e.clientX, y: e.clientY } : undefined, Number(info.draggedEl.dataset.team), info.draggedEl.dataset.track);
        },

        eventClick: (info) => {
            info.jsEvent.preventDefault();
            onEventClick?.(info.event, { x: info.jsEvent.clientX, y: info.jsEvent.clientY });
        },
        eventContent: (arg) => {
            const wrap = document.createElement('div');
            wrap.className = 'fc-defense';
            const time = document.createElement('div');
            time.className = 'fc-defense-time';
            time.textContent = arg.timeText;
            const title = document.createElement('div');
            title.className = 'fc-defense-title';
            title.textContent = arg.event.title;
            wrap.append(time, title);
            return { domNodes: [wrap] };
        },
    });

    calendar.render();

    return calendar;
}
