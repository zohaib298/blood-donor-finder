const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];

/* Turn the browser's position into a neighbourhood here on the device:
   the exact position is never sent anywhere. */
$$('[data-place-picker]').forEach((el) => {
    const button = el.querySelector('[data-locate]');
    const status = el.querySelector('[data-locate-status]');
    const select = el.querySelector('select');
    if (!navigator.geolocation) return;
    button.hidden = false;
    button.addEventListener('click', () => {
        status.textContent = 'Finding your area…';
        navigator.geolocation.getCurrentPosition(({ coords }) => {
            let best = { km: Infinity };
            for (const [city, areas] of Object.entries(JSON.parse(el.dataset.areas))) {
                for (const [area, [lat, lng]] of Object.entries(areas)) {
                    const km = 111.2 * Math.hypot(lat - coords.latitude, (lng - coords.longitude) * Math.cos((lat * Math.PI) / 180));
                    if (km < best.km) best = { km, city, area };
                }
            }
            if (best.km > 40) {
                status.textContent = 'You are outside the five cities in this demo. Choose an area from the list.';
                return;
            }
            select.value = `${best.city}|${best.area}`;
            status.textContent = `Set to ${best.area}, the closest area to you.`;
        }, () => { status.textContent = 'Location is blocked. Choose an area from the list.'; }, { timeout: 15000, maximumAge: 300000 });
    });
});

/* Long lists: show the nearest eight, the rest on request. */
$$('[data-more]').forEach((button) => {
    const rows = $$('.more', button.parentElement);
    rows.forEach((r) => { r.hidden = true; r.style.display = 'none'; });
    button.hidden = false;
    button.addEventListener('click', () => { rows.forEach((r) => { r.hidden = false; r.style.display = ''; }); button.remove(); });
});

/* Request page: bring in new answers while donors are still replying. */
const replies = document.getElementById('replies');
if (replies) {
    const keys = () => $$('[data-key]', replies).map((li) => li.dataset.key);
    const tick = async () => {
        if (!Number(replies.firstElementChild?.dataset.waiting)) return;
        if (!document.hidden) {
            try {
                const res = await fetch(replies.dataset.url, { headers: { 'X-Requested-With': 'fetch' } });
                const html = res.ok ? await res.text() : '';
                const before = keys();
                const next = new DOMParser().parseFromString(html, 'text/html').body;
                const fresh = $$('[data-key]', next).filter((li) => !before.includes(li.dataset.key));
                // Leave the page alone unless something changed, so a button never moves under a finger.
                if (fresh.length) {
                    const focused = replies.contains(document.activeElement) ? document.activeElement.closest('[data-key]')?.dataset.key : null;
                    fresh.forEach((li) => li.classList.add('fresh'));
                    replies.replaceChildren(...next.childNodes);
                    if (focused) replies.querySelector(`[data-key="${focused}"] button`)?.focus();
                }
            } catch { /* offline for a moment: try again on the next tick */ }
        }
        setTimeout(tick, 3000);
    };
    setTimeout(tick, 3000);
}
