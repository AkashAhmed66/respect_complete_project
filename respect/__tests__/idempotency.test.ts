import {
  IDEMPOTENCY_KEY_PATTERN,
  createActionKey,
  idempotencyHeaders,
  newIdempotencyKey,
} from '../src/api/idempotency';

describe('newIdempotencyKey', () => {
  it('matches the pattern the API accepts', () => {
    for (let i = 0; i < 50; i++) {
      expect(newIdempotencyKey()).toMatch(IDEMPOTENCY_KEY_PATTERN);
    }
  });

  it('is unique per call', () => {
    const keys = new Set(
      Array.from({ length: 200 }, () => newIdempotencyKey()),
    );
    expect(keys.size).toBe(200);
  });
});

describe('createActionKey', () => {
  it('keeps the key while the same action is retried', () => {
    const action = createActionKey();
    const first = action.get('payload');
    expect(action.get('payload')).toBe(first);
  });

  it('renews the key after a success (reset)', () => {
    const action = createActionKey();
    const first = action.get('payload');
    action.reset();
    expect(action.get('payload')).not.toBe(first);
  });

  it('uses a new key when the payload changed', () => {
    const action = createActionKey();
    const first = action.get('a');
    expect(action.get('b')).not.toBe(first);
  });
});

describe('idempotencyHeaders', () => {
  it('builds the header only when there is a key', () => {
    expect(idempotencyHeaders('abcdefgh')).toEqual({
      headers: { 'Idempotency-Key': 'abcdefgh' },
    });
    expect(idempotencyHeaders()).toEqual({});
  });
});
