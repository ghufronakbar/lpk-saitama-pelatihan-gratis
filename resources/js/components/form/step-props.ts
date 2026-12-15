import type {
    ApplicationFormData,
    FieldName,
    FormErrors,
    FormOptions,
} from '@/types';

export type SetField = <K extends FieldName>(
    field: K,
    value: ApplicationFormData[K],
) => void;

export type StepProps = {
    data: ApplicationFormData;
    setField: SetField;
    errors: FormErrors;
    options: FormOptions;
};
