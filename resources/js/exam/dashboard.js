const screenSignals = {
 GUARD_SHOT_HINT: 'Pintasan tangkapan layar',
 GUARD_RECORD_HINT: 'Pintasan perekaman layar',
 GUARD_CAPTURE_MENU: 'Pintasan menu tangkapan layar',
 GUARD_PRINT: 'Permintaan cetak',
};

export function examDashboard(){return {
 screenSignals,
 grid:false, category:'', query:'', notice:'', guardFilter:false,
 labels:{WINDOW_BLUR:'Jendela kehilangan fokus', PAGE_HIDDEN:'Halaman ujian ditinggalkan', FOCUS_RESTORED:'Kembali ke ujian', FULLSCREEN_EXIT:'Keluar layar penuh', FULLSCREEN_ENTER:'Masuk layar penuh', GUARD_DOMAIN:'Domain aktif', GUARD_OFF:'Guard terputus', GUARD_ON:'Guard terhubung', TEACHER_RELEASE_RESTRICTION:'Akses dibuka kembali', THRESHOLD_LOCK:'Ujian dikunci', PAGE_RELOAD:'Halaman dimuat', COPY:'Salin', PASTE:'Tempel', CUT:'Potong', SHORTCUT_ATTEMPT:'Pintasan keyboard', CONNECTION_INTERRUPTION:'Koneksi terputus', CONNECTION_RESTORED:'Koneksi pulih', STUDENT_NOTE:'Klarifikasi siswa'},
 state(r){
   if(r.access_restriction) return 'Dikunci';
   if(r.status==='submitted')return 'Dikumpulkan';
   if(r.status==='not_started')return 'Belum mulai';
   if(r.status==='time_out')return 'Waktu habis';
   if(!r.guard)return 'Guard terputus';
   return r.focus==='unfocused'?'Di luar halaman':'Mengerjakan';
 },
 tone(r){
   return {'Dikunci':'bg-rose-100 text-rose-800','Mengerjakan':'bg-emerald-100 text-emerald-800','Di luar halaman':'bg-amber-100 text-amber-800','Dikumpulkan':'bg-blue-100 text-blue-800','Guard terputus':'bg-amber-100 text-amber-800'}[this.state(r)]||'bg-gray-100 text-gray-600';
 },
 get visibleEvents(){
   const q=this.query.toLowerCase().trim();
   return this.events.filter(e=>{
     const type=e.event_type;
     if(this.category==='counted'&&!e.counted)return false;
     if(this.category==='domain'&&type!=='GUARD_DOMAIN')return false;
     if(this.category==='screen'&&!screenSignals[type])return false;
     if(this.category==='guard'&&!['GUARD_OFF','GUARD_ON','CONNECTION_INTERRUPTION','CONNECTION_RESTORED'].includes(type))return false;
     if(this.category==='notes'&&type!=='STUDENT_NOTE')return false;
     return [e.user?.name,e.event_metadata?.domain,e.event_metadata?.app,screenSignals[type],this.labels[type],type].join(' ').toLowerCase().includes(q);
   });
 },
 notify(d){
   if(!this.updated)return;
   const last=this.events[0]?.id||0;
   const incident=d.events.filter(e=>e.id>last&&(e.counted||screenSignals[e.event_type]||['GUARD_OFF','STUDENT_NOTE'].includes(e.event_type))).sort((a,b)=>b.id-a.id)[0];
   if(incident)this.notice=(incident.user?.name||'Peserta')+' - '+(screenSignals[incident.event_type]||this.labels[incident.event_type]||incident.event_type);
 },
 async selectStudent(id){
   this.student=String(id);this.query='';this.category='';
   await this.refresh(true);
   this.$refs.timeline.scrollIntoView({block:'start'});
 },
 rows:[],events:[],reviews:[],metrics:{},search:'',student:'',classFilter:'',statusFilter:'',riskFilter:'',sort:'name',error:'',updated:'',loading:false,more:true,note:'',reviewStatus:'reviewed',selectedEvent:null,actionRow:null,actionType:'',policy:null,
 get filtered(){return this.rows.filter(r=>(!this.guardFilter||(r.status==="in_progress"&&!r.guard))&&(r.name+' '+(r.identity||'')).toLowerCase().includes(this.search.toLowerCase())&&(!this.classFilter||r.class===this.classFilter)&&(!this.statusFilter||r.status===this.statusFilter)&&(!this.riskFilter||r.risk===this.riskFilter)).sort((a,b)=>this.sort==='count'?b.count-a.count:this.sort==='activity'?(b.last_activity||'').localeCompare(a.last_activity||''):a.name.localeCompare(b.name));},
 get selectedStudent(){return this.rows.find(r=>String(r.id)===String(this.student));},
 async init(){await this.refresh(true);this._timer=setInterval(()=>{if(this._source?.readyState!==1)this.refresh();},5000);if(this.$el.dataset.sse==='1'){this._source=new EventSource(location.pathname+'/stream');this._source.addEventListener('monitoring',e=>{if(this.student){this.refresh();return;}const d=JSON.parse(e.data);this.notify(d);this.rows=d.sessions;this.metrics=d.metrics;this.updated=new Date(d.server_time).toLocaleTimeString();const ids=new Set(this.events.map(e=>e.id));this.events=[...this.events,...d.events.filter(e=>!ids.has(e.id))].sort((a,b)=>b.id-a.id);});this._source.onerror=()=>{this.error='Stream terputus. Menggunakan polling setiap 5 detik.';};}},destroy(){clearInterval(this._timer);this._source?.close();},
 async refresh(reset=false,older=false){if(this.loading){if(reset)this.reloadPending=true;return;}this.loading=true;try{const p=new URLSearchParams();if(this.student)p.set('student',this.student);if(!reset&&this.events.length)p.set(older?'before':'after',older?Math.min(...this.events.map(e=>e.id)):Math.max(...this.events.map(e=>e.id)));const r=await fetch(location.pathname+'/data?'+p,{headers:{Accept:'application/json'}});if(!r.ok)throw Error();const d=await r.json();if(!reset&&!older)this.notify(d);this.rows=d.sessions;this.metrics=d.metrics;this.updated=new Date(d.server_time).toLocaleTimeString();this.error='';if(reset){this.events=d.events;this.reviews=d.reviews;this.more=d.events.length===100;}else{const ids=new Set(this.events.map(e=>e.id));this.events=[...this.events,...d.events.filter(e=>!ids.has(e.id))].sort((a,b)=>b.id-a.id);const reviewIds=new Set(this.reviews.map(r=>r.id));this.reviews.push(...d.reviews.filter(r=>!reviewIds.has(r.id)));if(older)this.more=d.events.length===100;}}catch{this.error='Pembaruan gagal. Data terakhir ditampilkan; periksa koneksi.';}finally{this.loading=false;if(this.reloadPending){this.reloadPending=false;this.refresh(true);}}},
 async saveReview(){if(!this.note.trim())return;await this.post('/review/'+this.selectedEvent.id,{status:this.reviewStatus,note:this.note});this.selectedEvent=null;this.note='';await this.refresh(true);},
 async confirmAction(){if(!this.note.trim())return;await this.post('/'+this.actionType+'/'+this.actionRow.session_id,{note:this.note,confirmed:true});this.actionRow=null;this.note='';await this.refresh(true);},
 async post(path,body){const r=await fetch(location.pathname+path,{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},body:JSON.stringify(body)});if(!r.ok){const d=await r.json();this.error=d.message||'Gagal menyimpan';throw Error(this.error);}},
 exportUrl(format){return location.pathname+'/export?format='+format+(this.student?'&student='+this.student:'');}
};}
