@php
    $viewers = $getAvatarViewers($getRecord());
@endphp

<div class="fi-gaze-column-avatars">
    @if(count($viewers) > 0)
        @include('filament-gaze::components.avatar-stack', [
            'viewers' => $viewers,
            'max' => $getMaxAvatars(),
        ])
    @endif
</div>
