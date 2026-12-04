import { useId } from 'react';
import { SectionBox } from '@/components/shop/everyday/section-box';
import { useReader } from '@/components/shop/sections/reader-context';
import type { SectionProps } from '@/components/shop/sections/types';
import { useExplain } from './use-explain';

type ReviewsData = { source: string; rating: number; count: number };

const rating = new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 2 });

function Stars({ value }: { value: number }) {
    return (
        <span aria-label={`${value} sur 5`} className="tracking-wider">
            <span aria-hidden="true">
                {'★'.repeat(value)}
                {'☆'.repeat(5 - value)}
            </span>
        </span>
    );
}

/**
 * Avis : la vraie note Decathlon, puis des avis d'exemple triés par règles
 * selon le niveau du lecteur (confort pour un débutant, chiffres pour un expert).
 */
export default function ReviewsSection({
    product,
    data,
}: SectionProps<ReviewsData | undefined>) {
    const uid = useId();
    const { level } = useReader();
    const { reviews } = useExplain(product, level);

    return (
        <SectionBox id={`${uid}-titre`} title="Ce qu'en disent les clients">
            {data ? (
                <p>
                    <span className="text-2xl font-semibold tabular-nums">
                        {rating.format(data.rating)} / 5
                    </span>{' '}
                    sur {data.count.toLocaleString('fr-FR')} avis réels
                    Decathlon (relevé du flux produit).
                </p>
            ) : null}

            <p className="mt-3 text-sm">
                Les avis ci-dessous sont des exemples rédigés par l’équipe pour
                montrer le tri :{' '}
                {level === 'beginner'
                    ? 'en mode « Je débute », ceux qui parlent de confort et de prise en main passent devant.'
                    : 'en mode « Je m’y connais », ceux qui donnent des chiffres passent devant.'}
            </p>

            <ol className="mt-3 flex flex-col gap-3" aria-live="polite">
                {reviews.map((review) => (
                    <li
                        key={review.author + review.text}
                        className="rounded-sm border-2 border-ink px-4 py-3"
                    >
                        <p className="flex flex-wrap items-center gap-x-3 font-semibold">
                            <Stars value={review.rating} />
                            <span>
                                {review.author.replace(
                                    /^Avis d’exemple · |^Avis d'exemple · /,
                                    '',
                                )}
                            </span>
                            {review.demo ? (
                                <span className="rounded-sm bg-ink px-2 text-sm font-normal text-cream">
                                    avis d’exemple
                                </span>
                            ) : null}
                        </p>
                        <p className="mt-1">{review.text}</p>
                    </li>
                ))}
            </ol>
        </SectionBox>
    );
}
