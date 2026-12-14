{{-- Initials placeholder when there's no image. Expects $text, optional $class --}}
<div class="ph {{ $class ?? '' }}">{{ mb_strtoupper(mb_substr(trim($text ?? '?'), 0, 1)) }}</div>
