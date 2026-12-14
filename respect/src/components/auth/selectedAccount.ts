/**
 * Hand-off between the saved-accounts screen and the login form.
 * Lives in memory only: it carries a login identifier, never a password.
 */
let selectedIdentifier: string | null = null;
let skipSavedAccounts = false;

export function getSelectedIdentifier(): string | null {
  return selectedIdentifier;
}

export function setSelectedIdentifier(identifier: string): void {
  selectedIdentifier = identifier;
  skipSavedAccounts = true;
}

/** The user explicitly chose "log in with another account". */
export function chooseAnotherAccount(): void {
  selectedIdentifier = null;
  skipSavedAccounts = true;
}

export function shouldShowSavedAccounts(): boolean {
  return !skipSavedAccounts;
}

export function clearSelectedAccount(): void {
  selectedIdentifier = null;
  skipSavedAccounts = false;
}
