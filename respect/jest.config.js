module.exports = {
  preset: 'react-native',
  setupFiles: ['<rootDir>/jest.setup.js'],
  testPathIgnorePatterns: ['/node_modules/', '/android/', '/ios/'],
  transformIgnorePatterns: [
    'node_modules/(?!(' +
      [
        'react-native',
        '@react-native',
        '@react-native-community',
        '@react-native-firebase',
        '@react-navigation',
        'react-native-.*',
        'react-native-vector-icons',
      ].join('|') +
      ')/)',
  ],
};
