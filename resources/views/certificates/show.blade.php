<x-app-layout :title="__('certificates.types.'.$certificate->type->value).' | '.$certificate->serial_no">
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-button :href="route('certificates.index')" variant="secondary">{{ __('certificates.show.back') }}</x-button>
            <div class="flex items-center gap-2">
                <x-button :href="route('certificates.document', [$certificate, 'print' => 1])" target="_blank" variant="secondary">{{ __('certificates.show.print') }}</x-button>
                <x-button :href="route('certificates.pdf', $certificate)" variant="primary">{{ __('certificates.show.export_pdf') }}</x-button>
            </div>
        </div>

        <div class="mx-auto max-w-[860px] rounded-xl bg-slate-200/70 p-3 sm:p-5 shadow-inner">
            <iframe src="{{ route('certificates.document', [$certificate, 'embed' => 1]) }}" title="{{ $certificate->serial_no }}"
                    class="block w-full bg-white shadow-xl" style="aspect-ratio: 210 / 297;" loading="lazy"></iframe>
        </div>
    </div>
</x-app-layout>
