<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Product search without accents, plurals or the right spelling (ADR 9). Only on Postgres; SQLite keeps its LIKE.
 */
return new class extends Migration
{
    /**
     * - `catalog_search_text()` is the one rule for how a text is compared: lower case, no accents, singular. The products
     *   and what people type both go through it. The generated columns keep what it gave when the row was saved, so a
     *   migration that changes it must create the columns again.
     * - `search_name` answers a piece of a word and typing mistakes, by trigrams.
     * - `search_vector` answers whole words of the description, phrases and exclusions, by full text. It is `simple` because the
     *   Portuguese dictionary cuts "prata" and "prato" to the same root.
     *
     * The extensions need a role that may create them; where the provider does not allow it, enable both before migrating.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('create extension if not exists unaccent with schema public');
        DB::statement('create extension if not exists pg_trgm with schema public');

        // Endings, in order: balões, cristais, papéis, bombons, flores and luzes, infantis, and any other s.
        DB::statement(<<<'SQL'
            create or replace function catalog_search_text(value text) returns text
            language sql immutable strict parallel safe as $$
                select regexp_replace(regexp_replace(regexp_replace(regexp_replace(regexp_replace(regexp_replace(regexp_replace(
                    lower(public.unaccent('public.unaccent'::regdictionary, value)),
                    'oes\M', 'ao', 'g'),
                    '([aou])is\M', '\1l', 'g'),
                    'eis\M', 'el', 'g'),
                    'ns\M', 'm', 'g'),
                    '([rz])es\M', '\1', 'g'),
                    'tis\M', 'til', 'g'),
                    '([a-rt-z]{2})s\M', '\1', 'g')
            $$
            SQL);

        DB::statement('alter table products drop column search_vector');
        DB::statement(<<<'SQL'
            alter table products
                add column search_name text generated always as (catalog_search_text(name)) stored,
                add column search_vector tsvector generated always as (
                    to_tsvector('simple', coalesce(catalog_search_text(name), '') || ' ' || coalesce(catalog_search_text(description), ''))
                ) stored
            SQL);
        DB::statement('create index products_search_name_index on products using gin (search_name gin_trgm_ops)');
        DB::statement('create index products_search_vector_index on products using gin (search_vector)');
    }

    /**
     * The extensions stay: something else may use them by then.
     */
    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('alter table products drop column search_name, drop column search_vector');
        DB::statement('drop function catalog_search_text(text)');
        DB::statement("alter table products add column search_vector tsvector generated always as (setweight(to_tsvector('portuguese', coalesce(name, '')), 'A') || setweight(to_tsvector('portuguese', coalesce(description, '')), 'B')) stored");
        DB::statement('create index products_search_vector_index on products using gin (search_vector)');
    }
};
