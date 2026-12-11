<?php

namespace App\Http\Requests;

/**
 * Query string of a paginated listing.
 */
class IndexRequest extends BaseFormRequest
{
    public const DEFAULT_PER_PAGE = 10;

    public const MAX_PER_PAGE = 100;

    public function rules(): array
    {
        return [];
    }

    /**
     * Page size requested through ?pagination, kept within 1..MAX_PER_PAGE.
     *
     * '0' used to mean "everything"; it now means the largest page allowed,
     * so existing clients keep getting as much as possible without being
     * able to dump a whole table in one response. Missing or non-numeric
     * values fall back to the default.
     */
    public function perPage(): int
    {
        $requested = $this->query('pagination');

        if (! is_numeric($requested)) {
            return self::DEFAULT_PER_PAGE;
        }

        $requested = (int) $requested;

        if ($requested === 0) {
            return self::MAX_PER_PAGE;
        }

        return max(1, min($requested, self::MAX_PER_PAGE));
    }
}
