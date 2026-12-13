@if($pager->hasPages())
    <div class="pager mt-3">
        @if($pager->previousPageUrl())<a class="btn btn-outline-secondary btn-sm" href="{{ $pager->previousPageUrl() }}">Anterior</a>@endif
        @if($pager->nextPageUrl())<a class="btn btn-outline-secondary btn-sm" href="{{ $pager->nextPageUrl() }}">Siguiente</a>@endif
    </div>
@endif
