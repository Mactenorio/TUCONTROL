<header class="entry-heading">
    <div class="entry-heading-title">
        @include('finance.today-icon', ['tone' => 'blue', 'path' => $icon])
        <h2>{{ $title }}</h2>
    </div>
    <div class="entry-preview" aria-hidden="true">
        <span data-entry-caption>{{ $caption }}</span>
        <strong data-entry-amount="{{ $amountField }}">L —</strong>
        <span data-entry-name></span>
    </div>
</header>
