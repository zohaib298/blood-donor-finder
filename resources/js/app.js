const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];

/* Turn the browser's position into a neighbourhood here on the device:
   the exact position is never sent anywhere. */
const LOCATION_PROBLEM = {
    1: 'Location is blocked for this site. Tap the icon beside the web address, allow Location, then try again. Inside WhatsApp or Facebook, open this page in Chrome or Safari first. Or choose the area from the list.',
    2: 'Your device could not find where you are. Turn on Location in its settings and try again, or choose the area from the list.',
    3: 'Finding you took too long. Try again, or choose the area from the list.',
};

const position = (options) => new Promise((ok, fail) => { navigator.geolocation.getCurrentPosition(ok, fail, options); });

$$('[data-place-picker]').forEach((el) => {
    const button = el.querySelector('[data-locate]');
    const status = el.querySelector('[data-locate-status]');
    const select = el.querySelector('select');
    const label = button.textContent;
    const say = (text, kind = '') => { status.textContent = text; status.dataset.kind = kind; };
    if (!navigator.geolocation) return;
    button.hidden = false;
    select.addEventListener('change', () => say(''));
    button.addEventListener('click', async () => {
        if (button.getAttribute('aria-busy') === 'true') return;
        button.setAttribute('aria-busy', 'true');
        button.textContent = 'Finding you…';
        say('This can take a few seconds. If your browser asks, choose Allow.');
        try {
            // The quick way first (Wi-Fi and mobile network), then GPS if that finds nothing.
            const { coords } = await position({ timeout: 10000, maximumAge: 600000 })
                .catch((e) => { if (e.code === 1) throw e; return position({ timeout: 15000, enableHighAccuracy: true }); });
            let best = { km: Infinity };
            for (const [city, areas] of Object.entries(JSON.parse(el.dataset.areas))) {
                for (const [area, [lat, lng]] of Object.entries(areas)) {
                    const km = 111.2 * Math.hypot(lat - coords.latitude, (lng - coords.longitude) * Math.cos((lat * Math.PI) / 180));
                    if (km < best.km) best = { km, city, area };
                }
            }
            if (best.km > 150) {
                say(`You are far from the cities in this demo (${Object.keys(JSON.parse(el.dataset.areas)).join(', ')}). Choose an area from the list.`, 'problem');
            } else {
                select.value = `${best.city}|${best.area}`;
                select.classList.remove('found');
                void select.offsetWidth;
                select.classList.add('found');
                say(best.km > 15 ? `The closest area in this demo is ${best.area}, ${best.city}, ${Math.round(best.km)} km from you.` : `Found you: ${best.area}, ${best.city}.`, 'found');
            }
        } catch (e) {
            say(LOCATION_PROBLEM[e.code] ?? LOCATION_PROBLEM[2], 'problem');
        }
        button.removeAttribute('aria-busy');
        button.textContent = label;
    });
});

/* Long lists: show the nearest eight, the rest on request. */
$$('[data-more]').forEach((button) => {
    const rows = $$('.more', button.parentElement);
    rows.forEach((r) => { r.hidden = true; r.style.display = 'none'; });
    button.hidden = false;
    button.addEventListener('click', () => { rows.forEach((r) => { r.hidden = false; r.style.display = ''; }); button.remove(); });
});

/* Maps: loaded only on pages that have one. Tiles from OpenFreeMap, labels in English. */
const maps = new Map();

