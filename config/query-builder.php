<?php

declare(strict_types=1);

/*
 * The filters and the sort of a table come from the URL, which anyone can type: an unknown one is ignored, not an error.
 */
return [
    'disable_invalid_filter_query_exception' => true,
    'disable_invalid_sort_query_exception' => true,
];
