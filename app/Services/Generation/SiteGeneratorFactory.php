<?php

namespace App\Services\Generation;

/**
 * Picks the generator: Gemini when GEMINI_API_KEY is set, otherwise the
 * deterministic template generator. A Gemini failure never blocks the
 * user — the caller falls back to the template and records the fact.
 */
class SiteGeneratorFactory
{
    public function __construct(
        protected TemplateSiteGenerator $template,
        protected GeminiSiteGenerator $gemini,
    ) {}

    public function make(): SiteGeneratorInterface
    {
        return config('services.gemini.key') ? $this->gemini : $this->template;
    }

    public function template(): TemplateSiteGenerator
    {
        return $this->template;
    }
}
