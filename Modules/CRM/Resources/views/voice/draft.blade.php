@extends('layouts.admin')
@section('page-title', 'تکمیل تماس چتربان')
@section('main')
<div class="p-4 md:p-6">
    <h1 class="text-xl font-bold mb-3">{{ $context['mode']==='lead' ? 'ثبت لید تماس' : 'ثبت درخواست تعمیر' }}</h1>
    <p class="mb-4">اطلاعات مشتری، محل و نوع درخواست را بررسی کنید. اگر سفارش انجام نمی‌شود، گزینهٔ قابل سفارش را بردارید و دلیل عدم ثبت را انتخاب کنید. تا ثبت نهایی هیچ سفارشی ساخته نمی‌شود.</p>
    @livewire('crm.order-wizard', ['voiceReference' => $ref])
</div>
@endsection
