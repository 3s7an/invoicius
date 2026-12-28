import type { InjectionKey } from 'vue';

export interface FormFieldState {
    invalid: boolean
    errorId: string
}

/** Lets an input know that the FormField around it has an error. */
export const FORM_FIELD: InjectionKey<FormFieldState> = Symbol('form-field');
