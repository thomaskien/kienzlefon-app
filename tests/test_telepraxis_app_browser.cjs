/* Real-browser checks against a temporary PHP site and synthetic middleware. */
const { chromium } = require('playwright');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { spawn } = require('node:child_process');
const net = require('node:net');
const http = require('node:http');
const { randomBytes } = require('node:crypto');

async function checkSmsTemplates(page) {
    const article = page.locator('#left-column article[data-entry-file="example.json"]');
    const editor = article.locator('.sms-editor');
    const draft = editor.locator('textarea');
    const modal = page.locator('#sms-template-dialog');
    const save = modal.locator('button[type=submit]');
    await article.locator('[data-toggle-sms]').click();
    await draft.fill('Bitte anrufen. 😀');
    await editor.locator('[data-template-new]').click();
    await modal.locator('input').fill('Rückruf <Test>');
    await save.click();
    await editor.locator('[data-template-use]').waitFor();
    assert.equal(await editor.locator('[data-template-use]').textContent(), 'Rückruf <Test>');
    assert.equal(await editor.locator('.sms-count').textContent(), '17 / 70');
    await draft.fill('Freier Entwurf');
    await editor.locator('[data-template-edit]').click();
    await modal.locator('textarea').fill('Neuer Text');
    await save.click();
    await editor.locator('[data-template-use][title="Neuer Text"]').waitFor();
    assert.equal(await draft.inputValue(), 'Freier Entwurf');
    await editor.locator('[data-template-use]').click();
    assert.equal(await draft.inputValue(), 'Neuer Text');
    await draft.fill('Individuell geändert');
    await draft.evaluate(el => el.setSelectionRange(2, 6));
    const url = new URL('telepraxis-sms-api.php', page.url()).href;
    const res = await page.request.post(url, {data: {op:'template_save', name:'Extern', text:'Zweite Vorlage'}});
    assert.equal(res.status(), 200);
    await editor.locator('[data-template-use]').nth(1).waitFor();
    assert.deepEqual(await draft.evaluate(el => [document.activeElement === el, el.selectionStart, el.selectionEnd]), [true,2,6]);
    await page.setViewportSize({width:390, height:850});
    assert.ok(await editor.evaluate(el => el.scrollWidth <= el.clientWidth));
    await page.setViewportSize({width:1600, height:1000});
    page.once('dialog', confirm => confirm.dismiss());
    await editor.locator('[data-template-delete]').first().click();
    assert.equal(await editor.locator('[data-template-use]').count(), 2);
    page.once('dialog', confirm => confirm.accept());
    await editor.locator('[data-template-delete]').first().click();
    await editor.locator('[data-template-use][title="Neuer Text"]').waitFor({state:'detached'});
    assert.equal(await draft.inputValue(), 'Individuell geändert');
    assert.equal(await editor.locator('[data-template-use]').textContent(), 'Extern');
    await editor.locator('[data-toggle-sms]').click();
}

async function checkCallbackGroup(page, site, reload) {
    const inbox = path.join(site, 'inbox');
    const first = path.join(inbox, 'first-call.json');
    const second = path.join(inbox, 'second-call.json');
    const writeCall = (file, telefon, name, time, dringend) => fs.writeFileSync(file, JSON.stringify({
        received_at: '2026-10-12T' + time + ':00+02:00',
        payload: {typ:'rueckruf_details', telefon, nachname:name, grund:'Rückruf ' + name},
        app: {status:'neu', dringend}
    }));
    writeCall(second, '030 55501999', 'Zweiter', '10:12', true);
    writeCall(first, '+49 30 55501999', 'Erster', '09:01', false);
    try {
        await reload();
        const summary = page.locator('#middle-body article.call-summary.urgent');
        assert.match(await summary.locator('.call-badge').textContent(), /2 Anrufe/);
        assert.match(await summary.locator('.call-warning').textContent(), /Unterschiedliche Patientennamen/);
        await summary.locator('[data-status="in_bearbeitung"]').click();
        const group = page.locator('#left-column .call-group');
        await group.waitFor();
        assert.deepEqual(await group.locator('article').evaluateAll(cards => cards.map(c => c.dataset.entryFile)),
            ['first-call.json', 'second-call.json']);
        await group.locator('[data-status="neu"]').click();
        await summary.waitFor();
        for (const file of [first, second]) assert.equal(JSON.parse(fs.readFileSync(file)).app.status, 'neu');
        await summary.locator('[data-status="in_bearbeitung"]').click();
        await group.locator('[data-entry-file="second-call.json"] [data-status="abgeschlossen"]').click();
        await group.waitFor({state:'detached'});
        assert.equal(JSON.parse(fs.readFileSync(second)).app.status, 'abgeschlossen');
        assert.equal(JSON.parse(fs.readFileSync(first)).app.status, 'in_bearbeitung');
        assert.equal(await page.locator('[data-summary-key="dringend"] strong').textContent(), '0');
    } finally {
        fs.unlinkSync(first);
        fs.unlinkSync(second);
        await reload();
    }
}

async function checkCompletedCards(context, base, initialList, callId) {
    // A long completed list must scroll without squeezing recordings or actions into the next card.
    const completedPage = await context.newPage();
    const sample = initialList.entries.find(item => item.file === callId + '.json');
    const completed = Array.from({length: 15}, (_, i) => ({
        ...sample, file: `completed-${i}.json`, status: 'abgeschlossen', urgent: i === 0,
    }));
    await completedPage.route('**/telepraxis-app.php?ajax=list*', route =>
        route.fulfill({json: {...initialList, entries: completed}}));
    await completedPage.goto(base);
    const cards = completedPage.locator('#right-body > .card');
    await cards.last().waitFor();
    assert.equal(await cards.count(), 15);
    const assertCardLayout = async () => {
        assert.ok(await cards.evaluateAll(items => {
            const list = items[0].parentElement;
            return list.scrollHeight > list.clientHeight && items.every(card =>
                card.querySelector('.actions').getBoundingClientRect().bottom <= card.getBoundingClientRect().bottom);
        }), 'Alle Aktionen bleiben innerhalb ihrer Karte in Abgeschlossen');
    };
    await assertCardLayout();
    await cards.first().locator('[data-toggle-recordings]').click();
    assert.equal(await cards.first().locator('audio[controls]').count(), 3);
    await assertCardLayout();
    await cards.last().locator('[data-action="soft_delete"]').scrollIntoViewIfNeeded();
    assert.ok(await completedPage.locator('#right-body').evaluate(list => list.scrollTop > 0));
    await completedPage.close();
}

async function checkCallNotices(browser, site, base) {
    const page = await browser.newPage();
    await page.route(base, route => route.fulfill({ contentType:'text/html', body:`
        <input type="checkbox"><details><summary>Telefon</summary><div data-nst-list></div></details>
        <dialog id="phone-sheet"></dialog><div id="telephony-calls"></div>` }));
    await page.goto(base);
    await page.clock.install({time:new Date('2026-01-01T10:00:00Z')});
    await page.clock.pauseAt(new Date('2026-01-01T10:01:00Z'));
    await page.addScriptTag({path:path.join(site, 'telepraxis-telephony.js')});
    await page.evaluate(() => {
        localStorage.setItem('kienzlefon_telephony_enabled', '1');
        const phone = new KienzlefonTelephony(document.querySelector('input'), document.querySelector('details'),
            () => '201', null, null, null, (node, html) => { node.innerHTML = html; });
        phone.version = 2;
        phone.station = '201';
        phone.desk = {client_id:'201', calls:[], outgoing:[
            {call_id:'c1',request_id:'d1',number:'201',phase:'failed',reason:'busy',created_at:'2026-01-01T09:59:00Z'}
        ], transfers:[
            {transfer_id:'t1',target:'202',phase:'target_connected'},
            {transfer_id:'t2',target:'203',phase:'returned'},
            {transfer_id:'t3',target:'204',phase:'consulting',mode:'attended',can_cancel:true,allowed_actions:['cancel']}
        ]};
        // Keep the synthetic desk fresh while the app repaints the same results.
        phone.paint = () => { phone.deskAt = performance.now(); phone.paintCalls(); };
        phone.paint();
        window.testPhone = phone;
    });
    const close = page.getByRole('button', {name:'Meldung schließen'});
    assert.equal(await close.count(), 3);
    await page.locator('.call-bubble').filter({hasText:'203'}).locator('[data-dismiss]').evaluate(b => b.click());
    await page.clock.runFor(29999);
    assert.equal(await close.count(), 2);
    assert.equal(await page.getByText('Zurück beim Anrufer').count(), 0);
    await page.clock.runFor(1);
    assert.equal(await close.count(), 0);
    await page.clock.runFor(2000);
    assert.equal(await page.locator('.call-bubble').count(), 1);
    assert.equal(await page.locator('[data-control=cancel]').isEnabled(), true);
    await page.evaluate(() => {
        testPhone.desk.transfers[2].phase = 'failed';
        testPhone.desk.transfers[2].can_cancel = false;
        testPhone.paint();
    });
    assert.equal(await close.count(), 1);
    await page.clock.runFor(30000);
    assert.equal(await page.locator('.call-bubble').count(), 0);
    await page.close();
}

