import { TextField } from '@/components/form-fields';
import { slugify } from '@/lib/slug';

type SlugFieldsProps = {
    name: string;
    slug: string;
    onChange: (values: { name: string; slug: string }) => void;
    errors: { name?: string; slug?: string };
    /** A new record gets its slug from the name. An existing one keeps it, because links point to it. */
    follow: boolean;
    nameLabel?: string;
};

export function SlugFields({ name, slug, onChange, errors, follow, nameLabel = 'Nome' }: SlugFieldsProps) {
    const isFollowing = follow && (slug === '' || slug === slugify(name));

    return (
        <>
            <TextField
                label={nameLabel}
                required
                maxLength={255}
                autoComplete="off"
                value={name}
                onValueChange={(next) => onChange({ name: next, slug: isFollowing ? slugify(next) : slug })}
                error={errors.name}
            />
            <TextField
                label="Slug"
                required
                maxLength={255}
                autoComplete="off"
                spellCheck={false}
                value={slug}
                onValueChange={(next) => onChange({ name, slug: next })}
                error={errors.slug}
                description="O nome no endereço da loja."
            />
        </>
    );
}
