# Installation

## Requirements

- PHP **8.3+**
- NativePHP Mobile **4.5+**
- NativePHP EDGE UI
- iOS + SwiftUI or Android + Jetpack Compose generated app
- Unique stable IDs for reorderable rows
- A full native rebuild after installing/updating renderer code

This plugin ships native renderers. It does not need JavaScript, npm, Livewire, Inertia, or a WebView. Web-view-only usage is intentionally unsupported.

## 1. Add Composer repository (GitHub / pre-Packagist)

The GitHub repo is:

```text
https://github.com/DanielMabadeje/nativephp-mobile-reorderable
```

### Published Packagist package

```bash
composer require danielmabadeje/nativephp-mobile-reorderable
```

### Install directly from GitHub

Add to app `composer.json`:

```json
{
  "repositories": [
    {
      "type": "vcs",
      "url": "https://github.com/DanielMabadeje/nativephp-mobile-reorderable.git"
    }
  ]
}
```

Then:

```bash
composer require danielmabadeje/nativephp-mobile-reorderable
```

### Local development path repository

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "../nativephp-mobile-reorderable",
      "options": { "symlink": true }
    }
  ]
}
```

```bash
composer require danielmabadeje/nativephp-mobile-reorderable:@dev
```

A path repo named `nativephp-mobile-reorderable` can point to the checkout; the Composer `name` inside the package is `danielmabadeje/nativephp-mobile-reorderable`.

## 2. Register with NativePHP

```bash
php artisan native:plugin:register danielmabadeje/nativephp-mobile-reorderable
```

This adds `ReorderableServiceProvider::class` to the app's NativePHP provider registration. NativePHP components, Blade tags, renderer source, and `@reorder` event registration are discovered from `nativephp.json`.

Laravel package discovery alone is not enough for NativePHP native renderer registration; run `native:plugin:register`.

## 3. Rebuild generated native apps

```bash
php artisan native:run ios
# or
php artisan native:run android
```

For release/test builds use `native:package` or `native:build` according to app workflow.

After first install, plugin manifest changes, renderer changes, or changing package version, regenerate/rebuild native sources. For local development:

```bash
php artisan native:install --force
php artisan native:run ios   # or android
```

NativePHP PHP-only changes can often hot reload, but Kotlin/Swift renderer changes require rebuilding. PHP components are symlinked in a `path` repo, but generated native source still needs regeneration after renderer edits.

## 4. Validate

```bash
php artisan native:plugin:validate /path/to/nativephp-mobile-reorderable
# or, when installed
php artisan native:plugin:validate
```

A pure UI plugin can report **“No bridge_functions defined in manifest.”** That warning is harmless here; this package exposes EDGE components, not a native bridge API. Component `element_events` are separate from Laravel `events`. Confirm:

```php
use Native\Mobile\Edge\ElementRegistry;

ElementRegistry::has('reorder_list');   // true
ElementRegistry::has('reorder_item');   // true
ElementRegistry::has('reorder_handle'); // true
```

## 5. Minimal verification component

```blade
<native:reorder-list @reorder="reorder" handle-only="true">
    @foreach ($items as $item)
        <native:reorder-item item-key="{{ $item['_id'] }}" key="{{ $item['_id'] }}">
            <native:reorder-handle />
            <native:text>{{ $item['name'] }}</native:text>
        </native:reorder-item>
    @endforeach
</native:reorder-list>
```

```php
use DanielMabadeje\NativephpMobileReorderable\ReorderEvent;

public function reorder(string $payload): void
{
    // Log only during development; confirm `keys` contains complete ordered IDs.
    $event = ReorderEvent::fromPayload($payload);
    // dd($event->keys);
}
```

Use stable `_id`, `id`, UUID, or model key values—not array offsets. See [usage.md](usage.md).
