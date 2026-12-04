@extends('layouts.admin')

@section('page-title', 'نسخه جدید صفحه مادر | '.$device->name)

@section('main')
<style>
.device-draft { --ink:#102743; --muted:#50647b; --line:#dce5ee; --wash:#f3f6fa; --blue:#2454ac; background:var(--wash); color:var(--ink); min-height:100vh; padding:clamp(1rem,3vw,2.5rem); }
.device-draft *, .device-draft *::before, .device-draft *::after { box-sizing:border-box; }
.device-draft .draft-top, .device-draft .draft-grid { max-width:1360px; margin-inline:auto; }
.device-draft .draft-top { padding-block-end:1.4rem; }
.device-draft .draft-crumb { color:var(--muted); font-size:.8rem; margin-bottom:.9rem; }
.device-draft .draft-title, .device-draft .card-head, .device-draft .preview-tools { display:flex; align-items:center; justify-content:space-between; gap:.75rem; flex-wrap:wrap; }
.device-draft h1 { font-size:clamp(1.45rem,2.5vw,2.25rem); line-height:1.55; margin:0; font-weight:900; }
.device-draft h2 { font-size:1.1rem; margin:0; font-weight:800; }
.device-draft h3 { font-size:.95rem; margin:0; font-weight:800; }
.device-draft p { margin:.35rem 0 0; line-height:1.8; }
.device-draft .draft-grid { display:grid; grid-template-columns:minmax(0,1fr) minmax(0,1.1fr); gap:1.25rem; align-items:start; }
.device-draft .draft-card { padding:1.25rem; background:#fff; border:1px solid var(--line); border-radius:1.05rem; box-shadow:0 4px 14px #203b6507; }
.device-draft .draft-card + .draft-card { margin-top:.85rem; }
.device-draft .draft-status { color:#765406; background:#fff4d7; border:1px solid #f6df9a; border-radius:100px; padding:.32rem .75rem; font-size:.78rem; font-weight:800; }
.device-draft .draft-muted { color:var(--muted); font-size:.83rem; }
.device-draft label { display:block; margin-top:.85rem; font-size:.82rem; font-weight:750; }
.device-draft input, .device-draft textarea { display:block; width:100%; margin-top:.35rem; color:var(--ink); border:1px solid var(--line); background:#fff; border-radius:.6rem; padding:.55rem .7rem; font:inherit; line-height:1.7; }
.device-draft textarea { resize:vertical; min-height:4.2rem; }
.device-draft button, .device-draft .draft-button { border:1px solid var(--line); border-radius:.65rem; padding:.55rem .85rem; font-size:.85rem; font-weight:800; background:#fff; color:var(--blue); cursor:pointer; }
.device-draft button:hover { border-color:var(--blue); }
.device-draft .draft-save { color:white; background:#153b76; padding:.75rem 1.35rem; }
.device-draft .draft-add { margin-top:.75rem; }
.device-draft .draft-row { padding:.75rem; margin-top:.75rem; border:1px solid var(--line); border-radius:.8rem; background:#f8fafc; }
.device-draft .draft-row label:first-child { margin-top:0; }
.device-draft .draft-row button { margin-top:.55rem; color:#a22729; }
.device-draft .draft-readonly { display:block; padding:.6rem .8rem; margin-top:.4rem; background:var(--wash); border-radius:.6rem; }
.device-draft .draft-message { margin-bottom:1rem; padding:.75rem 1rem; border-radius:.65rem; background:#e9f6ed; color:#215332; }
.device-draft .draft-error { background:#fff0ef; color:#982624; }
.device-draft .draft-preview { min-width:0; }
.device-draft .preview-tools { padding:.9rem; border-bottom:1px solid var(--line); }
.device-draft .preview-tools [aria-pressed=true] { color:white; background:#153b76; }
.device-draft .preview-surface { padding:.85rem; background:#e9eef5; border-radius:0 0 1rem 1rem; }
.device-draft .preview-frame { background:#fff; border-radius:.85rem; overflow:hidden; margin-inline:auto; container-type:inline-size; }
.device-draft .preview-frame.is-mobile { max-width:380px; }
.device-draft .preview-hero { background:linear-gradient(130deg,#173b6b,#102746); color:#fff; padding:clamp(1.2rem,5cqw,2.15rem); display:flex; align-items:center; justify-content:space-between; gap:1rem; }
.device-draft .preview-hero img { width:min(27%,8rem); height:auto; object-fit:contain; }
.device-draft .preview-hero .preview-mobile-image, .device-draft .is-mobile .preview-hero img:has(+ .preview-mobile-image) { display:none; }
.device-draft .is-mobile .preview-hero .preview-mobile-image { display:block; }
.device-draft .preview-prices { max-height:17rem; overflow:auto; }
.device-draft .preview-prices:focus-visible { outline:2px solid var(--blue); outline-offset:2px; }
.device-draft .preview-prices thead { position:sticky; top:0; background:#fff; }
.device-draft .preview-hero strong { display:block; font-size:clamp(1.15rem,5cqw,1.9rem); font-weight:900; }
.device-draft .preview-hero p { font-size:.86rem; color:#e3edf7; white-space:pre-line; }
.device-draft .preview-cta { display:inline-block; margin-top:.85rem; background:#ffcf49; color:#182640; padding:.48rem .85rem; border-radius:.6rem; font-size:.8rem; font-weight:900; }
.device-draft .preview-section { padding:1rem 1.15rem; border-bottom:1px solid var(--line); overflow-wrap:anywhere; }
.device-draft .preview-section p { white-space:pre-line; }
.device-draft .preview-section details, .device-draft .preview-feature { margin-top:.55rem; border:1px solid var(--line); border-radius:.6rem; padding:.55rem .7rem; }
.device-draft .preview-section summary { cursor:pointer; }
.device-draft .preview-section summary h3 { display:inline; }
.device-draft .preview-features { display:grid; grid-template-columns:repeat(auto-fit,minmax(min(155px,100%),1fr)); gap:.55rem; }
.device-draft table { width:100%; border-collapse:collapse; margin-top:.6rem; font-size:.8rem; }
.device-draft td, .device-draft th { text-align:start; padding:.5rem; border-bottom:1px solid var(--line); }
.device-draft td small { display:block; color:var(--muted); }
@media(max-width:1020px) { .device-draft .draft-grid { grid-template-columns:minmax(0,1fr); } }
</style>
<main class="device-draft" dir="rtl">
    <header class="draft-top">
        <div class="draft-crumb"><a href="{{ route('crm.devices.index') }}">دستگاه‌ها</a> / صفحه مادر / {{ $deviceLabel }}</div>
        @include('crm::devices._version-nav', ['isDraft' => true])
        <div class="draft-title">
            <div>
                <div class="card-head" style="justify-content:flex-start">
                    <h1>{{ $headline }}</h1>
                    <span class="draft-status">پیش‌نویس خصوصی</span>
                </div>
                <p class="draft-muted">محتوای هر بخش را بنویسید و نتیجه را هم‌زمان در پیش‌نمایش ببینید.</p>
            </div>
            <button class="draft-save" type="submit" form="page-draft-form">ذخیره پیش‌نویس</button>
        </div>
    </header>

    <div class="draft-grid">
        <form id="page-draft-form" method="POST" action="{{ route('crm.devices.draft.update', $device) }}">
            @csrf
            @method('PUT')
            <input type="hidden" name="revision" value="{{ old('revision', $revision) }}">
            @if(session('draft_saved'))
                <div role="status" class="draft-message">پیش‌نویس ذخیره شد.</div>
            @endif
            @if($errors->any())
                <ul role="alert" class="draft-message draft-error">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            @endif

            <section class="draft-card">
                <h2>بنر بالای صفحه</h2>
                <p class="draft-muted">عنوان اصلی صفحه</p>
                <span class="draft-readonly">{{ $headline }}</span>
                <label>معرفی کوتاه<textarea name="banner_description" maxlength="2000">{{ old('banner_description', $content['banner_description'] ?? '') }}</textarea></label>
            </section>

            <section class="draft-card">
                <h2>ایرادات متداول</h2>
                <label>توضیح آغاز بخش<textarea name="issues_intro" maxlength="1000">{{ old('issues_intro', $content['issues_intro'] ?? '') }}</textarea></label>
                @include('crm::devices._draft-entries', ['key' => 'issues', 'rows' => old('issues', $content['issues'] ?? []), 'label' => 'نام ایراد', 'add' => 'افزودن ایراد'])
            </section>

            <section class="draft-card">
                <div class="card-head"><h2>هزینه تعمیر</h2><span class="draft-muted">تعرفه‌های همان دستگاه · خودکار</span></div>
                <label>توضیح بالای جدول<textarea name="pricing_intro" maxlength="1000">{{ old('pricing_intro', $content['pricing_intro'] ?? '') }}</textarea></label>
                <p class="draft-muted">ردیف‌های جدول و برچسب قیمت از منبع تعرفه سایت خوانده می‌شوند.</p>
            </section>

            <section class="draft-card">
                <h2>ویژگی‌های خدمات</h2>
                @include('crm::devices._draft-entries', ['key' => 'features', 'rows' => old('features', $content['features'] ?? []), 'label' => 'نام ویژگی', 'add' => 'افزودن ویژگی'])
            </section>
        </form>

        <section class="draft-card draft-preview" style="padding:0" aria-labelledby="draft-preview-title">
            <div class="preview-tools">
                <h2 id="draft-preview-title">پیش‌نمایش صفحه</h2>
                <div>
                    <button type="button" data-preview-width="desktop" aria-pressed="true">دسکتاپ</button>
                    <button type="button" data-preview-width="mobile" aria-pressed="false">موبایل</button>
                </div>
            </div>
            <div class="preview-surface">
                <article class="preview-frame">
                    <div class="preview-hero">
                        <div>
                            <strong>{{ $headline }}</strong>
                            <p data-copy="banner_description"></p>
                            <span class="preview-cta">{{ $device->cta_primary_label ?: 'ثبت سفارش تعمیر' }}</span>
                        </div>
                        @if($bannerImage || $mobileBannerImage)
                            <img src="{{ $bannerImage ?: $mobileBannerImage }}" alt="">
                            @if($mobileBannerImage && $bannerImage)
                                <img class="preview-mobile-image" src="{{ $mobileBannerImage }}" alt="">
                            @endif
                        @endif
                    </div>
                    <section class="preview-section" data-list-section="issues">
                        <h2>ایرادات متداول {{ $deviceLabel }}</h2>
                        <p class="draft-muted" data-copy="issues_intro"></p>
                        <div data-preview-list="issues"></div>
                    </section>
                    <section class="preview-section">
                        <h2>هزینه تعمیر {{ $deviceLabel }}</h2>
                        <p class="draft-muted" data-copy="pricing_intro"></p>
                        @if($prices)
                            <div class="preview-prices" tabindex="0" aria-label="تعرفه‌های {{ $deviceLabel }}">
                            <table aria-label="جدول تعرفه تعمیر">
                                <thead><tr><th scope="col">خدمت</th><th scope="col">تعرفه</th></tr></thead>
                                <tbody>
                                    @foreach($prices as $price)
                                        <tr>
                                            <td>{{ $price['title'] ?? '' }}@if(!empty($price['note']))<small>{{ $price['note'] }}</small>@endif</td>
                                            <td>{{ ($price['is_free'] ?? false) ? 'رایگان' : ($price['price_label'] ?? '—') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            </div>
                        @else
                            <p class="draft-muted">{{ $prices === null ? 'دریافت جدول تعرفه ممکن نشد. صفحه را دوباره باز کنید.' : 'برای این دستگاه تعرفه‌ای ثبت نشده است.' }}</p>
                        @endif
                    </section>
                    <section class="preview-section" data-list-section="features">
                        <h2>ویژگی‌های تعمیر {{ $deviceLabel }}</h2>
                        <div class="preview-features" data-preview-list="features"></div>
                    </section>
                </article>
            </div>
        </section>
    </div>
</main>
<script>
(() => {
    const root = document.querySelector('.device-draft');
    const form = root.querySelector('form');
    const frame = root.querySelector('.preview-frame');

    function updatePreview() {
        for (const copy of frame.querySelectorAll('[data-copy]')) {
            copy.textContent = form.elements.namedItem(copy.dataset.copy).value;
        }

        for (const list of frame.querySelectorAll('[data-preview-list]')) {
            const key = list.dataset.previewList;
            const rows = form.querySelector(`[data-rows="${key}"]`).children;
            const opened = new Set([...list.querySelectorAll('details[open]')].map(item => item.dataset.index));
            const entries = [];
            for (const row of rows) {
                const title = row.querySelector('input').value.trim();
                const description = row.querySelector('textarea').value.trim();
                if (!title) continue;

                const entry = document.createElement(key === 'issues' ? 'details' : 'div');
                entry.dataset.index = row.querySelector('input').name;
                entry.className = key === 'features' ? 'preview-feature' : '';
                const heading = document.createElement('h3');
                heading.textContent = title;
                if (key === 'issues') {
                    const summary = document.createElement('summary');
                    summary.append(heading);
                    entry.append(summary);
                    entry.open = opened.has(entry.dataset.index);
                } else {
                    entry.append(heading);
                }
                const paragraph = document.createElement('p');
                paragraph.className = 'draft-muted';
                paragraph.textContent = description;
                entry.append(paragraph);
                entries.push(entry);
            }
            list.replaceChildren(...entries);
            list.closest('[data-list-section]').hidden = entries.length === 0
                && !(list.previousElementSibling?.matches('[data-copy]') && list.previousElementSibling.textContent.trim());
        }
    }

    for (const button of root.querySelectorAll('[data-preview-width]')) {
        button.addEventListener('click', () => {
            for (const option of root.querySelectorAll('[data-preview-width]')) {
                option.setAttribute('aria-pressed', String(option === button));
            }
            frame.classList.toggle('is-mobile', button.dataset.previewWidth === 'mobile');
        });
    }

    for (const group of form.querySelectorAll('[data-editor-entries]')) {
        const rows = group.querySelector('[data-rows]');
        const add = group.querySelector('[data-add]');
        const template = group.querySelector('template');
        let index = rows.children.length;
        const refreshLimit = () => { add.disabled = rows.children.length >= 20; };
        refreshLimit();
        add.addEventListener('click', () => {
            const row = template.content.firstElementChild.cloneNode(true);
            for (const field of row.querySelectorAll('[name]')) {
                field.name = field.name.replace('INDEX', String(index));
            }
            index += 1;
            rows.append(row);
            row.querySelector('input').focus();
            refreshLimit();
        });
        rows.addEventListener('click', event => {
            const remove = event.target.closest('[data-remove]');
            if (!remove) return;
            remove.closest('.draft-row').remove();
            refreshLimit();
            if (!add.disabled) add.focus();
            updatePreview();
        });
    }

    form.addEventListener('input', updatePreview);
    updatePreview();
})();
</script>
@endsection