async function startMap(el, centre) {
    const [gl, { default: worker }, style] = await Promise.all([
        import('maplibre-gl'),
        import('maplibre-gl/dist/maplibre-gl-worker.mjs?worker&url'),
        fetch('https://tiles.openfreemap.org/styles/positron').then((r) => r.json()),
        import('maplibre-gl/dist/maplibre-gl.css'),
    ]);
    style.layers.forEach((l) => {
        // The map data holds local names too: always ask for the English or Latin one.
        if (l.type === 'symbol' && JSON.stringify(l.layout?.['text-field'] ?? '').includes('name')) {
            l.layout['text-field'] = ['coalesce', ['get', 'name_en'], ['get', 'name:en'], ['get', 'name:latin'], ''];
        }
    });
    gl.setWorkerUrl(worker);
    const map = new gl.Map({ container: el, style, center: centre, zoom: 11, maxZoom: 15, cooperativeGestures: true, attributionControl: { compact: true }, dragRotate: false, pitchWithRotate: false });
    map.addControl(new gl.NavigationControl({ showCompass: false }), 'top-left');
    map.touchZoomRotate.disableRotation();
    // Markers do not need the background map, so only the ring waits for it.
    const ready = new Promise((done) => map.once('load', done)).then(() => {
        map.addSource('ring', { type: 'geojson', data: { type: 'FeatureCollection', features: [] } });
        map.addLayer({ id: 'ring-fill', type: 'fill', source: 'ring', paint: { 'fill-color': '#8e1029', 'fill-opacity': 0.06 } });
        map.addLayer({ id: 'ring-line', type: 'line', source: 'ring', paint: { 'line-color': '#1c1719', 'line-width': 2, 'line-dasharray': [3, 2] } });
    });
    return { gl, map, ready, markers: [], radius: null };
}

const circle = (lng, lat, km) => Array.from({ length: 73 }, (_, i) => {
    const a = (i * 5 * Math.PI) / 180;
    return [lng + (km / (111.2 * Math.cos((lat * Math.PI) / 180))) * Math.sin(a), lat + (km / 111.2) * Math.cos(a)];
});

async function drawMap(el, points = JSON.parse(el.dataset.points), radius = Number(el.dataset.radius || 0)) {
    const [lat, lng, name] = JSON.parse(el.dataset.here);
    let m;
    try {
        if (!maps.has(el)) maps.set(el, startMap(el, [lng, lat]));
        m = await maps.get(el);
    } catch (e) {
        console.warn('Map not available:', e);
        el.textContent = 'The map could not load. The list has the same information.';
        el.classList.add('grid', 'place-items-center', 'p-5', 'text-center');
        return;
    }
    const live = el.dataset.radius !== undefined;
    m.markers.forEach((k) => k.remove());
    m.markers = [];
    const pin = (cls, text, title, size, at, offset = [0, 0]) => {
        const s = document.createElement('span');
        s.className = `spot ${cls}`;
        s.textContent = text;
        s.title = title;
        s.style.width = s.style.height = `${size}px`;
        m.markers.push(new m.gl.Marker({ element: s, offset }).setLngLat(at).addTo(m.map));
    };
    points.forEach((p) => {
        const kind = !live || p.yes ? 'yes' : p.waiting ? 'waiting' : 'no';
        pin(`spot-${kind}`, live && p.yes ? p.yes : p.n, live ? `${p.area}: ${p.n} asked, ${p.yes} said yes` : `${p.area}: ${p.n}`, Math.min(40, 26 + p.n * 1.5), [p.lng, p.lat]);
    });
    pin('spot-here', 'H', `Patient: ${name}`, 24, [lng, lat], [0, -24]);

    m.ready.then(() => m.map.getSource('ring').setData({ type: 'FeatureCollection', features: radius ? [{ type: 'Feature', properties: {}, geometry: { type: 'Polygon', coordinates: [circle(lng, lat, radius)] } }] : [] }));
    if (m.radius !== radius) {
        const near = [...points].sort((a, b) => (a.lat - lat) ** 2 + (a.lng - lng) ** 2 - (b.lat - lat) ** 2 - (b.lng - lng) ** 2).slice(0, live ? 99 : 9).map((p) => [p.lng, p.lat]);
        const frame = new m.gl.LngLatBounds([lng, lat], [lng, lat]);
        (live && radius <= 12 ? circle(lng, lat, radius) : near).forEach((c) => frame.extend(c));
        m.map.fitBounds(frame, { padding: live ? 14 : 40, maxZoom: 13, duration: m.radius === null || matchMedia('(prefers-reduced-motion: reduce)').matches ? 0 : 900 });
        m.radius = radius;
    }
}
$$('[data-map]').forEach((el) => drawMap(el));

