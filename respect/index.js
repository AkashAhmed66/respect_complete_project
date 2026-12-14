/**
 * @format
 */
import { AppRegistry } from 'react-native';
import messaging from '@react-native-firebase/messaging';
import App from './App';
import { name as appName } from './app.json';

// Firebase requires a background handler to be registered. Display notifications are shown by
// the OS; the app refreshes its data when it is opened, so there is nothing to do here.
messaging().setBackgroundMessageHandler(async () => {});

AppRegistry.registerComponent(appName, () => App);
