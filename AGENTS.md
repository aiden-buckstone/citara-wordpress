# Working on the Citara WordPress plugin

## This repository is public

The plugin is GPL and listed on WordPress.org, so everything here can be read by anyone. Citara's own service is private. Keep that line:

- The plugin publishes files and shows results. Deciding *what* goes in an optimised file, and how a site is scored, happens on the Citara service and stays there.
- Never add scoring rules, weights, thresholds, check names or ids, ranking logic, test fixtures or code copied from the Citara service. Not in code, comments, tests, commit messages, pull requests or `readme.txt`.
- The basic llms.txt builder and the format check follow the public spec at https://llmstxt.org only. Do not tune them to match how Citara scores a site.
- Describe Citara's benefits in general terms ("an audit of your site"), never with numbers or criteria.

Before pushing, search the diff for anything that describes how Citara scores or ranks. If unsure, leave it out and ask.

## Git identity and pull requests

- Commit as `Aiden Buckstone <aiden@buckstoneholdings.co.uk>` or `Claude <noreply@anthropic.com>`. Check `git config user.email` first, and never override it.
- Never commit to `main`. Branch (`feat/<slug>`, `fix/<slug>`, `docs/<slug>`, `chore/<slug>`; cloud sessions keep their assigned branch), run the checks below, push and open a pull request against `main`. Do not merge it yourself.
- Changes that alter what admins see need screenshots of Settings → Citara at 1440×900 and 390×844, or a note saying why there are none.

## Checks

```bash
composer install
composer lint        # WordPress coding standards and PHP 7.4 compatibility
composer test        # PHPUnit with Brain Monkey
npx @wordpress/env start && composer test:e2e   # real WordPress, needs Docker
```

CI also runs the WordPress Plugin Check against the folder `.distignore` produces.

## WordPress.org rules that apply

- No request leaves the site unless the admin connects a Citara account. Every outside request is listed under "External services" in `readme.txt`; update it when that changes.
- Escape all output, sanitise all input, check nonces and `manage_options` on every action.
- Prefix everything with `citara_` or the `Citara\` namespace. Text domain `citara`.
- Never touch a file the plugin did not write. The static llms.txt is recognised by the hash stored when it was written.
- Keep `Requires at least`, `Requires PHP`, `Tested up to` and `Stable tag` in `readme.txt` and the header of `citara.php` in step.
