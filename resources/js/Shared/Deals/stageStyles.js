// Tailwind classes for each deal stage.
// Kept in JS (not in the PHP view helper) so Tailwind's scanner always sees them.
export const stageStyles = {
  lead: {
    badge: 'bg-sky-100 text-sky-800 dark:bg-sky-900/40 dark:text-sky-200',
    column: 'border-sky-200 bg-sky-50/60 dark:border-sky-900 dark:bg-sky-950/20',
    header: 'text-sky-700 dark:text-sky-300',
    dot: 'bg-sky-500',
  },
  qualified: {
    badge: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/40 dark:text-indigo-200',
    column: 'border-indigo-200 bg-indigo-50/60 dark:border-indigo-900 dark:bg-indigo-950/20',
    header: 'text-indigo-700 dark:text-indigo-300',
    dot: 'bg-indigo-500',
  },
  proposal: {
    badge: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-200',
    column: 'border-amber-200 bg-amber-50/60 dark:border-amber-900 dark:bg-amber-950/20',
    header: 'text-amber-700 dark:text-amber-300',
    dot: 'bg-amber-500',
  },
  negotiation: {
    badge: 'bg-orange-100 text-orange-800 dark:bg-orange-900/40 dark:text-orange-200',
    column: 'border-orange-200 bg-orange-50/60 dark:border-orange-900 dark:bg-orange-950/20',
    header: 'text-orange-700 dark:text-orange-300',
    dot: 'bg-orange-500',
  },
  won: {
    badge: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200',
    column: 'border-emerald-200 bg-emerald-50/60 dark:border-emerald-900 dark:bg-emerald-950/20',
    header: 'text-emerald-700 dark:text-emerald-300',
    dot: 'bg-emerald-500',
  },
  lost: {
    badge: 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-200',
    column: 'border-rose-200 bg-rose-50/60 dark:border-rose-900 dark:bg-rose-950/20',
    header: 'text-rose-700 dark:text-rose-300',
    dot: 'bg-rose-500',
  },
};

export function stageStyle(value) {
  return stageStyles[value] ?? stageStyles.lead;
}
