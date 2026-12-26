{{-- Hotel facade at dusk. Drawn from a few loops so there is no image to load. --}}
@php
  // [x, first row y, columns, rows, column gap, row gap]
  $wings = [
    ['x' => 62, 'y' => 316, 'cols' => 4, 'rows' => 5, 'dx' => 48, 'dy' => 62],
    ['x' => 307, 'y' => 214, 'cols' => 6, 'rows' => 6, 'dx' => 52, 'dy' => 64],
    ['x' => 668, 'y' => 316, 'cols' => 4, 'rows' => 5, 'dx' => 48, 'dy' => 62],
  ];
  $n = 0;
@endphp
<aside class="auth-scene">
  <div class="auth-scene-copy">
    <h1>Every group, every room, every date.</h1>
    <p>Enquiries, confirmed bookings, arrivals and departures for your hotels, in one place.</p>
  </div>

  <svg viewBox="20 14 860 680" preserveAspectRatio="xMidYMax meet" aria-hidden="true" focusable="false">
    {{-- Side wings, centre block and roofline --}}
    <path d="M34 276h228v424H34zM638 276h228v424H638z" fill="#06245a"/>
    <path d="M26 264h244v14H26zM630 264h244v14H630z" fill="#0f3a7c"/>
    <path d="M262 168h376v532H262z" fill="#082a66"/>
    <path d="M250 154h400v16H250z" fill="#15468f"/>
    <path d="M450 18 640 154H574L450 66 326 154H260z" fill="#15468f"/>
    <path d="m450 86 38 28-38 24-38-24z" fill="#f0d59a"/>
    <path d="M262 598h376v6H262zM34 626h228v6H34zM638 626h228v6H638z" fill="#15468f"/>

    @foreach ($wings as $wing)
      @for ($r = 0; $r < $wing['rows']; $r++)
        @for ($c = 0; $c < $wing['cols']; $c++)
          @php
            $n++;
            $lit = ($n * 37 + $r * 11 + $c * 5) % 9 < 4;
            $x = $wing['x'] + $c * $wing['dx'];
            $y = $wing['y'] + $r * $wing['dy'];
          @endphp
          <path class="auth-window{{ $lit ? ' is-lit' : '' }}{{ $lit && $n % 5 === 0 ? ' changes' : '' }}" @if ($lit && $n % 5 === 0) style="animation-delay: -{{ $n % 14 }}s" @endif d="M{{ $x }} {{ $y + 38 }}v-26a13 13 0 0 1 26 0v26z"/>
        @endfor
      @endfor
    @endforeach

    {{-- Entrance --}}
    <path d="M396 700v-58a54 54 0 0 1 108 0v58z" fill="#15468f"/>
    <path d="M408 700v-56a42 42 0 0 1 84 0v56z" fill="#f0d59a"/>
    <path d="M448 604h4v96h-4zM408 648h84v4h-84z" fill="#082a66"/>
  </svg>
</aside>
