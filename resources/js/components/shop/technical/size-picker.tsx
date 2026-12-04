import { useId } from 'react';
import { focusRing, useFrameSize } from './size-store';

type Props = {
    sizes: string[];
    label?: string;
};

/** Sélecteur de taille XS…XL en boutons radio (flèches du clavier natives). */
export function SizePicker({ sizes, label = 'Taille du cadre' }: Props) {
    const name = useId();
    const [size, setSize] = useFrameSize();

    return (
        <fieldset className="flex flex-wrap items-center gap-2">
            <legend className="mb-1 font-semibold">{label}</legend>
            {sizes.map((candidate) => (
                <label
                    key={candidate}
                    className={`cursor-pointer rounded-sm border-[3px] border-ink px-3 py-1 font-semibold tabular-nums has-[:checked]:bg-ink has-[:checked]:text-cream has-[:focus-visible]:outline-3 has-[:focus-visible]:outline-offset-2 has-[:focus-visible]:outline-ink ${focusRing}`}
                >
                    <input
                        type="radio"
                        name={name}
                        className="sr-only"
                        checked={candidate === size}
                        onChange={() => setSize(candidate)}
                    />
                    {candidate}
                </label>
            ))}
        </fieldset>
    );
}
