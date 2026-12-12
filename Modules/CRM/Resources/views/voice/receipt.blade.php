<!doctype html><html dir="rtl" lang="fa">
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>نتیجهٔ تماس</title>
<main style="font:16px/2 Tahoma,sans-serif;margin:8vh auto;max-width:530px;color:#153252;padding:18px">
<h1>{{ $order->is_lead ? 'لید ثبت شد' : 'سفارش ثبت شد' }}</h1>
<p>کد پیگیری <bdi>{{ $order->order_code }}</bdi></p>
<a href="{{ route('crm.orders.show',$order) }}">باز کردن پرونده در پنل</a>
</main>
<script>
if(window.opener) window.opener.postMessage({type:'chatrban.voice.saved',ref:@json($ref),lead:@json((bool)$order->is_lead),code:@json((string)$order->order_code)},'https://chatrban.tamironline.com');
</script></html>
