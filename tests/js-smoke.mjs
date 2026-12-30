import fs from 'node:fs'
const js=fs.readFileSync(new URL('../js/app.js',import.meta.url),'utf8')
const composedTemplate=()=>{const index=fs.readFileSync(new URL("../templates/index.php",import.meta.url),"utf8");return index.replace(/require __DIR__ \. '(\/partials\/[^']+\.php)';/g,(_,p)=>fs.readFileSync(new URL("../templates"+p,import.meta.url),"utf8"));}
const template=composedTemplate()
const routes=fs.readFileSync(new URL('../appinfo/routes.php',import.meta.url),'utf8')
const css=fs.readFileSync(new URL('../css/app.css',import.meta.url),'utf8')
for(const contract of ['Shared.api.ApiClient','Shared.l10n','/api/state','/api/capacities/bulk','capacitiesJson','method: \'POST\'','method: \'DELETE\'','data-cap-id','data-delete','flz-kap-badge','flz-kap-badge-n','type="month"','flz-kap-month-label','flz-kap-navigation','flz-kap-toggle-view','Tage als Zeilen','Tage als Spalten','flz-kap-open-bulk','flz-kap-bulk-dialog','flz-kap-bulk-close','flz-kap-bulk-uid','flz-kap-bulk-suggestions','showModal','aria-haspopup="dialog"','flz-kap-entry','flz-kap-entry-name','Alle Assistenzen','dayEntries','aria-pressed','daysAsRows','renderMonthRows','renderMonthColumns','localStorage','flz-kap-table-wrap','flz-kap-calendar','flz-kap-weekend','monthTitle','weekday','Intl.DateTimeFormat','timeZone','state.timezone','monthDays','renderMonth','renderList','renderBulkRows','saveBulk','reload','esc(','aria-label','flz-kap-suggestions','role="listbox"','role="option"','role="combobox"','aria-expanded','aria-controls','data-uid','truncated','flz-kap-truncated','eingrenzen','flz-kap-hint','hints','entryDate','neu seit','Team ','dpa','flz-kap-dpa-section','flz-kap-dpa','renderDpa','flz-kap-dpa-total','flz-kap-dpa-list','flz-kap-dpa-badge','Stunden-Absicherung','Bruttolohn-Absicherung','Fall','Gesamtkapazität aus DPA-Absicherung:','name="restriction"','input type="checkbox"','input[name=restriction]:checked',"join(',')","join(' + ')","join('+')",'/api/users','type="search"','setTimeout'])if(!js.includes(contract)&&!template.includes(contract))throw new Error(`UI-Vertrag fehlt: ${contract}`)
if(js.includes('prompt(')||js.includes('alert(')||/\bconfirm\s*\(/.test(js))throw new Error('UI-Vertrag verletzt: Browser-Prompts sind nicht erlaubt.')
for(const route of ['/api/state','/api/capacities','/api/capacities/bulk','/api/capacities/{id}','/api/users'])if(!routes.includes(route))throw new Error(`Route fehlt: ${route}`)
if(!css.includes('.flz-kap-badge'))throw new Error('CSS-Vertrag fehlt.')
if(!template.includes('flz-table-wrap')||!template.includes('class="flz-table"')&&!template.includes(' flz-table"'))throw new Error('Template-Vertrag fehlt: Tabellen brauchen flz-table-wrap/flz-table.')
if(!css.includes('#flz-kapazitaet-app { min-height: 100%; padding: 24px; }'))throw new Error('CSS-Vertrag fehlt: App-Root hält nur noch die lokalen Overrides (min-height:100%, padding:24px); Basis-Deklarationen kommen aus shared/app-shell.')
// Shared-Bundle: App-Shell-Basis-CSS, registrierte Shared-Skripte und App-Root-Klasse
const sharedShell=fs.readFileSync(new URL('../js/shared/app-shell.js',import.meta.url),'utf8')
const sharedApi=fs.readFileSync(new URL('../js/shared/api-client.js',import.meta.url),'utf8')
if(!sharedShell.includes('.flz-app-shell{')||!sharedShell.includes('width:100%')||!sharedShell.includes('overflow-y:auto'))throw new Error('shared/app-shell.js muss die App-Root-Basisregel liefern.')
if(!sharedApi.includes('requesttoken')||!sharedApi.includes('ApiClient'))throw new Error('shared/api-client.js muss requesttoken-Header und ApiClient liefern.')
for(const reg of ["script('flz_kapazitaet','shared/api-client')","script('flz_kapazitaet','shared/l10n')","script('flz_kapazitaet','shared/app-shell')","script('flz_kapazitaet','shared/components')"])if(!template.includes(reg))throw new Error(`index.php registriert ${reg} nicht.`)
if(!template.includes('<main id="flz-kapazitaet-app" class="flz-app-shell"'))throw new Error('App-Root braucht id="flz-kapazitaet-app" class="flz-app-shell".')
console.log('js-smoke: OK')

if (routes.includes('/api/export.csv') || js.includes('/api/export.csv') || template.includes('flz-kap-csv')) throw new Error('CSV-Export darf nicht angeboten werden.')
