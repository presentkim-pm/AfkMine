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
    시네마틱 카메라 연출과 함께 즐기는 AFK 광산 플러그인.

[English README](README.md) · [버그 제보][issues-url] · [기능 요청][issues-url]

  </p>
</div>


<!-- ABOUT THE PROJECT -->

## About The Project

이 플러그인은 CameraAPI 플러그인 및 presentkim Composer 라이브러리들의 테스트를 위해 만들어진 PoC 플러그인입니다.

:heavy_check_mark: 인게임에서 자동 광산 생성  
:heavy_check_mark: 카메라 경로를 통해 더미 광부의 채굴을 시네마틱하게 감상  
:heavy_check_mark: 실제 드롭 기반 보상 정산  
:heavy_check_mark: `libmultilingual`로 다국어 메시지 및 다국어 기본 config 지원  
:heavy_check_mark: 광산 삭제 시 광물 포인트 원본 블럭 복구  
:heavy_check_mark: `libcommand`로 광산 이름까지 클라이언트 자동완성  
:heavy_check_mark: 잠수 중 광산에 남은 광물을 보스바로 표시  
:heavy_check_mark: 생성 모드에서 현재 단계를 제목으로 안내

##

-----

#### 요구사항

- [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) **5.51** 이상 (`plugin.yml` `api: [5.51.0]`),
  BedrockProtocol 64 (Bedrock `1.26.60`) 사용
