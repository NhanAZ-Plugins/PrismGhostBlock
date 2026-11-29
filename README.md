# PrismGhostBlock

PrismGhostBlock registers two custom blocks through the public AxolotlBucketLabs Customies API.

## Requirements

- Axolotl-MP with the dynamic custom content registry API.
- Customies with the `BlockRegistry` API.
- A Bedrock client that accepts the bundled resource pack.

## Build and install

Build the plugin with [DevTools](https://github.com/AxolotlBucketLabs/DevTools). Install `build/PrismGhostBlock.phar` and a compatible Customies plugin in the server's `plugins/` directory, then restart the server.

The plugin loads during `STARTUP` so it registers block types before Axolotl-MP closes custom content registration. It adds `resources/pack.zip` to the server resource pack stack. The server does not require clients to accept the pack. Without it, the block textures and display names are unavailable.

## Blocks

| Identifier | Behavior |
| --- | --- |
| `prism:ghost_block` | Uses the first adjacent non-air block as its client-side appearance. A chain of ghost blocks can display a nearby block. |
| `prism:invisible_block` | Has a full server-side collision box and a transparent client texture. |

Both blocks appear in the construction category. Place them from the creative inventory.

The ghost appearance is sent through Bedrock's secondary block layer. PrismGhostBlock tracks only positions where it has sent an overlay, then clears those overlays when the server replaces a ghost block. The effect depends on client rendering behavior and may vary by Bedrock version.

## Development

Place the plugin folder in the server's `plugins/` directory with DevTools installed as a PHAR. Run `/devtools doctor PrismGhostBlock` and `/devtools build PrismGhostBlock` from the server console or as an operator. Build artifacts are written to `build/`.

For unit and integration tests and maximum-level PHPStan analysis, use Customies and Axolotl-MP source checkouts with Composer dependencies installed:

```sh
export CUSTOMIES_ROOT=/path/to/Customies
export AXOLOTL_POCKETMINE_ROOT=/path/to/Axolotl-MP
php tests/run.php
php tests/integration/run.php
php "$CUSTOMIES_ROOT/vendor/phpstan/phpstan/phpstan.phar" analyse --configuration=phpstan.neon.dist --no-progress
```

The GitHub Actions integration matrix requires repository variables `CUSTOMIES_API_REF` and `AXOLOTL_PM_ANALYSIS_REF`, each set to a publicly fetchable 40-character commit SHA. The job fails if either variable is missing or invalid.

## License

GPL-3.0-or-later. See [LICENSE](LICENSE).
