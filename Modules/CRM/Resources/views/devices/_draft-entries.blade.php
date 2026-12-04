<div data-editor-entries>
    <div data-rows="{{ $key }}">
        @foreach(array_values($rows) as $index => $row)
            @include('crm::devices._draft-entry', ['index' => $index, 'row' => $row])
        @endforeach
    </div>
    <button class="draft-add" type="button" data-add>+ {{ $add }}</button>
    <template>
        @include('crm::devices._draft-entry', ['index' => 'INDEX', 'row' => []])
    </template>
</div>
