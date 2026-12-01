# Filament Gaze

👀 See who's viewing a resource in Filament PHP 🔭

![Marketing Banner](https://raw.githubusercontent.com/discoverydesign/filament-gaze/main/media/1.jpg)

![Packagist Version](https://img.shields.io/packagist/v/discoverydesign/filament-gaze.svg)
![Total Downloads](https://img.shields.io/packagist/dt/discoverydesign/filament-gaze.svg)

**Now supporting FilamentPHP 4 & FilamentPHP 5**

## Demo

[![Gaze Demo Video](https://github.com/user-attachments/assets/6839eaa7-25e5-4b4a-8272-44e24123a270)](https://www.loom.com/share/eb45fbb9088145888c066bb2d2303457?sid=64fdd7d4-0e53-4a01-a417-d73d1acf2439)

This package allows you to display when other users are viewing the same resource in Filament PHP.

https://packagist.org/packages/discoverydesign/filament-gaze

```
composer require discoverydesign/filament-gaze
```

## Features
- Ability to see who else is currently viewing a resource.
- Ability to lock a resource to only 1 editor at a time.
- Ability to conditionally allow users to take control of a locked resource.

## How to use
1. Install the package using `composer require discoverydesign/filament-gaze`
2. Add `\DiscoveryDesign\FilamentGaze\FilamentGazePlugin::make()` to your Filament Panel provider. 
```
$panel->plugins([
    \DiscoveryDesign\FilamentGaze\FilamentGazePlugin::make()
])
```
3. Publish the assets with `php artisan filament:assets`.
4. Import the package inside your Filament Resource with `use DiscoveryDesign\FilamentGaze\Forms\Components\GazeBanner`.
5. Add the `GazeBanner` form component to your form with `GazeBanner::make()`.
6. (Optionally) add the `GazeColumn` table column to your table with `GazeColumn::make()`.
7. If required, publish the translation files with `php artisan vendor:publish --tag=filament-gaze-translations`.

## Gaze Banner Examples

### Basic Example

```php
<?php

namespace App\Filament\Resources;

use DiscoveryDesign\FilamentGaze\Forms\Components\GazeBanner;
// ...

class OrderResource extends Resource
{
    // ...

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                GazeBanner::make('gaze_banner'), // Must be unique to each banner. If you have 2 or more banners in 1 schema, you must pass unique identifiers to them.
                    
                // ...
            ]);
    }
    
    // ...
}
```

### Poll Timer Example
```php
GazeBanner::make()
    ->pollTimer(10),
```

### Identifier Example
```php
GazeBanner::make()
    ->identifier('any-order'),
```

### Lock Example
```php
GazeBanner::make()
    ->lock()
```

### Lock With Control Example
```php
GazeBanner::make('gaze_banner')
    ->lock()
    ->canTakeControl(fn() => auth()->user()->isAdmin())
```

### Minimal Example
A compact banner that shows only the other viewers' avatars, with their names in tooltips.
```php
GazeBanner::make()
    ->minimal()
    ->maxAvatars(5), // Optional, defaults to 4
```

### Hiding Gaze Banner on Create Form Example
```php
GazeBanner::make('gaze_banner')
    ->hidden(fn (?Order $record) => $record === null),
```
There is also a helper function
```php
GazeBanner::make('gaze_banner')
    ->hideOnCreate(),
```

## Gaze Table Column Examples

### Basic Example

```php
<?php

namespace App\Filament\Resources\Orders\Tables;

use DiscoveryDesign\FilamentGaze\Tables\Columns\GazeColumn;
// ...

class OrderTable extends Resource
{
    // ...

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                GazeColumn::make(),

                // ...
            ]);
    }
    
    // ...
}
```

### Identifier Example
```php
GazeColumn::make()
    ->identifier('any-order'),
```

### Avatars Example
Show the avatars of the people viewing each record, in the same style as the minimal banner, instead of a count.
```php
GazeColumn::make()
    ->avatars()
    ->maxAvatars(3), // Optional, defaults to 4
```
Tables don't refresh on their own, so add `->poll('15s')` to your table if you want the avatars to update live.

## Gaze Helper

There is a helper that can be used to get/set Gaze state.


### Available Methods
```php
DiscoveryDesign\FilamentGaze\Gaze::isOpened($record, $excludeCurrentUser = true)
```
```php
DiscoveryDesign\FilamentGaze\Gaze::getViewerCount($record, $excludeCurrentUser = true)
```
```php
DiscoveryDesign\FilamentGaze\Gaze::isLockedByOther($record)
```
```php
DiscoveryDesign\FilamentGaze\Gaze::getViewers($record, $excludeCurrentUser = true)
```
```php
DiscoveryDesign\FilamentGaze\Gaze::getIdentifier($record)
```

``$record`` can also be a ``string`` when a custom identifier is being used in the banner.

```php
Gaze::getViewerCount($order);      // uses the default identifier for the model
Gaze::getViewerCount('any-order'); // matches GazeBanner::make()->identifier('any-order')
```

## Docs

### `->pollTimer($timeInSecs)`

#### Description
`polltimer` can be used to set how often the browser should inform Filament that the user is still viewing the page, along with getting an updated list of other users also viewing. It is advised not to put this value too short, as it can cause rate limiting issues. But also not to have this value too long, as it will result in a delayed update of new users viewing the page.

#### Arguments
`timeInSeconds` - (int) The amount of time in seconds between each poll. Default is 30 seconds.

### `->identifier($fnc)`

#### Description
`identifier` is used as a unique identifier for this gaze banner (or gaze column). Any other gaze banners with the same identifier will share the same list of active users. This can be useful if you want 2 or more difference resources to share the same list of active viewing users.

#### Arguments
`fnc` - (optional, closure | string) The name of the identifier. Default is the resource's model class combines with model Id.

### `->lock($fnc)`

#### Description
`lock` can be used to lock the resource for anyone but the current person editing the form. This can be useful if you want to prevent multiple people from editing the same resource at the same time. The designated controller is the first person to access the resource, or the person who has taken control of the resource. If you enable this after recently accessing a resource, you may need to run `php artisan cache:clear` as it is possible that the current cached viewers don't have a marked controller (This is only an issue for development).

#### Arguments
`fnc` - (optional, closure | bool) If the resource is lockable or not.

### `->minimal($fnc)`

#### Description
`minimal` switches the banner to a compact style that shows only the other viewers' Filament avatars, with each name shown in a tooltip on hover. Avatars come from `Filament::getUserAvatarUrl()`, which respects the `HasAvatar` contract and your panel's default avatar provider. Locking and taking control work the same way: the viewer who has control gets a highlighted avatar, and a lock icon shows who has control in its tooltip.

#### Arguments
`fnc` - (optional, closure | bool) Whether to use the minimal banner style. Default is `true`.

### `->maxAvatars($fnc)`

#### Description
`maxAvatars` sets how many avatars the minimal banner shows before collapsing the rest into a `+N` badge.

#### Arguments
`fnc` - (closure | int) The maximum number of avatars to show. Default is 4.

### `->canTakeControl($fnc)`

#### Description
`canTakeControl` can be used to allow the user to take control of the resource if it is locked by someone else. This can be useful if you want to allow the user to take control of the resource.

#### Arguments
`fnc` - (optional, closure | bool) If the user can take control of the resource. Default is true. If a closure is passed, it should return a bool.

### `->hideOnCreate()`

#### Description
`hideOnCreate` is a helper function that can be used to hide the banner on create forms.

## Customization

### Change icons

To [customize the icons](https://filamentphp.com/docs/3.x/support/icons#replacing-the-default-icons) in the banner, you may use the following aliases:

- `filament-gaze::banner.locked` for the lock icon
- `filament-gaze::banner.view` for the eye icon

## Author

🚀 [Discovery Design](https://discoverydesign.co.uk)
