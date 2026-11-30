<?php

namespace DiscoveryDesign\FilamentGaze\Forms\Components;

use Carbon\Carbon;
use Closure;
use DiscoveryDesign\FilamentGaze\Gaze;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Component;
use Filament\Support\Components\Attributes\ExposedLivewireMethod;
use Illuminate\Support\Str;
use Throwable;

/**
 * Class GazeBanner
 *
 * Represents a custom form component called GazeBanner.
 * This component displays a banner with the names of the current viewers.
 * It provides methods to set a custom identifier and the poll timer.
 * The component refreshes the list of viewers and renders the banner.
 */
class GazeBanner extends Field
{
    /**
     * The array of current viewers.
     */
    public array $currentViewers = [];

    /**
     * The custom identifier for the GazeBanner component.
     */
    public ?string $identifier = null;

    /**
     * The poll timer for refreshing the list of viewers.
     */
    public string | int $pollTimer = 15;

    /**
     * Whether the lockable trait has been enabled.
     */
    public bool $isLockable = false;

    /**
     * Whether the lockable trait has been enabled.
     */
    public bool $canTakeControl = false;

    public $takeControlButton = null;

    /**
     * Whether to render the compact, avatar-based banner variant.
     */
    public bool $isMinimal = false;

    /**
     * The maximum number of avatars shown before collapsing into a "+N" badge.
     */
    public int $maxAvatars = 4;

    protected function setUp(): void
	{
	    parent::setUp();

		$this->key('filamentGazeBanner');
	}


    /**
     * Set a custom identifier for the GazeBanner component.
     *
     * @param  string  $identifier
     * @return $this
     */
    public function identifier(string | Closure $fnc = ''): static
    {
        $this->identifier = (string) $this->evaluate($fnc);

        return $this;
    }

    public static function getDefaultName(): string
    {
        return 'banner';
    }

    /**
     * Set the poll timer for refreshing the list of viewers.
     *
     * @param  int  $poll
     * @return $this
     */
    public function pollTimer($poll)
    {
        $this->pollTimer = $poll;
        $this->poll($this->pollTimer . 's');

        return $this;
    }

    /**
     * Set the lock state
     */
    public function lock(bool | Closure $fnc = true): static
    {
        $this->isLockable = (bool) $this->evaluate($fnc);

        if ($this->isLockable) {
            // Only attempt to interact with Livewire once the container is initialized.
            if (isset($this->container)) {
                $this->refreshForm();
                $this->takeControl();
            }

            if (!$this->getPollingInterval()) {
                $this->poll($this->pollTimer);
            }
        }

        return $this;
    }

    /**
     * Use the minimal banner variant, which shows viewer avatars
     * in a compact single-line banner.
     */
    public function minimal(bool | Closure $fnc = true): static
    {
        $this->isMinimal = (bool) $this->evaluate($fnc);

        return $this;
    }

    /**
     * Set how many avatars the minimal variant shows before
     * collapsing the rest into a "+N" badge.
     */
    public function maxAvatars(int | Closure $fnc): static
    {
        $this->maxAvatars = max(1, (int) $this->evaluate($fnc));

        return $this;
    }

    /*
     *  Helper function to hide on create
     */

    public function hideOnCreate(): static
    {
        $this->hidden(fn ($record) => $record === null);

        return $this;
    }

    /**
     * Set the take control state
     */
    public function canTakeControl(bool | Closure $fnc = true): static
    {
        $this->canTakeControl = (bool) $this->evaluate($fnc);

        return $this;
    }

    /**
     * Handle the take control event from the button click.
     * Called via $wire.callSchemaComponentMethod from the frontend.
     */
    #[ExposedLivewireMethod]
    public function takeControl()
    {
        if (!isset($this->container)) {
            return;
        }

        // Set everyone but self to false
        $identifier = $this->getIdentifier();
        $curViewers = Gaze::getRawViewers($identifier);

        $currentUserId = Gaze::getCurrentUserId();
        foreach ($curViewers as $key => $viewer) {
            if ($viewer['id'] == $currentUserId) {
                $curViewers[$key]['has_control'] = true;
            } else {
                $curViewers[$key]['has_control'] = false;
            }
        }

        Gaze::putViewers($identifier, $curViewers, now()->addSeconds(max([5, $this->pollTimer * 2])));

        // Refresh the form to update the UI
        $this->refreshForm();
    }

    /**
     * Trigger a re-render when control state changes.
     * Called from the frontend via Alpine.js when control state changes.
     */
    #[ExposedLivewireMethod]
    public function refreshOnControlChange()
    {
        if (!isset($this->container)) {
            return;
        }

        $this->refreshForm();
    }

    public function getIdentifier()
    {
        if (!$this->identifier) {
            $record = $this->getRecord();
            if (!$record) {
                $this->identifier = (string) $this->getModel();
            } else {
                $this->identifier = Gaze::getIdentifier($record);
            }
        }

        return $this->identifier;
    }

    public function refreshForm()
    {
        $livewire = $this->getLivewire();

        if (method_exists($livewire, 'forceRender')) {
            $livewire->forceRender();
        }
    }

