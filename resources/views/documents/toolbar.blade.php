{{-- Print toolbar shown on screen only. With $autoPrint the print dialog opens on load (Save as PDF). --}}
<div class="toolbar">
    <button type="button" class="primary" onclick="window.print()">{{ __('documents.print') }}</button>
    <a href="javascript:history.back()">{{ __('documents.back') }}</a>
</div>
@if (! empty($autoPrint))
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
@endif
