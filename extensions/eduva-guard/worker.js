importScripts('sites.js');
const store = chrome.storage.session;
const state = async () => (await store.get('guard')).guard;
const valid = g => g && Date.now() < g.until;

async function stop() {
  await store.remove(['guard','last']);
  for (const port of ports) port.disconnect();
  ports.clear();
  await chrome.action.setBadgeText({text: ''});
}

async function handle(msg, sender) {
  const g = await state();
  if (sender.url === chrome.runtime.getURL('popup.html')) {
    if (msg.type === 'stop') return stop();
    if (msg.type === 'status') {
      const enabled = !!valid(g);
      const connected = enabled && Date.now() - g.verified < 7500;
      return {enabled, connected, live: connected && g.live, exam:g?.exam, verified:g?.verified, site: g?.site, tab: g?.tab, error: g?.error};
    }
    return;
  }
  if (!sender.tab) return;
  const url = new URL(sender.url);
  if (!guardOrigins.has(url.origin) || !/^\/kuis\/\d+\/kerjakan$/.test(url.pathname)) return;
  const tab = sender.tab.id;
  if (!await chrome.permissions.contains({permissions:['tabs']})) return stop();
  if (msg.type === 'enable') {
    if (valid(g) && g.tab !== tab) return;
    await store.remove('last');
    await store.set({guard: {tab, site:url.origin, path: url.pathname, until: Date.now()+16000}});
    return true;
  }
  if (g && !valid(g)) return stop();
  if (!valid(g) || g.tab !== tab || g.site !== url.origin || g.path !== url.pathname) return;
  if (msg.type === 'error') {
    await store.set({guard:{...g,verified:0,error:msg.message}});
    await chrome.action.setBadgeText({text:'!'});
    return;
  }
  if (msg.type === 'end') return stop();
  if (msg.type === 'check') return true;
  if (msg.type !== 'pulse') return;
  const response = await fetch(g.site+'/guard/verify', {
    method:'POST', credentials:'omit', redirect:'error',
    headers:{'Content-Type':'application/json', Accept:'application/json'},
    body:JSON.stringify({nonce:msg.nonce, start:msg.start === true, domain:g.live && msg.active ? msg.domain : null})
  });
  if (!response.ok) return;
  const {active,proof} = await response.json();
  if (g.live && !active) return stop();
  if ((await state())?.tab !== tab) return;
  await store.set({guard:{...g,exam:msg.exam ?? g.exam,live:active,error:null,verified:Date.now(),until:Date.now()+16000}});
  await chrome.action.setBadgeText({text:active?'ON':'OK'});
  return msg.start ? proof : true;
}

chrome.runtime.onMessage.addListener((m,s,reply)=>{
  handle(m,s).then(reply,()=>reply(false));
  return true;
});
chrome.permissions.onRemoved.addListener(p=>{ if (p.permissions?.includes('tabs')) stop(); });
chrome.tabs.onRemoved.addListener(async id=>{if ((await state())?.tab===id) await stop()});
chrome.tabs.onUpdated.addListener(async (id,change,tab)=>{
  const g=await state();
  if (!valid(g) || !change.url) return;
  if (id===g.tab) {
    if (new URL(change.url).origin+new URL(change.url).pathname!==g.site+g.path) await stop();
  } else if (tab.active) await observe();
});
async function observe() {
  const g=await state();
  if (!valid(g) || !g.live) return;
  const win=await chrome.windows.getLastFocused();
  if (!win.focused || win.incognito) return;
  const [tab]=await chrome.tabs.query({active:true, windowId:win.id});
  if (!tab?.url || tab.id===g.tab) {
    await store.remove('last');
    return;
  }
  const url=new URL(tab.url);
  if (!['http:', 'https:'].includes(url.protocol) || guardOrigins.has(url.origin)) return;
  const domain=url.hostname;
  if (!/^[a-z0-9.-]+$/.test(domain) || (await store.get('last')).last===domain) return;
  await store.set({last:domain});
  await chrome.tabs.sendMessage(g.tab,{type:'domain',domain}).catch(()=>{});
}
chrome.tabs.onActivated.addListener(observe);
chrome.windows.onFocusChanged.addListener(observe);

// The browser closes this port when Guard is disabled or uninstalled.
const ports = new Set();
chrome.runtime.onConnectExternal.addListener(port => {
  const sender = port.sender;
  if (port.name !== 'exam' || !sender.tab || !guardOrigins.has(sender.origin) || sender.frameId !== 0) {
    port.disconnect();
    return;
  }
  ports.add(port);
  port.onDisconnect.addListener(() => ports.delete(port));
  port.onMessage.addListener(async message => {
    try {
      const proof = message.nonce
        ? await handle({type:'pulse', nonce:message.nonce, start:true}, sender)
        : await handle({type:'check'}, sender);
      if (!proof) return port.disconnect();
      port.postMessage(message.nonce ? {proof} : {connected:true});
    } catch {
      port.disconnect();
    }
  });
});
