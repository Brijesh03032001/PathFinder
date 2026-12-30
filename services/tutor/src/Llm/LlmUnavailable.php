<?php

declare(strict_types=1);

namespace Tutor\Llm;

/** Thrown when no model can answer (no key configured, network error, bad response). Callers fall back to offline answers. */
final class LlmUnavailable extends \RuntimeException
{
}
