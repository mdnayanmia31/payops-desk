const referenceOrAmount =
    /(\b(?:BDT|USD) \d[\d,]*(?:\.\d{1,2})?\b|\b(?:PO-\d+|ENG-\d+|evt_[\w-]+|HTTP [1-5]\d{2})\b)/g;

export function PaymentText({ children }: { children: string }) {
    return children.split(referenceOrAmount).map((part, index) =>
        index % 2 === 1 ? (
            <span className="font-mono" key={index}>
                {part}
            </span>
        ) : (
            part
        ),
    );
}
