<label class="lf-label" for="f_{{ $field['name'] }}">{{ $field['label'] }}</label>
<select id="f_{{ $field['name'] }}" name="{{ $field['name'] }}" class="lf-input">
    <option value="">— বাছাই করুন —</option>
    @foreach ($options[$field['name']] ?? [] as $val => $label)
        <option value="{{ $val }}" @selected((string) $value === (string) $val)>{{ $label }}</option>
    @endforeach
</select>
