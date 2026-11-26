import assert from 'node:assert/strict';
import { writeFile } from 'node:fs/promises';

const required = ['KAP_CDP_PORT', 'KAP_BASE_URL', 'KAP_BROWSER_USER', 'KAP_BROWSER_PASSWORD'];
for (const name of required) {
    if (!process.env[name]) throw new Error(`${name} fehlt.`);
}

const port = Number(process.env.KAP_CDP_PORT);
const baseUrl = process.env.KAP_BASE_URL.replace(/\/$/, '');
const user = process.env.KAP_BROWSER_USER;
const password = process.env.KAP_BROWSER_PASSWORD;
const screenshotPath = process.env.KAP_BROWSER_SCREENSHOT || '';

const targetResponse = await fetch(`http://127.0.0.1:${port}/json/new?about%3Ablank`, { method: 'PUT' });
if (!targetResponse.ok) throw new Error(`Chrome-Ziel konnte nicht angelegt werden: HTTP ${targetResponse.status}`);
const target = await targetResponse.json();

class CdpClient {
    constructor(url) {
        this.nextId = 1;
        this.pending = new Map();
        this.socket = new WebSocket(url);
    }

    async connect() {
        await new Promise((resolve, reject) => {
            this.socket.addEventListener('open', resolve, { once: true });
            this.socket.addEventListener('error', reject, { once: true });
        });
        this.socket.addEventListener('message', event => {
            const message = JSON.parse(String(event.data));
            if (!message.id || !this.pending.has(message.id)) return;
            const { resolve, reject } = this.pending.get(message.id);
            this.pending.delete(message.id);
            if (message.error) reject(new Error(`${message.error.message} (${message.error.code})`));
            else resolve(message.result || {});
        });
    }

    call(method, params = {}) {
        const id = this.nextId++;
        return new Promise((resolve, reject) => {
            this.pending.set(id, { resolve, reject });
            this.socket.send(JSON.stringify({ id, method, params }));
        });
    }

    close() {
        this.socket.close();
    }
}

const cdp = new CdpClient(target.webSocketDebuggerUrl);
await cdp.connect();

