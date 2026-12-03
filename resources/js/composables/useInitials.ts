export type UseInitialsReturn = {
    getInitials: (fullName?: string) => string;
};

function getInitial(name: string): string {
    return Array.from(name)[0] ?? '';
}

export function getInitials(fullName?: string): string {
    if (!fullName) {
        return '';
    }

    // "Dr Salma Bennani" → SB: courtesy titles are not part of the initials.
    const names = fullName
        .trim()
        .split(/\s+/u)
        .filter(Boolean)
        .filter(
            (part, index, parts) =>
                !(
                    index === 0 &&
                    parts.length > 1 &&
                    /^(dr|pr|prof|m|mme|mlle)\.?$/iu.test(part)
                ),
        );

    if (names.length === 0) {
        return '';
    }

    if (names.length === 1) {
        return getInitial(names[0]).toUpperCase();
    }

    return `${getInitial(names[0])}${getInitial(names[names.length - 1])}`.toUpperCase();
}

export function useInitials(): UseInitialsReturn {
    return { getInitials };
}
