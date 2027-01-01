import { formatDateTime } from '@/lib/format';
import { Balloon, EmptyBalloon } from '@site/components/drawing';

type Step = Vevey.PanelSite.Features.Account.Orders.Data.OrderStepData;

/** A balloon for each step: filled when done, white for where the order is, an outline for what is missing. */
export function OrderSteps({ steps }: { steps: Step[] }) {
    return (
        <ol className="mt-9 flex flex-wrap justify-center gap-5">
            {steps.map((step) => (
                <li
                    key={step.label}
                    aria-current={step.isCurrent ? 'step' : undefined}
                    className="min-w-0 flex-[1_1_130px] text-center"
                >
                    {step.isDone || step.isCurrent ? (
                        <Balloon
                            className={`mx-auto mb-2 block w-[84px] ${step.isCurrent ? 'text-white' : 'text-balloon'}`}
                        />
                    ) : (
                        <EmptyBalloon className="mx-auto mb-2 block w-[84px]" />
                    )}
                    <strong className="block font-heading text-[17px] leading-snug">{step.label}</strong>
                    <span className="text-[15px]">
                        {step.at ? formatDateTime(step.at) : step.isDone ? '' : 'Ainda não'}
                    </span>
                </li>
            ))}
        </ol>
    );
}
