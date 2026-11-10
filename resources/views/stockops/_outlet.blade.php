{{-- Outlet switcher (GET). Needs $outlet and $outlets; extra query fields can be passed in $keep. --}}
@if($outlets->count() > 1)
    <form method="GET" class="inline-flex items-end gap-2">
        @foreach($keep ?? [] as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
        <div>
            <label for="outlet" class="text-xs text-stone-600">Outlet</label>
            <select id="outlet" name="outlet" onchange="this.form.submit()" class="mt-1 block rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                @foreach($outlets as $o)<option value="{{ $o->id }}" @selected($o->id === $outlet->id)>{{ $o->name }}</option>@endforeach
            </select>
        </div>
    </form>
@else
    <span class="text-sm text-stone-600">{{ $outlet->name }}</span>
@endif
