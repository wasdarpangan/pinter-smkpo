<div class="inf-empty" role="status">
    <i class="uil {{ $icon }}" aria-hidden="true"></i>
    <p class="inf-empty__title">{{ $title }}</p>
    <p class="inf-empty__text">{{ $text }}</p>
    @if (!empty($link))
        <a href="{{ $link }}" class="dsb-btn dsb-btn--primary inf-empty__btn">{{ $linkText }}</a>
    @endif
</div>
