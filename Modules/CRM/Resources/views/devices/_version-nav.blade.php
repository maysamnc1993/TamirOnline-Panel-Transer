<nav class="mb-5 inline-flex flex-wrap items-center gap-1 rounded-xl border border-gray-200 bg-white p-1 dark:border-gray-700 dark:bg-gray-800" aria-label="نسخه صفحه مادر">
    <a href="{{ route('crm.devices.edit', $device) }}" @if(!$isDraft) aria-current="page" @endif
       class="rounded-lg px-4 py-2 text-sm font-bold {{ !$isDraft ? 'bg-blue-600 text-white' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-700' }}">نسخه قدیم</a>
    <a href="{{ route('crm.devices.draft.edit', $device) }}" @if($isDraft) aria-current="page" @endif
       class="rounded-lg px-4 py-2 text-sm font-bold {{ $isDraft ? 'bg-blue-600 text-white' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-gray-700' }}">نسخه جدید</a>
</nav>
