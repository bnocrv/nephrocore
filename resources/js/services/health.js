export async function fetchHealthStatus() {
    const response = await fetch('/health', {
        headers: {
            Accept: 'application/json',
        },
    });

    if (!response.ok) {
        throw new Error('Health check unavailable');
    }

    return response.json();
}
