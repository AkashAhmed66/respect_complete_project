import { CommonActions } from '@react-navigation/native';

let _navigator;

function setNavigator(navigatorRef: any) {
  _navigator = navigatorRef;
}

function navigate(name: any, params: any) {
  _navigator.dispatch(
    CommonActions.navigate({
      name,
      params,
    })
  );
}

function goBack() {
  _navigator.dispatch(CommonActions.goBack());
}

// Other navigation functions like reset, replace, etc. can be added here
function reset(name: any, params: any) {
  _navigator.dispatch(
    CommonActions.reset({
      index: 0,
      routes: [{ name, params }],
    })
  );
}

export default {
  setNavigator,
  navigate,
  goBack,
  reset,
};
