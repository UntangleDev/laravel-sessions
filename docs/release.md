# Release Checklist

## Prepare
1. Ensure the `main` branch is green in CI.
2. Run the test suite locally.
```
vendor/bin/phpunit
```
3. Confirm dependency constraints in `composer.json`.
4. Review security and privacy settings in `docs/security.md`.

## Versioning
1. Decide the next version (SemVer).
2. Update `CHANGELOG.md` with the release date and details.
3. Optionally update `README.md` if new features were added.

## Tag and Release
1. Create a Git tag.
```
git tag vX.Y.Z
```
2. Push tags.
```
git push origin vX.Y.Z
```
3. Create a GitHub Release with notes copied from `CHANGELOG.md`.

## Packagist
1. Ensure the repository is connected to Packagist.
2. Trigger an update in Packagist or rely on webhook.
3. Confirm the version appears on Packagist.

## Post-Release
1. Update `CHANGELOG.md` to add an empty `Unreleased` section.
2. Verify CI badges and docs links.
