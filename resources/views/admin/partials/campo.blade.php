<label class="module-field">{{ $label }}
@if(($type ?? 'text') === 'select')
<select name="{{ $name }}" @required($required ?? true)>
@foreach($options as $key=>$text)<option value="{{ $key }}" @selected((string)old($name,$value ?? '') === (string)$key)>{{ $text }}</option>@endforeach
</select>
@elseif(($type ?? 'text') === 'textarea')
<textarea name="{{ $name }}" rows="3" @required($required ?? true) maxlength="2000">{{ old($name,$value ?? '') }}</textarea>
@else
<input name="{{ $name }}" type="{{ $type ?? 'text' }}" value="{{ old($name,$value ?? '') }}" @required($required ?? true) @if(isset($min)) min="{{ $min }}" @endif @if(isset($max)) max="{{ $max }}" @endif @if(($type ?? '')==='number') step="{{ $step ?? '1' }}" @else maxlength="255" @endif>
@endif
@error($name)<span class="text-red-600">{{ $message }}</span>@enderror
</label>
