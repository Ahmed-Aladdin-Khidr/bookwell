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
 delete_workspace_first:t('Delete or transfer your owned clinics before deleting your account.','احذف عياداتك أو انقل ملكيتها قبل حذف الحساب.')
};
const labels = {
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
async function api(path,method='GET',data){
 const measured=method!=='GET'&&!path.includes('/signals');const screen=apiScreen(path);const start=performance.now();if(measured)usage('action_attempt',screen);
 try{const bearer=await token();const response=await fetch(config.api+path,{method,cache:'no-store',credentials:'omit',signal:AbortSignal.timeout(12000),headers:{...(bearer?{Authorization:'Bearer '+bearer}:{}),...(data?{'Content-Type':'application/json'}:{})},body:data?JSON.stringify(data):undefined});const result=await response.json().catch(()=>({code:'connection'}));if(!response.ok){if(measured)usage('action_failure',screen,response.status===409?'conflict':response.status===401||response.status===403?'permission':response.status===400?'validation':'unavailable',performance.now()-start);throw Object.assign(new Error(result.code),{code:result.code,measured:true});}if(measured)usage('action_success',screen,'success',performance.now()-start);return result;
 }catch(error){if(measured&&!error.measured)usage('action_failure',screen,error.name==='TimeoutError'?'timeout':'network',performance.now()-start);throw error;}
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


}
function ownerControls(panel,d){
 const settings=el('details',undefined,'card');settings.append(el('summary',t('Clinic settings','إعدادات العيادة')));
 const edit=form(settings,t('Save clinic','حفظ العيادة'),async data=>{await api('clinics/'+state.clinic+'/settings','POST',{name:data.get('name'),timezone:data.get('timezone')});state.account=await api('me');renderAccount();message(t('Clinic updated.','تم تحديث العيادة.'));});
 field(edit.f,t('Clinic name','اسم العيادة'),'name','text',d.clinic.name).maxLength=100;timezoneField(edit.f,d.clinic.timezone);edit.finish();
 settings.append(button(t('Delete clinic workspace','حذف مساحة العيادة'),async()=>{if(!confirm(t('Delete this clinic and all its appointments? This cannot be undone.','حذف هذه العيادة وجميع مواعيدها؟ لا يمكن التراجع.')))return;await api('clinics/'+state.clinic+'/settings','POST',{delete_workspace:true});state.clinic=null;state.account=await api('me');renderAccount();},'danger'));panel.append(settings);
 const section=card(t('Invite your team','ادعُ فريقك'));const invitation=form(section,t('Create invitation','إنشاء دعوة'),async data=>{const result=await api('clinics/'+state.clinic+'/invites','POST',{email:data.get('email'),role:data.get('role')});const link=new URL(location.pathname,location.origin);link.hash=new URLSearchParams({invite:result.token}).toString();const output=el('div');const label=el('label',t('Private invitation link — share only with this person','رابط دعوة خاص — شاركه مع هذا الشخص فقط'));const input=el('input');input.readOnly=true;input.value=link.href;label.append(input);output.append(label,el('p',t('Valid for 24 hours and only for the invited Google email.','صالح لمدة ٢٤ ساعة ولحساب Google المدعو فقط.'),'muted'));section.append(output);});field(invitation.f,t('Staff Google email','بريد Google للموظف'),'email','email');select(invitation.f,t('Role','الدور'),'role',[['receptionist',labels.receptionist],['dentist',labels.dentist]]);invitation.finish();
 const link=new URL(location.pathname,location.origin);link.searchParams.set('clinic',d.clinic.slug);section.append(el('h3',t('Patient signup link','رابط تسجيل المرضى')));const input=el('input');input.readOnly=true;input.value=link.href;input.setAttribute('aria-label',t('Patient signup link','رابط تسجيل المرضى'));section.append(input);panel.append(section);
}
async function stopCall(){}
init();
function authError(error){usage('action_failure','signin','permission');const code=(error.code||'').replace(/^auth\//,'');const copy={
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
 details.append(button(t('Delete my account','حذف حسابي'),async()=>{if(!confirm(t('Delete your Bookwell account and patient bookings? Owned clinics must be deleted first. This cannot be undone.','هل تريد حذف حساب بوكوِل ومواعيدك؟ يجب حذف العيادات التي تمتلكها أولًا. لا يمكن التراجع.')))return;await api('me','DELETE');if(window.BookwellNative)await native('delete_account');else await firebase.deleteUser(auth.currentUser);location.replace(location.pathname);},'danger'));app.append(details);
}
