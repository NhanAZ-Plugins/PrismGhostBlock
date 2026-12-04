# PrismGhostBlock

PrismGhostBlock registers two custom blocks through the public AxolotlBucketLabs Customies API.

## Requirements

- Official Axolotl-MP with its supported block runtime and network packet APIs.
- Customies with the `BlockRegistry` API.
- A Bedrock client that accepts the bundled resource pack.

## Build and install

Build the plugin with [DevTools](https://github.com/AxolotlBucketLabs/DevTools) and the current ResourcePackManager 2.1.0 development revision. Install `build/PrismGhostBlock.phar` and a compatible Customies plugin in the server's `plugins/` directory, then restart the server.

The plugin loads during `STARTUP` so it registers block types before Axolotl-MP closes custom content registration. ResourcePackManager compiles and adds the source pack in `resources/PrismGhostBlock/` to the server resource pack stack. The server's current pack requirement is preserved. Without the pack, the block textures and display names are unavailable.

## Blocks

| Identifier | Behavior |
| --- | --- |
| `prism:ghost_block` | Uses the first adjacent non-air block as its client-side appearance. A chain of ghost blocks can display a nearby block. |
| `prism:invisible_block` | Has a full server-side collision box and a transparent client texture. |

Both blocks appear in the construction category. Place them from the creative inventory.

The ghost appearance is sent through Bedrock's secondary block layer. PrismGhostBlock tracks only positions where it has sent an overlay, then clears those overlays when the server replaces a ghost block. The effect depends on client rendering behavior and may vary by Bedrock version.

## Development

Place the plugin folder in the server's `plugins/` directory with DevTools installed as a PHAR. Run `/devtools doctor PrismGhostBlock` and `/devtools build PrismGhostBlock` from the server console or as an operator. Build artifacts are written to `build/`.

Install Composer dependencies, then run the repository checks and maximum-level PHPStan analysis:

```sh
export CUSTOMIES_ROOT=/path/to/Customies
export AXOLOTL_POCKETMINE_ROOT=/path/to/Axolotl-MP
git clone https://github.com/AxolotlBucketLabs/ResourcePackManager virions/ResourcePackManager
git -C virions/ResourcePackManager checkout f26958a56e81b08f317187e85f175f278f1fdbd2
composer run check
```

Local PHPStan analysis uses source checkouts. Set `CUSTOMIES_ROOT` and `AXOLOTL_POCKETMINE_ROOT` to compatible public Customies and official Axolotl-MP checkouts. GitHub Actions pins both dependencies to public commit SHAs in [the quality workflow](.github/workflows/build.yml).

GitHub Actions runs the PHP 8.4 checks, builds the plugin with DevTools, and loads the PHAR through the pinned official Axolotl-MP revision.

## License

GPL-3.0-or-later. See [LICENSE](LICENSE) and [asset attribution](ASSET_ATTRIBUTION.md).