    /**
     * Refresh the list of viewers.
     *
     * If no custom identifier is set, it will use the model's identifier.
     * It retrieves the current viewers, removes expired viewers, and adds/re-adds the current user.
     *
     * @return void
     */
    public function refreshViewers()
    {
        if (! isset($this->container)) {
            return;
        }

        $identifier = $this->getIdentifier();
        $authGuard = Gaze::getAuthGuard();
        $currentUserId = Gaze::getCurrentUserId();

        $someoneHasLockState = false;
        $lockState = false;

        // Check over all current viewers
        $curViewers = Gaze::getRawViewers($identifier);
        foreach ($curViewers as $key => $viewer) {

            if (isset($viewer['guard']) && $authGuard !== $viewer['guard']) {
                unset($curViewers[$key]);

                continue;
            }

            // Remove expired viewers
            if (Carbon::parse($viewer['expires'])->isPast()) {
                unset($curViewers[$key]);

                continue;
            }

            // If current user, remove them so they can be re-added below.
            if ($viewer['id'] == $currentUserId) {
                // Preserve their active lock state
                $lockState = $viewer['has_control'];

                unset($curViewers[$key]);
            }

            if ($viewer['has_control']) {
                $someoneHasLockState = true;
            }
        }

        $user = auth()->guard($authGuard)->user();
        $displayName = 'Unknown';
        $avatarUrl = null;
        if ($user) {
            $displayName = ($user instanceof \Filament\Models\Contracts\HasName)
                ? $user->getFilamentName()
                : ($user->name ?? 'Unknown');

            $avatarUrl = $this->resolveAvatarUrl($user);
        }
        // Add/re-add the current user to the list
        $curViewers[] = [
            'id' => $currentUserId,
            'guard' => $authGuard,
            'name' => $displayName, // Possibly need to account for more?
            'avatar' => $avatarUrl,
            'expires' => now()->addSeconds(max([5, $this->pollTimer * 2])),
            'has_control' => $this->isLockable && ($lockState || (count($curViewers) === 0)),
        ];

        // If no one has lock state, give it to the first person.
        // Annoyingly the table isn't sorted so we can't just grab the first person.
        if ($this->isLockable && ! $someoneHasLockState) {
            foreach ($curViewers as $key => $viewer) {
                $curViewers[$key]['has_control'] = true;

                // Refresh the form is it's the current user being given control.
                if ($viewer['id'] == $currentUserId) {
                    $this->refreshForm();
                }

                break;
            }
        }

        $this->currentViewers = $curViewers;

        Gaze::putViewers($identifier, $curViewers, now()->addSeconds($this->pollTimer * 2));
    }

    /**
     * Resolve the user's Filament avatar URL. This respects the HasAvatar
     * contract and the panel's default avatar provider.
     */
    protected function resolveAvatarUrl($user): ?string
    {
        try {
            return Filament::getUserAvatarUrl($user);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Render the GazeBanner component.
     *
     * It refreshes the list of viewers, formats the viewer names, and returns the rendered view.
     */
    public function render(): \Illuminate\Contracts\View\View
    {
        $this->refreshViewers();

        $formattedViewers = '';
        $currentViewers = collect($this->currentViewers);
        $currentUserId = Gaze::getCurrentUserId();
        $filteredViewers = $currentViewers->filter(function ($viewer) use ($currentUserId) {
            return $viewer['id'] != $currentUserId;
        });

        $finalText = '';

        if ($filteredViewers->count() > 2) {
            $formattedViewers = $filteredViewers->first()['name'];
            $formattedViewers .= ', ';
            $formattedViewers .= $filteredViewers->skip(1)->first()['name'];

            $extras = $filteredViewers->count() - 2;

            $finalText = __($extras > 1 ? 'filament-gaze::gaze.banner_text_others' : 'filament-gaze::gaze.banner_text_other', [
                'viewers' => $formattedViewers,
                'count' => $extras,
            ]);

        } else {
            $formattedViewers = $filteredViewers->implode('name', ' & ');

            $finalText = __('filament-gaze::gaze.banner_text', [
                'viewers' => $formattedViewers,
            ]);
        }

        $lockUser = collect($this->currentViewers)->where('has_control', true)->first();
        $hasControl = isset($lockUser) && $lockUser['id'] == $currentUserId;

        if ($this->isLockable && isset($this->container)) {
            if($form = $this->getLivewire()->getSchema('form')){
                $form->disabled(! $hasControl);
            }
            if($childForm = $this->getLivewire()->getSchema('mountedTableActionForm')) {
                $childForm->disabled(!$hasControl);
            }
        }

        // Viewers cached before avatars were tracked have no 'avatar' key,
        // so the view falls back to initials for them.
        $avatarViewers = $filteredViewers->values()->map(fn (array $viewer) => [
            'name' => $viewer['name'],
            'avatar' => $viewer['avatar'] ?? null,
            'initials' => Str::of($viewer['name'])
                ->explode(' ')
                ->filter()
                ->take(2)
                ->map(fn ($part) => Str::upper(Str::substr($part, 0, 1)))
                ->implode(''),
            'has_control' => $viewer['has_control'] ?? false,
        ]);

        return view('filament-gaze::forms.components.gaze-banner', [
            'show' => $filteredViewers->count() >= 1,
            'currentViewers' => $this->currentViewers,
            'text' => $finalText,
            'pollTimer' => $this->pollTimer,
            'isLockable' => $this->isLockable,
            'controlUser' => $lockUser ?? false,
            'hasControl' => $hasControl,
            'canTakeControl' => $this->canTakeControl,
            'takeControlButton' => $this->takeControlButton,
            'key' => $this->getKey(),
            'isMinimal' => $this->isMinimal,
            'avatarViewers' => $avatarViewers->take($this->maxAvatars)->all(),
            'avatarOverflow' => max(0, $avatarViewers->count() - $this->maxAvatars),
            'overflowNames' => $avatarViewers->skip($this->maxAvatars)->pluck('name')->all(),
        ]);
    }
}
