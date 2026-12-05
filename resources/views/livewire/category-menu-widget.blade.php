<div x-data="{ open: false }" @mouseenter="open = true" @mouseleave="open = false" class="nav-categories-menu relative inline-block text-left w-full md:w-auto">
    <!-- Desktop Trigger -->
    <button @click="open = !open" class="nav-categories-trigger hidden md:inline-flex items-center gap-1.5 dyn-nav-link px-3 py-2 focus:outline-none hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">
        <span>@if(!empty($label)) {{ $label }} @else @label('nav.categories_fallback', 'Categories') @endif</span>
        <svg class="w-3 h-3 text-current opacity-60 transition-transform duration-200" :class="{'rotate-180 text-indigo-600 dark:text-indigo-400': open}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19.5 8.25l-7.5 7.5-7.5-7.5" />
        </svg>
    </button>

    <!-- Mobile Trigger -->
    <button @click="open = !open" class="nav-categories-mobile-trigger md:hidden flex w-full items-center justify-between py-2 rounded-xl text-sm font-semibold transition-colors hover:text-indigo-600 dark:hover:text-indigo-400" style="color: var(--nav-mobile-text, #1e293b)">
        <span>@if(!empty($label)) {{ $label }} @else @label('nav.categories_fallback', 'Categories') @endif</span>
        <svg class="w-4 h-4 text-slate-400 transition-transform duration-200" :class="{'rotate-180 text-indigo-600 dark:text-indigo-400': open}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
        </svg>
    </button>

    <!-- Desktop Dropdown Menu -->
    <div x-show="open" 
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 translate-y-1 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-1 scale-95"
         class="nav-categories-dropdown hidden md:block absolute left-0 mt-1 w-64 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-none py-3 z-50 backdrop-blur-md"
         style="display: none;">
        
        @if($categories->isEmpty())
            <div class="px-4 py-2 text-xs text-slate-400">@label('nav.categories_empty', 'No categories found.')</div>
        @else
            <div class="nav-categories-list space-y-1 max-h-[22rem] overflow-y-auto px-2 scrollbar-thin scroll-smooth overscroll-contain">
                @foreach($categories as $category)
                    <div class="group/item py-0.5">
                        <!-- Top-level Category Link -->
                        <a href="{{ route('shop.category', ['category_slug' => $category->slug]) }}"
                           wire:navigate
                           class="nav-categories-item flex items-center justify-between px-3 py-2 rounded-xl text-slate-800 dark:text-slate-100 hover:bg-indigo-50/50 dark:hover:bg-slate-700 hover:text-indigo-600 dark:hover:text-indigo-400 transition duration-150 group/item">
                            <span class="nav-categories-item-label text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-indigo-600 dark:group-hover/item:text-indigo-400 transition">{{ $category->name }}</span>
                            @if($category->children->isNotEmpty())
                                <svg class="w-3 h-3 text-slate-400 group-hover/item:text-indigo-500 dark:group-hover/item:text-indigo-400 transition-transform duration-150" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                                </svg>
                            @endif
                        </a>

                        <!-- Children (Subcategories) display -->
                        @if($category->children->isNotEmpty())
                            <div class="nav-categories-sublist pl-4 pr-2 py-1 space-y-1 border-l border-slate-150 dark:border-slate-700 ml-3">
                                @foreach($category->children as $child)
                                    <a href="{{ route('shop.category', ['category_slug' => $child->slug]) }}"
                                       wire:navigate
                                       class="nav-categories-subitem block px-3 py-1.5 rounded-lg text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-slate-700 hover:text-indigo-600 dark:hover:text-indigo-400 transition group/child">
                                        <span class="nav-categories-subitem-label text-xs font-semibold text-slate-600 dark:text-slate-300 group-hover/child:text-indigo-600 dark:group-hover/child:text-indigo-400 transition">{{ $child->name }}</span>
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Mobile Accordion Menu -->
    <div x-show="open" 
         x-collapse 
         class="nav-categories-mobile-panel md:hidden mt-2 bg-slate-50 dark:bg-slate-800/80 border border-slate-150/60 dark:border-slate-700/60 rounded-2xl p-3 space-y-2"
         style="display: none;">
        @if($categories->isEmpty())
            <div class="text-xs text-slate-400 py-1 px-3">@label('nav.categories_empty', 'No categories found.')</div>
        @else
            <div class="space-y-1 max-h-[16rem] overflow-y-auto pr-1 scrollbar-thin scroll-smooth overscroll-contain">
                @foreach($categories as $category)
                    <div class="py-1">
                        <a href="{{ route('shop.category', ['category_slug' => $category->slug]) }}" wire:navigate class="block px-3 py-1.5 rounded-lg text-sm font-bold text-slate-800 dark:text-slate-100 hover:text-indigo-600 dark:hover:text-indigo-400">
                            {{ $category->name }}
                        </a>
                        @if($category->children->isNotEmpty())
                            <div class="pl-4 space-y-1 border-l border-slate-200 dark:border-slate-700 ml-3 mt-1">
                                @foreach($category->children as $child)
                                    <a href="{{ route('shop.category', ['category_slug' => $child->slug]) }}" wire:navigate class="block px-3 py-1 rounded-md text-xs font-semibold text-slate-600 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400">
                                        {{ $child->name }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>
