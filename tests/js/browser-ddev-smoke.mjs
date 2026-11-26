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
    const title = await evaluate(`document.getElementById('flz-kapazitaet-title')?.textContent || ''`);
    assert.equal(title.trim(), 'Kapazitätsmeldungen', 'App-Überschrift fehlt.');
    assert.equal(await evaluate(`Boolean(document.getElementById('flz-kap-month-table'))`), true, 'Monatsübersicht fehlt.');
    // Monatsübersicht im flzcalendar-Stil: Navigation mit Monats-Label, Tag-Spalten mit Wochentag, Wochenende markiert
    assert.equal(await evaluate(`document.getElementById('flz-kap-month-table')?.classList.contains('flz-kap-calendar')`), true, 'Monatsmatrix nutzt die Calendar-Darstellung (flz-kap-calendar).');
    assert.equal(await evaluate(`Boolean(document.querySelector('.flz-kap-table-wrap > table#flz-kap-month-table'))`), true, 'Monatsmatrix sitzt im Scroll-Wrap.');
    assert.equal(await evaluate(`Boolean(document.querySelector('nav.flz-kap-navigation #flz-kap-prev-month')) && Boolean(document.querySelector('nav.flz-kap-navigation #flz-kap-next-month')) && Boolean(document.querySelector('nav.flz-kap-navigation #flz-kap-month'))`), true, 'Monats-Navigation (prev/next/picker) fehlt.');
    const monthLabel = await evaluate(`document.getElementById('flz-kap-month-label')?.textContent || ''`);
    assert.match(monthLabel, /\p{L}+\s\d{4}/u, `Monats-Label muss „Monat Jahr“ zeigen, Ist: ${monthLabel}`);
    const headerInfo = await evaluate(`(() => { const ths = Array.from(document.querySelectorAll('#flz-kap-month-table thead th')); return { count: ths.length, first: ths[1]?.textContent.trim() || '', firstTitle: ths[1]?.getAttribute('title') || '', weekendCount: ths.filter(t => t.classList.contains('flz-kap-weekend')).length, stickyFirst: getComputedStyle(ths[0]).position }; })()`);
    assert.ok(headerInfo.count >= 29, `Tag-Spalten fehlen (${headerInfo.count}).`);
    assert.match(headerInfo.first, /\p{L}+\.?,?\s*\d{2}\.\d{2}\./u, `Tag-Spalte muss Wochentag+Datum zeigen, Ist: ${headerInfo.first}`);
    assert.ok(headerInfo.firstTitle.length > 0, 'Tag-Spalte braucht ein Titel-Attribut mit vollem Datum.');
    assert.ok(headerInfo.weekendCount > 0, 'Wochenend-Spalten müssen markiert sein.');
    assert.equal(headerInfo.stickyFirst, 'sticky', 'Erste Spalte (Assistenz) muss sticky sein.');
    // Navigation: ein Monat vor und zurück ändert Label und Datum
    const labelBefore = monthLabel;
    await evaluate(`document.getElementById('flz-kap-prev-month').click()`);
    await waitFor(`(document.getElementById('flz-kap-month-label')?.textContent || '') !== ${JSON.stringify(labelBefore)}`, 'Monats-Label nach prev', 10000);
    const labelPrev = await evaluate(`document.getElementById('flz-kap-month-label')?.textContent || ''`);
    assert.notEqual(labelPrev, labelBefore, 'prev ändert das Monats-Label.');
    await evaluate(`document.getElementById('flz-kap-next-month').click()`);
    await waitFor(`document.getElementById('flz-kap-month-label')?.textContent === ${JSON.stringify(labelBefore)}`, 'Monats-Label nach next', 10000);

    assert.equal(await evaluate(`Boolean(document.getElementById('flz-kap-bulk-table'))`), true, 'Erfassungsmaske fehlt.');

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
