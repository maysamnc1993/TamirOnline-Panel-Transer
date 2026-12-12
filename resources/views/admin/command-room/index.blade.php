@extends('layouts.admin')
@section('page-title','اتاق فرمان مرکز تماس')
@section('main')
<style>
#room{--paper:white;--ink:#172c46;--muted:#51657b;--edge:#dde5ee;--accent:#006e65;--tint:#e1f5ee;color:var(--ink);max-width:1220px;margin:auto;padding:clamp(12px,3vw,36px);font-size:1rem;line-height:1.8}
.dark #room{--paper:#19283b;--ink:#f0f6ff;--muted:#bbcade;--edge:#394b63;--accent:#68e3c8;--tint:#163d40}
#room .hero{border-radius:22px;background:linear-gradient(110deg,#0a666a,#163859 66%,#112b48);color:white;padding:26px;display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
#room h1{font-size:1.55rem;font-weight:800}#room h2{font-size:1.14rem;font-weight:bold}#room p{margin:.35rem 0;color:var(--muted)}#room .hero p{color:#cee8ee}
#room .bar{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
#room section{border:1px solid var(--edge);border-radius:18px;background:var(--paper);padding:20px;margin-top:18px}
#room :is(button,input,select,.jump){padding:8px 14px;border:1px solid var(--edge);border-radius:12px;color:var(--ink);background:var(--paper);font:inherit;min-height:42px;max-width:100%}
#room :is(button,.jump){cursor:pointer;font-weight:600}#room button:hover,#room .jump:hover,#room .chosen{color:var(--accent);background:var(--tint)}
#room .primary{background:#00746a;color:#fff;border-color:transparent}
#room .list{overflow:auto;max-height:540px;margin-top:14px}
#room table{width:100%;min-width:650px;text-align:right;border-collapse:collapse}
#room td,#room th{padding:12px 9px;border-bottom:1px solid var(--edge);vertical-align:middle}
#room th{background:var(--paper);color:var(--muted);position:sticky;top:0;font-weight:500}
#room .badge{display:inline-block;padding:2px 10px;border-radius:10px;font-size:.9rem;background:var(--tint);color:var(--accent)}
#room .off{background:#ffe9e6;color:#982f23}#room .unknown{background:#fff0c9;color:#785000}
#room .forms{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,240px),1fr));gap:14px;margin:14px 0}
#room label{display:block}#room input:not([type=checkbox]){width:100%}#room input[type=checkbox]{min-height:auto}
#room .spaced{justify-content:space-between}#room [hidden]{display:none}
</style>
<div id="room" dir="rtl">
<header class="hero"><div><h1>اتاق فرمان مرکز تماس</h1><p>تعمیرآنلاین · مدیریت چترآوا</p></div>
<div class="bar"><a class="jump" href="#coverage">استان‌های تحت پوشش</a><a class="jump" href="#releases">به‌روزرسانی‌ها</a></div></header>
@if(session('room'))<section role="status">{{ session('room') }}</section>@endif
@if($errors->any())<section role="alert">{{ $errors->first() }}</section>@endif
<section>
<div class="bar spaced"><h2>پرونده‌ها</h2><div class="bar">
@can('view-crm-customers')<a class="jump" href="{{ route('crm.customers.index') }}">مشتری‌ها</a>@endcan
@can('view-crm-technicians')<a class="jump" href="{{ route('crm.technicians.index') }}">تعمیرکارها</a>@endcan
</div></div>
</section>
@unless($ready)<section role="alert">فعلاً فقط وضعیت سایت نمایش داده می‌شود. ذخیره و انتشار در انتظار تکمیل نصب پایگاه داده است.</section>@endunless
<section id="coverage">
<h2>استان‌های تحت پوشش</h2>
<p>«طبق سایت» وضعیت ثبت‌شده در پنل را دنبال می‌کند. انتخاب دستی فقط برای مرکز تماس ذخیره می‌شود. وضعیت نامشخص یعنی رکورد یکتای معتبر پیدا نشد.</p>
<div class="bar" style="margin-top:16px">
@foreach(['all'=>'همه','yes'=>'فعال','no'=>'غیرفعال','missing'=>'نامشخص'] as $key=>$label)
<button type="button" data-filter="{{ $key }}" aria-pressed="{{ $key==='all'?'true':'false' }}" class="{{ $key==='all'?'chosen':'' }}">{{ $label }} · {{ count(array_filter($rows, fn($r)=>$key==='all'||$r['effective']===match($key){'yes'=>true,'no'=>false,default=>null})) }}</button>
@endforeach
<input type="search" id="findProvince" style="max-width:220px" placeholder="نام استان یا پیش‌شماره" aria-label="نام استان یا پیش‌شماره">
</div>
<div class="list"><table><thead><tr><th>استان</th><th>پیش‌شماره</th><th>سایت</th><th>مرکز تماس</th><th>تنظیم پوشش</th></tr></thead><tbody>
@foreach($rows as $row)
<tr data-state="{{ is_null($row['effective'])?'missing':($row['effective']?'yes':'no') }}" data-key="{{ $row['name'].' '.$row['code'] }}">
<td><strong>{{ $row['name'] }}</strong></td><td><bdi>{{ $row['code'] }}</bdi></td>
@foreach(['site','effective'] as $field)
<td><span class="badge {{ is_null($row[$field])?'unknown':($row[$field]?'':'off') }}">{{ is_null($row[$field])?'نامشخص':($row[$field]?'فعال':'غیرفعال') }}</span></td>
@endforeach
<td><form method="post" class="bar" action="{{ route('callroom.change') }}">@csrf @method('PUT')
<input type="hidden" name="code" value="{{ $row['code'] }}">
<select name="mode" aria-label="پوشش {{ $row['name'] }}">
@foreach(['auto'=>'طبق سایت','on'=>'فعال','off'=>'غیرفعال'] as $key=>$title)
<option value="{{ $key }}" @selected($row['mode']===$key)>{{ $title }}</option>
@endforeach
</select><button @disabled(!$ready)>ذخیره</button></form></td></tr>
@endforeach
</tbody></table><p id="emptyRoom" hidden>استانی با این مشخصات پیدا نشد.</p></div></section>
<section id="releases">
<h2>به‌روزرسانی‌های چترآوا</h2>
@forelse($releases as $release)
<p><bdi>{{ $release->version }}</bdi> · {{ $release->notes }}</p>
@empty
<p>هنوز نسخه‌ای از این پنل منتشر نشده است.</p>
@endforelse
@if($ready)<details><summary style="cursor:pointer">انتشار نسخهٔ امضاشده</summary>
<form method="post" enctype="multipart/form-data" action="{{ route('callroom.publish') }}">@csrf
<div class="forms"><label>نصاب ویندوز<input required type="file" name="setup" accept=".exe"></label>
<label>فایل امضای نسخه<input required type="file" name="manifest" accept=".json"></label>
<label>شرح تغییرات<input required name="notes" maxlength="800"></label></div>
<label><input type="checkbox" required name="confirm" value="1"> انتشار این نسخه برای کاربران چترآوا را تأیید می‌کنم.</label>
<button class="primary" style="margin-top:12px">بررسی امضا و انتشار</button></form></details>@endif</section>
<section><div class="bar spaced"><h2>اتصال زنده به هوش مصنوعی</h2><span class="badge unknown">برنامه‌ریزی شده</span></div><p>اتصالی برقرار نیست و صدای تماس‌ها ارسال نمی‌شود.</p></section>
</div>
<script>
(()=>{
 const root=document.querySelector('#room'),q=root.querySelector('#findProvince'),filters=root.querySelectorAll('[data-filter]');
 let mode='all';
 const norm=s=>s.replace(/[۰-۹]/g,c=>'۰۱۲۳۴۵۶۷۸۹'.indexOf(c)).replace(/ي/g,'ی').replace(/ك/g,'ک').replace(/[\s‌]/g,'');
 function run(){
   let count=0;
   root.querySelectorAll('[data-state]').forEach(r=>{
     r.hidden=(mode!=='all' && mode!==r.dataset.state)||!norm(r.dataset.key).includes(norm(q.value));
     if(!r.hidden) count++;
   });
   root.querySelector('#emptyRoom').hidden=count>0;
 }
 filters.forEach(b=>b.onclick=()=>{mode=b.dataset.filter;filters.forEach(x=>{x.classList.toggle('chosen',x===b);x.setAttribute('aria-pressed',String(x===b))});run()});
 q.oninput=run;
})();
</script>
@endsection