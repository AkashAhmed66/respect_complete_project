import AsyncStorage from '@react-native-async-storage/async-storage';
import {
  getOnboardingSeen,
  setOnboardingSeen,
} from '../src/storage/preferences';

describe('onboarding seen flag', () => {
  beforeEach(async () => {
    await AsyncStorage.clear();
  });

  it('is false on a fresh install', async () => {
    expect(await getOnboardingSeen()).toBe(false);
  });

  it('stays true once set, across reads', async () => {
    await setOnboardingSeen();
    expect(await getOnboardingSeen()).toBe(true);
    expect(await getOnboardingSeen()).toBe(true);
  });
});
