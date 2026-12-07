<label class="select">
    <span class="muted" style="font-size:.85rem">Tema</span>
    <select x-model="deck">
        @foreach (collect($decks)->groupBy('group') as $group => $items)
            <optgroup label="{{ $group }}">
                @foreach ($items as $d)<option value="{{ $d['id'] }}">{{ $d['label'] }}</option>@endforeach
            </optgroup>
        @endforeach
    </select>
</label>
