<label class="lf-label" for="f_{{ $field['name'] }}">{{ $field['label'] }}</label>
<input id="f_{{ $field['name'] }}" type="time" name="{{ $field['name'] }}" value="{{ $value ? substr($value, 0, 5) : '' }}" class="lf-input" @if (str_contains($field['rules'] ?? '', 'required')) required @endif>
