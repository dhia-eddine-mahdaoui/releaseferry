# Releaseferry

Check a WordPress REST change against the Laravel applications that depend on it before scheduling a deployment. The review shows which requests fail, which fields changed and which release order keeps both consumers working.

[![A WordPress change breaks a Laravel consumer and the corrected version passes both checks](docs/media/releaseferry.gif)](docs/media/releaseferry.mp4)

[Watch the 16-second film with sound · 1080p](docs/media/releaseferry.mp4)

![Review of the candidate release showing field failures and the release matrix](docs/review.png)

## Try the incident

A WordPress plugin publishes maintenance notices for a mobile service. A change moves the end time into a nested window, converts a numeric ID to a string in one region and changes a status in another. All three WordPress requests still return HTTP 200. The current Laravel endpoint returns 502 for each one.

Select **Candidate → Current**, then open **West**. A missing end time is different from an explicitly unknown end time. Select **Review fix**, then check the next consumer too. The repaired provider supplies both representations, preserves numeric identifiers and keeps the original status values. Roll out that provider before migrating consumers.

| Captured provider | Current consumer | Next consumer |
| --- | --- | --- |
| Original | 5/5 | 2/5 |
| Candidate | 2/5 | 3/5 |
| Fixed | 5/5 | 5/5 |

The five synthetic cases include an empty list and a deliberately unknown area. The latter passes only when it returns the expected 404 and error code. See the [mobile layout](docs/mobile.png).

## Run locally

Use PHP 8.3 or 8.4 with Composer 2 and the extensions required by the lockfile. A WordPress response set is included for offline replay after installation.

```sh
composer install
vendor/bin/phpunit --bootstrap vendor/autoload.php tests
php -S 127.0.0.1:8964 -t public
```

Open http://127.0.0.1:8964. The dashboard runs the Laravel router for each case using the recorded WordPress responses. The HTTP client denies stray requests. Select a pairing to inspect its evidence, filter failing requests, or export the full matrix.

## Use as a CI gate

```sh
bin/ferry matrix                         # full diagnostic report
bin/ferry matrix breaking                # exits 1
bin/ferry matrix bridge > evidence.json  # exits 0
bin/ferry compare examples/current.json examples/stable.json examples/breaking.json
```

The matrix gate checks the named provider against both consumers. File comparison checks only the supplied contract. Exit 0 means all declared cases passed, 1 means an incompatible candidate, and 2 means the input, baseline or execution failed. No command deploys a release.

## Bring a contract

Start with [the current contract](examples/current.json), [baseline](examples/stable.json) and [candidate](examples/breaking.json). Use **Compare files** in the dashboard or pass the three paths to the CLI. Replace the case names, routes and fields with those your consumer reads.

- Use one named case per request. Route, numeric HTTP status and declared paths are required. Extra response fields are tolerated.
- Paths begin with /body or /headers. A wildcard checks every list element. Use specific nonempty cases to exercise nested fields. Empty lists satisfy per-element rules.
- Types are string, int, number, bool, list, object, timestamp and null. A union such as timestamp|null still requires the key. Timestamps use an ISO date with time, seconds and an explicit offset or Z. Header names are matched without case. Enums constrain a declared path to a list of strings.
- Use sanitised JSON. The browser sends the three objects to the local PHP process, with a combined 2 MB limit. The CLI reads local files only. Reports include field paths, enum values and routes. Remove sensitive fields before capture or export.

## Rebuild the evidence

```sh
bin/capture
bin/ferry matrix bridge
```

With Docker Compose v2, Bash and OpenSSL, the first command creates an isolated WordPress and MariaDB project, activates the fixture plugin and dispatches requests through WordPress REST using WP-CLI. It replaces examples/captures.json and removes only the disposable project on exit. The two standalone JSON files are examples for file comparison.

[Provider](examples/wordpress/notices.php) · [Consumer](examples/laravel/NoticeController.php) · [Contract engine](src/Contract.php) · [CI workflow](.github/workflows/replay.yml)

This rehearsal covers data shape and selected consumer behaviours. It does not test production networking, authentication, database migrations, theme rendering or arbitrary plugin compatibility. The dashboard is for loopback use only.
