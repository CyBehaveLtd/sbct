# Contributing

Thank you for looking closely at Secure Behaviour Change Techniques (SBCT). Corrections and challenges make the catalogue better, and they are welcome.

## Raise an issue

If a technique is wrong, unclear, badly mapped, missing a caution, or rated on evidence you think is weak or out of date, please [open an issue](https://github.com/CyBehaveLtd/sbct/issues/new/choose) using the **Correction or challenge** form. It asks for:

- the technique id, for example `SBCT:0702`
- what is wrong, and what you think it should say
- the evidence: a study, a report or your own field experience, with a reference or link where there is one

Questions about how to use SBCT, and ideas for new techniques, are welcome as issues too.

## Pull requests that change the data

For now, we do not accept pull requests that change the files in `data/`. CyBehave has to hold the rights in every definition, example and caution in the catalogue, so we write each change ourselves and credit the issue that prompted it. Please raise an issue instead: it gets the same attention, and you will be credited in the changelog unless you ask us not to.

Pull requests that fix the tools, the workflows or the documents are welcome. Please run `composer check` and `composer test` before you open one.

## How changes are released

Each release has a dated entry in [CHANGELOG.md](CHANGELOG.md) that lists the techniques added, reworded or deprecated, by id. The [README](README.md#versions) explains how version numbers are chosen.

## Conduct

Be courteous and specific. Challenge the technique, not the person.
