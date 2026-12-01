{{--
    Stacked viewer avatars, shared by the minimal GazeBanner and the GazeColumn avatars mode.

    @var array $viewers Viewers from Gaze::toAvatars()
    @var int   $max     Avatars to show before collapsing the rest into "+N"
--}}
@php
    use Illuminate\Support\Js;

    $visible = array_slice($viewers, 0, $max);
    $overflowNames = array_column(array_slice($viewers, $max), 'name');
@endphp

<div class="fi-gaze-avatars">
    @foreach($visible as $viewer)
        @if(filled($viewer['avatar']))
            <img
                src="{{ $viewer['avatar'] }}"
                alt="{{ $viewer['name'] }}"
                x-tooltip="{ content: {{ Js::from($viewer['name']) }}, theme: $store.theme }"
                @class(['fi-gaze-avatar', 'fi-gaze-avatar--control' => $viewer['has_control']])
            />
        @else
            <span
                aria-label="{{ $viewer['name'] }}"
                x-tooltip="{ content: {{ Js::from($viewer['name']) }}, theme: $store.theme }"
                @class(['fi-gaze-avatar', 'fi-gaze-avatar--initials', 'fi-gaze-avatar--control' => $viewer['has_control']])
            >{{ $viewer['initials'] }}</span>
        @endif
    @endforeach

    @if(count($overflowNames) > 0)
        <span
            class="fi-gaze-avatar fi-gaze-avatar--overflow"
            aria-label="{{ implode(', ', $overflowNames) }}"
            x-tooltip="{ content: {{ Js::from(implode(', ', $overflowNames)) }}, theme: $store.theme }"
        >+{{ count($overflowNames) }}</span>
    @endif
</div>
