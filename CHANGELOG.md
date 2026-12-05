# Changelog

## 2.0.0 (2026-12-05)

### ⚠️ Breaking changes
- Requires [CameraAPI](https://github.com/presentkim-pm/CameraAPI) `3.0` (`presentkim/cameraapi` `^3.0`). The camera, fade and target
  steps are CameraAPI commands, and the init and loop camera timelines are joined with `include()` and `then()`.

### 🐛 Fixes
- The plugin enables on PocketMine-MP 5.51.3: `plugin.yml` no longer nests the sub command permissions under `children`
  (they are added to `afkmine.command.admin` when the command is made).
- A phar built without the toast pack of toast-utils still enables, with a warning, and shows the toasts on the action
  bar.
- The phar includes the toast resource pack of toast-utils again (fixed in the plugin builder), so the toasts are shown
  as toasts instead of falling back to the action bar.

## 1.3.0 (2026-12-02)

### ✨ Features
- The creation steps (1/5 to 5/5), a saved mine and a deleted mine are shown as a toast in the top right corner of the screen
  with [toast-utils](https://github.com/presentkim-pm/toast-utils) 1.0, instead of the title and the chat message. The step toast
  replaces the step title, so the two do not hide each other. A server that does not require the toast pack shows it on the
  action bar. Errors, usage and the console output stay in the chat.
- `toast` in `config.yml` (default `true`): `false` keeps the title and the chat messages as before.

## 1.2.0 (2026-12-02)

### ✨ Features
- Players can turn the feedback sounds off or down with `/feedbacksound` (registered by `play-sound-utils` `4.2`).
- A boss bar shows the ore left in the mine and the time until the next ore grows back while a player is AFK mining.
  Turn it off with the new `progress-bar` config key (default `true`).
- The creation mode shows the current step (1/5 to 5/5) as a title and plays the confirm sound when it moves forward.
- A one-time action bar hint is shown the first time a player uses AFK mining or the creation mode (`FirstUseHints`).
- `/afkmineadmin help` lists the subcommands, and the subcommand descriptions are translated (`libcommand` `3.2`).

### 🔄 Changes
- The delete confirmation and the exit confirmation use `BaseConfirmForm` from
  [closure-form-utils](https://github.com/presentkim-pm/closure-form-utils): the delete form is dangerous (red button),
  plays the warn sound when it opens and the dispose sound when it is confirmed. `libasynform` is still used by the save form.
- The mine parameter of `delete` has a display name, and a wrong argument is pointed out in the usage message.
- Config values are read with [presentkim/config-reader](https://github.com/presentkim-pm/config-reader): invalid values now log a warning with the full key and fall back to the default (including `feedback-sound`)
- Requires `presentkim/libcommand` `^3.2`, `play-sound-utils` `^4.2` and `closure-form-utils` `^2.1`.

## 1.1.0 (2026-12-01)

### ✨ Features
- `/afkmineadmin` (`ama`) and `/afkmine` are built with [libcommand](https://github.com/presentkim-pm/libcommand) `3.1`:
  `create`, `list` and `delete <name>` are subcommands, and the clients autocomplete them. The mine names are a dynamic
  enum (`afkmine.mine`) that is updated when a mine is created, deleted or loaded.
- Command descriptions, usage and error messages are translated per player with libmultilingual
  (`commands.<label>.description`, `commands.generic.*`).
- `command.yml` in the data folder to change the names, aliases and default permissions of the commands.
- `/afkmineadmin delete` asks the player for confirmation with a form (the console deletes directly).
- Confirm / error feedback sounds for the commands (`FeedbackSounds`), switched by the new `feedback-sound` config key.

### 🔄 Changes
- `/afkmineadmin list` and `delete` can be run from the console.
- Names and permissions are unchanged (`afkmine.command.admin`, `afkmine.command.user`); the permissions of the
  subcommands (`afkmine.command.admin.create|list|delete`) are children of the admin permission.
- Requires `presentkim/libcommand` `^3.1`, `libmultilingual` `^2.1` and `play-sound-utils` `^4.1`.
- Removed the hand-written command parsing and the unused `afkmine.cmd.onlyPlayer`, `afkmine.cmd.admin.usage.main` and
  `afkmine.cmd.admin.delete.usage` messages.

### 🐛 Fixes
- Korean messages use the `{%0:을/를}` particle syntax instead of the fixed `을(를)`.

## 1.0.0 (2026-11-27)

The Poggit plugin version for the original [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP) 5.x is kept on the
[`legacy/pmmp-5.44`](https://github.com/presentkim-pm/AfkMine/tree/legacy/pmmp-5.44) branch.

### ⚠️ Breaking changes
- Targets [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) `5.51` (BedrockProtocol 64,
  Bedrock `1.26.60`) and **PHP 8.4+**.
- Requires the [CameraAPI](https://github.com/presentkim-pm/CameraAPI) `2.0` plugin.
- Distributed as a phar from GitHub Releases instead of Poggit. The libraries (`session-utils` 2.0,
  `selection-visualize-utils` 2.0, `play-sound-utils` 4.0, `libmultilingual` 2.0) are installed with Composer and
  bundled into the phar.
- The `player-state-backup` virion is no longer used (it is not published as a Composer package): the creation mode
  backs up and restores the operator's inventory by itself.
- Sources moved from `src/kim/present/afkmine/` to `src/` (`src-namespace-prefix` in `plugin.yml`); class names are unchanged.

### 🔄 Changes
- Sessions are closed by `session-utils` when the plugin is disabled, so `onDisable()` was removed.
- The miner's equipment packet uses the player's own network session `TypeConverter`.
- `composer.json` and PHPUnit tests (mine data, ore presets, config, utilities, class loading) added.

### 🐛 Fixes
- A mine whose first camera point had been removed during creation was saved with a gap in the camera points and failed
  to start (`cameraPoints[0]` did not exist). Camera points are now saved and loaded as a gap-free list.
- A `regenInterval` of `0` in `mines.json` crashed the mine tick with a division by zero; it is now at least `1`.
- The random camera offset of the loop timeline was computed once when the timeline was built; it is now re-rolled each
  time a camera point is played and follows the miner's current position.
- With exactly two camera points the loop played every point twice per cycle.
