<?php

namespace App\Services\Generation;

use App\Models\Business;

/**
 * Turns verified business facts into website sections.
 *
 * Contract (the golden rule): NEVER invent facts. Every section carries
 * source_refs [{label, url}] and a verified flag. Any fact that cannot be
 * traced to a source must be rendered as "To be confirmed with the owner".
 *
 * @return array<int, array{key: string, title: string, body: string, source_refs: array, verified: bool, sort_order: int}>
 */
interface SiteGeneratorInterface
{
    public function name(): string;

    public function generate(Business $business): array;

    /** Regenerate one section only; must return the same array shape for that key. */
    public function regenerateSection(Business $business, string $key): ?array;
}
