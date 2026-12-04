import { useCallback, useEffect, useRef, useState } from 'react';
import { setBackdropX } from '@/components/eras';
import { emit, useMuseumEvent } from '@/lib/events';

export const FIRST_YEAR = 2006;
export const LAST_YEAR = 2046;
export const ROOM_COUNT = LAST_YEAR - FIRST_YEAR + 1;
const SMOOTHING = 0.11;
const WHEEL_COOLDOWN_MS = 350;

export function eraOfIndex(index: number): number {
    return Math.min(4, Math.floor(index / 10) + 1);
}

function clampIndex(index: number): number {
    return Math.min(ROOM_COUNT - 1, Math.max(0, index));
}

function prefersReducedMotion(): boolean {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

/**
 * Moteur du couloir (design.md §7) : `tx` = cible, `x` la rattrape avec inertie.
 * Écrit `--x`, `--o` (index fractionnaire) et `--v` (vitesse) sur le conteneur,
 * transmet `x` au décor, et n'utilise qu'un seul requestAnimationFrame.
 */
export function useCorridor(initialYear: number) {
    const stage = useRef<HTMLDivElement>(null);
    const track = useRef<HTMLDivElement>(null);
    const initialIndex = clampIndex(initialYear - FIRST_YEAR);
    const [index, setIndex] = useState(initialIndex);
    const [interacted, setInteracted] = useState(false);
    const state = useRef({
        x: 0,
        tx: 0,
        index: initialIndex,
        dragging: false,
        lastWheel: 0,
        raf: 0,
        started: false,
    });

    const width = () => Math.max(1, window.innerWidth);

    const render = useCallback(() => {
        const s = state.current;
        const node = stage.current;

        if (!node) {
            return;
        }

        const velocity = s.tx - s.x;

        node.style.setProperty('--x', String(s.x));
        node.style.setProperty('--o', String(s.x / width()));
        node.style.setProperty(
            '--v',
            String(Math.max(-12, Math.min(12, velocity / 40))),
        );

        if (track.current) {
            track.current.style.transform = `translate3d(${-s.x}px,0,0)`;
        }

        setBackdropX(s.x);
    }, []);

    const tick = useCallback(() => {
        const s = state.current;
        s.raf = 0;

        if (document.hidden) {
            return;
        }

        const delta = s.tx - s.x;

        s.x = Math.abs(delta) < 0.5 ? s.tx : s.x + delta * SMOOTHING;
        render();

        if (s.x !== s.tx || s.dragging) {
            s.raf = window.requestAnimationFrame(tick);
        }
    }, [render]);

    const wake = useCallback(() => {
        if (state.current.raf === 0) {
            state.current.raf = window.requestAnimationFrame(tick);
        }
    }, [tick]);

    const goToIndex = useCallback(
        (target: number, options?: { immediate?: boolean }) => {
            const s = state.current;
            const next = clampIndex(target);

            s.tx = next * width();

            if (options?.immediate || prefersReducedMotion()) {
                s.x = s.tx;
                render();
            } else {
                wake();
            }

            if (next !== s.index) {
                const previous = s.index;
                s.index = next;
                setIndex(next);
                emit('museum:room-entered', {
                    year: FIRST_YEAR + next,
                    era: eraOfIndex(next),
                });

                if (eraOfIndex(previous) !== eraOfIndex(next)) {
                    emit('museum:era-changed', {
                        from: eraOfIndex(previous),
                        to: eraOfIndex(next),
                    });
                }
            }
        },
        [render, wake],
    );

    /** Saut demandé par le menu des années ou le cadran (MUS-07) : défilement rapide jusqu'à l'année. */
    useMuseumEvent('museum:travel', ({ to }) => {
        setInteracted(true);
        goToIndex(to - FIRST_YEAR);
    });

    const step = useCallback(
        (direction: 1 | -1) => {
            setInteracted(true);
            goToIndex(state.current.index + direction);
        },
        [goToIndex],
    );

    useEffect(() => {
        const s = state.current;

        if (!s.started) {
            s.started = true;
            s.x = s.tx = initialIndex * width();
            render();
            emit('museum:room-entered', {
                year: FIRST_YEAR + initialIndex,
                era: eraOfIndex(initialIndex),
            });
        }

        const onResize = () => {
            s.x = s.tx = s.index * width();
            render();
        };
        const onKey = (event: KeyboardEvent) => {
            const target = event.target;

            if (
                (target instanceof Element &&
                    target.closest(
                        'input, textarea, select, [contenteditable]',
                    )) ||
                event.altKey ||
                event.ctrlKey ||
                event.metaKey
            ) {
                return;
            }

            if (event.key === 'ArrowRight') {
                event.preventDefault();
                step(1);
            } else if (event.key === 'ArrowLeft') {
                event.preventDefault();
                step(-1);
            }
        };
        const onVisible = () => {
            if (!document.hidden) {
                wake();
            }
        };

        window.addEventListener('resize', onResize);
        window.addEventListener('keydown', onKey);
        document.addEventListener('visibilitychange', onVisible);

        return () => {
            window.removeEventListener('resize', onResize);
            window.removeEventListener('keydown', onKey);
            document.removeEventListener('visibilitychange', onVisible);
            window.cancelAnimationFrame(s.raf);
            s.raf = 0;
        };
    }, [initialIndex, render, step, wake]);

    /** Gestes : glisser (souris/doigt) et molette. */
    const handlers = {
        onPointerDown: (event: React.PointerEvent<HTMLDivElement>) => {
            const target = event.target as HTMLElement;

            if (event.button !== 0 || target.closest('button')) {
                return;
            }

            const s = state.current;
            const startX = event.clientX;
            const startTx = s.tx;
            let moved = false;

            s.dragging = true;
            stage.current?.setAttribute('data-dragging', 'true');
            wake();

            const move = (e: PointerEvent) => {
                const dx = startX - e.clientX;

                if (Math.abs(dx) > 4) {
                    moved = true;
                }

                s.tx = Math.max(
                    0,
                    Math.min((ROOM_COUNT - 1) * width(), startTx + dx),
                );

                if (prefersReducedMotion()) {
                    s.x = s.tx;
                    render();
                }
            };
            const up = () => {
                window.removeEventListener('pointermove', move);
                window.removeEventListener('pointerup', up);
                window.removeEventListener('pointercancel', up);
                s.dragging = false;
                stage.current?.removeAttribute('data-dragging');

                if (moved) {
                    setInteracted(true);
                    const projected = s.tx + (s.tx - s.x) * 3;

                    goToIndex(Math.round(projected / width()));
                }
            };

            window.addEventListener('pointermove', move);
            window.addEventListener('pointerup', up);
            window.addEventListener('pointercancel', up);
        },
        onWheel: (event: React.WheelEvent<HTMLDivElement>) => {
            const s = state.current;
            const now = performance.now();
            const delta =
                Math.abs(event.deltaX) > Math.abs(event.deltaY)
                    ? event.deltaX
                    : event.deltaY;

            if (Math.abs(delta) < 4 || now - s.lastWheel < WHEEL_COOLDOWN_MS) {
                return;
            }

            s.lastWheel = now;
            step(delta > 0 ? 1 : -1);
        },
    };

    return { stage, track, index, interacted, step, goToIndex, handlers };
}
