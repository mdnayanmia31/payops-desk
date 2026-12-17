export function FieldError({ message }: { message?: string }) {
    return message ? (
        <p role="alert" className="text-xs font-normal text-rose-700">
            {message}
        </p>
    ) : null;
}
