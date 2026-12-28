# Security policy

## Reporting a problem privately

If you find a security problem in this repository, please report it privately through GitHub: open the [Security tab](https://github.com/CyBehaveLtd/sbct/security) and choose **Report a vulnerability**. Only CyBehave's maintainers can see the report. Please do not open a public issue for it.

Examples of what to report this way:

- a release asset that does not match its `SHA256SUMS`, or a release you think was not published by CyBehave
- a weakness in the workflows in `.github/` that could let someone change a release
- a problem in the PHP helper in `src/` that could affect a project that uses it

We will acknowledge your report and keep you informed while we fix it.

## Not security problems

A technique you think is wrong, or a mapping or evidence rating you disagree with, is a correction, not a security problem. Please raise it as an ordinary issue: see [CONTRIBUTING.md](CONTRIBUTING.md).

## Supported versions

Only the latest release is supported. Fixes are published as a new release.
