@props(['id' => 'perPageSelect', 'default' => 20])

<div class="flex items-center gap-2 text-sm text-gray-600">
    <span>Show</span>
    <select id="{{ $id }}" {{ $attributes->merge(['class' => 'border-gray-300 rounded-md shadow-sm text-sm py-1.5 pl-2 pr-8 focus:border-[#364e4c] focus:ring focus:ring-[#364e4c] focus:ring-opacity-20']) }}>
        @foreach (\App\Http\Controllers\Controller::PER_PAGE_OPTIONS as $option)
            <option value="{{ $option }}" @selected((int) request('per_page', $default) === $option)>{{ $option }}</option>
        @endforeach
        <option value="all" @selected(request('per_page') === 'all')>All</option>
    </select>
    <span>entries</span>
</div>
