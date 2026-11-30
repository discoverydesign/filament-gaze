@php
    use Filament\Support\Icons\Heroicon;
    use Filament\Support\Enums\IconSize;
    use Illuminate\Support\Js;
@endphp

<div
    class="gaze-banner @if($show) gaze-banner--has-content @endif"
    wire:key="gaze-banner-{{ $key }}-{{ $hasControl ? '1' : '0' }}"
    x-data="{}"
    x-init="
        window._gazeControlState ??= {};
        const key = @js($key);
        const prev = window._gazeControlState[key];
        const current = @js($hasControl);
        
        if (prev !== undefined && prev !== current) {
            setTimeout(() => {
                const wire = $el.closest('[wire\\:id]');
                if (wire) {
                    const id = wire.getAttribute('wire:id');
                    if (id && window.Livewire) {
                        window.Livewire.find(id)?.callSchemaComponentMethod(key, 'refreshOnControlChange');
                    }
                }
            }, 50);
        }
        
        window._gazeControlState[key] = current;
    "
    @if ($pollTimer)
        wire:poll.{{ $pollTimer }}s
    @endif
>
    @if($show && $isMinimal)
        <div class="fi-gaze-banner-minimal">
            <div class="fi-gaze-avatars">
                @foreach($avatarViewers as $viewer)
                    @if(filled($viewer['avatar']))
                        <x-filament::avatar
                            :src="$viewer['avatar']"
                            :alt="$viewer['name']"
                            size="sm"
                            x-tooltip="{ content: {{ Js::from($viewer['name']) }}, theme: $store.theme }"
                            @class(['fi-gaze-avatar', 'fi-gaze-avatar--control' => $isLockable && $viewer['has_control']])
                        />
                    @else
                        <span
                            aria-label="{{ $viewer['name'] }}"
                            x-tooltip="{ content: {{ Js::from($viewer['name']) }}, theme: $store.theme }"
                            @class(['fi-gaze-avatar', 'fi-gaze-avatar--initials', 'fi-gaze-avatar--control' => $isLockable && $viewer['has_control']])
                        >{{ $viewer['initials'] }}</span>
                    @endif
                @endforeach

                @if($avatarOverflow > 0)
                    <span
                        class="fi-gaze-avatar fi-gaze-avatar--overflow"
                        aria-label="{{ implode(', ', $overflowNames) }}"
                        x-tooltip="{ content: {{ Js::from(implode(', ', $overflowNames)) }}, theme: $store.theme }"
                    >+{{ $avatarOverflow }}</span>
                @endif
            </div>

            @if($isLockable && $hasControl)
                <span class="fi-gaze-control-text">{{ __('filament-gaze::gaze.minimal_lock_is_controller') }}</span>
            @endif

            @if($isLockable && !$hasControl)
                <span
                    class="fi-gaze-lock-icon"
                    @if($controlUser)
                        aria-label="{{ __('filament-gaze::gaze.minimal_lock_user_controller', ['name' => $controlUser['name']]) }}"
                        x-tooltip="{ content: {{ Js::from(__('filament-gaze::gaze.minimal_lock_user_controller', ['name' => $controlUser['name']])) }}, theme: $store.theme }"
                    @endif
                >
                    <x-filament::icon
                        alias="filament-gaze::banner.locked"
                        :icon="Heroicon::LockClosed"
                        :size="IconSize::Small"
                    />
                </span>
            @endif

            @if($isLockable && !$hasControl && $canTakeControl)
                <x-filament::button
                    size="xs"
                    color="gray"
                    wire:click="callSchemaComponentMethod('{{ $key }}', 'takeControl')"
                >
                    {{ __('filament-gaze::gaze.lock_take_control') }}
                </x-filament::button>
            @endif
        </div>
    @elseif($show)
        <div class="fi-gaze-banner">
            <div class="icon-container">
                @if($isLockable && !$hasControl)
                    <x-filament::icon
                        alias="filament-gaze::banner.locked"
                        :icon="Heroicon::LockClosed"
                        :size="IconSize::Large"
                    />
                @else
                    <x-filament::icon
                        alias="filament-gaze::banner.view"
                        :icon="Heroicon::Eye"
                        :size="IconSize::Large"
                    />
                @endif
            </div>

            <div class="text-container">
                <p>{{ $text }}</p>
                @if($isLockable)
                    @if($hasControl)
                        <p>{{ __('filament-gaze::gaze.lock_is_controller') }}</p>
                    @elseif($controlUser)
                        <p>{{ __('filament-gaze::gaze.lock_user_controller', ['name' => $controlUser['name']]) }}</p>
                    @endif
                @endif
            </div>

            @if($isLockable && !$hasControl && $canTakeControl)
                <x-filament::button 
                    class="button-container" 
                    color="primary" 
                    wire:click="callSchemaComponentMethod('{{ $key }}', 'takeControl')"
                >
                    {{ __('filament-gaze::gaze.lock_take_control') }}
                </x-filament::button>
            @endif
        </div>
    @endif
</div>
