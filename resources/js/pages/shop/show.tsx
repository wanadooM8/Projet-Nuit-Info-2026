import { Head } from '@inertiajs/react';

type ShopShowProps = {
    slug: string;
};

/** Placeholder FND-02 — la fiche caméléon est construite par SHP-01. */
export default function ShopShow({ slug }: ShopShowProps) {
    return (
        <>
            <Head title="Produit" />
            <section className="p-6">
                <h1 className="text-3xl font-bold">Produit « {slug} »</h1>
                <p>Fiche en préparation.</p>
            </section>
        </>
    );
}