(async () => {
    const root = path.resolve(__dirname, '..');
    const site = fs.mkdtempSync(path.join(os.tmpdir(), 'kienzlefon-v36-'));
    const config = fs.mkdtempSync(path.join(os.tmpdir(), 'kienzlefon-telephony-test-'));
    let server, browser, middleware;
    try {
        fs.mkdirSync(path.join(site, 'inbox'));
        fs.mkdirSync(path.join(site, 'sessions'));
        for (const name of ['telepraxis-app.php', 'telepraxis-sms.php', 'telepraxis-sms-api.php', 'telepraxis-sms-queue.php', 'telepraxis-telephony.js', 'telepraxis-telephony.php', 'telepraxis-telephony-schema.json']) {
            fs.copyFileSync(path.join(root, name), path.join(site, name));
        }
        let source = fs.readFileSync(path.join(site, 'telepraxis-app.php'), 'utf8');
        source = source.replace('const TELEPRAXIS_T2MED_ENABLED = false;', 'const TELEPRAXIS_T2MED_ENABLED = true;')
            .replace(/const TELEPRAXIS_ADMIN_PASSWORD = .*?;/, "const TELEPRAXIS_ADMIN_PASSWORD = 'integration-admin';")
            .replace("const TELEPRAXIS_T2MED_BASE_URL = '';", "const TELEPRAXIS_T2MED_BASE_URL = 'http://middleware.example:8765';")
            .replace("const TELEPRAXIS_RECORDINGS_BASE_URL = '';", "const TELEPRAXIS_RECORDINGS_BASE_URL = 'recordings';");
        fs.writeFileSync(path.join(site, 'telepraxis-app.php'), source);
        const smsFile = path.join(site, 'telepraxis-sms.php');
        const smsSettings = path.join(config, 'sms-config.json');
        fs.writeFileSync(smsFile, fs.readFileSync(smsFile,'utf8').replace("'sms-credentials.json'", JSON.stringify(smsSettings)));
        fs.writeFileSync(smsSettings, JSON.stringify({default_provider:'queue', queue:{delivery_provider:'fritz', database_path:path.join(config,'outbox.sqlite')}}));
        const entry = {
            received_at: '2026-10-12T09:00:00+02:00',
            payload: {typ: 'rueckruf_details', vorname: 'Erika', nachname: 'Beispiel', telefon: '+493055501111', id: '+493055501112', grund: 'Bitte um Rückruf.', zusammenfassung: 'Synthetischer Testvorgang.'},
            app: {rufnummernaufloesung: [{nummer:'+493055501111', status:'mehrere_treffer', treffer:[
                {patientennummer:55, name:'Erika Marie von der Weide', vorname:'Erika Marie', nachname:'von der Weide', geburtsdatum:'1980-03-02'},
                {patientennummer:56, name:'Leo Muster', vorname:'Leo', nachname:'Muster', geburtsdatum:null}]}],
                status: 'in_bearbeitung', status_updated_benutzer: 'Julia', status_updated_arbeitsplatz: 'anderer-platz', comments: []},
        };
        fs.writeFileSync(path.join(site, 'inbox', 'example.json'), JSON.stringify(entry));
        // Keep the two independent work lists separate even with callback grouping.
        const other = structuredClone(entry);
        other.payload.telefon = other.app.rufnummernaufloesung[0].nummer = '+493055501114';
        other.app.status_updated_benutzer = 'Anna';
        other.app.status_updated_arbeitsplatz = 'empfang-1';
        fs.writeFileSync(path.join(site, 'inbox', 'other.json'), JSON.stringify(other));
        const fixtures = JSON.parse(fs.readFileSync(path.join(root, 'docs/telefonie-v1/fixtures.json'))).fixtures;
        const fixture = name => structuredClone(fixtures.find(item => item.name === name).body);
        const token = randomBytes(32).toString('hex');
        const tokenFile = path.join(config, 'token');
        fs.writeFileSync(tokenFile, token, {mode: 0o600});
        const deskToken=randomBytes(32).toString('hex'), lookupToken=randomBytes(32).toString('hex');
        const workOrders=[], lookupNumbers=[];
        let activeJob=false, aiEnabled=false, lookupDown=false;
        let overviewName = 'overview-current';
        let commands = [], confirm = false, lookups = [], answered = false;
        let paired = false, normal203 = true, revision203 = 17, routingGranted = true;
        let checkExtensionLayout = false;
        let deskV2 = null, loseResponse = false, lastLookupId = null;
        let directory=false, stamp, selected=null, selections=0, releases=0, deskFailure=false;
        let refuseSelection=false, refused=0, selectedGdt=false;
        let binding = null, overviewDown = false, deskReads = 0;
        middleware = http.createServer(async (req, res) => {
            res.setHeader('Content-Type', 'application/json');
            if (req.url?.startsWith('/api/v1/practice/')) {
                const action=req.url.split('/').at(-1);
                if (req.headers.authorization !== 'Bearer '+(action==='lookup'?lookupToken:deskToken)) {res.writeHead(401).end('{}');return;}
                const chunks=[]; for await (const chunk of req) chunks.push(chunk);
                const input=JSON.parse(Buffer.concat(chunks));
                const chosen=req.headers['x-kienzlefon-workplace'];
                if (directory && action!=='lookup') {
                    assert.equal(chosen,undefined);
                    assert.equal(input.client_id,undefined);
                    assert.equal(req.headers['x-kienzlefon-gdt-extension'],undefined);
                    if (action!=='capabilities' || input.extension) {
                        assert.equal(req.headers['x-kienzlefon-pbx-id'],'praxis-a');
                        assert.match(req.headers['x-kienzlefon-user'],/^[0-9a-f]{64}$/);
                    }
                    if (action==='select-phone') {
                        if (refuseSelection) {
                            refused++;
                            return res.writeHead(409).end(JSON.stringify({error:{code:'phone_removed'}}));
                        }
                        selected=input.extension;
                        selections++;
                        stamp=randomBytes(32).toString('hex');
                    } else if (input.extension) {
                        assert.equal(req.headers['x-kienzlefon-selection'],stamp);
                        assert.equal(input.extension,selected);
                    }
                    if (action==='release-phone') {selected=null; releases++;}
                    if (['select-phone','release-phone','capabilities'].includes(action)) {
                        const ext=action==='capabilities' ? input.extension || null : selected;
                        return res.end(JSON.stringify({call_control_version:2,phone_selection:'directory',extension:ext,
                            directory_available:true,phone_bound:!!ext,desk_available:!!ext,reason_code:ext ? null : 'phone_unselected',
                            permissions:['read','dial','transfer'],gdt_available:!!ext,gdt_reason_code:ext ? null : 'gdt_unassigned',
                            ...(selectedGdt?{gdt_mode:'selected_extension'}:{}),
                            ...(action==='select-phone'?{selection:stamp}:{})}));
                    }
                    if (action==='patient') {
                        assert.ok(selectedGdt && selected);
                        assert.equal(input.extension,selected);
                        assert.deepEqual(Object.keys(input).sort(),['extension','number','patient_number','request_id']);
                        workOrders.push(input);
                        return res.end(JSON.stringify({request_id:input.request_id,gdt_extension:selected,status:'sent'}));
                    }
                    if (action==='desk') {
                        if (deskFailure) return res.writeHead(503).end(JSON.stringify({error:{code:'state_unavailable'}}));
                        const extensions=deskV2.extensions.map(e=>({...e,own_phone:e.id===selected,
                            click_to_dial_source:e.id===selected,transfer_target:e.id!==selected,dial:e.id!==selected}));
                        return res.end(JSON.stringify({...deskV2,client_id:undefined,extension:selected,extensions}));
                    }
                    workOrders.push(input);
                    return res.end(JSON.stringify({request_id:input.request_id,extension:selected,state:'accepted'}));
                }
                if (deskV2 && ['201','300'].includes(chosen)) {
                    assert.equal(req.headers['x-kienzlefon-pbx-id'],'praxis-a');
                    if (action==='capabilities') {
                        assert.deepEqual(input,{abfrage:'telefonie'});
                        res.end(JSON.stringify({call_control_version:2,directory_available:true,workplace_bound:true,desk_available:true,reason_code:null}));
                        return;
                    }
                    assert.equal(input.client_id,chosen);
                    assert.equal(input.phone_extension,undefined);
                    if (action==='desk') {
                        const extensions=deskV2.extensions.map(e=>({...e,own_phone:e.id===chosen,
                            click_to_dial_source:e.id===chosen,transfer_target:e.id!==chosen,dial:e.id!==chosen}));
                        // A pending desk or contacts poll may arrive after removal.
                        const own=extensions.find(e=>e.own_phone);
                        if (!own) return res.writeHead(403).end(JSON.stringify({error:{code:'client_forbidden'}}));
                        res.end(JSON.stringify({...deskV2,client_id:chosen,extension:chosen,
                            label:own.label,extensions}));
                        return;
                    }
                    workOrders.push(input);
                    res.end(JSON.stringify({request_id:input.request_id,state:'accepted'}));
                    return;
                }
                if (action==='capabilities') {
                    assert.deepEqual(input,{abfrage:'telefonie'});
                    if (deskV2 && chosen === undefined) {
                        res.end(JSON.stringify({call_control_version:2,directory_available:true,workplace_bound:false,
                            desk_available:false,reason_code:'workplace_unassigned'}));
                        return;
                    }
                    if (deskV2) {
                        const unbound=binding?.reason_code==='workplace_unassigned';
                        assert.equal(req.headers['x-kienzlefon-pbx-id'],unbound ? undefined : 'praxis-a');
                        assert.equal(req.headers['x-kienzlefon-workplace'],unbound ? undefined : 'laptop');
                        res.end(JSON.stringify({call_control_version:2,...binding}));
                    }
                    else res.writeHead(400).end(JSON.stringify({error:{code:'unknown_client'}}));
                    return;
                }
                if (deskV2 && action!=='lookup') {
                    assert.equal(req.headers['x-kienzlefon-pbx-id'],'praxis-a');
                    assert.equal(req.headers['x-kienzlefon-workplace'],'laptop');
                    assert.equal(input.client_id,'laptop');
                    if (action==='desk') { deskReads++; res.end(JSON.stringify(deskV2)); return; }
                    if (action==='request') lastLookupId=input.request_id;
                    else workOrders.push(input);
                    if (loseResponse) { loseResponse=false; res.writeHead(503).end('{}'); return; }
                    res.end(JSON.stringify({request_id:input.request_id,state:'accepted'}));
                    return;
                }
                if (action==='lookup') {
                    if (input.abfrage === 'namensfelder') { res.end(JSON.stringify({namensfelder:true})); return; }
                    lookupNumbers.push(input.number);
                    if (lookupDown && input.number==='+493055502222') { res.writeHead(503).end('{}'); return; }
                    res.end(JSON.stringify({status:'ambiguous',namensfelder:true,treffer:[
                        {patientennummer:55,name:'Erika Muster',vorname:'Erika',nachname:'Muster',geburtsdatum:'1980-03-02'},
                        {patientennummer:57,name:'Leo Muster',vorname:'Leo',nachname:'Muster',geburtsdatum:null}]}));
                } else if(action==='desk') {
                    res.end(JSON.stringify({client_id:input.client_id,extension:'201',calls:[
                        {id:'demo-call',state:'connected',name:'Test Anruf',number:'03055501',can_transfer:!activeJob,
                            treffer:[{patientennummer:42,name:'Test Anruf',vorname:'Test',nachname:'Anruf'}]},
                        {id:'incoming',state:answered?'connected':'ringing',name:'',number:'03055502',can_transfer:false,
                            treffer:[{patientennummer:55,name:'Erika Muster',vorname:'Erika',nachname:'Muster',geburtsdatum:'1980-03-02'},
                                {patientennummer:57,name:'Leo Muster',vorname:'Leo',nachname:'Muster'}, {patientennummer:58,name:'Mia Muster',vorname:'Mia',nachname:'Muster'}]},
                        {id:'unknown-call',state:answered?'connected':'ringing',name:'',number:'01701234567',treffer:[],can_transfer:false}],
                        transfers:activeJob?[{request_id:'test-job',phase:'consulting',target:'202',mode:'attended',can_cancel:true,can_complete:true}]:[]}));
                } else {
                    workOrders.push(input);
                    activeJob=action==='transfer' && input.mode==='attended';
                    res.end(JSON.stringify({message:'Testauftrag angenommen.'}));
                }
                return;
            }
            if (req.headers.authorization !== `Bearer ${token}`) { res.writeHead(401).end('{}'); return; }
            const access = req.url === '/api/v2/extension-routing/access';
            if (req.url.startsWith('/api/v2/extension-routing')) {
                assert.equal(req.headers['x-kienzlefon-workplace'],undefined);
                assert.equal(req.headers['x-kienzlefon-pbx-id'],'praxis-a');
            }
            if (req.url === '/api/v1/telephony/overview' || access) {
                if (!access) assert.equal(req.headers['x-kienzlefon-pbx-id'],undefined);
                if (overviewDown || (access && !paired)) { res.writeHead(503).end('{}'); return; }
                const overview = fixture(overviewName);
                overview.ai_enabled=aiEnabled;
                if (aiEnabled) overview.live_counters.ai=0;
                overview.generated_at = new Date().toISOString();
                overview.call_statistics.today.date = new Intl.DateTimeFormat('en-CA', {timeZone: 'Europe/Berlin', year: 'numeric', month: '2-digit', day: '2-digit'}).format(new Date());
                if (confirm) {
                    revision203 = Math.max(revision203,18);
                    overview.routing_control.revision = overview.routing_control.revision.replace(/:17$/, ':18');
                    overview.extensions[0].routing.normal = false;
                }
                if (paired) {
                    overview.routing_control.revision = overview.routing_control.revision.replace(/:\d+$/, ':' + revision203);
                    const ext = structuredClone(overview.extensions[0]);
                    ext.id = '203';
                    ext.routing.normal = normal203;
                    ext.routing.permissions.normal = {can_enable:true, can_disable:true, enable_reason:null, disable_reason:null};
                    overview.extensions.push(ext);
                }
                if (checkExtensionLayout) {
                    const baseExtension = overview.extensions[0];
                    overview.extensions = [
                        ['222', 'offline'], ['987654321012', 'busy'], ['202', 'busy'],
                        ['9', 'idle'], ['227', 'unknown'], ['201', 'ringing'],
                    ].map(([id, state]) => ({
                        ...baseExtension, id, state,
                        label: 'Synthetischer langer Nebenstellenname ' + id,
                        state_age_ms: id === '987654321012' ? 9999 : 0,
                    }));
                }
                if (deskV2) overview.extensions=deskV2.extensions.map(e=>({...overview.extensions[0],id:e.id,label:e.label,state:'idle',state_age_ms:0}));
                if (access) {
                    const routing_control = overview.routing_control;
                    return res.end(JSON.stringify({schema_version:2,scope:'installation',pbx_id:'praxis-a',
                        pbx_epoch:routing_control.pbx_epoch,generated_at:overview.generated_at,
                        granted:routingGranted,remote_enabled:true,migration_required:false,
                        reason_code:routingGranted ? null : 'routing_forbidden',routing_control,
                        extensions:routingGranted ? overview.extensions.map(({id,routing})=>({id,routing})) : []}));
                }
                overview.internal_channel = 'server-side-details';
                res.end(JSON.stringify(overview));
                return;
            }
            if (req.method === 'POST' && req.url === '/api/v2/extension-routing') {
                const chunks = [];
                for await (const chunk of req) chunks.push(chunk);
                const command = JSON.parse(Buffer.concat(chunks));
                assert.deepEqual(Object.keys(command).sort(),['extension','member','route']);
                commands.push(command);
                const immediate = command.extension==='203';
                const job = {...fixture(immediate ? 'request-applied' : 'request-accepted').request,...command};
                delete job.client_id;
                if (immediate) {
                    normal203 = command.member;
                    revision203++;
                    job.result_revision = job.expected_revision.replace(/:\d+$/, ':' + revision203);
                }
                res.writeHead(immediate ? 200 : 202).end(JSON.stringify({schema_version:2,request:job,error:null}));
                return;
            }
            if (req.url === '/api/v2/extension-routing/requests/'+fixture('request-accepted').request.request_id) {
                lookups.push(req.url);
                const job = {...fixture(confirm ? 'request-applied' : 'request-accepted').request, ...commands[0]};
                delete job.client_id;
                res.end(JSON.stringify({schema_version:2,request:job,error:null}));
                return;
            }
            res.writeHead(404).end('{}');
        });
        await new Promise((resolve, reject) => {middleware.once('error', reject); middleware.listen(0, '127.0.0.1', resolve);});
        const configFile = path.join(config, 'telephony-config.php');
        fs.writeFileSync(configFile, `<?php return ['enabled' => true,
            'middleware_url' => 'http://127.0.0.1:${middleware.address().port}',
            'token_file' => __DIR__ . '/token', 'data_dir' => __DIR__,
            'clients' => [['id' => 'empfang-1', 'label' => 'Empfang 1', 'extension' => '201']]];`);
        // Ask the OS for a loopback port, then start the temporary PHP server.
        const allocator = net.createServer();
        await new Promise((resolve, reject) => { allocator.once('error', reject); allocator.listen(0, '127.0.0.1', resolve); });
        const port = allocator.address().port;
        await new Promise(resolve => allocator.close(resolve));
        server = spawn('php', ['-d', 'opcache.enable=0', '-d', `session.save_path=${path.join(site, 'sessions')}`, '-S', `127.0.0.1:${port}`, '-t', site], {env: {...process.env, KIENZLEFON_TELEPHONY_CONFIG: configFile, KIENZLEFON_WORKPLACE_ID:'laptop'}, stdio: ['ignore', 'ignore', 'pipe']});
        let serverErrors = '';
        server.stderr.on('data', data => { serverErrors += data; });
        const base = `http://127.0.0.1:${port}/telepraxis-app.php`;
        for (let i = 0; i < 60; i++) {
            try { if ((await fetch(base)).ok) break; } catch {}
            if (i === 59) throw new Error(serverErrors);
            await new Promise(resolve => setTimeout(resolve, 50));
        }
        browser = await chromium.launch(process.env.PLAYWRIGHT_CHANNEL ? {channel: process.env.PLAYWRIGHT_CHANNEL} : {});
        await checkCallNotices(browser, site, base);
        const context = await browser.newContext({viewport: {width: 1600, height: 1000}, permissions: ['clipboard-read', 'clipboard-write']});
        const errors = [], external = [];
        await context.route('**/*', route => {
            if (new URL(route.request().url()).hostname !== '127.0.0.1') {
                external.push(route.request().url());
                return route.abort();
            }
            return route.continue();
        });
        const page = await context.newPage();
        page.on('pageerror', e => errors.push(e.message));
        const ready = async url => {
            await page.goto(url);
            await page.waitForFunction(() => document.title.startsWith('Neu:'));
        };
        await ready(base);
        await page.waitForFunction(() => document.getElementById('telephony-toggle').checked);
        await page.evaluate(() => localStorage.setItem('kienzlefon_telephony_enabled', '0'));
        await ready(base);
        assert.equal(await page.locator('#telephony-toggle').isChecked(), false);
        await page.evaluate(() => localStorage.removeItem('kienzlefon_telephony_enabled'));
        // Upgrade from the former single-field identity must not choose a phone.
        await page.evaluate(() => localStorage.setItem('telepraxis_workplace', 'AltBearbeiter'));
        await ready(base);
        assert.equal(await page.locator('#user-input-setup').inputValue(), 'AltBearbeiter');
        assert.equal(await page.locator('#workplace-input-setup').inputValue(), '');
        await page.evaluate(() => {
            localStorage.setItem('telepraxis_user', 'Alter Benutzer');
            localStorage.setItem('telepraxis_client_id', 'alter-platz');
        });
        await ready(base + '?arbeitsplatz=empfang-1');
        assert.equal(await page.locator('#user-input-setup').inputValue(), 'Alter Benutzer');
        assert.equal(await page.locator('#place-setup-row').isVisible(), false);
        await ready(base + '?benutzer=&arbeitsplatz=empfang-1');
        assert.equal(await page.locator('#user-input-setup').inputValue(), '');
        assert.equal(await page.locator('#workplace-input-setup').inputValue(), 'empfang-1');
        assert.equal(await page.locator('#workplace-input-setup').isVisible(), false);
        assert.equal(await page.locator('#user-input-setup').isVisible(), true);
        assert.match(await page.locator('#left-column').textContent(), /Benutzer/);
        await page.locator('#user-input-setup').fill('Julia');
        assert.equal(await page.locator('#user-input-menu').inputValue(), 'Julia');
        await page.locator('#save-workplace-btn-setup').click();
        assert.equal(await page.locator('#place-setup-row').isVisible(), false);
        assert.equal(await page.locator('#left-column article').count(), 1);
        assert.equal(await page.locator('#middle-body article').count(), 1);
        await checkSmsTemplates(page);
        for (const width of [390, 1600]) {
            await page.setViewportSize({width, height:1000});
            for (const column of ['#middle-body', '#left-column']) {
                const layout = await page.locator(column + ' article').evaluate(card => {
                    const tag = card.querySelector('.category-tag').getBoundingClientRect();
                    const box = card.querySelector('.card-header-box').getBoundingClientRect();
                    const select = card.querySelector('.selection-row')?.getBoundingClientRect();
                    return {above:tag.bottom <= box.top, right:Math.abs(tag.right - box.right),
                        beside:select && select.right <= tag.left && select.top < tag.bottom && select.bottom > tag.top};
                });
                assert.ok(layout.above && layout.right <= 1, `Kategorie oben rechts in ${column} bei ${width}px`);
                if (column === '#middle-body') assert.ok(layout.beside, 'Auswählen und Kategorie teilen eine Zeile');
                const contents = page.locator(column + ' article .header-matches');
                const name = contents.locator('.patient-label').first();
                assert.equal(await name.textContent(), 'von der Weide, Erika Marie');
                assert.equal(await name.evaluate(el => {
                    const range = document.createRange();
                    range.selectNodeContents(el);
                    return range.getClientRects().length;
                }), 1);
                assert.ok(await contents.locator('.phone-digits').evaluate(el => el.scrollWidth <= el.clientWidth),
                    'Die vollständige Nummer passt gegebenenfalls in die nächste Zeile');
            }
        }
        assert.match(await page.locator('#left-column').textContent(), /bei Julia/);
        const call = new URL(await page.locator('#left-column .card-header-box a.phone-link').getAttribute('href'));
        assert.equal(call.pathname, '/waehlen');
        assert.equal(call.searchParams.get('client_id'), 'empfang-1');
        assert.equal(call.searchParams.get('telefon'), '+493055501111');
        assert.equal(call.searchParams.get('sofort'), '1');
        assert.equal(call.searchParams.get('auto_close'), '1');
        assert.equal(await page.locator('.btn-record').count(), 0);
        assert.equal(await page.locator('#left-column .patient-hit').count(), 2);
        const phoneButton = page.locator('#left-column .header-matches .phone-link');
        const phoneTip = page.locator('#phone-tooltip');
        await phoneButton.hover();
        await phoneTip.waitFor();
        assert.equal(await phoneTip.textContent(), 'Nummer anrufen');
        const veryNarrow = await page.addStyleTag({content:'#left-column .header-matches {width:72px}'});
        await phoneButton.hover();
        await phoneTip.waitFor();
        assert.equal(await phoneTip.textContent(), (await phoneButton.textContent()) + ' · Nummer anrufen');
        const tipBox = await phoneTip.boundingBox(), phoneBox = await phoneButton.boundingBox();
        assert.ok(tipBox.y + tipBox.height <= phoneBox.y);
        await veryNarrow.evaluate(el => el.remove());
        await page.mouse.move(0, 0);
        await phoneTip.waitFor({state:'hidden'});
        await page.locator('#left-column .header-matches [data-copy-phone]').click();
        assert.equal(await page.evaluate(() => navigator.clipboard.readText()), '03055501111');
        // Polling must preserve the open comment, draft, focus and selection.
        await page.locator('#left-column [data-toggle-comment]').click();
        const editor = page.locator('#left-column textarea[data-comment-input]');
        await editor.fill('Unfertiger Kommentar');
        await editor.evaluate(el => el.setSelectionRange(2, 7));
        await page.evaluate(()=>{
            window.stableNodes=[document.activeElement,...document.querySelectorAll('#header-summary > *,#left-column article,#middle-body article')];
        });
        await page.waitForResponse(r => r.url().includes('ajax=list'));
        await page.waitForFunction(() => document.activeElement?.matches('[data-comment-input]') && document.activeElement.value === 'Unfertiger Kommentar');
        assert.deepEqual(await editor.evaluate(el => [el.selectionStart, el.selectionEnd]), [2, 7]);
        assert.ok(await page.evaluate(()=>stableNodes.every(n=>n.isConnected)), 'Polling erhält die vorhandenen Felder und die Kopfzeile');
        // New and completed table UI continues working, with a compact record link.
        await page.locator('[data-view-target="middle"][data-view-mode="table"]').click();
        assert.equal(await page.locator('#middle-body .patient-hit').count(), 2);
        const middleRowButtons = page.locator('#middle-body .table-actions-middle button');
        assert.deepEqual(await middleRowButtons.allTextContents(), ['Dringend', 'Bearbeiten']);
        assert.equal(await middleRowButtons.nth(1).getAttribute('data-status'), 'in_bearbeitung');
        assert.equal(await page.locator('#middle-body .table-actions-middle').evaluate(el => getComputedStyle(el).flexDirection), 'column');
        // Bookmarks use drafts, allowing one field to be deliberately cleared.
        await page.locator('#menu-toggle-btn').click();
        await page.locator('#bookmark-link-btn').click();
        assert.equal(await page.locator('label[for="workplace-input-menu"]').textContent(), 'Telefon');
        assert.equal(await page.locator('label[for="workplace-input-setup"]').textContent(), 'Telefon');
        assert.match(await page.locator('.menu-heading').first().textContent(), /Benutzer und Telefon/);
        assert.match(await page.locator('[data-summary-key="platz"]').textContent(), /Telefon:\s*(201|—)$/);
        const fullBookmark = new URL(await page.evaluate(() => navigator.clipboard.readText()));
        assert.equal(fullBookmark.searchParams.get('benutzer'), 'Julia');
        assert.equal(fullBookmark.searchParams.get('arbeitsplatz'), 'empfang-1');
        await page.locator('#user-input-menu').fill('');
        await page.locator('#bookmark-link-btn').click();
        let copied = new URL(await page.evaluate(() => navigator.clipboard.readText()));
        assert.equal(copied.searchParams.get('arbeitsplatz'), 'empfang-1');
        assert.equal(copied.searchParams.has('benutzer'), false);
        await ready(copied.href);
        assert.equal(await page.locator('#user-input-setup').inputValue(), 'Julia');
        await ready(base + '?benutzer=Dr.%20M%C3%BCller');
        assert.equal(await page.locator('#user-input-setup').inputValue(), 'Dr. Müller');
        assert.equal(await page.locator('#workplace-input-setup').inputValue(), '');
        assert.equal(await page.locator('#user-input-setup').isVisible(), false);
        assert.equal(await page.locator('#workplace-input-setup').isVisible(), true);
        assert.equal(await page.locator('.phone-actions a').count(), 0);
        await page.locator('[data-t2med-unavailable]').first().click();
        assert.match(await page.locator('#message').textContent(), /Feld „Telefon“/);
        await page.locator('#menu-toggle-btn').click();
        await page.locator('#bookmark-link-btn').click();
        copied = new URL(await page.evaluate(() => navigator.clipboard.readText()));
        assert.equal(copied.searchParams.get('benutzer'), 'Dr. Müller');
        assert.equal(copied.searchParams.has('arbeitsplatz'), false);
        await ready(base + '?benutzer=Julia&arbeitsplatz=empfang-1');
        // Editing a draft must not silently change the active phone or case owner.
        assert.equal(await page.locator('#place-setup-row').isVisible(), false);
        await page.locator('#menu-toggle-btn').click();
        await page.locator('#workplace-input-menu').fill('empfang-2');
        assert.equal(new URL(await page.locator('#left-column .card-header-box a.phone-link').getAttribute('href')).searchParams.get('client_id'), 'empfang-1');
        await page.locator('#save-workplace-btn-menu').click();
        assert.equal(new URL(await page.locator('#left-column .card-header-box a.phone-link').getAttribute('href')).searchParams.get('client_id'), 'empfang-2');
        await ready(base);
        assert.equal(await page.locator('#user-input-setup').inputValue(), 'Julia');
        assert.equal(await page.locator('#workplace-input-setup').inputValue(), 'empfang-2');
        // Exercise shrinking and growing after layout changes, with either set of counters.
        const checkHeader = async width => {
            await page.setViewportSize({width, height: 1000});
            await page.evaluate(() => new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve))));
            const layout = await page.evaluate(() => {
                const title = document.querySelector('.topbar-title').getBoundingClientRect();
                const menu = document.querySelector('#menu-toggle-btn').getBoundingClientRect();
                const summary = document.querySelector('#header-summary');
                const bounds = summary.getBoundingClientRect();
                const chips = [...summary.children].filter(chip => chip.getClientRects().length);
                return {titleY: title.y, titleRight: title.right, menuY: menu.y, menuRight: menu.right, menuLeft: menu.left,
                    visible: chips.length, total: summary.children.length,
                    meta: document.querySelector('.topbar-title-meta').getClientRects().length > 0,
                    fits: chips.every(chip => {
                        const r = chip.getBoundingClientRect();
                        return r.left >= bounds.left - 1 && r.right <= bounds.right + 1
                            && r.top >= bounds.top - 1 && r.bottom <= bounds.bottom + 1
                            && (r.left >= menu.right || r.right <= menu.left || r.top >= menu.bottom || r.bottom <= menu.top);
                    }), overflow: document.documentElement.scrollWidth > innerWidth};
            });
            assert.ok(Math.abs(layout.titleY - layout.menuY) < 20, `header alignment ${width}: ${JSON.stringify(layout)}`);
            assert.ok(layout.menuRight <= width && layout.titleRight <= layout.menuLeft && layout.fits, `header fit ${width}: ${JSON.stringify(layout)}`);
            assert.equal(await page.locator('#place-setup-row').isVisible(), false);
            assert.equal(layout.overflow, false, `horizontal overflow ${width}`);
            assert.equal(layout.visible, 7);
            assert.equal(layout.total, 7);
            if (width === 2400) assert.equal(layout.meta, true);
            if (width <= 390) {
                assert.equal(layout.meta, false);
            }
        };
        for (const width of [2400, 1920, 1600, 1400, 1000, 768, 600, 390, 320]) {
            await checkHeader(width);
            if (process.env.V36_SCREENSHOT_DIR && [1600, 390].includes(width)) {
                fs.mkdirSync(process.env.V36_SCREENSHOT_DIR, {recursive: true});
                await page.screenshot({path: path.join(process.env.V36_SCREENSHOT_DIR, `v36-${width}.png`), fullPage: false});
            }
        }
        await page.locator('[data-view-target="middle"][data-view-mode="cards"]').click();
        await checkCallbackGroup(page, site, () => ready(base));
        // The table button transfers the entry to the current user's work list.
        await ready(base + '?benutzer=Julia&arbeitsplatz=empfang-2');
        await page.locator('[data-view-target="middle"][data-view-mode="table"]').click();
        await page.locator('#middle-body .table-actions-middle [data-action="set_status"][data-status="in_bearbeitung"]').click();
        await page.waitForFunction(() => document.querySelectorAll('#middle-body .table-actions-middle').length === 0);
        const transferredEntry = JSON.parse(fs.readFileSync(path.join(site, 'inbox', 'other.json'), 'utf8'));
        assert.equal(transferredEntry.app.status, 'in_bearbeitung');
        assert.equal(transferredEntry.app.status_updated_benutzer, 'Julia');
        // Disabled middleware restores tel links and removes record actions.
        fs.writeFileSync(path.join(site, 'telepraxis-app.php'), source.replace('const TELEPRAXIS_T2MED_ENABLED = true;', 'const TELEPRAXIS_T2MED_ENABLED = false;'));
        await ready(base);
        assert.equal(await page.locator('.btn-record').count(), 0);
        assert.match(await page.locator('#left-column article[data-entry-file="example.json"] .card-header-box a.phone-link').getAttribute('href'), /^tel:/);
        // Multiple recordings of one prescription must render independently.
        const callId = '20261107_143025_123456';
        const audioRecord = {
            received_at: '2026-11-07T14:30:25+01:00',
            typ: 'rezeptbestellung',
            payload: {
                typ: 'rezeptbestellung', telefon: '+493055501113', medikamente: 'Testmedikament A, Testmedikament B',
                _kienzlefon: {
                    vorgang_id: callId,
                    audio: [
                        {feld:'vorname',datei:'audio/vorname.wav',datei_vorhanden:true,status:'transcribed'},
                        {feld:'medikamente',datei:'audio/medikament-01.wav',index:1,datei_vorhanden:true,status:'transcribed'},
                        {feld:'medikamente',datei:'audio/medikament-02.wav',index:2,datei_vorhanden:true,status:'transcribed'}
                    ]
                }
            },
            app: {status:'in_bearbeitung',status_updated_benutzer:'Julia',status_updated_arbeitsplatz:'empfang-1',comments:[]}
        };
        fs.writeFileSync(path.join(site, 'inbox', callId + '.json'), JSON.stringify(audioRecord));
        await ready(base + '?benutzer=Julia&arbeitsplatz=empfang-1');
        const recordingCard = page.locator(`#left-column article[data-entry-file="${callId}.json"]`);
        await recordingCard.locator('[data-toggle-recordings]').click();
        assert.deepEqual(await recordingCard.locator('.recordings-label').allTextContents(), ['Vorname', 'Medikament 1', 'Medikament 2']);
        assert.equal(await recordingCard.locator('audio[controls]').count(), 3);
        assert.equal(await recordingCard.locator('audio').nth(2).getAttribute('src'), `recordings/${callId}/audio/medikament-02.wav`);
        // Polling every 5 s must preserve the actual media element and its playback position.
        await page.evaluate(() => { window.__recordingPlayerBeforeRefresh = document.querySelector('.recordings-player-slot audio'); });
        await page.waitForResponse(response => response.url().includes('ajax=list'), {timeout: 12000});
        assert.equal(await page.evaluate(() => document.querySelector('.recordings-player-slot audio') === window.__recordingPlayerBeforeRefresh), true);
        await recordingCard.locator('[data-toggle-recordings]').click();
        assert.equal(await recordingCard.locator('audio').count(), 0);

        const initialList = await (await page.request.get(base + '?ajax=list')).json();
        await checkCompletedCards(context, base, initialList, callId);

        assert.ok((await page.request.post(base, {form: {
            action: 'set_status', status: 'abgeschlossen', file: 'other.json', benutzer: 'Julia', csrf: initialList.csrf,
        }})).ok());
        assert.ok((await page.request.post(base, {form: {
            action: 'soft_delete', file: 'other.json', benutzer: 'Julia', csrf: initialList.csrf,
        }})).ok());
        assert.ok((await page.request.post(base, {form: {
            action: 'admin_login', password: 'integration-admin', csrf: initialList.csrf,
        }})).ok());
        assert.equal(fs.existsSync(path.join(site, 'inbox', 'papierkorb', 'other.json')), true);
        await ready(base);
        assert.equal(await page.locator('#trash-panel').isVisible(), false);
        const isList = response => new URL(response.url()).searchParams.get('ajax') === 'list';
        const [opened] = await Promise.all([
            page.waitForResponse(response => isList(response) && new URL(response.url()).searchParams.get('trash') === '1'),
            page.locator('#trash-arrow-btn').click(),
        ]);
        assert.equal((await opened.json()).entries.some(item => item.file === 'other.json' && item.deleted), true);
        const archivedCard = page.locator('#trash-body [data-entry-file="other.json"]');
        await archivedCard.waitFor();
        const [closed] = await Promise.all([
            page.waitForResponse(response => isList(response) && !new URL(response.url()).searchParams.has('trash')),
            page.locator('#trash-arrow-btn').click(),
        ]);
        assert.equal((await closed.json()).entries.some(item => item.deleted), false);
        assert.equal(await page.locator('#trash-panel').isVisible(), false);
        assert.equal(await archivedCard.count(), 0);

        // One box with separate checkmarks, confirmed ownership and a WAV from its own inbox directory.
        const multi = JSON.parse(fs.readFileSync(path.join(root, 'docs/vorgang-v1/beispiele/mehrere-anliegen.json')));
        const multiId = multi.payload._kienzlefon.vorgang_id;
        multi.app = {status: 'in_bearbeitung', bearbeiter: 'Julia'};
        fs.writeFileSync(path.join(site, 'inbox', multiId + '.json'), JSON.stringify(multi));
        const audioDir = path.join(site, 'inbox', multiId, 'audio');
        fs.mkdirSync(audioDir, {recursive: true});
        fs.writeFileSync(path.join(audioDir, 'a-002-medikament-01.wav'), Buffer.from('RIFF synthetic recording'));
        fs.writeFileSync(path.join(site, 'telepraxis-app.php'), source);
        await ready(base + '?benutzer=Julia&arbeitsplatz=empfang-1');
        const multiCard = page.locator(`#left-column article[data-entry-file="${multiId}.json"]`);
        assert.equal(await multiCard.count(), 1);
        assert.deepEqual(await multiCard.locator('.anliegen-tags').allTextContents(), ['RezeptÜberweisung']);
        assert.equal(await multiCard.locator('[data-anliegen-id]').count(), 3);
        const finish = multiCard.getByRole('button', {name: 'Fertig', exact: true});
        assert.equal(await finish.isDisabled(), true);
        for (const id of ['a-001', 'a-002', 'a-003']) {
            const checkbox = multiCard.locator(`[data-anliegen-id="${id}"]`);
            const [saved] = await Promise.all([
                page.waitForResponse(r => r.request().postData()?.includes('\r\n\r\nset_anliegen\r\n')),
                checkbox.check(),
            ]);
            assert.equal(saved.status(), 200);
            await multiCard.locator('.anliegen-part').filter({has: page.locator(`[data-anliegen-id="${id}"]`)})
                .getByText('Julia', {exact: false}).waitFor();
        }
        assert.equal(await finish.isEnabled(), true);
        await multiCard.locator('[data-toggle-recordings]').click();
        const audioUrl = new URL(await multiCard.locator('audio').getAttribute('src'), base);
        const range = await page.request.get(audioUrl.toString(), {headers: {Range: 'bytes=0-3'}});
        assert.equal(range.status(), 206);
        assert.equal(await range.text(), 'RIFF');

        // The browser only talks to its own PHP proxy, including for a confirmed change.
        await page.setViewportSize({width: 1600, height: 1000});
        const proxy = new URL('telepraxis-telephony.php?action=status', base);
        const readStatus = await page.request.get(proxy.toString());
        const statusText = await readStatus.text();
        assert.equal(readStatus.status(), 200, statusText);
        assert.equal(JSON.parse(statusText).internal_channel, undefined);
        await page.locator('#menu-toggle-btn').click();
        await page.waitForFunction(() => document.getElementById('telephony-toggle').checked);
        await page.locator('#menu-toggle-btn').click();
        await page.locator('#telephony-panel summary').click();
        const normal = page.getByRole('checkbox', {name: 'Normal 201'});
        await normal.waitFor();
        assert.equal(await normal.isChecked(), true);
        assert.equal(await page.getByRole('checkbox', {name: 'ROT 201'}).isDisabled(), true);
        assert.equal(await page.locator('[data-summary-key="warte"] strong').textContent(), '2');
        assert.match(await page.locator('[data-summary-key="heute"] strong').textContent(), /^\d+$/);
        const forbidden = new URL('telepraxis-telephony.php?action=routing', base);
        assert.equal((await page.request.post(forbidden.toString(), {data: fixture('routing-command'), headers: {Origin: 'https://foreign.example'}})).status(), 403);
        assert.equal(await normal.isDisabled(),true,'Alte Middleware bleibt bei Rufgruppen schreibgeschützt');
        const legacyConfig = fs.readFileSync(configFile, 'utf8');
        paired = true;
        fs.writeFileSync(configFile, `<?php return ['enabled'=>true,'pbx_id'=>'praxis-a','clients'=>[],
            'middleware_url'=>'http://127.0.0.1:${middleware.address().port}','token_file'=>__DIR__.'/token'];`);
        await page.waitForResponse(async res => res.url().includes('action=routing-access') && (await res.json()).scope==='installation');
        await normal.click();
        await page.waitForFunction(() => document.querySelector('[data-extension="201"][data-route="normal"]')?.disabled);
        assert.equal(await normal.isChecked(), true);
        assert.equal(await normal.isDisabled(), true);
        await page.waitForResponse(response => response.url().includes('action=request'));
        assert.equal(await normal.isChecked(), true);
        confirm = true;
        await page.waitForFunction(() => {
            const box = document.querySelector('[data-extension="201"][data-route="normal"]');
            return box && !box.checked && !box.disabled;
        });
        assert.equal(commands.length, 1);
        assert.equal(commands[0].extension, '201');
        assert.equal(commands[0].route, 'normal');
        assert.equal(commands[0].member, false);
        assert.ok(lookups.length && lookups.every(url => url.endsWith(fixture('request-accepted').request.request_id)));
        confirm = false;
        const normalPaired = page.getByRole('checkbox', {name:'Normal 203'});
        for (const expected of [false, true]) {
            await normalPaired.click();
            await page.waitForFunction(value => {
                const box = document.querySelector('input[data-extension="203"][data-route="normal"]');
                return box && !box.disabled && box.checked === value;
            }, expected);
            assert.equal(commands.at(-1).member, expected);
            assert.equal(await page.getByRole('checkbox', {name:'ROT 203'}).isDisabled(), true);
        }
        routingGranted=false;
        const wait203=disabled=>page.waitForFunction(value=>document.querySelector('[data-extension="203"][data-route="normal"]')?.disabled===value,disabled);
        await wait203(true);
        assert.equal(await normalPaired.isChecked(),true);
        routingGranted=true;
        await wait203(false);
        // Drop the reply after the server accepted the change. No invented request ID and no repeated POST.
        const initialCommands=commands.length, initialLookups=lookups.length;
        await page.route(/telepraxis-telephony[.]php[?]action=routing$/,async route=>{
            await route.fetch();
            await route.abort();
        },{times:1});
        await normalPaired.click();
        await page.waitForFunction(()=>{
            const box=document.querySelector('[data-extension="203"][data-route="normal"]');
            return box && !box.disabled && !box.checked;
        });
        await page.waitForResponse(r=>r.url().includes('action=routing-access'));
        assert.equal(commands.length,initialCommands+1);
        assert.equal(lookups.length,initialLookups);
        paired = false;
        fs.writeFileSync(configFile, legacyConfig);
        overviewName = 'overview-statistics-gap';
        await page.waitForResponse(r => r.url().includes('action=status'));
        assert.match(await page.locator('[data-summary-key="heute"] strong').textContent(), /^\d+$/);
        overviewName = 'overview-control-unavailable-statistics-current';
        await page.waitForFunction(() => document.querySelector('[data-summary-key="warte"] strong')?.textContent === '—');
        assert.match(await page.locator('[data-summary-key="heute"] strong').textContent(), /^\d+$/);
        assert.ok(await page.locator('.patient-hit').count());
        await page.locator('#menu-toggle-btn').click();
        await page.locator('#t2med-patient-toggle').uncheck();
        assert.equal(await page.locator('.patient-hit').count(), 0);
        assert.equal(await page.locator('#telephony-toggle').isChecked(), true);
        await page.locator('#menu-toggle-btn').click();
        await page.locator('#telephony-panel summary').click();
        for (const width of [2400, 1600, 1000, 600, 390, 320, 2400]) await checkHeader(width);
        assert.equal(await page.locator('.telephony-counter:visible').count(), 3);

        // Install the optional scoped credentials into this isolated fixture.
        fs.writeFileSync(tokenFile+'.workplace', deskToken, {mode:0o600});
        fs.writeFileSync(tokenFile+'.lookup', lookupToken, {mode:0o600});
        const inputRecord = {payload:{name:'Angesagter Name', telefon:'030 55502222',anrufer_id:'+493055502222'}, app:{status:'neu'}};
        const inputFile = path.join(site,'inbox','lookup-demo.json');
        fs.writeFileSync(inputFile,JSON.stringify(inputRecord));
        const closedFile = path.join(site,'inbox','lookup-closed.json');
        fs.writeFileSync(closedFile, JSON.stringify({...inputRecord, app:{status:'abgeschlossen'}}));
        const legacyFile = path.join(site,'inbox','lookup-legacy.json');
        const oldHit = {patientennummer:57,name:'Leo Muster',geburtsdatum:null};
        fs.writeFileSync(legacyFile,JSON.stringify({payload:{telefon:'03055503333'},app:{status:'abgeschlossen',
            rufnummernaufloesung:[{nummer:'+493055503333',status:'ein_treffer',treffer:[oldHit],stand:'2026-11-20'}]}}));
        const runLookup = () => new Promise((resolve,reject) => require('node:child_process').execFile('php',
            [path.join(site,'telepraxis-app.php'),'--resolve-inbox'], {env:{...process.env,KIENZLEFON_TELEPHONY_CONFIG:configFile}},
            error => error ? reject(error) : resolve()));
        lookupDown=true;
        await assert.rejects(runLookup);
        const pending = JSON.parse(fs.readFileSync(inputFile));
        assert.equal(pending.app.rufnummernaufloesung[0].status,'ausstehend');
        pending.app.comments=[{text:'Zwischenzeitlich ergänzt'}];
        fs.writeFileSync(inputFile,JSON.stringify(pending));
        lookupDown=false;
        await runLookup();
        await runLookup();
        assert.equal(lookupNumbers.filter(n => n === '+493055502222').length, 2);
        const saved = JSON.parse(fs.readFileSync(inputFile));
        assert.equal(saved.payload.name,'Angesagter Name');
        assert.equal(saved.app.comments[0].text,'Zwischenzeitlich ergänzt');
        assert.deepEqual(saved.app.rufnummernaufloesung[0].nummernfelder,['telefon','anrufer_id']);
        assert.equal(saved.app.rufnummernaufloesung[0].treffer.length,2);
        const [legacy] = JSON.parse(fs.readFileSync(legacyFile)).app.rufnummernaufloesung;
        assert.equal(lookupNumbers.filter(n=>n==='+493055503333').length,1);
        assert.deepEqual(legacy.treffer,[{...oldHit,vorname:'Leo',nachname:'Muster'}]);
        assert.equal(legacy.stand,'2026-11-20');
        assert.equal(JSON.parse(fs.readFileSync(closedFile)).app.rufnummernaufloesung,undefined);
        overviewName='overview-current';
        checkExtensionLayout = true;
        await page.evaluate(() => {localStorage.setItem('kienzlefon_t2med_patient_enabled','1'); localStorage.setItem('kienzlefon_telephony_enabled','1');});
        await ready(base+'?benutzer=Julia&arbeitsplatz=empfang-1');
        const aiStat = page.locator('#menu-stats .menu-stat-line').filter({hasText: /^AI/});
        assert.equal(await aiStat.count(),0);
        aiEnabled=true;
        await aiStat.waitFor({state:'attached'});
        assert.equal(await aiStat.locator('strong').textContent(), '0');
        aiEnabled=false;
        await aiStat.waitFor({state:'detached'});
        const announce = page.locator('[data-entry-file="lookup-demo.json"]');
        await announce.locator('[data-patient="57"]').click();
        await page.waitForFunction(() => document.querySelector('#message').textContent.includes('Testauftrag'));
        assert.equal(workOrders.at(-1).patient_number,57);
        assert.equal(workOrders.at(-1).client_id,'empfang-1');
        const pin = page.locator('#extensions-pinned');
        await pin.check();
        await ready(base+'?benutzer=Julia&arbeitsplatz=empfang-1');
        await page.waitForSelector('#telephony-panel[open] [data-dial="201"]:enabled');
        assert.equal(await pin.isChecked(),true);
        await page.keyboard.press('t');
        await page.waitForSelector('#telephony-panel[open] .telephony-extension kbd');
        await page.keyboard.press('t');
        assert.equal(await page.locator('.telephony-extension kbd').count(),0);
        assert.deepEqual(await page.locator('.telephony-tools kbd').allTextContents(),['V','W','X']);
        assert.equal(await page.locator('#telephony-panel').evaluate(el => el.open),true);
        await pin.uncheck();
        await page.locator('#telephony-panel summary').click();
        await page.keyboard.press('t');
        await page.waitForSelector('#telephony-panel[open] kbd');
        await page.waitForSelector('[data-state="unknown"] [data-dial="987654321012"]');
        const cards = page.locator('.telephony-extension');
        assert.deepEqual(await cards.locator('.telephony-number').allTextContents(), ['9','201','202','222','227','987654321012']);
        const colors = await cards.evaluateAll(items => items.map(el => getComputedStyle(el).backgroundColor));
        assert.equal(new Set(colors.slice(0,4)).size,4);
        assert.equal(colors[3],colors[4]);
        assert.equal(colors[3],colors[5]);
        assert.doesNotMatch((await cards.allInnerTexts()).join(' '), /Frei|Klingelt|Belegt|Nicht erreichbar/);
        assert.ok(await cards.last().evaluate(el => {
            const label = el.querySelector('.extension-label'), number = el.querySelector('.telephony-number');
            const left = label.getBoundingClientRect(), right = number.getBoundingClientRect();
            const header = el.querySelector('.extension-heading').getBoundingClientRect();
            return label.scrollWidth > label.clientWidth && getComputedStyle(label).textOverflow === 'ellipsis'
                && Math.abs(left.top - right.top) < 1 && left.right < right.left
                && right.width >= number.scrollWidth - 1 && Math.abs(right.right - header.right) < 1;
        }), 'Lange Bezeichnung gekürzt, vollständige Nummer rechts in derselben Zeile');
        await page.keyboard.press('t');
        assert.equal(await page.locator('#telephony-panel').evaluate(el => el.open), false);
        const orderCount = workOrders.length;
        await page.keyboard.press('2');
        await page.keyboard.press('t');
        await page.waitForSelector('#telephony-panel[open] kbd');
        const dialResponse = page.waitForResponse(r => r.url().includes('action=dial'));
        await page.keyboard.press('1');
        await dialResponse;
        assert.equal(workOrders.length, orderCount + 1);
        assert.equal(workOrders.at(-1).number,'9');
        assert.equal(context.pages().length,1);
        await page.keyboard.press('t');
        assert.equal(await page.locator('#telephony-panel').evaluate(el => el.open), false);
        await page.locator('#menu-toggle-btn').click();
        await page.locator('#workplace-input-menu').focus();
        await page.keyboard.type('t');
        assert.equal(await page.locator('#telephony-panel').evaluate(e=>e.open),false);
        await page.locator('#workplace-input-menu').fill('empfang-1');
        await page.locator('#menu-toggle-btn').click();
        await page.setViewportSize({width:390, height:900});
        await page.locator('#telephony-panel summary').click();
        await page.locator('#menu-toggle-btn').click();
        const overlay = await page.locator('#header-menu').evaluate(menu => {
            const bounds = menu.getBoundingClientRect();
            for (const card of document.querySelectorAll('.telephony-extension')) {
                const rect = card.getBoundingClientRect();
                const left = Math.max(bounds.left, rect.left), right = Math.min(bounds.right, rect.right);
                const top = Math.max(bounds.top, rect.top), bottom = Math.min(bounds.bottom, rect.bottom);
                if (right - left > 12 && bottom - top > 12) {
                    return menu.contains(document.elementFromPoint((left + right) / 2, (top + bottom) / 2));
                }
            }
            return false;
        });
        assert.ok(overlay, 'Das Hamburger-Menü liegt vor den geöffneten Nebenstellen');
        await page.locator('#user-input-menu').click();
        assert.equal(await page.locator('#user-input-menu').evaluate(input => input === document.activeElement), true);
        await page.locator('#menu-toggle-btn').click();
        await page.setViewportSize({width:1600, height:1000});
        const incoming = page.locator('[data-call-id="incoming"]');
        const patientNames = incoming.locator('button[data-patient] > span:first-child');
        await incoming.locator('[data-patient="58"]').waitFor();
        assert.deepEqual(await patientNames.allTextContents(), ['Muster, Erika','Muster, Leo','Muster, Mia']);
        assert.equal(await incoming.evaluate(el => getComputedStyle(el).backgroundColor), 'rgb(255, 230, 155)');
        assert.match(await incoming.innerText(), /Muster, Erika\s+oder\s+Muster, Leo\s+oder\s+Muster, Mia\s+\(03055502\)/);
        const unknown = page.locator('[data-call-id="unknown-call"]');
        assert.equal((await unknown.innerText()).trim().replace(/\s+/g,' '), 'Klingelt 01701234567');
        assert.ok(await unknown.evaluate(el => {
            const number = el.querySelector('.call-number').getBoundingClientRect();
            return number.top < el.querySelector('b').getBoundingClientRect().bottom;
        }));
        assert.equal(await unknown.locator('button:not([data-copy-phone])').count(),0);
        assert.equal(await unknown.locator('button[data-copy-phone]').getAttribute('data-copy-phone'),'01701234567');
        assert.equal(await incoming.locator('[data-menu]').count(), 0);
        for (const id of ['demo-call','incoming','unknown-call']) {
            const aligned = await page.locator(`[data-call-id="${id}"] .call-line`).evaluate(line => {
                const items = Array.from(line.children);
                const rects = items.map(el => el.getBoundingClientRect());
                const gaps = rects.slice(1).map((r,i) => r.left - rects[i].right);
                const baselines = items.map(el => {
                    const range = document.createRange();
                    range.selectNodeContents(el.querySelector('.patient-label, .phone-digits') || el);
                    return range.getBoundingClientRect().bottom;
                });
                const bubble = line.parentElement.getBoundingClientRect();
                return gaps.every(gap => gap >= 8 && Math.abs(gap - gaps[0]) < 1)
                    && Math.max(...baselines) - Math.min(...baselines) <= 2
                    && rects[0].left - bubble.left >= 12 && bubble.right - rects.at(-1).right >= 12;
            });
            assert.ok(aligned, 'Abstände und Textausrichtung der Anrufanzeige ' + id);
        }
        const beforePatient = workOrders.length;
        await Promise.all([page.waitForResponse(r => r.url().includes('action=patient')),
            incoming.getByRole('button',{name:'Muster, Leo aus T2med'}).click()]);
        assert.equal(workOrders.at(-1).patient_number,57);
        assert.equal(workOrders.at(-1).number,'03055502');
        answered = true;
        await page.locator('[data-call-id="incoming"].connected').waitFor();
        assert.equal(await incoming.evaluate(el => getComputedStyle(el).backgroundColor), 'rgb(206, 241, 213)');
        assert.equal(await page.locator('[data-call-id="incoming"]').count(),1);
        assert.equal((await unknown.innerText()).trim().replace(/\s+/g,' '), 'Im Gespräch 01701234567');
        assert.match(await incoming.innerText(), /\(03055502\)/);
        assert.deepEqual(await patientNames.allTextContents(), ['Muster, Erika','Muster, Leo','Muster, Mia']);
        const erika = incoming.getByRole('button',{name:'Muster, Erika, 2.3.1980 aus T2med',exact:true});
        await erika.focus();
        await Promise.all([page.waitForResponse(r => r.url().includes('action=patient')), erika.press('Enter')]);
        assert.equal(workOrders.length, beforePatient + 2);
        assert.equal(workOrders.at(-1).patient_number,55);
        assert.equal(workOrders.at(-1).client_id,'empfang-1');
        assert.equal(workOrders.at(-1).number,'03055502');
        assert.equal(context.pages().length,1);
        await page.getByRole('button',{name:'Vermitteln',exact:true}).click();
        const target = page.locator('select[data-target]');
        assert.equal(await page.getByRole('button',{name:'Direkt durchstellen'}).isDisabled(),true);
        await target.selectOption('202');
        await page.getByRole('button',{name:'Rückfrage starten'}).click();
        await page.getByRole('button',{name:'Zurück zum Anrufer'}).click();
        await page.waitForResponse(r=>r.url().includes('action=cancel'));
        assert.equal(workOrders.at(-1).transfer_id,'test-job');
        await page.getByRole('button',{name:'Vermitteln',exact:true}).click();
        await target.selectOption('202');
        await page.getByRole('button',{name:'Direkt durchstellen'}).click();
        await page.waitForResponse(r=>r.url().includes('action=transfer'));
        assert.equal(workOrders.at(-1).mode,'blind');
        await page.locator('.middle-column .area-open').focus();
        await page.keyboard.press('Tab');
        assert.equal(await page.locator('.right-column .area-open').evaluate(e=>e===document.activeElement),true);
        await page.keyboard.press('Shift+Tab');
        await page.keyboard.press('Enter');
        const selectedBox = page.locator('#middle-body input[type=checkbox]').first();
        assert.equal(await selectedBox.evaluate(e=>e===document.activeElement),true);
        await page.keyboard.press('Space');
        assert.equal(await selectedBox.isChecked(),true);

        // Keyboard selection of whole cards, independent of checkboxes in the table.
        for (const [file, telefon] of [['key-first.json','03055502223'], ['key-second.json','03055502224']]) {
            fs.writeFileSync(path.join(site,'inbox',file), JSON.stringify({...inputRecord,
                payload: {...inputRecord.payload, telefon}}));
        }
        await page.locator('[data-view-target="middle"][data-view-mode="cards"]').click();
        await page.locator('#middle-body [data-entry-file="key-second.json"]').waitFor();
        await page.locator('.middle-column .area-open').focus();
        await page.keyboard.press('Enter');
        const newCards = page.locator('#middle-body .middle-grid .card');
        const focusFile = () => page.evaluate(() => document.activeElement.dataset.entryFile);
        const firstFile = await newCards.first().getAttribute('data-entry-file');
        assert.equal(await focusFile(),firstFile);
        const firstCheck = newCards.first().locator('[data-select-file]');
        if (!await firstCheck.isChecked()) await page.keyboard.press('Space');
        await page.keyboard.press('ArrowRight');
        const secondFile = await focusFile();
        assert.equal(secondFile,await newCards.nth(1).getAttribute('data-entry-file'));
        await page.keyboard.press('Space');
        await page.waitForResponse(r => r.url().includes('ajax=list'));
        assert.equal(await focusFile(),secondFile);
        assert.equal(await firstCheck.isChecked(),true);
        await page.keyboard.press('Enter');
        await page.locator(`#left-column [data-entry-file="${secondFile}"]`).waitFor();
        assert.equal(await firstCheck.isChecked(),true);
        assert.equal(await newCards.first().getAttribute('data-entry-file'),firstFile);

        // The v2 desk comes from the authenticated server, even with a conflicting bookmark.
        const pairedConfig=legacyConfig.replace("'enabled' => true", "'enabled' => true, 'pbx_id'=>'praxis-a'");
        fs.writeFileSync(configFile, pairedConfig);
        const incomingId = '578f32bd-e461-531c-80cf-418f19c98bef';
        const transferId = 'c29b19b7-03aa-41c5-9851-bb926b82c45c';
        deskV2 = {call_control_version:2,client_id:'laptop',available:true,extension:'300',label:'Hausbesuch',
            pbx_epoch:'183355e4-ee63-4bef-8179-13958c4dedf8',event_seq:1,calls:[],transfers:[],outgoing:[],requests:[],events:[],
            extensions:Array.from({length:11},(_,i)=>({id:String(201+i),label:'Zimmer '+(i+1),own_phone:false,
                click_to_dial_source:false,transfer_target:true,dial:true,state:'idle'}))};
        deskV2.extensions.push({id:'300',label:'Hausbesuch',own_phone:true,state:'idle',click_to_dial_source:true,dial:false,transfer_target:false});
        // A missing binding must not hide an otherwise current overview or use the bookmark as a phone.
        fs.writeFileSync(configFile, pairedConfig.replace('<?php return', "<?php $_SERVER['KIENZLEFON_WORKPLACE_ID']=''; return")
            .replace(/'clients' => \[\[.*?\]\]/,"'clients' => []"));
        binding={directory_available:true,workplace_bound:false,desk_available:false,reason_code:'workplace_unassigned'};
        await ready(base+'?benutzer=Test&arbeitsplatz=forged');
        await page.getByText('Kein Telefon zugeordnet.').waitFor();
        await page.keyboard.press('t');
        await page.locator('[data-state=idle] [data-dial="300"]:disabled').waitFor();
        assert.equal(await page.locator('#workplace-input-menu').inputValue(),'');
        assert.equal(await page.locator('select#workplace-input-setup').isVisible(),true);
        assert.equal(await page.locator('.telephony-tools').count(),0);
        assert.equal(await announce.locator('[data-patient="57"]').isDisabled(),true);
        assert.equal(await page.locator('[data-workplace-dial]:enabled').count(),0);
        for (const key of ['w','v','x','1']) await page.keyboard.press(key);
        assert.equal(await page.locator('#phone-sheet').isVisible(),false);
        assert.equal(deskReads,0);
        overviewDown=true;
        await page.locator('[data-state=unknown] [data-dial="300"]').waitFor();
        assert.equal(await page.locator('[data-state=idle]').count(),0);
        overviewDown=false;
        await page.locator('[data-state=idle] [data-dial="300"]').waitFor();
        const switcher=page.locator('select#workplace-input-setup');
        assert.equal(await switcher.locator('option[value="300"]').textContent(),'300 · Hausbesuch');
        await switcher.selectOption('300');
        await page.locator('#save-workplace-btn-setup').click();
        await page.locator('[data-dial="201"]:enabled').waitFor();
        assert.equal(await page.locator('[data-dial="300"]').isDisabled(),true);
        await page.evaluate(()=>{
            window.otherPhone=document.querySelector('[data-dial="202"]');
            window.otherCard=document.querySelector('#middle-body [data-entry-file]');
            window.stableCounter=document.querySelector('[data-summary-key="platz"]');
            const selection=getSelection();
            selection.selectAllChildren(stableCounter);
        });
        deskV2.extensions[0].state='ringing';
        await page.locator('[data-state=ringing] [data-dial="201"]').waitFor();
        await page.waitForResponse(r=>r.url().includes('ajax=list'));
        assert.ok(await page.evaluate(()=>otherPhone.isConnected && otherCard.isConnected && stableCounter.isConnected
            && getSelection().toString().includes('300')), 'Unveränderte Telefone, Karten, Zähler und Textauswahl bleiben erhalten');
        deskV2.extensions[0].state='idle';
        await page.locator('#menu-toggle-btn').click();
        await page.locator('select#workplace-input-menu').selectOption('201');
        await page.waitForResponse(r=>r.url().includes('action=status'));
        assert.equal(await page.locator('#workplace-input-menu').inputValue(),'201');
        await page.locator('#save-workplace-btn-menu').click();
        await page.locator('#menu-toggle-btn').click();
        await page.locator('[data-dial="300"]:enabled').waitFor();
        await Promise.all([page.waitForResponse(r=>r.url().includes('action=patient')),announce.locator('[data-patient="57"]').click()]);
        assert.equal(workOrders.at(-1).client_id,'201');
        const restoredDesk=page.waitForResponse(r=>r.url().includes('action=contacts') && r.ok());
        await ready(base);
        await page.waitForFunction(()=>document.querySelector('[data-summary-key="platz"] strong')?.textContent==='201');
        await restoredDesk;
        assert.equal(await page.locator('select#workplace-input-menu').inputValue(),'201');
        await page.locator('[data-workplace-dial]:enabled').first().waitFor();
        await ready(base+'?benutzer=Test&arbeitsplatz=300');
        await page.locator('select#workplace-input-menu option[value="300"]').waitFor({state:'attached'});
        await page.locator('[data-workplace-dial]:enabled').first().waitFor();
        assert.equal(await page.locator('#workplace-input-menu').inputValue(), '300');
        await page.locator('#menu-toggle-btn').click();
        await page.locator('#bookmark-link-btn').click();
        assert.equal(await page.evaluate(()=>navigator.clipboard.readText()),base+'?benutzer=Test&arbeitsplatz=300');
        const removedPhone=deskV2.extensions.shift();
        await ready(base);
        await page.getByText('Die gewählte Nebenstelle ist nicht mehr im Verzeichnis.').waitFor();
        await page.locator('#menu-toggle-btn').click();
        await page.locator('select#workplace-input-menu').selectOption('300');
        await page.locator('#save-workplace-btn-menu').click();
        await page.waitForFunction(()=>document.querySelector('[data-summary-key="platz"] strong')?.textContent==='300');
        deskV2.extensions.unshift(removedPhone);
        await page.evaluate(()=>localStorage.removeItem('kienzlefon_phone:'+location.pathname));
        fs.writeFileSync(configFile,pairedConfig);
        binding=null; // Manual v2 contract.
        await ready(base+'?benutzer=Test&arbeitsplatz=forged');
        await page.waitForFunction(()=>document.querySelector('[data-summary-key="platz"] strong')?.textContent==='300');
        assert.equal(await page.locator('#workplace-input-menu').inputValue(), '300');
        assert.equal(await page.locator('select#workplace-input-menu').isEnabled(), true);
        assert.equal(await page.locator('#workplace-input-setup').isVisible(), false);
        await page.keyboard.press('t');
        await page.locator('[data-dial="300"]').waitFor();
        assert.equal(await page.locator('[data-dial="300"]').isDisabled(),true);
        assert.equal(await page.locator('.telephony-extension').nth(9).locator('kbd').textContent(),'A');
        assert.equal(await page.locator('.telephony-extension').nth(10).locator('kbd').textContent(),'B');
        const tools = page.locator('.telephony-tools');
        assert.deepEqual(await tools.locator('kbd').allTextContents(),['V','W','X']);
        const redial = tools.getByRole('button',{name:'Wahlwiederholung',exact:true});
        assert.equal(await redial.innerText(),'X');
        assert.deepEqual(await redial.locator('svg circle').evaluateAll(rings => rings
            .sort((a,b) => a.cx.baseVal.value - b.cx.baseVal.value)
            .map(ring => getComputedStyle(ring).fill !== 'none')), [false,true], 'Nur der rechte Ring ist ausgefüllt');
        assert.equal(await redial.getAttribute('title'),'Wahlwiederholung (X)');
        assert.ok(await tools.evaluate(el=>{
            const buttons=el.getBoundingClientRect();
            const [book,dial,history]=[...el.querySelectorAll('button')].map(b=>b.getBoundingClientRect());
            const extensions=Array.from(document.querySelectorAll('.telephony-extension'),e=>e.getBoundingClientRect());
            return Math.abs(buttons.width-2*extensions[0].width-6)<1 &&
                Math.abs(book.width-extensions[0].width)<1 && Math.abs(dial.width-history.width)<1 &&
                Math.abs(history.right-dial.left-extensions[0].width)<1 &&
                Math.abs(buttons.right-Math.max(...extensions.map(r=>r.right)))<1 &&
                Math.abs(buttons.top-extensions.at(-1).top)<1;
        }), 'Telefonbuch, Wahlfeld und Wahlwiederholung belegen zusammen zwei Nebenstellenfelder unten rechts');
        for (const width of [390,320]) {
            await page.setViewportSize({width,height:900});
            assert.ok(await tools.evaluate(el=>{
                const rect=el.getBoundingClientRect();
                const list=el.parentElement;
                const first=list.querySelector('.telephony-extension').getBoundingClientRect();
                const expected=Math.min(list.clientWidth,2*first.width+6);
                return Math.abs(rect.width-expected)<1 && Math.abs(rect.left-first.left)<1 &&
                    rect.left>=0 && rect.right<=innerWidth && [...el.querySelectorAll('button')].every(b=>
                        b.scrollWidth<=b.clientWidth && b.getBoundingClientRect().top===rect.top);
            }), 'Alle drei Telefontasten passen in eine Zeile bei '+width+' px');
        }
        await page.setViewportSize({width:1600,height:1000});
        const keyDial = async (key,number) => {
            const before = workOrders.length;
            await Promise.all([page.waitForResponse(r=>r.url().includes('action=dial')), page.keyboard.press(key)]);
            await page.waitForFunction(()=>!document.querySelector('[data-dial="201"]')?.disabled);
            assert.equal(workOrders.length,before+1);
            assert.equal(workOrders.at(-1).target,number);
            assert.equal(workOrders.at(-1).client_id,'laptop');
        };
        const sheet=page.locator('#phone-sheet');
        await page.keyboard.press('v');
        await sheet.locator('.phone-search').waitFor();
        await page.keyboard.type('v');
        assert.equal(await sheet.locator('.phone-search').inputValue(),'v');
        await sheet.locator('[data-do="close"]').click();
        await page.keyboard.press('t');
        await page.keyboard.press('t');
        await page.locator('.telephony-extension').nth(10).locator('kbd').waitFor();
        await keyDial('b','211');
        assert.equal(workOrders.at(-1).target_type,'internal');
        await page.keyboard.press('w');
        await page.locator('.dial-number').fill('+49 30-555 04');
        loseResponse=true;
        const recovered=page.waitForResponse(r=>r.url().includes('action=call-request'));
        await keyDial('Enter','+493055504');
        await recovered;
        assert.equal(workOrders.at(-1).target_type,'external');
        assert.equal(lastLookupId,workOrders.at(-1).request_id);
        // The real proxy accepts the job, but the reply is lost after the desk's 10 s lifetime.
        const beforeTimeout=workOrders.length;
        await page.route(/telepraxis-telephony\.php\?action=dial$/, async route=>{
            await route.fetch();
            await new Promise(resolve=>setTimeout(resolve,11500));
            await route.abort().catch(()=>{});
        }, {times:1});
        const checkedAfterTimeout=page.waitForResponse(r=>r.url().includes('action=call-request'));
        await page.locator('[data-dial="201"]').click();
        await checkedAfterTimeout;
        await page.locator('[data-dial="201"]:enabled').waitFor();
        assert.equal(workOrders.length,beforeTimeout+1);
        assert.equal(lastLookupId,workOrders.at(-1).request_id);
        await page.keyboard.press('b');
        assert.equal(await sheet.isVisible(),false);
        await page.keyboard.press('v');
        await sheet.getByText('Kontakt anlegen').click();
        await sheet.locator('input[name=name]').fill('Kienzle');
        await sheet.locator('input[name=number]').fill('03055511');
        await sheet.getByText('+ Weitere Rufnummer').click();
        await sheet.locator('input[name=number]').last().fill('03055512');
        await sheet.getByText('Speichern').click();
        await sheet.locator('.choose').waitFor();
        await sheet.locator('.choose').click();
        await keyDial('2','03055512');
        await page.keyboard.press('v');
        await sheet.locator('.choose').waitFor();
        const savedContacts = await page.evaluate(async () => {
            const csrf=(await (await fetch('telepraxis-telephony.php?action=bootstrap')).json()).csrf_token;
            const entries=['Kienbaum','Kieth Meier','Ankie','Melanie Kies','Test A','Test B','Test C','Test D','Test E','Test F',
                ...Array.from({length:22},(_,i)=>'Zimmer '+i)];
            for (const [i,name] of entries.entries()) {
                const response=await fetch('telepraxis-telephony.php?action=save-contact',{method:'POST',
                    headers:{'X-Kienzlefon-CSRF':csrf,'Content-Type':'application/json'},
                    body:JSON.stringify({name,numbers:['0305552'+i]})});
                if (!response.ok) return false;
            }
            return true;
        });
        assert.ok(savedContacts);
        await page.keyboard.press('Escape');
        await page.keyboard.press('v');
        await sheet.locator('.choose').nth(10).waitFor();
        assert.equal(await sheet.locator('.choose kbd').allTextContents().then(labels=>labels.join('')),
            '123456789ABCDEFGHIJKLMNOPQRSUYZ');
        await page.keyboard.press('0');
        assert.equal(await sheet.locator('.choose').count(),2);
        assert.match(await sheet.locator('.choose').first().innerText(),/Zimmer 20/);
        await page.keyboard.type('kie');
        assert.equal(await sheet.locator('.choose').count(),5);
        await keyDial('4','03055521');
        await page.keyboard.press('v');
        await sheet.locator('.choose').nth(10).waitFor();
        await page.keyboard.press('Enter');
        await keyDial('b','03055529');
        deskV2.extensions.at(-1).state='busy';
        deskV2.calls=[{id:incomingId,call_id:incomingId,state:'connected',phase:'connected',peer_number:'03055511',
            treffer:[],allowed_actions:['attended'],can_transfer:true}];
        const active=page.locator(`[data-call-id="${incomingId}"]`);
        await active.getByText('Vermitteln').waitFor();
        assert.match(await active.innerText(),/Kienzle/);
        await active.getByText('Vermitteln').click();
        assert.equal(await active.locator('[data-mode=blind]').count(),0);
        const beforeTarget=workOrders.length;
        await page.locator('[data-dial="201"]').click();
        assert.equal(await active.locator('select').inputValue(),'201');
        assert.equal(workOrders.length,beforeTarget);
        await active.getByText('Telefonbuch').click();
        await sheet.locator('.choose').nth(10).waitFor();
        await page.keyboard.type('kie');
        await page.keyboard.press('4');
        assert.equal(await active.locator('select').inputValue(),'03055521');
        assert.equal(workOrders.length,beforeTarget);
        await active.getByText('Wahlfeld').click();
        await sheet.locator('input').fill('03055566');
        await page.keyboard.press('Enter');
        await Promise.all([page.waitForResponse(r=>r.url().includes('action=transfer')),active.locator('[data-mode=attended]').click()]);
        assert.equal(workOrders.at(-1).target,'03055566');
        assert.equal(workOrders.at(-1).target_type,'external');
        assert.equal(workOrders.at(-1).call_id,incomingId);
        deskV2.transfers=[{transfer_id:transferId,request_id:workOrders.at(-1).request_id,phase:'consulting',
            target:'03055566',mode:'attended',allowed_actions:['cancel'],can_cancel:true,can_complete:false}];
        await Promise.all([page.waitForResponse(r=>r.url().includes('action=cancel')),page.locator('[data-control=cancel]').click()]);
        assert.equal(workOrders.at(-1).transfer_id,transferId);
        deskV2.calls=[];
        deskV2.transfers=[];
        deskV2.events=[{extension:'300',role:'employee',phase:'leg_ended',call_id:transferId,
            reason:'no_answer',at:new Date(Date.now()-60000).toISOString()}];
        deskV2.extensions.at(-1).state='idle';
        await page.waitForFunction(()=>!document.querySelector('[data-dial="201"]').disabled);
        await redial.locator('svg').click();
        await sheet.locator('.choose').first().waitFor();
        assert.equal(await sheet.locator('#phone-title').innerText(),'Wahlwiederholung');
        await sheet.locator('[data-do="close"]').click();
        await page.keyboard.press('x');
        await sheet.locator('.choose').first().waitFor();
        assert.match(await sheet.innerText(),/Angenommen/);
        assert.match(await sheet.innerText(),/Verpasst/);
        assert.equal(await sheet.locator('.choose:disabled').count(),1);
        await keyDial('1','03055511');
        // A live overview alone is insufficient. Verify the desk's own phone in this session.
        deskV2.extensions.at(-1).own_phone=false;
        const denied = await page.evaluate(async () => {
            const csrf=(await (await fetch('telepraxis-telephony.php?action=bootstrap')).json()).csrf_token;
            const response=await fetch('telepraxis-telephony.php?action=desk',{method:'POST',
                headers:{'X-Kienzlefon-CSRF':csrf,'Content-Type':'application/json'},
                body:JSON.stringify({client_id:'laptop',call_control_version:2})});
            return [response.status,(await response.json()).error?.code];
        });
        assert.deepEqual(denied,[403,'client_forbidden']);
        deskV2.extensions.at(-1).own_phone=true;
        // Automatic pairing, revocation during a conversation and recovery with a different phone.
        binding={directory_available:true,workplace_bound:true,desk_available:true,reason_code:null};
        deskV2.calls=[{id:incomingId,state:'connected',peer_number:'03055511',allowed_actions:['blind'],can_transfer:true}];
        await active.getByText('Vermitteln').waitFor();
        await page.keyboard.press('w');
        await sheet.locator('.dial-number').waitFor();
        const ordersBeforeLoss=workOrders.length;
        binding={directory_available:true,workplace_bound:false,desk_available:false,reason_code:'workplace_forbidden'};
        await page.getByText('Die Middleware hat das gewählte Telefon nicht bestätigt.').waitFor();
        assert.equal(await sheet.isVisible(),false);
        assert.equal(await active.count(),0);
        assert.equal(await page.locator('#workplace-input-menu').inputValue(),'');
        await page.locator('[data-state=idle] [data-dial="201"]:disabled').waitFor();
        binding={directory_available:false,workplace_bound:false,desk_available:false,reason_code:'directory_unavailable'};
        await page.locator('[data-state=unknown] [data-dial="201"]').waitFor();
        assert.equal(await page.locator('[data-state=idle]').count(),0);
        deskV2.calls=[];
        deskV2.extension='201';
        deskV2.label='Empfang';
        Object.assign(deskV2.extensions[0],{own_phone:true,click_to_dial_source:true,dial:false});
        Object.assign(deskV2.extensions.at(-1),{own_phone:false,click_to_dial_source:false,dial:true});
        binding={directory_available:true,workplace_bound:true,desk_available:true,reason_code:null};
        await page.locator('[data-dial="300"]:enabled').waitFor();
        assert.equal(await page.locator('#workplace-input-menu').inputValue(),'201');
        assert.equal(await page.locator('[data-dial="201"]').isDisabled(),true);
        assert.equal(await active.count(),0);
        assert.equal(workOrders.length,ordersBeforeLoss);
        await Promise.all([page.waitForResponse(r=>r.url().includes('action=dial')),page.locator('[data-dial="300"]').click()]);
        assert.equal(workOrders.at(-1).target,'300');
        assert.equal(workOrders.at(-1).target_type,'internal');
        await page.locator('[data-dial="300"]:enabled').waitFor();
        deskV2.available=false;
        await page.locator('[data-dial="300"]:disabled').waitFor();
        assert.equal(await page.locator('[data-control]').count(),0);
        await page.locator('#menu-toggle-btn').click();
        await page.locator('#telephony-toggle').uncheck();
        await page.locator('#menu-toggle-btn').click();
        deskV2.available=true;
        await Promise.all([page.waitForResponse(r=>r.url().includes('action=patient')),announce.locator('[data-patient="57"]').click()]);
        assert.equal(workOrders.at(-1).client_id,'laptop');
        assert.equal(workOrders.at(-1).patient_number,57);

        // Switch to the approved Fon 3.2 directory, retaining a stale local bookmark.
        directory=true;
        await page.evaluate(()=>{
            localStorage.setItem('kienzlefon_telephony_enabled','1');
            localStorage.setItem('kienzlefon_phone:'+location.pathname,'201');
        });
        await ready(base+'?benutzer=Test&arbeitsplatz=forged');
        await page.getByText('Bitte ein Telefon auswählen.',{exact:true}).waitFor();
        const headerPhone=page.locator('#header-summary [data-summary-key="platz"] strong');
        assert.equal(await headerPhone.textContent(),'—');
        assert.equal(selections,0);
        await page.locator('select#workplace-input-setup').selectOption('300');
        await page.locator('#menu-toggle-btn').click();
        await page.locator('#bookmark-link-btn').click();
        const mobileBookmark = await page.evaluate(()=>navigator.clipboard.readText());
        assert.equal(mobileBookmark,base+'?benutzer=Test&arbeitsplatz=300');
        assert.equal(selections,0,'Kopieren eines Entwurfs darf die Auswahl nicht ändern');
        await page.locator('#menu-toggle-btn').click();
        const [selectionAnswer]=await Promise.all([page.waitForResponse(r=>r.url().includes('action=select-phone')),
            page.locator('#save-workplace-btn-setup').click()]);
        assert.ok(!(await selectionAnswer.text()).includes(stamp));
        await page.locator('[data-workplace-dial]:enabled').first().waitFor();
        assert.equal(await headerPhone.textContent(),'300');
        assert.equal(await announce.locator('[data-patient="57"]').isDisabled(),true);
        const recordButton=announce.locator('[data-patient="57"]');
        assert.match(await recordButton.getAttribute('title'),/Middleware aktualisieren/);
        assert.equal(await page.evaluate(()=>localStorage.getItem('kienzlefon_phone:'+location.pathname)),null);
        selectedGdt=true;
        await ready(base);
        await page.locator('[data-workplace-dial]:enabled').first().waitFor();
        assert.equal(await headerPhone.textContent(),'300');
        assert.equal(selections,1);
        const checkGdt=async extension=>{
            const [answer]=await Promise.all([page.waitForResponse(r=>r.url().includes('action=patient')),recordButton.click()]);
            const data=await answer.json();
            assert.equal(data.status,'sent');
            assert.equal(data.gdt_extension,extension);
            assert.equal(workOrders.at(-1).patient_number,57);
            assert.equal(workOrders.at(-1).extension,extension);
        };
        await checkGdt('300');
        deskFailure=true;
        await page.locator('#telephony-calls .pending').waitFor();
        assert.equal(await headerPhone.textContent(),'300');
        assert.equal(await recordButton.isDisabled(),true);
        deskFailure=false;
        await page.locator('[data-workplace-dial]:enabled').first().waitFor();
        assert.equal(selections,1);
        await page.locator('#menu-toggle-btn').click();
        await page.locator('select#workplace-input-menu').selectOption('201');
        await page.locator('#save-workplace-btn-menu').click();
        await page.waitForFunction(()=>document.querySelector('#header-summary [data-summary-key="platz"] strong')?.textContent==='201');
        await page.locator('#menu-toggle-btn').click();
        await checkGdt('201');
        await page.keyboard.press('t');
        await Promise.all([page.waitForResponse(r=>r.url().includes('action=dial')),page.locator('[data-dial="300"]:enabled').click()]);
        assert.equal(workOrders.at(-1).target_type,'internal');
        assert.equal(workOrders.at(-1).extension,'201');
        assert.equal(workOrders.at(-1).target,'300');
        await page.locator('[data-dial="300"]:enabled').waitFor();
        await page.locator('#menu-toggle-btn').click();
        await page.locator('select#workplace-input-menu').selectOption('');
        await page.locator('#save-workplace-btn-menu').click();
        await page.waitForFunction(()=>document.querySelector('#header-summary [data-summary-key="platz"] strong')?.textContent==='—');
        assert.equal(await recordButton.isDisabled(),true);
        assert.match(await recordButton.getAttribute('title'),/Telefon auswählen/);
        assert.equal(releases,1);
        assert.equal(selections,2);

        // A bookmark requests one verified extension, never a call or an identity change.
        const priorOrders = workOrders.length;
        const bookmarkReady = async (url, ext, count) => {
            await ready(url);
            await page.locator('[data-workplace-dial]:enabled').first().waitFor();
            assert.equal(await headerPhone.textContent(),ext);
            assert.equal(await page.locator('#workplace-input-menu').inputValue(),ext);
            assert.equal(selected,ext);
            assert.equal(selections,count);
            assert.equal(workOrders.length,priorOrders);
        };
        await bookmarkReady(mobileBookmark,'300',3);
        await bookmarkReady(mobileBookmark,'300',3);
        await page.locator('#menu-toggle-btn').click();
        await page.locator('#user-input-menu').fill('');
        await page.locator('select#workplace-input-menu').selectOption('201');
        await page.locator('#bookmark-link-btn').click();
        const phoneOnly = await page.evaluate(()=>navigator.clipboard.readText());
        assert.equal(phoneOnly,base+'?arbeitsplatz=201');
        await bookmarkReady(phoneOnly,'201',4);
        assert.equal(await page.locator('#user-input-setup').inputValue(),'Test');
        await bookmarkReady(base+'?benutzer=Julia','201',4);
        await bookmarkReady(base+'?benutzer=Test&arbeitsplatz=3.00','201',4);
        await bookmarkReady(base+'?benutzer=Test&arbeitsplatz=300&arbeitsplatz=201','201',4);
        await ready(base+'?benutzer=Test&arbeitsplatz=8888');
        await page.getByText('Telefon aus dem Bookmark nicht verfügbar.',{exact:false}).waitFor();
        await page.waitForResponse(r=>r.url().includes('action=status'));
        assert.equal(await headerPhone.textContent(),'—');
        assert.equal(await page.locator('[data-workplace-dial]:enabled').count(),0);
        assert.equal(selections,4);
        assert.equal(selected,'201');
        await page.locator('select#workplace-input-setup').selectOption('300');
        await page.locator('#save-workplace-btn-setup').click();
        await page.locator('[data-workplace-dial]:enabled').first().waitFor();
        assert.equal(selected,'300');
        assert.equal(selections,5);

        // A bookmark also works when the user has hidden the live overview.
        await page.evaluate(()=>localStorage.setItem('kienzlefon_telephony_enabled','0'));
        await ready(phoneOnly);
        await page.waitForFunction(()=>document.querySelector('#header-summary [data-summary-key="platz"] strong')?.textContent==='201');
        assert.equal(await page.locator('#telephony-toggle').isChecked(),false);
        assert.equal(selected,'201');
        assert.equal(selections,6);
        await page.evaluate(()=>localStorage.setItem('kienzlefon_telephony_enabled','1'));

        // A link from a separate origin must not change the active phone.
        const otherOrigin = `http://127.0.0.1:${middleware.address().port}/other`;
        await page.route(otherOrigin, route=>route.fulfill({contentType:'text/html',body:`<a href="${mobileBookmark}">App</a>`}));
        await page.goto(otherOrigin);
        await page.getByText('App',{exact:true}).click();
        await page.locator('[data-workplace-dial]:enabled').first().waitFor();
        assert.equal(await headerPhone.textContent(),'201');
        assert.equal(selections,6);

        // Removal between listing and selection must not trigger a retry or fallback.
        refuseSelection=true;
        await ready(mobileBookmark);
        await page.locator('#telephony-calls').getByText(/Nebenstelle entfernt/).waitFor();
        await page.waitForResponse(r=>r.url().includes('action=status'));
        assert.equal(await headerPhone.textContent(),'—');
        assert.equal(await page.locator('[data-workplace-dial]:enabled').count(),0);
        assert.equal(refused,1);
        assert.equal(selections,6);
        assert.equal(selected,'201');
        refuseSelection=false;
        assert.equal(releases,1);
        assert.equal(workOrders.length,priorOrders);

        // A missing scoped key and a changed configuration cannot restore alternate dial links in a v2 session.
        fs.renameSync(tokenFile+'.workplace',tokenFile+'.unavailable');
        fs.writeFileSync(configFile,legacyConfig);
        await ready(base+'?benutzer=Test&arbeitsplatz=forged');
        await page.locator('.phone-digits').first().waitFor({state:'attached'});
        assert.equal(await page.locator('a[href^="tel:"],a[href*="/waehlen?"],[data-workplace-dial]').count(),0);
        assert.deepEqual(errors, []);
        assert.deepEqual(external, [], 'No external requests may be made');
        console.log('PASS: legacy UI, recordings, lazy trash, multiple requests, WAV byte ranges and the same-origin telephony workflow.');
    } finally {
        if (browser) await browser.close();
        if (server) { server.kill(); await new Promise(resolve => server.once('exit', resolve)); }
        if (middleware) await new Promise(resolve => middleware.close(resolve));
        fs.rmSync(site, {recursive: true, force: true});
        fs.rmSync(config, {recursive: true, force: true});
    }
})().catch(error => {console.error(error); process.exitCode = 1;});
