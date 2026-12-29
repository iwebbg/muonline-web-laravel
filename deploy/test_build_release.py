"""Verify the release artifact boundary independently of Docker and live databases."""

import hashlib
import importlib.util
import json
from pathlib import Path
import tempfile
import unittest
import zipfile

SPEC = importlib.util.spec_from_file_location('build_release', Path(__file__).with_name('build-release.py'))
RELEASE = importlib.util.module_from_spec(SPEC)
SPEC.loader.exec_module(RELEASE)


class ReleaseArchiveTest(unittest.TestCase):
    """Keep runtime-owned storage outside the signed application artifact."""

    def test_storage_paths_are_rejected_including_placeholders(self):
        """Reject storage even when the file is only a tracked .gitignore."""
        for filename in ('storage/.gitignore', 'storage/app/public/.gitignore', 'storage/framework/cache/data/.gitignore', 'storage/logs/laravel.log'):
            with self.subTest(filename=filename):
                self.assertFalse(RELEASE.permitted(Path(filename)))

    def test_skipped_themes_are_rejected_and_other_themes_kept(self):
        """Leave the Devias, Noria and Noria colour variant theme folders out while keeping the rest of the themes."""
        for filename in (
            'resources/views/themes/devias/layouts/app.blade.php',
            'resources/views/themes/noria/home.blade.php',
            'public/themes/devias/hero.webp',
            'public/themes/noria/logo.png',
            'resources/views/themes/noria-blue/.gitkeep',
            'resources/views/themes/noria-red/.gitkeep',
            'resources/views/themes/noria-orange/.gitkeep',
            'public/themes/noria-blue/hero.webp',
            'public/themes/noria-red/crest.svg',
            'public/themes/noria-orange/frame.svg',
        ):
            with self.subTest(filename=filename):
                self.assertFalse(RELEASE.permitted(Path(filename)))
        for filename in (
            'resources/views/themes/muonline/home.blade.php',
            'resources/views/themes/aether/home.blade.php',
            'resources/views/themes/README.md',
            'public/themes/aether/hero.webp',
            'resources/css/themes/devias.css',
            'resources/css/themes/noria.css',
            'resources/css/themes/noria-blue.css',
        ):
            with self.subTest(filename=filename):
                self.assertTrue(RELEASE.permitted(Path(filename)))

    def test_packaging_excludes_storage_and_preserves_runtime_artifacts(self):
        """Keep build-time storage out of ZIPs while hashing the exact resulting bytes."""
        with tempfile.TemporaryDirectory() as temporary:
            root = Path(temporary)
            runtime = root / 'runtime'
            output = root / 'output'
            output.mkdir()
            files = {
                'artisan': '<?php',
                'config/game.php': "<?php return ['version_profiles' => ['mudevs_season_21' => Profile::class]];",
                'vendor/autoload.php': '<?php',
                'vendor/composer/installed.json': '{"dev": false}',
                'public/build/manifest.json': '{}',
                '.env.example': 'APP_NAME=MuOnline',
                'docker/.env.example': 'DOCKER_ENV=local',
                'storage/.gitignore': '*',
                'storage/framework/cache/data/.gitignore': '*',
                'storage/framework/views/generated.php': 'cached view',
                'storage/app/public/upload.png': 'private runtime upload',
                '.env': 'PRIVATE_SECRET=value',
                'docker/.env': 'PRIVATE_SECRET=value',
                'bootstrap/cache/config.php': '<?php /* private cached config */',
                'bootstrap/cache/.gitignore': '*',
            }
            for filename, contents in files.items():
                target = runtime / filename
                target.parent.mkdir(parents=True, exist_ok=True)
                target.write_text(contents)

            RELEASE.package(runtime, output, '1.3.0', 'https://cdn.interweb.bg')

            with zipfile.ZipFile(output / 'application.zip') as archive:
                entries = set(archive.namelist())
                self.assertEqual(entries, {
                    'artisan', 'config/game.php', 'public/build/manifest.json',
                    '.env.example', 'docker/.env.example', 'bootstrap/cache/.gitignore',
                })
            with zipfile.ZipFile(output / 'vendor.zip') as archive:
                self.assertEqual(set(archive.namelist()), {'vendor/autoload.php', 'vendor/composer/installed.json'})
            manifest = json.loads((output / 'manifest.json').read_text())
            self.assertEqual(manifest['version'], '1.3.0')
            self.assertEqual(manifest['compatibility']['managerMin'], '0.1.0')
            for artifact in ('application', 'vendor'):
                archive_bytes = (output / (artifact + '.zip')).read_bytes()
                self.assertEqual(manifest['artifacts'][artifact]['sha256'], hashlib.sha256(archive_bytes).hexdigest())
                self.assertEqual(manifest['artifacts'][artifact]['size'], len(archive_bytes))


if __name__ == '__main__':
    unittest.main()
