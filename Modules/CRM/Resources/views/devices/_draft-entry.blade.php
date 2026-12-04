<div class="draft-row">
    <label>{{ $label }}<input name="{{ $key }}[{{ $index }}][title]" value="{{ $row['title'] ?? '' }}" maxlength="160" required></label>
    <label>توضیح کوتاه<textarea name="{{ $key }}[{{ $index }}][description]" maxlength="1000" required>{{ $row['description'] ?? '' }}</textarea></label>
    <button type="button" data-remove>حذف ردیف</button>
</div>
