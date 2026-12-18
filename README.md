# Home Company Section for PrestaShop 8 & 9

**A home page section that introduces the shop with a film, key numbers and short texts – the company behind the products, told in one place.**

> **Meta description (155 chars):** PrestaShop home page section about the company: full-width film, key numbers and text blocks that fold. Texts per language. Free, MIT.

---

## Why an about section matters for your store

A visitor who lands on the home page for the first time does not know who sells the products, how
large the range is, how the delivery works or whether business accounts are available. Without that
answer on the home page, the visitor has to look for it in the footer or leaves.

A short section with a film, a few numbers and the answers to the first questions builds trust
before the visitor opens the catalogue.

- **Who you are at a glance** – a heading, a lead and a film of the company
- **Numbers that matter** – up to four key figures on the film
- **Answers without clutter** – up to eight text blocks that fold under "Read more" when they are long

## What the module does

The module adds a section to `displayHome` with its settings on the module configuration page. All
texts are stored per language. The module ships its own template, a base stylesheet and a script;
colours and fonts come from the theme.

### Key features

- **Film with numbers** – a muted film in a loop across the whole width, with a heading and up to four numbers on a scrim; on phones the numbers move under the film, two per row
- **First frame, automatically** – when a film is chosen in the back office, the browser captures its first frame and stores it as the photo, shown until the film plays; a photo chosen by hand replaces it, and without a film the photo stands alone
- **Film for phones** – an optional lighter film that phones (up to 719 px wide) play instead of the main one; without it every device plays the main film
- **Light on the page** – the photo loads lazily and the film starts loading 300 px before the section scrolls into view; it plays while at least 40% of it is in view
- **Images in the shop's formats** – photos are stored in two widths and in every format set in `PS_IMAGE_FORMAT`, under `img/m4p_homeabout/`; file types are checked by content
- **Text blocks** – up to eight blocks in two columns; long blocks fold under "Read more" with a height animation (instant with reduced motion) and stay in the page for search engines and screen readers
- **Accessible** – a labelled pause button (WCAG 2.2.2)

### Reduced motion, hidden tabs, uninstalling

With reduced motion the film does not start by itself; the play button starts it. Off-screen and on
a hidden tab the film stops. Uninstalling the module deletes its settings and the films and photos of every shop.

## Compatibility

| | |
|---|---|
| PrestaShop | 8.0 – 9.x |
| PHP | 7.4+, `fileinfo` and GD |
| Requirements | none |
| Multistore | Settings are saved in the shop context of the back office |
| Themes | Works with any theme – a template and a base layout ship in the module; style the `.m4p-about__*` classes to match the theme |

The module performs no core overrides and adds no database tables; its settings are rows in
`configuration` named `M4P_HA_*`.

## Installation

1. Upload and install the module from **Modules → Module Manager**.
2. Open **Configure**, fill in the title and add the film.
3. In **Design → Positions → displayHome** place the module where the section belongs.

Upload limits come from PHP (`upload_max_filesize`, `post_max_size`): a film larger than the limit is
rejected. Keep the film short and compressed.

## Configuration options

The page opens with the module state: whether the section shows, whether a film is uploaded with the number of
numbers on it, and how many text blocks have a title. **Heading and texts** holds the title, the text under it and the
text blocks; **Film and numbers** the film, the photo and the numbers. Each list folds its items open one at a time.

| Section | Fields |
|---|---|
| **Heading** | Title (empty hides the section), text under the title. |
| **Film** | Film name (read out on the play button), heading on the film, film (MP4 or WebM, 16:9, without sound), film on phones (optional, lighter), photo (JPG, PNG or WEBP). |
| **Numbers on the film** | A list of up to four numbers with labels, added, moved and removed in the Film and numbers tab; the numbers share the width of the film. An empty number is left out. |
| **Text blocks** | A list of up to eight blocks with a title and a text, added, moved and removed in the Heading and texts tab; an empty title leaves the block out. |

## Frequently asked questions

**Does the film need a separate photo?**
No. The browser captures the first frame of the film when you choose it and stores it as the photo.
Upload a photo only when you want a different picture before the film plays.

**Can I use the section without a film?**
Yes. Upload a photo only; it is shown in place of the film.

**Are the folded texts visible to search engines?**
Yes. The text blocks are in the page markup; "Read more" only changes how much of them is visible.

**Can I undo the installation?**
Yes. Uninstalling deletes the module settings in every shop and its files from `img/m4p_homeabout/`.

---

**Keywords:** PrestaShop about us section, home page video, company presentation, key figures, PrestaShop home page module

## License

MIT – see [LICENSE](LICENSE). Free to use commercially, fork and modify; keep the copyright notice.

## Contributing

Bug reports and pull requests are welcome – see [CONTRIBUTING.md](CONTRIBUTING.md). For security
issues, follow [SECURITY.md](SECURITY.md) instead of opening a public issue.

---

Built by [Nice Code](https://nice-code.com/pl/produkty/sklep-b2b-prestashop) – we build and maintain PrestaShop stores.

© Nice Code sp. z o.o. (Modules4Presta) – released under the MIT license.
