# php-monorepo-splitter

Split a monorepo into **read-only subtree repos** using **parallel PHP workers**.
Existing tools are mostly Node/Go—this one is pure PHP.

![License](https://img.shields.io/badge/license-MIT-informational)
![PHP](https://img.shields.io/badge/PHP-%5E8.1-blue)
![Composer](https://img.shields.io/badge/Composer-ready-brightgreen)
![CI Ready](https://img.shields.io/badge/CI-GitHub%20Actions-orange)
![Parallel](https://img.shields.io/badge/parallel-ext--parallel%20%2F%20Process-success)

---

## Features

* ⚡ Parallel splitting of many packages at once (workers pool)
* 🪄 Smart detection of package roots (path prefixes or composer.json `"name"`)
* 🧽 Clean history per subtree (via `git filter-repo` or `git subtree`)
* 🔐 Read-only mirrors with optional signed tags
* 🚀 Incremental mode (split only since last known tag/commit)
* 🧱 Cache for previously processed commits
* 🧰 Zero Node/Go deps—PHP + Git only

## Why

If you keep many packages in a single repo but publish each as a standalone read-only repo, you need repeatable, fast splits. This tool runs entirely in PHP and scales using multiple workers.

## Requirements

* PHP **8.1+**
* Git **2.30+**
* One of:

  * [`git filter-repo`](https://github.com/newren/git-filter-repo) (recommended)
  * `git subtree` (fallback)
* Optional for maximum throughput: [ext-parallel](https://www.php.net/parallel)
  *(Falls back to Symfony Process–based multi-proc if not present.)*

## Install

```bash
composer require --dev makalin/php-monorepo-splitter
# or global
composer global require makalin/php-monorepo-splitter
```

## Quick Start

```bash
# from the monorepo root
php vendor/bin/monorepo-split --config split.yaml --since v1.4.0 --workers 6
```

### Minimal `split.yaml`

```yaml
# Which engine to use: filter-repo | subtree
engine: filter-repo

# Default branch to split from
sourceBranch: main

# Parallelism (overridden by --workers)
workers: 4

# Where to push read-only mirrors
remotes:
  github: "git@github.com:makalin/{package}.git"

# Packages to split
packages:
  - name: utils/stringy
    path: packages/stringy
    target: github
    defaultBranch: main
    tagPrefix: stringy-

  - name: http/client
    path: packages/http-client
    target: github
    defaultBranch: main
```

## CLI

```
Usage:
  monorepo-split [options]

Options:
  --config=FILE            Path to YAML/JSON config
  --package=NAME           Only split specific package (repeatable)
  --since=REF              Only commits after REF (tag/sha)
  --until=REF              Upper bound commit (default: HEAD)
  --workers=N              Parallel workers (default from config)
  --engine=ENGINE          filter-repo | subtree (overrides config)
  --dry-run                Plan only; no pushes
  --no-tags                Do not create/push tags
  --cache-dir=DIR          Cache of computed commit maps
  --push-remote=KEY        Which remote alias to push to (e.g. github)
  -v|vv|vvv                Verbosity
```

## How It Works

1. Resolve package roots (paths) and compute commit inclusion.
2. For each package, spawn a worker that:

   * Creates a temporary clone (shallow if possible).
   * Rewrites history to only include files under `path`.
   * Renames tags with `tagPrefix` (optional).
   * Pushes to the read-only remote’s `defaultBranch` and tags.
3. Aggregate results, print a summary table.

## Examples

### Split one package

```bash
php vendor/bin/monorepo-split --config split.yaml --package utils/stringy
```

### Subtree fallback

```bash
php vendor/bin/monorepo-split --engine subtree --workers 2
```

### CI (GitHub Actions)

```yaml
name: Split
on:
  push:
    branches: [ main ]
jobs:
  split:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
        with: { fetch-depth: 0 }
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          extensions: parallel
      - run: composer install --no-interaction --no-progress
      - run: php vendor/bin/monorepo-split --config split.yaml --workers 6 --since ${{ github.event.before }}
        env:
          GIT_SSH_COMMAND: 'ssh -o StrictHostKeyChecking=no'
```

## Incremental Splits

* Use `--since <tag|sha>` to limit processing to new commits.
* The tool persists a per-package last processed ref in `--cache-dir` (or `.monorepo-split/`) so subsequent runs are fast.

## Tag Strategy

* By default, tags that touch a package are **recreated** in the mirror repo.
* Add `tagPrefix` to avoid collisions across packages.
* Disable with `--no-tags`.

## Engine Notes

* **filter-repo**: fast, clean, preserves authorship; requires Python but not Node/Go.
* **subtree**: built into Git; slower on large histories; good fallback.

## Read-Only Mirrors

Make target repos protected:

* Disable direct pushes except CI key.
* Mark as “mirror / do not PR”.
* Link back to the monorepo in the README.

## Performance Tips

* Install `ext-parallel` for true parallel threads.
* Use SSD runners and increase `--workers` to available CPU cores.
* Prefer `filter-repo` for large histories.

## Limitations

* Binary large files can bloat mirrors—consider Git LFS.
* Renames across directories may need `filter-repo` `--path-rename` rules.
* Very old Git versions may behave differently with tags.

## Troubleshooting

* *“filter-repo not found”*: install it and ensure it’s on `PATH`.
* *Tags missing*: remove `--no-tags` or verify tag reachability for the package path.
* *Slow runs*: raise `--workers`, ensure full clone only when necessary.

## Roadmap

* Auto-detect packages from `composer.json` workspaces
* Native Windows support optimizations
* Progress UI + HTML report
* Dry-run diff visualization

## Contributing

PRs welcome. Please include:

* Repro case (repo + sample `split.yaml`)
* Before/after commit counts
* Engine used and PHP version

## License

MIT © Mehmet T. AKALIN / DV
