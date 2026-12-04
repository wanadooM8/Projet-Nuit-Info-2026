import { Head } from '@inertiajs/react';

/** Placeholder FND-02 — la boutique est construite par SHP-01. */
export default function ShopIndex() {
    return (
        <>
            <Head title="Boutique" />
            <section className="p-6">
                <h1 className="text-3xl font-bold">La boutique du musée</h1>
                <p>Ouverture prochaine.</p>
            </section>
        </>
    );
}
