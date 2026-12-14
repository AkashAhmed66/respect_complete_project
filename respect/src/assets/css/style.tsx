import { StyleSheet } from 'react-native';

const styles = StyleSheet.create({
  header: {
    alignItems: 'center',
    marginBottom: 20,
    marginTop: 15
  },
  avatar: {
    backgroundColor: '#4a90e2',
  },
  name: {
    fontSize: 24,
    fontWeight: 'bold',
    color: '#333',
    marginTop: 10,
  },
  designation: {
    fontSize: 16,
    color: '#555',
    marginTop: 5,
  },
  infoContainer: {
    width: '95%',
    backgroundColor: '#fff',
    borderRadius: 10,
    padding: 20,
    elevation: 3,
  },
  infoRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    paddingVertical: 10,
    borderBottomWidth: 1,
    borderBottomColor: '#eee',
  },
  label: {
    fontSize: 16,
    color: '#555',
    fontWeight: '600',
  },
  value: {
    fontSize: 16,
    color: '#333',
  },
  profileImage: {
    width: 100,
    height: 100,
    borderRadius: 50,
    marginBottom: 10,
    borderWidth: 3,
    borderColor: 'black'
  },
  modalBackground: {
    flex: 1,
    justifyContent: 'center',
    alignItems: 'center',
    backgroundColor: 'rgba(0, 0, 0, 0.8)',
  },
  modalContent: {
    width: '90%',
    alignItems: 'center',
    backgroundColor: 'white',
    borderRadius: 10,
  },
  largeImage: {
    width: '100%',
    height: 400,
  },
  background: {
    height: '100%',
    width: '100%',
    resizeMode: 'cover',
    display: 'flex',
    alignItems: 'center',
  },
});

export default styles;
