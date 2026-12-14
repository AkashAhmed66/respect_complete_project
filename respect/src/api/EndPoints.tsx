import AsyncStorage from "@react-native-async-storage/async-storage";

class EndPoints {
    static async getUser() {
        const value = await AsyncStorage.getItem('user');
        if(value) {
            const user = JSON.parse(value);
            return user;
        }else{
            return null;
        }
      }
  
}

export default EndPoints;
