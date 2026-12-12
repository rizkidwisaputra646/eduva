if (location.origin === 'http://127.0.0.1:8000' && document.querySelector('[data-guard]')) {
  const send = msg => chrome.runtime.sendMessage(msg);
  let busy = false;
  async function pulse(domain) {
    if (busy && !domain) return;
    busy = true;
    try {
      if (!await send({type:'check'})) return;
      const res = await fetch(location.pathname.replace('/kerjakan','/guard'), {
        method:'POST', headers:{Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content}
      });
      if (!res.ok) return;
      const {nonce,active} = await res.json();
      if (await send({type:'pulse',nonce,active,domain})) {
        window.dispatchEvent(new Event('eduva-connected'));
        if (document.querySelector('[data-guard="setup"]')) location.reload();
      }
    } catch {} finally { busy=false; }
  }
  chrome.runtime.onMessage.addListener((msg,s,reply)=>{
    if (msg.type==='enable') {
      send(msg).then(ok=>{ reply(!!ok); if(ok) pulse(); });
      return true;
    }
    if (msg.type==='domain') pulse(msg.domain);
  });
  window.addEventListener('eduva-finished',()=>send({type:'end'}));
  window.addEventListener('eduva-start',()=>pulse());
  setInterval(()=>pulse(),2500);
  pulse();
}
