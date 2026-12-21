@if(request()->boolean('visual'))
    <link rel="stylesheet" href="{{ asset('folio/editor.css') }}">
    <script defer src="{{ asset('folio/editor.js') }}"></script>
    <div id="paper-workspace" hidden
         data-unsaved="{{ __('Unsaved changes') }}"
         data-error="{{ __('Unable to update the view. Check the fields and try again.') }}">
        <div class="paper-tools">
            <a href="{{ route('templates.index') }}">← {{ __('Templates') }}</a>
            <div class="modes">
                <button type="button" aria-pressed="true" data-mode="edit">{{ __('Edit') }}</button>
                <button type="button" aria-pressed="false" data-mode="preview">{{ __('Preview') }}</button>
            </div>
            <button type="button" id="paper-settings" aria-controls="paper-panel" aria-expanded="false">{{ __('Settings') }}</button>
            <button type="submit" form="paper-fields" id="paper-save">{{ __('Save changes') }}</button>
        </div>
        <div class="paper-notice" role="status">{{ __('Click text to edit or a photo to replace it.') }}</div>
        <div class="paper-stage">
            <iframe title="{{ __('Visual editor') }}" sandbox="allow-same-origin" id="paper-canvas"></iframe>
            <aside id="paper-panel" hidden></aside>
        </div>
    </div>
@endif
