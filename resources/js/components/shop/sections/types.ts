/** Contrat d'un produit de la boutique caméléon (SPEC.md § 9.9, catalog.json). */
export type ShopProfile = 'everyday' | 'technical' | 'collector' | 'futuristic';

export type ShopPrice = {
    amount: number;
    currency: 'EUR';
    previous?: number;
    discountRate?: number;
    until?: string;
    perUnit?: number;
    unitLabel?: string;
    note?: string;
};

export type ShopReview = {
    author: string;
    rating: number;
    text: string;
    /** Avis d'exemple rédigé par l'équipe : toujours affiché comme tel. */
    demo?: boolean;
};

export type ShopProduct = {
    slug: string;
    source: 'decathlon' | 'musee';
    profile: ShopProfile;
    era: 1 | 2 | 3 | 4;
    title: string;
    brand: string;
    tagline: string;
    price: ShopPrice;
    /** Clés ordonnées : chacune est rendue par `<clé>.section.tsx`. */
    sections: string[];
    texts: { beginner: string; expert: string };
    data: Record<string, unknown>;
    reviews: ShopReview[];
    related: string[];
    url?: string;
    image: string;
};

/** Un lien « Voir aussi » résolu par le serveur : autre produit ou salle du musée. */
export type ShopRelated =
    | { slug: string; title: string; href: null }
    | { slug: null; title: null; href: string };

/** Props reçues par chaque composant `<clé>.section.tsx`. */
export type SectionProps<TData = unknown> = {
    product: ShopProduct;
    data: TData;
};

const euros = new Intl.NumberFormat('fr-FR', {
    style: 'currency',
    currency: 'EUR',
});

export function formatPrice(amount: number): string {
    return euros.format(amount);
}
