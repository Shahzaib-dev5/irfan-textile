// Run after FABRIC_BROWSER_FIXTURES=1 ProcessingFabricFlowTest and npm run build.
// Uses synthetic test HTML only; never signs in to or writes to the application DB.
import assert from 'node:assert/strict';
import { createServer } from 'node:http';
import { spawn } from 'node:child_process';
import { existsSync, readFileSync, mkdirSync, writeFileSync } from 'node:fs';
import { resolve, join, extname, sep } from 'node:path';

const root = resolve(import.meta.dirname, '../..');
const fixtures = join(root, 'storage/framework/testing/fabric-browser');
const publicRoot = join(root, 'public');
const browser = process.env.PROCESSING_BROWSER || [
    'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
    'C:/Program Files/Google/Chrome/Application/chrome.exe',
].find(existsSync);
assert.ok(browser, 'Set PROCESSING_BROWSER to a compatible Chromium executable.');
for (const kind of ['out','in','grouped-in']) assert.ok(existsSync(join(fixtures,kind+'.html')), 'Export PHPUnit browser fixtures first: '+kind);
const pause = (ms) => new Promise((r) => setTimeout(r,ms));
const server = createServer((req,res) => {
    const pathname = new URL(req.url,'http://127.0.0.1').pathname;
    const fixture = /^\/(out|in|grouped-in)\.html$/.exec(pathname);
    if (fixture) {
        const origin='http://127.0.0.1:'+server.address().port;
        const html=readFileSync(join(fixtures,fixture[1]+'.html'),'utf8').replace(/https?:\/\/[^/"\s<>]+/g,origin);
        res.writeHead(200,{'content-type':'text/html; charset=utf-8'}); res.end(html); return;
    }
    const path=resolve(publicRoot,'.'+decodeURIComponent(pathname));
    if (!path.startsWith(publicRoot+sep) || !existsSync(path)) { res.writeHead(404);res.end();return; }
    res.writeHead(200,{'content-type':({'.js':'text/javascript','.css':'text/css','.woff2':'font/woff2','.woff':'font/woff'})[extname(path)]||'application/octet-stream'});
    res.end(readFileSync(path));
});
await new Promise((r)=>server.listen(0,'127.0.0.1',r));
const origin='http://127.0.0.1:'+server.address().port;
const profile=join(fixtures,'chromium-'+Date.now()); mkdirSync(profile,{recursive:true});
const child=spawn(browser,['--headless=new','--disable-gpu','--no-first-run','--no-default-browser-check','--disable-extensions','--disable-background-networking','--disable-component-update','--remote-debugging-port=0','--user-data-dir='+profile,'about:blank'],{windowsHide:true,stdio:['ignore','ignore','pipe']});
let socket; let browserLog='';
child.stderr.on('data', chunk=>{browserLog+=chunk.toString();});
const deadline=setTimeout(()=>{console.error('Browser smoke timed out. '+browserLog.slice(-2000)); child.kill(); server.closeAllConnections(); server.close(); process.exitCode=1; if(socket)socket.close();},60000);
try {
    const active=join(profile,'DevToolsActivePort');
    for(let i=0;i<200&&!existsSync(active);i++) await pause(100);
    assert.ok(existsSync(active),'Chromium did not start.');
    const port=readFileSync(active,'utf8').split('\n')[0].trim();
    console.log('Chromium debugger ready on '+port);
    const pages=await fetch('http://127.0.0.1:'+port+'/json/list',{signal:AbortSignal.timeout(10000)}).then(r=>r.json());
    socket=new WebSocket(pages.find(p=>p.type==='page').webSocketDebuggerUrl);
    await Promise.race([new Promise((r,j)=>{socket.onopen=r;socket.onerror=j;}),pause(10000).then(()=>{throw new Error('Debugger socket timeout');})]);
    console.log('Debugger connected');
    const pending=new Map(); let next=1; const errors=[];
    socket.onmessage=(event)=>{
        const m=JSON.parse(event.data);
        if(m.id){const p=pending.get(m.id);pending.delete(m.id);if(p){if(m.error)p.reject(new Error(JSON.stringify(m.error)));else p.resolve(m.result);}}
        if(m.method==='Runtime.exceptionThrown')errors.push(m.params.exceptionDetails.text+': '+(m.params.exceptionDetails.exception?.description||''));
        if(m.method==='Runtime.consoleAPICalled'&&['error','warning'].includes(m.params.type))errors.push(m.params.args.map(a=>a.value||a.description||'').join(' '));
    };
    const send=(method,params={})=>new Promise((resolve,reject)=>{const id=next++;const timeout=setTimeout(()=>{pending.delete(id);reject(new Error('Debugger command timeout: '+method));},10000);pending.set(id,{resolve:(r)=>{clearTimeout(timeout);resolve(r);},reject:(e)=>{clearTimeout(timeout);reject(e);}});socket.send(JSON.stringify({id,method,params}));});
    const evaluate=async(expression)=>{const r=await send('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw new Error(r.exceptionDetails.exception?.description||r.exceptionDetails.text);return r.result.value;};
    const waitFor=async(expression)=>{for(let i=0;i<100;i++){if(await evaluate(expression))return;await pause(100);}throw new Error('Browser timeout: '+expression);};
    console.log('Browser protocol: '+JSON.stringify(await send('Browser.getVersion')));
    await send('Page.enable');await send('Runtime.enable');
    await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1000,deviceScaleFactor:1,mobile:false});
    const open=async(kind)=>{console.log('Checking '+kind);await send('Page.navigate',{url:origin+'/'+kind+'.html'});await waitFor("document.readyState==='complete' && window.Alpine && document.querySelector('#processing-sidebar-links')");if(['dispatch','receipt','bill'].includes(kind))await waitFor("document.getElementsByName('lines[0]["+({dispatch:'source_stock_position_id',receipt:'processing_dispatch_line_id',bill:'processing_receipt_line_id'})[kind]+"]')[0]?.options.length>1");};
    const input=async(name,value)=>{await evaluate(`(()=>{const el=document.getElementsByName(${JSON.stringify(name)})[0];if(!el)throw Error('Missing input');el.value=${JSON.stringify(value)};el.dispatchEvent(new Event(el.tagName==='SELECT'?'change':'input',{bubbles:true}));})()`);await pause(50);};
    for(const kind of ['out','in','grouped-in']) {
        await open(kind);
        assert.ok(await evaluate("getComputedStyle(document.body).fontFamily.includes('Inter')"), 'Compiled stylesheet must be loaded');
        if(kind==='out') {
            const vendor=await evaluate("document.querySelector('[name=vendor_party_role_id] option:nth-child(2)').value");
            await input('vendor_party_role_id',vendor);
            const cap=await evaluate("[...document.querySelector('[name=vendor_service_id]').options].find(o=>o.value&&!o.disabled).value");
            await input('vendor_service_id',cap);
            assert.equal(await evaluate("document.querySelector('[name=agreed_unit_rate_pkr]').value"),'');
            assert.ok(await evaluate("!document.querySelector('[name=agreed_unit_rate_pkr]').required"));
            assert.ok(await evaluate("document.querySelector('[name=cut_piece_quantity]').closest('fieldset').disabled"));
            await evaluate("document.querySelector('[name=cut_before_dispatch]').click()");
            await pause(100);
            assert.ok(await evaluate("!document.querySelector('[name=cut_piece_quantity]').closest('fieldset').disabled"));
            await input('cut_piece_quantity','20');
            assert.ok(await evaluate("document.querySelector('[name=cut_piece_quantity]').checkValidity()"));
            await input('cut_retained_meters','100');
            await input('agreed_unit_rate_pkr','7.25');
            await input('document_date','2026-11-18');
            assert.equal(await evaluate("document.querySelector('[name=agreed_unit_rate_pkr]').value"),'7.25');
            assert.ok(await evaluate("[...document.querySelector('[name=vendor_service_id]').options].filter(o=>o.value&&!o.disabled).length>0"));
        } else if (kind === 'grouped-in') {
            const [shirt, dupatta] = await evaluate("Array.from(document.querySelectorAll('input[name$=\"[processing_dispatch_line_id]\"]'), field => field.name.replace('[processing_dispatch_line_id]', ''))");
            assert.ok(shirt && dupatta && shirt !== dupatta);
            await input(`${shirt}[output_quantity]`, '62');
            await input(`${dupatta}[return_unit_code]`, 'PCS');
            await input(`${dupatta}[output_quantity]`, '15');
            await input(`${dupatta}[output_source_equivalent_quantity]`, '29');
            const getReceiptFields = "Object.fromEntries(new FormData(document.querySelector('[name=processing_dispatch_document_id]').form))";
            const grouped = await evaluate(getReceiptFields);
            assert.equal(grouped[`${shirt}[output_quantity]`], '62');
            assert.equal(grouped[`${dupatta}[output_quantity]`], '15');
            assert.equal(grouped[`${shirt}[output_source_equivalent_quantity]`], undefined);
            assert.equal(grouped[`${dupatta}[output_source_equivalent_quantity]`], '29');
            await evaluate(`document.getElementsByName(${JSON.stringify(`${dupatta}[output_quantity]`)})[0].closest('section').querySelector('input[type=checkbox]').click()`);
            await waitFor(`document.getElementsByName(${JSON.stringify(`${dupatta}[output_quantity]`)})[0].closest('fieldset').disabled`);
            const partial = await evaluate(getReceiptFields);
            assert.equal(partial[`${shirt}[output_quantity]`], '62');
            assert.equal(partial[`${dupatta}[processing_dispatch_line_id]`], undefined);
        } else {
            assert.ok(await evaluate("document.querySelector('[name=next_vendor_party_role_id]').closest('fieldset').disabled"));
            assert.equal(await evaluate("document.querySelector('#fabric-return-stock-unit').value"),'M');
            await waitFor("!!document.querySelector('#fabric-include-incomplete').getClientRects().length");
            await evaluate("document.querySelector('#fabric-include-incomplete').click()");
            await waitFor("document.querySelector('[name=return_unit_code]').value==='MIXED'");
            assert.equal(await evaluate("document.querySelector('#fabric-return-stock-unit').value"),'SUIT');
            assert.ok(await evaluate("!document.querySelector('#fabric-incomplete-sets').disabled"));
            const selectStockUnit = async (unit) => {
                await evaluate(`(()=>{const select=document.querySelector('#fabric-return-stock-unit');select.value=${JSON.stringify(unit)};select.dispatchEvent(new Event('change',{bubbles:true}));})()`);
                await waitFor(`document.querySelector('[name=return_unit_code]').value===${JSON.stringify(unit)}`);
            };
            await selectStockUnit('PCS');
            assert.ok(await evaluate("!document.querySelector('[name=output_source_equivalent_quantity]').closest('fieldset').disabled"));
            assert.equal(await evaluate("document.querySelector('[name=output_quantity]').step"),'1');
            await input('output_quantity','12');
            assert.ok(await evaluate("document.querySelector('[name=output_quantity]').checkValidity()"));
            await selectStockUnit('SUIT');
            await input('output_quantity','23');
            await input('output_source_equivalent_quantity','48');
            await waitFor("!!document.querySelector('#fabric-include-incomplete').getClientRects().length");
            await evaluate("document.querySelector('#fabric-include-incomplete').click()");
            await waitFor("document.querySelector('[name=return_unit_code]').value==='MIXED'");
            assert.equal(await evaluate("document.querySelector('#fabric-return-stock-unit').value"),'SUIT');
            await input('incomplete_sets[0][front]','1');
            await evaluate("[...document.querySelectorAll('button')].find(b=>b.textContent.trim()==='Add incomplete set').click()");
            await waitFor("!!document.getElementsByName('incomplete_sets[1][dupatta]')[0]");
            await input('incomplete_sets[1][dupatta]','1');
            const mixed = await evaluate("Object.fromEntries(new FormData(document.querySelector('[name=return_unit_code]').form))");
            assert.equal(mixed.complete_suit_quantity,'23');
            assert.equal(mixed.complete_suit_meters,'48');
            assert.equal(mixed['incomplete_sets[0][front]'],'1');
            assert.equal(mixed['incomplete_sets[1][dupatta]'],'1');
            assert.equal(mixed.output_quantity,undefined);
            await evaluate("[...document.querySelectorAll('button')].filter(b=>b.textContent.trim()==='Remove set').at(-1).click()");
            await waitFor("!document.getElementsByName('incomplete_sets[1][dupatta]').length");
            await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
            await pause(100);
            assert.ok(await evaluate('document.documentElement.scrollWidth<=window.innerWidth+1'), 'Mixed return overflows mobile width');
            await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1000,deviceScaleFactor:1,mobile:false});
            await evaluate("document.querySelector('#fabric-include-incomplete').click()");
            await waitFor("document.querySelector('[name=return_unit_code]').value==='SUIT'");
            const complete = await evaluate("Object.fromEntries(new FormData(document.querySelector('[name=return_unit_code]').form))");
            assert.equal(complete.output_quantity,'23');
            assert.equal(complete.output_source_equivalent_quantity,'48');
            assert.equal(complete['incomplete_sets[0][front]'],undefined);
            await input('disposition','rejected');
            assert.equal(await evaluate("document.querySelector('[name=return_unit_code]').value"),'M');
            assert.ok(await evaluate("document.querySelector('[name=actual_unit_rate_pkr]').closest('fieldset').disabled"));
            await input('disposition','accepted');
            await input('destination','vendor');
            assert.ok(await evaluate("document.querySelector('[name=receiving_location_id]').closest('fieldset').disabled"));
            assert.ok(await evaluate("!document.querySelector('[name=next_vendor_party_role_id]').closest('fieldset').disabled"));
            assert.ok(await evaluate("!new FormData(document.querySelector('[name=return_unit_code]').form).has('receiving_location_id')"));
        }
        await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false}).then(r=>writeFileSync(join(fixtures,kind+'-desktop.png'),Buffer.from(r.data,'base64')));
        await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
        await pause(100);
        const width=await evaluate('({content:document.documentElement.scrollWidth,viewport:window.innerWidth})');
        assert.ok(width.content<=width.viewport+1,kind+' overflows mobile width: '+JSON.stringify(width));
        await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false}).then(r=>writeFileSync(join(fixtures,kind+'-mobile.png'),Buffer.from(r.data,'base64')));
        await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1000,deviceScaleFactor:1,mobile:false});
        console.log('PASS '+kind+': controls, submitted fields and mobile layout');
    }
    assert.deepEqual(errors,[],'Browser JavaScript errors');
    console.log('PASS Fabric Out/In with no browser JavaScript errors');
} catch(error) {
    if(browserLog)console.error(browserLog.slice(-3000));
    throw error;
} finally {
    if(socket?.readyState===1) { socket.send(JSON.stringify({id:999999,method:'Browser.close'})); socket.close(); }
    clearTimeout(deadline); child.kill(); server.closeAllConnections(); server.close();
}
