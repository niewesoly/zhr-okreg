# T465: UX/UI audit of the live theme, version 0.13.1

Date: 2026-12-22. Site: the district test site only (called "the test site" here; this repo is public). Nothing was changed.

## Verdict

**Not ready for go-live.** The base is good: contrast, landmarks, reflow and layout stability all hold. But 4 blockers and 18 major problems remain, and several of them are visible in the first minute. Two blockers are theme code, one is unfinished text that the theme shows to visitors, and one is empty or dummy pages. Matching the mock-ups did not catch these: some come from the mock-ups, others only appear between the measured widths or with a keyboard.

| Severity | Count | Meaning |
|---|---|---|
| Blocker | 4 | Must be fixed before any public launch |
| Major | 18 | Hurts a main task, fails WCAG 2.2 A/AA, or looks broken |
| Minor | 17 | Noticeable, with a workaround or small effect |
| Polish | 7 | Craft details |

## How it was tested

- 37 URLs (30 pages, 2 posts, a category, 3 search states, 404) at 320, 360, 390, 768, 1024, 1280, 1440 and 1920 px: 296 full-page screenshots. All were measured by script. By eye: every page type at 390 and 1280 px, and the main pages also at a selection of 320, 768, 1024, 1440 and 1920 px. 360 px was only measured.
- 8 key pages swept through 25 widths from 320 to 1920 px, to catch breakage between the standard sizes.
- axe-core 4.14.1 at 390, 768 and 1280 px. Real Tab-key walks at 390, 768 and 1280 px. Reflow at viewports of 640 and 320 px (200 % and 400 % zoom). WCAG text spacing. Text-only enlargement was simulated with a 200 % root font size.
- Lighthouse 13.6 mobile, 3 runs on 4 pages. The machine was busy (load about 33 on 32 threads), so treat script timings as pessimistic.
- Guard: only GET and HEAD to the test host were allowed. No form was submitted and there was no login.

Screenshot paths are relative to `~/zhr-audyt/t465/` on fedora-1. They contain live district data, so **never copy them into this repo**. Full pages: `shots/<page>-<width>.png`. Scripts: `tools/`.

"Layer" says where the fix belongs: theme, plugin, content or hosting.

## Blockers

### B1. Unfinished text is shown to every visitor
- **Page, width:** home (7), contact (3), 1.5 % tax (3), join (1), instructors (1), child safety (1), accessibility statement (16), privacy policy (10): 42 markers on 8 pages. The Documents page adds two "Treść proponowana – do zatwierdzenia" boxes. All widths.
- **Screenshot:** `evidence/F01-liczba-1280.png`, `evidence/F01-liczba-390.png`, `evidence/F-dokumenty-1280.png`
- **Why:** The home page shows "[liczba]" three times at 76 px, the largest text after the title. The child-safety contact is a placeholder on the pages where a parent needs it most. Placeholders also leak into search results.
- **Fix (theme):** `zhr_okreg_placeholders()` should show markers only to users who can edit the page. For visitors, drop the whole block that contains one, including `[liczba]`, which the function does not recognise today. Show editors a list of open gaps. **(Content)** The board supplies the numbers, crisis-team contact, photo credits and legal dates.

### B2. Seven invisible keyboard stops in the main menu
- **Page, width:** every page, 1100 px and up.
- **Screenshot:** `evidence/closed-submenu-focus-11.png` (focus is on a link, nothing is visible); compare `evidence/submenu-enter-instr.png`
- **Why:** With "Dla instruktorów" closed, Tab still goes through its 7 links. The focused link sits in a container with `visibility: hidden; opacity: 0`, so focus disappears 7 times on every page. Fails WCAG 2.4.7 (AA). axe cannot detect this, which is why earlier checks were green.
- **Cause:** `theme.css`, the two-column submenu rule sets `visibility: visible !important` on the nested groups, which overrides the closed parent.
- **Fix (theme):** `visibility: inherit !important` on that rule. Add a check to `bin/testy/nawigacja.mjs`: tab through the closed header and require that every focused element is visible.

