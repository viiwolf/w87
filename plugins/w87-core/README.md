# W87 Core 0.4.0

The Wolf 1987 Command Center for WordPress. Theme-independent.

## For developers

### Register a module

```php
add_action( 'w87_core_register_modules', function ( $registry ) {
	$registry->register( new \W87\Core\Modules\CallbackModule( array(
		'id'          => 'lumi-library',
		'label'       => 'Lumi library',
		'capability'  => 'upload_files',
		'experiences' => array( 'studio' ),          // 'studio', 'client' or both.
		'area'        => 'main',                     // 'main' or 'side'.
		'priority'    => 60,
		'render'      => function ( $context ) {
			echo esc_html__( 'Hello from Lumi', 'w87-lumi' );
		},
	) ) );
} );
```

Or implement `W87\Core\Modules\Module` / extend `AbstractModule`. Output must be escaped. An exception inside a module shows "This section could not load" on that card only.

### Be detected as a W87 product

Add a header to the main plugin file or the theme's `style.css`:

```
W87 Product: lumi
```

### Read the site profile

```php
$profile = w87_core()->profile();
$on      = $profile->value( 'modules.lumi', false );
$navy    = w87_core()->tokens()->tokens()['colors']['navy'];
```

### Add an integration

```php
add_action( 'w87_core_register_integrations', function ( $registry ) {
	$registry->register( new My_Booking_Adapter() ); // implements \W87\Core\Integrations\Adapter
} );
```

`boot()` runs on `init` only when `is_available()` is true and the profile has not switched the id off.

### Queue background work

```php
add_filter( 'w87_core_job_handlers', function ( $handlers ) {
	$handlers['lumi-convert'] = function ( array $args ) {
		// Return true when done, false on failure, or new $args to continue later.
		return true;
	};
	return $handlers;
} );
w87_core()->jobs()->enqueue( 'lumi-convert', array( 'attachment' => 123 ) );
```

### Hooks

| Hook | Type | Purpose |
| --- | --- | --- |
| `w87_core_loaded` | action | Core has started |
| `w87_core_register_modules` | action | Register modules |
| `w87_core_studio_capability` | filter | Capability for Studio (default `manage_options`) |
| `w87_core_client_capability` | filter | Capability for Client (default `edit_posts`) |
| `w87_core_products` | filter | Product definitions |
| `w87_core_support_url` | filter | Support card link |
| `w87_core_register_integrations` | action | Register integration adapters |
| `w87_core_tokens` | filter | Design tokens (colors, font) |
| `w87_core_job_handlers` | filter | Background job handlers |
| `w87_core_profile_saved` | action | Profile was saved |

### Capabilities

`w87_view_command_center` and `w87_view_studio` are granted at runtime from the mapping above. Add them to a role explicitly to override.

### Styles

Depend on `w87-core-components` (which loads `w87-core-tokens`) to reuse the design system inside `.w87-core-app`.

### Tests

```
composer require --dev phpunit/phpunit:^9.6 brain/monkey:^2.6 wp-coding-standards/wpcs:^3.1 phpcompatibility/phpcompatibility-wp:^2.1
vendor/bin/phpunit
vendor/bin/phpcs
```

See `docs/regression-checklist.md` for the manual checks.

## Credits

Jost font: SIL Open Font Licence 1.1 (`assets/fonts/OFL.txt`). Icon shapes follow Lucide (ISC). W87 badge and skyline artwork: Wolf 1987.
