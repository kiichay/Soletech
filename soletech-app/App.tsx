import { NavigationContainer } from "@react-navigation/native"
import { createNativeStackNavigator } from "@react-navigation/native-stack"
import LoginScreen from "./screens/LoginScreen"
import BuyerRegisterScreen from "./screens/BuyerRegisterScreen"
import SellerRegisterScreen from "./screens/SellerRegisterScreen"

const Stack = createNativeStackNavigator()

export default function App() {
  return (
    <NavigationContainer>
      <Stack.Navigator
        screenOptions={{
          headerShown: false,
        }}
      >
        <Stack.Screen name="Login" component={LoginScreen} />
        <Stack.Screen name="BuyerRegister" component={BuyerRegisterScreen} />
        <Stack.Screen name="SellerRegister" component={SellerRegisterScreen} />
      </Stack.Navigator>
    </NavigationContainer>
  )
}
