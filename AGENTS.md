# Contributor instructions

- Follow the [AxolotlBucketLabs development skill](https://github.com/AxolotlBucketLabs/axolotl-bucket-labs/blob/main/SKILL.md) and its [writing style](https://github.com/AxolotlBucketLabs/axolotl-bucket-labs/blob/main/references/writing-style.md) for Axolotl-PM and PHP work.
- Target unmodified official Axolotl-MP and the public Customies API pinned by the quality workflow.
- Keep PHP 8.4 and 8.5 support, PHPStan at `level: max`, and tests enabled without baselines or defect suppressions.
- Run `composer run check`, build with AxolotlBucketLabs/DevTools, and load the PHAR through Axolotl-MP before committing.
- Preserve upstream authorship, the GPL license, and resource-pack asset attribution.
- Keep public docs concise and focused on installation, behavior, and actual limitations. Record verification evidence in maintenance notes.
- Use focused Conventional Commits. Push only to repositories authorized by the task.
