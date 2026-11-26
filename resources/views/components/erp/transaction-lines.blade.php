@props(['lines' => []])

@if($lines)
    <ul {{ $attributes->class(['min-w-44 space-y-1.5']) }}>
        @foreach(array_slice($lines, 0, 3) as $line)
            <li class="max-w-md break-words">
                <span class="font-medium">{{ $line['label'] }}</span>
                @if($line['quantity'] !== null)
                    <span class="text-xs text-slate-500">· {{ $line['action'] ? $line['action'].' ' : '' }}{{ $line['quantity'] }}</span>
                @elseif($line['action'])
                    <span class="text-xs text-slate-500">· {{ $line['action'] }}</span>
                @endif
                @if($line['note'])
                    <span class="block text-xs text-slate-500">{{ $line['note'] }}</span>
                @endif
            </li>
        @endforeach
        @if(count($lines) > 3)
            <li class="text-xs text-slate-500">+{{ count($lines) - 3 }} more</li>
        @endif
    </ul>
@else
    <span class="text-slate-500">—</span>
@endif
