<?php

namespace App\Platform\Updates;

/**
 * Side effects of an update that touch the running site. Swapped for a fake in tests.
 */
interface UpdateEnvironment
{
    /** Root folder the package is installed into. */
    public function root(): string;

    public function enterMaintenance(): void;

    public function leaveMaintenance(): void;

    /** Dumps the database to $path. Returns false when no dump tool is available. */
    public function backupDatabase(string $path): bool;

    public function migrate(): void;

    public function clearCaches(): void;

    /** @return list<string> problems; empty when healthy */
    public function healthProblems(): array;
}
