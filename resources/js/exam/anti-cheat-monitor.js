const token = () => document.querySelector('meta[name="csrf-token"]').content;
export async function monitorExam(app) {
 if (app._monitorStarted || !app.$refs.examForm) return;
 app._monitorStarted = true;
 const form=app.$refs.examForm,base=`/kuis/${app.quizId}`;
 const status=document.createElement('p'),warning=document.createElement('p');
 status.className='p-3 bg-blue-50 text-sm';status.setAttribute('role','status');warning.className='p-3 bg-amber-50 text-sm';warning.setAttribute('role','alert');form.before(status,warning);
 form.inert=true;
 const headers={'Accept':'application/json','X-CSRF-TOKEN':token()};
 async function api(path,body,options={}){const r=await fetch(base+path,{...options,method:body===undefined?'GET':'POST',headers:{...headers,...(!(body instanceof FormData)?{'Content-Type':'application/json'}:{})},body:body===undefined?undefined:body instanceof FormData?body:JSON.stringify(body)});let d={};try{d=await r.json();}catch{}if(!r.ok){const e=Error(d.message||'Permintaan gagal');e.status=r.status;throw e;}return d;}
 let state;try{state=await api('/monitoring/state');}catch(e){status.textContent='Sesi belum dapat dipulihkan. Muat ulang ketika koneksi tersedia.';app._monitorStarted=false;return;}
 app.attemptSessionId=state.session_id;app.violationCount=state.count;app.allowResumeAfterThreshold=Boolean(state.policy?.allow_resume_after_threshold);
 if(state.access_restriction){app.accessRestriction=state.access_restriction;form.inert=true;return false;}
 const storageKey=`eduva-exam-${state.session_id}`,instanceKey=storageKey+'-instance';
 let instance=sessionStorage.getItem(instanceKey)||crypto.randomUUID();sessionStorage.setItem(instanceKey,instance);
 let sequence=Number(sessionStorage.getItem(storageKey+'-sequence')||0),stopped=false,saving=false,sending=false,submitting=false,away=false,timer,dirty=false;
 const policy=state.policy;
 let cached;try{cached=JSON.parse(sessionStorage.getItem(storageKey)||'null');}catch{}
 const queue=cached?.queue||[];
 const answers=()=>({...app.answers});
 function persist(){sessionStorage.setItem(storageKey,JSON.stringify({answers:answers(),dirty,queue}));}
 function finish(){window.dispatchEvent(new Event('eduva-finished'));stopped=true;clearInterval(timer);clearInterval(app.timerInterval);sessionStorage.removeItem(storageKey);form.inert=true;status.textContent='Ujian telah dikumpulkan. Jawaban dan log tetap tersimpan.';warning.textContent='';const link=document.createElement('a');link.href=form.dataset.returnUrl;link.textContent='Kembali ke kelas';link.className='text-blue-700 p-3';status.after(link);}
 function restrict(data){app.accessRestriction=data.access_restriction;app.allowResumeAfterThreshold=Boolean(data.allow_resume);app.violationCount=data.count;stopped=true;clearInterval(timer);clearInterval(app.timerInterval);form.inert=true;status.textContent='Akses ujian dibatasi oleh kebijakan monitoring.';warning.textContent='';}
 if(state.finished){finish();return;}
 // Identify cloned tabs without collecting device information.
 const channel=typeof BroadcastChannel==='function'?new BroadcastChannel(storageKey):null;
 channel?.addEventListener('message',e=>{if(e.data?.type==='probe'&&e.data.instance===instance)channel.postMessage({type:'occupied',instance});if(e.data?.type==='occupied'&&e.data.instance===instance&&!timer){instance=crypto.randomUUID();sessionStorage.setItem(instanceKey,instance);}});
 channel?.postMessage({type:'probe',instance});await new Promise(resolve=>setTimeout(resolve,150));
 try{await api('/monitoring/claim',{instance_id:instance});}catch(e){status.textContent=e.status===423?'Ujian aktif di jendela lain. Tutup jendela tersebut dan tunggu 20 detik sebelum memuat ulang.':'Sesi belum dapat dibuka. Periksa koneksi lalu muat ulang.';return;}
 const input=document.createElement('input');input.type='hidden';input.name='instance_id';input.value=instance;form.append(input);
 if(cached?.dirty && cached.answers){
    const {_flagged, ...restored}=cached.answers;
    Object.assign(app.answers, restored);
    if(Array.isArray(_flagged)) app.flagged=_flagged;
 }
 async function save(){if(stopped||saving)return;saving=true;const snapshot=answers();const seq=++sequence;sessionStorage.setItem(storageKey+'-sequence',sequence);try{const d=await api('/heartbeat',{instance_id:instance,sequence:seq,focused:document.hasFocus()&&!document.hidden,answers:snapshot});if(d.finished){finish();return;}if(d.remaining_seconds>=0)app.remainingSeconds=d.remaining_seconds;app.violationCount=d.count;if(d.policy)Object.assign(policy,d.policy);if(d.teacher_warning)warning.textContent='Peringatan guru: '+d.teacher_warning;if(JSON.stringify(snapshot)===JSON.stringify(answers()))dirty=false;persist();status.textContent='Jawaban teks tersimpan • Terhubung';}catch(e){if(e.status===423){const current=await api('/monitoring/state').catch(()=>null);if(current?.access_restriction){restrict({access_restriction:current.access_restriction,allow_resume:current.policy?.allow_resume_after_threshold,count:current.count});}else{status.textContent='Sesi ujian aktif di jendela lain. Jawaban lokal dipertahankan.';stopped=true;form.inert=true;clearInterval(timer);clearInterval(app.timerInterval);}}else{status.textContent='Koneksi terganggu. Jawaban teks disimpan sementara di tab ini.';}}finally{saving=false;}}
 async function flush(){if(stopped||sending)return;sending=true;try{while(queue.length&&!stopped){while(saving&&!stopped)await new Promise(resolve=>setTimeout(resolve,20));await save();if(stopped)break;const d=await api('/monitoring/events',queue[0],{keepalive:true});app.violationCount=d.count;
 if (policy.preset==='guard' && d.count && !d.access_restriction) {
   warning.textContent=d.count===2?'Peringatan terakhir. Pelanggaran berikutnya mengunci ujian.':'Peringatan pertama. Tetap di halaman ujian dalam layar penuh.';
 }
 queue.shift();persist();if(d.finished){finish();break;}if(d.access_restriction){restrict(d);break;}if(d.action==='warning'){app.violationMessage='Batas perpindahan tab tercapai. Anda masih dapat melanjutkan ujian.';app.violationModal=true;}}}catch(e){if(e.status===409){const d=await api('/monitoring/state').catch(()=>null);if(d?.finished)finish();}else if(e.status===422){queue.shift();persist();}else status.textContent='Kejadian menunggu koneksi untuk dikirim.';}finally{sending=false;}}
 function emit(type){if(stopped||!policy.enabled)return;queue.push({event_uuid:crypto.randomUUID(),instance_id:instance,event_type:type,client_timestamp:new Date().toISOString()});persist();void flush();}
 function focus(){if(stopped)return;const lost=(policy.tab_switch&&document.hidden)||(policy.window_focus&&!document.hasFocus());if(lost){if(!away){away=true;emit(document.hidden?'PAGE_HIDDEN':'WINDOW_BLUR');if(policy.warnings)warning.textContent='Halaman ujian kehilangan fokus. Kejadian dicatat untuk tinjauan guru.';}}else if(away){away=false;emit('FOCUS_RESTORED');}}
 document.addEventListener('visibilitychange',focus);window.addEventListener('blur',focus);window.addEventListener('focus',()=>setTimeout(focus,120));
 document.addEventListener('fullscreenchange',()=>{emit(document.fullscreenElement?'FULLSCREEN_ENTER':'FULLSCREEN_EXIT');if(policy.fullscreen&&!document.fullscreenElement)warning.textContent='Anda keluar layar penuh. Aktifkan kembali sesuai aturan ujian.';});
 if(policy.fullscreen){const b=document.createElement('button');b.type='button';b.textContent='Aktifkan layar penuh';b.className='p-3 text-blue-700';b.onclick=()=>document.documentElement.requestFullscreen?.().catch(()=>warning.textContent='Layar penuh tidak didukung. Hubungi guru untuk akomodasi.');form.before(b);if(!document.fullscreenEnabled&&policy.fullscreen_fallback==='block'){status.textContent='Layar penuh diperlukan. Gunakan browser yang mendukung atau hubungi guru.';return;}if(document.fullscreenElement)emit('FULLSCREEN_ENTER');}
 if(policy.enabled&&policy.interactions){['copy','paste','cut','contextmenu'].forEach(type=>document.addEventListener(type,e=>{if(stopped)return;if(policy['monitor_'+type])emit(type.toUpperCase());if(policy.restrict_clipboard||policy['restrict_'+type])e.preventDefault();}));document.addEventListener('keydown',e=>{if(stopped||e.repeat||!policy.monitor_shortcuts)return;const key=e.key.toLowerCase();if(key==='f12'||((e.ctrlKey||e.metaKey)&&(['p','s'].includes(key)||(e.shiftKey&&key==='i'))))emit('SHORTCUT_ATTEMPT');});}
 form.addEventListener('input',()=>{dirty=true;persist();});
 form.addEventListener('change', async event => {
    const el=event.target, id=el.name?.match(/^files\[(\d+)\]$/)?.[1];
    if(!id || !el.files?.[0]) return;
    const fd=new FormData();
    fd.append('instance_id',instance);
    fd.append('question_id',id);
    fd.append('file',el.files[0]);
    try {await api('/monitoring/upload',fd);status.textContent='Lampiran tersimpan di server.';}
    catch {warning.textContent='Lampiran belum tersimpan. Pilih ulang saat koneksi tersedia.';}
 });
 window.finishExam=async(timeout=false)=>{if(stopped||submitting)return;if(!timeout&&!confirm('Kumpulkan jawaban sekarang?'))return;submitting=true;warning.textContent='Mengumpulkan jawaban…';clearInterval(app.timerInterval);try{await save();if(stopped)return;const fd=new FormData(form);fd.set('is_timeout',timeout?'1':'0');const r=await fetch(form.action,{method:'POST',headers:{'X-CSRF-TOKEN':token()},body:fd});if(!r.ok)throw Error();finish();}catch{warning.textContent='Pengumpulan belum berhasil. Coba kembali saat koneksi tersedia.';persist();}finally{submitting=false;}};
 form.addEventListener('submit',e=>{e.preventDefault();void window.finishExam(false);});
 window.addEventListener('pagehide',()=>{if(stopped)return;persist();const payload={event_uuid:crypto.randomUUID(),instance_id:instance,event_type:'PAGE_LEAVE',client_timestamp:new Date().toISOString(),_token:token()};if(policy.enabled)navigator.sendBeacon(base+'/monitoring/events',new Blob([JSON.stringify(payload)],{type:'application/json'}));stopped=true;clearInterval(timer);});
 form.inert=false;timer=setInterval(()=>{void save();void flush();},Math.max(2,state.heartbeat_seconds)*1000);await save();emit('PAGE_RELOAD');return true;
}
