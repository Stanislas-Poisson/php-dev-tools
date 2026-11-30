# Contributing

Thank you for helping. php-dev-tools gives the quality settings of the zairakai PHP projects, without Laravel. It is a work in progress.

---

## Development workflow

| Step | Command / Action | Description |
| :--- | :--- | :--- |
| **1. Issue** | Open or pick an issue | One branch and one pull request per issue. |
| **2. Install** | `composer install` | Install the dependencies. |
| **3. Branch** | `git checkout -b feature/#TICKET-name develop` | Create a branch from `develop`. |
| **4. Code** | *(your IDE)* | Keep the change small, and write its test. |
| **5. Check** | `composer quality` | Run the whole quality gate: Pint, PHPStan, Rector, PHP Insights and PHPUnit. |
| **6. Commit** | `git commit -m "type(scope): #TICKET subject"` | Use the format of the [zairakai handbook][handbook-git-rules], in English, 50 characters at most for the subject (after the type, the scope and the ticket). |
| **7. Push** | `git push origin feature/#TICKET-name` | Push and open a pull request to `develop`. |

A pull request needs a review and is merged with a merge commit.

---

## Checks

The package runs the tools with the Composer scripts, on its own base files.

| Command | Tool | Description |
| :--- | :--- | :--- |
| `composer cs` | Pint | Check the code style. `composer cs:fix` fixes it (also `cs-fix`). |
| `composer analyse` | PHPStan | Static analysis at the maximum level with the strict rules, without a baseline. |
| `composer rector` | Rector | Check what Rector would change. `composer rector:fix` applies it (also `rector-fix`). |
| `composer insights` | PHP Insights | The four scores must be 100 %. |
| `composer markdown` | markdownlint | Lint the Markdown files (needs Node.js). |
| `composer test` | PHPUnit | Run the tests. `composer test:coverage` shows the coverage, which must stay at 100 % for `src/`. |
| `composer quality` | All | The whole gate, without the Markdown. `composer quality:fix` applies the fixes of Rector, then of Pint (also `quality-fix`). |

A file must not be excluded to hide an error, and an exclusion is explained where it is written.

The `ci` check runs the same commands on PHP 8.4, and must pass before a change reaches `develop` or `main`. The `Documentation site` check generates the site: a reason without a setting, or a path of the machine in a page, fails it.

---

## Releasing

Reserved to the maintainer. Tags are plain `X.Y.Z`, signed, and made on `main` only.

1. Merge `develop` into `main` with a pull request, and wait for the CI of `main`.
2. Tag the merge commit and push the tag:

   ```bash
   git checkout main && git pull
   git tag -s 1.0.0 -m "1.0.0"
   git push origin 1.0.0
   ```

3. The `Release` workflow checks that the tag is on `main` and that the CI passed on that commit, then creates the GitHub release. Its notes list the merged pull requests by label and give the `composer require` line.
4. Packagist reads the new tag by itself, once the package is submitted and its GitHub hook is active. The last step of the workflow warns when it does not list the version.
5. The `Docs` workflow then rebuilds the documentation site: the new version is the root of the site once it has finished.

---

## Documentation site

The site lists every setting of every tool: its value, what it does, why the package chose it, and the file that sets it. It also has the reference of every class, read from `src/`. It is **generated** from the configuration files and the tools themselves, so nothing is copied by hand and a page cannot drift from the code. The `Documentation site` check of the CI fails when it does.

| Where | What |
| :--- | :--- |
| `docs/scripts/dump.php` | Asks the PHP tools about themselves: the summary of each rule of Pint, the description of each insight, and the sets of Rector with the definition of each of their rules. |
| `docs/scripts/extract.mjs` | Reads the configuration files and that dump, and writes the pages of the tools. |
| `docs/scripts/api.mjs` | Reads `src/` and writes the reference of the classes. |
| `docs/data/descriptions.json` | What the documentation of a tool says about a setting that the tool does not describe itself (PHPStan, Rector), with its source. |
| `docs/data/reasons.json` | The reason why the package chose a setting. **This is the file to edit** to explain a choice. |
| `docs/data/intros.json` | The paragraph that opens the page of each tool. |
| `docs/data/site.json` | What the site says that `composer.json` does not: the page the name of the author links to. |

- A reason is written as `tool.setting`, for example `phpinsights.remove.SingleQuoteFixer`. A reason for a setting that does not exist makes the build fail. Write the reason where the choice is made, in the same commit, and never from a guess: the comments of the code, the handbook or a decision.
- Try the site: `php docs/scripts/dump.php . > docs/.dump.json`, then in the Node image `cd docs && npm ci && DOCS_DUMP=$PWD/.dump.json npm run build`, and serve `docs/dist`. Where PHP and Node are together, `npm run build` is enough.
- `docs/scripts/publish.sh` builds the site of every released version from its own tag, and of `main` as `next`; the latest is the root of the site. The `Docs` workflow runs it after each release. A tag without `docs/package.json` predates the documentation and is skipped. The versions before this site were built with VitePress, and are still built that way.
- Only the latest version is indexed, at the root of the site: the address of that version (`/x.y.z/`) is the same page, so its canonical link points to the root, and the older versions and `next` stay readable but are `noindex` (`docs/src/route-middleware.ts`). The sitemap is the one of the root. The footer and the home page link to the repository and name the author, from `composer.json` (never the email).
- A link to another site opens in a new tab (`rel="noopener"`, announced as such to the screen readers). Each setting is a heading with an id, so that a result of the search leads to the setting.
- The pages, the assets and `docs/node_modules` are not committed, and `docs/` is not published in the archive of the package.

---

## Dependencies held back

Some dependencies stay on an older version because another package does not accept the new one yet. They are listed in one place, the [dependency policy](https://gitlab.com/zairakai/dependency-policy) (`php.json`), with the reason and the condition that lifts the block. Nothing is written here by hand:

- The workflow `Policy sync` keeps the ignore rules of `.github/dependabot.yml` (between the markers `dependency-policy (composer)`) equal to the policy, with a signed pull request.
- The check `Dependency policy` fails a pull request that updates a package of the policy, in `composer.json` or `composer.lock`.
- When the peers accept the new version, the policy lifts the entry by itself, the next sync removes the rule, and Dependabot proposes the update.

---

## Language

Code, comments, commits, issues and pull requests are in English.

[handbook-git-rules]: https://gitlab.com/zairakai/handbook/-/blob/main/policies/git-rules.md
