# Contributor instructions

- Follow the [AxolotlBucketLabs development skill](https://github.com/AxolotlBucketLabs/axolotl-bucket-labs/blob/main/SKILL.md) and its [writing style](https://github.com/AxolotlBucketLabs/axolotl-bucket-labs/blob/main/references/writing-style.md) for Axolotl-PM and PHP work.
- Target unmodified official Axolotl-MP and the public Customies API pinned by the quality workflow.
- Target PHP 8.4 and PHPStan at `level: max` with no baselines or defect suppressions. Keep tests optional and focused on nontrivial plugin-owned behavior or demonstrated regressions. Do not test Customies APIs or static content declarations.
- Keep mandatory CI focused on PHP 8.4, PHPStan at maximum level, and the DevTools PHAR build. Run optional tests only when changing the behavior they cover.
- Preserve upstream authorship, the GPL license, and resource-pack asset attribution.
- Keep public docs concise and focused on installation, behavior, and actual limitations. Record verification evidence in maintenance notes.
- Store resource packs in `resources/<plugin name>/` and let ResourcePackManager compile and register them. Keep `tools/` only for required analysis bootstraps or dependency preparation.
- Use focused Conventional Commits. Push only to repositories authorized by the task.