/* Hospital box: suggest real names, and set the area when one is chosen. */
const hospital = document.querySelector('[data-suggest]');
if (hospital) {
    const list = document.getElementById('hospitals');
    const place = document.getElementById('place');
    let known = {};
    let timer;
    const useKnown = () => { const p = known[hospital.value]; if (p) place.value = p; };
    hospital.addEventListener('input', () => {
        useKnown();
        clearTimeout(timer);
        if (hospital.value.trim().length < 2 || known[hospital.value]) return;
        timer = setTimeout(async () => {
            try {
                const rows = await (await fetch(`${hospital.dataset.suggest}?q=${encodeURIComponent(hospital.value.trim())}`)).json();
                known = {};
                list.replaceChildren(...rows.map((r) => {
                    known[r.name] = r.place;
                    const o = document.createElement('option');
                    o.value = r.name;
                    o.label = r.label;
                    return o;
                }));
                useKnown();
            } catch { /* suggestions are a help, not a requirement */ }
        }, 180);
    });
}

const example = document.querySelector('[data-example]');
if (example) {
    example.hidden = false;
    example.addEventListener('click', () => {
        const box = document.getElementById('message');
        box.value = 'URGENT!! B positive blood needed for a patient, 2 bottles, Shifa International Hospital Islamabad. Needed today. Please forward to all groups.';
        box.focus();
    });
}

/* Column chart: value on hover or keyboard focus. */
$$('[data-columns]').forEach((fig) => {
    const box = fig.querySelector('[data-tip-box]');
    const show = (hit) => {
        box.textContent = hit.dataset.tip;
        box.hidden = false;
        const f = fig.getBoundingClientRect();
        const h = hit.getBoundingClientRect();
        box.style.left = `${Math.max(0, Math.min(f.width - box.offsetWidth, h.left - f.left + h.width / 2 - box.offsetWidth / 2))}px`;
    };
    $$('.column-hit', fig).forEach((hit) => {
        ['mouseenter', 'focus', 'click'].forEach((e) => hit.addEventListener(e, () => show(hit)));
        ['mouseleave', 'blur'].forEach((e) => hit.addEventListener(e, () => { box.hidden = true; }));
    });
});

/* Conversation: fetch the donor's answer when it is due. */
const chat = document.getElementById('chat');
if (chat) {
    let tries = 0;
    const check = async () => {
        if (chat.dataset.waiting !== '1' || tries++ > 40) return;
        try {
            const res = await fetch(location.href, { headers: { 'X-Requested-With': 'fetch' } });
            const next = new DOMParser().parseFromString(res.ok ? await res.text() : '', 'text/html').getElementById('chat');
            if (next && next.dataset.waiting !== '1') {
                chat.dataset.waiting = '0';
                chat.replaceChildren(...next.childNodes);
                chat.querySelector('.said:not(.said-mine):last-child')?.classList.add('fresh');
                return;
            }
        } catch { /* offline for a moment: try again */ }
        setTimeout(check, 1500);
    };
    setTimeout(check, 2500);
}

/* Request page: bring in new answers while donors are still replying. */
const replies = document.getElementById('replies');
if (replies) {
    const state = () => replies.firstElementChild?.dataset ?? {};
    const tick = async () => {
        if (!Number(state().active)) return;
        if (!document.hidden) {
            try {
                const res = await fetch(replies.dataset.url, { headers: { 'X-Requested-With': 'fetch' } });
                const next = new DOMParser().parseFromString(res.ok ? await res.text() : '', 'text/html').body;
                const now = next.firstElementChild?.dataset;
                // Leave the page alone unless something changed, so a button never moves under a finger.
                if (now && (now.version !== state().version || now.active !== state().active)) {
                    const before = $$('[data-key]', replies).map((li) => li.dataset.key);
                    $$('[data-key]', next).filter((li) => !before.includes(li.dataset.key)).forEach((li) => li.classList.add('fresh'));
                    const focused = replies.contains(document.activeElement) ? document.activeElement.closest('[data-key]')?.dataset.key : null;
                    if (replies.querySelector('[data-log]')?.open) next.querySelector('[data-log]').open = true;
                    drawMap(document.getElementById('live-map'), JSON.parse(now.points), Number(now.radius));
                    replies.replaceChildren(...next.childNodes);
                    if (focused) replies.querySelector(`[data-key="${focused}"] button`)?.focus();
                }
            } catch { /* offline for a moment: try again on the next tick */ }
        }
        setTimeout(tick, 2500);
    };
    setTimeout(tick, 2500);
}
