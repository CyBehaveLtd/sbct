# Secure Behaviour Change Techniques (SBCT)

[![validate](https://github.com/CyBehaveLtd/sbct/actions/workflows/validate.yml/badge.svg)](https://github.com/CyBehaveLtd/sbct/actions/workflows/validate.yml)

Secure Behaviour Change Techniques (SBCT) is a catalogue of 131 techniques for changing security behaviour, in 17 groups, built on the Secure Behaviour Change Ontology (SBCO). It is published by CyBehave Ltd. This repository is the only place the catalogue is edited.

More about SBCT, and how to use it: https://cybehave.com/sbct

## Why security needs its own

Most behaviour change science was built for health, where nobody is trying to make the person fail. Security has an opponent. Attackers design some of the moments in which people decide: the urgent call from "the bank", the invoice with new bank details, the login page that looks right. A technique that works when nobody is working against you can fail, or backfire, when somebody is.

SBCT keeps the published science and adds what security needs:

- **Who designs the moment.** Each technique says which moment it suits: one the **organisation** designs (it owns the default, the layout or the number of steps), an **ambient** one (nobody hostile designs it and there is time to think) or one an **adversary** designs.
- **A third class of intervention.** Alongside **nudge** (change the environment so the secure choice is the easy one) and **boost** (build the person's own competence), SBCT proposes **brace**: a rule decided in advance, held by a team and rehearsed, for the moment an attacker designs. Brace is a proposal under trial, not a proven method. Its techniques carry the evidence status `proposed`.
- **Cautions.** Where a technique is known to backfire in security, it says so.

The selection route is: specify the behaviour, ask who designs the moment, diagnose the barrier with COM-B, match the barrier to techniques, screen with APEASE and the cautions, then predict and pilot. The classes work together: nudge sets the defaults, boost builds the baseline, brace handles the contact.

## What this repository holds

| Path | What it is |
|---|---|
| `data/sbct-techniques.json` | The catalogue: meta, groups, techniques and references. The source of truth |
| `data/sbco-ontology.json` | The ontology: 22 classes, 24 relations and the controlled vocabularies, with their definitions |
| `data/sbct-technique.schema.json` | JSON Schema (draft 2020-12) for one technique record |
| `dist/sbct-techniques.csv` | A flat copy of the catalogue, for people. Generated, never edited by hand |
| `dist/SHA256SUMS` | Checksums of the three JSON files and the CSV. Generated |
| `src/` | A small PHP helper, so projects never hard-code a path |
| `tools/` | The validation and build tools |

## How to take it

### With Composer

```sh
composer require cybehave/sbct
```

Until the package is listed on Packagist, add the repository to your `composer.json` first:

```json
"repositories": [
    { "type": "vcs", "url": "https://github.com/CyBehaveLtd/sbct" }
]
```

Then use the helper:

```php
use CyBehave\Sbct\Sbct;

$version   = Sbct::version();      // "1.0.0"
$catalogue = Sbct::catalogue();    // the decoded catalogue
$ontology  = Sbct::ontology();     // the decoded ontology
$path      = Sbct::cataloguePath(); // also ontologyPath(), schemaPath(), csvPath()
```

The package has no runtime dependencies. Pin a release, and read the vocabularies from the ontology rather than copying them into your code.

### As files

Every [release](https://github.com/CyBehaveLtd/sbct/releases) carries the three JSON files, the CSV and `SHA256SUMS`. Check them after you download them:

```sh
sha256sum --check SHA256SUMS
```

## The record

Each technique has these fields. The ontology's `vocabularies` hold every allowed value with its definition and, where one exists, its identifier in the Behaviour Change Intervention Ontology.

| Field | Type | Notes |
|---|---|---|
| `id` | string | `SBCT:NNNN`. Stable and never reused |
| `label` | string | Unique |
| `group` | string | `SBCG:NN`, the first two digits of the id |
| `definition`, `security_example` | string | Fixed text. Show it as written |
| `intervention_class` | enum | `nudge`, `boost`, `brace` or `conventional` |
| `com_b` | array of enum | The COM-B components the technique addresses |
| `intervention_functions` | array of enum | The Behaviour Change Wheel functions it serves |
| `moment_designer` | enum | `organisation`, `ambient` or `adversary` |
| `timing` | array of enum | `before`, `at` or `after` the decision |
| `typical_sources` | array of enum | Who usually delivers it |
| `champion_deliverable` | boolean | True when a Security Champion is among the sources |
| `shield_stage` | enum | `intervene`, `embed` or `diffuse` |
| `mapping` | object | `match` (`closeMatch`, `broadMatch`, `relatedMatch` or `none`), `bcto` (published techniques by id and label) and `bcttv1` (BCT Taxonomy v1 code numbers only) |
| `cautions` | string or null | Where the technique is known to backfire in security |
| `evidence` | object | `status` (seven values, defined in the ontology) and `references` (keys into the catalogue's `references`) |
| `status` | enum | `draft`, `reviewed`, `validated` or `deprecated` |

If you show SBCT in a product:

- Show the definition and example as written. People may add their own notes beside a technique, but not edit its text.
- Show the caution wherever a technique can be chosen.
- Show the evidence status wherever a technique is recommended. "Not yet assessed" is a valid status.
- Describe brace techniques as proposed, never as proven.
- Carry the credit line below wherever technique content leaves your product.

## Versions

SBCT uses [semantic versioning](https://semver.org). The version is in `meta.version` of both JSON files, and each release is tagged `vX.Y.Z`.

- **Patch** (1.0.x): wording, examples, cautions, evidence and references.
- **Minor** (1.x.0): new techniques, new groups and new optional fields.
- **Major** (x.0.0): a removed or renamed field, a changed enum, or any change a consumer must write code for.

An identifier is never changed and never reused. A technique that is withdrawn is marked `deprecated` and stays in the file. Every release has a dated entry in [CHANGELOG.md](CHANGELOG.md) that lists the techniques added, reworded or deprecated, by id.

## Checks

```sh
composer install
composer check   # validates the data and dist/ against every rule
composer test    # tests the helper and the tools
composer build   # regenerates dist/ after a change to data/
```

`composer check` fails with a clear message if a technique does not match the schema, an id or label is repeated, a group or count is wrong, a value is not in the ontology's vocabularies, a reference or mapping is malformed, a text field contains an en or em dash, the catalogue and ontology disagree on their meta, or `dist/` is out of date. Every push and pull request runs it.

## Licence and credit

The data and the documents are licensed under the [Creative Commons Attribution 4.0 International licence](LICENSE) (CC BY 4.0). The code in `src/` and `tools/` and the workflows are licensed under the [MIT License](LICENSE-CODE).

Wherever you use or share technique content, including in an export, a report or an API response, include this credit:

> Secure Behaviour Change Techniques (SBCT) v1.0, (c) 2026 CyBehave Ltd, https://cybehave.com/sbct, licensed under CC BY 4.0.

Say if you changed it. To cite SBCT, use [CITATION.cff](CITATION.cff) or the "Cite this repository" button on GitHub.

## What it builds on

SBCT maps to, and extends, the Behaviour Change Technique Ontology and the Behaviour Change Intervention Ontology, developed by the Human Behaviour-Change Project at University College London and published under CC BY 4.0. Published techniques appear by identifier and label. BCT Taxonomy v1 is cross-referenced by code number only. Every definition, example, caution, class assignment and group is CyBehave's own work. SBCT is independent and is not endorsed by University College London or the ontologies' authors. [NOTICE.md](NOTICE.md) gives the full credit and the releases used.

## Raise an issue

Corrections and challenges are welcome. Use the [Correction or challenge](https://github.com/CyBehaveLtd/sbct/issues/new/choose) form, and give the technique id, what is wrong and your evidence. Pull requests that change the data are not accepted for now: [CONTRIBUTING.md](CONTRIBUTING.md) explains why. To report a security problem privately, see [SECURITY.md](SECURITY.md).

## Status

Version 1.0.0 is the first public release. It was drafted with AI assistance and has not yet been validated: every technique has the status `draft`. Security evidence has been assessed for 21 of the 131 techniques. Of those, 8 have been checked against a security study (for 2, the study found no benefit from the common form of the technique), 1 has support from outside security for one of its components, and the 12 brace techniques are rated `proposed`. The other 110 are marked "not yet assessed": they are established in health and other fields, and their transfer to security is assumed, not shown. Challenges are welcome and will shape the next releases.