### B3. The KRS number runs out of its card and off the screen
- **Page, width:** 1.5 % tax. Overflows the card at 820 px (46 px), 900 px (29 px), 1000 px (15 px) and 1024 px (8 px). Breaks the inner margin from 1099 to 1366 px (2 to 18 px).
- **Screenshot:** `evidence/krs-820.png`, `evidence/F-krs-1024.png`
- **Why:** On an upright iPad the last digit is cut off, and the overflowing part is lime on near-white (contrast 1.8:1). This is the one number a donor must copy correctly.
- **Cause:** `.zo-karta-pit__krs` is sized from the window width, while the card is only about a third of it.
- **Fix (theme):** `container-type: inline-size` on `.zo-karta-pit` and `font-size: min(var(--wp--preset--font-size--heading-1), 15.5cqi)` on the number. The CEO froze the look of this page at 0.12.1, so this **needs a CEO yes**. The look stays the same where the number already fits.

### B4. Menu and buttons lead to empty or dummy pages
- **Page, width:** all widths. Empty: Chorągwie, both chorągiew pages, Dział IT. Dummy: HAL/HAZ (English Lorem Ipsum), FAQ (Bootstrap demo text, "Collapsible Group Item #1"), the "Witaj, świecie!" post.
- **Screenshot:** `evidence/F-choragwie-1280.png`, `evidence/F-lorem-1280.png`, `evidence/F-faq-1280.png`
- **Why:** "Chorągwie" is a main button on the home page and opens a page with no content, only "Nie ma tu odpowiedzi?". HAL/HAZ is in the menu and promises "Terminy i zgłoszenie".
- **Fix (content):** Write the pages, or unpublish them and remove the links. The Join page already has a good FAQ, so redirect `/faq/` there. **(Plugin)** Warn editors when a menu links to an empty page.

## Major

### M1. Contact table cuts off the e-mail addresses
- **Page, width:** contact, 820 to 1200 px: 161 px hidden at 820, 74 at 1024, 10 at 1200.
- **Screenshot:** `evidence/kontakt-820.png`, `evidence/F-kontakt-1024.png`
- **Why:** The address is the reason to open this page. The box scrolls sideways, but nothing shows that, so it looks broken.
- **Fix (theme):** Keep one column until 1200 px, or give the table 60 % of the width. Use the stacked card layout whenever its own container is narrower than 560 px (container query).

### M2. The unit search does not do what the site promises
- **Page, width:** home step 1, join step 1, units; all widths.
- **Screenshot:** `evidence/dir-1280-none.png`, `evidence/dir-1280-city.png`
- **Why:** The steps say: "W tabeli … wybierz miejscowość". There is no table and no town field. City searches work only if the unit name contains a similar word. The name of one of the larger towns (two words, in see `ia-dir.log`), "zuchy" and "harcerki" all return 0, although such units exist. Finding a unit nearby is the main parent task.
- **Fix (plugin):** Add a town to each unit, from the registry if it has one, otherwise from an editable map, and show it on the card. Match on town, type and synonyms (zuchy, harcerki, wędrownicy). **(Theme)** Correct the text in `patterns/kroki.php` and `patterns/jak-dolaczyc.php`; existing pages hold copies, so those need a content edit.

### M3. "No results" is a dead end
- **Page, width:** units, all widths.
- **Screenshot:** `evidence/dir-1280-none.png`
- **Why:** The message is "Sprawdź pisownię albo wybierz »Wszystkie«". The Join page promises help from the chorągiew office, but the directory does not mention it. The parent leaves.
- **Fix (plugin):** "Nie ma jeszcze jednostki w tej miejscowości? Napisz, wskażemy najbliższą", with both office addresses and a clear-search button.

### M4. Two lists are far too long on a phone
- **Page, width:** 1.5 % tax is 20,061 px tall at 390 px (about 24 screens); units is 15,500 px.
- **Screenshot:** `evidence/F-pit-codes-390.png`, `shots/jednostki-390.png`
- **Why:** Each tax code takes a card of four stacked rows, with an empty "KOD 1,5% alternatywny" row when there is none. The table has no search and is sorted as text (10, 11, 111, 112, 12). A donor must scroll through it to find one code.
- **Fix (plugin):** Reuse the directory search on the code table. On phones use one row per unit: name, code, copy button. Hide empty rows and sort by name. In the directory, use compact cards on phones and collapse the groups.

