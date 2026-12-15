{{-- Suggestions for university fields. --}}
<datalist id="cse-universities">
    @foreach (\Cse\Models\University::query()->where('has_cse', true)->orderBy('name')->pluck('name') as $name)
        <option value="{{ $name }}"></option>
    @endforeach
</datalist>
