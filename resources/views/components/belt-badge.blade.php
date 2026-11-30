@props(['graduation' => null])
@if ($graduation)
    <span class="inline-flex items-center gap-1.5 rounded-full border border-gray-300 px-2.5 py-0.5 text-xs font-medium"
          style="background: {{ $graduation->belt->color() }}; color: {{ $graduation->belt->textColor() }}">
        {{ $graduation->label() }}
    </span>
@else
    <span class="text-xs text-gray-400">sem faixa registrada</span>
@endif
