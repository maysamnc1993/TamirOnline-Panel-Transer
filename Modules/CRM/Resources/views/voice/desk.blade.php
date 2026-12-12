<!doctype html>
<html dir="rtl" lang="fa">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>پرونده تماس | تعمیرآنلاین</title>
<style>
*{box-sizing:border-box}body{margin:0 auto;max-width:720px;background:#f3f6fa;color:#142b47;font:15px/1.95 Tahoma,Arial,sans-serif;padding:20px}main,section{background:white;padding:20px;border-radius:16px;margin:14px 0;box-shadow:0 2px 10px #203e6110}h1,h2,p{margin:0 0 10px}h1{font-size:22px;border-right:5px solid #ffc629;padding-right:10px}h2{font-size:17px}input,textarea,button{font:inherit;padding:9px 12px;border-radius:9px;border:1px solid #c7d2df}input[type=tel],textarea{width:100%;margin-bottom:10px}input[type=tel]{font:20px monospace}button{cursor:pointer;background:#17375d;color:white;margin:5px 0}button[value=order]{background:#ffcb34;color:#13294b}button:disabled{opacity:.5}label{display:block}a{color:#134d91}#msg{color:#8a4600}li{padding-bottom:8px}small{color:#52677d}
</style>
</head>
<body>
<main>
<h1>پروندهٔ تماس تعمیرآنلاین</h1>
<p id="origin">شمارهٔ تماس‌گیرنده یا شماره‌ای را که مشتری اعلام کرده بررسی کنید.</p>
<form id="search">
<label>شماره با پیش‌شماره
<input id="phone" dir="ltr" type="tel" required maxlength="48" autocomplete="off"></label>
<button id="find">جست‌وجوی مشتری</button>
</form>
<p role="status" id="msg"></p>
<small>اطلاعات پرونده مخصوص اپراتور است. شماره به‌تنهایی هویت تماس‌گیرنده را تأیید نمی‌کند.</small>
</main>
<section id="result" hidden>
<h2 id="name"></h2>
<ul id="orders"></ul>
<p>برای پیگیری، سفارش قبلی را باز کنید. اگر تماس فقط برای پیگیری است، سفارش یا لید جدید نسازید.</p>
<form method="post" id="draft" action="{{ route('crm.voice.prepare') }}">
@csrf
<input type="hidden" name="ref" id="ref">
<input type="hidden" name="ticket" id="ticket">
<label>شرح کوتاه درخواست
<textarea id="summary" name="summary" rows="3" maxlength="600" placeholder="دستگاه، برند، ایراد و خواستهٔ مشتری"></textarea></label>
<label><input name="confirmed" type="checkbox" required id="approved"> شماره و قصد مشتری را بررسی کردم و در صورت درخواست تعمیر، موافقت او را گرفتم.</label>
<button name="mode" value="order">ادامه برای ثبت سفارش</button>
<button name="mode" value="lead">ادامه برای ثبت لید</button>
<p><small>اگر سفارش قطعی نشد، دلیل عدم ثبت را در فرم لید انتخاب کنید. ثبت نهایی پس از مرور در فرم اصلی پنل انجام می‌شود.</small></p>
</form>
</section>
<script>
(() => {
  const source = 'https://chatrban.tamironline.com';
  const panel = window.opener;
  const el = id => document.getElementById(id);
  let linked = false, seq = 0;
  el('ref').value = crypto.randomUUID();
  function notify(state, values = {}) {
    if (linked && panel && !panel.closed) panel.postMessage({type:'chatrban.voice.'+state,ref:el('ref').value,...values},source);
  }
  function reset() {
    seq++;
    el('ticket').value = '';
    el('approved').checked = false;
    el('result').hidden = true;
    el('orders').replaceChildren();
    el('name').textContent = '';
    el('msg').textContent = '';
    el('find').disabled = false;
  }
  el('phone').oninput = () => {reset();el('summary').value='';notify('reset')};
  el('search').onsubmit = async e => {
    e.preventDefault();
    reset();
    const serial = seq;
    el('find').disabled = true;
    el('msg').textContent = 'در حال جست‌وجو…';
    try {
      const r = await fetch(@json(route('crm.voice.lookup')), {
        method:'POST',credentials:'same-origin',cache:'no-store',
        headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':@json(csrf_token())},
        body:JSON.stringify({phone:el('phone').value,ref:el('ref').value}),
        signal:AbortSignal.timeout(15000)
      });
      const data = await r.json().catch(()=>null);
      if (seq !== serial) return;
      if (!r.ok || !data?.ticket) {
        el('msg').textContent = r.status===422 ? (data?.errors?.phone?.[0] || 'شماره را بررسی کنید.') :
          r.status===429 ? 'کمی بعد دوباره تلاش کنید.' : 'دسترسی یا اعتبار ورود به پنل را بررسی کنید.';
        notify('error');return;
      }
      el('name').textContent = data.found ? data.name : 'مشتری جدید';
      el('ticket').value = data.ticket;
      for (const item of data.history) {
        const li=document.createElement('li'), a=document.createElement('a');
        a.href=item.url; a.target='_blank';a.rel='noopener noreferrer';
        a.textContent=[item.kind,item.code,item.device,item.status].filter(Boolean).join(' · ');
        li.append(a); el('orders').append(li);
      }
      el('msg').textContent = data.found ? 'پرونده پیدا شد.' : data.mobile ? 'پرونده پیدا نشد. در مرحلهٔ بعد مشتری جدید را تکمیل کنید.' : 'برای ثبت مشتری جدید شمارهٔ موبایل را بپرسید.';
      el('draft').hidden = !data.found && !data.mobile;
      el('result').hidden=false;
      notify('matched',{found:data.found,hasOrder:data.history.some(x=>x.kind==='سفارش')});
    } catch {
      if(seq===serial){el('msg').textContent='ارتباط با پنل برقرار نشد. جست‌وجو را تکرار کنید.';notify('error')}
    } finally { if(seq===serial)el('find').disabled=false }
  };
  el('draft').onsubmit=e=>{if(!el('ticket').value){e.preventDefault();return}notify('review',{mode:e.submitter?.value})};
  window.addEventListener('message', e=>{
    const m=e.data;
    if(linked || !panel || e.source!==panel || e.origin!==source || m?.type!=='chatrban.voice.lookup' ||
        !/^[a-f0-9]{8}-(?:[a-f0-9]{4}-){3}[a-f0-9]{12}$/.test(m.ref) || typeof m.phone!=='string') return;
    linked=true;
    el('ref').value=m.ref; el('phone').value=m.phone.slice(0,48);el('summary').value=String(m.summary || '').slice(0,600);
    el('origin').textContent=m.spoken?'جست‌وجو با شمارهٔ اعلام‌شدهٔ مشتری':'جست‌وجو با شمارهٔ ورودی تماس';
    el('search').requestSubmit();
  });
  if (panel) panel.postMessage({type:'chatrban.voice.ready'},source);
  window.addEventListener('pageshow',e=>{if(e.persisted)location.reload()});
})();
</script>
</body></html>
