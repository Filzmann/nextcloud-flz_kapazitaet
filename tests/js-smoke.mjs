import fs from 'node:fs'
const js=fs.readFileSync(new URL('../js/app.js',import.meta.url),'utf8')
const composedTemplate=()=>{const index=fs.readFileSync(new URL("../templates/index.php",import.meta.url),"utf8");return index.replace(/require __DIR__ \. '(\/partials\/[^']+\.php)';/g,(_,p)=>fs.readFileSync(new URL("../templates"+p,import.meta.url),"utf8"));}
const template=composedTemplate()
const routes=fs.readFileSync(new URL('../appinfo/routes.php',import.meta.url),'utf8')
const css=fs.readFileSync(new URL('../css/app.css',import.meta.url),'utf8')
for(const contract of ['requesttoken','OC.generateUrl','/apps/flz_kapazitaet','/api/state','/api/capacities/bulk','capacitiesJson','method: \'POST\'','method: \'DELETE\'','data-cap-id','data-delete','flz-kap-badge','flz-kap-badge-n','type="month"','flz-kap-month-label','flz-kap-navigation','flz-kap-toggle-view','Tage als Zeilen','Tage als Spalten','flz-kap-open-bulk','flz-kap-bulk-dialog','flz-kap-bulk-close','flz-kap-bulk-uid','flz-kap-bulk-suggestions','showModal','aria-haspopup="dialog"','flz-kap-entry','flz-kap-entry-name','Alle Assistenzen','dayEntries','aria-pressed','daysAsRows','renderMonthRows','renderMonthColumns','localStorage','flz-kap-table-wrap','flz-kap-calendar','flz-kap-weekend','monthTitle','weekday','Intl.DateTimeFormat','timeZone','state.timezone','monthDays','renderMonth','renderList','renderBulkRows','saveBulk','reload','esc(','aria-label','flz-kap-suggestions','role="listbox"','role="option"','role="combobox"','aria-expanded','aria-controls','data-uid','truncated','flz-kap-truncated','eingrenzen','flz-kap-hint','hints','entryDate','neu seit','Team ','dpa','name="restriction"','input type="checkbox"','input[name=restriction]:checked',"join(',')","join(' + ')","join('+')",'/api/users','type="search"','setTimeout'])if(!js.includes(contract)&&!template.includes(contract))throw new Error(`UI-Vertrag fehlt: ${contract}`)
if(js.includes('prompt(')||js.includes('alert(')||/\bconfirm\s*\(/.test(js))throw new Error('UI-Vertrag verletzt: Browser-Prompts sind nicht erlaubt.')
for(const route of ['/api/state','/api/capacities','/api/capacities/bulk','/api/capacities/{id}','/api/users'])if(!routes.includes(route))throw new Error(`Route fehlt: ${route}`)
if(!css.includes('.flz-kap-badge')||!css.includes('.table-scroll'))throw new Error('CSS-Vertrag fehlt.')
console.log('js-smoke: OK')

if (routes.includes('/api/export.csv') || js.includes('/api/export.csv') || template.includes('flz-kap-csv')) throw new Error('CSV-Export darf nicht angeboten werden.')
