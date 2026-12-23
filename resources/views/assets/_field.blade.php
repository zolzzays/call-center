<div class="field">
    <label for="{{ $name }}">{{ $label }} @if ($required) <span class="req">*</span> @endif</label>
    <input id="{{ $name }}" name="{{ $name }}" class="input" value="{{ $value }}" maxlength="255"
        @if ($list) list="{{ $list }}" autocomplete="off" @endif
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        @if ($required) required @endif>
    @error($name) <div class="error">{{ $message }}</div> @enderror
</div>
