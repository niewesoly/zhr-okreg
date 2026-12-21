# How to contribute

- Language (company rule T441): code, comments, docblocks, developer logs, test names, commit messages and developer docs
  are in English; UI strings, gettext msgids, user-facing docs (`docs/instrukcja-administratora.md`, `docs/redakcja.md`),
  `CHANGELOG.md` and pattern content stay Polish. Existing Polish contract names (option and meta keys, hooks,
  block/pattern/template-part names, file paths, CSS classes stored in content, manifest keys) keep their names. New
  identifiers are English; existing Polish identifiers are renamed only in task T449 phase B. Function names with the
  prefix `zhr_okreg_`, text domain `zhr-okreg`.
- **No data of any specific district** in code, patterns, tests, screenshots and commit messages (names, addresses, NIP,
  e-mails, sheet identifiers, photos, logos, region outline). Data — only in the district settings („Ustawienia okręgu”) on the site.
  Before a commit: `bin/testy/wyciek.sh - PLIK_Z_CIĄGAMI` (keep the file outside the repository).
- Small commits with a "what and why" message. Every change passes: PHPCS WordPress-Extra 0, the tests from `bin/testy/`, axe 0
  and HTML validator 0 on the changed templates (390 and 1440 px).
- Look and feel only through `theme.json` tokens; animations only `transform`/`opacity` with `prefers-reduced-motion`.
- Describe user-facing changes in `CHANGELOG.md` (section „Nieopublikowane”; the name stays Polish because the release script matches it).
