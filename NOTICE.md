# Notice

Secure Behaviour Change Techniques (SBCT) and the Secure Behaviour Change Ontology (SBCO) build on published work. This file records the credit SBCT owes.

## The Behaviour Change Technique Ontology and the Behaviour Change Intervention Ontology

SBCT maps to, and extends, the Behaviour Change Technique Ontology and the Behaviour Change Intervention Ontology. Both were developed by the Human Behaviour-Change Project at University College London and are published under the Creative Commons Attribution 4.0 International licence (CC BY 4.0), at https://github.com/HumanBehaviourChangeProject/ontologies.

They are described in Marques et al. (2024) and Michie et al. (2021), `marques2024` and `michie2021` in the catalogue's `references`. SBCT uses the releases recorded in `meta.source_versions` of `data/sbct-techniques.json`:

- Behaviour Change Technique Ontology: `http://humanbehaviourchange.org/ontology/bcto.owl/2026-11-10`
- Behaviour Change Intervention Ontology (upper level): `http://humanbehaviourchange.org/ontology/bcio.owl/2025-03-28`
- Repository commit: `ebf9a2d0483f38719c38322a1867e556665844f2`

From these ontologies, SBCT uses:

- **Published techniques**, which appear in each technique's `mapping.bcto` by identifier and label only.
- **COM-B components and intervention functions**, which are used as they appear in the Behaviour Change Intervention Ontology, with their identifiers in the ontology file's `vocabularies`.
- **Other identifiers** in the ontology file, where a class or value has a counterpart.

## BCT Taxonomy v1

BCT Taxonomy v1 (Michie et al., 2013; `michie2013` in the catalogue's `references`) is cross-referenced in `mapping.bcttv1` by code number only. Its labels and definitions are not reproduced in this repository.

## CyBehave's own work

Every definition, security example, caution, intervention class assignment, moment designer assignment and group in SBCT, and every SBCO class and relation that is not taken from the sources above, is CyBehave's own work.

## Independence

SBCT is independent work by CyBehave Ltd. It is not endorsed by University College London, by the Human Behaviour-Change Project or by the authors of the source ontologies.