### M5. File list rows stop before the end of the box
- **Page, width:** instructors, 768 px and up. At 1280 px the rows are 612 px wide in a 736 px box.
- **Screenshot:** `evidence/F-pliki-1280.png`
- **Why:** Lines and icons end 122 px short, leaving an empty strip on the right. It looks like a rendering error.
- **Cause and fix (theme):** The `max-width: 68ch` rule for text applies to every `li`. Exclude `.zo-pliki > li`.

### M6. The contour pattern is cut by rectangles
- **Page, width:** every sub-page header with an intro, and the home 1.5 % band; all widths.
- **Screenshot:** `evidence/F-kalendarz-1280.png`, `evidence/F-krs-pattern-1280.png`
- **Why:** Text sits on solid olive boxes that hide the lines, so they break off in mid-air. Around the KRS number the result is an unexplained box. This spoils the most distinctive element of the brand.
- **Fix (theme):** Keep the pattern and drop the solid boxes. Fade the pattern away from the text with `mask-image` on the pseudo-element, or place it only where there is no text.

### M7. Tiles break at 320 to 360 px
- **Page, width:** home. At 320 px "Dokumenty" extends 3 px outside its tile and "INSTRUKTORÓW" reaches its edge. Inner margins are broken up to 360 px.
- **Screenshot:** `evidence/F-tiles-320.png`
- **Why:** 320 px is also what a desktop user at 400 % zoom gets.
- **Fix (theme):** One column below 380 px, with the label and title on the left. Test with the longest label.

### M8. Enlarged text breaks the header
- **Page, width:** all pages at 1280 px with 200 % text; the 1.5 % page also scrolls sideways by 106 px.
- **Screenshot:** `evidence/text200-home.png`, `evidence/text200-pit.png`
- **Why:** The organisation name covers "O nas". Menu labels are in px, so they do not grow. Fails WCAG 1.4.4 for people who enlarge text only. Page zoom is fine.
- **Fix (theme):** Use rem for menu font sizes and em for the header breakpoints, so enlarged text switches to the "Menu" button.

### M9. Blurred photos
- **Page, width:** home, 1024 px and up; worst on high-density screens.
- **Screenshot:** `evidence/F-photo-1280.png`
- **Why:** A 768×319 file fills a 544×640 area: it is stretched to twice its height. The hero is 1198 px wide and is stretched at 1280 px and above. For a showcase, photos must be the strongest part.
- **Fix (theme):** `sizes` must account for the crop: the width needed is height × image ratio. Use portrait crops for portrait frames. **(Content)** Upload originals of at least 2400 px and real unit photos.

### M10. Important information exists only inside images
- **Page, width:** parents' fees (two 800×2000 graphics), camps (infographic and the "Zgłoś biwak" button), equipment (embedded sheet); all widths.
- **Screenshot:** `evidence/F-skladki-1280.png`, `shots/instr-biwaki-1280.png`
- **Why:** All have an empty `alt`. The "Zgłoś biwak" link has no name at all, and the embedded frame has no title. Fails WCAG 1.1.1, 2.4.4 and 4.1.2 (A). On a phone the fee graphic text is also tiny.
- **Fix (content):** Write the fees and steps as normal text with the existing step pattern. Replace the image button with a real button. **(Theme)** Give embedded frames full width, and flag missing `alt` on linked images.

### M11. Contact details repeat and contradict each other
- **Page, width:** contact, all widths.
- **Screenshot:** `shots/kontakt-1280.png`
- **Why:** In the first column one phone number appears three times and the other twice; both return in the table and the footer. One person is "Przewodniczący" in some places and "Przewodnicząca" in others. The page looks unedited.
- **Fix (content):** Keep the two buttons, the address and the map link, and delete the duplicate list. Correct the title once in the district settings.

### M12. The calendar page has no calendar
- **Page, width:** calendar, all widths.
- **Screenshot:** `evidence/F-kalendarz-1280.png`
- **Why:** The visitor sees one button and a cookie notice, no dates. The home section also only links here. A parent cannot see whether anything is happening. The text touches the button (0 px gap).
- **Fix (plugin):** Read the public iCal feed on the server, cached by WP-Cron like the unit list. Show the next 5 events on this page and 3 on the home page. This needs no Google cookies. Keep the full calendar behind the click.

