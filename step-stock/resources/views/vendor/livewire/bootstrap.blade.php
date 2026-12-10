{{--
    Override paginasi Livewire (livewire::bootstrap): sama seperti bawaan, tapi tanpa teks
    "Showing x to y of z results" karena setiap tabel sudah menampilkan keterangan sendiri.
--}}
@php
if (! isset($scrollTo)) {
    $scrollTo = 'body';
}

$scrollIntoViewJsSnippet = ($scrollTo !== false)
    ? <<<JS
       (\$el.closest('{$scrollTo}') || document.querySelector('{$scrollTo}')).scrollIntoView()
    JS
    : '';
$pageName = $paginator->getPageName();
$dusk = fn ($nama) => $nama . ($pageName == 'page' ? '' : '.' . $pageName);
@endphp

<div>
    @if ($paginator->hasPages())
        <nav>
            {{-- Layar kecil: hanya tombol sebelumnya/berikutnya --}}
            <ul class="pagination mb-0 d-sm-none">
                @if ($paginator->onFirstPage())
                    <li class="page-item disabled" aria-disabled="true"><span class="page-link">@lang('pagination.previous')</span></li>
                @else
                    <li class="page-item">
                        <button type="button" dusk="{{ $dusk('previousPage') }}" class="page-link" wire:click="previousPage('{{ $pageName }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled">@lang('pagination.previous')</button>
                    </li>
                @endif

                @if ($paginator->hasMorePages())
                    <li class="page-item">
                        <button type="button" dusk="{{ $dusk('nextPage') }}" class="page-link" wire:click="nextPage('{{ $pageName }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled">@lang('pagination.next')</button>
                    </li>
                @else
                    <li class="page-item disabled" aria-disabled="true"><span class="page-link" aria-hidden="true">@lang('pagination.next')</span></li>
                @endif
            </ul>

            <ul class="pagination mb-0 d-none d-sm-flex">
                @if ($paginator->onFirstPage())
                    <li class="page-item disabled" aria-disabled="true" aria-label="@lang('pagination.previous')"><span class="page-link" aria-hidden="true">&lsaquo;</span></li>
                @else
                    <li class="page-item">
                        <button type="button" dusk="{{ $dusk('previousPage') }}" class="page-link" wire:click="previousPage('{{ $pageName }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" aria-label="@lang('pagination.previous')">&lsaquo;</button>
                    </li>
                @endif

                @foreach ($elements as $element)
                    {{-- "Three Dots" Separator --}}
                    @if (is_string($element))
                        <li class="page-item disabled" aria-disabled="true"><span class="page-link">{{ $element }}</span></li>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <li class="page-item active" wire:key="paginator-{{ $pageName }}-page-{{ $page }}" aria-current="page"><span class="page-link">{{ $page }}</span></li>
                            @else
                                <li class="page-item" wire:key="paginator-{{ $pageName }}-page-{{ $page }}"><button type="button" class="page-link" wire:click="gotoPage({{ $page }}, '{{ $pageName }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}">{{ $page }}</button></li>
                            @endif
                        @endforeach
                    @endif
                @endforeach

                @if ($paginator->hasMorePages())
                    <li class="page-item">
                        <button type="button" dusk="{{ $dusk('nextPage') }}" class="page-link" wire:click="nextPage('{{ $pageName }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" aria-label="@lang('pagination.next')">&rsaquo;</button>
                    </li>
                @else
                    <li class="page-item disabled" aria-disabled="true" aria-label="@lang('pagination.next')"><span class="page-link" aria-hidden="true">&rsaquo;</span></li>
                @endif
            </ul>
        </nav>
    @endif
</div>
