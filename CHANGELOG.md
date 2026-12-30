# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses
[semantic versioning](https://semver.org/).

## [1.4.1] - 2026-12-30

### Security

- Texts of the blocks are printed as plain text with line breaks.

## [1.4.0] - 2026-12-15

### Added

- New settings page: module header with state tiles (section, film, text blocks), Heading and texts and Film and
  numbers tabs, file fields with a preview of the current film frame and photo, and a save bar that counts changed
  fields.
- The numbers on the film (up to four) and the text blocks (up to eight) are lists: an item is added, moved and
  removed, and folds open on its own. The numbers share the width of the film by their count.

### Changed

- `upgrade/upgrade-1.4.0.php` moves the filled numbers and blocks up to the first places in their order and stores how
  many there are; empty slots are removed.

## [1.3.0] - 2026-12-10

### Added

- A fresh install fills in the section about the store: heading, photo, three key numbers and four text blocks, in
  Polish and English; a shop that already has a title keeps its texts.

## [1.2.0] - 2026-11-27

### Added
- Up to six text blocks. The upgrade adds blocks 5 and 6 empty in every language, so the section looks the same
  until they are filled in.

### Changed
- "Read more" and "Show less" animate the height of the text blocks; with reduced motion they switch at once.
- Folded on computers, the blocks show the first row and fade into the second (160 px high).

## [1.1.0] - 2026-11-19

### Added
- "Film on phones": an optional second film that phones (up to 719 px wide) load instead of the main one, stored,
  replaced and removed like the main film. Without it every device plays the main film; with only the phone film,
  wider screens show the photo.

### Changed
- The film pause button is square: the theme's small radius `--r-sm` (4 px by default) and size `--control-h-sm`
  (40 px by default).

## [1.0.0] - 2026-11-19

### Added
- Home page section on `displayHome`: a title and a lead, a full-width film with a heading and up to four
  numbers on a scrim, and up to four text blocks in two columns that fold under "Read more". Texts per
  language.
- The film plays muted in a loop while at least 40% of it is in view and loads 300 px before; it stops
  off-screen, on a hidden tab, with the pause button and with reduced motion (then the button starts it).
- The first frame of the film is captured in the browser when the film is chosen in the back office and
  stored as the photo shown until the film plays; a photo chosen by hand wins. Without a film the photo
  stands alone.
- Photos stored in two widths and every format of `PS_IMAGE_FORMAT` under `img/m4p_homeabout/`; file types
  checked by content.
- On phones the numbers move under the film, two per row.
- Uninstalling removes the settings and the films and photos of every shop.
- English and Polish catalogues.
