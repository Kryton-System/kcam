@props(['src', 'alt' => ''])

{{-- Phone mockup: titanium frame, side buttons, Dynamic Island and home indicator --}}
<figure {{ $attributes->merge(['class' => 'relative w-[270px]']) }} aria-label="{{ $alt }}">
    <span class="absolute -left-[3px] top-[96px] h-7 w-[3px] rounded-l bg-slate-500"></span>
    <span class="absolute -left-[3px] top-[140px] h-12 w-[3px] rounded-l bg-slate-500"></span>
    <span class="absolute -left-[3px] top-[200px] h-12 w-[3px] rounded-l bg-slate-500"></span>
    <span class="absolute -right-[3px] top-[160px] h-16 w-[3px] rounded-r bg-slate-500"></span>
    <div class="rounded-[3.2rem] bg-gradient-to-b from-slate-400 via-slate-300 to-slate-500 p-[3px] shadow-2xl">
        <div class="rounded-[3rem] bg-black p-[10px]">
            <div class="relative overflow-hidden rounded-[2.4rem] bg-white aspect-[9/19.5]">
                <div class="absolute inset-x-0 top-0 z-10 flex h-10 items-center justify-between bg-white px-6 pt-1 text-[11px] font-semibold text-slate-900">
                    <span>9:41</span>
                    <span class="flex items-center gap-1">
                        <svg class="h-2.5 w-4" viewBox="0 0 18 12" fill="currentColor" aria-hidden="true"><rect x="0" y="8" width="3" height="4" rx="1"/><rect x="5" y="5" width="3" height="7" rx="1"/><rect x="10" y="2" width="3" height="10" rx="1"/><rect x="15" y="0" width="3" height="12" rx="1"/></svg>
                        <span class="inline-block h-2.5 w-5 rounded-[3px] border border-slate-900 p-[1px]"><span class="block h-full w-3/4 rounded-[1px] bg-slate-900"></span></span>
                    </span>
                </div>
                <div class="absolute left-1/2 top-2 z-20 h-[26px] w-[86px] -translate-x-1/2 rounded-full bg-black"></div>
                <img src="{{ $src }}" alt="{{ $alt }}" class="absolute inset-x-0 top-10 w-full">
                <div class="absolute bottom-2 left-1/2 z-20 h-1 w-24 -translate-x-1/2 rounded-full bg-slate-900"></div>
            </div>
        </div>
    </div>
</figure>
