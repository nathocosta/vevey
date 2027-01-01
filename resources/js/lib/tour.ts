import { driver } from 'driver.js';
import 'driver.js/dist/driver.css';
import '../../css/tour.css';

/**
 * `title` and `description` are written by driver.js with `innerHTML`: only fixed texts of the code, never something from
 * the database or typed by a person (the name of a customer, of a product).
 */
export type TourStep = {
    /** The `data-tour` of what the step explains. Without it, the step shows in the middle of the screen. */
    target?: string;
    title: string;
    description: string;
};

const selectorOf = (target: string) => `[data-tour="${target}"]`;

/** A wrapper whose buttons the person may not use is there, but empty. */
const isOnScreen = ({ target }: TourStep) => {
    if (target === undefined) {
        return true;
    }

    const box = document.querySelector(selectorOf(target))?.getBoundingClientRect();

    return box !== undefined && box.width > 0 && box.height > 0;
};

/** driver.js takes what is under the sticky top bar as visible. `scroll-margin-top` (tour.css) is the height to clear. */
function clearTopBar(element?: Element): void {
    if (
        element &&
        window.scrollY > 0 &&
        element.getBoundingClientRect().top < parseFloat(getComputedStyle(element).scrollMarginTop)
    ) {
        element.scrollIntoView({ block: 'start' });
    }
}

/**
 * Explains the real screen without touching it. Everything in the page is `inert` meanwhile: driver.js holds the mouse and
 * Tab, but not a click made by a screen reader. Steps whose target is not on the screen are left out before it starts, so
 * the progress counts only what is shown.
 *
 * @returns what closes the tour.
 */
export function startTour(steps: TourStep[], onClose: () => void): () => void {
    const page = [...document.body.children].filter(
        (element): element is HTMLElement => element instanceof HTMLElement && !element.inert,
    );

    const tour = driver({
        steps: steps.filter(isOnScreen).map(({ target, title, description }) => ({
            element: target && selectorOf(target),
            popover: { title, description },
        })),
        animate: !window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        duration: 250,
        allowPageInteraction: false,
        disableActiveInteraction: true,
        overlayClickBehavior: 'none',
        overlayOpacity: 0.6,
        stagePadding: 8,
        stageRadius: 8,
        popoverClass: 'tour-popover',
        showProgress: true,
        progressText: '{{current}} de {{total}}',
        nextBtnText: 'Próximo',
        prevBtnText: 'Anterior',
        doneBtnText: 'Entendi',
        closeBtnLabel: 'Fechar tour',
        onHighlightStarted: clearTopBar,
        onDestroyed: () => {
            page.forEach((element) => (element.inert = false));
            onClose();
        },
    });

    page.forEach((element) => (element.inert = true));
    tour.drive();

    return tour.destroy;
}