### M13. Search results are hard to use
- **Page, width:** search, all widths.
- **Screenshot:** `evidence/F-search-1280.png`, `shots/szukaj-puste-1280.png`
- **Why:** Titles are 40 px green headings and extracts are raw table content ("23,00 9 207 621 związkowa 12 276"). They include placeholders and the hidden text "(otwiera się w nowej karcie)". Two results are both called "Składki", with nothing to tell them apart. An empty search lists the whole site under the title „”.
- **Fix (theme):** 20 px titles, the section path above each title, a two-line extract from the page intro with hidden text removed, and the number of results. For an empty search show only the field and popular links.

### M14. Page names differ from menu names
- **Page, width:** parents, about and instructors sections; all widths.
- **Screenshot:** `shots/onas-1280.png`, `shots/rachunki-1280.png`
- **Why:** "Jak działa harcerstwo" opens "O nas"; "Numery kont" opens "Rachunki bankowe…"; "Misja i statut ZHR" opens "ZHR". Breadcrumbs say "Okręg i ZHR" where the menu says "Dla instruktorów". "Strefa Rodzica" and its "O nas" child open with the same text.
- **Fix (content):** One name per page in menu, title and breadcrumb. Merge the duplicate pages. **(Plugin)** Build breadcrumbs from the menu tree.

### M15. A private page is advertised, then shows a bare login
- **Page, width:** instructors' Documents page, all widths.
- **Screenshot:** `evidence/F-dokumenty-1280.png`, `shots/instr-akt-390.png`
- **Why:** The side menu lists "Restricted content" in English. It opens the default WordPress login with no district name or explanation. This Documents page is itself an unlinked twin of the "Dokumenty" section.
- **Fix (plugin):** Leave restricted pages out of the section menu for visitors. **(Content)** Redirect the twin page to `/strefa-instruktorska/#dokumenty`. Brand the login page if members will use it.

### M16. Old pages look unformatted
- **Page, width:** parents, fees, bank accounts, mission; all widths.
- **Screenshot:** `shots/rodzic-1280.png`, `shots/instr-skladki-390.png`
- **Why:** Headings are bold paragraphs, addresses are bare `https://forms.gle/…` links, and tables have no lines. About half of the pages have not received the new design, and the contrast with the finished ones is obvious.
- **Fix (theme):** Give plain tables the same style as the theme's own. **(Content)** Rebuild these pages with existing patterns: steps, table, file list, buttons.

### M17. Slow server response
- **Page, width:** all, measured on mobile.
- **Screenshot:** none; data in `lh/`
- **Why:** The first byte takes 1.3 to 2.9 s because pages are not cached. It is over half of the home page LCP of 2.7 to 3.2 s (target 2.5 s). In addition, 45 of 79 home page requests come from the Ultimate Member plugin, which visitors do not use there.
- **Fix (hosting):** Page cache for logged-out visitors, cleared on publish. **(Site)** Load Ultimate Member only on its own pages. Do not tune the theme's CSS or fonts first; they are small.

### M18. The design is correct but not memorable
- **Page, width:** whole site; clearest on home at 1280 to 1920 px.
- **Screenshot:** `shots/home-1920.png`, `shots/home-1280.png`
- **Why:** This is the showcase goal. One recipe repeats everywhere: small capitals, bold Poppins heading, short lime line, white rounded card with a lime top edge. That recipe is common in generated sites. Only two photos appear below the hero and no people doing scouting. "Kim jesteśmy" is mostly empty with the district outline floating in it. The body font is an Arial equivalent.
- **Fix (theme, needs a design proposal):**
  1. Make the district outline useful: put units on it and link it to the directory.
  2. Lead with people: 4 to 6 real photos in different crops.
  3. Give the home tiles a hierarchy: a large "Jak dołączyć", then smaller ones. Keep the lime edge for one role only.
  4. Use contour lines as section transitions, not only as background.
  5. Test one body typeface with more character and full Polish support.

## Minor

