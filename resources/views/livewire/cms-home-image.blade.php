<div>
    @if($page)
        @php
            $homeBgUrl  = $page->backgroundImageUrl();
            $homeHdrUrl = $page->headerImageUrl();
        @endphp
        @if($homeBgUrl)
            <style>
                body {
                    background-image: url('{{ $homeBgUrl }}') !important;
                    background-attachment: fixed !important;
                    background-size: cover !important;
                    background-position: center !important;
                }
            </style>
        @endif
        @if($homeHdrUrl)
            <div class="w-full relative py-20 bg-cover bg-center text-white mb-12 shadow-inner" 
                 style="background-image: linear-gradient(rgba(0, 0, 0, 0.4), rgba(0, 0, 0, 0.5)), url('{{ $homeHdrUrl }}');">
                <div class="max-w-5xl mx-auto px-6 relative z-10 text-center">
                    @if($page->show_title)
                        <h1 class="text-4xl md:text-5xl font-extrabold tracking-tight mb-4 drop-shadow-md">
                            {{ $page->title }}
                        </h1>
                    @endif
                </div>
            </div>
        @endif
    @endif
</div>
