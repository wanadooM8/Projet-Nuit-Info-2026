import { useExplain } from '@/components/shop/ai/use-explain';
import { useReader } from './reader-context';
import type { ReaderLevel } from './reader-context';
import { formatPrice } from './types';
import type { ShopProduct } from './types';

const LEVELS: Array<{ value: ReaderLevel; label: string }> = [
    { value: 'beginner', label: 'Je débute' },
    { value: 'expert', label: 'Je m’y connais' },
];

/** Étiquette prix : la plaque du podium devient l'étiquette (affichage seul, aucun paiement). */
export function PriceTag({ product }: { product: ShopProduct }) {
    const { price } = product;

    return (
        <p className="inline-flex flex-wrap items-baseline gap-x-3 rounded-sm border-[3px] border-ink bg-era-plaque px-4 py-2 text-era-plaque-text shadow-[3px_3px_0_var(--ink)]">
            <span className="text-2xl font-semibold tabular-nums">
                {formatPrice(price.amount)}
            </span>
            {price.previous ? (
                <span className="tabular-nums">
                    au lieu de <s>{formatPrice(price.previous)}</s>
                    {price.discountRate ? ` (−${price.discountRate} %)` : ''}
                </span>
            ) : null}
            {price.perUnit && price.unitLabel ? (
                <span className="tabular-nums">
                    soit {formatPrice(price.perUnit)} {price.unitLabel}
                </span>
            ) : null}
            {price.note ? (
                <span className="basis-full text-sm">{price.note}</span>
            ) : null}
        </p>
    );
}

/** Bascule débutant ↔ expert : change le discours de la fiche (contexte lecteur). */
export function LevelSwitch() {
    const { level, setLevel } = useReader();

    return (
        <fieldset className="flex flex-wrap items-center gap-2">
            <legend className="sr-only">Niveau de lecture de la fiche</legend>
            {LEVELS.map((option) => (
                <label
                    key={option.value}
                    className="flex cursor-pointer items-center gap-2 rounded-sm border-2 border-ink px-3 py-1 text-sm has-checked:bg-ink has-checked:text-cream has-focus-visible:outline-3 has-focus-visible:outline-offset-2 has-focus-visible:outline-ink"
                >
                    <input
                        type="radio"
                        name="shop-level"
                        value={option.value}
                        checked={level === option.value}
                        onChange={() => {
                            setLevel(option.value);
                        }}
                        className="size-4 accent-ink"
                    />
                    {option.label}
                </label>
            ))}
        </fieldset>
    );
}

/** Texte du niveau choisi, jargon expliqué pour un débutant (moteur de règles SHP-04). */
function Intro({ product }: { product: ShopProduct }) {
    const { level } = useReader();
    const { text } = useExplain(product, level);

    return (
        <p className="max-w-prose" aria-live="polite">
            {text}
        </p>
    );
}

const KICKERS: Record<ShopProduct['profile'], string> = {
    everyday: 'Rayon quotidien',
    technical: 'Atelier',
    collector: 'Réplique de collection',
    futuristic: 'Arrivage du futur',
};

/**
 * En-tête de fiche, différent selon le profil (design.md § 10.1 : pas de moule unique).
 * everyday = étal court et direct ; technical = plan d'atelier chiffré ;
 * collector = cartel de musée ; futuristic = vitrine de l'époque 4.
 */
export function ProductHero({ product }: { product: ShopProduct }) {
    const image = (
        <img
            src={product.image}
            alt=""
            width={320}
            height={320}
            className="h-auto w-full max-w-72 self-center"
            loading="eager"
            decoding="async"
        />
    );

    if (product.profile === 'technical') {
        return (
            <header className="grid gap-5 rounded-md border-[3px] border-ink bg-cream p-5 shadow-[4px_4px_0_var(--ink)] md:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
                <div className="flex flex-col gap-3">
                    {image}
                    <PriceTag product={product} />
                </div>
                <div className="flex min-w-0 flex-col gap-3">
                    <p className="text-sm font-semibold">
                        {KICKERS.technical} · {product.brand}
                    </p>
                    <h1 className="text-3xl font-semibold">{product.title}</h1>
                    <p className="font-semibold">{product.tagline}</p>
                    <LevelSwitch />
                    <Intro product={product} />
                </div>
            </header>
        );
    }

    if (product.profile === 'everyday') {
        return (
            <header className="flex flex-col gap-3 rounded-md border-[3px] border-ink bg-cream p-5 shadow-[4px_4px_0_var(--ink)]">
                <p className="text-sm font-semibold">
                    {KICKERS.everyday} · {product.brand}
                </p>
                <h1 className="text-3xl font-semibold">{product.title}</h1>
                <div className="flex flex-wrap items-center gap-4">
                    <div className="w-40 shrink-0">{image}</div>
                    <div className="flex min-w-0 flex-1 flex-col gap-3">
                        <p className="text-lg">{product.tagline}</p>
                        <PriceTag product={product} />
                    </div>
                </div>
                <LevelSwitch />
                <Intro product={product} />
            </header>
        );
    }

    return (
        <header className="flex flex-col items-center gap-4 rounded-md border-[3px] border-ink bg-era-wall p-5 text-center text-era-text shadow-[4px_4px_0_var(--ink)]">
            {image}
            <div className="w-full max-w-xl rounded-sm border-[3px] border-ink bg-era-plaque px-4 py-3 text-era-plaque-text">
                <p className="text-sm font-semibold">
                    {KICKERS[product.profile]} · {product.brand}
                </p>
                <h1 className="text-2xl font-semibold">{product.title}</h1>
                <p>{product.tagline}</p>
            </div>
            <PriceTag product={product} />
            <LevelSwitch />
            <div className="rounded-sm bg-cream p-4 text-left text-ink">
                <Intro product={product} />
            </div>
        </header>
    );
}