| ID | Page, width | Screenshot | Problem and why it matters | Fix (layer) |
|---|---|---|---|---|
| N1 | All, all | `evidence/F-lupa-1280.png` | Magnifier sits 5.5 px too high next to the menu and "Dołącz". Its hidden label takes a second grid row (29 + 11 px). Visible on every page. | `display: flex` with centring on `.zo-szukaj > summary` (theme) |
| N2 | All, 1100+ | `evidence/search-open-1280.png` | Open search field has a 40 px gap for an icon that is missing. | Add the icon as in the phone menu, or remove the padding (theme) |
| N3 | All, 1100+ | `evidence/F-lupa-1280.png`, `shots/home-1280.png` | Submenu arrows are about as far from their own label (16.5 px) as from the next one (18.5 px), so ownership is unclear. | 4 px to the label, 16 px or more to the next item (theme) |
| N4 | All, 768 to 1099 | `shots/home-768.png` | Tab order is Menu, search, Dołącz; on screen it is search, Dołącz, Menu. Arguable under WCAG 2.4.3. | Match DOM and visual order (theme) |
| N5 | Search, all | `shots/szukaj-puste-1280.png` | Page numbers are 9×19 px links close together. Fails WCAG 2.5.8 (24 px). | 44 px boxes with a current-page style (theme) |
| N6 | Search, 404, units | `evidence/F-search-1280.png` | Three field shapes: square, 8 px corners, full pill. | One field style everywhere (theme) |
| N7 | 404, search, category | `shots/404-1280.png` | These templates lack the olive header. 404 offers one link. | Reuse the sub-page header; add Join, Units, Contact (theme) |
| N8 | Board, Chorągwie, 1280 | `evidence/F-zarzad-1280.png` | Help box starts 32 px to the right of the content (352 vs 320). | Remove the doubled side padding of the nested group (theme) |
| N9 | Board, 768+ | `evidence/F-zarzad-1280.png`, `shots/zarzad-1024.png` | Portraits have different ratios (223×223, 223×240), so names do not line up. At 1024 px an e-mail address breaks before its last letters ("…@zh / r.pl"). | Fixed `aspect-ratio` with `object-fit: cover`; break addresses only after "@" or a dot (theme) |
| N10 | Join, phones | `shots/dolacz-390.png` | Multi-line values in stacked tables are right-aligned and hard to read. | Left-align, label above the value (theme) |
| N11 | All, phones | `shots/home-390.png` | Phone numbers break across lines, as do postcodes and "e-/mail". | Non-breaking spaces and hyphens in the settings output (plugin) |
| N12 | All, worst on phones | `shots/deklaracja-390.png` | Lines end with single letters (w, z, i, o): 15 of 108 line ends on the statement at 390 px, 7 of 44 on home. A known mistake in Polish typesetting. | Render-time filter adding a non-breaking space after one-letter words (theme) |
| N13 | Mission, parents, FAQ, fees, about | `shots/zhr-1280.png` | Heading levels are skipped; Mission has two H1s. | Correct the levels (content) |
| N14 | Instructors menu, phones | `evidence/menu-390-instr.png` | Three taps to reach "Składki": groups inside a group. | Show group names as labels with links already open (theme) |
| N15 | Old pages, all | `shots/onas-1280.png` | "Aktualizacja: 5.09.2019" tells parents the page is abandoned. | Show the date only on documents, fees and legal pages (theme) |
| N16 | Units, 1280 | `shots/jednostki-1280.png` | Filters wrap into two right-aligned rows. "Harcerek" and "Harcerzy" are word fragments. Troops, unions and hufce are mixed under "Inne". | Full names in one left-aligned row; separate "Hufce i związki drużyn" (plugin) |
| N17 | Several, all | `shots/zarzad-1280.png`, `shots/faq-1280.png`, `shots/faktura-1280.png`, `shots/instr-biwaki-1280.png` | Typos and style: "Komendatka", "najcześciej", "zółty", "kolonie zuchową" (kolonię), "obowiązująca" (obowiązującą), "Aby ją otrzymać należy" (missing comma), "18zł", "1.01.2023r.", "itp" without a full stop, 43 straight quotes in the code table, link text "(klik)". "Hacerzy" comes from the unit registry. | Correct the text (content); report the last one to the registry |

## Polish

