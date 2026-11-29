/* Written messenger. Uses authenticated Laravel endpoints; no local message store or media capture. */
(function(){
const paths={search:'M21 21l-4.5-4.5M19 11a8 8 0 1 1-16 0 8 8 0 0 1 16 0',close:'M6 6l12 12M6 18L18 6',plus:'M12 5v14M5 12h14',star:'m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3',starFill:'m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3',bookmark:'M6 4a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v17l-6-4-6 4V4',pin:'M9 3h6M10 3v6l-4 5h12l-4-5V3M12 14v7',chat:'M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9H13a8.5 8.5 0 0 1 8 8v.5',back:'m9 5 7 7-7 7',info:'M12 11v6M12 7h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0',reply:'m9 5-6 6 6 6M3 11h10a7 7 0 0 1 7 7v2',forward:'m15 5 6 6-6 6M21 11H11a7 7 0 0 0-7 7v2',like:'M7 10v11H3V10h4ZM7 10l5-7a2 2 0 0 1 2 2l-1 5h6a2 2 0 0 1 2 2l-2 7a2 2 0 0 1-2 2H7',smile:'M8 14s1.5 2 4 2 4-2 4-2M9 9h.01M15 9h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0',edit:'m16 3 5 5M4 20l4-1L21 6l-4-4L4 15l-1 6 1-1',attach:'m21 11-9 9a6 6 0 0 1-8.5-8.5L13 2a4 4 0 0 1 5.7 5.7l-9.9 9.9a2 2 0 0 1-2.8-2.8l9.2-9.2',send:'m21 3-6 18-4-8-8-4 18-6ZM11 13l10-10',check:'m5 12 4 4L19 6',file:'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6ZM14 2v6h6M8 13h8M8 17h5',download:'M12 3v12m-5-5 5 5 5-5M4 17v4h16v-4',lock:'M6 11h12v10H6V11ZM8 11V7a4 4 0 1 1 8 0v4'};
const icon=name=>`<svg viewBox="0 0 24 24" fill="${name==='starFill'?'currentColor':'none'}" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${paths[name]||paths.chat}"/></svg>`;
const escape=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const norm=s=>String(s||'').normalize('NFKC').replace(/[يى]/g,'ی').replace(/ك/g,'ک').replace(/[\u200c\u200e\u200f]/g,' ').replace(/\s+/g,' ').trim().toLocaleLowerCase();
const trulyOnline=(u,now=Date.now())=>{const t=typeof u?.last_heartbeat==='number'?u.last_heartbeat:Date.parse(u?.last_heartbeat||'');return u?.presence_verified===true&&u?.connection_alive===true&&u?.presence_state==='active'&&Number.isFinite(t)&&t<=now+5000&&now-t<=35000};
window.messengerTextUtils={normalize:norm,trulyOnline};
window.textMessenger=function(){return {
 icon,currentUserId:null,sessionId:null,_loadSeq:0,_searchSeq:0,_polling:false,hasMore:false,loadingOlder:false,searchResults:[],users:[],conversations:[],messages:[],selfConversation:null,current:null,query:'',tab:'all',view:'chat',mobileChat:false,searchOpen:false,messageQuery:'',starredIds:[],stars:[],drafts:{},newMessage:'',replyingTo:null,editing:null,attachments:[],sending:false,dialog:null,targetQuery:'',forwarding:null,createType:'private',newName:'',selectedMembers:[],creating:false,preview:null,notice:'',reactionMessage:null,menuMessage:null,brokenPhotos:{},clock:Date.now(),_clockTimer:null,_noticeTimer:null,_draftTimer:null,_returnFocus:null,emojis:['👍','❤️','😂','👏','🔥','🙏'],tabs:[{id:'all',label:'همه'},{id:'private',label:'اعضا'},{id:'group',label:'گروه‌ها'},{id:'channel',label:'کانال‌ها'}],
 async api(path,body,method){const headers={Accept:'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content||''};if(body&&!(body instanceof FormData))headers['Content-Type']='application/json';const response=await fetch('/admin/messenger-api/'+path,{method:method||(body?'POST':'GET'),credentials:'same-origin',headers,...(body?{body:body instanceof FormData?body:JSON.stringify(body)}:{})});if(response.status===413)throw Error('حجم کل فایل‌ها از حد مجاز سرور بیشتر است. فایل‌های کمتری انتخاب کنید.');const data=await response.json();if(!response.ok)throw Error(data.error||data.message||'انجام عملیات ممکن نشد.');return data},
 async init(){this.currentUserId=Number(this.$el.dataset.userId);this.sessionId=crypto.randomUUID();this.$el.closest('main')?.classList.add('text-messenger-main');try{const [u,c,s,d]=await Promise.all([this.api('users'),this.api('conversations'),this.api('messages/starred'),this.api('drafts')]);this.users=u.users||[];this.conversations=c.conversations||[];this.stars=s.messages||[];this.starredIds=this.stars.map(m=>m.id);this.drafts=d.drafts||{};this.selfConversation=(await this.api('conversations/self',{})).conversation;await this.heartbeat();this._clockTimer=setInterval(()=>{this.clock=Date.now();this.poll()},15000);this._visibility=()=>this.heartbeat();document.addEventListener('visibilitychange',this._visibility);this._pagehide=()=>this.leavePresence();window.addEventListener('pagehide',this._pagehide)}catch(e){this.tell(e.message)}},
 destroy(){clearInterval(this._clockTimer);clearTimeout(this._noticeTimer);clearTimeout(this._draftTimer);this.persistDraft();document.removeEventListener('visibilitychange',this._visibility);window.removeEventListener('pagehide',this._pagehide);this.leavePresence()},
 leavePresence(){if(!this.sessionId)return;fetch('/admin/messenger-api/presence',{method:'POST',credentials:'same-origin',keepalive:true,headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content||''},body:JSON.stringify({session_id:this.sessionId,active:false})}).catch(()=>{})},
 async heartbeat(){try{await this.api('presence',{session_id:this.sessionId,active:document.visibilityState==='visible'})}catch{}},
 async poll(){if(this._polling||document.visibilityState!=='visible'||!navigator.onLine)return;this._polling=true;try{await this.heartbeat();const u=await this.api('users');this.users=u.users||[];await this.refresh();const id=this.current?.id,seq=this._loadSeq;if(id&&this.view==='chat'&&!this.messageQuery&&(this.mobileChat||!matchMedia('(max-width:720px)').matches)){const d=await this.api(`conversations/${id}/messages`);if(this.current?.id===id&&seq===this._loadSeq&&!this.messageQuery){const el=this.$refs.messages,atBottom=el&&el.scrollHeight-el.scrollTop-el.clientHeight<100;const cutoff=d.messages?.[0]?.id;this.messages=[...this.messages.filter(m=>cutoff&&m.id<cutoff),...(d.messages||[])];if(atBottom)this.$nextTick(()=>this.toBottom())}}}catch{}finally{this._polling=false}},
 get otherUsers(){return this.users.filter(u=>Number(u.id)!==this.currentUserId)},
 get ordinaryConversations(){return this.conversations.filter(c=>['private','group','channel'].includes(c.type))},
 get visibleRows(){let rows;if(this.tab==='private'){rows=this.otherUsers.map(u=>{const existing=this.ordinaryConversations.find(c=>c.type==='private'&&Number(c.user_id)===u.id);return existing?{...existing,rowKey:'c'+existing.id}:{rowKey:'u'+u.id,user_id:u.id,display_name:u.name,type:'private',isContact:true,unread_count:0,last_message:'شروع گفتگوی شخصی',last_message_time:''}})}else{rows=this.ordinaryConversations.filter(c=>this.tab==='all'||c.type===this.tab).map(c=>({...c,rowKey:'c'+c.id}));rows.sort((a,b)=>Number(!!b.is_pinned_personal)-Number(!!a.is_pinned_personal)||(b.last_message_at||0)-(a.last_message_at||0))}const q=norm(this.query);return q?rows.filter(c=>norm(c.display_name).includes(q)):rows},
 tabCount(type){return type==='all'?this.ordinaryConversations.length:type==='private'?this.otherUsers.length:this.ordinaryConversations.filter(c=>c.type===type).length},
 get filteredMessages(){const source=this.view==='stars'?this.stars:this.messageQuery?this.searchResults:this.messages;const q=norm(this.messageQuery);return q?source.filter(m=>norm(m.content+' '+(m.file_name||'')).includes(q)):source},
 get forwardTargets(){const q=norm(this.targetQuery);return this.ordinaryConversations.filter(c=>c.can_send!==false&&(!q||norm(c.display_name).includes(q)))},
 get conversationUsers(){return this.users.filter(u=>this.current?.member_ids?.includes(u.id))},
 get dialogTitle(){return this.dialog==='forward'?'فوروارد پیام':this.dialog==='info'?'اطلاعات گفتگو':'گفتگوی جدید'},
 person(c){if(!c)return {id:'none',name:''};if(c.type==='saved')return {id:'self',type:'saved',name:'فضای شخصی'};if(c.type==='private'){const u=this.users.find(u=>u.id===Number(c.user_id));return {...(u||{id:c.user_id||c.id,name:c.display_name}),avatar:c.avatar||u?.avatar}}return {id:'g'+c.id,type:c.type,name:c.display_name,avatar:c.avatar}},
 sender(m){return this.users.find(u=>u.id===m.sender_id)||{id:m.sender_id||m.sender_name,name:m.sender_name,avatar:m.sender_avatar}},
 avatarKey(u){return String(u?.type==='saved'?'saved':u?.id??u?.name??'unknown')},
 avatarHue(u){let h=2166136261;for(const c of this.avatarKey(u)){h^=c.charCodeAt(0);h=Math.imul(h,16777619)}return (h>>>0)%360},
 avatarColor(u){return `hsl(${this.avatarHue(u)} 48% 45%)`},
 avatarStyle(u){return `background:hsl(${this.avatarHue(u)} 58% 91%);color:${this.avatarColor(u)}`},
 avatar(u){if(u?.type==='saved')return icon('bookmark');const key=this.avatarKey(u),url=u?.avatar;const safe=typeof url==='string'&&(/^(data:image\/(png|jpe?g|webp|gif);base64,|blob:|\/assets\/)/i.test(url)||url.startsWith('https://storage.tamironline.com/')||this.sameOriginImage(url));if(safe&&!this.brokenPhotos[key])return `<img src="${escape(url)}" alt="تصویر کاربر">`;const h=this.avatarHue(u),hair=(h+15)%360;return `<svg viewBox="0 0 48 48" fill="none" aria-hidden="true"><rect width="48" height="48" rx="24" fill="hsl(${h} 58% 91%)"/><path d="M8 49c0-11 7-17 16-17s16 6 16 17" fill="hsl(${h} 48% 61%)"/><rect x="20" y="29" width="8" height="8" rx="4" fill="#e9b89a"/><ellipse cx="24" cy="21" rx="11" ry="13" fill="#f4d0b1"/><path d="M13 21c-2-10 4-15 12-15 8 0 12 6 10 16l-4-7c-4 3-9 3-13 1l-5 5Z" fill="hsl(${hair} 25% 29%)"/><circle cx="20" cy="22" r="1.1" fill="#4a3e3b"/><circle cx="28" cy="22" r="1.1" fill="#4a3e3b"/><path d="M21 27c2 1.7 4 1.7 6 0" stroke="#b07867" stroke-width="1.2" stroke-linecap="round"/></svg>`},
 imageFailed(u){this.brokenPhotos[this.avatarKey(u)]=true},trulyOnline(u){return trulyOnline(u,this.clock)},presenceLabel(u){return this.trulyOnline(u)?'آنلاین':u?.last_seen_label?'آخرین حضور: '+u.last_seen_label:'آخرین حضور نامشخص'},memberLabel(c){return `${c?.member_ids?.length||0} عضو · ${c?.type==='channel'?'کانال':'گروه'}`},
 async refresh(){const data=await this.api('conversations');this.conversations=data.conversations||[];if(this.current){const fresh=this.conversations.find(c=>c.id===this.current.id);if(fresh)this.current={...this.current,...fresh}}this.selfConversation=this.conversations.find(c=>c.type==='saved')||this.selfConversation},
 async selectRow(c){if(c.isContact)return this.startPrivate(c.user_id);return this.openConversation(this.conversations.find(v=>v.id===c.id)||c)},
 sameOriginImage(url){try{const u=new URL(url,location.origin);return u.origin===location.origin&&['http:','https:'].includes(u.protocol)}catch{return false}},
 async openConversation(c){if(!c)return;const seq=++this._loadSeq;clearTimeout(this._draftTimer);await this.persistDraft();if(seq!==this._loadSeq)return;this.current=c;this.current.unread_count=0;this.view='chat';this.mobileChat=true;this.searchOpen=false;this.messageQuery='';this.searchResults=[];this.messages=[];this.hasMore=false;this.replyingTo=null;this.editing=null;this.attachments=[];this.reactionMessage=null;this.newMessage=this.drafts[c.id]||'';try{const d=await this.api(`conversations/${c.id}/messages`);if(seq!==this._loadSeq)return;this.messages=d.messages||[];this.hasMore=!!d.has_more;this.$nextTick(()=>{this.toBottom();this.resizeComposer()})}catch(e){if(seq===this._loadSeq)this.tell(e.message)}},
 async loadOlder(){if(this.loadingOlder||!this.hasMore||!this.current)return;const seq=this._loadSeq,id=this.current.id;this.loadingOlder=true;try{const d=await this.api(`conversations/${id}/messages?before=${this.messages[0]?.id}`);if(seq!==this._loadSeq)return;const el=this.$refs.messages,oldHeight=el.scrollHeight,top=el.scrollTop;this.messages=[...(d.messages||[]),...this.messages];this.hasMore=!!d.has_more;this.$nextTick(()=>{el.scrollTop=el.scrollHeight-oldHeight+top})}catch(e){this.tell(e.message)}finally{this.loadingOlder=false}},
 async searchMessages(){const q=this.messageQuery.trim(),seq=++this._searchSeq,nav=this._loadSeq,id=this.current?.id;if(!q||this.view==='stars'){this.searchResults=[];return}try{const d=await this.api(`conversations/${id}/search?q=${encodeURIComponent(q)}`);if(seq===this._searchSeq&&nav===this._loadSeq&&q===this.messageQuery.trim())this.searchResults=d.messages||[]}catch(e){this.tell(e.message)}},
 async openSelf(){if(!this.selfConversation){try{this.selfConversation=(await this.api('conversations/self',{})).conversation}catch(e){return this.tell(e.message)}}return this.openConversation(this.selfConversation)},
 async openStars(){const seq=++this._loadSeq;clearTimeout(this._draftTimer);await this.persistDraft();try{const data=await this.api('messages/starred');if(seq!==this._loadSeq)return;this.stars=data.messages||[];this.starredIds=this.stars.map(m=>m.id);this.view='stars';this.mobileChat=true;this.messageQuery='';this.searchOpen=false;this.current=null}catch(e){this.tell(e.message)}},
 async openFromStar(m){const c=this.conversations.find(c=>c.id===m.conversation_id)||this.selfConversation;if(c){await this.openConversation(c);const nav=this._loadSeq;if(!this.messages.some(v=>v.id===m.id)){try{const d=await this.api(`conversations/${c.id}/messages?before=${m.id+1}`);if(nav!==this._loadSeq)return;this.messages=d.messages||[];this.hasMore=!!d.has_more}catch(e){return this.tell(e.message)}}this.$nextTick(()=>this.jump(m.id))}},
 tell(message){this.notice=message;clearTimeout(this._noticeTimer);this._noticeTimer=setTimeout(()=>{this.notice=''},3200)},
 isStarred(m){return this.starredIds.includes(m.id)},async star(m){try{const data=await this.api(`messages/${m.id}/star`,{});this.starredIds=data.is_starred?[...new Set([...this.starredIds,m.id])]:this.starredIds.filter(id=>id!==m.id);m.is_starred=data.is_starred;if(this.view==='stars')this.stars=this.stars.filter(v=>this.starredIds.includes(v.id));this.tell(data.is_starred?'پیام ستاره‌دار شد.':'ستارهٔ پیام حذف شد.')}catch(e){this.tell(e.message)}},
 async react(m,emoji){try{const data=await this.api(`messages/${m.id}/reaction`,{emoji});m.reactions=data.reactions||[]}catch(e){this.tell(e.message)}},
 replyTo(m){if(this.sending)return;if(this.view==='stars'){this.tell('برای پاسخ، ابتدا وارد گفتگوی اصلی شو.');return}this.editing=null;this.replyingTo=m;this.reactionMessage=null;this.$nextTick(()=>this.$refs.composer?.focus())},
 editMessage(m){if(this.sending||!m.is_mine||this.view!=='chat')return;this.replyingTo=null;this.editing=m;this.newMessage=m.content||'';this.attachments=[];this.$nextTick(()=>{this.$refs.composer?.focus();this.resizeComposer()})},cancelContext(){if(this.sending)return;if(this.editing)this.newMessage=this.drafts[this.current?.id]||'';this.editing=null;this.replyingTo=null;this.resizeComposer()},
 saveDraft(){if(!this.current||this.editing)return;this.drafts[this.current.id]=this.newMessage;clearTimeout(this._draftTimer);this._draftTimer=setTimeout(()=>this.persistDraft(),300)},
 async persistDraft(){if(!this.current||this.editing)return;const id=this.current.id,content=this.newMessage;this.drafts[id]=content;try{await this.api('drafts',{conversation_id:id,content})}catch{}},
 resizeComposer(){this.$nextTick(()=>{const el=this.$refs.composer;if(el){el.style.height='auto';el.style.height=Math.min(el.scrollHeight,130)+'px'}})},
 async send(){
  if(this.sending||!this.current||this.current.can_send===false||(!this.newMessage.trim()&&!this.attachments.length))return;
  this.sending=true;
  const destination=this.current.id,nav=this._loadSeq;
  try{
   if(this.editing){
    const data=await this.api(`messages/${this.editing.id}/edit`,{content:this.newMessage.trim()});
    if(nav!==this._loadSeq)return;
    const index=this.messages.findIndex(m=>m.id===this.editing.id);
    if(index>=0)this.messages.splice(index,1,data.message);
    this.editing=null;
    this.newMessage=this.drafts[destination]||'';
    this.tell('ویرایش پیام ذخیره شد.');
   }else{
    const content=this.newMessage.trim(),replyToId=this.replyingTo?.id||null;
    let body={content,type:'text',reply_to_id:replyToId};
    if(this.attachments.length){
     body=new FormData();
     for(const file of this.attachments)body.append('files[]',file);
     body.append('content',content);
     if(replyToId)body.append('reply_to_id',replyToId);
    }
    const {message}=await this.api(`conversations/${destination}/messages`,body);
    if(nav===this._loadSeq){
     if(!this.messages.some(item=>item.id===message.id))this.messages.push(message);
     clearTimeout(this._draftTimer);
     this.newMessage='';
     this.attachments=[];
     this.replyingTo=null;
     this.$nextTick(()=>this.toBottom());
    }
    this.drafts[destination]='';
    await this.api('drafts',{conversation_id:destination,content:''});
    await this.refresh();
   }
   this.resizeComposer();
  }catch(e){this.tell(e.message)}finally{this.sending=false}
 },
 pickFiles(event){
  const input=event.target;
  const files=Array.from(input.files||[]);
  input.value='';
  if(!files.length||this.sending||this.editing)return;

  const extensions=input.accept.split(',');
  const limit=Number(input.dataset.maxFiles);
  const maxBytes=Number(input.dataset.maxFileKb)*1024;
  const rejected=[];
  for(const file of files){
   const extension=file.name.slice(file.name.lastIndexOf('.')).toLowerCase();
   if(/^(audio|video)\//i.test(file.type)||!extensions.includes(extension)){
    rejected.push(`${file.name} (فرمت پشتیبانی نمی‌شود)`);
   }else if(!file.size||file.size>maxBytes){
    rejected.push(`${file.name} (حجم فایل خالی یا بیش از حد مجاز است)`);
   }else if(this.attachments.length<limit){
    this.attachments.push(file);
   }else{
    rejected.push(`${file.name} (سقف تعداد پیوست‌ها)`);
   }
  }
  if(rejected.length)this.tell('فایل‌های اضافه‌نشده: '+rejected.join('، '));
 },
 size(n){return n>1024*1024?(n/1024/1024).toFixed(1)+' MB':Math.max(1,Math.round(n/1024))+' KB'},
 highlight(text){const raw=String(text||''),q=this.messageQuery.trim();if(!q)return escape(raw);const pos=raw.toLocaleLowerCase().indexOf(q.toLocaleLowerCase());if(pos<0)return escape(raw);return escape(raw.slice(0,pos))+'<mark>'+escape(raw.slice(pos,pos+q.length))+'</mark>'+escape(raw.slice(pos+q.length))},
 toBottom(){const el=this.$refs.messages;if(el)el.scrollTop=el.scrollHeight},jump(id){const el=this.$refs.messages?.querySelector(`[data-message-id="${Number(id)}"]`);if(el)el.scrollIntoView({block:'center',behavior:'smooth'});else this.tell('پیام در این گفتگو پیدا نشد.')},
 showForward(m){this.forwarding=m;this.targetQuery='';this.showDialog('forward')},async forwardTo(id){if(!this.forwarding)return;try{const fd=new FormData();fd.append('content',this.forwarding.content||'');fd.append('type',this.forwarding.type||'text');fd.append('forwarded_from',this.forwarding.id);const data=await this.api(`conversations/${id}/messages`,fd);if(this.current?.id===id&&this.view==='chat'){this.messages.push(data.message);this.$nextTick(()=>this.toBottom())}await this.refresh();this.closeDialog();this.tell(Number(id)===this.selfConversation?.id?'پیام در فضای شخصی ذخیره شد.':'پیام فوروارد شد.')}catch(e){this.tell(e.message)}},
 async saveToSelf(m){this.forwarding=m;if(!this.selfConversation)this.selfConversation=(await this.api('conversations/self',{})).conversation;return this.forwardTo(this.selfConversation.id)},
 showCreate(){this.createType='private';this.newName='';this.selectedMembers=[];this.showDialog('create')},showInfo(){this.showDialog('info')},showDialog(type){this._returnFocus=document.activeElement;this.dialog=type},closeDialog(){this.dialog=null;this.forwarding=null;this.$nextTick(()=>this._returnFocus?.focus?.())},
 toggleMember(id){this.selectedMembers=this.selectedMembers.includes(id)?this.selectedMembers.filter(x=>x!==id):[...this.selectedMembers,id]},
 async startPrivate(id){try{const data=await this.api('conversations/start',{user_id:id});await this.refresh();this.closeDialog();return this.openConversation(this.conversations.find(c=>c.id===data.conversation.id)||data.conversation)}catch(e){this.tell(e.message)}},
 async createConversation(){if(this.creating||!this.newName.trim()||!this.selectedMembers.length)return;this.creating=true;try{const fd=new FormData();fd.append('name',this.newName.trim());fd.append('type',this.createType);fd.append('member_ids',JSON.stringify(this.selectedMembers));fd.append('settings','{}');const data=await this.api('conversations/group',fd);await this.refresh();this.closeDialog();this.tab=this.createType;await this.openConversation(this.conversations.find(c=>c.id===data.conversation.id)||data.conversation);this.tell(this.createType==='group'?'گروه ساخته شد.':'کانال ساخته شد.')}catch(e){this.tell(e.message)}finally{this.creating=false}},
 escape(){if(this.preview){this.preview=null;return}if(this.dialog){this.closeDialog();return}if(this.reactionMessage){this.reactionMessage=null;return}if(this.searchOpen){this.searchOpen=false;this.messageQuery='';return}this.cancelContext()}
}};
})();
