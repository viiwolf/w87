# W87 Kit 0.1.0

Shared building blocks for W87 products: a settings framework and the W87 Admin Design System. It is the "shared code" from the approved architecture, named Kit so it is never confused with W87 Core, the Command Center plugin.

**Kit is not a plugin and is never installed on its own.** Every product carries its own copy:
- The copy lives in `plugins/<product>/kit/`.
- The namespace is renamed (`W87\Kit` → `W87\Lumi\Kit`).
- The text domain is set to the product's own.

Two products can therefore ship different Kit versions on one site without touching each other, and no product needs another plugin to work.

## What it contains

| Part | File | What it does |
| --- | --- | --- |
| Settings store | `src/Settings.php` | One option, a typed schema (`bool`, `int`, `enum`, `color`, `ids`, `text` and custom cleaners), tab-scoped saving, per-tab reset, `replace_all()` for migrations, a request cache |
| Screen building blocks | `src/Admin/Ui.php` | Screen wrapper, hero header, tab navigation, form with Save and Reset, cards, switch rows, page pickers |
| Page search | `src/Admin/PageSearch.php` | Nonce-checked AJAX search behind the pickers |
| Assets | `src/Admin/Assets.php`, `assets/kit-admin.css`, `assets/kit-admin.js` | The design system: tokens, components, Light/Dark/Auto following W87 Core when active; ranges, reset confirmation, accessible page pickers |

## Using it in a product

```php
require_once __DIR__ . '/kit/kit.php';

$store = new \W87\Lumi\Kit\Settings(
	'w87_lumi_settings',
	array( 'zoom' => array( 'general', 'bool', 1 ) ),          // key => array( tab, type, default, extra )
	function () { return array( 'general' => __( 'General', 'w87-lumi' ) ); }
);
register_setting( 'w87_lumi', 'w87_lumi_settings', array( 'sanitize_callback' => array( $store, 'sanitize' ) ) );

$ui = new \W87\Lumi\Kit\Admin\Ui( $store, 'lumi-' );
\W87\Lumi\Kit\Admin\Assets::enqueue( 'w87-lumi', W87_LUMI_VERSION );   // on the product's own screen only
```

W87 Lumi 1.1.3 is the first product built on Kit. See `plugins/w87-lumi/includes/admin/class-w87-lumi-admin.php`.

## Changing Kit

1. Edit `packages/w87-kit`, bump `VERSION` in `kit.php` and add a CHANGELOG entry.
2. Run `composer kit` to refresh every product's copy (`tools/kit-products.txt` lists them).
3. Bump each product that takes the new copy.

CI runs `composer kit-check` and fails when a copy differs from the source. A product copy is never edited by hand.

## Checks

```
composer test-kit    # unit tests (settings store)
composer cs-kit      # WordPress Coding Standards
composer kit-check   # product copies match the source
```

## Rules

- **Backwards compatible within a minor version.** A product built on Kit 0.1 keeps working with any 0.1.x copy.
- **No globals.**
  - PHP lives in the namespace.
  - Script and style handles take the product's prefix.
  - The script reads its settings from the screen's `data-w87-kit` attribute.
- **Assets load only on the product's own screens.**
- **No dependency on W87 Core.** When Core is active, its Light/Dark/Auto body class is followed.