| ID | Page, width | Screenshot | Problem and why it matters | Fix (layer) |
|---|---|---|---|---|
| P1 | Sub-pages, phones | `evidence/crumb-390.png` | The back arrow is a stubby, deformed glyph from the bold font. | Use the same SVG chevron as the menu (theme) |
| P2 | All, phones | `shots/home-390.png` | About 270 px of empty footer, kept for the outline. | Place the outline behind the text at low contrast (theme) |
| P3 | All, phones | `shots/home-390.png` | Partner logos are one wide image, so names are unreadable at 320 px wide. | Separate logos in two rows (content, pattern) |
| P4 | Instructors, 1100+ | `evidence/submenu-hover-instr.png` | The wide submenu hangs far left of its label and covers the header's lower edge. | Align with the label and start below the header (theme) |
| P5 | Section menus, all | `shots/dolacz-1280.png`, `shots/halhaz-390.png` | One-line items have more space than two-line items, so the rhythm is uneven. On phones a two-line label touches the edges of its box. | Equal vertical padding, not a minimum height alone (theme) |
| P6 | Home, all | `shots/home-1280.png` | 12 px between a heading line and its tiles, but over 100 px below the section. The heading looks glued to the tiles. | 32 px below headings, less at the end (theme) |
| P7 | All, 1100+ | `shots/home-1280.png` | Logo and name are two neighbouring links to the same page: an extra Tab stop everywhere. | One link around both (theme) |

## What already works (keep it)

- **Contrast:** text pairs measure 5.4:1 to 11.7:1. The hero's weakest pixel is 4.7:1 for the small capitals and 8.9:1 for the title. Field borders are 3.7:1 or better. The three style variants pass the same pairs.
- **Reflow:** no page scrolls sideways at any of the 8 widths, nor at 400 % zoom. WCAG text spacing causes no clipping on the pages tested.
- **Stability and response:** CLS 0 in all 12 Lighthouse runs. Test interactions took 32 to 64 ms with a 4× slower processor. These are lab values, not field INP.
- **Structure:** skip link, landmarks and page titles are present. Focus rings are clear apart from B2. The phone menu keeps focus inside. Links that open a new tab say so.
- **Links:** no broken internal links or anchors. None lead to production.
- **Lighthouse mobile:** performance 91 to 98, accessibility 100. The accessibility 100 coexists with B2, so do not use it as proof. SEO 50 reflects the test site's deliberate noindex.

## Fix plan

Ranked by effect on visitors. Content work can start now, in parallel.

| Order | Release | Scope | Findings |
|---|---|---|---|
| 1 | **0.13.2, fixes** | Small CSS and render fixes, no new features | B1 (hide markers), B2, B3, M1, M5, M7, N1, N2, N3, N5, N8, N9, N11, P1 |
| 2 | **0.14.0, finding things** | Unit search, tax codes, site search, calendar, enlarged text | M2, M3, M4, M8, M12, M13, M14 (breadcrumbs), M15, M16 (tables), N4, N6, N7, N10, N12, N14, N15, N16 |
| 3 | **0.15.0, showcase** | Design proposal first, then build | M6, M9 (image sizes), M18, P2, P3, P4, P5, P6, P7 |
| Parallel | **Content, district board and editors** | No release needed | B1 (data), B4, M10, M11, M14, M16, N13, N17, photos for M9 and M18 |
| Parallel | **Hosting** | No release needed | M17 |

Go-live condition: B1 to B4 closed, plus M1, M2, M10 and M11.

Notes for planning:
- 0.13.1 is a pre-release in the T449 trial period. Decide whether 0.13.2 restarts that period.
- Patterns are copied into pages, so pattern edits do not reach existing sites. Use render filters or edit the content.
- B3 changes a page whose look the CEO froze.
- Mock-ups v3.1 share the weakness in M18, and M6 should be judged against readability rather than the mock-up. A pixel comparison would report some of these fixes as errors.

## Still to check in a real Chrome or on a device

1. Phone touch: menu, submenu arrows, filters, swiping the scrolling tables.
2. Screen reader (NVDA or VoiceOver): menu states, search result announcements, the copy button, stacked tables.
3. Keyboard feel: Esc in submenus and search, focus return after closing.
4. Google Calendar after the click: size, keyboard access, focus. It was blocked by the read-only guard.
5. The embedded equipment sheet and all external links; not opened for the same reason.
6. Copy to clipboard with the real permission prompt.
7. Text-only zoom in Firefox, to confirm M8. Safari on iOS and Windows high-contrast mode.
8. Field INP and LCP after launch.
9. Printing.
