/**
 * Tiny event hub that lets the HTTP layer tell the auth layer the session is no longer valid
 * without importing React code (avoids a circular dependency).
 */
type Listener = () => void;

const listeners = new Set<Listener>();

export function onUnauthorized(listener: Listener): () => void {
  listeners.add(listener);
  return () => {
    listeners.delete(listener);
  };
}

export function emitUnauthorized(): void {
  listeners.forEach(listener => listener());
}