- PHP **8.4** 이상
- 기존 [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP) 5.x용 버전은
  [`legacy/pmmp-5.44`](https://github.com/presentkim-pm/AfkMine/tree/legacy/pmmp-5.44) 브랜치에 보관되어 있습니다

##

-----

#### 의존성

- **CameraAPI** (플러그인 의존성)
- 이 플러그인이 사용하는 Composer 라이브러리 (릴리스 phar에 포함되므로 따로 설치할 필요 없음):
  - `presentkim/session-utils`
  - `presentkim/selection-visualize-utils`
  - `presentkim/play-sound-utils`
  - `presentkim/libmultilingual`
  - `presentkim/closure-form-utils`
  - `presentkim/libasynform` (`sof3/await-generator` 포함, 저장 폼에 사용)
  - `presentkim/libcommand`

##

-----

#### 명령어 및 권한

- `/afkmineadmin` (permission: `afkmine.command.admin`, 기본 OP)
  - `create` : 광산 생성 모드 진입
  - `list` : 등록된 광산 목록 확인
  - `delete <name>` : 해당 이름의 광산 삭제 (광물 포인트 원본 블럭 복구 포함). 플레이어는 빨간 확인 창에서 한 번 더 확인하고, 콘솔은 바로 삭제합니다
  - `help` : 쓸 수 있는 하위 명령어 목록
- 광산 이름은 클라이언트에서 자동완성됩니다 (동적 enum `afkmine.mine`). 명령어 이름, 별칭, 기본 권한은 `command.yml`에서 바꿀 수 있습니다
- 명령어 설명과 메시지는 플레이어의 언어를 따르며, `config.yml`의 `feedback-sound`로 서버 전체의 확인음/오류음을 끌 수 있고, 플레이어는 `/feedbacksound [on|off|volume <0~1>]`로 직접 끄거나 줄일 수 있습니다
- `/afkmine` (permission: `afkmine.command.user`, 기본 허용)
  - 사용 가능한 자동 광산 세션 입장/퇴장

##

-----

#### 사용법

##### 광산 생성 (`/afkmineadmin create`)


https://github.com/user-attachments/assets/a9c53a70-d87a-40ec-95f9-35a549908171


1. 명령어 실행 시 인벤토리가 생성 도구들로 교체됩니다.
2. 블럭을 터치하거나 아이템을 사용하여 위치를 지정합니다.
   - 광물 포인트(슬롯 1~3): 프리셋(Stone/Nether/Deepslate)별 광물 포인트 추가/제거
   - 더미 소환 위치
   - 카메라 위치(바라보는 곳) (여러 개 추가 가능)
   - 플레이어 은신 위치
   - 저장 및 종료
3. 화면 가운데 제목에 현재 단계(1/5 광물 포인트, 2 더미 위치, 3 은신 위치, 4 카메라, 5 저장)가 나오고, 다음 단계로 넘어가면 확인음이 납니다.
4. 저장 폼에서 다음 값을 설정합니다.
   - 광산 이름
   - 광물 리젠 주기(틱)

##### AFK 채굴 입장/퇴장 (`/afkmine`)


https://github.com/user-attachments/assets/45000b04-ac09-4758-82d7-6aa991598f5a


- 사용 가능한 광산에서 AFK 세션을 시작/종료합니다.
- 보상은 `reward-interval` 초마다 정산됩니다.
- 보스바에 광산에 남은 광물과 다음 광물이 다시 생길 때까지의 시간이 표시됩니다. 광물은 광산의 리젠 주기마다 하나씩
  다시 생기므로 한꺼번에 채워지지는 않습니다. `config.yml`에서 `progress-bar: false`로 두면 보스바를 숨깁니다.
- 움직이면 나갈지 묻는 확인 창이 열립니다. 처음 잠수 광산이나 생성 모드를 쓰는 플레이어에게는 액션바로 안내를 한 번만 보여 줍니다.
- 광산 만들기 단계(1/5~5/5), 광산 저장, 광산 삭제 결과는 타이틀과 채팅 대신 화면 오른쪽 위 토스트로 나옵니다
  ([toast-utils](https://github.com/presentkim-pm/toast-utils) `1.0`). 토스트는 토스트 리소스팩이 있어야 하므로 리소스팩을
  강제하는 서버(`force_resources: true`)에서 모든 플레이어에게 나가고, 아니면 액션바로 나옵니다. `config.yml`에서 `toast: false`로
  두면 타이틀과 채팅을 그대로 씁니다. 오류와 사용법은 채팅에 남습니다.

##

-----

## 광물 프리셋 (OrePreset)

기본 프리셋은 `OrePresetRegistry`에 등록되어 있습니다.

- ID: `stone`, `nether`, `deepslate`
- 이름은 libmultilingual 번역 키로 로컬라이즈됩니다.
  - `afkmine.orePreset.stone`
  - `afkmine.orePreset.nether`
  - `afkmine.orePreset.deepslate`

동일 ID로 `OrePreset`을 다시 등록하여 프리셋을 덮어쓸 수 있습니다.

##

-----

## 다국어 지원

### 메시지

- 리소스 로케일 파일:
  - `resources/locale/eng.ini` (필수)
  - `resources/locale/kor.ini`
- 서버에서 수정 가능한 로케일 파일:
  - `plugin_data/AFKMine/locale/*.ini`

### 다국어 기본 config

- 리소스 config:
  - `resources/config/eng.yml` (필수)
  - `resources/config/kor.yml`
- 첫 실행 시(또는 `plugin_data/AFKMine/config.yml`이 없을 때) 서버 언어에 맞는 config가 다음 위치로 저장됩니다.
  - `plugin_data/AFKMine/config.yml`

##

-----

## 광산 삭제 시 원본 블럭 복구

광산 생성 단계에서 광물 포인트를 지정할 때 해당 좌표의 원본 블럭 stateId를 기록합니다.
광산을 삭제(` /afkmineadmin delete <name>` )하면 기록된 stateId를 이용해 광물 포인트 위치의 블럭을
삭제 전 원래 상태로 복구합니다.

##

-----

## 설치

1) [CameraAPI](https://github.com/presentkim-pm/CameraAPI) `2.0` 플러그인을 설치
2) [GitHub Releases][releases-url]에서 `AFKMine.phar`를 다운로드
3) 다운로드한 `.phar` 파일을 서버의 **/plugins/** 폴더에 이동
4) 서버 재시작

개발 시에는 `composer install` 후 `composer test`로 PHPUnit 테스트를 실행할 수 있습니다.

##

-----

## License

LGPL-3.0-or-later. 자세한 내용은 레포지토리의 [라이선스 파일][license-url]을 확인해주세요.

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

