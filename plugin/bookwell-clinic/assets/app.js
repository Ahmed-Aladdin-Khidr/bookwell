// Private app: no analytics, patient data in URLs, or browser cache of API responses.
const config = JSON.parse(document.querySelector('#bookwell-config').textContent);
const ar = config.language === 'ar';
const t = (en, arabic) => ar ? arabic : en;
const app = document.querySelector('#app');
const notice = document.querySelector('#notice');
const state = {token:null, account:null, clinic:null, dashboard:null, versions:new Map(), ready:false};
function usage(event,screen,outcome='none',duration=0){dispatchEvent(new CustomEvent('bookwell:usage',{detail:{event,screen,outcome,duration}}));}
function apiScreen(path){if(path==='session')return 'signin';if(path==='me')return 'profile';if(path==='clinics')return 'clinic_setup';if(path.includes('/invites')||path==='invite/accept')return 'staff_invite';if(path.includes('/appointments'))return 'appointment';return 'clinic';}
const errors = {
 slot_unavailable:t('That time has just been booked. Please choose another.','تم حجز هذا الوقت للتو. اختر وقتًا آخر.'),
 invalid_booking:t('Choose a valid appointment at least five minutes ahead.','اختر موعدًا صالحًا بعد خمس دقائق على الأقل.'),
 state_changed:t('This appointment changed. The latest version is loading.','تغيّر الموعد. جارٍ تحميل آخر تحديث.'),
 outside_arrival_window:t('Check-in opens 30 minutes before your appointment.','يبدأ تسجيل الوصول قبل الموعد بثلاثين دقيقة.'),
 invalid_invitation:t('This invitation is invalid, expired, or belongs to another email.','الدعوة غير صالحة أو انتهت أو تخص بريدًا آخر.'),
 sign_in_required:t('Please sign in again.','سجّل الدخول مجددًا.'),
 not_allowed:t('You do not have permission for this action.','ليس لديك إذن بهذا الإجراء.'),
 invalid_transition:t('This action is not available for your role.','هذا الإجراء غير متاح لدورك.'),
 booking_limit:t('You already have ten upcoming appointments at this clinic.','لديك بالفعل عشرة مواعيد قادمة في هذه العيادة.'),
 workspace_limit:t('Your account can own up to three clinics.','يمكن لحسابك امتلاك ثلاث عيادات بحد أقصى.'),
 setup_pending:t('Sign-in is being configured. Please try again shortly.','جارٍ إعداد تسجيل الدخول. حاول بعد قليل.'),
 delete_workspace_first:t('Delete your owned clinics before deleting your account.','احذف عياداتك قبل حذف الحساب.')
};
const labels = {
 requested:t('Waiting for dentist approval','بانتظار موافقة الطبيب'),
 scheduled:t('Scheduled','محجوز'), arrival_requested:t('Arrival requested','طلب تسجيل الوصول'), checked_in:t('At the clinic','في العيادة'),
 waiting_room:t('Waiting for the dentist','بانتظار الطبيب'),in_consultation:t('With the dentist','مع الطبيب'),completed:t('Completed','مكتمل'),cancelled:t('Cancelled','ملغي'),
 dentist:t('Dentist','طبيب'),receptionist:t('Receptionist','موظف استقبال'),patient:t('Patient','مريض')
};
function el(tag,text,cls){const node=document.createElement(tag);if(text!==undefined)node.textContent=text;if(cls)node.className=cls;return node;}
function message(text){notice.textContent=text;notice.hidden=false;clearTimeout(message.timer);message.timer=setTimeout(()=>notice.hidden=true,9000);}
function fail(error){message(errors[error.code]||t('We could not complete that action. Check your connection and try again.','تعذّر إتمام الإجراء. تحقّق من الاتصال وحاول مجددًا.'));}
function button(text,action,cls){const b=el('button',text,cls);b.type='button';b.addEventListener('click',()=>run(b,action));return b;}
async function run(control,action){control.disabled=true;try{await action();}catch(error){fail(error);}finally{if(control.isConnected)control.disabled=false;}}
function field(form,text,name,type='text',value=''){const label=el('label',text);const input=el('input');input.type=type;input.name=name;input.value=value;input.required=true;label.append(input);form.append(label);return input;}
function select(form,text,name,options){const label=el('label',text);const input=el('select');input.name=name;for(const [value,title]of options){const option=el('option',title);option.value=value;input.append(option);}label.append(input);form.append(label);return input;}
function timezoneField(parent,value){const zones=[...new Set([value,'UTC',...(Intl.supportedValuesOf?Intl.supportedValuesOf('timeZone'):['Africa/Cairo','Asia/Riyadh','Asia/Dubai','Europe/London','America/New_York'])])];const input=select(parent,t('Clinic time zone','المنطقة الزمنية للعيادة'),'timezone',zones.map(zone=>[zone,zone.replaceAll('_',' ').split('/').join(' / ')]));input.value=value;return input;}
function form(parent,submitText,handler){const f=el('form');const submit=el('button',submitText);submit.type='submit';f.addEventListener('submit',event=>{event.preventDefault();run(submit,()=>handler(new FormData(f),f));});parent.append(f);return {f,finish:()=>f.append(submit)};}
function card(title){const box=el('section',undefined,'card');box.append(el('h2',title));return box;}
const nativePending=new Map();
window.BookwellNativeResult=data=>{const entry=nativePending.get(data.id);if(!entry)return;clearTimeout(entry.timer);nativePending.delete(data.id);data.error?entry.reject(Object.assign(new Error(data.error),{code:data.error})):entry.resolve(data);};
function native(kind,data={}){return new Promise((resolve,reject)=>{const id=crypto.randomUUID();const timer=setTimeout(()=>{nativePending.delete(id);reject(new Error('native_timeout'));},60000);nativePending.set(id,{resolve,reject,timer});window.BookwellNative.postMessage(JSON.stringify({id,kind,...data}));});}
let firebase,auth;
async function token(){if(window.BookwellNative)return(await native('token')).token;return auth?.currentUser?.getIdToken()||null;}
async function authInfo(refresh=false){if(window.BookwellNative)return(await native('user',{refresh})).user;if(!auth?.currentUser)return null;if(refresh){await firebase.reload(auth.currentUser);await auth.currentUser.getIdToken(true);}return {email:auth.currentUser.email,name:auth.currentUser.displayName,emailVerified:auth.currentUser.emailVerified,providers:auth.currentUser.providerData.map(p=>p.providerId)};}
async function api(path,method='GET',data,providedToken){
 const controller=new AbortController();const timeout=setTimeout(()=>controller.abort(),12000);const measured=method!=='GET'&&!path.includes('/signals');const screen=apiScreen(path);const start=performance.now();if(measured)usage('action_attempt',screen);
 try{const bearer=providedToken===undefined?await token():providedToken;const response=await fetch(config.api+path,{method,cache:'no-store',credentials:'omit',signal:controller.signal,headers:{...(bearer?{Authorization:'Bearer '+bearer}:{}),...(data?{'Content-Type':'application/json'}:{})},body:data?JSON.stringify(data):undefined});const result=await response.json().catch(()=>({code:'connection'}));if(!response.ok){if(measured)usage('action_failure',screen,response.status===409?'conflict':response.status===401||response.status===403?'permission':response.status===400?'validation':'unavailable',performance.now()-start);throw Object.assign(new Error(result.code),{code:result.code,measured:true});}if(measured)usage('action_success',screen,'success',performance.now()-start);return result;
 }catch(error){if(measured&&!error.measured)usage('action_failure',screen,['TimeoutError','AbortError'].includes(error.name)?'timeout':'network',performance.now()-start);throw error;}finally{clearTimeout(timeout);}
}

