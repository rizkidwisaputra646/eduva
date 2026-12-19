// Run after npm run build and npx playwright install chromium.
// Uses a disposable profile, a fresh SQLite DB, and the actual Guard service worker.
import { chromium } from 'playwright';
import assert from 'node:assert/strict';
import { spawn, execFileSync } from 'node:child_process';
import { createServer } from 'node:net';
import fs from 'node:fs';
import path from 'node:path';
import { tmpdir } from 'node:os';
import { setTimeout as wait } from 'node:timers/promises';

const listener = createServer();
await new Promise(resolve => listener.listen(0,'127.0.0.1',resolve));
const port = listener.address().port;
await new Promise(resolve => listener.close(resolve));
const origin = 'http://127.0.0.1:' + port;
const dir = fs.mkdtempSync(path.join(tmpdir(),'eduva-guard-test-'));
const ext = path.join(dir,'chrome');
const db = path.join(dir,'exam.sqlite');
const env = {...process.env, APP_ENV:'testing', DB_DATABASE:db, DB_CONNECTION:'sqlite', DB_URL:'',
    APP_URL:origin, CACHE_STORE:'database', SESSION_DRIVER:'database', TEST_GUARD:'true', BCRYPT_ROUNDS:'4'};
const php = args => execFileSync('php',args,{env,encoding:'utf8',windowsHide:true});
let server, browser;
try {
    fs.writeFileSync(db,'');
    php(['artisan','migrate','--force','--no-interaction']);
    const quiz = JSON.parse(php(['tests/browser/fixture.php'])).strict;
    server = spawn('php',['-S','127.0.0.1:'+port,'-t','public'],{env,stdio:'ignore',windowsHide:true});
    fs.cpSync('extensions/eduva-guard',ext,{recursive:true});
    const manifest = JSON.parse(fs.readFileSync(path.join(ext,'manifest.json')));
    // Headless Chromium cannot present the optional "tabs" permission dialog.
    manifest.permissions.push(...manifest.optional_permissions);
    delete manifest.optional_permissions;
    fs.writeFileSync(path.join(ext,'manifest.json'),JSON.stringify(manifest));
    const sites = path.join(ext,'sites.js');
    fs.writeFileSync(sites,fs.readFileSync(sites,'utf8').replace('http://127.0.0.1:8000',origin));
    browser = await chromium.launchPersistentContext('',{channel:'chromium',headless:true,
        args:['--disable-extensions-except='+ext,'--load-extension='+ext]});
    browser.setDefaultTimeout(12000);
    const sw = browser.serviceWorkers()[0] || await browser.waitForEvent('serviceworker');
    const page = browser.pages()[0];
    const errors = [];
    page.on('pageerror',e=>errors.push(e.message));
    page.on('response',r=>{ if (r.url().startsWith(origin) && r.status()>=400) errors.push([r.status(),r.url()]); });
    async function login(p,role) {
        await p.route('**/*',route=>route.request().url().startsWith(origin)?route.continue():route.abort());
        await p.goto(origin+'/login',{waitUntil:'domcontentloaded'});
        await p.fill('[name=identity_number]','monitor-'+role);
        await p.fill('[name=password]','test-password');
        await p.getByRole('button',{name:/Masuk/}).click();
        await p.waitForURL('**/dashboard');
    }
    await login(page,'student');
    await page.goto(origin+'/kuis/'+quiz+'/kerjakan',{waitUntil:'domcontentloaded'});
    await page.waitForSelector('[data-guard=setup]');
    const popup = await browser.newPage();
    await popup.goto(sw.url().replace('worker.js','popup.html'));
    assert(await popup.locator('header img[alt="EDUVA"]').evaluate(img => img.naturalWidth > 0));
    await page.bringToFront();
    await popup.waitForSelector('#power:enabled');
    await popup.evaluate(()=>document.querySelector('#power').click());
    await page.waitForFunction(()=>window.guardReady);
    const shield = page.locator('#eduva-screen-shield');
    assert.equal(await shield.count(),0);
    await page.getByRole('checkbox').check();
    await page.getByRole('button',{name:'Mulai Ujian Sekarang'}).click();
    await page.waitForSelector('input[name=instance_id]',{state:'attached'});
    await shield.waitFor();
    await page.waitForFunction(()=>document.hasFocus() && document.fullscreenElement);
    assert.equal(await shield.locator('canvas').count(),1);
    await page.keyboard.press('Control+p');
    await page.waitForSelector('[data-cover]');
    await page.waitForSelector('[data-cover]',{state:'detached'});
    await page.emulateMedia({media:'print'});
    assert.equal(await page.locator('[data-exam-work]').isVisible(),false);
    await page.emulateMedia({media:'screen'});
    const cdp = await browser.newCDPSession(page);
    await cdp.send('Input.dispatchKeyEvent',{type:'keyUp',code:'PrintScreen',key:'PrintScreen'});
    await page.waitForSelector('[data-cover]');
    await page.waitForSelector('[data-cover]',{state:'detached'});
    const windows = await page.evaluate(()=>navigator.platform.startsWith('Win'));
    if (windows) {
        await cdp.send('Input.dispatchKeyEvent',{type:'keyDown',code:'KeyR',key:'r',modifiers:5});
        await page.waitForSelector('[data-cover]');
        await page.waitForSelector('[data-cover]',{state:'detached'});
    }
    const tab = await browser.newPage();
    await tab.route('https://web.whatsapp.com/**',r=>r.fulfill({body:'Test tab'}));
    await tab.bringToFront();
    await tab.goto('https://web.whatsapp.com/testing-only');
    await page.waitForSelector('html.eduva-covered',{state:'attached'});
    await wait(800);
    await page.bringToFront();
    await page.waitForSelector('html.eduva-covered',{state:'detached'});
    const teacher = await browser.browser().newContext();
    const teacherPage = await teacher.newPage();
    await login(teacherPage,'teacher');
    await teacherPage.goto(origin+'/guru/ujian/'+quiz+'/monitoring',{waitUntil:'domcontentloaded'});
    const category = teacherPage.getByLabel('Jenis aktivitas');
    await category.selectOption('screen');
    const labels = ['Permintaan cetak','Pintasan tangkapan layar'];
    if (windows) labels.push('Pintasan perekaman layar');
    for (const text of labels) {
        await teacherPage.getByText(text,{exact:true}).first().waitFor();
    }
    await category.selectOption('domain');
    await teacherPage.getByText('WhatsApp Web · web.whatsapp.com',{exact:true}).first().waitFor();
    assert(!((await teacherPage.locator('body').innerText()).includes('/testing-only')));
    await page.bringToFront();
    await popup.waitForSelector('#power[aria-pressed=true]');
    await popup.evaluate(()=>document.querySelector('#power').click());
    await page.waitForFunction(()=>!window.guardReady);
    await shield.waitFor({state:'detached'});
    assert(await page.locator('#guard-block').isVisible());
    assert(!errors.length,JSON.stringify(errors));
    console.log('OK: connection, shield, print, shortcut indications, focus recovery and teacher filters');
} finally {
    await browser?.close();
    if(server && server.exitCode===null) {
        server.kill();
        await new Promise(resolve=>server.once('exit',resolve));
    }
    fs.rmSync(dir,{recursive:true,force:true,maxRetries:3});
}
