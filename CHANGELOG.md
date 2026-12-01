# Changelog

## Unreleased

- omnisense/omnibase 8.0 too (`^7.2|^8.0`), which moved the demonstration out of the core into omnibridge/demo: the
  pack does not require it, it suggests it. Its demonstration accounts (`src/Demo`) are declared where the package is
  installed and left out otherwise - `config/services.php` loads them only when `Base\Demo\DemoAccountProviderInterface`
  exists, and Symfony never loads an excluded class -, so `composer remove omnibridge/demo` leaves the pack working.

## 3.0.0

Doctrine is the site's choice: the bundle requires no Doctrine package and runs on omnibridge/eloquent as on
omnibridge/doctrine (omnisense/omnibase 7.2, omnibridge/symfony 3.2).

- `doctrine/orm` and `doctrine/doctrine-bundle` leave `require`; they stay in `require-dev` for the Doctrine half of
  the suite. A site on Doctrine requires them itself, with `omnibridge/doctrine`; one on Eloquent requires
  `omnibridge/eloquent`. `doctrine/collections` (the entities' collections, no ORM) is required;
  `omnisense/omnibase` `^7.2`, `omnibridge/symfony` `^3.2`.
- The practice's entities (`src/Practice/Entity`) and the profession's own (`src/Lawyer/Entity`...) are declared for
  the chosen profession alone through `base.entity_folders` in place of Doctrine mappings (`LegalPractice`,
  `LegalLawyer`... - their aliases with them), so they exist on Eloquent too; before, a site without DoctrineBundle had
  none of them.
- Tested without Doctrine: `tests/WithoutDoctrineTest` boots a lawyer's site on `Base\Testing\PackageKernel`,
  Doctrine's namespaces absent, makes the schema with `omnibridge:schema:create` (no other profession's table) and
  writes and reads a field of practice.

## 2.0.0

omnibase/legal: the legal professions on omnibase/office, a bundle and a profile for each - a lawyer's firm, a notary's office, a jurist - on omnisense/omnibase 7.0's agnostic repositories (the finder language), any persistence behind them.
