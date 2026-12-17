<form class="participant-history-filter" method="GET" action="{{ request()->url() }}{{ $historyAnchor ?? '' }}">
    @if(isset($historyPractice) && $historyPractice)<input type="hidden" name="practice" value="{{ \App\Support\PublicReference::value($historyPractice) }}">@endif
    <label for="history-status">Status percobaan</label>
    <div class="participant-filter-actions"><select id="history-status" name="status">
        @foreach($historyOptions as $key=>$label)<option value="{{ $key }}" @selected($historyStatus===$key)>{{ $label }}</option>@endforeach
    </select><x-sg.button type="submit" variant="secondary">Terapkan</x-sg.button></div>
</form>
