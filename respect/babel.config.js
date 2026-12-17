/**
 * Environment values come from `.env` (copy `.env.example`) and are read through `import { ... } from '@env'`
 * in src/config/env.ts only. They are inlined when the JavaScript bundle is built, so after editing `.env`
 * restart Metro with `npx react-native start --reset-cache`.
 *
 * Jest reads `.env.example` instead, so tests never depend on a developer's local settings.
 */
const isTest = process.env.NODE_ENV === 'test';

module.exports = {
  presets: ['module:@react-native/babel-preset'],
  plugins: [
    [
      'module:react-native-dotenv',
      {
        moduleName: '@env',
        path: isTest ? '.env.example' : '.env',
        safe: false,
        allowUndefined: true,
        verbose: false,
      },
    ],
  ],
};
