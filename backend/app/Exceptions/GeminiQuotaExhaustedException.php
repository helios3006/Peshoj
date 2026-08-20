<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when Gemini rejects a request for exceeding the API key's daily
 * request quota (as opposed to a transient per-minute rate limit or "high
 * demand" 503) — a hard wall that persists for hours, so callers should stop
 * outright rather than retry or keep working through the rest of a batch.
 */
class GeminiQuotaExhaustedException extends RuntimeException {}
