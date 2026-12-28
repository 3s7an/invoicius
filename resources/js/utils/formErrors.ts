import { nextTick, watch } from 'vue';

interface FormWithErrors {
    data: () => object
    errors: object
    clearErrors: (...fields: never[]) => unknown
}

const FOCUSABLE = 'input, textarea, select, [role="combobox"]';

function valueAt(data: object, path: string): unknown {
    return path.split('.').reduce<unknown>((value, key) => (value as Record<string, unknown> | null)?.[key], data);
}

/** Hides the error of a field as soon as its value changes. Works for nested keys such as "items.0.name". */
export function clearErrorsOnChange(form: FormWithErrors): void {
    watch(
        () => {
            const data = form.data();
            return Object.fromEntries(Object.keys(form.errors).map((key) => [key, JSON.stringify(valueAt(data, key))]));
        },
        (values, previous) => {
            const changed = Object.keys(values).filter((key) => key in previous && values[key] !== previous[key]);
            if (changed.length) form.clearErrors(...(changed as never[]));
        },
    );
}

/** Scrolls to the first field with an error and puts the cursor in it. */
export async function focusFirstError(root: HTMLElement | null): Promise<void> {
    await nextTick();
    const field = root?.querySelector<HTMLElement>('[aria-invalid="true"], .form-field--invalid');
    const control = field?.matches(FOCUSABLE) ? field : field?.querySelector<HTMLElement>(FOCUSABLE);

    field?.scrollIntoView({ block: 'center', behavior: 'smooth' });
    control?.focus({ preventScroll: true });
}
