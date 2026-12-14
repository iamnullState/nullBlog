# nullBlog Milestones

High-level milestone history and roadmap for `nullBlog`. For granular task-by-task tracking see [TASKLIST.md](TASKLIST.md); for chronological release notes see [CHANGELOG.md](CHANGELOG.md).

---

## Milestone 1 — Core MVC, Routing & OWASP Baseline (Completed)

- PSR-4 `App\` autoloading, `.env` configuration loader, lazy PDO database manager (`Database`), and custom dynamic `Router` (`GET`/`HEAD`/`POST`).
- View templating engine (`View`) with layouts, partials, reusable UI components (`src/View/partials/ui/`), and HTML escaping (`View::e()`).
- Swappable frontend theme & template override system (`default` and `retro` themes) alongside an isolated static Admin UI.
- OWASP security foundation: strict cookie-only `Session` with idle timeout, `Security` headers + per-request CSP script nonces, automatic `POST` CSRF verification, login lockout, path-traversal guards, and production error logging.

## Milestone 2 — ORM, Installer, Media, Editor & Plugins (Completed)

- OWASP-compliant PDO `Model` base (`$fillable` allowlists, strict SQL identifier validation, pagination) with `User`, `Post`, `Category`, `Tag`, `Media`, `Setting`, and `Plugin` models.
- Unified schema migrator (`Schema::migrate()`, `bin/migrate.php`) and locked first-time `/install` wizard.
- OWASP-hardened `MediaUploader` (MIME/dimension checks, full EXIF/GPS/XMP metadata stripping, WebP re-encoding, randomized filenames), Admin Media Library, and right offcanvas Media Picker with configurable image insert flags.
- Dual Markdown / Rich Text editing (`ContentRenderer` with DOMDocument HTML allowlist sanitization), tabbed Admin Settings (`Blog`, `Admin Profile`, `Policies`, `Categories`, `Plugins`), public `/policies` page, and directory-discovered Plugin System (`PLUGIN.md`, `plugins/seo-audit/`).

## Milestone 3 — Security Hardening, `APP_KEY` & OWASP Password Auth (Completed — Build Updates 1, 2, 3, 5)

- Draft post access control (`404` for unauthenticated visitors, admin draft preview), constant-time login timing equalization, `Security::safeRedirectPath()` port & query handling, and `Session::flash()` error handling.
- Mandatory 256-bit `APP_KEY` enforcement on HTTP boot (`AppKey`, `bin/app-key.php --write`), OWASP password policy (`Password::validate()`), `APP_KEY` HMAC-SHA256 peppering + `PASSWORD_ARGON2ID` hashing, initial `/admin/setup-password` flow, and authenticated `/admin/settings/password` rotation.
- N+1 query elimination via `Post::attachRelationsBatch()`, `PluginManager` `requires_php` enforcement, Markdown parser fixes (ordered lists, grouped blockquotes, protected inline code/URLs), and legacy view cleanup.

## Milestone 4 — Sharp Admin UI, Slate Palette & Responsive Polish (Completed — Build Updates 4, 6)

- Neutral slate, dark-grey, and off-white light/dark palette across both Admin UI and `default` theme.
- Sharp-cornered (`0px` radius) static Admin UI with compact accessible SVG icon buttons (`.admin-btn-icon`) across posts, editor toolbars, media, categories, plugins, and dashboard cards.
- Mobile responsive polish: 40%/60% mobile Author Card (`4px` avatar radius), single-row mobile `.post-tags` with `+N` overflow/tap-to-expand, sticky desktop sidebar with centered sidebar footer, 6-color alternating sidebar nav/tags/post headings, and SVG-only image lightbox close button.

## Milestone 5 — Syndication, Editorial UX & Automated Testing (Completed — Build Updates 7–14)

- Admin Posts pagination + search/status filters (`Post::paginateAdmin()`), Admin Media pagination + inline alt-text editing, unused tag pruning (`Tag::pruneUnused()`), expanded Dashboard stats, and expired login rate-limit cleanup (`Auth::pruneRateLimits()`).
- Editorial UX: Pinned / Sticky posts (`posts.is_pinned`), live word count & reading time, auto-slug generation, `Cmd/Ctrl + S` quick-save, CSP-safe `data-confirm` delete prompts, Draft Preview banner, Previous/Next published post navigation, SVG share links (Copy Link, Bluesky, X, Email), SVG code-block copy buttons, and Scroll-to-Top button.
- SEO & Syndication: RSS 2.0 (`/feed.xml`), JSON Feed 1.1 (`/feed.json`), XML Sitemap (`/sitemap.xml`), `/robots.txt`, `<link rel="canonical">`, and absolute `og:image` URLs.
- Zero-dependency automated CLI test suite (`php bin/test.php`, 12/12 passing).

---

## Upcoming Milestones

### Milestone 6 — Release v1.0 Readiness (Planned)
- [ ] Export / backup CLI script for posts, settings, and media metadata (JSON/Markdown export).
- [ ] Optional scheduled publishing (`published_at` in the future stays hidden publicly until timestamp is reached).
- [ ] Database-backed integration tests alongside the unit suite in `bin/test.php`.
- [ ] Tag `v1.0.0` release in `CHANGELOG.md` and Git.
