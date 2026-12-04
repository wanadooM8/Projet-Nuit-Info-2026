import { lazy, Suspense } from 'react';
import type { ComponentType, LazyExoticComponent } from 'react';
import type { SectionProps, ShopProduct } from './types';

type SectionComponent = ComponentType<SectionProps>;

/**
 * Registre automatique : une clé de `product.sections` est rendue par le fichier
 * `<clé>.section.tsx` placé dans n'importe quel sous-dossier de `components/shop`.
 * Chargement à la demande : une fiche ne télécharge que ses propres sections.
 */
const modules = import.meta.glob<{ default: SectionComponent }>(
    '../**/*.section.tsx',
);

const registry = new Map<string, LazyExoticComponent<SectionComponent>>();

for (const [path, loader] of Object.entries(modules)) {
    const key = path.split('/').pop()?.replace('.section.tsx', '');

    if (key && !registry.has(key)) {
        registry.set(key, lazy(loader));
    }
}

export function hasSection(key: string): boolean {
    return registry.has(key);
}

/** Les sections de la fiche, dans l'ordre du catalogue ; clé inconnue = ignorée. */
export function ProductSections({ product }: { product: ShopProduct }) {
    return (
        <>
            {product.sections.map((key) => {
                const Section = registry.get(key);

                if (!Section) {
                    if (import.meta.env.DEV) {
                        console.warn(
                            `[boutique] section « ${key} » sans composant ${key}.section.tsx`,
                        );
                    }

                    return null;
                }

                return (
                    <div key={key} data-section={key} className="shop-section">
                        <Suspense fallback={null}>
                            <Section
                                product={product}
                                data={product.data[key]}
                            />
                        </Suspense>
                    </div>
                );
            })}
        </>
    );
}
