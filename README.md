<!-- PROJECT BADGES -->
<div align="center">

![Version][version-badge]
[![Downloads][release-badge]][releases-url]
[![Stars][stars-badge]][stars-url]
[![License][license-badge]][license-url]

</div>


<!-- PROJECT LOGO -->
<br />
<div align="center">
  <img src="https://raw.githubusercontent.com/presentkim-pm/AfkMine/main/assets/icon.png" alt="Logo" width="80" height="80">
  <h3>AFKMine</h3>
  <p align="center">
    Immersive AFK mining with a cinematic camera experience.

[Korean README](README_KOR.md) · [Report a bug][issues-url] · [Request a feature][issues-url]

  </p>
</div>


<!-- ABOUT THE PROJECT -->

## About The Project

This plugin is a PoC made to test the CameraAPI plugin and the presentkim Composer libraries.

:heavy_check_mark: Create AFK mines in-game  
:heavy_check_mark: Watch a dummy miner mining ores via a cinematic camera path  
:heavy_check_mark: Receive real drops as rewards over time  
:heavy_check_mark: Supports multilingual messages and localized default config via `libmultilingual`  
:heavy_check_mark: Restores original blocks when deleting a mine  
:heavy_check_mark: Command autocompletion with mine names via `libcommand`  
:heavy_check_mark: Boss bar with the ore left in the mine while you AFK  
:heavy_check_mark: Creation mode shows the current step as a title  

##

-----

#### Requirements

- [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) **5.51** or higher (`plugin.yml` `api: [5.51.0]`),
  which uses BedrockProtocol 64 (Bedrock `1.26.60`)
- PHP **8.4** or higher
- The version for the original [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP) 5.x is kept on the
  [`legacy/pmmp-5.44`](https://github.com/presentkim-pm/AfkMine/tree/legacy/pmmp-5.44) branch

##

-----

#### Dependencies

- **CameraAPI** (plugin dependency)
- Composer libraries used by this plugin (bundled into the released phar, nothing to install):
  - `presentkim/session-utils`
  - `presentkim/selection-visualize-utils`
  - `presentkim/play-sound-utils`
  - `presentkim/libmultilingual`
  - `presentkim/closure-form-utils`
  - `presentkim/libasynform` (with `sof3/await-generator`, for the save form)
  - `presentkim/libcommand`

##

-----

#### Commands & Permissions

- `/afkmineadmin` (permission: `afkmine.command.admin`, default: OP)
  - `create` : enter mine creation mode
  - `list` : list registered mines
  - `delete <name>` : delete a mine by name (restores original blocks for its ore spots). Players confirm in a red confirm form first, the console deletes directly
  - `help` : list the subcommands you can use
- Mine names are autocompleted by the client (dynamic enum `afkmine.mine`); command names, aliases and default permissions can be changed in `command.yml`
- Command descriptions and messages follow the player's language; `feedback-sound` in `config.yml` turns the confirm/error sounds off for the whole server, and each player can turn them down with `/feedbacksound [on|off|volume <0~1>]`
- `/afkmine` (permission: `afkmine.command.user`, default: true)
  - join/leave an available AFK mine session

##

-----

#### Usage

##### Create a mine (`/afkmineadmin create`)


https://github.com/user-attachments/assets/a9c53a70-d87a-40ec-95f9-35a549908171


1. Your inventory will be replaced with creation tools.
2. Touch blocks / use items to set positions:
   - Ore spot tools (slot 1–3): add/remove ore spots by preset (Stone/Nether/Deepslate)
   - Dummy spawn position
   - Camera position (look-at) (can be added multiple times)
   - Player hide position
   - Save and exit
3. The title shows the current step (1/5 ore spots, 2 spawn, 3 hide, 4 camera, 5 save) and a confirm sound plays
   when you move on to the next step.
4. In the save form, set:
   - mine name
   - ore regen interval (ticks)

##### Join AFK mining (`/afkmine`)


https://github.com/user-attachments/assets/45000b04-ac09-4758-82d7-6aa991598f5a


- Start/stop an AFK session in an available mine.
- Rewards are settled every `reward-interval` seconds.
- A boss bar shows the ore left in the mine and the time until the next ore grows back. Ores grow back one by one
  (one every regen interval of the mine), so the mine is never refilled all at once. Set `progress-bar: false` in
  `config.yml` to hide the bar.
- Moving asks for confirmation to leave with a form. The first time a player uses AFK mining or the creation mode,
  a one-time hint is shown on the action bar.
- The creation steps (1/5 to 5/5), a saved mine and a deleted mine are shown as a toast in the top right corner of the screen
  ([toast-utils](https://github.com/presentkim-pm/toast-utils) `1.0`) instead of the title and the chat message. A toast needs the
  toast pack, which a server that requires its resource packs (`force_resources: true`) sends to everyone; otherwise it is the action
  bar. Set `toast: false` in `config.yml` to keep the title and the chat messages. Errors and usage stay in the chat.

##

-----

## Ore presets

Default presets are registered in `OrePresetRegistry`:

- IDs: `stone`, `nether`, `deepslate`
- Names are localized via libmultilingual keys:
  - `afkmine.orePreset.stone`
  - `afkmine.orePreset.nether`
  - `afkmine.orePreset.deepslate`

You can override presets by registering a new `OrePreset` with the same ID.

##

-----

## Multilingual support

### Messages

- Resource locale files:
  - `resources/locale/eng.ini` (required)
  - `resources/locale/kor.ini`
- Server owners can edit messages in:
  - `plugin_data/AFKMine/locale/*.ini`

### Localized default config

- Resource configs:
  - `resources/config/eng.yml` (required)
  - `resources/config/kor.yml`
- On first run (or if `plugin_data/AFKMine/config.yml` is missing), the plugin saves the server-language matching
  config to:
  - `plugin_data/AFKMine/config.yml`

##

-----

## World restore on mine delete

When you mark blocks as ore spots during creation, AFKMine stores the original block state IDs.
When the mine is deleted (`/afkmineadmin delete <name>`), it restores those blocks so the world
returns to its previous state instead of leaving regenerated ores/base blocks behind.

##

-----

## Installation

1) Install the [CameraAPI](https://github.com/presentkim-pm/CameraAPI) `2.0` plugin
2) Download `AFKMine.phar` from [GitHub Releases][releases-url]
3) Move the downloaded `.phar` file to the server's **/plugins/** folder
4) Restart the server

For development, `composer install` then `composer test` runs the PHPUnit tests.

##

-----

## License

LGPL-3.0-or-later. See the repository [license file][license-url] for more information.

##

-----

[version-badge]: https://img.shields.io/github/v/release/presentkim-pm/AfkMine?display_name=tag&style=for-the-badge&label=VERSION
[stars-badge]: https://img.shields.io/github/stars/presentkim-pm/AfkMine.svg?style=for-the-badge
[license-badge]: https://img.shields.io/github/license/presentkim-pm/AfkMine.svg?style=for-the-badge

[release-badge]: https://img.shields.io/github/downloads/presentkim-pm/AfkMine/total?style=for-the-badge&label=GITHUB%20

[stars-url]: https://github.com/presentkim-pm/AfkMine/stargazers
[releases-url]: https://github.com/presentkim-pm/AfkMine/releases
[issues-url]: https://github.com/presentkim-pm/AfkMine/issues
[license-url]: https://github.com/presentkim-pm/AfkMine/blob/main/LICENSE

