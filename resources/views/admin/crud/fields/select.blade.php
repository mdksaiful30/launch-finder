<label class="lf-label" for="f_{{ $field['name'] }}">{{ $field['label'] }}</label>
<select id="f_{{ $field['name'] }}" name="{{ $field['name'] }}" class="lf-input">
    @unless (str_contains($field['rules'] ?? '', 'required'))<option value="">— বাছাই করুন —</option>@endunless
    @foreach ($field['options'] as $val => $label)
        <option value="{{ $val }}" @selected((string) $value === (string) $val)>{{ $label }}</option>
    @endforeach
</select>
