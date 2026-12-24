# Velocitas thema

WordPress theme for sv-velocitas.nl.

## Releasing a version

1. Change the theme in `velocitas/`.
2. Raise the version in `velocitas/style.css` and in `VELO_VERSION` in `velocitas/functions.php`.
3. Add a `## <version>` section to `CHANGELOG.md`.
4. Push to `main`. The Release workflow builds the zip and publishes it.

WordPress checks twice a day. Dashboard > Updates > Check again does it at once.
