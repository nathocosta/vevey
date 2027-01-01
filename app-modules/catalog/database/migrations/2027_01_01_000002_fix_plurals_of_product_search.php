<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * "pães" is found by "pão", "reis" by "rei", and short words that only end in s ("três", "mês", "gás") are no longer cut to a piece that is in
 * half the catalog (ADR 9). Only on Postgres.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Endings, in order: the few words whose singular ends in i (reis, heróis, pais), pães but not mães, balões, cristais, papéis, bombons, flores and luzes, infantis, and any other s.
        $this->compareWith(<<<'SQL'
            regexp_replace(regexp_replace(regexp_replace(regexp_replace(regexp_replace(regexp_replace(regexp_replace(regexp_replace(regexp_replace(
                lower(public.unaccent('public.unaccent'::regdictionary, value)),
                '(heroi|\m(?:rei|lei|boi|pai|papai|ponei|joquei|samurai|bonsai|dodoi))s\M', '\1', 'g'),
                '(?<!\mm)aes\M', 'ao', 'g'),
                'oes\M', 'ao', 'g'),
                '([aou])is\M', '\1l', 'g'),
                'eis\M', 'el', 'g'),
                'ns\M', 'm', 'g'),
                '([a-z]{2}[rz])es\M', '\1', 'g'),
                'tis\M', 'til', 'g'),
                '(?<!\mtre)(?<=[a-z]{2}[a-rt-z])s\M', '', 'g')
            SQL);
    }

    public function down(): void
    {
        $this->compareWith(<<<'SQL'
            regexp_replace(regexp_replace(regexp_replace(regexp_replace(regexp_replace(regexp_replace(regexp_replace(
                lower(public.unaccent('public.unaccent'::regdictionary, value)),
                'oes\M', 'ao', 'g'),
                '([aou])is\M', '\1l', 'g'),
                'eis\M', 'el', 'g'),
                'ns\M', 'm', 'g'),
                '([rz])es\M', '\1', 'g'),
                'tis\M', 'til', 'g'),
                '([a-rt-z]{2})s\M', '\1', 'g')
            SQL);
    }

    /**
     * The generated columns keep what the function gave when each row was saved, so they are created again.
     */
    private function compareWith(string $expression): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('alter table products drop column search_name, drop column search_vector');
        DB::statement("create or replace function catalog_search_text(value text) returns text language sql immutable strict parallel safe as \$\$ select {$expression} \$\$");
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
};