const sleep = milliseconds => new Promise(resolve => setTimeout(resolve, milliseconds));
async function evaluate(expression) {
    const result = await cdp.call('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
    if (result.exceptionDetails) {
        throw new Error(result.exceptionDetails.exception?.description || result.exceptionDetails.text || 'JavaScript-Auswertung fehlgeschlagen.');
    }
    return result.result?.value;
}

async function waitFor(expression, label, timeout = 30000) {
    const deadline = Date.now() + timeout;
    let lastError = null;
    while (Date.now() < deadline) {
        try {
            if (await evaluate(`Boolean(${expression})`)) return;
        } catch (error) {
            lastError = error;
        }
        await sleep(100);
    }
    const pageState = await evaluate(`({url: location.href, title: document.title})`);
    throw new Error(`${label} wurde nicht erreicht. Zustand: ${JSON.stringify(pageState)}${lastError ? `; letzter Fehler: ${lastError.message}` : ''}`);
}

try {
    await cdp.call('Runtime.enable');
    await cdp.call('Page.enable');
    await cdp.call('Network.enable');
    await cdp.call('Emulation.setDeviceMetricsOverride', { width: 1200, height: 800, deviceScaleFactor: 1, mobile: false });

    await cdp.call('Network.clearBrowserCookies');
    await cdp.call('Network.clearBrowserCache');
    await cdp.call('Page.navigate', { url: `${baseUrl}/index.php/login?browser-smoke=${Date.now()}` });
    await waitFor(`document.readyState === 'complete' && document.querySelector('form[name=login] #user') && document.querySelector('form[name=login] #password')`, 'Loginformular');
    await evaluate(`(() => {
        const form = document.querySelector('form[name=login]');
        const userInput = form.querySelector('#user');
        const passwordInput = form.querySelector('#password');
        userInput.value = ${JSON.stringify(user)};
        passwordInput.value = ${JSON.stringify(password)};
        userInput.dispatchEvent(new Event('input', {bubbles: true}));
        passwordInput.dispatchEvent(new Event('input', {bubbles: true}));
        form.requestSubmit();
        return true;
    })()`);
    await waitFor(`!location.pathname.endsWith('/login') && !document.querySelector('form[name=login]')`, 'Anmeldung', 30000);

    // App-Seite rendert
    await cdp.call('Page.navigate', { url: `${baseUrl}/index.php/apps/flz_kapazitaet/?browser-smoke=${Date.now()}` });
    await waitFor(`document.readyState === 'complete' && document.getElementById('flz-kapazitaet-app')`, 'App-Dokument');
    await waitFor(`['Büro-Ansicht: alle Kapazitäten sichtbar.', 'Nur eigene Kapazitäten sichtbar.'].includes(document.getElementById('flz-kapazitaet-status')?.textContent)`, 'geladener App-Zustand (API ok)', 20000);
    // Orientation-Default testen: gespeicherte Wahl zurücksetzen und Seite neu laden
    await evaluate(`localStorage.removeItem('flz-kap-month-orientation')`);
    await cdp.call('Page.navigate', { url: `${baseUrl}/index.php/apps/flz_kapazitaet/?browser-smoke=${Date.now()}` });
    await waitFor(`document.readyState === 'complete' && document.getElementById('flz-kapazitaet-app')`, 'App-Dokument (Reload für Orientation-Default)');
    await waitFor(`['Büro-Ansicht: alle Kapazitäten sichtbar.', 'Nur eigene Kapazitäten sichtbar.'].includes(document.getElementById('flz-kapazitaet-status')?.textContent)`, 'geladener App-Zustand nach Reload (API ok)', 20000);
    const title = await evaluate(`document.getElementById('flz-kapazitaet-title')?.textContent || ''`);
    assert.equal(title.trim(), 'Kapazitätsmeldungen', 'App-Überschrift fehlt.');
    assert.equal(await evaluate(`Boolean(document.getElementById('flz-kap-month-table'))`), true, 'Monatsübersicht fehlt.');
    // Monatsübersicht im flzcalendar-Stil: Navigation mit Monats-Label; Default = Tage als Zeilen
    assert.equal(await evaluate(`document.getElementById('flz-kap-month-table')?.classList.contains('flz-kap-calendar')`), true, 'Monatsmatrix nutzt die Calendar-Darstellung (flz-kap-calendar).');
    assert.equal(await evaluate(`Boolean(document.querySelector('.flz-kap-table-wrap > table#flz-kap-month-table'))`), true, 'Monatsmatrix sitzt im Scroll-Wrap.');
    assert.equal(await evaluate(`Boolean(document.querySelector('nav.flz-kap-navigation #flz-kap-prev-month')) && Boolean(document.querySelector('nav.flz-kap-navigation #flz-kap-next-month')) && Boolean(document.querySelector('nav.flz-kap-navigation #flz-kap-month')) && Boolean(document.querySelector('nav.flz-kap-navigation #flz-kap-toggle-view'))`), true, 'Monats-Navigation (prev/next/picker/orientation) fehlt.');
    const monthLabel = await evaluate(`document.getElementById('flz-kap-month-label')?.textContent || ''`);
    assert.match(monthLabel, /\p{L}+\s\d{4}/u, `Monats-Label muss „Monat Jahr“ zeigen, Ist: ${monthLabel}`);
    const headerInfo = await evaluate(`(() => { const ths = Array.from(document.querySelectorAll('#flz-kap-month-table thead th')); return { count: ths.length, first: ths[0]?.textContent.trim() || '', second: ths[1]?.textContent.trim() || '', stickyFirst: getComputedStyle(ths[0]).position }; })()`);
    assert.equal(headerInfo.first, 'Tag', 'Default: Kopf beginnt mit der Tag-Spalte (Tage als Zeilen).');
    assert.ok(headerInfo.count >= 2, `Assistenz-Spalten fehlen (${headerInfo.count}).`);
    assert.ok(headerInfo.second.length > 0, 'Assistenz-Spalte muss einen Namen zeigen.');
    assert.equal(headerInfo.stickyFirst, 'sticky', 'Erste Spalte (Tag) muss sticky sein.');
    const toggleInfo = await evaluate(`(() => { const b = document.getElementById('flz-kap-toggle-view'); return { text: b?.textContent.trim() || '', pressed: b?.getAttribute('aria-pressed') || '' }; })()`);
    assert.equal(toggleInfo.text, 'Tage als Zeilen', 'Toggle-Label im Default.');
    assert.equal(toggleInfo.pressed, 'true', 'aria-pressed im Default.');
    const bodyInfo = await evaluate(`(() => { const rows = Array.from(document.querySelectorAll('#flz-kap-month-table tbody tr')); const firstTh = document.querySelector('#flz-kap-month-table tbody th[scope="row"]'); return { count: rows.length, first: firstTh?.textContent.trim() || '', firstTitle: firstTh?.getAttribute('title') || '', weekendCount: rows.filter(r => r.querySelector('th.flz-kap-weekend')).length, stickyFirst: firstTh ? getComputedStyle(firstTh).position : '' }; })()`);
    assert.ok(bodyInfo.count >= 28 && bodyInfo.count <= 31, `Eine Zeile pro Tag des Monats erwartet (28-31), Ist: ${bodyInfo.count}.`);
    assert.match(bodyInfo.first, /\p{L}+\.?,?\s*\d{2}\.\d{2}\./u, `Tag-Zeile muss Wochentag+Datum zeigen, Ist: ${bodyInfo.first}`);
    assert.ok(bodyInfo.firstTitle.length > 0, 'Tag-Zeile braucht ein Titel-Attribut mit vollem Datum.');
    assert.ok(bodyInfo.weekendCount > 0, 'Wochenend-Zeilen müssen markiert sein.');
    assert.equal(bodyInfo.stickyFirst, 'sticky', 'Tag-Zeilenkopf muss sticky sein.');
    // Navigation: ein Monat vor und zurück ändert Label und Datum
    const labelBefore = monthLabel;
    await evaluate(`document.getElementById('flz-kap-prev-month').click()`);
    await waitFor(`(document.getElementById('flz-kap-month-label')?.textContent || '') !== ${JSON.stringify(labelBefore)}`, 'Monats-Label nach prev', 10000);
    const labelPrev = await evaluate(`document.getElementById('flz-kap-month-label')?.textContent || ''`);
    assert.notEqual(labelPrev, labelBefore, 'prev ändert das Monats-Label.');
    await evaluate(`document.getElementById('flz-kap-next-month').click()`);
    await waitFor(`document.getElementById('flz-kap-month-label')?.textContent === ${JSON.stringify(labelBefore)}`, 'Monats-Label nach next', 10000);
    // Orientierung umschalten: Assistenzen als Spalten (Tag-Spalten wie flzcalendar), dann zurück
    await evaluate(`document.getElementById('flz-kap-toggle-view').click()`);
    await waitFor(`document.querySelector('#flz-kap-month-table thead th')?.textContent.trim() === 'Assistenz'`, 'Toggle auf Spalten-Darstellung', 10000);
    const colsInfo = await evaluate(`(() => { const ths = Array.from(document.querySelectorAll('#flz-kap-month-table thead th')); const b = document.getElementById('flz-kap-toggle-view'); return { count: ths.length, first: ths[0]?.textContent.trim() || '', day: ths[1]?.textContent.trim() || '', dayTitle: ths[1]?.getAttribute('title') || '', weekendCount: ths.filter(t => t.classList.contains('flz-kap-weekend')).length, label: b?.textContent.trim() || '', pressed: b?.getAttribute('aria-pressed') || '', stored: localStorage.getItem('flz-kap-month-orientation') }; })()`);
    assert.equal(colsInfo.first, 'Assistenz', 'Nach Toggle: Assistenz-Spalte zuerst.');
    assert.ok(colsInfo.count >= 29, `Tag-Spalten fehlen (${colsInfo.count}).`);
    assert.match(colsInfo.day, /\p{L}+\.?,?\s*\d{2}\.\d{2}\./u, `Tag-Spalte muss Wochentag+Datum zeigen, Ist: ${colsInfo.day}`);
    assert.ok(colsInfo.dayTitle.length > 0, 'Tag-Spalte braucht ein Titel-Attribut mit vollem Datum.');
    assert.ok(colsInfo.weekendCount > 0, 'Wochenend-Spalten müssen markiert sein.');
    assert.equal(colsInfo.label, 'Assistenzen als Spalten', 'Toggle-Label nach Umschaltung.');
    assert.equal(colsInfo.pressed, 'false', 'aria-pressed nach Umschaltung.');
    assert.equal(colsInfo.stored, 'columns', 'Orientation wird im localStorage persistiert.');
    await evaluate(`document.getElementById('flz-kap-toggle-view').click()`);
    await waitFor(`document.querySelector('#flz-kap-month-table thead th')?.textContent.trim() === 'Tag'`, 'Toggle zurück auf Zeilen-Darstellung', 10000);
    assert.equal(await evaluate(`localStorage.getItem('flz-kap-month-orientation')`), 'rows', 'Orientation zurück persistiert.');

    assert.equal(await evaluate(`Boolean(document.getElementById('flz-kap-bulk-table'))`), true, 'Erfassungsmaske fehlt.');
    // Einschränkung als Checkboxen (keine Select mehr): Nacht + Früh kombinieren und speichern
    assert.equal(await evaluate(`Boolean(document.querySelector('#flz-kap-bulk-rows select[name=restriction]'))`), false, 'Einschränkung darf kein Select mehr sein.');
    const boxInfo = await evaluate(`(() => { const row = document.querySelector('#flz-kap-bulk-rows tr'); const boxes = Array.from(row.querySelectorAll('input[name=restriction]')); return { count: boxes.length, values: boxes.map(b => b.value) }; })()`);
    assert.equal(boxInfo.count, 4, 'Vier Einschränkungs-Checkboxen (frueh/spaet/tag/nacht) erwartet.');
    assert.deepEqual(boxInfo.values, ['frueh', 'spaet', 'tag', 'nacht'], 'Checkbox-Reihenfolge kanonisch.');
    await evaluate(`(() => {
        const row = document.querySelector('#flz-kap-bulk-rows tr');
        row.querySelector('[name=uid]').value = OC.getCurrentUser().uid;
        row.querySelector('[name=day]').value = document.getElementById('flz-kap-month').value + '-15';
        for (const b of row.querySelectorAll('input[name=restriction]')) if (b.value === 'frueh' || b.value === 'nacht') b.checked = true;
        document.getElementById('flz-kap-save').click();
        return true;
    })()`);
    await waitFor(`(document.getElementById('flz-kap-list')?.textContent || '').includes('Früh + Nacht')`, 'Kombinations-Einschränkung in der Liste nach dem Speichern', 20000);
    const comboBadge = await evaluate(`Array.from(document.querySelectorAll('#flz-kap-month-table .flz-kap-badge')).map(b => b.textContent.trim()).find(t => t.includes('+')) || ''`);
    assert.equal(comboBadge, 'F+N', 'Monatsmatrix zeigt Kombinations-Badge F+N.');

    // Standard-Layout wie alle FLZ-Apps: orgsuite-Host (Quermenü) + deckender App-Hintergrund
    await waitFor(`Boolean(document.querySelector('.orgsuite-host .orgsuite-nav'))`, 'orgsuite-Quermenü', 20000);
    const hostInfo = await evaluate(`(() => {
        const host = document.querySelector('.orgsuite-host');
        const current = host.querySelector('.orgsuite-nav__link.is-current');
        const app = document.getElementById('flz-kapazitaet-app');
        const bg = getComputedStyle(app).backgroundColor;
        return {
            currentText: current ? current.textContent.trim() : null,
            currentHref: current ? current.getAttribute('href') : null,
            bg,
            appColor: getComputedStyle(app).color,
        };
    })()`);
    assert.equal(hostInfo.currentText, 'Kapazität', 'Quermenü muss "Kapazität" als aktuellen Eintrag markieren.');
    assert.ok(hostInfo.currentHref.includes('/apps/flz_kapazitaet'), 'Quermenü-Eintrag verweist nicht auf die App.');
    assert.notEqual(hostInfo.bg, 'rgba(0, 0, 0, 0)', 'App-Root braucht einen deckenden Hintergrund (lesbar über dem Theming-Hintergrund).');

    // Menü-Verankerung: NC34 rendert das App-Menü als Waffel-Popover.
    // OrgSuite aktiv -> Eintrag "Kapazität" im FLZ-Suite-Bereich; sonst direkter Standalone-Eintrag.
    await evaluate(`document.querySelector('nav.app-menu button, .app-menu__waffle')?.click(); true`);
    await waitFor(`document.querySelectorAll('.v-popper__popper a, [role=menu] a, .v-popper a').length > 0`, 'App-Menü-Popover', 20000);
    const popoverLinks = await evaluate(`Array.from(document.querySelectorAll('.v-popper__popper a, [role=menu] a, .v-popper a')).map(a => ({ text: (a.textContent || '').trim(), href: a.getAttribute('href') || '' }))`);
    const direct = popoverLinks.find(l => l.text === 'Kapazität' || l.href.includes('/apps/flz_kapazitaet'));
    const suiteEntry = popoverLinks.find(l => l.href.includes('/apps/orgsuite/flz'));
    if (direct) {
        assert.ok(direct.href.includes('/apps/flz_kapazitaet'), `Menü-Eintrag verweist nicht auf die App: ${direct.href}`);
    } else if (suiteEntry) {
        await cdp.call('Page.navigate', { url: `${baseUrl}/index.php/apps/orgsuite/flz?browser-smoke=${Date.now()}` });
        await waitFor(`document.readyState === 'complete'`, 'Suite-Seite', 20000);
        await sleep(1500);
        const suiteLink = await evaluate(`(() => {
            const hit = Array.from(document.querySelectorAll('a')).find(a => (a.getAttribute('href') || '').includes('/apps/flz_kapazitaet'));
            return hit ? { text: (hit.textContent || '').trim(), href: hit.getAttribute('href') } : null;
        })()`);
        assert.ok(suiteLink, 'OrgSuite aktiv, aber "Kapazität" fehlt im FLZ-Suite-Bereich.');
        assert.equal(suiteLink.text, 'Kapazität', 'Suite-Eintrag muss "Kapazität" heißen.');
    } else {
        throw new Error('Weder direkter Menü-Eintrag noch OrgSuite-FLZ-Einstieg vorhanden.');
    }

    if (screenshotPath) {
        const screenshot = await cdp.call('Page.captureScreenshot', { format: 'png', captureBeyondViewport: false });
        await writeFile(screenshotPath, Buffer.from(screenshot.data, 'base64'));
    }
} finally {
    cdp.close();
}

console.log('flz_kapazitaet browser smoke passed');
