{{--
    CasCred brand mark: a rounded badge with three ascending bars (loan
    growth / repayment progress). Built from a handful of plain <rect>
    primitives with round coordinates, rather than one dense, unreadable
    path blob - the previous SVG was Laravel Breeze's generic scaffold
    placeholder logo, unrelated to CasCred and unmaintainable by hand.

    Fills with currentColor so callers keep controlling color via a
    text-* class, exactly like before (see layouts/guest.blade.php and
    layouts/sidebar.blade.php).
--}}
<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" {{ $attributes->merge(['style' => 'fill: currentColor;']) }}>
    <rect x="1" y="1" width="22" height="22" rx="6" fill-opacity="0.14" />
    <rect x="6" y="13" width="3" height="6" rx="1" />
    <rect x="10.5" y="9" width="3" height="10" rx="1" />
    <rect x="15" y="5" width="3" height="14" rx="1" />
</svg>
