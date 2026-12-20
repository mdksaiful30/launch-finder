<label class="lf-label" for="f_{{ $field['name'] }}">{{ $field['label'] }}</label>
<input id="f_{{ $field['name'] }}" type="date" name="{{ $field['name'] }}" value="{{ $value instanceof \DateTimeInterface ? $value->format('Y-m-d') : ($value ? substr($value, 0, 10) : '') }}" class="lf-input">
