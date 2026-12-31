# Changelog

Every release of Secure Behaviour Change Techniques (SBCT) is listed here, newest first. Each entry names the techniques added, reworded or deprecated, by id. Versions follow the rules in the [README](README.md#versions).

## [1.2.0] - 2026-12-31

Adds one technique and one secure behaviour, and two findings from the first monthly literature review. Everything else is unchanged.

### Added

- `SBCT:0308` Inoculation against a manipulation technique, a boost in SBCG:03 Knowledge and skills. It forewarns people about a named manipulation technique, such as false urgency, and shows a weakened example before they meet it. Evidence `component` (banas2010, vanderlinden2026), both outside security.
- `SB:0206` Never paste and run commands a page or message gives you, in SBD:02 Phishing and social engineering, for fake fix and fake CAPTCHA lures (MITRE ATT&CK T1204.004). It links to SBCT:1501, SBCT:0304, SBCT:0308, SBCT:0904 and SBCT:1602, and cites ferreira2015 and williams2018 on persuasion in phishing. It has no `legacy_id`: there is no CyBehave Heroes behaviour for it yet.
- Links from SB:0203 and SB:0205 to SBCT:0308, both supporting and not assessed.
- References `jin2026` and `vanderlinden2026`, each checked against Crossref.

### Changed

- `SBCT:0904` Restrict the risky option: the caution adds that an imposed block can lower belief that the threat is real (Jin & Kay, 2026, online experiments). Its evidence status is unchanged.
- The SB:0608 link to SBCT:1204 cites jin2026 and notes that mandating training without choice lowered belief in the threat. Its evidence status is unchanged.
- The credit line names v1.2, and the ATT&CK source date is 2026-12-31.
- 49 references are rewritten in APA 7 form from their Crossref records: every author (no "et al."), the volume, issue and pages or article number, and the full title. Two stray footnote marks in titles (bulgurcu2010, johnston2015) are removed. No reference key, DOI or URL changes. The four references with a URL and no DOI already listed every author and are unchanged.

### Deprecated

- None.

## [1.1.1] - 2026-12-28

Moves the catalogue's web address to https://cybehave.com/sbo, the one page that now holds the techniques and the secure behaviours. The old addresses, /sbct and /secure-behaviours, redirect there. No technique, behaviour, link or field changes.

### Changed

- The web address in `meta.cite_as` and `meta.attribution_required` of all three data files is https://cybehave.com/sbo. The credit line is otherwise unchanged: it still names SBCT v1.1.
- The `homepage` in `composer.json`, the `url` in `CITATION.cff`, the README and the issue template point at https://cybehave.com/sbo.
- The README's example credit line names v1.1, not v1.0.

### Added

- None.

### Deprecated

- None.

## [1.1.0] - 2026-12-28

Adds the Secure Behaviours (SB) catalogue: the security behaviours that the techniques are meant to change, with ranked, evidenced links from each behaviour to the techniques that suit it.

### Added

- Technique links for all 39 behaviours: 168 ranked links to 75 SBCT techniques, each with a COM-B driver, a fit (primary, supporting or caution) and its own link evidence. Most links are not assessed; links to brace techniques are proposed; the few phishing links that a field study bears on carry that study, and simulated phishing links carry its negative finding.

- `data/secure-behaviours.json`: 39 secure behaviours in 6 domains, `SB:0101` to `SB:0608`, each with its actor, decision moment, who designs the moment, target, frequency, primary COM-B driver, contagion, whether a colleague can see it, threats (MITRE ATT&CK Enterprise v20 ids, where one clearly fits), measures and references. Each keeps its CyBehave Heroes id as `legacy_id`.
  - SBD:01 Authentication and access: `SB:0101` to `SB:0107`
  - SBD:02 Phishing and social engineering: `SB:0201` to `SB:0205`
  - SBD:03 Data handling: `SB:0301` to `SB:0308`
  - SBD:04 Device and endpoint: `SB:0401` to `SB:0406`
  - SBD:05 Incident awareness and reporting: `SB:0501` to `SB:0505`
  - SBD:06 Team and security culture: `SB:0601` to `SB:0608`
- `data/secure-behaviour.schema.json`: the JSON Schema for one behaviour record and its technique links.
- In the ontology: the classes `SBCO:BehaviourDomain` and `SBCO:TechniqueSuitability`, the relations `SBCO:inDomain` and `SBCO:suitsBehaviour`, and the vocabularies `actor`, `frequency`, `contagion`, `measure_type`, `fit` and `behaviour_status`.
- 37 references used by the behaviours, in the one shared references list. Each was checked against Crossref or the publisher's page.
- The behaviour checks in `composer check`, and the two new files in `SHA256SUMS`.

### Changed

- Every technique's `status` is `published`. The `technique_status` vocabulary and the schema enum are now `published` and `deprecated`; `draft`, `reviewed` and `validated` are gone. How well a technique is supported is its `evidence.status`, never its `status`. Under the rules in the README a changed enum is a major change; it is released in 1.1.0 by decision, and is the one exception. Code that validates records against the 1.0.0 schema must use the 1.1.0 schema.
- `meta.status`, `meta.ai_assistance`, `meta.cite_as` and `meta.attribution_required` are reworded.

### Reworded

- The cautions of five brace extension techniques: `SBCT:1507` Refusal script, `SBCT:1509` Licence to stop, `SBCT:1510` Shared verification phrase, `SBCT:1511` Rehearsal cadence, `SBCT:1512` Clean exit.

### Deprecated

- None.

## [1.0.0] - 2026-12-28

First public release of the catalogue and of the Secure Behaviour Change Ontology (SBCO).

### Added

- 131 techniques in 17 groups, `SBCT:0101` to `SBCT:1707`:
  - SBCG:01 Goals, plans and commitments: `SBCT:0101` to `SBCT:0108`
  - SBCG:02 Monitoring and feedback: `SBCT:0201` to `SBCT:0206`
  - SBCG:03 Knowledge and skills: `SBCT:0301` to `SBCT:0307`
  - SBCG:04 Consequences and risk: `SBCT:0401` to `SBCT:0409`
  - SBCG:05 Social influence and norms: `SBCT:0501` to `SBCT:0509`
  - SBCG:06 Social support: `SBCT:0601` to `SBCT:0604`
  - SBCG:07 Prompts, cues and timing: `SBCT:0701` to `SBCT:0708`
  - SBCG:08 Choice architecture and defaults: `SBCT:0801` to `SBCT:0809`
  - SBCG:09 Friction and environment: `SBCT:0901` to `SBCT:0910`
  - SBCG:10 Practice, habit and routine: `SBCT:1001` to `SBCT:1007`
  - SBCG:11 Incentives and recognition: `SBCT:1101` to `SBCT:1107`
  - SBCG:12 Sanctions and accountability: `SBCT:1201` to `SBCT:1206`
  - SBCG:13 Identity, framing and self-belief: `SBCT:1301` to `SBCT:1308`
  - SBCG:14 Attention, emotion and load: `SBCT:1401` to `SBCT:1407`
  - SBCG:15 Adversarial contact (brace): `SBCT:1501` to `SBCT:1512`
  - SBCG:16 Reporting, error and recovery: `SBCT:1601` to `SBCT:1607`
  - SBCG:17 Diffusion and network: `SBCT:1701` to `SBCT:1707`
- The ontology: 22 classes, 24 relations and the controlled vocabularies.
- The JSON Schema for one technique record, the CSV copy and `SHA256SUMS`.
- The validation and build tools, and the PHP helper for Composer.

### Reworded

- None.

### Deprecated

- None.
