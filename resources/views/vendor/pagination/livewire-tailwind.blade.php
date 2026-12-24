@if ($paginator->hasPages())
    @php
        if (! isset($scrollTo)) {
            $scrollTo = 'body';
        }
        $scrollIntoViewJsSnippet = ($scrollTo !== false)
            ? '($el.closest("' . $scrollTo . '") || $el).scrollIntoView()'
            : '';
        $resolvePageUrl = static function (?string $rawUrl): string {
            if (! $rawUrl) {
                return '#';
            }
            if (preg_match('#^(https?:)?//#i', $rawUrl) || str_starts_with($rawUrl, '/')) {
                return $rawUrl;
            }
            return url('/' . ltrim($rawUrl, '/'));
        };
    @endphp

    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex items-center justify-between">
        <div class="flex justify-between flex-1 sm:hidden">
            @if ($paginator->onFirstPage())
                <span wire:key="paginator-{{ $paginator->getPageName() }}-mobile-prev-disabled" class="relative inline-flex items-center px-4 py-2 text-xs font-semibold text-slate-400 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl cursor-default leading-5">
                    {!! __('pagination.previous') !!}
                </span>
            @else
                <a href="{{ $resolvePageUrl($paginator->previousPageUrl()) }}" rel="prev" wire:key="paginator-{{ $paginator->getPageName() }}-mobile-prev-enabled" wire:click.prevent="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.class="pointer-events-none opacity-60" class="relative inline-flex items-center px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl hover:text-slate-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 active:bg-slate-100 active:text-slate-700 transition ease-in-out duration-150 no-underline">
                    {!! __('pagination.previous') !!}
                </a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $resolvePageUrl($paginator->nextPageUrl()) }}" rel="next" wire:key="paginator-{{ $paginator->getPageName() }}-mobile-next-enabled" wire:click.prevent="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.class="pointer-events-none opacity-60" class="relative inline-flex items-center px-4 py-2 text-xs font-semibold text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl hover:text-slate-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 active:bg-slate-100 active:text-slate-700 transition ease-in-out duration-150 no-underline">
                    {!! __('pagination.next') !!}
                </a>
            @else
                <span wire:key="paginator-{{ $paginator->getPageName() }}-mobile-next-disabled" class="relative inline-flex items-center px-4 py-2 text-xs font-semibold text-slate-400 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl cursor-default leading-5">
                    {!! __('pagination.next') !!}
                </span>
            @endif
        </div>

        <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
            <div>
                <p class="text-xs text-slate-500 dark:text-slate-400 leading-5">
                    {!! __('Showing') !!}
                    @if ($paginator->firstItem())
                        <span class="font-bold text-slate-800 dark:text-slate-200">{{ $paginator->firstItem() }}</span>
                        {!! __('to') !!}
                        <span class="font-bold text-slate-800 dark:text-slate-200">{{ $paginator->lastItem() }}</span>
                    @else
                        {{ $paginator->count() }}
                    @endif
                    {!! __('of') !!}
                    <span class="font-bold text-slate-800 dark:text-slate-200">{{ $paginator->total() }}</span>
                    {!! __('results') !!}
                </p>
            </div>

            <div>
                <span wire:key="paginator-{{ $paginator->getPageName() }}-unit-page-{{ $paginator->currentPage() }}" class="pagination-unit relative z-0 inline-flex items-stretch rounded-xl shadow-sm border border-slate-200 dark:border-slate-700/80 bg-white dark:bg-slate-800 overflow-hidden divide-x divide-slate-200 dark:divide-slate-700/80">
                    {{-- Previous Page Link --}}
                    @if ($paginator->onFirstPage())
                        <span wire:key="paginator-{{ $paginator->getPageName() }}-prev-disabled" aria-disabled="true" aria-label="{{ __('pagination.previous') }}" class="relative inline-flex items-center justify-center px-3 py-2 text-slate-300 dark:text-slate-600 bg-slate-50/50 dark:bg-slate-800/50 cursor-default text-xs font-semibold">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" class="w-4 h-4 shrink-0 block" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                        </span>
                    @else
                        <a href="{{ $resolvePageUrl($paginator->previousPageUrl()) }}" rel="prev" wire:key="paginator-{{ $paginator->getPageName() }}-prev-enabled" wire:click.prevent="previousPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.class="pointer-events-none opacity-60" aria-label="{{ __('pagination.previous') }}" class="relative inline-flex items-center justify-center px-3 py-2 text-slate-600 dark:text-slate-300 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700/60 text-xs font-semibold transition cursor-pointer no-underline">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" class="w-4 h-4 shrink-0 block" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                        </a>
                    @endif

                    {{-- Pagination Elements --}}
                    @foreach ($elements as $elementIndex => $element)
                        {{-- "Three Dots" Separator --}}
                        @if (is_string($element))
                            <span wire:key="paginator-{{ $paginator->getPageName() }}-dots-{{ $elementIndex }}" aria-disabled="true" class="relative inline-flex items-center justify-center px-3 py-2 text-xs font-semibold text-slate-400 bg-slate-50 dark:bg-slate-800/80 cursor-default">
                                {{ $element }}
                            </span>
                        @endif

                        {{-- Array Of Links --}}
                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <span wire:key="paginator-{{ $paginator->getPageName() }}-page-{{ $page }}-active" aria-current="page" class="relative inline-flex items-center justify-center px-3.5 py-2 text-xs font-bold text-white bg-indigo-600 dark:bg-[#2c4a7c] cursor-default shadow-inner">
                                        {{ $page }}
                                    </span>
                                @else
                                    <a href="{{ $resolvePageUrl($url) }}" wire:key="paginator-{{ $paginator->getPageName() }}-page-{{ $page }}-inactive" wire:click.prevent="gotoPage({{ $page }}, '{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}" class="relative inline-flex items-center justify-center px-3.5 py-2 text-xs font-semibold text-slate-700 dark:text-slate-300 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700/60 transition cursor-pointer no-underline">
                                        {{ $page }}
                                    </a>
                                @endif
                            @endforeach
                        @endif
                    @endforeach

                    {{-- Next Page Link --}}
                    @if ($paginator->hasMorePages())
                        <a href="{{ $resolvePageUrl($paginator->nextPageUrl()) }}" rel="next" wire:key="paginator-{{ $paginator->getPageName() }}-next-enabled" wire:click.prevent="nextPage('{{ $paginator->getPageName() }}')" x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.class="pointer-events-none opacity-60" aria-label="{{ __('pagination.next') }}" class="relative inline-flex items-center justify-center px-3 py-2 text-slate-600 dark:text-slate-300 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700/60 text-xs font-semibold transition cursor-pointer no-underline">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" class="w-4 h-4 shrink-0 block" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </a>
                    @else
                        <span wire:key="paginator-{{ $paginator->getPageName() }}-next-disabled" aria-disabled="true" aria-label="{{ __('pagination.next') }}" class="relative inline-flex items-center justify-center px-3 py-2 text-slate-300 dark:text-slate-600 bg-slate-50/50 dark:bg-slate-800/50 cursor-default text-xs font-semibold">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" class="w-4 h-4 shrink-0 block" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                        </span>
                    @endif
                </span>
            </div>
        </div>
    </nav>
@endif
