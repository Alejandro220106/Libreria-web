<?php

namespace Src\Legacy\Domain\Entities;

/**
 * One item of the legacy inventory, exactly as the old system describes it
 * (short uppercase description, its own category codes).
 */
final readonly class LegacyItem
{
    public function __construct(
        public string $code,
        public string $description,
        public string $category,
        public int $stock,
        public string $warehouse,
    ) {}
}
