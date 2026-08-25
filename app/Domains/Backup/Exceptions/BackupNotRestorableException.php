<?php

namespace App\Domains\Backup\Exceptions;

use RuntimeException;

/**
 * Thrown when BackupRestoreCommand is pointed at a BackupLog that can't
 * safely be restored - one that never finished successfully, or whose
 * file no longer exists on disk. A known, expected business failure
 * (CLAUDE.md #30), not a generic exception.
 */
class BackupNotRestorableException extends RuntimeException {}
