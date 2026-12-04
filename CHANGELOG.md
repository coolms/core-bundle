# Changelog

All notable changes to `coolms/core-bundle` are recorded here.

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).
Versioning is described in the [CoolMS contributing guide](https://github.com/coolms/.github/blob/develop/CONTRIBUTING.md)
-- read it before assuming what a major number means here.

!! Entries dated before 2026-09-01 were **reconstructed** from tags and commit
history when this file was created. Every entry after that is written in the
same commit as the change it describes.

## 2.0.0-alpha9 - 2026-10-29

### Added

- `coolms_core.transaction.unscoped_messages`: message classes, and their subclasses, whose handling is not one unit
  of work. It is for a handler that talks to another system between its writes, such as a mailbox sync fetching
  batch after batch: no transaction stays open across that conversation, and each `transactional()` call inside the
  handler is a unit of its own. The default is none. A name that is no class or interface stops the container
  build: it would match nothing, and its messages would be one unit again.
- `Install\InstallQuestionInterface`: something `coolms:install` asks the installation, contributed by the module the
  answer belongs to (the application's base URL, for one). Each question is a command option, `--<option>`, for an
  unattended install, and is asked when the install runs interactively. A given answer's shape is checked before
  anything is installed, so a malformed one refuses with nothing done. Answers are applied after the installers,
  because what makes an answer acceptable may only exist then. A given answer replaces one already set; an
  unanswered question is asked again after a refusal, and an empty answer skips it. An answer refused after the
  install fails the command, saying the install itself completed and how to set it later. Two questions on one
  option, or one on an option the console already has, stop the command with a sentence naming both. A question
  is never for a secret: the answer is echoed and stands on the command line. Tagged `coolms.install_question` by
  autoconfiguration; `InstallCommand` takes them as its last argument, set by name in `CoreServicesPass`.

### Changed

- **`coolms:retention:prune` is a dry run unless `--execute`.** It deleted by
  default, with `--dry-run` opt-in. Under `--no-interaction` it now refuses to
  act (exit 2) without `--force`; interactive, it asks, and the default is no.
  `--dry-run` is still accepted and wins over `--execute`. The scheduled
  `retention.prune` handler calls the runner, not the command, so scheduled
  retention is unchanged.
- Every report says "N of M" per pruner and in total. M is the population a
  pruner counts through `coolms/core`'s `RetentionPopulationInterface`, and
  "unknown" for one that does not implement it -- in which case the dry run
  exits 2, unevaluable, never a clean 0.

## 2.0.0-alpha8 - 2026-10-22

### Changed

- Requires `coolms/core` 2.0.0-alpha5 and `coolms/core-application` 2.0.0-alpha4: the commit owners
  implement `UnitOfWorkInterface` and `UnitOfWorkOwnerInterface`, and the dashboard endpoints use
  `PersonalDashboardLayoutsInterface`, `NoPersonalDashboardLayouts` and their two exceptions, which
  earlier alphas of those packages do not have.

### Added

- One commit owner per request, message handler and console command (`coolms_core.transaction`, `mode` off by
  default): `Transaction\HttpUnitOfWorkOwner` (commit on success; discard on an exception or a status of 400 or
  above; a failed commit answers 500), `Transaction\ConsoleUnitOfWorkOwner` (by exit code; `unscoped_commands` for
  long-running ones), `Transaction\MessageUnitOfWorkMiddleware` (a message received from an asynchronous transport
  is one unit; a sync-transport message is its caller's work) and `Transaction\HoldAsyncDispatchMiddleware` (an async
  dispatch inside a unit is sent after its commit, dropped on a discard). The application provides the
  `UnitOfWorkOwnerInterface` service and names the two middlewares in its bus.
- Requires `symfony/messenger`.

### Changed
- Dashboard arrangements are each person's own. `PUT` and `DELETE
  /dashboard/layout` save and drop the signed-in person's arrangement through
  `coolms/core-application`'s `PersonalDashboardLayoutsInterface` instead of
  writing `config/modules`, so they need a sign-in rather than `ROLE_ADMIN`.
  Both name the version the client read in `If-Match`: an arrangement changed
  since answers 412 and nothing is written; one that names no version is
  applied; one naming several versions answers 412 rather than being read as
  naming none. The answer carries the new version as a strong `ETag`, and its body
  is `{"version": "..."}` (`storedAt` is gone). An unknown widget or a
  dashboard id that is not a plain token answers 422; an installation that
  keeps no personal arrangements answers 501.
- `GET /dashboard/widgets` answers the version of the person's arrangements as
  a strong `ETag`, read before the arrangement, with `Cache-Control: no-store,
  private`, and its body gains `canArrange`.

### Added
- `PersonalDashboardLayoutsFallbackPass`: binds `NoPersonalDashboardLayouts`
  when no module answers the port, so the platform compiles without a
  per-person store and every dashboard is the module default.
- `EventListener\DashboardVersionAnswer`, `Http\IfMatchVersion` and the
  processors' shared `DashboardLayoutWrite`.

## 2.0.0-alpha7 - 2026-10-17

### Changed
- Requires coolms/core 2.0.0-alpha4 or later. The master key ring and the UI
  entry catalogue this release registers implement interfaces that coolms/core
  first ships in 2.0.0-alpha4; an earlier coolms/core installed beside it
  would leave the container unable to compile.
- Requires coolms/core-application 2.0.0-alpha3 or later. Its 2.0.0-alpha1
  autoloads under another namespace and its 2.0.0-alpha2 lacks the config
  and liveness classes this bundle imports, so an earlier one installed
  beside this release would leave classes undefined.

### Fixed
- The extension registers every service its aliases point to. Four aliases
  named classes nothing registered -- the secret store (`env` and `vault`
  drivers), the master key ring, the UI entry catalogue and the label
  resolver -- so an application that installs the bundle without its own scan
  of the package failed to compile as soon as anything asked for one of them.
- The extension registers coolms/rql's `RqlParser` and `RqlExpressionParser`,
  and `RequestRqlParser` over them, which bundles above this one ask for.
- A test kernel with this bundle alone, every alias made public, compiles and
  resolves each one.

### Security
- An unhandled server error (500) answers `"detail": "Internal Server Error"`
  in every environment. Until now its `detail` was the exception's own
  message, which may name a file, a query or a host; the message goes to the
  log only.
- A client error (400, 422) keeps its message only when its exception says
  the message is meant for the client: an `InvalidInputExceptionInterface`,
  or a `TranslatableExceptionInterface` (translated, as before). A plain
  `InvalidArgumentException` or `DomainException` answers its status text
  (`Bad Request`, `Unprocessable Content`), and its message is logged.

## 2.0.0-alpha6 - 2026-10-07

### Deprecated
- The old host contract names in the app-config manifest's `ui` section:
  `console` (now `admin`) and `desk` (now `workspace`), as keys of `contracts`
  and `hosts` and as the second `modules` row of each matched entry. They are
  emitted beside the new names only while coolms/core keeps its aliases, and
  are removed with them. Read `admin` and `workspace`.

### Changed
- The app-config manifest's `ui` section names the host contracts canonically:
  `admin`, `workspace`, `site` (coolms/core renamed `console` and `desk`). While
  the old names are deprecated aliases, each is ALSO emitted beside its new one:
  a key in `contracts` and `hosts` with the same value, and a second row in
  `modules` for each matched entry. A host built before the rename, which asks
  for `console`, still finds every module it found before. Nothing is removed
  from the section; the additions go when the aliases do. Needs the coolms/core
  release that carries `Ui\ContractName`.
- `/public-options/{source}` (OptionResource) is marked `documented` in its extra
  properties; it was `public_api`. The marker puts an operation in the published API
  document and says nothing about access, and "public" read as "no token needed".
  An application that still reads only `public_api` stops documenting this operation.
- `coolms_core.secret_store.filesystem` is now `secret_store.key_ring`, and its
  two parameters are `coolms.secret_store.key_env` /
  `...previous_key_env` (they were `fs_*`). The node only ever configured the
  master KEY RING once the sealed file left this package, and a node named
  after a file that is not here is a name that lies.
- `coolms_core.secret_store.driver`: the `filesystem` value is now `stored`,
  and selects the service id `coolms.secret_store.stored` rather than a class
  this package holds. `env` (the default) and `vault` are unchanged: both read
  secrets kept OUTSIDE the application, which is why they remain the
  platform's. A host that selects `stored` without a module registering that
  id fails to compile naming the id.

### Removed
- The STORED secrets: `Secret\EncryptedSecretsFile`, `Secret\FilesystemEncryptedStore`,
  `Secret\SecretsFileKind` and the `coolms:secret:set` / `:remove` / `:list`
  commands, with their four tests. Sealing, the key ring and the rotation
  sweep are a platform capability and stay; what is STORED is operator
  configuration, so the module that keeps it owns the file it is kept in. In
  CoolMS that is Settings, which registers `coolms.secret_store.stored` and
  keeps the values sealed exactly as before, at the same path.
- `coolms_core.secret_store.filesystem.path`: the file is no longer this
  package's to place. `key_env` and `previous_key_env` stay -- they name the
  master KEY RING, which every sealed value shares.
- The config-store wiring: the `FileConfigWriter` / `DbConfigWriter`
  registrations, the `coolms.core.config_writer` chain and the
  `ConfigWriterInterface` alias. The read half (`ChainedConfigLoader` ->
  `ConfigLoaderInterface`) is unchanged.
- The outbox wiring: the relay heartbeat and its pool pass, the in-process
  publisher, `coolms:outbox:relay` and `coolms:outbox:prune`, the `outbox`
  configuration block and the two retention parameters. The platform's
  contracts for outbound messages remain in `coolms/core`; the machinery that
  keeps rows and relays them belongs to whatever installs it.

### Added
- `DependencyInjection\Compiler\ConfigStoreFallbackPass`: makes the config
  STORE optional the way `TranslationCatalogueFallbackPass` makes the I18n
  catalogue optional. A module that owns operator configuration aliases
  `ConfigWriterInterface` and `ConfigOverrideReaderInterface` in its own
  Extension; this pass supplies the platform's own answers only when nobody
  has. A pass rather than a check in the Extension, because this bundle loads
  before the modules' and would otherwise always win.
- `Ui\UiEntryCatalog`: the modules' UI entries, read from every registered
  bundle's and the application's `config/modules/<id>/ui.yaml` (the roots the
  navigation loader walks); a malformed file refuses the whole catalogue by
  name. `Ui\UiApiManifestContributor`: the `ui` section of the API manifest --
  the contracts in force (`contracts`), which installed theme implements each
  (`hosts`), and the entries the matcher accepted against them (`modules`),
  which is what a host mounts. `coolms:install` runs the same match before it
  writes anything and refuses a module whose range the implementing theme's
  version does not include, by name (the platform rule: hosts implement
  contracts, modules offer entries).
- `Outbox\CachedRelayHeartbeat`: the relay's heartbeat in a cache pool -- one
  key, the latest beat, overwritten each pass, with a one-hour lifetime so a
  stopped relay lapses to "none" rather than dating from last week. The pool is
  the new `core.outbox.heartbeat_pool` option (default `cache.app`), bound by
  `RelayHeartbeatPoolPass`; set it to a pool the relay's container and the
  doctor's both reach (a shared Redis pool), because the filesystem default
  reads "no heartbeat" from every container but the relay's.
- `coolms:doctor` (`Console\DoctorCommand`): asks every registered liveness probe
  and prints each dependency's state beside the question that produced it.
  Exit code is the alert -- SUCCESS only when no required dependency is silent --
  and `--json` carries `failingRequired` plus a row per dependency for a monitor
  or a session hook to read.
  A run with NO probes registered reports FAILURE rather than "0 failing": a
  doctor that was asked nothing has established nothing, and reporting health
  there would repeat the very silence it exists to break.
- The Core extension auto-tags `CoolMS\Core\Health\LivenessProbeInterface` as
  `coolms.diagnostics.probe`, beside the retention pruners, so a module's probe
  needs no wiring beyond implementing the interface.

### Added
- `coolms:outbox:relay --status`: publishes nothing, prints the undelivered
  backlog (unpublished rows, rows unpublished for more than a minute, the
  oldest row's age) and exits 1 when any row has waited longer than a minute --
  the number that should be zero while a relay runs, for any monitor to watch.
  Requires the persistence adapter to provide `OutboxBacklogInterface`.

### Changed

**`coolms:install` derives its order from what installers declare.** Both
phases are sorted by `CoolMS\Core\Install\InstallOrder` (core, unreleased)
instead of being iterated in registration order -- which was alphabetical, and
which put the installer creating the VFS core structure sixth of seven. A
prerequisite nothing provides, or a cycle, refuses before the first installer
runs and before the secrets step has written a master key to disk. The module
phase is sorted with the structure phase's provisions treated as satisfied: four
VFS installers sit in both phases. Requires core with `InstallOrder::provisionsOf()`.

An installer that declares nothing is unaffected. The eight `priority`
attributes on `coolms.module.installer` tags in the application were never
read -- the compiler pass the comment named was never written -- and the
comment no longer names it.

### Added

- Declares `support` -- `issues` and `source` -- so a page imported from this
  package, and the catalogue, know where a correction is filed. Packagist filled
  the gap from GitHub when the manifest was silent; the declared field is the
  one that holds on any registry.
- `StructureInstallerInterface` is autoconfigured onto the structure-phase tag
  (`coolms.vfs.installer`, named for the VFS because every structure installer
  used to be one). A structure installer that creates no directory -- the one
  seeding the system users the VFS installers require -- implements Core's
  contract alone and is collected. A class implementing both interfaces is
  tagged once.

**`coolms:secret:rotate`, and the key ring behind every reader.** The master
key can be rotated without an outage: set the new key as the current one and
the old key as the PREVIOUS one (`coolms_core.secret_store.filesystem.previous_key_env`,
default `COOLMS_SECRET_MASTER_KEY_PREVIOUS`), and every sealed value stays
readable while the command re-seals what is still under the old key. It reads
every value of every registered kind -- a marker names the form a value was
written in, never the key, so only opening it can say -- and reports three
numbers per kind: under the current key, under the previous key, under
neither. The window is closed when every kind reports zero under the previous
key; the exit status says so (0 closed, 1 open), a measurement rather than a
judgement. Idempotent and resumable: a value under the current key is skipped
whatever its form, so a second run re-seals nothing. `--dry-run` counts and
writes nothing. The command never removes the previous key: retiring it from
the runtime is the operator's act, and retiring it from the vault waits on
which backups must stay restorable.

`Secret\EnvMasterKeyRing` is the ring read from the environment (a set-but-broken
previous key is refused by name, never ignored); `Secret\KeyRingSealer` is the
one codec every reader now shares, writing `enc:v2:<key id>:base64(nonce || box)`
and reading that, the earlier `enc:v1:` form and bare base64, trying the named
key first and then every other held key; `Secret\SealedValueSweep` is the sweep
a kind runs. `Secret\EncryptedSecretsFile` reads and writes through the sealer
(a file written before key ids still loads) and `Secret\SecretsFileKind` is
the secrets file as a kind. Kinds are collected by autoconfiguration on
`CoolMS\Core\Secret\SealedKindInterface` (tag `coolms.secret.sealed_kind`),
declared by the extension so the contract package stays container-free.
Requires core with the ring contracts (unreleased). `ext-sodium`, which this
package has always used, is declared.

## 2.0.0-alpha5 - 2026-09-09

### Added

**`ConfigCacheWarmer` has tests.** It validates every module config file and had
none, which is how a config type went missing from `KNOWN_TYPES` and warned on
every `cache:clear` while being the one type nothing checked. The suite is driven
off the constant itself, so adding a type cannot add an untested one, and it
pins one measured edge: PHP represents a YAML sequence and a mapping both as
`array`, so a list-shaped file is reported as missing its `type` key rather than
as not being a map.

This covers behaviour released in 2.0.0-alpha4. Tests are shipped rather than
export-ignored in this package, so it reaches consumers.

### Changed

!! **The namespace nests under the domain root: `CoolMS\CoreBundle\` becomes
`CoolMS\Core\Bundle\`.** The package name is unchanged. Every layer in a family
now carries a segment equal to its suffix, and the domain package keeps the root
prefix.

This release also follows the application tier's rename to
`coolms/core-application`.

- The option resource no longer publishes its class docblock into the API
  description.
- The secret backends are named for what they are rather than for the slices
  that built them.
- Comments, docblocks and changelogs are ascii.

## 2.0.0-alpha4 - 2026-09-07

### Fixed

**`coolms:install` no longer writes a master key the web server cannot read.**
The generated key file is `0600`, which makes ownership the only thing between
the key and the process that reads it back -- and the writer is frequently not
that process. Under `docker compose exec` the console runs as root while
php-fpm workers drop to `www-data`, so the file landed `0600 root:root` and
`Dotenv` threw on every subsequent request, before the kernel booted. php-fpm
served that fatal as **HTTP 200**, so nothing downstream looked wrong.

The key is now written owned by the user that will read it, still at `0600`.
That user comes from `core.secret_store.key_file_owner`, which defaults to the
`COOLMS_FILE_OWNER` environment variable. When the install runs as root and no
reader is configured, `coolms:install` **refuses before writing anything** and
says what to set -- a refusal that had already created the file would have
caused the exact breakage it refuses to cause. Running as a non-root user is
unaffected: the file is owned by the writer, who is the reader.

Measured on a clean clone of `coolms/coolms` following its documented install,
2026-09-07.

One limit, stated rather than discovered: detecting that the install is running
as root needs `ext-posix`, which is optional. Where it is absent the check does
not run and a configured reader is not applied -- so a host that serves through
php-fpm without that extension keeps the old behaviour.

**`ConfigCacheWarmer` now knows the `settings` config type.** The
runtime module-settings tier writes
`config/modules/generated/settings/<key>--<scope>.yaml`, and `settings` was
absent from `KNOWN_TYPES`. Two consequences, and the second is the one that
matters: every `cache:clear` logged
`unknown config type "settings"` once per saved setting, and no settings file
was validated by anything at all. The warning was the only signal that a whole
config type was unchecked, and it read as noise.

### Changed

**`ConfigCacheWarmer::KNOWN_TYPES` is public.** An application cannot otherwise
assert that the types on its own disk are types this warmer recognises, and a
guard that copies the list is a second list that will drift. The package cannot
know which types an installation uses, so that check belongs to the
installation -- and it needs somewhere to read the authority from.

!! The class docblock no longer repeats the list. It named five types while the
constant held eight, so it documented a validator that had not existed for some
time.

## 2.0.0-alpha3 - 2026-09-04

### Fixed

**Declares `symfony/process`.** `RemoveModuleCommand` builds the container in
a subprocess to check that removal did not break it -- `new Process([PHP_BINARY,
$console, 'about'], ...)` -- and the package never declared the component.
`coolms:module:remove` therefore fatals on a class-not-found in any
application that does not happen to have `symfony/process` for its own
reasons.

!! Invisible here because the CoolMS application requires it directly, and
invisible to CI because the package installs perfectly without it -- nothing
is missing until the command runs. Found by resolving the package alone from
its tag and checking every `use` in its own `src/` against the result.

The third instance of one defect: `symfony/translation-contracts` without
`symfony/translation` in 2.0.0-alpha2, `symfony/config` undeclared across the
three themes, and now this. A manifest omission is invisible in any
application that supplies the missing piece, and every application these
packages have been installed into supplies everything.
## 2.0.0-alpha2 - 2026-09-03

### Fixed

**`coolms:install` no longer reports success after installing nothing.** It
printed two empty sections and `[OK] Installation complete.` when the
application registered no structure installers and no module installers --
so an installation that did nothing was indistinguishable from one that did
everything, and the symptom was the *absence* of an error.

It now states its denominator (`VFS structure -- 7 installer(s)`,
`Module data -- 22 installer(s)`) and refuses, with a non-zero exit, when
both sets are empty. The message names the two causes worth checking: no
CoolMS module registered in `config/bundles.php`, or bundles registered
whose services are not -- the `coolms/*` packages do not register their own
and the consuming application must.

**`coolms:install` under `APP_ENV=test` wrote to a file that environment
never reads.** Symfony skips `.env.local` under `test` on purpose, so a test
run does not depend on one developer's machine -- which makes it the one
file a test-environment install must never write to. The installer appended
a master key to it anyway, and on a machine where two keys already disagreed
that made a third. `MasterKeyProvisioner::envFilePath()` now resolves the
env file the current environment actually reads, and every message names
that file rather than assuming `.env.local`.

**A failing module uninstaller logged an undefined variable.**
`ModuleArtifactRemover` logged `'module' => $module` inside a loop over
`$this->uninstallers`, where no `$module` exists; it now logs
`$uninstaller->moduleName()`. Only reachable when an uninstaller throws,
which is why nothing had caught it.

### Changed

- `RemoveModuleCommand` no longer takes a `string $env` constructor
  argument. Consumers binding it can stop.
- Static-analysis corrections with no behaviour change: duplicated docblocks
  merged in `ModuleArtifactRemover`, `list<>` normalisation in
  `DisabledBundles`, `InstallManifest` and `ModuleCatalog`, a
  `BundleInterface` guard in `ModuleConfigFiles`, and a `glob()` false-result
  guard in a test.
## 2.0.0-alpha1 - 2026-09-01

**A pre-release. It carries no compatibility promise**, which is the honest
statement of where the platform is: the shape is still moving, and a stable tag
would be a promise that cannot be kept yet.

Composer will not install it under default stability. Set

```json
"minimum-stability": "alpha",
"prefer-stable": true
```

in your root `composer.json`, then:

```
composer require coolms/core-bundle:^2.0 coolms/core-doctrine:^2.0
```

`prefer-stable` keeps every other dependency of yours on its newest stable
release, so this loosening applies to what actually needs it and nothing else.

!! **The adapter is part of the command, not an extra.** `coolms/core-bundle`
reaches `coolms/core-application`, which requires a persistence implementation -- a
virtual package: nothing provides it until you choose an implementation, and
Composer reports the virtual name, which reads like a broken package rather
than a missing argument.

!! **A per-package flag is not enough here.** `composer require
coolms/core-bundle:^2.0@alpha` admits the alpha of the package it names and
**nothing behind it**, so the siblings this one pulls in still fail to resolve.
Composer reports it against the sibling, not against what you asked for.

A bare `composer require coolms/core-bundle` is worse than wrong, it is
quietly wrong: it resolves **successfully** to v1.0.1, which is not merely the
previous generation but two releases below that generation's own newest stable
(v1.0.3). Composer backtracks past every release that declares `coolms/core-
module` -- nothing provides its persistence implementation -- until something
resolves, and then reports success.

Releases are suspended while development is moving fast and there are no
external consumers of these packages. This tag establishes the baseline the
documentation describes; nothing follows it until somebody outside the project
installs one, at which point the release policy resumes.

### Removed: `getOptionalBundles()` and the `VENDOR` constant

Both were surface that looked like mechanism and did nothing.

`getOptionalBundles()` was documented as declaring soft dependencies -- bundles
whose absence a module degrades gracefully without. Measured before removing it:
**five bundles overrode it and nothing ever called it.** `boot()` consults
`getRequiredBundles()` and only that, so a soft dependency declared here was read
by no one, could not be wrong in any detectable way, and drifted freely from the
truth. Each of the five names one or two siblings it degrades gracefully
without, and every one of them already states the same thing in its own class
docblock -- which is where a fact nothing executes belongs.

`VENDOR` was a constant holding the string `coolms`, with **zero** references
anywhere -- including inside this package.

**This is a breaking change against the published `1.x`.** A bundle that
overrides `getOptionalBundles()` keeps compiling, because the method it used to
override is simply gone and PHP does not object; nothing calls it either way. A
bundle that reads `static::VENDOR` will fatal, and should inline the literal or
declare its own constant.

The removal lands in a major rather than being deprecated first, because there is
no maintained `1.x` branch on which to publish a deprecation: `develop` carries
the `2.0.x-dev` line and the `1.x` tags are closed. If a deprecation release on
`1.x` is wanted, it needs a maintenance branch first -- a decision, not a
consequence of this change.

### Added: a package can ship module YAML

`ModuleConfigDirsPass` publishes `coolms.module_config_dirs` -- every registered
bundle's `config/` that carries a `modules/` directory -- and the file-driven
loaders read it, so a module ships a definition instead of asking an integrator
to install one into the application's own config.

!! The parent directory is examined only when the bundle path ends in `src`.
Climbing unconditionally leaves the package and lands in the vendor namespace
directory, where a sibling package can share the name being looked for.
### Added: `coolms:install` reports two modules claiming one VFS path

Before it runs any installer, not after: by then the second module has written
into the first one's directory and the evidence is gone. Advisory, because two
modules may legitimately share a root -- it says what it found and installs
anyway.

### Fixed: the installation command in the readme names the adapter

`composer require coolms/core-bundle` on its own did something worse than fail:
**it succeeded.** This bundle pulls in a package that requires a virtual
persistence-implementation package. With no adapter that requirement cannot be
satisfied -- and rather than failing, Composer backtracks to a release of this
bundle from before it declared that dependency at all, then reports success.

Measured: it resolved to v1.0.1 and pulled a template engine from before output
encoding existed. Exit code 0 throughout.

The readme now leads with the command that works:
`composer require coolms/core-bundle coolms/core-doctrine`.

### Fixed: cache pool namespaces are scoped by environment and debug again

`2.1.0` replaced Symfony's default `prefix_seed` and, in doing so, silently
dropped scoping the default had carried. Two environments sharing one Redis
would have shared pool namespaces -- and `cache.rate_limiter` is commonly on
Redis, so that is one environment consuming the other's rate-limit budget.

Symfony's default is `_{kernel.project_dir}.{kernel.container_class}`, and the
container class is `App_Kernel{Env}{Debug}Container`. So it carried four things:

| The default carried | Here |
|---|---|
| environment | **preserved** -- two environments must not share pool namespaces |
| debug flag | **preserved** -- it changes what is compiled into the container |
| project directory | **dropped, deliberately** -- two checkouts of the same artefact at different paths *should* share a namespace |
| kernel class name | **dropped, deliberately** -- it encoded the application plus env plus debug; the first is constant, the other two are now explicit |

### Added: `COOLMS_BUILD_ID` participates in the seed when it is set

The seed covers installed packages and `config/`. It does **not** cover `src/`,
so an application whose code lives there can change without the seed moving.
Hashing the application directory would close that and cost far more than
`config/` does (~23 ms) on every container build, forever.

So: if `COOLMS_BUILD_ID` is set it participates in the seed; if it is absent the
seed is computed exactly as it would be without it. **Default behaviour is
unchanged and nobody pays for a feature they do not use.** Set it to whatever
identifies your build -- an image digest today, `composer.lock`'s hash once the
application is a thin skeleton over vendor. The bundle does not care which, so
the seam survives that transition without changing.

!! It is read at container-compile time, not through `%env()%`. Pool namespaces
are computed from the seed when the container is compiled, so an env placeholder
would be hashed as its own literal text. Changing the value therefore takes
effect on the next container build -- which is when a build identity changes
anyway.

!! Development is deliberately left uncovered. It is covered by what already
covers it: a per-payload schema version, and clearing by hand.

### Changed: sibling constraints move to the v2 generation

- `coolms/core`: `^1.0` to `^2.0`
- `coolms/core-application`: `^1.0` to `^2.0`
- `coolms/core-doctrine` (development): `^1.0` to `^2.0`

!! **This is a minor, not a major, and that is deliberate.** This package
reached major 2 before the platform adopted a shared generation number, and it
did so while still requiring major 1 of its siblings. The v2 generation of those
siblings is **code-identical** to v1 -- their major moved to mark the
generation, not to break anything -- so nothing a caller can reach has changed
here.

**Upgrading:** if your own `composer.json` pins any of those packages at
`^1.0`, widen it to `^2.0`.

The constraints on `coolms/dtmpl` and `coolms/rql` are unchanged. Those are
standalone libraries and do not take the platform generation.

### Upgrading

`getOptionalBundles()` and `VENDOR` are gone from `AbstractCoolmsBundle`. Both
were read by nothing: five bundles overrode the method and no caller existed
anywhere, and the constant had zero references including inside this package.
That is the reason there was nobody to deprecate for, and the reason removing
them is safe. A bundle that overrode the method keeps compiling -- the method it
overrode is simply gone and nothing calls it either way. A bundle that read
`static::VENDOR` must inline the literal or declare its own constant.

The environment and build-identity changes both move the seed, so pools start
empty once. Expect one slow first request per cached thing.

## 2.1.0 - 2026-08-27

Released before releases moved to a weekly train. New behaviour, backward
compatible.

### Cache pools are namespaced by the installed package set

`framework.cache.prefix_seed` is seeded from what actually moves when the code
moves: every installed package's version and resolved reference, read from
Composer's own runtime data, plus a hash of the application's `config/`
directory. It is *prepended*, so an application that names its own
`prefix_seed` keeps it.

Symfony's default seed is derived from the project directory and the container
class, both byte-identical before and after an upgrade -- so by default it
protects nothing. An upgrade could leave yesterday's serialized objects in a
pool for today's classes to read: a fatal on the first property the new class
expects and the stored graph does not carry.

!! This release scoped by neither environment nor debug. See Unreleased.

### One-time cold cache on upgrade

The seed changes once when you take this version, so every pool starts empty.

### Not a substitute for versioning a payload

`prefix_seed` is the floor. A payload whose classes live in the application
rather than in a package still needs a schema version inside its own cache key.

Never seed from a clock or a random source. A value evaluated at container start
gives every worker process a different namespace, and they stop agreeing about
what is cached. Everything here is deterministic by construction, which is the
reason to prefer it.

`CoolMS\Core\Bundle\Cache\CacheSeed::compute()` is public if you want to read
the value, and `bin/console debug:container --parameter=cache.prefix.seed`
prints the effective one.

## 2.0.0 - 2026-08-26

### Changed

Require `coolms/dtmpl` `^2.0`. DTMPL 2.0 encodes output by default and renamed
the verbatim block; a major here because moving a consumer across that boundary
is a break for them.

Also removed internal milestone identifiers from source comments.

## 1.0.3 - 2026-08-17

### Fixed

Resolve the persistence seam so a bare checkout installs, and install `ext-zip`
in CI.

## 1.0.2 - 2026-08-17

### Fixed

Declare `coolms/core-application`, which was used but not required, and raise the
`symfony/translation-contracts` floor to 3.4.2.

## 1.0.1 - 2026-08-17

### Fixed

Declare the HTTP client dependencies, which were used but not required.

## 1.0.0 - 2026-08-17

First release. Symfony bundle wiring for `coolms/core`: the module bundle base
class, the DI extension and compiler passes, the install and secret console
commands, the config cache warmer, and the platform's HTTP plumbing.
