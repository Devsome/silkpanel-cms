# OpenSpout 4.33.0 security backport

Temporary mitigation for [GHSA-84qc-g7hh-cwgg](https://github.com/openspout/openspout/security/advisories/GHSA-84qc-g7hh-cwgg).
Filament currently requires OpenSpout 4.x; upstream only fixed the issue in 5.16.1.

The local Composer artifact is based on upstream v4.33.0
(`8ddddbb3ece300a84bb13205e40686b78c39fde7`) and backports the reader changes
from upstream commit [679d082c4ee657e73fe6f8fe153e04bbf5db9f00](https://github.com/openspout/openspout/commit/679d082c4ee657e73fe6f8fe153e04bbf5db9f00).
The checked-in patch preserves the 4.x API and adapts the XLSX bounds to its
row handling. ODS shares a 32,767-space budget per row; XLSX row spans are
bounded to 16,384 columns. Source licenses are included in the archive.

- Original upstream ZIP SHA-256: `d9bf9f95be97f34acfcd3d473477fdd5de89dbe100061a739c577861717de078`
- Local artifact SHA-256: `c5a56112810387f840b37121c554e6fa6f3ff74221c6f057154ceaaf9114578f`
- The archived composer.json adds the explicit version 4.33.0 for Composer's artifact repository.
- The package is locked and resolved from the local canonical artifact repository.
  No Composer plugin, remote fork or install-time vendor modification is needed.
- The original advisory is explicitly excepted in Composer audit because the
  fixed local artifact retains its honest upstream version. Other advisory checks
  remain enabled. Version-only scanners may still report this specific advisory.

Run `composer verify-openspout-security` after installing dependencies to
exercise normal ODS/XLSX round trips and the regression cases. The check is also
part of the standard post-autoload-dump lifecycle.

When Filament supports a fixed upstream release, remove the local artifact
repository, 4.33.x requirement, advisory exception, verification hook and
security/openspout directory, then resolve the official dependency and rerun tests.
