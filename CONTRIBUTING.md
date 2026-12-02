# Contributing to ImageDock Core

You can help by testing the alpha, reporting issues, improving the
documentation, or proposing a code change.

## Test the alpha

Follow the [installation guide](README.md#installation) to install
ImageDock Core. Tell us what you tried and where you got stuck.

## Report an issue

Open an [issue](https://github.com/Lakamark/imagedock-core/issues/new)
and include:

- Your ImageDock Core version, PHP version, and operating system.
- The steps to reproduce the issue.
- What you expected and what happened.
- A small example or the relevant error message, if available.

Use sample data you can share publicly.

## Submit a pull request

1. Fork the repository and create a branch from `main`.
2. Make your change and update the relevant tests or documentation.
3. Run these commands from the repository root:

   ```sh
   composer install
   composer check
   ```

4. Open a pull request against `main` in `Lakamark/imagedock-core`.
   Explain what changed and how you verified it.

A maintainer may need to approve the workflow before GitHub Actions
runs tests from your fork. Both the Ubuntu and Windows checks must
pass before the pull request can be merged.
