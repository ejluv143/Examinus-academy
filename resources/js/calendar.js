import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import listPlugin from '@fullcalendar/list';
import interactionPlugin from '@fullcalendar/interaction';

/**
 * Mounts a FullCalendar on `el`. Loaded on demand (see app.js), so pages without a calendar do not download it.
 *
 * @param {HTMLElement} el
 * @param {{events: object[], initialDate?: string, initialView?: string, onEventClick?: (event: object) => void}} options
 */
export function mount(el, { events = [], initialDate, initialView = 'timeGridWeek', onEventClick } = {}) {
    const calendar = new Calendar(el, {
        plugins: [dayGridPlugin, timeGridPlugin, listPlugin, interactionPlugin],
        initialView,
        initialDate,
        events,
        height: 'auto',
        nowIndicator: true,
        navLinks: true,
        weekends: true,
        firstDay: 1,
        slotMinTime: '08:00:00',
        slotMaxTime: '18:00:00',
        allDaySlot: false,
        eventDisplay: 'block',
        headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,listWeek' },
        buttonText: { today: 'Today', month: 'Month', week: 'Week', list: 'List' },
        eventClick: (info) => {
            info.jsEvent.preventDefault();
            onEventClick?.(info.event);
        },
    });

    calendar.render();

    return calendar;
}
