import { year as museumYear } from '@/routes/museum';
import { show as shopShow } from '@/routes/shop';

/** Un accessoire du catalogue : autre produit (slug), salle du musée (href) ou simple référence. */
export type EcosystemItem = {
    slug?: string;
    href?: string;
    label: string;
    why: string;
};

/** Lien interne d'un accessoire, ou null quand c'est une référence sans fiche dans la boutique. */
export function itemHref(item: EcosystemItem): string | null {
    if (item.slug) {
        return shopShow(item.slug).url;
    }

    const year = item.href
        ? /^\/annee\/(\d{4})$/.exec(item.href)?.[1]
        : undefined;

    if (year) {
        return museumYear(Number(year)).url;
    }

    return item.href ?? null;
}

export const choiceLabel =
    'flex cursor-pointer items-center gap-2 rounded-sm border-2 border-ink px-3 py-1.5 has-checked:bg-ink has-checked:text-cream has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-ink';
