<?php

namespace App\Http\Requests;

/**
 * Query string of a paginated listing.
 */
class IndexRequest extends BaseFormRequest
{
    public const DEFAULT_PER_PAGE = 10;

    public const MAX_PER_PAGE = 100;

    /**
     * Rules for the listing's filters. Listings without filters keep the
     * default, so any query parameter other than ?pagination is ignored.
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The validated filters that were actually given a value.
     */
    public function filters(): array
    {
        return array_filter($this->validated(), fn ($value) => $value !== null);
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
