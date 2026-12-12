const button=document.querySelector('button'), label=document.querySelector('#status');
chrome.runtime.sendMessage({type:'status'}).then(({enabled,live})=>{
  label.textContent=live?'Pengawasan aktif':enabled?'Terhubung':'Belum terhubung';
  button.textContent=enabled?'Hentikan Guard':'Setuju dan hubungkan tab ujian';
  button.disabled=false;
  button.onclick=async()=>{
    if(enabled) {
      await chrome.runtime.sendMessage({type:'stop'});
      return location.reload();
    }
    if(!await chrome.permissions.request({permissions:['tabs']})) return;
    const [tab]=await chrome.tabs.query({active:true,currentWindow:true});
    const ok=await chrome.tabs.sendMessage(tab.id,{type:'enable'}).catch(()=>false);
    if(ok) window.close();
    else label.textContent='Buka halaman ujian EDUVA dan muat ulang.';
  };
});
