<label class="lf-label" for="f_{{ $field['name'] }}">{{ $field['label'] }}</label>
<input id="f_{{ $field['name'] }}" type="number" step="any" name="{{ $field['name'] }}" value="{{ $value }}" class="lf-input" @if (str_contains($field['rules'] ?? '', 'required')) required @endif>