async function init(){
 try{
  const response=await fetch(config.api+'bootstrap',{cache:'no-store',credentials:'omit'});if(!response.ok)throw new Error('setup_pending');const bootstrap=await response.json();
  if(window.BookwellNative){await native('configure',{config:bootstrap.firebase});}
  else{
   const [core,sdk]=await Promise.all([import('https://www.gstatic.com/firebasejs/13.4.0/firebase-app.js'),import('https://www.gstatic.com/firebasejs/13.4.0/firebase-auth.js')]);
   firebase=sdk;auth=sdk.getAuth(core.initializeApp(bootstrap.firebase));auth.languageCode=config.language;await sdk.setPersistence(auth,sdk.browserSessionPersistence);await auth.authStateReady();
  }
  state.ready=true;renderAuthOptions();const signin=document.querySelector('#signin');signin.disabled=false;signin.addEventListener('click',()=>run(signin,signIn));
  if(await token())await enter(false);
 }catch(error){const retry=button(t('Retry connection','إعادة الاتصال'),()=>location.reload());app.querySelector('.card').append(retry);fail(Object.assign(error,{code:error.message}));}
}
async function signIn(){
 if(window.BookwellNative)await native('sign_in');else await firebase.signInWithPopup(auth,new firebase.GoogleAuthProvider());
 await enter(true);
}
async function enter(create){
 const identity=await authInfo();
 if(identity&&!identity.emailVerified){renderVerification(identity);return;}
 try{state.account=await api(create?'session':'me',create?'POST':'GET',create?{}:undefined);}catch(error){if(error.code==='signup_required'){await api('session','POST',{});state.account=await api('me');}else throw error;}
 document.querySelector('#signout').hidden=false;
 const fragment=new URLSearchParams(location.hash.slice(1));const invite=fragment.get('invite');
 if(invite){await api('invite/accept','POST',{token:invite});history.replaceState(null,'',location.pathname+location.search);state.account=await api('me');message(t('You joined the clinic team.','انضممت إلى فريق العيادة.'));}
 const slug=new URLSearchParams(location.search).get('clinic');
 if(slug&&/^[a-z0-9-]{1,100}$/.test(slug)){const joined=await api('join/'+encodeURIComponent(slug),'POST',{});state.account=await api('me');state.clinic=joined.clinic_id;}
 renderAccount();
}
document.querySelector('#signout').addEventListener('click',async()=>{await stopCall();if(window.BookwellNative)await native('sign_out');else await firebase.signOut(auth);location.replace(location.pathname);});
const language=document.querySelector('#language');language.href+=location.search+location.hash;
function renderAccount(){
 usage('screen_view','clinic');
 app.replaceChildren();const intro=card(t('Your clinics','عياداتك'));intro.querySelector('h2').replaceWith(el('h1',t('Your clinics','عياداتك')));intro.prepend(el('p',state.account.user.name,'eyebrow'));app.append(intro);
 const choices=state.account.clinics;
 if(choices.length){const chooser=el('select');chooser.setAttribute('aria-label',t('Choose clinic','اختر العيادة'));for(const clinic of choices){const option=el('option',clinic.name+' · '+labels[clinic.role]);option.value=clinic.clinic_id;chooser.append(option);}if(!state.clinic)state.clinic=Number(choices[0].clinic_id);chooser.value=state.clinic;chooser.addEventListener('change',()=>{state.clinic=Number(chooser.value);state.versions.clear();renderClinic();});intro.append(chooser);}
 const create=card(t('Create a clinic','أنشئ عيادة'));const creation=form(create,t('Create free clinic','إنشاء عيادة مجانية'),async(data,f)=>{f.dataset.requestId||=crypto.randomUUID();const result=await api('clinics','POST',{name:data.get('name'),timezone:data.get('timezone'),request_id:f.dataset.requestId});delete f.dataset.requestId;state.clinic=result.clinic_id;state.account=await api('me');renderAccount();});field(creation.f,t('Clinic name','اسم العيادة'),'name').maxLength=100;
 const timezone=Intl.DateTimeFormat().resolvedOptions().timeZone||'UTC';timezoneField(creation.f,timezone);creation.finish();
 const details=el('details');details.append(el('summary',t('Add a clinic','إضافة عيادة')),create);intro.append(details);
 if(!choices.length){details.open=true;intro.append(el('p',t('Patients: open the link shared by your clinic to join it.','للمرضى: افتح الرابط الذي تشاركه عيادتك للانضمام.')));}
 const panel=el('div');panel.id='clinic-panel';app.append(panel);profileControls();if(state.clinic)renderClinic().catch(fail);
}
async function renderClinic(){
 usage('screen_view','clinic');
 state.dashboard=await api('clinics/'+state.clinic+'/dashboard');const d=state.dashboard;const panel=document.querySelector('#clinic-panel');panel.replaceChildren();
 const heading=card(d.clinic.name);heading.append(el('p',t('Clinic time zone: ','المنطقة الزمنية: ')+d.clinic.timezone,'muted'));const live=el('p',t('Live updates every 8 seconds while this screen is open.','تحديثات مباشرة كل ٨ ثوانٍ أثناء فتح هذه الشاشة.'),'live');heading.append(live);panel.append(heading);
 if(d.membership.is_owner)ownerControls(panel,d);
 if(d.membership.role==='patient')bookingControls(panel,d);
 const queue=card(t('At the clinic now','في العيادة الآن'));const content=el('div');content.id='queue';queue.append(content);panel.append(queue);
 const appointments=card(t('Appointments','المواعيد'));const list=el('div');list.id='appointments';appointments.append(list);panel.append(appointments);renderLive(d,false);


}
function ownerControls(panel,d){
 const settings=el('details',undefined,'card');settings.append(el('summary',t('Clinic settings','إعدادات العيادة')));
 const edit=form(settings,t('Save clinic','حفظ العيادة'),async data=>{await api('clinics/'+state.clinic+'/settings','POST',{name:data.get('name'),timezone:data.get('timezone')});state.account=await api('me');renderAccount();message(t('Clinic updated.','تم تحديث العيادة.'));});
 field(edit.f,t('Clinic name','اسم العيادة'),'name','text',d.clinic.name).maxLength=100;timezoneField(edit.f,d.clinic.timezone);edit.finish();
 settings.append(button(t('Delete clinic workspace','حذف مساحة العيادة'),async()=>{if(!confirm(t('Delete this clinic and all its appointments? This cannot be undone.','حذف هذه العيادة وجميع مواعيدها؟ لا يمكن التراجع.')))return;await api('clinics/'+state.clinic+'/settings','POST',{delete_workspace:true});state.clinic=null;state.account=await api('me');renderAccount();},'danger'));panel.append(settings);
 const section=card(t('Invite your team','ادعُ فريقك'));const invitation=form(section,t('Create invitation','إنشاء دعوة'),async data=>{const result=await api('clinics/'+state.clinic+'/invites','POST',{email:data.get('email'),role:data.get('role')});const link=new URL(location.pathname,location.origin);link.hash=new URLSearchParams({invite:result.token}).toString();const output=el('div');const label=el('label',t('Private invitation link — share only with this person','رابط دعوة خاص — شاركه مع هذا الشخص فقط'));const input=el('input');input.readOnly=true;input.value=link.href;label.append(input);output.append(label,el('p',t('Valid for 24 hours and only for the invited verified email.','صالح لمدة ٢٤ ساعة وللبريد الإلكتروني المؤكّد المدعو فقط.'),'muted'));section.append(output);});field(invitation.f,t('Staff email','البريد الإلكتروني للموظف'),'email','email');select(invitation.f,t('Role','الدور'),'role',[['receptionist',labels.receptionist],['dentist',labels.dentist]]);invitation.finish();
 const link=new URL(location.pathname,location.origin);link.searchParams.set('clinic',d.clinic.slug);section.append(el('h3',t('Patient signup link','رابط تسجيل المرضى')));const input=el('input');input.readOnly=true;input.value=link.href;input.setAttribute('aria-label',t('Patient signup link','رابط تسجيل المرضى'));section.append(input);panel.append(section);
}
function localEpoch(value,zone){
 const target=Date.parse(value+'Z');if(!Number.isFinite(target))throw new Error('invalid_booking');let result=target;
 const fmt=new Intl.DateTimeFormat('en-CA',{timeZone:zone,year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit',second:'2-digit',hourCycle:'h23'});
 for(let i=0;i<3;i++){const parts=Object.fromEntries(fmt.formatToParts(result).map(p=>[p.type,p.value]));const represented=Date.UTC(+parts.year,+parts.month-1,+parts.day,+parts.hour,+parts.minute,+parts.second);result+=target-represented;}
 const parts=Object.fromEntries(fmt.formatToParts(result).map(p=>[p.type,p.value]));if(`${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}`!==value)throw Object.assign(new Error('invalid_booking'),{code:'invalid_booking'});return Math.floor(result/1000);
}
function bookingControls(panel,d){
 const section=card(t('Book an appointment','احجز موعدًا'));const booking=form(section,t('Book appointment','حجز موعد'),async(data,f)=>{f.dataset.requestId||=(crypto.randomUUID());const result=await api('clinics/'+state.clinic+'/appointments','POST',{dentist_id:Number(data.get('dentist')),starts_at:localEpoch(data.get('when'),d.clinic.timezone),mode:data.get('mode'),request_id:f.dataset.requestId});delete f.dataset.requestId;message(t('Appointment booked.','تم حجز الموعد.'));await refresh();});const dentistSelect=select(booking.f,t('Dentist','الطبيب'),'dentist',d.staff.filter(p=>p.role==='dentist').map(p=>[p.user_id,p.name||t('Dentist ','طبيب ')+p.user_id]));const when=field(booking.f,t('Date and time in the clinic time zone','التاريخ والوقت بتوقيت العيادة'),'when','datetime-local');when.step='1800';when.addEventListener('change',()=>delete booking.f.dataset.requestId);const modeSelect=select(booking.f,t('Visit type','نوع الزيارة'),'mode',[['clinic',t('At the clinic','في العيادة')],['video',t('Video consultation','استشارة بالفيديو')]]);if(!config.features?.video)modeSelect.querySelector('option[value=video]')?.remove();booking.finish();section.append(el('p',t('Appointments last 30 minutes. If a time is unavailable, choose another.','مدة الموعد ٣٠ دقيقة. اختر وقتًا آخر إذا لم يكن الوقت متاحًا.'),'muted'));const availability=el('div');availability.setAttribute('aria-live','polite');section.append(availability);let availabilityVersion=0;const showAvailability=async()=>{const version=++availabilityVersion;try{const result=await api('clinics/'+state.clinic+'/slots?dentist='+encodeURIComponent(dentistSelect.value));if(version!==availabilityVersion||!availability.isConnected)return;availability.replaceChildren();availability.append(el('h3',t('Times already booked','المواعيد المحجوزة بالفعل')));const list=el('ul');for(const slot of result.occupied.slice(0,10))list.append(el('li',formatted(slot.starts_at,d.clinic.timezone)));availability.append(result.occupied.length?list:el('p',t('No upcoming reservations for this dentist.','لا توجد حجوزات قادمة لهذا الطبيب.')));}catch(error){fail(error);}};dentistSelect.addEventListener('change',()=>{delete booking.f.dataset.requestId;showAvailability();});when.addEventListener('change',showAvailability);if(config.features?.video)requestCallControls(section,dentistSelect);panel.append(section);showAvailability();
}
function requestCallControls(section,dentistSelect){
 section.append(el('h3',t('Need a call sooner?','تحتاج مكالمة أقرب؟')),el('p',t('Request a call now. The dentist must approve it within 15 minutes. This is not an emergency service.','اطلب مكالمة الآن. يجب أن يوافق الطبيب خلال ١٥ دقيقة. هذه ليست خدمة طوارئ.')));
 let requestId=crypto.randomUUID();section.append(button(t('Request a video consultation','طلب استشارة بالفيديو'),async()=>{await api('clinics/'+state.clinic+'/requests','POST',{dentist_id:Number(dentistSelect.value),request_id:requestId});requestId=crypto.randomUUID();message(t('Request sent. Wait for the dentist to admit you.','أُرسل الطلب. انتظر قبول الطبيب.'));await refresh();},'secondary'));
}
function formatted(epoch,zone){return new Intl.DateTimeFormat(ar?'ar-EG':'en-GB',{timeZone:zone,dateStyle:'medium',timeStyle:'short'}).format(new Date(Number(epoch)*1000));}
function renderLive(d,notify){
 const queue=document.querySelector('#queue');const list=document.querySelector('#appointments');if(!queue||!list)return;
 queue.replaceChildren();if(!d.queue.length)queue.append(el('p',t('No one is waiting right now.','لا يوجد أحد في الانتظار الآن.'),'empty'));else{const ul=el('ul',undefined,'queue');for(const entry of d.queue){const li=el('li');li.append(el('strong',entry.ticket),el('p',labels[entry.status]||entry.status));ul.append(li);}queue.append(ul);}
 list.replaceChildren();if(!d.appointments.length)list.append(el('p',t('Your appointments will appear here.','ستظهر مواعيدك هنا.'),'empty'));
 for(const appointment of d.appointments){
  const previous=state.versions.get(String(appointment.id));if(notify&&(!previous||previous!==String(appointment.version)))message(t('An appointment was updated.','تم تحديث أحد المواعيد.'));state.versions.set(String(appointment.id),String(appointment.version));
  const row=el('article',undefined,'appointment');row.append(el('h3',formatted(appointment.starts_at,d.clinic.timezone)),el('span',labels[appointment.status]||appointment.status,'badge'),el('p',t('Queue ticket: ','رقم الدور: ')+appointment.ticket));
  if(d.membership.role!=='patient')row.append(el('p',appointment.patient_name));row.append(el('p',appointment.mode==='video'?t('Video consultation','استشارة بالفيديو'):t('At the clinic','في العيادة'),'muted'));
  const actions=el('div',undefined,'actions');const role=d.membership.role;const status=appointment.status;
  const change=(next)=>async()=>{await api('clinics/'+state.clinic+'/appointments/'+appointment.id+'/state','POST',{status:next,version:Number(appointment.version)});await refresh();};
  if(role==='patient'&&status==='scheduled')actions.append(button(appointment.mode==='clinic'?t('I have arrived','وصلت إلى العيادة'):t('Enter waiting room','الدخول لغرفة الانتظار'),change(appointment.mode==='clinic'?'arrival_requested':'waiting_room')));
  if(role==='receptionist'&&['scheduled','arrival_requested'].includes(status)&&appointment.mode==='clinic')actions.append(button(t('Confirm arrival','تأكيد الوصول'),change('checked_in')));
  if(role==='dentist'&&Number(appointment.dentist_id)===Number(state.account.user.id)&&['requested','checked_in','waiting_room'].includes(status))actions.append(button(t('Start consultation','بدء الاستشارة'),change('in_consultation')));
  if(role==='dentist'&&Number(appointment.dentist_id)===Number(state.account.user.id)&&status==='in_consultation')actions.append(button(t('Complete consultation','إنهاء الاستشارة'),change('completed')));
  if(config.features?.video&&appointment.mode==='video'&&status==='in_consultation'&&(role==='patient'||Number(appointment.dentist_id)===Number(state.account.user.id)))actions.append(button(t('Join private video','الانضمام للفيديو الخاص'),()=>startCall(appointment)),button(t('Join with audio only','الانضمام بالصوت فقط'),()=>startCall(appointment,true),'secondary'));
  if((role==='patient'&&['requested','scheduled','arrival_requested','waiting_room'].includes(status))||(role==='receptionist'&&['scheduled','arrival_requested','checked_in','waiting_room'].includes(status))||(role==='dentist'&&Number(appointment.dentist_id)===Number(state.account.user.id)&&['requested','scheduled','arrival_requested','checked_in','waiting_room'].includes(status)))actions.append(button(t('Cancel','إلغاء'),async()=>{if(confirm(t('Cancel this appointment?','هل تريد إلغاء هذا الموعد؟')))await change('cancelled')();},'secondary'));
  row.append(actions);list.append(row);
 }
}
let refreshing=false;
async function refresh(){if(refreshing||!state.clinic||document.hidden)return;refreshing=true;try{const d=await api('clinics/'+state.clinic+'/dashboard');state.dashboard=d;renderLive(d,true);}catch(error){if(error.code==='not_allowed'){state.clinic=null;state.account=await api('me');renderAccount();}else fail(error);}finally{refreshing=false;}}
setInterval(()=>{if(state.account)refresh();},8000);document.addEventListener('visibilitychange',()=>{if(!document.hidden&&state.account)refresh();});

let call=null;
async function stopCall(){if(!call)return;const ended=call;call=null;clearInterval(ended.timer);ended.pc?.close();ended.stream?.getTracks().forEach(track=>track.stop());ended.dialog.close();ended.dialog.remove();}
async function startCall(appointment,audioOnly=false){
 await stopCall();const path='clinics/'+state.clinic+'/appointments/'+appointment.id+'/signals';const room=await api(path);const dialog=el('dialog');dialog.append(el('h2',t('Private consultation','استشارة خاصة')),el('p',t('Your camera and microphone are used only during this call. Nothing is recorded by Bookwell.','تُستخدم الكاميرا والميكروفون أثناء هذه المكالمة فقط. لا يسجّل بوكوِل المكالمة.')));
 const videos=el('div',undefined,'video-grid');const local=el('video');local.muted=true;local.autoplay=true;local.playsInline=true;const remote=el('video');remote.autoplay=true;remote.playsInline=true;remote.controls=true;videos.append(local,remote);dialog.append(videos);const connection=el('p',t('Connecting…','جارٍ الاتصال…'),'muted');dialog.append(connection);document.body.append(dialog);call={pc:null,stream:null,dialog,timer:null};dialog.append(button(t('Leave call','مغادرة المكالمة'),()=>stopCall(),'secondary'));dialog.addEventListener('cancel',event=>{event.preventDefault();stopCall();});dialog.showModal();
 try{
  const stream=await navigator.mediaDevices.getUserMedia({video:!audioOnly,audio:true});if(!dialog.isConnected){stream.getTracks().forEach(track=>track.stop());return;}local.srcObject=stream;
  const pc=new RTCPeerConnection({iceServers:[{urls:'stun:stun.l.google.com:19302'}]});call={pc,stream,dialog,timer:null};let cursor=0,busy=false;const candidates=[];
  const send=payload=>api(path,'POST',{epoch:room.epoch,payload});
  stream.getTracks().forEach(track=>pc.addTrack(track,stream));pc.ontrack=event=>{remote.srcObject=event.streams[0];remote.play().catch(()=>{});};pc.onicecandidate=event=>{if(event.candidate)send({type:'candidate',candidate:event.candidate.toJSON()}).catch(fail);};
  pc.onconnectionstatechange=()=>{connection.textContent=pc.connectionState==='connected'?t('Connected','متصل'):['failed','disconnected'].includes(pc.connectionState)?t('Connection interrupted. Some networks block direct video; try another network or an in-person visit.','انقطع الاتصال. بعض الشبكات تمنع الفيديو المباشر؛ جرّب شبكة أخرى أو زيارة العيادة.'):t('Connecting…','جارٍ الاتصال…');};
  const poll=async()=>{if(busy||!call||call.pc!==pc)return;busy=true;try{const update=await api(path+'?after='+cursor);if(update.epoch!==room.epoch){await stopCall();return;}for(const signal of update.signals){cursor=Math.max(cursor,Number(signal.id));const p=signal.payload;if(p.type==='offer'&&!room.offerer){await pc.setRemoteDescription(p.sdp);const answer=await pc.createAnswer();await pc.setLocalDescription(answer);await send({type:'answer',sdp:pc.localDescription.toJSON()});}else if(p.type==='answer'&&room.offerer&&pc.signalingState==='have-local-offer'){await pc.setRemoteDescription(p.sdp);}else if(p.type==='candidate'){if(pc.remoteDescription)await pc.addIceCandidate(p.candidate);else candidates.push(p.candidate);}else if(p.type==='hangup'){await stopCall();return;}}if(pc.remoteDescription)while(candidates.length)await pc.addIceCandidate(candidates.shift());}catch(error){if(error.code==='call_not_available'||error.code==='call_ended')await stopCall();else connection.textContent=t('Reconnecting…','جارٍ إعادة الاتصال…');}finally{busy=false;}};
  call.timer=setInterval(poll,2000);dialog.querySelector('button').remove();dialog.append(button(t('Leave call','مغادرة المكالمة'),async()=>{await send({type:'hangup'}).catch(()=>{});await stopCall();},'secondary'));dialog.addEventListener('cancel',event=>{event.preventDefault();stopCall();});
  if(room.offerer){const offer=await pc.createOffer();await pc.setLocalDescription(offer);await send({type:'offer',sdp:pc.localDescription.toJSON()});}await poll();
 }catch(error){if(call?.dialog===dialog)await stopCall();dialog.remove();throw error;}
}
window.addEventListener('pagehide',()=>stopCall());



init();
function authError(error){if(errors[error.code]){fail(error);return;}usage('action_failure','signin','permission');const code=(error.code||'').replace(/^auth\//,'');const copy={
 'invalid-credential':t('Email or password is incorrect.','البريد الإلكتروني أو كلمة المرور غير صحيحة.'),
 'wrong-password':t('Email or password is incorrect.','البريد الإلكتروني أو كلمة المرور غير صحيحة.'),
 'user-not-found':t('Email or password is incorrect.','البريد الإلكتروني أو كلمة المرور غير صحيحة.'),
 'email-already-in-use':t('Try signing in or resetting your password for this email.','جرّب تسجيل الدخول أو إعادة تعيين كلمة مرور هذا البريد.'),
 'weak-password':t('Use a password of at least 12 characters.','استخدم كلمة مرور من ١٢ حرفًا على الأقل.'),
 'too-many-requests':t('Too many attempts. Please try again later.','محاولات كثيرة. حاول مجددًا لاحقًا.'),
 'requires-recent-login':t('Sign out and sign in again before changing account security.','سجّل الخروج ثم ادخل مجددًا قبل تغيير أمان الحساب.'),
 'expired-action-code':t('This link expired. Request a new one.','انتهت صلاحية الرابط. اطلب رابطًا جديدًا.'),
 'invalid-action-code':t('This link is invalid or has already been used.','هذا الرابط غير صالح أو استُخدم بالفعل.')
};message(copy[code]||t('Account action failed. Check your connection and try again.','تعذّر إتمام إجراء الحساب. تحقّق من الاتصال وحاول مجددًا.'));}
function renderAuthOptions(){
 const root=app.querySelector('.card');if(!root||root.querySelector('#email-auth'))return;const area=el('section');area.id='email-auth';area.append(el('h2',t('Or use your email','أو استخدم بريدك الإلكتروني')));
 const login=form(area,t('Sign in with email','الدخول بالبريد الإلكتروني'),async(data,f)=>{try{if(window.BookwellNative)await native('email_sign_in',{email:data.get('email'),password:data.get('password')});else await firebase.signInWithEmailAndPassword(auth,data.get('email'),data.get('password'));f.reset();await enter(false);}catch(error){authError(error);}});
 field(login.f,t('Email','البريد الإلكتروني'),'email','email').autocomplete='email';field(login.f,t('Password','كلمة المرور'),'password','password').autocomplete='current-password';login.finish();
 const signup=el('details');signup.append(el('summary',t('Create an account','إنشاء حساب')));const registration=form(signup,t('Create account','إنشاء حساب'),async(data,f)=>{if(data.get('password')!==data.get('confirm')){message(t('Passwords do not match.','كلمتا المرور غير متطابقتين.'));return;}try{if(window.BookwellNative)await native('email_sign_up',{email:data.get('email'),password:data.get('password'),name:data.get('name')});else{const result=await firebase.createUserWithEmailAndPassword(auth,data.get('email'),data.get('password'));await firebase.updateProfile(result.user,{displayName:data.get('name')});await firebase.sendEmailVerification(result.user);}f.reset();renderVerification(await authInfo());}catch(error){authError(error);}});
 field(registration.f,t('Your name','اسمك'),'name').maxLength=100;field(registration.f,t('Email','البريد الإلكتروني'),'email','email').autocomplete='email';const pass=field(registration.f,t('Password — at least 12 characters','كلمة المرور — ١٢ حرفًا على الأقل'),'password','password');pass.minLength=12;pass.maxLength=128;pass.autocomplete='new-password';const confirmation=field(registration.f,t('Confirm password','تأكيد كلمة المرور'),'confirm','password');confirmation.minLength=12;confirmation.autocomplete='new-password';registration.finish();area.append(signup);
 const reset=el('details');reset.append(el('summary',t('Forgot password?','نسيت كلمة المرور؟')));const recovery=form(reset,t('Send reset link','إرسال رابط إعادة التعيين'),async(data,f)=>{try{if(window.BookwellNative)await native('reset_password',{email:data.get('email')});else await firebase.sendPasswordResetEmail(auth,data.get('email'));}catch(error){if(!['auth/user-not-found','user-not-found'].includes(error.code)){authError(error);return;}}f.reset();message(t('If this email has an account, a password reset link has been sent. Check your inbox and spam folder.','إذا كان لهذا البريد حساب، فقد أُرسل رابط إعادة تعيين كلمة المرور. تحقّق من الوارد والبريد غير المرغوب فيه.'));});field(recovery.f,t('Email','البريد الإلكتروني'),'email','email').autocomplete='email';recovery.finish();area.append(reset);root.append(area);
}
function renderVerification(identity){
 usage('screen_view','verification');
 state.account=null;app.replaceChildren();document.querySelector('#signout').hidden=false;const section=card(t('Verify your email','أكّد بريدك الإلكتروني'));section.append(el('p',t('Open the verification link in your email, then return here. Clinic access starts after verification.','افتح رابط التأكيد في بريدك ثم عُد إلى هنا. يبدأ الوصول للعيادة بعد تأكيد البريد.')),el('p',identity.email,'code'));
 const actions=el('div',undefined,'actions');actions.append(button(t('I verified my email','أكّدت بريدي الإلكتروني'),async()=>{const user=await authInfo(true);if(user.emailVerified)await enter(true);else message(t('Verification is not complete yet. Check the email link.','لم يكتمل التأكيد بعد. تحقّق من رابط البريد.'));}),button(t('Resend verification','إعادة إرسال التأكيد'),async()=>{try{if(window.BookwellNative)await native('verify_email');else await firebase.sendEmailVerification(auth.currentUser);message(t('Verification email sent.','أُرسل بريد التأكيد.'));}catch(error){authError(error);}},'secondary'));section.append(actions);app.append(section);
}
function profileControls(){
 const details=el('details',undefined,'card');details.addEventListener('toggle',()=>{if(details.open)usage('screen_view','profile');});details.append(el('summary',t('Your profile and account','ملفك الشخصي وحسابك')));const profile=form(details,t('Save profile','حفظ الملف'),async data=>{try{if(window.BookwellNative)await native('update_profile',{name:data.get('name')});else await firebase.updateProfile(auth.currentUser,{displayName:data.get('name')});await api('me','PATCH',{name:data.get('name'),phone:data.get('phone'),language:config.language});state.account=await api('me');message(t('Profile saved.','حُفظ الملف الشخصي.'));}catch(error){authError(error);}});field(profile.f,t('Your name','اسمك'),'name','text',state.account.user.name).maxLength=100;const phone=field(profile.f,t('Phone (optional)','الهاتف (اختياري)'),'phone','tel',state.account.user.phone||'');phone.required=false;phone.maxLength=30;profile.finish();details.append(el('p',state.account.user.email,'code'));
 const reset=button(t('Send password reset email','إرسال بريد إعادة تعيين كلمة المرور'),async()=>{try{if(window.BookwellNative)await native('reset_password',{email:state.account.user.email});else await firebase.sendPasswordResetEmail(auth,state.account.user.email);message(t('Check your email for the reset link.','تحقّق من بريدك للحصول على رابط إعادة التعيين.'));}catch(error){authError(error);}},'secondary');details.append(reset);
 const change=form(details,t('Verify a new email address','تأكيد عنوان بريد جديد'),async data=>{try{if(window.BookwellNative)await native('update_email',{email:data.get('email')});else await firebase.verifyBeforeUpdateEmail(auth.currentUser,data.get('email'));message(t('Verify the new email using the link sent there, then sign in again.','أكّد البريد الجديد عبر الرابط المُرسل إليه، ثم سجّل الدخول مجددًا.'));}catch(error){authError(error);}});field(change.f,t('New email address','عنوان البريد الجديد'),'email','email');change.finish();
 details.append(button(t('Delete my account','حذف حسابي'),async()=>{if(!confirm(t('Delete your Bookwell account and patient bookings? Assigned consultations will be cancelled. Owned clinics must be deleted first. This cannot be undone.','هل تريد حذف حساب بوكوِل ومواعيدك؟ ستُلغى الاستشارات المسندة إليك. يجب حذف العيادات التي تمتلكها أولًا. لا يمكن التراجع.')))return;const bearer=await token();const {deleteAccount}=await import(config.accountDeletionAsset);const finish=async()=>{await api('me','DELETE',{prepare:true},bearer);await api('me','DELETE',{confirm:true},bearer);location.replace(location.pathname);};try{await deleteAccount({prepare:()=>api('me','DELETE',{prepare:true},bearer),deleteIdentity:()=>window.BookwellNative?native('delete_account'):firebase.deleteUser(auth.currentUser),confirm:()=>api('me','DELETE',{confirm:true},bearer),cancel:()=>api('me','DELETE',{cancel:true},bearer)});location.replace(location.pathname);}catch(error){if(error.identityDeleted){const retry=card(t('Finish account cleanup','إكمال حذف الحساب'));retry.append(el('p',t('Your sign-in account was removed. Reconnect and finish deleting your clinic profile. Keep this screen open until cleanup finishes.','حُذف حساب تسجيل الدخول. أعد الاتصال وأكمل حذف ملف العيادة. أبقِ هذه الشاشة مفتوحة حتى اكتمال الحذف.')),button(t('Finish cleanup','إكمال الحذف'),async()=>{try{await finish();}catch(failure){if(failure.code==='account_deleted')location.replace(location.pathname);else fail(failure);}}));app.replaceChildren(retry);}else authError(error);}},'danger'));app.append(details);
}
